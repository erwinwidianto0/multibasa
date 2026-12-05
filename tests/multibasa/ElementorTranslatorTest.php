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
							'link'        => array( 'url' => 'https://multibasa.com/order' ),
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
		if ( 'https://multibasa.com/order' !== $updated[0]['elements'][0]['settings']['link']['url'] ) {
			throw new \RuntimeException( 'Widget URL was altered.' );
		}
		if ( 'Featured Products' !== $updated[0]['elements'][0]['settings']['title'] || 'tab_a' !== $updated[0]['elements'][0]['settings']['tabs'][0]['_id'] ) {
			throw new \RuntimeException( 'Translated text or repeater _id mismatch.' );
		}

		// Elementor v4 Atomic Elements (`e-flexbox`, `e-paragraph`, `e-heading`, `e-button`) with `$$type` typed props & `styles`.
		$v4_tree = array(
			array(
				'id'       => 'ccf1cb9',
				'elType'   => 'e-flexbox',
				'settings' => array(
					'classes' => array( '$$type' => 'classes', 'value' => array( 'e-ce2649a' ) ),
					'tag'     => array( '$$type' => 'string', 'value' => 'section' ),
				),
				'elements' => array(
					array(
						'id'         => 'dd93522',
						'elType'     => 'widget',
						'widgetType' => 'e-paragraph',
						'settings'   => array(
							'paragraph' => array( '$$type' => 'escaped-html', 'value' => '<br>Where does it come from?' ),
							'link'      => array( '$$type' => 'link', 'value' => array( 'isTargetBlank' => null ) ),
						),
						'elements'   => array(),
						'version'    => '0.0',
					),
					array(
						'id'         => 'btn001',
						'elType'     => 'widget',
						'widgetType' => 'e-button',
						'settings'   => array(
							'text' => array( '$$type' => 'string', 'value' => 'Get Started' ),
						),
						'elements'   => array(),
						'version'    => '0.0',
					),
				),
				'styles'   => array(
					'e-ce2649a' => array(
						'id'       => 'e-ce2649a',
						'label'    => 'local',
						'type'     => 'class',
						'variants' => array(
							array(
								'meta'  => array( 'breakpoint' => 'desktop', 'state' => null ),
								'props' => array(
									'flex-direction' => array( '$$type' => 'string', 'value' => 'column' ),
								),
							),
						),
					),
				),
				'version'  => '0.0',
			),
		);

		$v4_extracted = $el->extract_strings( $v4_tree );
		if (
			2 !== count( $v4_extracted ) ||
			'<br>Where does it come from?' !== ( $v4_extracted['0.elements.0.settings.paragraph.value'] ?? '' ) ||
			'Get Started' !== ( $v4_extracted['0.elements.1.settings.text.value'] ?? '' )
		) {
			throw new \RuntimeException( 'Elementor v4 Atomic prop extraction failed: ' . json_encode( $v4_extracted ) );
		}

		$v4_updated = $el->apply_translations(
			$v4_tree,
			array(
				'0.elements.0.settings.paragraph.value' => '<br>Dari mana asalnya?',
				'0.elements.1.settings.text.value'      => 'Mulai Sekarang',
			)
		);
		if (
			'<br>Dari mana asalnya?' !== $v4_updated[0]['elements'][0]['settings']['paragraph']['value'] ||
			'Mulai Sekarang' !== $v4_updated[0]['elements'][1]['settings']['text']['value'] ||
			'section' !== $v4_updated[0]['settings']['tag']['value'] ||
			'column' !== $v4_updated[0]['styles']['e-ce2649a']['variants'][0]['props']['flex-direction']['value']
		) {
			throw new \RuntimeException( 'Elementor v4 Atomic translation corrupted styles or failed to apply.' );
		}

		// 3. Elementor Pro widgets: Flip Box, Price Table, CTA, Countdown, Form options/messages, Hotspot.
		$pro_tree = array(
			array(
				'id'         => 'pro1',
				'elType'     => 'widget',
				'widgetType' => 'flip-box',
				'settings'   => array(
					'title_text_a'       => 'Front Title',
					'description_text_a' => 'Front Desc',
					'title_text_b'       => 'Back Title',
					'description_text_b' => 'Back Desc',
					'button_text'        => 'Learn More',
					'background_color'   => '#112233',
				),
			),
			array(
				'id'         => 'pro2',
				'elType'     => 'widget',
				'widgetType' => 'price-table',
				'settings'   => array(
					'heading'                => 'Pro Plan',
					'sub_heading'            => 'Best for agencies',
					'period'                 => '/ year',
					'footer_additional_info' => 'Cancel anytime',
					'button'                 => 'Buy Now',
				),
			),
			array(
				'id'         => 'pro3',
				'elType'     => 'widget',
				'widgetType' => 'countdown',
				'settings'   => array(
					'label_days'     => 'Days',
					'label_hours'    => 'Hours',
					'expire_message' => 'Offer ended!',
				),
			),
			array(
				'id'         => 'pro4',
				'elType'     => 'widget',
				'widgetType' => 'form',
				'settings'   => array(
					'form_name'       => 'Contact Us',
					'success_message' => 'Message sent!',
					'form_fields'     => array(
						array(
							'_id'           => 'f1',
							'field_label'   => 'Service',
							'field_options' => "Support\nSales",
						),
					),
				),
			),
		);

		$pro_extracted = $el->extract_strings( $pro_tree );
		$expected_keys = array(
			'0.settings.title_text_a',
			'0.settings.description_text_a',
			'0.settings.title_text_b',
			'0.settings.description_text_b',
			'0.settings.button_text',
			'1.settings.heading',
			'1.settings.sub_heading',
			'1.settings.period',
			'1.settings.footer_additional_info',
			'1.settings.button',
			'2.settings.label_days',
			'2.settings.label_hours',
			'2.settings.expire_message',
			'3.settings.form_name',
			'3.settings.success_message',
			'3.settings.form_fields.0.field_label',
			'3.settings.form_fields.0.field_options',
		);
		foreach ( $expected_keys as $ek ) {
			if ( ! isset( $pro_extracted[ $ek ] ) ) {
				throw new \RuntimeException( 'Missing Elementor Pro widget key in extract_strings(): ' . $ek );
			}
		}
		if ( isset( $pro_extracted['0.settings.background_color'] ) ) {
			throw new \RuntimeException( 'Forbidden Elementor Pro style key extracted.' );
		}
	}
}
