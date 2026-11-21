<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for Frontend Switcher HTML & SEO hreflang links.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\Router;
use MultiBasa\Frontend\Switcher;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( '__' ) ) {
	function __( string $text, string $domain = 'default' ): string {
		return $text;
	}
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( string $url ): string {
		return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' );
	}
}

final class SwitcherTest {

	public function test_switcher_renders_accessible_hreflang_links_and_local_svg_flags(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'id_ID',
				'target_locales' => array( 'en_US', 'ar' ),
				'url_mode'       => 'subdirectory',
			)
		);

		$router   = new Router( $settings, new TranslationRepo() );
		$switcher = new Switcher( $settings, $router );

		$html = $switcher->render(
			array(
				'style'       => 'dropdown',
				'show_flags'  => true,
				'show_native' => true,
				'current_url' => 'http://localhost/produk/',
			)
		);

		if (
			! str_contains( $html, 'hreflang="en"' ) ||
			! str_contains( $html, 'hreflang="ar"' ) ||
			! str_contains( $html, 'Bahasa Indonesia' ) ||
			! str_contains( $html, 'assets/flags/id.svg' ) ||
			! str_contains( $html, 'aria-expanded="false"' )
		) {
			throw new \RuntimeException( 'Switcher dropdown output missing required SEO/a11y markup: ' . $html );
		}

		$inline = $switcher->render(
			array(
				'style'       => 'inline',
				'current_url' => 'http://localhost/produk/',
			)
		);
		if ( ! str_contains( $inline, 'mlbs-switcher-inline' ) ) {
			throw new \RuntimeException( 'Inline switcher class missing.' );
		}
	}
}
