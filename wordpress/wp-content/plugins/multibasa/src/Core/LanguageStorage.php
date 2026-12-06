<?php
/**
 * Centralized, Fail-Closed Language Catalog Storage, Protection & Migration Manager.
 *
 * Security model:
 * 1. Simple settings, API keys, and page/post/Woo/Elementor translations live in WordPress
 *    Options API and private DB tables (`wp_mlbs_*`) — never on disk.
 * 2. Only Gettext catalogs (`.po`, `.mo`, `.json`) are persisted to the filesystem under
 *    `wp_upload_dir()['basedir'] . '/multibasa/languages/'` (with Multisite & custom
 *    upload directory support via `wp_upload_dir()`), verified via `realpath()`.
 * 3. Never generates executable PHP (`.php` / `.l10n.php`) and never uses `sys_get_temp_dir()`
 *    as a production storage fallback.
 * 4. Every reader and writer goes through this single canonical resolver. Writes fail closed
 *    when directory creation, required server deny rules, or direct HTTP access probes fail.
 * 5. Legacy `multibasa-languages/` migration is verified per-file (size + SHA-256), idempotent,
 *    never deletes source files automatically, and records verifiable status in options.
 *
 * @package MultiBasa\Core
 */

declare(strict_types=1);

namespace MultiBasa\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LanguageStorage {

	public const MIGRATION_OPTION             = 'mlbs_storage_migration_state';
	public const PROBE_TRANSIENT              = 'mlbs_storage_http_probe_v1';
	public const LEGACY_PROBE_TRANSIENT       = 'mlbs_legacy_storage_http_probe_v1';
	public const BLOCKED_NOTICE_OPTION        = 'mlbs_storage_blocked_notice';
	public const LEGACY_BLOCKED_NOTICE_OPTION = 'mlbs_storage_legacy_blocked_notice';
	public const MAX_CATALOG_FILE_BYTES       = 16777216; // 16 MB safety ceiling per catalog file.

	/**
	 * Nginx deny configuration snippet shown to administrators when running Nginx.
	 */
	public const NGINX_DENY_SNIPPET    = "location ~* ^/wp-content/uploads/(?:sites/[0-9]+/)?multibasa/ {\n    deny all;\n    return 403;\n}";

	/**
	 * Optional test/diagnostic HTTP probe callback for deterministic unit testing.
	 *
	 * @var callable|null
	 */
	private $http_probe_handler = null;

	/**
	 * Optional separate test HTTP probe callback for legacy `multibasa-languages/` directory.
	 *
	 * @var callable|null
	 */
	private $legacy_http_probe_handler = null;

	/**
	 * Last storage status snapshot recorded during a write or protection check.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $last_status = null;

	/**
	 * Ephemeral migration state map used only when WordPress options API is absent (CLI unit tests).
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $ephemeral_migration_states = array();

	/**
	 * Ephemeral blocked-storage notice state used when WordPress options API is absent (CLI unit tests).
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $ephemeral_blocked_notices = array();

	/**
	 * Ephemeral legacy-storage notice state used when WordPress options API is absent (CLI unit tests).
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $ephemeral_legacy_notices = array();

	/**
	 * @param callable|null $http_probe_handler        Optional probe override `fn(string $url, string $token, string $path): array{status: string, code: int}`.
	 * @param callable|null $legacy_http_probe_handler Optional probe override specifically for legacy directory URL.
	 */
	public function __construct( ?callable $http_probe_handler = null, ?callable $legacy_http_probe_handler = null ) {
		$this->http_probe_handler        = $http_probe_handler;
		$this->legacy_http_probe_handler = $legacy_http_probe_handler;
	}

	/**
	 * Return the last evaluated storage status snapshot (if any).
	 *
	 * @return array<string, mixed>|null
	 */
	public function get_last_status(): ?array {
		return $this->last_status;
	}

	/**
	 * Resolve canonical storage paths using WordPress `wp_upload_dir()` (supports Multisite & custom UPLOADS).
	 *
	 * @return array<string, mixed>
	 */
	public function resolve_storage_paths(): array {
		$base_paths = array(
			'ok'              => false,
			'uploads_basedir' => '',
			'uploads_baseurl' => '',
			'root_dir'        => '',
			'lang_dir'        => '',
			'lang_url'        => '',
			'legacy_dir'      => '',
			'legacy_url'      => '',
			'display_path'    => 'wp-content/uploads/multibasa/languages/',
			'outside_docroot' => false,
			'error'           => '',
		);

		if ( ! function_exists( 'wp_upload_dir' ) ) {
			$base_paths['error'] = 'WordPress upload directory API (wp_upload_dir) is unavailable.';
			return $base_paths;
		}

		$uploads = wp_upload_dir( null, false );
		if ( ! is_array( $uploads ) || ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			$base_paths['error'] = is_array( $uploads ) && ! empty( $uploads['error'] )
				? (string) $uploads['error']
				: 'wp_upload_dir() returned no writable basedir.';
			return $base_paths;
		}

		$uploads_base = rtrim( (string) $uploads['basedir'], '/\\' );
		if ( '' === $uploads_base || str_contains( $uploads_base, '..' ) || is_link( $uploads_base ) ) {
			$base_paths['error'] = 'Resolved uploads base directory is missing or an unsafe symlink.';
			return $base_paths;
		}

		$root_dir   = $uploads_base . DIRECTORY_SEPARATOR . 'multibasa';
		$lang_dir   = $root_dir . DIRECTORY_SEPARATOR . 'languages';
		$legacy_dir = $uploads_base . DIRECTORY_SEPARATOR . 'multibasa-languages';

		if ( is_link( $root_dir ) || is_link( $lang_dir ) ) {
			$base_paths['error'] = 'MultiBasa storage directory cannot be a symlink.';
			return $base_paths;
		}

		$uploads_url = ! empty( $uploads['baseurl'] ) ? rtrim( (string) $uploads['baseurl'], '/' ) : '';
		if ( '' !== $uploads_url && function_exists( 'home_url' ) && function_exists( 'wp_parse_url' ) ) {
			$home_raw = (string) home_url();
			$scheme   = (string) ( wp_parse_url( $home_raw, PHP_URL_SCHEME ) ?? '' );
			$host     = (string) ( wp_parse_url( $home_raw, PHP_URL_HOST ) ?? '' );
			$port     = wp_parse_url( $home_raw, PHP_URL_PORT );
			if ( str_starts_with( $uploads_url, '//' ) && '' !== $scheme ) {
				$uploads_url = $scheme . ':' . $uploads_url;
			} elseif ( str_starts_with( $uploads_url, '/' ) && '' !== $scheme && '' !== $host ) {
				$uploads_url = $scheme . '://' . $host . ( $port ? ':' . (int) $port : '' ) . $uploads_url;
			}
		}
		if ( '' !== $uploads_url && function_exists( 'is_ssl' ) && is_ssl() && str_starts_with( strtolower( $uploads_url ), 'http://' ) ) {
			$uploads_url = 'https://' . substr( $uploads_url, 7 );
		}
		$lang_url   = '' !== $uploads_url ? $uploads_url . '/multibasa/languages' : '';
		$legacy_url = '' !== $uploads_url ? $uploads_url . '/multibasa-languages' : '';

		$display_path = 'wp-content/uploads/multibasa/languages/';
		if ( defined( 'ABSPATH' ) ) {
			$real_abs = realpath( ABSPATH );
			$real_up  = realpath( $uploads_base );
			if ( is_string( $real_abs ) && is_string( $real_up ) ) {
				$abs_norm = rtrim( $real_abs, '/\\' ) . DIRECTORY_SEPARATOR;
				if ( str_starts_with( $real_up . DIRECTORY_SEPARATOR, $abs_norm ) ) {
					$rel          = str_replace( '\\', '/', substr( $real_up, strlen( $abs_norm ) ) );
					$display_path = rtrim( $rel, '/' ) . '/multibasa/languages/';
				} elseif ( '' === $lang_url ) {
					$display_path = '[outside-docroot]/multibasa/languages/';
				}
			}
		}

		$outside_docroot = $this->is_path_outside_docroot( $lang_dir, $uploads_base );

		return array(
			'ok'              => true,
			'uploads_basedir' => $uploads_base,
			'uploads_baseurl' => $uploads_url,
			'root_dir'        => $root_dir,
			'lang_dir'        => $lang_dir,
			'lang_url'        => $lang_url,
			'legacy_dir'      => $legacy_dir,
			'legacy_url'      => $legacy_url,
			'display_path'    => $display_path,
			'outside_docroot' => $outside_docroot,
			'error'           => '',
		);
	}

