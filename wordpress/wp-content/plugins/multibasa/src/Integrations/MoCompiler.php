<?php
/**
 * Pure-PHP GNU Gettext (.mo), WordPress 6.5+ (.l10n.php), and Jed (.json) Compiler.
 *
 * Security: All file writes are strictly confined to WP_CONTENT_DIR . '/languages/multibasa/'
 * verified via realpath() to completely prevent path traversal.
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
		$map = array();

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
	 * Compile entries into WordPress 6.5+ Performant Translations (.l10n.php) format.
	 *
	 * @param array<int, array<string, mixed>> $entries Translation entries.
	 * @param array<string, string>            $headers Metadata headers.
	 * @return string Valid PHP file returning WP translation array.
	 */
	public function compile_l10n_php( array $entries, array $headers = array() ): string {
		$messages = array();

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

			$key = null !== $context ? $context . "\x04" . $original : $original;

			if ( null !== $plural && ! empty( $entry['translations'] ) && is_array( $entry['translations'] ) ) {
				$value = implode( "\x00", array_map( static fn( $v ): string => (string) ( $v ?? '' ), $entry['translations'] ) );
			} else {
				$value = (string) ( $entry['translation'] ?? '' );
			}

			if ( '' === trim( str_replace( "\x00", '', $value ) ) ) {
				continue;
			}

			$messages[ $key ] = $value;
		}

		$export = array(
			'x-generator' => 'MultiBasa',
			'language'    => (string) ( $headers['Language'] ?? '' ),
			'messages'    => $messages,
		);

		return "<?php\nif ( ! defined( 'ABSPATH' ) ) { exit; }\nreturn " . var_export( $export, true ) . ";\n"; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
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
	 * Safely write a compiled file (.po, .mo, .l10n.php, or .json) strictly inside
	 * WP_CONTENT_DIR . '/languages/multibasa/' with realpath() anti-traversal checks.
	 *
	 * @param string  $filename File name like 'woocommerce-id_ID.mo'.
	 * @param string  $contents Raw file contents.
	 * @param ?string $base_override Optional base directory override (for unit tests).
	 * @return bool True on success.
	 */
	public function write_override_file( string $filename, string $contents, ?string $base_override = null ): bool {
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
			|| str_ends_with( $filename, '.l10n.php' )
			|| str_ends_with( $filename, '.json' );
		if ( ! $allowed_ext ) {
			return false;
		}

		$safe_name = function_exists( 'sanitize_file_name' ) ? sanitize_file_name( $filename ) : preg_replace( '/[^a-zA-Z0-9._-]/', '', $filename );
		if ( ! is_string( $safe_name ) || '' === $safe_name ) {
			return false;
		}

		$base_dir = null !== $base_override
			? rtrim( $base_override, '/\\' )
			: $this->resolve_override_base_dir();

		if ( '' === $base_dir ) {
			return false;
		}

		if ( ! is_dir( $base_dir ) ) {
			$made = function_exists( 'wp_mkdir_p' ) ? wp_mkdir_p( $base_dir ) : mkdir( $base_dir, 0755, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Non-WP CLI unit test fallback only.
			if ( ! $made ) {
				return false;
			}
		}

		$real_base = realpath( $base_dir );
		if ( false === $real_base ) {
			return false;
		}

		$target = $real_base . DIRECTORY_SEPARATOR . $safe_name;
		if ( dirname( $target ) !== $real_base ) {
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

		if ( null === $base_override ) {
			return false;
		}

		return $this->write_temp_test_file( $target, $contents );
	}

	/**
	 * Resolve override language output directory under WordPress's global languages root (`WP_LANG_DIR/multibasa`).
	 */
	private function resolve_override_base_dir(): string {
		if ( defined( 'WP_LANG_DIR' ) && '' !== trim( (string) WP_LANG_DIR ) ) {
			return rtrim( (string) WP_LANG_DIR, '/\\' ) . '/multibasa';
		}
		if ( defined( 'WP_CONTENT_DIR' ) && '' !== trim( (string) WP_CONTENT_DIR ) ) {
			return rtrim( (string) WP_CONTENT_DIR, '/\\' ) . '/languages/multibasa';
		}
		return '';
	}

	/**
	 * Atomic write helper used strictly for explicit temporary unit-test directories outside WordPress runtime.
	 */
	private function write_temp_test_file( string $target, string $contents ): bool {
		$rand     = bin2hex( random_bytes( 4 ) );
		$tmp_file = $target . '.tmp.' . $rand;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false === file_put_contents( $tmp_file, $contents, LOCK_EX ) ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rename, WordPress.WP.AlternativeFunctions.rename_rename
		return rename( $tmp_file, $target );
	}
}
