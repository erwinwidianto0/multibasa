<?php
/**
 * Bundled compatibility profile: Contact Form 7.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'contact-form-7',
	'label' => 'Contact Form 7',
	'type' => 'plugin',
	'tested_version' => '6.2.6',
	'detect' => array(
		'constant' => array( 'WPCF7_PLUGIN' ),
	),
	'regions' => array(
		'header' => array(),
		'footer' => array(),
	),
	'sub_regions' => array(
		'.wpcf7-form' => array(
			'region' => 'content',
			'label' => array(
				'id' => 'Contact Form 7',
				'en' => 'Contact Form 7',
			),
		),
		'.wpcf7-response-output' => array(
			'region' => 'content',
			'label' => array(
				'id' => 'Pesan formulir',
				'en' => 'Form response',
			),
		),
	),
	'toggles' => array(),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
