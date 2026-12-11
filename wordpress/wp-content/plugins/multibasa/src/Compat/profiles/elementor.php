<?php
/**
 * Bundled compatibility profile: Elementor.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'elementor',
	'label' => 'Elementor',
	'type' => 'plugin',
	'tested_version' => '4.4.3',
	'detect' => array(
		'constant' => array( 'ELEMENTOR_VERSION' ),
	),
	'regions' => array(
		'header' => array( '[data-elementor-type="header"]' ),
		'footer' => array( '[data-elementor-type="footer"]' ),
	),
	'sub_regions' => array(
		'.elementor-nav-menu--dropdown' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Menu Elementor',
				'en' => 'Elementor menu',
			),
		),
		'.elementor-popup-modal' => array(
			'region' => 'content',
			'label' => array(
				'id' => 'Popup Elementor',
				'en' => 'Elementor popup',
			),
		),
	),
	'toggles' => array(
		array(
			'key' => 'elementor_menu',
			'label' => array(
				'id' => 'Buka menu Elementor',
				'en' => 'Open Elementor menu',
			),
			'viewport' => 'mobile',
			'open' => '.elementor-menu-toggle',
			'container' => '.elementor-nav-menu--dropdown',
		),
	),
	'exclude' => array( '.elementor-counter-number', '.elementor-countdown-digits' ),
	'clones' => array( '.swiper-slide-duplicate' ),
	'attributes' => array( 'data-elementor-lightbox-title', 'data-elementor-lightbox-description' ),
);
