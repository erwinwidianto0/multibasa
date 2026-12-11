<?php
/**
 * Bundled compatibility profile: Fluent Forms.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'fluentform',
	'label' => 'Fluent Forms',
	'type' => 'plugin',
	'tested_version' => '6.2.18',
	'detect' => array(
		'constant' => array( 'FLUENTFORM_VERSION' ),
	),
	'regions' => array(
		'header' => array(),
		'footer' => array(),
	),
	'sub_regions' => array(
		'.fluentform' => array(
			'region' => 'content',
			'label' => array(
				'id' => 'Fluent Forms',
				'en' => 'Fluent Forms',
			),
		),
		'.ff-message-success' => array(
			'region' => 'content',
			'label' => array(
				'id' => 'Konfirmasi Fluent Forms',
				'en' => 'Fluent Forms confirmation',
			),
		),
	),
	'toggles' => array(),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
