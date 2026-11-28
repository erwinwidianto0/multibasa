<?php
/**
 * Repository for cached translations ({prefix}mlbs_translations) with WP Object Cache
 * and strict protection for manually edited rows (is_manual = 1).
 *
 * @package MultiBasa\Database
 */

declare(strict_types=1);

namespace MultiBasa\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TranslationRepo {

	private const CACHE_GROUP = 'mlbs_translations';
	private const CACHE_TTL   = 3600;

	/**
	 * Deterministic SHA-256 content hash for cache lookups and outdated detection.
	 *
	 * @param string $source_text Source string.
	 * @return string 64-char hex hash.
	 */
	public function hash_text( string $source_text ): string {
		return hash( 'sha256', $source_text );
	}

	/**
	 * Look up a translation by content hash, target locale, and object context.
	 *
	 * @param string $source_text   Original source text.
	 * @param string $target_locale Target locale (e.g., 'en_US').
	 * @param string $object_type   Object type ('post', 'term', 'menu_item', 'elementor', 'seo', 'string').
	 * @param int    $object_id     WordPress object ID (0 for generic strings).
	 * @param string $field_key     Field identifier (e.g., 'post_title', 'post_content', 'slug').
	 * @return ?array<string, mixed> Row associative array or null if miss.
	 */
	public function find_by_source(
		string $source_text,
		string $target_locale,
		string $object_type = 'string',
		int $object_id = 0,
		string $field_key = ''
	): ?array {
		$hash      = $this->hash_text( $source_text );
		$cache_key = $this->make_cache_key( $hash, $target_locale, $object_type, $object_id, $field_key );
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		if ( '__MISS__' === $cached ) {
			return null;
		}

		global $wpdb;
		$table = Schema::translations_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE source_hash = %s AND target_locale = %s AND object_type = %s AND object_id = %d AND field_key = %s LIMIT 1",
				$hash,
				$target_locale,
				$object_type,
				$object_id,
				$field_key
			),
			ARRAY_A
		);

		if ( is_array( $row ) ) {
			wp_cache_set( $cache_key, $row, self::CACHE_GROUP, self::CACHE_TTL );
			return $row;
		}

		wp_cache_set( $cache_key, '__MISS__', self::CACHE_GROUP, 300 );
		return null;
	}

	/**
	 * Fetch all stored translations for a given object and locale, keyed by field_key.
	 *
	 * @param string $object_type   Object type (e.g., 'post', 'term', 'seo', 'elementor').
	 * @param int    $object_id     Object ID.
	 * @param string $target_locale Target locale.
	 * @return array<string, array<string, mixed>>
	 */
	public function get_for_object( string $object_type, int $object_id, string $target_locale ): array {
		global $wpdb;
		$table = Schema::translations_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE object_type = %s AND object_id = %d AND target_locale = %s ORDER BY id DESC",
				$object_type,
				$object_id,
				$target_locale
			),
			ARRAY_A
		);

		$indexed = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$fk = (string) ( $row['field_key'] ?? '' );
				if ( ! isset( $indexed[ $fk ] ) ) {
					$indexed[ $fk ] = $row;
				}
			}
		}

		return $indexed;
	}

	/**
	 * Reverse-lookup an object ID from a translated SEO URL slug.
	 *
	 * @param string $translated_slug Sanitized translated slug.
	 * @param string $target_locale   Target locale.
	 * @param string $object_type     Object type ('post' or 'term').
	 * @return ?int Matching WordPress object ID or null.
	 */
	public function find_object_by_slug( string $translated_slug, string $target_locale, string $object_type = 'post' ): ?int {
		global $wpdb;
		$table   = Schema::translations_table();
		$decoded = \MultiBasa\Core\Settings::sanitize_unicode_slug( $translated_slug );
		$encoded = strtolower( rawurlencode( $decoded ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT object_id FROM {$table} WHERE object_type = %s AND field_key = 'slug' AND target_locale = %s AND (translated_text = %s OR translated_text = %s) AND status = 'published' ORDER BY id DESC LIMIT 1",
				$object_type,
				$target_locale,
				$decoded,
				$encoded
			)
		);

		return null !== $id ? (int) $id : null;
	}

	/**
	 * Reverse-lookup an object ID from a translated slug across ANY locale (404 prevention fallback).
	 *
	 * @param string $translated_slug Sanitized slug.
	 * @param string $object_type     Object type ('post' or 'term').
	 * @return ?int Matching WordPress object ID or null.
	 */
	public function find_object_by_slug_any_locale( string $translated_slug, string $object_type = 'post' ): ?int {
		global $wpdb;
		$table   = Schema::translations_table();
		$decoded = \MultiBasa\Core\Settings::sanitize_unicode_slug( $translated_slug );
		$encoded = strtolower( rawurlencode( $decoded ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT object_id FROM {$table} WHERE object_type = %s AND field_key = 'slug' AND (translated_text = %s OR translated_text = %s) AND status = 'published' ORDER BY id DESC LIMIT 1",
				$object_type,
				$decoded,
				$encoded
			)
		);

		return null !== $id ? (int) $id : null;
	}

	/**
	 * Delete a specific field translation (e.g., stale slug) for an object and optional locale.
	 *
	 * @param string  $object_type   Object type.
	 * @param int     $object_id     Object ID.
	 * @param string  $field_key     Field key (e.g., 'slug').
	 * @param ?string $target_locale Optional locale filter.
	 * @return int Deleted row count.
	 */
	public function delete_field_for_object( string $object_type, int $object_id, string $field_key, ?string $target_locale = null ): int {
		global $wpdb;
		$table = Schema::translations_table();

		if ( null !== $target_locale && '' !== $target_locale ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$deleted = $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table} WHERE object_type = %s AND object_id = %d AND field_key = %s AND target_locale = %s",
					$object_type,
					$object_id,
					$field_key,
					$target_locale
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$deleted = $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table} WHERE object_type = %s AND object_id = %d AND field_key = %s",
					$object_type,
					$object_id,
					$field_key
				)
			);
		}

		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( self::CACHE_GROUP );
		}
		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Normalize legacy percent-encoded `%xx` slugs to clean UTF-8 and backfill missing translated slugs
	 * from existing `post_title` translations so Arabic/Korean/Japanese/Chinese posts have readable native slugs.
	 *
	 * @param bool $auto_generate_missing Whether to backfill missing `slug` rows from translated `post_title`.
	 * @return int Count of normalized/created slug rows.
	 */
	public function normalize_and_backfill_unicode_slugs( bool $auto_generate_missing = true ): int {
		global $wpdb;
		$table   = Schema::translations_table();
		$changed = 0;

		// 1. Decode any legacy percent-encoded `%xx` slugs in place.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$slug_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, translated_text FROM {$table} WHERE field_key = %s",
				'slug'
			),
			ARRAY_A
		);
		if ( is_array( $slug_rows ) ) {
			foreach ( $slug_rows as $row ) {
				$raw   = (string) ( $row['translated_text'] ?? '' );
				$clean = \MultiBasa\Core\Settings::sanitize_unicode_slug( $raw );
				if ( '' !== $clean && $clean !== $raw ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->update(
						$table,
						array( 'translated_text' => $clean ),
						array( 'id' => (int) $row['id'] ),
						array( '%s' ),
						array( '%d' )
					);
					++$changed;
				}
			}
		}

		// 2. Backfill missing `slug` rows for already-translated posts from their `post_title`.
		if ( $auto_generate_missing && function_exists( 'get_post' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$title_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT object_id, source_locale, target_locale, translated_text FROM {$table} WHERE object_type = %s AND field_key = %s AND status = %s",
					'post',
					'post_title',
					'published'
				),
				ARRAY_A
			);
			if ( is_array( $title_rows ) ) {
				foreach ( $title_rows as $tr ) {
					$pid = (int) ( $tr['object_id'] ?? 0 );
					$loc = (string) ( $tr['target_locale'] ?? '' );
					if ( $pid <= 0 || '' === $loc ) {
						continue;
					}
					$existing = $this->get_for_object( 'post', $pid, $loc );
					if ( ! empty( $existing['slug']['translated_text'] ) ) {
						continue;
					}
					$post = get_post( $pid );
					if ( ! ( $post instanceof \WP_Post ) || '' === trim( (string) $post->post_name ) ) {
						continue;
					}
					$candidate = \MultiBasa\Core\Settings::sanitize_unicode_slug( (string) ( $tr['translated_text'] ?? '' ) );
					if ( '' === $candidate ) {
						continue;
					}
					$collision = $this->find_object_by_slug( $candidate, $loc, 'post' );
					if ( null !== $collision && $collision !== $pid ) {
						$candidate .= '-' . $pid;
					}
					$this->upsert(
						array(
							'object_type'     => 'post',
							'object_id'       => $pid,
							'field_key'       => 'slug',
							'source_locale'   => (string) ( $tr['source_locale'] ?? 'id_ID' ),
							'target_locale'   => $loc,
							'source_text'     => (string) $post->post_name,
							'translated_text' => $candidate,
							'status'          => 'published',
							'is_manual'       => 0,
							'provider'        => 'slug',
						),
						false
					);
					++$changed;
				}
			}
		}

		if ( $changed > 0 && function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( self::CACHE_GROUP );
		}
		return $changed;
	}

	/**
	 * Insert or update a translation row.
	 *
	 * Respects `is_manual = 1`: automated AI writes NEVER overwrite manually edited
	 * translations unless `$force_overwrite_manual` is explicitly true.
	 *
	 * @param array<string, mixed> $data                   Translation payload.
	 * @param bool                 $force_overwrite_manual Whether to overwrite manual edits.
	 * @return bool True if saved or skipped due to manual lock; false on DB error.
	 */
	public function upsert( array $data, bool $force_overwrite_manual = false ): bool {
		global $wpdb;
		$table = Schema::translations_table();

		$object_type     = sanitize_key( (string) ( $data['object_type'] ?? 'string' ) );
		$object_id       = absint( $data['object_id'] ?? 0 );
		$field_key       = substr( sanitize_key( (string) ( $data['field_key'] ?? '' ) ), 0, 100 );
		$source_locale   = substr( (string) ( $data['source_locale'] ?? 'id_ID' ), 0, 16 );
		$target_locale   = substr( (string) ( $data['target_locale'] ?? '' ), 0, 16 );
		$source_text     = (string) ( $data['source_text'] ?? '' );
		$translated_text = (string) ( $data['translated_text'] ?? '' );
		$status          = in_array( (string) ( $data['status'] ?? 'published' ), array( 'published', 'draft', 'outdated' ), true )
			? (string) ( $data['status'] ?? 'published' )
			: 'published';
		$is_manual       = ! empty( $data['is_manual'] ) ? 1 : 0;
		$provider        = substr( sanitize_key( (string) ( $data['provider'] ?? '' ) ), 0, 32 );
		$source_hash     = $this->hash_text( $source_text );

		if ( '' === $target_locale || '' === $source_text ) {
			return false;
		}

		// Check existing row for manual lock protection (either exact hash or same object+field).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, is_manual, source_hash FROM {$table} WHERE target_locale = %s AND object_type = %s AND object_id = %d AND field_key = %s AND (source_hash = %s OR object_id > 0) ORDER BY id DESC LIMIT 1",
				$target_locale,
				$object_type,
				$object_id,
				$field_key,
				$source_hash
			),
			ARRAY_A
		);

		if ( is_array( $existing ) ) {
			$was_manual = 1 === (int) $existing['is_manual'];
			if ( $was_manual && 0 === $is_manual && ! $force_overwrite_manual ) {
				// Preserve manual human edit!
				return true;
			}

			// If source_hash changed on an existing object row, remove any colliding row with the target hash first.
			if ( (string) $existing['source_hash'] !== $source_hash ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$table} WHERE source_hash = %s AND target_locale = %s AND object_type = %s AND object_id = %d AND field_key = %s AND id != %d",
						$source_hash,
						$target_locale,
						$object_type,
						$object_id,
						$field_key,
						(int) $existing['id']
					)
				);
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$updated = $wpdb->update(
				$table,
				array(
					'source_locale'   => $source_locale,
					'source_hash'     => $source_hash,
					'source_text'     => $source_text,
					'translated_text' => $translated_text,
					'status'          => $status,
					'is_manual'       => $is_manual,
					'provider'        => $provider,
				),
				array( 'id' => (int) $existing['id'] ),
				array( '%s', '%s', '%s', '%s', '%s', '%d', '%s' ),
				array( '%d' )
			);

			$this->invalidate_cache_entry( (string) $existing['source_hash'], $target_locale, $object_type, $object_id, $field_key );
			$this->invalidate_cache_entry( $source_hash, $target_locale, $object_type, $object_id, $field_key );

			return false !== $updated;
		}

		// Atomic INSERT ... ON DUPLICATE KEY UPDATE prevents uniq_hash_locale_ctx race collisions
		// during concurrent queue ticks while preserving existing is_manual = 1 locks.
		$force_int = $force_overwrite_manual ? 1 : 0;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (object_type, object_id, field_key, source_locale, target_locale, source_hash, source_text, translated_text, status, is_manual, provider)
				VALUES (%s, %d, %s, %s, %s, %s, %s, %s, %s, %d, %s)
				ON DUPLICATE KEY UPDATE
					source_locale = IF(is_manual = 1 AND %d = 0 AND %d = 0, source_locale, VALUES(source_locale)),
					source_text = IF(is_manual = 1 AND %d = 0 AND %d = 0, source_text, VALUES(source_text)),
					translated_text = IF(is_manual = 1 AND %d = 0 AND %d = 0, translated_text, VALUES(translated_text)),
					status = IF(is_manual = 1 AND %d = 0 AND %d = 0, status, VALUES(status)),
					is_manual = IF(is_manual = 1 AND %d = 0 AND %d = 0, is_manual, VALUES(is_manual)),
					provider = IF(is_manual = 1 AND %d = 0 AND %d = 0, provider, VALUES(provider))",
				$object_type,
				$object_id,
				$field_key,
				$source_locale,
				$target_locale,
				$source_hash,
				$source_text,
				$translated_text,
				$status,
				$is_manual,
				$provider,
				$is_manual,
				$force_int,
				$is_manual,
				$force_int,
				$is_manual,
				$force_int,
				$is_manual,
				$force_int,
				$is_manual,
				$force_int,
				$is_manual,
				$force_int
			)
		);

		$this->invalidate_cache_entry( $source_hash, $target_locale, $object_type, $object_id, $field_key );

		return false !== $inserted;
	}

	/**
	 * Delete translations for an object (optionally limited to one locale).
	 *
	 * @param string  $object_type   Object type.
	 * @param int     $object_id     Object ID.
	 * @param ?string $target_locale Optional locale filter.
	 * @return int Number of deleted rows.
	 */
	public function delete_for_object( string $object_type, int $object_id, ?string $target_locale = null ): int {
		global $wpdb;
		$table = Schema::translations_table();

		if ( null !== $target_locale && '' !== $target_locale ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$deleted = $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table} WHERE object_type = %s AND object_id = %d AND target_locale = %s",
					$object_type,
					$object_id,
					$target_locale
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$deleted = $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table} WHERE object_type = %s AND object_id = %d",
					$object_type,
					$object_id
				)
			);
		}

		wp_cache_flush_group( self::CACHE_GROUP );
		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Purge non-manual cached translations (or all when requested).
	 *
	 * @param bool $include_manual Whether to delete manually edited rows as well.
	 * @return int Deleted row count.
	 */
	public function purge( bool $include_manual = false ): int {
		global $wpdb;
		$table = Schema::translations_table();

		if ( $include_manual ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$deleted = $wpdb->query( "DELETE FROM {$table}" );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE is_manual = %d", 0 ) );
		}

		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( self::CACHE_GROUP );
		}

		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Build a deterministic, language-agnostic page key for per-page visual string scoping.
	 *
	 * Ensures `/hello-world/` and `/ko/안녕하세요-세상아/` resolve to the exact same key (`p1`)
	 * so per-page translations remain strictly isolated from other pages and never cause cross-page drift.
	 *
	 * @param string $url_path Canonical relative path (with language prefix already stripped).
	 * @param int    $post_id  Queried singular WP_Post ID (0 if non-singular).
	 * @param int    $term_id  Queried WP_Term ID (0 if non-taxonomy).
	 * @return string Short page key (e.g., 'p25', 't4', 'u9f86d081884c').
	 */
	public static function build_page_key( string $url_path = '/', int $post_id = 0, int $term_id = 0 ): string {
		if ( $post_id > 0 ) {
			return 'p' . $post_id;
		}
		if ( $term_id > 0 ) {
			return 't' . $term_id;
		}
		$parsed_path = function_exists( 'wp_parse_url' )
			? wp_parse_url( $url_path, PHP_URL_PATH )
			: parse_url( $url_path, PHP_URL_PATH ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
		$norm        = '/' . trim( rawurldecode( (string) ( $parsed_path ?? '/' ) ), '/' );
		return 'u' . substr( hash( 'sha256', strtolower( $norm ) ), 0, 12 );
	}

	/**
	 * Fetch all active visual string translations for a locale + page_key.
	 * Per-page entries (`{$page_key}:*`) strictly take precedence over any opt-in `global:*` entry.
	 *
	 * @param string $target_locale Target WP locale.
	 * @param string $page_key      Page key from `self::build_page_key()`.
	 * @return array{map: array<string, string>, rows: array<int, array<string, mixed>>}
	 */
	public function get_visual_strings( string $target_locale, string $page_key ): array {
		$safe_page = preg_replace( '/[^a-zA-Z0-9_-]/', '', $page_key ) ?? 'u0';
		$ver       = (string) wp_cache_get( 'vs_ver_' . $target_locale, self::CACHE_GROUP );
		$cache_key = 'vs_' . md5( $target_locale . '|' . $safe_page . '|' . $ver );
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
		if ( is_array( $cached ) && isset( $cached['map'], $cached['rows'] ) ) {
			return $cached;
		}

		global $wpdb;
		$table      = Schema::translations_table();
		$page_like  = $wpdb->esc_like( $safe_page . '__' ) . '%';
		$global_lik = $wpdb->esc_like( 'global__' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE object_type = 'visual_string' AND target_locale = %s AND status = 'published' AND (field_key LIKE %s OR field_key LIKE %s) ORDER BY id ASC",
				$target_locale,
				$global_lik,
				$page_like
			),
			ARRAY_A
		);

		$global_map = array();
		$page_map   = array();
		$clean_rows = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $r ) {
				$src = trim( (string) ( $r['source_text'] ?? '' ) );
				$tr  = (string) ( $r['translated_text'] ?? '' );
				$fk  = (string) ( $r['field_key'] ?? '' );
				if ( '' === $src || '' === trim( $tr ) ) {
					continue;
				}
				$is_global = str_starts_with( $fk, 'global__' );
				if ( $is_global ) {
					$global_map[ $src ] = $tr;
				} else {
					$page_map[ $src ] = $tr;
				}
				$clean_rows[] = array(
					'id'              => (int) ( $r['id'] ?? 0 ),
					'field_key'       => $fk,
					'source_text'     => $src,
					'translated_text' => $tr,
					'is_global'       => $is_global,
					'is_manual'       => 1 === (int) ( $r['is_manual'] ?? 0 ),
				);
			}
		}

		// Per-page overrides always win over any optional global visual string.
		$merged = array_merge( $global_map, $page_map );
		$out    = array(
			'map'  => $merged,
			'rows' => $clean_rows,
		);
		wp_cache_set( $cache_key, $out, self::CACHE_GROUP, self::CACHE_TTL );
		return $out;
	}

	/**
	 * Upsert a visual string translation scoped strictly to `$page_key` by default (or `global` if explicitly requested).
	 */
	public function upsert_visual_string(
		string $source_text,
		string $translated_text,
		string $target_locale,
		string $source_locale,
		string $page_key,
		bool $is_global = false,
		bool $is_manual = true,
		string $provider = 'manual',
		bool $force_overwrite = true
	): bool {
		$src = trim( $source_text );
		if ( '' === $src || '' === $target_locale ) {
			return false;
		}
		$safe_scope = $is_global ? 'global' : ( preg_replace( '/[^a-zA-Z0-9_-]/', '', $page_key ) ?? 'u0' );
		$field_key  = strtolower( $safe_scope ) . '__' . substr( $this->hash_text( $src ), 0, 24 );

		$ok = $this->upsert(
			array(
				'object_type'     => 'visual_string',
				'object_id'       => 0,
				'field_key'       => $field_key,
				'source_locale'   => $source_locale,
				'target_locale'   => $target_locale,
				'source_text'     => $src,
				'translated_text' => $translated_text,
				'status'          => 'published',
				'is_manual'       => $is_manual ? 1 : 0,
				'provider'        => $provider,
			),
			$force_overwrite
		);

		$safe_page = preg_replace( '/[^a-zA-Z0-9_-]/', '', $page_key ) ?? 'u0';
		$ver       = (string) wp_cache_get( 'vs_ver_' . $target_locale, self::CACHE_GROUP );
		wp_cache_delete( 'vs_' . md5( $target_locale . '|' . $safe_page . '|' . $ver ), self::CACHE_GROUP );
		if ( $is_global ) {
			wp_cache_set( 'vs_ver_' . $target_locale, (string) microtime( true ), self::CACHE_GROUP, self::CACHE_TTL );
		}
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( self::CACHE_GROUP );
		}
		return $ok;
	}

	/**
	 * Return dashboard summary metrics for translations.
	 *
	 * @return array{total_entries: int, manual_entries: int, translated_objects: int, by_locale: array<string, int>}
	 */
	public function get_stats(): array {
		global $wpdb;
		$table = Schema::translations_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$summary = $wpdb->get_row(
			"SELECT COUNT(*) AS total_entries, SUM(is_manual) AS manual_entries, COUNT(DISTINCT CONCAT(object_type, ':', object_id)) AS translated_objects FROM {$table}",
			ARRAY_A
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$locale_rows = $wpdb->get_results(
			"SELECT target_locale, COUNT(*) AS cnt FROM {$table} GROUP BY target_locale",
			ARRAY_A
		);

		$by_locale = array();
		if ( is_array( $locale_rows ) ) {
			foreach ( $locale_rows as $r ) {
				$by_locale[ (string) $r['target_locale'] ] = (int) $r['cnt'];
			}
		}

		return array(
			'total_entries'      => (int) ( $summary['total_entries'] ?? 0 ),
			'manual_entries'     => (int) ( $summary['manual_entries'] ?? 0 ),
			'translated_objects' => (int) ( $summary['translated_objects'] ?? 0 ),
			'by_locale'          => $by_locale,
		);
	}

	/**
	 * Build deterministic cache key.
	 */
	private function make_cache_key(
		string $hash,
		string $target_locale,
		string $object_type,
		int $object_id,
		string $field_key
	): string {
		return md5( $hash . '|' . $target_locale . '|' . $object_type . '|' . $object_id . '|' . $field_key );
	}

	/**
	 * Delete one cache key cleanly.
	 */
	private function invalidate_cache_entry(
		string $hash,
		string $target_locale,
		string $object_type,
		int $object_id,
		string $field_key
	): void {
		wp_cache_delete(
			$this->make_cache_key( $hash, $target_locale, $object_type, $object_id, $field_key ),
			self::CACHE_GROUP
		);
	}
}
