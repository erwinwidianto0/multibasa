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

		$suffix = '-' . $safe . '.mo';
		$files  = $this->compiler->storage()->list_directory_files( $dir, $suffix );
		if ( empty( $files ) ) {
			return;
		}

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
		$core_pos = $this->compiler->storage()->list_directory_files( WP_LANG_DIR, '.po' );
		$core_src = ! empty( $core_pos ) ? (string) $core_pos[0] : '';
		$wpinc    = defined( 'WPINC' ) ? ABSPATH . WPINC : '';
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
		$plugins_root = $this->resolve_plugins_root_dir();
		foreach ( get_plugins() as $plugin_file => $meta ) {
			$dir_slug   = dirname( (string) $plugin_file );
			$is_single  = ( '.' === $dir_slug || '' === $dir_slug );
			$clean_slug = $is_single ? basename( (string) $plugin_file, '.php' ) : $dir_slug;
			$domain     = '' !== (string) ( $meta['TextDomain'] ?? '' ) ? (string) $meta['TextDomain'] : $clean_slug;
			$source_dir = $is_single ? $plugins_root . '/' . (string) $plugin_file : $plugins_root . '/' . $dir_slug;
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
		$mu_plugins_root = $this->resolve_mu_plugins_root_dir();
		if ( function_exists( 'get_mu_plugins' ) && '' !== $mu_plugins_root && is_dir( $mu_plugins_root ) ) {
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
					'source_dir'  => $mu_plugins_root . '/' . (string) $mu_file,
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
	 * Return list of installed WordPress Core language pack locales (official `WP_LANG_DIR` + protected `default-{locale}.mo`).
	 *
	 * @return array<int, string>
	 */
	public function get_installed_core_locales(): array {
		$found = array();
		if ( function_exists( 'get_available_languages' ) ) {
			foreach ( get_available_languages() as $loc ) {
				$s = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $loc ) ?? '';
				if ( '' !== $s ) {
					$found[ $s ] = $s;
				}
			}
		}
		$read_dir = $this->get_read_dir();
		if ( '' !== $read_dir ) {
			foreach ( $this->compiler->storage()->list_directory_files( $read_dir, '.mo' ) as $mo_path ) {
				$base = basename( $mo_path );
				if ( str_starts_with( $base, 'default-' ) && str_ends_with( $base, '.mo' ) ) {
					$loc = substr( $base, strlen( 'default-' ), -3 );
					if ( false !== $loc && '' !== $loc ) {
						$found[ $loc ] = $loc;
					}
				}
			}
		}
		return array_values( $found );
	}

	/**
	 * Download and extract official WordPress Core `.po`/`.mo` language packs via WordPress.org Translations API
	 * strictly into MultiBasa's verified protected storage (`uploads/multibasa/languages/default-{locale}.{po,mo}`)
	 * without writing `.l10n.php` executable PHP files into `WP_LANG_DIR`.
	 *
	 * @param array<int, string> $locales Target locales to install.
	 * @return array<string, string> Map of locale => 'installed' | 'already_installed' | 'skipped_default' | 'unavailable'.
	 */
	public function install_core_language_packs( array $locales ): array {
		if ( ! function_exists( 'translations_api' ) && file_exists( ABSPATH . 'wp-admin/includes/translation-install.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		}

		$installed   = array_flip( $this->get_installed_core_locales() );
		$results     = array();
		$missing_map = array();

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
			$results[ $loc ]     = 'unavailable';
			$missing_map[ $loc ] = true;
		}

		if ( ! empty( $missing_map ) && function_exists( 'translations_api' ) && class_exists( '\ZipArchive' ) ) {
			$storage = $this->compiler->storage()->ensure_writable_storage( false, false );
			if ( $this->compiler->storage()->is_status_writable_and_protected( $storage ) ) {
				$wp_ver  = function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'version' ) : '';
				$api_res = translations_api( 'core', array( 'version' => $wp_ver ) );
				if ( ! is_wp_error( $api_res ) && is_array( $api_res['translations'] ?? null ) ) {
					foreach ( $api_res['translations'] as $tr ) {
						$lang = (string) ( $tr['language'] ?? '' );
						$pkg  = (string) ( $tr['package'] ?? '' );
						if ( ! isset( $missing_map[ $lang ] ) || ! $this->is_trusted_wporg_package_url( $pkg ) ) {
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
						if ( '' !== $zip_body && $this->compiler->storage()->extract_official_pack_zip( $zip_body, 'core', $lang, true ) ) {
							$results[ $lang ] = 'installed';
						}
					}
				}
			}
		}

		// Also install official WordPress.org Plugin & Theme language packs (.po/.mo only into protected storage).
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
				if ( ! isset( $missing_for_slug[ $lang ] ) || ! $this->is_trusted_wporg_package_url( $pkg ) ) {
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

		$headers          = array( 'Language' => $safe_locale );
		$base_map         = array();
		$source_used_path = '';
		$source_label     = '';
		$source_mode      = 'empty';
		$storage          = $this->compiler->storage();

		// Step A: Load base template entries (.pot / .po OR live PHP source extraction).
		if ( ! $force_rescan && '' !== $override_po && $this->is_allowed_read_path( $override_po ) && is_readable( $override_po ) ) {
			$raw_po = $storage->read_verified_file( $override_po );
			if ( null !== $raw_po ) {
				$parsed           = $this->parser->parse( $raw_po );
				$headers          = array_merge( $headers, self::sanitize_gettext_headers( $parsed['headers'] ) );
				$base_map         = $this->index_entries( $parsed['entries'] );
				$source_used_path = $override_po;
				$source_label     = 'override://' . basename( $override_po );
				$source_mode      = 'override';
			}
		}

		// For WordPress Core (`default`), extract frontend core strings as clean curated base so users
		// don't drown in 6,000 wp-admin strings while still overlaying full official WP translations below.
		if ( ( empty( $base_map ) || $force_rescan ) && $is_core && null !== $domain_meta && '' !== $domain_meta['source_dir'] ) {
			$src_dir = $domain_meta['source_dir'];
			if ( $this->is_allowed_read_path( $src_dir ) ) {
				$extracted = $this->extractor->extract_core_frontend( $src_dir );
				if ( ! empty( $extracted ) ) {
					$base_map     = $this->index_entries( $extracted );
					$source_label = 'source://wordpress-core';
					$source_mode  = 'source_scan';
				}
			}
		}

		if ( empty( $base_map ) && ! $force_rescan ) {
			foreach ( $wp_lang_po as $path ) {
				if ( $this->is_allowed_read_path( $path ) && is_readable( $path ) ) {
					$raw_po = $storage->read_verified_file( $path );
					if ( null !== $raw_po ) {
						$parsed           = $this->parser->parse( $raw_po );
						$headers          = array_merge( $headers, self::sanitize_gettext_headers( $parsed['headers'] ) );
						$base_map         = $this->index_entries( $parsed['entries'] );
						$source_used_path = $path;
						$source_label     = 'wp-lang://' . basename( $path );
						$source_mode      = 'wp_po';
						break;
					}
				}
			}
		}

		if ( empty( $base_map ) && ! $force_rescan && ! $is_core && null !== $domain_meta && '' !== $domain_meta['source_path'] ) {
			$pot_path = $domain_meta['source_path'];
			if ( $this->is_allowed_read_path( $pot_path ) && is_readable( $pot_path ) ) {
				$raw_pot = $storage->read_verified_file( $pot_path );
				if ( null !== $raw_pot ) {
					$parsed           = $this->parser->parse( $raw_pot );
					$headers          = array_merge( $headers, self::sanitize_gettext_headers( $parsed['headers'] ) );
					$base_map         = $this->index_entries( $parsed['entries'] );
					$source_used_path = $pot_path;
					$source_label     = 'pot://' . basename( $pot_path );
					$source_mode      = 'pot';
				}
			}
		}

		// Live PHP / block.json / theme.json source extraction whenever no template exists or user clicked Rescan!
		if ( ( empty( $base_map ) || $force_rescan ) && ! $is_core && null !== $domain_meta && '' !== $domain_meta['source_dir'] ) {
			$src_dir = $domain_meta['source_dir'];
			if ( $this->is_allowed_read_path( $src_dir ) ) {
				$extracted = $this->extractor->extract_from_path( $src_dir, $domain_meta['domain'] );
				if ( ! empty( $extracted ) ) {
					$base_map     = $this->index_entries( $extracted );
					$source_label = 'source://' . $domain_meta['slug'];
					$source_mode  = 'source_scan';
				}
			}
		}

		// Step B: Overlay WP Core / official WP.org Plugin & Theme `.l10n.php` language pack translations via WP_Translation_File (zero dynamic `include`).
		$only_fill_empty = ( 'override' === $source_mode );
		if ( class_exists( '\WP_Translation_File' ) ) {
			foreach ( $wp_lang_php as $l10n_path ) {
				if ( $this->is_allowed_read_path( $l10n_path ) && is_readable( $l10n_path ) ) {
					$tf = \WP_Translation_File::create( $l10n_path, 'php' );
					if ( $tf instanceof \WP_Translation_File && false === $tf->error() ) {
						$messages = $tf->entries();
						if ( is_array( $messages ) && ! empty( $messages ) ) {
							$this->merge_l10n_messages( $base_map, $messages, $is_core && ! empty( $base_map ), $only_fill_empty );
							if ( '' === $source_label ) {
								$source_label = 'wp-l10n://' . basename( $l10n_path );
								$source_mode  = 'wp_l10n_php';
							}
							break;
						}
					}
				}
			}
		}

		// Step C: Overlay existing WP `.po` and MultiBasa override `.po` so user/AI edits are NEVER lost on rescan!
		foreach ( $wp_lang_po as $path ) {
			if ( $path !== $source_used_path && $this->is_allowed_read_path( $path ) && is_readable( $path ) ) {
				$raw_po = $storage->read_verified_file( $path );
				if ( null !== $raw_po ) {
					$parsed = $this->parser->parse( $raw_po );
					$this->merge_po_translations( $base_map, $parsed['entries'], $is_core && ! empty( $base_map ), $only_fill_empty );
				}
			}
		}
		if ( '' !== $override_po && $override_po !== $source_used_path && $this->is_allowed_read_path( $override_po ) && is_readable( $override_po ) ) {
			$raw_po = $storage->read_verified_file( $override_po );
			if ( null !== $raw_po ) {
				$parsed  = $this->parser->parse( $raw_po );
				$headers = array_merge( $headers, self::sanitize_gettext_headers( $parsed['headers'] ) );
				$this->merge_po_translations( $base_map, $parsed['entries'] );
			}
		}

		return array(
			'headers'     => self::sanitize_gettext_headers( $headers ),
			'entries'     => self::sanitize_gettext_entries( array_values( $base_map ) ),
			'source'      => $source_label,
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
		$safe_domain          = sanitize_key( $domain );
		$safe_locale          = preg_replace( '/[^a-zA-Z0-9_-]/', '', $locale ) ?? '';
		$clean_headers        = self::sanitize_gettext_headers( $headers );
		$clean_headers['Language'] = $safe_locale;
		$clean_entries        = self::sanitize_gettext_entries( $entries );

		$prefix   = $safe_domain . '-' . $safe_locale;
		$po_str   = $this->parser->serialize( $clean_entries, $clean_headers );
		$mo_bin   = $this->compiler->compile_mo( $clean_entries, $clean_headers );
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
	 * Sanitize PO/MO metadata headers against header/CRLF/PHP/HTML injection.
	 *
	 * @param array<string, mixed> $headers Raw headers map.
	 * @return array<string, string>
	 */
	public static function sanitize_gettext_headers( array $headers ): array {
		$allowed_keys = array(
			'project-id-version'        => 'Project-Id-Version',
			'report-msgid-bugs-to'      => 'Report-Msgid-Bugs-To',
			'pot-creation-date'         => 'POT-Creation-Date',
			'po-revision-date'          => 'PO-Revision-Date',
			'last-translator'           => 'Last-Translator',
			'language-team'             => 'Language-Team',
			'language'                  => 'Language',
			'mime-version'              => 'MIME-Version',
			'content-type'              => 'Content-Type',
			'content-transfer-encoding' => 'Content-Transfer-Encoding',
			'plural-forms'              => 'Plural-Forms',
			'x-generator'               => 'X-Generator',
			'x-domain'                  => 'X-Domain',
		);
		$clean = array();
		foreach ( $headers as $raw_key => $raw_val ) {
			if ( ! is_string( $raw_key ) || ( ! is_string( $raw_val ) && ! is_numeric( $raw_val ) ) ) {
				continue;
			}
			$lookup = strtolower( trim( $raw_key ) );
			if ( ! isset( $allowed_keys[ $lookup ] ) ) {
				continue;
			}
			$val = str_replace( array( "\r", "\n", "\0" ), ' ', (string) $raw_val );
			$val = str_ireplace( array( '<?php', '<?=', '<?', '?>' ), '', $val );
			$val = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $val ) : strip_tags( $val ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
			$val = substr( trim( $val ), 0, 240 );
			if ( '' !== $val ) {
				$clean[ $allowed_keys[ $lookup ] ] = $val;
			}
		}
		return $clean;
	}

	/**
	 * Strictly sanitize a single gettext translation string against PHP, JS, CSS, and unsafe HTML.
	 *
	 * Plain-text source strings are stripped to plain text; source strings that themselves contain
	 * inline HTML are filtered through a narrow inline allowlist with zero `style` or `on*` attributes.
	 *
	 * @param string $val        Raw translation string.
	 * @param string $source_ref Original msgid reference string.
	 * @return string
	 */
	public static function sanitize_gettext_value( string $val, string $source_ref = '' ): string {
		if ( '' === $val ) {
			return '';
		}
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

		// Always strip PHP tags and <script> / <style> blocks completely first (never permit arbitrary PHP/JS/CSS).
		$val             = (string) preg_replace( '/<\?(?:php|=)?.*?\?>/is', '', $val );
		$val             = str_ireplace( array( '<?php', '<?=', '<?' ), '', $val );
		$val             = (string) preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', '', $val );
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
	}

	/**
	 * Strictly sanitize gettext translation entries before compiling into runtime catalogs
	 * to prevent arbitrary JavaScript, CSS, or unsafe HTML injection.
	 *
	 * @param array<int, array<string, mixed>> $entries Raw entries payload.
	 * @return array<int, array<string, mixed>>
	 */
	public static function sanitize_gettext_entries( array $entries ): array {
		$clean_value = static fn( string $val, string $source_ref ): string => self::sanitize_gettext_value( $val, $source_ref );

		$sanitized = array();
		foreach ( $entries as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$orig        = str_replace( "\0", '', (string) ( $entry['original'] ?? $entry['msgid'] ?? '' ) );
			$orig_plural = str_replace( "\0", '', (string) ( $entry['plural'] ?? $entry['msgid_plural'] ?? '' ) );
			if ( '' === $orig ) {
				continue;
			}
			$context = isset( $entry['context'] ) || isset( $entry['msgctxt'] )
				? str_replace( "\0", '', (string) ( $entry['context'] ?? $entry['msgctxt'] ?? '' ) )
				: null;

			$row = array(
				'fuzzy' => ! empty( $entry['fuzzy'] ),
			);
			if ( null !== $context && '' !== $context ) {
				$row['context'] = $context;
				if ( array_key_exists( 'msgctxt', $entry ) ) {
					$row['msgctxt'] = $context;
				}
			}
			if ( '' !== $orig_plural ) {
				$row['plural'] = $orig_plural;
				if ( array_key_exists( 'msgid_plural', $entry ) ) {
					$row['msgid_plural'] = $orig_plural;
				}
			}
			if ( is_array( $entry['references'] ?? null ) ) {
				$refs = array();
				foreach ( array_slice( $entry['references'], 0, 40 ) as $ref ) {
					$clean_ref = preg_replace( '/[^a-zA-Z0-9._\/:-]/', '', (string) $ref ) ?? '';
					if ( '' !== $clean_ref ) {
						$refs[] = substr( $clean_ref, 0, 180 );
					}
				}
				$row['references'] = $refs;
			}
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

		$storage = $this->compiler->storage();
		foreach ( array( $dir . '/languages', $dir . '/lang' ) as $sub_dir ) {
			$found = $storage->list_directory_files( $sub_dir, '.pot' );
			if ( ! empty( $found ) ) {
				$candidates[] = (string) $found[0];
			}
		}

		$wp_sub    = 'theme' === $type ? 'themes' : 'plugins';
		$wp_prefix = sanitize_key( $domain ) . '-';
		foreach ( $storage->list_directory_files( WP_LANG_DIR . '/' . $wp_sub, '.po' ) as $wp_po ) {
			if ( str_starts_with( basename( $wp_po ), $wp_prefix ) ) {
				$candidates[] = $wp_po;
				break;
			}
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
	 * Verify that a language pack download URL points strictly to official WordPress.org HTTPS CDN.
	 */
	private function is_trusted_wporg_package_url( string $url ): bool {
		if ( '' === $url || ( function_exists( 'wp_http_validate_url' ) && ! wp_http_validate_url( $url ) ) ) {
			return false;
		}
		$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
		$host   = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$path   = (string) wp_parse_url( $url, PHP_URL_PATH );
		return 'https' === $scheme && 'downloads.wordpress.org' === $host && str_ends_with( strtolower( $path ), '.zip' );
	}

	/**
	 * Resolve WordPress plugins root directory via `plugin_dir_path()` without hardcoding `WP_PLUGIN_DIR`.
	 */
	private function resolve_plugins_root_dir(): string {
		if ( defined( 'MLBS_FILE' ) && function_exists( 'plugin_dir_path' ) ) {
			return dirname( rtrim( (string) plugin_dir_path( MLBS_FILE ), '/\\' ) );
		}
		return defined( 'MLBS_DIR' ) ? dirname( rtrim( (string) MLBS_DIR, '/\\' ) ) : '';
	}

	/**
	 * Resolve WordPress mu-plugins directory relative to the parent of plugins root.
	 */
	private function resolve_mu_plugins_root_dir(): string {
		$plugins_root = $this->resolve_plugins_root_dir();
		return '' !== $plugins_root ? dirname( $plugins_root ) . '/mu-plugins' : '';
	}

	/**
	 * Ensure read path resides strictly inside plugins root, mu-plugins root, theme root, wp-includes, or WP_LANG_DIR.
	 */
	private function is_allowed_read_path( string $path ): bool {
		$real = realpath( $path );
		if ( false === $real ) {
			return false;
		}
		$wpinc        = defined( 'WPINC' ) ? ABSPATH . WPINC : '';
		$plugins_root = $this->resolve_plugins_root_dir();
		$mu_root      = $this->resolve_mu_plugins_root_dir();
		$roots        = array(
			'' !== $plugins_root ? realpath( $plugins_root ) : false,
			realpath( get_theme_root() ),
			realpath( WP_LANG_DIR ),
			realpath( $this->get_read_dir() ),
			'' !== $wpinc ? realpath( $wpinc ) : false,
			( '' !== $mu_root && is_dir( $mu_root ) ) ? realpath( $mu_root ) : false,
		);
		$allowed_roots = array_filter( $roots );
		foreach ( $allowed_roots as $root ) {
			if ( is_string( $root ) && ( $real === $root || str_starts_with( $real, $root . DIRECTORY_SEPARATOR ) ) ) {
				return true;
			}
		}
		return false;
	}
}
