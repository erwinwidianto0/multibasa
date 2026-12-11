<?php
/**
 * Bundled compatibility profile: CookieYes.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'id' => 'cookieyes',
	'label' => 'CookieYes',
	'type' => 'plugin',
	'tested_version' => '3.6.0',
	'detect' => array(
		'constant' => array( 'CLI_ADMIN_OPTIONS_NAME' ),
	),
	'regions' => array(
		'header' => array(),
		'footer' => array(),
	),
	'sub_regions' => array(
		'.cky-consent-container' => array(
			'region' => 'footer',
			'label' => array(
				'id' => 'Banner CookieYes',
				'en' => 'CookieYes banner',
			),
		),
		'.cky-modal' => array(
			'region' => 'content',
			'label' => array(
				'id' => 'Modal CookieYes',
				'en' => 'CookieYes modal',
			),
		),
	),
	'toggles' => array(),
	'exclude' => array(),
	'clones' => array(),
	'attributes' => array(),
);
