<?php
/**
 * Pro Module: Elementor (_elementor_data) Recursive JSON Translator.
 *
 * Lives strictly inside src/Pro/ (stripped automatically from WordPress.org Free builds).
 * Walks nested sections, columns, flexbox containers, widgets, and repeaters while
 * strictly preserving IDs, CSS colors, URLs, and layout settings.
 *
 * @package MultiBasa\Pro\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Integrations;

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\Router;
use MultiBasa\Pro\LicenseClient;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ElementorTranslator {

	private Settings $settings;
	private TranslationRepo $translations;
	private TranslationService $service;
	private Router $router;
	private ?LicenseClient $license;

	/**
	 * Known Elementor widget setting keys containing translatable text/HTML.
	 *
	 * @var array<int, string>
	 */
	private const TRANSLATABLE_KEYS = array(
		'title', 'title_text', 'sub_title', 'heading', 'editor', 'text',
		'description', 'description_text', 'button_text', 'btn_text', 'link_text',
		'placeholder', 'field_label', 'label', 'caption', 'tab_title', 'tab_content',
		'testimonial_content', 'testimonial_name', 'testimonial_job',
		'alert_title', 'alert_description', 'prefix', 'suffix',
		'ribbon_title', 'item_text', 'price_suffix', 'html',
	);

	/**
	 * Repeater setting keys whose items are arrays of sub-settings.
	 *
	 * @var array<int, string>
	 */
	private const REPEATER_KEYS = array(
		'tabs', 'slides', 'icon_list', 'form_fields', 'features_list',
		'price_list', 'social_icon_list', 'items', 'carousel',
	);

	public function __construct(
		Settings $settings,
		TranslationRepo $translations,
		TranslationService $service,
		Router $router,
		?LicenseClient $license = null
	) {
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->service      = $service;
		$this->router       = $router;
		$this->license      = $license;
	}

	/**
	 * Register post translation & frontend `_elementor_data` meta filter hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get( 'enable_elementor', true ) ) {
			return;
		}

		add_action( 'mlbs_after_translate_post', array( $this, 'on_after_translate_post' ), 10, 3 );

		if ( $this->router->is_secondary_language() && ! is_admin() ) {
			add_filter( 'get_post_metadata', array( $this, 'filter_elementor_meta' ), 20, 4 );
		}
	}

	/**
	 * Hook callback triggered after core post translation completes.
	 */
	public function on_after_translate_post( \WP_Post $post, string $target_locale, bool $overwrite_manual ): void {
		if ( null !== $this->license && ! $this->license->is_active() ) {
			return;
		}
		$this->translate_post_elementor( (int) $post->ID, $target_locale, $overwrite_manual );
	}

	/**
	 * Translate all Elementor widgets/repeaters for a post and cache the translated JSON in wp_mlbs_translations.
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

		$batch           = $this->service->translate_plain_batch( $strings, $target_locale );
		$translated_tree = $this->apply_translations( $tree, $batch['translations'] );
		$encoded         = (string) wp_json_encode( $translated_tree, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

		$saved = $this->translations->upsert(
			array(
				'object_type'     => 'elementor',
				'object_id'       => $post_id,
				'field_key'       => '_elementor_data',
				'source_locale'   => (string) $this->settings->get( 'source_locale', 'id_ID' ),
				'target_locale'   => $target_locale,
				'source_text'     => $raw_json,
				'translated_text' => $encoded,
				'status'          => 'published',
				'is_manual'       => 0,
				'provider'        => $batch['provider'],
			),
			$overwrite_manual
		);

		$this->clear_elementor_cache( $post_id );

		return $saved;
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
		// CRITICAL WordPress rule: always wrap wp_json_encode() with wp_slash() for _elementor_data.
		$updated = update_post_meta( $post_id, '_elementor_data', wp_slash( $json ) );
		$this->clear_elementor_cache( $post_id );
		return false !== $updated;
	}

	/**
	 * Filter `get_post_metadata` for `_elementor_data` on secondary-language frontend requests.
	 *
	 * @param mixed  $value     Short-circuit value.
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 * @param bool   $single    Single value flag.
	 * @return mixed
	 */
	public function filter_elementor_meta( mixed $value, mixed $object_id, mixed $meta_key, mixed $single ): mixed {
		$id = is_numeric( $object_id ) ? (int) $object_id : 0;
		if ( '_elementor_data' !== (string) ( $meta_key ?? '' ) || $id <= 0 ) {
			return $value;
		}

		$rows = $this->translations->get_for_object( 'elementor', $id, $this->router->get_current_locale() );
		if ( empty( $rows['_elementor_data']['translated_text'] ) ) {
			return $value;
		}

		$json = (string) $rows['_elementor_data']['translated_text'];
		return ! empty( $single ) ? $json : array( $json );
	}

	/**
	 * Extract translatable text fields keyed by deterministic dot-paths.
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
	 * Apply translated text map back onto a copy of the Elementor tree.
	 *
	 * @param array<int, mixed>     $elements     Original Elementor tree.
	 * @param array<string, string> $translations Map of dot-path => translated text.
	 * @return array<int, mixed>
	 */
	public function apply_translations( array $elements, array $translations ): array {
		$this->walk_apply( $elements, '', $translations );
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

	/**
	 * Clear Elementor CSS cache cleanly if Elementor is active.
	 */
	private function clear_elementor_cache( int $post_id ): void {
		delete_post_meta( $post_id, '_elementor_css' );
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
	}
}
