<?php
/**
 * Bundled compatibility profile: GeneratePress.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'generatepress',
	'label' => 'GeneratePress',
	'type' => 'theme',
	'tested_version' => '3.6.1',
	'detect' => array(
		'theme' => array( 'generatepress' ),
	),
	'regions' => array(
		'header' => array( '#masthead', '.site-header', '.main-navigation' ),
		'footer' => array( '.site-footer', '.site-info' ),
	),
	'sub_regions' => array(
		'.main-navigation' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Navigasi utama',
				'en' => 'Primary navigation',
			),
		),
	),
	'toggles' => array(
		array(
			'key' => 'mobile_menu',
			'label' => array(
				'id' => 'Buka menu mobile (GeneratePress)',
				'en' => 'Open mobile menu (GeneratePress)',
			),
			'viewport' => 'mobile',
			'open' => '.menu-toggle',
			'container' => '.main-navigation .main-nav',
		),
	),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
