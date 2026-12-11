<?php
/**
 * Bundled compatibility profile: OceanWP.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'oceanwp',
	'label' => 'OceanWP',
	'type' => 'theme',
	'tested_version' => '4.2.9',
	'detect' => array(
		'theme' => array( 'oceanwp' ),
	),
	'regions' => array(
		'header' => array( '#site-header', '#site-navigation' ),
		'footer' => array( '#footer', '#footer-bottom' ),
	),
	'sub_regions' => array(
		'#mobile-dropdown' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Menu mobile',
				'en' => 'Mobile menu',
			),
		),
		'#sidr' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Menu mobile',
				'en' => 'Mobile menu',
			),
		),
		'#mobile-fullscreen' => array(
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
				'id' => 'Buka menu mobile (OceanWP)',
				'en' => 'Open mobile menu (OceanWP)',
			),
			'viewport' => 'mobile',
			'open' => '.mobile-menu',
			'container' => '#mobile-dropdown, #sidr, #mobile-fullscreen',
		),
	),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
