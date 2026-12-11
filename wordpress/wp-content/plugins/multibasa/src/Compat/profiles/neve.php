<?php
/**
 * Bundled compatibility profile: Neve.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'neve',
	'label' => 'Neve',
	'type' => 'theme',
	'tested_version' => '4.2.20',
	'detect' => array(
		'theme' => array( 'neve' ),
	),
	'regions' => array(
		'header' => array( '.header', '.site-header' ),
		'footer' => array( '#site-footer', '.site-footer' ),
	),
	'sub_regions' => array(
		'#header-menu-sidebar' => array(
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
				'id' => 'Buka menu mobile (Neve)',
				'en' => 'Open mobile menu (Neve)',
			),
			'viewport' => 'mobile',
			'open' => '.navbar-toggle',
			'container' => '#header-menu-sidebar',
		),
	),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
