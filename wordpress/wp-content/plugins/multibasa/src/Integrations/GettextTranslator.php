<?php
/**
 * Theme & Plugin Gettext (.po / .mo / .json + Live PHP Source Extractor).
 *
 * Hooks BOTH `load_translation_file` (WP 6.5+ Performant Translations) AND
 * `load_textdomain_mofile`, preloads compiled MultiBasa overrides on `init`, and
 * automatically extracts translatable strings from PHP source files for themes/plugins
 * that do not bundle `.pot` files (including modern WordPress.org block themes).
 *
 * All generated catalogs (`.po`, `.mo`, `.json`) are saved exclusively via
 * `MoCompiler` / `LanguageStorage` with zero executable PHP output.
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
	 * Preload compiled `.mo` overrides matching the current active locale.
	 */
	public function preload_compiled_overrides(): void {
		$dir = $this->get_read_dir();
		if ( '' === $dir || ! is_dir( $dir ) || ! function_exists( 'load_textdomain' ) ) {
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
			$mo_file = $this->compiler->resolve_override_file( basename( $mo_file ) );
			if ( '' === $mo_file ) {
				continue;
			}
			$base   = basename( $mo_file );
			$domain = substr( $base, 0, -strlen( $suffix ) );
			if ( '' === $domain || 'default' === $domain ) {
				// WordPress Core (`default`) override is layered first in Router::reload_core_locale().
				continue;
			}
			// 1. Load MultiBasa override first (highest precedence in WP 6.5+ WP_Translation_Controller).
			if ( ! is_textdomain_loaded( $domain ) ) {
				load_textdomain( $domain, $mo_file, $safe );
			}
			// 2. Also layer official WordPress.org plugin/theme language pack behind it so partial overrides never fall back to English!
			foreach ( array( WP_LANG_DIR . '/plugins/' . $domain . '-' . $safe . '.mo', WP_LANG_DIR . '/themes/' . $domain . '-' . $safe . '.mo' ) as $official_mo ) {
				if ( file_exists( $official_mo ) ) {
					load_textdomain( $domain, $official_mo, $safe );
					break;
				}
			}
		}
	}

	/**
	 * Override translation file path with MultiBasa's safe compiled file when present.
	 *
	 * Preserves official WordPress.org `WP_LANG_DIR/{plugins,themes}/` packs as fallback behind
	 * MultiBasa's preloaded override so partial overrides never hide full official translations.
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

		// Never replace an official WP_LANG_DIR/{plugins,themes}/ pack file — MultiBasa overrides are already layered first in preload_compiled_overrides()!
		if (
			is_string( $file ) &&
			( str_contains( $file, '/languages/plugins/' ) || str_contains( $file, '/languages/themes/' ) ) &&
			file_exists( $file )
		) {
			return $file;
		}

		$mo = $this->compiler->resolve_override_file( $safe_domain . '-' . $safe_locale . '.mo' );

		if ( '' !== $mo ) {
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
		if ( ( str_contains( $mo_str, '/languages/plugins/' ) || str_contains( $mo_str, '/languages/themes/' ) ) && file_exists( $mo_str ) ) {
			return $mo_str;
		}
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$safe_locale = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $locale ) ?? '';
		$mo = $this->compiler->resolve_override_file( $safe_domain . '-' . $safe_locale . '.mo' );
		return '' !== $mo ? $mo : $mo_str;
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

		// Also install official WordPress.org Plugin & Theme language packs (WooCommerce, Elementor, Yoast, Astra, etc.)
		// so 100% of official human translations apply instantly with zero wasted AI tokens!
		$this->install_official_plugin_theme_packs( $locales );

		return $results;
	}

	/**
	 * Download and extract official WordPress.org language packs for ALL active plugins & active theme.
	 *
	 * @param array<int, string> $locales Target WP locales (e.g., ['id_ID', 'ko_KR', 'ja']).
	 * @return array<string, int> Count of installed packs per locale.
	 */
	public function install_official_plugin_theme_packs( array $locales ): array {
		if ( ! function_exists( 'translations_api' ) && file_exists( ABSPATH . 'wp-admin/includes/translation-install.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		}
		if ( ! function_exists( 'translations_api' ) || ! class_exists( '\ZipArchive' ) ) {
			return array();
		}

		$wanted_locales = array();
		foreach ( $locales as $raw ) {
			$loc = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $raw ) ?? '';
			if ( '' !== $loc && 'en_US' !== $loc ) {
				$wanted_locales[ $loc ] = true;
			}
		}
		if ( empty( $wanted_locales ) ) {
			return array();
		}

		$storage = $this->compiler->storage()->ensure_writable_storage( false, false );
		if ( ! $this->compiler->storage()->is_status_writable_and_protected( $storage ) ) {
			return array();
		}

		$domains = $this->scan_domains();
		$counts  = array();

		foreach ( $domains as $dom ) {
			if ( empty( $dom['is_active'] ) || 'core' === $dom['type'] ) {
				continue;
			}
			$slug = sanitize_key( (string) ( $dom['slug'] ?? '' ) );
			if ( '' === $slug || 'multibasa' === $slug || 'multibasa-pro' === $slug ) {
				continue;
			}

			$api_type   = 'theme' === $dom['type'] ? 'themes' : 'plugins';
			$target_dir = (string) $storage['dir'];

			$installed_packs = get_option( 'mlbs_official_packs', array() );
			if ( ! is_array( $installed_packs ) ) {
				$installed_packs = array();
			}

			// Skip API call if every requested locale already has an installed official pack.
			$missing_for_slug = array();
			$std_dir          = WP_LANG_DIR . ( 'theme' === $dom['type'] ? '/themes' : '/plugins' );
			foreach ( array_keys( $wanted_locales ) as $loc ) {
				$has_std = file_exists( $std_dir . '/' . $slug . '-' . $loc . '.l10n.php' )
					|| file_exists( $std_dir . '/' . $slug . '-' . $loc . '.mo' );
				$has_mrk = ! empty( $installed_packs[ $slug . '-' . $loc ] );
				if ( ! $has_std && ! $has_mrk ) {
					$missing_for_slug[ $loc ] = true;
				}
			}
			if ( empty( $missing_for_slug ) ) {
				continue;
			}

			$api_res = translations_api(
				$api_type,
				array(
					'slug'    => $slug,
					'version' => (string) ( $dom['version'] ?? '1.0.0' ),
				)
			);
			if ( is_wp_error( $api_res ) || ! is_array( $api_res['translations'] ?? null ) ) {
				continue;
			}

			foreach ( $api_res['translations'] as $tr ) {
				$lang = (string) ( $tr['language'] ?? '' );
				$pkg  = (string) ( $tr['package'] ?? '' );
				if ( ! isset( $missing_for_slug[ $lang ] ) || '' === $pkg || ! wp_http_validate_url( $pkg ) ) {
					continue;
				}

				$resp = wp_safe_remote_get(
					$pkg,
					array(
						'timeout'   => 25,
						'sslverify' => true,
					)
				);
				if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
					continue;
				}
				$zip_body = (string) wp_remote_retrieve_body( $resp );
				if ( '' === $zip_body ) {
					continue;
				}

				if ( $this->compiler->storage()->extract_official_pack_zip( $zip_body, $slug, $lang ) ) {
					$installed_packs[ $slug . '-' . $lang ] = gmdate( 'c' );
					update_option( 'mlbs_official_packs', $installed_packs, false );
					$counts[ $lang ] = ( $counts[ $lang ] ?? 0 ) + 1;
				}
			}
		}

		return $counts;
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
		$override_po = $this->compiler->resolve_override_file( $safe_domain . '-' . $safe_locale . '.po' );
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
		if ( ! $force_rescan && '' !== $override_po && $this->is_allowed_read_path( $override_po ) && is_readable( $override_po ) ) {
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

		// Step B: Overlay WP Core / official WP.org Plugin & Theme `.l10n.php` language pack translations.
		// When base came from MultiBasa's own override `.po`, only fill EMPTY translations so user/AI edits always win!
		$only_fill_empty = ( 'override' === $source_mode );
		foreach ( $wp_lang_php as $l10n_path ) {
			if ( $this->is_allowed_read_path( $l10n_path ) && is_readable( $l10n_path ) ) {
				$loaded = include $l10n_path;
				if ( is_array( $loaded ) && is_array( $loaded['messages'] ?? null ) ) {
					$this->merge_l10n_messages( $base_map, $loaded['messages'], $is_core && ! empty( $base_map ), $only_fill_empty );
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
				$this->merge_po_translations( $base_map, $parsed['entries'], $is_core && ! empty( $base_map ), $only_fill_empty );
			}
		}
		if ( '' !== $override_po && $override_po !== $source_used && $this->is_allowed_read_path( $override_po ) && is_readable( $override_po ) ) {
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
	 * Save edited entries and compile .po + .mo + Jed .json atomically inside protected storage.
	 *
	 * @param string                           $domain  Text domain.
	 * @param string                           $locale  Target locale.
	 * @param array<int, array<string, mixed>> $entries Entries list.
	 * @param array<string, string>            $headers Optional headers.
	 * @return array{ok: bool, files: array<int, string>, error: string, storage: array<string, mixed>|null}
	 */
	public function save_and_compile( string $domain, string $locale, array $entries, array $headers = array() ): array {
		$safe_domain         = sanitize_key( $domain );
		$safe_locale         = preg_replace( '/[^a-zA-Z0-9_-]/', '', $locale ) ?? '';
		$headers['Language'] = $safe_locale;
		$clean_entries       = $this->sanitize_gettext_entries( $entries );

		$prefix   = $safe_domain . '-' . $safe_locale;
		$po_str   = $this->parser->serialize( $clean_entries, $headers );
		$mo_bin   = $this->compiler->compile_mo( $clean_entries, $headers );
		$jed_json = $this->compiler->compile_jed_json( $clean_entries, $safe_domain, $safe_locale );

		$written = $this->compiler->write_bundle_atomically(
			array(
				$prefix . '.po'   => $po_str,
				$prefix . '.mo'   => $mo_bin,
				$prefix . '.json' => $jed_json,
			)
		);

		return array(
			'ok'      => ! empty( $written['ok'] ),
			'files'   => is_array( $written['files'] ?? null ) ? $written['files'] : array(),
			'error'   => (string) ( $written['error'] ?? '' ),
			'storage' => is_array( $written['status'] ?? null ) ? $written['status'] : null,
		);
	}

	/**
	 * Strictly sanitize gettext translation entries before compiling into runtime catalogs
	 * to prevent arbitrary JavaScript, CSS, or unsafe HTML injection.
	 *
	 * @param array<int, array<string, mixed>> $entries Raw entries payload.
	 * @return array<int, array<string, mixed>>
	 */
	public static function sanitize_gettext_entries( array $entries ): array {
		$allowed_html = array(
			'a'      => array(
				'href'   => true,
				'title'  => true,
				'target' => true,
				'rel'    => true,
				'class'  => true,
			),
			'strong' => array( 'class' => true ),
			'b'      => array( 'class' => true ),
			'em'     => array( 'class' => true ),
			'i'      => array( 'class' => true ),
			'span'   => array( 'class' => true ),
			'br'     => array(),
			'code'   => array( 'class' => true ),
			'small'  => array( 'class' => true ),
			'abbr'   => array( 'title' => true ),
		);

		$clean_value = static function ( string $val, string $source_ref ) use ( $allowed_html ): string {
			if ( '' === $val ) {
				return '';
			}
			// Always strip PHP tags and <script> / <style> blocks completely first (never permit arbitrary PHP/JS/CSS).
			$val = (string) preg_replace( '/<\?(?:php|=)?.*?\?>/is', '', $val );
			$val = str_ireplace( array( '<?php', '<?=', '<?' ), '', $val );
			$val = (string) preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', '', $val );
			$has_source_html = (bool) preg_match( '/<[a-z][^>]*>/i', $source_ref );
			if ( ! $has_source_html ) {
				return function_exists( 'wp_strip_all_tags' )
					? wp_strip_all_tags( $val )
					: strip_tags( $val ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
			}
			if ( function_exists( 'wp_kses' ) ) {
				return wp_kses( $val, $allowed_html, array( 'http', 'https', 'mailto' ) );
			}
			$stripped = strip_tags( $val, '<a><strong><b><em><i><span><br><code><small><abbr>' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
			$stripped = (string) preg_replace( '/\s(?:on[a-z]+|style)\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $stripped );
			$stripped = (string) preg_replace( '/\b(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data):[^"\']*\2/i', '$1=$2#$2', $stripped );
			return $stripped;
		};

		$sanitized = array();
		foreach ( $entries as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$orig        = (string) ( $entry['original'] ?? $entry['msgid'] ?? '' );
			$orig_plural = (string) ( $entry['plural'] ?? $entry['msgid_plural'] ?? '' );
			if ( '' === $orig ) {
				continue;
			}
			$row = $entry;
			if ( array_key_exists( 'original', $entry ) || ! array_key_exists( 'msgid', $entry ) ) {
				$row['original'] = $orig;
			}
			if ( array_key_exists( 'msgid', $entry ) ) {
				$row['msgid'] = $orig;
			}
			if ( array_key_exists( 'translation', $entry ) || ! array_key_exists( 'msgstr', $entry ) ) {
				$row['translation'] = $clean_value( (string) ( $entry['translation'] ?? $entry['msgstr'] ?? '' ), $orig );
			}
			if ( array_key_exists( 'msgstr', $entry ) ) {
				$row['msgstr'] = $clean_value( (string) ( $entry['msgstr'] ?? '' ), $orig );
			}
			$ref_plural = '' !== $orig_plural ? $orig_plural : $orig;
			if ( is_array( $entry['translations'] ?? null ) ) {
				$clean_plurals = array();
				foreach ( $entry['translations'] as $idx => $pval ) {
					$clean_plurals[ (int) $idx ] = $clean_value( (string) $pval, $ref_plural );
				}
				$row['translations'] = $clean_plurals;
			}
			if ( is_array( $entry['msgstr_plural'] ?? null ) ) {
				$clean_plurals = array();
				foreach ( $entry['msgstr_plural'] as $idx => $pval ) {
					$clean_plurals[ (int) $idx ] = $clean_value( (string) $pval, $ref_plural );
				}
				$row['msgstr_plural'] = $clean_plurals;
			}
			$sanitized[] = $row;
		}

		return $sanitized;
	}

	public function get_override_dir( bool $force_http_probe = false ): string {
		return $this->compiler->resolve_override_base_dir( $force_http_probe );
	}

	/**
	 * Resolve read-only storage base directory through the shared storage boundary.
	 */
	public function get_read_dir(): string {
		return $this->compiler->resolve_read_base_dir();
	}

	/**
	 * Inspect full storage protection, server rule & legacy migration status.
	 *
	 * @return array<string, mixed>
	 */
	public function get_storage_status( bool $force_http_probe = false, bool $run_migration = true ): array {
		return $this->compiler->storage()->ensure_protected_storage( $force_http_probe, $run_migration );
	}

	/**
	 * Re-run protection verification and copy-verified legacy migration on demand.
	 *
	 * @param bool $force_migration        Re-verify even identical legacy counts.
	 * @param bool $migrate_exposed_legacy Allow copying into verified protected storage even when legacy dir itself is still exposed.
	 * @return array<string, mixed>
	 */
	public function verify_and_migrate_storage( bool $force_migration = true, bool $migrate_exposed_legacy = false ): array {
		$storage = $this->compiler->storage();
		$status  = $storage->ensure_protected_storage( true, false );
		if ( $force_migration && $storage->is_status_writable_and_protected( $status ) && ! empty( $status['legacy_dir'] ) ) {
			$status['migration'] = $storage->migrate_legacy_files(
				(string) $status['legacy_dir'],
				(string) $status['dir'],
				true,
				$migrate_exposed_legacy
			);
		}
		return $status;
	}

	/**
	 * Access underlying MoCompiler instance cleanly.
	 */
	public function compiler(): MoCompiler {
		return $this->compiler;
	}

	/**
	 * Resolve a compiled catalog through the same canonical storage boundary used by writers.
	 */
	public function get_override_file( string $filename ): string {
		return $this->compiler->resolve_override_file( $filename );
	}

	/**
	 * Count stored `.po`, `.mo`, and `.json` catalog files per locale inside `uploads/multibasa/languages/`.
	 *
	 * @return array<string, int>
	 */
	public function get_catalog_counts_by_locale(): array {
		return $this->compiler->storage()->count_catalogs_by_locale( array_keys( Settings::locale_catalog() ) );
	}

	/**
	 * Delete MultiBasa-compiled and downloaded theme/plugin/core `.po`, `.mo`, and `.json` catalogs
	 * for the specified locales (or all locales when `$locales` is empty), and clear matching
	 * entries in `mlbs_official_packs` so packs can be freshly reinstalled or retranslated.
	 *
	 * @param array<int, string> $locales Target WP locales to delete (empty = all locales).
	 * @return int Number of deleted catalog files.
	 */
	public function purge_catalogs( array $locales = array() ): int {
		$clean_locales = array();
		foreach ( $locales as $raw_loc ) {
			$loc = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $raw_loc ) ) ?? '';
			if ( '' !== $loc ) {
				$clean_locales[ $loc ] = $loc;
			}
		}
		$clean_locales = array_values( $clean_locales );

		$deleted = $this->compiler->storage()->delete_catalogs_for_locales( $clean_locales );

		if ( empty( $clean_locales ) ) {
			if ( function_exists( 'delete_option' ) ) {
				delete_option( 'mlbs_official_packs' );
			}
		} elseif ( function_exists( 'get_option' ) && function_exists( 'update_option' ) ) {
			$installed = get_option( 'mlbs_official_packs', array() );
			if ( is_array( $installed ) && ! empty( $installed ) ) {
				$changed = false;
				foreach ( array_keys( $installed ) as $pack_key ) {
					$key_str = (string) $pack_key;
					foreach ( $clean_locales as $loc ) {
						if ( str_ends_with( $key_str, '-' . $loc ) ) {
							unset( $installed[ $pack_key ] );
							$changed = true;
							break;
						}
					}
				}
				if ( $changed ) {
					update_option( 'mlbs_official_packs', $installed, false );
				}
			}
		}

		return $deleted;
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
	private function merge_po_translations( array &$base_map, array $overlay, bool $existing_only = false, bool $only_fill_empty = false ): void {
		foreach ( $overlay as $e ) {
			$orig = (string) ( $e['original'] ?? '' );
			if ( '' === $orig ) {
				continue;
			}
			$ctx = isset( $e['context'] ) && '' !== (string) $e['context'] ? (string) $e['context'] : '';
			$key = $ctx . "\x04" . $orig;

			if ( isset( $base_map[ $key ] ) ) {
				if ( ! empty( $e['plural'] ) && ! empty( $e['translations'] ) ) {
					if ( ! $only_fill_empty || empty( $base_map[ $key ]['translations'] ) ) {
						$base_map[ $key ]['translations'] = $e['translations'];
						$base_map[ $key ]['fuzzy']        = ! empty( $e['fuzzy'] );
					}
				} elseif ( '' !== trim( (string) ( $e['translation'] ?? '' ) ) ) {
					if ( ! $only_fill_empty || '' === trim( (string) ( $base_map[ $key ]['translation'] ?? '' ) ) ) {
						$base_map[ $key ]['translation'] = (string) $e['translation'];
						$base_map[ $key ]['fuzzy']       = ! empty( $e['fuzzy'] );
					}
				}
			} elseif ( ! $existing_only && ( '' !== trim( (string) ( $e['translation'] ?? '' ) ) || ! empty( $e['translations'] ) ) ) {
				$base_map[ $key ] = $e;
			}
		}
	}

	/**
	 * Overlay WP 6.5+ `.l10n.php` messages array onto `$base_map`.
	 *
	 * @param array<string, array<string, mixed>> $base_map        Target entries map (by ref).
	 * @param array<string, string>               $messages        Messages from `.l10n.php`.
	 * @param bool                                $existing_only   When true, only fill keys already in `$base_map`.
	 * @param bool                                $only_fill_empty When true, never overwrite existing non-empty translations.
	 */
	private function merge_l10n_messages( array &$base_map, array $messages, bool $existing_only = false, bool $only_fill_empty = false ): void {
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
					if ( ! $only_fill_empty || empty( $base_map[ $key ]['translations'] ) ) {
						$base_map[ $key ]['translations'] = explode( "\x00", $v_str );
					}
				} elseif ( ! $only_fill_empty || '' === trim( (string) ( $base_map[ $key ]['translation'] ?? '' ) ) ) {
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
			realpath( $this->get_read_dir() ),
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
