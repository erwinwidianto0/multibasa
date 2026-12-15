<?php
/**
 * Translated UTF-8 URL Slug Resolver, Reverse-Lookup Repository Helper & Permalink Rewriter.
 *
 * @package MultiBasa\Frontend
 */

declare(strict_types=1);

namespace MultiBasa\Frontend;

use MultiBasa\Core\Settings;
use MultiBasa\Database\Schema;
use MultiBasa\Database\TranslationRepo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SlugRouter {

	private Settings $settings;
	private TranslationRepo $translations;
	private Router $router;

	/**
	 * Per-request in-memory cache mapping normalized relative paths to resolved WP Post IDs.
	 *
	 * @var array<string, int>
	 */
	private array $url_post_id_cache = array();

	public function __construct( Settings $settings, TranslationRepo $translations, Router $router ) {
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->router       = $router;
	}

	/**
	 * Register translated slug routing and internal link localization hooks.
	 */
	public function register_hooks(): void {
		add_filter( 'multibasa_request_query_vars', array( $this, 'resolve_translated_slug_query' ), 10, 1 );
		add_filter( 'multibasa_localized_post_url', array( $this, 'filter_localized_post_url' ), 10, 5 );
		add_filter( 'multibasa_localized_internal_url', array( $this, 'filter_localized_internal_url' ), 10, 5 );
	}

	/**
	 * Build a clean, human-readable Unicode URL slug (never percent-encoded `%d9%85...`).
	 *
	 * @param string $text Raw title, slug, or percent-encoded slug.
	 * @return string Clean UTF-8 slug.
	 */
	public static function sanitize_unicode_slug( string $text ): string {
		$decoded = rawurldecode( trim( $text ) );
		if ( '' === $decoded ) {
			return '';
		}
		$decoded = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $decoded ) : strip_tags( $decoded ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags

		if ( 1 === preg_match( '/^[\p{Latin}\p{N}\p{P}\p{S}\s]+$/u', $decoded ) ) {
			if ( function_exists( 'remove_accents' ) ) {
				$decoded = remove_accents( $decoded );
			}
		}

		if ( function_exists( 'mb_strtolower' ) ) {
			$decoded = mb_strtolower( $decoded, 'UTF-8' );
		} else {
			$decoded = strtolower( $decoded );
		}

		$slug = preg_replace( '/[^\p{L}\p{M}\p{N}-]+/u', '-', $decoded );
		$slug = is_string( $slug ) ? preg_replace( '/-{2,}/', '-', $slug ) : '';
		$slug = is_string( $slug ) ? trim( $slug, '-' ) : '';

		if ( function_exists( 'mb_substr' ) ) {
			$slug = mb_substr( $slug, 0, 80, 'UTF-8' );
		}

		return trim( $slug, '-' );
	}

	/**
	 * Verify that a URL slug is a clean decoded UTF-8 slug (contains no raw `%xx` percent-encoding, whitespace, or slashes).
	 */
	public static function is_clean_unicode_slug( string $slug ): bool {
		if ( '' === $slug || str_contains( $slug, '%' ) || str_contains( $slug, '/' ) ) {
			return false;
		}
		return 1 === preg_match( '/^[\p{L}\p{M}\p{N}]+(?:-[\p{L}\p{M}\p{N}]+)*$/u', $slug );
	}

	/**
	 * Reverse-lookup an object ID from a translated SEO URL slug for a specific locale.
	 */
	public function find_object_by_slug( string $translated_slug, string $target_locale, string $object_type = 'post' ): ?int {
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return null;
		}
		$table   = Schema::translations_table();
		$decoded = self::sanitize_unicode_slug( $translated_slug );
		$encoded = strtolower( rawurlencode( $decoded ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT object_id FROM %i WHERE object_type = %s AND field_key = 'slug' AND target_locale = %s AND (translated_text = %s OR translated_text = %s) AND status = 'published' ORDER BY id DESC LIMIT 1",
				$table,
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
	 */
	public function find_object_by_slug_any_locale( string $translated_slug, string $object_type = 'post' ): ?int {
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return null;
		}
		$table   = Schema::translations_table();
		$decoded = self::sanitize_unicode_slug( $translated_slug );
		$encoded = strtolower( rawurlencode( $decoded ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT object_id FROM %i WHERE object_type = %s AND field_key = 'slug' AND (translated_text = %s OR translated_text = %s) AND status = 'published' ORDER BY id DESC LIMIT 1",
				$table,
				$object_type,
				$decoded,
				$encoded
			)
		);

		return null !== $id ? (int) $id : null;
	}

	/**
	 * Normalize legacy percent-encoded `%xx` slugs to clean UTF-8 and backfill missing translated slugs.
	 */
	public function normalize_and_backfill_unicode_slugs( bool $auto_generate_missing = true ): int {
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return 0;
		}
		$table   = Schema::translations_table();
		$changed = 0;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$slug_rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, translated_text FROM %i WHERE field_key = %s',
				$table,
				'slug'
			),
			ARRAY_A
		);
		if ( is_array( $slug_rows ) ) {
			foreach ( $slug_rows as $row ) {
				$raw   = (string) ( $row['translated_text'] ?? '' );
				$clean = self::sanitize_unicode_slug( $raw );
				if ( '' !== $clean && $clean !== $raw ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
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

		if ( $auto_generate_missing && function_exists( 'get_post' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$title_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT object_id, source_locale, target_locale, translated_text FROM %i WHERE object_type = %s AND field_key = %s AND status = %s',
					$table,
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
					$existing = $this->translations->get_for_object( 'post', $pid, $loc );
					if ( ! empty( $existing['slug']['translated_text'] ) ) {
						continue;
					}
					$post = get_post( $pid );
					if ( ! ( $post instanceof \WP_Post ) || '' === trim( (string) $post->post_name ) ) {
						continue;
					}
					$candidate = self::sanitize_unicode_slug( (string) ( $tr['translated_text'] ?? '' ) );
					if ( '' === $candidate ) {
						continue;
					}
					$collision = $this->find_object_by_slug( $candidate, $loc, 'post' );
					if ( null !== $collision && $collision !== $pid ) {
						$candidate .= '-' . $pid;
					}
					$this->translations->upsert(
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
			wp_cache_flush_group( 'multibasa_translations' );
		}

		return $changed;
	}

	/**
	 * Apply translated UTF-8 slugs when generating permalinks across target locales.
	 */
	public function filter_localized_post_url( string $localized, \WP_Post $post, string $target_locale, string $current_url, Router $router ): string {
		$orig_slug = (string) $post->post_name;
		$base_url  = $current_url;

		if ( '' !== $orig_slug && $router->is_secondary_language() ) {
			$cur_rows = $this->translations->get_for_object( 'post', (int) $post->ID, $router->get_current_locale() );
			$cur_slug = self::sanitize_unicode_slug( (string) ( $cur_rows['slug']['translated_text'] ?? '' ) );
			if ( '' !== $cur_slug && $cur_slug !== rawurldecode( $orig_slug ) ) {
				$restored = self::replace_slug_segment_in_url( $base_url, $cur_slug, $orig_slug, $this->get_custom_endpoints() );
				if ( $restored !== $base_url ) {
					$base_url  = $restored;
					$localized = $router->get_url_for_locale( $base_url, $target_locale );
				}
			}
		}

		if (
			'' !== $orig_slug &&
			$target_locale !== $router->get_default_locale() &&
			! empty( $this->settings->get( 'auto_translate_slugs', true ) )
		) {
			$target_rows = $this->translations->get_for_object( 'post', (int) $post->ID, $target_locale );
			$target_slug = self::sanitize_unicode_slug( (string) ( $target_rows['slug']['translated_text'] ?? '' ) );
			if ( '' !== $target_slug && $target_slug !== rawurldecode( $orig_slug ) && self::is_clean_unicode_slug( $target_slug ) ) {
				$wire_slug = rawurlencode( $target_slug );
				$swapped   = self::replace_slug_segment_in_url( $localized, $orig_slug, $wire_slug, $this->get_custom_endpoints() );
				if ( $swapped !== $localized ) {
					return $swapped;
				}
			}
		}

		return $localized;
	}

	/**
	 * Localize internal URLs including translating or restoring target post slugs.
	 */
	public function filter_localized_internal_url( string $localized, string $abs_url, string $target_locale, ?string $home_base_url, Router $router ): string {
		$home        = null !== $home_base_url ? rtrim( $home_base_url, '/' ) : rtrim( (string) get_option( 'home', 'http://localhost' ), '/' );
		$parsed_home = wp_parse_url( $home );
		$parsed      = wp_parse_url( $abs_url );
		if ( ! is_array( $parsed_home ) || ! is_array( $parsed ) ) {
			return $localized;
		}
		$home_path = rtrim( (string) ( $parsed_home['path'] ?? '' ), '/' );
		$path_only = (string) ( $parsed['path'] ?? '/' );

		$post_id = $this->resolve_post_id_from_path( $path_only, $home_path, $router );
		if ( $post_id <= 0 || ! function_exists( 'get_post' ) ) {
			return $localized;
		}
		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) || '' === (string) $post->post_name ) {
			return $localized;
		}

		$canonical_url = $this->restore_canonical_slug_in_url( $abs_url, $post );
		$rebuilt       = $router->get_url_for_locale( $canonical_url, $target_locale, $home_base_url );

		if (
			$target_locale !== $router->get_default_locale() &&
			! empty( $this->settings->get( 'auto_translate_slugs', true ) )
		) {
			$target_rows = $this->translations->get_for_object( 'post', $post_id, $target_locale );
			$target_slug = self::sanitize_unicode_slug( (string) ( $target_rows['slug']['translated_text'] ?? '' ) );
			if ( '' !== $target_slug && $target_slug !== rawurldecode( (string) $post->post_name ) && self::is_clean_unicode_slug( $target_slug ) ) {
				$swapped = self::replace_slug_segment_in_url( $rebuilt, (string) $post->post_name, rawurlencode( $target_slug ), $this->get_custom_endpoints() );
				if ( $swapped !== $rebuilt ) {
					$rebuilt = $swapped;
				}
			}
		}

		return $rebuilt;
	}

	/**
	 * Resolve translated post/page/CPT slugs back to their canonical WordPress query vars without 404s.
	 *
	 * @param array<string, mixed> $query_vars WP main query vars.
	 * @return array<string, mixed>
	 */
	public function resolve_translated_slug_query( array $query_vars ): array {
		$endpoint_resolved = $this->resolve_custom_or_paged_translated_route( $query_vars );
		if ( null !== $endpoint_resolved ) {
			return $endpoint_resolved;
		}

		$raw_slug = '';
		if ( ! empty( $query_vars['name'] ) ) {
			$raw_slug = (string) $query_vars['name'];
		} elseif ( ! empty( $query_vars['pagename'] ) ) {
			$parts    = explode( '/', (string) $query_vars['pagename'] );
			$raw_slug = (string) end( $parts );
		} elseif ( ! empty( $query_vars['attachment'] ) ) {
			$raw_slug = (string) $query_vars['attachment'];
		} elseif ( ! empty( $query_vars['post_type'] ) && is_string( $query_vars['post_type'] ) && ! empty( $query_vars[ $query_vars['post_type'] ] ) ) {
			$raw_slug = (string) $query_vars[ $query_vars['post_type'] ];
		}

		if ( '' === $raw_slug ) {
			return $query_vars;
		}

		$slug = self::sanitize_unicode_slug( $raw_slug );
		if ( '' === $slug ) {
			return $query_vars;
		}

		$post_id = $this->find_post_id_for_translated_slug( $slug );
		if ( null !== $post_id && $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( $post instanceof \WP_Post ) {
				return $this->apply_resolved_post_query_vars( $query_vars, $post );
			}
		}

		return $query_vars;
	}

	/**
	 * Normalize WP query_vars for a resolved post/page/CPT while stripping conflicting keys that would cause 404s.
	 *
	 * @param array<string, mixed> $query_vars Existing query vars.
	 * @param \WP_Post             $post       Resolved post object.
	 * @return array<string, mixed>
	 */
	public function apply_resolved_post_query_vars( array $query_vars, \WP_Post $post ): array {
		unset(
			$query_vars['name'],
			$query_vars['pagename'],
			$query_vars['attachment'],
			$query_vars['error'],
			$query_vars['category_name']
		);

		if ( function_exists( 'apply_filters' ) ) {
			$custom = apply_filters( 'multibasa_resolved_post_query_vars', null, $query_vars, $post );
			if ( is_array( $custom ) ) {
				return $custom;
			}
		}

		if ( 'page' === $post->post_type ) {
			unset( $query_vars['post_type'] );
			$query_vars['pagename'] = function_exists( 'get_page_uri' ) ? get_page_uri( $post ) : $post->post_name;
		} else {
			$query_vars['name'] = $post->post_name;
			if ( 'post' !== $post->post_type ) {
				$query_vars['post_type'] = $post->post_type;
				$pto                     = function_exists( 'get_post_type_object' ) ? get_post_type_object( $post->post_type ) : null;
				if ( is_object( $pto ) && ! empty( $pto->query_var ) && is_string( $pto->query_var ) ) {
					$query_vars[ $pto->query_var ] = $post->post_name;
				}
			}
		}

		return $query_vars;
	}

	/**
	 * Replace ONLY the final slug path segment of `$url` (skipping trailing `/page/N` or custom WC endpoints),
	 * matching encoded/decoded UTF-8 slugs case-insensitively on percent-hex bytes so CPT bases or subpath
	 * install directories sharing the same word as the slug (e.g. `/product/product/` or `/blog/en/blog/`)
	 * are never corrupted.
	 *
	 * @param string                $url              Absolute or relative URL.
	 * @param string                $search_slug      Raw or percent-encoded slug to match.
	 * @param string                $replace_slug     Replacement path segment (already encoded if needed).
	 * @param array<string, string> $custom_endpoints Optional map of trailing custom endpoint slugs.
	 * @return string
	 */
	public static function replace_slug_segment_in_url( string $url, string $search_slug, string $replace_slug, array $custom_endpoints = array() ): string {
		if ( '' === $url || '' === $search_slug || '' === $replace_slug ) {
			return $url;
		}
		$parsed = wp_parse_url( $url );
		if ( ! is_array( $parsed ) || empty( $parsed['path'] ) ) {
			return $url;
		}

		$raw_path      = (string) $parsed['path'];
		$has_trailing  = str_ends_with( $raw_path, '/' );
		$trimmed_path  = trim( $raw_path, '/' );
		if ( '' === $trimmed_path ) {
			return $url;
		}

		$segments = explode( '/', $trimmed_path );
		$n        = count( $segments );
		$idx      = $n - 1;

		if ( $n >= 3 && 'page' === $segments[ $n - 2 ] && ctype_digit( (string) $segments[ $n - 1 ] ) ) {
			$idx = $n - 3;
		} elseif ( $n >= 2 && isset( $custom_endpoints[ $segments[ $n - 1 ] ] ) ) {
			$idx = $n - 2;
		} elseif ( $n >= 3 && isset( $custom_endpoints[ $segments[ $n - 2 ] ] ) ) {
			$idx = $n - 3;
		}

		if ( $idx < 0 || ! isset( $segments[ $idx ] ) ) {
			return $url;
		}

		$candidate    = (string) $segments[ $idx ];
		$cand_decoded = rawurldecode( $candidate );
		$srch_decoded = rawurldecode( $search_slug );
		$matches      = (
			$candidate === $search_slug ||
			strtolower( $candidate ) === strtolower( $search_slug ) ||
			$cand_decoded === $srch_decoded ||
			strtolower( rawurlencode( $cand_decoded ) ) === strtolower( rawurlencode( $srch_decoded ) )
		);

		if ( ! $matches ) {
			return $url;
		}

		$segments[ $idx ] = $replace_slug;
		$new_path         = '/' . implode( '/', $segments ) . ( $has_trailing ? '/' : '' );

		$rebuilt = '';
		if ( ! empty( $parsed['scheme'] ) ) {
			$rebuilt .= (string) $parsed['scheme'] . '://';
		}
		if ( ! empty( $parsed['user'] ) ) {
			$rebuilt .= (string) $parsed['user'];
			if ( ! empty( $parsed['pass'] ) ) {
				$rebuilt .= ':' . (string) $parsed['pass'];
			}
			$rebuilt .= '@';
		}
		if ( ! empty( $parsed['host'] ) ) {
			$rebuilt .= (string) $parsed['host'];
		}
		if ( isset( $parsed['port'] ) ) {
			$rebuilt .= ':' . (int) $parsed['port'];
		}
		$rebuilt .= $new_path;
		if ( isset( $parsed['query'] ) && '' !== (string) $parsed['query'] ) {
			$rebuilt .= '?' . (string) $parsed['query'];
		}
		if ( isset( $parsed['fragment'] ) && '' !== (string) $parsed['fragment'] ) {
			$rebuilt .= '#' . (string) $parsed['fragment'];
		}

		return $rebuilt;
	}

	private function restore_canonical_slug_in_url( string $abs_url, \WP_Post $post ): string {
		$orig_slug = (string) $post->post_name;
		if ( '' === $orig_slug ) {
			return $abs_url;
		}

		$parsed = wp_parse_url( $abs_url );
		$path   = trim( (string) ( $parsed['path'] ?? '' ), '/' );
		if ( '' === $path ) {
			return $abs_url;
		}
		$parts   = explode( '/', $path );
		$wc_eps  = $this->get_custom_endpoints();
		$n_parts = count( $parts );
		$target  = (string) end( $parts );
		if ( $n_parts >= 2 && isset( $wc_eps[ $parts[ $n_parts - 1 ] ] ) ) {
			$target = (string) $parts[ $n_parts - 2 ];
		} elseif ( $n_parts >= 3 && isset( $wc_eps[ $parts[ $n_parts - 2 ] ] ) ) {
			$target = (string) $parts[ $n_parts - 3 ];
		} elseif ( $n_parts >= 3 && 'page' === $parts[ $n_parts - 2 ] && ctype_digit( (string) $parts[ $n_parts - 1 ] ) ) {
			$target = (string) $parts[ $n_parts - 3 ];
		}

		if ( '' === $target || rawurldecode( $target ) === rawurldecode( $orig_slug ) ) {
			return $abs_url;
		}

		return self::replace_slug_segment_in_url( $abs_url, $target, $orig_slug, $wc_eps );
	}

	/**
	 * Determine whether a language-stripped relative path targets a taxonomy, author, search, feed,
	 * or pure date archive so taxonomy/archive slugs are never mistaken for posts with the same slug.
	 *
	 * @param string $clean_rel Trimmed relative path (no leading/trailing slashes).
	 * @return bool
	 */
	private function is_taxonomy_or_archive_path( string $clean_rel ): bool {
		$parts = explode( '/', $clean_rel );
		if ( count( $parts ) < 2 ) {
			return false;
		}

		$first = strtolower( rawurldecode( (string) $parts[0] ) );
		if ( in_array( $first, array( 'category', 'tag', 'author', 'search', 'feed', 'page', 'product-category', 'product-tag' ), true ) ) {
			return true;
		}

		// Pure date archive paths (`/2026/12`, `/2026/12/15`, `/2026/page/2`).
		if ( 1 === preg_match( '/^\d{4}$/', $first ) ) {
			$all_archive_parts = true;
			for ( $i = 1; $i < count( $parts ); $i++ ) {
				$seg = strtolower( (string) $parts[ $i ] );
				if ( ! ctype_digit( $seg ) && 'page' !== $seg ) {
					$all_archive_parts = false;
					break;
				}
			}
			if ( $all_archive_parts ) {
				return true;
			}
		}

		$prefixes = array();
		if ( function_exists( 'get_option' ) ) {
			foreach ( array( 'category_base', 'tag_base' ) as $opt_key ) {
				$base = trim( (string) get_option( $opt_key, '' ), '/' );
				if ( '' !== $base ) {
					$prefixes[] = strtolower( $base );
				}
			}
			$wc_perms = get_option( 'woocommerce_permalinks', array() );
			if ( is_array( $wc_perms ) ) {
				foreach ( array( 'category_base', 'tag_base', 'attribute_base' ) as $wc_k ) {
					$base = trim( (string) ( $wc_perms[ $wc_k ] ?? '' ), '/' );
					if ( '' !== $base ) {
						$prefixes[] = strtolower( $base );
					}
				}
			}
		}

		if ( function_exists( 'get_taxonomies' ) ) {
			$taxes = get_taxonomies( array( 'public' => true ), 'objects' );
			if ( is_array( $taxes ) ) {
				foreach ( $taxes as $tax_obj ) {
					if ( is_object( $tax_obj ) && is_array( $tax_obj->rewrite ) && ! empty( $tax_obj->rewrite['slug'] ) ) {
						$slug = trim( (string) $tax_obj->rewrite['slug'], '/' );
						if ( '' !== $slug ) {
							$prefixes[] = strtolower( $slug );
						}
					}
				}
			}
		}

		$lower_rel = strtolower( rawurldecode( $clean_rel ) );
		foreach ( array_unique( $prefixes ) as $prefix ) {
			if ( str_starts_with( $lower_rel, $prefix . '/' ) ) {
				return true;
			}
		}

		return false;
	}

	private function resolve_post_id_from_path( string $path, string $home_path, Router $router ): int {
		$rel = $path;
		if ( '' !== $home_path && str_starts_with( $rel, $home_path ) ) {
			$rel = substr( $rel, strlen( $home_path ) );
		}
		$rel = '/' . ltrim( $rel, '/' );

		$all_codes = array_keys( $router->get_active_language_map() );
		if ( preg_match( '#^/([a-z]{2,3}(?:-[a-z0-9]{2,4})?)(?:/(.*))?$#', $rel, $m ) && in_array( $m[1], $all_codes, true ) ) {
			$rel = '/' . ltrim( (string) ( $m[2] ?? '' ), '/' );
		}

		$clean_rel = trim( $rel, '/' );
		if ( '' === $clean_rel ) {
			return 0;
		}

		if ( array_key_exists( $clean_rel, $this->url_post_id_cache ) ) {
			return $this->url_post_id_cache[ $clean_rel ];
		}

		if ( $this->is_taxonomy_or_archive_path( $clean_rel ) ) {
			$this->url_post_id_cache[ $clean_rel ] = 0;
			return 0;
		}

		$parts     = explode( '/', $clean_rel );
		$last_seg  = self::sanitize_unicode_slug( (string) end( $parts ) );
		$wc_ep_map = $this->get_custom_endpoints();
		if ( count( $parts ) >= 2 ) {
			if ( isset( $wc_ep_map[ $parts[1] ] ) ) {
				$last_seg = self::sanitize_unicode_slug( (string) $parts[0] );
			} elseif ( 'page' === $parts[ count( $parts ) - 2 ] && ctype_digit( (string) end( $parts ) ) && count( $parts ) >= 3 ) {
				$last_seg = self::sanitize_unicode_slug( (string) $parts[ count( $parts ) - 3 ] );
			}
		}
		if ( '' === $last_seg ) {
			$this->url_post_id_cache[ $clean_rel ] = 0;
			return 0;
		}

		$found_id = 0;
		global $wpdb;
		if ( $wpdb instanceof \wpdb ) {
			$raw_encoded = strtolower( rawurlencode( $last_seg ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$native_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT ID FROM %i WHERE (post_name = %s OR post_name = %s) AND post_status = 'publish' AND post_type NOT IN ('revision','nav_menu_item','attachment') LIMIT 1",
					$wpdb->posts,
					$last_seg,
					$raw_encoded
				)
			);
			if ( null !== $native_id ) {
				$found_id = (int) $native_id;
			}
		}

		if ( 0 === $found_id && $wpdb instanceof \wpdb ) {
			$trans_id = $this->find_object_by_slug_any_locale( $last_seg, 'post' );
			if ( null !== $trans_id && $trans_id > 0 ) {
				$found_id = $trans_id;
			}
		}

		$this->url_post_id_cache[ $clean_rel ] = $found_id;
		return $found_id;
	}

	private function find_post_id_for_translated_slug( string $slug ): ?int {
		$post_id = null;
		if ( $this->router->is_secondary_language() ) {
			$post_id = $this->find_object_by_slug( $slug, $this->router->get_current_locale(), 'post' );
		}
		if ( null === $post_id ) {
			$any_id = $this->find_object_by_slug_any_locale( $slug, 'post' );
			if ( null !== $any_id && ! $this->native_post_slug_exists( $slug ) ) {
				$post_id = $any_id;
			}
		}
		return ( null !== $post_id && $post_id > 0 ) ? $post_id : null;
	}

	/**
	 * @return array<string, string>
	 */
	private function get_custom_endpoints(): array {
		return function_exists( 'apply_filters' )
			? (array) apply_filters( 'multibasa_translated_endpoints', array() )
			: array();
	}

	/**
	 * @param array<string, mixed> $query_vars WP query vars.
	 * @return ?array<string, mixed>
	 */
	private function resolve_custom_or_paged_translated_route( array $query_vars ): ?array {
		$rel_path = '';
		if ( ! empty( $query_vars['pagename'] ) && str_contains( (string) $query_vars['pagename'], '/' ) ) {
			$rel_path = trim( (string) $query_vars['pagename'], '/' );
		} elseif ( isset( $_SERVER['REQUEST_URI'] ) ) {
			$req_path  = rawurldecode( (string) ( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) ?? '' ) );
			$home_path = rtrim( (string) ( wp_parse_url( (string) get_option( 'home', '' ), PHP_URL_PATH ) ?? '' ), '/' );
			if ( '' !== $home_path && str_starts_with( $req_path, $home_path ) ) {
				$req_path = substr( $req_path, strlen( $home_path ) );
			}
			$req_path  = '/' . ltrim( $req_path, '/' );
			$all_codes = array_keys( $this->router->get_active_language_map() );
			if ( preg_match( '#^/([a-z]{2,3}(?:-[a-z0-9]{2,4})?)(?:/(.*))?$#', $req_path, $m ) && in_array( $m[1], $all_codes, true ) ) {
				$req_path = (string) ( $m[2] ?? '' );
			}
			$rel_path = trim( $req_path, '/' );
		}

		if ( '' === $rel_path || ! str_contains( $rel_path, '/' ) ) {
			return null;
		}

		$segments = array_values( array_filter( explode( '/', $rel_path ), static fn( string $s ): bool => '' !== $s ) );
		if ( count( $segments ) < 2 ) {
			return null;
		}

		$first_slug = self::sanitize_unicode_slug( $segments[0] );
		if ( '' === $first_slug ) {
			return null;
		}

		$custom_endpoints = $this->get_custom_endpoints();
		$ep_segment       = $segments[1];
		if ( isset( $custom_endpoints[ $ep_segment ] ) ) {
			$post_id = $this->find_post_id_for_translated_slug( $first_slug );
			if ( null !== $post_id ) {
				$post = get_post( $post_id );
				if ( $post instanceof \WP_Post && 'page' === $post->post_type ) {
					$resolved             = $this->apply_resolved_post_query_vars( $query_vars, $post );
					$ep_qvar              = (string) $custom_endpoints[ $ep_segment ];
					$resolved[ $ep_qvar ] = count( $segments ) > 2 ? implode( '/', array_slice( $segments, 2 ) ) : '';
					return $resolved;
				}
			}
		}

		if ( 'page' === $segments[1] && isset( $segments[2] ) && ctype_digit( $segments[2] ) ) {
			$post_id = $this->find_post_id_for_translated_slug( $first_slug );
			if ( null !== $post_id ) {
				$post = get_post( $post_id );
				if ( $post instanceof \WP_Post ) {
					$resolved          = $this->apply_resolved_post_query_vars( $query_vars, $post );
					$resolved['paged'] = max( 1, (int) $segments[2] );
					return $resolved;
				}
			}
		}

		return null;
	}

	private function native_post_slug_exists( string $slug ): bool {
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM %i WHERE post_name = %s AND post_status = 'publish' LIMIT 1",
				$wpdb->posts,
				$slug
			)
		);
		return null !== $exists;
	}
}
