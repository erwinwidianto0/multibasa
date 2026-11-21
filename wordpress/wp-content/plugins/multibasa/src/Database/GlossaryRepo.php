<?php
/**
 * Glossary & Locked Brand Terms repository ({prefix}mlbs_glossary).
 *
 * @package MultiBasa\Database
 */

declare(strict_types=1);

namespace MultiBasa\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class GlossaryRepo {

	/**
	 * List glossary entries, optionally filtered by target locale or search string.
	 *
	 * @param ?string $target_locale Optional target locale filter (or '*' for global terms).
	 * @param ?string $search        Optional search query.
	 * @return array<int, array<string, mixed>>
	 */
	public function list_terms( ?string $target_locale = null, ?string $search = null ): array {
		global $wpdb;
		$table  = Schema::glossary_table();
		$where  = array( '1=1' );
		$params = array();

		if ( null !== $target_locale && '' !== $target_locale ) {
			$where[]  = '(target_locale = %s OR target_locale = %s)';
			$params[] = $target_locale;
			$params[] = '*';
		}

		if ( null !== $search && '' !== trim( $search ) ) {
			$like     = '%' . $wpdb->esc_like( trim( $search ) ) . '%';
			$where[]  = '(source_term LIKE %s OR target_term LIKE %s OR notes LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY lock_term DESC, source_term ASC';

		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, ...$params ), ARRAY_A );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
			$rows = $wpdb->get_results( $sql, ARRAY_A );
		}

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Return all locked terms (never translated) for a target locale.
	 *
	 * @param string $target_locale Target locale.
	 * @return array<int, string>
	 */
	public function get_locked_terms( string $target_locale ): array {
		$rows   = $this->list_terms( $target_locale );
		$locked = array();
		foreach ( $rows as $row ) {
			if ( 1 === (int) ( $row['lock_term'] ?? 0 ) ) {
				$term = trim( (string) ( $row['source_term'] ?? '' ) );
				if ( '' !== $term ) {
					$locked[] = $term;
				}
			}
		}
		return $locked;
	}

	/**
	 * Return source => target glossary pairs for AI prompt injection.
	 *
	 * @param string $target_locale Target locale.
	 * @return array<string, string>
	 */
	public function get_translation_pairs( string $target_locale ): array {
		$rows  = $this->list_terms( $target_locale );
		$pairs = array();
		foreach ( $rows as $row ) {
			if ( 1 === (int) ( $row['lock_term'] ?? 0 ) ) {
				continue;
			}
			$src = trim( (string) ( $row['source_term'] ?? '' ) );
			$tgt = trim( (string) ( $row['target_term'] ?? '' ) );
			if ( '' !== $src && '' !== $tgt ) {
				$pairs[ $src ] = $tgt;
			}
		}
		return $pairs;
	}

	/**
	 * Upsert a glossary term cleanly.
	 *
	 * @param array<string, mixed> $data Entry fields.
	 * @return int Inserted/updated row ID, or 0 on failure.
	 */
	public function upsert( array $data ): int {
		global $wpdb;
		$table = Schema::glossary_table();

		$source_term    = substr( sanitize_text_field( (string) ( $data['source_term'] ?? '' ) ), 0, 191 );
		$target_term    = substr( sanitize_text_field( (string) ( $data['target_term'] ?? '' ) ), 0, 191 );
		$target_locale  = substr( sanitize_text_field( (string) ( $data['target_locale'] ?? '*' ) ), 0, 16 );
		$lock_term      = ! empty( $data['lock_term'] ) ? 1 : 0;
		$case_sensitive = ! empty( $data['case_sensitive'] ) ? 1 : 0;
		$notes          = substr( sanitize_text_field( (string) ( $data['notes'] ?? '' ) ), 0, 255 );

		if ( '' === $source_term ) {
			return 0;
		}
		if ( '' === $target_locale ) {
			$target_locale = '*';
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$existing_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE source_term = %s AND target_locale = %s LIMIT 1",
				$source_term,
				$target_locale
			)
		);

		$fields = array(
			'source_term'    => $source_term,
			'target_term'    => $target_term,
			'target_locale'  => $target_locale,
			'lock_term'      => $lock_term,
			'case_sensitive' => $case_sensitive,
			'notes'          => $notes,
		);

		if ( null !== $existing_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update(
				$table,
				$fields,
				array( 'id' => (int) $existing_id ),
				array( '%s', '%s', '%s', '%d', '%d', '%s' ),
				array( '%d' )
			);
			return (int) $existing_id;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$ok = $wpdb->insert(
			$table,
			$fields,
			array( '%s', '%s', '%s', '%d', '%d', '%s' )
		);

		return false !== $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Delete a glossary term by ID.
	 *
	 * @param int $id Row ID.
	 * @return bool
	 */
	public function delete( int $id ): bool {
		global $wpdb;
		$table = Schema::glossary_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return false !== $wpdb->delete( $table, array( 'id' => absint( $id ) ), array( '%d' ) );
	}

	/**
	 * Export glossary rows as formula-injection-safe CSV.
	 *
	 * @return string CSV text.
	 */
	public function export_csv(): string {
		$rows = $this->list_terms();
		$out  = array( 'source_term,target_term,target_locale,lock_term,case_sensitive,notes' );

		$safe_cell = static function ( string $val ): string {
			// Neutralize spreadsheet CSV formula injection (=, +, -, @).
			if ( '' !== $val && in_array( $val[0], array( '=', '+', '-', '@' ), true ) ) {
				$val = "'" . $val;
			}
			return '"' . str_replace( '"', '""', $val ) . '"';
		};

		foreach ( $rows as $row ) {
			$out[] = implode(
				',',
				array(
					$safe_cell( (string) ( $row['source_term'] ?? '' ) ),
					$safe_cell( (string) ( $row['target_term'] ?? '' ) ),
					$safe_cell( (string) ( $row['target_locale'] ?? '*' ) ),
					(string) ( (int) ( $row['lock_term'] ?? 0 ) ),
					(string) ( (int) ( $row['case_sensitive'] ?? 0 ) ),
					$safe_cell( (string) ( $row['notes'] ?? '' ) ),
				)
			);
		}

		return implode( "\n", $out ) . "\n";
	}

	/**
	 * Import glossary rows from CSV text.
	 *
	 * @param string $csv Raw CSV content.
	 * @return int Count of imported/updated rows.
	 */
	public function import_csv( string $csv ): int {
		$lines = preg_split( '/\r\n|\r|\n/', trim( $csv ) );
		if ( ! is_array( $lines ) || count( $lines ) < 2 ) {
			return 0;
		}

		$count = 0;
		foreach ( array_slice( $lines, 1 ) as $line ) {
			$line = trim( (string) $line );
			if ( '' === $line ) {
				continue;
			}
			$cols = str_getcsv( $line );
			if ( count( $cols ) < 3 ) {
				continue;
			}
			$id = $this->upsert(
				array(
					'source_term'    => ltrim( (string) ( $cols[0] ?? '' ), "'" ),
					'target_term'    => ltrim( (string) ( $cols[1] ?? '' ), "'" ),
					'target_locale'  => (string) ( $cols[2] ?? '*' ),
					'lock_term'      => ! empty( $cols[3] ),
					'case_sensitive' => ! empty( $cols[4] ),
					'notes'          => ltrim( (string) ( $cols[5] ?? '' ), "'" ),
				)
			);
			if ( $id > 0 ) {
				++$count;
			}
		}

		return $count;
	}
}