	/**
	 * Ensure the private storage directories exist, enforce & verify server deny rules,
	 * run copy-verified legacy migration when needed, and verify HTTP exposure safely.
	 *
	 * @param bool $force_http_probe Run a fresh HTTP probe (never hits frontend requests).
	 * @param bool $run_migration    Run idempotent copy-verified migration from legacy dir.
	 * @return array<string, mixed>
	 */
	public function ensure_protected_storage( bool $force_http_probe = false, bool $run_migration = true ): array {
		$paths       = $this->resolve_storage_paths();
		$server_type = $this->detect_server_software();
		$legacy_base = (string) ( $paths['legacy_dir'] ?? '' );
		$legacy_url  = (string) ( $paths['legacy_url'] ?? '' );
		$status      = array(
			'ok'                       => false,
			'writable'                 => false,
			'dir'                      => (string) ( $paths['lang_dir'] ?? '' ),
			'parent_dir'               => (string) ( $paths['root_dir'] ?? '' ),
			'legacy_dir'               => $legacy_base,
			'legacy_url'               => $legacy_url,
			'display_path'             => (string) ( $paths['display_path'] ?? 'wp-content/uploads/multibasa/languages/' ),
			'server_type'              => $server_type,
			'outside_docroot'          => ! empty( $paths['outside_docroot'] ),
			'protection_files'         => array(
				'.htaccess'  => false,
				'web.config' => false,
				'index.php'  => false,
				'index.html' => false,
			),
			'http_probe_status'        => 'not_checked',
			'http_probe_code'          => 0,
			'is_effectively_protected' => false,
			'status'                   => 'unsafe_path',
			'errors'                   => array(),
			'migration'                => $this->get_migration_state(),
			'legacy_protection'        => array(
				'exists'                   => false,
				'required'                 => false,
				'status'                   => 'not_needed',
				'is_effectively_protected' => true,
				'outside_docroot'          => false,
				'http_probe_status'        => 'not_needed',
				'http_probe_code'          => 0,
				'protection_files'         => array(),
				'errors'                   => array(),
				'nginx_snippet'            => $this->build_nginx_snippet( $legacy_url, '/multibasa-languages' ),
			),
			'can_migrate_to_protected' => false,
			'nginx_snippet'            => $this->build_nginx_snippet( (string) ( $paths['lang_url'] ?? '' ) ),
		);

		if ( empty( $paths['ok'] ) ) {
			$status['errors'][] = (string) ( $paths['error'] ?: 'Invalid upload storage path.' );
			$this->last_status  = $status;
			return $status;
		}

		// Always inspect & protect legacy `multibasa-languages/` directory independently when it exists.
		$legacy_prot                 = $this->inspect_and_protect_legacy_storage(
			$legacy_base,
			$legacy_url,
			(string) $paths['uploads_basedir'],
			$force_http_probe
		);
		$status['legacy_protection'] = $legacy_prot;

		$root_dir = (string) $paths['root_dir'];
		$lang_dir = (string) $paths['lang_dir'];

		if ( ! $this->ensure_directory( $root_dir ) || ! $this->ensure_directory( $lang_dir ) ) {
			$status['status']   = 'not_writable';
			$status['errors'][] = sprintf( 'Directory is missing or not writable (%s).', $status['display_path'] );
			$this->last_status  = $status;
			return $status;
		}

		$real_root = realpath( $root_dir );
		$real_lang = realpath( $lang_dir );
		if (
			false === $real_root
			|| false === $real_lang
			|| is_link( $root_dir )
			|| is_link( $lang_dir )
			|| ! str_starts_with( $real_lang, $real_root . DIRECTORY_SEPARATOR )
		) {
			$status['status']   = 'unsafe_path';
			$status['errors'][] = 'Storage realpath verification failed.';
			$this->last_status  = $status;
			return $status;
		}

		$status['parent_dir']      = $real_root;
		$status['dir']             = $real_lang;
		$status['outside_docroot'] = $this->is_path_outside_docroot( $real_lang, (string) $paths['uploads_basedir'] );
		$status['writable']        = $this->is_dir_writable( $real_root ) && $this->is_dir_writable( $real_lang );

		if ( ! $status['writable'] ) {
			$status['status']   = 'not_writable';
			$status['errors'][] = sprintf( 'Storage directory is not writable (%s).', $status['display_path'] );
			$this->last_status  = $status;
			return $status;
		}

		// Write AND strictly verify protection markers on both `uploads/multibasa` and `uploads/multibasa/languages`.
		$root_prot = $this->protect_directory( $real_root );
		$lang_prot = $this->protect_directory( $real_lang );

		$status['protection_files'] = array(
			'.htaccess'  => ! empty( $root_prot['files']['.htaccess'] ) && ! empty( $lang_prot['files']['.htaccess'] ),
			'web.config' => ! empty( $root_prot['files']['web.config'] ) && ! empty( $lang_prot['files']['web.config'] ),
			'index.php'  => ! empty( $root_prot['files']['index.php'] ) && ! empty( $lang_prot['files']['index.php'] ),
			'index.html' => ! empty( $root_prot['files']['index.html'] ) && ! empty( $lang_prot['files']['index.html'] ),
		);
		$prot_errors = array_merge( $root_prot['errors'], $lang_prot['errors'] );
		if ( ! empty( $prot_errors ) ) {
			$status['errors'] = array_merge( $status['errors'], $prot_errors );
		}

		$required_markers_ok = $status['protection_files']['.htaccess']
			&& $status['protection_files']['web.config']
			&& $status['protection_files']['index.php']
			&& $status['protection_files']['index.html'];

		if ( ! $required_markers_ok ) {
			$status['status']   = 'protection_write_failed';
			$status['errors'][] = 'Failed writing or verifying mandatory access protection files (.htaccess / web.config / index.php).';
			$this->save_blocked_notice_state( $status );
			$this->last_status = $status;
			return $status;
		}

		// Determine direct HTTP accessibility (or outside-docroot safety) strictly fail-closed BEFORE any migration.
		$probe = $this->resolve_http_probe_result( $real_lang, (string) $paths['lang_url'], $force_http_probe );
		$status['http_probe_status'] = $probe['status'];
		$status['http_probe_code']   = $probe['code'];

		if ( 'exposed' === $probe['status'] ) {
			$status['ok']                       = false;
			$status['is_effectively_protected'] = false;
			$status['status']                   = 'exposed';
			$status['errors'][]                 = sprintf(
				'Direct HTTP access probe returned HTTP %d. Server is serving private language files publicly! Configure web server deny rules or move UPLOADS outside document root.',
				(int) $probe['code']
			);
			$this->save_blocked_notice_state( $status );
			$this->last_status = $status;
			return $status;
		}

		if ( $status['outside_docroot'] || 'blocked' === $probe['status'] ) {
			$status['ok']                       = true;
			$status['is_effectively_protected'] = true;
			$status['status']                   = 'protected';
			$this->clear_blocked_notice_state( (string) $paths['lang_dir'] );
		} else {
			// STRICT FAIL-CLOSED: Marker files, SERVER_SOFTWARE heuristics, and constants never prove HTTP denial.
			$status['ok']                       = false;
			$status['is_effectively_protected'] = false;

			if ( 'nginx' === $server_type ) {
				$status['status']   = 'unverified_nginx';
				$status['errors'][] = 'Nginx does not honor .htaccess and direct HTTP denial has not been verified. Configure the Nginx deny rule below (or move UPLOADS outside document root), then re-verify.';
			} elseif ( 'error' === $probe['status'] ) {
				$status['status']   = 'probe_error';
				$detail             = ! empty( $probe['error'] ) ? ' (' . (string) $probe['error'] . ')' : '';
				$status['errors'][] = 'HTTP access verification request failed' . $detail . '. Catalog writes are blocked until direct HTTP denial is verified or UPLOADS is moved outside document root.';
			} elseif ( 'not_checked' === $probe['status'] ) {
				$status['status']   = 'cli' === $server_type
					? 'unverified_cli'
					: ( 'unknown' === $server_type ? 'unverified_server' : 'not_checked' );
				$status['errors'][] = 'Direct HTTP access has not been verified yet and storage is inside document root. Verify HTTP denial or move UPLOADS outside document root before writing.';
			} elseif ( in_array( $server_type, array( 'apache', 'litespeed', 'iis' ), true ) ) {
				$status['status']   = 'unverified_' . $server_type;
				$status['errors'][] = sprintf(
					'Server (%s) did not confirm direct HTTP denial (probe: %s). Marker files alone do not prove server enforcement; verify AllowOverride/IIS authorization or move UPLOADS outside document root.',
					$server_type,
					(string) $probe['status']
				);
			} elseif ( 'cli' === $server_type ) {
				$status['status']   = 'unverified_cli';
				$status['errors'][] = 'CLI runtime cannot verify web HTTP denial inside document root. Verify HTTP denial over the site URL or move UPLOADS outside document root.';
			} else {
				$status['status']   = 'unverified_server';
				$status['errors'][] = sprintf(
					'Unrecognized server (%s) did not confirm direct HTTP denial (probe: %s). Configure explicit deny rules or move UPLOADS outside document root.',
					$server_type,
					(string) $probe['status']
				);
			}

			$this->save_blocked_notice_state( $status );
			$this->last_status = $status;
			return $status;
		}

		// Destination is verified protected; signal optional admin migration availability if legacy is unverified/exposed.
		$status['can_migrate_to_protected'] = ! empty( $legacy_prot['exists'] )
			&& empty( $legacy_prot['is_effectively_protected'] )
			&& 'unsafe_path' !== (string) ( $legacy_prot['status'] ?? '' );

		$this->last_status = $status;

		if ( $run_migration ) {
			$status['migration'] = $this->migrate_legacy_files( (string) $paths['legacy_dir'], $real_lang, false, false );
			$this->last_status   = $status;
		}

		return $status;
	}

	/**
	 * Verify whether a status payload proves the directory is writable and effectively protected.
	 *
	 * @param array<string, mixed>|null $status Status snapshot from ensure_protected_storage().
	 */
	public function is_status_writable_and_protected( ?array $status ): bool {
		if ( ! is_array( $status ) ) {
			return false;
		}
		if (
			empty( $status['ok'] )
			|| empty( $status['writable'] )
			|| empty( $status['is_effectively_protected'] )
			|| empty( $status['dir'] )
		) {
			return false;
		}
		$probe_status = (string) ( $status['http_probe_status'] ?? 'not_checked' );
		if ( 'exposed' === $probe_status ) {
			return false;
		}
		return ! empty( $status['outside_docroot'] ) || 'blocked' === $probe_status;
	}

	/**
	 * Single canonical write gate for all storage writers, compilers, importers, and migrators.
	 * Runs a live verification check when no valid cached HTTP probe exists, and fails closed
	 * whenever protection is unverified.
	 *
	 * @return array<string, mixed>
	 */
	public function ensure_writable_storage( bool $force_http_probe = false, bool $run_migration = true ): array {
		$probe_needed = $force_http_probe;
		if ( ! $probe_needed ) {
			if ( is_callable( $this->http_probe_handler ) ) {
				$probe_needed = true;
			} elseif ( function_exists( 'get_transient' ) ) {
				$cached       = get_transient( self::PROBE_TRANSIENT );
				$probe_needed = ! is_array( $cached ) || ! isset( $cached['status'] );
			} else {
				$probe_needed = true;
			}
		}

		$status = $this->ensure_protected_storage( $probe_needed, $run_migration );
		if ( ! $this->is_status_writable_and_protected( $status ) ) {
			$status['ok']                       = false;
			$status['is_effectively_protected'] = false;
			$this->save_blocked_notice_state( $status );
			$this->last_status = $status;
		}
		return $status;
	}

	/**
	 * Resolve canonical writable base directory strictly through fail-closed verification; empty string otherwise.
	 */
	public function resolve_override_base_dir( bool $force_http_probe = false ): string {
		$status = $this->ensure_protected_storage( $force_http_probe, true );
		if ( ! $this->is_status_writable_and_protected( $status ) ) {
			return '';
		}
		return (string) $status['dir'];
	}

	/**
	 * Safely resolve an existing catalog file (.po, .mo, .json) through the single canonical storage boundary.
	 */
	public function resolve_override_file( string $filename ): string {
		if ( ! $this->is_valid_catalog_filename( $filename ) ) {
			return '';
		}

		$dir = $this->resolve_read_base_dir();
		if ( '' === $dir ) {
			return '';
		}

		$real_dir = realpath( $dir );
		if ( false === $real_dir || is_link( $dir ) ) {
			return '';
		}

		$path = $real_dir . DIRECTORY_SEPARATOR . $filename;
		if ( dirname( $path ) !== $real_dir || ! is_file( $path ) || is_link( $path ) || ! is_readable( $path ) ) {
			return '';
		}

		$canonical = realpath( $path );
		return false !== $canonical && $canonical === $path ? $path : '';
	}

