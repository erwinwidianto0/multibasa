<?php
/**
 * Bundled compatibility profile: Smart Slider 3.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'smart-slider-3',
	'label' => 'Smart Slider 3',
	'type' => 'plugin',
	'tested_version' => '3.5.1.43',
	'detect' => array(
		'constant' => array( 'NEXTEND_SMARTSLIDER_3' ),
	),
	'regions' => array(
		'header' => array(),
		'footer' => array(),
	),
	'sub_regions' => array(
		'.n2-ss-slider' => array(
			'region' => 'content',
			'label' => array(
				'id' => 'Smart Slider 3',
				'en' => 'Smart Slider 3',
			),
		),
	),
	'toggles' => array(),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
