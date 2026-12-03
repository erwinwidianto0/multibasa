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
	// Output is fully escaped inside Switcher::render().
	echo '<div ' . get_block_wrapper_attributes() . '>' . $mlbs_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