	/**
	 * Resolve base directory for read-only lookups cleanly without running HTTP probes.
	 */
	public function resolve_read_base_dir(): string {
		$paths = $this->resolve_storage_paths();
		if ( empty( $paths['ok'] ) ) {
			return '';
		}

		$lang_dir = (string) $paths['lang_dir'];
		if ( ! is_dir( $lang_dir ) ) {
			// Run migration/init lazily if legacy catalog directory already exists.
			$legacy_dir = (string) $paths['legacy_dir'];
			if ( '' !== $legacy_dir && is_dir( $legacy_dir ) ) {
				return $this->resolve_override_base_dir( false );
			}
			return '';
		}

		if ( is_link( $lang_dir ) || is_link( (string) $paths['root_dir'] ) ) {
			return '';
		}
		$real_root = realpath( (string) $paths['root_dir'] );
		$real_lang = realpath( $lang_dir );
		if (
			false === $real_root
			|| false === $real_lang
			|| ! str_starts_with( $real_lang, $real_root . DIRECTORY_SEPARATOR )
		) {
			return '';
		}
		return $real_lang;
	}

	/**
	 * Atomically write a catalog file (.po, .mo, .json) via a staging file inside the verified
	 * private storage directory. Rejects executable PHP extensions, symlinks, traversal, and
	 * unprotected/non-writable storage directories.
	 */
	public function write_override_file( string $filename, string $contents ): bool {
		if ( ! $this->is_valid_catalog_filename( $filename ) ) {
			return false;
		}

		$safe_name = function_exists( 'sanitize_file_name' )
			? sanitize_file_name( $filename )
			: (string) preg_replace( '/[^a-zA-Z0-9._-]/', '', $filename );
		if ( '' === $safe_name || ! $this->is_valid_catalog_filename( $safe_name ) ) {
			return false;
		}

		$storage  = $this->ensure_writable_storage( false, true );
		$base_dir = $this->is_status_writable_and_protected( $storage ) ? (string) $storage['dir'] : '';
		if ( '' === $base_dir ) {
			return false;
		}

		if ( ! is_dir( $base_dir ) && ! $this->ensure_directory( $base_dir ) ) {
			return false;
		}

		$real_base = realpath( $base_dir );
		if ( false === $real_base || is_link( $base_dir ) || ! $this->is_dir_writable( $real_base ) ) {
			return false;
		}

		$target = $real_base . DIRECTORY_SEPARATOR . $safe_name;
		if ( dirname( $target ) !== $real_base || ( file_exists( $target ) && is_link( $target ) ) ) {
			return false;
		}

		return $this->atomic_write_staged_file( $real_base, $target, $safe_name, $contents );
	}

	/**
	 * Atomically write multiple catalog files (e.g. .po + .mo + .json) together using
	 * staging files inside the verified private storage directory.
	 *
	 * @param array<string, string> $file_map Map of filename => contents.
	 * @return array{ok: bool, files: array<int, string>, error: string, status: array<string, mixed>|null}
	 */
	public function write_catalog_bundle_atomically( array $file_map ): array {
		if ( empty( $file_map ) ) {
			return array(
				'ok'     => true,
				'files'  => array(),
				'error'  => '',
				'status' => $this->last_status,
			);
		}

		$storage = $this->ensure_writable_storage( false, true );
		if ( ! $this->is_status_writable_and_protected( $storage ) ) {
			return array(
				'ok'     => false,
				'files'  => array(),
				'error'  => ! empty( $storage['errors'] ) ? implode( ' ', $storage['errors'] ) : 'Storage protection or write verification failed.',
				'status' => $storage,
			);
		}
		$base_dir = (string) $storage['dir'];

		$real_base = realpath( $base_dir );
		if ( false === $real_base || is_link( $base_dir ) || ! $this->is_dir_writable( $real_base ) ) {
			return array(
				'ok'     => false,
				'files'  => array(),
				'error'  => 'Resolved storage directory is invalid or not writable.',
				'status' => $this->last_status,
			);
		}

		$staged  = array();
		$written = array();
		$backups = array();

		try {
			// Phase 1: Stage & verify all files inside the private directory first.
			foreach ( $file_map as $filename => $contents ) {
				$name = (string) $filename;
				if ( ! $this->is_valid_catalog_filename( $name ) ) {
					throw new \RuntimeException( "Invalid catalog filename rejected: {$name}" );
				}
				$safe_name = function_exists( 'sanitize_file_name' )
					? sanitize_file_name( $name )
					: (string) preg_replace( '/[^a-zA-Z0-9._-]/', '', $name );
				$target    = $real_base . DIRECTORY_SEPARATOR . $safe_name;
				if ( dirname( $target ) !== $real_base || ( file_exists( $target ) && is_link( $target ) ) ) {
					throw new \RuntimeException( "Unsafe target path rejected: {$safe_name}" );
				}

				$stage_file = $real_base . DIRECTORY_SEPARATOR . '.mlbs-stage-' . bin2hex( random_bytes( 6 ) ) . '-' . $safe_name . '.tmp';
				if ( ! $this->put_file_bytes( $stage_file, (string) $contents ) || ! $this->verify_written_bytes( $stage_file, (string) $contents ) ) {
					throw new \RuntimeException( "Failed staging verified bytes for {$safe_name}." );
				}

				$staged[] = array(
					'name'     => $safe_name,
					'stage'    => $stage_file,
					'target'   => $target,
					'contents' => (string) $contents,
				);
			}

			// Phase 2: Snapshot existing targets in memory for rollback safety, then promote staged files.
			foreach ( $staged as $item ) {
				if ( file_exists( $item['target'] ) && ! is_link( $item['target'] ) && is_readable( $item['target'] ) ) {
					$prior = $this->read_file_bytes( $item['target'] );
					if ( null !== $prior ) {
						$backups[ $item['target'] ] = $prior;
					}
				}
				if ( ! $this->move_file( $item['stage'], $item['target'] ) || ! $this->verify_written_bytes( $item['target'], $item['contents'] ) ) {
					throw new \RuntimeException( "Failed committing {$item['name']}." );
				}
				$written[] = $item['name'];
			}

			return array(
				'ok'     => true,
				'files'  => $written,
				'error'  => '',
				'status' => $this->last_status,
			);
		} catch ( \Throwable $e ) {
			// Roll back any target touched during a partial failure.
			foreach ( $staged as $item ) {
				if ( file_exists( $item['target'] ) && in_array( $item['name'], $written, true ) ) {
					if ( isset( $backups[ $item['target'] ] ) ) {
						$this->put_file_bytes( $item['target'], $backups[ $item['target'] ] );
					} else {
						$this->delete_file_safe( $item['target'] );
					}
				}
			}

			return array(
				'ok'     => false,
				'files'  => array(),
				'error'  => $e->getMessage(),
				'status' => $this->last_status,
			);
		} finally {
			foreach ( $staged as $item ) {
				if ( file_exists( $item['stage'] ) ) {
					$this->delete_file_safe( $item['stage'] );
				}
			}
		}
	}

