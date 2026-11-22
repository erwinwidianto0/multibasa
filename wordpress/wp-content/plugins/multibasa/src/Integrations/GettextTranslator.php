<?php
/**
 * Theme & Plugin Gettext (.po / .mo / .l10n.php / .json + Live PHP Source Extractor).
 *
 * Hooks BOTH `load_translation_file` (WP 6.5+ Performant Translations) AND
 * `load_textdomain_mofile`, preloads compiled MultiBasa overrides on `init`, and
 * automatically extracts translatable strings from PHP source files for themes/plugins
 * that do not bundle `.pot` files (including modern WordPress.org block themes).
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Integrations;

use MultiBasa\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class GettextTranslator {

	private Settings $settings;
	private PoParser $parser;
	private MoCompiler $compiler;
	private SourceStringExtractor $extractor;

	public function __construct(
		Settings $settings,
		?PoParser $parser = null,
		?MoCompiler $compiler = null,
		?SourceStringExtractor $extractor = null
	) {
		$this->settings  = $settings;
		$this->parser    = $parser ?? new PoParser();
		$this->compiler  = $compiler ?? new MoCompiler();
		$this->extractor = $extractor ?? new SourceStringExtractor();
	}

	/**
	 * Register runtime translation file override hooks (WP 6.4 through 7.x).
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get( 'enable_gettext', true ) ) {
			return;
		}

		// WordPress 6.5+ Performant Translations (.l10n.php & .mo).
		add_filter( 'load_translation_file', array( $this, 'filter_translation_file' ), 20, 3 );
		// Classic WordPress .mo fallback hook.
		add_filter( 'load_textdomain_mofile', array( $this, 'filter_mofile' ), 20, 2 );
		// Preload compiled MultiBasa overrides on `init` so even default/JIT domains apply immediately.
		add_action( 'init', array( $this, 'preload_compiled_overrides' ), 20 );
	}

	/**
	 * Preload compiled `.l10n.php` / `.mo` overrides matching the current active locale.
	 */
	public function preload_compiled_overrides(): void {
		$dir = $this->get_override_dir();
		if ( ! is_dir( $dir ) || ! function_exists( 'load_textdomain' ) ) {
			return;
		}

		$locale = function_exists( 'determine_locale' ) ? (string) determine_locale() : (string) get_locale();
		$safe   = preg_replace( '/[^a-zA-Z0-9_-]/', '', $locale ) ?? '';
		if ( '' === $safe ) {
			return;
		}

		$files = glob( $dir . '/*-' . $safe . '.mo' );
		if ( ! is_array( $files ) ) {
			return;
		}

		$suffix = '-' . $safe . '.mo';
		foreach ( $files as $mo_file ) {
			$base   = basename( $mo_file );
			$domain = substr( $base, 0, -strlen( $suffix ) );
			if ( '' === $domain || 'default' === $domain ) {
				// WordPress Core (`default`) override is layered first in Router::reload_core_locale().
				continue;
			}
			if ( ! is_textdomain_loaded( $domain ) ) {
				load_textdomain( $domain, $mo_file, $safe );
			}
		}
	}

	/**
	 * Override translation file path with MultiBasa's safe compiled file when present.
	 *
	 * @param mixed $file   Resolved translation file path.
	 * @param mixed $domain Text domain.
	 * @param mixed $locale Requested locale.
	 * @return string|false
	 */
	public function filter_translation_file( mixed $file, mixed $domain, mixed $locale ): string|false {
		$safe_domain = sanitize_key( (string) ( $domain ?? '' ) );
		$safe_locale = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) ( $locale ?? '' ) ) ?? '';
		if ( '' === $safe_domain || '' === $safe_locale || 'default' === $safe_domain ) {
			return is_string( $file ) ? $file : false;
		}

		$base = $this->get_override_dir();
		$php  = $base . '/' . $safe_domain . '-' . $safe_locale . '.l10n.php';
		$mo   = $base . '/' . $safe_domain . '-' . $safe_locale . '.mo';

		if ( is_string( $file ) && str_ends_with( $file, '.l10n.php' ) && file_exists( $php ) ) {
			return $php;
		}
		if ( file_exists( $php ) ) {
			return $php;
		}
		if ( file_exists( $mo ) ) {
			return $mo;
		}

		return is_string( $file ) ? $file : false;
	}

	/**
	 * Classic `load_textdomain_mofile` override hook.
	 */
	public function filter_mofile( mixed $mofile, mixed $domain ): string {
		$mo_str      = (string) ( $mofile ?? '' );
		$safe_domain = sanitize_key( (string) ( $domain ?? '' ) );
		if ( '' === $safe_domain || 'default' === $safe_domain ) {
			return $mo_str;
		}
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$mo     = $this->get_override_dir() . '/' . $safe_domain . '-' . $locale . '.mo';
		return file_exists( $mo ) ? $mo : $mo_str;
	}

	/**
	 * Scan WordPress Core (`default`) plus 100% of installed Themes, Plugins, and MU-Plugins.
	 *
	 * @return array<int, array{type: string, name: string, slug: string, domain: string, is_active: bool, has_pot: bool, source_path: string, source_dir: string}>
	 */
	public function scan_domains(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$active_stylesheet = function_exists( 'get_stylesheet' ) ? (string) get_stylesheet() : '';
		$active_template   = function_exists( 'get_template' ) ? (string) get_template() : '';
		$active_plugins    = (array) get_option( 'active_plugins', array() );
		$network_plugins   = is_multisite() ? array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) : array();
		$active_plugin_set = array_flip( array_merge( $active_plugins, $network_plugins ) );

		$items = array();
		$seen  = array();

		// 0. WordPress Core System (`default` text domain).
		$core_pos = glob( WP_LANG_DIR . '/*.po' );
		$core_src = ( is_array( $core_pos ) && ! empty( $core_pos ) ) ? (string) $core_pos[0] : '';
		$wpinc    = defined( 'WPINC' ) ? ABSPATH . WPINC : ABSPATH . 'wp-includes';
		$items[]  = array(
			'type'        => 'core',
			'name'        => 'WordPress Core (Sistem)',
			'slug'        => 'wordpress-core',
			'domain'      => 'default',
			'is_active'   => true,
			'has_pot'     => '' !== $core_src,
			'source_path' => $core_src,
			'source_dir'  => $wpinc,
		);

		// 1. All installed Themes (Active + Parent + Inactive).
		foreach ( wp_get_themes() as $theme_slug => $theme ) {
			$slug   = (string) $theme_slug;
			$domain = (string) $theme->get( 'TextDomain' );
			if ( '' === $domain ) {
				$domain = $slug;
			}
			$dir    = (string) $theme->get_stylesheet_directory();
			$source = $this->find_source_catalog( $dir, $domain, 'theme' );
			$active = ( $slug === $active_stylesheet || $slug === $active_template );

			$items[] = array(
				'type'        => 'theme',
				'name'        => (string) $theme->get( 'Name' ),
				'slug'        => $slug,
				'domain'      => $domain,
				'is_active'   => $active,
				'has_pot'     => '' !== $source,
				'source_path' => $source,
				'source_dir'  => $dir,
			);
			$seen[ 'theme:' . strtolower( $domain ) ] = true;
		}

		// 2. All installed Plugins (folder plugins & single-file plugins).
		foreach ( get_plugins() as $plugin_file => $meta ) {
			$dir_slug   = dirname( (string) $plugin_file );
			$is_single  = ( '.' === $dir_slug || '' === $dir_slug );
			$clean_slug = $is_single ? basename( (string) $plugin_file, '.php' ) : $dir_slug;
			$domain     = '' !== (string) ( $meta['TextDomain'] ?? '' ) ? (string) $meta['TextDomain'] : $clean_slug;
			$source_dir = $is_single ? WP_PLUGIN_DIR . '/' . (string) $plugin_file : WP_PLUGIN_DIR . '/' . $dir_slug;
			$source     = $is_single ? '' : $this->find_source_catalog( $source_dir, $domain, 'plugin' );

			$items[] = array(
				'type'        => 'plugin',
				'name'        => (string) ( $meta['Name'] ?? $domain ),
				'slug'        => $clean_slug,
				'domain'      => $domain,
				'is_active'   => isset( $active_plugin_set[ $plugin_file ] ),
				'has_pot'     => '' !== $source,
				'source_path' => $source,
				'source_dir'  => $source_dir,
			);
			$seen[ 'plugin:' . strtolower( $domain ) ] = true;
		}

		// 3. Must-Use Plugins (wp-content/mu-plugins/).
		if ( function_exists( 'get_mu_plugins' ) && defined( 'WPMU_PLUGIN_DIR' ) && is_dir( WPMU_PLUGIN_DIR ) ) {
			foreach ( get_mu_plugins() as $mu_file => $meta ) {
				$clean_slug = basename( (string) $mu_file, '.php' );
				$domain     = '' !== (string) ( $meta['TextDomain'] ?? '' ) ? (string) $meta['TextDomain'] : $clean_slug;
				if ( isset( $seen[ 'plugin:' . strtolower( $domain ) ] ) ) {
					continue;
				}
				$items[] = array(
					'type'        => 'plugin',
					'name'        => (string) ( $meta['Name'] ?? $domain ) . ' (MU)',
					'slug'        => $clean_slug,
					'domain'      => $domain,
					'is_active'   => true,
					'has_pot'     => false,
					'source_path' => '',
					'source_dir'  => WPMU_PLUGIN_DIR . '/' . (string) $mu_file,
				);
			}
		}

		// Sort: WordPress Core first, then Active items, then Themes before Plugins, then alphabetically by name.
		$type_rank = array( 'core' => 0, 'theme' => 1, 'plugin' => 2 );
		usort(
			$items,
			static function ( array $a, array $b ) use ( $type_rank ): int {
				if ( 'core' === $a['type'] || 'core' === $b['type'] ) {
					return ( $type_rank[ $a['type'] ] ?? 9 ) <=> ( $type_rank[ $b['type'] ] ?? 9 );
				}
				if ( $a['is_active'] !== $b['is_active'] ) {
					return $a['is_active'] ? -1 : 1;
				}
				if ( $a['type'] !== $b['type'] ) {
					return ( $type_rank[ $a['type'] ] ?? 9 ) <=> ( $type_rank[ $b['type'] ] ?? 9 );
				}
				return strcasecmp( $a['name'], $b['name'] );
			}
		);

		return $items;
	}

	/**
	 * Return list of installed official WordPress Core language pack locales (e.g., ['ar', 'id_ID', 'ko_KR']).
	 *
	 * @return array<int, string>
	 */
	public function get_installed_core_locales(): array {
		if ( function_exists( 'get_available_languages' ) ) {
			return array_values( array_map( 'strval', get_available_languages() ) );
		}
		return array();
	}

	/**
	 * Download and install official WordPress Core language packs via WordPress.org Translation API.
	 *
	 * @param array<int, string> $locales Target locales to install.
	 * @return array<string, string> Map of locale => 'installed' | 'already_installed' | 'skipped_default' | 'unavailable'.
	 */
	public function install_core_language_packs( array $locales ): array {
		if ( ! function_exists( 'request_filesystem_credentials' ) && file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! function_exists( 'wp_download_language_pack' ) && file_exists( ABSPATH . 'wp-admin/includes/translation-install.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		}

		$installed = array_flip( $this->get_installed_core_locales() );
		$results   = array();

		foreach ( $locales as $raw_locale ) {
			$loc = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $raw_locale ) ?? '';
			if ( '' === $loc ) {
				continue;
			}
			if ( 'en_US' === $loc ) {
				$results[ $loc ] = 'skipped_default';
				continue;
			}
			if ( isset( $installed[ $loc ] ) ) {
				$results[ $loc ] = 'already_installed';
				continue;
			}
			if ( ! function_exists( 'wp_download_language_pack' ) ) {
				$results[ $loc ] = 'unavailable';
				continue;
			}
			$downloaded      = wp_download_language_pack( $loc );
			$results[ $loc ] = ( is_string( $downloaded ) && '' !== $downloaded ) ? 'installed' : 'unavailable';
		}

		return $results;
	}

	/**
	 * Load catalog entries for ANY installed theme/plugin + locale.
	 *
	 * Resolution order:
	 * 1. Base strings from `.pot` / existing `.po` — OR automatic live PHP source code scan
	 *    when no `.pot`/`.po` template exists (or when `$force_rescan` is true).
	 * 2. Overlay existing translations from WP core language packs (`.po` / `.l10n.php`)
	 *    and finally MultiBasa's own override `.po` (highest priority).
	 *
	 * @param string $domain       Text domain.
	 * @param string $locale       Target locale (e.g., 'id_ID').
	 * @param bool   $force_rescan Re-scan PHP source files and merge with existing translations.
	 * @return array{headers: array<string, string>, entries: array<int, array<string, mixed>>, source: string, source_mode: string}
	 */
	public function load_catalog( string $domain, string $locale, bool $force_rescan = false ): array {
		$safe_domain = sanitize_key( $domain );
		$safe_locale = preg_replace( '/[^a-zA-Z0-9_-]/', '', $locale ) ?? '';
		$domain_meta = $this->find_domain_meta( $safe_domain );

		$is_core     = ( 'default' === $safe_domain );
		$override_po = $this->get_override_dir() . '/' . $safe_domain . '-' . $safe_locale . '.po';
		$wp_lang_po  = $is_core
			? array( WP_LANG_DIR . '/' . $safe_locale . '.po' )
			: array(
				WP_LANG_DIR . '/plugins/' . $safe_domain . '-' . $safe_locale . '.po',
				WP_LANG_DIR . '/themes/' . $safe_domain . '-' . $safe_locale . '.po',
			);
		$wp_lang_php = $is_core
			? array( WP_LANG_DIR . '/' . $safe_locale . '.l10n.php' )
			: array(
				WP_LANG_DIR . '/plugins/' . $safe_domain . '-' . $safe_locale . '.l10n.php',
				WP_LANG_DIR . '/themes/' . $safe_domain . '-' . $safe_locale . '.l10n.php',
			);

		$headers     = array( 'Language' => $safe_locale );
		$base_map    = array();
		$source_used = '';
		$source_mode = 'empty';

		// Step A: Load base template entries (.pot / .po OR live PHP source extraction).
		if ( ! $force_rescan && $this->is_allowed_read_path( $override_po ) && is_readable( $override_po ) ) {
			$parsed      = $this->parser->parse( (string) file_get_contents( $override_po ) );
			$headers     = array_merge( $headers, $parsed['headers'] );
			$base_map    = $this->index_entries( $parsed['entries'] );
			$source_used = $override_po;
			$source_mode = 'override';
		}

		// For WordPress Core (`default`), extract frontend core strings as clean curated base so users
		// don't drown in 6,000 wp-admin strings while still overlaying full official WP translations below.
		if ( ( empty( $base_map ) || $force_rescan ) && $is_core && null !== $domain_meta && '' !== $domain_meta['source_dir'] ) {
			$src_dir = $domain_meta['source_dir'];
			if ( $this->is_allowed_read_path( $src_dir ) ) {
				$extracted = $this->extractor->extract_core_frontend( $src_dir );
				if ( ! empty( $extracted ) ) {
					$base_map    = $this->index_entries( $extracted );
					$source_used = 'source://wordpress-core';
					$source_mode = 'source_scan';
				}
			}
		}

		if ( empty( $base_map ) && ! $force_rescan ) {
			foreach ( $wp_lang_po as $path ) {
				if ( $this->is_allowed_read_path( $path ) && is_readable( $path ) ) {
					$parsed      = $this->parser->parse( (string) file_get_contents( $path ) );
					$headers     = array_merge( $headers, $parsed['headers'] );
					$base_map    = $this->index_entries( $parsed['entries'] );
					$source_used = $path;
					$source_mode = 'wp_po';
					break;
				}
			}
		}

		if ( empty( $base_map ) && ! $force_rescan && ! $is_core && null !== $domain_meta && '' !== $domain_meta['source_path'] ) {
			$pot_path = $domain_meta['source_path'];
			if ( $this->is_allowed_read_path( $pot_path ) && is_readable( $pot_path ) ) {
				$parsed      = $this->parser->parse( (string) file_get_contents( $pot_path ) );
				$headers     = array_merge( $headers, $parsed['headers'] );
				$base_map    = $this->index_entries( $parsed['entries'] );
				$source_used = $pot_path;
				$source_mode = 'pot';
			}
		}

		// Live PHP / block.json / theme.json source extraction whenever no template exists or user clicked Rescan!
		if ( ( empty( $base_map ) || $force_rescan ) && ! $is_core && null !== $domain_meta && '' !== $domain_meta['source_dir'] ) {
			$src_dir = $domain_meta['source_dir'];
			if ( $this->is_allowed_read_path( $src_dir ) ) {
				$extracted = $this->extractor->extract_from_path( $src_dir, $domain_meta['domain'] );
				if ( ! empty( $extracted ) ) {
					$base_map    = $this->index_entries( $extracted );
					$source_used = 'source://' . $domain_meta['slug'];
					$source_mode = 'source_scan';
				}
			}
		}

		// Step B: Overlay WP Core `.l10n.php` language pack translations (only matching base keys for Core so UI stays focused).
		foreach ( $wp_lang_php as $l10n_path ) {
			if ( $this->is_allowed_read_path( $l10n_path ) && is_readable( $l10n_path ) ) {
				$loaded = include $l10n_path;
				if ( is_array( $loaded ) && is_array( $loaded['messages'] ?? null ) ) {
					$this->merge_l10n_messages( $base_map, $loaded['messages'], $is_core && ! empty( $base_map ) );
					if ( '' === $source_used ) {
						$source_used = $l10n_path;
						$source_mode = 'wp_l10n_php';
					}
					break;
				}
			}
		}

		// Step C: Overlay existing WP `.po` and MultiBasa override `.po` so user/AI edits are NEVER lost on rescan!
		foreach ( $wp_lang_po as $path ) {
			if ( $path !== $source_used && $this->is_allowed_read_path( $path ) && is_readable( $path ) ) {
				$parsed = $this->parser->parse( (string) file_get_contents( $path ) );
				$this->merge_po_translations( $base_map, $parsed['entries'], $is_core && ! empty( $base_map ) );
			}
		}
		if ( $override_po !== $source_used && $this->is_allowed_read_path( $override_po ) && is_readable( $override_po ) ) {
			$parsed  = $this->parser->parse( (string) file_get_contents( $override_po ) );
			$headers = array_merge( $headers, $parsed['headers'] );
			$this->merge_po_translations( $base_map, $parsed['entries'] );
		}

		return array(
			'headers'     => $headers,
			'entries'     => array_values( $base_map ),
			'source'      => $source_used,
			'source_mode' => $source_mode,
		);
	}

	/**
	 * Save edited entries and compile .po + .mo + WP 6.5+ .l10n.php + Jed .json atomically.
	 *
	 * @param string                           $domain  Text domain.
	 * @param string                           $locale  Target locale.
	 * @param array<int, array<string, mixed>> $entries Entries list.
	 * @param array<string, string>            $headers Optional headers.
	 * @return array{ok: bool, files: array<int, string>}
	 */
	public function save_and_compile( string $domain, string $locale, array $entries, array $headers = array() ): array {
		$safe_domain         = sanitize_key( $domain );
		$safe_locale         = preg_replace( '/[^a-zA-Z0-9_-]/', '', $locale ) ?? '';
		$headers['Language'] = $safe_locale;

		$prefix   = $safe_domain . '-' . $safe_locale;
		$po_str   = $this->parser->serialize( $entries, $headers );
		$mo_bin   = $this->compiler->compile_mo( $entries, $headers );
		$l10n_php = $this->compiler->compile_l10n_php( $entries, $headers );
		$jed_json = $this->compiler->compile_jed_json( $entries, $safe_domain, $safe_locale );

		$ok_po   = $this->compiler->write_override_file( $prefix . '.po', $po_str );
		$ok_mo   = $this->compiler->write_override_file( $prefix . '.mo', $mo_bin );
		$ok_php  = $this->compiler->write_override_file( $prefix . '.l10n.php', $l10n_php );
		$ok_json = $this->compiler->write_override_file( $prefix . '.json', $jed_json );

		return array(
			'ok'    => ( $ok_po && $ok_mo && $ok_php && $ok_json ),
			'files' => array(
				$prefix . '.po',
				$prefix . '.mo',
				$prefix . '.l10n.php',
				$prefix . '.json',
			),
		);
	}

	public function get_override_dir(): string {
		return rtrim( (string) WP_CONTENT_DIR, '/\\' ) . '/languages/multibasa';
	}

	/**
	 * Locate domain metadata from scan_domains() cleanly.
	 *
	 * @return ?array{type: string, name: string, slug: string, domain: string, is_active: bool, has_pot: bool, source_path: string, source_dir: string}
	 */
	private function find_domain_meta( string $safe_domain ): ?array {
		foreach ( $this->scan_domains() as $item ) {
			if ( sanitize_key( $item['domain'] ) === $safe_domain ) {
				return $item;
			}
		}
		return null;
	}

	/**
	 * Locate .pot or default .po file inside a plugin/theme folder or WP_LANG_DIR safely.
	 */
	private function find_source_catalog( string $dir, string $domain, string $type = 'plugin' ): string {
		$candidates = array(
			$dir . '/languages/' . $domain . '.pot',
			$dir . '/lang/' . $domain . '.pot',
			$dir . '/' . $domain . '.pot',
			$dir . '/languages/' . $domain . '-en_US.po',
		);

		foreach ( array( $dir . '/languages/*.pot', $dir . '/lang/*.pot' ) as $pattern ) {
			$found = glob( $pattern );
			if ( is_array( $found ) && ! empty( $found ) ) {
				$candidates[] = (string) $found[0];
			}
		}

		$wp_sub = 'theme' === $type ? 'themes' : 'plugins';
		$wp_pos = glob( WP_LANG_DIR . '/' . $wp_sub . '/' . sanitize_key( $domain ) . '-*.po' );
		if ( is_array( $wp_pos ) && ! empty( $wp_pos ) ) {
			$candidates[] = (string) $wp_pos[0];
		}

		foreach ( $candidates as $path ) {
			if ( file_exists( $path ) && $this->is_allowed_read_path( $path ) ) {
				return $path;
			}
		}
		return '';
	}

	/**
	 * Index entries by `context . \x04 . original`.
	 *
	 * @param array<int, array<string, mixed>> $entries Entry list.
	 * @return array<string, array<string, mixed>>
	 */
	private function index_entries( array $entries ): array {
		$map = array();
		foreach ( $entries as $e ) {
			$orig = (string) ( $e['original'] ?? '' );
			if ( '' === $orig ) {
				continue;
			}
			$ctx         = isset( $e['context'] ) && '' !== (string) $e['context'] ? (string) $e['context'] : '';
			$key         = $ctx . "\x04" . $orig;
			$map[ $key ] = $e;
		}
		return $map;
	}

	/**
	 * Overlay translations from another parsed PO list onto `$base_map` without losing new source strings.
	 *
	 * @param array<string, array<string, mixed>> $base_map      Target entries map (by ref).
	 * @param array<int, array<string, mixed>>    $overlay       Existing translated entries.
	 * @param bool                                $existing_only When true, only fill keys already in `$base_map`.
	 */
	private function merge_po_translations( array &$base_map, array $overlay, bool $existing_only = false ): void {
		foreach ( $overlay as $e ) {
			$orig = (string) ( $e['original'] ?? '' );
			if ( '' === $orig ) {
				continue;
			}
			$ctx = isset( $e['context'] ) && '' !== (string) $e['context'] ? (string) $e['context'] : '';
			$key = $ctx . "\x04" . $orig;

			if ( isset( $base_map[ $key ] ) ) {
				if ( ! empty( $e['plural'] ) && ! empty( $e['translations'] ) ) {
					$base_map[ $key ]['translations'] = $e['translations'];
					$base_map[ $key ]['fuzzy']        = ! empty( $e['fuzzy'] );
				} elseif ( '' !== trim( (string) ( $e['translation'] ?? '' ) ) ) {
					$base_map[ $key ]['translation'] = (string) $e['translation'];
					$base_map[ $key ]['fuzzy']       = ! empty( $e['fuzzy'] );
				}
			} elseif ( ! $existing_only && ( '' !== trim( (string) ( $e['translation'] ?? '' ) ) || ! empty( $e['translations'] ) ) ) {
				$base_map[ $key ] = $e;
			}
		}
	}

	/**
	 * Overlay WP 6.5+ `.l10n.php` messages array onto `$base_map`.
	 *
	 * @param array<string, array<string, mixed>> $base_map      Target entries map (by ref).
	 * @param array<string, string>               $messages      Messages from `.l10n.php`.
	 * @param bool                                $existing_only When true, only fill keys already in `$base_map`.
	 */
	private function merge_l10n_messages( array &$base_map, array $messages, bool $existing_only = false ): void {
		foreach ( $messages as $raw_key => $raw_val ) {
			$k_str = (string) $raw_key;
			$v_str = (string) $raw_val;
			if ( '' === $k_str || '' === $v_str ) {
				continue;
			}
			$ctx  = '';
			$orig = $k_str;
			if ( str_contains( $k_str, "\x04" ) ) {
				list( $ctx, $orig ) = explode( "\x04", $k_str, 2 );
			}
			$key = $ctx . "\x04" . $orig;

			if ( isset( $base_map[ $key ] ) ) {
				if ( str_contains( $v_str, "\x00" ) ) {
					$base_map[ $key ]['translations'] = explode( "\x00", $v_str );
				} else {
					$base_map[ $key ]['translation'] = $v_str;
				}
			} elseif ( ! $existing_only ) {
				$has_plural       = str_contains( $v_str, "\x00" );
				$base_map[ $key ] = array(
					'original'     => $orig,
					'plural'       => $has_plural ? $orig : null,
					'context'      => '' !== $ctx ? $ctx : null,
					'translation'  => $has_plural ? '' : $v_str,
					'translations' => $has_plural ? explode( "\x00", $v_str ) : array(),
					'fuzzy'        => false,
				);
			}
		}
	}

	/**
	 * Ensure read path resides strictly inside WP_PLUGIN_DIR, WPMU_PLUGIN_DIR, theme root, wp-includes, or WP_LANG_DIR.
	 */
	private function is_allowed_read_path( string $path ): bool {
		$real = realpath( $path );
		if ( false === $real ) {
			return false;
		}
		$wpinc = defined( 'WPINC' ) ? ABSPATH . WPINC : ABSPATH . 'wp-includes';
		$roots = array(
			realpath( WP_PLUGIN_DIR ),
			realpath( get_theme_root() ),
			realpath( WP_LANG_DIR ),
			realpath( $this->get_override_dir() ),
			realpath( $wpinc ),
		);
		if ( defined( 'WPMU_PLUGIN_DIR' ) ) {
			$roots[] = realpath( (string) WPMU_PLUGIN_DIR );
		}
		$allowed_roots = array_filter( $roots );
		foreach ( $allowed_roots as $root ) {
			if ( is_string( $root ) && ( $real === $root || str_starts_with( $real, $root . DIRECTORY_SEPARATOR ) ) ) {
				return true;
			}
		}
		return false;
	}
}
