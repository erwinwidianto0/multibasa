<?php
/**
 * Usage & diagnostics log repository ({prefix}mlbs_logs) with 30-day auto-pruning.
 *
 * @package MultiBasa\Database
 */

declare(strict_types=1);

namespace MultiBasa\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LogRepo {

	/**
	 * Record an API translation or diagnostic event (never log API keys!).
	 *
	 * @param string $provider      Provider slug.
	 * @param string $action        Action name ('translate', 'test_connection', 'error').
	 * @param string $target_locale Target locale.
	 * @param int    $chars_in      Input character count.
	 * @param int    $chars_out     Output character count.
	 * @param string $status        'ok' or 'error'.
	 * @param string $message       Optional diagnostic message.
	 * @return void
	 */
	public function record(
		string $provider,
		string $action,
		string $target_locale = '',
		int $chars_in = 0,
		int $chars_out = 0,
		string $status = 'ok',
		string $message = ''
	): void {
		global $wpdb;
		$table = Schema::logs_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$table,
			array(
				'provider'      => substr( sanitize_key( $provider ), 0, 32 ),
				'action'        => substr( sanitize_key( $action ), 0, 48 ),
				'target_locale' => substr( sanitize_text_field( $target_locale ), 0, 16 ),
				'chars_in'      => max( 0, $chars_in ),
				'chars_out'     => max( 0, $chars_out ),
				'status'        => in_array( $status, array( 'ok', 'error', 'warning' ), true ) ? $status : 'ok',
				'message'       => substr( sanitize_text_field( $message ), 0, 1000 ),
			),
			array( '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);
	}

	/**
	 * Remove log entries older than N days (default 30 days).
	 *
	 * @param int $days Retention window in days.
	 * @return int Deleted rows count.
	 */
	public function prune_older_than( int $days = 30 ): int {
		global $wpdb;
		$table  = Schema::logs_table();
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, $days ) * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->query(
			$wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', $table, $cutoff )
		);

		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Retrieve recent diagnostic logs.
	 *
	 * @param int $limit Max entries.
	 * @return array<int, array<string, mixed>>
	 */
	public function list_recent( int $limit = 30 ): array {
		global $wpdb;
		$table = Schema::logs_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d', $table, max( 1, min( 100, $limit ) ) ),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Aggregate character usage & error metrics strictly within the rolling N-day window (default 30 days).
	 *
	 * @param int $days Rolling window in days.
	 * @return array{chars_in: int, chars_out: int, requests_ok: int, requests_error: int, window_days: int}
	 */
	public function get_summary( int $days = 30 ): array {
		global $wpdb;
		$table       = Schema::logs_table();
		$window_days = max( 1, min( 365, $days ) );
		$cutoff      = gmdate( 'Y-m-d H:i:s', time() - ( $window_days * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT SUM(chars_in) AS chars_in, SUM(chars_out) AS chars_out, SUM(CASE WHEN status = 'ok' THEN 1 ELSE 0 END) AS requests_ok, SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) AS requests_error FROM %i WHERE created_at >= %s",
				$table,
				$cutoff
			),
			ARRAY_A
		);

		return array(
			'chars_in'       => (int) ( $row['chars_in'] ?? 0 ),
			'chars_out'      => (int) ( $row['chars_out'] ?? 0 ),
			'requests_ok'    => (int) ( $row['requests_ok'] ?? 0 ),
			'requests_error' => (int) ( $row['requests_error'] ?? 0 ),
			'window_days'    => $window_days,
		);
	}
}
