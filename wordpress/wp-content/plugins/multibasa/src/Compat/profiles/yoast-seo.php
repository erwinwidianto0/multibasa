<?php
/**
 * Bundled compatibility profile: Yoast SEO.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'yoast-seo',
	'label' => 'Yoast SEO',
	'type' => 'plugin',
	'tested_version' => '29.0',
	'detect' => array(
		'constant' => array( 'WPSEO_VERSION' ),
	),
	'regions' => array(
		'header' => array(),
		'footer' => array(),
	),
	'sub_regions' => array(
		'.yoast-breadcrumb' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Breadcrumb Yoast',
				'en' => 'Yoast breadcrumbs',
			),
		),
	),
	'toggles' => array(),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
