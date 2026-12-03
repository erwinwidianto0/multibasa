<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for JSON, CSV, and XLIFF 1.2 translation export/import.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Database\TranslationRepo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExportImportTest {

	/**
	 * Sample rows covering plain text, HTML, multiline, CSV quotes, Unicode, and formula injection.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function sample_rows(): array {
		return array(
			array(
				'object_type'     => 'post',
				'object_id'       => 42,
				'field_key'       => 'post_title',
				'source_locale'   => 'id_ID',
				'target_locale'   => 'en_US',
				'source_text'     => 'Halo "Dunia", Apa Kabar?',
				'translated_text' => 'Hello "World", How Are You?',
				'is_manual'       => 1,
				'provider'        => 'manual',
			),
			array(
				'object_type'     => 'post',
				'object_id'       => 42,
				'field_key'       => 'post_content',
				'source_locale'   => 'id_ID',
				'target_locale'   => 'en_US',
				'source_text'     => "<p>Baris 1</p>\n<p>Baris 2 ]]> selesai</p>",
				'translated_text' => "<p>Line 1</p>\n<p>Line 2 ]]> done</p>",
				'is_manual'       => 0,
				'provider'        => 'gemini',
			),
			array(
				'object_type'     => 'visual_string',
				'object_id'       => 0,
				'field_key'       => 'global:abcdef1234',
				'source_locale'   => 'id_ID',
				'target_locale'   => 'ja',
				'source_text'     => '=SUM(A1:A5) Diskon',
				'translated_text' => 'ハロー・ワールド',
				'is_manual'       => 1,
				'provider'        => 'manual',
			),
		);
	}

	public function test_json_export_and_import_round_trip(): void {
		$rows   = $this->sample_rows();
		$bundle = TranslationRepo::serialize_export( $rows, 'json', 'id_ID', '' );

		if ( 'json' !== $bundle['format'] || 3 !== $bundle['count'] || ! str_ends_with( $bundle['filename'], '.json' ) ) {
			throw new \RuntimeException( 'JSON export metadata mismatch.' );
		}

		$parsed = TranslationRepo::parse_import_payload( $bundle['content'], 'auto' );
		if ( empty( $parsed['ok'] ) || 'json' !== $parsed['format'] || 3 !== count( $parsed['entries'] ) ) {
			throw new \RuntimeException( 'JSON import parsing failed: ' . json_encode( $parsed ) );
		}
		if ( 'Hello "World", How Are You?' !== $parsed['entries'][0]['translated_text'] ) {
			throw new \RuntimeException( 'JSON round-trip title mismatch.' );
		}
		if ( 'ハロー・ワールド' !== $parsed['entries'][2]['translated_text'] ) {
			throw new \RuntimeException( 'JSON round-trip UTF-8 Japanese text mismatch.' );
		}
	}

	public function test_csv_export_formula_guard_and_multiline_import_round_trip(): void {
		$rows   = $this->sample_rows();
		$bundle = TranslationRepo::serialize_export( $rows, 'csv', 'id_ID', '' );

		if ( 'csv' !== $bundle['format'] || 3 !== $bundle['count'] ) {
			throw new \RuntimeException( 'CSV export metadata mismatch.' );
		}
		// Must include UTF-8 BOM and neutralize leading '=' formula injection.
		if ( ! str_starts_with( $bundle['content'], "\xEF\xBB\xBF" ) ) {
			throw new \RuntimeException( 'CSV export must start with UTF-8 BOM.' );
		}
		if ( ! str_contains( $bundle['content'], "'=SUM(A1:A5)" ) ) {
			throw new \RuntimeException( 'CSV export must neutralize leading formula characters with single quote.' );
		}

		$parsed = TranslationRepo::parse_import_payload( $bundle['content'], 'auto' );
		if ( empty( $parsed['ok'] ) || 'csv' !== $parsed['format'] || 3 !== count( $parsed['entries'] ) ) {
			throw new \RuntimeException( 'CSV import parsing failed: ' . json_encode( $parsed ) );
		}
		if ( 'Hello "World", How Are You?' !== $parsed['entries'][0]['translated_text'] ) {
			throw new \RuntimeException( 'CSV escaped quotes round-trip failed: ' . $parsed['entries'][0]['translated_text'] );
		}
		if ( "<p>Line 1</p>\n<p>Line 2 ]]> done</p>" !== $parsed['entries'][1]['translated_text'] ) {
			throw new \RuntimeException( 'CSV multiline round-trip failed: ' . $parsed['entries'][1]['translated_text'] );
		}
	}

	public function test_xliff_12_export_and_import_round_trip_with_cdata_edge_case(): void {
		$rows   = array_slice( $this->sample_rows(), 0, 2 );
		$bundle = TranslationRepo::serialize_export( $rows, 'xliff', 'id_ID', 'en_US' );

		if ( 'xliff' !== $bundle['format'] || 2 !== $bundle['count'] || ! str_ends_with( $bundle['filename'], '.xliff' ) ) {
			throw new \RuntimeException( 'XLIFF export metadata mismatch.' );
		}
		if ( ! str_contains( $bundle['content'], 'version="1.2"' ) || ! str_contains( $bundle['content'], 'target-language="en-US"' ) ) {
			throw new \RuntimeException( 'XLIFF 1.2 header attributes missing.' );
		}

		$parsed = TranslationRepo::parse_import_payload( $bundle['content'], 'auto', 'en_US' );
		if ( empty( $parsed['ok'] ) || 'xliff' !== $parsed['format'] || 2 !== count( $parsed['entries'] ) ) {
			throw new \RuntimeException( 'XLIFF import parsing failed: ' . json_encode( $parsed ) );
		}
		if ( "<p>Line 1</p>\n<p>Line 2 ]]> done</p>" !== $parsed['entries'][1]['translated_text'] ) {
			throw new \RuntimeException( 'XLIFF CDATA ]]> round-trip failed: ' . $parsed['entries'][1]['translated_text'] );
		}
		if ( 42 !== (int) $parsed['entries'][0]['object_id'] || 'post_title' !== $parsed['entries'][0]['field_key'] ) {
			throw new \RuntimeException( 'XLIFF trans-unit id metadata mismatch.' );
		}
	}

	public function test_import_rejects_malformed_and_xxe_payloads(): void {
		$bad_json = TranslationRepo::parse_import_payload( '{broken json', 'json' );
		if ( ! empty( $bad_json['ok'] ) ) {
			throw new \RuntimeException( 'Malformed JSON must return ok=false.' );
		}

		$xxe = '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><xliff version="1.2"><file target-language="en"><body><trans-unit id="post|1|post_title"><source>A</source><target>&xxe;</target></trans-unit></body></file></xliff>';
		$res = TranslationRepo::parse_import_payload( $xxe, 'xliff', 'en_US' );
		if ( ! empty( $res['ok'] ) ) {
			throw new \RuntimeException( 'XXE DOCTYPE/ENTITY payload must be rejected outright.' );
		}
	}
}
