<?php
/**
 * Bundled compatibility profile: Slider Clones (Swiper/Slick/Owl).
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'generic-sliders',
	'label' => 'Slider Clones (Swiper/Slick/Owl)',
	'type' => 'generic',
	'tested_version' => '1.0',
	'detect' => array(
		'always' => true,
	),
	'regions' => array(
		'header' => array(),
		'footer' => array(),
	),
	'sub_regions' => array(),
	'toggles' => array(),
	'exclude' => array(),
	'clones' => array( '.swiper-slide-duplicate', '.slick-cloned', '.owl-item.cloned' ),
	'attributes' => array(),
);