	/**
	 * Copy legacy files from `uploads/multibasa-languages/` into `uploads/multibasa/languages/`
	 * with per-file size & SHA-256 verification. Never deletes legacy source files automatically.
	 *
	 * @return array<string, mixed>
	 */
	public function migrate_legacy_files(
		string $legacy_dir,
		string $new_dir,
		bool $force = false,
		bool $allow_exposed_source = false,
		string $conflict_policy = 'preserve_target'
	): array {
		$existing_state = $this->get_migration_state();

		if ( '' === $legacy_dir ) {
			return $existing_state;
		}

		// Fail closed: never migrate files unless the canonical storage boundary has verified effective protection.
		$current_paths   = $this->resolve_storage_paths();
		$verified_status = $this->last_status;
		$same_root       = is_array( $verified_status )
			&& ! empty( $current_paths['ok'] )
			&& rtrim( str_replace( '\\', '/', (string) ( $verified_status['legacy_dir'] ?? '' ) ), '/' ) === rtrim( str_replace( '\\', '/', (string) ( $current_paths['legacy_dir'] ?? '' ) ), '/' );
		if ( ! $same_root || ! $this->is_status_writable_and_protected( $verified_status ) ) {
			$verified_status = $this->ensure_protected_storage( false, false );
		}
		if ( ! $this->is_status_writable_and_protected( $verified_status ) ) {
			$blocked_state = array(
				'status'            => 'failed',
				'migrated_count'    => (int) ( $existing_state['migrated_count'] ?? 0 ),
				'verified_existing' => (int) ( $existing_state['verified_existing'] ?? 0 ),
				'failed_count'      => 1,
				'legacy_present'    => (int) ( $existing_state['legacy_present'] ?? 0 ),
				'errors'            => ! empty( $verified_status['errors'] )
					? array_values( (array) $verified_status['errors'] )
					: array( 'Legacy migration halted: target storage protection is unverified.' ),
				'verified_at'       => gmdate( 'c' ),
			);
			$this->save_migration_state( $blocked_state );
			return $blocked_state;
		}

		$canonical_dir         = (string) ( $verified_status['dir'] ?? '' );
		$canonical_legacy      = (string) ( $verified_status['legacy_dir'] ?? '' );
		$real_canonical_new    = '' !== $canonical_dir && is_dir( $canonical_dir ) && ! is_link( $canonical_dir ) && ! is_link( dirname( $canonical_dir ) ) ? realpath( $canonical_dir ) : false;
		$real_canonical_legacy = '' !== $canonical_legacy && is_dir( $canonical_legacy ) && ! is_link( $canonical_legacy ) && ! is_link( dirname( $canonical_legacy ) ) ? realpath( $canonical_legacy ) : false;
		$real_new              = '' !== $new_dir && is_dir( $new_dir ) && ! is_link( $new_dir ) && ! is_link( dirname( $new_dir ) ) ? realpath( $new_dir ) : false;

		if (
			false === $real_canonical_new
			|| false === $real_new
			|| $real_new !== $real_canonical_new
			|| ! $this->is_dir_writable( $real_new )
		) {
			return array(
				'status'            => 'failed',
				'migrated_count'    => 0,
				'verified_existing' => 0,
				'failed_count'      => 1,
				'legacy_present'    => 0,
				'errors'            => array( 'Legacy migration rejected: destination directory is missing, not writable, a symlink, or not canonical storage.' ),
				'verified_at'       => gmdate( 'c' ),
			);
		}

		// When canonical legacy dir does not exist yet and caller passed that same non-existent canonical path, no migration is needed.
		if ( ! is_dir( $legacy_dir ) && ! is_link( $legacy_dir ) && false === $real_canonical_legacy && rtrim( str_replace( '\\', '/', $legacy_dir ), '/' ) === rtrim( str_replace( '\\', '/', $canonical_legacy ), '/' ) ) {
			return $existing_state;
		}

		$real_legacy = is_dir( $legacy_dir ) && ! is_link( $legacy_dir ) && ! is_link( dirname( $legacy_dir ) ) ? realpath( $legacy_dir ) : false;

		if (
			false === $real_canonical_legacy
			|| false === $real_legacy
			|| $real_legacy !== $real_canonical_legacy
			|| $real_legacy === $real_new
		) {
			return array(
				'status'            => 'failed',
				'migrated_count'    => 0,
				'verified_existing' => 0,
				'failed_count'      => 1,
				'legacy_present'    => 0,
				'errors'            => array( 'Legacy migration rejected: source directory is unsafe, a symlink, or does not match canonical legacy storage.' ),
				'verified_at'       => gmdate( 'c' ),
			);
		}

		$files = $this->list_directory_files( $real_legacy, '', true );
		if ( empty( $files ) ) {
			return $existing_state;
		}

		$candidates      = array();
		$symlink_errors  = array();
		foreach ( $files as $source ) {
			$src_str = (string) $source;
			$name    = basename( $src_str );
			if ( ! $this->is_valid_catalog_filename( $name ) ) {
				continue;
			}
			if ( is_link( $src_str ) ) {
				$symlink_errors[] = sprintf( 'Refused symlink legacy catalog file: %s', $name );
				continue;
			}
			$real_src = is_file( $src_str ) ? realpath( $src_str ) : false;
			if (
				false !== $real_src
				&& dirname( $real_src ) === $real_legacy
			) {
				$candidates[] = $real_src;
			} else {
				$symlink_errors[] = sprintf( 'Refused unsafe legacy catalog entry: %s', $name );
			}
		}

		if ( empty( $candidates ) && empty( $symlink_errors ) ) {
			return $existing_state;
		}

		// Verify legacy protection before automatic migration unless administrator explicitly requested moving exposed legacy files into verified protected storage.
		$legacy_prot = is_array( $verified_status['legacy_protection'] ?? null ) ? $verified_status['legacy_protection'] : array();
		if ( empty( $legacy_prot['exists'] ) ) {
			$legacy_prot = $this->inspect_and_protect_legacy_storage(
				$real_legacy,
				(string) ( $current_paths['legacy_url'] ?? '' ),
				(string) ( $current_paths['uploads_basedir'] ?? '' ),
				true
			);
		}
		if ( ! $allow_exposed_source && empty( $legacy_prot['is_effectively_protected'] ) ) {
			$unprot_state = array(
				'status'            => 'legacy_unprotected',
				'migrated_count'    => (int) ( $existing_state['migrated_count'] ?? 0 ),
				'verified_existing' => (int) ( $existing_state['verified_existing'] ?? 0 ),
				'failed_count'      => max( 1, count( $candidates ) ),
				'legacy_present'    => count( $candidates ),
				'errors'            => ! empty( $legacy_prot['errors'] )
					? array_values( (array) $legacy_prot['errors'] )
					: array( 'Legacy directory multibasa-languages/ is HTTP-exposed or unverified. Enforce server deny rules or trigger explicit migration to verified multibasa/languages/.' ),
				'verified_at'       => gmdate( 'c' ),
			);
			$this->save_migration_state( $unprot_state );
			return $unprot_state;
		}

		// Short-circuit if previously verified with identical file count and not forced.
		if (
			! $force
			&& empty( $symlink_errors )
			&& 'completed' === ( $existing_state['status'] ?? '' )
			&& (int) ( $existing_state['legacy_present'] ?? -1 ) === count( $candidates )
		) {
			return $existing_state;
		}

		$max_bytes         = function_exists( 'apply_filters' )
			? max( 1024, min( self::MAX_CATALOG_FILE_BYTES, (int) apply_filters( 'multibasa_max_catalog_file_bytes', self::MAX_CATALOG_FILE_BYTES ) ) )
			: self::MAX_CATALOG_FILE_BYTES;
		$policy            = in_array( $conflict_policy, array( 'preserve_target', 'skip', 'overwrite' ), true )
			? $conflict_policy
			: 'preserve_target';
		$migrated          = 0;
		$verified_existing = 0;
		$failed            = count( $symlink_errors );
		$errors            = $symlink_errors;

		foreach ( $candidates as $source ) {
			$name    = basename( $source );
			$target  = $real_new . DIRECTORY_SEPARATOR . $name;
			$src_len = is_readable( $source ) ? filesize( $source ) : false;
			if ( false === $src_len || $src_len <= 0 || $src_len > $max_bytes ) {
				++$failed;
				$errors[] = sprintf( 'Invalid or oversized legacy catalog file: %s (legacy file preserved).', $name );
				continue;
			}
			$src_raw = $this->read_file_bytes( $source );
			$src_sha = is_string( $src_raw ) ? hash( 'sha256', $src_raw ) : false;

			if (
				! is_string( $src_raw )
				|| strlen( $src_raw ) !== $src_len
				|| false === $src_sha
				|| ! $this->validate_catalog_bytes( $name, $src_raw )
			) {
				++$failed;
				$errors[] = sprintf( 'Unreadable, empty, or invalid legacy catalog file: %s (legacy file preserved).', $name );
				continue;
			}

			if ( is_link( $target ) ) {
				++$failed;
				$errors[] = sprintf( 'Refused symlink target during migration: %s', $name );
				continue;
			}

			$target_existed_before = file_exists( $target );
			if ( $target_existed_before ) {
				$dst_raw = $this->read_file_bytes( $target );
				$dst_len = is_string( $dst_raw ) ? strlen( $dst_raw ) : 0;
				$dst_sha = is_string( $dst_raw ) ? hash( 'sha256', $dst_raw ) : false;
				if ( $src_sha === $dst_sha && $src_len === $dst_len && $this->validate_catalog_bytes( $name, (string) $dst_raw ) ) {
					++$verified_existing;
					continue;
				}
				if ( 'skip' === $policy ) {
					++$verified_existing;
					continue;
				}
				// Default 'preserve_target': preserve newer valid catalogs already edited in canonical storage; only 'overwrite' or invalid targets get replaced cleanly.
				if ( 'overwrite' !== $policy && is_string( $dst_raw ) && $dst_len > 0 && $this->validate_catalog_bytes( $name, $dst_raw ) ) {
					++$verified_existing;
					continue;
				}
			}

			$stage = $real_new . DIRECTORY_SEPARATOR . '.mlbs-migrate-' . bin2hex( random_bytes( 5 ) ) . '-' . $name . '.tmp';
			$ok    = false;
			try {
				if ( $this->copy_file( $source, $stage ) ) {
					$stg_raw = $this->read_file_bytes( $stage );
					$stg_len = is_string( $stg_raw ) ? strlen( $stg_raw ) : 0;
					$stg_sha = is_string( $stg_raw ) ? hash( 'sha256', $stg_raw ) : false;
					if (
						$src_sha === $stg_sha
						&& $src_len === $stg_len
						&& $this->validate_catalog_bytes( $name, (string) $stg_raw )
						&& $this->move_file( $stage, $target )
					) {
						// Read back newly promoted file from disk and validate checksum, length & catalog integrity.
						$read_back = $this->read_file_bytes( $target );
						$ok        = is_string( $read_back )
							&& strlen( $read_back ) === $src_len
							&& hash( 'sha256', $read_back ) === $src_sha
							&& $this->validate_catalog_bytes( $name, $read_back );
					}
				}
			} finally {
				if ( file_exists( $stage ) ) {
					$this->delete_file_safe( $stage );
				}
				if ( ! $ok && ! $target_existed_before && file_exists( $target ) ) {
					$this->delete_file_safe( $target );
				}
			}

			if ( $ok ) {
				++$migrated;
			} else {
				++$failed;
				$errors[] = sprintf( 'Failed reading back & verifying migrated copy for: %s (legacy file preserved).', $name );
			}
		}

		$status_code = 0 === $failed
			? 'completed'
			: ( ( $migrated + $verified_existing ) > 0 ? 'partial' : 'failed' );

		$state = array(
			'status'            => $status_code,
			'migrated_count'    => $migrated,
			'verified_existing' => $verified_existing,
			'failed_count'      => $failed,
			'legacy_present'    => count( $candidates ),
			'errors'            => $errors,
			'verified_at'       => gmdate( 'c' ),
		);
		$this->save_migration_state( $state );

		return $state;
	}

	/**
	 * Read current recorded migration state.
	 *
	 * @return array<string, mixed>
	 */
	public function get_migration_state(): array {
		$default = array(
			'status'            => 'none',
			'migrated_count'    => 0,
			'verified_existing' => 0,
			'failed_count'      => 0,
			'legacy_present'    => 0,
			'errors'            => array(),
			'verified_at'       => '',
		);
		if ( ! function_exists( 'get_option' ) || ! function_exists( 'update_option' ) ) {
			$paths = $this->resolve_storage_paths();
			$key   = (string) ( $paths['lang_dir'] ?? 'default' );
			if ( isset( self::$ephemeral_migration_states[ $key ] ) ) {
				return array_merge( $default, self::$ephemeral_migration_states[ $key ] );
			}
			return $default;
		}
		$saved = get_option( self::MIGRATION_OPTION, array() );
		return is_array( $saved ) ? array_merge( $default, $saved ) : $default;
	}

