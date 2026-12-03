<?php
/**
 * Multilingual URL Router, Locale Switcher, Page-Cache Safe Bypass & Technical SEO (hreflang/canonical/RTL).
 *
 * Supports subdirectory prefixes (/en/..., /id/...) — including subpath WP installs like
 * http://localhost/ide/wordpress/en/... — and query parameter fallback (?lang=en).
 *
 * CRITICAL Safety Invariants:
 * - Strictly bypasses /wp-admin, /wp-login.php, /wp-json, /wp-cron.php, /xmlrpc.php,
 *   wp_doing_ajax(), wp_doing_cron(), ?wc-api= (WooCommerce payment webhooks!), and ?wc-ajax=.
 * - Never calls session_start() (100% compatible with LiteSpeed Cache, WP Rocket, Cloudflare).
 * - Never force-redirects crawlers (Googlebot, Bingbot, etc.).
 *
 * @package MultiBasa\Frontend
 */

declare(strict_types=1);

namespace MultiBasa\Frontend;

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Router {

	public const EXCLUDE_POST_META_KEY = '_mlbs_exclude_translation';

	private Settings $settings;
	private TranslationRepo $translations;
	private string $current_locale;
	private string $default_locale;
	private bool $is_secondary = false;

	/**
	 * Per-request in-memory cache mapping normalized relative paths to resolved WP Post IDs.
	 *
	 * @var array<string, int>
	 */
	private array $url_post_id_cache = array();

	/**
	 * Static file extensions that must bypass language routing.
	 *
	 * @var array<int, string>
	 */
	private const STATIC_EXTENSIONS = array(
		'css', 'js', 'map', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico',
		'woff', 'woff2', 'ttf', 'eot', 'pdf', 'zip', 'xml', 'txt', 'json', 'mp4', 'webm',
	);

	public function __construct( Settings $settings, TranslationRepo $translations ) {
		$this->settings       = $settings;
		$this->translations   = $translations;
		$this->default_locale = (string) $this->settings->get( 'source_locale', 'id_ID' );
		$this->current_locale = $this->default_locale;
	}

	/**
	 * Register early WordPress routing, locale, RTL, and technical SEO hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		// Always register Multilingual Core XML Sitemaps (/wp-sitemap.xml -> /wp-sitemap-multibasa-{lang}-1.xml),
		// even though `.xml` requests bypass frontend locale rewriting below.
		add_action( 'wp_sitemaps_init', array( $this, 'register_multilingual_sitemap' ) );

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( $this->should_bypass_request( $request_uri ) ) {
			// Frontend AJAX (`admin-ajax.php`, `?wc-ajax=`) and 3rd-party REST endpoints (Contact Form 7,
			// WPForms, Fluent Forms, WooCommerce Store API `/wc/store/`) must resolve the visitor's active
			// language from same-host `HTTP_REFERER` (never `?wc-api=` webhooks or `/wp-admin/`),
			// without enabling frontend URL/permalink/redirect rewriting.
			if ( $this->is_frontend_dynamic_context_request( $request_uri ) ) {
				$referer = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$ref_loc = $this->resolve_frontend_context_locale( $request_uri, $referer );
				if ( $ref_loc !== $this->default_locale ) {
					$this->current_locale = $ref_loc;
					$this->is_secondary   = true;
					add_filter( 'determine_locale', array( $this, 'filter_locale' ), 1 );
					add_filter( 'locale', array( $this, 'filter_locale' ), 1 );
					add_action( 'init', array( $this, 'reload_core_locale' ), 1 );
				}
			}
			return;
		}

		// Honor configured URL path exclusions (`excluded_paths`) before activating secondary-language routing.
		if ( $this->is_path_excluded( $request_uri ) ) {
			return;
		}

		$this->detect_active_locale( $request_uri );

		add_filter( 'determine_locale', array( $this, 'filter_locale' ), 1 );
		add_filter( 'locale', array( $this, 'filter_locale' ), 1 );
		add_filter( 'language_attributes', array( $this, 'filter_language_attributes' ), 20, 1 );
		add_action( 'init', array( $this, 'register_rewrite_tags' ), 2 );
		add_filter( 'request', array( $this, 'resolve_translated_slug_query' ), 10, 1 );
		add_action( 'wp_head', array( $this, 'render_seo_head_tags' ), 2 );

		// Rewrite internal generated links & reload WP Core locale cleanly when viewing a secondary language.
		if ( $this->is_secondary ) {
			add_action( 'init', array( $this, 'reload_core_locale' ), 1 );
			add_filter( 'home_url', array( $this, 'filter_home_url' ), 20, 4 );
			add_filter( 'post_link', array( $this, 'filter_permalink' ), 20, 1 );
			add_filter( 'page_link', array( $this, 'filter_permalink' ), 20, 1 );
			add_filter( 'post_type_link', array( $this, 'filter_permalink' ), 20, 1 );
			add_filter( 'term_link', array( $this, 'filter_permalink' ), 20, 1 );
			add_filter( 'redirect_canonical', array( $this, 'filter_redirect_canonical' ), 20, 2 );
			add_filter( 'posts_search', array( $this, 'filter_multilingual_search' ), 20, 2 );
		}
	}

	/**
	 * Reload WordPress Core (`default`) translations and `WP_Locale` (months, weekdays, RTL)
	 * on secondary languages because WP runs `load_default_textdomain()` before `plugins_loaded`.
	 *
	 * Loads MultiBasa's custom `default-{locale}` override FIRST (highest precedence in WP 6.5+
	 * `WP_Translation_Controller`), then layers WordPress's official core language pack behind it.
	 *
	 * @return void
	 */
	public function reload_core_locale(): void {
		if ( ! $this->is_secondary ) {
			return;
		}

		$safe_locale = preg_replace( '/[^a-zA-Z0-9_-]/', '', $this->current_locale ) ?? '';
		if ( '' === $safe_locale ) {
			return;
		}

		if ( function_exists( 'unload_textdomain' ) ) {
			unload_textdomain( 'default', true );
		}

		// 1. Load MultiBasa custom WordPress Core override first so user/AI edits win over stock strings.
		if ( defined( 'WP_CONTENT_DIR' ) && function_exists( 'load_textdomain' ) ) {
			$override_mo = WP_CONTENT_DIR . '/languages/multibasa/default-' . $safe_locale . '.mo';
			if ( file_exists( $override_mo ) ) {
				load_textdomain( 'default', $override_mo, $safe_locale );
			}
		}

		// 2. Load official WordPress Core language pack (WP_LANG_DIR/{locale}.l10n.php or .mo).
		if ( function_exists( 'load_default_textdomain' ) ) {
			load_default_textdomain( $safe_locale );
		}

		// 3. Re-initialize WP_Locale so localized month names, weekday names, and date formats apply.
		if ( class_exists( '\WP_Locale' ) ) {
			global $wp_locale;
			$wp_locale = new \WP_Locale();
		}
	}

	/**
	 * Return currently active WP locale for this request (e.g., 'id_ID' or 'en_US').
	 */
	public function get_current_locale(): string {
		return $this->current_locale;
	}

	/**
	 * Return configured default site locale.
	 */
	public function get_default_locale(): string {
		return $this->default_locale;
	}

	/**
	 * True when serving a translated (non-default) language.
	 */
	public function is_secondary_language(): bool {
		return $this->is_secondary;
	}

	/**
	 * Return map of URL short code => WP locale for all active languages (e.g., ['id' => 'id_ID', 'en' => 'en_US']).
	 *
	 * @return array<string, string>
	 */
	public function get_active_language_map(): array {
		$catalog = Settings::locale_catalog();
		$targets = (array) $this->settings->get( 'target_locales', array() );

		// Enforce Free Edition cap (1 default + 1 target language) strictly at live WP runtime when unlicensed.
		if ( defined( 'MLBS_FILE' ) && class_exists( '\MultiBasa\Core\Plugin' ) ) {
			$max_targets = \MultiBasa\Core\Plugin::instance()->max_target_locales();
			if ( $max_targets > 0 && count( $targets ) > $max_targets ) {
				$targets = array_slice( $targets, 0, $max_targets );
			}
		}

		$locales = array_merge(
			array( $this->default_locale ),
			$targets
		);

		$map = array();
		foreach ( $locales as $loc ) {
			$loc_str = (string) $loc;
			if ( '' === $loc_str ) {
				continue;
			}
			$fallback     = strtolower( explode( '_', str_replace( '-', '_', $loc_str ) )[0] );
			$code         = (string) ( $catalog[ $loc_str ]['code'] ?? $fallback );
			$map[ $code ] = $loc_str;
		}
		return $map;
	}

	/**
	 * Mandatory Router Bypass Allowlist — protects WP Admin, Login, REST API, Cron, AJAX,
	 * and WooCommerce payment gateway webhooks (?wc-api=).
	 *
	 * @param string $request_uri Raw request URI including query string.
	 * @return bool True if request MUST bypass multilingual URL rewriting.
	 */
	public function should_bypass_request( string $request_uri ): bool {
		if (
			( function_exists( 'is_admin' ) && is_admin() ) ||
			( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ||
			( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) ||
			( defined( 'REST_REQUEST' ) && REST_REQUEST ) ||
			( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ||
			( defined( 'WP_CLI' ) && WP_CLI )
		) {
			return true;
		}

		$path  = (string) ( wp_parse_url( $request_uri, PHP_URL_PATH ) ?? '/' );
		$query = (string) ( wp_parse_url( $request_uri, PHP_URL_QUERY ) ?? '' );

		// Bypass WooCommerce payment gateway callbacks (?wc-api=...), AJAX fragments (?wc-ajax=...), & Elementor Editor preview.
		if ( '' !== $query ) {
			parse_str( $query, $qvars );
			if ( isset( $qvars['wc-api'] ) || isset( $qvars['wc-ajax'] ) || isset( $qvars['rest_route'] ) || isset( $qvars['elementor-preview'] ) ) {
				return true;
			}
		}

		// Bypass core WP endpoints.
		foreach ( array( '/wp-admin', '/wp-login.php', '/wp-json', '/wp-cron.php', '/xmlrpc.php', '/wp-content/', '/wp-includes/' ) as $blocked ) {
			if ( str_contains( $path, $blocked ) ) {
				return true;
			}
		}

		// Bypass static file extensions.
		$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
		if ( '' !== $ext && in_array( $ext, self::STATIC_EXTENSIONS, true ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Return configured CSS exclusion selectors merged with built-in `.notranslate` & `[data-no-translation]`.
	 *
	 * @return array<int, string>
	 */
	public function get_excluded_selectors(): array {
		$configured = (array) $this->settings->get( 'excluded_selectors', array( '.notranslate', '[data-no-translation]' ) );
		$out        = array( '.notranslate', '[data-no-translation]', '[translate="no"]' );
		foreach ( $configured as $sel ) {
			$s = trim( (string) $sel );
			if ( '' !== $s && ! in_array( $s, $out, true ) ) {
				$out[] = $s;
			}
		}
		return $out;
	}

	/**
	 * Check whether a URL or REQUEST_URI matches any configured `excluded_paths` rule (exact or `*` wildcard).
	 *
	 * @param string $url_or_uri Request URI or full URL.
	 * @return bool
	 */
	public function is_path_excluded( string $url_or_uri ): bool {
		$rules = (array) $this->settings->get( 'excluded_paths', array() );
		if ( empty( $rules ) ) {
			return false;
		}

		$rel      = $this->get_canonical_relative_path( $url_or_uri );
		$norm_rel = '/' === $rel ? '/' : rtrim( strtolower( $rel ), '/' );

		foreach ( $rules as $rule ) {
			$r = trim( (string) $rule );
			if ( '' === $r ) {
				continue;
			}
			$r_norm = '/' === $r ? '/' : rtrim( strtolower( '/' . ltrim( $r, '/' ) ), '/' );

			if ( str_contains( $r_norm, '*' ) ) {
				// Convert `*` wildcard into safe regex matching full relative path (with optional trailing segment).
				$regex = '#^' . str_replace( '\*', '.*', preg_quote( $r_norm, '#' ) ) . '$#u';
				if ( 1 === preg_match( $regex, $norm_rel ) || 1 === preg_match( $regex, $norm_rel . '/' ) ) {
					return true;
				}
			} elseif ( $norm_rel === $r_norm ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check whether a specific WordPress post/page/CPT is explicitly excluded from translation via MetaBox.
	 *
	 * @param int $post_id WordPress post ID.
	 * @return bool
	 */
	public function is_post_excluded( int $post_id ): bool {
		if ( $post_id <= 0 || ! function_exists( 'get_post_meta' ) ) {
			return false;
		}
		return '1' === (string) get_post_meta( $post_id, self::EXCLUDE_POST_META_KEY, true );
	}

	/**
	 * Extend WordPress & WooCommerce frontend search SQL (`posts_search`) on secondary languages
	 * so visitors searching in a target language (e.g., `/en/?s=shoes` or `/ja/?s=靴`) find matching
	 * translated titles, excerpts, and content stored in `{prefix}mlbs_translations`.
	 *
	 * Strictly preserves WordPress's `post_password = ''` clause outside the OR group.
	 *
	 * @param mixed $search Generated SQL WHERE search fragment.
	 * @param mixed $query  Current WP_Query instance.
	 * @return string
	 */
	public function filter_multilingual_search( mixed $search, mixed $query ): string {
		$search_sql = (string) ( $search ?? '' );
		if (
			! $this->is_secondary ||
			'' === trim( $search_sql ) ||
			( function_exists( 'is_admin' ) && is_admin() ) ||
			! ( $query instanceof \WP_Query ) ||
			! $query->is_search()
		) {
			return $search_sql;
		}

		if ( empty( $this->settings->get( 'enable_multilingual_search', true ) ) ) {
			return $search_sql;
		}

		$raw_term = trim( (string) $query->get( 's', '' ) );
		if ( '' === $raw_term ) {
			return $search_sql;
		}

		$words = preg_split( '/\s+/u', $raw_term ) ?: array();
		$words = array_values(
			array_slice(
				array_filter(
					array_map( static fn( $w ): string => trim( (string) $w ), $words ),
					static fn( string $w ): bool => '' !== $w
				),
				0,
				4
			)
		);
		if ( empty( $words ) ) {
			return $search_sql;
		}

		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return $search_sql;
		}

		$table      = $wpdb->prefix . 'mlbs_translations';
		$posts_tbl  = $wpdb->posts;
		$conditions = array();

		foreach ( $words as $word ) {
			$like = '%' . $wpdb->esc_like( $word ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Subquery composed for WP_Query posts_search filter.
			$sub = $wpdb->prepare(
				"SELECT DISTINCT object_id FROM %i WHERE object_type = 'post' AND target_locale = %s AND field_key IN ('post_title','post_content','post_excerpt') AND translated_text LIKE %s",
				$table,
				$this->current_locale,
				$like
			);
			if ( is_string( $sub ) && '' !== $sub ) {
				$conditions[] = "{$posts_tbl}.ID IN ({$sub})";
			}
		}

		if ( empty( $conditions ) ) {
			return $search_sql;
		}

		$mlbs_clause = '(' . implode( ' AND ', $conditions ) . ')';

		// Isolate any trailing post_password restriction so password-protected posts remain hidden.
		$pw_tail = '';
		if ( 1 === preg_match( '/(\s+AND\s+\([^)]*post_password\s*=\s*[\'"]{2}\)\s*)$/i', $search_sql, $pwm ) ) {
			$pw_tail    = $pwm[1];
			$search_sql = substr( $search_sql, 0, -strlen( $pw_tail ) );
		}

		$trimmed = ltrim( $search_sql );
		if ( 1 === preg_match( '/^AND\s+(\([\s\S]+\))\s*$/i', $trimmed, $sm ) ) {
			return ' AND ( ' . $sm[1] . ' OR ' . $mlbs_clause . ' ) ' . $pw_tail;
		}

		return $search_sql . $pw_tail;
	}

	/**
	 * Check whether the current frontend request is excluded by URL path or post-level exclusion meta.
	 *
	 * @return bool
	 */
	public function is_current_request_excluded(): bool {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( $this->is_path_excluded( $uri ) ) {
			return true;
		}
		if ( function_exists( 'is_singular' ) && is_singular() && function_exists( 'get_queried_object_id' ) ) {
			$pid = (int) get_queried_object_id();
			if ( $pid > 0 && $this->is_post_excluded( $pid ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * True for frontend dynamic AJAX/REST requests (WooCommerce Store API, `?wc-ajax=`,
	 * `admin-ajax.php`, and 3rd-party REST endpoints like Contact Form 7 / WPForms / Fluent Forms),
	 * explicitly excluding `?wc-api=` payment webhooks, `/wp-json/multibasa/`, and WP Admin screens.
	 *
	 * @param string $request_uri Raw request URI including query string.
	 * @return bool
	 */
	public function is_frontend_dynamic_context_request( string $request_uri ): bool {
		if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
			return false;
		}

		$path  = (string) ( wp_parse_url( $request_uri, PHP_URL_PATH ) ?? '/' );
		$query = (string) ( wp_parse_url( $request_uri, PHP_URL_QUERY ) ?? '' );
		$qvars = array();
		if ( '' !== $query ) {
			parse_str( $query, $qvars );
		}

		if ( isset( $qvars['wc-api'] ) ) {
			return false;
		}
		if ( str_contains( $path, '/multibasa/v1/' ) || ( isset( $qvars['rest_route'] ) && str_contains( (string) $qvars['rest_route'], '/multibasa/v1/' ) ) ) {
			return false;
		}
		if ( isset( $qvars['action'] ) && 'mlbs_track' === strtolower( trim( (string) $qvars['action'] ) ) ) {
			return false;
		}
		if ( isset( $qvars['wc-ajax'] ) ) {
			return true;
		}
		if ( ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || str_contains( $path, 'admin-ajax.php' ) ) {
			return true;
		}
		if ( str_contains( $path, '/wp-json/' ) || isset( $qvars['rest_route'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Backward-compatible alias for `is_frontend_dynamic_context_request()`.
	 */
	public function is_wc_dynamic_context_request( string $request_uri ): bool {
		return $this->is_frontend_dynamic_context_request( $request_uri );
	}

	/**
	 * Resolve visitor locale for frontend AJAX/REST requests from same-host non-admin `HTTP_REFERER`.
	 *
	 * @param string $request_uri Current AJAX or REST URI.
	 * @param string $referer_url HTTP_REFERER header value.
	 * @return string Active WP locale (falls back to default locale).
	 */
	public function resolve_frontend_context_locale( string $request_uri, string $referer_url ): string {
		if ( ! $this->is_frontend_dynamic_context_request( $request_uri ) || '' === trim( $referer_url ) ) {
			return $this->default_locale;
		}

		$ref_host  = strtolower( (string) ( wp_parse_url( $referer_url, PHP_URL_HOST ) ?? '' ) );
		$home_host = strtolower( (string) ( wp_parse_url( $this->raw_home_url(), PHP_URL_HOST ) ?? '' ) );
		if ( '' !== $ref_host && '' !== $home_host && $ref_host !== $home_host ) {
			return $this->default_locale;
		}

		$ref_path = (string) ( wp_parse_url( $referer_url, PHP_URL_PATH ) ?? '' );
		if ( str_contains( $ref_path, '/wp-admin' ) || str_contains( $ref_path, '/wp-login.php' ) ) {
			return $this->default_locale;
		}

		$saved_loc            = $this->current_locale;
		$saved_sec            = $this->is_secondary;
		$this->current_locale = $this->default_locale;
		$this->is_secondary   = false;

		$this->detect_active_locale( $referer_url );
		$resolved = $this->current_locale;

		$this->current_locale = $saved_loc;
		$this->is_secondary   = $saved_sec;

		return $resolved;
	}

	/**
	 * Backward-compatible alias for `resolve_frontend_context_locale()`.
	 */
	public function resolve_wc_context_locale( string $request_uri, string $referer_url ): string {
		return $this->resolve_frontend_context_locale( $request_uri, $referer_url );
	}

	/**
	 * Convert any URL on this WordPress site into its equivalent URL for `$target_locale`.
	 *
	 * Handles both domain-root installs (https://example.com/) and subpath installs
	 * (http://localhost/ide/wordpress/).
	 *
	 * @param string  $url           Source URL.
	 * @param string  $target_locale Target WP locale (e.g., 'en_US').
	 * @param ?string $home_base_url Optional home URL override (for unit tests).
	 * @return string Localized URL.
	 */
	public function get_url_for_locale( string $url, string $target_locale, ?string $home_base_url = null ): string {
		$home     = null !== $home_base_url ? rtrim( $home_base_url, '/' ) : rtrim( $this->raw_home_url(), '/' );
		$mode     = (string) $this->settings->get( 'url_mode', 'subdirectory' );
		$prefix_d = ! empty( $this->settings->get( 'prefix_default_locale', false ) );
		$catalog  = Settings::locale_catalog();
		$fallback = strtolower( explode( '_', str_replace( '-', '_', $target_locale ) )[0] );
		$code     = (string) ( $catalog[ $target_locale ]['code'] ?? $fallback );
		$all_code = array_keys( $this->get_active_language_map() );

		$parsed_url  = wp_parse_url( $url );
		$parsed_home = wp_parse_url( $home );
		if ( ! is_array( $parsed_url ) || ! is_array( $parsed_home ) ) {
			return $url;
		}

		// Only rewrite URLs belonging to this host.
		if ( isset( $parsed_url['host'], $parsed_home['host'] ) && strtolower( (string) $parsed_url['host'] ) !== strtolower( (string) $parsed_home['host'] ) ) {
			return $url;
		}

		$home_path = rtrim( (string) ( $parsed_home['path'] ?? '' ), '/' );
		$req_path  = (string) ( $parsed_url['path'] ?? '/' );

		// Extract path relative to WordPress home path.
		$rel_path = $req_path;
		if ( '' !== $home_path && str_starts_with( $rel_path, $home_path ) ) {
			$rel_path = substr( $rel_path, strlen( $home_path ) );
		}
		$rel_path = '/' . ltrim( $rel_path, '/' );

		// Strip any existing language prefix segment (/en/, /id/, /en-gb/, /pt-br/, /fil/).
		if ( preg_match( '#^/([a-z]{2,3}(?:-[a-z0-9]{2,4})?)(?:/(.*))?$#', $rel_path, $m ) && in_array( $m[1], $all_code, true ) ) {
			$rel_path = '/' . ltrim( (string) ( $m[2] ?? '' ), '/' );
		}

		// Parse query string and strip any existing ?lang=.
		$qvars = array();
		if ( ! empty( $parsed_url['query'] ) ) {
			parse_str( (string) $parsed_url['query'], $qvars );
			unset( $qvars['lang'] );
		}

		$is_default = ( $target_locale === $this->default_locale );
		if ( 'query' === $mode ) {
			if ( ! $is_default || $prefix_d ) {
				$qvars['lang'] = $code;
			}
			$final_path = $home_path . $rel_path;
		} else {
			if ( ! $is_default || $prefix_d ) {
				$final_path = $home_path . '/' . $code . ( '/' === $rel_path ? '/' : $rel_path );
			} else {
				$final_path = $home_path . $rel_path;
			}
		}

		$scheme = (string) ( $parsed_home['scheme'] ?? 'http' );
		$host   = (string) ( $parsed_home['host'] ?? 'localhost' );
		$port   = isset( $parsed_home['port'] ) ? ':' . (int) $parsed_home['port'] : '';
		$built  = $scheme . '://' . $host . $port . $final_path;

		if ( ! empty( $qvars ) ) {
			$built .= '?' . http_build_query( $qvars );
		}
		if ( ! empty( $parsed_url['fragment'] ) ) {
			$built .= '#' . (string) $parsed_url['fragment'];
		}

		return $built;
	}

	/**
	 * Build full language switcher items for the current page URL.
	 *
	 * @param ?string $current_url Optional explicit URL override.
	 * @return array<int, array{locale: string, code: string, hreflang: string, name: string, native: string, dir: string, flag: string, url: string, active: bool}>
	 */
	public function get_language_urls( ?string $current_url = null ): array {
		$base_url     = $current_url ?? $this->get_current_request_url();
		$catalog      = Settings::locale_catalog();
		$items        = array();
		$context_post = null;

		if ( null === $current_url ) {
			if ( function_exists( 'is_shop' ) && function_exists( 'wc_get_page_id' ) && is_shop() ) {
				$shop_id = (int) wc_get_page_id( 'shop' );
				$shop_p  = $shop_id > 0 ? get_post( $shop_id ) : null;
				if ( $shop_p instanceof \WP_Post && '' !== (string) $shop_p->post_name ) {
					$context_post = $shop_p;
				}
			} elseif ( function_exists( 'is_singular' ) && is_singular() ) {
				$queried = get_queried_object();
				if ( $queried instanceof \WP_Post && '' !== (string) $queried->post_name ) {
					$context_post = $queried;
				}
			}
		}

		foreach ( $this->get_active_language_map() as $code => $locale ) {
			$meta    = $catalog[ $locale ] ?? array(
				'code'   => $code,
				'name'   => $locale,
				'native' => $locale,
				'dir'    => 'ltr',
				'flag'   => $code,
			);
			$loc_url = null !== $context_post
				? $this->get_post_url_for_locale( $context_post, $locale, $base_url )
				: $this->get_url_for_locale( $base_url, $locale );

			$items[] = array(
				'locale'   => $locale,
				'code'     => $code,
				'hreflang' => self::locale_to_hreflang( $locale ),
				'name'     => (string) $meta['name'],
				'native'   => (string) $meta['native'],
				'dir'      => (string) $meta['dir'],
				'flag'     => (string) $meta['flag'],
				'url'      => $loc_url,
				'active'   => ( $locale === $this->current_locale ),
			);
		}

		return $items;
	}

	/**
	 * Build an accurate localized permalink for a singular Post/Page/CPT across any target locale.
	 *
	 * - Normalizes any currently active translated slug (Latin or Unicode Arabic/Korean/Japanese) back to `post_name`.
	 * - Applies the target locale's translated slug encoded once (RFC 3986) so browsers render native Arabic/Korean/Japanese URLs cleanly with zero 404s.
	 *
	 * @param \WP_Post $post          Current singular post object.
	 * @param string   $target_locale Target locale.
	 * @param string   $current_url   Current request URL.
	 * @return string
	 */
	public function get_post_url_for_locale( \WP_Post $post, string $target_locale, string $current_url ): string {
		$orig_slug = (string) $post->post_name;
		$base_url  = $current_url;

		// If the current URL uses a translated slug for the active locale, restore canonical `post_name` first.
		if ( '' !== $orig_slug && $this->is_secondary ) {
			$cur_rows = $this->translations->get_for_object( 'post', (int) $post->ID, $this->current_locale );
			$cur_slug = Settings::sanitize_unicode_slug( (string) ( $cur_rows['slug']['translated_text'] ?? '' ) );
			if ( '' !== $cur_slug && $cur_slug !== rawurldecode( $orig_slug ) ) {
				$decoded_base = rawurldecode( $base_url );
				$pattern      = '#/' . preg_quote( $cur_slug, '#' ) . '(?=/|$|\?|\#)#u';
				$restored     = preg_replace( $pattern, '/' . $orig_slug, $decoded_base, 1 );
				if ( is_string( $restored ) ) {
					$base_url = $restored;
				}
			}
		}

		$localized = $this->get_url_for_locale( $base_url, $target_locale );

		// Apply clean UTF-8 translated slug (encoded once for RFC 3986 HTTP wire format) for secondary locales.
		if (
			'' !== $orig_slug &&
			$target_locale !== $this->default_locale &&
			! empty( $this->settings->get( 'auto_translate_slugs', true ) )
		) {
			$target_rows = $this->translations->get_for_object( 'post', (int) $post->ID, $target_locale );
			$target_slug = Settings::sanitize_unicode_slug( (string) ( $target_rows['slug']['translated_text'] ?? '' ) );
			if ( '' !== $target_slug && $target_slug !== rawurldecode( $orig_slug ) && Settings::is_clean_unicode_slug( $target_slug ) ) {
				$wire_slug = rawurlencode( $target_slug );
				$pattern   = '#/' . preg_quote( $orig_slug, '#' ) . '(?=/|$|\?|\#)#';
				$swapped   = preg_replace( $pattern, '/' . $wire_slug, $localized, 1 );
				if ( is_string( $swapped ) ) {
					return $swapped;
				}
			}
		}

		return $localized;
	}

	/**
	 * Dynamically localize ANY internal URL (absolute or root-relative) to `$target_locale`,
	 * including resolving its target Post/Page/CPT and swapping in that language's translated UTF-8 slug.
	 *
	 * Safely skips external domains, `#anchors`, `mailto:`, `tel:`, `javascript:`, admin/REST/AJAX/wc-api,
	 * and static media files.
	 *
	 * @param string  $url           Raw href URL (absolute or root-relative).
	 * @param string  $target_locale Target WP locale (e.g., 'ar', 'ko_KR', 'id_ID').
	 * @param ?string $home_base_url Optional home URL override (for unit tests).
	 * @return string Dynamically localized URL for the active language.
	 */
	public function localize_internal_url( string $url, string $target_locale, ?string $home_base_url = null ): string {
		$trimmed = trim( $url );
		if (
			'' === $trimmed ||
			str_starts_with( $trimmed, '#' ) ||
			str_starts_with( $trimmed, '//' ) ||
			1 === preg_match( '/^(mailto|tel|javascript|data|sms|whatsapp):/i', $trimmed )
		) {
			return $url;
		}

		$home        = null !== $home_base_url ? rtrim( $home_base_url, '/' ) : rtrim( $this->raw_home_url(), '/' );
		$parsed_home = wp_parse_url( $home );
		if ( ! is_array( $parsed_home ) ) {
			return $url;
		}

		$is_relative = str_starts_with( $trimmed, '/' );
		$scheme      = (string) ( $parsed_home['scheme'] ?? 'http' );
		$host        = (string) ( $parsed_home['host'] ?? 'localhost' );
		$port        = isset( $parsed_home['port'] ) ? ':' . (int) $parsed_home['port'] : '';
		$origin      = $scheme . '://' . $host . $port;
		$home_path   = rtrim( (string) ( $parsed_home['path'] ?? '' ), '/' );

		$abs_url = $is_relative ? $origin . $trimmed : $trimmed;
		$parsed  = wp_parse_url( $abs_url );
		if ( ! is_array( $parsed ) || empty( $parsed['host'] ) ) {
			return $url;
		}

		// Never touch external hosts.
		if ( strtolower( (string) $parsed['host'] ) !== strtolower( $host ) ) {
			return $url;
		}

		$path_only = (string) ( $parsed['path'] ?? '/' );
		if ( '' !== $home_path && ! str_starts_with( $path_only, $home_path ) ) {
			return $url;
		}

		// Respect mandatory bypass allowlist (wp-admin, wp-json, wc-api, uploads, static files).
		$uri_check = $path_only . ( ! empty( $parsed['query'] ) ? '?' . (string) $parsed['query'] : '' );
		if ( $this->should_bypass_request( $uri_check ) ) {
			return $url;
		}

		// Attempt to resolve the target Post/Page/CPT so its translated slug updates dynamically too!
		$post_id = $this->resolve_post_id_from_path( $path_only, $home_path );
		if ( $post_id > 0 && function_exists( 'get_post' ) ) {
			$post = get_post( $post_id );
			if ( $post instanceof \WP_Post && '' !== (string) $post->post_name ) {
				$canonical_url = $this->restore_canonical_slug_in_url( $abs_url, $post );
				$localized     = $this->get_url_for_locale( $canonical_url, $target_locale, $home_base_url );

				if (
					$target_locale !== $this->default_locale &&
					! empty( $this->settings->get( 'auto_translate_slugs', true ) )
				) {
					$target_rows = $this->translations->get_for_object( 'post', $post_id, $target_locale );
					$target_slug = Settings::sanitize_unicode_slug( (string) ( $target_rows['slug']['translated_text'] ?? '' ) );
					if ( '' !== $target_slug && $target_slug !== rawurldecode( (string) $post->post_name ) && Settings::is_clean_unicode_slug( $target_slug ) ) {
						$pattern = '#/' . preg_quote( (string) $post->post_name, '#' ) . '(?=/|$|\?|\#)#';
						$swapped = preg_replace( $pattern, '/' . rawurlencode( $target_slug ), $localized, 1 );
						if ( is_string( $swapped ) ) {
							$localized = $swapped;
						}
					}
				}

				return $is_relative && str_starts_with( $localized, $origin )
					? substr( $localized, strlen( $origin ) )
					: $localized;
			}
		}

		$localized = $this->get_url_for_locale( $abs_url, $target_locale, $home_base_url );
		return $is_relative && str_starts_with( $localized, $origin )
			? substr( $localized, strlen( $origin ) )
			: $localized;
	}

	/**
	 * Restore a post's canonical `post_name` inside an internal URL if it currently contains any translated slug.
	 */
	private function restore_canonical_slug_in_url( string $abs_url, \WP_Post $post ): string {
		$orig_slug = (string) $post->post_name;
		if ( '' === $orig_slug ) {
			return $abs_url;
		}
		$decoded = rawurldecode( $abs_url );
		if ( str_contains( $decoded, '/' . $orig_slug ) ) {
			return $abs_url;
		}

		$parsed = wp_parse_url( $decoded );
		$path   = trim( (string) ( $parsed['path'] ?? '' ), '/' );
		if ( '' === $path ) {
			return $abs_url;
		}
		$parts    = explode( '/', $path );
		$target_s = (string) end( $parts );
		$wc_eps   = $this->get_woocommerce_endpoints();
		// Preserve WooCommerce endpoint suffixes (/my-account/orders/, /내-계정/orders/) & /page/N/ pagination!
		$n_parts = count( $parts );
		if ( $n_parts >= 2 && isset( $wc_eps[ $parts[ $n_parts - 1 ] ] ) ) {
			$target_s = (string) $parts[ $n_parts - 2 ];
		} elseif ( $n_parts >= 3 && isset( $wc_eps[ $parts[ $n_parts - 2 ] ] ) ) {
			$target_s = (string) $parts[ $n_parts - 3 ];
		} elseif ( $n_parts >= 3 && 'page' === $parts[ $n_parts - 2 ] && ctype_digit( (string) $parts[ $n_parts - 1 ] ) ) {
			$target_s = (string) $parts[ $n_parts - 3 ];
		}
		if ( '' !== $target_s && $target_s !== $orig_slug ) {
			$u_flag   = ( function_exists( 'mb_check_encoding' ) && mb_check_encoding( $target_s, 'UTF-8' ) && mb_check_encoding( $decoded, 'UTF-8' ) ) ? 'u' : '';
			$pattern  = '#/' . preg_quote( $target_s, '#' ) . '(?=/|$|\?|\#)#' . $u_flag;
			$restored = preg_replace( $pattern, '/' . $orig_slug, $decoded, 1 );
			if ( is_string( $restored ) ) {
				return $restored;
			}
		}

		return $abs_url;
	}

	/**
	 * Resolve a WordPress Post/Page/CPT ID from an internal URL path with per-request caching.
	 */
	private function resolve_post_id_from_path( string $path, string $home_path ): int {
		$rel = $path;
		if ( '' !== $home_path && str_starts_with( $rel, $home_path ) ) {
			$rel = substr( $rel, strlen( $home_path ) );
		}
		$rel = '/' . ltrim( $rel, '/' );

		$all_codes = array_keys( $this->get_active_language_map() );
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

		$parts    = explode( '/', $clean_rel );
		$last_seg = Settings::sanitize_unicode_slug( (string) end( $parts ) );
		// Handle WooCommerce My Account / Checkout endpoints (e.g. /my-account/orders/ or /내-계정/orders/) by resolving the parent page segment!
		$wc_ep_map = $this->get_woocommerce_endpoints();
		if ( count( $parts ) >= 2 ) {
			if ( isset( $wc_ep_map[ $parts[1] ] ) ) {
				$last_seg = Settings::sanitize_unicode_slug( (string) $parts[0] );
			} elseif ( 'page' === $parts[ count( $parts ) - 2 ] && ctype_digit( (string) end( $parts ) ) && count( $parts ) >= 3 ) {
				$last_seg = Settings::sanitize_unicode_slug( (string) $parts[ count( $parts ) - 3 ] );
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
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$native_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} WHERE (post_name = %s OR post_name = %s) AND post_status = 'publish' AND post_type NOT IN ('revision','nav_menu_item','attachment') LIMIT 1",
					$last_seg,
					$raw_encoded
				)
			);
			if ( null !== $native_id ) {
				$found_id = (int) $native_id;
			}
		}

		if ( 0 === $found_id && $wpdb instanceof \wpdb ) {
			$trans_id = $this->translations->find_object_by_slug_any_locale( $last_seg, 'post' );
			if ( null !== $trans_id && $trans_id > 0 ) {
				$found_id = $trans_id;
			}
		}

		$this->url_post_id_cache[ $clean_rel ] = $found_id;
		return $found_id;
	}

	/**
	 * Format WP locale to BCP 47 hreflang code (e.g., id_ID -> id, en_US -> en, en_GB -> en-GB, zh_CN -> zh-Hans).
	 *
	 * Strictly follows Google Search Central ISO 639-1 / BCP 47 language codes (e.g., Japanese = `ja`, NOT `jp`).
	 *
	 * @param string $locale WP locale.
	 * @return string
	 */
	public static function locale_to_hreflang( string $locale ): string {
		$catalog = Settings::locale_catalog();
		if ( ! empty( $catalog[ $locale ]['hreflang'] ) ) {
			return (string) $catalog[ $locale ]['hreflang'];
		}
		return match ( $locale ) {
			'zh_CN' => 'zh-Hans',
			'zh_TW' => 'zh-Hant',
			default => strtolower( explode( '_', str_replace( '-', '_', $locale ) )[0] ),
		};
	}

	/**
	 * Format WP locale to standard OpenGraph `og:locale` format (`language_TERRITORY`, e.g., `ja_JP`, `ar_AR`, `id_ID`).
	 *
	 * @param string $locale WP locale.
	 * @return string
	 */
	public static function locale_to_og_locale( string $locale ): string {
		$catalog = Settings::locale_catalog();
		if ( ! empty( $catalog[ $locale ]['og_locale'] ) ) {
			return (string) $catalog[ $locale ]['og_locale'];
		}
		if ( str_contains( $locale, '_' ) ) {
			return $locale;
		}
		$lower = strtolower( $locale );
		return match ( $lower ) {
			'ja'    => 'ja_JP',
			'ar'    => 'ar_AR',
			'ko'    => 'ko_KR',
			'id'    => 'id_ID',
			'en'    => 'en_US',
			'ms'    => 'ms_MY',
			'zh'    => 'zh_CN',
			'fr'    => 'fr_FR',
			'de'    => 'de_DE',
			'es'    => 'es_ES',
			'nl'    => 'nl_NL',
			default => $lower . '_' . strtoupper( substr( $lower, 0, 2 ) ),
		};
	}

	/**
	 * Strip marketing/tracking query parameters (`utm_*`, `fbclid`, `gclid`, `mc_*`) from canonical & hreflang URLs.
	 *
	 * @param string $url Raw URL.
	 * @return string Clean canonical URL.
	 */
	public static function strip_tracking_params( string $url ): string {
		$parsed = wp_parse_url( $url );
		if ( ! is_array( $parsed ) || empty( $parsed['query'] ) ) {
			return $url;
		}
		parse_str( (string) $parsed['query'], $qvars );
		$cleaned = array();
		foreach ( $qvars as $k => $v ) {
			$lk = strtolower( (string) $k );
			if (
				str_starts_with( $lk, 'utm_' ) ||
				in_array( $lk, array( 'fbclid', 'gclid', 'gbraid', 'wbraid', 'msclkid', 'mc_cid', 'mc_eid', 'yclid', 'mlbs_live_editor', 'mlbs_live_preview' ), true )
			) {
				continue;
			}
			$cleaned[ $k ] = $v;
		}
		$base = explode( '?', $url, 2 )[0];
		$frag = ! empty( $parsed['fragment'] ) ? '#' . (string) $parsed['fragment'] : '';
		return empty( $cleaned ) ? $base . $frag : $base . '?' . http_build_query( $cleaned ) . $frag;
	}

	/**
	 * Register MultiBasa's per-language XML sitemap provider with WordPress Core Sitemaps (`/wp-sitemap.xml`).
	 *
	 * @return void
	 */
	public function register_multilingual_sitemap(): void {
		if ( ! function_exists( 'wp_register_sitemap_provider' ) || ! class_exists( '\WP_Sitemaps_Provider' ) ) {
			return;
		}
		if ( count( $this->get_active_language_map() ) < 2 ) {
			return;
		}
		wp_register_sitemap_provider(
			'multibasa',
			new MultilingualSitemapProvider( $this->settings, $this->translations, $this )
		);
	}

	/**
	 * Check whether a locale is Right-to-Left (RTL).
	 *
	 * @param string $locale WP locale.
	 * @return bool
	 */
	public static function is_rtl_locale( string $locale ): bool {
		$catalog = Settings::locale_catalog();
		if ( isset( $catalog[ $locale ]['dir'] ) ) {
			return 'rtl' === $catalog[ $locale ]['dir'];
		}
		$base = strtolower( explode( '_', str_replace( '-', '_', $locale ) )[0] );
		return in_array( $base, array( 'ar', 'dv', 'fa', 'he', 'ps', 'ur' ), true );
	}

	/**
	 * Detect known search engine crawlers so we never interfere with indexing.
	 *
	 * @param string $user_agent HTTP User-Agent string.
	 * @return bool
	 */
	public static function is_crawler( string $user_agent ): bool {
		return 1 === preg_match( '/googlebot|bingbot|yandex|duckduckbot|baiduspider|slurp|facebookexternalhit|twitterbot|ahrefsbot|semrushbot|mj12bot|dotbot|gptbot|claudebot|bytespider|petalbot|applebot|headlesschrome|lighthouse|python-requests|curl\/|wget\//i', $user_agent );
	}

	/**
	 * Filter callback for `determine_locale` and `locale`.
	 *
	 * @param string $locale Original WP locale.
	 * @return string
	 */
	public function filter_locale( mixed $locale ): string {
		return $this->current_locale;
	}

	/**
	 * Filter callback for `language_attributes` ensuring accurate `lang` and `dir="rtl"`.
	 *
	 * @param mixed $output Existing HTML attributes string.
	 * @return string
	 */
	public function filter_language_attributes( mixed $output ): string {
		$output = (string) ( $output ?? '' );
		$bcp47  = str_replace( '_', '-', $this->current_locale );
		if ( preg_match( '/lang="[^"]*"/', $output ) ) {
			$output = (string) preg_replace( '/lang="[^"]*"/', 'lang="' . esc_attr( $bcp47 ) . '"', $output );
		} else {
			$output = trim( $output . ' lang="' . esc_attr( $bcp47 ) . '"' );
		}

		if ( self::is_rtl_locale( $this->current_locale ) ) {
			if ( preg_match( '/dir="[^"]*"/', $output ) ) {
				$output = (string) preg_replace( '/dir="[^"]*"/', 'dir="rtl"', $output );
			} else {
				$output = 'dir="rtl" ' . $output;
			}
		}

		return $output;
	}

	/**
	 * Register rewrite tag on init.
	 *
	 * @return void
	 */
	public function register_rewrite_tags(): void {
		add_rewrite_tag( '%mlbs_lang%', '([a-z]{2,3}(?:-[a-z0-9]{2,4})?)' );
	}

	/**
	 * Resolve translated post/page/CPT slugs back to their canonical WordPress query vars without 404s.
	 *
	 * Handles Posts, Pages (including child pages where `/%postname%/` places unknown slugs in `name`),
	 * Attachments fallback, and Custom Post Types / WooCommerce products cleanly by unsetting conflicting vars.
	 *
	 * @param array<string, mixed> $query_vars WP main query vars.
	 * @return array<string, mixed>
	 */
	public function resolve_translated_slug_query( array $query_vars ): array {
		// 1. Handle multi-segment WooCommerce endpoints & pagination on translated page slugs:
		//    e.g., /ko/내-계정/orders/, /ko/내-계정/view-order/42/, /ko/결제하기/order-received/42/, /ko/쇼핑하기/page/2/
		$endpoint_resolved = $this->resolve_woocommerce_or_paged_translated_route( $query_vars );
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

		$slug = Settings::sanitize_unicode_slug( $raw_slug );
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
	 * Lookup a Post/Page/CPT ID matching a translated slug (active locale first, then cross-locale 404-prevention fallback).
	 */
	private function find_post_id_for_translated_slug( string $slug ): ?int {
		$post_id = null;
		if ( $this->is_secondary ) {
			$post_id = $this->translations->find_object_by_slug( $slug, $this->current_locale, 'post' );
		}
		if ( null === $post_id ) {
			$any_id = $this->translations->find_object_by_slug_any_locale( $slug, 'post' );
			if ( null !== $any_id && ! $this->native_post_slug_exists( $slug ) ) {
				$post_id = $any_id;
			}
		}
		return ( null !== $post_id && $post_id > 0 ) ? $post_id : null;
	}

	/**
	 * Return map of WooCommerce endpoint slug => query_var key (e.g., ['orders' => 'orders', 'edit-account' => 'edit-account']).
	 *
	 * @return array<string, string>
	 */
	private function get_woocommerce_endpoints(): array {
		$defaults = array(
			'order-pay'                  => 'order-pay',
			'order-received'             => 'order-received',
			'orders'                     => 'orders',
			'view-order'                 => 'view-order',
			'downloads'                  => 'downloads',
			'edit-account'               => 'edit-account',
			'edit-address'               => 'edit-address',
			'payment-methods'            => 'payment-methods',
			'lost-password'              => 'lost-password',
			'customer-logout'            => 'customer-logout',
			'add-payment-method'         => 'add-payment-method',
			'delete-payment-method'      => 'delete-payment-method',
			'set-default-payment-method' => 'set-default-payment-method',
		);

		if ( function_exists( 'WC' ) && is_object( WC() ) && isset( WC()->query ) && is_object( WC()->query ) && method_exists( WC()->query, 'get_query_vars' ) ) {
			foreach ( (array) WC()->query->get_query_vars() as $qvar => $ep_slug ) {
				$ep_str = trim( (string) $ep_slug );
				if ( '' !== $ep_str ) {
					$defaults[ $ep_str ] = (string) $qvar;
				}
			}
		}

		return $defaults;
	}

	/**
	 * Resolve WooCommerce My Account / Checkout endpoints and `/page/N/` pagination when the parent page uses a translated slug.
	 *
	 * Prevents 404s on URLs such as `/ko/내-계정/orders/`, `/ko/결제하기/order-received/123/`, or `/ko/쇼핑하기/page/2/`.
	 *
	 * @param array<string, mixed> $query_vars WP query vars.
	 * @return ?array<string, mixed> Resolved query vars or null if not matched.
	 */
	private function resolve_woocommerce_or_paged_translated_route( array $query_vars ): ?array {
		$rel_path = '';
		if ( ! empty( $query_vars['pagename'] ) && str_contains( (string) $query_vars['pagename'], '/' ) ) {
			$rel_path = trim( (string) $query_vars['pagename'], '/' );
		} elseif ( isset( $_SERVER['REQUEST_URI'] ) ) {
			$req_path  = rawurldecode( (string) ( wp_parse_url( (string) wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$home_path = rtrim( (string) ( wp_parse_url( $this->raw_home_url(), PHP_URL_PATH ) ?? '' ), '/' );
			if ( '' !== $home_path && str_starts_with( $req_path, $home_path ) ) {
				$req_path = substr( $req_path, strlen( $home_path ) );
			}
			$req_path  = '/' . ltrim( $req_path, '/' );
			$all_codes = array_keys( $this->get_active_language_map() );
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

		$first_slug = Settings::sanitize_unicode_slug( $segments[0] );
		if ( '' === $first_slug ) {
			return null;
		}

		// Case A: /{translated-page}/{wc-endpoint}[/{value}] (e.g. /ko/내-계정/orders/ or /ko/내-계정/edit-address/billing/)
		$wc_endpoints = $this->get_woocommerce_endpoints();
		$ep_segment   = $segments[1];
		if ( isset( $wc_endpoints[ $ep_segment ] ) ) {
			$post_id = $this->find_post_id_for_translated_slug( $first_slug );
			if ( null !== $post_id ) {
				$post = get_post( $post_id );
				if ( $post instanceof \WP_Post && 'page' === $post->post_type ) {
					$resolved                       = $this->apply_resolved_post_query_vars( $query_vars, $post );
					$ep_qvar                        = $wc_endpoints[ $ep_segment ];
					$resolved[ $ep_qvar ]           = count( $segments ) > 2 ? implode( '/', array_slice( $segments, 2 ) ) : '';
					return $resolved;
				}
			}
		}

		// Case B: /{translated-shop-or-page}/page/{N}/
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

	/**
	 * Prevent `redirect_canonical` from stripping the active secondary language prefix or looping on UTF-8 Unicode slugs.
	 *
	 * @param mixed $redirect_url  Proposed canonical redirect URL.
	 * @param mixed $requested_url Original requested URL.
	 * @return mixed
	 */
	public function filter_redirect_canonical( mixed $redirect_url, mixed $requested_url ): mixed {
		if ( ! $this->is_secondary || ! is_string( $redirect_url ) || '' === $redirect_url ) {
			return $redirect_url;
		}

		$localized = $this->get_url_for_locale( $redirect_url, $this->current_locale );
		$req_str   = is_string( $requested_url ) ? $requested_url : '';

		// Compare decoded UTF-8 URLs so uppercase/lowercase percent-hex (`%D9%85` vs `%d9%85`) never causes redirect loops.
		if (
			'' !== $req_str &&
			rawurldecode( rtrim( $localized, '/' ) ) === rawurldecode( rtrim( $req_str, '/' ) ) &&
			str_ends_with( $req_str, '/' ) === str_ends_with( $localized, '/' )
		) {
			return false;
		}

		return $localized;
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

		// WooCommerce Shop Page must resolve to the `product` post type archive (not a blank `pagename=shop` page!).
		if (
			'page' === $post->post_type &&
			function_exists( 'wc_get_page_id' ) &&
			(int) $post->ID > 0 &&
			(int) $post->ID === (int) wc_get_page_id( 'shop' )
		) {
			unset( $query_vars['page'], $query_vars['pagename'] );
			$query_vars['post_type'] = 'product';
			return $query_vars;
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
	 * Check whether any published native post/page/CPT already owns `$slug` as its canonical `post_name`.
	 */
	private function native_post_slug_exists( string $slug ): bool {
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_status = 'publish' LIMIT 1",
				$slug
			)
		);
		return null !== $exists;
	}

	/**
	 * Check whether an external full SEO plugin already emits canonical and OpenGraph locale tags.
	 */
	private function has_external_seo_plugin(): bool {
		return defined( 'WPSEO_VERSION' ) ||
			defined( 'RANK_MATH_VERSION' ) ||
			defined( 'AIOSEO_VERSION' ) ||
			defined( 'SEOPRESS_VERSION' );
	}

	/**
	 * Emit Google Search Central compliant `<link rel="canonical">` (homepage/archive),
	 * bidirectional `<link rel="alternate" hreflang="...">` + `x-default`, and OpenGraph
	 * `og:locale` / `og:locale:alternate` tags into `wp_head`.
	 *
	 * Never emits hreflang/canonical on 404, search results, preview, or feed endpoints.
	 *
	 * @return void
	 */
	public function render_seo_head_tags(): void {
		if (
			$this->is_current_request_excluded() ||
			( function_exists( 'is_404' ) && is_404() ) ||
			( function_exists( 'is_search' ) && is_search() ) ||
			( function_exists( 'is_preview' ) && is_preview() ) ||
			( function_exists( 'is_feed' ) && is_feed() )
		) {
			return;
		}

		$items = $this->get_language_urls();
		if ( count( $items ) < 2 ) {
			return;
		}

		$has_seo_plugin = $this->has_external_seo_plugin();
		$active_url     = '';
		$default_url    = '';

		echo "\n<!-- MultiBasa Multilingual SEO -->\n";

		foreach ( $items as $item ) {
			$clean_url = self::strip_tracking_params( (string) $item['url'] );
			if ( $item['active'] ) {
				$active_url = $clean_url;
			}
			if ( $item['locale'] === $this->default_locale ) {
				$default_url = $clean_url;
			}
			printf(
				'<link rel="alternate" hreflang="%s" href="%s" />' . "\n",
				esc_attr( $item['hreflang'] ),
				esc_url( $clean_url )
			);
		}

		if ( '' !== $default_url ) {
			printf(
				'<link rel="alternate" hreflang="x-default" href="%s" />' . "\n",
				esc_url( $default_url )
			);
		}

		// WordPress Core `rel_canonical()` only runs on `is_singular()`. Emit self-referencing canonical
		// on localized homepages & archive pages when no external SEO plugin handles canonicals.
		if (
			! $has_seo_plugin &&
			'' !== $active_url &&
			function_exists( 'is_singular' ) &&
			! is_singular() &&
			(
				( function_exists( 'is_front_page' ) && is_front_page() ) ||
				( function_exists( 'is_home' ) && is_home() ) ||
				( function_exists( 'is_archive' ) && is_archive() )
			)
		) {
			printf(
				'<link rel="canonical" href="%s" />' . "\n",
				esc_url( $active_url )
			);
		}

		// Emit OpenGraph `og:locale` & `og:locale:alternate` when no external SEO plugin handles OpenGraph.
		if ( ! $has_seo_plugin ) {
			printf(
				'<meta property="og:locale" content="%s" />' . "\n",
				esc_attr( self::locale_to_og_locale( $this->current_locale ) )
			);
			foreach ( $items as $item ) {
				if ( $item['active'] ) {
					continue;
				}
				printf(
					'<meta property="og:locale:alternate" content="%s" />' . "\n",
					esc_attr( self::locale_to_og_locale( $item['locale'] ) )
				);
			}
		}
	}

	/**
	 * Filter `home_url` when viewing a secondary language (skipping admin/REST paths).
	 *
	 * @param string  $url         Built URL.
	 * @param string  $path        Relative path.
	 * @param ?string $orig_scheme Scheme.
	 * @param ?int    $blog_id     Blog ID.
	 * @return string
	 */
	public function filter_home_url( mixed $url, mixed $path = '', mixed $orig_scheme = null, mixed $blog_id = null ): string {
		$url_str = (string) ( $url ?? '' );
		if ( '' === $url_str || $this->should_bypass_request( $url_str ) ) {
			return $url_str;
		}
		return $this->get_url_for_locale( $url_str, $this->current_locale );
	}

	/**
	 * Filter post/page/term permalinks when viewing a secondary language.
	 *
	 * @param mixed $permalink Generated permalink.
	 * @return string
	 */
	public function filter_permalink( mixed $permalink ): string {
		$url_str = (string) ( $permalink ?? '' );
		if ( '' === $url_str || $this->should_bypass_request( $url_str ) ) {
			return $url_str;
		}
		return $this->get_url_for_locale( $url_str, $this->current_locale );
	}

	/**
	 * Detect active locale from URL prefix (/en/) or query parameter (?lang=en).
	 *
	 * @param string $request_uri Raw REQUEST_URI.
	 * @return void
	 */
	private function detect_active_locale( string $request_uri ): void {
		$lang_map = $this->get_active_language_map();
		$query    = (string) ( wp_parse_url( $request_uri, PHP_URL_QUERY ) ?? '' );

		// 1. Check ?lang=xx query param first.
		if ( '' !== $query ) {
			parse_str( $query, $qvars );
			$qcode = strtolower( sanitize_key( (string) ( $qvars['lang'] ?? '' ) ) );
			if ( '' !== $qcode && isset( $lang_map[ $qcode ] ) ) {
				$this->current_locale = $lang_map[ $qcode ];
				$this->is_secondary   = ( $this->current_locale !== $this->default_locale );
				return;
			}
		}

		// 2. Check subdirectory prefix relative to home path.
		$home_path = rtrim( (string) ( wp_parse_url( $this->raw_home_url(), PHP_URL_PATH ) ?? '' ), '/' );
		$req_path  = (string) ( wp_parse_url( $request_uri, PHP_URL_PATH ) ?? '/' );
		$rel_path  = $req_path;
		if ( '' !== $home_path && str_starts_with( $rel_path, $home_path ) ) {
			$rel_path = substr( $rel_path, strlen( $home_path ) );
		}
		$rel_path = '/' . ltrim( $rel_path, '/' );

		if ( preg_match( '#^/([a-z]{2,3}(?:-[a-z0-9]{2,4})?)(?:/|$)#', $rel_path, $m ) && isset( $lang_map[ $m[1] ] ) ) {
			$this->current_locale = $lang_map[ $m[1] ];
			$this->is_secondary   = ( $this->current_locale !== $this->default_locale );
		}
	}

	/**
	 * Return language-prefix-stripped canonical relative path (e.g., `/ko/sample-page/` -> `/sample-page/`).
	 *
	 * @param string $url_or_uri Full URL or REQUEST_URI.
	 * @return string Normalized relative path starting with `/`.
	 */
	public function get_canonical_relative_path( string $url_or_uri ): string {
		$home_path = rtrim( (string) ( wp_parse_url( $this->raw_home_url(), PHP_URL_PATH ) ?? '' ), '/' );
		$req_path  = (string) ( wp_parse_url( $url_or_uri, PHP_URL_PATH ) ?? '/' );
		$rel       = $req_path;
		if ( '' !== $home_path && str_starts_with( $rel, $home_path ) ) {
			$rel = substr( $rel, strlen( $home_path ) );
		}
		$rel      = '/' . ltrim( $rel, '/' );
		$lang_map = $this->get_active_language_map();
		if ( preg_match( '#^/([a-z]{2,3}(?:-[a-z0-9]{2,4})?)(/.*)?$#', $rel, $m ) && isset( $lang_map[ $m[1] ] ) ) {
			$rel = ! empty( $m[2] ) ? (string) $m[2] : '/';
		}
		return '/' . ltrim( rawurldecode( $rel ), '/' );
	}

	/**
	 * Retrieve unfiltered home URL directly from wp_options to prevent infinite filter recursion.
	 */
	private function raw_home_url(): string {
		if ( function_exists( 'get_option' ) ) {
			$opt = (string) get_option( 'home', '' );
			if ( '' !== $opt ) {
				return $opt;
			}
		}
		return 'http://localhost';
	}

	/**
	 * Reconstruct current request URL safely.
	 */
	private function get_current_request_url(): string {
		$home   = rtrim( $this->raw_home_url(), '/' );
		$scheme = (string) ( wp_parse_url( $home, PHP_URL_SCHEME ) ?? 'http' );
		$host   = (string) ( wp_parse_url( $home, PHP_URL_HOST ) ?? 'localhost' );
		$port   = wp_parse_url( $home, PHP_URL_PORT );
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		return $scheme . '://' . $host . ( $port ? ':' . (int) $port : '' ) . $uri;
	}
}
