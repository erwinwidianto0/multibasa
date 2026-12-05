<?php
/**
 * Pure-PHP GNU Gettext (.mo), WordPress 6.5+ (.l10n.php), and Jed (.json) Compiler.
 *
 * Security: All language artifacts are strictly confined to
 * wp_upload_dir()['basedir'] . '/multibasa/languages/' and verified via realpath().
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MoCompiler {

	/**
	 * Compile entries into GNU Gettext little-endian .mo binary bytes (magic 0x950412de).
	 *
	 * @param array<int, array<string, mixed>> $entries Translation entries.
	 * @param array<string, string>            $headers Metadata headers.
	 * @return string Raw binary .mo bytes.
	 */
	public function compile_mo( array $entries, array $headers = array() ): string {
		$entries = GettextTranslator::sanitize_gettext_entries( $entries );
		$map     = array();

		$merged_headers = array_merge(
			array(
				'Content-Type'              => 'text/plain; charset=UTF-8',
				'Content-Transfer-Encoding' => '8bit',
				'MIME-Version'              => '1.0',
			),
			$headers
		);
		$header_lines   = array();
		foreach ( $merged_headers as $k => $v ) {
			$header_lines[] = trim( (string) $k ) . ': ' . trim( (string) $v );
		}
		$map[''] = implode( "\n", $header_lines ) . "\n";

		foreach ( $entries as $entry ) {
			if ( ! empty( $entry['fuzzy'] ) ) {
				continue;
			}
			$original = (string) ( $entry['original'] ?? '' );
			if ( '' === $original ) {
				continue;
			}

			$context = isset( $entry['context'] ) && '' !== (string) $entry['context'] ? (string) $entry['context'] : null;
			$plural  = isset( $entry['plural'] ) && '' !== (string) $entry['plural'] ? (string) $entry['plural'] : null;

			$key = $original;
			if ( null !== $plural ) {
				$key .= "\x00" . $plural;
			}
			if ( null !== $context ) {
				$key = $context . "\x04" . $key;
			}

			if ( null !== $plural && ! empty( $entry['translations'] ) && is_array( $entry['translations'] ) ) {
				$value = implode( "\x00", array_map( static fn( $v ): string => (string) ( $v ?? '' ), $entry['translations'] ) );
			} else {
				$value = (string) ( $entry['translation'] ?? '' );
			}

			if ( '' === trim( str_replace( "\x00", '', $value ) ) ) {
				continue;
			}

			$map[ $key ] = $value;
		}

		// GNU Gettext .mo requires byte-lexicographical sort on original keys.
		ksort( $map, SORT_STRING );

		$count           = count( $map );
		$orig_table_off  = 28;
		$trans_table_off = $orig_table_off + ( $count * 8 );
		$strings_start   = $trans_table_off + ( $count * 8 );

		$orig_total = 0;
		foreach ( array_keys( $map ) as $orig_str ) {
			$orig_total += strlen( (string) $orig_str ) + 1;
		}

		$orig_table    = '';
		$trans_table   = '';
		$orig_blob     = '';
		$trans_blob    = '';
		$cur_orig_off  = $strings_start;
		$cur_trans_off = $strings_start + $orig_total;

		foreach ( $map as $orig_str => $trans_str ) {
			$ob   = (string) $orig_str;
			$tb   = (string) $trans_str;
			$olen = strlen( $ob );
			$tlen = strlen( $tb );

			$orig_table  .= pack( 'VV', $olen, $cur_orig_off );
			$trans_table .= pack( 'VV', $tlen, $cur_trans_off );
			$orig_blob   .= $ob . "\x00";
			$trans_blob  .= $tb . "\x00";

			$cur_orig_off  += $olen + 1;
			$cur_trans_off += $tlen + 1;
		}

		$header = pack( 'VVVVVVV', 0x950412de, 0, $count, $orig_table_off, $trans_table_off, 0, $strings_start );

		return $header . $orig_table . $trans_table . $orig_blob . $trans_blob;
	}

	/**
	 * Compile entries into WordPress Jed 1.x JSON format for Gutenberg / WooCommerce Blocks scripts.
	 *
	 * @param array<int, array<string, mixed>> $entries Translation entries.
	 * @param string                           $domain  Text domain.
	 * @param string                           $locale  Target locale.
	 * @return string JSON payload.
	 */
	public function compile_jed_json( array $entries, string $domain, string $locale ): string {
		$entries  = GettextTranslator::sanitize_gettext_entries( $entries );
		$messages = array(
			'' => array(
				'domain' => $domain,
				'lang'   => $locale,
			),
		);

		foreach ( $entries as $entry ) {
			if ( ! empty( $entry['fuzzy'] ) ) {
				continue;
			}
			$orig = (string) ( $entry['original'] ?? '' );
			if ( '' === $orig ) {
				continue;
			}
			$ctx = isset( $entry['context'] ) && '' !== (string) $entry['context'] ? (string) $entry['context'] : null;
			$key = null !== $ctx ? $ctx . "\x04" . $orig : $orig;

			if ( ! empty( $entry['translations'] ) && is_array( $entry['translations'] ) ) {
				$vals = array_values( array_map( static fn( $v ): string => (string) ( $v ?? '' ), $entry['translations'] ) );
				if ( '' !== trim( implode( '', $vals ) ) ) {
					$messages[ $key ] = $vals;
				}
			} else {
				$val = (string) ( $entry['translation'] ?? '' );
				if ( '' !== trim( $val ) ) {
					$messages[ $key ] = array( $val );
				}
			}
		}

		$payload = array(
			'translation-revision-date' => gmdate( 'Y-m-d H:i:s+0000' ),
			'generator'                 => 'MultiBasa',
			'domain'                    => $domain,
			'locale_data'               => array(
				$domain => $messages,
			),
		);

		return function_exists( 'wp_json_encode' )
			? (string) wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
			: (string) json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}

	/**
	 * Safely write a compiled file (.po, .mo, or .json) strictly inside the
	 * site uploads storage. Explicit base directories are test-only and require
	 * MLBS_TESTING; production never falls back to a temporary directory.
	 *
	 * @param string  $filename File name like 'woocommerce-id_ID.mo'.
	 * @param string  $contents Raw file contents.
	 * @param ?string $base_override Optional base directory override (for unit tests).
	 * @return bool True on success.
	 */
	public function write_override_file( string $filename, string $contents, ?string $base_override = null ): bool {
		if ( null !== $base_override && ( ! defined( 'MLBS_TESTING' ) || ! MLBS_TESTING ) ) {
			return false;
		}
		// Reject any path separator or directory traversal attempt immediately.
		if (
			str_contains( $filename, '/' ) ||
			str_contains( $filename, '\\' ) ||
			str_contains( $filename, '..' )
		) {
			return false;
		}

		$allowed_ext = str_ends_with( $filename, '.mo' )
			|| str_ends_with( $filename, '.po' )
			|| str_ends_with( $filename, '.json' );
		if ( ! $allowed_ext ) {
			return false;
		}

		$safe_name = function_exists( 'sanitize_file_name' ) ? sanitize_file_name( $filename ) : preg_replace( '/[^a-zA-Z0-9._-]/', '', $filename );
		if ( ! is_string( $safe_name ) || '' === $safe_name ) {
			return false;
		}

		$base_dir = null !== $base_override ? rtrim( $base_override, '/\\' ) : $this->resolve_override_base_dir();

		if ( '' === $base_dir ) {
			return false;
		}

		if ( ! is_dir( $base_dir ) ) {
			$made = function_exists( 'wp_mkdir_p' ) ? wp_mkdir_p( $base_dir ) : ( defined( 'MLBS_TESTING' ) && MLBS_TESTING && mkdir( $base_dir, 0755, true ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Explicit unit-test directory only.
			if ( ! $made ) {
				return false;
			}
		}

		$real_base = realpath( $base_dir );
		if ( false === $real_base || is_link( $base_dir ) ) {
			return false;
		}

		$target = $real_base . DIRECTORY_SEPARATOR . $safe_name;
		if ( dirname( $target ) !== $real_base || ( file_exists( $target ) && is_link( $target ) ) ) {
			return false;
		}

		// Use WordPress Filesystem API inside WordPress for full WP.org Plugin Check (PCP) compliance.
		if ( defined( 'ABSPATH' ) ) {
			if ( ! function_exists( 'WP_Filesystem' ) && file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			global $wp_filesystem;
			if ( ! is_object( $wp_filesystem ) && function_exists( 'WP_Filesystem' ) ) {
				WP_Filesystem();
			}
			if ( is_object( $wp_filesystem ) && method_exists( $wp_filesystem, 'put_contents' ) ) {
				$mode = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
				return (bool) $wp_filesystem->put_contents( $target, $contents, $mode );
			}
			if ( file_exists( ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php' ) && file_exists( ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
				require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
				if ( class_exists( '\WP_Filesystem_Direct' ) ) {
					$direct = new \WP_Filesystem_Direct( null );
					$mode   = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
					return (bool) $direct->put_contents( $target, $contents, $mode );
				}
			}
		}
		if ( defined( 'MLBS_TESTING' ) && MLBS_TESTING ) {
			return false !== file_put_contents( $target, $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Explicit isolated unit-test directory only.
		}

		return false;
	}

	/**
	 * Resolve the canonical language output directory.
	 *
	 * The legacy directory is copied into this location, never deleted.
	 */
	public function resolve_override_base_dir(): string {
		if ( function_exists( 'wp_upload_dir' ) ) {
			$uploads = wp_upload_dir( null, false );
			if ( is_array( $uploads ) && ! empty( $uploads['basedir'] ) ) {
				$base = rtrim( (string) $uploads['basedir'], '/\\' );
				$dir  = $base . '/multibasa/languages';
				if ( is_link( $base ) || is_link( $base . '/multibasa' ) ) {
					return '';
				}
				if ( ! is_dir( $dir ) && function_exists( 'wp_mkdir_p' ) ) {
					wp_mkdir_p( $dir );
				}
				if ( is_dir( $dir ) && ! is_link( $dir ) ) {
					$this->protect_storage_directory( $base . '/multibasa' );
					$this->protect_storage_directory( $dir );
					$this->migrate_legacy_files( $base . '/multibasa-languages', $dir );
					return $dir;
				}
			}
		}
		return '';
	}

	/**
	 * Return a safe path to a compiled override file, or an empty string.
	 */
	public function resolve_override_file( string $filename ): string {
		if ( '' === $filename || basename( $filename ) !== $filename || str_contains( $filename, '..' ) ) {
			return '';
		}
		if ( ! preg_match( '/\.(?:mo|po|json)$/', $filename ) ) {
			return '';
		}
		$dir = $this->resolve_override_base_dir();
		$real = realpath( $dir );
		$path = $real ? $real . DIRECTORY_SEPARATOR . $filename : '';
		if ( '' === $path || dirname( $path ) !== $real || ! is_file( $path ) || is_link( $path ) || ! is_readable( $path ) ) {
			return '';
		}
		$canonical = realpath( $path );
		return false !== $canonical && $canonical === $path ? $path : '';
	}

	private function protect_storage_directory( string $dir ): void {
		if ( ! is_dir( $dir ) || is_link( $dir ) ) {
			return;
		}
		$files = array(
			'.htaccess' => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n",
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?><configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>",
			'index.html' => "<!-- MultiBasa private storage. -->\n",
		);
		foreach ( $files as $name => $contents ) {
			$path = $dir . DIRECTORY_SEPARATOR . $name;
			if ( file_exists( $path ) || is_link( $path ) ) {
				continue;
			}
			if ( function_exists( 'WP_Filesystem' ) && defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				global $wp_filesystem;
				if ( ! is_object( $wp_filesystem ) ) {
					WP_Filesystem();
				}
				if ( is_object( $wp_filesystem ) && method_exists( $wp_filesystem, 'put_contents' ) ) {
					$wp_filesystem->put_contents( $path, $contents, defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 );
				}
			}
		}
	}

	private function migrate_legacy_files( string $legacy_dir, string $new_dir ): void {
		if ( ! is_dir( $legacy_dir ) || is_link( $legacy_dir ) ) {
			return;
		}
		$files = glob( $legacy_dir . '/*' );
		if ( ! is_array( $files ) ) {
			return;
		}
		foreach ( $files as $source ) {
			$name = basename( $source );
			if ( ! is_file( $source ) || is_link( $source ) || ! preg_match( '/\.(?:mo|po|json)$/', $name ) ) {
				continue;
			}
			$target = $new_dir . DIRECTORY_SEPARATOR . $name;
			if ( file_exists( $target ) || is_link( $target ) ) {
				continue;
			}
			if ( function_exists( 'WP_Filesystem' ) && defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				global $wp_filesystem;
				if ( ! is_object( $wp_filesystem ) ) {
					WP_Filesystem();
				}
				if ( is_object( $wp_filesystem ) && method_exists( $wp_filesystem, 'copy' ) ) {
					$wp_filesystem->copy( $source, $target, false, defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 );
				}
			}
			if ( defined( 'MLBS_TESTING' ) && MLBS_TESTING && ! file_exists( $target ) ) {
				copy( $source, $target ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy -- Explicit isolated unit-test migration only.
			}
		}
	}
}
