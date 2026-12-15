<?php
/**
 * WooCommerce Deep Sync Translator (HPOS Compatible).
 *
 * Translates WooCommerce product titles, descriptions, short descriptions, categories,
 * tags, attribute labels, and variation descriptions.
 * Keeps SKUs, stock quantities, and ?wc-api= payment webhooks untouched (manual per-language
 * pricing and currency rules are managed separately by WooCommercePricing).
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Integrations;

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\Router;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WooCommerceTranslator {

	private Settings $settings;
	private TranslationRepo $translations;
	private TranslationService $service;
	private ContentTranslator $content;
	private Router $router;
	private string $active_email_locale = '';
	private bool $email_locale_switched = false;

	public function __construct(
		Settings $settings,
		TranslationRepo $translations,
		TranslationService $service,
		ContentTranslator $content,
		Router $router
	) {
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->service      = $service;
		$this->content      = $content;
		$this->router       = $router;
	}

	/**
	 * Register WooCommerce frontend and email translation filters.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get( 'enable_woocommerce', true ) ) {
			return;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		// Persist shopper's active language on orders (Classic & Block Checkout) for localized emails.
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_order_locale_meta' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'save_order_locale_meta' ), 10, 1 );

		// Switch locale during WooCommerce customer order emails (even when triggered in wp-admin or webhooks).
		foreach ( array(
			'customer_processing_order',
			'customer_completed_order',
			'customer_on_hold_order',
			'customer_invoice',
			'customer_note',
			'customer_refunded_order',
			'customer_partially_refunded_order',
		) as $email_id ) {
			add_filter( 'woocommerce_email_recipient_' . $email_id, array( $this, 'maybe_switch_email_locale' ), 1, 2 );
		}
		add_action( 'woocommerce_email_footer', array( $this, 'restore_email_locale' ), 999 );
		add_action( 'woocommerce_email_sent', array( $this, 'restore_email_locale' ), 999 );
		add_action( 'wp_mail_succeeded', array( $this, 'restore_email_locale' ), 999 );
		add_action( 'wp_mail_failed', array( $this, 'restore_email_locale' ), 999 );
		add_filter( 'woocommerce_order_item_name', array( $this, 'filter_order_item_name' ), 20, 3 );

		$is_frontend_ajax = function_exists( 'wp_doing_ajax' ) && wp_doing_ajax();
		if ( $this->router->is_secondary_language() && ( ! is_admin() || $is_frontend_ajax ) ) {
			add_filter( 'woocommerce_product_get_name', array( $this, 'filter_product_name' ), 20, 2 );
			add_filter( 'woocommerce_product_variation_get_name', array( $this, 'filter_variation_name' ), 20, 2 );
			add_filter( 'woocommerce_product_get_description', array( $this, 'filter_product_description' ), 20, 2 );
			add_filter( 'woocommerce_product_get_short_description', array( $this, 'filter_product_short_desc' ), 20, 2 );
			add_filter( 'woocommerce_attribute_label', array( $this, 'filter_attribute_label' ), 20, 1 );
			add_filter( 'woocommerce_available_variation', array( $this, 'filter_variation_data' ), 20, 3 );
			add_filter( 'woocommerce_page_title', array( $this, 'filter_wc_page_title' ), 20, 1 );
			add_filter( 'woocommerce_cart_item_name', array( $this, 'filter_cart_item_name' ), 20, 3 );
			add_filter( 'woocommerce_get_breadcrumb', array( $this, 'filter_breadcrumb' ), 20, 1 );
			add_filter( 'woocommerce_get_shop_page_permalink', array( $this, 'filter_wc_url' ), 20, 1 );
			add_filter( 'woocommerce_get_cart_url', array( $this, 'filter_wc_url' ), 20, 1 );
			add_filter( 'woocommerce_get_checkout_url', array( $this, 'filter_wc_url' ), 20, 1 );
			add_filter( 'woocommerce_get_myaccount_page_permalink', array( $this, 'filter_wc_url' ), 20, 1 );
			add_filter( 'woocommerce_get_endpoint_url', array( $this, 'filter_wc_endpoint_url' ), 20, 4 );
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
		$res = $this->content->translate_post( $product_id, $target_locale, $overwrite_manual );
		if ( empty( $res['ok'] ) ) {
			return false;
		}
		$this->translate_product_extras( $product_id, $target_locale, $overwrite_manual );
		return true;
	}

	/**
	 * Translate WooCommerce product taxonomies, attribute labels, and variation descriptions
	 * without re-translating core post fields.
	 */
	public function translate_product_extras( int $product_id, string $target_locale, bool $overwrite_manual = false ): void {
		$taxonomies = array( 'product_cat', 'product_tag' );
		if ( function_exists( 'wc_get_attribute_taxonomy_names' ) ) {
			$taxonomies = array_merge( $taxonomies, (array) wc_get_attribute_taxonomy_names() );
		}

		foreach ( array_unique( $taxonomies ) as $taxonomy ) {
			if ( taxonomy_exists( (string) $taxonomy ) ) {
				$terms = wp_get_post_terms( $product_id, (string) $taxonomy, array( 'fields' => 'ids' ) );
				if ( is_array( $terms ) ) {
					foreach ( $terms as $term_id ) {
						$this->content->translate_term( (int) $term_id, $target_locale, $overwrite_manual );
					}
				}
			}
		}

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
	}

	public function filter_product_name( mixed $name, mixed $product ): string {
		$str = (string) ( $name ?? '' );
		$id  = is_object( $product ) && method_exists( $product, 'get_id' ) ? (int) $product->get_id() : 0;
		return $this->lookup_product_field( $id, 'post_title', $str );
	}

	/**
	 * Translate parent product title inside variation names (`"T-Shirt - Red, L"`).
	 */
	public function filter_variation_name( mixed $name, mixed $variation ): string {
		$str = (string) ( $name ?? '' );
		if ( ! is_object( $variation ) || ! method_exists( $variation, 'get_parent_id' ) ) {
			return $str;
		}
		$parent_id = (int) $variation->get_parent_id();
		if ( $parent_id <= 0 ) {
			return $str;
		}
		$parent = get_post( $parent_id );
		if ( ! ( $parent instanceof \WP_Post ) || '' === $parent->post_title ) {
			return $str;
		}
		$translated = $this->lookup_product_field( $parent_id, 'post_title', (string) $parent->post_title );
		if ( '' !== $translated && $translated !== $parent->post_title ) {
			return str_replace( $parent->post_title, $translated, $str );
		}
		return $str;
	}

	/**
	 * Save shopper's active locale onto WooCommerce Order meta (HPOS-compatible).
	 *
	 * @param mixed $order WC_Order instance.
	 * @param mixed $data  Optional checkout data.
	 */
	public function save_order_locale_meta( mixed $order, mixed $data = null ): void {
		if ( ! is_object( $order ) || ! method_exists( $order, 'update_meta_data' ) ) {
			return;
		}
		$locale = $this->router->get_current_locale();
		if ( '' !== $locale ) {
			$order->update_meta_data( '_mlbs_locale', sanitize_text_field( $locale ) );
		}
	}

	/**
	 * Switch WP locale to the customer's checkout locale (`_mlbs_locale`) before rendering WooCommerce order emails.
	 */
	public function maybe_switch_email_locale( mixed $recipient, mixed $order = null ): mixed {
		if ( ! is_string( $recipient ) || '' === trim( $recipient ) ) {
			return $recipient;
		}
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return $recipient;
		}
		$order_locale = (string) $order->get_meta( '_mlbs_locale', true );
		if ( '' === $order_locale || $order_locale === $this->router->get_default_locale() ) {
			return $recipient;
		}
		// Ensure any un-restored prior switch is cleaned up before switching again.
		if ( $this->email_locale_switched || '' !== $this->active_email_locale ) {
			$this->restore_email_locale();
		}
		$this->active_email_locale = $order_locale;
		if ( function_exists( 'switch_to_locale' ) ) {
			$this->email_locale_switched = (bool) switch_to_locale( $order_locale );
		}
		return $recipient;
	}

	/**
	 * Restore original WP locale after WooCommerce order email rendering completes.
	 */
	public function restore_email_locale(): void {
		$this->active_email_locale = '';
		if ( $this->email_locale_switched && function_exists( 'restore_previous_locale' ) ) {
			restore_previous_locale();
		}
		$this->email_locale_switched = false;
	}

	public function filter_product_description( mixed $desc, mixed $product ): string {
		$str = (string) ( $desc ?? '' );
		$id  = is_object( $product ) && method_exists( $product, 'get_id' ) ? (int) $product->get_id() : 0;
		return $this->lookup_product_field( $id, 'post_content', $str );
	}

	public function filter_product_short_desc( mixed $excerpt, mixed $product ): string {
		$str = (string) ( $excerpt ?? '' );
		$id  = is_object( $product ) && method_exists( $product, 'get_id' ) ? (int) $product->get_id() : 0;
		return $this->lookup_product_field( $id, 'post_excerpt', $str );
	}

	public function filter_attribute_label( mixed $label ): string {
		$str = (string) ( $label ?? '' );
		if ( '' === trim( $str ) ) {
			return $str;
		}
		$row = $this->translations->find_by_source( $str, $this->router->get_current_locale(), 'wc_attr', 0, sanitize_key( $str ) );
		return is_array( $row ) && '' !== (string) $row['translated_text'] ? esc_html( sanitize_text_field( (string) $row['translated_text'] ) ) : $str;
	}

	/**
	 * Translate Shop archive & product taxonomy H1 page titles.
	 */
	public function filter_wc_page_title( mixed $title ): string {
		$str    = (string) ( $title ?? '' );
		$locale = $this->router->get_current_locale();

		if ( function_exists( 'is_shop' ) && function_exists( 'wc_get_page_id' ) && is_shop() ) {
			$shop_id = (int) wc_get_page_id( 'shop' );
			if ( $shop_id > 0 ) {
				return esc_html( $this->lookup_product_field( $shop_id, 'post_title', $str ) );
			}
		}

		$queried = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( $queried instanceof \WP_Term ) {
			$rows = $this->translations->get_for_object( 'term', (int) $queried->term_id, $locale );
			if ( ! empty( $rows['name']['translated_text'] ) ) {
				return esc_html( sanitize_text_field( (string) $rows['name']['translated_text'] ) );
			}
		}

		return $str;
	}

	/**
	 * Translate product titles inside Cart, Mini-Cart, and Checkout order review tables.
	 */
	public function filter_cart_item_name( mixed $name, mixed $cart_item = array(), mixed $cart_item_key = '' ): string {
		$str = (string) ( $name ?? '' );
		if ( ! is_array( $cart_item ) ) {
			return $str;
		}
		$product_id = (int) ( $cart_item['product_id'] ?? 0 );
		if ( $product_id <= 0 ) {
			return $str;
		}
		$post = get_post( $product_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return $str;
		}
		$translated = $this->lookup_product_field( $product_id, 'post_title', (string) $post->post_title );
		if ( '' !== $translated && $translated !== $post->post_title ) {
			$safe_tr = esc_html( $translated );
			$esc_src = esc_html( (string) $post->post_title );
			if ( str_contains( $str, $esc_src ) ) {
				$str = str_replace( $esc_src, $safe_tr, $str );
			} else {
				$str = str_replace( (string) $post->post_title, $safe_tr, $str );
			}
		}
		return $str;
	}

	/**
	 * Translate product titles on Order Received & My Account -> Orders pages.
	 */
	public function filter_order_item_name( mixed $name, mixed $item = null, mixed $is_visible = true ): string {
		$str = (string) ( $name ?? '' );
		if ( '' === $this->active_email_locale && ( ! $this->router->is_secondary_language() || is_admin() ) ) {
			return $str;
		}
		if ( ! is_object( $item ) || ! method_exists( $item, 'get_product_id' ) ) {
			return $str;
		}
		$product_id = (int) $item->get_product_id();
		if ( $product_id <= 0 ) {
			return $str;
		}
		$post = get_post( $product_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return $str;
		}
		$translated = $this->lookup_product_field( $product_id, 'post_title', (string) $post->post_title );
		if ( '' !== $translated && $translated !== $post->post_title ) {
			$safe_tr = esc_html( $translated );
			$esc_src = esc_html( (string) $post->post_title );
			if ( str_contains( $str, $esc_src ) ) {
				$str = str_replace( $esc_src, $safe_tr, $str );
			} else {
				$str = str_replace( (string) $post->post_title, $safe_tr, $str );
			}
		}
		return $str;
	}

	/**
	 * Localize WooCommerce breadcrumb URLs & translate Shop crumb label cleanly.
	 *
	 * @param mixed $crumbs Breadcrumb items `[ [label, url], ... ]`.
	 * @return mixed
	 */
	public function filter_breadcrumb( mixed $crumbs ): mixed {
		if ( ! is_array( $crumbs ) ) {
			return $crumbs;
		}
		$locale  = $this->router->get_current_locale();
		$shop_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		$shop_p  = $shop_id > 0 ? get_post( $shop_id ) : null;

		foreach ( $crumbs as &$crumb ) {
			if ( ! is_array( $crumb ) ) {
				continue;
			}
			if ( ! empty( $crumb[1] ) && is_string( $crumb[1] ) ) {
				$crumb[1] = $this->router->localize_internal_url( $crumb[1], $locale );
			}
			if ( $shop_p instanceof \WP_Post && isset( $crumb[0] ) && (string) $crumb[0] === (string) $shop_p->post_title ) {
				$crumb[0] = $this->lookup_product_field( $shop_id, 'post_title', (string) $crumb[0] );
			}
		}
		unset( $crumb );

		return $crumbs;
	}

	/**
	 * Localize WooCommerce Shop, Cart, Checkout, and My Account permalinks cleanly.
	 */
	public function filter_wc_url( mixed $url ): string {
		$url_str = (string) ( $url ?? '' );
		if ( '' === $url_str ) {
			return $url_str;
		}
		return $this->router->localize_internal_url( $url_str, $this->router->get_current_locale() );
	}

	/**
	 * Localize WooCommerce endpoint URLs (My Account Orders/Downloads/Addresses/Account, Checkout Order Pay/Received).
	 */
	public function filter_wc_endpoint_url( mixed $url, mixed $endpoint = '', mixed $value = '', mixed $permalink = '' ): string {
		$url_str = (string) ( $url ?? '' );
		if ( '' === $url_str ) {
			return $url_str;
		}
		return $this->router->localize_internal_url( $url_str, $this->router->get_current_locale() );
	}

	/**
	 * Lookup translated post/product field with object-level fallback so formatting differences never miss cache.
	 */
	private function lookup_product_field( int $post_id, string $field_key, string $source_text ): string {
		if ( $post_id <= 0 || $this->router->is_post_excluded( $post_id ) ) {
			return $source_text;
		}
		$locale = '' !== $this->active_email_locale ? $this->active_email_locale : $this->router->get_current_locale();
		$exact  = $this->translations->find_by_source( $source_text, $locale, 'post', $post_id, $field_key );
		if ( is_array( $exact ) && '' !== (string) $exact['translated_text'] ) {
			return 'post_title' === $field_key ? sanitize_text_field( (string) $exact['translated_text'] ) : wp_kses_post( (string) $exact['translated_text'] );
		}
		$all = $this->translations->get_for_object( 'post', $post_id, $locale );
		if ( isset( $all[ $field_key ]['translated_text'] ) && '' !== (string) $all[ $field_key ]['translated_text'] ) {
			return 'post_title' === $field_key ? sanitize_text_field( (string) $all[ $field_key ]['translated_text'] ) : wp_kses_post( (string) $all[ $field_key ]['translated_text'] );
		}
		return $source_text;
	}

	/**
	 * Filter variation description without touching variation prices, SKU, or stock.
	 *
	 * @param mixed $data      Variation data array (or `false` when hidden by another plugin).
	 * @param mixed $product   Parent variable product.
	 * @param mixed $variation Variation object.
	 * @return mixed
	 */
	public function filter_variation_data( mixed $data, mixed $product, mixed $variation ): mixed {
		if ( ! is_array( $data ) || ! is_object( $variation ) ) {
			return $data;
		}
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
