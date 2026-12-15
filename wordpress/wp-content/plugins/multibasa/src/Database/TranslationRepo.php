<?php
/**
 * Repository for cached translations ({prefix}mlbs_translations) with WP Object Cache
 * and strict protection for manually edited rows (is_manual = 1).
 *
 * @package MultiBasa\Database
 */

declare(strict_types=1);

namespace MultiBasa\Database;

use MultiBasa\Core\Roles;
use MultiBasa\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TranslationRepo {

	private const CACHE_GROUP            = 'mlbs_translations';
	private const CACHE_TTL              = 3600;
	private const VISUAL_FIELD_KEY_REGEX = '^[a-z0-9]+__[a-zA-Z0-9_-]{1,64}$';

	public const LEGACY_HTML_MIGRATION_OPTION         = 'mlbs_legacy_html_sanitized_version';
	public const LEGACY_HTML_MIGRATION_CURSOR_OPTION  = 'mlbs_legacy_html_sanitized_cursor';
	public const LEGACY_HTML_MIGRATION_LOCK_TRANSIENT = 'mlbs_legacy_html_migration_lock';
	public const LEGACY_HTML_MIGRATION_VERSION        = '1.0.0';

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
	 * @param string $object_type   Object type ('post', 'term', 'menu_item', 'elementor', 'string').
	 * @param int    $object_id     WordPress object ID (0 for generic strings).
	 * @param string $field_key     Field identifier (e.g., 'post_title', 'post_content').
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

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE source_hash = %s AND target_locale = %s AND object_type = %s AND object_id = %d AND field_key = %s LIMIT 1',
				$table,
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
	 * @param string $object_type   Object type (e.g., 'post', 'term', 'elementor').
	 * @param int    $object_id     Object ID.
	 * @param string $target_locale Target locale.
	 * @return array<string, array<string, mixed>>
	 */
	public function get_for_object( string $object_type, int $object_id, string $target_locale ): array {
		global $wpdb;
		$table = Schema::translations_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE object_type = %s AND object_id = %d AND target_locale = %s ORDER BY id DESC',
				$table,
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
	 * Fetch all stored `object_type = 'option'` translations for one locale in a single query.
	 *
	 * Indexed as `[field_key][source_hash] => row` for O(1) exact-source lookup during frontend requests.
	 *
	 * @param string $target_locale Target locale (e.g., 'en_US').
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public function get_options_for_locale( string $target_locale ): array {
		$clean_loc = substr( trim( $target_locale ), 0, 16 );
		if ( '' === $clean_loc ) {
			return array();
		}

		$cache_key = 'options_map_' . $clean_loc;
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		if ( ! is_object( $wpdb ) ) {
			return array();
		}
		$table = Schema::translations_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT field_key, source_hash, translated_text, is_manual, status, updated_at
				FROM %i
				WHERE object_type = 'option' AND object_id = 0 AND target_locale = %s
				ORDER BY id DESC",
				$table,
				$clean_loc
			),
			ARRAY_A
		);

		$indexed = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$fk   = (string) ( $row['field_key'] ?? '' );
				$hash = (string) ( $row['source_hash'] ?? '' );
				if ( '' === $fk || '' === $hash ) {
					continue;
				}
				if ( ! isset( $indexed[ $fk ][ $hash ] ) ) {
					$indexed[ $fk ][ $hash ] = $row;
				}
			}
		}

		wp_cache_set( $cache_key, $indexed, self::CACHE_GROUP, self::CACHE_TTL );
		return $indexed;
	}

	/**
	 * Delete a specific field translation for an object and optional locale.
	 *
	 * @param string  $object_type   Object type.
	 * @param int     $object_id     Object ID.
	 * @param string  $field_key     Field key (e.g., 'post_title').
	 * @param ?string $target_locale Optional locale filter.
	 * @return int Deleted row count.
	 */
	public function delete_field_for_object( string $object_type, int $object_id, string $field_key, ?string $target_locale = null ): int {
		global $wpdb;
		$table       = Schema::translations_table();
		$clean_type  = sanitize_key( $object_type );
		$clean_id    = absint( $object_id );
		$clean_field = 'option' === $clean_type
			? substr( (string) ( preg_replace( '/[^a-zA-Z0-9_:|.\-]/', '', trim( $field_key ) ) ?? '' ), 0, 100 )
			: substr( (string) ( preg_replace( '/[^a-z0-9_:\-]/', '', strtolower( $field_key ) ) ?? '' ), 0, 100 );

		if ( '' === $clean_type || '' === $clean_field ) {
			return 0;
		}

		if ( null !== $target_locale && '' !== $target_locale ) {
			$clean_locale = substr( trim( $target_locale ), 0, 16 );
			// Capture matching source hashes before deleting so per-hash object cache entries are evicted too.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$hashes = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT source_hash FROM %i WHERE object_type = %s AND object_id = %d AND field_key = %s AND target_locale = %s',
					$table,
					$clean_type,
					$clean_id,
					$clean_field,
					$clean_locale
				)
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$deleted = $wpdb->query(
				$wpdb->prepare(
					'DELETE FROM %i WHERE object_type = %s AND object_id = %d AND field_key = %s AND target_locale = %s',
					$table,
					$clean_type,
					$clean_id,
					$clean_field,
					$clean_locale
				)
			);
			if ( is_array( $hashes ) ) {
				foreach ( $hashes as $h ) {
					wp_cache_delete( $this->make_cache_key( (string) $h, $clean_locale, $clean_type, $clean_id, $clean_field ), self::CACHE_GROUP );
				}
			}
			wp_cache_delete( "obj_{$clean_type}_{$clean_id}_{$clean_locale}", self::CACHE_GROUP );
			if ( 'option' === $clean_type ) {
				wp_cache_delete( 'options_map_' . $clean_locale, self::CACHE_GROUP );
			}
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT source_hash, target_locale FROM %i WHERE object_type = %s AND object_id = %d AND field_key = %s',
					$table,
					$clean_type,
					$clean_id,
					$clean_field
				),
				ARRAY_A
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$deleted = $wpdb->query(
				$wpdb->prepare(
					'DELETE FROM %i WHERE object_type = %s AND object_id = %d AND field_key = %s',
					$table,
					$clean_type,
					$clean_id,
					$clean_field
				)
			);
			if ( is_array( $existing_rows ) ) {
				foreach ( $existing_rows as $er ) {
					$loc = (string) ( $er['target_locale'] ?? '' );
					wp_cache_delete( $this->make_cache_key( (string) ( $er['source_hash'] ?? '' ), $loc, $clean_type, $clean_id, $clean_field ), self::CACHE_GROUP );
					wp_cache_delete( "obj_{$clean_type}_{$clean_id}_{$loc}", self::CACHE_GROUP );
					if ( 'option' === $clean_type && '' !== $loc ) {
						wp_cache_delete( 'options_map_' . $loc, self::CACHE_GROUP );
					}
				}
			}
		}

		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( self::CACHE_GROUP );
		}
		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Delete a translation row matched by exact source text hash (used by `site` and `widget` clear operations).
	 *
	 * @param string $source_text   Original source text.
	 * @param string $target_locale Target WP locale.
	 * @param string $object_type   Object type (`site`, `widget`, etc.).
	 * @param int    $object_id     Object ID.
	 * @param string $field_key     Field key.
	 * @return int Deleted row count.
	 */
	public function delete_by_source(
		string $source_text,
		string $target_locale,
		string $object_type,
		int $object_id,
		string $field_key
	): int {
		global $wpdb;
		$table        = Schema::translations_table();
		$clean_type   = sanitize_key( $object_type );
		$clean_id     = absint( $object_id );
		$clean_locale = substr( trim( $target_locale ), 0, 16 );
		$clean_field  = 'option' === $clean_type
			? substr( (string) ( preg_replace( '/[^a-zA-Z0-9_:|.\-]/', '', trim( $field_key ) ) ?? '' ), 0, 100 )
			: substr( (string) ( preg_replace( '/[^a-z0-9_:\-]/', '', strtolower( $field_key ) ) ?? '' ), 0, 100 );

		if ( '' === $clean_type || '' === $clean_field || '' === $clean_locale || '' === trim( $source_text ) ) {
			return 0;
		}
		$hash = $this->hash_text( $source_text );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE source_hash = %s AND target_locale = %s AND object_type = %s AND object_id = %d AND field_key = %s',
				$table,
				$hash,
				$clean_locale,
				$clean_type,
				$clean_id,
				$clean_field
			)
		);
		wp_cache_delete( $this->make_cache_key( $hash, $clean_locale, $clean_type, $clean_id, $clean_field ), self::CACHE_GROUP );
		wp_cache_delete( "obj_{$clean_type}_{$clean_id}_{$clean_locale}", self::CACHE_GROUP );
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( self::CACHE_GROUP );
		}
		return is_int( $deleted ) ? $deleted : 0;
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

		$object_type   = sanitize_key( (string) ( $data['object_type'] ?? 'string' ) );
		$object_id     = absint( $data['object_id'] ?? 0 );
		$raw_field_key = (string) ( $data['field_key'] ?? '' );
		// Preserve ':' delimiter for archive field keys (`{slug}:label` / `{slug}:description`),
		// and preserve case + '|' + '.' for `object_type = 'option'` keys (`CookieLawInfo-0.9|notify_message`).
		$field_key       = 'option' === $object_type
			? substr( (string) ( preg_replace( '/[^a-zA-Z0-9_:|.\-]/', '', trim( $raw_field_key ) ) ?? '' ), 0, 100 )
			: substr( (string) ( preg_replace( '/[^a-z0-9_:\-]/', '', strtolower( $raw_field_key ) ) ?? '' ), 0, 100 );
		$source_locale   = substr( (string) ( $data['source_locale'] ?? 'id_ID' ), 0, 16 );
		$target_locale   = substr( (string) ( $data['target_locale'] ?? '' ), 0, 16 );
		$source_text     = (string) ( $data['source_text'] ?? '' );
		$translated_text = (string) ( $data['translated_text'] ?? '' );
		$status          = in_array( (string) ( $data['status'] ?? 'published' ), array( 'published', 'draft', 'outdated' ), true )
			? (string) ( $data['status'] ?? 'published' )
			: 'published';
		$is_manual       = ! empty( $data['is_manual'] ) ? 1 : 0;
		$provider        = substr( sanitize_key( (string) ( $data['provider'] ?? '' ) ), 0, 32 );
		$is_import       = ! empty( $data['is_import'] );
		$author_uid      = array_key_exists( 'user_id', $data ) && null !== $data['user_id'] ? (int) $data['user_id'] : null;
		// Expanded secondary-HTML allowlist (https sandboxed iframe/forms/SVG) is ONLY permitted for
		// human manual saves authored by a user with `unfiltered_html` — NEVER for AI providers or imports.
		$allow_unfiltered = (
			1 === $is_manual
			&& 'manual' === $provider
			&& ! $is_import
			&& \MultiBasa\Frontend\OutputFilter::user_can_unfiltered_html( $author_uid )
		);
		$translated_text  = self::sanitize_translation_text( $object_type, $field_key, $source_text, $translated_text, $allow_unfiltered );
		$source_hash      = $this->hash_text( $source_text );

		if ( '' === $target_locale || '' === $source_text ) {
			return false;
		}

		// Check existing row for manual lock protection (either exact hash or same object+field).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT id, is_manual, source_hash FROM %i WHERE target_locale = %s AND object_type = %s AND object_id = %d AND field_key = %s AND (source_hash = %s OR object_id > 0) ORDER BY id DESC LIMIT 1',
				$table,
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
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						'DELETE FROM %i WHERE source_hash = %s AND target_locale = %s AND object_type = %s AND object_id = %d AND field_key = %s AND id != %d',
						$table,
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
			if ( 'option' === $object_type ) {
				wp_cache_delete( 'options_map_' . $target_locale, self::CACHE_GROUP );
			}

			return false !== $updated;
		}

		// Atomic INSERT ... ON DUPLICATE KEY UPDATE prevents uniq_hash_locale_ctx race collisions
		// during concurrent queue ticks while preserving existing is_manual = 1 locks.
		$force_int = $force_overwrite_manual ? 1 : 0;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (object_type, object_id, field_key, source_locale, target_locale, source_hash, source_text, translated_text, status, is_manual, provider)
				VALUES (%s, %d, %s, %s, %s, %s, %s, %s, %s, %d, %s)
				ON DUPLICATE KEY UPDATE
					source_locale = IF(is_manual = 1 AND %d = 0 AND %d = 0, source_locale, VALUES(source_locale)),
					source_text = IF(is_manual = 1 AND %d = 0 AND %d = 0, source_text, VALUES(source_text)),
					translated_text = IF(is_manual = 1 AND %d = 0 AND %d = 0, translated_text, VALUES(translated_text)),
					status = IF(is_manual = 1 AND %d = 0 AND %d = 0, status, VALUES(status)),
					is_manual = IF(is_manual = 1 AND %d = 0 AND %d = 0, is_manual, VALUES(is_manual)),
					provider = IF(is_manual = 1 AND %d = 0 AND %d = 0, provider, VALUES(provider))',
				$table,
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
		if ( 'option' === $object_type ) {
			wp_cache_delete( 'options_map_' . $target_locale, self::CACHE_GROUP );
		}

		return false !== $inserted;
	}

	/**
	 * Sanitize every value before it crosses into the translations table.
	 * This protects rows written by AI providers, imports, and future callers,
	 * not only the current REST editor boundary.
	 *
	 * @param string $object_type           Object type (`post`, `term`, `elementor`, `visual_string`, etc.).
	 * @param string $field_key             Field key (`post_content`, `post_excerpt`, `post_title`, etc.).
	 * @param string $source_text           Original source text.
	 * @param string $translated_text       Candidate translated text.
	 * @param bool   $allow_unfiltered_html True ONLY for manual saves authored by a user holding `unfiltered_html`.
	 *                                      Always false for AI API outputs, imports, and users without `unfiltered_html`.
	 * @return string
	 */
	public static function sanitize_translation_text(
		string $object_type,
		string $field_key,
		string $source_text,
		string $translated_text,
		bool $allow_unfiltered_html = false
	): string {
		if ( '' === $translated_text ) {
			return $translated_text;
		}
		if ( 'option' === $object_type ) {
			return \MultiBasa\Compat\AdminTextTranslator::sanitize_option_translation( $source_text, $translated_text );
		}
		if ( 'post' === $object_type && 'slug' === $field_key ) {
			return \MultiBasa\Frontend\SlugRouter::sanitize_unicode_slug( $translated_text );
		}
		if ( 'seo' === $object_type ) {
			if ( str_contains( $field_key, 'desc' ) ) {
				return function_exists( 'sanitize_textarea_field' )
					? sanitize_textarea_field( $translated_text )
					: strip_tags( $translated_text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
			}
			return function_exists( 'sanitize_text_field' )
				? sanitize_text_field( $translated_text )
				: strip_tags( $translated_text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
		}
		if ( 'elementor' === $object_type ) {
			if ( 'strings_map' === $field_key ) {
				$decoded = json_decode( $translated_text, true );
				if ( is_array( $decoded ) ) {
					$sanitized_map = array();
					foreach ( $decoded as $path => $val ) {
						if ( ! is_scalar( $val ) ) {
							continue;
						}
						$str_val = (string) $val;
						if ( str_contains( $str_val, '<' ) ) {
							$sanitized_map[ (string) $path ] = function_exists( 'wp_kses_post' )
								? wp_kses_post( $str_val )
								: strip_tags( $str_val ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
						} else {
							$sanitized_map[ (string) $path ] = function_exists( 'sanitize_textarea_field' )
								? sanitize_textarea_field( $str_val )
								: trim( $str_val );
						}
					}
					return function_exists( 'wp_json_encode' )
						? (string) wp_json_encode( $sanitized_map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
						// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Pure-PHP fallback outside WP runtime.
						: (string) json_encode( $sanitized_map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
				}
			}
			if ( str_contains( $translated_text, '<' ) || (bool) preg_match( '/<\/?[a-z][^>]*>/i', $source_text ) ) {
				return function_exists( 'wp_kses_post' )
					? wp_kses_post( $translated_text )
					: strip_tags( $translated_text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
			}
			return function_exists( 'sanitize_textarea_field' )
				? sanitize_textarea_field( $translated_text )
				: trim( $translated_text );
		}

		$html_fields = array(
			'post_content', 'post_excerpt', 'comment_content', 'description', 'content',
			'variation_description', 'body',
		);
		if ( 'post' === $object_type && in_array( $field_key, array( 'post_content', 'post_excerpt' ), true ) ) {
			if ( $allow_unfiltered_html ) {
				return \MultiBasa\Frontend\OutputFilter::sanitize_secondary_html( $translated_text );
			}
			return function_exists( 'wp_kses_post' )
				? wp_kses_post( $translated_text )
				: strip_tags( $translated_text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
		}
		$source_has_html = (bool) preg_match( '/<\/?[a-z][^>]*>/i', $source_text );
		$is_html         = in_array( $field_key, $html_fields, true )
			|| ( 'post_meta' === $object_type && ( $source_has_html || str_contains( $translated_text, '<' ) ) )
			|| ( 'visual_string' === $object_type && $source_has_html );

		if ( $is_html ) {
			return function_exists( 'wp_kses_post' ) ? wp_kses_post( $translated_text ) : strip_tags( $translated_text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
		}

		$plain = function_exists( 'wp_strip_all_tags' )
			? wp_strip_all_tags( $translated_text )
			: strip_tags( $translated_text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
		return function_exists( 'sanitize_textarea_field' ) ? sanitize_textarea_field( $plain ) : $plain;
	}

	/**
	 * Trigger the one-time batched migration that re-sanitizes legacy stored translation rows
	 * containing `<iframe`, `<form`, `<input`, `<select`, `<textarea`, `<button`, or `<svg`
	 * with `wp_kses_post()` because historical rows did not record whether their author held `unfiltered_html`.
	 *
	 * Controlled by `mlbs_legacy_html_sanitized_version` so completed sites incur zero DB queries.
	 *
	 * @return void
	 */
	public function maybe_run_legacy_html_migration(): void {
		if ( ! function_exists( 'get_option' ) || ! function_exists( 'update_option' ) || ! function_exists( 'wp_kses_post' ) ) {
			return;
		}
		$done = (string) get_option( self::LEGACY_HTML_MIGRATION_OPTION, '' );
		if ( '' !== $done && version_compare( $done, self::LEGACY_HTML_MIGRATION_VERSION, '>=' ) ) {
			return;
		}
		$this->run_legacy_html_migration_batch( 200, 25 );
	}

	/**
	 * Execute up to `$max_batches` sequential cursor-paginated batches of legacy HTML re-sanitization.
	 *
	 * @param int $batch_size  Maximum rows processed per SQL batch.
	 * @param int $max_batches Maximum batches per call (prevents request timeouts on large tables).
	 * @return array{completed: bool, scanned: int, updated: int, last_id: int}
	 */
	public function run_legacy_html_migration_batch( int $batch_size = 200, int $max_batches = 25 ): array {
		global $wpdb;
		$batch_size  = max( 1, min( 1000, $batch_size ) );
		$max_batches = max( 1, min( 100, $max_batches ) );
		$scanned     = 0;
		$updated     = 0;
		$last_id     = function_exists( 'get_option' ) ? max( 0, (int) get_option( self::LEGACY_HTML_MIGRATION_CURSOR_OPTION, 0 ) ) : 0;

		if ( ! is_object( $wpdb ) || ! function_exists( 'wp_kses_post' ) ) {
			return array(
				'completed' => false,
				'scanned'   => 0,
				'updated'   => 0,
				'last_id'   => $last_id,
			);
		}

		if ( function_exists( 'get_transient' ) && get_transient( self::LEGACY_HTML_MIGRATION_LOCK_TRANSIENT ) ) {
			return array(
				'completed' => false,
				'scanned'   => 0,
				'updated'   => 0,
				'last_id'   => $last_id,
			);
		}
		if ( function_exists( 'set_transient' ) ) {
			set_transient( self::LEGACY_HTML_MIGRATION_LOCK_TRANSIENT, 1, 60 );
		}

		$completed = false;
		$table     = Schema::translations_table();
		$like_tags = array(
			'%' . $wpdb->esc_like( '<iframe' ) . '%',
			'%' . $wpdb->esc_like( '<form' ) . '%',
			'%' . $wpdb->esc_like( '<input' ) . '%',
			'%' . $wpdb->esc_like( '<select' ) . '%',
			'%' . $wpdb->esc_like( '<textarea' ) . '%',
			'%' . $wpdb->esc_like( '<button' ) . '%',
			'%' . $wpdb->esc_like( '<svg' ) . '%',
		);

		try {
			// Verify table exists before querying (safe during early activation/multisite edge cases).
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
				return array(
					'completed' => false,
					'scanned'   => 0,
					'updated'   => 0,
					'last_id'   => $last_id,
				);
			}

			for ( $batch = 0; $batch < $max_batches; $batch++ ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT id, object_type, field_key, translated_text
						FROM %i
						WHERE id > %d
						  AND object_type IN ('post','post_meta','comment','term','user','visual_string','archive','widget','elementor')
						  AND (
							LOWER(translated_text) LIKE %s
							OR LOWER(translated_text) LIKE %s
							OR LOWER(translated_text) LIKE %s
							OR LOWER(translated_text) LIKE %s
							OR LOWER(translated_text) LIKE %s
							OR LOWER(translated_text) LIKE %s
							OR LOWER(translated_text) LIKE %s
						  )
						ORDER BY id ASC
						LIMIT %d",
						$table,
						$last_id,
						$like_tags[0],
						$like_tags[1],
						$like_tags[2],
						$like_tags[3],
						$like_tags[4],
						$like_tags[5],
						$like_tags[6],
						$batch_size
					),
					ARRAY_A
				);

				if ( ! is_array( $rows ) || empty( $rows ) ) {
					$completed = true;
					break;
				}

				foreach ( $rows as $row ) {
					$row_id  = (int) ( $row['id'] ?? 0 );
					$last_id = max( $last_id, $row_id );
					++$scanned;

					$otype = (string) ( $row['object_type'] ?? '' );
					$fkey  = (string) ( $row['field_key'] ?? '' );
					$raw   = (string) ( $row['translated_text'] ?? '' );

					if ( 'elementor' === $otype && 'strings_map' === $fkey ) {
						$clean = self::sanitize_translation_text( 'elementor', 'strings_map', '', $raw, false );
					} else {
						$clean = wp_kses_post( $raw );
					}

					if ( $clean !== $raw && $row_id > 0 ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$res = $wpdb->update(
							$table,
							array( 'translated_text' => $clean ),
							array( 'id' => $row_id ),
							array( '%s' ),
							array( '%d' )
						);
						if ( false !== $res ) {
							++$updated;
						}
					}
				}

				if ( function_exists( 'update_option' ) ) {
					update_option( self::LEGACY_HTML_MIGRATION_CURSOR_OPTION, $last_id, false );
				}

				if ( count( $rows ) < $batch_size ) {
					$completed = true;
					break;
				}
			}

			if ( $updated > 0 && function_exists( 'wp_cache_flush_group' ) ) {
				wp_cache_flush_group( self::CACHE_GROUP );
			}

			if ( $completed ) {
				if ( function_exists( 'update_option' ) ) {
					update_option( self::LEGACY_HTML_MIGRATION_OPTION, self::LEGACY_HTML_MIGRATION_VERSION, false );
				}
				if ( function_exists( 'delete_option' ) ) {
					delete_option( self::LEGACY_HTML_MIGRATION_CURSOR_OPTION );
				}
			}
		} finally {
			if ( function_exists( 'delete_transient' ) ) {
				delete_transient( self::LEGACY_HTML_MIGRATION_LOCK_TRANSIENT );
			}
		}

		return array(
			'completed' => $completed,
			'scanned'   => $scanned,
			'updated'   => $updated,
			'last_id'   => $last_id,
		);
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
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$deleted = $wpdb->query(
				$wpdb->prepare(
					'DELETE FROM %i WHERE object_type = %s AND object_id = %d AND target_locale = %s',
					$table,
					$object_type,
					$object_id,
					$target_locale
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$deleted = $wpdb->query(
				$wpdb->prepare(
					'DELETE FROM %i WHERE object_type = %s AND object_id = %d',
					$table,
					$object_type,
					$object_id
				)
			);
		}

		wp_cache_flush_group( self::CACHE_GROUP );
		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Purge cached translations globally or for specific target locales.
	 *
	 * Deletes stored rows across all object types (`post`, `post_meta`, `visual_string`,
	 * `elementor`, `term`, `comment`, `user`, `archive`, `site`, `widget`, `media`, etc.)
	 * matching the requested target locales.
	 *
	 * @param bool               $include_manual Whether to delete manually edited rows and Live Editor meta tags as well.
	 * @param array<int, string> $locales        Optional list of target WP locales to delete (empty = all locales).
	 * @return int Deleted row count.
	 */
	public function purge( bool $include_manual = false, array $locales = array() ): int {
		global $wpdb;
		$table = Schema::translations_table();

		$clean_locales = array();
		foreach ( $locales as $raw_loc ) {
			$loc = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $raw_loc ) ) ?? '';
			if ( '' !== $loc ) {
				$clean_locales[ $loc ] = $loc;
			}
		}
		$clean_locales = array_values( $clean_locales );

		if ( ! empty( $clean_locales ) ) {
			$deleted = 0;
			foreach ( $clean_locales as $loc ) {
				if ( $include_manual ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$res = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE target_locale = %s', $table, $loc ) );
				} else {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$res = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE target_locale = %s AND is_manual = %d', $table, $loc, 0 ) );
				}
				if ( is_int( $res ) && $res > 0 ) {
					$deleted += $res;
				}
				if ( function_exists( 'wp_cache_set' ) ) {
					wp_cache_set( 'vs_ver_' . $loc, (string) microtime( true ), self::CACHE_GROUP, self::CACHE_TTL );
				}
			}
		} elseif ( $include_manual ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i', $table ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE is_manual = %d', $table, 0 ) );
		}

		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( self::CACHE_GROUP );
		}

		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Return per-locale row breakdown (total, AI, and manual/Live Editor entries)
	 * for selective translation deletion in Admin UI.
	 *
	 * @return array<string, array{total: int, ai: int, manual: int}>
	 */
	public function get_purge_locale_stats(): array {
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return array();
		}
		$table = Schema::translations_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT target_locale, COUNT(*) AS total_cnt, SUM(CASE WHEN is_manual = 1 THEN 1 ELSE 0 END) AS manual_cnt FROM %i GROUP BY target_locale',
				$table
			),
			ARRAY_A
		);

		$out = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $r ) {
				$loc = (string) ( $r['target_locale'] ?? '' );
				if ( '' === $loc ) {
					continue;
				}
				$total       = (int) ( $r['total_cnt'] ?? 0 );
				$manual      = (int) ( $r['manual_cnt'] ?? 0 );
				$out[ $loc ] = array(
					'total'  => $total,
					'ai'     => max( 0, $total - $manual ),
					'manual' => $manual,
				);
			}
		}

		return $out;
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

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE object_type = 'visual_string' AND target_locale = %s AND status = 'published' AND (field_key LIKE %s OR field_key LIKE %s) ORDER BY id ASC",
				$table,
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

		// Per-page overrides always win over any optional global visual string (use array union `+` so numeric string keys like "2" are never renumbered).
		$merged = $page_map + $global_map;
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
		if ( '' === $src || '' === $target_locale || '' === trim( $translated_text ) ) {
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
	 * Delete a visual string override by exact source text and scope (`page_key` or `global`).
	 *
	 * @param string $source_text   Original source text.
	 * @param string $target_locale Target WP locale.
	 * @param string $page_key      Page key (ignored when `$is_global` is true).
	 * @param bool   $is_global     Whether to delete the global scope row.
	 * @return int Deleted row count.
	 */
	public function delete_visual_string_by_source(
		string $source_text,
		string $target_locale,
		string $page_key,
		bool $is_global = false
	): int {
		$src = trim( $source_text );
		if ( '' === $src || '' === $target_locale ) {
			return 0;
		}
		$safe_scope = $is_global ? 'global' : ( preg_replace( '/[^a-zA-Z0-9_-]/', '', $page_key ) ?? 'u0' );
		$field_key  = strtolower( $safe_scope ) . '__' . substr( $this->hash_text( $src ), 0, 24 );
		$deleted    = $this->delete_field_for_object( 'visual_string', 0, $field_key, $target_locale );

		$safe_page = preg_replace( '/[^a-zA-Z0-9_-]/', '', $page_key ) ?? 'u0';
		$ver       = (string) wp_cache_get( 'vs_ver_' . $target_locale, self::CACHE_GROUP );
		wp_cache_delete( 'vs_' . md5( $target_locale . '|' . $safe_page . '|' . $ver ), self::CACHE_GROUP );
		if ( $is_global ) {
			wp_cache_set( 'vs_ver_' . $target_locale, (string) microtime( true ), self::CACHE_GROUP, self::CACHE_TTL );
		}
		return $deleted;
	}

	/**
	 * Fetch a single `visual_string` row by primary key ID.
	 *
	 * @param int $id Translation row ID.
	 * @return ?array<string, mixed>
	 */
	public function get_visual_string_by_id( int $id ): ?array {
		if ( $id <= 0 ) {
			return null;
		}
		global $wpdb;
		$table = Schema::translations_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, object_type, object_id, field_key, source_locale, target_locale, source_text, translated_text, is_manual, provider, updated_at
				FROM %i
				WHERE id = %d AND object_type = 'visual_string'
				LIMIT 1",
				$table,
				$id
			),
			ARRAY_A
		);
		if ( ! is_array( $row ) || 'visual_string' !== (string) ( $row['object_type'] ?? '' ) ) {
			return null;
		}
		return $row;
	}

	/**
	 * Filter raw visual scope prefixes down to strictly valid, object-authorized scopes for the active/given user.
	 * Bulk-primes WordPress post and term caches before per-object authorization checks to avoid N+1 queries.
	 *
	 * @param array<int, string> $raw_scopes Candidate scope prefixes from database.
	 * @param ?int               $user_id    Optional explicit user ID (null = current request user).
	 * @return array<int, string>
	 */
	private function filter_authorized_visual_scopes( array $raw_scopes, ?int $user_id = null ): array {
		$parsed_scopes = array();
		$post_ids      = array();
		$term_ids      = array();

		foreach ( $raw_scopes as $raw ) {
			$parsed = Roles::parse_visual_scope( (string) $raw, false );
			if ( null === $parsed ) {
				continue;
			}
			$scope_key = $parsed['scope'];
			if ( isset( $parsed_scopes[ $scope_key ] ) ) {
				continue;
			}
			$parsed_scopes[ $scope_key ] = $parsed;
			if ( 'post' === $parsed['type'] && $parsed['object_id'] > 0 ) {
				$post_ids[] = (int) $parsed['object_id'];
			} elseif ( 'term' === $parsed['type'] && $parsed['object_id'] > 0 ) {
				$term_ids[] = (int) $parsed['object_id'];
			}
		}

		if ( ! empty( $post_ids ) && function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( array_values( array_unique( $post_ids ) ), false, false );
		}
		if ( ! empty( $term_ids ) && function_exists( '_prime_term_caches' ) ) {
			_prime_term_caches( array_values( array_unique( $term_ids ) ), false );
		}

		$authorized = array();
		$has_global = false;
		foreach ( $parsed_scopes as $scope_key => $parsed ) {
			$allowed = null !== $user_id
				? Roles::can_user_manage_visual_scope( $user_id, $scope_key, false )
				: Roles::can_manage_visual_scope( $scope_key, false );
			if ( ! $allowed ) {
				continue;
			}
			if ( 'global' === $scope_key ) {
				$has_global = true;
				continue;
			}
			$authorized[] = $scope_key;
		}

		sort( $authorized, SORT_STRING );
		if ( $has_global ) {
			array_unshift( $authorized, 'global' );
		}

		return $authorized;
	}

	/**
	 * List saved visual strings (`object_type = 'visual_string'`) strictly filtered to scopes the user
	 * is authorized to access, keeping items, total count, pages, and scope options 100% consistent.
	 *
	 * @param string $target_locale Optional target locale filter (empty = all).
	 * @param string $search        Optional keyword filter matching source or translated text.
	 * @param string $scope         'all' | 'global' | 'page' | specific authorized page_key prefix (e.g. 'p12').
	 * @param int    $page          1-based page number.
	 * @param int    $per_page      Items per page (max 100).
	 * @param ?int   $user_id       Optional explicit user ID (null = current request user).
	 * @return array{items: array<int, array<string, mixed>>, total: int, pages: int, page: int, scopes: array<int, string>}
	 */
	public function list_visual_strings_paginated(
		string $target_locale = '',
		string $search = '',
		string $scope = 'all',
		int $page = 1,
		int $per_page = 30,
		?int $user_id = null
	): array {
		$page     = max( 1, $page );
		$per_page = max( 1, min( 100, $per_page ) );

		$has_base_cap = null !== $user_id ? Roles::can_user_translate( $user_id ) : Roles::can_translate();
		if ( ! $has_base_cap ) {
			return array(
				'items'  => array(),
				'total'  => 0,
				'pages'  => 1,
				'page'   => $page,
				'scopes' => array(),
			);
		}

		global $wpdb;
		$table  = Schema::translations_table();
		$offset = ( $page - 1 ) * $per_page;

		// Discover distinct well-formed scope prefixes first, then enforce object-level RBAC before counting/querying rows.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$raw_keys = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT SUBSTRING_INDEX(field_key, '__', 1) AS scope_prefix
				FROM %i
				WHERE object_type = 'visual_string'
				  AND CONVERT(field_key USING utf8mb4) COLLATE utf8mb4_bin REGEXP CONVERT(%s USING utf8mb4) COLLATE utf8mb4_bin
				  AND LOCATE('__', SUBSTRING(field_key, LOCATE('__', field_key) + 2)) = 0
				ORDER BY scope_prefix ASC",
				$table,
				self::VISUAL_FIELD_KEY_REGEX
			)
		);

		$authorized_scopes = $this->filter_authorized_visual_scopes(
			is_array( $raw_keys ) ? $raw_keys : array(),
			$user_id
		);
		$visible_scopes    = array_slice( $authorized_scopes, 0, 200 );

		$raw_scope = trim( $scope );
		if ( '' === $raw_scope || 'all' === $raw_scope ) {
			$query_scopes = $authorized_scopes;
		} elseif ( 'global' === $raw_scope ) {
			$query_scopes = in_array( 'global', $authorized_scopes, true ) ? array( 'global' ) : array();
		} elseif ( 'page' === $raw_scope ) {
			$query_scopes = array_values(
				array_filter(
					$authorized_scopes,
					static fn( string $s ): bool => 'global' !== $s
				)
			);
		} else {
			$parsed_req   = Roles::parse_visual_scope( $raw_scope, false );
			$query_scopes = ( null !== $parsed_req && in_array( $parsed_req['scope'], $authorized_scopes, true ) )
				? array( $parsed_req['scope'] )
				: array();
		}

		if ( empty( $query_scopes ) ) {
			return array(
				'items'  => array(),
				'total'  => 0,
				'pages'  => 1,
				'page'   => $page,
				'scopes' => $visible_scopes,
			);
		}

		$scopes_csv  = implode( ',', $query_scopes );
		$loc_filter  = trim( $target_locale );
		$search_raw  = trim( $search );
		$search_like = '' !== $search_raw ? '%' . $wpdb->esc_like( $search_raw ) . '%' : '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i
				WHERE object_type = 'visual_string'
				  AND (%s = '' OR target_locale = %s)
				  AND CONVERT(field_key USING utf8mb4) COLLATE utf8mb4_bin REGEXP CONVERT(%s USING utf8mb4) COLLATE utf8mb4_bin
				  AND LOCATE('__', SUBSTRING(field_key, LOCATE('__', field_key) + 2)) = 0
				  AND FIND_IN_SET(SUBSTRING_INDEX(field_key, '__', 1), %s) > 0
				  AND (%s = '' OR source_text LIKE %s OR translated_text LIKE %s)",
				$table,
				$loc_filter,
				$loc_filter,
				self::VISUAL_FIELD_KEY_REGEX,
				$scopes_csv,
				$search_raw,
				$search_like,
				$search_like
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, field_key, source_locale, target_locale, source_text, translated_text, is_manual, provider, updated_at
				FROM %i
				WHERE object_type = 'visual_string'
				  AND (%s = '' OR target_locale = %s)
				  AND CONVERT(field_key USING utf8mb4) COLLATE utf8mb4_bin REGEXP CONVERT(%s USING utf8mb4) COLLATE utf8mb4_bin
				  AND LOCATE('__', SUBSTRING(field_key, LOCATE('__', field_key) + 2)) = 0
				  AND FIND_IN_SET(SUBSTRING_INDEX(field_key, '__', 1), %s) > 0
				  AND (%s = '' OR source_text LIKE %s OR translated_text LIKE %s)
				ORDER BY updated_at DESC, id DESC
				LIMIT %d OFFSET %d",
				$table,
				$loc_filter,
				$loc_filter,
				self::VISUAL_FIELD_KEY_REGEX,
				$scopes_csv,
				$search_raw,
				$search_like,
				$search_like,
				$per_page,
				$offset
			),
			ARRAY_A
		);

		$items = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $r ) {
				$fk     = (string) ( $r['field_key'] ?? '' );
				$parsed = Roles::parse_visual_scope( $fk, true );
				if ( null === $parsed ) {
					continue;
				}
				$allowed = null !== $user_id
					? Roles::can_user_manage_visual_scope( $user_id, $fk, true )
					: Roles::can_manage_visual_scope( $fk, true );
				if ( ! $allowed ) {
					continue;
				}
				$skey    = $parsed['scope'];
				$items[] = array(
					'id'              => (int) ( $r['id'] ?? 0 ),
					'field_key'       => $fk,
					'page_key'        => $skey,
					'is_global'       => 'global' === $skey,
					'source_locale'   => (string) ( $r['source_locale'] ?? '' ),
					'target_locale'   => (string) ( $r['target_locale'] ?? '' ),
					'source_text'     => (string) ( $r['source_text'] ?? '' ),
					'translated_text' => (string) ( $r['translated_text'] ?? '' ),
					'is_manual'       => 1 === (int) ( $r['is_manual'] ?? 0 ),
					'provider'        => (string) ( $r['provider'] ?? 'manual' ),
					'updated_at'      => (string) ( $r['updated_at'] ?? '' ),
				);
			}
		}

		return array(
			'items'  => $items,
			'total'  => $total,
			'pages'  => max( 1, (int) ceil( $total / $per_page ) ),
			'page'   => $page,
			'scopes' => $visible_scopes,
		);
	}

	/**
	 * Update an existing visual string row by ID after verifying record existence, `visual_string` type,
	 * and object-level scope authorization from its stored database `field_key`.
	 *
	 * @param int    $id              Row ID.
	 * @param string $translated_text New translated text.
	 * @param ?int   $user_id         Optional explicit user ID (null = current request user).
	 * @return bool
	 */
	public function update_visual_string_by_id( int $id, string $translated_text, ?int $user_id = null ): bool {
		if ( $id <= 0 ) {
			return false;
		}
		$row = $this->get_visual_string_by_id( $id );
		if ( null === $row || 'visual_string' !== (string) ( $row['object_type'] ?? '' ) ) {
			return false;
		}

		$field_key  = (string) ( $row['field_key'] ?? '' );
		$authorized = null !== $user_id
			? ( Roles::can_user_translate( $user_id ) && Roles::can_user_manage_visual_scope( $user_id, $field_key, true ) )
			: ( Roles::can_translate() && Roles::can_manage_visual_scope( $field_key, true ) );
		if ( ! $authorized ) {
			return false;
		}

		$clean_text = self::sanitize_translation_text(
			'visual_string',
			'',
			(string) ( $row['source_text'] ?? '' ),
			$translated_text
		);
		if ( '' === trim( $clean_text ) ) {
			return false;
		}

		global $wpdb;
		$table = Schema::translations_table();
		$now   = function_exists( 'current_time' ) ? current_time( 'mysql', true ) : gmdate( 'Y-m-d H:i:s' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$table,
			array(
				'translated_text' => $clean_text,
				'is_manual'       => 1,
				'provider'        => 'manual',
				'status'          => 'published',
				'updated_at'      => $now,
			),
			array(
				'id'          => $id,
				'object_type' => 'visual_string',
			),
			array( '%s', '%d', '%s', '%s', '%s' ),
			array( '%d', '%s' )
		);

		$locale = (string) ( $row['target_locale'] ?? '' );
		if ( '' !== $locale ) {
			wp_cache_set( 'vs_ver_' . $locale, (string) microtime( true ), self::CACHE_GROUP, self::CACHE_TTL );
		}
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( self::CACHE_GROUP );
		}
		return false !== $updated;
	}

	/**
	 * Delete a visual string override row by ID after verifying record existence, `visual_string` type,
	 * and object-level scope authorization from its stored database `field_key`.
	 *
	 * @param int  $id      Row ID.
	 * @param ?int $user_id Optional explicit user ID (null = current request user).
	 * @return bool
	 */
	public function delete_visual_string_by_id( int $id, ?int $user_id = null ): bool {
		if ( $id <= 0 ) {
			return false;
		}
		$row = $this->get_visual_string_by_id( $id );
		if ( null === $row || 'visual_string' !== (string) ( $row['object_type'] ?? '' ) ) {
			return false;
		}

		$field_key  = (string) ( $row['field_key'] ?? '' );
		$authorized = null !== $user_id
			? ( Roles::can_user_translate( $user_id ) && Roles::can_user_manage_visual_scope( $user_id, $field_key, true ) )
			: ( Roles::can_translate() && Roles::can_manage_visual_scope( $field_key, true ) );
		if ( ! $authorized ) {
			return false;
		}

		global $wpdb;
		$table = Schema::translations_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete(
			$table,
			array(
				'id'          => $id,
				'object_type' => 'visual_string',
			),
			array( '%d', '%s' )
		);

		$locale = (string) ( $row['target_locale'] ?? '' );
		if ( '' !== $locale ) {
			wp_cache_set( 'vs_ver_' . $locale, (string) microtime( true ), self::CACHE_GROUP, self::CACHE_TTL );
		}
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( self::CACHE_GROUP );
		}
		return false !== $deleted && $deleted > 0;
	}

	/**
	 * Fetch paginated author-biography translation rows owned by a WordPress user ID for GDPR Export.
	 *
	 * @param int $user_id  WordPress user ID.
	 * @param int $page     One-based batch page number.
	 * @param int $per_page Rows per page.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_user_translations_for_export( int $user_id, int $page = 1, int $per_page = 100 ): array {
		if ( $user_id <= 0 ) {
			return array();
		}
		global $wpdb;
		$table  = Schema::translations_table();
		$limit  = max( 1, min( 250, $per_page ) );
		$offset = ( max( 1, $page ) - 1 ) * $limit;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, field_key, source_locale, target_locale, source_text, translated_text, updated_at
				FROM %i
				WHERE object_type = 'user' AND object_id = %d
				ORDER BY id ASC
				LIMIT %d OFFSET %d",
				$table,
				$user_id,
				$limit,
				$offset
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Permanently delete translated author-biography rows belonging to a WordPress user ID for GDPR Erasure.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return int Number of deleted translation rows.
	 */
	public function delete_user_translations( int $user_id ): int {
		if ( $user_id <= 0 ) {
			return 0;
		}
		global $wpdb;
		$table = Schema::translations_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete(
			$table,
			array(
				'object_type' => 'user',
				'object_id'   => $user_id,
			),
			array( '%s', '%d' )
		);

		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( self::CACHE_GROUP );
		}

		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Export stored translations for a target locale in JSON, CSV (RFC 4180 + formula guard), or XLIFF 1.2.
	 *
	 * @param string $target_locale Target locale (empty = all target locales).
	 * @param string $format        'json' | 'csv' | 'xliff'.
	 * @param string $scope         'all' | 'posts' | 'visual_strings' | 'manual_only'.
	 * @param string $source_locale Site source locale metadata.
	 * @return array{content: string, mime: string, filename: string, count: int, format: string}
	 */
	public function export_for_locale(
		string $target_locale = '',
		string $format = 'json',
		string $scope = 'all',
		string $source_locale = 'id_ID'
	): array {
		global $wpdb;
		$table      = Schema::translations_table();
		$loc_filter = trim( $target_locale );
		$scope_key  = in_array( $scope, array( 'all', 'posts', 'visual_strings', 'manual_only' ), true ) ? $scope : 'all';

		$obj_filter = match ( $scope_key ) {
			'posts'          => 'post',
			'seo'            => 'seo',
			'visual_strings' => 'visual_string',
			default          => '',
		};
		$manual_only = 'manual_only' === $scope_key ? 1 : 0;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT object_type, object_id, field_key, source_locale, target_locale, source_text, translated_text, is_manual, provider, status, updated_at
				FROM %i
				WHERE (%s = '' OR target_locale = %s)
				  AND (%s = '' OR object_type = %s)
				  AND (%d = 0 OR is_manual = 1)
				ORDER BY target_locale ASC, object_type ASC, object_id ASC, field_key ASC
				LIMIT 10000",
				$table,
				$loc_filter,
				$loc_filter,
				$obj_filter,
				$obj_filter,
				$manual_only
			),
			ARRAY_A
		);

		$clean_rows = is_array( $rows ) ? $rows : array();
		return self::serialize_export( $clean_rows, $format, $source_locale, $loc_filter );
	}

	/**
	 * Pure-PHP deterministic serializer for JSON, CSV (formula-guarded), and XLIFF 1.2 translation exports.
	 *
	 * @param array<int, array<string, mixed>> $rows          Translation DB rows.
	 * @param string                           $format        'json' | 'csv' | 'xliff'.
	 * @param string                           $source_locale Default source locale.
	 * @param string                           $target_locale Target locale filter (or empty for multi).
	 * @return array{content: string, mime: string, filename: string, count: int, format: string}
	 */
	public static function serialize_export(
		array $rows,
		string $format = 'json',
		string $source_locale = 'id_ID',
		string $target_locale = ''
	): array {
		$fmt      = in_array( strtolower( $format ), array( 'json', 'csv', 'xliff' ), true ) ? strtolower( $format ) : 'json';
		$loc_slug = '' !== $target_locale ? preg_replace( '/[^a-zA-Z0-9_-]/', '', $target_locale ) : 'all';
		$date_tag = gmdate( 'Ymd' );
		$entries  = array();

		foreach ( $rows as $r ) {
			$entries[] = array(
				'object_type'     => (string) ( $r['object_type'] ?? 'string' ),
				'object_id'       => (int) ( $r['object_id'] ?? 0 ),
				'field_key'       => (string) ( $r['field_key'] ?? '' ),
				'source_locale'   => (string) ( $r['source_locale'] ?? $source_locale ),
				'target_locale'   => (string) ( $r['target_locale'] ?? $target_locale ),
				'is_manual'       => 1 === (int) ( $r['is_manual'] ?? 0 ) ? 1 : 0,
				'source_text'     => (string) ( $r['source_text'] ?? '' ),
				'translated_text' => (string) ( $r['translated_text'] ?? '' ),
			);
		}

		if ( 'csv' === $fmt ) {
			$encode_cell = static function ( string $val ): string {
				if ( '' !== $val && in_array( $val[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
					$val = "'" . $val;
				}
				return '"' . str_replace( '"', '""', $val ) . '"';
			};
			$lines = array( 'object_type,object_id,field_key,source_locale,target_locale,is_manual,source_text,translated_text' );
			foreach ( $entries as $e ) {
				$lines[] = implode(
					',',
					array(
						$encode_cell( $e['object_type'] ),
						(string) $e['object_id'],
						$encode_cell( $e['field_key'] ),
						$encode_cell( $e['source_locale'] ),
						$encode_cell( $e['target_locale'] ),
						(string) $e['is_manual'],
						$encode_cell( $e['source_text'] ),
						$encode_cell( $e['translated_text'] ),
					)
				);
			}
			return array(
				'content'  => "\xEF\xBB\xBF" . implode( "\r\n", $lines ) . "\r\n",
				'mime'     => 'text/csv; charset=utf-8',
				'filename' => "multibasa-translations-{$loc_slug}-{$date_tag}.csv",
				'count'    => count( $entries ),
				'format'   => 'csv',
			);
		}

		if ( 'xliff' === $fmt ) {
			$esc_cdata = static fn( string $s ): string => str_replace( ']]>', ']]]]><![CDATA[>', $s );
			$src_bcp   = str_replace( '_', '-', $source_locale );
			$tgt_bcp   = str_replace( '_', '-', '' !== $target_locale ? $target_locale : ( $entries[0]['target_locale'] ?? 'en-US' ) );

			$xml  = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
			$xml .= '<xliff version="1.2" xmlns="urn:oasis:names:tc:xliff:document:1.2">' . "\n";
			$xml .= '  <file original="multibasa" source-language="' . htmlspecialchars( $src_bcp, ENT_QUOTES | ENT_XML1, 'UTF-8' ) . '" target-language="' . htmlspecialchars( $tgt_bcp, ENT_QUOTES | ENT_XML1, 'UTF-8' ) . '" datatype="html">' . "\n";
			$xml .= "    <body>\n";
			foreach ( $entries as $idx => $e ) {
				$unit_id = $e['object_type'] . '|' . $e['object_id'] . '|' . $e['field_key'] . '|' . $e['target_locale'] . '|' . $idx;
				$state   = '' !== trim( $e['translated_text'] ) ? 'translated' : 'needs-translation';
				$xml    .= '      <trans-unit id="' . htmlspecialchars( $unit_id, ENT_QUOTES | ENT_XML1, 'UTF-8' ) . '">' . "\n";
				$xml    .= '        <source><![CDATA[' . $esc_cdata( $e['source_text'] ) . ']]></source>' . "\n";
				$xml    .= '        <target state="' . $state . '"><![CDATA[' . $esc_cdata( $e['translated_text'] ) . ']]></target>' . "\n";
				$xml    .= "      </trans-unit>\n";
			}
			$xml .= "    </body>\n";
			$xml .= "  </file>\n";
			$xml .= "</xliff>\n";

			return array(
				'content'  => $xml,
				'mime'     => 'application/x-xliff+xml; charset=utf-8',
				'filename' => "multibasa-translations-{$loc_slug}-{$date_tag}.xliff",
				'count'    => count( $entries ),
				'format'   => 'xliff',
			);
		}

		$payload = array(
			'schema'        => 'multibasa-translations-v1',
			'exported_at'   => gmdate( 'c' ),
			'source_locale' => $source_locale,
			'target_locale' => '' !== $target_locale ? $target_locale : 'all',
			'count'         => count( $entries ),
			'entries'       => $entries,
		);
		$json    = function_exists( 'wp_json_encode' )
			? (string) wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Pure-PHP fallback outside WP runtime.
			: (string) json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

		return array(
			'content'  => $json,
			'mime'     => 'application/json; charset=utf-8',
			'filename' => "multibasa-translations-{$loc_slug}-{$date_tag}.json",
			'count'    => count( $entries ),
			'format'   => 'json',
		);
	}

	/**
	 * Parse an uploaded JSON, CSV (RFC 4180 multiline), or XLIFF 1.2 translation payload cleanly (XXE-safe).
	 *
	 * @param string $raw                   Raw file content.
	 * @param string $format                'auto' | 'json' | 'csv' | 'xliff'.
	 * @param string $default_target_locale Fallback target locale if omitted in file.
	 * @return array{ok: bool, format: string, entries: array<int, array<string, mixed>>, error: string}
	 */
	public static function parse_import_payload(
		string $raw,
		string $format = 'auto',
		string $default_target_locale = ''
	): array {
		$clean = preg_replace( '/^\xEF\xBB\xBF/', '', $raw ) ?? $raw;
		$trim  = ltrim( $clean );
		if ( '' === $trim ) {
			return array(
				'ok'      => false,
				'format'  => 'unknown',
				'entries' => array(),
				'error'   => 'Konten file impor kosong.',
			);
		}

		$fmt = strtolower( trim( $format ) );
		if ( '' === $fmt || 'auto' === $fmt ) {
			if ( str_starts_with( $trim, '{' ) || str_starts_with( $trim, '[' ) ) {
				$fmt = 'json';
			} elseif ( str_starts_with( $trim, '<?xml' ) || str_starts_with( strtolower( $trim ), '<xliff' ) ) {
				$fmt = 'xliff';
			} else {
				$fmt = 'csv';
			}
		}

		if ( 'json' === $fmt ) {
			$decoded = json_decode( $clean, true );
			if ( ! is_array( $decoded ) ) {
				return array(
					'ok'      => false,
					'format'  => 'json',
					'entries' => array(),
					'error'   => 'Format JSON tidak valid.',
				);
			}
			$list     = isset( $decoded['entries'] ) && is_array( $decoded['entries'] ) ? $decoded['entries'] : $decoded;
			$top_src  = (string) ( $decoded['source_locale'] ?? '' );
			$top_tgt  = (string) ( $decoded['target_locale'] ?? $default_target_locale );
			if ( 'all' === $top_tgt ) {
				$top_tgt = $default_target_locale;
			}
			$entries = array();
			foreach ( $list as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$entries[] = array(
					'object_type'     => (string) ( $row['object_type'] ?? 'string' ),
					'object_id'       => (int) ( $row['object_id'] ?? 0 ),
					'field_key'       => (string) ( $row['field_key'] ?? '' ),
					'source_locale'   => (string) ( $row['source_locale'] ?? $top_src ),
					'target_locale'   => (string) ( $row['target_locale'] ?? $top_tgt ),
					'source_text'     => (string) ( $row['source_text'] ?? '' ),
					'translated_text' => (string) ( $row['translated_text'] ?? '' ),
				);
			}
			return array(
				'ok'      => true,
				'format'  => 'json',
				'entries' => $entries,
				'error'   => '',
			);
		}

		if ( 'xliff' === $fmt ) {
			if ( 1 === preg_match( '/<!(?:DOCTYPE|ENTITY)\b/i', $clean ) ) {
				return array(
					'ok'      => false,
					'format'  => 'xliff',
					'entries' => array(),
					'error'   => 'Deklarasi DOCTYPE/ENTITY tidak diizinkan dalam berkas XLIFF.',
				);
			}
			if ( ! function_exists( 'simplexml_load_string' ) ) {
				return array(
					'ok'      => false,
					'format'  => 'xliff',
					'entries' => array(),
					'error'   => 'Ekstensi PHP SimpleXML tidak tersedia.',
				);
			}
			$prev = libxml_use_internal_errors( true );
			$xml  = simplexml_load_string( $clean, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA );
			libxml_clear_errors();
			libxml_use_internal_errors( $prev );
			if ( false === $xml ) {
				return array(
					'ok'      => false,
					'format'  => 'xliff',
					'entries' => array(),
					'error'   => 'Format XLIFF 1.2 tidak valid.',
				);
			}

			$entries = array();
			foreach ( $xml->file as $file_node ) {
				$file_src = str_replace( '-', '_', (string) ( $file_node['source-language'] ?? '' ) );
				$file_tgt = str_replace( '-', '_', (string) ( $file_node['target-language'] ?? $default_target_locale ) );
				if ( ! isset( $file_node->body ) ) {
					continue;
				}
				foreach ( $file_node->body->{'trans-unit'} as $unit ) {
					$uid   = (string) ( $unit['id'] ?? '' );
					$parts = explode( '|', $uid );
					$p_cnt = count( $parts );
					$otype = (string) ( $parts[0] ?? 'string' );
					$oid   = isset( $parts[1] ) && is_numeric( $parts[1] ) ? (int) $parts[1] : 0;
					if ( $p_cnt > 5 ) {
						$fkey = implode( '|', array_slice( $parts, 2, $p_cnt - 4 ) );
						$uloc = '' !== trim( (string) $parts[ $p_cnt - 2 ] ) ? trim( (string) $parts[ $p_cnt - 2 ] ) : $file_tgt;
					} else {
						$fkey = (string) ( $parts[2] ?? '' );
						$uloc = isset( $parts[3] ) && '' !== trim( $parts[3] ) ? trim( $parts[3] ) : $file_tgt;
					}

					$entries[] = array(
						'object_type'     => $otype,
						'object_id'       => $oid,
						'field_key'       => $fkey,
						'source_locale'   => $file_src,
						'target_locale'   => $uloc,
						'source_text'     => (string) ( $unit->source ?? '' ),
						'translated_text' => (string) ( $unit->target ?? '' ),
					);
				}
			}

			return array(
				'ok'      => true,
				'format'  => 'xliff',
				'entries' => $entries,
				'error'   => '',
			);
		}

		// RFC 4180 multiline CSV parser (pure PHP, no fopen/fgetcsv).
		$rows = self::parse_csv_rows( $clean );
		if ( count( $rows ) < 2 ) {
			return array(
				'ok'      => false,
				'format'  => 'csv',
				'entries' => array(),
				'error'   => 'CSV harus memiliki baris header dan minimal 1 baris data.',
			);
		}
		$header  = array_map( static fn( string $h ): string => strtolower( trim( $h ) ), $rows[0] );
		$col_map = array_flip( $header );
		if ( ! isset( $col_map['source_text'] ) || ! isset( $col_map['translated_text'] ) ) {
			return array(
				'ok'      => false,
				'format'  => 'csv',
				'entries' => array(),
				'error'   => 'Header CSV wajib memiliki kolom source_text dan translated_text.',
			);
		}

		$get_col = static fn( array $r, string $col, string $fallback = '' ): string => isset( $col_map[ $col ] ) && array_key_exists( $col_map[ $col ], $r )
			? (string) $r[ $col_map[ $col ] ]
			: $fallback;

		$entries = array();
		$count_r = count( $rows );
		for ( $i = 1; $i < $count_r; $i++ ) {
			$r = $rows[ $i ];
			if ( 1 === count( $r ) && '' === trim( (string) $r[0] ) ) {
				continue;
			}
			$entries[] = array(
				'object_type'     => $get_col( $r, 'object_type', 'string' ),
				'object_id'       => (int) $get_col( $r, 'object_id', '0' ),
				'field_key'       => $get_col( $r, 'field_key', '' ),
				'source_locale'   => $get_col( $r, 'source_locale', '' ),
				'target_locale'   => $get_col( $r, 'target_locale', $default_target_locale ),
				'source_text'     => $get_col( $r, 'source_text', '' ),
				'translated_text' => $get_col( $r, 'translated_text', '' ),
			);
		}

		return array(
			'ok'      => true,
			'format'  => 'csv',
			'entries' => $entries,
			'error'   => '',
		);
	}

	/**
	 * Persist parsed translation import entries safely into `{prefix}mlbs_translations` and invalidate caches.
	 *
	 * @param array<int, array<string, mixed>> $entries               Parsed entries from `parse_import_payload()`.
	 * @param string                           $default_source_locale Site source locale fallback.
	 * @param string                           $default_target_locale Target locale fallback.
	 * @param bool                             $lock_manual           Lock imported items as manual (`is_manual = 1`).
	 * @return array{ok: bool, imported: int, skipped: int}
	 */
	public function import_entries(
		array $entries,
		string $default_source_locale = 'id_ID',
		string $default_target_locale = '',
		bool $lock_manual = true
	): array {
		$allowed_types = array(
			'post', 'term', 'elementor', 'media', 'menu', 'site', 'widget',
			'comment', 'user', 'archive', 'post_meta', 'wc_attr', 'wc_variation', 'seo', 'visual_string', 'option', 'string',
		);
		if ( function_exists( 'apply_filters' ) ) {
			$allowed_types = (array) apply_filters( 'multibasa_import_allowed_object_types', $allowed_types );
		}
		$catalog       = Settings::locale_catalog();
		$imported      = 0;
		$skipped       = 0;
		$touched_locs  = array();

		foreach ( $entries as $entry ) {
			if ( ! is_array( $entry ) ) {
				++$skipped;
				continue;
			}
			$otype = strtolower( trim( (string) ( $entry['object_type'] ?? 'string' ) ) );
			if ( ! in_array( $otype, $allowed_types, true ) ) {
				++$skipped;
				continue;
			}
			$oid   = max( 0, (int) ( $entry['object_id'] ?? 0 ) );
			$fkey  = 'option' === $otype
				? substr( preg_replace( '/[^a-zA-Z0-9_:|.\-]/', '', trim( (string) ( $entry['field_key'] ?? '' ) ) ) ?? '', 0, 100 )
				: substr( preg_replace( '/[^a-zA-Z0-9_.:-]/', '', trim( (string) ( $entry['field_key'] ?? '' ) ) ) ?? '', 0, 100 );
			$sloc  = str_replace( '-', '_', trim( (string) ( $entry['source_locale'] ?? '' ) ) );
			$tloc  = str_replace( '-', '_', trim( (string) ( $entry['target_locale'] ?? '' ) ) );
			$sloc  = '' !== $sloc ? $sloc : $default_source_locale;
			$tloc  = '' !== $tloc ? $tloc : $default_target_locale;
			if ( '' !== $tloc && ! isset( $catalog[ $tloc ] ) ) {
				$tloc_lower = strtolower( str_replace( '_', '-', $tloc ) );
				foreach ( $catalog as $cat_loc => $cat_meta ) {
					if (
						strtolower( (string) ( $cat_meta['code'] ?? '' ) ) === $tloc_lower ||
						strtolower( (string) ( $cat_meta['hreflang'] ?? '' ) ) === $tloc_lower
					) {
						$tloc = (string) $cat_loc;
						break;
					}
				}
			}
			$src   = (string) ( $entry['source_text'] ?? '' );
			$tr    = (string) ( $entry['translated_text'] ?? '' );

			if ( '' === trim( $src ) || '' === trim( $tr ) || '' === $tloc || ! isset( $catalog[ $tloc ] ) ) {
				++$skipped;
				continue;
			}

			if ( 'post' === $otype && 'slug' === $fkey ) {
				$tr = \MultiBasa\Frontend\SlugRouter::sanitize_unicode_slug( $tr );
				if ( '' === $tr ) {
					++$skipped;
					continue;
				}
			}
			$filtered_tr = function_exists( 'apply_filters' )
				? apply_filters( 'multibasa_import_translated_text', null, $tr, $otype, $fkey, $entry )
				: null;
			if ( is_string( $filtered_tr ) ) {
				$tr = $filtered_tr;
				if ( '' === $tr ) {
					++$skipped;
					continue;
				}
			}
			// Imported catalogs ALWAYS pass through wp_kses_post() regardless of the importing user's role.
			if ( function_exists( 'wp_kses_post' ) && str_contains( $tr, '<' ) ) {
				$tr = wp_kses_post( $tr );
			}

			$ok = $this->upsert(
				array(
					'object_type'     => $otype,
					'object_id'       => $oid,
					'field_key'       => $fkey,
					'source_locale'   => $sloc,
					'target_locale'   => $tloc,
					'source_text'     => $src,
					'translated_text' => $tr,
					'status'          => 'published',
					'is_manual'       => $lock_manual ? 1 : 0,
					'provider'        => $lock_manual ? 'manual' : 'import',
					'is_import'       => true,
				),
				true
			);
			if ( $ok ) {
				++$imported;
				$touched_locs[ $tloc ] = true;
			} else {
				++$skipped;
			}
		}

		foreach ( array_keys( $touched_locs ) as $loc ) {
			wp_cache_set( 'vs_ver_' . $loc, (string) microtime( true ), self::CACHE_GROUP, self::CACHE_TTL );
		}
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( self::CACHE_GROUP );
		}

		return array(
			'ok'       => true,
			'imported' => $imported,
			'skipped'  => $skipped,
		);
	}

	/**
	 * Pure-PHP RFC 4180 CSV parser supporting quoted multiline fields without `fopen()`.
	 *
	 * @param string $csv Raw CSV text.
	 * @return array<int, array<int, string>>
	 */
	private static function parse_csv_rows( string $csv ): array {
		$rows     = array();
		$row      = array();
		$field    = '';
		$in_quote = false;
		$len      = strlen( $csv );

		for ( $i = 0; $i < $len; $i++ ) {
			$ch = $csv[ $i ];
			if ( $in_quote ) {
				if ( '"' === $ch ) {
					if ( ( $i + 1 ) < $len && '"' === $csv[ $i + 1 ] ) {
						$field .= '"';
						++$i;
					} else {
						$in_quote = false;
					}
				} else {
					$field .= $ch;
				}
			} elseif ( '"' === $ch ) {
				$in_quote = true;
			} elseif ( ',' === $ch ) {
				$row[] = $field;
				$field = '';
			} elseif ( "\r" === $ch || "\n" === $ch ) {
				if ( "\r" === $ch && ( $i + 1 ) < $len && "\n" === $csv[ $i + 1 ] ) {
					++$i;
				}
				$row[]  = $field;
				$rows[] = $row;
				$row    = array();
				$field  = '';
			} else {
				$field .= $ch;
			}
		}

		if ( '' !== $field || ! empty( $row ) ) {
			$row[]  = $field;
			$rows[] = $row;
		}
		return $rows;
	}

	/**
	 * Return dashboard summary metrics for translations.
	 *
	 * @return array{total_entries: int, manual_entries: int, translated_objects: int, by_locale: array<string, int>}
	 */
	public function get_stats(): array {
		global $wpdb;
		$table = Schema::translations_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$summary = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS total_entries, SUM(is_manual) AS manual_entries, COUNT(DISTINCT CONCAT(object_type, ':', object_id)) AS translated_objects FROM %i",
				$table
			),
			ARRAY_A
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$locale_rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT target_locale, COUNT(*) AS cnt FROM %i GROUP BY target_locale', $table ),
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
