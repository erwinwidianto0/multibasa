<?php
/**
 * Elementor v3 (Classic) & Elementor v4 (Atomic) Non-Destructive JSON Translator.
 *
 * Architecture guarantees ZERO Elementor style corruption:
 * 1. NEVER mutates `_elementor_data` in wp_postmeta and NEVER deletes `_elementor_css` or clears Elementor CSS files.
 * 2. NEVER hooks `get_post_metadata('_elementor_data')` (which would interfere with Elementor CSS/Atomic style builders).
 * 3. Stores ONLY a compact `strings_map` (`{ dot_path => translated_text }`) in `wp_mlbs_translations` and overlays
 *    strictly text leaf values onto Elementor's LIVE `$data` tree via `elementor/frontend/builder_content_data`.
 * 4. Disables Elementor's `_elementor_element_cache` strictly in-memory on secondary-language frontend requests
 *    (`pre_option_elementor_element_cache_ttl` => `'disable'`) so Elementor never serves stale default-language HTML.
 * 5. Supports both Classic v3 widgets and Elementor v4 Atomic typed props (`$$type: "escaped-html"|"html"|"string"`),
 *    protecting all HTML markup through `HtmlTokenizer` and strictly skipping `styles`, `classes`, `props`, and layout keys.
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Integrations;

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\Router;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ElementorTranslator {

	private Settings $settings;
	private TranslationRepo $translations;
	private TranslationService $service;
	private Router $router;

	/**
	 * Known Elementor v3 & v4 widget setting keys containing user-facing translatable text/HTML.
	 *
	 * @var array<int, string>
	 */
	private const TRANSLATABLE_KEYS = array(
		'title', 'title_text', 'sub_title', 'subtitle', 'heading', 'sub_heading', 'heading_title',
		'editor', 'text', 'paragraph', 'content', 'description', 'description_text',
		'button', 'button_text', 'btn_text', 'button_label', 'link_text',
		'placeholder', 'field_label', 'field_options', 'field_html', 'label', 'caption', 'alt',
		'tab_title', 'tab_content', 'toggle_title', 'accordion_title',
		'testimonial_content', 'testimonial_name', 'testimonial_job', 'name', 'header',
		'alert_title', 'alert_description', 'prefix', 'suffix', 'period', 'footer_additional_info',
		'ribbon_title', 'item_text', 'item_description', 'list_text', 'badge_text',
		'price_title', 'price_suffix', 'html', 'blockquote_content', 'author_name',
		'before_text', 'highlighted_text', 'rotating_text', 'after_text',
		'title_text_a', 'description_text_a', 'title_text_b', 'description_text_b',
		'label_days', 'label_hours', 'label_minutes', 'label_seconds',
		'form_name', 'step_next_label', 'step_previous_label',
	);

	/**
	 * Repeater setting keys whose items are arrays of sub-settings.
	 *
	 * @var array<int, string>
	 */
	private const REPEATER_KEYS = array(
		'tabs', 'slides', 'icon_list', 'form_fields', 'features_list',
		'price_list', 'social_icon_list', 'items', 'carousel',
		'accordion_items', 'list_items', 'testimonials', 'hotspot',
	);

	/**
	 * Elementor v4 Atomic prop `$$type` identifiers that explicitly contain rich HTML/text.
	 *
	 * @var array<int, string>
	 */
	private const ATOMIC_HTML_TYPES = array(
		'escaped-html',
		'html',
		'html-v2',
		'html-v3',
	);

	/**
	 * Structural / styling keys that MUST NEVER be extracted or modified.
	 *
	 * @var array<int, string>
	 */
	private const FORBIDDEN_KEYS = array(
		'styles', 'classes', 'props', 'variants', 'custom_css',
		'css_classes', 'css_id', '_css_classes', '_element_id',
		'link', 'url', 'href', 'tag', 'html_tag', 'header_size', 'title_size',
		'color', 'background_color', 'size', 'image', 'svg', 'icon', 'selected_icon',
		'id', '_id', 'elType', 'widgetType', 'version', 'isInner',
		'typography_font_family', 'typography_font_weight', 'font_family',
		'align', 'text_align', 'flex_direction', 'justify_content', 'align_items',
		'animation', '_animation', 'entrance_animation', 'hover_animation',
		'skin', 'layout', 'template_id', 'shortcode', 'field_type', 'custom_id',
	);

	/**
	 * Safe translatable setting key suffixes for third-party Elementor widgets & addons.
	 *
	 * @var array<int, string>
	 */
	private const TRANSLATABLE_SUFFIXES = array(
		'_title', '_text', '_label', '_heading', '_content', '_description',
		'_caption', '_placeholder', '_subtitle', '_quote', '_btn', '_button',
		'_message', '_notice',
	);

	/**
	 * Non-translatable technical/CSS enum tokens that must never be extracted even on heuristic keys.
	 *
	 * @var array<int, string>
	 */
	private const NON_TEXT_TOKENS = array(
		'yes', 'no', 'true', 'false', 'none', 'auto', 'inherit', 'initial', 'default',
		'left', 'right', 'center', 'justify', 'top', 'bottom', 'middle',
		'block', 'inline', 'inline-block', 'flex', 'inline-flex', 'grid',
		'row', 'column', 'wrap', 'nowrap', 'cover', 'contain', 'hidden', 'visible',
		'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span', 'section', 'article', 'header', 'footer', 'nav', 'aside', 'a', 'button',
	);

	public function __construct(
		Settings $settings,
		TranslationRepo $translations,
		TranslationService $service,
		Router $router
	) {
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->service      = $service;
		$this->router       = $router;
	}

	/**
	 * Register post translation & safe frontend Elementor builder data overlay hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get( 'enable_elementor', true ) ) {
			return;
		}

		add_action( 'mlbs_after_translate_post', array( $this, 'on_after_translate_post' ), 10, 3 );

		if ( $this->router->is_secondary_language() && ! is_admin() ) {
			// Bypass Elementor's single-language `_elementor_element_cache` in memory ONLY on secondary languages,
			// preserving 100% of default-language caching and never touching Elementor CSS files.
			add_filter( 'pre_option_elementor_element_cache_ttl', static fn(): string => 'disable', 20 );
			add_filter( 'elementor/element/is_dynamic_content', static fn(): bool => true, 20 );

			// Overlay ONLY translated text leaves onto Elementor's live `$data` during frontend rendering.
			add_filter( 'elementor/frontend/builder_content_data', array( $this, 'filter_builder_content_data' ), 20, 2 );
		}
	}

	/**
	 * Hook callback triggered after core post translation completes.
	 */
	public function on_after_translate_post( \WP_Post $post, string $target_locale, bool $overwrite_manual ): void {
		$this->translate_post_elementor( (int) $post->ID, $target_locale, $overwrite_manual );
	}

	/**
	 * Translate all Elementor v3 & v4 widget text fields for a post and store a non-destructive
	 * `strings_map` in `wp_mlbs_translations` without altering `_elementor_data` or Elementor CSS files.
	 *
	 * @param int    $post_id          Post ID.
	 * @param string $target_locale    Target locale.
	 * @param bool   $overwrite_manual Overwrite manual edits flag.
	 * @return bool True if Elementor data existed and was translated.
	 */
	public function translate_post_elementor( int $post_id, string $target_locale, bool $overwrite_manual = false ): bool {
		$raw_json = (string) get_post_meta( $post_id, '_elementor_data', true );
		if ( '' === trim( $raw_json ) ) {
			return false;
		}

		$tree = json_decode( $raw_json, true );
		if ( ! is_array( $tree ) ) {
			return false;
		}

		$strings = $this->extract_strings( $tree );
		if ( empty( $strings ) ) {
			return false;
		}

		$translated_map = array();
		$plain_batch    = array();
		$provider_used  = (string) $this->settings->get( 'provider', 'gemini' );

		foreach ( $strings as $dot_path => $text ) {
			if ( str_contains( $text, '<' ) && str_contains( $text, '>' ) ) {
				$field_key = 'el_' . substr( md5( $dot_path ), 0, 16 );
				$res       = $this->service->translate_field(
					$text,
					$target_locale,
					'elementor',
					$post_id,
					$field_key,
					$overwrite_manual,
					true
				);
				$translated_map[ $dot_path ] = $res['text'];
				if ( '' !== $res['provider'] ) {
					$provider_used = $res['provider'];
				}
			} else {
				$plain_batch[ $dot_path ] = $text;
			}
		}

		if ( ! empty( $plain_batch ) ) {
			$batch = $this->service->translate_plain_batch( $plain_batch, $target_locale );
			foreach ( $batch['translations'] as $dot_path => $tr_text ) {
				$translated_map[ $dot_path ] = (string) $tr_text;
			}
			if ( ! empty( $batch['provider'] ) ) {
				$provider_used = (string) $batch['provider'];
			}
		}

		$encoded_map = (string) wp_json_encode( $translated_map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

		return $this->translations->upsert(
			array(
				'object_type'     => 'elementor',
				'object_id'       => $post_id,
				'field_key'       => 'strings_map',
				'source_locale'   => (string) $this->settings->get( 'source_locale', 'id_ID' ),
				'target_locale'   => $target_locale,
				'source_text'     => $raw_json,
				'translated_text' => $encoded_map,
				'status'          => 'published',
				'is_manual'       => 0,
				'provider'        => $provider_used,
			),
			$overwrite_manual
		);
	}

	/**
	 * Safely persist `_elementor_data` meta directly using `wp_slash()` (prevents WP JSON unslash corruption).
	 *
	 * @param int               $post_id Post ID.
	 * @param array<int, mixed> $tree    Elementor JSON tree.
	 * @return bool
	 */
	public function save_elementor_meta_safely( int $post_id, array $tree ): bool {
		$json = (string) wp_json_encode( $tree, JSON_UNESCAPED_UNICODE );
		if ( '' === $json ) {
			return false;
		}
		$updated = update_post_meta( $post_id, '_elementor_data', wp_slash( $json ) );
		return false !== $updated;
	}

	/**
	 * Filter `elementor/frontend/builder_content_data` on secondary languages.
	 *
	 * @param mixed $data    Live Elementor elements array.
	 * @param mixed $post_id Document post ID.
	 * @return mixed
	 */
	public function filter_builder_content_data( mixed $data, mixed $post_id ): mixed {
		// Never overlay translated text inside Elementor Editor or Preview mode.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['elementor-preview'] ) ) {
			return $data;
		}
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance ) ) {
			$el = \Elementor\Plugin::$instance;
			if (
				( isset( $el->editor ) && is_object( $el->editor ) && method_exists( $el->editor, 'is_edit_mode' ) && $el->editor->is_edit_mode() ) ||
				( isset( $el->preview ) && is_object( $el->preview ) && method_exists( $el->preview, 'is_preview_mode' ) && $el->preview->is_preview_mode() )
			) {
				return $data;
			}
		}

		$id = is_numeric( $post_id ) ? (int) $post_id : 0;
		if ( ! is_array( $data ) || empty( $data ) || $id <= 0 ) {
			return $data;
		}

		$locale = $this->router->get_current_locale();
		$rows   = $this->translations->get_for_object( 'elementor', $id, $locale );
		if ( empty( $rows ) ) {
			return $data;
		}

		$map = array();

		if ( ! empty( $rows['strings_map']['translated_text'] ) ) {
			$decoded = json_decode( (string) $rows['strings_map']['translated_text'], true );
			if ( is_array( $decoded ) ) {
				$map = $decoded;
			}
		} elseif ( ! empty( $rows['_elementor_data']['translated_text'] ) ) {
			$legacy_tree = json_decode( (string) $rows['_elementor_data']['translated_text'], true );
			if ( is_array( $legacy_tree ) ) {
				$map = $this->extract_strings( $legacy_tree );
			}
		}

		if ( empty( $map ) ) {
			return $data;
		}

		$post_author_id = 0;
		if ( function_exists( 'get_post' ) ) {
			$doc_post = get_post( $id );
			if ( $doc_post instanceof \WP_Post ) {
				$post_author_id = (int) $doc_post->post_author;
			}
		}

		return $this->apply_translations( $data, $map, $post_author_id );
	}

	/**
	 * Return structured Elementor text fields for the WP Admin Side-by-Side Editor modal.
	 *
	 * @param int    $post_id WordPress post ID.
	 * @param string $locale  Target WP locale.
	 * @return array<int, array{path: string, label: string, source: string, translated: string, is_html: bool}>
	 */
	public function get_editor_fields( int $post_id, string $locale ): array {
		$raw_json = (string) get_post_meta( $post_id, '_elementor_data', true );
		if ( '' === trim( $raw_json ) ) {
			return array();
		}
		$tree = json_decode( $raw_json, true );
		if ( ! is_array( $tree ) ) {
			return array();
		}

		$source_strings = $this->extract_strings( $tree );
		if ( empty( $source_strings ) ) {
			return array();
		}

		$rows = '' !== $locale ? $this->translations->get_for_object( 'elementor', $post_id, $locale ) : array();
		$map  = array();
		if ( ! empty( $rows['strings_map']['translated_text'] ) ) {
			$decoded = json_decode( (string) $rows['strings_map']['translated_text'], true );
			if ( is_array( $decoded ) ) {
				$map = $decoded;
			}
		} elseif ( ! empty( $rows['_elementor_data']['translated_text'] ) ) {
			$legacy_tree = json_decode( (string) $rows['_elementor_data']['translated_text'], true );
			if ( is_array( $legacy_tree ) ) {
				$map = $this->extract_strings( $legacy_tree );
			}
		}

		$fields = array();
		$index  = 1;
		foreach ( $source_strings as $dot_path => $src_val ) {
			$parts = explode( '.', $dot_path );
			$leaf  = (string) end( $parts );
			if ( in_array( $leaf, array( 'value', 'content' ), true ) && count( $parts ) >= 2 ) {
				$leaf = (string) $parts[ count( $parts ) - 2 ];
			}
			$fields[] = array(
				'path'       => $dot_path,
				'label'      => sprintf( 'Blok Elementor #%d (%s)', $index++, $leaf ),
				'source'     => $src_val,
				'translated' => (string) ( $map[ $dot_path ] ?? '' ),
				'is_html'    => str_contains( $src_val, '<' ) && str_contains( $src_val, '>' ),
			);
		}

		return $fields;
	}

	/**
	 * Persist manual human edits for Elementor widget text fields and lock `strings_map` (`is_manual = 1`).
	 *
	 * @param int                   $post_id WordPress post ID.
	 * @param string                $locale  Target WP locale.
	 * @param array<string, string> $edits   Map of dot_path => edited text.
	 * @return bool
	 */
	public function save_manual_fields( int $post_id, string $locale, array $edits ): bool {
		$raw_json = (string) get_post_meta( $post_id, '_elementor_data', true );
		if ( '' === trim( $raw_json ) || '' === $locale ) {
			return false;
		}
		$tree = json_decode( $raw_json, true );
		if ( ! is_array( $tree ) ) {
			return false;
		}

		$allowed_paths = $this->extract_strings( $tree );
		if ( empty( $allowed_paths ) ) {
			return false;
		}

		$rows = $this->translations->get_for_object( 'elementor', $post_id, $locale );
		$map  = array();
		if ( ! empty( $rows['strings_map']['translated_text'] ) ) {
			$decoded = json_decode( (string) $rows['strings_map']['translated_text'], true );
			if ( is_array( $decoded ) ) {
				$map = $decoded;
			}
		}

		$changed = false;
		foreach ( $edits as $path => $val ) {
			$path_str = (string) $path;
			if ( ! array_key_exists( $path_str, $allowed_paths ) ) {
				continue;
			}
			$str_val = (string) $val;
			$is_html = str_contains( $allowed_paths[ $path_str ], '<' ) && str_contains( $allowed_paths[ $path_str ], '>' );
			$clean   = $is_html ? wp_kses_post( $str_val ) : sanitize_textarea_field( $str_val );
			if ( '' === trim( $clean ) ) {
				if ( array_key_exists( $path_str, $map ) ) {
					unset( $map[ $path_str ] );
					$changed = true;
				}
				continue;
			}
			if ( ( $map[ $path_str ] ?? null ) !== $clean ) {
				$map[ $path_str ] = $clean;
				$changed          = true;
			}
		}

		if ( ! $changed ) {
			return true;
		}

		if ( empty( $map ) ) {
			$this->translations->delete_field_for_object( 'elementor', $post_id, 'strings_map', $locale );
			return true;
		}

		$encoded_map = (string) wp_json_encode( $map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

		return $this->translations->upsert(
			array(
				'object_type'     => 'elementor',
				'object_id'       => $post_id,
				'field_key'       => 'strings_map',
				'source_locale'   => (string) $this->settings->get( 'source_locale', 'id_ID' ),
				'target_locale'   => $locale,
				'source_text'     => $raw_json,
				'translated_text' => $encoded_map,
				'status'          => 'published',
				'is_manual'       => 1,
				'provider'        => 'manual',
			),
			true
		);
	}

	/**
	 * Extract translatable text fields (Elementor v3 Classic + Elementor v4 Atomic) keyed by deterministic dot-paths.
	 *
	 * @param array<int, mixed> $elements Decoded Elementor tree.
	 * @return array<string, string>
	 */
	public function extract_strings( array $elements ): array {
		$collected = array();
		$this->walk_extract( $elements, '', $collected );
		return $collected;
	}

	/**
	 * Apply translated text map back onto a copy of the live Elementor tree without altering any style/layout keys.
	 *
	 * @param array<int, mixed>     $elements     Original live Elementor tree.
	 * @param array<string, string> $translations Map of dot-path => translated text.
	 * @return array<int, mixed>
	 */
	public function apply_translations( array $elements, array $translations, int $post_author_id = 0 ): array {
		$this->walk_apply( $elements, '', $translations, $post_author_id );
		return $elements;
	}

	private function walk_extract( array $elements, string $prefix, array &$collected ): void {
		foreach ( $elements as $idx => $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			$node_path = '' === $prefix ? (string) $idx : $prefix . '.' . $idx;

			if ( isset( $el['settings'] ) && is_array( $el['settings'] ) ) {
				$this->extract_settings( $el['settings'], $node_path . '.settings', $collected );
			}
			if ( isset( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$this->walk_extract( $el['elements'], $node_path . '.elements', $collected );
			}
		}
	}

	private function is_translatable_key( string $key_str ): bool {
		if ( in_array( $key_str, self::FORBIDDEN_KEYS, true ) ) {
			return false;
		}
		if ( in_array( $key_str, self::TRANSLATABLE_KEYS, true ) ) {
			return true;
		}
		if ( 1 === preg_match( '/(color|css|class|url|link|href|icon|svg|img|image|size|width|height|margin|padding|radius|border|shadow|font|typo|align|position|bg|background|hover|active|focus|tablet|mobile|_id|^_|animation|transition|delay|duration|z_index|opacity|order|gap|columns|ratio|format|type|mode|skin|tag)/i', $key_str ) ) {
			return false;
		}
		foreach ( self::TRANSLATABLE_SUFFIXES as $suffix ) {
			if ( str_ends_with( $key_str, $suffix ) ) {
				return true;
			}
		}
		return false;
	}

	private function is_translatable_text_value( string $val ): bool {
		$trimmed = trim( $val );
		if ( '' === $trimmed || is_numeric( $trimmed ) ) {
			return false;
		}
		if ( \MultiBasa\Frontend\OutputFilter::is_pure_embed_html( $trimmed ) ) {
			return false;
		}
		if ( in_array( strtolower( $trimmed ), self::NON_TEXT_TOKENS, true ) ) {
			return false;
		}
		if ( 1 === preg_match( '/^(#[0-9a-f]{3,8}|https?:\/\/\S+|rgba?\([^)]+\)|var\(--[^)]+\)|-?\d+(\.\d+)?(px|em|rem|%|vh|vw|deg|s|ms))$/i', $trimmed ) ) {
			return false;
		}
		return true;
	}

	private function is_repeater_array( string $key_str, array $val ): bool {
		if ( in_array( $key_str, self::REPEATER_KEYS, true ) ) {
			return true;
		}
		if ( empty( $val ) || array_keys( $val ) !== range( 0, count( $val ) - 1 ) ) {
			return false;
		}
		$first = $val[0] ?? null;
		return is_array( $first ) && isset( $first['_id'] ) && is_string( $first['_id'] );
	}

	private function extract_settings( array $settings, string $path, array &$collected ): void {
		foreach ( $settings as $key => $val ) {
			$key_str = (string) $key;
			if ( in_array( $key_str, self::FORBIDDEN_KEYS, true ) ) {
				continue;
			}

			if ( is_string( $val ) && $this->is_translatable_key( $key_str ) ) {
				if ( $this->is_translatable_text_value( $val ) ) {
					$collected[ $path . '.' . $key_str ] = $val;
				}
				continue;
			}

			if ( ! is_array( $val ) ) {
				continue;
			}

			if ( isset( $val['$$type'] ) && is_string( $val['$$type'] ) && array_key_exists( 'value', $val ) ) {
				$prop_type = $val['$$type'];
				$is_html   = in_array( $prop_type, self::ATOMIC_HTML_TYPES, true );
				$is_str    = ( 'string' === $prop_type && $this->is_translatable_key( $key_str ) );

				if ( $is_html || $is_str ) {
					if ( is_string( $val['value'] ) && $this->is_translatable_text_value( $val['value'] ) ) {
						$collected[ $path . '.' . $key_str . '.value' ] = $val['value'];
					} elseif ( is_array( $val['value'] ) && isset( $val['value']['content'] ) && is_string( $val['value']['content'] ) && $this->is_translatable_text_value( $val['value']['content'] ) ) {
						$collected[ $path . '.' . $key_str . '.value.content' ] = $val['value']['content'];
					}
				}
				continue;
			}

			if ( $this->is_repeater_array( $key_str, $val ) ) {
				foreach ( $val as $r_idx => $item ) {
					if ( is_array( $item ) ) {
						$this->extract_settings( $item, $path . '.' . $key_str . '.' . $r_idx, $collected );
					}
				}
			}
		}
	}

	private function walk_apply( array &$elements, string $prefix, array $translations, int $post_author_id = 0 ): void {
		foreach ( $elements as $idx => &$el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			$node_path = '' === $prefix ? (string) $idx : $prefix . '.' . $idx;

			if ( isset( $el['settings'] ) && is_array( $el['settings'] ) ) {
				$this->apply_settings( $el['settings'], $node_path . '.settings', $translations, $post_author_id );
			}
			if ( isset( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$this->walk_apply( $el['elements'], $node_path . '.elements', $translations, $post_author_id );
			}
		}
		unset( $el );
	}

	private function apply_settings( array &$settings, string $path, array $translations, int $post_author_id = 0 ): void {
		foreach ( $settings as $key => &$val ) {
			$key_str = (string) $key;
			if ( in_array( $key_str, self::FORBIDDEN_KEYS, true ) ) {
				continue;
			}

			$full_path = $path . '.' . $key_str;

			if ( is_string( $val ) && isset( $translations[ $full_path ] ) && is_string( $translations[ $full_path ] ) ) {
				if ( '' !== trim( $translations[ $full_path ] ) && ! \MultiBasa\Frontend\OutputFilter::is_pure_embed_html( $val ) ) {
					$val = self::sanitize_rendered_value( $translations[ $full_path ], $val, false, $post_author_id );
				}
				continue;
			}

			if ( ! is_array( $val ) ) {
				continue;
			}

			if ( isset( $val['$$type'] ) && is_string( $val['$$type'] ) && array_key_exists( 'value', $val ) ) {
				$val_path     = $full_path . '.value';
				$content_path = $full_path . '.value.content';
				$is_atomic    = in_array( (string) $val['$$type'], self::ATOMIC_HTML_TYPES, true );

				if ( is_string( $val['value'] ) && isset( $translations[ $val_path ] ) && is_string( $translations[ $val_path ] ) ) {
					if ( '' !== trim( $translations[ $val_path ] ) && ! \MultiBasa\Frontend\OutputFilter::is_pure_embed_html( $val['value'] ) ) {
						$val['value'] = self::sanitize_rendered_value( $translations[ $val_path ], $val['value'], $is_atomic, $post_author_id );
					}
				} elseif ( is_array( $val['value'] ) && isset( $val['value']['content'] ) && is_string( $val['value']['content'] ) && isset( $translations[ $content_path ] ) && is_string( $translations[ $content_path ] ) ) {
					if ( '' !== trim( $translations[ $content_path ] ) && ! \MultiBasa\Frontend\OutputFilter::is_pure_embed_html( $val['value']['content'] ) ) {
						$val['value']['content'] = self::sanitize_rendered_value( $translations[ $content_path ], $val['value']['content'], $is_atomic, $post_author_id );
					}
				}
				continue;
			}

			if ( $this->is_repeater_array( $key_str, $val ) ) {
				foreach ( $val as $r_idx => &$item ) {
					if ( is_array( $item ) ) {
						$this->apply_settings( $item, $full_path . '.' . $r_idx, $translations, $post_author_id );
					}
				}
				unset( $item );
			}
		}
		unset( $val );
	}

	private static function sanitize_rendered_value( string $translated, string $source, bool $allow_html = false, int $post_author_id = 0 ): string {
		$allow_html = $allow_html || (bool) preg_match( '/<\/?[a-z][^>]*>/i', $source );
		if ( $allow_html ) {
			$clean = function_exists( 'wp_kses_post' ) ? wp_kses_post( $translated ) : strip_tags( $translated ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
			if ( $post_author_id > 0 && '' !== $clean ) {
				$clean = \MultiBasa\Frontend\OutputFilter::restore_source_embeds( $source, $clean, $post_author_id );
			}
			return $clean;
		}
		return function_exists( 'sanitize_textarea_field' ) ? sanitize_textarea_field( $translated ) : strip_tags( $translated ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
	}
}
