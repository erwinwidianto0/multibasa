<?php
/**
 * Bundled compatibility profile: WordPress Block Themes (TT5/TT4/TT3).
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'core-block-themes',
	'label' => 'WordPress Block Themes (TT5/TT4/TT3)',
	'type' => 'theme',
	'tested_version' => '1.5',
	'detect' => array(
		'theme' => array( 'twentytwentyfive', 'twentytwentyfour', 'twentytwentythree' ),
	),
	'regions' => array(
		'header' => array( 'header.wp-block-template-part' ),
		'footer' => array( 'footer.wp-block-template-part' ),
	),
	'sub_regions' => array(
		'.wp-block-navigation__responsive-container' => array(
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
				'id' => 'Buka menu mobile',
				'en' => 'Open mobile menu',
			),
			'viewport' => 'mobile',
			'open' => '.wp-block-navigation__responsive-container-open',
			'container' => '.wp-block-navigation__responsive-container',
		),
	),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