	/**
	 * Extract ONLY `.po` and `.mo` entries safely from an already-fetched ZIP archive buffer
	 * using an ephemeral temp file that is strictly verified and always deleted in `finally`.
	 *
	 * @param string $zip_body Raw ZIP payload.
	 * @param string $slug     Plugin/theme slug for temp naming.
	 * @param string $locale   Target locale for temp naming.
	 * @return bool True if archive parsed safely into verified protected storage.
	 */
	public function extract_official_pack_zip( string $zip_body, string $slug, string $locale, bool $map_core_default = false ): bool {
		// Reject empty or non-ZIP payloads before touching disk.
		if ( strlen( $zip_body ) < 30 || strlen( $zip_body ) > self::MAX_CATALOG_FILE_BYTES || ! str_starts_with( $zip_body, "PK\x03\x04" ) || ! class_exists( '\ZipArchive' ) ) {
			return false;
		}

		$storage = $this->ensure_writable_storage( false, false );
		if ( ! $this->is_status_writable_and_protected( $storage ) ) {
			return false;
		}
		$real_target = realpath( (string) $storage['dir'] );
		if ( false === $real_target ) {
			return false;
		}

		$safe_locale = preg_replace( '/[^a-zA-Z0-9_-]/', '', $locale ) ?? '';
		$safe_prefix = function_exists( 'sanitize_file_name' )
			? sanitize_file_name( $slug . '-' . $safe_locale )
			: (string) preg_replace( '/[^a-zA-Z0-9._-]/', '', $slug . '-' . $safe_locale );
		if ( '' === $safe_locale || '' === $safe_prefix ) {
			return false;
		}

		// Stage temporary archive strictly inside verified protected storage (never sys_get_temp_dir()).
		$tmp_zip = $real_target . DIRECTORY_SEPARATOR . '.mlbs-pack-' . $safe_prefix . '-' . bin2hex( random_bytes( 6 ) ) . '.zip.tmp';
		if ( dirname( $tmp_zip ) !== $real_target || is_link( $tmp_zip ) ) {
			return false;
		}

		$zip_opened = false;
		$wrote_any  = false;
		$zip        = new \ZipArchive();
		try {
			if ( ! $this->put_file_bytes( $tmp_zip, $zip_body ) ) {
				return false;
			}
			$fs_perm = $this->get_wp_filesystem();
			if ( is_object( $fs_perm ) && method_exists( $fs_perm, 'chmod' ) ) {
				$fs_perm->chmod( $tmp_zip, 0600 );
			}
			if ( true !== $zip->open( $tmp_zip ) ) {
				return false;
			}
			$zip_opened = true;

			for ( $i = 0; $i < $zip->numFiles; $i++ ) {
				$entry_name = (string) $zip->getNameIndex( $i );
				$base_name  = basename( $entry_name );
				if ( '' === $base_name || str_contains( $entry_name, '..' ) || str_contains( $entry_name, '/' ) || str_contains( $entry_name, '\\' ) ) {
					continue;
				}
				// Strictly accept .po / .mo only — never PHP (.php / .l10n.php) or executable payloads.
				if ( ! preg_match( '/^[a-zA-Z0-9._-]+\.(?:po|mo)$/i', $base_name ) ) {
					continue;
				}
				$safe_name = function_exists( 'sanitize_file_name' )
					? sanitize_file_name( $base_name )
					: (string) preg_replace( '/[^a-zA-Z0-9._-]/', '', $base_name );
				if ( '' === $safe_name || ! preg_match( '/\.(?:po|mo)$/i', $safe_name ) ) {
					continue;
				}
				if ( $map_core_default ) {
					$ext = strtolower( (string) pathinfo( $safe_name, PATHINFO_EXTENSION ) );
					if ( $safe_name !== $safe_locale . '.' . $ext ) {
						continue;
					}
					$safe_name = 'default-' . $safe_locale . '.' . $ext;
				}
				$stream = $zip->getFromIndex( $i );
				if ( ! is_string( $stream ) || '' === $stream || ! $this->validate_catalog_bytes( $safe_name, $stream ) ) {
					continue;
				}
				$dest = $real_target . DIRECTORY_SEPARATOR . $safe_name;
				if ( dirname( $dest ) !== $real_target || ( file_exists( $dest ) && is_link( $dest ) ) ) {
					continue;
				}
				if ( $this->atomic_write_staged_file( $real_target, $dest, $safe_name, $stream ) ) {
					$wrote_any = true;
				}
			}
			return $wrote_any;
		} finally {
			if ( $zip_opened ) {
				$zip->close();
			}
			if ( file_exists( $tmp_zip ) ) {
				$this->delete_file_safe( $tmp_zip );
			}
		}
	}

	/**
	 * Safely clean up ONLY files inside the verified MultiBasa storage root during opt-in uninstall.
	 * Never follows symlinks and never deletes outside `uploads/multibasa`.
	 */
	public function uninstall_cleanup_storage(): void {
		$paths = $this->resolve_storage_paths();
		if ( empty( $paths['ok'] ) || empty( $paths['root_dir'] ) ) {
			return;
		}

		$root_dir = (string) $paths['root_dir'];
		if ( ! is_dir( $root_dir ) || is_link( $root_dir ) ) {
			return;
		}
		$real_root = realpath( $root_dir );
		if ( false === $real_root ) {
			return;
		}
		// Never clean a root/drive or top-level uploads base accidentally.
		if ( 'multibasa' !== basename( $real_root ) ) {
			return;
		}

		$this->delete_directory_tree_inside_root( $real_root, $real_root );
	}

