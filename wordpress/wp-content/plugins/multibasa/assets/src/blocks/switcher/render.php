<?php
/**
 * Server-side render template for `multibasa/language-switcher` block.
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @package MultiBasa\Frontend
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\MultiBasa\Core\Plugin' ) ) {
	return;
}

$mlbs_html = \MultiBasa\Core\Plugin::instance()->switcher()->render(
	array(
		'style'       => (string) ( $attributes['style'] ?? 'dropdown' ),
		'show_flags'  => ! isset( $attributes['showFlags'] ) || (bool) $attributes['showFlags'],
		'show_native' => ! isset( $attributes['showNative'] ) || (bool) $attributes['showNative'],
		'source'      => 'block',
	)
);

if ( '' !== $mlbs_html ) {
	$mlbs_wrapper_html = '<div ' . get_block_wrapper_attributes() . '>' . $mlbs_html . '</div>';
	echo wp_kses(
		$mlbs_wrapper_html,
		array_merge(
			\MultiBasa\Frontend\Switcher::allowed_switcher_html(),
			array(
				'div' => array(
					'id'    => true,
					'class' => true,
					'style' => true,
					'align' => true,
				),
			)
		)
	);
}
