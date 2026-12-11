<?php
/**
 * Bundled compatibility profile: Kadence.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'kadence',
	'label' => 'Kadence',
	'type' => 'theme',
	'tested_version' => '1.6.0.2',
	'detect' => array(
		'theme' => array( 'kadence' ),
	),
	'regions' => array(
		'header' => array( '#masthead', '.site-header' ),
		'footer' => array( '#colophon', '.site-footer', '.site-info' ),
	),
	'sub_regions' => array(
		'#mobile-drawer' => array(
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
				'id' => 'Buka menu mobile (Kadence)',
				'en' => 'Open mobile menu (Kadence)',
			),
			'viewport' => 'mobile',
			'open' => '.menu-toggle-open',
			'container' => '#mobile-drawer',
		),
	),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
