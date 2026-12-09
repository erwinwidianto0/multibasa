<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ tests for MultiBasa\Integrations\WooCommercePricing.
 *
 * Covers settings sanitization, cross-locale decimal parsing, currency formatting specs,
 * HPOS product/variation meta CRUD, sale schedule handling, payment gateway allowlisting,
 * `?wc-api=` webhook safety, and nonce/capability enforcement.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\Router;
use MultiBasa\Integrations\WooCommercePricing;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WooCommerce' ) ) {
	/**
	 * Lightweight marker stub when WooCommerce plugin itself is not loaded in CLI unit mode.
	 */
	class WooCommerce {
	}
}

final class WooCommercePricingTest {

	public function test_settings_sanitize_wc_locale_currencies_and_gateways(): void {
		$settings = new Settings();
		$clean    = $settings->sanitize(
			array(
				'source_locale'            => 'id_ID',
				'target_locales'           => array( 'en_US', 'ja' ),
				'enable_woocommerce'       => true,
				'enable_wc_locale_pricing' => true,
				'wc_locale_currencies'     => array(
					'id_ID'   => 'USD', // Source locale must never be overwritten.
					'en_US'   => 'usd',
					'ja'      => 'JPY',
					'invalid' => 'EUR',
					'fr_FR'   => '12$', // Invalid ISO code rejected.
				),
				'wc_currency_gateways'     => array(
					'usd'     => array( 'Stripe!', 'paypal', 'paypal', '' ),
					'idr'     => array( 'midtrans_snap', 'bacs' ),
					'badcode' => array( 'cod' ),
					'eur'     => array(), // Empty list omitted.
				),
			)
		);

		if ( empty( $clean['enable_wc_locale_pricing'] ) ) {
			throw new \RuntimeException( 'enable_wc_locale_pricing must persist as enabled.' );
		}
		if ( array( 'en_US' => 'USD', 'ja' => 'JPY' ) !== $clean['wc_locale_currencies'] ) {
			throw new \RuntimeException( 'Invalid wc_locale_currencies sanitization: ' . json_encode( $clean['wc_locale_currencies'] ) );
		}
		if ( array( 'USD' => array( 'stripe', 'paypal' ), 'IDR' => array( 'midtrans_snap', 'bacs' ) ) !== $clean['wc_currency_gateways'] ) {
			throw new \RuntimeException( 'Invalid wc_currency_gateways sanitization: ' . json_encode( $clean['wc_currency_gateways'] ) );
		}
	}

	public function test_parse_manual_price_and_currency_format_specs(): void {
		$backup = $GLOBALS['mlbs_test_options'] ?? array();
		try {
			$GLOBALS['mlbs_test_options']['woocommerce_currency']          = 'IDR';
			$GLOBALS['mlbs_test_options']['woocommerce_price_num_decimals'] = 0;
			$GLOBALS['mlbs_test_options']['woocommerce_price_thousand_sep'] = '.';
			$GLOBALS['mlbs_test_options']['woocommerce_price_decimal_sep']  = ',';
			$GLOBALS['mlbs_test_options']['woocommerce_currency_pos']       = 'left_space';

			$settings = new Settings();
			$router   = new Router( $settings, new TranslationRepo() );
			$pricing  = new WooCommercePricing( $settings, $router );

			$cases = array(
				array( '10.000', 'IDR', '10000' ),
				array( '10,000', 'IDR', '10000' ),
				array( '1.500.000', 'IDR', '1500000' ),
				array( '2', 'USD', '2' ),
				array( '2.50', 'USD', '2.5' ),
				array( '2,50', 'USD', '2.5' ),
				array( '1,234.50', 'USD', '1234.5' ),
				array( '1.234,50', 'EUR', '1234.5' ),
				array( '-500', 'USD', '' ),
				array( '<script>100</script>', 'USD', '' ),
				array( '', 'USD', '' ),
			);
			foreach ( $cases as list( $raw, $curr, $expected ) ) {
				$actual = $pricing->parse_manual_price( $raw, $curr );
				if ( $expected !== $actual ) {
					throw new \RuntimeException( "parse_manual_price('{$raw}', '{$curr}') expected '{$expected}', got '{$actual}'." );
				}
			}

			$idr_spec = $pricing->get_currency_format_spec( 'IDR' );
			$usd_spec = $pricing->get_currency_format_spec( 'USD' );
			$kwd_spec = $pricing->get_currency_format_spec( 'KWD' );

			if ( 0 !== $idr_spec['decimals'] || '.' !== $idr_spec['thousand_separator'] ) {
				throw new \RuntimeException( 'IDR spec mismatch: ' . json_encode( $idr_spec ) );
			}
			if ( 2 !== $usd_spec['decimals'] || '.' !== $usd_spec['decimal_separator'] || ',' !== $usd_spec['thousand_separator'] ) {
				throw new \RuntimeException( 'USD spec mismatch: ' . json_encode( $usd_spec ) );
			}
			if ( 3 !== $kwd_spec['decimals'] ) {
				throw new \RuntimeException( 'KWD spec must use 3 decimals.' );
			}
		} finally {
			$GLOBALS['mlbs_test_options'] = $backup;
		}
	}

