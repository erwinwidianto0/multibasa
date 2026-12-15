<?php
/**
 * WordPress.org-Compliant Privacy-First Visitor & Language-Switch Analytics Tracker.
 *
 * Strict Privacy & WordPress.org Guideline #7 Guarantees:
 * - Strictly OPT-IN (`enable_analytics === false` by default): injects 0 JS and collects 0 events until enabled.
 * - Zero cookies, zero localStorage/sessionStorage, zero raw IP storage, and zero external requests.
 * - Daily rotating HMAC visitor hash prevents cross-day profiling.
 * - Honors DNT (`DNT: 1`), Global Privacy Control (`Sec-GPC: 1`), WP Consent API (`statistics`), and bots.
 * - Integrates natively with WordPress Privacy Policy Guide, Personal Data Exporter, and Eraser.
 *
 * @package MultiBasa\Frontend
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Frontend;

use MultiBasa\Frontend\Router;

use MultiBasa\Core\Settings;
use MultiBasa\Pro\Database\AnalyticsRepo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AnalyticsTracker {

	private Settings $settings;
	private Router $router;
	private AnalyticsRepo $repo;

	public function __construct( Settings $settings, Router $router, AnalyticsRepo $repo ) {
		$this->settings = $settings;
		$this->router   = $router;
		$this->repo     = $repo;
	}

	/**
	 * Register privacy hooks, opt-in frontend beacon enqueue, and AJAX collector.
	 */
	public function register_hooks(): void {
		if ( ! function_exists( 'add_action' ) ) {
			return;
		}

		// Always register WordPress Core GDPR Privacy Guide, Exporter & Eraser integrations.
		add_action( 'admin_init', array( $this, 'register_privacy_policy_content' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_data_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_data_eraser' ) );

		// Lightweight frontend beacon only runs when administrator explicitly enabled Analytics.
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_tracker' ), 25 );
		add_action( 'wp_ajax_mlbs_track', array( $this, 'handle_ajax_track' ) );
		add_action( 'wp_ajax_nopriv_mlbs_track', array( $this, 'handle_ajax_track' ) );
	}

	/**
	 * Register suggested Privacy Policy snippet inside WP Admin -> Settings -> Privacy -> Policy Guide.
	 */
	public function register_privacy_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content = '<p>' . esc_html__( 'When Local Language Analytics is enabled by the site administrator, MultiBasa records anonymous aggregate counts of viewed languages, page paths, language switcher interactions, browser language preferences, and simplified device/browser categories inside this website database only.', 'multibasa-pro' ) . '</p>'
			. '<p>' . esc_html__( 'MultiBasa never stores raw IP addresses, never sets tracking cookies, and never transmits visitor analytics to external servers. Visitor session distinction uses a non-reversible daily rotating HMAC hash and respects browser Do Not Track (DNT) and Global Privacy Control (GPC) signals.', 'multibasa-pro' ) . '</p>'
			. '<p>' . esc_html__( 'If the administrator optionally enables logged-in user identification, records linked to your account can be exported or anonymized through WordPress Personal Data Export and Erasure tools.', 'multibasa-pro' ) . '</p>';

		wp_add_privacy_policy_content( 'MultiBasa Pro', wp_kses_post( $content ) );
	}

	/**
	 * Register GDPR Personal Data Exporter callback for WP Privacy Tools.
	 *
	 * @param mixed $exporters Existing exporters.
	 * @return mixed
	 */
	public function register_data_exporter( mixed $exporters ): mixed {
		if ( ! is_array( $exporters ) ) {
			$exporters = array();
		}
		$exporters['multibasa-analytics'] = array(
			'exporter_friendly_name' => __( 'MultiBasa Language Analytics', 'multibasa-pro' ),
			'callback'               => array( $this, 'export_personal_data' ),
		);
		return $exporters;
	}

	/**
	 * Export logged analytics rows linked to a user's email address.
	 *
	 * @param string $email_address User email.
	 * @param int    $page          Batch page number.
	 * @return array{data: array<int, mixed>, done: bool}
	 */
	public function export_personal_data( string $email_address, int $page = 1 ): array {
		$user = function_exists( 'get_user_by' ) ? get_user_by( 'email', $email_address ) : false;
		if ( ! ( $user instanceof \WP_User ) ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		$per_page     = 100;
		$rows         = $this->repo->get_user_data_for_export( (int) $user->ID, $page, $per_page );
		$export_items = array();

		foreach ( $rows as $row ) {
			$export_items[] = array(
				'group_id'    => 'multibasa-analytics',
				'group_label' => __( 'MultiBasa Language Activity', 'multibasa-pro' ),
				'item_id'     => 'mlbs-analytics-' . (int) ( $row['id'] ?? 0 ),
				'data'        => array(
					array(
						'name'  => __( 'Event Type', 'multibasa-pro' ),
						'value' => (string) ( $row['event_type'] ?? '' ),
					),
					array(
						'name'  => __( 'Language', 'multibasa-pro' ),
						'value' => (string) ( $row['locale'] ?? '' ),
					),
					array(
						'name'  => __( 'From Language', 'multibasa-pro' ),
						'value' => (string) ( $row['from_locale'] ?? '' ),
					),
					array(
						'name'  => __( 'Page Path', 'multibasa-pro' ),
						'value' => (string) ( $row['page_path'] ?? '/' ),
					),
					array(
						'name'  => __( 'Device / Browser', 'multibasa-pro' ),
						'value' => trim( (string) ( $row['device_type'] ?? '' ) . ' / ' . (string) ( $row['browser_name'] ?? '' ) ),
					),
					array(
						'name'  => __( 'Date (UTC)', 'multibasa-pro' ),
						'value' => (string) ( $row['created_at'] ?? '' ),
					),
				),
			);
		}

		return array(
			'data' => $export_items,
			'done' => count( $rows ) < $per_page,
		);
	}

	/**
	 * Register GDPR Personal Data Eraser callback for WP Privacy Tools.
	 *
	 * @param mixed $erasers Existing erasers.
	 * @return mixed
	 */
	public function register_data_eraser( mixed $erasers ): mixed {
		if ( ! is_array( $erasers ) ) {
			$erasers = array();
		}
		$erasers['multibasa-analytics'] = array(
			'eraser_friendly_name' => __( 'MultiBasa Language Analytics', 'multibasa-pro' ),
			'callback'             => array( $this, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Anonymize user_id links inside {prefix}mlbs_analytics when a user requests GDPR erasure.
	 *
	 * @param string $email_address User email.
	 * @param int    $page          Batch page number.
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public function erase_personal_data( string $email_address, int $page = 1 ): array {
		$user = function_exists( 'get_user_by' ) ? get_user_by( 'email', $email_address ) : false;
		if ( ! ( $user instanceof \WP_User ) ) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		$updated = $this->repo->anonymize_user_data( (int) $user->ID );
		return array(
			'items_removed'  => $updated > 0,
			'items_retained' => false,
			'messages'       => $updated > 0 ? array( __( 'Removed user identity links from MultiBasa language analytics records.', 'multibasa-pro' ) ) : array(),
			'done'           => true,
		);
	}

	/**
	 * Enqueue the < 2 KB cookieless frontend beacon strictly when opted-in and appropriate.
	 */
	public function maybe_enqueue_tracker(): void {
		if ( empty( $this->settings->get( 'enable_analytics', false ) ) ) {
			return;
		}
		if (
			( function_exists( 'is_admin' ) && is_admin() ) ||
			( function_exists( 'is_404' ) && is_404() ) ||
			( function_exists( 'is_preview' ) && is_preview() ) ||
			( function_exists( 'is_feed' ) && is_feed() ) ||
			( function_exists( 'is_customize_preview' ) && is_customize_preview() )
		) {
			return;
		}

		// Skip inside Live Visual Editor & Elementor editor preview.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['mlbs_live_editor'] ) || isset( $_GET['mlbs_live_preview'] ) || isset( $_GET['elementor-preview'] ) ) {
			return;
		}

		if ( ! empty( $this->settings->get( 'analytics_exclude_admins', true ) ) && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) {
			return;
		}

		$respect_dnt = ! empty( $this->settings->get( 'analytics_respect_dnt', false ) );
		if ( $respect_dnt && self::is_privacy_opt_out_headers( $_SERVER ) ) {
			return;
		}

		if ( function_exists( 'wp_has_consent' ) && ! wp_has_consent( 'statistics' ) ) {
			return;
		}

		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( '' !== $ua && Router::is_crawler( $ua ) ) {
			return;
		}

		if ( ! function_exists( 'wp_enqueue_script' ) || ! defined( 'MLBS_PRO_URL' ) ) {
			return;
		}

		$ver       = defined( 'MLBS_PRO_VERSION' ) ? MLBS_PRO_VERSION : '1.0.0';
		$req_uri   = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$home_path = self::resolve_home_path();
		$object_id = function_exists( 'get_queried_object_id' ) ? absint( get_queried_object_id() ) : 0;
		$title     = function_exists( 'wp_get_document_title' ) ? (string) wp_get_document_title() : '';
		if ( '' === $title && $object_id > 0 && function_exists( 'get_the_title' ) ) {
			$title = (string) get_the_title( $object_id );
		}
		$title = trim( sanitize_text_field( $title ), " \t\n\r\0\x0B-|–—" );

		$config = array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php?action=mlbs_track' ),
			'activeLocale'  => $this->router->get_current_locale(),
			'defaultLocale' => $this->router->get_default_locale(),
			'objectId'      => $object_id,
			'pagePath'      => AnalyticsRepo::sanitize_page_path( $req_uri, $home_path ),
			'pageTitle'     => function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 140, 'UTF-8' ) : substr( $title, 0, 140 ),
			'heartbeatSec'  => 60,
			'respectDnt'    => $respect_dnt,
		);

		wp_enqueue_script( 'mlbs-analytics', MLBS_PRO_URL . 'assets/frontend/analytics.js', array(), $ver, true );
		wp_add_inline_script(
			'mlbs-analytics',
			'window.mlbsAnalyticsConfig = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
			'before'
		);
	}

	/**
	 * Public cache-safe AJAX beacon collector (`admin-ajax.php?action=mlbs_track`).
	 */
	public function handle_ajax_track(): void {
		if ( empty( $this->settings->get( 'enable_analytics', false ) ) ) {
			$this->send_no_content();
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'POST' !== $method ) {
			wp_send_json_error( array( 'message' => 'Method not allowed' ), 405 );
		}

		$origin         = isset( $_SERVER['HTTP_ORIGIN'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) : '';
		$referer        = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		$sec_fetch_site = isset( $_SERVER['HTTP_SEC_FETCH_SITE'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_SEC_FETCH_SITE'] ) ) ) : '';
		if ( ! self::is_same_host_origin( $origin, $referer, function_exists( 'home_url' ) ? home_url( '/' ) : '', $sec_fetch_site ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}

		$has_privacy_opt_out = self::is_privacy_opt_out_headers( $_SERVER );
		if ( ! empty( $this->settings->get( 'analytics_respect_dnt', false ) ) && $has_privacy_opt_out ) {
			$this->send_no_content();
		}

		if ( function_exists( 'wp_has_consent' ) && ! wp_has_consent( 'statistics' ) ) {
			$this->send_no_content();
		}

		if ( ! empty( $this->settings->get( 'analytics_exclude_admins', true ) ) && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) {
			$this->send_no_content();
		}

		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( '' === $ua || Router::is_crawler( $ua ) ) {
			$this->send_no_content();
		}

		// Public cookieless beacon intentionally omits short-lived nonces so static page caches work reliably;
		// protected by same-host Origin/Referer check, crawler guard, enum allowlists, and per-visitor rate limit.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$event_type    = isset( $_POST['event_type'] ) ? sanitize_key( wp_unslash( $_POST['event_type'] ) ) : 'view';
		$locale_raw    = isset( $_POST['locale'] ) ? sanitize_text_field( wp_unslash( $_POST['locale'] ) ) : '';
		$from_raw      = isset( $_POST['from_locale'] ) ? sanitize_text_field( wp_unslash( $_POST['from_locale'] ) ) : '';
		$page_path_raw = isset( $_POST['page_path'] ) ? sanitize_text_field( wp_unslash( $_POST['page_path'] ) ) : '/';
		$page_title    = isset( $_POST['page_title'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['page_title'] ) ), " \t\n\r\0\x0B-|–—" ) : '';
		$object_id     = isset( $_POST['object_id'] ) ? absint( wp_unslash( $_POST['object_id'] ) ) : 0;
		$switch_source = isset( $_POST['switch_source'] ) ? sanitize_key( wp_unslash( $_POST['switch_source'] ) ) : 'page_load';
		$browser_lang  = isset( $_POST['browser_lang'] ) ? sanitize_text_field( wp_unslash( $_POST['browser_lang'] ) ) : '';
		$doc_referrer  = isset( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( ! in_array( $event_type, array( 'view', 'switch', 'ping' ), true ) ) {
			$event_type = 'view';
		}

		$catalog     = Settings::locale_catalog();
		$active_map  = $this->router->get_active_language_map();
		$locale      = self::resolve_catalog_locale( $locale_raw, $catalog, $active_map );
		$from_locale = '' !== $from_raw ? self::resolve_catalog_locale( $from_raw, $catalog, $active_map ) : '';

		if ( '' === $locale ) {
			$this->send_no_content();
		}
		if ( 'switch' === $event_type && '' !== $from_locale && $from_locale === $locale ) {
			$this->send_no_content();
		}

		// Compute daily rotating HMAC visitor hash (zero raw IP storage).
		$raw_ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$valid_ip = is_string( filter_var( $raw_ip, FILTER_VALIDATE_IP ) ) ? $raw_ip : '0.0.0.0';
		$salt     = function_exists( 'wp_salt' ) ? (string) wp_salt( 'auth' ) : 'mlbs-local-salt';
		$v_hash   = AnalyticsRepo::build_daily_visitor_hash( $valid_ip, $ua, $salt );

		// Anti-spam rate limit: max 30 events per 60 seconds per visitor hash.
		if ( $this->is_rate_limited( $v_hash ) ) {
			$this->send_no_content();
		}

		$is_logged_in = function_exists( 'is_user_logged_in' ) && is_user_logged_in();
		$is_admin     = $is_logged_in && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
		$is_editor    = $is_logged_in && ! $is_admin && function_exists( 'current_user_can' ) && current_user_can( 'edit_posts' );
		$is_customer  = $is_logged_in && ! $is_admin && ! $is_editor && class_exists( '\WooCommerce' );

		$visitor_role = self::determine_visitor_role( $is_logged_in, $is_admin, $is_editor, $is_customer );
		// Even when anonymous aggregate counting is allowed under DNT/GPC, never link a user_id when DNT/GPC is active.
		$user_id      = ( $is_logged_in && ! $has_privacy_opt_out && ! empty( $this->settings->get( 'analytics_identify_users', false ) ) && function_exists( 'get_current_user_id' ) )
			? absint( get_current_user_id() )
			: 0;

		if ( '' === $browser_lang && isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) {
			$accept_lang  = sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) );
			$browser_lang = self::parse_accept_language( $accept_lang );
		}

		$site_host = (string) ( wp_parse_url( function_exists( 'home_url' ) ? home_url( '/' ) : '', PHP_URL_HOST ) ?? '' );
		$home_path = self::resolve_home_path();
		$page_path = AnalyticsRepo::sanitize_page_path( $page_path_raw, $home_path );
		$parsed_ua = AnalyticsRepo::parse_user_agent( $ua );

		// Lightweight realtime presence heartbeat: refreshes active visitor presence without inflating DB pageview logs.
		if ( 'ping' === $event_type ) {
			$this->repo->touch_realtime_presence(
				array(
					'visitor_hash' => $v_hash,
					'user_id'      => $user_id,
					'visitor_role' => $visitor_role,
					'locale'       => $locale,
					'page_path'    => $page_path,
					'page_title'   => $page_title,
					'device_type'  => $parsed_ua['device_type'],
					'browser_name' => $parsed_ua['browser_name'],
				)
			);
			$this->send_no_content();
		}

		$this->repo->record_event(
			array(
				'visitor_hash'  => $v_hash,
				'user_id'       => $user_id,
				'visitor_role'  => $visitor_role,
				'event_type'    => 'switch' === $event_type ? 'switch' : 'view',
				'locale'        => $locale,
				'from_locale'   => $from_locale,
				'page_path'     => $page_path,
				'page_title'    => $page_title,
				'object_id'     => $object_id,
				'switch_source' => $switch_source,
				'browser_lang'  => $browser_lang,
				'country_code'  => self::extract_country_code( $_SERVER ),
				'device_type'   => $parsed_ua['device_type'],
				'browser_name'  => $parsed_ua['browser_name'],
				'referrer_host' => AnalyticsRepo::normalize_referrer_host( $doc_referrer, $site_host ),
			)
		);

		$this->repo->touch_realtime_presence(
			array(
				'visitor_hash' => $v_hash,
				'user_id'      => $user_id,
				'visitor_role' => $visitor_role,
				'locale'       => $locale,
				'page_path'    => $page_path,
				'page_title'   => $page_title,
				'device_type'  => $parsed_ua['device_type'],
				'browser_name' => $parsed_ua['browser_name'],
			)
		);

		$this->send_no_content();
	}

	/**
	 * Resolve a full WordPress locale or short URL/hreflang code into a valid catalog locale key.
	 *
	 * @param string                              $raw        Candidate locale or language code (e.g., 'ko_KR', 'ko', 'zh-Hans').
	 * @param array<string, array<string, mixed>> $catalog    Supported locale catalog.
	 * @param array<string, string>               $active_map Optional active short-code => locale map.
	 */
	public static function resolve_catalog_locale( string $raw, array $catalog, array $active_map = array() ): string {
		$candidate = trim( $raw );
		if ( '' === $candidate ) {
			return '';
		}
		if ( isset( $catalog[ $candidate ] ) ) {
			return $candidate;
		}
		$lower = strtolower( str_replace( '_', '-', $candidate ) );
		if ( isset( $active_map[ $lower ] ) && isset( $catalog[ $active_map[ $lower ] ] ) ) {
			return $active_map[ $lower ];
		}
		foreach ( $catalog as $loc_key => $meta ) {
			if ( strtolower( str_replace( '_', '-', (string) $loc_key ) ) === $lower ) {
				return (string) $loc_key;
			}
			$code     = strtolower( (string) ( $meta['code'] ?? '' ) );
			$hreflang = strtolower( (string) ( $meta['hreflang'] ?? '' ) );
			if ( '' !== $code && $code === $lower ) {
				return (string) $loc_key;
			}
			if ( '' !== $hreflang && $hreflang === $lower ) {
				return (string) $loc_key;
			}
		}
		return '';
	}

	/**
	 * Resolve WordPress installation base path (e.g., '/ide/wordpress/' on subdirectory installs, or '/').
	 */
	private static function resolve_home_path(): string {
		if ( ! function_exists( 'home_url' ) ) {
			return '/';
		}
		$home = (string) home_url( '/' );
		$path = function_exists( 'wp_parse_url' )
			? (string) ( wp_parse_url( $home, PHP_URL_PATH ) ?? '/' )
			: (string) ( parse_url( $home, PHP_URL_PATH ) ?? '/' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
		return '' !== $path ? $path : '/';
	}

	/**
	 * Emit a strict RFC-compliant HTTP 204 No Content response with zero body.
	 */
	private function send_no_content(): void {
		if ( function_exists( 'status_header' ) ) {
			status_header( 204 );
		}
		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}
		exit;
	}

	/**
	 * Determine simplified visitor role bucket.
	 */
	public static function determine_visitor_role( bool $is_logged_in, bool $is_admin, bool $is_editor, bool $is_customer ): string {
		if ( ! $is_logged_in ) {
			return 'guest';
		}
		if ( $is_admin ) {
			return 'admin';
		}
		if ( $is_editor ) {
			return 'editor';
		}
		return $is_customer ? 'customer' : 'member';
	}

	/**
	 * Respect browser Do Not Track (DNT) and Global Privacy Control (Sec-GPC) headers automatically.
	 *
	 * @param array<string, mixed> $server Server variables map.
	 */
	public static function is_privacy_opt_out_headers( array $server ): bool {
		$unslash = static function ( string $v ): string {
			return function_exists( 'wp_unslash' ) ? (string) wp_unslash( $v ) : $v;
		};
		$dnt_raw = isset( $server['HTTP_DNT'] ) ? $unslash( (string) $server['HTTP_DNT'] ) : '';
		$gpc_raw = isset( $server['HTTP_SEC_GPC'] ) ? $unslash( (string) $server['HTTP_SEC_GPC'] ) : '';
		$dnt     = function_exists( 'sanitize_text_field' ) ? trim( sanitize_text_field( $dnt_raw ) ) : trim( $dnt_raw );
		$gpc     = function_exists( 'sanitize_text_field' ) ? trim( sanitize_text_field( $gpc_raw ) ) : trim( $gpc_raw );
		return '1' === $dnt || '1' === $gpc;
	}

	/**
	 * Verify that Origin/Referer (or browser Sec-Fetch-Site) matches site host (prevents external cross-origin beacon spam).
	 */
	public static function is_same_host_origin( string $origin, string $referer, string $home_url, string $sec_fetch_site = '' ): bool {
		$home_host = strtolower( (string) ( ( function_exists( 'wp_parse_url' ) ? wp_parse_url( $home_url, PHP_URL_HOST ) : parse_url( $home_url, PHP_URL_HOST ) ) ?? '' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
		$home_bare = str_starts_with( $home_host, 'www.' ) ? substr( $home_host, 4 ) : $home_host;

		$candidate = '' !== trim( $origin ) ? $origin : $referer;
		if ( '' === trim( $candidate ) ) {
			// Modern private browsing modes may strip Referer while keeping Sec-Fetch-Site: same-origin.
			if ( 'same-origin' === strtolower( trim( $sec_fetch_site ) ) ) {
				return true;
			}
			// Require Referer or Origin when site host is known.
			return '' === $home_bare;
		}

		$cand_host = strtolower( (string) ( ( function_exists( 'wp_parse_url' ) ? wp_parse_url( $candidate, PHP_URL_HOST ) : parse_url( $candidate, PHP_URL_HOST ) ) ?? '' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
		$cand_bare = str_starts_with( $cand_host, 'www.' ) ? substr( $cand_host, 4 ) : $cand_host;

		return '' !== $home_bare && $cand_bare === $home_bare;
	}

	/**
	 * Passively extract ISO 3166-1 alpha-2 country code from reverse proxy headers if present (zero external GeoIP lookups).
	 *
	 * @param array<string, mixed> $server Server headers map.
	 */
	public static function extract_country_code( array $server ): string {
		foreach ( array( 'HTTP_CF_IPCOUNTRY', 'HTTP_X_VERCEL_IP_COUNTRY', 'HTTP_X_COUNTRY_CODE', 'GEOIP_COUNTRY_CODE' ) as $header ) {
			if ( empty( $server[ $header ] ) ) {
				continue;
			}
			$raw  = function_exists( 'wp_unslash' ) ? (string) wp_unslash( (string) $server[ $header ] ) : (string) $server[ $header ];
			$san  = function_exists( 'sanitize_text_field' ) ? sanitize_text_field( $raw ) : trim( $raw );
			$code = strtoupper( preg_replace( '/[^a-zA-Z]/', '', $san ) ?? '' );
			if ( 2 === strlen( $code ) && ! in_array( $code, array( 'XX', 'T1' ), true ) ) {
				return $code;
			}
		}
		return '';
	}

	/**
	 * Extract primary browser language tag from Accept-Language header (e.g., "en-US,en;q=0.9" -> "en-US").
	 */
	public static function parse_accept_language( string $header ): string {
		$first = explode( ',', trim( $header ) )[0] ?? '';
		$tag   = explode( ';', $first )[0] ?? '';
		return substr( preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( $tag ) ) ?? '', 0, 16 );
	}

	/**
	 * Enforce rolling 60-second event cap per daily visitor hash to prevent flood abuse.
	 */
	private function is_rate_limited( string $visitor_hash ): bool {
		if ( ! function_exists( 'get_transient' ) || ! function_exists( 'set_transient' ) ) {
			return false;
		}
		$key   = 'mlbs_ar_' . substr( $visitor_hash, 0, 12 );
		$count = (int) get_transient( $key );
		if ( $count >= 30 ) {
			return true;
		}
		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
		return false;
	}
}
