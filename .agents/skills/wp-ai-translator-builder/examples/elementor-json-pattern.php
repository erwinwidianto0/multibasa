<?php
/**
 * Reference Pattern: Elementor (_elementor_data) Recursive JSON Extractor & Updater
 *
 * Compatible with PHP 8.0, 8.1, 8.2, 8.3, and 8.4+.
 * Walks nested sections, columns, flexbox containers, widgets, and repeater arrays
 * while strictly ignoring IDs, CSS colors, URLs, icon names, and layout settings.
 *
 * IMPORTANT WordPress Rule:
 * When writing _elementor_data via update_post_meta(), ALWAYS wrap wp_json_encode()
 * with wp_slash() because WordPress strips slashes inside update_post_meta() —
 * omitting wp_slash() corrupts Elementor JSON!
 *
 * @package WordPressAITranslator\Examples
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ElementorJsonPattern {

	/**
	 * Known Elementor widget setting keys containing human-readable copy.
	 *
	 * @var array<int, string>
	 */
	private const TRANSLATABLE_KEYS = array(
		'title',
		'title_text',
		'sub_title',
		'heading',
		'editor',
		'text',
		'description',
		'description_text',
		'button_text',
		'btn_text',
		'link_text',
		'placeholder',
		'field_label',
		'label',
		'caption',
		'tab_title',
		'tab_content',
		'testimonial_content',
		'testimonial_name',
		'testimonial_job',
		'alert_title',
		'alert_description',
		'prefix',
		'suffix',
		'ribbon_title',
		'item_text',
		'price_suffix',
	);

	/**
	 * Repeater setting keys whose items are arrays of sub-settings.
	 *
	 * @var array<int, string>
	 */
	private const REPEATER_KEYS = array(
		'tabs',
		'slides',
		'icon_list',
		'form_fields',
		'features_list',
		'price_list',
		'social_icon_list',
		'items',
	);

	/**
	 * Extract translatable strings from decoded _elementor_data tree, keyed by deterministic dot-paths.
	 *
	 * @param array<int, mixed> $elements Decoded Elementor JSON tree.
	 * @return array<string, string> Map of path => source text/HTML.
	 */
	public function extract_strings( array $elements ): array {
		$collected = array();
		$this->walk_extract( $elements, '', $collected );
		return $collected;
	}

	/**
	 * Apply translated strings back onto a copy of the Elementor tree using the same dot-paths.
	 *
	 * @param array<int, mixed>     $elements     Original decoded Elementor JSON tree.
	 * @param array<string, string> $translations Map of path => translated text/HTML.
	 * @return array<int, mixed> Updated tree ready for wp_json_encode().
	 */
	public function apply_translations( array $elements, array $translations ): array {
		$this->walk_apply( $elements, '', $translations );
		return $elements;
	}

	/**
	 * Recursive extraction helper.
	 *
	 * @param array<int, mixed>     $elements  Current level elements.
	 * @param string                $prefix    Current dot-path prefix.
	 * @param array<string, string> $collected Output collector.
	 * @return void
	 */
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

	/**
	 * Extract translatable fields and repeaters from a widget settings array.
	 *
	 * @param array<string, mixed>  $settings  Widget settings.
	 * @param string                $path      Base dot-path.
	 * @param array<string, string> $collected Output collector.
	 * @return void
	 */
	private function extract_settings( array $settings, string $path, array &$collected ): void {
		foreach ( $settings as $key => $val ) {
			$key_str = (string) $key;

			if ( is_string( $val ) && in_array( $key_str, self::TRANSLATABLE_KEYS, true ) ) {
				if ( '' !== trim( $val ) ) {
					$collected[ $path . '.' . $key_str ] = $val;
				}
			} elseif ( is_array( $val ) && in_array( $key_str, self::REPEATER_KEYS, true ) ) {
				foreach ( $val as $r_idx => $item ) {
					if ( is_array( $item ) ) {
						$this->extract_settings( $item, $path . '.' . $key_str . '.' . $r_idx, $collected );
					}
				}
			}
		}
	}

	/**
	 * Recursive apply helper.
	 *
	 * @param array<int, mixed>     $elements     Elements by reference.
	 * @param string                $prefix       Current dot-path prefix.
	 * @param array<string, string> $translations Map of path => translated string.
	 * @return void
	 */
	private function walk_apply( array &$elements, string $prefix, array $translations ): void {
		foreach ( $elements as $idx => &$el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			$node_path = '' === $prefix ? (string) $idx : $prefix . '.' . $idx;

			if ( isset( $el['settings'] ) && is_array( $el['settings'] ) ) {
				$this->apply_settings( $el['settings'], $node_path . '.settings', $translations );
			}

			if ( isset( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$this->walk_apply( $el['elements'], $node_path . '.elements', $translations );
			}
		}
		unset( $el );
	}

	/**
	 * Apply translated strings into widget settings and repeaters.
	 *
	 * @param array<string, mixed>  $settings     Widget settings by reference.
	 * @param string                $path         Base dot-path.
	 * @param array<string, string> $translations Map of path => translated string.
	 * @return void
	 */
	private function apply_settings( array &$settings, string $path, array $translations ): void {
		foreach ( $settings as $key => &$val ) {
			$key_str   = (string) $key;
			$full_path = $path . '.' . $key_str;

			if ( is_string( $val ) && isset( $translations[ $full_path ] ) ) {
				$val = $translations[ $full_path ];
			} elseif ( is_array( $val ) && in_array( $key_str, self::REPEATER_KEYS, true ) ) {
				foreach ( $val as $r_idx => &$item ) {
					if ( is_array( $item ) ) {
						$this->apply_settings( $item, $full_path . '.' . $r_idx, $translations );
					}
				}
				unset( $item );
			}
		}
		unset( $val );
	}
}