	public function test_product_meta_and_sale_schedule_resolution(): void {
		$backup = $GLOBALS['mlbs_test_options'] ?? array();
		try {
			$GLOBALS['mlbs_test_options'] = array(
				'woocommerce_currency' => 'IDR',
				'mlbs_settings'        => array(
					'source_locale'            => 'id_ID',
					'target_locales'           => array( 'en_US' ),
					'enable_woocommerce'       => true,
					'enable_wc_locale_pricing' => true,
					'wc_locale_currencies'     => array( 'en_US' => 'USD' ),
				),
			);

			$settings = new Settings();
			$pricing  = new WooCommercePricing( $settings, new Router( $settings, new TranslationRepo() ) );

			$product = $this->make_mock_product( 101, '10000' );
			$pricing->write_product_prices_map(
				$product,
				array(
					'en_US' => array(
						'regular_price' => '2',
						'sale_price'    => '1.5',
					),
				)
			);

			$entry = $pricing->get_manual_locale_entry( $product, 'en_US' );
			if ( ! $entry['has_price'] || '2' !== $entry['regular_price'] || '1.5' !== $entry['sale_price'] || '1.5' !== $entry['active_price'] ) {
				throw new \RuntimeException( 'Unexpected active manual sale entry: ' . json_encode( $entry ) );
			}

			// Future sale schedule must keep regular_price active until sale start timestamp.
			$future_product = $this->make_mock_product( 102, '10000', time() + 3600 );
			$pricing->write_product_prices_map(
				$future_product,
				array(
					'en_US' => array(
						'regular_price' => '2',
						'sale_price'    => '1.5',
					),
				)
			);
			$future_entry = $pricing->get_manual_locale_entry( $future_product, 'en_US' );
			if ( '2' !== $future_entry['active_price'] || '' !== $future_entry['sale_price'] ) {
				throw new \RuntimeException( 'Future scheduled sale price should not activate early: ' . json_encode( $future_entry ) );
			}

			// Deleting all manual entries removes `_mlbs_wc_prices` cleanly.
			$pricing->write_product_prices_map( $product, array() );
			if ( $pricing->get_manual_locale_entry( $product, 'en_US' )['has_price'] ) {
				throw new \RuntimeException( 'Expected empty meta after deleting manual price map.' );
			}

			// Explicit 0 giveaway price MUST count as set (`has_price = true`), never treated as blank.
			$free_product = $this->make_mock_product( 103, '10000' );
			$pricing->write_product_prices_map(
				$free_product,
				array(
					'en_US' => array(
						'regular_price' => '0',
						'sale_price'    => '',
					),
				)
			);
			$zero_entry = $pricing->get_manual_locale_entry( $free_product, 'en_US' );
			if ( ! $zero_entry['has_price'] || '0' !== $zero_entry['active_price'] ) {
				throw new \RuntimeException( 'Explicit 0 price must remain set: ' . json_encode( $zero_entry ) );
			}
		} finally {
			$GLOBALS['mlbs_test_options'] = $backup;
		}
	}

