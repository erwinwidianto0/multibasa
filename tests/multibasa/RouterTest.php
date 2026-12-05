<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for MultiBasa\Frontend\Router.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\Router;
use MultiBasa\Pro\Frontend\SlugRouter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( string $url, int $component = -1 ): mixed {
		return parse_url( $url, $component );
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! class_exists( 'WP_Post' ) ) {
	class WP_Post {
		public int $ID = 0;
		public string $post_type = 'post';
		public string $post_name = '';
	}
}

final class RouterTest {

	public function test_bypass_allowlist_protects_admin_rest_cron_and_wc_api_webhooks(): void {
		$router = new Router( new Settings(), new TranslationRepo() );

		$must_bypass = array(
			'/ide/wordpress/wp-admin/plugins.php',
			'/ide/wordpress/wp-login.php',
			'/ide/wordpress/wp-json/multibasa/v1/settings',
			'/ide/wordpress/wp-cron.php?doing_wp_cron=1',
			'/ide/wordpress/?wc-api=wc_gateway_midtrans',
			'/ide/wordpress/?wc-ajax=get_refreshed_fragments',
			'/ide/wordpress/wp-content/uploads/photo.jpg',
		);

		foreach ( $must_bypass as $uri ) {
			if ( ! $router->should_bypass_request( $uri ) ) {
				throw new \RuntimeException( 'Router failed to bypass critical URI: ' . $uri );
			}
		}

		if ( $router->should_bypass_request( '/ide/wordpress/en/produk/kopi-arabika/' ) ) {
			throw new \RuntimeException( 'Frontend translated URL should NOT be bypassed.' );
		}

		// WooCommerce Blocks Store API & ?wc-ajax= must resolve shopper locale from same-host HTTP_REFERER,
		// while ?wc-api= payment webhooks and foreign referers stay strictly on default locale.
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'id_ID',
				'target_locales' => array( 'en_US' ),
				'url_mode'       => 'subdirectory',
			)
		);
		$wc_router = new Router( $settings, new TranslationRepo() );
		if ( 'en_US' !== $wc_router->resolve_wc_context_locale( '/wp-json/wc/store/v1/cart', 'http://localhost/en/checkout/' ) ) {
			throw new \RuntimeException( 'WooCommerce Store API failed to detect secondary locale from HTTP_REFERER.' );
		}
		if ( 'en_US' !== $wc_router->resolve_wc_context_locale( '/?wc-ajax=get_refreshed_fragments', 'http://localhost/en/shop/' ) ) {
			throw new \RuntimeException( 'WooCommerce ?wc-ajax= failed to detect secondary locale from HTTP_REFERER.' );
		}
		if ( 'id_ID' !== $wc_router->resolve_wc_context_locale( '/?wc-api=wc_gateway_midtrans', 'http://localhost/en/checkout/' ) ) {
			throw new \RuntimeException( 'WooCommerce ?wc-api= payment webhook MUST stay on default locale.' );
		}
		if ( 'id_ID' !== $wc_router->resolve_wc_context_locale( '/wp-json/wc/store/v1/cart', 'https://evil.example/en/checkout/' ) ) {
			throw new \RuntimeException( 'Foreign HTTP_REFERER must be ignored for WooCommerce Store API.' );
		}
	}

	public function test_subdirectory_url_generation_works_on_subpath_and_root_installs(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'id_ID',
				'target_locales' => array( 'en_US', 'ar' ),
				'url_mode'       => 'subdirectory',
			)
		);
		$router = new Router( $settings, new TranslationRepo() );

		// Subpath local XAMPP install: http://localhost/ide/wordpress
		$en_url = $router->get_url_for_locale(
			'http://localhost/ide/wordpress/produk/kopi/',
			'en_US',
			'http://localhost/ide/wordpress'
		);
		if ( 'http://localhost/ide/wordpress/en/produk/kopi/' !== $en_url ) {
			throw new \RuntimeException( 'Subpath EN URL mismatch: ' . $en_url );
		}

		// Switching back from /en/ to default locale id_ID strips /en/.
		$back_id = $router->get_url_for_locale(
			$en_url,
			'id_ID',
			'http://localhost/ide/wordpress'
		);
		if ( 'http://localhost/ide/wordpress/produk/kopi/' !== $back_id ) {
			throw new \RuntimeException( 'Switching back to default locale failed: ' . $back_id );
		}

		// Root domain install: https://multibasa.com
		$ar_root = $router->get_url_for_locale(
			'https://multibasa.com/en/pricing/?ref=nav',
			'ar',
			'https://multibasa.com'
		);
		if ( 'https://multibasa.com/ar/pricing/?ref=nav' !== $ar_root ) {
			throw new \RuntimeException( 'Root domain AR URL mismatch: ' . $ar_root );
		}
	}

	public function test_hreflang_and_rtl_detection_and_crawler_guard(): void {
		if ( 'id' !== Router::locale_to_hreflang( 'id_ID' ) || 'zh-Hans' !== Router::locale_to_hreflang( 'zh_CN' ) ) {
			throw new \RuntimeException( 'BCP 47 hreflang formatting failed.' );
		}
		if ( ! Router::is_rtl_locale( 'ar' ) || Router::is_rtl_locale( 'id_ID' ) ) {
			throw new \RuntimeException( 'RTL locale detection failed.' );
		}
		if ( ! Router::is_crawler( 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)' ) ) {
			throw new \RuntimeException( 'Googlebot crawler detection failed.' );
		}
	}

	public function test_unicode_slugs_decode_cleanly_for_arabic_korean_japanese_and_page_query_vars_strip_name(): void {
		// Arabic, Korean, Japanese, Chinese, and percent-encoded legacy slugs MUST produce clean readable UTF-8 (zero `%d9%...`).
		$cases = array(
			'مرحبًا بالعالم!'                                                                    => 'مرحبًا-بالعالم',
			'%d9%85%d8%b1%d8%ad%d8%a8%d9%8b%d8%a7-%d8%a8%d8%a7%d9%84%d8%b9%d8%a7%d9%84%d9%85' => 'مرحبًا-بالعالم',
			'안녕하세요 세계!'                                                                    => '안녕하세요-세계',
			'ハロー・ワールド！'                                                                    => 'ハロー-ワールド',
			'你好，世界！'                                                                         => '你好-世界',
			'Halaman Contoh #1'                                                                  => 'halaman-contoh-1',
		);

		foreach ( $cases as $input => $expected ) {
			$got = SlugRouter::sanitize_unicode_slug( $input );
			if ( $expected !== $got ) {
				throw new \RuntimeException( "Unicode slug mismatch for '{$input}': expected '{$expected}', got '{$got}'" );
			}
			if ( ! SlugRouter::is_clean_unicode_slug( $got ) ) {
				throw new \RuntimeException( "Sanitized Unicode slug failed cleanliness check: {$got}" );
			}
		}

		// Percent-encoded strings MUST fail cleanliness check.
		if ( SlugRouter::is_clean_unicode_slug( '%d8%b5%d9%81%d8%ad%d8%a9' ) || SlugRouter::is_clean_unicode_slug( '' ) ) {
			throw new \RuntimeException( 'Percent-encoded or empty slug should be rejected.' );
		}

		// Ensure resolving a Page slug strips conflicting `name` & `attachment` vars to prevent 404s.
		$page            = new \WP_Post();
		$page->ID        = 2;
		$page->post_type = 'page';
		$page->post_name = 'sample-page';

		$slug_settings = new Settings();
		$slug_repo     = new TranslationRepo();
		$slug_router   = new SlugRouter( $slug_settings, $slug_repo, new Router( $slug_settings, $slug_repo ) );
		$fixed         = $slug_router->apply_resolved_post_query_vars(
			array(
				'page'       => '',
				'name'       => 'صفحة-نموذجية',
				'attachment' => 'صفحة-نموذجية',
			),
			$page
		);
		if ( isset( $fixed['name'] ) || isset( $fixed['attachment'] ) || ( $fixed['pagename'] ?? '' ) !== 'sample-page' ) {
			throw new \RuntimeException( 'Page slug query_vars normalization failed: ' . json_encode( $fixed ) );
		}
	}

	public function test_dynamic_internal_url_localization_preserves_external_admin_and_switcher_links(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'en_US',
				'target_locales' => array( 'id_ID', 'ar', 'ko_KR' ),
				'url_mode'       => 'subdirectory',
			)
		);
		$router = new Router( $settings, new TranslationRepo() );
		$home   = 'http://localhost/ide/wordpress';

		// Absolute & root-relative internal links localize dynamically to active language.
		$abs_id = $router->localize_internal_url( 'http://localhost/ide/wordpress/about/?ref=1#team', 'id_ID', $home );
		if ( 'http://localhost/ide/wordpress/id/about/?ref=1#team' !== $abs_id ) {
			throw new \RuntimeException( 'Absolute internal link failed to localize: ' . $abs_id );
		}
		$rel_ar = $router->localize_internal_url( '/ide/wordpress/contact/', 'ar', $home );
		if ( '/ide/wordpress/ar/contact/' !== $rel_ar ) {
			throw new \RuntimeException( 'Root-relative internal link failed to localize: ' . $rel_ar );
		}

		// External, anchor, mailto, wp-admin, and wc-api URLs MUST remain untouched.
		$untouched = array(
			'https://google.com/search?q=multibasa',
			'#pricing',
			'mailto:support@multibasa.com',
			'http://localhost/ide/wordpress/wp-admin/options.php',
			'http://localhost/ide/wordpress/?wc-api=wc_gateway_midtrans',
			'http://localhost/ide/wordpress/wp-content/uploads/brochure.pdf',
		);
		foreach ( $untouched as $u ) {
			$got = $router->localize_internal_url( $u, 'ar', $home );
			if ( $got !== $u ) {
				throw new \RuntimeException( "URL should NOT be modified: {$u} -> {$got}" );
			}
		}
	}

	public function test_international_seo_codes_og_locale_tracking_strip_and_slug_length_cap(): void {
		// Verify Google Search Central ISO 639-1 / BCP 47 URL codes, hreflang & og:locale across international & regional variants.
		$expected_hreflang = array(
			'id_ID' => array( 'code' => 'id', 'hreflang' => 'id', 'og' => 'id_ID' ),
			'en_US' => array( 'code' => 'en', 'hreflang' => 'en', 'og' => 'en_US' ),
			'en_GB' => array( 'code' => 'en-gb', 'hreflang' => 'en-GB', 'og' => 'en_GB' ),
			'ms_MY' => array( 'code' => 'ms', 'hreflang' => 'ms', 'og' => 'ms_MY' ),
			'ar'    => array( 'code' => 'ar', 'hreflang' => 'ar', 'og' => 'ar_AR' ),
			'he_IL' => array( 'code' => 'he', 'hreflang' => 'he', 'og' => 'he_IL' ),
			'fa_IR' => array( 'code' => 'fa', 'hreflang' => 'fa', 'og' => 'fa_IR' ),
			'ur'    => array( 'code' => 'ur', 'hreflang' => 'ur', 'og' => 'ur_PK' ),
			'ja'    => array( 'code' => 'ja', 'hreflang' => 'ja', 'og' => 'ja_JP' ),
			'ko_KR' => array( 'code' => 'ko', 'hreflang' => 'ko', 'og' => 'ko_KR' ),
			'zh_CN' => array( 'code' => 'zh', 'hreflang' => 'zh-Hans', 'og' => 'zh_CN' ),
			'zh_TW' => array( 'code' => 'zh-tw', 'hreflang' => 'zh-Hant', 'og' => 'zh_TW' ),
			'zh_HK' => array( 'code' => 'zh-hk', 'hreflang' => 'zh-Hant-HK', 'og' => 'zh_HK' ),
			'pt_BR' => array( 'code' => 'pt-br', 'hreflang' => 'pt-BR', 'og' => 'pt_BR' ),
			'pt_PT' => array( 'code' => 'pt-pt', 'hreflang' => 'pt-PT', 'og' => 'pt_PT' ),
			'fil'   => array( 'code' => 'fil', 'hreflang' => 'fil', 'og' => 'tl_PH' ),
			'vi'    => array( 'code' => 'vi', 'hreflang' => 'vi', 'og' => 'vi_VN' ),
			'th'    => array( 'code' => 'th', 'hreflang' => 'th', 'og' => 'th_TH' ),
			'fr_FR' => array( 'code' => 'fr', 'hreflang' => 'fr', 'og' => 'fr_FR' ),
			'de_DE' => array( 'code' => 'de', 'hreflang' => 'de', 'og' => 'de_DE' ),
			'es_ES' => array( 'code' => 'es', 'hreflang' => 'es', 'og' => 'es_ES' ),
			'nl_NL' => array( 'code' => 'nl', 'hreflang' => 'nl', 'og' => 'nl_NL' ),
			'ru_RU' => array( 'code' => 'ru', 'hreflang' => 'ru', 'og' => 'ru_RU' ),
			'it_IT' => array( 'code' => 'it', 'hreflang' => 'it', 'og' => 'it_IT' ),
			'tr_TR' => array( 'code' => 'tr', 'hreflang' => 'tr', 'og' => 'tr_TR' ),
		);

		$catalog = Settings::locale_catalog();
		foreach ( $expected_hreflang as $locale => $exp ) {
			if ( ( $catalog[ $locale ]['code'] ?? '' ) !== $exp['code'] ) {
				throw new \RuntimeException( "ISO 639-1 / BCP 47 URL code mismatch for {$locale}" );
			}
			if ( Router::locale_to_hreflang( $locale ) !== $exp['hreflang'] ) {
				throw new \RuntimeException( "BCP 47 hreflang mismatch for {$locale}" );
			}
			if ( Router::locale_to_og_locale( $locale ) !== $exp['og'] ) {
				throw new \RuntimeException( "OpenGraph og:locale mismatch for {$locale}: got " . Router::locale_to_og_locale( $locale ) );
			}
		}

		foreach ( array( 'ar', 'he_IL', 'fa_IR', 'ur', 'ps', 'dv' ) as $rtl_loc ) {
			if ( ! Router::is_rtl_locale( $rtl_loc ) ) {
				throw new \RuntimeException( "Expected RTL locale: {$rtl_loc}" );
			}
		}

		// Canonical/hreflang URLs must strip tracking query noise (`utm_*`, `fbclid`, `gclid`) while preserving `lang` & `paged`.
		$cleaned = Router::strip_tracking_params( 'https://multibasa.com/ja/pricing/?utm_source=google&fbclid=abc&gclid=xyz&paged=2&lang=ja' );
		if ( 'https://multibasa.com/ja/pricing/?paged=2&lang=ja' !== $cleaned ) {
			throw new \RuntimeException( 'Tracking parameter stripping failed: ' . $cleaned );
		}

		// SEO Unicode slug cap <= 80 characters (handled in Pro companion SlugRouter).
		$long_slug = SlugRouter::sanitize_unicode_slug( str_repeat( '日本語テスト-', 25 ) );
		if ( mb_strlen( $long_slug, 'UTF-8' ) > 80 ) {
			throw new \RuntimeException( 'SEO slug exceeded 80-character limit: ' . mb_strlen( $long_slug, 'UTF-8' ) );
		}
	}

	public function test_woocommerce_translated_endpoint_urls_preserve_endpoints(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'en_US',
				'target_locales' => array( 'id_ID', 'ko_KR' ),
				'url_mode'       => 'subdirectory',
			)
		);
		$router = new Router( $settings, new TranslationRepo() );
		$home   = 'http://localhost/ide/wordpress';

		$ep_url = $router->localize_internal_url( 'http://localhost/ide/wordpress/my-account/orders/', 'ko_KR', $home );
		if ( 'http://localhost/ide/wordpress/ko/my-account/orders/' !== $ep_url ) {
			throw new \RuntimeException( 'WooCommerce My Account endpoint URL failed to localize cleanly: ' . $ep_url );
		}
		$ep_val = $router->localize_internal_url( 'http://localhost/ide/wordpress/checkout/order-received/42/', 'id_ID', $home );
		if ( 'http://localhost/ide/wordpress/id/checkout/order-received/42/' !== $ep_val ) {
			throw new \RuntimeException( 'WooCommerce Checkout order-received endpoint URL failed to localize cleanly: ' . $ep_val );
		}
	}

	public function test_frontend_ajax_and_third_party_rest_resolve_referer_locale_safely(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'id_ID',
				'target_locales' => array( 'en_US' ),
				'url_mode'       => 'subdirectory',
			)
		);
		$router = new Router( $settings, new TranslationRepo() );
		$ref_en = 'http://localhost/en/contact/';

		if ( 'en_US' !== $router->resolve_frontend_context_locale( '/wp-json/contact-form-7/v1/contact-forms/5/feedback', $ref_en ) ) {
			throw new \RuntimeException( 'Contact Form 7 REST submit from /en/ referer must resolve to en_US.' );
		}
		if ( 'en_US' !== $router->resolve_frontend_context_locale( '/wp-admin/admin-ajax.php', $ref_en ) ) {
			throw new \RuntimeException( 'Frontend admin-ajax.php submit from /en/ referer must resolve to en_US.' );
		}
		if ( 'id_ID' !== $router->resolve_frontend_context_locale( '/wp-admin/admin-ajax.php', 'http://localhost/wp-admin/edit.php' ) ) {
			throw new \RuntimeException( 'WP Admin AJAX must stay on default locale.' );
		}
		if ( 'id_ID' !== $router->resolve_frontend_context_locale( '/?wc-api=WC_Gateway_Midtrans', $ref_en ) ) {
			throw new \RuntimeException( '?wc-api= payment webhook must never resolve secondary locale.' );
		}
		if ( 'id_ID' !== $router->resolve_frontend_context_locale( '/wp-json/multibasa/v1/settings', $ref_en ) ) {
			throw new \RuntimeException( 'MultiBasa internal REST API must not be treated as frontend dynamic context.' );
		}
		if ( 'id_ID' !== $router->resolve_frontend_context_locale( '/wp-json/contact-form-7/v1/contact-forms/5/feedback', 'https://evil.example.com/en/contact/' ) ) {
			throw new \RuntimeException( 'Cross-origin referer must be rejected.' );
		}
	}

	public function test_regional_subtags_and_three_letter_codes_route_and_strip_cleanly(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'en_US',
				'target_locales' => array( 'pt_BR', 'zh_TW', 'en_GB', 'fil' ),
				'url_mode'       => 'subdirectory',
			)
		);
		$router = new Router( $settings, new TranslationRepo() );
		$home   = 'https://example.com';

		$pt_url = $router->get_url_for_locale( 'https://example.com/pricing/', 'pt_BR', $home );
		if ( 'https://example.com/pt-br/pricing/' !== $pt_url ) {
			throw new \RuntimeException( 'pt_BR URL build failed: ' . $pt_url );
		}
		$switched = $router->get_url_for_locale( $pt_url, 'fil', $home );
		if ( 'https://example.com/fil/pricing/' !== $switched ) {
			throw new \RuntimeException( 'Switching from /pt-br/ to /fil/ failed: ' . $switched );
		}
		$back_default = $router->get_url_for_locale( $switched, 'en_US', $home );
		if ( 'https://example.com/pricing/' !== $back_default ) {
			throw new \RuntimeException( 'Stripping 3-letter /fil/ prefix back to default failed: ' . $back_default );
		}
		if ( '/pricing/' !== $router->get_canonical_relative_path( 'https://example.com/zh-tw/pricing/' ) ) {
			throw new \RuntimeException( 'Canonical relative path failed for /zh-tw/.' );
		}
	}

	public function test_excluded_paths_support_exact_wildcard_and_locale_prefixed_urls(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'id_ID',
				'target_locales' => array( 'en_US', 'ja' ),
				'url_mode'       => 'subdirectory',
				'excluded_paths' => array( '/syarat-ketentuan', '/promo-lokal/*' ),
			)
		);
		$router = new Router( $settings, new TranslationRepo() );

		if ( ! $router->is_path_excluded( '/syarat-ketentuan/' ) || ! $router->is_path_excluded( '/en/syarat-ketentuan/' ) ) {
			throw new \RuntimeException( 'Exact excluded path must match with or without language prefix.' );
		}
		if ( ! $router->is_path_excluded( '/promo-lokal/ramadan-2026/' ) || ! $router->is_path_excluded( '/ja/promo-lokal/flash-sale' ) ) {
			throw new \RuntimeException( 'Wildcard excluded path must match nested subpaths.' );
		}
		if ( $router->is_path_excluded( '/en/produk/sepatu/' ) || $router->is_path_excluded( '/' ) ) {
			throw new \RuntimeException( 'Non-excluded paths must never be flagged as excluded.' );
		}
	}
}
