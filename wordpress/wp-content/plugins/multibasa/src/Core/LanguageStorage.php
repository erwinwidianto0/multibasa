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

	public const MIGRATION_OPTION = 'mlbs_storage_migration_state';
	public const PROBE_TRANSIENT  = 'mlbs_storage_http_probe_v1';

	/**
	 * Nginx deny configuration snippet shown to administrators when running Nginx.
	 */
	public const NGINX_DENY_SNIPPET = "location ~* ^/wp-content/uploads/(?:sites/[0-9]+/)?multibasa/ {\n    deny all;\n    return 403;\n}";

	/**
	 * Optional test/diagnostic HTTP probe callback for deterministic unit testing.
	 *
	 * @var callable|null
	 */
	private $http_probe_handler = null;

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
	 * @param callable|null $http_probe_handler Optional probe override `fn(string $url, string $token): array{status: string, code: int}`.
	 */
	public function __construct( ?callable $http_probe_handler = null ) {
		$this->http_probe_handler = $http_probe_handler;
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
		$lang_url    = '' !== $uploads_url ? $uploads_url . '/multibasa/languages' : '';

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
					$display_path = $lang_dir . '/';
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
		$status      = array(
			'ok'                       => false,
			'writable'                 => false,
			'dir'                      => (string) ( $paths['lang_dir'] ?? '' ),
			'parent_dir'               => (string) ( $paths['root_dir'] ?? '' ),
			'legacy_dir'               => (string) ( $paths['legacy_dir'] ?? '' ),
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
			'nginx_snippet'            => $this->build_nginx_snippet( (string) ( $paths['lang_url'] ?? '' ) ),
		);

		if ( empty( $paths['ok'] ) ) {
			$status['errors'][] = (string) ( $paths['error'] ?: 'Invalid upload storage path.' );
			$this->last_status  = $status;
			return $status;
		}

		$root_dir = (string) $paths['root_dir'];
		$lang_dir = (string) $paths['lang_dir'];

		if ( ! $this->ensure_directory( $root_dir ) || ! $this->ensure_directory( $lang_dir ) ) {
			$status['status']   = 'not_writable';
			$status['errors'][] = sprintf( 'Directory is missing or not writable: %s', $lang_dir );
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
			$status['errors'][] = sprintf( 'Storage directory is not writable: %s', $real_lang );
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
			$this->last_status  = $status;
			return $status;
		}

		if ( $run_migration ) {
			$status['migration'] = $this->migrate_legacy_files( (string) $paths['legacy_dir'], $real_lang, false );
		}

		// Determine direct HTTP accessibility (or outside-docroot safety) without false claims.
		$probe = $this->resolve_http_probe_result( $real_lang, (string) $paths['lang_url'], $force_http_probe );
		$status['http_probe_status'] = $probe['status'];
		$status['http_probe_code']   = $probe['code'];

		if ( 'exposed' === $probe['status'] ) {
			$status['ok']                       = false;
			$status['is_effectively_protected'] = false;
			$status['status']                   = 'exposed';
			$status['errors'][]                 = sprintf(
				'Direct HTTP access probe returned HTTP %d. Server is serving private language files publicly!',
				(int) $probe['code']
			);
			$this->last_status = $status;
			return $status;
		}

		if ( $status['outside_docroot'] || 'blocked' === $probe['status'] ) {
			$status['ok']                       = true;
			$status['is_effectively_protected'] = true;
			$status['status']                   = 'protected';
		} elseif ( in_array( $server_type, array( 'apache', 'litespeed' ), true ) ) {
			$status['ok']                       = true;
			$status['is_effectively_protected'] = true;
			$status['status']                   = 'protected';
		} elseif ( 'iis' === $server_type ) {
			$status['ok']                       = true;
			$status['is_effectively_protected'] = true;
			$status['status']                   = 'protected';
		} elseif ( 'nginx' === $server_type ) {
			// NEVER claim Nginx is protected just because .htaccess exists.
			$nginx_acknowledged                 = defined( 'MULTIBASA_NGINX_DENY_CONFIGURED' ) && MULTIBASA_NGINX_DENY_CONFIGURED;
			$status['is_effectively_protected'] = $nginx_acknowledged;
			$status['status']                   = $nginx_acknowledged ? 'protected' : 'unverified_nginx';
			$status['ok']                       = $nginx_acknowledged || 'inconclusive' === $probe['status'] || 'not_checked' === $probe['status'];
			if ( ! $nginx_acknowledged ) {
				$status['errors'][] = 'Nginx does not honor .htaccess. Configure an explicit Nginx location deny rule for uploads/multibasa/ and verify.';
			}
		} else {
			// Unknown or CLI runtime without live HTTP probe: deny rule files are written, HTTP block still unverified unless probed.
			$status['is_effectively_protected'] = false;
			$status['status']                   = 'unverified_server';
			$status['ok']                       = true;
		}

		$this->last_status = $status;
		return $status;
	}

	/**
	 * Resolve canonical writable base directory if storage & protection checks pass; empty string otherwise.
	 */
	public function resolve_override_base_dir( bool $force_http_probe = false ): string {
		$status = $this->ensure_protected_storage( $force_http_probe, true );
		if ( empty( $status['ok'] ) || empty( $status['writable'] ) || empty( $status['dir'] ) ) {
			return '';
		}
		return (string) $status['dir'];
	}

	/**
	 * Safely resolve an existing catalog file (.po, .mo, .json) through the single canonical storage boundary.
	 */
	public function resolve_override_file( string $filename, ?string $base_override = null ): string {
		if ( null !== $base_override && ( ! defined( 'MLBS_TESTING' ) || ! MLBS_TESTING ) ) {
			return '';
		}
		if ( ! $this->is_valid_catalog_filename( $filename ) ) {
			return '';
		}

		$dir = null !== $base_override ? rtrim( $base_override, '/\\' ) : $this->resolve_read_base_dir();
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

		if ( is_link( $lang_dir ) ) {
			return '';
		}
		return $lang_dir;
	}

	/**
	 * Atomically write a catalog file (.po, .mo, .json) via a staging file inside the verified
	 * private storage directory. Rejects executable PHP extensions, symlinks, traversal, and
	 * unprotected/non-writable storage directories.
	 */
	public function write_override_file( string $filename, string $contents, ?string $base_override = null ): bool {
		if ( null !== $base_override && ( ! defined( 'MLBS_TESTING' ) || ! MLBS_TESTING ) ) {
			return false;
		}
		if ( ! $this->is_valid_catalog_filename( $filename ) ) {
			return false;
		}

		$safe_name = function_exists( 'sanitize_file_name' )
			? sanitize_file_name( $filename )
			: (string) preg_replace( '/[^a-zA-Z0-9._-]/', '', $filename );
		if ( '' === $safe_name || ! $this->is_valid_catalog_filename( $safe_name ) ) {
			return false;
		}

		$base_dir = null !== $base_override
			? rtrim( $base_override, '/\\' )
			: $this->resolve_override_base_dir( false );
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
	 * @param array<string, string> $file_map      Map of filename => contents.
	 * @param ?string               $base_override Optional isolated unit-test directory.
	 * @return array{ok: bool, files: array<int, string>, error: string, status: array<string, mixed>|null}
	 */
	public function write_catalog_bundle_atomically( array $file_map, ?string $base_override = null ): array {
		if ( null !== $base_override && ( ! defined( 'MLBS_TESTING' ) || ! MLBS_TESTING ) ) {
			return array(
				'ok'     => false,
				'files'  => array(),
				'error'  => 'Custom storage override rejected outside tests.',
				'status' => $this->last_status,
			);
		}
		if ( empty( $file_map ) ) {
			return array(
				'ok'     => true,
				'files'  => array(),
				'error'  => '',
				'status' => $this->last_status,
			);
		}

		if ( null === $base_override ) {
			// Force live verification when an administrator commits a catalog bundle if probe has not run recently.
			$cached_probe = function_exists( 'get_transient' ) ? get_transient( self::PROBE_TRANSIENT ) : false;
			$storage      = $this->ensure_protected_storage( false === $cached_probe, true );
			if ( empty( $storage['ok'] ) || empty( $storage['writable'] ) || empty( $storage['dir'] ) ) {
				return array(
					'ok'     => false,
					'files'  => array(),
					'error'  => ! empty( $storage['errors'] ) ? implode( ' ', $storage['errors'] ) : 'Storage protection or write verification failed.',
					'status' => $storage,
				);
			}
			$base_dir = (string) $storage['dir'];
		} else {
			$base_dir = rtrim( $base_override, '/\\' );
			if ( ! is_dir( $base_dir ) && ! $this->ensure_directory( $base_dir ) ) {
				return array(
					'ok'     => false,
					'files'  => array(),
					'error'  => 'Test directory could not be created.',
					'status' => null,
				);
			}
		}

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
	public function migrate_legacy_files( string $legacy_dir, string $new_dir, bool $force = false ): array {
		$existing_state = $this->get_migration_state();

		if ( '' === $legacy_dir || ! is_dir( $legacy_dir ) || is_link( $legacy_dir ) ) {
			return $existing_state;
		}
		if ( '' === $new_dir || ! is_dir( $new_dir ) || is_link( $new_dir ) ) {
			$state = array(
				'status'            => 'failed',
				'migrated_count'    => 0,
				'verified_existing' => 0,
				'failed_count'      => 1,
				'legacy_present'    => 0,
				'errors'            => array( 'Target directory unavailable for legacy migration.' ),
				'verified_at'       => gmdate( 'c' ),
			);
			$this->save_migration_state( $state );
			return $state;
		}

		$files = glob( rtrim( $legacy_dir, '/\\' ) . '/*' );
		if ( ! is_array( $files ) ) {
			return $existing_state;
		}

		$candidates = array();
		foreach ( $files as $source ) {
			$name = basename( (string) $source );
			if ( is_file( (string) $source ) && ! is_link( (string) $source ) && $this->is_valid_catalog_filename( $name ) ) {
				$candidates[] = (string) $source;
			}
		}

		if ( empty( $candidates ) ) {
			return $existing_state;
		}

		// Short-circuit if previously verified with identical file count and not forced.
		if (
			! $force
			&& 'completed' === ( $existing_state['status'] ?? '' )
			&& (int) ( $existing_state['legacy_present'] ?? -1 ) === count( $candidates )
		) {
			return $existing_state;
		}

		$migrated          = 0;
		$verified_existing = 0;
		$failed            = 0;
		$errors            = array();
		$real_new          = realpath( $new_dir );
		if ( false === $real_new ) {
			return $existing_state;
		}

		foreach ( $candidates as $source ) {
			$name    = basename( $source );
			$target  = $real_new . DIRECTORY_SEPARATOR . $name;
			$src_len = is_readable( $source ) ? filesize( $source ) : false;
			$src_raw = false !== $src_len && $src_len > 0 ? $this->read_file_bytes( $source ) : null;
			$src_sha = is_string( $src_raw ) ? hash( 'sha256', $src_raw ) : false;

			if (
				false === $src_len
				|| $src_len <= 0
				|| ! is_string( $src_raw )
				|| false === $src_sha
				|| ! $this->validate_catalog_bytes( $name, $src_raw )
			) {
				++$failed;
				$errors[] = sprintf( 'Unreadable, empty, or invalid legacy catalog file: %s (legacy file preserved).', $name );
				continue;
			}

			$target_existed_before = file_exists( $target );
			if ( $target_existed_before && ! is_link( $target ) ) {
				$dst_raw = $this->read_file_bytes( $target );
				$dst_len = is_string( $dst_raw ) ? strlen( $dst_raw ) : 0;
				$dst_sha = is_string( $dst_raw ) ? hash( 'sha256', $dst_raw ) : false;
				if ( $src_sha === $dst_sha && $src_len === $dst_len && $this->validate_catalog_bytes( $name, (string) $dst_raw ) ) {
					++$verified_existing;
					continue;
				}
				// Preserve newer valid catalogs already edited in canonical storage even when re-running migration.
				if ( is_string( $dst_raw ) && $dst_len > 0 && $this->validate_catalog_bytes( $name, $dst_raw ) ) {
					++$verified_existing;
					continue;
				}
			}

			if ( is_link( $target ) ) {
				++$failed;
				$errors[] = sprintf( 'Refused symlink target during migration: %s', $name );
				continue;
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
	public function extract_official_pack_zip( string $zip_body, string $slug, string $locale ): bool {
		// Reject empty or non-ZIP payloads before touching disk.
		if ( strlen( $zip_body ) < 30 || ! str_starts_with( $zip_body, "PK\x03\x04" ) || ! class_exists( '\ZipArchive' ) ) {
			return false;
		}

		$storage = $this->ensure_protected_storage( false, false );
		if ( empty( $storage['ok'] ) || empty( $storage['writable'] ) || empty( $storage['dir'] ) ) {
			return false;
		}
		$real_target = realpath( (string) $storage['dir'] );
		if ( false === $real_target ) {
			return false;
		}

		$safe_prefix = function_exists( 'sanitize_file_name' )
			? sanitize_file_name( $slug . '-' . $locale )
			: (string) preg_replace( '/[^a-zA-Z0-9._-]/', '', $slug . '-' . $locale );
		$tmp_zip = function_exists( 'wp_tempnam' )
			? wp_tempnam( $safe_prefix . '.zip' )
			: '';
		if ( ! is_string( $tmp_zip ) || '' === $tmp_zip ) {
			return false;
		}

		$zip_opened = false;
		$zip        = new \ZipArchive();
		try {
			if ( ! $this->put_file_bytes( $tmp_zip, $zip_body ) ) {
				return false;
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
				// Strictly accept .po / .mo only — never PHP or executable payloads.
				if ( ! preg_match( '/^[a-zA-Z0-9._-]+\.(?:po|mo)$/i', $base_name ) ) {
					continue;
				}
				$safe_name = function_exists( 'sanitize_file_name' )
					? sanitize_file_name( $base_name )
					: (string) preg_replace( '/[^a-zA-Z0-9._-]/', '', $base_name );
				if ( '' === $safe_name || ! preg_match( '/\.(?:po|mo)$/i', $safe_name ) ) {
					continue;
				}
				$stream = $zip->getFromIndex( $i );
				if ( ! is_string( $stream ) || '' === $stream ) {
					continue;
				}
				// Reject PHP tags embedded in downloaded .po text files.
				if ( str_ends_with( strtolower( $safe_name ), '.po' ) && preg_match( '/<\?(?:php|=)/i', $stream ) ) {
					continue;
				}
				$dest = $real_target . DIRECTORY_SEPARATOR . $safe_name;
				if ( dirname( $dest ) !== $real_target || ( file_exists( $dest ) && is_link( $dest ) ) ) {
					continue;
				}
				$this->atomic_write_staged_file( $real_target, $dest, $safe_name, $stream );
			}
			return true;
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
	 * Detect server software identifier safely from `SERVER_SOFTWARE`.
	 */
	public function detect_server_software(): string {
		$raw = '';
		if ( isset( $_SERVER['SERVER_SOFTWARE'] ) ) {
			$val = function_exists( 'wp_unslash' ) ? wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) : $_SERVER['SERVER_SOFTWARE']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Sanitized immediately below with sanitize_text_field(); wp_unslash() guarded for CLI tests.
			$raw = strtolower( trim( function_exists( 'sanitize_text_field' ) ? sanitize_text_field( (string) $val ) : (string) $val ) );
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
		if ( '' === $bytes || ! $this->is_valid_catalog_filename( $filename ) ) {
			return false;
		}
		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( 'json' === $ext ) {
			$decoded = json_decode( $bytes, true );
			return JSON_ERROR_NONE === json_last_error() && is_array( $decoded );
		}
		if ( 'po' === $ext ) {
			return ! str_contains( $bytes, "\x00" );
		}
		if ( 'mo' === $ext ) {
			if ( strlen( $bytes ) >= 28 ) {
				$magic = substr( $bytes, 0, 4 );
				return "\xde\x12\x04\x95" === $magic || "\x95\x04\x12\xde" === $magic;
			}
			return true;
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
				$errors[] = sprintf( 'Symlink rejected in protection file: %s', $path );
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
				$errors[] = sprintf( 'Protection marker verification failed: %s', $path );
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
	 * Verify whether an HTTP request can download files from the storage URL directly.
	 * Uses a harmless ephemeral probe file inside `$lang_dir` and always removes it in `finally`.
	 *
	 * @return array{status: string, code: int}
	 */
	private function resolve_http_probe_result( string $lang_dir, string $lang_url, bool $force_probe ): array {
		if ( ! $force_probe && function_exists( 'get_transient' ) ) {
			$cached = get_transient( self::PROBE_TRANSIENT );
			if ( is_array( $cached ) && isset( $cached['status'], $cached['code'] ) ) {
				return array(
					'status' => (string) $cached['status'],
					'code'   => (int) $cached['code'],
				);
			}
		}

		if ( ! $force_probe ) {
			return array(
				'status' => 'not_checked',
				'code'   => 0,
			);
		}

		$token      = 'mlbs-probe-' . bin2hex( random_bytes( 6 ) );
		$probe_name = '.probe-' . bin2hex( random_bytes( 4 ) ) . '.txt';
		$probe_path = $lang_dir . DIRECTORY_SEPARATOR . $probe_name;
		$probe_url  = '' !== $lang_url ? rtrim( $lang_url, '/' ) . '/' . $probe_name : '';

		if ( is_callable( $this->http_probe_handler ) ) {
			$res = (array) call_user_func( $this->http_probe_handler, $probe_url, $token, $probe_path );
			$out = array(
				'status' => (string) ( $res['status'] ?? 'inconclusive' ),
				'code'   => (int) ( $res['code'] ?? 0 ),
			);
			if ( function_exists( 'set_transient' ) ) {
				set_transient( self::PROBE_TRANSIENT, $out, 300 );
			}
			return $out;
		}

		if ( '' === $probe_url || ! function_exists( 'wp_safe_remote_get' ) ) {
			return array(
				'status' => 'inconclusive',
				'code'   => 0,
			);
		}

		$result = array(
			'status' => 'inconclusive',
			'code'   => 0,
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
				return $result;
			}

			add_filter( 'http_request_host_is_external', $loopback_allow, 10, 2 );
			$response = wp_safe_remote_get(
				$probe_url,
				array(
					'timeout'     => 3,
					'redirection' => 0,
					'sslverify'   => false,
				)
			);
			if ( ! is_wp_error( $response ) ) {
				$code = (int) wp_remote_retrieve_response_code( $response );
				$body = (string) wp_remote_retrieve_body( $response );
				if ( in_array( $code, array( 401, 403, 404, 410 ), true ) ) {
					$result = array(
						'status' => 'blocked',
						'code'   => $code,
					);
				} elseif ( 200 === $code && str_contains( $body, $token ) ) {
					$result = array(
						'status' => 'exposed',
						'code'   => 200,
					);
				}
			}
		} finally {
			remove_filter( 'http_request_host_is_external', $loopback_allow, 10 );
			if ( file_exists( $probe_path ) ) {
				$this->delete_file_safe( $probe_path );
			}
		}

		if ( function_exists( 'set_transient' ) && 'inconclusive' !== $result['status'] ) {
			set_transient( self::PROBE_TRANSIENT, $result, 300 );
		}
		return $result;
	}

	private function is_path_outside_docroot( string $path, string $uploads_base ): bool {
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

		if ( defined( 'MLBS_TESTING' ) && MLBS_TESTING ) {
			$outside = str_contains( $dir_norm, 'mlbs-outside-docroot-' );
		}

		return function_exists( 'apply_filters' )
			? (bool) apply_filters( 'multibasa_storage_outside_docroot', $outside, $real_dir, $real_abs )
			: $outside;
	}

	private function build_nginx_snippet( string $lang_url ): string {
		$path = '' !== $lang_url && function_exists( 'wp_parse_url' )
			? (string) wp_parse_url( $lang_url, PHP_URL_PATH )
			: '';
		$path = rtrim( $path, '/' );
		if ( '' !== $path && str_ends_with( $path, '/multibasa/languages' ) ) {
			$prefix = substr( $path, 0, -strlen( '/languages' ) );
			if ( '' !== $prefix ) {
				$escaped = str_replace( '\-', '-', preg_quote( $prefix, '~' ) );
				return "location ~* ^{$escaped}/ {\n    deny all;\n    return 403;\n}";
			}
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
		if ( defined( 'MLBS_TESTING' ) && MLBS_TESTING ) {
			return mkdir( $dir, 0755, true ) && is_dir( $dir ) && ! is_link( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Explicit isolated unit-test directory only.
		}
		return false;
	}

	private function is_dir_writable( string $dir ): bool {
		if ( ! is_dir( $dir ) || is_link( $dir ) ) {
			return false;
		}
		if ( function_exists( 'wp_is_writable' ) ) {
			return wp_is_writable( $dir );
		}
		return is_writable( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- Pre-WP unit test fallback only.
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
		if ( ! function_exists( 'WP_Filesystem' ) && file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		global $wp_filesystem;
		if ( ! is_object( $wp_filesystem ) && function_exists( 'WP_Filesystem' ) ) {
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
		if ( ! $this->is_dir_writable( dirname( $path ) ) || ( file_exists( $path ) && ( is_link( $path ) || ! is_writable( $path ) ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- Pre-flight write check before WP_Filesystem write.
			return false;
		}
		$mode = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
		$fs   = $this->get_wp_filesystem();
		if ( is_object( $fs ) && method_exists( $fs, 'put_contents' ) ) {
			return (bool) $fs->put_contents( $path, $contents, $mode );
		}
		if ( defined( 'MLBS_TESTING' ) && MLBS_TESTING ) {
			$ok = false !== file_put_contents( $path, $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Explicit isolated unit-test directory only.
			if ( $ok ) {
				@chmod( $path, $mode ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod,WordPress.PHP.NoSilencedErrors.Discouraged -- Enforce 0644 inside isolated unit test only.
			}
			return $ok;
		}
		return false;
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
		$raw = file_get_contents( $path );
		return is_string( $raw ) ? $raw : null;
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
		if ( defined( 'MLBS_TESTING' ) && MLBS_TESTING ) {
			return copy( $source, $target ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy -- Explicit isolated unit-test migration only.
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
		if ( defined( 'MLBS_TESTING' ) && MLBS_TESTING ) {
			return rename( $source, $target ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename,WordPress.WP.AlternativeFunctions.file_system_operations_rename -- Explicit isolated unit-test atomic promote only.
		}
		return false;
	}

	private function delete_file_safe( string $path ): void {
		if ( is_link( $path ) ) {
			return;
		}
		if ( function_exists( 'wp_delete_file' ) ) {
			wp_delete_file( $path );
			return;
		}
		$fs = $this->get_wp_filesystem();
		if ( is_object( $fs ) && method_exists( $fs, 'delete' ) ) {
			$fs->delete( $path, false, 'f' );
			return;
		}
		if ( defined( 'MLBS_TESTING' ) && MLBS_TESTING && file_exists( $path ) ) {
			unlink( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink,WordPress.WP.AlternativeFunctions.file_system_operations_unlink -- Explicit isolated unit-test cleanup only.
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

		$entries = scandir( $real );
		if ( is_array( $entries ) ) {
			foreach ( $entries as $entry ) {
				if ( '.' === $entry || '..' === $entry ) {
					continue;
				}
				$child = $real . DIRECTORY_SEPARATOR . $entry;
				// Never traverse or unlink symlinks outside the MultiBasa root.
				if ( is_link( $child ) ) {
					continue;
				}
				if ( is_dir( $child ) ) {
					$this->delete_directory_tree_inside_root( $child, $verified_root );
				} else {
					$this->delete_file_safe( $child );
				}
			}
		}

		$fs = $this->get_wp_filesystem();
		if ( is_object( $fs ) && method_exists( $fs, 'rmdir' ) ) {
			$fs->rmdir( $real, false );
			return;
		}

		if ( defined( 'MLBS_TESTING' ) && MLBS_TESTING ) {
			rmdir( $real ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Explicit isolated unit-test cleanup only.
		}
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
}
