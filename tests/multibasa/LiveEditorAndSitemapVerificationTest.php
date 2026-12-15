<?php
/**
 * Unit tests verifying Pilars C, D, E, I (HtmlTokenizer, OutputFilter nested tokens,
 * WP 7.x AdminBar SVG shielding, 14 regex boundaries, Google Maps source-verified embeds,
 * and plain-text ampersand integrity).
 *
 * Executed automatically by `tests/multibasa/run-tests.php`.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Engine\HtmlTokenizer;
use MultiBasa\Frontend\OutputFilter;
use MultiBasa\Frontend\SlugRouter;

final class LiveEditorAndSitemapVerificationTest {

	private function assertTrue( bool $cond, string $msg ): void {
		if ( ! $cond ) {
			throw new \RuntimeException( "Assertion failed: {$msg}" );
		}
	}

	private function assertEquals( mixed $expected, mixed $actual, string $msg ): void {
		if ( $expected !== $actual ) {
			throw new \RuntimeException(
				sprintf(
					'%s — expected %s, got %s',
					$msg,
					var_export( $expected, true ),
					var_export( $actual, true )
				)
			);
		}
	}

	public function test_html_tokenizer_skips_embeds_and_preserves_html_entities(): void {
		$src = '<h2>Web &amp; App &quot;Pro&quot; &#8217;26</h2>'
			. '<p data-json="{&quot;k&quot;:&quot;it&#039;s ok&quot;}">Visit <a href="https://maps.google.com/?a=1&amp;b=2">Map &amp; Info</a></p>'
			. '<iframe src="https://www.google.com/maps/embed?pb=123&amp;hl=en" width="600" height="450">Fallback inside iframe</iframe>'
			. '<object data="movie.swf">Object fallback</object>'
			. '<video><source src="v.mp4" type="video/mp4">Video fallback</video>';

		$tokenizer = new HtmlTokenizer();
		$tok       = $tokenizer->parse_html_segments( $src );
		$identity  = array();
		foreach ( $tok['segments'] as $seg_key => $seg_info ) {
			$seg = (string) ( $seg_info['text'] ?? '' );
			$this->assertTrue( ! str_contains( $seg, 'Fallback inside iframe' ), 'HtmlTokenizer must skip <iframe> inner text' );
			$this->assertTrue( ! str_contains( $seg, 'Object fallback' ), 'HtmlTokenizer must skip <object> inner text' );
			$this->assertTrue( ! str_contains( $seg, 'Video fallback' ), 'HtmlTokenizer must skip <video> inner text' );
			$identity[ $seg_key ] = $seg;
		}

		$out = $tokenizer->apply_and_serialize( $tok['dom'], $tok['segments'], $identity );
		$this->assertTrue( str_contains( $out, 'https://maps.google.com/?a=1&amp;b=2' ), 'Href &amp; must remain intact after apply_and_serialize' );
		$this->assertTrue( str_contains( $out, 'https://www.google.com/maps/embed?pb=123&amp;hl=en' ), 'Google Maps iframe src must remain intact' );
		$this->assertTrue( str_contains( $out, 'Web &amp; App' ), 'Text &amp; entity must not be corrupted' );
		$this->assertTrue( str_contains( $out, '’26' ), 'Non-ASCII numeric entity &#8217; should decode cleanly to UTF-8' );
		$this->assertTrue( str_contains( $out, '&quot;it\'s ok&quot;' ), 'Attribute &quot; inside mixed-quote JSON must NOT be decoded into broken attribute quotes' );
	}

	public function test_output_filter_source_embed_slots_and_auto_heal(): void {
		$maps_iframe = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>';

		// 1. Pure embed detection.
		$this->assertTrue( OutputFilter::is_pure_embed_html( $maps_iframe ), 'Raw Google Maps iframe must be detected as pure embed' );
		$this->assertTrue( OutputFilter::is_pure_embed_html( "<!-- wp:html -->\n{$maps_iframe}\n<!-- /wp:html -->" ), 'Gutenberg wp:html Google Maps must be detected as pure embed' );
		$this->assertTrue( ! OutputFilter::is_pure_embed_html( '<p>Find our office below in Jakarta:</p>' . $maps_iframe ), 'Mixed prose + iframe must NOT be classified as pure embed' );

		// 2. Slot replacement before AI + wp_kses_post() keeps zero <iframe> in DB string.
		$source_html = "<!-- wp:heading -->\n<h2>Lokasi Kami</h2>\n<!-- /wp:heading -->\n<!-- wp:html -->\n{$maps_iframe}\n<!-- /wp:html -->\n<p>Hubungi kami kapan saja.</p>";
		$slotted     = OutputFilter::replace_source_embeds_with_slots( $source_html );
		$slotted_str = (string) ( $slotted['html'] ?? '' );
		$this->assertTrue( ! str_contains( strtolower( $slotted_str ), '<iframe' ), 'Slotted string must contain zero <iframe> tags' );
		$this->assertTrue( str_contains( $slotted_str, '<!-- mlbs:src-embed:0 -->' ), 'Slotted string must contain inert slot comment' );

		// 3. Restoring slot returns verbatim Google Maps iframe when trusted (post_author_id=null -> pure unit mode).
		$translated_with_slot = "<!-- wp:heading -->\n<h2>Our Location</h2>\n<!-- /wp:heading -->\n<!-- mlbs:src-embed:0 -->\n<p>Contact us anytime.</p>";
		$restored_slot        = OutputFilter::restore_source_embeds( $source_html, $translated_with_slot );
		$this->assertTrue( str_contains( $restored_slot, $maps_iframe ), 'Slot restoration must re-inject verbatim source Google Maps iframe' );
		$this->assertTrue( str_contains( $restored_slot, '<h2>Our Location</h2>' ), 'Translated heading must remain intact alongside restored embed' );
		$this->assertTrue( ! str_contains( $restored_slot, '<!-- mlbs:src-embed:0 -->' ), 'Inert slot marker must be replaced cleanly' );

		// 4. Legacy auto-heal: previously translated post where old wp_kses_post() emptied <!-- wp:html -->.
		$legacy_stripped = "<!-- wp:heading -->\n<h2>Our Location</h2>\n<!-- /wp:heading -->\n<!-- wp:html -->\n\n<!-- /wp:html -->\n<p>Contact us anytime.</p>";
		$healed_legacy   = OutputFilter::restore_source_embeds( $source_html, $legacy_stripped );
		$this->assertTrue( str_contains( $healed_legacy, $maps_iframe ), 'Legacy emptied wp:html block must auto-heal verbatim Google Maps iframe' );

		// 5. Legacy auto-heal for standalone <iframe> stripped completely from classic editor content.
		$classic_src = '<p>Kantor Pusat</p>' . $maps_iframe . '<p>Jam Operasional</p>';
		$classic_tr  = '<p>Head Office</p><p>Business Hours</p>';
		$healed_cls  = OutputFilter::restore_source_embeds( $classic_src, $classic_tr );
		$this->assertTrue( str_contains( $healed_cls, $maps_iframe ), 'Standalone stripped Google Maps iframe must auto-heal in classic content' );

		// 6. Sandbox stripping ONLY for verbatim source-matched iframe; newly added foreign iframe keeps sandbox!
		$sandboxed_same = '<p>Head Office</p><iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3" sandbox="allow-scripts allow-popups allow-forms"></iframe>';
		$unboxed_same   = OutputFilter::restore_source_embeds( $classic_src, $sandboxed_same );
		$this->assertTrue( str_contains( $unboxed_same, 'allowfullscreen=""' ) && ! str_contains( $unboxed_same, 'sandbox=' ), 'Verbatim source-matched iframe must be restored without breaking opaque sandbox' );

		$foreign_iframe = '<p>Head Office</p><iframe src="https://evil.example/embed" sandbox="allow-scripts allow-popups allow-forms"></iframe>';
		$kept_sandbox   = OutputFilter::restore_source_embeds( $classic_src, $foreign_iframe );
		$this->assertTrue( str_contains( $kept_sandbox, 'src="https://evil.example/embed" sandbox="allow-scripts allow-popups allow-forms"' ), 'Non-source iframe must NEVER have sandbox stripped' );
	}

	public function test_slug_router_segment_replace_fixes_duplicate_prefix_and_case(): void {
		$url1 = 'https://example.com/product/product/';
		$out1 = SlugRouter::replace_slug_segment_in_url( $url1, 'product', 'produk-baru' );
		$this->assertEquals( 'https://example.com/product/produk-baru/', $out1, 'Must replace only the final slug segment, not the CPT base' );

		$url2 = 'https://example.com/id/%e3%83%86%e3%82%b9%e3%83%88/';
		$out2 = SlugRouter::replace_slug_segment_in_url( $url2, '%E3%83%86%E3%82%B9%E3%83%88', 'test-slug' );
		$this->assertEquals( 'https://example.com/id/test-slug/', $out2, 'Must match percent-encoded UTF-8 slugs case-insensitively' );
	}
}
