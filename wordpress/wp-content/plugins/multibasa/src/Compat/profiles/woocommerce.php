<?php
/**
 * Bundled compatibility profile: WooCommerce.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'woocommerce',
	'label' => 'WooCommerce',
	'type' => 'plugin',
	'tested_version' => '11.3.1',
	'detect' => array(
		'class' => array( 'WooCommerce' ),
		'constant' => array( 'WC_VERSION' ),
	),
	'regions' => array(
		'header' => array(),
		'footer' => array(),
	),
	'sub_regions' => array(
		'.woocommerce-notices-wrapper' => array(
			'region' => 'content',
			'label' => array(
				'id' => 'Notifikasi WooCommerce',
				'en' => 'WooCommerce notices',
			),
		),
		'.wc-block-mini-cart__drawer' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Keranjang mini',
				'en' => 'Mini cart',
			),
		),
	),
	'toggles' => array(
		array(
			'key' => 'mini_cart',
			'label' => array(
				'id' => 'Buka keranjang mini',
				'en' => 'Open mini cart',
			),
			'viewport' => '',
			'open' => '.wc-block-mini-cart__button',
			'container' => '.wc-block-mini-cart__drawer',
		),
	),
	'exclude' => array( '.woocommerce-Price-amount', '.wc-block-components-formatted-money-amount' ),
	'clones' => array(),
	'attributes' => array(),
);
