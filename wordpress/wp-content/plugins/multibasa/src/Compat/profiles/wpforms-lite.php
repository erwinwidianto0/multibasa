<?php
/**
 * Bundled compatibility profile: WPForms.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'wpforms-lite',
	'label' => 'WPForms',
	'type' => 'plugin',
	'tested_version' => '2.0.5.3',
	'detect' => array(
		'constant' => array( 'WPFORMS_VERSION' ),
	),
	'regions' => array(
		'header' => array(),
		'footer' => array(),
	),
	'sub_regions' => array(
		'.wpforms-container' => array(
			'region' => 'content',
			'label' => array(
				'id' => 'WPForms',
				'en' => 'WPForms',
			),
		),
		'.wpforms-confirmation-container' => array(
			'region' => 'content',
			'label' => array(
				'id' => 'Konfirmasi WPForms',
				'en' => 'WPForms confirmation',
			),
		),
	),
	'toggles' => array(),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
