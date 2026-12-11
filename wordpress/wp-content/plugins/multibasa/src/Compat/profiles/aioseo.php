<?php
/**
 * Bundled compatibility profile: All in One SEO.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'aioseo',
	'label' => 'All in One SEO',
	'type' => 'plugin',
	'tested_version' => '5.0.6.2',
	'detect' => array(
		'constant' => array( 'AIOSEO_VERSION' ),
	),
	'regions' => array(
		'header' => array(),
		'footer' => array(),
	),
	'sub_regions' => array(
		'.aioseo-breadcrumbs' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Breadcrumb AIOSEO',
				'en' => 'AIOSEO breadcrumbs',
			),
		),
	),
	'toggles' => array(),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
