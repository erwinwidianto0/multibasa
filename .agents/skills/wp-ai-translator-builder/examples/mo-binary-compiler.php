<?php
/**
 * Reference Pattern: Pure-PHP GNU Gettext (.mo) Binary Compiler
 *
 * Compatible with PHP 8.0, 8.1, 8.2, 8.3, and 8.4+ (zero deprecations, zero external msgfmt binary).
 * Supports msgctxt (\x04 separator), plural forms (\x00 separator), and UTF-8 headers.
 *
 * @package WordPressAITranslator\Examples
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MoBinaryCompilerPattern {

	/**
	 * Compile an array of translation entries into GNU Gettext little-endian .mo binary bytes.
	 *
	 * Each entry must have shape:
	 * [
	 *   'original'     => string,            // msgid
	 *   'translation'  => string,            // msgstr (for singular)
	 *   'context'      => ?string,           // optional msgctxt
	 *   'plural'       => ?string,           // optional msgid_plural
	 *   'translations' => array<int,string>, // optional plural msgstr[n]
	 * ]
	 *
	 * @param array<int, array<string, mixed>> $entries Translation entries.
	 * @param array<string, string>            $headers MO header key-value pairs.
	 * @return string Raw binary .mo file content.
	 */
	public function compile( array $entries, array $headers = array() ): string {
		$map = array();

		// Build mandatory empty-msgid metadata header entry.
		$default_headers = array(
			'Content-Type'              => 'text/plain; charset=UTF-8',
			'Content-Transfer-Encoding' => '8bit',
			'MIME-Version'              => '1.0',
		);
		$merged_headers  = array_merge( $default_headers, $headers );
		$header_lines    = array();
		foreach ( $merged_headers as $key => $value ) {
			$header_lines[] = trim( (string) $key ) . ': ' . trim( (string) $value );
		}
		$map[''] = implode( "\n", $header_lines ) . "\n";

		foreach ( $entries as $entry ) {
			$original = (string) ( $entry['original'] ?? '' );
			if ( '' === $original ) {
				continue;
			}

			$context = isset( $entry['context'] ) && '' !== (string) $entry['context']
				? (string) $entry['context']
				: null;

			$plural = isset( $entry['plural'] ) && '' !== (string) $entry['plural']
				? (string) $entry['plural']
				: null;

			$key = $original;
			if ( null !== $plural ) {
				$key .= "\x00" . $plural;
			}
			if ( null !== $context ) {
				$key = $context . "\x04" . $key;
			}

			if ( null !== $plural && ! empty( $entry['translations'] ) && is_array( $entry['translations'] ) ) {
				$clean_plurals = array_map(
					static fn( $item ): string => (string) ( $item ?? '' ),
					$entry['translations']
				);
				$value = implode( "\x00", $clean_plurals );
			} else {
				$value = (string) ( $entry['translation'] ?? '' );
			}

			// Skip untranslated entries so WordPress falls back to original string.
			if ( '' === trim( str_replace( "\x00", '', $value ) ) ) {
				continue;
			}

			$map[ $key ] = $value;
		}

		// GNU Gettext .mo specification requires keys sorted in byte-lexicographical order.
		ksort( $map, SORT_STRING );

		$count            = count( $map );
		$orig_table_off   = 28; // 7 * 4-byte uint32 header.
		$trans_table_off  = $orig_table_off + ( $count * 8 );
		$strings_start    = $trans_table_off + ( $count * 8 );

		$orig_table   = '';
		$trans_table  = '';
		$orig_blob    = '';
		$trans_blob   = '';

		// Calculate total original strings blob length first so translation offsets are exact.
		$orig_lengths = array();
		$orig_total   = 0;
		foreach ( array_keys( $map ) as $orig_str ) {
			$len            = strlen( (string) $orig_str );
			$orig_lengths[] = $len;
			$orig_total    += $len + 1; // Include NUL terminator.
		}

		$cur_orig_off  = $strings_start;
		$cur_trans_off = $strings_start + $orig_total;

		foreach ( $map as $orig_str => $trans_str ) {
			$orig_bytes  = (string) $orig_str;
			$trans_bytes = (string) $trans_str;
			$orig_len    = strlen( $orig_bytes );
			$trans_len   = strlen( $trans_bytes );

			$orig_table  .= pack( 'VV', $orig_len, $cur_orig_off );
			$trans_table .= pack( 'VV', $trans_len, $cur_trans_off );

			$orig_blob  .= $orig_bytes . "\x00";
			$trans_blob .= $trans_bytes . "\x00";

			$cur_orig_off  += $orig_len + 1;
			$cur_trans_off += $trans_len + 1;
		}

		// Little-endian header: magic, revision (0), count, orig_offset, trans_offset, hash_size (0), hash_offset.
		$header = pack(
			'VVVVVVV',
			0x950412de,
			0,
			$count,
			$orig_table_off,
			$trans_table_off,
			0,
			$strings_start
		);

		return $header . $orig_table . $trans_table . $orig_blob . $trans_blob;
	}

	/**
	 * Safely write a compiled .mo binary strictly inside the plugin's managed languages directory.
	 *
	 * @param string $plugin_slug Plugin slug for isolated languages subfolder.
	 * @param string $filename    Sanitized filename like "woocommerce-id_ID.mo".
	 * @param string $binary      Compiled .mo binary bytes.
	 * @return bool True on success.
	 */
	public function write_safely( string $plugin_slug, string $filename, string $binary ): bool {
		$safe_slug = sanitize_key( $plugin_slug );
		$safe_name = sanitize_file_name( $filename );
		if ( '' === $safe_slug || ! str_ends_with( $safe_name, '.mo' ) ) {
			return false;
		}

		$base_dir = trailingslashit( WP_CONTENT_DIR ) . 'languages/' . $safe_slug;
		if ( ! wp_mkdir_p( $base_dir ) ) {
			return false;
		}

		$real_base = realpath( $base_dir );
		if ( false === $real_base ) {
			return false;
		}

		$target_path = $real_base . DIRECTORY_SEPARATOR . $safe_name;

		// Ensure path stays strictly inside $real_base (anti path-traversal).
		if ( dirname( $target_path ) !== $real_base ) {
			return false;
		}

		// Atomic write via temporary file in the same directory.
		$tmp_path = $target_path . '.tmp.' . wp_generate_password( 8, false, false );
		$written  = file_put_contents( $tmp_path, $binary, LOCK_EX );
		if ( false === $written ) {
			return false;
		}

		return rename( $tmp_path, $target_path );
	}

	/**
	 * Compile entries into WordPress 6.5+ Performant Translations (.l10n.php) format.
	 *
	 * On WordPress 6.5+, core prefers .l10n.php over .mo when both exist. Generate BOTH
	 * .mo and .l10n.php and hook `load_translation_file` (WP 6.5+) + `load_textdomain_mofile`
	 * so overrides work seamlessly on WordPress 6.4 through 6.8+.
	 *
	 * @param array<int, array<string, mixed>> $entries Translation entries.
	 * @param array<string, string>            $headers Metadata headers.
	 * @return string Valid PHP file content returning WP translation array.
	 */
	public function compile_l10n_php( array $entries, array $headers = array() ): string {
		$messages = array();

		foreach ( $entries as $entry ) {
			$original = (string) ( $entry['original'] ?? '' );
			if ( '' === $original ) {
				continue;
			}

			$context = isset( $entry['context'] ) && '' !== (string) $entry['context']
				? (string) $entry['context']
				: null;
			$plural  = isset( $entry['plural'] ) && '' !== (string) $entry['plural']
				? (string) $entry['plural']
				: null;

			$key = $original;
			if ( null !== $context ) {
				$key = $context . "\x04" . $key;
			}

			if ( null !== $plural && ! empty( $entry['translations'] ) && is_array( $entry['translations'] ) ) {
				$clean = array_map(
					static fn( $item ): string => (string) ( $item ?? '' ),
					$entry['translations']
				);
				$value = implode( "\x00", $clean );
			} else {
				$value = (string) ( $entry['translation'] ?? '' );
			}

			if ( '' === trim( str_replace( "\x00", '', $value ) ) ) {
				continue;
			}

			$messages[ $key ] = $value;
		}

		$export = array(
			'x-generator' => 'WordPress AI Translator',
			'language'    => (string) ( $headers['Language'] ?? '' ),
			'messages'    => $messages,
		);

		return "<?php\nif ( ! defined( 'ABSPATH' ) ) { exit; }\nreturn " . var_export( $export, true ) . ";\n"; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
	}
}
