<?php
/**
 * Bundled compatibility profile: Hello Elementor.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'hello-elementor',
	'label' => 'Hello Elementor',
	'type' => 'theme',
	'tested_version' => '3.5.2',
	'detect' => array(
		'theme' => array( 'hello-elementor' ),
	),
	'regions' => array(
		'header' => array( '#site-header', '.site-header' ),
		'footer' => array( '#site-footer', '.site-footer' ),
	),
	'sub_regions' => array(
		'.site-navigation-dropdown' => array(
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
				'id' => 'Buka menu mobile (Hello)',
				'en' => 'Open mobile menu (Hello)',
			),
			'viewport' => 'mobile',
			'open' => '.site-navigation-toggle',
			'container' => '.site-navigation-dropdown',
		),
	),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
