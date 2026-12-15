<?php
/**
 * Frontend & Admin translator for theme/plugin options declared in `wpml-config.xml` (`admin-texts`).
 *
 * Key safety guarantees:
 * - Frontend filtering runs ONLY on non-admin, non-REST, non-CLI secondary-language requests.
 * - Preloads all `object_type = 'option'` rows for the active locale in 1 query per request.
 * - Matches each leaf string by exact `source_hash` so outdated translations automatically fall back.
 * - Guards `pre_update_option_{$name}` to restore translated leaves back to their canonical source
 *   string if a theme/plugin calls `update_option()` on the frontend (never corrupts canonical options).
 * - Sanitizes translations strictly according to source type (URL allowlist, HTML via `wp_kses_post`,
 *   plain text via `sanitize_text_field` / `sanitize_textarea_field`).
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

namespace MultiBasa\Compat;

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\Router;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AdminTextTranslator {

	private TranslationRepo $translations;
	private Router $router;
	private LanguageConfigReader $lang_config;
	private Settings $settings;

	/**
	 * Per-request loaded map: locale => [field_key => [source_hash => row]].
	 *
	 * @var array<string, array<string, array<string, array<string, mixed>>>>
	 */
	private array $locale_cache = array();

	/**
	 * Per-request applied replacements for `pre_update_option_*` restoration:
	 * option_name => [dot_path => ['source' => string, 'translated' => string]].
	 *
	 * @var array<string, array<string, array{source: string, translated: string}>>
	 */
	private array $applied_map = array();

	/**
	 * True while reading canonical raw values from `get_option()` without translation filters.
	 */
	private bool $bypass_filter = false;

	/**
	 * Track registered option names to avoid duplicate hooks.
	 *
	 * @var array<string, bool>
	 */
	private array $registered_options = array();

	public function __construct(
		TranslationRepo $translations,
		Router $router,
		LanguageConfigReader $lang_config,
		Settings $settings
	) {
		$this->translations = $translations;
		$this->router       = $router;
		$this->lang_config  = $lang_config;
		$this->settings     = $settings;
	}

	/**
	 * Register frontend `option_*` / `pre_update_option_*` hooks and import validation filter.
	 */
	public function register_hooks(): void {
		if ( ! function_exists( 'add_action' ) ) {
			return;
		}
		// Run after Router::detect_locale() on `init` so `is_secondary_language()` is final.
		add_action( 'init', array( $this, 'maybe_attach_option_filters' ), 20 );

		// Validate & sanitize imported `object_type = 'option'` rows strictly against the active config index.
		if ( function_exists( 'add_filter' ) ) {
			add_filter( 'multibasa_import_translated_text', array( $this, 'validate_imported_option_entry' ), 10, 5 );
		}
	}

	/**
	 * Validate and sanitize imported `option` rows strictly against the active `wpml-config.xml` index.
	 * Returning an empty string signals `TranslationRepo::import_entries()` to skip the entry cleanly.
	 *
	 * @param mixed                $override Existing filter override.
	 * @param string               $tr       Candidate translated text.
	 * @param string               $otype    Object type.
	 * @param string               $fkey     Field key.
	 * @param array<string, mixed> $entry    Raw import row.
	 * @return mixed
	 */
	public function validate_imported_option_entry( mixed $override, string $tr, string $otype, string $fkey, array $entry ): mixed {
		unset( $entry );
		if ( 'option' !== $otype ) {
			return $override;
		}
		$auth = $this->resolve_authoritative_entry( $fkey );
		if ( null === $auth ) {
			return '';
		}
		return self::sanitize_option_translation( $auth['source_text'], $tr );
	}

	/**
	 * Attach option filters strictly on frontend secondary-language requests.
	 */
	public function maybe_attach_option_filters(): void {
		if ( ! $this->is_frontend_secondary_request() ) {
			return;
		}
		$options = $this->lang_config->get_admin_text_options();
		if ( empty( $options ) ) {
			return;
		}
		foreach ( array_keys( $options ) as $option_name ) {
			if ( '' === $option_name || isset( $this->registered_options[ $option_name ] ) ) {
				continue;
			}
			$this->registered_options[ $option_name ] = true;
			add_filter(
				'option_' . $option_name,
				function ( mixed $value ) use ( $option_name ): mixed {
					return $this->filter_option_value( $option_name, $value );
				},
				20
			);
			add_filter(
				'pre_update_option_' . $option_name,
				function ( mixed $new_value, mixed $old_value ) use ( $option_name ): mixed {
					return $this->restore_before_update( $option_name, $new_value, $old_value );
				},
				1,
				2
			);
		}
	}

	/**
	 * Build canonical storage `field_key` fitting within the 50-char unique index prefix cleanly.
	 */
	public static function make_storage_field_key( string $option_name, string $dot_path ): string {
		$opt  = preg_replace( '/[^a-zA-Z0-9_.\-]/', '', trim( $option_name ) ) ?? '';
		$path = preg_replace( '/[^a-zA-Z0-9_.\-]/', '', trim( $dot_path ) ) ?? '';
		$full = '' === $path ? $opt : ( $opt . '|' . $path );
		if ( strlen( $full ) <= 50 ) {
			return $full;
		}
		return substr( $full, 0, 33 ) . ':' . substr( hash( 'sha256', $full ), 0, 16 );
	}

	/**
	 * Sanitize an admin-text translation strictly according to the canonical source string type.
	 */
	public static function sanitize_option_translation( string $source_text, string $translated_text ): string {
		$trimmed_tr = trim( $translated_text );
		if ( '' === $trimmed_tr ) {
			return '';
		}

		if ( self::is_url_value( $source_text ) ) {
			return self::sanitize_safe_url( $trimmed_tr );
		}

		if ( self::is_html_value( $source_text ) ) {
			return function_exists( 'wp_kses_post' )
				? wp_kses_post( $translated_text )
				: strip_tags( $translated_text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
		}

		if ( str_contains( $source_text, "\n" ) ) {
			return function_exists( 'sanitize_textarea_field' )
				? sanitize_textarea_field( $translated_text )
				: trim( strip_tags( $translated_text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
		}

		return function_exists( 'sanitize_text_field' )
			? sanitize_text_field( $translated_text )
			: trim( strip_tags( $translated_text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
	}

	/**
	 * Determine whether a raw source string represents an HTML fragment.
	 */
	public static function is_html_value( string $value ): bool {
		return 1 === preg_match( '/<\/?[a-z][^>]*>/i', $value );
	}

	/**
	 * Determine whether a raw source string represents an HTTP(S) or root-relative URL.
	 */
	public static function is_url_value( string $value ): bool {
		$trimmed = trim( $value );
		if ( '' === $trimmed || str_contains( $trimmed, '<' ) || 1 === preg_match( '/\s/', $trimmed ) ) {
			return false;
		}
		return 1 === preg_match( '/^(?:https?:\/\/|\/(?!\/))\S+$/i', $trimmed );
	}

	/**
	 * Validate and sanitize a translated URL strictly to `http://`, `https://`, or root-relative `/path`.
	 */
	public static function sanitize_safe_url( string $raw_url ): string {
		$trimmed = trim( $raw_url );
		if ( '' === $trimmed || 1 === preg_match( '/[\x00-\x1f\x7f\s]/', $trimmed ) ) {
			return '';
		}
		// Reject protocol-relative URLs and dangerous schemes explicitly.
		if ( str_starts_with( $trimmed, '//' ) ) {
			return '';
		}
		if ( str_starts_with( $trimmed, '/' ) ) {
			if ( 1 === preg_match( '/["\'`<>\\\\]/', $trimmed ) ) {
				return '';
			}
			return $trimmed;
		}
		$probe = strtolower( $trimmed );
		if ( ! str_starts_with( $probe, 'http://' ) && ! str_starts_with( $probe, 'https://' ) ) {
			return '';
		}
		if ( function_exists( 'esc_url_raw' ) ) {
			$clean = esc_url_raw( $trimmed, array( 'http', 'https' ) );
			return is_string( $clean ) ? $clean : '';
		}
		return false !== filter_var( $trimmed, FILTER_VALIDATE_URL ) ? $trimmed : '';
	}

	/**
	 * Filter one WordPress option value on a secondary frontend locale using 1 preloaded query.
	 *
	 * @param string $option_name Option name.
	 * @param mixed  $value       Raw option value from WordPress.
	 * @return mixed
	 */
	public function filter_option_value( string $option_name, mixed $value ): mixed {
		if ( $this->bypass_filter || ! $this->is_frontend_secondary_request() ) {
			return $value;
		}
		$options = $this->lang_config->get_admin_text_options();
		if ( ! isset( $options[ $option_name ] ) ) {
			return $value;
		}
		$locale = $this->router->get_current_locale();
		if ( '' === $locale ) {
			return $value;
		}
		$map = $this->get_locale_map( $locale );
		if ( empty( $map ) ) {
			return $value;
		}

		$tree = $options[ $option_name ]['tree'];
		return $this->translate_node( $option_name, '', $value, $tree, $map );
	}

	/**
	 * Restore any translated leaf back to its original canonical source string before `update_option()` persists.
	 *
	 * Prevents themes/plugins that call `update_option()` during a secondary-language frontend request
	 * from accidentally overwriting the site's default-language option with translated text.
	 *
	 * @param string $option_name Option name.
	 * @param mixed  $new_value   Incoming option value being saved.
	 * @param mixed  $old_value   Previous raw option value.
	 * @return mixed
	 */
	public function restore_before_update( string $option_name, mixed $new_value, mixed $old_value ): mixed {
		unset( $old_value );
		$applied = $this->applied_map[ $option_name ] ?? array();
		if ( empty( $applied ) ) {
			return $new_value;
		}
		return $this->restore_node( $new_value, '', $applied );
	}

	/**
	 * Read an option directly from WordPress without applying frontend translation filters.
	 */
	public function read_raw_option( string $option_name ): mixed {
		if ( ! function_exists( 'get_option' ) ) {
			return null;
		}
		$prev                = $this->bypass_filter;
		$this->bypass_filter = true;
		try {
			return get_option( $option_name, null );
		} finally {
			$this->bypass_filter = $prev;
		}
	}

	/**
	 * Enumerate all live, non-empty string values from `wp_options` matching active `wpml-config.xml` admin-texts.
	 *
	 * @return array<string, array{
	 *     field_key: string,
	 *     option_name: string,
	 *     path: string,
	 *     key_name: string,
	 *     group: string,
	 *     label: string,
	 *     source_text: string,
	 *     is_html: bool,
	 *     is_url: bool
	 * }>
	 */
	public function collect_configured_entries(): array {
		$options = $this->lang_config->get_admin_text_options();
		$entries = array();
		$limit   = LanguageConfigReader::MAX_KEYS;

		foreach ( $options as $option_name => $meta ) {
			if ( count( $entries ) >= $limit ) {
				break;
			}
			$raw_val = $this->read_raw_option( $option_name );
			if ( null === $raw_val || false === $raw_val ) {
				continue;
			}
			$group = (string) ( $meta['source'] ?? $option_name );
			$tree  = $meta['tree'];
			$this->collect_leaves_from_value( $option_name, $group, '', $raw_val, $tree, $entries, $limit );
		}

		return $entries;
	}

	/**
	 * Resolve a single authoritative entry from live `wp_options` by `field_key`.
	 * Returns null if `field_key` is outside the active `wpml-config.xml` index or has no string value.
	 *
	 * @return ?array{
	 *     field_key: string,
	 *     option_name: string,
	 *     path: string,
	 *     key_name: string,
	 *     group: string,
	 *     label: string,
	 *     source_text: string,
	 *     is_html: bool,
	 *     is_url: bool
	 * }
	 */
	public function resolve_authoritative_entry( string $field_key ): ?array {
		$clean = trim( $field_key );
		if ( '' === $clean ) {
			return null;
		}
		$entries = $this->collect_configured_entries();
		return $entries[ $clean ] ?? null;
	}

	/**
	 * List live configured option entries merged with translations for `$locale` (paginated, max 50).
	 *
	 * @return array{
	 *     locale: string,
	 *     total: int,
	 *     translated: int,
	 *     page: int,
	 *     per_page: int,
	 *     total_pages: int,
	 *     items: array<int, array<string, mixed>>
	 * }
	 */
	public function list_entries( string $locale, string $search = '', int $page = 1, int $per_page = 50 ): array {
		$per_page    = max( 1, min( 50, $per_page ) );
		$page        = max( 1, $page );
		$entries     = array_values( $this->collect_configured_entries() );
		$stored_map  = $this->translations->get_options_for_locale( $locale );
		$needle      = strtolower( trim( $search ) );
		$filtered    = array();
		$translated  = 0;

		foreach ( $entries as $e ) {
			$fk          = $e['field_key'];
			$hash        = $this->translations->hash_text( $e['source_text'] );
			$row         = $stored_map[ $fk ][ $hash ] ?? null;
			$tr_text     = is_array( $row ) ? (string) ( $row['translated_text'] ?? '' ) : '';
			$is_manual   = is_array( $row ) && 1 === (int) ( $row['is_manual'] ?? 0 );
			$has_tr      = '' !== trim( $tr_text );
			if ( $has_tr ) {
				++$translated;
			}

			if ( '' !== $needle ) {
				$hay = strtolower(
					$e['group'] . ' ' . $e['option_name'] . ' ' . $e['path'] . ' ' . $e['source_text'] . ' ' . $tr_text
				);
				if ( ! str_contains( $hay, $needle ) ) {
					continue;
				}
			}

			$filtered[] = array(
				'field_key'       => $fk,
				'option_name'     => $e['option_name'],
				'path'            => $e['path'],
				'key_name'        => $e['key_name'],
				'group'           => $e['group'],
				'label'           => $e['label'],
				'source_text'     => $e['source_text'],
				'translated_text' => $tr_text,
				'status'          => $has_tr ? 'translated' : 'untranslated',
				'is_manual'       => $is_manual,
				'is_html'         => $e['is_html'],
				'is_url'          => $e['is_url'],
			);
		}

		$total       = count( $filtered );
		$total_pages = max( 1, (int) ceil( $total / $per_page ) );
		$page        = min( $page, $total_pages );
		$offset      = ( $page - 1 ) * $per_page;

		return array(
			'locale'      => $locale,
			'total'       => $total,
			'translated'  => $translated,
			'page'        => $page,
			'per_page'    => $per_page,
			'total_pages' => $total_pages,
			'items'       => array_slice( $filtered, $offset, $per_page ),
		);
	}

	/**
	 * Build compact Live Editor lookup index (<= 500 entries, plain text <= 300 chars) for Administrators.
	 *
	 * @param int $max Maximum entries included.
	 * @return array<int, array{fieldKey: string, group: string, keyName: string, label: string, source: string, isHtml: bool}>
	 */
	public function build_live_editor_index( int $max = 500 ): array {
		$limit = max( 1, min( 500, $max ) );
		$out   = array();
		foreach ( $this->collect_configured_entries() as $e ) {
			if ( count( $out ) >= $limit ) {
				break;
			}
			if ( $e['is_url'] ) {
				continue;
			}
			$plain = $e['is_html']
				? trim( preg_replace( '/\s+/', ' ', function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $e['source_text'] ) : strip_tags( $e['source_text'] ) ) ?? '' ) // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
				: trim( preg_replace( '/\s+/', ' ', $e['source_text'] ) ?? '' );
			$plain = html_entity_decode( $plain, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( '' === $plain || strlen( $plain ) > 300 ) {
				continue;
			}
			$out[] = array(
				'fieldKey' => $e['field_key'],
				'group'    => $e['group'],
				'keyName'  => $e['key_name'],
				'label'    => $e['label'],
				'source'   => $plain,
				'isHtml'   => $e['is_html'],
			);
		}
		return $out;
	}

	/**
	 * Clear in-memory caches (called after admin saves or during tests).
	 */
	public function reset_runtime_cache(): void {
		$this->locale_cache = array();
		$this->applied_map  = array();
	}

	/**
	 * Check whether current execution is a frontend secondary-language request.
	 */
	private function is_frontend_secondary_request(): bool {
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return false;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return false;
		}
		return $this->router->is_secondary_language();
	}

	/**
	 * Load all option translations for `$locale` in 1 query per request.
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	private function get_locale_map( string $locale ): array {
		if ( ! isset( $this->locale_cache[ $locale ] ) ) {
			$this->locale_cache[ $locale ] = $this->translations->get_options_for_locale( $locale );
		}
		return $this->locale_cache[ $locale ];
	}

	/**
	 * Recursively translate matching string leaves in an option value and record replacements for `pre_update_option`.
	 *
	 * @param string                                             $option_name Option name.
	 * @param string                                             $dot_path    Current dot path.
	 * @param mixed                                              $value       Current option node value.
	 * @param bool|array<string, mixed>                          $tree        Expected config tree node.
	 * @param array<string, array<string, array<string, mixed>>> $map         Preloaded option translation map.
	 * @return mixed
	 */
	private function translate_node( string $option_name, string $dot_path, mixed $value, bool|array $tree, array $map ): mixed {
		if ( true === $tree ) {
			if ( is_string( $value ) && '' !== trim( $value ) ) {
				$fk   = self::make_storage_field_key( $option_name, $dot_path );
				$hash = $this->translations->hash_text( $value );
				$row  = $map[ $fk ][ $hash ] ?? null;
				if ( is_array( $row ) ) {
					$tr = (string) ( $row['translated_text'] ?? '' );
					if ( '' !== $tr && $tr !== $value ) {
						$this->applied_map[ $option_name ][ $dot_path ] = array(
							'source'     => $value,
							'translated' => $tr,
						);
						return $tr;
					}
				}
			} elseif ( is_array( $value ) ) {
				// Wildcard leaf matching an array branch: descend safely into string leaves.
				foreach ( $value as $k => $sub ) {
					$child_path   = '' === $dot_path ? (string) $k : ( $dot_path . '.' . (string) $k );
					$value[ $k ]  = $this->translate_node( $option_name, $child_path, $sub, true, $map );
				}
			}
			return $value;
		}

		if ( ! is_array( $tree ) ) {
			return $value;
		}

		if ( is_array( $value ) ) {
			foreach ( $value as $actual_key => $sub_val ) {
				$actual_str = (string) $actual_key;
				$matched    = $this->match_child_tree( $tree, $actual_str );
				if ( null === $matched ) {
					continue;
				}
				$child_path           = '' === $dot_path ? $actual_str : ( $dot_path . '.' . $actual_str );
				$value[ $actual_key ] = $this->translate_node( $option_name, $child_path, $sub_val, $matched, $map );
			}
			return $value;
		}

		if ( $value instanceof \stdClass ) {
			$clone = clone $value;
			foreach ( get_object_vars( $clone ) as $actual_key => $sub_val ) {
				$matched = $this->match_child_tree( $tree, (string) $actual_key );
				if ( null === $matched ) {
					continue;
				}
				$child_path          = '' === $dot_path ? (string) $actual_key : ( $dot_path . '.' . (string) $actual_key );
				$clone->$actual_key  = $this->translate_node( $option_name, $child_path, $sub_val, $matched, $map );
			}
			return $clone;
		}

		return $value;
	}

	/**
	 * Restore recorded translated leaves back to their canonical sources prior to DB writes.
	 *
	 * @param mixed                                                      $value   Candidate new option value.
	 * @param string                                                     $path    Current dot path.
	 * @param array<string, array{source: string, translated: string}>   $applied Recorded replacements map.
	 * @return mixed
	 */
	private function restore_node( mixed $value, string $path, array $applied ): mixed {
		if ( is_string( $value ) ) {
			if ( isset( $applied[ $path ] ) && $value === $applied[ $path ]['translated'] ) {
				return $applied[ $path ]['source'];
			}
			return $value;
		}

		if ( is_array( $value ) ) {
			foreach ( $value as $k => $sub ) {
				$child_path  = '' === $path ? (string) $k : ( $path . '.' . (string) $k );
				$value[ $k ] = $this->restore_node( $sub, $child_path, $applied );
			}
			return $value;
		}

		if ( $value instanceof \stdClass ) {
			$clone = clone $value;
			foreach ( get_object_vars( $clone ) as $k => $sub ) {
				$child_path = '' === $path ? (string) $k : ( $path . '.' . (string) $k );
				$clone->$k  = $this->restore_node( $sub, $child_path, $applied );
			}
			return $clone;
		}

		return $value;
	}

	/**
	 * Collect live translatable string leaves from a raw option value matching `$tree`.
	 *
	 * @param string                    $option_name Option name.
	 * @param string                    $group       Human group label.
	 * @param string                    $dot_path    Current dot path.
	 * @param mixed                     $value       Current option value.
	 * @param bool|array<string, mixed> $tree        Config tree node.
	 * @param array<string, mixed>      $entries     Output entries map (by reference).
	 * @param int                       $limit       Hard entry limit.
	 */
	private function collect_leaves_from_value(
		string $option_name,
		string $group,
		string $dot_path,
		mixed $value,
		bool|array $tree,
		array &$entries,
		int $limit
	): void {
		if ( count( $entries ) >= $limit ) {
			return;
		}

		if ( true === $tree ) {
			if ( is_string( $value ) ) {
				$trimmed = trim( $value );
				if ( '' === $trimmed || is_numeric( $trimmed ) ) {
					return;
				}
				// Skip strings with no letters (pure symbols/punctuation/color codes like #ffffff).
				if ( 1 === preg_match( '/^#[0-9a-f]{3,8}$/i', $trimmed ) || 1 !== preg_match( '/\p{L}/u', $trimmed ) ) {
					return;
				}
				$fk       = self::make_storage_field_key( $option_name, $dot_path );
				$key_name = '' !== $dot_path ? $dot_path : $option_name;
				$entries[ $fk ] = array(
					'field_key'   => $fk,
					'option_name' => $option_name,
					'path'        => $dot_path,
					'key_name'    => $key_name,
					'group'       => $group,
					'label'       => $group . ' · ' . $key_name,
					'source_text' => $value,
					'is_html'     => self::is_html_value( $value ),
					'is_url'      => self::is_url_value( $value ),
				);
			} elseif ( is_array( $value ) ) {
				foreach ( $value as $k => $sub ) {
					if ( count( $entries ) >= $limit ) {
						break;
					}
					$child_path = '' === $dot_path ? (string) $k : ( $dot_path . '.' . (string) $k );
					$this->collect_leaves_from_value( $option_name, $group, $child_path, $sub, true, $entries, $limit );
				}
			}
			return;
		}

		if ( ! is_array( $tree ) ) {
			return;
		}

		if ( is_array( $value ) ) {
			foreach ( $value as $actual_key => $sub_val ) {
				if ( count( $entries ) >= $limit ) {
					break;
				}
				$actual_str = (string) $actual_key;
				$matched    = $this->match_child_tree( $tree, $actual_str );
				if ( null === $matched ) {
					continue;
				}
				$child_path = '' === $dot_path ? $actual_str : ( $dot_path . '.' . $actual_str );
				$this->collect_leaves_from_value( $option_name, $group, $child_path, $sub_val, $matched, $entries, $limit );
			}
		} elseif ( $value instanceof \stdClass ) {
			foreach ( get_object_vars( $value ) as $actual_key => $sub_val ) {
				if ( count( $entries ) >= $limit ) {
					break;
				}
				$matched = $this->match_child_tree( $tree, (string) $actual_key );
				if ( null === $matched ) {
					continue;
				}
				$child_path = '' === $dot_path ? (string) $actual_key : ( $dot_path . '.' . (string) $actual_key );
				$this->collect_leaves_from_value( $option_name, $group, $child_path, $sub_val, $matched, $entries, $limit );
			}
		}
	}

	/**
	 * Match an actual array/object key against exact keys first, then wildcard patterns in `$tree`.
	 *
	 * @param array<string, mixed> $tree       Branch node.
	 * @param string               $actual_key Key name from option value.
	 * @return bool|array<string, mixed>|null
	 */
	private function match_child_tree( array $tree, string $actual_key ): bool|array|null {
		if ( array_key_exists( $actual_key, $tree ) ) {
			$exact = $tree[ $actual_key ];
			return ( is_bool( $exact ) || is_array( $exact ) ) ? $exact : null;
		}
		foreach ( $tree as $pattern => $sub ) {
			$pat_str = (string) $pattern;
			if ( str_contains( $pat_str, '*' ) && LanguageConfigReader::match_key_pattern( $pat_str, $actual_key ) ) {
				return ( is_bool( $sub ) || is_array( $sub ) ) ? $sub : null;
			}
		}
		return null;
	}
}
