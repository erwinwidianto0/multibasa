<?php
/**
 * Bundled compatibility profile: Rank Math SEO.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'rank-math',
	'label' => 'Rank Math SEO',
	'type' => 'plugin',
	'tested_version' => '1.0.284',
	'detect' => array(
		'constant' => array( 'RANK_MATH_VERSION' ),
	),
	'regions' => array(
		'header' => array(),
		'footer' => array(),
	),
	'sub_regions' => array(
		'.rank-math-breadcrumb' => array(
			'region' => 'header',
			'label' => array(
				'id' => 'Breadcrumb Rank Math',
				'en' => 'Rank Math breadcrumbs',
			),
		),
	),
	'toggles' => array(),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
