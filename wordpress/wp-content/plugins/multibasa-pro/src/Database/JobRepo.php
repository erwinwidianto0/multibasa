<?php
/**
 * Async translation job repository ({prefix}mlbs_jobs).
 *
 * @package MultiBasa\Database
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class JobRepo {

	/**
	 * Allowed job statuses.
	 *
	 * @var array<int, string>
	 */
	private const ALLOWED_STATUSES = array( 'queued', 'running', 'paused', 'completed', 'failed', 'cancelled' );

	/**
	 * Create a new queued background translation job.
	 *
	 * @param string               $job_type      Job type ('posts', 'woocommerce', 'gettext', 'elementor').
	 * @param string               $target_locale Target locale.
	 * @param array<string, mixed> $payload       Serialized queue payload (item IDs, options).
	 * @param int                  $total_items   Total item count.
	 * @param int                  $created_by    WordPress user ID that enqueued the job (0 for system/CLI).
	 * @return int Inserted Job ID, or 0 on failure.
	 */
	public function create( string $job_type, string $target_locale, array $payload, int $total_items, int $created_by = 0 ): int {
		global $wpdb;
		$table = ProSchema::jobs_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$ok = $wpdb->insert(
			$table,
			array(
				'created_by'      => max( 0, $created_by ),
				'job_type'        => substr( sanitize_key( $job_type ), 0, 32 ),
				'target_locale'   => substr( sanitize_text_field( $target_locale ), 0, 16 ),
				'total_items'     => max( 0, $total_items ),
				'processed_items' => 0,
				'failed_items'    => 0,
				'status'          => 'queued',
				'payload'         => (string) wp_json_encode( $payload ),
				'retry_count'     => 0,
				'next_run_at'     => current_time( 'mysql', true ),
			),
			array( '%d', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%d', '%s' )
		);

		return false !== $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Find a job row by ID (with decoded payload array).
	 *
	 * @param int $job_id Job ID.
	 * @return ?array<string, mixed>
	 */
	public function find( int $job_id ): ?array {
		global $wpdb;
		$table = ProSchema::jobs_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE id = %d LIMIT 1', $table, absint( $job_id ) ),
			ARRAY_A
		);

		return is_array( $row ) ? $this->hydrate( $row ) : null;
	}

	/**
	 * List recent jobs for the Dashboard & Bulk Translator tabs.
	 *
	 * @param int  $limit      Max jobs to return.
	 * @param ?int $created_by Optional creator user ID filter (null returns all jobs for admins).
	 * @return array<int, array<string, mixed>>
	 */
	public function list_recent( int $limit = 20, ?int $created_by = null ): array {
		global $wpdb;
		$table     = ProSchema::jobs_table();
		$safe_lim  = max( 1, min( 100, $limit ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = null !== $created_by
			? $wpdb->get_results(
				$wpdb->prepare( 'SELECT * FROM %i WHERE created_by = %d ORDER BY id DESC LIMIT %d', $table, max( 0, $created_by ), $safe_lim ),
				ARRAY_A
			)
			: $wpdb->get_results(
				$wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d', $table, $safe_lim ),
				ARRAY_A
			);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map( array( $this, 'hydrate' ), $rows );
	}

	/**
	 * Find the next queued/running job ready for processing.
	 *
	 * @return ?array<string, mixed>
	 */
	public function get_next_runnable(): ?array {
		global $wpdb;
		$table = ProSchema::jobs_table();
		$now   = current_time( 'mysql', true );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE status IN ('queued', 'running') AND (next_run_at IS NULL OR next_run_at <= %s) ORDER BY id ASC LIMIT 1",
				$table,
				$now
			),
			ARRAY_A
		);

		return is_array( $row ) ? $this->hydrate( $row ) : null;
	}

	/**
	 * Update job progress counters, payload, status, and optional last error.
	 *
	 * @param int                  $job_id Job ID.
	 * @param array<string, mixed> $fields Columns to update.
	 * @return bool
	 */
	public function update( int $job_id, array $fields ): bool {
		global $wpdb;
		$table   = ProSchema::jobs_table();
		$data    = array();
		$formats = array();

		if ( isset( $fields['processed_items'] ) ) {
			$data['processed_items'] = absint( $fields['processed_items'] );
			$formats[]               = '%d';
		}
		if ( isset( $fields['failed_items'] ) ) {
			$data['failed_items'] = absint( $fields['failed_items'] );
			$formats[]            = '%d';
		}
		if ( isset( $fields['retry_count'] ) ) {
			$data['retry_count'] = absint( $fields['retry_count'] );
			$formats[]           = '%d';
		}
		if ( isset( $fields['status'] ) && in_array( (string) $fields['status'], self::ALLOWED_STATUSES, true ) ) {
			$data['status'] = (string) $fields['status'];
			$formats[]      = '%s';
		}
		if ( array_key_exists( 'last_error', $fields ) ) {
			$data['last_error'] = null !== $fields['last_error'] ? (string) $fields['last_error'] : null;
			$formats[]          = '%s';
		}
		if ( isset( $fields['payload'] ) && is_array( $fields['payload'] ) ) {
			$data['payload'] = (string) wp_json_encode( $fields['payload'] );
			$formats[]       = '%s';
		}
		if ( array_key_exists( 'next_run_at', $fields ) ) {
			$data['next_run_at'] = null !== $fields['next_run_at'] ? (string) $fields['next_run_at'] : null;
			$formats[]           = '%s';
		}

		if ( empty( $data ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return false !== $wpdb->update( $table, $data, array( 'id' => absint( $job_id ) ), $formats, array( '%d' ) );
	}

	/**
	 * Atomically claim a queued (or stale running) job for exclusive tick execution so concurrent
	 * WP-Cron / Action Scheduler / Admin heartbeat workers never process the same item twice.
	 *
	 * Uses MySQL's own `NOW()` clock (matching `updated_at DATETIME ... ON UPDATE CURRENT_TIMESTAMP`)
	 * so lock timeouts stay accurate across every server timezone.
	 *
	 * @param int $job_id        Job ID.
	 * @param int $stale_seconds Stale running lock recovery timeout in seconds (default 120s).
	 * @return bool True when this worker exclusively claimed the job; false if already running elsewhere.
	 */
	public function claim_for_tick( int $job_id, int $stale_seconds = 120 ): bool {
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return $this->set_status( $job_id, 'running' );
		}
		$table = ProSchema::jobs_table();
		$stale = max( 15, $stale_seconds );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$affected = $wpdb->query(
			$wpdb->prepare(
				"UPDATE %i SET status = 'running', updated_at = NOW() WHERE id = %d AND (status = 'queued' OR (status = 'running' AND updated_at < (NOW() - INTERVAL %d SECOND)))",
				$table,
				absint( $job_id ),
				$stale
			)
		);

		return is_int( $affected ) && $affected > 0;
	}

	/**
	 * Transition a job status cleanly (pause, resume, cancel, etc.).
	 *
	 * @param int    $job_id Job ID.
	 * @param string $status Target status.
	 * @return bool
	 */
	public function set_status( int $job_id, string $status ): bool {
		if ( ! in_array( $status, self::ALLOWED_STATUSES, true ) ) {
			return false;
		}
		$fields = array( 'status' => $status );
		if ( 'queued' === $status ) {
			$fields['next_run_at'] = current_time( 'mysql', true );
		}
		return $this->update( $job_id, $fields );
	}

	/**
	 * Delete finished/cancelled/failed historical jobs while preserving active queued/running/paused jobs.
	 *
	 * @return int Number of deleted job rows.
	 */
	public function clear_finished(): int {
		global $wpdb;
		$table = ProSchema::jobs_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE status IN (%s, %s, %s)',
				$table,
				'completed',
				'failed',
				'cancelled'
			)
		);

		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Cancel active (`queued`, `running`, `paused`) jobs when translations are purged
	 * globally or for selected target locales so background workers do not immediately
	 * repopulate deleted translations.
	 *
	 * @param array<int, string> $locales         Target locales (empty = all locales).
	 * @param bool               $include_gettext Whether to cancel `gettext` jobs as well.
	 * @return int Number of cancelled job rows.
	 */
	public function cancel_active_for_locales( array $locales = array(), bool $include_gettext = true ): int {
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return 0;
		}
		$table = ProSchema::jobs_table();

		$clean_locales = array();
		foreach ( $locales as $raw_loc ) {
			$loc = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $raw_loc ) ) ?? '';
			if ( '' !== $loc ) {
				$clean_locales[ $loc ] = $loc;
			}
		}
		$clean_locales = array_values( $clean_locales );

		$cancelled = 0;
		if ( ! empty( $clean_locales ) ) {
			foreach ( $clean_locales as $loc ) {
				if ( $include_gettext ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$res = $wpdb->query(
						$wpdb->prepare(
							"UPDATE %i SET status = 'cancelled' WHERE target_locale = %s AND status IN ('queued', 'running', 'paused')",
							$table,
							$loc
						)
					);
				} else {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$res = $wpdb->query(
						$wpdb->prepare(
							"UPDATE %i SET status = 'cancelled' WHERE target_locale = %s AND job_type <> 'gettext' AND status IN ('queued', 'running', 'paused')",
							$table,
							$loc
						)
					);
				}
				if ( is_int( $res ) && $res > 0 ) {
					$cancelled += $res;
				}
			}
		} elseif ( $include_gettext ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$res       = $wpdb->query(
				$wpdb->prepare(
					"UPDATE %i SET status = 'cancelled' WHERE status IN ('queued', 'running', 'paused')",
					$table
				)
			);
			$cancelled = is_int( $res ) ? $res : 0;
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$res       = $wpdb->query(
				$wpdb->prepare(
					"UPDATE %i SET status = 'cancelled' WHERE job_type <> 'gettext' AND status IN ('queued', 'running', 'paused')",
					$table
				)
			);
			$cancelled = is_int( $res ) ? $res : 0;
		}

		return $cancelled;
	}

	/**
	 * Decode JSON payload and cast numeric fields cleanly.
	 *
	 * @param array<string, mixed> $row Raw DB row.
	 * @return array<string, mixed>
	 */
	private function hydrate( array $row ): array {
		$decoded                = json_decode( (string) ( $row['payload'] ?? '' ), true );
		$row['id']              = (int) ( $row['id'] ?? 0 );
		$row['created_by']      = (int) ( $row['created_by'] ?? 0 );
		$row['total_items']     = (int) ( $row['total_items'] ?? 0 );
		$row['processed_items'] = (int) ( $row['processed_items'] ?? 0 );
		$row['failed_items']    = (int) ( $row['failed_items'] ?? 0 );
		$row['retry_count']     = (int) ( $row['retry_count'] ?? 0 );
		$row['payload']         = is_array( $decoded ) ? $decoded : array();
		return $row;
	}
}
