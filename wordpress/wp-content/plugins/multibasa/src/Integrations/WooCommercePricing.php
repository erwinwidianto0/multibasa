<?php
/**
 * WooCommerce Per-Language Manual Pricing, Currency Switcher & Payment Gateway Filter (HPOS Compatible).
 *
 * Allows store owners to assign an optional WooCommerce currency per target language and
 * enter manual Regular & Sale prices directly in Simple and Variable product editors.
 * Zero external exchange-rate APIs are ever called: unpriced products fall back cleanly
 * to the store's default base price and base currency across catalogs, carts, and checkout.
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Integrations;

use MultiBasa\Core\Settings;
use MultiBasa\Frontend\Router;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WooCommercePricing {

	public const META_KEY = '_mlbs_wc_prices';

	private const SIMPLE_NONCE_ACTION = 'mlbs_wc_pricing_save';
	private const SIMPLE_NONCE_FIELD  = '_mlbs_wc_pricing_nonce';
	private const VAR_NONCE_PREFIX    = 'mlbs_wc_var_pricing_save_';
	private const VAR_NONCE_FIELD     = '_mlbs_wc_var_pricing_nonce';

	/**
	 * Admin-only order/product AJAX actions that MUST NEVER receive frontend secondary pricing or currency overrides.
	 *
	 * @var array<int, string>
	 */
	private const BLOCKED_ADMIN_AJAX_ACTIONS = array(
		'woocommerce_add_order_item',
		'woocommerce_save_order_items',
		'woocommerce_calc_line_taxes',
		'woocommerce_remove_order_item',
		'woocommerce_refund_line_items',
		'woocommerce_delete_refund',
		'woocommerce_load_variations',
		'woocommerce_save_variations',
		'woocommerce_add_variation',
		'woocommerce_remove_variations',
		'woocommerce_link_all_variations',
		'woocommerce_bulk_edit_variations',
		'woocommerce_json_search_products',
		'woocommerce_json_search_products_and_variations',
	);

	/**
	 * Currencies with 0 minor decimal places.
	 *
	 * @var array<int, string>
	 */
	private const ZERO_DECIMAL_CURRENCIES = array(
		'BIF', 'CLP', 'DJF', 'GNF', 'HUF', 'IDR', 'ISK', 'JPY', 'KMF',
		'KRW', 'MGA', 'PYG', 'RWF', 'TWD', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF',
	);

	/**
	 * Currencies with 3 minor decimal places.
	 *
	 * @var array<int, string>
	 */
	private const THREE_DECIMAL_CURRENCIES = array(
		'BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND',
	);

	/**
	 * Currencies typically formatted with comma decimal & dot thousand separators when non-base.
	 *
	 * @var array<int, string>
	 */
	private const COMMA_DECIMAL_CURRENCIES = array(
		'ARS', 'BGN', 'BRL', 'COP', 'CZK', 'DKK', 'EUR', 'NOK', 'PEN', 'PLN', 'RON', 'RUB', 'SEK', 'TRY',
	);

	private Settings $settings;
	private Router $router;

	private bool $resolving_cart_currency     = false;
	private bool $reading_base_currency       = false;
	private bool $in_price_lookup             = false;
	private bool $in_cart_totals_calc         = false;
	private bool $filtering_cart_display      = false;
	private bool $rendering_explicit_currency = false;

	/**
	 * Stack of temporary explicit currency overrides (used when rendering unpriced base-fallback price HTML).
	 *
	 * @var array<int, string>
	 */
	private array $currency_override_stack = array();

	/**
	 * Per-request memoized cart resolution (`['currency' => string, 'fallback_base' => bool]`).
	 *
	 * @var ?array{currency: string, fallback_base: bool}
	 */
	private ?array $cart_resolution_cache = null;

	/**
	 * Per-request memoized visible variation pricing state (`all | partial | none`).
	 *
	 * @var array<string, string>
	 */
	private array $variation_state_cache = array();

	private bool $fallback_notice_printed = false;

	public function __construct( Settings $settings, Router $router ) {
		$this->settings = $settings;
		$this->router   = $router;
	}

	/**
	 * Register WooCommerce Admin product pricing fields & Frontend currency/price/gateway hooks.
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
		if ( ! $this->settings->get( 'enable_wc_locale_pricing', true ) ) {
			return;
		}

		// Product editor fields & HPOS-compatible CRUD persistence.
		add_action( 'woocommerce_product_options_pricing', array( $this, 'render_simple_pricing_fields' ), 20 );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_simple_pricing_fields' ), 20, 1 );
		add_action( 'woocommerce_variation_options_pricing', array( $this, 'render_variation_pricing_fields' ), 20, 3 );
		add_action( 'woocommerce_admin_process_variation_object', array( $this, 'save_variation_pricing_fields' ), 20, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_product_editor_styles' ), 30 );

		// Always format explicit multi-currency order/email amounts accurately in WP Admin, webhooks, & emails.
		add_filter( 'wc_price_args', array( $this, 'filter_explicit_order_currency_args' ), 20, 1 );

		if ( ! $this->is_safe_frontend_pricing_request() ) {
			return;
		}

		// Always keep cart session currency, mini-cart fragment hash, and order-pay payment gateway rules
		// synchronized across BOTH default and secondary languages so switching Secondary -> Default -> Secondary
		// always recalculates cart totals and enforces `wc_currency_gateways` on default-language order-pay links.
		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'on_cart_loaded_from_session' ), 20, 1 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'before_calculate_totals' ), 5, 1 );
		add_action( 'woocommerce_after_calculate_totals', array( $this, 'after_calculate_totals' ), 999, 1 );
		add_action( 'woocommerce_add_to_cart', array( $this, 'invalidate_cart_resolution' ), 20 );
		add_action( 'woocommerce_cart_item_removed', array( $this, 'invalidate_cart_resolution' ), 20 );
		add_action( 'woocommerce_cart_item_restored', array( $this, 'invalidate_cart_resolution' ), 20 );
		add_action( 'woocommerce_after_cart_item_quantity_update', array( $this, 'invalidate_cart_resolution' ), 20 );
		add_filter( 'woocommerce_cart_hash', array( $this, 'filter_cart_hash' ), 20, 2 );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_available_payment_gateways' ), 20, 1 );

		if ( ! $this->should_apply_frontend_context() ) {
			return;
		}

		// Currency code, symbol & locale-accurate decimal formatting (`wc_price` + Store API + Cart).
		add_filter( 'woocommerce_currency', array( $this, 'filter_woocommerce_currency' ), 20, 1 );
		add_filter( 'wc_get_price_decimals', array( $this, 'filter_price_decimals' ), 20, 1 );
		add_filter( 'wc_get_price_thousand_separator', array( $this, 'filter_thousand_separator' ), 20, 1 );
		add_filter( 'wc_get_price_decimal_separator', array( $this, 'filter_decimal_separator' ), 20, 1 );
		add_filter( 'woocommerce_price_format', array( $this, 'filter_price_format' ), 20, 2 );

		// Simple & variation product price overrides.
		add_filter( 'woocommerce_product_get_price', array( $this, 'filter_product_price' ), 20, 2 );
		add_filter( 'woocommerce_product_get_regular_price', array( $this, 'filter_product_regular_price' ), 20, 2 );
		add_filter( 'woocommerce_product_get_sale_price', array( $this, 'filter_product_sale_price' ), 20, 2 );
		add_filter( 'woocommerce_product_variation_get_price', array( $this, 'filter_product_price' ), 20, 2 );
		add_filter( 'woocommerce_product_variation_get_regular_price', array( $this, 'filter_product_regular_price' ), 20, 2 );
		add_filter( 'woocommerce_product_variation_get_sale_price', array( $this, 'filter_product_sale_price' ), 20, 2 );

		// Variable product price-range cache hash & HTML truth safeguards.
		add_filter( 'woocommerce_get_variation_prices_hash', array( $this, 'filter_variation_prices_hash' ), 20, 3 );
		add_filter( 'woocommerce_variation_prices_price', array( $this, 'filter_variation_range_price' ), 20, 3 );
		add_filter( 'woocommerce_variation_prices_regular_price', array( $this, 'filter_variation_range_regular_price' ), 20, 3 );
		add_filter( 'woocommerce_variation_prices_sale_price', array( $this, 'filter_variation_range_sale_price' ), 20, 3 );
		add_filter( 'woocommerce_get_price_html', array( $this, 'filter_product_price_html' ), 20, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'filter_available_variation_pricing' ), 25, 3 );

		// Store API `/wc/store/v1/products` unpriced fallback alignment & mixed-cart base display safeguards.
		add_filter( 'rest_post_dispatch', array( $this, 'filter_store_api_product_prices' ), 20, 3 );
		add_filter( 'woocommerce_cart_subtotal', array( $this, 'filter_cart_subtotal_fallback' ), 20, 3 );
		add_filter( 'woocommerce_cart_contents_total', array( $this, 'filter_cart_total_fallback' ), 20, 1 );
		add_action( 'woocommerce_before_cart', array( $this, 'maybe_render_fallback_currency_notice' ), 15 );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'maybe_render_fallback_currency_notice' ), 15 );

		// Classic Checkout & Block Store API checkout final order currency sync.
		add_action( 'woocommerce_checkout_create_order', array( $this, 'sync_checkout_order_currency' ), 15, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'sync_checkout_order_currency' ), 15, 1 );
	}

	/**
	 * Build sanitized WooCommerce metadata context for the MultiBasa Admin SPA settings tab.
	 *
	 * @return array<string, mixed>
	 */
	public function get_admin_wc_context(): array {
		$wc_active = class_exists( 'WooCommerce' );
		if ( ! $wc_active ) {
			return array(
				'woocommerce_active'      => false,
				'default_currency'        => '',
				'default_currency_symbol' => '',
				'currencies'              => array(),
				'gateways'                => array(),
			);
		}

		$base_currency = $this->get_base_currency();
		$base_symbol   = $this->read_currency_symbol( $base_currency );

		$currencies_out = array();
		if ( function_exists( 'get_woocommerce_currencies' ) ) {
			foreach ( (array) get_woocommerce_currencies() as $code => $label ) {
				$clean_code = $this->sanitize_currency_code( (string) $code );
				if ( '' === $clean_code ) {
					continue;
				}
				$currencies_out[] = array(
					'code'   => $clean_code,
					'label'  => sanitize_text_field( html_entity_decode( (string) $label, ENT_QUOTES, 'UTF-8' ) ),
					'symbol' => $this->read_currency_symbol( $clean_code ),
				);
			}
		}

		$gateways_out = array();
		if ( function_exists( 'WC' ) && is_object( WC() ) && method_exists( WC(), 'payment_gateways' ) ) {
			$pg_controller = WC()->payment_gateways();
			if ( is_object( $pg_controller ) && method_exists( $pg_controller, 'payment_gateways' ) ) {
				foreach ( (array) $pg_controller->payment_gateways() as $gw_id => $gateway ) {
					$clean_id = sanitize_key( (string) $gw_id );
					if ( '' === $clean_id || ! is_object( $gateway ) ) {
						continue;
					}
					$title = method_exists( $gateway, 'get_title' )
						? (string) $gateway->get_title()
						: ( property_exists( $gateway, 'method_title' ) ? (string) $gateway->method_title : $clean_id );
					$gateways_out[] = array(
						'id'      => $clean_id,
						'title'   => sanitize_text_field( wp_strip_all_tags( $title ) ),
						'enabled' => 'yes' === (string) ( $gateway->enabled ?? 'no' ),
					);
				}
			}
		}

		return array(
			'woocommerce_active'      => true,
			'default_currency'        => $base_currency,
			'default_currency_symbol' => $base_symbol,
			'currencies'              => $currencies_out,
			'gateways'                => $gateways_out,
		);
	}

	/**
	 * Enqueue compact scoped CSS only on WooCommerce product edit screens.
	 *
	 * @param string $hook_suffix Current WP Admin screen hook.
	 * @return void
	 */
	public function enqueue_product_editor_styles( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! is_object( $screen ) || 'product' !== (string) ( $screen->post_type ?? '' ) ) {
			return;
		}

		wp_register_style( 'mlbs-wc-product-pricing', false, array(), defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.0.2' );
		wp_enqueue_style( 'mlbs-wc-product-pricing' );
		wp_add_inline_style(
			'mlbs-wc-product-pricing',
			'.mlbs-wc-pricing-group{border-top:1px solid #e5e7eb;margin-top:10px;padding-top:10px;}'
			. '.mlbs-wc-pricing-head{margin:0 0 8px!important;padding:5px 12px!important;font-weight:600;color:#1e293b;display:flex;align-items:center;gap:6px;flex-wrap:wrap;}'
			. '.mlbs-wc-pricing-badge{display:inline-block;padding:1px 7px;border-radius:999px;font-size:11px;font-weight:600;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;}'
			. '.mlbs-wc-var-pricing{border-top:1px dashed #dcdcde;margin-top:8px;padding-top:10px;clear:both;overflow:hidden;}'
			. '.mlbs-wc-var-pricing-title{margin:0 0 8px;font-size:12px;font-weight:600;color:#1e293b;}'
			. '.mlbs-wc-var-pricing .form-row input.mlbs-wc-price-input{width:100%;max-width:100%;float:none;box-sizing:border-box;}'
			. '.mlbs-wc-pricing-note{margin:4px 12px 10px!important;padding:8px 10px!important;background:#f8fafc;border-left:3px solid #059669;color:#475569;font-size:12px;}'
		);
	}

	/**
	 * Render manual per-language Regular & Sale price fields inside WooCommerce Product Data -> General.
	 *
	 * @return void
	 */
	public function render_simple_pricing_fields(): void {
		global $post, $product_object;

		$product = is_object( $product_object ) ? $product_object : ( ( $post instanceof \WP_Post && function_exists( 'wc_get_product' ) ) ? wc_get_product( (int) $post->ID ) : null );
		$is_id   = 'id' === $this->settings->resolve_admin_language();
		$rows    = $this->get_configured_target_currency_rows();
		$unmap   = $this->get_unmapped_target_locales();

		echo '<div class="mlbs-wc-pricing-group">';
		wp_nonce_field( self::SIMPLE_NONCE_ACTION, self::SIMPLE_NONCE_FIELD );

		echo '<p class="form-field mlbs-wc-pricing-head">';
		echo esc_html( $is_id ? 'MultiBasa — Harga Manual per Bahasa' : 'MultiBasa — Manual Prices per Language' );
		echo '</p>';

		if ( empty( $rows ) ) {
			$settings_url = admin_url( 'admin.php?page=multibasa-switcher' );
			echo '<p class="mlbs-wc-pricing-note">';
			echo esc_html(
				$is_id
					? 'Belum ada mata uang yang dipetakan untuk bahasa target. Petakan bahasa ke mata uang (mis. Inggris -> USD) di '
					: 'No currencies are mapped to your target languages yet. Map each language to a currency (e.g. English -> USD) in '
			);
			echo '<a href="' . esc_url( $settings_url ) . '">';
			echo esc_html( $is_id ? 'MultiBasa → Switcher & Sistem → Integrasi & WooCommerce' : 'MultiBasa → Switcher & Settings → Integrations & WooCommerce' );
			echo '</a>.</p></div>';
			return;
		}

		$saved_map = is_object( $product ) ? $this->read_product_prices_map( $product ) : array();

		foreach ( $rows as $row ) {
			$locale   = $row['locale'];
			$currency = $row['currency'];
			$symbol   = $row['symbol'];
			$entry    = $saved_map[ $locale ] ?? array(
				'regular_price' => '',
				'sale_price'    => '',
			);
			$prefix_label = sprintf( '%s (%s · %s)', $row['label'], $currency, $symbol );

			if ( function_exists( 'woocommerce_wp_text_input' ) ) {
				woocommerce_wp_text_input(
					array(
						'id'                => '_mlbs_wc_regular_price_' . sanitize_html_class( $locale ),
						'name'              => '_mlbs_wc_regular_price[' . $locale . ']',
						'value'             => (string) ( $entry['regular_price'] ?? '' ),
						'label'             => sprintf(
							/* translators: 1: language and currency badge, 2: price type */
							'%1$s — %2$s',
							$prefix_label,
							$is_id ? 'Harga normal' : 'Regular price'
						),
						'class'             => 'short mlbs-wc-price-input',
						'placeholder'       => $is_id ? 'Kosong = ikut harga dasar' : 'Blank = use base store price',
						'custom_attributes' => array(
							'inputmode' => 'decimal',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_mlbs_wc_sale_price_' . sanitize_html_class( $locale ),
						'name'              => '_mlbs_wc_sale_price[' . $locale . ']',
						'value'             => (string) ( $entry['sale_price'] ?? '' ),
						'label'             => sprintf(
							'%1$s — %2$s',
							$prefix_label,
							$is_id ? 'Harga diskon' : 'Sale price'
						),
						'class'             => 'short mlbs-wc-price-input',
						'placeholder'       => $is_id ? 'Opsional' : 'Optional',
						'custom_attributes' => array(
							'inputmode' => 'decimal',
						),
					)
				);
			}
		}

		if ( ! empty( $unmap ) ) {
			$settings_url = admin_url( 'admin.php?page=multibasa-switcher' );
			echo '<p class="mlbs-wc-pricing-note">';
			echo esc_html(
				$is_id
					? 'Bahasa target lain belum memiliki mata uang (default ikut harga dasar toko). Atur di '
					: 'Other active target languages do not have a mapped currency yet (using base store price). Configure in '
			);
			echo '<a href="' . esc_url( $settings_url ) . '">';
			echo esc_html( $is_id ? 'MultiBasa → Switcher & Sistem → Integrasi & WooCommerce' : 'MultiBasa → Switcher & Settings → Integrations & WooCommerce' );
			echo '</a>.</p>';
		}

		echo '</div>';
	}

	/**
	 * Persist manual per-language Regular & Sale prices onto Simple/Parent WC_Product (HPOS-compatible).
	 *
	 * @param mixed $product WC_Product instance passed by `woocommerce_admin_process_product_object`.
	 * @return void
	 */
	public function save_simple_pricing_fields( mixed $product ): void {
		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return;
		}
		$product_id = (int) $product->get_id();
		if ( $product_id <= 0 || ! current_user_can( 'edit_post', $product_id ) ) {
			return;
		}

		$nonce = isset( $_POST[ self::SIMPLE_NONCE_FIELD ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::SIMPLE_NONCE_FIELD ] ) )
			: '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::SIMPLE_NONCE_ACTION ) ) {
			return;
		}

		$raw_regular = isset( $_POST['_mlbs_wc_regular_price'] ) && is_array( $_POST['_mlbs_wc_regular_price'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['_mlbs_wc_regular_price'] ) )
			: array();
		$raw_sale    = isset( $_POST['_mlbs_wc_sale_price'] ) && is_array( $_POST['_mlbs_wc_sale_price'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['_mlbs_wc_sale_price'] ) )
			: array();

		$updated_map = $this->merge_submitted_price_map(
			$this->read_product_prices_map( $product ),
			$raw_regular,
			$raw_sale
		);

		$this->write_product_prices_map( $product, $updated_map );
	}

	/**
	 * Render manual per-language pricing inputs inside each Variable Product variation panel.
	 *
	 * @param int   $loop           Variation loop index.
	 * @param array $variation_data Variation post meta array.
	 * @param mixed $variation      Variation WP_Post object.
	 * @return void
	 */
	public function render_variation_pricing_fields( int $loop, array $variation_data, mixed $variation ): void {
		$rows = $this->get_configured_target_currency_rows();
		if ( empty( $rows ) ) {
			return;
		}

		$var_id = ( $variation instanceof \WP_Post ) ? (int) $variation->ID : 0;
		if ( $var_id <= 0 ) {
			return;
		}

		$wc_variation = function_exists( 'wc_get_product' ) ? wc_get_product( $var_id ) : null;
		$saved_map    = is_object( $wc_variation ) ? $this->read_product_prices_map( $wc_variation ) : array();
		$is_id        = 'id' === $this->settings->resolve_admin_language();

		echo '<div class="mlbs-wc-var-pricing">';
		echo '<p class="mlbs-wc-var-pricing-title">' . esc_html( $is_id ? 'MultiBasa — Harga Manual per Bahasa' : 'MultiBasa — Manual Prices per Language' ) . '</p>';

		$nonce_val = wp_create_nonce( self::VAR_NONCE_PREFIX . $var_id );
		echo '<input type="hidden" name="' . esc_attr( self::VAR_NONCE_FIELD ) . '[' . esc_attr( (string) $loop ) . ']" value="' . esc_attr( $nonce_val ) . '" />';

		foreach ( $rows as $row ) {
			$locale   = $row['locale'];
			$currency = $row['currency'];
			$symbol   = $row['symbol'];
			$entry    = $saved_map[ $locale ] ?? array(
				'regular_price' => '',
				'sale_price'    => '',
			);
			$badge    = sprintf( '%s (%s · %s)', $row['label'], $currency, $symbol );

			if ( function_exists( 'woocommerce_wp_text_input' ) ) {
				woocommerce_wp_text_input(
					array(
						'id'                => "mlbs_wc_var_regular_{$loop}_{$locale}",
						'name'              => "_mlbs_wc_var_regular_price[{$loop}][{$locale}]",
						'value'             => (string) ( $entry['regular_price'] ?? '' ),
						'label'             => sprintf( '%1$s — %2$s', $badge, $is_id ? 'Harga normal' : 'Regular price' ),
						'wrapper_class'     => 'form-row form-row-first',
						'class'             => 'short mlbs-wc-price-input',
						'placeholder'       => $is_id ? 'Ikut harga dasar' : 'Base price fallback',
						'custom_attributes' => array(
							'inputmode' => 'decimal',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => "mlbs_wc_var_sale_{$loop}_{$locale}",
						'name'              => "_mlbs_wc_var_sale_price[{$loop}][{$locale}]",
						'value'             => (string) ( $entry['sale_price'] ?? '' ),
						'label'             => sprintf( '%1$s — %2$s', $badge, $is_id ? 'Harga diskon' : 'Sale price' ),
						'wrapper_class'     => 'form-row form-row-last',
						'class'             => 'short mlbs-wc-price-input',
						'placeholder'       => $is_id ? 'Opsional' : 'Optional',
						'custom_attributes' => array(
							'inputmode' => 'decimal',
						),
					)
				);
			}
		}

		echo '</div>';
	}

	/**
	 * Persist manual per-language Regular & Sale prices onto a WC_Product_Variation (HPOS-compatible).
	 *
	 * @param mixed $variation WC_Product_Variation object.
	 * @param int   $loop      Variation index in submitted form / AJAX payload.
	 * @return void
	 */
	public function save_variation_pricing_fields( mixed $variation, int $loop ): void {
		if ( ! is_object( $variation ) || ! method_exists( $variation, 'get_id' ) ) {
			return;
		}
		$var_id    = (int) $variation->get_id();
		$parent_id = method_exists( $variation, 'get_parent_id' ) ? (int) $variation->get_parent_id() : 0;
		if ( $var_id <= 0 || ! current_user_can( 'edit_post', $var_id ) ) {
			return;
		}
		if ( $parent_id > 0 && ! current_user_can( 'edit_post', $parent_id ) ) {
			return;
		}

		$nonce = isset( $_POST[ self::VAR_NONCE_FIELD ][ $loop ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::VAR_NONCE_FIELD ][ $loop ] ) )
			: '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::VAR_NONCE_PREFIX . $var_id ) ) {
			return;
		}

		$raw_regular = isset( $_POST['_mlbs_wc_var_regular_price'][ $loop ] ) && is_array( $_POST['_mlbs_wc_var_regular_price'][ $loop ] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['_mlbs_wc_var_regular_price'][ $loop ] ) )
			: array();
		$raw_sale    = isset( $_POST['_mlbs_wc_var_sale_price'][ $loop ] ) && is_array( $_POST['_mlbs_wc_var_sale_price'][ $loop ] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['_mlbs_wc_var_sale_price'][ $loop ] ) )
			: array();

		$updated_map = $this->merge_submitted_price_map(
			$this->read_product_prices_map( $variation ),
			$raw_regular,
			$raw_sale
		);

		$this->write_product_prices_map( $variation, $updated_map );
	}

	/**
	 * Read HPOS-safe `_mlbs_wc_prices` meta map from a product or variation.
	 *
	 * @param object $product WC_Product or WC_Product_Variation instance.
	 * @return array<string, array{regular_price: string, sale_price: string}>
	 */
	public function read_product_prices_map( object $product ): array {
		$raw = method_exists( $product, 'get_meta' )
			? $product->get_meta( self::META_KEY, true, 'edit' )
			: array();

		if ( ! is_array( $raw ) ) {
			return array();
		}

		$clean = array();
		foreach ( $raw as $locale => $entry ) {
			$loc_key = $this->clean_locale( (string) $locale );
			if ( '' === $loc_key || ! is_array( $entry ) ) {
				continue;
			}
			$currency = $this->get_mapped_currency_for_locale( $loc_key );
			$reg      = $this->parse_manual_price( (string) ( $entry['regular_price'] ?? '' ), '' !== $currency ? $currency : $this->get_base_currency() );
			$sale     = $this->parse_manual_price( (string) ( $entry['sale_price'] ?? '' ), '' !== $currency ? $currency : $this->get_base_currency() );
			if ( '' === $reg ) {
				continue;
			}
			if ( '' !== $sale && (float) $sale >= (float) $reg ) {
				$sale = '';
			}
			$clean[ $loc_key ] = array(
				'regular_price' => $reg,
				'sale_price'    => $sale,
			);
		}
		return $clean;
	}

	/**
	 * Write or delete HPOS-safe `_mlbs_wc_prices` meta map onto a product or variation.
	 *
	 * @param object                                                           $product WC_Product or variation.
	 * @param array<string, array{regular_price: string, sale_price: string}> $map     Normalized prices map.
	 * @return void
	 */
	public function write_product_prices_map( object $product, array $map ): void {
		if ( ! method_exists( $product, 'update_meta_data' ) || ! method_exists( $product, 'delete_meta_data' ) ) {
			return;
		}
		if ( empty( $map ) ) {
			$product->delete_meta_data( self::META_KEY );
		} else {
			$product->update_meta_data( self::META_KEY, $map );
		}
	}

	/**
	 * Resolve normalized manual price strings for `$product` in `$locale`.
	 *
	 * @param object $product WC_Product or WC_Product_Variation instance.
	 * @param string $locale  Target locale key.
	 * @return array{regular_price: string, sale_price: string, active_price: string, has_price: bool}
	 */
	public function get_manual_locale_entry( object $product, string $locale ): array {
		$map = $this->read_product_prices_map( $product );
		if ( ! isset( $map[ $locale ]['regular_price'] ) || '' === (string) $map[ $locale ]['regular_price'] ) {
			return array(
				'regular_price' => '',
				'sale_price'    => '',
				'active_price'  => '',
				'has_price'     => false,
			);
		}

		$reg  = (string) $map[ $locale ]['regular_price'];
		$sale = (string) ( $map[ $locale ]['sale_price'] ?? '' );
		if ( '' !== $sale && (float) $sale < (float) $reg && $this->is_sale_schedule_active( $product ) ) {
			$active = $sale;
		} else {
			$active = $reg;
			if ( '' !== $sale && ! $this->is_sale_schedule_active( $product ) ) {
				$sale = '';
			}
		}

		return array(
			'regular_price' => $reg,
			'sale_price'    => $sale,
			'active_price'  => $active,
			'has_price'     => true,
		);
	}

	/**
	 * Parse & normalize user-typed manual price input across `.` and `,` decimal formats safely.
	 *
	 * Prevents negative values, rejects HTML/non-numeric noise, and distinguishes Indonesian/European
	 * thousands dots (`10.000` on 0-decimal `IDR`) from standard decimals (`2.50` on 2-decimal `USD`).
	 *
	 * @param mixed  $raw      Raw submitted input value.
	 * @param string $currency Target 3-letter ISO currency code.
	 * @return string Canonical dot-decimal positive number string, or `''` when empty/invalid.
	 */
	public function parse_manual_price( mixed $raw, string $currency = 'USD' ): string {
		$str = trim( (string) ( $raw ?? '' ) );
		if ( '' === $str || 1 === preg_match( '/[<>"\'=]/', $str ) ) {
			return '';
		}
		if ( str_starts_with( $str, '-' ) ) {
			return '';
		}

		$cleaned = preg_replace( '/[^0-9.,]/', '', $str );
		if ( ! is_string( $cleaned ) || '' === $cleaned ) {
			return '';
		}

		$spec         = $this->get_currency_format_spec( $currency );
		$decimals     = (int) $spec['decimals'];
		$thousand_sep = (string) $spec['thousand_separator'];
		$has_dot      = str_contains( $cleaned, '.' );
		$has_com      = str_contains( $cleaned, ',' );

		if ( $has_dot && $has_com ) {
			$last_dot = strrpos( $cleaned, '.' );
			$last_com = strrpos( $cleaned, ',' );
			if ( false !== $last_com && false !== $last_dot && $last_com > $last_dot ) {
				// 1.234,56 -> 1234.56
				$cleaned = str_replace( '.', '', $cleaned );
				$cleaned = str_replace( ',', '.', $cleaned );
			} else {
				// 1,234.56 -> 1234.56
				$cleaned = str_replace( ',', '', $cleaned );
			}
		} elseif ( $has_com ) {
			if ( 1 === preg_match( '/^\d{1,3}(,\d{3})+$/', $cleaned ) && ( 0 === $decimals || ',' === $thousand_sep ) ) {
				// 1,500 USD / 10,000 JPY -> 1500 / 10000
				$cleaned = str_replace( ',', '', $cleaned );
			} else {
				$parts = explode( ',', $cleaned );
				if ( count( $parts ) > 2 ) {
					$cleaned = str_replace( ',', '', $cleaned );
				} else {
					$cleaned = str_replace( ',', '.', $cleaned );
				}
			}
		} elseif ( $has_dot ) {
			if ( 1 === preg_match( '/^\d{1,3}(\.\d{3})+$/', $cleaned ) && ( 0 === $decimals || '.' === $thousand_sep ) ) {
				// 10.000 IDR / 1.500 EUR -> 10000 / 1500
				$cleaned = str_replace( '.', '', $cleaned );
			} elseif ( substr_count( $cleaned, '.' ) > 1 ) {
				$cleaned = str_replace( '.', '', $cleaned );
			}
		}

		if ( '' === $cleaned || ! is_numeric( $cleaned ) ) {
			return '';
		}

		$num = (float) $cleaned;
		if ( $num < 0 || ! is_finite( $num ) ) {
			return '';
		}

		$precision = min( max( $decimals, 0 ), 4 );
		$formatted = number_format( $num, $precision, '.', '' );
		if ( $precision > 0 && str_contains( $formatted, '.' ) ) {
			$formatted = rtrim( rtrim( $formatted, '0' ), '.' );
		}

		return $formatted;
	}

	/**
	 * Determine effective WooCommerce formatting specification for `$currency`.
	 *
	 * @param string $currency Uppercase 3-letter ISO currency code.
	 * @return array{decimals: int, thousand_separator: string, decimal_separator: string, price_format: string}
	 */
	public function get_currency_format_spec( string $currency ): array {
		$code = $this->sanitize_currency_code( $currency );
		if ( '' === $code ) {
			$code = $this->get_base_currency();
		}

		if ( $code === $this->get_base_currency() && function_exists( 'get_option' ) ) {
			$spec = array(
				'decimals'           => max( 0, abs( (int) get_option( 'woocommerce_price_num_decimals', 2 ) ) ),
				'thousand_separator' => stripslashes( (string) get_option( 'woocommerce_price_thousand_sep', ',' ) ),
				'decimal_separator'  => stripslashes( (string) get_option( 'woocommerce_price_decimal_sep', '.' ) ) ?: '.',
				'price_format'       => $this->resolve_price_format_pattern( (string) get_option( 'woocommerce_currency_pos', 'left' ) ),
			);
			return function_exists( 'apply_filters' )
				? (array) apply_filters( 'multibasa_wc_currency_format_spec', $spec, $code )
				: $spec;
		}

		if ( 'IDR' === $code ) {
			$spec = array(
				'decimals'           => 0,
				'thousand_separator' => '.',
				'decimal_separator'  => ',',
				'price_format'       => '%1$s&nbsp;%2$s',
			);
		} elseif ( in_array( $code, self::ZERO_DECIMAL_CURRENCIES, true ) ) {
			$spec = array(
				'decimals'           => 0,
				'thousand_separator' => ',',
				'decimal_separator'  => '.',
				'price_format'       => '%1$s%2$s',
			);
		} elseif ( in_array( $code, self::THREE_DECIMAL_CURRENCIES, true ) ) {
			$spec = array(
				'decimals'           => 3,
				'thousand_separator' => ',',
				'decimal_separator'  => '.',
				'price_format'       => '%1$s%2$s',
			);
		} elseif ( in_array( $code, self::COMMA_DECIMAL_CURRENCIES, true ) ) {
			$spec = array(
				'decimals'           => 2,
				'thousand_separator' => '.',
				'decimal_separator'  => ',',
				'price_format'       => '%1$s&nbsp;%2$s',
			);
		} else {
			$spec = array(
				'decimals'           => 2,
				'thousand_separator' => ',',
				'decimal_separator'  => '.',
				'price_format'       => '%1$s%2$s',
			);
		}

		return function_exists( 'apply_filters' )
			? (array) apply_filters( 'multibasa_wc_currency_format_spec', $spec, $code )
			: $spec;
	}

	/**
	 * Filter global WooCommerce currency code for active secondary language / Order-Pay / Cart mode.
	 *
	 * @param mixed $currency Current currency code.
	 * @return string
	 */
	public function filter_woocommerce_currency( mixed $currency ): string {
		$fallback = $this->sanitize_currency_code( (string) ( $currency ?? '' ) );
		if ( '' === $fallback ) {
			$fallback = 'USD';
		}
		if ( $this->reading_base_currency || ! $this->is_safe_frontend_pricing_request() ) {
			return $fallback;
		}
		if ( ! empty( $this->currency_override_stack ) ) {
			return (string) end( $this->currency_override_stack );
		}

		$order_pay_currency = $this->resolve_order_pay_endpoint_currency();
		if ( '' !== $order_pay_currency ) {
			return $order_pay_currency;
		}

		if ( ! $this->should_apply_frontend_context() ) {
			return $fallback;
		}

		if ( $this->in_cart_price_context() ) {
			$cart_res = $this->resolve_cart_currency_state();
			return $cart_res['currency'];
		}

		return $this->get_effective_target_currency_or_base();
	}

	public function filter_price_decimals( mixed $decimals ): int {
		if ( $this->reading_base_currency || ! $this->should_apply_frontend_context() ) {
			return abs( (int) $decimals );
		}
		$spec = $this->get_currency_format_spec( $this->resolve_current_context_currency() );
		return (int) $spec['decimals'];
	}

	public function filter_thousand_separator( mixed $sep ): string {
		if ( $this->reading_base_currency || ! $this->should_apply_frontend_context() ) {
			return (string) ( $sep ?? ',' );
		}
		$spec = $this->get_currency_format_spec( $this->resolve_current_context_currency() );
		return (string) $spec['thousand_separator'];
	}

	public function filter_decimal_separator( mixed $sep ): string {
		if ( $this->reading_base_currency || ! $this->should_apply_frontend_context() ) {
			return (string) ( $sep ?? '.' );
		}
		$spec = $this->get_currency_format_spec( $this->resolve_current_context_currency() );
		return (string) $spec['decimal_separator'];
	}

	public function filter_price_format( mixed $format, mixed $currency_pos = '' ): string {
		if ( $this->reading_base_currency || ! $this->should_apply_frontend_context() ) {
			return (string) ( $format ?? '%1$s%2$s' );
		}
		$spec = $this->get_currency_format_spec( $this->resolve_current_context_currency() );
		return (string) $spec['price_format'];
	}

	/**
	 * Ensure `wc_price(..., ['currency' => ...])` ALWAYS formats explicit currency amounts cleanly
	 * across Frontend pages, Cart, Order Emails, ?wc-api= webhooks, and WP Admin Orders.
	 *
	 * @param mixed $args `wc_price_args` array.
	 * @return mixed
	 */
	public function filter_explicit_order_currency_args( mixed $args ): mixed {
		if ( ! is_array( $args ) || $this->reading_base_currency ) {
			return $args;
		}
		$explicit = isset( $args['currency'] ) ? $this->sanitize_currency_code( (string) $args['currency'] ) : '';
		$base     = $this->get_base_currency();

		if ( ! $this->should_apply_frontend_context() ) {
			if ( '' === $explicit || $explicit === $base ) {
				return $args;
			}
			$mapped_all = array_map( 'strtoupper', array_map( 'strval', (array) $this->settings->get( 'wc_locale_currencies', array() ) ) );
			if ( ! in_array( $explicit, $mapped_all, true ) ) {
				return $args;
			}
			$code = $explicit;
		} else {
			$code = '' !== $explicit ? $explicit : $this->resolve_current_context_currency();
		}

		$spec                       = $this->get_currency_format_spec( $code );
		$args['currency']           = $code;
		$args['decimals']           = (int) $spec['decimals'];
		$args['thousand_separator'] = (string) $spec['thousand_separator'];
		$args['decimal_separator']  = (string) $spec['decimal_separator'];
		$args['price_format']       = (string) $spec['price_format'];

		return $args;
	}

	public function filter_product_price( mixed $price, mixed $product ): mixed {
		return $this->resolve_filtered_product_prop( $price, $product, 'active_price' );
	}

	public function filter_product_regular_price( mixed $price, mixed $product ): mixed {
		return $this->resolve_filtered_product_prop( $price, $product, 'regular_price' );
	}

	public function filter_product_sale_price( mixed $price, mixed $product ): mixed {
		return $this->resolve_filtered_product_prop( $price, $product, 'sale_price' );
	}

	/**
	 * Append active language, mapped currency, and manual variation prices revision to WooCommerce's
	 * transient variation-price hash so variable price ranges never cross-contaminate languages.
	 *
	 * @param mixed $hash        Existing cache hash components.
	 * @param mixed $product     Variable WC_Product object.
	 * @param mixed $for_display Display/tax flag.
	 * @return mixed
	 */
	public function filter_variation_prices_hash( mixed $hash, mixed $product, mixed $for_display = false ): mixed {
		if ( ! is_array( $hash ) || ! $this->should_apply_frontend_context() ) {
			return $hash;
		}
		$locale   = $this->router->get_current_locale();
		$currency = $this->resolve_current_context_currency();
		$state    = is_object( $product ) ? $this->get_variable_manual_state( $product, $locale ) : 'none';

		$hash['mlbs_locale']   = $locale;
		$hash['mlbs_currency'] = $currency;
		$hash['mlbs_decimals'] = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
		$hash['mlbs_state']    = $state;

		if ( 'all' === $state && is_object( $product ) && method_exists( $product, 'get_visible_children' ) ) {
			$child_prices = array();
			foreach ( (array) $product->get_visible_children() as $var_id ) {
				$var = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $var_id ) : null;
				if ( is_object( $var ) ) {
					$child_prices[ (int) $var_id ] = $this->get_manual_locale_entry( $var, $locale );
				}
			}
			$hash['mlbs_var_sig'] = md5( (string) wp_json_encode( $child_prices ) );
		}

		return $hash;
	}

	public function filter_variation_range_price( mixed $price, mixed $variation, mixed $parent ): mixed {
		return $this->resolve_variation_range_prop( $price, $variation, $parent, 'active_price' );
	}

	public function filter_variation_range_regular_price( mixed $price, mixed $variation, mixed $parent ): mixed {
		return $this->resolve_variation_range_prop( $price, $variation, $parent, 'regular_price' );
	}

	public function filter_variation_range_sale_price( mixed $price, mixed $variation, mixed $parent ): mixed {
		return $this->resolve_variation_range_prop( $price, $variation, $parent, 'sale_price' );
	}

	/**
	 * Safeguard `WC_Product::get_price_html()` so products without a manual price for the active
	 * language ALWAYS display using the store's true base currency symbol and decimals (e.g. `Rp 50.000`,
	 * never `$50,000.00`), while manually priced products display in their mapped currency (e.g. `$2.00`).
	 *
	 * @param mixed $html    Rendered HTML price string.
	 * @param mixed $product WC_Product instance.
	 * @return string
	 */
	public function filter_product_price_html( mixed $html, mixed $product ): string {
		$html_str = (string) ( $html ?? '' );
		if ( $this->in_price_lookup || ! is_object( $product ) || ! $this->should_apply_frontend_context() ) {
			return $html_str;
		}
		$locale        = $this->router->get_current_locale();
		$mapped        = $this->get_effective_target_currency_or_base();
		$base_currency = $this->get_base_currency();
		if ( $mapped === $base_currency ) {
			return $html_str;
		}

		$has_localized_display = $this->does_product_display_in_target_currency( $product, $locale );
		$desired_currency      = $has_localized_display ? $mapped : $base_currency;
		$current_currency      = $this->resolve_current_context_currency();

		if ( $desired_currency === $current_currency ) {
			return $html_str;
		}

		return $this->render_product_price_html_in_currency( $product, $desired_currency );
	}

	/**
	 * Ensure individual variable option JSON returned by `woocommerce_available_variation` formats each
	 * selected variation using its own true currency (`USD` if manually priced, `base_currency` if fallback).
	 *
	 * @param mixed $data      Variation data array.
	 * @param mixed $product   Parent variable product.
	 * @param mixed $variation WC_Product_Variation instance.
	 * @return mixed
	 */
	public function filter_available_variation_pricing( mixed $data, mixed $product, mixed $variation ): mixed {
		if ( ! is_array( $data ) || ! is_object( $variation ) || ! $this->should_apply_frontend_context() ) {
			return $data;
		}
		$locale        = $this->router->get_current_locale();
		$mapped        = $this->get_effective_target_currency_or_base();
		$base_currency = $this->get_base_currency();
		if ( $mapped === $base_currency ) {
			return $data;
		}

		$entry            = $this->get_manual_locale_entry( $variation, $locale );
		$desired_currency = $entry['has_price'] ? $mapped : $base_currency;
		$data['price_html'] = '<span class="price">' . $this->render_product_price_html_in_currency( $variation, $desired_currency ) . '</span>';

		if ( function_exists( 'wc_get_price_to_display' ) ) {
			$this->currency_override_stack[] = $desired_currency;
			$this->in_price_lookup           = ( ! $entry['has_price'] );
			try {
				$raw_active                   = $entry['has_price'] ? $entry['active_price'] : $variation->get_price( 'edit' );
				$raw_reg                      = $entry['has_price'] ? $entry['regular_price'] : $variation->get_regular_price( 'edit' );
				$data['display_price']         = '' !== $raw_active ? (float) wc_get_price_to_display( $variation, array( 'price' => $raw_active ) ) : '';
				$data['display_regular_price'] = '' !== $raw_reg ? (float) wc_get_price_to_display( $variation, array( 'price' => $raw_reg ) ) : '';
			} finally {
				$this->in_price_lookup = false;
				array_pop( $this->currency_override_stack );
			}
		}

		return $data;
	}

	/**
	 * Recalculate Cart totals immediately after switching language pages when the resolved cart
	 * currency differs from the currency cached inside the WooCommerce session.
	 *
	 * @param mixed $cart WC_Cart object.
	 * @return void
	 */
	public function on_cart_loaded_from_session( mixed $cart ): void {
		if ( ! is_object( $cart ) || ! method_exists( $cart, 'calculate_totals' ) ) {
			return;
		}
		$this->cart_resolution_cache = null;
		$resolved                    = $this->resolve_cart_currency_state();

		if ( function_exists( 'WC' ) && is_object( WC() ) && isset( WC()->session ) && is_object( WC()->session ) && method_exists( WC()->session, 'get' ) && method_exists( WC()->session, 'set' ) ) {
			$prev            = (string) WC()->session->get( 'mlbs_cart_currency', '' );
			$is_target_ctx   = $this->should_apply_frontend_context();
			$changed         = $prev !== $resolved['currency'];
			$should_recalc   = $changed && ( $is_target_ctx || '' !== $prev );
			if ( $changed ) {
				WC()->session->set( 'mlbs_cart_currency', $resolved['currency'] );
			}
			if ( $should_recalc ) {
				$this->in_cart_totals_calc = true;
				try {
					$cart->calculate_totals();
				} finally {
					$this->in_cart_totals_calc = false;
				}
			}
		}
	}

	public function before_calculate_totals( mixed $cart ): void {
		$this->cart_resolution_cache = null;
		$this->resolve_cart_currency_state();
		$this->in_cart_totals_calc = true;
	}

	public function after_calculate_totals( mixed $cart ): void {
		$this->in_cart_totals_calc = false;
		if ( function_exists( 'WC' ) && is_object( WC() ) && isset( WC()->session ) && is_object( WC()->session ) && method_exists( WC()->session, 'set' ) ) {
			$resolved = $this->resolve_cart_currency_state();
			if ( '' !== $resolved['currency'] ) {
				WC()->session->set( 'mlbs_cart_currency', $resolved['currency'] );
			}
		}
	}

	public function invalidate_cart_resolution(): void {
		$this->cart_resolution_cache = null;
	}

	/**
	 * Salt browser cart hash by active resolved cart currency so mini-cart fragments never show stale currency symbols.
	 *
	 * @param mixed $hash Existing cart hash.
	 * @param mixed $cart Cart session data.
	 * @return string
	 */
	public function filter_cart_hash( mixed $hash, mixed $cart = array() ): string {
		$hash_str = (string) ( $hash ?? '' );
		if ( ! $this->is_safe_frontend_pricing_request() ) {
			return $hash_str;
		}
		$resolved = $this->resolve_cart_currency_state();
		return md5( $hash_str . '|' . $this->router->get_current_locale() . '|' . $resolved['currency'] );
	}

	/**
	 * Guarantee `WC()->cart->get_cart_subtotal()` called outside Cart/Mini-Cart actions still renders
	 * in base currency when mixed-cart base fallback is active.
	 *
	 * @param mixed $subtotal Subtotal HTML string.
	 * @param mixed $compound Compound tax flag.
	 * @param mixed $cart     WC_Cart instance.
	 * @return mixed
	 */
	public function filter_cart_subtotal_fallback( mixed $subtotal, mixed $compound = false, mixed $cart = null ): mixed {
		if ( $this->filtering_cart_display || ! is_object( $cart ) || ! method_exists( $cart, 'get_cart_subtotal' ) || ! $this->should_apply_frontend_context() ) {
			return $subtotal;
		}
		$resolved = $this->resolve_cart_currency_state();
		if ( empty( $resolved['fallback_base'] ) || $this->in_cart_price_context() ) {
			return $subtotal;
		}
		$this->filtering_cart_display    = true;
		$this->currency_override_stack[] = $resolved['currency'];
		try {
			return $cart->get_cart_subtotal( (bool) $compound );
		} finally {
			array_pop( $this->currency_override_stack );
			$this->filtering_cart_display = false;
		}
	}

	/**
	 * Guarantee `WC()->cart->get_cart_total()` called outside Cart/Mini-Cart actions still renders
	 * in base currency when mixed-cart base fallback is active.
	 *
	 * @param mixed $total Total HTML string.
	 * @return mixed
	 */
	public function filter_cart_total_fallback( mixed $total ): mixed {
		if ( $this->filtering_cart_display || ! $this->should_apply_frontend_context() ) {
			return $total;
		}
		if ( ! function_exists( 'WC' ) || ! is_object( WC() ) || ! isset( WC()->cart ) || ! is_object( WC()->cart ) || ! method_exists( WC()->cart, 'get_cart_total' ) ) {
			return $total;
		}
		$resolved = $this->resolve_cart_currency_state();
		if ( empty( $resolved['fallback_base'] ) || $this->in_cart_price_context() ) {
			return $total;
		}
		$this->filtering_cart_display    = true;
		$this->currency_override_stack[] = $resolved['currency'];
		try {
			return WC()->cart->get_cart_total();
		} finally {
			array_pop( $this->currency_override_stack );
			$this->filtering_cart_display = false;
		}
	}

	/**
	 * Display a helpful localized notice when a cart/checkout falls back to store base currency
	 * because one or more cart items have not been given a manual price in the current language.
	 *
	 * @return void
	 */
	public function maybe_render_fallback_currency_notice(): void {
		if ( $this->fallback_notice_printed || ! $this->should_apply_frontend_context() ) {
			return;
		}
		$resolved = $this->resolve_cart_currency_state();
		if ( empty( $resolved['fallback_base'] ) || ! function_exists( 'wc_print_notice' ) ) {
			return;
		}
		$base = $this->get_base_currency();
		$lang = strtolower( substr( $this->router->get_current_locale(), 0, 2 ) );
		$msg  = 'id' === $lang
			? sprintf( 'Checkout menggunakan mata uang dasar toko (%s) karena ada produk di keranjang yang belum memiliki harga khusus untuk bahasa ini.', $base )
			: sprintf( 'Checkout uses the store base currency (%s) because one or more items in your cart do not have a dedicated price set for this language.', $base );

		$this->fallback_notice_printed = true;
		wc_print_notice( esc_html( $msg ), 'notice' );
	}

	/**
	 * Lock order currency persistently onto WC_Order at Classic and Store API checkout (HPOS-compatible).
	 *
	 * @param mixed $order WC_Order instance.
	 * @param mixed $data  Optional checkout data.
	 * @return void
	 */
	public function sync_checkout_order_currency( mixed $order, mixed $data = null ): void {
		if ( ! is_object( $order ) || ! method_exists( $order, 'set_currency' ) ) {
			return;
		}
		if ( ! $this->should_apply_frontend_context() ) {
			return;
		}
		$resolved = $this->resolve_cart_currency_state();
		if ( '' !== $resolved['currency'] ) {
			$order->set_currency( $resolved['currency'] );
		}
	}

	/**
	 * Filter available checkout payment gateways based on the active checkout/order-pay currency allowlist.
	 *
	 * Never hides gateways inside WP Admin Payment Settings. If a currency has an empty allowlist,
	 * all enabled gateways remain available cleanly.
	 *
	 * @param mixed $gateways Enabled WC_Payment_Gateway array keyed by gateway ID.
	 * @return mixed
	 */
	public function filter_available_payment_gateways( mixed $gateways ): mixed {
		if ( ! is_array( $gateways ) || empty( $gateways ) || ! $this->is_safe_frontend_pricing_request() ) {
			return $gateways;
		}
		if ( function_exists( 'is_admin' ) && is_admin() && ! ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) {
			return $gateways;
		}

		$gateway_map = (array) $this->settings->get( 'wc_currency_gateways', array() );
		if ( empty( $gateway_map ) ) {
			return $gateways;
		}

		$order_pay_currency = $this->resolve_order_pay_endpoint_currency();
		if ( '' !== $order_pay_currency ) {
			$active_currency = $order_pay_currency;
		} else {
			$resolved        = $this->resolve_cart_currency_state();
			$active_currency = $resolved['currency'];
		}

		$allowed = isset( $gateway_map[ $active_currency ] ) && is_array( $gateway_map[ $active_currency ] )
			? array_values( array_filter( array_map( 'sanitize_key', $gateway_map[ $active_currency ] ) ) )
			: array();

		if ( empty( $allowed ) ) {
			return $gateways;
		}

		foreach ( array_keys( $gateways ) as $gateway_id ) {
			$clean_id = sanitize_key( (string) $gateway_id );
			if ( ! in_array( $clean_id, $allowed, true ) ) {
				unset( $gateways[ $gateway_id ] );
			}
		}

		return $gateways;
	}

	/**
	 * Safeguard WooCommerce Blocks Store API `/wc/store/v1/products` responses so products without
	 * manual localized pricing expose accurate base-currency `prices` metadata and minor units
	 * (preventing `$50,000.00` base-amount/target-currency mismatch in Blocks Product Grids).
	 *
	 * @param mixed $response WP_REST_Response or WP_HTTP_Response.
	 * @param mixed $server   WP_REST_Server instance.
	 * @param mixed $request  WP_REST_Request instance.
	 * @return mixed
	 */
	public function filter_store_api_product_prices( mixed $response, mixed $server, mixed $request ): mixed {
		unset( $server );
		if (
			! ( $response instanceof \WP_REST_Response ) ||
			! ( $request instanceof \WP_REST_Request ) ||
			! $this->should_apply_frontend_context()
		) {
			return $response;
		}

		$route = (string) $request->get_route();
		if ( 1 !== preg_match( '#^/wc/store/(?:v[0-9]+/)?products(?:/[0-9]+)?$#i', $route ) ) {
			return $response;
		}

		$base_currency = $this->get_base_currency();
		$mapped        = $this->get_effective_target_currency_or_base();
		if ( $mapped === $base_currency ) {
			return $response;
		}

		$data = $response->get_data();
		if ( ! is_array( $data ) ) {
			return $response;
		}

		$locale = $this->router->get_current_locale();
		if ( isset( $data['id'], $data['prices'] ) ) {
			$data = $this->normalize_store_api_product_item( $data, $locale, $base_currency );
			$response->set_data( $data );
			return $response;
		}

		$changed = false;
		foreach ( $data as $idx => $item ) {
			if ( is_array( $item ) && isset( $item['id'], $item['prices'] ) ) {
				$updated = $this->normalize_store_api_product_item( $item, $locale, $base_currency );
				if ( $updated !== $item ) {
					$data[ $idx ] = $updated;
					$changed      = true;
				}
			}
		}

		if ( $changed ) {
			$response->set_data( $data );
		}

		return $response;
	}

	/**
	 * Rewrite one Store API product payload's `prices` object to store base currency when unpriced in `$locale`.
	 *
	 * @param array<string, mixed> $item          Store API product payload.
	 * @param string               $locale        Active target locale.
	 * @param string               $base_currency Store base ISO currency code.
	 * @return array<string, mixed>
	 */
	private function normalize_store_api_product_item( array $item, string $locale, string $base_currency ): array {
		$product_id = absint( $item['id'] ?? 0 );
		if ( $product_id <= 0 || ! function_exists( 'wc_get_product' ) ) {
			return $item;
		}
		$product = wc_get_product( $product_id );
		if ( ! is_object( $product ) || $this->does_product_display_in_target_currency( $product, $locale ) ) {
			return $item;
		}

		$prices_arr = is_object( $item['prices'] ) ? get_object_vars( $item['prices'] ) : ( is_array( $item['prices'] ) ? $item['prices'] : null );
		if ( null === $prices_arr ) {
			return $item;
		}

		$spec     = $this->get_currency_format_spec( $base_currency );
		$decimals = (int) $spec['decimals'];
		$symbol   = $this->read_currency_symbol( $base_currency );
		$scale    = (int) pow( 10, $decimals );
		$to_minor = static function ( mixed $amount ) use ( $scale ): string {
			if ( '' === (string) ( $amount ?? '' ) || ! is_numeric( $amount ) ) {
				return '';
			}
			return (string) (int) round( (float) $amount * $scale );
		};

		$this->currency_override_stack[] = $base_currency;
		$this->in_price_lookup           = true;
		try {
			$tax_mode = function_exists( 'get_option' ) ? (string) get_option( 'woocommerce_tax_display_shop', 'excl' ) : 'excl';
			$calc_fn  = 'incl' === $tax_mode && function_exists( 'wc_get_price_including_tax' )
				? 'wc_get_price_including_tax'
				: ( function_exists( 'wc_get_price_excluding_tax' ) ? 'wc_get_price_excluding_tax' : null );

			if ( method_exists( $product, 'is_type' ) && $product->is_type( 'variable' ) && method_exists( $product, 'get_variation_prices' ) ) {
				$vprices  = (array) $product->get_variation_prices( true );
				$active_v = ! empty( $vprices['price'] ) ? min( $vprices['price'] ) : '';
				$reg_v    = ! empty( $vprices['regular_price'] ) ? min( $vprices['regular_price'] ) : '';
				$sale_v   = ! empty( $vprices['sale_price'] ) ? min( $vprices['sale_price'] ) : '';
				$prices_arr['price']         = $to_minor( $active_v );
				$prices_arr['regular_price'] = $to_minor( $reg_v );
				$prices_arr['sale_price']    = $to_minor( $sale_v );
				if ( ! empty( $vprices['price'] ) && min( $vprices['price'] ) !== max( $vprices['price'] ) ) {
					$prices_arr['price_range'] = (object) array(
						'min_amount' => $to_minor( min( $vprices['price'] ) ),
						'max_amount' => $to_minor( max( $vprices['price'] ) ),
					);
				} else {
					$prices_arr['price_range'] = null;
				}
			} elseif ( method_exists( $product, 'get_price' ) ) {
				$raw_active = $product->get_price( 'edit' );
				$raw_reg    = method_exists( $product, 'get_regular_price' ) ? $product->get_regular_price( 'edit' ) : $raw_active;
				$raw_sale   = method_exists( $product, 'is_on_sale' ) && $product->is_on_sale() && method_exists( $product, 'get_sale_price' )
					? $product->get_sale_price( 'edit' )
					: '';
				$prices_arr['price']         = $to_minor( null !== $calc_fn && '' !== (string) $raw_active ? $calc_fn( $product, array( 'price' => $raw_active ) ) : $raw_active );
				$prices_arr['regular_price'] = $to_minor( null !== $calc_fn && '' !== (string) $raw_reg ? $calc_fn( $product, array( 'price' => $raw_reg ) ) : $raw_reg );
				$prices_arr['sale_price']    = $to_minor( null !== $calc_fn && '' !== (string) $raw_sale ? $calc_fn( $product, array( 'price' => $raw_sale ) ) : $raw_sale );
			}
		} finally {
			$this->in_price_lookup = false;
			array_pop( $this->currency_override_stack );
		}

		$fmt    = (string) $spec['price_format'];
		$prefix = '';
		$suffix = '';
		if ( '%1$s%2$s' === $fmt ) {
			$prefix = $symbol;
		} elseif ( '%1$s&nbsp;%2$s' === $fmt ) {
			$prefix = $symbol . ' ';
		} elseif ( '%2$s%1$s' === $fmt ) {
			$suffix = $symbol;
		} elseif ( '%2$s&nbsp;%1$s' === $fmt ) {
			$suffix = ' ' . $symbol;
		} else {
			$prefix = $symbol;
		}

		$prices_arr['currency_code']               = $base_currency;
		$prices_arr['currency_symbol']             = $symbol;
		$prices_arr['currency_minor_unit']         = $decimals;
		$prices_arr['currency_decimal_separator']  = (string) $spec['decimal_separator'];
		$prices_arr['currency_thousand_separator'] = (string) $spec['thousand_separator'];
		$prices_arr['currency_prefix']             = $prefix;
		$prices_arr['currency_suffix']             = $suffix;

		$item['prices'] = is_object( $item['prices'] ) ? (object) $prices_arr : $prices_arr;
		return $item;
	}

	/**
	 * Determine whether this request is a safe frontend WooCommerce storefront/cart/checkout/AJAX/Store-API
	 * request (enabled settings, never cron, CLI, `?wc-api=` webhooks, REST `wc/v*`/`multibasa/v1`, or admin).
	 *
	 * @return bool
	 */
	public function is_safe_frontend_pricing_request(): bool {
		if ( ! $this->settings->get( 'enable_woocommerce', true ) || ! $this->settings->get( 'enable_wc_locale_pricing', true ) ) {
			return false;
		}
		if ( ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return false;
		}

		// Protect ?wc-api= payment gateway webhooks and REST management/MultiBasa endpoints.
		if ( isset( $_GET['wc-api'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Webhook presence guard only.
			return false;
		}
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( '' !== $request_uri && ( 1 === preg_match( '#/(?:wc/v[0-9]+|wc-analytics|multibasa/v1)/#', $request_uri ) ) ) {
			return false;
		}

		if ( function_exists( 'is_admin' ) && is_admin() ) {
			if ( ! ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) {
				return false;
			}
			$ajax_action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Allowlist/denylist AJAX action classification only.
			if ( '' !== $ajax_action && in_array( $ajax_action, self::BLOCKED_ADMIN_AJAX_ACTIONS, true ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Determine whether localized secondary-language WooCommerce pricing & currency rules should run on this request.
	 *
	 * @return bool
	 */
	public function should_apply_frontend_context(): bool {
		if ( ! $this->is_safe_frontend_pricing_request() ) {
			return false;
		}

		if ( ! $this->router->is_secondary_language() ) {
			return false;
		}

		$mapped = $this->get_mapped_currency_for_locale( $this->router->get_current_locale() );
		return '' !== $mapped;
	}

	/**
	 * Read store base currency safely from option storage without triggering `woocommerce_currency` filter recursion.
	 *
	 * @return string
	 */
	public function get_base_currency(): string {
		$this->reading_base_currency = true;
		try {
			$raw  = function_exists( 'get_option' ) ? (string) get_option( 'woocommerce_currency', 'USD' ) : 'USD';
			$code = $this->sanitize_currency_code( $raw );
			return '' !== $code ? $code : 'USD';
		} finally {
			$this->reading_base_currency = false;
		}
	}

	/**
	 * Return mapped uppercase 3-letter currency code for `$locale`, or `''` if unmapped.
	 *
	 * @param string $locale Target locale identifier.
	 * @return string
	 */
	public function get_mapped_currency_for_locale( string $locale ): string {
		$clean = $this->clean_locale( $locale );
		if ( '' === $clean ) {
			return '';
		}
		$map = (array) $this->settings->get( 'wc_locale_currencies', array() );
		if ( empty( $map[ $clean ] ) || ! is_string( $map[ $clean ] ) ) {
			return '';
		}
		return $this->sanitize_currency_code( $map[ $clean ] );
	}

	/**
	 * Resolve unified Cart & Checkout currency state safely:
	 * uses target currency when every cart item has a manual localized price (or cart is empty),
	 * and falls back cleanly to store base currency whenever any cart item lacks a manual localized price.
	 *
	 * @return array{currency: string, fallback_base: bool}
	 */
	public function resolve_cart_currency_state(): array {
		if ( null !== $this->cart_resolution_cache ) {
			return $this->cart_resolution_cache;
		}

		$locale        = $this->router->get_current_locale();
		$base_currency = $this->get_base_currency();
		if ( ! $this->should_apply_frontend_context() ) {
			$this->cart_resolution_cache = array(
				'currency'      => $base_currency,
				'fallback_base' => false,
			);
			return $this->cart_resolution_cache;
		}

		$mapped = $this->get_effective_target_currency_or_base();
		if ( $mapped === $base_currency ) {
			$this->cart_resolution_cache = array(
				'currency'      => $base_currency,
				'fallback_base' => false,
			);
			return $this->cart_resolution_cache;
		}

		if ( $this->resolving_cart_currency || ! function_exists( 'WC' ) || ! is_object( WC() ) || ! isset( WC()->cart ) || ! is_object( WC()->cart ) || ! method_exists( WC()->cart, 'get_cart_contents' ) ) {
			return array(
				'currency'      => $mapped,
				'fallback_base' => false,
			);
		}

		$this->resolving_cart_currency = true;
		try {
			$contents = (array) WC()->cart->get_cart_contents();
			if ( empty( $contents ) ) {
				$this->cart_resolution_cache = array(
					'currency'      => $mapped,
					'fallback_base' => false,
				);
				return $this->cart_resolution_cache;
			}

			foreach ( $contents as $cart_item ) {
				if ( ! is_array( $cart_item ) ) {
					continue;
				}
				$item_product = null;
				if ( isset( $cart_item['data'] ) && is_object( $cart_item['data'] ) ) {
					$item_product = $cart_item['data'];
				} elseif ( function_exists( 'wc_get_product' ) ) {
					$var_id       = (int) ( $cart_item['variation_id'] ?? 0 );
					$prod_id      = (int) ( $cart_item['product_id'] ?? 0 );
					$lookup_id    = $var_id > 0 ? $var_id : $prod_id;
					$item_product = $lookup_id > 0 ? wc_get_product( $lookup_id ) : null;
				}

				if ( ! is_object( $item_product ) ) {
					continue;
				}

				$entry = $this->get_manual_locale_entry( $item_product, $locale );
				if ( ! $entry['has_price'] ) {
					$this->cart_resolution_cache = array(
						'currency'      => $base_currency,
						'fallback_base' => true,
					);
					return $this->cart_resolution_cache;
				}
			}

			$this->cart_resolution_cache = array(
				'currency'      => $mapped,
				'fallback_base' => false,
			);
			return $this->cart_resolution_cache;
		} finally {
			$this->resolving_cart_currency = false;
		}
	}

	/**
	 * Merge validated regular & sale inputs for configured target locales without erasing unsubmitted keys.
	 *
	 * @param array<string, array{regular_price: string, sale_price: string}> $existing    Existing product meta map.
	 * @param array<string, string>                                            $raw_regular Submitted regular prices by locale.
	 * @param array<string, string>                                            $raw_sale    Submitted sale prices by locale.
	 * @return array<string, array{regular_price: string, sale_price: string}>
	 */
	private function merge_submitted_price_map( array $existing, array $raw_regular, array $raw_sale ): array {
		$rows = $this->get_configured_target_currency_rows();
		$out  = $existing;

		foreach ( $rows as $row ) {
			$locale   = $row['locale'];
			$currency = $row['currency'];
			if ( ! array_key_exists( $locale, $raw_regular ) && ! array_key_exists( $locale, $raw_sale ) ) {
				continue;
			}
			$reg  = $this->parse_manual_price( (string) ( $raw_regular[ $locale ] ?? '' ), $currency );
			$sale = $this->parse_manual_price( (string) ( $raw_sale[ $locale ] ?? '' ), $currency );

			if ( '' === $reg ) {
				unset( $out[ $locale ] );
				continue;
			}
			if ( '' !== $sale && (float) $sale >= (float) $reg ) {
				$sale = '';
			}
			$out[ $locale ] = array(
				'regular_price' => $reg,
				'sale_price'    => $sale,
			);
		}

		return $out;
	}

	private function resolve_filtered_product_prop( mixed $price, mixed $product, string $prop_key ): mixed {
		if ( $this->in_price_lookup || ! is_object( $product ) || ! $this->should_apply_frontend_context() ) {
			return $price;
		}
		if ( ! $this->rendering_explicit_currency && $this->in_cart_price_context() ) {
			$cart_res = $this->resolve_cart_currency_state();
			if ( ! empty( $cart_res['fallback_base'] ) ) {
				return $price;
			}
		}

		$locale = $this->router->get_current_locale();
		$entry  = $this->get_manual_locale_entry( $product, $locale );
		if ( ! $entry['has_price'] ) {
			return $price;
		}

		return $entry[ $prop_key ];
	}

	private function resolve_variation_range_prop( mixed $price, mixed $variation, mixed $parent, string $prop_key ): mixed {
		if ( $this->in_price_lookup || ! is_object( $variation ) || ! is_object( $parent ) || ! $this->should_apply_frontend_context() ) {
			return $price;
		}
		if ( ! $this->rendering_explicit_currency && $this->in_cart_price_context() ) {
			$cart_res = $this->resolve_cart_currency_state();
			if ( ! empty( $cart_res['fallback_base'] ) ) {
				return $price;
			}
		}
		$locale = $this->router->get_current_locale();
		if ( 'all' !== $this->get_variable_manual_state( $parent, $locale ) ) {
			return $price;
		}
		$entry = $this->get_manual_locale_entry( $variation, $locale );
		if ( ! $entry['has_price'] ) {
			return $price;
		}
		return $entry[ $prop_key ];
	}

	private function does_product_display_in_target_currency( object $product, string $locale ): bool {
		if ( method_exists( $product, 'is_type' ) && $product->is_type( 'variable' ) ) {
			return 'all' === $this->get_variable_manual_state( $product, $locale );
		}
		$entry = $this->get_manual_locale_entry( $product, $locale );
		return $entry['has_price'];
	}

	private function get_variable_manual_state( object $product, string $locale ): string {
		$pid = method_exists( $product, 'get_id' ) ? (int) $product->get_id() : 0;
		$key = $pid . '|' . $locale;
		if ( isset( $this->variation_state_cache[ $key ] ) ) {
			return $this->variation_state_cache[ $key ];
		}
		if ( ! method_exists( $product, 'get_visible_children' ) || ! function_exists( 'wc_get_product' ) ) {
			$this->variation_state_cache[ $key ] = 'none';
			return 'none';
		}

		$children = (array) $product->get_visible_children();
		$total    = count( $children );
		if ( 0 === $total ) {
			$this->variation_state_cache[ $key ] = 'none';
			return 'none';
		}

		$priced = 0;
		foreach ( $children as $var_id ) {
			$var = wc_get_product( (int) $var_id );
			if ( is_object( $var ) ) {
				$entry = $this->get_manual_locale_entry( $var, $locale );
				if ( $entry['has_price'] ) {
					++$priced;
				}
			}
		}

		if ( $priced === $total ) {
			$state = 'all';
		} elseif ( 0 === $priced ) {
			$state = 'none';
		} else {
			$state = 'partial';
		}

		$this->variation_state_cache[ $key ] = $state;
		return $state;
	}

	private function render_product_price_html_in_currency( object $product, string $currency ): string {
		$base_currency = $this->get_base_currency();
		$use_base      = ( $currency === $base_currency );

		$prev_explicit                   = $this->rendering_explicit_currency;
		$this->currency_override_stack[] = $currency;
		if ( $use_base ) {
			$this->in_price_lookup = true;
		} else {
			$this->rendering_explicit_currency = true;
		}
		try {
			if ( method_exists( $product, 'is_type' ) && $product->is_type( 'variable' ) && function_exists( 'wc_format_price_range' ) && function_exists( 'wc_price' ) ) {
				$min     = method_exists( $product, 'get_variation_price' ) ? $product->get_variation_price( 'min', true ) : '';
				$max     = method_exists( $product, 'get_variation_price' ) ? $product->get_variation_price( 'max', true ) : '';
				$min_reg = method_exists( $product, 'get_variation_regular_price' ) ? $product->get_variation_regular_price( 'min', true ) : '';
				$max_reg = method_exists( $product, 'get_variation_regular_price' ) ? $product->get_variation_regular_price( 'max', true ) : '';
				if ( '' === (string) $min && '' === (string) $max ) {
					return '';
				}
				$suffix = method_exists( $product, 'get_price_suffix' ) ? (string) $product->get_price_suffix() : '';
				if ( $min !== $max ) {
					return wc_format_price_range( $min, $max ) . $suffix;
				}
				if ( $min_reg === $max_reg && '' !== (string) $min_reg && (float) $min < (float) $min_reg && function_exists( 'wc_format_sale_price' ) ) {
					return wc_format_sale_price(
						wc_price( $min_reg, array( 'currency' => $currency ) ),
						wc_price( $min, array( 'currency' => $currency ) )
					) . $suffix;
				}
				return wc_price( $min, array( 'currency' => $currency ) ) . $suffix;
			}

			if ( ! method_exists( $product, 'get_price' ) || ! function_exists( 'wc_price' ) ) {
				return '';
			}
			$active = $use_base ? $product->get_price( 'edit' ) : $product->get_price();
			if ( '' === (string) $active ) {
				return '';
			}
			$regular = $use_base ? $product->get_regular_price( 'edit' ) : $product->get_regular_price();
			$sale    = $use_base ? $product->get_sale_price( 'edit' ) : $product->get_sale_price();
			$suffix  = method_exists( $product, 'get_price_suffix' ) ? (string) $product->get_price_suffix() : '';

			$disp_active = function_exists( 'wc_get_price_to_display' ) ? wc_get_price_to_display( $product, array( 'price' => $active ) ) : $active;
			if ( '' !== (string) $sale && (float) $regular > (float) $sale && $this->is_sale_schedule_active( $product ) && function_exists( 'wc_format_sale_price' ) ) {
				$disp_reg = function_exists( 'wc_get_price_to_display' ) ? wc_get_price_to_display( $product, array( 'price' => $regular ) ) : $regular;
				return wc_format_sale_price(
					wc_price( $disp_reg, array( 'currency' => $currency ) ),
					wc_price( $disp_active, array( 'currency' => $currency ) )
				) . $suffix;
			}
			return wc_price( $disp_active, array( 'currency' => $currency ) ) . $suffix;
		} finally {
			if ( $use_base ) {
				$this->in_price_lookup = false;
			}
			$this->rendering_explicit_currency = $prev_explicit;
			array_pop( $this->currency_override_stack );
		}
	}

	private function resolve_current_context_currency(): string {
		if ( ! empty( $this->currency_override_stack ) ) {
			return (string) end( $this->currency_override_stack );
		}
		$order_pay = $this->resolve_order_pay_endpoint_currency();
		if ( '' !== $order_pay ) {
			return $order_pay;
		}
		if ( $this->in_cart_price_context() ) {
			$cart_res = $this->resolve_cart_currency_state();
			return $cart_res['currency'];
		}
		return $this->get_effective_target_currency_or_base();
	}

	private function get_effective_target_currency_or_base(): string {
		$mapped = $this->get_mapped_currency_for_locale( $this->router->get_current_locale() );
		return '' !== $mapped ? $mapped : $this->get_base_currency();
	}

	private function in_cart_price_context(): bool {
		if ( $this->in_cart_totals_calc ) {
			return true;
		}
		if ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
			return true;
		}
		if ( function_exists( 'did_action' ) && did_action( 'woocommerce_before_mini_cart' ) > did_action( 'woocommerce_after_mini_cart' ) ) {
			return true;
		}
		$wc_ajax = isset( $_GET['wc-ajax'] ) ? sanitize_key( wp_unslash( $_GET['wc-ajax'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Frontend WC AJAX endpoint identification only.
		if ( in_array( $wc_ajax, array( 'get_refreshed_fragments', 'update_order_review', 'checkout', 'apply_coupon', 'remove_coupon', 'update_shipping_method', 'add_to_cart' ), true ) ) {
			return true;
		}
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( '' !== $request_uri && 1 === preg_match( '#/wc/store/(?:v[0-9]+/)?(?:cart|checkout)(?:/|$|\?)#i', $request_uri ) ) {
			return true;
		}
		return false;
	}

	private function resolve_order_pay_endpoint_currency(): string {
		if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-pay' ) ) {
			return '';
		}
		global $wp;
		$order_id = ( is_object( $wp ) && isset( $wp->query_vars['order-pay'] ) ) ? abs( (int) $wp->query_vars['order-pay'] ) : 0;
		if ( $order_id <= 0 || ! function_exists( 'wc_get_order' ) ) {
			return '';
		}
		$order = wc_get_order( $order_id );
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_currency' ) ) {
			return '';
		}
		return $this->sanitize_currency_code( (string) $order->get_currency() );
	}

	private function is_sale_schedule_active( object $product ): bool {
		$now = time();
		if ( method_exists( $product, 'get_date_on_sale_from' ) ) {
			$from = $product->get_date_on_sale_from( 'edit' );
			if ( is_object( $from ) && method_exists( $from, 'getTimestamp' ) && (int) $from->getTimestamp() > $now ) {
				return false;
			}
		}
		if ( method_exists( $product, 'get_date_on_sale_to' ) ) {
			$to = $product->get_date_on_sale_to( 'edit' );
			if ( is_object( $to ) && method_exists( $to, 'getTimestamp' ) && (int) $to->getTimestamp() < $now ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * @return array<int, array{locale: string, label: string, currency: string, symbol: string}>
	 */
	private function get_configured_target_currency_rows(): array {
		$source_locale = (string) $this->settings->get( 'source_locale', 'id_ID' );
		$targets       = (array) $this->settings->get( 'target_locales', array() );
		$catalog       = Settings::locale_catalog();
		$is_id         = 'id' === $this->settings->resolve_admin_language();
		$out           = array();

		foreach ( $targets as $loc ) {
			$clean = $this->clean_locale( (string) $loc );
			if ( '' === $clean || $clean === $source_locale ) {
				continue;
			}
			$currency = $this->get_mapped_currency_for_locale( $clean );
			if ( '' === $currency ) {
				continue;
			}
			$meta  = $catalog[ $clean ] ?? array();
			$label = $is_id
				? (string) ( $meta['name_id'] ?? $meta['name'] ?? $clean )
				: (string) ( $meta['name'] ?? $clean );

			$out[] = array(
				'locale'   => $clean,
				'label'    => $label,
				'currency' => $currency,
				'symbol'   => $this->read_currency_symbol( $currency ),
			);
		}

		return $out;
	}

	/**
	 * @return array<int, string>
	 */
	private function get_unmapped_target_locales(): array {
		$source_locale = (string) $this->settings->get( 'source_locale', 'id_ID' );
		$targets       = (array) $this->settings->get( 'target_locales', array() );
		$out           = array();
		foreach ( $targets as $loc ) {
			$clean = $this->clean_locale( (string) $loc );
			if ( '' !== $clean && $clean !== $source_locale && '' === $this->get_mapped_currency_for_locale( $clean ) ) {
				$out[] = $clean;
			}
		}
		return $out;
	}

	private function read_currency_symbol( string $currency ): string {
		$this->reading_base_currency = true;
		try {
			if ( function_exists( 'get_woocommerce_currency_symbol' ) ) {
				return html_entity_decode( (string) get_woocommerce_currency_symbol( $currency ), ENT_QUOTES, 'UTF-8' );
			}
			return $currency;
		} finally {
			$this->reading_base_currency = false;
		}
	}

	private function resolve_price_format_pattern( string $pos ): string {
		return match ( $pos ) {
			'right'       => '%2$s%1$s',
			'left_space'  => '%1$s&nbsp;%2$s',
			'right_space' => '%2$s&nbsp;%1$s',
			default       => '%1$s%2$s',
		};
	}

	private function sanitize_currency_code( string $raw ): string {
		$code = strtoupper( trim( $raw ) );
		return 1 === preg_match( '/^[A-Z]{3}$/', $code ) ? $code : '';
	}

	private function clean_locale( string $locale ): string {
		$clean = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( $locale ) );
		return is_string( $clean ) ? substr( $clean, 0, 24 ) : '';
	}
}
