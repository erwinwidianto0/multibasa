<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for Privacy-First Language Analytics & WP.org compliance.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Settings;
use MultiBasa\Frontend\Router;
use MultiBasa\Pro\Bootstrap;
use MultiBasa\Pro\Database\AnalyticsRepo;
use MultiBasa\Pro\Frontend\AnalyticsTracker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AnalyticsTest {

	public function test_analytics_defaults_strictly_opt_in_and_sanitize_retention(): void {
		$settings = new Settings();
		$base_def = $settings->defaults();
		if ( array_key_exists( 'enable_analytics', $base_def ) ) {
			throw new \RuntimeException( 'Free Settings::defaults() must not bundle Pro analytics keys.' );
		}
		$ref      = new \ReflectionClass( Bootstrap::class );
		$pro_boot = $ref->newInstanceWithoutConstructor();
		$defaults = $pro_boot->filter_settings_defaults( $base_def );

		if ( false !== $defaults['enable_analytics'] || false !== $defaults['analytics_identify_users'] || false !== $defaults['analytics_respect_dnt'] ) {
			throw new \RuntimeException( 'Analytics, logged-in user identification, and optional DNT drop must default to false.' );
		}
		if ( true !== $defaults['analytics_exclude_admins'] || 90 !== $defaults['analytics_retention_days'] ) {
			throw new \RuntimeException( 'Analytics exclude-admins and 90-day retention defaults mismatch.' );
		}

		$raw   = array(
			'enable_analytics'         => true,
			'analytics_exclude_admins' => true,
			'analytics_identify_users' => false,
			'analytics_retention_days' => 999,
		);
		$clean = $pro_boot->filter_sanitize_settings( $settings->sanitize( $raw ), $raw );
		if ( true !== $clean['enable_analytics'] || 90 !== $clean['analytics_retention_days'] ) {
			throw new \RuntimeException( 'Invalid analytics_retention_days must safely revert to 90.' );
		}
	}

	public function test_daily_visitor_hash_is_anonymous_and_rotates_daily(): void {
		$ip     = '203.0.113.42';
		$ua     = 'Mozilla/5.0 Chrome/128.0';
		$salt   = 'secret-wp-auth-salt';
		$hash1  = AnalyticsRepo::build_daily_visitor_hash( $ip, $ua, $salt, '2026-12-03' );
		$hash2  = AnalyticsRepo::build_daily_visitor_hash( $ip, $ua, $salt, '2026-12-04' );
		$same   = AnalyticsRepo::build_daily_visitor_hash( $ip, $ua, $salt, '2026-12-03' );

		if ( 16 !== strlen( $hash1 ) || 1 !== preg_match( '/^[a-f0-9]{16}$/', $hash1 ) ) {
			throw new \RuntimeException( 'Visitor hash must be 16 lowercase hex chars.' );
		}
		if ( $hash1 !== $same || $hash1 === $hash2 ) {
			throw new \RuntimeException( 'Visitor hash must remain stable intra-day and rotate across UTC dates.' );
		}
		if ( str_contains( $hash1, '203' ) ) {
			throw new \RuntimeException( 'Visitor hash must never leak raw IP segments.' );
		}
	}

	public function test_user_agent_path_referrer_and_csv_formula_guards(): void {
		$mobile = AnalyticsRepo::parse_user_agent( 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Mobile/15E148 Safari/604.1' );
		if ( 'mobile' !== $mobile['device_type'] || 'Safari' !== $mobile['browser_name'] ) {
			throw new \RuntimeException( 'iPhone UA misclassified: ' . json_encode( $mobile ) );
		}

		$tablet = AnalyticsRepo::parse_user_agent( 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Chrome/124.0.0.0 Safari/604.1' );
		if ( 'tablet' !== $tablet['device_type'] ) {
			throw new \RuntimeException( 'iPad UA must classify as tablet.' );
		}

		$edge = AnalyticsRepo::parse_user_agent( 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/126.0.0.0 Safari/537.36 Edg/126.0.0.0' );
		if ( 'desktop' !== $edge['device_type'] || 'Edge' !== $edge['browser_name'] ) {
			throw new \RuntimeException( 'Desktop Edge UA misclassified.' );
		}

		// Strip query string PII parameters (tokens, email).
		$clean_path = AnalyticsRepo::sanitize_page_path( 'https://example.com/en/checkout/?email=user@test.com&token=secret#top' );
		if ( '/en/checkout/' !== $clean_path ) {
			throw new \RuntimeException( 'Page path sanitizer failed to strip query PII: ' . $clean_path );
		}

		// Referrer normalization.
		if ( 'internal' !== AnalyticsRepo::normalize_referrer_host( 'https://www.example.com/id/about/', 'example.com' ) ) {
			throw new \RuntimeException( 'Same-domain referrer should normalize to internal.' );
		}
		if ( 'google.com' !== AnalyticsRepo::normalize_referrer_host( 'https://www.google.com/search?q=multibasa', 'example.com' ) ) {
			throw new \RuntimeException( 'External referrer host mismatch.' );
		}

		// CSV formula injection shield.
		if ( "'=CMD|'/C calc'!A0" !== AnalyticsRepo::sanitize_csv_cell( "=CMD|'/C calc'!A0" ) ) {
			throw new \RuntimeException( 'CSV cell starting with = must be prefixed with apostrophe.' );
		}
	}

	public function test_tracker_privacy_headers_same_origin_proxy_country_and_crawlers(): void {
		if ( ! AnalyticsTracker::is_privacy_opt_out_headers( array( 'HTTP_DNT' => '1' ) ) ) {
			throw new \RuntimeException( 'DNT: 1 must opt out visitor tracking.' );
		}
		if ( ! AnalyticsTracker::is_privacy_opt_out_headers( array( 'HTTP_SEC_GPC' => '1' ) ) ) {
			throw new \RuntimeException( 'Sec-GPC: 1 must opt out visitor tracking.' );
		}
		if ( AnalyticsTracker::is_privacy_opt_out_headers( array( 'HTTP_DNT' => '0' ) ) ) {
			throw new \RuntimeException( 'DNT: 0 should allow opted-in analytics.' );
		}

		if ( ! AnalyticsTracker::is_same_host_origin( 'https://www.shop.test', '', 'https://shop.test/wp/' ) ) {
			throw new \RuntimeException( 'Same-host Origin (www normalization) should pass.' );
		}
		if ( ! AnalyticsTracker::is_same_host_origin( '', '', 'https://shop.test/', 'same-origin' ) ) {
			throw new \RuntimeException( 'Private browsing stripped Referer with Sec-Fetch-Site: same-origin should pass.' );
		}
		if ( AnalyticsTracker::is_same_host_origin( 'https://evil.example', '', 'https://shop.test/' ) ) {
			throw new \RuntimeException( 'Cross-origin POST must be rejected.' );
		}

		if ( 'ID' !== AnalyticsTracker::extract_country_code( array( 'HTTP_CF_IPCOUNTRY' => 'id' ) ) ) {
			throw new \RuntimeException( 'Cloudflare country header extraction failed.' );
		}
		if ( '' !== AnalyticsTracker::extract_country_code( array( 'HTTP_CF_IPCOUNTRY' => 'XX' ) ) ) {
			throw new \RuntimeException( 'Unknown proxy country code XX must be ignored.' );
		}

		if ( ! Router::is_crawler( 'Mozilla/5.0 (compatible; AhrefsBot/7.0; +http://ahrefs.com/robot/)' ) || ! Router::is_crawler( 'GPTBot/1.0' ) ) {
			throw new \RuntimeException( 'Modern crawlers and AI scrapers must be excluded from analytics.' );
		}

		$payload = AnalyticsRepo::sanitize_event_payload(
			array(
				'visitor_hash'  => 'ABCDEF1234567890EXTRA',
				'visitor_role'  => 'hacked_role',
				'event_type'    => 'switch',
				'locale'        => 'ja',
				'from_locale'   => 'id_ID',
				'switch_source' => 'floating',
				'device_type'   => 'smartwatch',
			)
		);
		if ( 'abcdef1234567890' !== $payload['visitor_hash'] || 'guest' !== $payload['visitor_role'] || 'desktop' !== $payload['device_type'] || 'floating' !== $payload['switch_source'] ) {
			throw new \RuntimeException( 'Payload enum/length sanitization failed: ' . json_encode( $payload ) );
		}
	}

	public function test_subdirectory_path_normalization_locale_resolution_and_realtime_bounds(): void {
		// Subdirectory WordPress install prefix must strip cleanly.
		if ( '/' !== AnalyticsRepo::sanitize_page_path( '/ide/wordpress/', '/ide/wordpress/' ) ) {
			throw new \RuntimeException( 'Subdirectory homepage path should normalize to /.' );
		}
		if ( '/ko/produk/' !== AnalyticsRepo::sanitize_page_path( '/ide/wordpress/ko/produk/?utm_source=ig', '/ide/wordpress/' ) ) {
			throw new \RuntimeException( 'Subdirectory localized path failed to strip base prefix and query params.' );
		}

		// Locale resolver supports full WP locales, short codes, and BCP-47 hreflang tags.
		$catalog = Settings::locale_catalog();
		if ( 'ko_KR' !== AnalyticsTracker::resolve_catalog_locale( 'ko_KR', $catalog ) ) {
			throw new \RuntimeException( 'Direct WP locale ko_KR failed to resolve.' );
		}
		if ( 'ko_KR' !== AnalyticsTracker::resolve_catalog_locale( 'ko', $catalog, array( 'ko' => 'ko_KR' ) ) ) {
			throw new \RuntimeException( 'Short code ko failed to resolve to ko_KR.' );
		}
		if ( 'zh_CN' !== AnalyticsTracker::resolve_catalog_locale( 'zh-Hans', $catalog ) ) {
			throw new \RuntimeException( 'BCP-47 hreflang zh-Hans failed to resolve to zh_CN.' );
		}
		if ( '' !== AnalyticsTracker::resolve_catalog_locale( 'zz_INVALID', $catalog ) ) {
			throw new \RuntimeException( 'Invalid locale code must return empty string.' );
		}

		// Time window bounds align hourly (24 buckets) & daily (7 buckets) cleanly.
		$hourly = AnalyticsRepo::compute_window_bounds( 1, 1764752880 );
		$weekly = AnalyticsRepo::compute_window_bounds( 7, 1764752880 );
		if ( true !== $hourly['is_hourly'] || 24 !== $hourly['buckets'] ) {
			throw new \RuntimeException( '24h window must align to 24 hourly buckets.' );
		}
		if ( false !== $weekly['is_hourly'] || 7 !== $weekly['buckets'] ) {
			throw new \RuntimeException( '7d window must align to 7 daily buckets.' );
		}

		// Realtime snapshot returns 15 continuous per-minute buckets even without wpdb.
		$repo = new AnalyticsRepo();
		$snap = $repo->get_realtime_snapshot( $catalog, 'id_ID', 300 );
		if ( 15 !== count( $snap['per_minute'] ) || 5 !== (int) $snap['window_minutes'] ) {
			throw new \RuntimeException( 'Realtime snapshot must return 15 per-minute buckets and 5-minute active window.' );
		}
	}
}
