<?php
/**
 * Bundled compatibility profile: Blocksy.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'blocksy',
	'label' => 'Blocksy',
	'type' => 'theme',
	'tested_version' => '2.1.64',
	'detect' => array(
		'theme' => array( 'blocksy' ),
	),
	'regions' => array(
		'header' => array( '#header', '.ct-header' ),
		'footer' => array( '#footer', '.ct-footer', '.ct-footer-copyright' ),
	),
	'sub_regions' => array(
		'#offcanvas' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Menu off-canvas',
				'en' => 'Off-canvas menu',
			),
		),
		'#search-modal' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Modal pencarian',
				'en' => 'Search modal',
			),
		),
	),
	'toggles' => array(
		array(
			'key' => 'mobile_menu',
			'label' => array(
				'id' => 'Buka menu mobile (Blocksy)',
				'en' => 'Open mobile menu (Blocksy)',
			),
			'viewport' => 'mobile',
			'open' => '.ct-header-trigger',
			'container' => '#offcanvas',
		),
	),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
