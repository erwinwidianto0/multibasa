<?php
/**
 * Frontend Output Filter applying cached translations cleanly on secondary languages.
 *
 * Adds zero overhead on the default language (hooks are registered ONLY when
 * Router::is_secondary_language() is true).
 *
 * @package MultiBasa\Frontend
 */

declare(strict_types=1);

namespace MultiBasa\Frontend;

use MultiBasa\Compat\CompatRegistry;
use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class OutputFilter {

	/**
	 * Built-in safe translatable HTML attributes always enabled alongside configured extras.
	 *
	 * @var array<int, string>
	 */
	public const BASE_TRANSLATABLE_ATTRIBUTES = array(
		'alt',
		'title',
		'placeholder',
		'aria-label',
		'data-placeholder',
	);

	private Router $router;
	private TranslationRepo $translations;
	private ?CompatRegistry $compat;
	private bool $filtering                    = false;
	private bool $redirect_detected            = false;
	private bool $core_enhancement_buffer_used = false;
	private bool $component_fallback_hooked    = false;
	private bool $applying_visual_buffer       = false;

	/** @var array<int, string> */
	private array $active_excluded_selectors = array();

	/** @var array<int, string> */
	private array $active_translatable_attributes = array();

	/**
	 * Active per-page visual string overrides (`source_text => translated_text`) for the current request.
	 *
	 * @var array<string, string>
	 */
	private array $active_visual_map = array();

	public function __construct( Router $router, TranslationRepo $translations, ?CompatRegistry $compat = null ) {
		$this->router       = $router;
		$this->translations = $translations;
		$this->compat       = $compat;
	}

	/**
	 * Register frontend content filters strictly on secondary-language requests.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		$is_frontend_ajax = function_exists( 'wp_doing_ajax' ) && wp_doing_ajax();
		if ( ! $this->router->is_secondary_language() || ( is_admin() && ! $is_frontend_ajax ) ) {
			return;
		}

		add_filter( 'the_title', array( $this, 'filter_post_title' ), 20, 2 );
		add_filter( 'single_post_title', array( $this, 'filter_single_post_title' ), 20, 2 );
		add_filter( 'document_title_parts', array( $this, 'filter_document_title_parts' ), 20, 1 );
		add_filter( 'the_content', array( $this, 'filter_post_content' ), 5 );
		add_filter( 'the_content', array( $this, 'rewrite_internal_links_in_html' ), 99 );
		add_filter( 'get_the_excerpt', array( $this, 'filter_post_excerpt' ), 20, 2 );
		add_filter( 'wp_nav_menu_objects', array( $this, 'filter_nav_menu_objects' ), 20, 1 );
		add_filter( 'render_block_core/navigation-link', array( $this, 'filter_navigation_link_block' ), 20, 2 );
		add_filter( 'render_block_core/navigation-submenu', array( $this, 'filter_navigation_link_block' ), 20, 2 );
		add_filter( 'render_block', array( $this, 'filter_block_internal_links' ), 25, 2 );
		add_filter( 'get_term', array( $this, 'filter_term' ), 20, 1 );
		add_filter( 'single_term_title', array( $this, 'filter_single_term_title' ), 20, 1 );
		add_filter( 'single_cat_title', array( $this, 'filter_single_term_title' ), 20, 1 );
		add_filter( 'single_tag_title', array( $this, 'filter_single_term_title' ), 20, 1 );
		add_filter( 'term_description', array( $this, 'filter_term_description' ), 20, 2 );
		add_filter( 'post_type_archive_title', array( $this, 'filter_post_type_archive_title' ), 20, 2 );
		add_filter( 'get_the_archive_title', array( $this, 'filter_archive_title' ), 20, 1 );
		add_filter( 'get_the_archive_description', array( $this, 'filter_archive_description' ), 20, 1 );
		add_filter( 'comment_text', array( $this, 'filter_comment_text' ), 20, 2 );
		add_filter( 'get_comment_text', array( $this, 'filter_comment_text' ), 20, 2 );
		add_filter( 'get_the_author_description', array( $this, 'filter_author_description' ), 20, 2 );
		add_filter( 'get_user_metadata', array( $this, 'filter_user_bio_meta' ), 20, 4 );
		add_filter( 'option_blogname', array( $this, 'filter_blogname' ), 20, 1 );
		add_filter( 'option_blogdescription', array( $this, 'filter_blogdescription' ), 20, 1 );
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'filter_image_alt' ), 20, 2 );
		add_filter( 'widget_title', array( $this, 'filter_widget_title' ), 20, 1 );
		add_filter( 'widget_text', array( $this, 'filter_widget_content' ), 20, 1 );
		add_filter( 'widget_text', array( $this, 'rewrite_internal_links_in_html' ), 99 );
		add_filter( 'widget_custom_html_content', array( $this, 'filter_widget_content' ), 20, 1 );
		add_filter( 'widget_custom_html_content', array( $this, 'rewrite_internal_links_in_html' ), 99 );
		add_filter( 'widget_block_content', array( $this, 'filter_widget_content' ), 20, 1 );
		add_filter( 'widget_block_content', array( $this, 'rewrite_internal_links_in_html' ), 99 );
		add_filter( 'get_block_templates', array( $this, 'filter_block_templates' ), 20, 1 );
		add_filter( 'get_block_template', array( $this, 'filter_block_template' ), 20, 1 );
		add_filter( 'render_block_core/block', array( $this, 'filter_reusable_block_output' ), 20, 2 );
		add_filter( 'get_post_metadata', array( $this, 'filter_custom_post_meta' ), 20, 4 );
		add_filter( 'wp_redirect', array( $this, 'on_wp_redirect' ), 1, 1 );
		add_action( 'template_redirect', array( $this, 'maybe_start_visual_string_buffer' ), 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_dynamic_dom_script' ), 99 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WooCommerce AJAX fragments filter.
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'filter_wc_ajax_fragments' ), 99, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WooCommerce checkout fragments filter.
		add_filter( 'woocommerce_update_order_review_fragments', array( $this, 'filter_wc_ajax_fragments' ), 99, 1 );
	}

	public function filter_post_title( mixed $title, mixed $post_id = 0 ): string {
		$title_str = (string) ( $title ?? '' );
		$id        = is_numeric( $post_id ) ? (int) $post_id : 0;
		if ( $this->filtering || $id <= 0 || '' === trim( $title_str ) ) {
			return $title_str;
		}

		$row = $this->lookup_post_field( $id, 'post_title', $title_str );
		return null !== $row ? self::escape_plain_display( sanitize_text_field( $row ) ) : $title_str;
	}

	public function filter_single_post_title( mixed $title, mixed $post = null ): string {
		$title_str = (string) ( $title ?? '' );
		if ( $this->filtering || ! ( $post instanceof \WP_Post ) ) {
			return $title_str;
		}
		$row = $this->lookup_post_field( (int) $post->ID, 'post_title', $title_str );
		return null !== $row ? self::escape_plain_display( sanitize_text_field( $row ) ) : $title_str;
	}

	/**
	 * Translate HTML `<title>` document title parts (singular post/page title & term title).
	 *
	 * @param mixed $parts Document title parts array.
	 * @return mixed
	 */
	public function filter_document_title_parts( mixed $parts ): mixed {
		if ( $this->filtering || ! is_array( $parts ) ) {
			return $parts;
		}
		$queried = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( $queried instanceof \WP_Post && isset( $parts['title'] ) ) {
			$translated = $this->lookup_post_field( (int) $queried->ID, 'post_title', (string) $queried->post_title );
			if ( null !== $translated ) {
				$parts['title'] = sanitize_text_field( $translated );
			}
		} elseif ( $queried instanceof \WP_Term && isset( $parts['title'] ) ) {
			$rows = $this->translations->get_for_object( 'term', (int) $queried->term_id, $this->router->get_current_locale() );
			if ( ! empty( $rows['name']['translated_text'] ) ) {
				$parts['title'] = sanitize_text_field( (string) $rows['name']['translated_text'] );
			}
		}
		return $parts;
	}

	/**
	 * Translate Gutenberg FSE `core/navigation-link` & `core/navigation-submenu` labels and localize their href URLs.
	 *
	 * @param mixed $block_content Rendered block HTML.
	 * @param mixed $block         Parsed block array.
	 * @return string
	 */
	public function filter_navigation_link_block( mixed $block_content, mixed $block ): string {
		$html = (string) ( $block_content ?? '' );
		if ( '' === $html || ! is_array( $block ) ) {
			return $html;
		}
		$attrs = is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();
		$id    = isset( $attrs['id'] ) ? (int) $attrs['id'] : 0;
		$kind  = (string) ( $attrs['kind'] ?? '' );
		$label = (string) ( $attrs['label'] ?? '' );
		$url   = (string) ( $attrs['url'] ?? '' );

		if ( $id > 0 && 'post-type' === $kind ) {
			$translated_title = $this->lookup_post_field( $id, 'post_title', $label );
			if ( null !== $translated_title && '' !== $label && $translated_title !== $label ) {
				$html = str_replace( '>' . esc_html( $label ) . '<', '>' . esc_html( $translated_title ) . '<', $html );
			}
			$localized_url = get_permalink( $id );
			if ( is_string( $localized_url ) && '' !== $localized_url && '' !== $url ) {
				$html = str_replace( 'href="' . esc_url( $url ) . '"', 'href="' . esc_url( $localized_url ) . '"', $html );
			}
		} elseif ( $id > 0 && 'taxonomy' === $kind ) {
			$rows = $this->translations->get_for_object( 'term', $id, $this->router->get_current_locale() );
			if ( ! empty( $rows['name']['translated_text'] ) && '' !== $label ) {
				$html = str_replace( '>' . esc_html( $label ) . '<', '>' . esc_html( sanitize_text_field( (string) $rows['name']['translated_text'] ) ) . '<', $html );
			}
			if ( '' !== $url ) {
				$localized_url = $this->router->get_url_for_locale( $url, $this->router->get_current_locale() );
				$html          = str_replace( 'href="' . esc_url( $url ) . '"', 'href="' . esc_url( $localized_url ) . '"', $html );
			}
		} elseif ( '' !== $url ) {
			$localized_url = $this->router->localize_internal_url( $url, $this->router->get_current_locale() );
			if ( $localized_url !== $url ) {
				$html = str_replace( 'href="' . esc_url( $url ) . '"', 'href="' . esc_url( $localized_url ) . '"', $html );
			}
		}

		return $html;
	}

	/**
	 * Dynamically localize internal `<a href="...">` links inside Gutenberg blocks (skipping Language Switcher).
	 *
	 * @param mixed $block_content Rendered block HTML.
	 * @param mixed $block         Parsed block array.
	 * @return string
	 */
	public function filter_block_internal_links( mixed $block_content, mixed $block ): string {
		$html = (string) ( $block_content ?? '' );
		if ( '' === $html || ! str_contains( $html, 'href=' ) ) {
			return $html;
		}
		if ( is_array( $block ) && 'multibasa/language-switcher' === (string) ( $block['blockName'] ?? '' ) ) {
			return $html;
		}
		return $this->rewrite_internal_links_in_html( $html );
	}

	/**
	 * Dynamically rewrite all internal `<a href="...">` links in rendered HTML to match the active language
	 * (including translated post/page/CPT slugs), while preserving Language Switcher, external, and bypassed links.
	 *
	 * @param mixed $html Rendered HTML fragment.
	 * @return string
	 */
	public function rewrite_internal_links_in_html( mixed $html ): string {
		$html_str = (string) ( $html ?? '' );
		if ( $this->filtering || '' === $html_str || ! str_contains( $html_str, 'href=' ) ) {
			return $html_str;
		}

		$locale = $this->router->get_current_locale();
		$result = preg_replace_callback(
			'/<a\b[^>]*>/i',
			function ( array $tag_match ) use ( $locale ): string {
				$tag = $tag_match[0];
				// Never touch MultiBasa Language Switcher links or explicit opt-out links.
				if (
					str_contains( $tag, 'mlbs-switcher-link' ) ||
					str_contains( $tag, 'data-mlbs-no-rewrite' ) ||
					1 === preg_match( '/\bhreflang\s*=/i', $tag )
				) {
					return $tag;
				}

				$rewritten = preg_replace_callback(
					'/(?<![\w:-])href\s*=\s*(["\'])([^"\']+)\1/i',
					function ( array $href_match ) use ( $locale ): string {
						$quote   = $href_match[1];
						$raw_url = html_entity_decode( $href_match[2], ENT_QUOTES, 'UTF-8' );
						$new_url = $this->router->localize_internal_url( $raw_url, $locale );
						if ( $new_url === $raw_url ) {
							return $href_match[0];
						}
						$safe_url = function_exists( 'esc_url' ) ? esc_url( $new_url ) : htmlspecialchars( $new_url, ENT_QUOTES, 'UTF-8' );
						return 'href=' . $quote . $safe_url . $quote;
					},
					$tag,
					1
				);

				return is_string( $rewritten ) ? $rewritten : $tag;
			},
			$html_str
		);

		return is_string( $result ) ? $result : $html_str;
	}

	/**
	 * Translate taxonomy archive titles (`single_term_title`, `single_cat_title`, `single_tag_title`).
	 */
	public function filter_single_term_title( mixed $title ): string {
		$title_str = (string) ( $title ?? '' );
		if ( $this->filtering || '' === trim( $title_str ) ) {
			return $title_str;
		}
		$queried = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( $queried instanceof \WP_Term ) {
			$rows = $this->translations->get_for_object( 'term', (int) $queried->term_id, $this->router->get_current_locale() );
			if ( ! empty( $rows['name']['translated_text'] ) ) {
				return self::escape_plain_display( sanitize_text_field( (string) $rows['name']['translated_text'] ) );
			}
		}
		return $title_str;
	}

	public function filter_post_content( mixed $content ): string {
		$content_str = (string) ( $content ?? '' );
		if ( $this->filtering || '' === trim( $content_str ) ) {
			return $content_str;
		}
		$post_id = (int) get_the_ID();
		if ( $post_id <= 0 ) {
			return $content_str;
		}

		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return $content_str;
		}

		$is_excerpt_ctx = ( function_exists( 'doing_filter' ) && ( doing_filter( 'get_the_excerpt' ) || doing_filter( 'the_excerpt' ) ) )
			|| ( function_exists( 'is_singular' ) && ! is_singular() );
		if ( ! $is_excerpt_ctx && function_exists( 'apply_filters' ) && ! (bool) apply_filters( 'multibasa_should_filter_post_content', true, $post_id ) ) {
			return $content_str;
		}

		$translated = $this->lookup_post_field( $post_id, 'post_content', (string) $post->post_content );
		if ( null === $translated ) {
			return $content_str;
		}

		$sanitized = self::sanitize_secondary_html( $translated );
		return self::restore_source_embeds( (string) $post->post_content, $sanitized, (int) $post->post_author );
	}

	public function filter_post_excerpt( mixed $excerpt, mixed $post = null ): string {
		$excerpt_str = (string) ( $excerpt ?? '' );
		if ( $this->filtering ) {
			return $excerpt_str;
		}
		if ( ! ( $post instanceof \WP_Post ) && function_exists( 'get_post' ) ) {
			$post = get_post();
		}
		if ( ! ( $post instanceof \WP_Post ) ) {
			return $excerpt_str;
		}

		$post_id = (int) $post->ID;

		// 1. Explicit manual/translated `post_excerpt` row takes highest priority.
		$source = '' !== trim( (string) $post->post_excerpt ) ? (string) $post->post_excerpt : $excerpt_str;
		if ( '' !== trim( $source ) ) {
			$translated = $this->lookup_post_field( $post_id, 'post_excerpt', $source );
			if ( null !== $translated ) {
				return self::sanitize_secondary_html( $translated );
			}
		}

		// 2. When `post_excerpt` is empty, derive localized excerpt from translated `post_content` (or companion filters).
		$plain_source = function_exists( 'apply_filters' )
			? (string) apply_filters( 'multibasa_derived_excerpt_source', '', $post_id, $this->router->get_current_locale() )
			: '';

		if ( '' === $plain_source ) {
			$tr_content = $this->lookup_post_field( $post_id, 'post_content', (string) $post->post_content );
			if ( null !== $tr_content && '' !== trim( $tr_content ) ) {
				$spaced       = (string) preg_replace( '/<\/?(?:p|div|h[1-6]|li|br|tr|td|blockquote|section)\b[^>]*>/i', ' ', $tr_content );
				$plain_source = trim( wp_strip_all_tags( strip_shortcodes( $spaced ) ) );
			}
		}

		if ( '' !== $plain_source ) {
			$plain_source = preg_replace( '/\s+/u', ' ', str_replace( "\xC2\xA0", ' ', $plain_source ) ) ?? $plain_source;
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress filter.
			$length = (int) apply_filters( 'excerpt_length', 55 );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress filter.
			$more    = (string) apply_filters( 'excerpt_more', ' [&hellip;]' );
			$trimmed = wp_trim_words( trim( $plain_source ), max( 10, $length ), $more );
			return function_exists( 'wp_kses_post' ) ? wp_kses_post( $trimmed ) : self::escape_plain_display( $trimmed );
		}

		return $excerpt_str;
	}

	/**
	 * Filter navigation menu item titles cleanly.
	 *
	 * @param mixed $items Nav menu item objects.
	 * @return mixed
	 */
	public function filter_nav_menu_objects( mixed $items ): mixed {
		if ( ! is_array( $items ) ) {
			return $items;
		}
		$locale = $this->router->get_current_locale();
		foreach ( $items as $item ) {
			if ( ! is_object( $item ) ) {
				continue;
			}
			// Never rewrite URLs or titles of MultiBasa Language Switcher menu items!
			$classes = is_array( $item->classes ?? null ) ? $item->classes : array();
			if (
				in_array( 'mlbs-menu-switcher', $classes, true ) ||
				in_array( 'mlbs-menu-lang-item', $classes, true ) ||
				in_array( 'mlbs-menu-switcher-item', $classes, true ) ||
				in_array( 'mlbs-menu-switcher-child', $classes, true )
			) {
				continue;
			}
			// Dynamically localize normal nav menu item URLs to match the active language.
			if ( ! empty( $item->url ) && is_string( $item->url ) ) {
				$item->url = $this->router->localize_internal_url( $item->url, $locale );
			}
			if ( empty( $item->title ) ) {
				continue;
			}
			$item_id = (int) ( $item->ID ?? 0 );
			$row     = $this->translations->find_by_source( (string) $item->title, $locale, 'post', $item_id, 'post_title' );
			if ( null === $row && ! empty( $item->object_id ) && 'post_type' === ( $item->type ?? '' ) ) {
				$row = $this->translations->find_by_source( (string) $item->title, $locale, 'post', (int) $item->object_id, 'post_title' );
			}
			if ( is_array( $row ) && '' !== (string) $row['translated_text'] ) {
				$item->title = sanitize_text_field( (string) $row['translated_text'] );
			}
		}
		return $items;
	}

	/**
	 * Filter term name & description.
	 *
	 * @param mixed $term WP_Term object or error.
	 * @return mixed
	 */
	public function filter_term( mixed $term ): mixed {
		if ( $this->filtering || ! ( $term instanceof \WP_Term ) ) {
			return $term;
		}
		$locale = $this->router->get_current_locale();
		$rows   = $this->translations->get_for_object( 'term', (int) $term->term_id, $locale );

		if ( isset( $rows['name']['translated_text'] ) && '' !== (string) $rows['name']['translated_text'] ) {
			$term->name = sanitize_text_field( (string) $rows['name']['translated_text'] );
		}
		if ( isset( $rows['description']['translated_text'] ) && '' !== (string) $rows['description']['translated_text'] ) {
			$term->description = wp_kses_post( (string) $rows['description']['translated_text'] );
		}

		return $term;
	}

	public function filter_blogname( mixed $value ): mixed {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return $value;
		}
		$row = $this->translations->find_by_source( $value, $this->router->get_current_locale(), 'site', 0, 'blogname' );
		return is_array( $row ) && '' !== (string) $row['translated_text'] ? sanitize_text_field( (string) $row['translated_text'] ) : $value;
	}

	public function filter_blogdescription( mixed $value ): mixed {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return $value;
		}
		$row = $this->translations->find_by_source( $value, $this->router->get_current_locale(), 'site', 0, 'blogdescription' );
		return is_array( $row ) && '' !== (string) $row['translated_text'] ? sanitize_text_field( (string) $row['translated_text'] ) : $value;
	}

	/**
	 * Filter rendered attachment image `alt` attribute (null/int-safe under PHP 8 strict_types).
	 *
	 * @param mixed $attr       Image HTML attributes.
	 * @param mixed $attachment Attachment post object or ID.
	 * @return mixed
	 */
	public function filter_image_alt( mixed $attr, mixed $attachment = null ): mixed {
		if ( ! is_array( $attr ) ) {
			return $attr;
		}
		$alt = (string) ( $attr['alt'] ?? '' );
		if ( '' === trim( $alt ) ) {
			return $attr;
		}
		$att_id = $attachment instanceof \WP_Post ? (int) $attachment->ID : ( is_numeric( $attachment ) ? (int) $attachment : 0 );
		if ( $att_id <= 0 ) {
			return $attr;
		}
		$locale = $this->router->get_current_locale();
		$row    = $this->translations->find_by_source( $alt, $locale, 'media', $att_id, 'alt' );
		if ( ! is_array( $row ) || '' === (string) ( $row['translated_text'] ?? '' ) ) {
			$row = $this->translations->find_by_source( $alt, $locale, 'post', $att_id, '_wp_attachment_image_alt' );
		}
		if ( is_array( $row ) && '' !== (string) $row['translated_text'] ) {
			$attr['alt'] = sanitize_text_field( (string) $row['translated_text'] );
		}
		return $attr;
	}

	/**
	 * Filter classic widget title on secondary languages.
	 */
	public function filter_widget_title( mixed $title ): mixed {
		if ( ! is_string( $title ) || '' === trim( $title ) ) {
			return $title;
		}
		$row = $this->translations->find_by_source( $title, $this->router->get_current_locale(), 'widget', 0, 'title' );
		return is_array( $row ) && '' !== (string) $row['translated_text'] ? self::escape_plain_display( sanitize_text_field( (string) $row['translated_text'] ) ) : $title;
	}

	/**
	 * Filter classic text widget, custom HTML widget & block widget HTML content on secondary languages.
	 */
	public function filter_widget_content( mixed $content ): mixed {
		if ( ! is_string( $content ) || '' === trim( $content ) ) {
			return $content;
		}
		if ( self::is_pure_embed_html( $content ) ) {
			return $content;
		}
		$row = $this->translations->find_by_source( $content, $this->router->get_current_locale(), 'widget', 0, 'content' );
		if ( ! is_array( $row ) || '' === trim( (string) ( $row['translated_text'] ?? '' ) ) ) {
			return $content;
		}
		$clean = wp_kses_post( (string) $row['translated_text'] );
		return self::restore_source_embeds( $content, $clean, null );
	}

	/**
	 * Filter database-backed FSE Block Templates & Template Parts (`wp_template`, `wp_template_part`)
	 * on secondary languages while preserving author-verified embeds and `T-01` HTML boundaries.
	 *
	 * @param mixed $templates Array of `\WP_Block_Template` objects.
	 * @return mixed
	 */
	public function filter_block_templates( mixed $templates ): mixed {
		if ( $this->filtering || ! is_array( $templates ) ) {
			return $templates;
		}
		foreach ( $templates as $idx => $tpl ) {
			$templates[ $idx ] = $this->filter_block_template( $tpl );
		}
		return $templates;
	}

	/**
	 * Filter a single database-backed `\WP_Block_Template` on secondary languages.
	 *
	 * @param mixed $tpl Block template object.
	 * @return mixed
	 */
	public function filter_block_template( mixed $tpl ): mixed {
		if ( $this->filtering || ! is_object( $tpl ) ) {
			return $tpl;
		}
		$wp_id = isset( $tpl->wp_id ) ? (int) $tpl->wp_id : 0;
		if ( $wp_id <= 0 || empty( $tpl->content ) || ! is_string( $tpl->content ) ) {
			return $tpl;
		}
		$post = get_post( $wp_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return $tpl;
		}
		$translated = $this->lookup_post_field( $wp_id, 'post_content', (string) $tpl->content );
		if ( null === $translated || '' === trim( $translated ) ) {
			return $tpl;
		}
		$sanitized    = self::sanitize_secondary_html_for_user( $translated, (int) $post->post_author );
		$tpl->content = self::restore_source_embeds( (string) $tpl->content, $sanitized, (int) $post->post_author );
		return $tpl;
	}

	/**
	 * Filter synced patterns / reusable blocks (`core/block` -> `wp_block`) on secondary languages.
	 *
	 * @param mixed $block_content Rendered block HTML.
	 * @param mixed $block         Parsed block array.
	 * @return mixed
	 */
	public function filter_reusable_block_output( mixed $block_content, mixed $block = null ): mixed {
		if ( $this->filtering || ! is_string( $block_content ) || ! is_array( $block ) ) {
			return $block_content;
		}
		$ref = isset( $block['attrs']['ref'] ) ? (int) $block['attrs']['ref'] : 0;
		if ( $ref <= 0 ) {
			return $block_content;
		}
		$post = get_post( $ref );
		if ( ! ( $post instanceof \WP_Post ) || 'wp_block' !== $post->post_type || '' === trim( (string) $post->post_content ) ) {
			return $block_content;
		}
		$translated = $this->lookup_post_field( $ref, 'post_content', (string) $post->post_content );
		if ( null === $translated || '' === trim( $translated ) ) {
			return $block_content;
		}
		$sanitized = self::sanitize_secondary_html_for_user( $translated, (int) $post->post_author );
		$restored  = self::restore_source_embeds( (string) $post->post_content, $sanitized, (int) $post->post_author );
		if ( ! function_exists( 'do_blocks' ) ) {
			return $restored;
		}
		$this->filtering = true;
		try {
			return do_blocks( $restored );
		} finally {
			$this->filtering = false;
		}
	}

	/**
	 * Filter WordPress comments & WooCommerce product reviews on secondary languages.
	 */
	public function filter_comment_text( mixed $text, mixed $comment = null ): string {
		$str = (string) ( $text ?? '' );
		if ( $this->filtering || '' === trim( $str ) ) {
			return $str;
		}
		$cid = 0;
		if ( $comment instanceof \WP_Comment ) {
			$cid = (int) $comment->comment_ID;
		} elseif ( is_numeric( $comment ) ) {
			$cid = (int) $comment;
		} elseif ( function_exists( 'get_comment_ID' ) ) {
			$cid = (int) get_comment_ID();
		}
		if ( $cid <= 0 ) {
			return $str;
		}
		$rows = $this->translations->get_for_object( 'comment', $cid, $this->router->get_current_locale() );
		if ( ! empty( $rows['comment_content']['translated_text'] ) ) {
			return wp_kses_post( (string) $rows['comment_content']['translated_text'] );
		}
		return $str;
	}

	/**
	 * Filter Author biography (`get_the_author_description`).
	 */
	public function filter_author_description( mixed $desc, mixed $user_id = 0 ): string {
		$str = (string) ( $desc ?? '' );
		if ( $this->filtering || '' === trim( $str ) ) {
			return $str;
		}
		$uid = is_numeric( $user_id ) && (int) $user_id > 0
			? (int) $user_id
			: ( function_exists( 'get_the_author_meta' ) ? (int) get_the_author_meta( 'ID' ) : 0 );
		if ( $uid <= 0 ) {
			return $str;
		}
		$rows = $this->translations->get_for_object( 'user', $uid, $this->router->get_current_locale() );
		if ( ! empty( $rows['description']['translated_text'] ) ) {
			return wp_kses_post( (string) $rows['description']['translated_text'] );
		}
		return $str;
	}

	/**
	 * Filter `get_user_meta( $user_id, 'description', true )` on secondary frontend pages.
	 */
	public function filter_user_bio_meta( mixed $value, mixed $object_id, mixed $meta_key, mixed $single ): mixed {
		if ( $this->filtering || 'description' !== (string) ( $meta_key ?? '' ) || ! is_numeric( $object_id ) ) {
			return $value;
		}
		$uid = (int) $object_id;
		if ( $uid <= 0 ) {
			return $value;
		}
		$rows = $this->translations->get_for_object( 'user', $uid, $this->router->get_current_locale() );
		if ( ! empty( $rows['description']['translated_text'] ) ) {
			$tr = wp_kses_post( (string) $rows['description']['translated_text'] );
			return $single ? $tr : array( $tr );
		}
		return $value;
	}

	/**
	 * Filter taxonomy term descriptions (`term_description`).
	 */
	public function filter_term_description( mixed $desc, mixed $term_id = 0 ): string {
		$str = (string) ( $desc ?? '' );
		if ( $this->filtering || '' === trim( $str ) ) {
			return $str;
		}
		$tid = $term_id instanceof \WP_Term ? (int) $term_id->term_id : ( is_numeric( $term_id ) ? (int) $term_id : 0 );
		if ( $tid <= 0 && function_exists( 'get_queried_object' ) ) {
			$q   = get_queried_object();
			$tid = ( $q instanceof \WP_Term ) ? (int) $q->term_id : 0;
		}
		if ( $tid <= 0 ) {
			return $str;
		}
		$rows = $this->translations->get_for_object( 'term', $tid, $this->router->get_current_locale() );
		if ( ! empty( $rows['description']['translated_text'] ) ) {
			return wp_kses_post( (string) $rows['description']['translated_text'] );
		}
		return $str;
	}

	/**
	 * Filter Post Type Archive title (`post_type_archive_title`).
	 */
	public function filter_post_type_archive_title( mixed $title, mixed $post_type = '' ): string {
		$str  = (string) ( $title ?? '' );
		$slug = sanitize_key( (string) ( $post_type ?? '' ) );
		if ( $this->filtering || '' === $slug ) {
			return $str;
		}
		$rows = $this->translations->get_for_object( 'archive', 0, $this->router->get_current_locale() );
		$key  = $slug . ':label';
		if ( ! empty( $rows[ $key ]['translated_text'] ) ) {
			return self::escape_plain_display( sanitize_text_field( (string) $rows[ $key ]['translated_text'] ) );
		}
		return $str;
	}

	/**
	 * Filter Archive page heading (`get_the_archive_title`) for Post Type Archives & Taxonomy Archives.
	 */
	public function filter_archive_title( mixed $title ): string {
		$str = (string) ( $title ?? '' );
		if ( $this->filtering ) {
			return $str;
		}
		if ( function_exists( 'is_post_type_archive' ) && is_post_type_archive() ) {
			$pt = get_query_var( 'post_type' );
			if ( is_array( $pt ) ) {
				$pt = reset( $pt );
			}
			$slug = sanitize_key( (string) $pt );
			if ( '' !== $slug ) {
				$rows = $this->translations->get_for_object( 'archive', 0, $this->router->get_current_locale() );
				$key  = $slug . ':label';
				if ( ! empty( $rows[ $key ]['translated_text'] ) ) {
					return self::escape_plain_display( sanitize_text_field( (string) $rows[ $key ]['translated_text'] ) );
				}
			}
		}
		return $str;
	}

	/**
	 * Filter Archive page description (`get_the_archive_description`) for Post Type, Taxonomy & Author archives.
	 */
	public function filter_archive_description( mixed $desc ): string {
		$str = (string) ( $desc ?? '' );
		if ( $this->filtering ) {
			return $str;
		}
		$locale = $this->router->get_current_locale();
		if ( function_exists( 'is_author' ) && is_author() ) {
			$author_id = (int) get_queried_object_id();
			if ( $author_id > 0 ) {
				$rows = $this->translations->get_for_object( 'user', $author_id, $locale );
				if ( ! empty( $rows['description']['translated_text'] ) ) {
					return wpautop( wp_kses_post( (string) $rows['description']['translated_text'] ) );
				}
			}
		} elseif ( function_exists( 'is_post_type_archive' ) && is_post_type_archive() ) {
			$pt = get_query_var( 'post_type' );
			if ( is_array( $pt ) ) {
				$pt = reset( $pt );
			}
			$slug = sanitize_key( (string) $pt );
			if ( '' !== $slug ) {
				$rows = $this->translations->get_for_object( 'archive', 0, $locale );
				$key  = $slug . ':description';
				if ( ! empty( $rows[ $key ]['translated_text'] ) ) {
					return wpautop( wp_kses_post( (string) $rows[ $key ]['translated_text'] ) );
				}
			}
		}
		return $str;
	}

	/**
	 * Start a lightweight server-side HTML output buffer ONLY when the active secondary-language page
	 * has at least one saved `visual_string` override (zero overhead otherwise; 100% SEO & Page-Cache safe).
	 */
	public function maybe_start_visual_string_buffer(): void {
		// Never buffer inside the Live Editor shell itself (allow live_preview so admins see live server overrides).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['mlbs_live_editor'] ) && is_string( $_GET['mlbs_live_editor'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['mlbs_live_editor'] ) ) ) {
			return;
		}
		if (
			$this->router->is_current_request_excluded() ||
			( function_exists( 'is_feed' ) && is_feed() ) ||
			( function_exists( 'is_robots' ) && is_robots() ) ||
			( function_exists( 'is_trackback' ) && is_trackback() ) ||
			( function_exists( 'is_embed' ) && is_embed() ) ||
			( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ||
			( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) ||
			( defined( 'REST_REQUEST' ) && REST_REQUEST )
		) {
			return;
		}

		$page_key = $this->resolve_current_page_key();
		$locale   = $this->router->get_current_locale();
		$bundle   = $this->translations->get_visual_strings( $locale, $page_key );
		if ( empty( $bundle['map'] ) ) {
			return;
		}

		$map                                  = $bundle['map'];
		$excluded_selectors                   = $this->router->get_excluded_selectors();
		$this->active_visual_map              = $map;
		$this->active_excluded_selectors      = $excluded_selectors;
		$this->active_translatable_attributes = $this->get_active_translatable_attributes();

		// Also override WP Core / WooCommerce / Theme `.mo` gettext calls on this exact page so manual
		// per-page edits of gettext strings (e.g., "Showing the single result") always win cleanly!
		add_filter( 'gettext', array( $this, 'filter_visual_gettext' ), 999, 3 );
		add_filter( 'gettext_with_context', array( $this, 'filter_visual_gettext_ctx' ), 999, 4 );
		add_filter( 'ngettext', array( $this, 'filter_visual_ngettext' ), 999, 5 );
		add_filter( 'ngettext_with_context', array( $this, 'filter_visual_ngettext_ctx' ), 999, 6 );

		$prefer_components = function_exists( 'apply_filters' )
			&& (bool) apply_filters( 'multibasa_prefer_component_visual_filters', false );

		if ( $this->redirect_detected || self::has_fatal_shutdown_error() || ! $this->is_html_response_context() ) {
			return;
		}

		// WordPress 6.9+ native template enhancement output buffer strategy:
		// Let WordPress Core own the output buffer lifecycle completely; never open a global
		// ob_start() from plugin code. If Core opts out (e.g. Elementor), fall back cleanly
		// to granular WordPress component filters before template inclusion.
		if ( ! $prefer_components && $this->supports_core_template_enhancement_buffer() ) {
			add_filter( 'wp_template_enhancement_output_buffer', array( $this, 'filter_template_enhancement_output_buffer' ), 20, 2 );
			add_action( 'wp_template_enhancement_output_buffer_started', array( $this, 'on_core_enhancement_buffer_started' ) );
			add_action( 'wp_before_include_template', array( $this, 'ensure_visual_strategy_before_include_template' ), 1001 );
			return;
		}

		// WordPress 6.4–6.8 (and fallback mode): use granular component filters with zero global ob_start().
		$this->register_component_visual_fallbacks();
	}

	/**
	 * Determine whether runtime WordPress actually provides and hooks the 6.9+
	 * template enhancement output buffer (never assumed present on WP 6.4–6.8).
	 */
	public function supports_core_template_enhancement_buffer(): bool {
		global $wp_version;
		$runtime_version = isset( $wp_version )
			? (string) $wp_version
			: ( function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'version' ) : '6.4' );

		if ( version_compare( $runtime_version, '6.9', '<' ) ) {
			return false;
		}
		if (
			! function_exists( 'wp_start_template_enhancement_output_buffer' )
			|| ! function_exists( 'wp_should_output_buffer_template_for_enhancement' )
			|| ! function_exists( 'has_action' )
		) {
			return false;
		}
		return false !== has_action( 'wp_before_include_template', 'wp_start_template_enhancement_output_buffer' );
	}

	/**
	 * Mark when WordPress 6.9+ Core actually opened its template enhancement buffer.
	 */
	public function on_core_enhancement_buffer_started(): void {
		$this->core_enhancement_buffer_used = true;
	}

	/**
	 * Verify right after Core priority 1000 on `wp_before_include_template` whether Core
	 * started its enhancement buffer; if disabled (for instance by Elementor on WP 6.9+)
	 * fall back cleanly to granular component filters without opening any global ob_start().
	 */
	public function ensure_visual_strategy_before_include_template(): void {
		if ( $this->core_enhancement_buffer_used || ! $this->is_html_response_context() ) {
			return;
		}
		$this->register_component_visual_fallbacks();
	}

	/**
	 * WordPress 6.9+ `wp_template_enhancement_output_buffer` filter callback.
	 *
	 * @param mixed $filtered_output Current filtered HTML buffer.
	 * @param mixed $original_output Original HTML buffer (optional 2nd filter arg).
	 * @return mixed
	 */
	public function filter_template_enhancement_output_buffer( mixed $filtered_output, mixed $original_output = '' ): mixed {
		return $this->apply_visual_buffer_safely( $filtered_output );
	}

	/**
	 * Expose visual-filtering strategy and buffer diagnostics (MultiBasa never opens
	 * cross-hook output buffers of its own).
	 *
	 * @return array<string, mixed>
	 */
	public function get_output_buffer_state(): array {
		$ob_level = function_exists( 'ob_get_level' ) ? ob_get_level() : 0;
		return array(
			'strategy'                  => $this->core_enhancement_buffer_used
				? 'wp_core_enhancement'
				: ( $this->component_fallback_hooked ? 'component_filters' : 'none' ),
			'pre_ob_level'              => $ob_level,
			'opened_ob_level'           => 0,
			'legacy_buffer_active'      => false,
			'core_enhancement_used'     => $this->core_enhancement_buffer_used,
			'component_fallback_hooked' => $this->component_fallback_hooked,
			'current_ob_level'          => $ob_level,
		);
	}

	/**
	 * Register granular WordPress component filters on WordPress 6.4–6.8 and whenever Core
	 * template enhancement buffering is skipped/disabled (zero global `ob_start()`).
	 */
	private function register_component_visual_fallbacks(): void {
		if ( $this->component_fallback_hooked || $this->core_enhancement_buffer_used ) {
			return;
		}
		$this->component_fallback_hooked = true;
		$apply_visual                    = fn( mixed $html ): mixed => $this->apply_visual_buffer_safely( $html );
		$apply_plain                     = fn( mixed $text ): mixed => $this->apply_visual_plain_text_safely( $text );

		add_filter( 'the_content', $apply_visual, 999 );
		add_filter( 'the_excerpt', $apply_visual, 999 );
		add_filter( 'render_block', array( $this, 'filter_block_visual_strings' ), 999, 2 );
		add_filter( 'widget_text', $apply_visual, 999 );
		add_filter( 'widget_custom_html_content', $apply_visual, 999 );
		add_filter( 'widget_block_content', $apply_visual, 999 );
		add_filter( 'wp_nav_menu', $apply_visual, 999 );
		add_filter( 'elementor/frontend/the_content', array( $this, 'filter_visual_strings_in_fragment' ), 999 );
		add_filter( 'comment_text', $apply_visual, 999 );
		add_filter( 'term_description', $apply_visual, 999 );
		add_filter( 'wp_list_categories', $apply_visual, 999 );
		add_filter( 'the_category', $apply_visual, 999 );

		// Plain-text & document-title visual filters for Classic themes, Gutenberg titles, and archives.
		add_filter( 'document_title_parts', array( $this, 'filter_visual_document_title_parts' ), 999, 1 );
		add_filter( 'the_title', $apply_plain, 999 );
		add_filter( 'single_post_title', $apply_plain, 999 );
		add_filter( 'widget_title', $apply_plain, 999 );
		add_filter( 'get_the_archive_title', $apply_plain, 999 );
		add_filter( 'get_the_excerpt', $apply_plain, 999 );
		add_filter( 'nav_menu_item_title', $apply_plain, 999 );
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'filter_visual_image_attributes' ), 999, 1 );
	}

	/**
	 * Apply visual string replacements to rendered Gutenberg / FSE blocks while preserving switchers.
	 *
	 * @param mixed $block_content Rendered block HTML.
	 * @param mixed $block         Parsed block metadata.
	 * @return mixed
	 */
	public function filter_block_visual_strings( mixed $block_content, mixed $block = null ): mixed {
		if ( is_array( $block ) && 'multibasa/language-switcher' === (string) ( $block['blockName'] ?? '' ) ) {
			return $block_content;
		}
		return $this->apply_visual_buffer_safely( $block_content );
	}

	/**
	 * Apply visual string replacements to plain-text titles/labels without modifying markup structure.
	 */
	private function apply_visual_plain_text_safely( mixed $value, bool $escape_html = true ): mixed {
		if (
			$this->applying_visual_buffer
			|| self::has_fatal_shutdown_error()
			|| ! $this->is_html_response_context()
			|| ! is_string( $value )
			|| empty( $this->active_visual_map )
		) {
			return $value;
		}
		$trimmed = trim( $value );
		if ( '' === $trimmed ) {
			return $value;
		}
		if ( str_contains( $value, '<' ) ) {
			return $this->apply_visual_buffer_safely( $value );
		}

		$this->applying_visual_buffer = true;
		try {
			$decoded = html_entity_decode( $trimmed, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$hit     = null;
			foreach ( array( $trimmed, $decoded, preg_replace( '/\s+/u', ' ', $decoded ) ?? $decoded ) as $cand ) {
				if ( '' !== $cand && isset( $this->active_visual_map[ $cand ] ) && '' !== trim( (string) $this->active_visual_map[ $cand ] ) ) {
					$hit = (string) $this->active_visual_map[ $cand ];
					break;
				}
			}
			if ( null === $hit ) {
				return $value;
			}
			// Never pass entity-decoded HTML as $source_text so plain-text filters never switch into HTML-allow mode.
			$safe = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $hit ) : strip_tags( $hit ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
			if ( $escape_html ) {
				$safe = self::escape_plain_display( $safe );
			}
			preg_match( '/^(\s*)/u', $value, $lm );
			preg_match( '/(\s*)$/u', $value, $tm );
			return ( $lm[1] ?? '' ) . $safe . ( $tm[1] ?? '' );
		} catch ( \Throwable $e ) {
			return $value;
		} finally {
			$this->applying_visual_buffer = false;
		}
	}

	/**
	 * Apply visual string overrides cleanly to document `<title>` parts.
	 */
	public function filter_visual_document_title_parts( mixed $parts ): mixed {
		if ( ! is_array( $parts ) || empty( $this->active_visual_map ) ) {
			return $parts;
		}
		foreach ( array( 'title', 'tagline', 'site' ) as $key ) {
			if ( isset( $parts[ $key ] ) && is_string( $parts[ $key ] ) ) {
				$parts[ $key ] = $this->apply_visual_plain_text_safely( $parts[ $key ], false );
			}
		}
		return $parts;
	}

	/**
	 * Apply visual string overrides cleanly to image `alt` / `title` / `src` attributes in component mode.
	 */
	public function filter_visual_image_attributes( mixed $attr ): mixed {
		if ( ! is_array( $attr ) || empty( $this->active_visual_map ) || self::has_fatal_shutdown_error() || ! $this->is_html_response_context() ) {
			return $attr;
		}
		foreach ( array( 'alt', 'title' ) as $key ) {
			if ( isset( $attr[ $key ] ) && is_string( $attr[ $key ] ) ) {
				$attr[ $key ] = $this->apply_visual_plain_text_safely( $attr[ $key ], false );
			}
		}
		if ( isset( $attr['src'] ) && is_string( $attr['src'] ) && '' !== trim( $attr['src'] ) ) {
			$raw_src = html_entity_decode( trim( $attr['src'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$hit     = $this->active_visual_map[ $raw_src ] ?? null;
			if ( null === $hit && str_contains( $raw_src, '?' ) ) {
				$hit = $this->active_visual_map[ (string) strtok( $raw_src, '?' ) ] ?? null;
			}
			if ( is_string( $hit ) && '' !== trim( $hit ) ) {
				$safe_img = self::escape_visual_url( $hit );
				if ( '' !== $safe_img ) {
					$attr['src'] = $safe_img;
					unset( $attr['srcset'], $attr['sizes'] );
				}
			}
		}
		return $attr;
	}

	/**
	 * Apply active global/page visual string overrides to WooCommerce AJAX cart & checkout fragments.
	 *
	 * @param mixed $fragments Map of CSS selector => HTML fragment.
	 * @return mixed
	 */
	public function filter_wc_ajax_fragments( mixed $fragments ): mixed {
		if ( ! is_array( $fragments ) || empty( $fragments ) ) {
			return $fragments;
		}
		$locale = $this->router->get_current_locale();
		$map    = $this->active_visual_map;
		if ( empty( $map ) ) {
			$ref_key = 'global';
			if ( isset( $_SERVER['HTTP_REFERER'] ) ) {
				$ref_url = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
				if ( '' !== $ref_url ) {
					$ref_rel = $this->router->get_canonical_relative_path( $ref_url );
					$ref_key = TranslationRepo::build_page_key( $ref_rel, 0, 0 );
				}
			}
			$bundle = $this->translations->get_visual_strings( $locale, $ref_key );
			$map    = is_array( $bundle['map'] ?? null ) ? $bundle['map'] : array();
		}
		if ( empty( $map ) ) {
			return $fragments;
		}
		$excluded = ! empty( $this->active_excluded_selectors )
			? $this->active_excluded_selectors
			: $this->router->get_excluded_selectors();
		$attrs    = $this->get_active_translatable_attributes();
		foreach ( $fragments as $sel => $frag_html ) {
			if ( is_string( $frag_html ) && str_contains( $frag_html, '<' ) ) {
				$fragments[ $sel ] = self::apply_visual_strings_to_html( $frag_html, $map, $excluded, $attrs );
			}
		}
		return $fragments;
	}

	private function apply_visual_buffer_safely( mixed $html ): mixed {
		if (
			$this->applying_visual_buffer
			|| self::has_fatal_shutdown_error()
			|| ! $this->is_html_response_context()
			|| ! is_string( $html )
			|| '' === trim( $html )
			|| ! str_contains( $html, '<' )
			|| empty( $this->active_visual_map )
		) {
			return $html;
		}

		$this->applying_visual_buffer = true;
		try {
			return self::apply_visual_strings_to_html(
				$html,
				$this->active_visual_map,
				$this->active_excluded_selectors,
				$this->active_translatable_attributes
			);
		} catch ( \Throwable $e ) {
			return $html;
		} finally {
			$this->applying_visual_buffer = false;
		}
	}

	/**
	 * Mark redirect responses cleanly so visual filters never rewrite redirect bodies/headers.
	 *
	 * @param mixed $location Redirect destination URL.
	 * @return mixed
	 */
	public function on_wp_redirect( mixed $location ): mixed {
		$this->redirect_detected = true;
		return $location;
	}

	private static function has_fatal_shutdown_error(): bool {
		$err = function_exists( 'error_get_last' ) ? error_get_last() : null;
		if ( ! is_array( $err ) || ! isset( $err['type'] ) ) {
			return false;
		}
		return in_array(
			(int) $err['type'],
			array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR ),
			true
		);
	}

	private function is_redirect_or_non_html_headers(): bool {
		if ( $this->redirect_detected ) {
			return true;
		}
		if (
			( function_exists( 'is_feed' ) && is_feed() )
			|| ( function_exists( 'is_robots' ) && is_robots() )
			|| ( function_exists( 'is_trackback' ) && is_trackback() )
			|| ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() )
			|| ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() )
			|| ( function_exists( 'wp_is_xml_request' ) && wp_is_xml_request() )
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST )
		) {
			return true;
		}
		if ( function_exists( 'http_response_code' ) ) {
			$code = http_response_code();
			if ( is_int( $code ) && $code >= 300 && $code < 400 ) {
				return true;
			}
		}
		$headers = function_exists( 'headers_list' ) ? headers_list() : array();
		if ( function_exists( 'apply_filters' ) ) {
			$headers = (array) apply_filters( 'multibasa_visual_response_headers', $headers );
		}
		foreach ( $headers as $header ) {
			$parts = explode( ':', strtolower( (string) $header ), 2 );
			if ( 2 !== count( $parts ) ) {
				continue;
			}
			$name = trim( $parts[0] );
			if ( 'location' === $name ) {
				return true;
			}
			if ( 'content-type' === $name ) {
				$media = trim( (string) strtok( $parts[1], ';' ), " \t" );
				return ! in_array( $media, array( 'text/html', 'application/xhtml+xml' ), true );
			}
		}
		return false;
	}

	private function is_html_response_context(): bool {
		return ! $this->is_redirect_or_non_html_headers();
	}

	/**
	 * Apply active visual-string replacements to an Elementor-rendered fragment.
	 *
	 * Elementor invokes this callback through `elementor/frontend/the_content`
	 * after the main content filter has run. Keep the callback present even when
	 * there is no active map so a secondary-language Elementor request can never
	 * fatal on a missing callable.
	 *
	 * @param mixed $html Rendered Elementor fragment.
	 * @return string
	 */
	public function filter_visual_strings_in_fragment( mixed $html ): string {
		$html_string = (string) ( $html ?? '' );
		if ( '' === $html_string || empty( $this->active_visual_map ) ) {
			return $html_string;
		}

		$filtered = $this->apply_visual_buffer_safely( $html_string );
		return is_string( $filtered ) ? $filtered : $html_string;
	}

	/**
	 * Filter an attribute list down to built-in base attributes plus valid `aria-*`/`data-*` extras.
	 *
	 * @param array<int, mixed> $raw Raw attribute names.
	 * @return array<int, string>
	 */
	public static function sanitize_effective_attributes( array $raw ): array {
		$out    = array();
		$extras = array();
		foreach ( $raw as $item ) {
			$attr = strtolower( trim( (string) $item ) );
			if ( '' === $attr ) {
				continue;
			}
			if ( in_array( $attr, self::BASE_TRANSLATABLE_ATTRIBUTES, true ) ) {
				if ( ! in_array( $attr, $out, true ) ) {
					$out[] = $attr;
				}
				continue;
			}
			$extras[] = $attr;
		}
		foreach ( Settings::clean_attribute_list( $extras ) as $safe_extra ) {
			if ( ! in_array( $safe_extra, $out, true ) ) {
				$out[] = $safe_extra;
				if ( count( $out ) >= 36 ) {
					break;
				}
			}
		}
		return $out;
	}

	/**
	 * Resolve the canonical PHP registry of safe translatable HTML attributes
	 * (base defaults + admin settings + compatibility profile extras, re-sanitized after filter).
	 *
	 * @param array<int, string> $compat_attributes Optional extra attributes from active compatibility profiles.
	 * @return array<int, string>
	 */
	public static function get_translatable_attributes( array $compat_attributes = array() ): array {
		$extras = Settings::DEFAULT_EXTRA_TRANSLATABLE_ATTRIBUTES;
		if ( function_exists( 'get_option' ) ) {
			$stored = get_option( Settings::OPTION_KEY, null );
			if ( is_array( $stored ) && array_key_exists( 'extra_translatable_attributes', $stored ) ) {
				$extras = $stored['extra_translatable_attributes'];
			}
		}

		$merged = array_merge(
			self::BASE_TRANSLATABLE_ATTRIBUTES,
			Settings::clean_attribute_list( $extras ),
			Settings::clean_attribute_list( $compat_attributes )
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'multibasa_translatable_attributes', $merged );
			$merged   = is_array( $filtered ) ? $filtered : $merged;
		}

		return self::sanitize_effective_attributes( $merged );
	}

	/**
	 * Return the active translatable attributes list for the current request.
	 *
	 * @param array<int, string> $compat_attributes Optional extra attributes from active compatibility profiles.
	 * @return array<int, string>
	 */
	public function get_active_translatable_attributes( array $compat_attributes = array() ): array {
		if ( ! empty( $this->active_translatable_attributes ) && empty( $compat_attributes ) ) {
			return $this->active_translatable_attributes;
		}
		$extra = ! empty( $compat_attributes )
			? $compat_attributes
			: ( null !== $this->compat ? $this->compat->extra_attributes() : array() );
		return self::get_translatable_attributes( $extra );
	}

	/**
	 * Register the shared `assets/shared/dom-rules.js` script handle once cleanly.
	 *
	 * @param bool $defer Whether to use WordPress 6.3+ `defer` strategy (true for frontend runtime).
	 * @return string Script handle name.
	 */
	public static function register_dom_rules_script( bool $defer = false ): string {
		$handle = 'mlbs-dom-rules';
		if ( ! defined( 'MLBS_URL' ) || ! function_exists( 'wp_register_script' ) ) {
			return $handle;
		}
		if ( function_exists( 'wp_script_is' ) && wp_script_is( $handle, 'registered' ) ) {
			return $handle;
		}
		$ver  = defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.0.0';
		$path = defined( 'MLBS_DIR' ) ? MLBS_DIR . 'assets/shared/dom-rules.js' : '';
		if ( '' !== $path && file_exists( $path ) ) {
			$ver .= '.' . (string) filemtime( $path );
		}
		$args = $defer
			? array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
			: true;
		wp_register_script( $handle, MLBS_URL . 'assets/shared/dom-rules.js', array(), $ver, $args );
		return $handle;
	}

	/**
	 * Enqueue the lightweight (<2 KB) Dynamic DOM MutationObserver strictly on secondary-language
	 * pages that have active visual string overrides (translates JS/AJAX-injected form & modal messages).
	 */
	public function enqueue_dynamic_dom_script(): void {
		if ( empty( $this->active_visual_map ) || ! defined( 'MLBS_URL' ) || ! defined( 'MLBS_DIR' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['mlbs_live_preview'] ) || isset( $_GET['mlbs_live_editor'] ) ) {
			return;
		}
		if ( ! file_exists( MLBS_DIR . 'assets/frontend/dynamic-dom.js' ) ) {
			return;
		}
		$settings = function_exists( 'get_option' ) ? get_option( 'mlbs_settings', array() ) : array();
		if ( is_array( $settings ) && array_key_exists( 'enable_dynamic_dom', $settings ) && empty( $settings['enable_dynamic_dom'] ) ) {
			return;
		}

		$plain_map = array();
		foreach ( $this->active_visual_map as $src => $tr ) {
			$src_s = trim( (string) $src );
			$tr_s  = (string) $tr;
			if ( '' !== $src_s && '' !== trim( $tr_s ) && $src_s !== trim( $tr_s ) && ! str_contains( $src_s, '<' ) ) {
				$plain_map[ $src_s ] = $tr_s;
				$src_dec             = html_entity_decode( $src_s, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				if ( '' !== $src_dec && $src_dec !== $src_s ) {
					$plain_map[ $src_dec ] = $tr_s;
				}
			}
		}
		if ( empty( $plain_map ) ) {
			return;
		}

		$ver       = defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.0.0';
		$rules_dep = self::register_dom_rules_script( true );
		$dyn_ver   = $ver . '.' . (string) filemtime( MLBS_DIR . 'assets/frontend/dynamic-dom.js' );
		wp_enqueue_script(
			'mlbs-dynamic-dom',
			MLBS_URL . 'assets/frontend/dynamic-dom.js',
			array( $rules_dep ),
			$dyn_ver,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		$dyn_cfg = array(
			'map'               => (object) $plain_map,
			'excludedSelectors' => $this->router->get_excluded_selectors(),
			'attributes'        => $this->get_active_translatable_attributes(),
		);
		wp_add_inline_script(
			'mlbs-dynamic-dom',
			'window.mlbsDynamicDomConfig = ' . wp_json_encode( $dyn_cfg, JSON_HEX_TAG | JSON_HEX_AMP ) . ';',
			'before'
		);
	}

	/**
	 * Overlay translated custom post meta / ACF text fields on secondary languages.
	 *
	 * @param mixed $value     Null to let WP fetch normally, or non-null to short-circuit.
	 * @param mixed $object_id Post ID.
	 * @param mixed $meta_key  Meta key (may be null/empty when fetching all meta).
	 * @param mixed $single    Whether a single value was requested.
	 * @return mixed
	 */
	public function filter_custom_post_meta( mixed $value, mixed $object_id, mixed $meta_key, mixed $single ): mixed {
		$pid = (int) $object_id;
		$key = is_string( $meta_key ) ? $meta_key : '';
		if ( $this->filtering || ! $single || $pid <= 0 || '' === $key || str_starts_with( $key, '_' ) ) {
			return $value;
		}
		$locale = $this->router->get_current_locale();
		$rows   = $this->translations->get_for_object( 'post_meta', $pid, $locale );
		if ( isset( $rows[ $key ]['translated_text'] ) && '' !== (string) $rows[ $key ]['translated_text'] ) {
			return TranslationRepo::sanitize_translation_text( 'post_meta', $key, '', (string) $rows[ $key ]['translated_text'] );
		}
		return $value;
	}

	public function filter_visual_gettext( mixed $translation, mixed $text, mixed $domain = 'default' ): string {
		$tr  = (string) ( $translation ?? '' );
		$src = trim( (string) ( $text ?? '' ) );
		foreach ( array( $src, html_entity_decode( $src, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) as $cand ) {
			if ( '' !== $cand && isset( $this->active_visual_map[ $cand ] ) && '' !== trim( (string) $this->active_visual_map[ $cand ] ) ) {
				return \MultiBasa\Integrations\GettextTranslator::sanitize_gettext_value( (string) $this->active_visual_map[ $cand ], $src );
			}
		}
		$tr_trim = trim( $tr );
		foreach ( array( $tr_trim, html_entity_decode( $tr_trim, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) as $cand ) {
			if ( '' !== $cand && isset( $this->active_visual_map[ $cand ] ) && '' !== trim( (string) $this->active_visual_map[ $cand ] ) ) {
				return \MultiBasa\Integrations\GettextTranslator::sanitize_gettext_value( (string) $this->active_visual_map[ $cand ], $src );
			}
		}
		return $tr;
	}

	public function filter_visual_gettext_ctx( mixed $translation, mixed $text, mixed $context = '', mixed $domain = 'default' ): string {
		return $this->filter_visual_gettext( $translation, $text, $domain );
	}

	public function filter_visual_ngettext( mixed $translation, mixed $single, mixed $plural, mixed $number = 1, mixed $domain = 'default' ): string {
		$orig = 1 === (int) $number ? $single : $plural;
		return $this->filter_visual_gettext( $translation, $orig, $domain );
	}

	public function filter_visual_ngettext_ctx( mixed $translation, mixed $single, mixed $plural, mixed $number = 1, mixed $context = '', mixed $domain = 'default' ): string {
		$orig = 1 === (int) $number ? $single : $plural;
		return $this->filter_visual_gettext( $translation, $orig, $domain );
	}

	/**
	 * Resolve deterministic language-agnostic `page_key` for the currently queried frontend request.
	 */
	public function resolve_current_page_key(): string {
		$post_id = 0;
		$term_id = 0;
		if ( function_exists( 'is_singular' ) && is_singular() && function_exists( 'get_queried_object_id' ) ) {
			$post_id = (int) get_queried_object_id();
		} elseif ( function_exists( 'is_shop' ) && is_shop() && function_exists( 'wc_get_page_id' ) ) {
			$post_id = max( 0, (int) wc_get_page_id( 'shop' ) );
		} elseif ( function_exists( 'is_home' ) && is_home() && ! is_front_page() ) {
			$post_id = max( 0, (int) get_option( 'page_for_posts', 0 ) );
		} elseif ( function_exists( 'get_queried_object' ) ) {
			$q = get_queried_object();
			if ( $q instanceof \WP_Term ) {
				$term_id = (int) $q->term_id;
			} elseif ( $q instanceof \WP_Post ) {
				$post_id = (int) $q->ID;
			}
		}

		$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$rel     = $this->router->get_canonical_relative_path( $req_uri );
		return TranslationRepo::build_page_key( $rel, $post_id, $term_id );
	}

	/**
	 * Safely apply per-page visual string translations across the entire rendered HTML document:
	 * - `<head>` `<title>` and SEO `<meta name="description"|"twitter:*" / property="og:*">`
	 * - All visible text nodes across `<header>`, `<nav>`, `<main>`, `<aside>`, `<footer>`, `<body>`
	 * - Translatable HTML attributes (`alt`, `title`, `placeholder`, `aria-label`, submit/button `value`)
	 *
	 * Strictly skips `<script>`, `<style>`, `<code>`, `<pre>`, `<svg>`, `<textarea>`, `<noscript>`,
	 * `#wpadminbar`, and `.mlbs-switcher` so Elementor, WooCommerce, and theme scripts stay 100% intact.
	 *
	 * @param string                $html               Full rendered HTML document.
	 * @param array<string, string> $map                Exact source text => translated text map.
	 * @param array<int, string>    $excluded_selectors Optional CSS selectors whose HTML blocks must stay untouched.
	 * @param array<int, string>    $attributes         Optional explicit translatable attributes registry override.
	 * @return string Transformed HTML.
	 */
	public static function apply_visual_strings_to_html( string $html, array $map, array $excluded_selectors = array(), array $attributes = array() ): string {
		if ( '' === trim( $html ) || empty( $map ) ) {
			return $html;
		}

		// Build normalized lookup table (strip ASCII + NBSP/zero-width edges, collapse internal spaces).
		$trim_unicode = static function ( string $val ): string {
			$cleaned = preg_replace( '/^[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+|[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+$/u', '', $val );
			return is_string( $cleaned ) ? $cleaned : trim( $val );
		};
		$norm_spaces = static function ( string $val ) use ( $trim_unicode ): string {
			$norm = preg_replace( '/[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+/u', ' ', $val );
			return $trim_unicode( is_string( $norm ) ? $norm : $val );
		};

		$exact_map = array();
		$norm_map  = array();
		foreach ( $map as $src => $tr ) {
			$src_t = $trim_unicode( (string) $src );
			$tr_s  = (string) $tr;
			if ( '' === $src_t || '' === $trim_unicode( $tr_s ) || $src_t === $trim_unicode( $tr_s ) ) {
				continue;
			}
			$exact_map[ $src_t ]             = $tr_s;
			$norm_map[ $norm_spaces( $src_t ) ] = $tr_s;
			$src_dec                         = $trim_unicode( html_entity_decode( $src_t, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			if ( '' !== $src_dec && $src_dec !== $src_t ) {
				$exact_map[ $src_dec ]                = $tr_s;
				$norm_map[ $norm_spaces( $src_dec ) ] = $tr_s;
			}
		}
		if ( empty( $exact_map ) ) {
			return $html;
		}

		$lookup = static function ( string $candidate ) use ( $exact_map, $norm_map, $trim_unicode, $norm_spaces ): ?string {
			$trimmed = $trim_unicode( $candidate );
			if ( '' === $trimmed ) {
				return null;
			}
			if ( isset( $exact_map[ $trimmed ] ) ) {
				return $exact_map[ $trimmed ];
			}
			$norm = $norm_spaces( $trimmed );
			return $norm_map[ $norm ] ?? null;
		};

		// 1. Protect raw blocks (scripts, styles, SVGs, iframes, objects, code, pre, noscript, template, canvas)
		//    with a per-call random token prefix so untrusted HTML can never collide with or spoof placeholders.
		$tokens           = array();
		$token_idx        = 0;
		$token_nonce      = bin2hex( random_bytes( 6 ) );
		$token_prefix     = '<!--__MLBS_PROT_' . $token_nonce . '_';
		$make_token       = static function ( string $block ) use ( &$tokens, &$token_idx, $token_prefix ): string {
			$placeholder            = $token_prefix . ( $token_idx++ ) . '__-->';
			$tokens[ $placeholder ] = $block;
			return $placeholder;
		};
		$combined_pattern = '/(<script\b[^>]*>[\s\S]*?<\/script>|<style\b[^>]*>[\s\S]*?<\/style>|<svg\b[^>]*>[\s\S]*?<\/svg>|<iframe\b[^>]*>[\s\S]*?<\/iframe>|<object\b[^>]*>[\s\S]*?<\/object>|<code\b[^>]*>[\s\S]*?<\/code>|<pre\b[^>]*>[\s\S]*?<\/pre>|<textarea\b[^>]*>[\s\S]*?<\/textarea>|<noscript\b[^>]*>[\s\S]*?<\/noscript>|<template\b[^>]*>[\s\S]*?<\/template>|<canvas\b[^>]*>[\s\S]*?<\/canvas>)/i';

		$html = preg_replace_callback(
			$combined_pattern,
			static function ( array $m ) use ( $make_token ): string {
				if ( 0 === stripos( $m[0], '<textarea' ) && 1 === preg_match( '/^(<textarea\b[^>]*>)([\s\S]*?)(<\/textarea>)$/is', $m[0], $ta ) ) {
					if ( '' === trim( $ta[2] ) ) {
						return $m[0];
					}
					return $ta[1] . $make_token( $ta[2] ) . $ta[3];
				}
				return $make_token( $m[0] );
			},
			$html
		) ?? $html;

		// 1.5. Losslessly shield `#wpadminbar`, `.mlbs-switcher`, `.notranslate`, `[data-no-translation]`, `[translate="no"]`
		//      and any user-configured CSS exclusion selectors using balanced tag depth scanning.
		$effective_selectors = array_values(
			array_unique(
				array_merge(
					array( '#wpadminbar', '.mlbs-switcher', '.notranslate', '[data-no-translation]', '[translate="no"]' ),
					array_filter( array_map( static fn( $s ): string => trim( (string) $s ), $excluded_selectors ) )
				)
			)
		);
		$html = self::shield_excluded_html_elements( $html, $effective_selectors, $tokens, $token_idx, $token_prefix );

		// 1.6. Shield remaining HTML comments (excluding our own nonce-scoped placeholders) so comment text is never translated.
		$html = preg_replace_callback(
			'/<!--[\s\S]*?-->/',
			static function ( array $cm ) use ( $make_token, $token_prefix ): string {
				if ( str_starts_with( $cm[0], $token_prefix ) ) {
					return $cm[0];
				}
				return $make_token( $cm[0] );
			},
			$html
		) ?? $html;

		// 2. Translate `<head>` `<title>` (decode WP wptexturize / esc_html entities like &#8211; &amp; first).
		$html = preg_replace_callback(
			'/(<title\b[^>]*>)([\s\S]*?)(<\/title>)/i',
			function ( array $m ) use ( $lookup ): string {
				$hit = $lookup( html_entity_decode( (string) $m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				return null !== $hit ? $m[1] . self::escape_plain_display( $hit ) . $m[3] : $m[0];
			},
			$html
		) ?? $html;

		// 3. Translate SEO `<meta>` tags (description, keywords, og:*, twitter:*).
		$meta_regex = '/<meta\s+(?:[^>"\']|"[^"]*"|\'[^\']*\')*(?<![\w:-])(?:name|property)=[\"\'](description|keywords|og:title|og:description|og:site_name|twitter:title|twitter:description)[\"\'](?:[^>"\']|"[^"]*"|\'[^\']*\')*>/i';
		$html       = preg_replace_callback(
			$meta_regex,
			function ( array $m ) use ( $lookup ): string {
				$tag = $m[0];
				return preg_replace_callback(
					'/(?<![\w:-])content=([\"\'])([\s\S]*?)\1/i',
					function ( array $cm ) use ( $lookup ): string {
						$hit = $lookup( html_entity_decode( $cm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
						return null !== $hit ? 'content=' . $cm[1] . self::escape_attr_display( $hit ) . $cm[1] : $cm[0];
					},
					$tag
				) ?? $tag;
			},
			$html
		) ?? $html;

		// 3.5. Translate merged inline HTML blocks (<p>, <li>, <h1>-<h6>, <blockquote>) BEFORE attribute/text-node rewrites,
		//      shielding replaced blocks immediately so Steps 4 & 5 never double-translate them.
		$has_html_keys = false;
		foreach ( $exact_map as $k => $_v ) {
			if ( str_contains( (string) $k, '<' ) ) {
				$has_html_keys = true;
				break;
			}
		}
		if ( $has_html_keys ) {
			$html = preg_replace_callback(
				'/<(p|li|h[1-6]|blockquote)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>((?:(?!<\1\b)[\s\S])*?)<\/\1>/iu',
				function ( array $bm ) use ( $lookup, $make_token ): string {
					$inner = $bm[3];
					if ( ! str_contains( $inner, '<' ) ) {
						return $bm[0];
					}
					$hit = $lookup( $inner );
					if ( null === $hit ) {
						$decoded_text = preg_replace_callback(
							'/(>|^)([^<]+)(<|$)/u',
							static fn( array $tm ): string => $tm[1] . html_entity_decode( $tm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) . $tm[3],
							$inner
						) ?? $inner;
						$hit = $lookup( $decoded_text );
					}
					if ( null === $hit && function_exists( 'wp_kses_post' ) ) {
						$hit = $lookup( wp_kses_post( $inner ) );
					}
					if ( null !== $hit ) {
						$safe_hit = function_exists( 'wp_kses_post' ) ? wp_kses_post( $hit ) : self::escape_plain_display( strip_tags( $hit ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
						return $make_token( '<' . $bm[1] . $bm[2] . '>' . $safe_hit . '</' . $bm[1] . '>' );
					}
					return $bm[0];
				},
				$html
			) ?? $html;
		}

		// 4. Translate safe registered HTML attributes (`alt`, `title`, `placeholder`, `aria-label`, `data-placeholder`, plus configured `aria-*`/`data-*` extras).
		$target_attrs = ! empty( $attributes )
			? self::sanitize_effective_attributes( $attributes )
			: self::get_translatable_attributes();
		usort(
			$target_attrs,
			static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a )
		);
		$attr_pattern = ! empty( $target_attrs )
			? '/(?<![\w:-])(' . implode( '|', array_map( static fn( string $a ): string => preg_quote( $a, '/' ), $target_attrs ) ) . ')=([\"\'])([\s\S]*?)\2/i'
			: '';

		$html = preg_replace_callback(
			'/<([a-zA-Z0-9\-]+)(\s+(?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/i',
			function ( array $m ) use ( $lookup, $attr_pattern ): string {
				$tag_name = strtolower( $m[1] );
				$attrs    = $m[2];

				// Translate strictly registered attributes with exact boundary check (prevents `data-foo-title` matching `title`).
				if ( '' !== $attr_pattern ) {
					$attrs = preg_replace_callback(
						$attr_pattern,
						function ( array $am ) use ( $lookup ): string {
							$raw_val = html_entity_decode( $am[3], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
							$hit     = $lookup( $raw_val );
							return null !== $hit ? $am[1] . '=' . $am[2] . self::escape_attr_display( $hit ) . $am[2] : $am[0];
						},
						$attrs
					) ?? $attrs;
				}

				// For <optgroup label="...">: translate group label attribute
				if ( 'optgroup' === $tag_name ) {
					$attrs = preg_replace_callback(
						'/(?<![\w:-])label=([\"\'])([\s\S]*?)\1/i',
						function ( array $lm ) use ( $lookup ): string {
							$raw_val = html_entity_decode( $lm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
							$hit     = $lookup( $raw_val );
							return null !== $hit ? 'label=' . $lm[1] . self::escape_attr_display( $hit ) . $lm[1] : $lm[0];
						},
						$attrs
					) ?? $attrs;
				}

				// For <img>: replace localized src / data-orig-src / data-litespeed-src / data-lazy-src / data-src and strip original srcset/sizes.
				if ( 'img' === $tag_name ) {
					$img_hit = null;
					foreach ( array( 'data-orig-src', 'data-litespeed-src', 'data-lazy-src', 'data-src', 'src' ) as $src_attr ) {
						if ( preg_match( '/(?<![\w:-])' . preg_quote( $src_attr, '/' ) . '=([\"\'])([\s\S]*?)\1/i', $attrs, $sm ) ) {
							$cand = html_entity_decode( $sm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
							$hit  = $lookup( $cand );
							if ( null === $hit && str_contains( $cand, '?' ) ) {
								$hit = $lookup( (string) strtok( $cand, '?' ) );
							}
							if ( null !== $hit ) {
								$img_hit = $hit;
								break;
							}
						}
					}
					if ( null !== $img_hit ) {
						$safe_img = self::escape_visual_url( $img_hit );
						if ( '' !== $safe_img ) {
							$attrs = preg_replace_callback(
								'/(?<![\w:-])(src|data-src|data-lazy-src|data-orig-src|data-litespeed-src)=([\"\'])[\s\S]*?\2/i',
								static fn( array $im ): string => $im[1] . '=' . $im[2] . $safe_img . $im[2],
								$attrs
							) ?? $attrs;
							$attrs = preg_replace( '/\s+(?<![\w:-])(?:srcset|sizes)=([\"\'])[\s\S]*?\1/i', '', $attrs ) ?? $attrs;
						}
					}
				}

				// For <a>: replace localized href if a visual link override exists (strictly enforcing URL protocol escaping).
				if ( 'a' === $tag_name && preg_match( '/(?<![\w:-])href=([\"\'])([\s\S]*?)\1/i', $attrs, $hm ) ) {
					$raw_href = html_entity_decode( $hm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
					$href_hit = $lookup( $raw_href );
					if ( null === $href_hit && ( str_contains( $raw_href, 'mlbs_live_preview' ) || str_contains( $raw_href, 'mlbs_live_editor' ) ) ) {
						$clean_href = (string) preg_replace( '/([?&])(?:mlbs_live_preview|mlbs_live_editor)=1(&|$)/i', '$1', $raw_href );
						$clean_href = rtrim( $clean_href, '?&' );
						$href_hit   = $lookup( $clean_href );
					}
					if ( null === $href_hit && str_contains( $raw_href, '%' ) ) {
						$href_hit = $lookup( rawurldecode( $raw_href ) );
					}
					if ( null !== $href_hit ) {
						$safe_href = self::escape_visual_url( $href_hit );
						if ( '' !== $safe_href ) {
							$attrs = preg_replace_callback(
								'/(?<![\w:-])href=([\"\'])[\s\S]*?\1/i',
								static fn( array $am ): string => 'href=' . $am[1] . $safe_href . $am[1],
								$attrs,
								1
							) ?? $attrs;
						}
					}
				}

				// For elements with inline CSS background / background-image: url(...): localize background image URL.
				if ( stripos( $attrs, 'url(' ) !== false ) {
					$attrs = preg_replace_callback(
						'/(?<![\w:-])style=([\"\'])([\s\S]*?)\1/i',
						function ( array $sm ) use ( $lookup ): string {
							$style_val = preg_replace_callback(
								'/(background(?:-image)?\s*:[^;]*?\burl\(\s*)([\"\']?)([^)\"\']+)\2(\s*\))/i',
								function ( array $bm ) use ( $lookup, $sm ): string {
									$raw_bg = html_entity_decode( trim( $bm[3] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
									$hit    = $lookup( $raw_bg );
									if ( null === $hit && str_contains( $raw_bg, '?' ) ) {
										$hit = $lookup( (string) strtok( $raw_bg, '?' ) );
									}
									if ( null === $hit ) {
										return $bm[0];
									}
									$inner_q = ( '"' === $sm[1] ) ? "'" : '"';
									$safe_bg = htmlspecialchars( self::escape_visual_css_url( $hit ), ENT_QUOTES, 'UTF-8' );
									if ( '' === $safe_bg ) {
										return $bm[0];
									}
									return $bm[1] . $inner_q . $safe_bg . $inner_q . $bm[4];
								},
								$sm[2]
							) ?? $sm[2];
							return 'style=' . $sm[1] . $style_val . $sm[1];
						},
						$attrs
					) ?? $attrs;
				}

				// For input submit/button/reset: translate value attribute
				if ( 'input' === $tag_name && preg_match( '/(?<![\w:-])type=[\"\'](submit|button|reset)[\"\']/i', $attrs ) ) {
					$attrs = preg_replace_callback(
						'/(?<![\w:-])value=([\"\'])([\s\S]*?)\1/i',
						function ( array $vm ) use ( $lookup ): string {
							$raw_val = html_entity_decode( $vm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
							$hit     = $lookup( $raw_val );
							return null !== $hit ? 'value=' . $vm[1] . self::escape_attr_display( $hit ) . $vm[1] : $vm[0];
						},
						$attrs
					) ?? $attrs;
				}

				return '<' . $m[1] . $attrs . '>';
			},
			$html
		) ?? $html;

		// 5. Translate text nodes between HTML tags (including leading/trailing fragments).
		$html = preg_replace_callback(
			'/(>|^)([^<]+)(<|$)/u',
			function ( array $m ) use ( $lookup ): string {
				$raw = $m[2];
				if ( '' === trim( $raw ) ) {
					return $m[0];
				}
				$hit = $lookup( html_entity_decode( $raw, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				if ( null !== $hit ) {
					preg_match( '/^(\s*)/u', $raw, $lm );
					preg_match( '/(\s*)$/u', $raw, $tm );
					$lead  = $lm[1] ?? '';
					$trail = $tm[1] ?? '';
					return $m[1] . $lead . self::escape_plain_display( $hit ) . $trail . $m[3];
				}
				return $m[0];
			},
			$html
		) ?? $html;

		// 6. Multi-pass restore of protected blocks so nested `<svg>`/`<script>` tokens inside
		//    `#wpadminbar`, `.mlbs-switcher`, `.notranslate`, or user-excluded wrappers are 100% restored.
		if ( ! empty( $tokens ) ) {
			for ( $pass = 0; $pass < 6 && str_contains( $html, $token_prefix ); ++$pass ) {
				$next = strtr( $html, $tokens );
				if ( $next === $html ) {
					break;
				}
				$html = $next;
			}
		}

		return $html;
	}

	/**
	 * Losslessly shield HTML elements matching simple CSS selectors (`.class`, `#id`, `[attr]`, `[attr="val"]`, `tag.class`)
	 * using balanced tag scanning without ever re-serializing HTML5 via DOMDocument.
	 *
	 * @param string                $html         Document HTML.
	 * @param array<int, string>    $selectors    CSS selector patterns.
	 * @param array<string, string> $tokens       Token map (by reference).
	 * @param int                   $token_idx    Running token counter (by reference).
	 * @param string                $token_prefix Nonce-scoped token prefix.
	 * @return string
	 */
	private static function shield_excluded_html_elements( string $html, array $selectors, array &$tokens, int &$token_idx, string $token_prefix = '<!--__MLBS_PROT_' ): string {
		if ( empty( $selectors ) || ! str_contains( $html, '<' ) ) {
			return $html;
		}

		// Build opening-tag matchers from simple selectors.
		$compiled = array();
		foreach ( $selectors as $sel ) {
			$s = trim( (string) $sel );
			if ( '' === $s ) {
				continue;
			}
			if ( 1 === preg_match( '/^([a-zA-Z0-9_-]*)\[([a-zA-Z0-9_-]+)(?:=[\"\']?([^\"\'\]]+)[\"\']?)?\]$/', $s, $m ) ) {
				$compiled[] = array(
					'kind' => 'attr',
					'tag'  => strtolower( $m[1] ),
					'name' => strtolower( $m[2] ),
					'val'  => isset( $m[3] ) ? strtolower( $m[3] ) : null,
				);
			} elseif ( 1 === preg_match( '/^([a-zA-Z0-9_-]*)\.([a-zA-Z0-9_-]+)$/', $s, $m ) ) {
				$compiled[] = array(
					'kind' => 'class',
					'tag'  => strtolower( $m[1] ),
					'val'  => $m[2],
				);
			} elseif ( 1 === preg_match( '/^([a-zA-Z0-9_-]*)#([a-zA-Z0-9_-]+)$/', $s, $m ) ) {
				$compiled[] = array(
					'kind' => 'id',
					'tag'  => strtolower( $m[1] ),
					'val'  => $m[2],
				);
			}
		}
		if ( empty( $compiled ) ) {
			return $html;
		}

		$void_tags = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr' );
		$out       = '';
		$cursor    = 0;
		$len       = strlen( $html );

		while ( $cursor < $len && preg_match( '/<([a-zA-Z][a-zA-Z0-9:-]*)(\s+(?:[^>"\']|"[^"]*"|\'[^\']*\')*)?>/s', $html, $tm, PREG_OFFSET_CAPTURE, $cursor ) ) {
			$tag_start = (int) $tm[0][1];
			$tag_full  = (string) $tm[0][0];
			$tag_name  = strtolower( (string) $tm[1][0] );
			$attrs     = (string) ( $tm[2][0] ?? '' );
			$after_tag = $tag_start + strlen( $tag_full );

			$matched = false;
			if ( '' !== $attrs ) {
				foreach ( $compiled as $rule ) {
					if ( '' !== $rule['tag'] && $rule['tag'] !== $tag_name ) {
						continue;
					}
					if ( 'class' === $rule['kind'] ) {
						if ( 1 === preg_match( '/(?<![\w:-])class\s*=\s*[\"\']([^\"\']*)[\"\']/i', $attrs, $cm ) ) {
							$cls_list = preg_split( '/\s+/', trim( $cm[1] ) ) ?: array();
							if ( in_array( $rule['val'], $cls_list, true ) ) {
								$matched = true;
								break;
							}
						}
					} elseif ( 'id' === $rule['kind'] ) {
						if ( 1 === preg_match( '/(?<![\w:-])id\s*=\s*[\"\']' . preg_quote( (string) $rule['val'], '/' ) . '[\"\']/i', $attrs ) ) {
							$matched = true;
							break;
						}
					} elseif ( 'attr' === $rule['kind'] ) {
						$an = preg_quote( (string) $rule['name'], '/' );
						if ( null === $rule['val'] ) {
							if ( 1 === preg_match( '/(?<![\w:-])' . $an . '(?:\s*=|\s|$)/i', $attrs ) ) {
								$matched = true;
								break;
							}
						} elseif ( 1 === preg_match( '/(?<![\w:-])' . $an . '\s*=\s*[\"\']?' . preg_quote( (string) $rule['val'], '/' ) . '[\"\']?(?:\s|$)/i', $attrs ) ) {
							$matched = true;
							break;
						}
					}
				}
			}

			if ( ! $matched ) {
				$out   .= substr( $html, $cursor, $after_tag - $cursor );
				$cursor = $after_tag;
				continue;
			}

			$out .= substr( $html, $cursor, $tag_start - $cursor );

			// Self-closing or void element: shield only this single tag.
			if ( in_array( $tag_name, $void_tags, true ) || str_ends_with( rtrim( $tag_full ), '/>' ) ) {
				$placeholder            = $token_prefix . ( $token_idx++ ) . '__-->';
				$tokens[ $placeholder ] = $tag_full;
				$out                   .= $placeholder;
				$cursor                 = $after_tag;
				continue;
			}

			// Balanced scan for matching closing </tag_name>.
			$depth   = 1;
			$pos     = $after_tag;
			$end_pos = $after_tag;
			$qtag    = preg_quote( $tag_name, '/' );
			while ( $depth > 0 && preg_match( '/<(\/?)' . $qtag . '(?:\s(?:[^>"\']|"[^"]*"|\'[^\']*\')*|\/)?>/is', $html, $nm, PREG_OFFSET_CAPTURE, $pos ) ) {
				$n_full = (string) $nm[0][0];
				$n_off  = (int) $nm[0][1];
				$pos    = $n_off + strlen( $n_full );
				if ( '/' === $nm[1][0] ) {
					--$depth;
					if ( 0 === $depth ) {
						$end_pos = $pos;
					}
				} elseif ( ! str_ends_with( rtrim( $n_full ), '/>' ) ) {
					++$depth;
				}
			}

			$block                  = substr( $html, $tag_start, $end_pos - $tag_start );
			$placeholder            = $token_prefix . ( $token_idx++ ) . '__-->';
			$tokens[ $placeholder ] = $block;
			$out                   .= $placeholder;
			$cursor                 = $end_pos;
		}

		if ( $cursor < $len ) {
			$out .= substr( $html, $cursor );
		}
		return $out;
	}

	/**
	 * Lookup translated field for a post (tries exact hash match first, then object-level fallback).
	 */
	private function lookup_post_field( int $post_id, string $field_key, string $source_text ): ?string {
		if ( $this->router->is_post_excluded( $post_id ) ) {
			return null;
		}
		$locale = $this->router->get_current_locale();
		$exact  = $this->translations->find_by_source( $source_text, $locale, 'post', $post_id, $field_key );
		if ( is_array( $exact ) && '' !== (string) $exact['translated_text'] ) {
			return (string) $exact['translated_text'];
		}

		$all = $this->translations->get_for_object( 'post', $post_id, $locale );
		if ( isset( $all[ $field_key ]['translated_text'] ) && '' !== (string) $all[ $field_key ]['translated_text'] ) {
			$tr_text = (string) $all[ $field_key ]['translated_text'];
			if (
				'post_content' === $field_key &&
				! empty( $all[ $field_key ]['source_hash'] ) &&
				$all[ $field_key ]['source_hash'] !== $this->translations->hash_text( $source_text )
			) {
				// Keep the existing translated text intact while preserving any newly added <img> / <a> links from source.
				return self::preserve_new_source_media_and_links( $source_text, $tr_text );
			}
			return $tr_text;
		}

		return null;
	}

	/**
	 * Inject newly added `<!-- wp:image -->` / `<figure><img ...></figure>` / `<img>` elements from `$source_html`
	 * into `$translated_html` when a post was edited to add images after its last translation.
	 *
	 * Keeps 100% of existing translated text intact while ensuring new images never vanish on secondary languages.
	 */
	public static function preserve_new_source_images( string $source_html, string $translated_html ): string {
		return self::preserve_new_source_media_and_links( $source_html, $translated_html );
	}

	/**
	 * Inject newly added `<!-- wp:image -->` / `<figure><img ...></figure>` / `<img>` elements AND
	 * newly added `<a href="...">` links from `$source_html` into `$translated_html` when a post was edited
	 * after its last translation.
	 *
	 * Keeps 100% of existing translated text intact while ensuring new images and links never vanish.
	 */
	public static function preserve_new_source_media_and_links( string $source_html, string $translated_html ): string {
		if ( '' === trim( $source_html ) || '' === trim( $translated_html ) ) {
			return $translated_html;
		}

		$total_src_len = max( 1, strlen( $source_html ) );
		$out           = $translated_html;

		// 1. Inject newly added images.
		if ( str_contains( $source_html, '<img' ) ) {
			$pattern = '/<!--\s*wp:image\b[^>]*-->[\s\S]*?<!--\s*\/wp:image\s*-->|<figure\b[^>]*>[\s\S]*?<img\b[^>]*>[\s\S]*?<\/figure>|<img\b[^>]*>/i';
			if ( preg_match_all( $pattern, $source_html, $matches, PREG_OFFSET_CAPTURE ) && ! empty( $matches[0] ) ) {
				foreach ( $matches[0] as $match ) {
					$block_html = $match[0];
					$offset     = (int) $match[1];
					if ( ! preg_match( '/(?<![\w:-])src=[\"\']([^\"\']+)[\"\']/i', $block_html, $sm ) ) {
						continue;
					}
					$img_src = trim( html_entity_decode( $sm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
					if ( '' === $img_src || '' === self::validate_visual_url( $img_src, false ) || str_contains( $out, $img_src ) ) {
						continue;
					}

					$ratio      = $offset / $total_src_len;
					$target_pos = (int) round( $ratio * strlen( $out ) );
					$insert_at  = null;

					if ( preg_match_all( '/(?:<\/(?:p|h[1-6]|figure|div|ul|ol|blockquote)>|<!--\s*\/wp:[^>]+-->)/i', $out, $ends, PREG_OFFSET_CAPTURE ) && ! empty( $ends[0] ) ) {
						$best_diff = PHP_INT_MAX;
						foreach ( $ends[0] as $em ) {
							$end_pos = (int) $em[1] + strlen( $em[0] );
							$diff    = abs( $end_pos - $target_pos );
							if ( $diff < $best_diff ) {
								$best_diff = $diff;
								$insert_at = $end_pos;
							}
						}
					}

					if ( null !== $insert_at ) {
						$out = substr( $out, 0, $insert_at ) . "\n\n" . $block_html . "\n\n" . substr( $out, $insert_at );
					} else {
						$out = $block_html . "\n\n" . $out;
					}
				}
			}
		}

		// 2. Sync newly added <a href="..."> links (e.g. <strong><a href="...">...</a></strong>) that are missing in `$out`.
		if ( str_contains( $source_html, '<a ' ) && preg_match_all( '/(<(strong|b|em|i)\b[^>]*>\s*)?(<a\b[^>]*?(?<![\w:-])href=([\"\'])([^\"\']+)\4[^>]*>)([\s\S]*?)(<\/a>)(\s*<\/\2>)?/i', $source_html, $link_matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
			foreach ( $link_matches as $lm ) {
				$href_raw = trim( html_entity_decode( (string) $lm[5][0], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				$href_dec = rawurldecode( $href_raw );
				if (
					'' === $href_raw ||
					'#' === $href_raw ||
					'' === self::validate_visual_url( $href_raw, false ) ||
					str_contains( $out, $href_raw ) ||
					( '' !== $href_dec && str_contains( $out, $href_dec ) )
				) {
					continue;
				}
				$link_open  = (string) $lm[3][0];
				$raw_inner  = (string) $lm[6][0];
				$link_text  = trim( wp_strip_all_tags( $raw_inner ) );
				$wrap_tag   = strtolower( (string) ( $lm[2][0] ?? '' ) );
				$src_offset = (int) $lm[0][1];
				$target_pos = (int) round( ( $src_offset / $total_src_len ) * strlen( $out ) );

				// Case A: Link wraps an inline tag like <strong><a href="...">text</a></strong>.
				if ( '' !== $wrap_tag && preg_match_all( '/<' . preg_quote( $wrap_tag, '/' ) . '\b[^>]*>([^<]+)<\/' . preg_quote( $wrap_tag, '/' ) . '>/i', $out, $wrap_hits, PREG_OFFSET_CAPTURE ) && ! empty( $wrap_hits[0] ) ) {
					$best_idx  = null;
					$best_diff = PHP_INT_MAX;
					foreach ( $wrap_hits[0] as $wi => $wh ) {
						$pos  = (int) $wh[1];
						$diff = abs( $pos - $target_pos );
						if ( $diff < $best_diff ) {
							$best_diff = $diff;
							$best_idx  = $wi;
						}
					}
					if ( null !== $best_idx ) {
						$full_match = (string) $wrap_hits[0][ $best_idx ][0];
						$full_pos   = (int) $wrap_hits[0][ $best_idx ][1];
						$inner_txt  = (string) $wrap_hits[1][ $best_idx ][0];
						$new_wrap   = str_replace( $inner_txt, $link_open . $inner_txt . '</a>', $full_match );
						$out        = substr( $out, 0, $full_pos ) . $new_wrap . substr( $out, $full_pos + strlen( $full_match ) );
						continue;
					}
				}

				// Case B: Exact anchor text still exists verbatim in `$out` outside an <a> tag.
				if ( '' !== $link_text && str_contains( $out, $link_text ) ) {
					$pos = strpos( $out, $link_text );
					if ( false !== $pos ) {
						$before = substr( $out, 0, $pos );
						// Ensure we are not inside an attribute or existing <a> tag.
						if ( ! preg_match( '/<a\b[^>]*>(?:(?!<\/a>).)*$/is', $before ) && ! preg_match( '/<[^>]*$/s', $before ) ) {
							$out = $before . $link_open . $link_text . '</a>' . substr( $out, $pos + strlen( $link_text ) );
						}
					}
				}
			}
		}

		return $out;
	}

	/**
	 * Detect whether an HTML fragment consists purely of non-translatable embed/code tags
	 * (such as Google Maps `<iframe>`, YouTube `<iframe>`, `<script>`, `<embed>`, `<object>`, `<style>`)
	 * with zero meaningful human prose outside them.
	 *
	 * @param string $html Raw HTML fragment.
	 * @return bool
	 */
	public static function is_pure_embed_html( string $html ): bool {
		if ( '' === trim( $html ) || 1 !== preg_match( '/<(?:iframe|embed|object|script|style)\b/i', $html ) ) {
			return false;
		}
		$stripped = preg_replace(
			array(
				'/<!--[\s\S]*?-->/',
				'/<script\b[^>]*>[\s\S]*?<\/script>/i',
				'/<style\b[^>]*>[\s\S]*?<\/style>/i',
				'/<iframe\b[^>]*>[\s\S]*?<\/iframe>/i',
				'/<object\b[^>]*>[\s\S]*?<\/object>/i',
				'/<embed\b[^>]*\/?>/i',
				'/<noscript\b[^>]*>[\s\S]*?<\/noscript>/i',
			),
			'',
			$html
		) ?? $html;
		$text = trim( function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $stripped ) : strip_tags( $stripped ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
		return '' === $text;
	}

	/**
	 * Extract verbatim source embed blocks (`<!-- wp:html -->` with embeds, `<!-- wp:embed -->`,
	 * standalone `<iframe>`, `<embed>`, `<object>`) and replace each with an inert slot comment
	 * `<!-- mlbs:src-embed:N -->` before sending HTML through AI + `wp_kses_post()`.
	 *
	 * Guarantees AI/translator/import DB rows still store ZERO `<iframe>`/`<script>` tags (100% T-01),
	 * while allowing render-time verbatim restoration strictly from WordPress's own source content.
	 *
	 * @param string $source_html Original WordPress post/widget HTML.
	 * @return array{html: string, embeds: array<int, string>}
	 */
	public static function replace_source_embeds_with_slots( string $source_html ): array {
		$embeds = array();
		if ( '' === trim( $source_html ) || ! str_contains( $source_html, '<' ) ) {
			return array(
				'html'   => $source_html,
				'embeds' => $embeds,
			);
		}

		$pattern = '/<!--\s*wp:html\b[^>]*-->[\s\S]*?<!--\s*\/wp:html\s*-->|<!--\s*wp:embed\b[^>]*-->[\s\S]*?<!--\s*\/wp:embed\s*-->|<iframe\b[^>]*>[\s\S]*?<\/iframe>|<object\b[^>]*>[\s\S]*?<\/object>|<embed\b[^>]*\/?>/i';

		$slotted = preg_replace_callback(
			$pattern,
			static function ( array $m ) use ( &$embeds ): string {
				$block = (string) $m[0];
				// Keep prose-only `<!-- wp:html -->` blocks translatable; slot ONLY embed/code-bearing ones.
				if (
					1 === preg_match( '/^<!--\s*wp:html\b/i', $block )
					&& 1 !== preg_match( '/<(?:iframe|script|style|embed|object|svg|form|video|audio)\b/i', $block )
				) {
					return $block;
				}
				$idx            = count( $embeds );
				$embeds[ $idx ] = $block;
				return '<!-- mlbs:src-embed:' . $idx . ' -->';
			},
			$source_html
		) ?? $source_html;

		return array(
			'html'   => $slotted,
			'embeds' => $embeds,
		);
	}

	/**
	 * Restore verbatim trusted embed blocks (`<!-- wp:html -->`, `<!-- wp:embed -->`, `<iframe>`,
	 * `<embed>`, `<object>`) strictly from WordPress's original `$source_html` into `$translated_html`
	 * after translation sanitization.
	 *
	 * Security invariants:
	 * - Never injects markup originating from AI, translators, or imports; EVERY restored byte comes
	 *   verbatim from `$source_html` (WordPress's own `wp_posts.post_content`, Elementor source, or admin widget).
	 * - For post/Elementor sources (`null !== $post_author_id`), requires `user_can_unfiltered_html( $post_author_id )`
	 *   (single-site Admin/Editor, Multisite Super Admin) and fails closed otherwise.
	 * - Auto-heals BOTH new translations (`<!-- mlbs:src-embed:N -->` slots) AND previously translated
	 *   posts whose Google Maps / YouTube embeds were stripped by `wp_kses_post()` or broken by opaque-origin `sandbox`.
	 *
	 * @param string $source_html    Original WordPress source HTML.
	 * @param string $translated_html Sanitized translated HTML.
	 * @param ?int   $post_author_id Post author ID for `unfiltered_html` gate (`null` for admin-only widgets).
	 * @return string
	 */
	public static function restore_source_embeds( string $source_html, string $translated_html, ?int $post_author_id = null ): string {
		if ( '' === trim( $source_html ) || '' === trim( $translated_html ) ) {
			return $translated_html;
		}
		if ( null !== $post_author_id && ! self::user_can_unfiltered_html( $post_author_id ) ) {
			return $translated_html;
		}

		$extracted = self::replace_source_embeds_with_slots( $source_html );
		$embeds    = $extracted['embeds'];
		if ( empty( $embeds ) ) {
			return $translated_html;
		}

		$out      = $translated_html;
		$restored = array();

		// 1. Exact slot replacement (`<!-- mlbs:src-embed:N -->`) produced by TranslationService.
		if ( str_contains( $out, 'mlbs:src-embed:' ) ) {
			$out = preg_replace_callback(
				'/<!--\s*mlbs:src-embed:(\d+)\s*-->/',
				static function ( array $m ) use ( $embeds, &$restored ): string {
					$idx = (int) $m[1];
					if ( isset( $embeds[ $idx ] ) ) {
						$restored[ $idx ] = true;
						return $embeds[ $idx ];
					}
					return '';
				},
				$out
			) ?? $out;
		}

		// 2. Auto-heal existing ALREADY-translated posts where `wp_kses_post()` emptied `<!-- wp:html -->...<!-- /wp:html -->`.
		$src_wp_html_blocks = array();
		foreach ( $embeds as $idx => $eb ) {
			if ( empty( $restored[ $idx ] ) && 1 === preg_match( '/^<!--\s*wp:html\b/i', $eb ) ) {
				$src_wp_html_blocks[] = array(
					'idx'   => $idx,
					'block' => $eb,
				);
			}
		}
		if ( ! empty( $src_wp_html_blocks ) && str_contains( strtolower( $out ), 'wp:html' ) ) {
			$wp_html_cursor = 0;
			$out            = preg_replace_callback(
				'/<!--\s*wp:html\b[^>]*-->([\s\S]*?)<!--\s*\/wp:html\s*-->/i',
				static function ( array $hm ) use ( $src_wp_html_blocks, &$wp_html_cursor, &$restored ): string {
					if ( ! isset( $src_wp_html_blocks[ $wp_html_cursor ] ) ) {
						return $hm[0];
					}
					$inner = (string) $hm[1];
					if ( '' === trim( $inner ) || 1 !== preg_match( '/<(?:iframe|script|style|embed|object|svg|form|video|audio)\b/i', $inner ) ) {
						$pick                   = $src_wp_html_blocks[ $wp_html_cursor++ ];
						$restored[ $pick['idx'] ] = true;
						return $pick['block'];
					}
					++$wp_html_cursor;
					return $hm[0];
				},
				$out
			) ?? $out;
		}

		// 3. Upgrade any sandbox-restricted `<iframe>` in `$out` back to its verbatim original `<iframe ...>`
		//    STRICTLY when that exact `src` URL exists verbatim in `$source_html` (fixes Google Maps Embed opaque-origin errors
		//    while leaving newly added manual iframes strictly sandboxed per T-01).
		$src_iframes_by_url = array();
		if ( preg_match_all( '/<iframe\b[^>]*>[\s\S]*?<\/iframe>/i', $source_html, $src_if_matches ) ) {
			foreach ( $src_if_matches[0] as $src_iframe ) {
				if ( 1 === preg_match( '/(?<![\w:-])src\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $src_iframe, $sm ) ) {
					$u = trim( html_entity_decode( (string) ( '' !== $sm[1] ? $sm[1] : $sm[2] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
					if ( '' !== $u && ! isset( $src_iframes_by_url[ $u ] ) ) {
						$src_iframes_by_url[ $u ] = $src_iframe;
					}
				}
			}
		}
		if ( ! empty( $src_iframes_by_url ) && str_contains( strtolower( $out ), '<iframe' ) ) {
			$out = preg_replace_callback(
				'/<iframe\b[^>]*>[\s\S]*?<\/iframe>/i',
				static function ( array $im ) use ( $src_iframes_by_url ): string {
					if ( 1 === preg_match( '/(?<![\w:-])src\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $im[0], $sm ) ) {
						$u = trim( html_entity_decode( (string) ( '' !== $sm[1] ? $sm[1] : $sm[2] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
						if ( isset( $src_iframes_by_url[ $u ] ) ) {
							return $src_iframes_by_url[ $u ];
						}
					}
					return $im[0];
				},
				$out
			) ?? $out;
		}

		// 4. Proportional fallback insertion for any remaining source embeds completely stripped from `$out`
		//    (covers Classic Editor or previously translated posts without empty `wp:html` wrappers).
		$total_src_len = max( 1, strlen( $source_html ) );
		foreach ( $embeds as $idx => $embed_block ) {
			if ( ! empty( $restored[ $idx ] ) ) {
				continue;
			}
			// Skip if already present verbatim or by matching iframe/embed `src`.
			if ( str_contains( $out, $embed_block ) ) {
				continue;
			}
			if ( 1 === preg_match( '/(?<![\w:-])src\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $embed_block, $esm ) ) {
				$raw_u = trim( (string) ( '' !== $esm[1] ? $esm[1] : $esm[2] ) );
				$dec_u = trim( html_entity_decode( $raw_u, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				if ( ( '' !== $raw_u && str_contains( $out, $raw_u ) ) || ( '' !== $dec_u && str_contains( $out, $dec_u ) ) ) {
					continue;
				}
			}

			$src_pos    = strpos( $source_html, $embed_block );
			$ratio      = false !== $src_pos ? ( $src_pos / $total_src_len ) : 1.0;
			$target_pos = (int) round( $ratio * strlen( $out ) );
			$insert_at  = null;

			if ( preg_match_all( '/(?:<\/(?:p|h[1-6]|figure|div|ul|ol|blockquote|section)>|<!--\s*\/wp:[^>]+-->)/i', $out, $ends, PREG_OFFSET_CAPTURE ) && ! empty( $ends[0] ) ) {
				$best_diff = PHP_INT_MAX;
				foreach ( $ends[0] as $em ) {
					$end_pos = (int) $em[1] + strlen( $em[0] );
					$diff    = abs( $end_pos - $target_pos );
					if ( $diff < $best_diff ) {
						$best_diff = $diff;
						$insert_at = $end_pos;
					}
				}
			}

			if ( null !== $insert_at ) {
				$out = substr( $out, 0, $insert_at ) . "\n\n" . $embed_block . "\n\n" . substr( $out, $insert_at );
			} else {
				$out .= "\n\n" . $embed_block;
			}
		}

		return $out;
	}

	/**
	 * Safely escape a translated URL for an HTML attribute (href/src).
	 *
	 * @param string $raw_url Raw translated URL.
	 * @return string Escaped safe URL, or empty string if rejected.
	 */
	public static function escape_visual_url( string $raw_url ): string {
		$trimmed = self::validate_visual_url( $raw_url, false );
		if ( '' === $trimmed ) {
			return '';
		}
		if ( function_exists( 'esc_url' ) ) {
			return (string) esc_url( $trimmed );
		}
		return htmlspecialchars( $trimmed, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Validate and CSS-string-escape a translated URL used inside `url("...")`.
	 * This is intentionally separate from HTML attribute escaping: CSS uses
	 * backslash escapes, while `esc_url()`/HTML entities do not protect CSS
	 * delimiters such as quotes, parentheses, and backslashes.
	 */
	public static function escape_visual_css_url( string $raw_url ): string {
		$trimmed = self::validate_visual_url( $raw_url, true );
		if ( '' === $trimmed ) {
			return '';
		}

		$escaped = '';
		$length  = strlen( $trimmed );
		for ( $i = 0; $i < $length; $i++ ) {
			$char = $trimmed[ $i ];
			$ord  = ord( $char );
			if ( 0x20 === $ord || 0x09 === $ord || 0x0b === $ord || 0x0c === $ord ) {
				$escaped .= '\\' . strtoupper( dechex( $ord ) ) . ' ';
				continue;
			}
			if ( '"' === $char || "'" === $char || '\\' === $char || '(' === $char || ')' === $char ) {
				$escaped .= '\\' . $char;
				continue;
			}
			$escaped .= $char;
		}
		return $escaped;
	}

	/**
	 * Validate a visual URL against context-specific protocol and character rules.
	 */
	private static function validate_visual_url( string $raw_url, bool $css_context ): string {
		$trimmed = trim( $raw_url );
		if ( '' === $trimmed || preg_match( '/[\x00-\x1f\x7f]/', $trimmed ) ) {
			return '';
		}
		// Encoded controls can become delimiters after browser URL decoding.
		if ( preg_match( '/%(?:0[0-9a-f]|1[0-9a-f]|7f)/i', $trimmed ) ) {
			return '';
		}

		$scheme_probe = strtolower( rawurldecode( preg_replace( '/[\x00-\x20\x7f]+/', '', $trimmed ) ?? '' ) );
		if ( preg_match( '/^(?:javascript|vbscript|data|file|filesystem|blob):/i', $scheme_probe ) ) {
			return '';
		}
		if ( preg_match( '/^([a-z][a-z0-9+.-]*):/i', $scheme_probe, $match ) ) {
			$allowed = $css_context ? array( 'http', 'https' ) : array( 'http', 'https', 'mailto', 'tel' );
			if ( ! in_array( strtolower( $match[1] ), $allowed, true ) ) {
				return '';
			}
		}
		if ( $css_context && preg_match( '/^(?:mailto|tel):/i', $scheme_probe ) ) {
			return '';
		}
		if ( $css_context && preg_match( '/["\'`<>]/', $trimmed ) ) {
			return '';
		}
		// A backslash is escaped for CSS below; reject it in HTML attributes because
		// browser URL parsers may treat it as a path separator.
		if ( ! $css_context && str_contains( $trimmed, '\\' ) ) {
			return '';
		}
		if ( ! str_starts_with( $trimmed, '/' ) && ! str_starts_with( $trimmed, '#' ) && ! str_starts_with( $trimmed, '?' ) && ! str_starts_with( $trimmed, '//' ) && ! preg_match( '/^[a-z][a-z0-9+.-]*:/i', $trimmed ) && preg_match( '/^[\s"\']/', $trimmed ) ) {
			return '';
		}
		return $trimmed;
	}

	/**
	 * Validate a translated image/link URL submitted via REST before database storage.
	 * Rejects unsafe schemes (`javascript:`, `data:`, etc.), backslashes, encoded/raw
	 * controls, and attribute/CSS break-out characters (`"`, `'`, `` ` ``, `<`, `>`).
	 */
	public static function validate_rest_visual_url( string $raw_url, bool $image_only = false ): string {
		$trimmed = self::validate_visual_url( $raw_url, false );
		if ( '' === $trimmed || preg_match( '/["\'`<>]/', $trimmed ) ) {
			return '';
		}
		if ( $image_only ) {
			$scheme_probe = strtolower( rawurldecode( preg_replace( '/[\x00-\x20\x7f]+/', '', $trimmed ) ?? '' ) );
			if ( preg_match( '/^(?:mailto|tel):/i', $scheme_probe ) ) {
				return '';
			}
		}
		return function_exists( 'esc_url_raw' )
			? (string) esc_url_raw( $trimmed, $image_only ? array( 'http', 'https' ) : array( 'http', 'https', 'mailto', 'tel' ) )
			: $trimmed;
	}

	/**
	 * Check whether the specified user (or current logged-in user when null) holds WordPress `unfiltered_html`.
	 *
	 * On single-site WordPress this reflects Administrators/Editors (unless `DISALLOW_UNFILTERED_HTML` is set).
	 * On WordPress Multisite this returns true strictly for Super Admins and false for site admins / lower roles.
	 *
	 * @param ?int $user_id Optional explicit WordPress user ID (null = current authenticated user).
	 * @return bool
	 */
	public static function user_can_unfiltered_html( ?int $user_id = null ): bool {
		if ( null !== $user_id ) {
			if ( $user_id <= 0 || ! function_exists( 'user_can' ) ) {
				return false;
			}
			return user_can( $user_id, 'unfiltered_html' );
		}
		if ( ! function_exists( 'current_user_can' ) ) {
			return false;
		}
		if ( function_exists( 'is_user_logged_in' ) && ! is_user_logged_in() ) {
			return false;
		}
		return current_user_can( 'unfiltered_html' );
	}

	/**
	 * Sanitize manually authored secondary-language post/excerpt HTML based on the saving user's `unfiltered_html` capability.
	 *
	 * - Users WITH `unfiltered_html` (single-site Administrators/Editors, Multisite Super Admins):
	 *   sanitized with the expanded allowlist in `sanitize_secondary_html()` (`https://`-only sandboxed `<iframe>`,
	 *   HTML form controls, and safe geometric SVG elements; `<script>`, `<style>`, `on*`, `srcdoc`, and `<foreignObject>` blocked).
	 * - Users WITHOUT `unfiltered_html` (Translators, Authors, Contributors, Multisite Site Admins, anonymous):
	 *   sanitized strictly with `wp_kses_post()` (strips `<iframe>`, `<form>`, `<input>`, `<select>`, `<textarea>`, `<button>`, `<svg>`).
	 *
	 * External AI API responses and imported catalogs MUST NEVER use this helper; they always pass through `wp_kses_post()`.
	 *
	 * @param string $html    Raw translated HTML supplied by a human editor.
	 * @param ?int   $user_id Optional explicit saving user ID (null = current authenticated user).
	 * @return string Sanitized HTML safe for persistence.
	 */
	public static function sanitize_secondary_html_for_user( string $html, ?int $user_id = null ): string {
		if ( '' === $html ) {
			return '';
		}
		if ( self::user_can_unfiltered_html( $user_id ) ) {
			return self::sanitize_secondary_html( $html );
		}
		return function_exists( 'wp_kses_post' )
			? wp_kses_post( $html )
			: strip_tags( $html ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Pre-WP unit test fallback only.
	}

	/**
	 * Sanitize secondary-language post content, post excerpts, and `[mlbs_lang]` shortcodes
	 * using an explicit expanded `wp_kses()` allowlist (`https://`-only sandboxed `<iframe>`,
	 * HTML form controls, and safe geometric SVG elements).
	 *
	 * Security boundary:
	 * - On write/save paths, call `sanitize_secondary_html_for_user()` so this expanded allowlist is
	 *   granted ONLY to users who hold WordPress `unfiltered_html`; users without `unfiltered_html`,
	 *   external AI API outputs, and imported translations ALWAYS use `wp_kses_post()`.
	 * - On render paths (`filter_post_content`, `filter_post_excerpt`, `Switcher::conditional_lang_shortcode`),
	 *   this method acts as a visitor-independent second defense-in-depth layer: it never inspects or
	 *   expands allowlists based on the visitor's capabilities, strips `<script>`, `<style>`, `on*`,
	 *   `srcdoc`, and `<foreignObject>`, enforces `https://`-only iframe sources, and guarantees a
	 *   safe `sandbox` attribute (never pairing `allow-same-origin` with `allow-scripts`).
	 * - Never used for Gettext catalogs or visual string replacements.
	 *
	 * @param string $html Translated post/excerpt/shortcode HTML.
	 * @return string Sanitized HTML safe for storage (for `unfiltered_html` authors) and output.
	 */
	public static function sanitize_secondary_html( string $html ): string {
		if ( '' === $html ) {
			return '';
		}
		if ( ! function_exists( 'wp_kses' ) || ! function_exists( 'wp_kses_allowed_html' ) ) {
			return function_exists( 'wp_kses_post' )
				? wp_kses_post( $html )
				: strip_tags( $html ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Pre-WP unit test fallback only.
		}

		$allowed = wp_kses_allowed_html( 'post' );

		// Safe embedded frames: strictly https:// sources verified below (never srcdoc or event handlers).
		$allowed['iframe'] = array(
			'src'             => true,
			'width'           => true,
			'height'          => true,
			'title'           => true,
			'name'            => true,
			'id'              => true,
			'class'           => true,
			'frameborder'     => true,
			'allow'           => true,
			'allowfullscreen' => true,
			'loading'         => true,
			'referrerpolicy'  => true,
			'sandbox'         => true,
		);

		// Safe HTML form controls without inline event handlers or `formaction` URL overrides.
		$form_common       = array(
			'id'           => true,
			'class'        => true,
			'name'         => true,
			'disabled'     => true,
			'required'     => true,
			'readonly'     => true,
			'aria-label'   => true,
			'aria-hidden'  => true,
			'data-*'       => true,
		);
		$allowed['form']     = array_merge(
			$form_common,
			array(
				'action'     => true,
				'method'     => true,
				'enctype'    => true,
				'target'     => true,
				'novalidate' => true,
				'role'       => true,
			)
		);
		$allowed['label']    = array_merge( $form_common, array( 'for' => true ) );
		$allowed['input']    = array_merge(
			$form_common,
			array(
				'type'         => true,
				'value'        => true,
				'placeholder'  => true,
				'checked'      => true,
				'min'          => true,
				'max'          => true,
				'step'         => true,
				'minlength'    => true,
				'maxlength'    => true,
				'pattern'      => true,
				'autocomplete' => true,
				'size'         => true,
				'multiple'     => true,
				'accept'       => true,
			)
		);
		$allowed['textarea'] = array_merge(
			$form_common,
			array(
				'rows'        => true,
				'cols'        => true,
				'placeholder' => true,
				'minlength'   => true,
				'maxlength'   => true,
				'wrap'        => true,
			)
		);
		$allowed['select']   = array_merge(
			$form_common,
			array(
				'multiple' => true,
				'size'     => true,
			)
		);
		$allowed['option']   = array(
			'value'    => true,
			'selected' => true,
			'disabled' => true,
			'label'    => true,
		);
		$allowed['optgroup'] = array(
			'label'    => true,
			'disabled' => true,
		);
		$allowed['button']   = array_merge(
			$form_common,
			array(
				'type'  => true,
				'value' => true,
			)
		);
		$allowed['fieldset'] = $form_common;
		$allowed['legend']   = array(
			'id'    => true,
			'class' => true,
		);

		// Basic geometric inline SVG tags (excludes <script>, <style>, <foreignObject>, and animation tags).
		$svg_common = array(
			'id'              => true,
			'class'           => true,
			'fill'            => true,
			'fill-rule'       => true,
			'clip-rule'       => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'opacity'         => true,
			'transform'       => true,
			'aria-hidden'     => true,
			'aria-label'      => true,
			'role'            => true,
		);
		$allowed['svg']      = array_merge(
			$svg_common,
			array(
				'xmlns'               => true,
				'viewbox'             => true,
				'width'               => true,
				'height'              => true,
				'preserveaspectratio' => true,
				'focusable'           => true,
			)
		);
		$allowed['g']        = $svg_common;
		$allowed['defs']     = array( 'id' => true );
		$allowed['symbol']   = array(
			'id'      => true,
			'viewbox' => true,
		);
		$allowed['title']    = array( 'id' => true );
		$allowed['desc']     = array( 'id' => true );
		$allowed['path']     = array_merge( $svg_common, array( 'd' => true ) );
		$allowed['circle']   = array_merge(
			$svg_common,
			array(
				'cx' => true,
				'cy' => true,
				'r'  => true,
			)
		);
		$allowed['ellipse']  = array_merge(
			$svg_common,
			array(
				'cx' => true,
				'cy' => true,
				'rx' => true,
				'ry' => true,
			)
		);
		$allowed['rect']     = array_merge(
			$svg_common,
			array(
				'x'      => true,
				'y'      => true,
				'rx'     => true,
				'ry'     => true,
				'width'  => true,
				'height' => true,
			)
		);
		$allowed['line']     = array_merge(
			$svg_common,
			array(
				'x1' => true,
				'y1' => true,
				'x2' => true,
				'y2' => true,
			)
		);
		$allowed['polygon']  = array_merge( $svg_common, array( 'points' => true ) );
		$allowed['polyline'] = array_merge( $svg_common, array( 'points' => true ) );

		$cleaned = wp_kses( $html, $allowed, array( 'http', 'https', 'mailto', 'tel' ) );

		// Strictly enforce HTTPS-only sources and a mandatory safe `sandbox` attribute on every <iframe>.
		if ( str_contains( strtolower( $cleaned ), '<iframe' ) ) {
			$cleaned = preg_replace_callback(
				'/<iframe\b([^>]*)>([\s\S]*?<\/iframe>)?/i',
				static function ( array $m ): string {
					$attrs = (string) ( $m[1] ?? '' );
					$tail  = (string) ( $m[2] ?? '' );
					$open  = self::sanitize_iframe_open_tag( $attrs );
					if ( '' === $open ) {
						return '';
					}
					return $open . ( '' !== $tail ? $tail : '</iframe>' );
				},
				$cleaned
			) ?? $cleaned;
		}

		return $cleaned;
	}

	/**
	 * Validate an `<iframe>` opening tag's `src` (`https://` only) and enforce a safe `sandbox` attribute.
	 *
	 * Uses WordPress Core's HTML5 `WP_HTML_Tag_Processor` when available so attribute values (such as
	 * `title="Code sandbox preview"` or single-quoted attributes) are never misparsed as attribute names,
	 * with a full attribute-tokenizer fallback (`PREG_UNMATCHED_AS_NULL`) for standalone unit test runs.
	 *
	 * @param string $attrs Raw attribute string inside `<iframe ...>`.
	 * @return string Sanitized `<iframe ... sandbox="...">` opening tag, or empty string if rejected.
	 */
	private static function sanitize_iframe_open_tag( string $attrs ): string {
		if ( class_exists( '\WP_HTML_Tag_Processor' ) ) {
			$proc = new \WP_HTML_Tag_Processor( '<iframe' . $attrs . '></iframe>' );
			if ( ! $proc->next_tag( 'iframe' ) ) {
				return '';
			}
			$src = $proc->get_attribute( 'src' );
			if ( ! is_string( $src ) || 1 !== preg_match( '/^https:\/\/[^\s"\'<>]+$/i', trim( $src ) ) ) {
				return '';
			}
			$raw_sandbox = $proc->get_attribute( 'sandbox' );
			if ( null === $raw_sandbox ) {
				$proc->set_attribute( 'sandbox', self::normalize_iframe_sandbox_tokens( null ) );
			} elseif ( true === $raw_sandbox ) {
				$proc->set_attribute( 'sandbox', '' );
			} else {
				$proc->set_attribute( 'sandbox', self::normalize_iframe_sandbox_tokens( (string) $raw_sandbox ) );
			}
			$updated = $proc->get_updated_html();
			return str_ends_with( strtolower( $updated ), '</iframe>' )
				? substr( $updated, 0, -9 )
				: $updated;
		}

		if ( 1 !== preg_match( '/(?<![\w:-])src\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))/i', $attrs, $sm, PREG_UNMATCHED_AS_NULL ) ) {
			return '';
		}
		$raw_src = (string) ( $sm[1] ?? $sm[2] ?? $sm[3] ?? '' );
		$src     = html_entity_decode( trim( $raw_src ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( 1 !== preg_match( '/^https:\/\/[^\s"\'<>]+$/i', $src ) ) {
			return '';
		}
		$safe_attrs = self::enforce_iframe_sandbox_attribute( $attrs );
		return '<iframe' . $safe_attrs . '>';
	}

	/**
	 * Normalize an `<iframe>` `sandbox` attribute token string.
	 *
	 * - `null` (attribute absent): returns `'allow-scripts allow-popups allow-forms'`.
	 * - `''` (boolean `sandbox` or `sandbox=""`): returns `''` (strictest HTML5 sandbox).
	 * - Non-empty string: keeps only allowlisted HTML5 sandbox tokens and ALWAYS strips
	 *   `allow-same-origin` whenever `allow-scripts` is also present.
	 *
	 * @param ?string $raw_value Decoded sandbox attribute value, or null when attribute was absent.
	 * @return string Normalized safe sandbox attribute value.
	 */
	private static function normalize_iframe_sandbox_tokens( ?string $raw_value ): string {
		if ( null === $raw_value ) {
			return 'allow-scripts allow-popups allow-forms';
		}
		$trimmed = trim( $raw_value );
		if ( '' === $trimmed ) {
			return '';
		}

		$allowed_tokens = array(
			'allow-downloads',
			'allow-forms',
			'allow-modals',
			'allow-orientation-lock',
			'allow-pointer-lock',
			'allow-popups',
			'allow-presentation',
			'allow-same-origin',
			'allow-scripts',
		);

		$tokens = array();
		foreach ( preg_split( '/\s+/', strtolower( $trimmed ) ) ?: array() as $tok ) {
			if ( in_array( $tok, $allowed_tokens, true ) && ! in_array( $tok, $tokens, true ) ) {
				$tokens[] = $tok;
			}
		}

		if ( in_array( 'allow-scripts', $tokens, true ) && in_array( 'allow-same-origin', $tokens, true ) ) {
			$tokens = array_values(
				array_filter(
					$tokens,
					static fn( string $t ): bool => 'allow-same-origin' !== $t
				)
			);
		}

		return implode( ' ', $tokens );
	}

	/**
	 * Standalone attribute-tokenizing fallback when `WP_HTML_Tag_Processor` is unavailable.
	 *
	 * Tokenizes real HTML attributes sequentially so words inside other attribute values
	 * (e.g. `title="Code sandbox preview"`) are never mistaken for a `sandbox` attribute.
	 *
	 * @param string $attrs Raw attribute string inside `<iframe ...>`.
	 * @return string Normalized attribute string guaranteed to include a safe `sandbox="..."`.
	 */
	private static function enforce_iframe_sandbox_attribute( string $attrs ): string {
		$has_sandbox = false;
		$sandbox_raw = '';
		$kept_parts  = array();

		$clean_attrs = rtrim( preg_replace( '/\/\s*$/', '', $attrs ) ?? $attrs );
		if ( preg_match_all( '/([a-zA-Z_:][a-zA-Z0-9_.:-]*)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?/s', $clean_attrs, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL ) ) {
			foreach ( $matches as $match ) {
				$name = strtolower( (string) $match[1] );
				if ( 'sandbox' === $name ) {
					$has_sandbox = true;
					$val         = $match[2] ?? $match[3] ?? $match[4] ?? '';
					$decoded     = html_entity_decode( trim( (string) $val ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
					if ( '' !== $decoded ) {
						$sandbox_raw .= ( '' === $sandbox_raw ? '' : ' ' ) . $decoded;
					}
					continue;
				}
				$kept_parts[] = (string) $match[0];
			}
		}

		$sandbox_val = self::normalize_iframe_sandbox_tokens( $has_sandbox ? $sandbox_raw : null );
		$escaped     = function_exists( 'esc_attr' )
			? esc_attr( $sandbox_val )
			: htmlspecialchars( $sandbox_val, ENT_QUOTES, 'UTF-8' );

		$prefix = ! empty( $kept_parts ) ? ' ' . implode( ' ', $kept_parts ) : '';
		return $prefix . ' sandbox="' . $escaped . '"';
	}

	private static function escape_plain_display( string $text ): string {
		return function_exists( 'esc_html' )
			? esc_html( $text )
			: htmlspecialchars( $text, ENT_QUOTES, 'UTF-8', false );
	}

	private static function escape_attr_display( string $text ): string {
		return function_exists( 'esc_attr' )
			? esc_attr( $text )
			: htmlspecialchars( $text, ENT_QUOTES, 'UTF-8', false );
	}
}
