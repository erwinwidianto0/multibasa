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

		// Root domain install: https://multibasa.id
		$ar_root = $router->get_url_for_locale(
			'https://multibasa.id/en/pricing/?ref=nav',
			'ar',
			'https://multibasa.id'
		);
		if ( 'https://multibasa.id/ar/pricing/?ref=nav' !== $ar_root ) {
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
}
