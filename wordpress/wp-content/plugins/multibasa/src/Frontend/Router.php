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

	private Settings $settings;
	private TranslationRepo $translations;
	private string $current_locale;
	private string $default_locale;
	private bool $is_secondary = false;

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
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( $this->should_bypass_request( $request_uri ) ) {
			return;
		}

		$this->detect_active_locale( $request_uri );

		add_filter( 'determine_locale', array( $this, 'filter_locale' ), 1 );
		add_filter( 'locale', array( $this, 'filter_locale' ), 1 );
		add_filter( 'language_attributes', array( $this, 'filter_language_attributes' ), 20, 1 );
		add_action( 'init', array( $this, 'register_rewrite_tags' ), 2 );
		add_filter( 'request', array( $this, 'resolve_translated_slug_query' ), 10, 1 );
		add_action( 'wp_head', array( $this, 'render_seo_head_tags' ), 2 );

		// Rewrite internal generated links & WP parse_request home_path cleanly when viewing a secondary language.
		if ( $this->is_secondary ) {
			add_filter( 'home_url', array( $this, 'filter_home_url' ), 20, 4 );
			add_filter( 'post_link', array( $this, 'filter_permalink' ), 20, 1 );
			add_filter( 'page_link', array( $this, 'filter_permalink' ), 20, 1 );
			add_filter( 'post_type_link', array( $this, 'filter_permalink' ), 20, 1 );
			add_filter( 'term_link', array( $this, 'filter_permalink' ), 20, 1 );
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
		$locales = array_merge(
			array( $this->default_locale ),
			(array) $this->settings->get( 'target_locales', array() )
		);

		$map = array();
		foreach ( $locales as $loc ) {
			$loc_str = (string) $loc;
			if ( '' === $loc_str ) {
				continue;
			}
			$code         = (string) ( $catalog[ $loc_str ]['code'] ?? strtolower( substr( $loc_str, 0, 2 ) ) );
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

		// Bypass WooCommerce payment gateway callbacks (?wc-api=...) & AJAX fragments (?wc-ajax=...).
		if ( '' !== $query ) {
			parse_str( $query, $qvars );
			if ( isset( $qvars['wc-api'] ) || isset( $qvars['wc-ajax'] ) || isset( $qvars['rest_route'] ) ) {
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
		$code     = (string) ( $catalog[ $target_locale ]['code'] ?? strtolower( substr( $target_locale, 0, 2 ) ) );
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

		// Strip any existing language prefix segment (/en/, /id/, etc.).
		if ( preg_match( '#^/([a-z]{2})(?:/(.*))?$#', $rel_path, $m ) && in_array( $m[1], $all_code, true ) ) {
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
		$base_url = $current_url ?? $this->get_current_request_url();
		$catalog  = Settings::locale_catalog();
		$items    = array();

		foreach ( $this->get_active_language_map() as $code => $locale ) {
			$meta    = $catalog[ $locale ] ?? array(
				'code'   => $code,
				'name'   => $locale,
				'native' => $locale,
				'dir'    => 'ltr',
				'flag'   => $code,
			);
			$items[] = array(
				'locale'   => $locale,
				'code'     => $code,
				'hreflang' => self::locale_to_hreflang( $locale ),
				'name'     => (string) $meta['name'],
				'native'   => (string) $meta['native'],
				'dir'      => (string) $meta['dir'],
				'flag'     => (string) $meta['flag'],
				'url'      => $this->get_url_for_locale( $base_url, $locale ),
				'active'   => ( $locale === $this->current_locale ),
			);
		}

		return $items;
	}

	/**
	 * Format WP locale to BCP 47 hreflang code (e.g., id_ID -> id, en_US -> en, zh_CN -> zh-Hans).
	 *
	 * @param string $locale WP locale.
	 * @return string
	 */
	public static function locale_to_hreflang( string $locale ): string {
		return match ( $locale ) {
			'zh_CN' => 'zh-Hans',
			'zh_TW' => 'zh-Hant',
			default => strtolower( substr( $locale, 0, 2 ) ),
		};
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
		return in_array( strtolower( substr( $locale, 0, 2 ) ), array( 'ar', 'he', 'fa', 'ur' ), true );
	}

	/**
	 * Detect known search engine crawlers so we never interfere with indexing.
	 *
	 * @param string $user_agent HTTP User-Agent string.
	 * @return bool
	 */
	public static function is_crawler( string $user_agent ): bool {
		return 1 === preg_match( '/googlebot|bingbot|yandex|duckduckbot|baiduspider|slurp|facebookexternalhit|twitterbot/i', $user_agent );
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
		add_rewrite_tag( '%mlbs_lang%', '([a-z]{2})' );
	}

	/**
	 * Resolve translated post slugs back to their canonical WordPress post_name when browsing secondary languages.
	 *
	 * @param array<string, mixed> $query_vars WP main query vars.
	 * @return array<string, mixed>
	 */
	public function resolve_translated_slug_query( array $query_vars ): array {
		if ( ! $this->is_secondary ) {
			return $query_vars;
		}

		$slug = '';
		if ( ! empty( $query_vars['name'] ) ) {
			$slug = sanitize_title( (string) $query_vars['name'] );
		} elseif ( ! empty( $query_vars['pagename'] ) ) {
			$parts = explode( '/', (string) $query_vars['pagename'] );
			$slug  = sanitize_title( (string) end( $parts ) );
		}

		if ( '' === $slug ) {
			return $query_vars;
		}

		$post_id = $this->translations->find_object_by_slug( $slug, $this->current_locale, 'post' );
		if ( null !== $post_id && $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( $post instanceof \WP_Post ) {
				if ( 'page' === $post->post_type ) {
					$query_vars['pagename'] = get_page_uri( $post );
				} else {
					$query_vars['name']      = $post->post_name;
					$query_vars['post_type'] = $post->post_type;
				}
			}
		}

		return $query_vars;
	}

	/**
	 * Emit `<link rel="alternate" hreflang="...">` and `x-default` into `wp_head`.
	 *
	 * @return void
	 */
	public function render_seo_head_tags(): void {
		$items = $this->get_language_urls();
		if ( count( $items ) < 2 ) {
			return;
		}

		echo "\n<!-- MultiBasa Multilingual SEO -->\n";
		$default_url = '';
		foreach ( $items as $item ) {
			if ( $item['locale'] === $this->default_locale ) {
				$default_url = $item['url'];
			}
			printf(
				'<link rel="alternate" hreflang="%s" href="%s" />' . "\n",
				esc_attr( $item['hreflang'] ),
				esc_url( $item['url'] )
			);
		}
		if ( '' !== $default_url ) {
			printf(
				'<link rel="alternate" hreflang="x-default" href="%s" />' . "\n",
				esc_url( $default_url )
			);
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

		if ( preg_match( '#^/([a-z]{2})(?:/|$)#', $rel_path, $m ) && isset( $lang_map[ $m[1] ] ) ) {
			$this->current_locale = $lang_map[ $m[1] ];
			$this->is_secondary   = ( $this->current_locale !== $this->default_locale );
		}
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
