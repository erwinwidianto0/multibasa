<?php
/**
 * Pro Module: WooCommerce Deep Sync Translator (HPOS Compatible).
 *
 * Lives strictly inside src/Pro/. Translates product titles, descriptions,
 * short descriptions, categories, tags, attribute labels, and variation descriptions.
 * STRICTLY NEVER alters product prices, SKUs, stock quantities, or ?wc-api= payment webhooks.
 *
 * @package MultiBasa\Pro\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Integrations;

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Engine\QueueWorker;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\Router;
use MultiBasa\Integrations\ContentTranslator;
use MultiBasa\Pro\LicenseClient;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WooCommerceTranslator {

	private Settings $settings;
	private TranslationRepo $translations;
	private TranslationService $service;
	private ContentTranslator $content;
	private Router $router;
	private ?LicenseClient $license;

	public function __construct(
		Settings $settings,
		TranslationRepo $translations,
		TranslationService $service,
		ContentTranslator $content,
		Router $router,
		?LicenseClient $license = null
	) {
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->service      = $service;
		$this->content      = $content;
		$this->router       = $router;
		$this->license      = $license;
	}

	/**
	 * Register WooCommerce queue handler and frontend translation filters.
	 *
	 * @param QueueWorker $queue Async queue worker.
	 * @return void
	 */
	public function register_hooks( QueueWorker $queue ): void {
		if ( ! $this->settings->get( 'enable_woocommerce', true ) ) {
			return;
		}

		$queue->register_handler(
			'woocommerce',
			function ( mixed $product_id, string $target_locale, array $options ): void {
				if ( null !== $this->license && ! $this->license->is_active() ) {
					return;
				}
				$this->translate_product(
					(int) $product_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		if ( $this->router->is_secondary_language() && ! is_admin() ) {
			add_filter( 'woocommerce_product_get_name', array( $this, 'filter_product_name' ), 20, 2 );
			add_filter( 'woocommerce_product_get_description', array( $this, 'filter_product_description' ), 20, 2 );
			add_filter( 'woocommerce_product_get_short_description', array( $this, 'filter_product_short_desc' ), 20, 2 );
			add_filter( 'woocommerce_attribute_label', array( $this, 'filter_attribute_label' ), 20, 1 );
			add_filter( 'woocommerce_available_variation', array( $this, 'filter_variation_data' ), 20, 3 );
		}
	}

	/**
	 * Translate a WooCommerce product, its taxonomies, attributes, and variation descriptions.
	 *
	 * @param int    $product_id       WooCommerce product post ID.
	 * @param string $target_locale    Target locale.
	 * @param bool   $overwrite_manual Overwrite manual edits flag.
	 * @return bool
	 */
	public function translate_product( int $product_id, string $target_locale, bool $overwrite_manual = false ): bool {
		// 1. Core product title, full description, short description (post_excerpt), and thumbnail alt.
		$res = $this->content->translate_post( $product_id, $target_locale, $overwrite_manual );
		if ( empty( $res['ok'] ) ) {
			return false;
		}

		// 2. Product categories & tags.
		foreach ( array( 'product_cat', 'product_tag' ) as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				$terms = wp_get_post_terms( $product_id, $taxonomy, array( 'fields' => 'ids' ) );
				if ( is_array( $terms ) ) {
					foreach ( $terms as $term_id ) {
						$this->content->translate_term( (int) $term_id, $target_locale, $overwrite_manual );
					}
				}
			}
		}

		// 3. Custom product attributes & variation descriptions (prices/SKUs/stock untouched!).
		if ( function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $product_id );
			if ( is_object( $product ) ) {
				if ( method_exists( $product, 'get_attributes' ) ) {
					foreach ( (array) $product->get_attributes() as $attr ) {
						if ( is_object( $attr ) && method_exists( $attr, 'get_name' ) ) {
							$label = wc_attribute_label( (string) $attr->get_name() );
							if ( '' !== trim( $label ) ) {
								$this->service->translate_field( $label, $target_locale, 'wc_attr', 0, sanitize_key( $label ), $overwrite_manual, true );
							}
						}
					}
				}

				if ( method_exists( $product, 'is_type' ) && $product->is_type( 'variable' ) && method_exists( $product, 'get_children' ) ) {
					foreach ( (array) $product->get_children() as $var_id ) {
						$var_desc = (string) get_post_meta( (int) $var_id, '_variation_description', true );
						if ( '' !== trim( $var_desc ) ) {
							$this->service->translate_field( $var_desc, $target_locale, 'wc_variation', (int) $var_id, 'description', $overwrite_manual, true );
						}
					}
				}
			}
		}

		return true;
	}

	public function filter_product_name( mixed $name, mixed $product ): string {
		$str = (string) ( $name ?? '' );
		$id  = is_object( $product ) && method_exists( $product, 'get_id' ) ? (int) $product->get_id() : 0;
		$row = $id > 0 ? $this->translations->find_by_source( $str, $this->router->get_current_locale(), 'post', $id, 'post_title' ) : null;
		return is_array( $row ) && '' !== (string) $row['translated_text'] ? (string) $row['translated_text'] : $str;
	}

	public function filter_product_description( mixed $desc, mixed $product ): string {
		$str = (string) ( $desc ?? '' );
		$id  = is_object( $product ) && method_exists( $product, 'get_id' ) ? (int) $product->get_id() : 0;
		$row = $id > 0 ? $this->translations->find_by_source( $str, $this->router->get_current_locale(), 'post', $id, 'post_content' ) : null;
		return is_array( $row ) && '' !== (string) $row['translated_text'] ? (string) $row['translated_text'] : $str;
	}

	public function filter_product_short_desc( mixed $excerpt, mixed $product ): string {
		$str = (string) ( $excerpt ?? '' );
		$id  = is_object( $product ) && method_exists( $product, 'get_id' ) ? (int) $product->get_id() : 0;
		$row = $id > 0 ? $this->translations->find_by_source( $str, $this->router->get_current_locale(), 'post', $id, 'post_excerpt' ) : null;
		return is_array( $row ) && '' !== (string) $row['translated_text'] ? (string) $row['translated_text'] : $str;
	}

	public function filter_attribute_label( mixed $label ): string {
		$str = (string) ( $label ?? '' );
		if ( '' === trim( $str ) ) {
			return $str;
		}
		$row = $this->translations->find_by_source( $str, $this->router->get_current_locale(), 'wc_attr', 0, sanitize_key( $str ) );
		return is_array( $row ) && '' !== (string) $row['translated_text'] ? (string) $row['translated_text'] : $str;
	}

	/**
	 * Filter variation description without touching variation prices, SKU, or stock.
	 *
	 * @param array<string, mixed> $data      Variation data array.
	 * @param object               $product   Parent variable product.
	 * @param object               $variation Variation object.
	 * @return array<string, mixed>
	 */
	public function filter_variation_data( array $data, object $product, object $variation ): array {
		$var_id = method_exists( $variation, 'get_id' ) ? (int) $variation->get_id() : 0;
		if ( $var_id > 0 && ! empty( $data['variation_description'] ) ) {
			$rows = $this->translations->get_for_object( 'wc_variation', $var_id, $this->router->get_current_locale() );
			if ( ! empty( $rows['description']['translated_text'] ) ) {
				$data['variation_description'] = wp_kses_post( (string) $rows['description']['translated_text'] );
			}
		}
		return $data;
	}
}
