<?php
/**
 * Bundled compatibility profile: Astra.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'astra',
	'label' => 'Astra',
	'type' => 'theme',
	'tested_version' => '4.14.3',
	'detect' => array(
		'theme' => array( 'astra' ),
	),
	'regions' => array(
		'header' => array( '#masthead', '.ast-mobile-header-wrap' ),
		'footer' => array( '#colophon', '.ast-footer-copyright' ),
	),
	'sub_regions' => array(
		'.ast-mobile-popup-drawer' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Menu mobile',
				'en' => 'Mobile menu',
			),
		),
		'.ast-mobile-header-content' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Menu mobile',
				'en' => 'Mobile menu',
			),
		),
	),
	'toggles' => array(
		array(
			'key' => 'mobile_menu',
			'label' => array(
				'id' => 'Buka menu mobile (Astra)',
				'en' => 'Open mobile menu (Astra)',
			),
			'viewport' => 'mobile',
			'open' => '.main-header-menu-toggle',
			'container' => '.ast-mobile-popup-drawer, .ast-mobile-header-content',
		),
	),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
