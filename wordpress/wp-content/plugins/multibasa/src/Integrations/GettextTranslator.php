<?php
/**
 * Theme & Plugin Gettext (.po / .mo / .l10n.php / .json) Scanner, Editor & Runtime Override Loader.
 *
 * Hooks BOTH `load_translation_file` (WP 6.5+ Performant Translations) AND
 * `load_textdomain_mofile` so compiled translations survive theme/plugin updates
 * and never get ignored by WP 6.5-7.x .l10n.php loading precedence.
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

	public function __construct( Settings $settings, ?PoParser $parser = null, ?MoCompiler $compiler = null ) {
		$this->settings = $settings;
		$this->parser   = $parser ?? new PoParser();
		$this->compiler = $compiler ?? new MoCompiler();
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
	}

	/**
	 * Override translation file path with MultiBasa's safe compiled file when present.
	 *
	 * @param string|false $file   Resolved translation file path.
	 * @param string       $domain Text domain.
	 * @param string       $locale Requested locale.
	 * @return string|false
	 */
	public function filter_translation_file( mixed $file, mixed $domain, mixed $locale ): string|false {
		$safe_domain = sanitize_key( (string) ( $domain ?? '' ) );
		$safe_locale = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) ( $locale ?? '' ) ) ?? '';
		if ( '' === $safe_domain || '' === $safe_locale ) {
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
		$mo_str = (string) ( $mofile ?? '' );
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$mo     = $this->get_override_dir() . '/' . sanitize_key( (string) ( $domain ?? '' ) ) . '-' . $locale . '.mo';
		return file_exists( $mo ) ? $mo : $mo_str;
	}

	/**
	 * Scan all installed plugins and themes and return discovered text domains + template status.
	 *
	 * @return array<int, array{type: string, name: string, slug: string, domain: string, has_pot: bool, source_path: string}>
	 */
	public function scan_domains(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$items = array();

		foreach ( get_plugins() as $plugin_file => $meta ) {
			$slug   = dirname( $plugin_file );
			$domain = '' !== (string) ( $meta['TextDomain'] ?? '' ) ? (string) $meta['TextDomain'] : ( '.' === $slug ? basename( $plugin_file, '.php' ) : $slug );
			$dir    = '.' === $slug ? WP_PLUGIN_DIR : WP_PLUGIN_DIR . '/' . $slug;
			$source = $this->find_source_catalog( $dir, $domain );

			$items[] = array(
				'type'        => 'plugin',
				'name'        => (string) ( $meta['Name'] ?? $domain ),
				'slug'        => '.' === $slug ? basename( $plugin_file, '.php' ) : $slug,
				'domain'      => $domain,
				'has_pot'     => '' !== $source,
				'source_path' => $source,
			);
		}

		foreach ( wp_get_themes() as $theme_slug => $theme ) {
			$domain = (string) $theme->get( 'TextDomain' );
			if ( '' === $domain ) {
				$domain = (string) $theme_slug;
			}
			$source = $this->find_source_catalog( $theme->get_stylesheet_directory(), $domain );

			$items[] = array(
				'type'        => 'theme',
				'name'        => (string) $theme->get( 'Name' ),
				'slug'        => (string) $theme_slug,
				'domain'      => $domain,
				'has_pot'     => '' !== $source,
				'source_path' => $source,
			);
		}

		return $items;
	}

	/**
	 * Load parsed entries for a domain + locale (prefers MultiBasa override .po, falls back to WP languages or .pot).
	 *
	 * @param string $domain Text domain.
	 * @param string $locale Target locale (e.g., 'id_ID').
	 * @return array{headers: array<string, string>, entries: array<int, array<string, mixed>>, source: string}
	 */
	public function load_catalog( string $domain, string $locale ): array {
		$safe_domain = sanitize_key( $domain );
		$safe_locale = preg_replace( '/[^a-zA-Z0-9_-]/', '', $locale ) ?? '';

		$candidates = array(
			$this->get_override_dir() . '/' . $safe_domain . '-' . $safe_locale . '.po',
			WP_LANG_DIR . '/plugins/' . $safe_domain . '-' . $safe_locale . '.po',
			WP_LANG_DIR . '/themes/' . $safe_domain . '-' . $safe_locale . '.po',
		);

		foreach ( $this->scan_domains() as $item ) {
			if ( sanitize_key( $item['domain'] ) === $safe_domain && '' !== $item['source_path'] ) {
				$candidates[] = $item['source_path'];
			}
		}

		foreach ( $candidates as $path ) {
			if ( $this->is_allowed_read_path( $path ) && is_readable( $path ) ) {
				$raw    = (string) file_get_contents( $path );
				$parsed = $this->parser->parse( $raw );
				return array(
					'headers' => $parsed['headers'],
					'entries' => $parsed['entries'],
					'source'  => $path,
				);
			}
		}

		return array(
			'headers' => array( 'Language' => $safe_locale ),
			'entries' => array(),
			'source'  => '',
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
	 * Locate .pot or default .po file inside a plugin/theme folder safely.
	 */
	private function find_source_catalog( string $dir, string $domain ): string {
		$candidates = array(
			$dir . '/languages/' . $domain . '.pot',
			$dir . '/lang/' . $domain . '.pot',
			$dir . '/languages/' . $domain . '-en_US.po',
		);
		foreach ( $candidates as $path ) {
			if ( file_exists( $path ) && $this->is_allowed_read_path( $path ) ) {
				return $path;
			}
		}
		return '';
	}

	/**
	 * Ensure read path resides strictly inside WP_PLUGIN_DIR, theme root, or WP_LANG_DIR.
	 */
	private function is_allowed_read_path( string $path ): bool {
		$real = realpath( $path );
		if ( false === $real ) {
			return false;
		}
		$allowed_roots = array_filter(
			array(
				realpath( WP_PLUGIN_DIR ),
				realpath( get_theme_root() ),
				realpath( WP_LANG_DIR ),
				realpath( $this->get_override_dir() ),
			)
		);
		foreach ( $allowed_roots as $root ) {
			if ( is_string( $root ) && str_starts_with( $real, $root . DIRECTORY_SEPARATOR ) ) {
				return true;
			}
		}
		return false;
	}
}
