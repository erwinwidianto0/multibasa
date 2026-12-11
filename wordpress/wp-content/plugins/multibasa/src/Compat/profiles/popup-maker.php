<?php
/**
 * Bundled compatibility profile: Popup Maker.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'popup-maker',
	'label' => 'Popup Maker',
	'type' => 'plugin',
	'tested_version' => '1.25.0',
	'detect' => array(
		'class' => array( 'Popup_Maker' ),
		'function' => array( 'pum_init' ),
	),
	'regions' => array(
		'header' => array(),
		'footer' => array(),
	),
	'sub_regions' => array(
		'.pum-container' => array(
			'region' => 'content',
			'label' => array(
				'id' => 'Popup Maker',
				'en' => 'Popup Maker',
			),
		),
	),
	'toggles' => array(),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
