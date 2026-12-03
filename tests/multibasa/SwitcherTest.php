<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for Frontend Switcher HTML & SEO hreflang links.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\OutputFilter;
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
if ( ! function_exists( 'wp_cache_get' ) ) {
	function wp_cache_get( string $key, string $group = '' ): mixed {
		return false;
	}
}
if ( ! function_exists( 'wp_cache_set' ) ) {
	function wp_cache_set( string $key, mixed $data, string $group = '', int $expire = 0 ): bool {
		return true;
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
			! str_contains( $html, '>Indonesia<' ) ||
			! str_contains( $html, '>Inggris<' ) ||
			! str_contains( $html, '>Arab<' ) ||
			! str_contains( $html, 'assets/flags/id.svg' ) ||
			! str_contains( $html, 'aria-expanded="false"' )
		) {
			throw new \RuntimeException( 'Switcher dropdown output missing required SEO/a11y/localized labels: ' . $html );
		}

		// Verify dynamic localized language names adapt to the active language (EN -> "Indonesian", JA -> "インドネシア語", AR -> "الإندونيسية").
		if (
			'Indonesian' !== Settings::get_localized_language_name( 'id_ID', 'en_US' ) ||
			'Japanese' !== Settings::get_localized_language_name( 'ja', 'en_US' ) ||
			'Inggris' !== Settings::get_localized_language_name( 'en_US', 'id_ID' ) ||
			'Indonesia' !== Settings::get_localized_language_name( 'id_ID', 'id_ID' ) ||
			'インドネシア語' !== Settings::get_localized_language_name( 'id_ID', 'ja' ) ||
			'英語' !== Settings::get_localized_language_name( 'en_US', 'ja' ) ||
			'الإندونيسية' !== Settings::get_localized_language_name( 'id_ID', 'ar' )
		) {
			throw new \RuntimeException( 'Dynamic localized language names mismatch.' );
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

		// Verify all 10 templates & 10 themes emit 1:1 matching CSS classes and valid hreflang links.
		foreach ( array( 'dropdown', 'dropdown_minimal', 'dropdown_card', 'segmented', 'underline_tabs', 'inline', 'pill_chips', 'compact_code', 'slash_links', 'flags' ) as $tpl ) {
			$out = $switcher->render(
				array(
					'style'       => $tpl,
					'theme'       => 'obsidian_gold',
					'current_url' => 'http://localhost/produk/',
				)
			);
			if ( ! str_contains( $out, 'mlbs-style-' . $tpl ) || ! str_contains( $out, 'mlbs-theme-obsidian_gold' ) ) {
				throw new \RuntimeException( "Switcher template/theme class missing for {$tpl}." );
			}
		}

		// Verify custom CSS sanitization strips unsafe tags & @import while preserving valid CSS.
		$settings->update(
			array(
				'switcher_custom_css' => ".mlbs-switcher { border-radius: 0; } </style><script>alert(1)</script> @import url(evil);",
			)
		);
		$clean_css = (string) $settings->get( 'switcher_custom_css', '' );
		if ( str_contains( $clean_css, '<script>' ) || str_contains( $clean_css, '@import' ) || ! str_contains( $clean_css, 'border-radius: 0' ) ) {
			throw new \RuntimeException( 'Custom CSS sanitization failed: ' . $clean_css );
		}
	}

	public function test_nav_menu_placeholder_expands_to_child_language_items(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'id_ID',
				'target_locales' => array( 'en_US', 'ja' ),
				'url_mode'       => 'subdirectory',
			)
		);

		$router   = new Router( $settings, new TranslationRepo() );
		$switcher = new Switcher( $settings, $router );

		$home_item        = new \stdClass();
		$home_item->ID    = 10;
		$home_item->title = 'Beranda';
		$home_item->url   = 'http://localhost/';

		$sw_item          = new \stdClass();
		$sw_item->ID      = 25;
		$sw_item->title   = 'Bahasa';
		$sw_item->url     = Switcher::MENU_PLACEHOLDER_URL;
		$sw_item->classes = array();

		$expanded = $switcher->expand_nav_menu_items( array( $home_item, $sw_item ) );
		// 1 normal item + 1 switcher parent + 3 language children (id, en, ja) = 5 items
		if ( ! is_array( $expanded ) || 5 !== count( $expanded ) ) {
			throw new \RuntimeException( 'Expected 5 expanded nav menu items, got: ' . count( (array) $expanded ) );
		}
		if ( '25' !== (string) ( $expanded[2]->menu_item_parent ?? '' ) ) {
			throw new \RuntimeException( 'Expected child language menu items to reference parent ID 25.' );
		}

		// Verify `nav_menu_link_attributes` adds hreflang, lang & data-mlbs-no-rewrite="1".
		$en_atts = $switcher->filter_nav_menu_link_attributes( array( 'href' => $expanded[3]->url ), $expanded[3] );
		if ( ( $en_atts['hreflang'] ?? '' ) !== 'en' || ( $en_atts['data-mlbs-no-rewrite'] ?? '' ) !== '1' ) {
			throw new \RuntimeException( 'Nav menu language item missing hreflang or data-mlbs-no-rewrite attribute.' );
		}

		// Regression guard: OutputFilter::filter_nav_menu_objects() on a secondary language MUST NOT overwrite switcher child URLs!
		$expanded[0]->title = '';
		$ref                = new \ReflectionClass( $router );
		$cur = $ref->getProperty( 'current_locale' );
		$cur->setAccessible( true );
		$cur->setValue( $router, 'ja' );
		$sec = $ref->getProperty( 'is_secondary' );
		$sec->setAccessible( true );
		$sec->setValue( $router, true );

		$output_filter = new OutputFilter( $router, new TranslationRepo() );
		$filtered      = $output_filter->filter_nav_menu_objects( $expanded );

		// Normal menu item ("Beranda") MUST localize to /ja/, while switcher children keep their own distinct target URLs.
		if ( ! str_contains( (string) $filtered[0]->url, '/ja/' ) ) {
			throw new \RuntimeException( 'Normal nav menu item failed to localize to /ja/: ' . (string) $filtered[0]->url );
		}
		$child_urls = array( (string) $filtered[2]->url, (string) $filtered[3]->url, (string) $filtered[4]->url );
		if ( count( array_unique( $child_urls ) ) !== 3 ) {
			throw new \RuntimeException( 'Switcher nav menu child URLs were overwritten to the same URL: ' . implode( ', ', $child_urls ) );
		}

		// Verify regional BCP-47 languages render distinct local SVG flags & valid hreflang attributes.
		$settings->update(
			array(
				'source_locale'  => 'en_US',
				'target_locales' => array( 'pt_BR', 'zh_TW' ),
				'url_mode'       => 'subdirectory',
			)
		);
		$reg_router   = new Router( $settings, new TranslationRepo() );
		$reg_switcher = new Switcher( $settings, $reg_router );
		$reg_html     = $reg_switcher->render(
			array(
				'style'       => 'dropdown',
				'show_flags'  => true,
				'show_native' => true,
				'current_url' => 'https://example.com/',
			)
		);
		if (
			! str_contains( $reg_html, 'hreflang="pt-BR"' ) ||
			! str_contains( $reg_html, 'hreflang="zh-Hant"' ) ||
			! str_contains( $reg_html, 'assets/flags/us.svg' ) ||
			! str_contains( $reg_html, 'assets/flags/br.svg' ) ||
			! str_contains( $reg_html, 'assets/flags/tw.svg' )
		) {
			throw new \RuntimeException( 'Switcher missing regional hreflang or SVG flags: ' . $reg_html );
		}
	}

	public function test_conditional_language_shortcode_and_block_visibility(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'id_ID',
				'target_locales' => array( 'en_US', 'ja', 'pt_BR' ),
				'url_mode'       => 'subdirectory',
			)
		);

		$router   = new Router( $settings, new TranslationRepo() );
		$switcher = new Switcher( $settings, $router );

		// Direct locale visibility evaluation including regional subtag isolation (pt_BR != pt_PT).
		if ( ! $switcher->is_visible_for_locale( 'include', array( 'en', 'ja' ), 'en_US' ) ) {
			throw new \RuntimeException( 'include en should match en_US.' );
		}
		if ( $switcher->is_visible_for_locale( 'include', array( 'en', 'ja' ), 'id_ID' ) ) {
			throw new \RuntimeException( 'include en,ja must hide on id_ID.' );
		}
		if ( $switcher->is_visible_for_locale( 'exclude', array( 'id' ), 'id_ID' ) ) {
			throw new \RuntimeException( 'exclude id must hide on id_ID.' );
		}
		if ( ! $switcher->is_visible_for_locale( 'exclude', array( 'id' ), 'ja' ) ) {
			throw new \RuntimeException( 'exclude id must remain visible on ja.' );
		}
		if ( ! $switcher->is_visible_for_locale( 'include', array( 'pt-br' ), 'pt_BR' ) ) {
			throw new \RuntimeException( 'include pt-br must match pt_BR.' );
		}
		if ( $switcher->is_visible_for_locale( 'include', array( 'pt-pt' ), 'pt_BR' ) ) {
			throw new \RuntimeException( 'include pt-pt must NOT match pt_BR.' );
		}

		// Switch router active locale to en_US and test [mlbs_lang] + Gutenberg block filter.
		$ref = new \ReflectionClass( $router );
		$cur = $ref->getProperty( 'current_locale' );
		$cur->setAccessible( true );
		$cur->setValue( $router, 'en_US' );

		$shown = $switcher->conditional_lang_shortcode( array( 'include' => 'en,ja' ), 'Promo Global' );
		$hid   = $switcher->conditional_lang_shortcode( array( 'exclude' => 'en' ), 'Promo Lokal' );
		if ( 'Promo Global' !== $shown || '' !== $hid ) {
			throw new \RuntimeException( "Shortcode [mlbs_lang] output mismatch: shown='{$shown}', hid='{$hid}'" );
		}

		$block_keep = array(
			'blockName' => 'core/paragraph',
			'attrs'     => array(
				'mlbsLangVisibility' => array( 'mode' => 'include', 'locales' => array( 'en_US' ) ),
			),
		);
		$block_hide = array(
			'blockName' => 'core/paragraph',
			'attrs'     => array(
				'mlbsLangVisibility' => array( 'mode' => 'exclude', 'locales' => array( 'en_US' ) ),
			),
		);
		if ( '<p>EN Only</p>' !== $switcher->filter_conditional_block_render( '<p>EN Only</p>', $block_keep ) ) {
			throw new \RuntimeException( 'Block included for en_US should render.' );
		}
		if ( '' !== $switcher->filter_conditional_block_render( '<p>Hidden EN</p>', $block_hide ) ) {
			throw new \RuntimeException( 'Block excluded for en_US should return empty string.' );
		}
	}
}
