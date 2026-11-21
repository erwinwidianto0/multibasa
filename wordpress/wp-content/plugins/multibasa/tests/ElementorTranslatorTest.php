<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for ElementorTranslator recursive JSON handling.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Crypto;
use MultiBasa\Core\Settings;
use MultiBasa\Database\GlossaryRepo;
use MultiBasa\Database\LogRepo;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Engine\HtmlTokenizer;
use MultiBasa\Engine\PromptBuilder;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\Router;
use MultiBasa\Pro\Integrations\ElementorTranslator;
use MultiBasa\Providers\ProviderFactory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ElementorTranslatorTest {

	public function test_recursive_extraction_and_application_preserves_css_ids_and_repeaters(): void {
		$settings = new Settings();
		$repo     = new TranslationRepo();
		$service  = new TranslationService(
			$settings,
			$repo,
			new GlossaryRepo(),
			new LogRepo(),
			new HtmlTokenizer(),
			new ProviderFactory( $settings, new Crypto(), new PromptBuilder() )
		);
		$el = new ElementorTranslator( $settings, $repo, $service, new Router( $settings, $repo ) );

		$tree = array(
			array(
				'id'       => 'sec01',
				'elType'   => 'container',
				'settings' => array(
					'background_color' => '#0F766E',
					'css_classes'      => 'hero-band',
				),
				'elements' => array(
					array(
						'id'         => 'w01',
						'elType'     => 'widget',
						'widgetType' => 'tabs',
						'settings'   => array(
							'title'       => 'Produk Unggulan',
							'button_text' => 'Pesan Sekarang',
							'link'        => array( 'url' => 'https://multibasa.id/order' ),
							'tabs'        => array(
								array(
									'_id'         => 'tab_a',
									'tab_title'   => 'Kopi Arabika',
									'tab_content' => '<p>Dipanggang segar setiap pagi.</p>',
								),
							),
						),
					),
				),
			),
		);

		$extracted = $el->extract_strings( $tree );
		if ( 4 !== count( $extracted ) ) {
			throw new \RuntimeException( 'Expected 4 translatable strings, got ' . count( $extracted ) );
		}

		$updated = $el->apply_translations(
			$tree,
			array(
				'0.elements.0.settings.title'               => 'Featured Products',
				'0.elements.0.settings.button_text'         => 'Order Now',
				'0.elements.0.settings.tabs.0.tab_title'    => 'Arabica Coffee',
				'0.elements.0.settings.tabs.0.tab_content'  => '<p>Freshly roasted every morning.</p>',
			)
		);

		if ( '#0F766E' !== $updated[0]['settings']['background_color'] || 'hero-band' !== $updated[0]['settings']['css_classes'] ) {
			throw new \RuntimeException( 'CSS color or classes were corrupted.' );
		}
		if ( 'https://multibasa.id/order' !== $updated[0]['elements'][0]['settings']['link']['url'] ) {
			throw new \RuntimeException( 'Widget URL was altered.' );
		}
		if ( 'Featured Products' !== $updated[0]['elements'][0]['settings']['title'] || 'tab_a' !== $updated[0]['elements'][0]['settings']['tabs'][0]['_id'] ) {
			throw new \RuntimeException( 'Translated text or repeater _id mismatch.' );
		}
	}
}
