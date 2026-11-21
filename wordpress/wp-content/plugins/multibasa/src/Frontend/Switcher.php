<?php
/**
 * Frontend Language Switcher (Gutenberg Dynamic Block, Shortcode, Menu Item & Floating Pill).
 *
 * Renders SEO-crawlable `<a href="..." hreflang="...">` links with bundled local SVG flags,
 * zero jQuery dependency (< 1.5 KB vanilla JS), and RTL-native CSS Logical Properties.
 *
 * @package MultiBasa\Frontend
 */

declare(strict_types=1);

namespace MultiBasa\Frontend;

use MultiBasa\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Switcher {

	private Settings $settings;
	private Router $router;
	private bool $assets_enqueued = false;

	public function __construct( Settings $settings, Router $router ) {
		$this->settings = $settings;
		$this->router   = $router;
	}

	/**
	 * Register shortcode, Gutenberg dynamic block, and optional floating pill.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_shortcode( 'mlbs_switcher', array( $this, 'shortcode_callback' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'wp_footer', array( $this, 'render_floating_if_enabled' ) );
	}

	/**
	 * Register server-rendered Gutenberg block `multibasa/language-switcher`.
	 *
	 * @return void
	 */
	public function register_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		if ( defined( 'MLBS_DIR' ) && file_exists( MLBS_DIR . 'assets/build/blocks/switcher/block.json' ) ) {
			register_block_type( MLBS_DIR . 'assets/build/blocks/switcher' );
			return;
		}

		register_block_type(
			'multibasa/language-switcher',
			array(
				'api_version'     => 3,
				'title'           => __( 'MultiBasa Language Switcher', 'multibasa' ),
				'category'        => 'widgets',
				'icon'            => 'translation',
				'attributes'      => array(
					'style'      => array(
						'type'    => 'string',
						'default' => 'dropdown',
					),
					'showFlags'  => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'showNative' => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'render_callback' => function ( array $attrs ): string {
					return $this->render(
						array(
							'style'       => (string) ( $attrs['style'] ?? 'dropdown' ),
							'show_flags'  => ! isset( $attrs['showFlags'] ) || (bool) $attrs['showFlags'],
							'show_native' => ! isset( $attrs['showNative'] ) || (bool) $attrs['showNative'],
						)
					);
				},
			)
		);
	}

	/**
	 * Shortcode `[mlbs_switcher style="dropdown|inline|flags" show_flags="1" show_native="1"]`.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string Escaped HTML.
	 */
	public function shortcode_callback( array|string $atts = array() ): string {
		$atts = is_array( $atts ) ? $atts : array();
		return $this->render(
			array(
				'style'       => (string) ( $atts['style'] ?? $this->settings->get( 'switcher_style', 'dropdown' ) ),
				'show_flags'  => isset( $atts['show_flags'] ) ? filter_var( $atts['show_flags'], FILTER_VALIDATE_BOOLEAN ) : (bool) $this->settings->get( 'switcher_show_flags', true ),
				'show_native' => isset( $atts['show_native'] ) ? filter_var( $atts['show_native'], FILTER_VALIDATE_BOOLEAN ) : (bool) $this->settings->get( 'switcher_show_native', true ),
			)
		);
	}

	/**
	 * Render floating language switcher pill in wp_footer when enabled.
	 *
	 * @return void
	 */
	public function render_floating_if_enabled(): void {
		if ( ! $this->settings->get( 'switcher_floating', false ) ) {
			return;
		}
		$pos   = (string) $this->settings->get( 'switcher_floating_pos', 'bottom-end' );
		$class = 'bottom-start' === $pos ? 'mlbs-floating is-start' : 'mlbs-floating';

		$html = $this->render(
			array(
				'style'       => 'dropdown',
				'show_flags'  => (bool) $this->settings->get( 'switcher_show_flags', true ),
				'show_native' => (bool) $this->settings->get( 'switcher_show_native', true ),
				'extra_class' => $class,
			)
		);

		if ( '' !== $html ) {
			// Output is fully escaped inside render().
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Render switcher HTML markup (100% escaped, SEO-crawlable `<a hreflang="...">` links).
	 *
	 * @param array<string, mixed> $args Display options.
	 * @return string
	 */
	public function render( array $args = array() ): string {
		$items = $this->router->get_language_urls( isset( $args['current_url'] ) ? (string) $args['current_url'] : null );
		if ( count( $items ) < 2 ) {
			return '';
		}

		$this->enqueue_assets();

		$style       = in_array( (string) ( $args['style'] ?? 'dropdown' ), array( 'dropdown', 'inline', 'flags' ), true )
			? (string) ( $args['style'] ?? 'dropdown' )
			: 'dropdown';
		$show_flags  = ! isset( $args['show_flags'] ) || (bool) $args['show_flags'];
		$show_native = ! isset( $args['show_native'] ) || (bool) $args['show_native'];
		$extra_class = isset( $args['extra_class'] ) ? ' ' . esc_attr( (string) $args['extra_class'] ) : '';

		if ( 'inline' === $style || 'flags' === $style ) {
			$li = '';
			foreach ( $items as $item ) {
				$active_cls = $item['active'] ? ' is-active' : '';
				$label      = 'flags' === $style ? '' : ( $show_native ? $item['native'] : strtoupper( $item['code'] ) );
				$flag_html  = ( $show_flags || 'flags' === $style ) ? $this->flag_img( $item['flag'] ) : '';
				$aria_cur   = $item['active'] ? ' aria-current="page"' : '';

				$li .= sprintf(
					'<li><a class="mlbs-switcher-link%s" href="%s" hreflang="%s" lang="%s"%s title="%s">%s%s</a></li>',
					$active_cls,
					esc_url( $item['url'] ),
					esc_attr( $item['hreflang'] ),
					esc_attr( $item['hreflang'] ),
					$aria_cur,
					esc_attr( $item['native'] ),
					$flag_html,
					'' !== $label ? '<span>' . esc_html( $label ) . '</span>' : ''
				);
			}

			return sprintf(
				'<nav class="mlbs-switcher%s" aria-label="%s"><ul class="mlbs-switcher-inline">%s</ul></nav>',
				$extra_class,
				esc_attr( __( 'Language Switcher', 'multibasa' ) ),
				$li
			);
		}

		// Default: Craftsman Dropdown style.
		$current = $items[0];
		foreach ( $items as $item ) {
			if ( $item['active'] ) {
				$current = $item;
				break;
			}
		}

		$cur_label = $show_native ? $current['native'] : strtoupper( $current['code'] );
		$cur_flag  = $show_flags ? $this->flag_img( $current['flag'] ) : '';
		$chevron   = '<svg class="mlbs-chevron" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M4 6L8 10L12 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

		$menu_li = '';
		foreach ( $items as $item ) {
			$active_cls = $item['active'] ? ' is-active' : '';
			$label      = $show_native ? $item['native'] : strtoupper( $item['code'] );
			$flag_html  = $show_flags ? $this->flag_img( $item['flag'] ) : '';
			$aria_cur   = $item['active'] ? ' aria-current="page"' : '';

			$menu_li .= sprintf(
				'<li><a class="mlbs-switcher-link%s" href="%s" hreflang="%s" lang="%s"%s>%s<span>%s</span></a></li>',
				$active_cls,
				esc_url( $item['url'] ),
				esc_attr( $item['hreflang'] ),
				esc_attr( $item['hreflang'] ),
				$aria_cur,
				$flag_html,
				esc_html( $label )
			);
		}

		return sprintf(
			'<nav class="mlbs-switcher%s" aria-label="%s"><button type="button" class="mlbs-switcher-btn" aria-expanded="false">%s<span>%s</span>%s</button><ul class="mlbs-switcher-menu">%s</ul></nav>',
			$extra_class,
			esc_attr( __( 'Language Switcher', 'multibasa' ) ),
			$cur_flag,
			esc_html( $cur_label ),
			$chevron,
			$menu_li
		);
	}

	/**
	 * Enqueue zero-jQuery switcher CSS & JS strictly when switcher renders.
	 */
	private function enqueue_assets(): void {
		if ( $this->assets_enqueued || ! function_exists( 'wp_enqueue_style' ) || ! defined( 'MLBS_URL' ) ) {
			return;
		}
		$this->assets_enqueued = true;
		$ver                   = defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.0.0';

		wp_enqueue_style( 'mlbs-switcher', MLBS_URL . 'assets/frontend/switcher.css', array(), $ver );
		wp_enqueue_script( 'mlbs-switcher', MLBS_URL . 'assets/frontend/switcher.js', array(), $ver, true );
	}

	/**
	 * Render bundled local SVG flag `<img>` tag (zero external CDN requests).
	 */
	private function flag_img( string $flag_code ): string {
		$safe = preg_replace( '/[^a-z]/', '', strtolower( $flag_code ) ) ?? 'id';
		if ( '' === $safe ) {
			$safe = 'id';
		}
		$base = defined( 'MLBS_URL' ) ? MLBS_URL : '';
		return sprintf(
			'<img class="mlbs-flag" src="%s" alt="" width="18" height="12" aria-hidden="true" loading="lazy" />',
			esc_url( $base . 'assets/flags/' . $safe . '.svg' )
		);
	}
}