	public function test_frontend_currency_price_override_gateway_filter_and_webhook_bypass(): void {
		$backup_opts   = $GLOBALS['mlbs_test_options'] ?? array();
		$backup_get    = $_GET;
		$backup_server = $_SERVER;

		try {
			$GLOBALS['mlbs_test_options'] = array(
				'woocommerce_currency'           => 'IDR',
				'woocommerce_price_num_decimals' => 0,
				'woocommerce_price_thousand_sep' => '.',
				'woocommerce_price_decimal_sep'  => ',',
				'woocommerce_currency_pos'       => 'left_space',
				'mlbs_settings'                  => array(
					'source_locale'            => 'id_ID',
					'target_locales'           => array( 'en_US', 'ja' ),
					'enable_woocommerce'       => true,
					'enable_wc_locale_pricing' => true,
					'wc_locale_currencies'     => array(
						'en_US' => 'USD',
					),
					'wc_currency_gateways'     => array(
						'USD' => array( 'stripe', 'paypal' ),
						'IDR' => array( 'midtrans' ),
					),
				),
			);

			$settings = new Settings();
			$router   = new Router( $settings, new TranslationRepo() );
			// Simulate secondary language `/en/` active on frontend.
			$this->set_router_locale( $router, 'en_US', true );

			$pricing = new WooCommercePricing( $settings, $router );

			$_GET['wc-api']            = null;
			unset( $_GET['wc-api'] );
			$_SERVER['REQUEST_URI']    = '/en/product/kopi/';

			if ( 'USD' !== $pricing->filter_woocommerce_currency( 'IDR' ) ) {
				throw new \RuntimeException( 'Expected USD on /en/ secondary locale.' );
			}

			$priced = $this->make_mock_product( 201, '10000' );
			$pricing->write_product_prices_map(
				$priced,
				array(
					'en_US' => array(
						'regular_price' => '2',
						'sale_price'    => '',
					),
				)
			);
			$unpriced = $this->make_mock_product( 202, '50000' );

			if ( '2' !== $pricing->filter_product_price( '10000', $priced ) ) {
				throw new \RuntimeException( 'Manually priced product must return 2 on en_US.' );
			}
			if ( '50000' !== $pricing->filter_product_price( '50000', $unpriced ) ) {
				throw new \RuntimeException( 'Unpriced product must preserve base store price 50000.' );
			}

			// Viewing an IDR order inside `/en/` must format explicit IDR decimals (0) accurately.
			$idr_args = $pricing->filter_explicit_order_currency_args( array( 'currency' => 'IDR', 'decimals' => 2 ) );
			if ( 0 !== $idr_args['decimals'] || '.' !== $idr_args['thousand_separator'] ) {
				throw new \RuntimeException( 'Explicit IDR order formatting inside /en/ failed.' );
			}

			// Payment gateway filtering keeps only USD allowlist (`stripe`, `paypal`).
			$gateways = $pricing->filter_available_payment_gateways(
				array(
					'midtrans' => (object) array( 'id' => 'midtrans' ),
					'stripe'   => (object) array( 'id' => 'stripe' ),
					'paypal'   => (object) array( 'id' => 'paypal' ),
				)
			);
			if ( array( 'stripe', 'paypal' ) !== array_keys( $gateways ) ) {
				throw new \RuntimeException( 'USD checkout must keep only stripe and paypal: ' . json_encode( array_keys( $gateways ) ) );
			}

			// ?wc-api= payment gateway webhook MUST bypass secondary currency override!
			$_GET['wc-api'] = 'wc_gateway_midtrans';
			if ( $pricing->should_apply_frontend_context() || 'IDR' !== $pricing->filter_woocommerce_currency( 'IDR' ) ) {
				throw new \RuntimeException( '?wc-api= payment webhook must never switch currency away from IDR.' );
			}

			// Explicit USD order in default/admin context still uses 2 decimals via filter_explicit_order_currency_args.
			unset( $_GET['wc-api'] );
			$this->set_router_locale( $router, 'id_ID', false );
			$admin_usd = $pricing->filter_explicit_order_currency_args( array( 'currency' => 'USD', 'decimals' => 0 ) );
			if ( 2 !== $admin_usd['decimals'] || '.' !== $admin_usd['decimal_separator'] ) {
				throw new \RuntimeException( 'Explicit USD order email/admin display must format with 2 decimals.' );
			}
		} finally {
			$GLOBALS['mlbs_test_options'] = $backup_opts;
			$_GET                         = $backup_get;
			$_SERVER                      = $backup_server;
		}
	}

