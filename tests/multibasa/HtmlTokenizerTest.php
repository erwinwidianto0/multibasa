<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for MultiBasa\Engine\HtmlTokenizer.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Engine\HtmlTokenizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class HtmlTokenizerTest {

	public function test_shield_and_restore_preserves_shortcodes_urls_placeholders_and_glossary(): void {
		$tok   = new HtmlTokenizer();
		$input = 'Selamat datang %1$s di MultiBasa! Cek https://multibasa.com atau email halo@multibasa.com [gallery ids="1,2"] 100%% {{count}}';

		$shielded = $tok->shield_inline( $input, array( 'MultiBasa' ) );

		if ( str_contains( $shielded['text'], '[gallery' ) || str_contains( $shielded['text'], 'https://multibasa.com' ) ) {
			throw new \RuntimeException( 'Shortcode or URL was not shielded.' );
		}
		if ( str_contains( $shielded['text'], 'MultiBasa' ) || str_contains( $shielded['text'], '%1$s' ) ) {
			throw new \RuntimeException( 'Locked glossary term or printf placeholder was not shielded.' );
		}

		// Simulate AI translating only surrounding natural text.
		$translated = str_replace( 'Selamat datang', 'Welcome', $shielded['text'] );
		$restored   = $tok->restore_inline( $translated, $shielded['tokens'] );

		if ( ! $restored['intact'] || ! empty( $restored['missing'] ) ) {
			throw new \RuntimeException( 'Token integrity check failed unexpectedly.' );
		}
		if ( ! str_contains( $restored['text'], 'Welcome %1$s di MultiBasa!' ) || ! str_contains( $restored['text'], '[gallery ids="1,2"]' ) ) {
			throw new \RuntimeException( 'Restored string mismatch: ' . $restored['text'] );
		}
	}

	public function test_restore_detects_missing_placeholder_token(): void {
		$tok      = new HtmlTokenizer();
		$shielded = $tok->shield_inline( 'Total: %1$s item', array() );
		$broken   = 'Total: item'; // AI dropped [[PH_0]].
		$restored = $tok->restore_inline( $broken, $shielded['tokens'] );

		if ( $restored['intact'] || ! in_array( '[[PH_0]]', $restored['missing'], true ) ) {
			throw new \RuntimeException( 'Should have detected missing [[PH_0]] token.' );
		}
	}

	public function test_html_dom_preserves_gutenberg_utf8_emoji_attributes_and_skips_scripts(): void {
		$tok  = new HtmlTokenizer();
		$html = '<!-- wp:paragraph {"align":"center"} --><p>Kopi Arabika ☕ <img src="a.jpg" alt="Biji Kopi" /></p><script>const msg = "Jangan ubah";</script><code>npm run build</code><!-- /wp:paragraph -->';

		$parsed   = $tok->parse_html_segments( $html );
		$segments = $parsed['segments'];

		// Should collect "Kopi Arabika ☕" and alt="Biji Kopi", skipping <script> and <code>.
		$joined = implode( '|', array_column( $segments, 'text' ) );
		if ( str_contains( $joined, 'Jangan ubah' ) || str_contains( $joined, 'npm run build' ) ) {
			throw new \RuntimeException( 'Protected script/code content leaked into translatable segments.' );
		}

		$map = array();
		foreach ( $segments as $k => $seg ) {
			$map[ $k ] = str_replace( array( 'Kopi Arabika', 'Biji Kopi' ), array( 'Arabica Coffee', 'Coffee Beans' ), $seg['text'] );
		}

		$out = $tok->apply_and_serialize( $parsed['dom'], $segments, $map );
		if (
			! str_contains( $out, '<!-- wp:paragraph {"align":"center"} -->' ) ||
			! str_contains( $out, 'Arabica Coffee ☕' ) ||
			! str_contains( $out, 'alt="Coffee Beans"' ) ||
			! str_contains( $out, 'const msg = "Jangan ubah";' )
		) {
			throw new \RuntimeException( 'HTML serialization failed: ' . $out );
		}
	}

	public function test_chunk_items_respects_max_character_budget(): void {
		$tok    = new HtmlTokenizer();
		$items  = array(
			'a' => str_repeat( 'x', 1500 ),
			'b' => str_repeat( 'y', 1600 ),
			'c' => str_repeat( 'z', 400 ),
		);
		$chunks = $tok->chunk_items( $items, 2000, 40 );
		if ( 2 !== count( $chunks ) ) {
			throw new \RuntimeException( 'Expected 2 chunks, got ' . count( $chunks ) );
		}
	}

	public function test_html_dom_skips_notranslate_and_custom_excluded_selectors(): void {
		$tok  = new HtmlTokenizer();
		$html = '<p>Translate me</p><span class="notranslate">Keep Brand</span><div data-no-translation><p>Keep Raw</p></div><span class="sku-code">SKU-9988</span><div id="legal-box">Keep Legal</div>';
		$res  = $tok->parse_html_segments( $html, array( '.sku-code', '#legal-box' ) );

		$texts = array_map( static fn( array $s ): string => trim( $s['text'] ), array_values( $res['segments'] ) );
		if ( array( 'Translate me' ) !== $texts ) {
			throw new \RuntimeException( 'Excluded CSS selectors must be skipped cleanly, got: ' . json_encode( $texts ) );
		}
	}
}
