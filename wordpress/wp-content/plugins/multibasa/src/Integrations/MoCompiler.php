<?php
/**
 * Pure-PHP GNU Gettext (.mo) and Jed (.json) Compiler.
 *
 * Security: All language artifacts are confined strictly through
 * MultiBasa\Core\LanguageStorage inside `wp_upload_dir()['basedir'] . '/multibasa/languages/'`
 * with fail-closed server deny guards and zero executable PHP generation.
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Integrations;

use MultiBasa\Core\LanguageStorage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MoCompiler {

	private LanguageStorage $storage;

	public function __construct( ?LanguageStorage $storage = null ) {
		$this->storage = $storage ?? new LanguageStorage();
	}

	public function storage(): LanguageStorage {
		return $this->storage;
	}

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
	 * Safely write a compiled file (.po, .mo, or .json) via LanguageStorage.
	 *
	 * @param string  $filename      File name like 'woocommerce-id_ID.mo'.
	 * @param string  $contents      Raw file contents.
	 * @param ?string $base_override Optional base directory override (unit tests only via MLBS_TESTING).
	 * @return bool True on success.
	 */
	public function write_override_file( string $filename, string $contents, ?string $base_override = null ): bool {
		return $this->storage->write_override_file( $filename, $contents, $base_override );
	}

	/**
	 * Atomically write multiple compiled files (.po, .mo, .json) through LanguageStorage.
	 *
	 * @param array<string, string> $file_map      Map of filename => contents.
	 * @param ?string               $base_override Optional base directory override (MLBS_TESTING only).
	 * @return array{ok: bool, files: array<int, string>, error: string, status: array<string, mixed>|null}
	 */
	public function write_bundle_atomically( array $file_map, ?string $base_override = null ): array {
		return $this->storage->write_catalog_bundle_atomically( $file_map, $base_override );
	}

	/**
	 * Resolve the canonical writable and verified-protected language output directory.
	 */
	public function resolve_override_base_dir( bool $force_http_probe = false ): string {
		return $this->storage->resolve_override_base_dir( $force_http_probe );
	}

	/**
	 * Resolve the canonical read directory cleanly using the same shared storage boundary.
	 */
	public function resolve_read_base_dir(): string {
		return $this->storage->resolve_read_base_dir();
	}

	/**
	 * Return a safe path to a compiled override file, or an empty string.
	 */
	public function resolve_override_file( string $filename, ?string $base_override = null ): string {
		return $this->storage->resolve_override_file( $filename, $base_override );
	}
}