	public function test_woo_pricing_security_and_guideline_invariants(): void {
		$file = ABSPATH . 'src/Integrations/WooCommercePricing.php';
		$code = file_get_contents( $file );
		if ( false === $code ) {
			throw new \RuntimeException( 'Unable to read WooCommercePricing.php.' );
		}

		if ( ! str_contains( $code, "current_user_can( 'edit_post'" ) || ! str_contains( $code, 'wp_verify_nonce(' ) ) {
			throw new \RuntimeException( 'Product pricing persistence must verify explicit edit_post capability and nonces.' );
		}
		if ( preg_match( '/\b(wp_remote_get|wp_remote_post|wp_safe_remote_get|curl_exec|file_get_contents\s*\(\s*[\'"]http)/i', $code ) ) {
			throw new \RuntimeException( 'WooCommercePricing MUST NOT contact any external exchange-rate HTTP API.' );
		}
		if ( preg_match( '/\$wpdb->|postmeta/i', $code ) ) {
			throw new \RuntimeException( 'WooCommercePricing must use HPOS-compatible CRUD meta methods, not raw postmeta queries.' );
		}
	}

	private function set_router_locale( Router $router, string $locale, bool $is_secondary ): void {
		$ref = new \ReflectionClass( $router );
		foreach ( array(
			'current_locale' => $locale,
			'is_secondary'   => $is_secondary,
		) as $prop => $val ) {
			$p = $ref->getProperty( $prop );
			$p->setAccessible( true );
			$p->setValue( $router, $val );
		}
	}

	private function make_mock_product( int $id, string $base_price, ?int $sale_from_ts = null ): object {
		return new class( $id, $base_price, $sale_from_ts ) {
			private int $id;
			private string $base_price;
			private ?int $sale_from_ts;
			/** @var array<string, mixed> */
			private array $meta = array();

			public function __construct( int $id, string $base_price, ?int $sale_from_ts ) {
				$this->id           = $id;
				$this->base_price   = $base_price;
				$this->sale_from_ts = $sale_from_ts;
			}

			public function get_id(): int {
				return $this->id;
			}

			public function get_meta( string $key, bool $single = true, string $context = 'view' ): mixed {
				unset( $single, $context );
				return $this->meta[ $key ] ?? '';
			}

			public function update_meta_data( string $key, mixed $val ): void {
				$this->meta[ $key ] = $val;
			}

			public function delete_meta_data( string $key ): void {
				unset( $this->meta[ $key ] );
			}

			public function get_price( string $context = 'view' ): string {
				unset( $context );
				return $this->base_price;
			}

			public function get_regular_price( string $context = 'view' ): string {
				unset( $context );
				return $this->base_price;
			}

			public function get_sale_price( string $context = 'view' ): string {
				unset( $context );
				return '';
			}

			public function get_date_on_sale_from( string $context = 'view' ): ?object {
				unset( $context );
				if ( null === $this->sale_from_ts ) {
					return null;
				}
				$ts = $this->sale_from_ts;
				return new class( $ts ) {
					private int $ts;
					public function __construct( int $ts ) {
						$this->ts = $ts;
					}
					public function getTimestamp(): int {
						return $this->ts;
					}
				};
			}

			public function get_date_on_sale_to( string $context = 'view' ): ?object {
				unset( $context );
				return null;
			}
		};
	}
}