	/**
	 * Extract the target locale code from a valid catalog filename (`{domain}-{locale}.{po,mo,json}`,
	 * `{domain}-{locale}-{32hex}.json`, or `{locale}.{po,mo,json}`).
	 *
	 * @param string             $filename      Basename inside `multibasa/languages/`.
	 * @param array<int, string> $known_locales Known locale codes (e.g. from `Settings::locale_catalog()`).
	 * @return string Matched locale code or empty string.
	 */
	public function extract_catalog_locale( string $filename, array $known_locales = array() ): string {
		if ( ! $this->is_valid_catalog_filename( $filename ) ) {
			return '';
		}

		$ext  = strtolower( (string) pathinfo( $filename, PATHINFO_EXTENSION ) );
		$stem = substr( $filename, 0, -( strlen( $ext ) + 1 ) );
		if ( false === $stem || '' === $stem ) {
			return '';
		}

		if ( 'json' === $ext && 1 === preg_match( '/^(.+)-[0-9a-f]{32}$/i', $stem, $m ) ) {
			$stem = $m[1];
		}

		$clean_known = array();
		foreach ( $known_locales as $raw_loc ) {
			$loc = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $raw_loc ) ) ?? '';
			if ( '' !== $loc ) {
				$clean_known[ $loc ] = $loc;
			}
		}
		$sorted = array_values( $clean_known );
		usort(
			$sorted,
			static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a )
		);

		foreach ( $sorted as $loc ) {
			if ( $stem === $loc || str_ends_with( $stem, '-' . $loc ) ) {
				return $loc;
			}
		}

		if ( 1 === preg_match( '/(?:^|-)([a-z]{2,3}_[A-Z]{2}(?:_[a-zA-Z0-9]+)?)$/', $stem, $m ) ) {
			return $m[1];
		}

		return '';
	}

	/**
	 * Count compiled/downloaded `.po`, `.mo`, and `.json` catalog files per locale inside
	 * canonical `uploads/multibasa/languages/` strictly via `WP_Filesystem`.
	 *
	 * @param array<int, string> $known_locales Known locale codes for exact suffix resolution.
	 * @return array<string, int> Map of locale => file count.
	 */
	public function count_catalogs_by_locale( array $known_locales = array() ): array {
		$paths = $this->resolve_storage_paths();
		if ( empty( $paths['ok'] ) || empty( $paths['root_dir'] ) || empty( $paths['lang_dir'] ) ) {
			return array();
		}

		$root_dir = (string) $paths['root_dir'];
		$lang_dir = (string) $paths['lang_dir'];
		if ( ! is_dir( $root_dir ) || ! is_dir( $lang_dir ) || is_link( $root_dir ) || is_link( $lang_dir ) ) {
			return array();
		}

		$real_root = realpath( $root_dir );
		$real_lang = realpath( $lang_dir );
		if (
			false === $real_root
			|| false === $real_lang
			|| 'multibasa' !== basename( $real_root )
			|| ! str_starts_with( $real_lang, $real_root . DIRECTORY_SEPARATOR )
		) {
			return array();
		}

		$fs = $this->get_wp_filesystem();
		if ( ! is_object( $fs ) || ! method_exists( $fs, 'dirlist' ) ) {
			return array();
		}

		$entries = $fs->dirlist( $real_lang, false, false );
		if ( ! is_array( $entries ) ) {
			return array();
		}

		$counts = array();
		foreach ( $entries as $entry_name => $entry_meta ) {
			$name = (string) $entry_name;
			if ( ! $this->is_valid_catalog_filename( $name ) ) {
				continue;
			}
			if ( is_array( $entry_meta ) && isset( $entry_meta['type'] ) && 'f' !== (string) $entry_meta['type'] ) {
				continue;
			}
			$child = $real_lang . DIRECTORY_SEPARATOR . $name;
			if ( is_link( $child ) || ! is_file( $child ) ) {
				continue;
			}
			$loc = $this->extract_catalog_locale( $name, $known_locales );
			if ( '' !== $loc ) {
				$counts[ $loc ] = ( $counts[ $loc ] ?? 0 ) + 1;
			}
		}

		return $counts;
	}

	/**
	 * Safely delete compiled/downloaded `.po`, `.mo`, and `.json` catalog files inside
	 * canonical `uploads/multibasa/languages/` for the given locales (or all catalog files
	 * when `$locales` is empty), strictly via `WP_Filesystem` while preserving all directory
	 * protection markers (`.htaccess`, `web.config`, `index.php`, `index.html`) and rejecting symlinks.
	 *
	 * @param array<int, string> $locales Target WP locales to delete (empty = all locales).
	 * @return int Number of catalog files deleted.
	 */
	public function delete_catalogs_for_locales( array $locales = array() ): int {
		$paths = $this->resolve_storage_paths();
		if ( empty( $paths['ok'] ) || empty( $paths['root_dir'] ) || empty( $paths['lang_dir'] ) ) {
			return 0;
		}

		$root_dir = (string) $paths['root_dir'];
		$lang_dir = (string) $paths['lang_dir'];
		if ( ! is_dir( $root_dir ) || ! is_dir( $lang_dir ) || is_link( $root_dir ) || is_link( $lang_dir ) ) {
			return 0;
		}

		$real_root = realpath( $root_dir );
		$real_lang = realpath( $lang_dir );
		if (
			false === $real_root
			|| false === $real_lang
			|| 'multibasa' !== basename( $real_root )
			|| ! str_starts_with( $real_lang, $real_root . DIRECTORY_SEPARATOR )
			|| ! $this->is_dir_writable( $real_lang )
		) {
			return 0;
		}

		$clean_locales = array();
		foreach ( $locales as $raw_loc ) {
			$loc = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $raw_loc ) ) ?? '';
			if ( '' !== $loc ) {
				$clean_locales[ $loc ] = $loc;
			}
		}
		$clean_locales = array_values( $clean_locales );

		$fs = $this->get_wp_filesystem();
		if ( ! is_object( $fs ) || ! method_exists( $fs, 'dirlist' ) ) {
			return 0;
		}

		$entries = $fs->dirlist( $real_lang, false, false );
		if ( ! is_array( $entries ) ) {
			return 0;
		}

		$deleted = 0;
		foreach ( $entries as $entry_name => $entry_meta ) {
			$name = (string) $entry_name;
			// Strictly accept valid .po / .mo / .json catalog filenames; protection markers (.htaccess, web.config, index.php, index.html) never match.
			if ( ! $this->is_valid_catalog_filename( $name ) ) {
				continue;
			}
			if ( is_array( $entry_meta ) && isset( $entry_meta['type'] ) && 'f' !== (string) $entry_meta['type'] ) {
				continue;
			}

			if ( ! empty( $clean_locales ) ) {
				$ext  = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
				$stem = substr( $name, 0, -( strlen( $ext ) + 1 ) );
				if ( false === $stem || '' === $stem ) {
					continue;
				}
				if ( 'json' === $ext && 1 === preg_match( '/^(.+)-[0-9a-f]{32}$/i', $stem, $m ) ) {
					$stem = $m[1];
				}
				$matched = false;
				foreach ( $clean_locales as $loc ) {
					if ( $stem === $loc || str_ends_with( $stem, '-' . $loc ) ) {
						$matched = true;
						break;
					}
				}
				if ( ! $matched ) {
					continue;
				}
			}

			$child = $real_lang . DIRECTORY_SEPARATOR . $name;
			if ( is_link( $child ) ) {
				continue;
			}
			$real_child = is_file( $child ) ? realpath( $child ) : false;
			if ( false === $real_child || dirname( $real_child ) !== $real_lang ) {
				continue;
			}

			$this->delete_file_safe( $real_child );
			if ( ! file_exists( $real_child ) ) {
				++$deleted;
			}
		}

		return $deleted;
	}

	/**
	 * Detect server software identifier safely from `SERVER_SOFTWARE`.
	 */
	public function detect_server_software(): string {
		$raw = '';
		if ( isset( $_SERVER['SERVER_SOFTWARE'] ) && function_exists( 'wp_unslash' ) && function_exists( 'sanitize_text_field' ) ) {
			$raw = strtolower( trim( (string) sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) ) );
		}
		if ( '' === $raw ) {
			return 'cli' === PHP_SAPI ? 'cli' : 'unknown';
		}
		if ( str_contains( $raw, 'litespeed' ) ) {
			return 'litespeed';
		}
		if ( str_contains( $raw, 'nginx' ) ) {
			return 'nginx';
		}
		if ( str_contains( $raw, 'apache' ) ) {
			return 'apache';
		}
		if ( str_contains( $raw, 'microsoft-iis' ) || str_contains( $raw, 'iis' ) ) {
			return 'iis';
		}
		return 'unknown';
	}

	/**
	 * Determine whether a catalog filename is safe and permitted (.po, .mo, or .json only; never .php).
	 */
	public function is_valid_catalog_filename( string $filename ): bool {
		if (
			'' === $filename
			|| basename( $filename ) !== $filename
			|| str_contains( $filename, '/' )
			|| str_contains( $filename, '\\' )
			|| str_contains( $filename, '..' )
			|| str_contains( $filename, "\x00" )
		) {
			return false;
		}
		return 1 === preg_match( '/^[a-zA-Z0-9._-]+\.(?:mo|po|json)$/', $filename );
	}

	/**
	 * Validate catalog payload integrity by extension after read/copy operations.
	 */
	private function validate_catalog_bytes( string $filename, string $bytes ): bool {
		if ( '' === $bytes || strlen( $bytes ) > self::MAX_CATALOG_FILE_BYTES || ! $this->is_valid_catalog_filename( $filename ) ) {
			return false;
		}
		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( 'json' === $ext ) {
			$decoded = json_decode( $bytes, true );
			return JSON_ERROR_NONE === json_last_error() && is_array( $decoded );
		}
		if ( 'po' === $ext ) {
			return ! str_contains( $bytes, "\x00" ) && 1 !== preg_match( '/<\?(?:php|=)/i', $bytes );
		}
		if ( 'mo' === $ext ) {
			if ( strlen( $bytes ) < 28 ) {
				return false;
			}
			$magic = substr( $bytes, 0, 4 );
			return "\xde\x12\x04\x95" === $magic || "\x95\x04\x12\xde" === $magic;
		}
		return false;
	}

	/**
	 * @return array{files: array<string, bool>, errors: array<int, string>}
	 */
	private function protect_directory( string $dir ): array {
		$markers = array(
			'.htaccess'  => "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n<IfModule mod_autoindex.c>\n    Options -Indexes\n</IfModule>\n",
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n  <system.webServer>\n    <authorization>\n      <deny users=\"*\" />\n    </authorization>\n    <directoryBrowse enabled=\"false\" />\n  </system.webServer>\n</configuration>\n",
			'index.php'  => "<?php\n// Silence is golden.\n",
			'index.html' => "<!doctype html><title></title>\n",
		);

		$results = array(
			'.htaccess'  => false,
			'web.config' => false,
			'index.php'  => false,
			'index.html' => false,
		);
		$errors  = array();

		foreach ( $markers as $name => $expected_content ) {
			$path = $dir . DIRECTORY_SEPARATOR . $name;
			if ( is_link( $path ) ) {
				$errors[] = sprintf( 'Symlink rejected in protection file: %s', basename( $dir ) . '/' . $name );
				continue;
			}

			$needs_write = ! file_exists( $path );
			if ( ! $needs_write && ( '.htaccess' === $name || 'web.config' === $name ) ) {
				$existing = $this->read_file_bytes( $path );
				if ( null === $existing ) {
					$needs_write = true;
				} elseif ( '.htaccess' === $name && ( ! str_contains( $existing, 'Require all denied' ) || ! str_contains( $existing, 'Deny from all' ) ) ) {
					$needs_write = true;
				} elseif ( 'web.config' === $name && ! str_contains( $existing, 'deny users="*"' ) ) {
					$needs_write = true;
				}
			}

			if ( $needs_write ) {
				if ( ! $this->put_file_bytes( $path, $expected_content ) ) {
					$errors[] = sprintf( 'Unable to write protection marker: %s', $name );
					continue;
				}
			}

			$results[ $name ] = $this->verify_protection_marker( $path, $name );
			if ( ! $results[ $name ] ) {
				$errors[] = sprintf( 'Protection marker verification failed: %s', basename( $dir ) . '/' . $name );
			}
		}

		return array(
			'files'  => $results,
			'errors' => $errors,
		);
	}

	private function verify_protection_marker( string $path, string $name ): bool {
		if ( ! is_file( $path ) || is_link( $path ) || ! is_readable( $path ) ) {
			return false;
		}
		$body = $this->read_file_bytes( $path );
		if ( null === $body || '' === trim( $body ) ) {
			return false;
		}
		if ( '.htaccess' === $name ) {
			return str_contains( $body, 'Require all denied' ) && str_contains( $body, 'Deny from all' );
		}
		if ( 'web.config' === $name ) {
			return str_contains( $body, 'deny users="*"' );
		}
		if ( 'index.php' === $name ) {
			return str_contains( $body, '<?php' );
		}
		return true;
	}

	/**
	 * Detect, protect, and verify direct HTTP access to the legacy `uploads/multibasa-languages/` folder.
	 *
	 * @return array<string, mixed>
	 */
	private function inspect_and_protect_legacy_storage(
		string $legacy_dir,
		string $legacy_url,
		string $uploads_base,
		bool $force_http_probe
	): array {
		$snippet = $this->build_nginx_snippet( $legacy_url, '/multibasa-languages' );
		$base    = array(
			'exists'                   => false,
			'required'                 => false,
			'status'                   => 'not_needed',
			'is_effectively_protected' => true,
			'outside_docroot'          => false,
			'protection_files'         => array(
				'.htaccess'  => false,
				'web.config' => false,
				'index.php'  => false,
				'index.html' => false,
			),
			'http_probe_status'        => 'not_needed',
			'http_probe_code'          => 0,
			'errors'                   => array(),
			'nginx_snippet'            => $snippet,
			'display_path'             => 'wp-content/uploads/multibasa-languages/',
		);

		if ( '' === $legacy_dir || ( ! file_exists( $legacy_dir ) && ! is_link( $legacy_dir ) ) ) {
			$this->clear_legacy_notice_state( $legacy_dir );
			return $base;
		}

		$base['exists']                   = true;
		$base['required']                 = true;
		$base['is_effectively_protected'] = false;

		$real_legacy = is_dir( $legacy_dir ) && ! is_link( $legacy_dir ) && ! is_link( dirname( $legacy_dir ) )
			? realpath( $legacy_dir )
			: false;
		if ( false === $real_legacy ) {
			$base['status']   = 'unsafe_path';
			$base['errors'][] = 'Legacy directory multibasa-languages/ is a symlink or failed realpath verification.';
			$this->save_legacy_notice_state( $base, $legacy_dir );
			return $base;
		}

		$base['outside_docroot'] = $this->is_path_outside_docroot( $real_legacy, $uploads_base );

		if ( $this->is_dir_writable( $real_legacy ) ) {
			$prot                     = $this->protect_directory( $real_legacy );
			$base['protection_files'] = $prot['files'];
			if ( ! empty( $prot['errors'] ) ) {
				$base['errors'] = array_merge( $base['errors'], $prot['errors'] );
			}
			// Protect any nested subdirectories inside legacy folder against HTTP directory listing / direct access.
			$fs_legacy = $this->get_wp_filesystem();
			$dir_items = ( is_object( $fs_legacy ) && method_exists( $fs_legacy, 'dirlist' ) )
				? $fs_legacy->dirlist( $real_legacy, false, false )
				: false;
			if ( is_array( $dir_items ) ) {
				foreach ( $dir_items as $sub_name => $sub_meta ) {
					if ( is_array( $sub_meta ) && 'd' !== (string) ( $sub_meta['type'] ?? '' ) ) {
						continue;
					}
					$sub_str = $real_legacy . DIRECTORY_SEPARATOR . (string) $sub_name;
					$real_sd = ! is_link( $sub_str ) && is_dir( $sub_str ) ? realpath( $sub_str ) : false;
					if ( false !== $real_sd && dirname( $real_sd ) === $real_legacy && $this->is_dir_writable( $real_sd ) ) {
						$this->protect_directory( $real_sd );
					}
				}
			}
		} else {
			$base['errors'][] = 'Legacy directory multibasa-languages/ is not writable; unable to update local deny markers.';
		}

		$probe                     = $this->resolve_http_probe_result(
			$real_legacy,
			$legacy_url,
			$force_http_probe,
			self::LEGACY_PROBE_TRANSIENT,
			$this->legacy_http_probe_handler
		);
		$base['http_probe_status'] = $probe['status'];
		$base['http_probe_code']   = $probe['code'];

		if ( 'exposed' === $probe['status'] ) {
			$base['status']                   = 'exposed';
			$base['is_effectively_protected'] = false;
			$base['errors'][]                 = sprintf(
				'Legacy directory multibasa-languages/ returned HTTP %d publicly! Configure web server deny rules or migrate files to verified multibasa/languages/ and delete the exposed legacy directory.',
				(int) $probe['code']
			);
			$this->save_legacy_notice_state( $base, $legacy_dir );
			return $base;
		}

		if ( $base['outside_docroot'] || 'blocked' === $probe['status'] ) {
			$base['status']                   = 'protected';
			$base['is_effectively_protected'] = true;
			$this->clear_legacy_notice_state( $legacy_dir );
			return $base;
		}

		$base['status']                   = 'error' === $probe['status'] ? 'probe_error' : 'unverified';
		$base['is_effectively_protected'] = false;
		$detail                           = ! empty( $probe['error'] ) ? ' (' . (string) $probe['error'] . ')' : '';
		$base['errors'][]                 = 'Legacy directory multibasa-languages/ could not be verified as HTTP-blocked' . $detail . '. Protect or migrate it before trusting legacy files.';
		$this->save_legacy_notice_state( $base, $legacy_dir );
		return $base;
	}

	/**
	 * Verify whether an HTTP request can download files from a directory URL directly.
	 * Uses a harmless ephemeral probe file inside `$lang_dir` and always removes it in `finally`.
	 *
	 * @return array{status: string, code: int, error: string}
	 */
	private function resolve_http_probe_result(
		string $lang_dir,
		string $lang_url,
		bool $force_probe,
		string $transient_key = self::PROBE_TRANSIENT,
		?callable $handler_override = null
	): array {
		$active_handler = $handler_override ?? $this->http_probe_handler;

		if ( ! $force_probe && ! is_callable( $active_handler ) && function_exists( 'get_transient' ) ) {
			$cached = get_transient( $transient_key );
			if ( is_array( $cached ) && isset( $cached['status'], $cached['code'] ) ) {
				return array(
					'status' => (string) $cached['status'],
					'code'   => (int) $cached['code'],
					'error'  => (string) ( $cached['error'] ?? '' ),
				);
			}
		}

		if ( ! $force_probe ) {
			return array(
				'status' => 'not_checked',
				'code'   => 0,
				'error'  => '',
			);
		}

		$token      = 'mlbs-probe-' . bin2hex( random_bytes( 6 ) );
		$probe_name = '.probe-' . bin2hex( random_bytes( 4 ) ) . '.txt';
		$probe_path = $lang_dir . DIRECTORY_SEPARATOR . $probe_name;
		$probe_url  = '' !== $lang_url ? rtrim( $lang_url, '/' ) . '/' . $probe_name : '';

		if ( is_callable( $active_handler ) ) {
			try {
				$res = (array) call_user_func( $active_handler, $probe_url, $token, $probe_path );
			} catch ( \Throwable $e ) {
				$res = array(
					'status' => 'error',
					'code'   => 0,
					'error'  => $e->getMessage(),
				);
			}
			$out = array(
				'status' => (string) ( $res['status'] ?? 'inconclusive' ),
				'code'   => (int) ( $res['code'] ?? 0 ),
				'error'  => (string) ( $res['error'] ?? '' ),
			);
			if ( array_key_exists( 'ssl_verified', $res ) && false === (bool) $res['ssl_verified'] ) {
				$out = array(
					'status' => 'error',
					'code'   => 0,
					'error'  => '' !== $out['error'] ? $out['error'] : 'TLS certificate verification failed for storage HTTP probe.',
				);
			}
			return $out;
		}

		if ( '' === $probe_url || ! function_exists( 'wp_safe_remote_get' ) ) {
			return array(
				'status' => 'inconclusive',
				'code'   => 0,
				'error'  => '',
			);
		}

		$result = array(
			'status' => 'inconclusive',
			'code'   => 0,
			'error'  => '',
		);

		// Temporarily permit same-host loopback lookup on localhost/LAN WordPress installs only.
		$site_host      = function_exists( 'home_url' ) && function_exists( 'wp_parse_url' )
			? strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) )
			: '';
		$loopback_allow = static function ( bool $external, string $host ) use ( $site_host ): bool {
			return $external || ( '' !== $site_host && strtolower( $host ) === $site_host );
		};

		try {
			if ( ! $this->put_file_bytes( $probe_path, $token ) ) {
				return array(
					'status' => 'error',
					'code'   => 0,
					'error'  => 'Unable to stage ephemeral probe file.',
				);
			}

			add_filter( 'http_request_host_is_external', $loopback_allow, 10, 2 );
			$response = wp_safe_remote_get(
				$probe_url,
				array(
					'timeout'     => 3,
					'redirection' => 0,
					'sslverify'   => true,
				)
			);
			if ( is_wp_error( $response ) ) {
				$result = array(
					'status' => 'error',
					'code'   => 0,
					'error'  => $response->get_error_message(),
				);
			} else {
				$code = (int) wp_remote_retrieve_response_code( $response );
				$body = (string) wp_remote_retrieve_body( $response );
				if ( in_array( $code, array( 401, 403, 410 ), true ) ) {
					$result = array(
						'status' => 'blocked',
						'code'   => $code,
						'error'  => '',
					);
				} elseif ( 404 === $code ) {
					$lower               = strtolower( $body );
					$looks_like_wp_theme = str_contains( $lower, 'wp-content/themes/' ) || str_contains( $lower, 'wp-block-' );
					$result              = array(
						'status' => $looks_like_wp_theme ? 'inconclusive' : 'blocked',
						'code'   => 404,
						'error'  => '',
					);
				} elseif ( 200 === $code && str_contains( $body, $token ) ) {
					$result = array(
						'status' => 'exposed',
						'code'   => 200,
						'error'  => '',
					);
				} elseif ( $code >= 300 && $code < 400 ) {
					$result = array(
						'status' => 'inconclusive',
						'code'   => $code,
						'error'  => sprintf( 'HTTP %d redirect during storage probe is ambiguous.', $code ),
					);
				} elseif ( 0 === $code || $code >= 500 ) {
					$result = array(
						'status' => 'error',
						'code'   => $code,
						'error'  => sprintf( 'HTTP %d during storage probe.', $code ),
					);
				} else {
					$result = array(
						'status' => 'inconclusive',
						'code'   => $code,
						'error'  => '',
					);
				}
			}
		} finally {
			remove_filter( 'http_request_host_is_external', $loopback_allow, 10 );
			if ( file_exists( $probe_path ) ) {
				$this->delete_file_safe( $probe_path );
			}
		}

		if ( function_exists( 'set_transient' ) && in_array( $result['status'], array( 'blocked', 'exposed' ), true ) ) {
			set_transient( $transient_key, $result, 300 );
		} elseif ( function_exists( 'delete_transient' ) && in_array( $result['status'], array( 'error', 'inconclusive' ), true ) ) {
			delete_transient( $transient_key );
		}
		return $result;
	}

	private function is_path_outside_docroot( string $path, string $uploads_base ): bool {
		if ( is_link( $path ) || is_link( $uploads_base ) || str_contains( $path, '..' ) || str_contains( $uploads_base, '..' ) ) {
			return false;
		}
		if ( ! defined( 'ABSPATH' ) ) {
			return false;
		}
		$real_abs = realpath( ABSPATH );
		$real_dir = realpath( $path );
		if ( false === $real_dir ) {
			$real_dir = realpath( $uploads_base );
		}
		if ( ! is_string( $real_abs ) || ! is_string( $real_dir ) ) {
			return false;
		}
		$abs_norm = rtrim( $real_abs, '/\\' ) . DIRECTORY_SEPARATOR;
		$dir_norm = rtrim( $real_dir, '/\\' ) . DIRECTORY_SEPARATOR;
		$outside  = ! str_starts_with( $dir_norm, $abs_norm );

		// Guard subdirectory installs: uploads outside ABSPATH may still sit inside DOCUMENT_ROOT.
		if ( $outside && ! empty( $_SERVER['DOCUMENT_ROOT'] ) && function_exists( 'wp_unslash' ) && function_exists( 'sanitize_text_field' ) ) {
			$raw_docroot  = (string) sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) );
			$real_docroot = '' !== trim( $raw_docroot ) ? realpath( trim( $raw_docroot ) ) : false;
			if ( is_string( $real_docroot ) ) {
				$doc_norm = rtrim( $real_docroot, '/\\' ) . DIRECTORY_SEPARATOR;
				if ( str_starts_with( $dir_norm, $doc_norm ) ) {
					$outside = false;
				}
			}
		}

		return function_exists( 'apply_filters' )
			? (bool) apply_filters( 'multibasa_storage_outside_docroot', $outside, $real_dir, $real_abs )
			: $outside;
	}

	private function build_nginx_snippet( string $dir_url, string $default_suffix = '/multibasa' ): string {
		$path = '' !== $dir_url && function_exists( 'wp_parse_url' )
			? (string) wp_parse_url( $dir_url, PHP_URL_PATH )
			: '';
		$path = rtrim( $path, '/' );
		if ( '' !== $path && str_ends_with( $path, '/multibasa/languages' ) ) {
			$prefix = substr( $path, 0, -strlen( '/languages' ) );
			if ( '' !== $prefix ) {
				$escaped = str_replace( '\-', '-', preg_quote( $prefix, '~' ) );
				return "location ~* ^{$escaped}/ {\n    deny all;\n    return 403;\n}";
			}
		}
		if ( '' !== $path && str_ends_with( $path, '/multibasa-languages' ) ) {
			$escaped = str_replace( '\-', '-', preg_quote( $path, '~' ) );
			return "location ~* ^{$escaped}/ {\n    deny all;\n    return 403;\n}";
		}
		if ( '/multibasa-languages' === $default_suffix ) {
			return "location ~* ^/wp-content/uploads/(?:sites/[0-9]+/)?multibasa-languages/ {\n    deny all;\n    return 403;\n}";
		}
		return self::NGINX_DENY_SNIPPET;
	}

	private function ensure_directory( string $dir ): bool {
		if ( is_dir( $dir ) ) {
			return ! is_link( $dir );
		}
		if ( function_exists( 'wp_mkdir_p' ) ) {
			return wp_mkdir_p( $dir ) && is_dir( $dir ) && ! is_link( $dir );
		}
		$fs = $this->get_wp_filesystem();
		if ( ! is_object( $fs ) || ! method_exists( $fs, 'mkdir' ) ) {
			return false;
		}
		$stack   = array();
		$current = $dir;
		while ( '' !== $current && ! is_dir( $current ) ) {
			$stack[] = $current;
			$parent  = dirname( $current );
			if ( $parent === $current ) {
				break;
			}
			$current = $parent;
		}
		$mode = defined( 'FS_CHMOD_DIR' ) ? FS_CHMOD_DIR : 0755;
		while ( ! empty( $stack ) ) {
			$next = array_pop( $stack );
			if ( ! is_string( $next ) || ! $fs->mkdir( $next, $mode ) ) {
				return false;
			}
		}
		return is_dir( $dir ) && ! is_link( $dir );
	}

	private function is_dir_writable( string $dir ): bool {
		if ( ! is_dir( $dir ) || is_link( $dir ) ) {
			return false;
		}
		$fs = $this->get_wp_filesystem();
		if ( is_object( $fs ) && method_exists( $fs, 'is_writable' ) ) {
			return (bool) $fs->is_writable( $dir );
		}
		return function_exists( 'wp_is_writable' ) && wp_is_writable( $dir );
	}

	private function atomic_write_staged_file( string $real_base, string $target, string $safe_name, string $contents ): bool {
		$stage = $real_base . DIRECTORY_SEPARATOR . '.mlbs-stage-' . bin2hex( random_bytes( 6 ) ) . '-' . $safe_name . '.tmp';
		try {
			if ( ! $this->put_file_bytes( $stage, $contents ) ) {
				return false;
			}
			if ( ! $this->verify_written_bytes( $stage, $contents ) ) {
				return false;
			}
			if ( ! $this->move_file( $stage, $target ) ) {
				return false;
			}
			return $this->verify_written_bytes( $target, $contents );
		} finally {
			if ( file_exists( $stage ) ) {
				$this->delete_file_safe( $stage );
			}
		}
	}

	private function verify_written_bytes( string $path, string $expected ): bool {
		if ( ! is_file( $path ) || is_link( $path ) || ! is_readable( $path ) ) {
			return false;
		}
		$actual_size = filesize( $path );
		return false !== $actual_size && strlen( $expected ) === $actual_size;
	}

	private function get_wp_filesystem(): ?object {
		if ( ! defined( 'ABSPATH' ) ) {
			return null;
		}
		global $wp_filesystem;
		if ( is_object( $wp_filesystem ) && method_exists( $wp_filesystem, 'put_contents' ) ) {
			return $wp_filesystem;
		}
		if ( ! function_exists( 'WP_Filesystem' ) && file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( function_exists( 'WP_Filesystem' ) ) {
			WP_Filesystem();
		}
		if ( is_object( $wp_filesystem ) && method_exists( $wp_filesystem, 'put_contents' ) ) {
			return $wp_filesystem;
		}
		if (
			file_exists( ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php' )
			&& file_exists( ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php' )
		) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
			if ( class_exists( '\WP_Filesystem_Direct' ) ) {
				return new \WP_Filesystem_Direct( null );
			}
		}
		return null;
	}

	private function put_file_bytes( string $path, string $contents ): bool {
		$fs = $this->get_wp_filesystem();
		if ( ! is_object( $fs ) || ! method_exists( $fs, 'put_contents' ) ) {
			return false;
		}
		if ( ! $this->is_dir_writable( dirname( $path ) ) || is_link( $path ) ) {
			return false;
		}
		if ( file_exists( $path ) && method_exists( $fs, 'is_writable' ) && ! $fs->is_writable( $path ) ) {
			return false;
		}
		$mode = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
		return (bool) $fs->put_contents( $path, $contents, $mode );
	}

	/**
	 * Read file contents strictly via `WP_Filesystem` after rejecting symlinks.
	 */
	public function read_verified_file( string $path ): ?string {
		return $this->read_file_bytes( $path );
	}

	/**
	 * List files inside a directory strictly via `WP_Filesystem::dirlist()`.
	 *
	 * @param string $dir              Directory path.
	 * @param string $suffix           Optional case-insensitive filename suffix filter (e.g. `.mo` or `-id_ID.mo`).
	 * @param bool   $include_symlinks Include symlink entries (`'l'`) so migration callers can explicitly reject and log them.
	 * @return array<int, string> Sorted full file paths.
	 */
	public function list_directory_files( string $dir, string $suffix = '', bool $include_symlinks = false ): array {
		if ( '' === $dir || ! is_dir( $dir ) || is_link( $dir ) ) {
			return array();
		}
		$real = realpath( $dir );
		if ( false === $real ) {
			return array();
		}
		$fs = $this->get_wp_filesystem();
		if ( ! is_object( $fs ) || ! method_exists( $fs, 'dirlist' ) ) {
			return array();
		}
		$entries = $fs->dirlist( $real, true, false );
		if ( ! is_array( $entries ) ) {
			return array();
		}
		$suffix_lc     = strtolower( $suffix );
		$allowed_types = $include_symlinks ? array( 'f', 'l' ) : array( 'f' );
		$out           = array();
		foreach ( $entries as $entry_name => $entry_meta ) {
			$name = (string) $entry_name;
			if ( '' === $name || '.' === $name || '..' === $name ) {
				continue;
			}
			if ( is_array( $entry_meta ) && isset( $entry_meta['type'] ) && ! in_array( (string) $entry_meta['type'], $allowed_types, true ) ) {
				continue;
			}
			if ( '' !== $suffix_lc && ! str_ends_with( strtolower( $name ), $suffix_lc ) ) {
				continue;
			}
			$out[] = $real . DIRECTORY_SEPARATOR . $name;
		}
		sort( $out, SORT_STRING );
		return $out;
	}

	private function read_file_bytes( string $path ): ?string {
		if ( ! is_file( $path ) || is_link( $path ) || ! is_readable( $path ) ) {
			return null;
		}
		$fs = $this->get_wp_filesystem();
		if ( is_object( $fs ) && method_exists( $fs, 'get_contents' ) ) {
			$res = $fs->get_contents( $path );
			return is_string( $res ) ? $res : null;
		}
		return null;
	}

	private function copy_file( string $source, string $target ): bool {
		if ( ! is_file( $source ) || is_link( $source ) || ! is_readable( $source ) || ! $this->is_dir_writable( dirname( $target ) ) || is_link( $target ) ) {
			return false;
		}
		$mode = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
		$fs   = $this->get_wp_filesystem();
		if ( is_object( $fs ) && method_exists( $fs, 'copy' ) ) {
			return (bool) $fs->copy( $source, $target, true, $mode );
		}
		return false;
	}

	private function move_file( string $source, string $target ): bool {
		if ( ! is_file( $source ) || is_link( $source ) || ! $this->is_dir_writable( dirname( $target ) ) || ( file_exists( $target ) && is_link( $target ) ) ) {
			return false;
		}
		$fs = $this->get_wp_filesystem();
		if ( is_object( $fs ) && method_exists( $fs, 'move' ) ) {
			return (bool) $fs->move( $source, $target, true );
		}
		return false;
	}

	private function delete_file_safe( string $path ): void {
		if ( is_link( $path ) ) {
			return;
		}
		$fs = $this->get_wp_filesystem();
		if ( is_object( $fs ) && method_exists( $fs, 'delete' ) ) {
			$fs->delete( $path, false, 'f' );
			return;
		}
		if ( function_exists( 'wp_delete_file' ) ) {
			wp_delete_file( $path );
		}
	}

	private function delete_directory_tree_inside_root( string $dir, string $verified_root ): void {
		if ( is_link( $dir ) || ! is_dir( $dir ) ) {
			return;
		}
		$real = realpath( $dir );
		if ( false === $real ) {
			return;
		}
		if ( $real !== $verified_root && ! str_starts_with( $real, $verified_root . DIRECTORY_SEPARATOR ) ) {
			return;
		}

		$fs = $this->get_wp_filesystem();
		if ( ! is_object( $fs ) || ! method_exists( $fs, 'dirlist' ) || ! method_exists( $fs, 'rmdir' ) ) {
			return;
		}

		$entries = $fs->dirlist( $real, true, false );
		if ( is_array( $entries ) ) {
			foreach ( $entries as $entry_name => $entry_meta ) {
				$entry = (string) $entry_name;
				if ( '' === $entry || '.' === $entry || '..' === $entry ) {
					continue;
				}
				$child = $real . DIRECTORY_SEPARATOR . $entry;
				// Never traverse or unlink symlinks outside the MultiBasa root.
				if ( is_link( $child ) || ( is_array( $entry_meta ) && 'l' === ( $entry_meta['type'] ?? '' ) ) ) {
					continue;
				}
				if ( is_dir( $child ) ) {
					$this->delete_directory_tree_inside_root( $child, $verified_root );
				} else {
					$this->delete_file_safe( $child );
				}
			}
		}

		$fs->rmdir( $real, false );
	}

	/**
	 * @param array<string, mixed> $state
	 */
	private function save_migration_state( array $state ): void {
		$paths                                      = $this->resolve_storage_paths();
		$key                                        = (string) ( $paths['lang_dir'] ?? 'default' );
		self::$ephemeral_migration_states[ $key ] = $state;
		if ( function_exists( 'update_option' ) ) {
			update_option( self::MIGRATION_OPTION, $state, false );
		}
	}

	/**
	 * @param array<string, mixed> $status
	 */
	private function save_blocked_notice_state( array $status ): void {
		$key     = (string) ( $status['dir'] ?? 'default' );
		$payload = array(
			'status'            => (string) ( $status['status'] ?? 'unverified' ),
			'server_type'       => (string) ( $status['server_type'] ?? 'unknown' ),
			'http_probe_status' => (string) ( $status['http_probe_status'] ?? 'not_checked' ),
			'error'             => ! empty( $status['errors'] ) ? (string) $status['errors'][0] : '',
			'updated_at'        => gmdate( 'c' ),
		);
		self::$ephemeral_blocked_notices[ $key ] = $payload;
		if ( function_exists( 'update_option' ) ) {
			update_option( self::BLOCKED_NOTICE_OPTION, $payload, false );
		}
	}

	private function clear_blocked_notice_state( string $lang_dir = 'default' ): void {
		unset( self::$ephemeral_blocked_notices[ $lang_dir ] );
		if ( function_exists( 'delete_option' ) ) {
			delete_option( self::BLOCKED_NOTICE_OPTION );
		}
	}

	/**
	 * @param array<string, mixed> $legacy_status
	 */
	private function save_legacy_notice_state( array $legacy_status, string $legacy_dir = 'default' ): void {
		$key     = '' !== $legacy_dir ? $legacy_dir : 'default';
		$payload = array(
			'status'            => (string) ( $legacy_status['status'] ?? 'unverified' ),
			'http_probe_status' => (string) ( $legacy_status['http_probe_status'] ?? 'not_checked' ),
			'http_probe_code'   => (int) ( $legacy_status['http_probe_code'] ?? 0 ),
			'error'             => ! empty( $legacy_status['errors'] ) ? (string) $legacy_status['errors'][0] : '',
			'nginx_snippet'     => (string) ( $legacy_status['nginx_snippet'] ?? '' ),
			'updated_at'        => gmdate( 'c' ),
		);
		self::$ephemeral_legacy_notices[ $key ] = $payload;
		if ( function_exists( 'update_option' ) ) {
			update_option( self::LEGACY_BLOCKED_NOTICE_OPTION, $payload, false );
		}
	}

	private function clear_legacy_notice_state( string $legacy_dir = 'default' ): void {
		unset( self::$ephemeral_legacy_notices[ '' !== $legacy_dir ? $legacy_dir : 'default' ] );
		if ( function_exists( 'delete_option' ) ) {
			delete_option( self::LEGACY_BLOCKED_NOTICE_OPTION );
		}
	}
}
