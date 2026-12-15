<?php
/**
 * Unit tests for Live Visual Page Translator server-side HTML rewriting and per-page scoping.
 */

declare(strict_types=1);

use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\OutputFilter;

final class LiveEditorTest {

	public function test_visual_strings_translate_full_rendered_page_head_header_body_alt_placeholder_footer_safely(): void {
		$html = '<!DOCTYPE html><html lang="ko"><head>'
			. '<title>Original &#8211; Page &amp; Title</title>'
			. '<meta name="description" content="Original Meta Desc" />'
			. '<meta property="og:title" content="Original OG Title" />'
			. '<meta property="twitter:title" content="Original Twitter Title" />'
			. '</head><body>'
			. '<header><a href="/home">Home Menu</a></header>'
			. '<main>'
			. '<h1>Hero Heading</h1>'
			. '<img src="a.jpg" alt="Product Banner Alt" title="Banner Tooltip" />'
			. '<img src="https://example.com/banner-id.png" srcset="https://example.com/banner-id-300x100.png 300w" sizes="100vw" data-src="https://example.com/banner-id.png" alt="Promo ID" />'
			. '<a href="https://example.com/promo-id">Klik Promo</a>'
			. '<input type="search" placeholder="Search products..." />'
			. '<input type="submit" value="Subscribe Now" />'
			. '<script>var x = "Hero Heading";</script>'
			. '<style>.a{content:"Hero Heading";}</style>'
			. '<code>Hero Heading</code>'
			. '<nav class="mlbs-switcher"><a href="/en/">Hero Heading</a></nav>'
			. '</main>'
			. '<footer><p>All rights reserved</p></footer>'
			. '</body></html>';

		$map = array(
			'Original – Page & Title' => '원본 – 페이지 & 제목',
			'Original Meta Desc'      => '원본 메타 설명',
			'Original OG Title'       => '원본 OG 제목',
			'Original Twitter Title'  => '원본 트위터 제목',
			'Home Menu'               => '홈 메뉴',
			'Hero Heading'        => '히어로 제목',
			'Product Banner Alt'  => '제품 배너 대체 텍스트',
			'Banner Tooltip'      => '배너 툴팁',
			'https://example.com/banner-id.png' => 'https://example.com/banner-en.png',
			'Promo ID'            => 'Promo EN',
			'https://example.com/promo-id' => 'https://example.com/promo-en',
			'Klik Promo'          => 'Click Promo',
			'Search products...'  => '상품 검색...',
			'Subscribe Now'       => '지금 구독',
			'All rights reserved' => '모든 권리 보유',
		);

		$out = OutputFilter::apply_visual_strings_to_html( $html, $map );

		$this->assertTrue( str_contains( $out, '<title>원본 – 페이지 &amp; 제목</title>' ), 'Head <title> with HTML entities must be translated.' );
		$this->assertTrue( str_contains( $out, 'content="원본 메타 설명"' ), 'Meta description must be translated.' );
		$this->assertTrue( str_contains( $out, 'content="원본 OG 제목"' ), 'OG title must be translated.' );
		$this->assertTrue( str_contains( $out, 'content="원본 트위터 제목"' ), 'Twitter title (property=) must be translated.' );
		$this->assertTrue( str_contains( $out, '>홈 메뉴</a>' ), 'Header navigation text must be translated.' );
		$this->assertTrue( str_contains( $out, '<h1>히어로 제목</h1>' ), 'Main heading must be translated.' );
		$this->assertTrue( str_contains( $out, 'alt="제품 배너 대체 텍스트"' ), 'Image alt attribute must be translated.' );
		$this->assertTrue( str_contains( $out, 'title="배너 툴팁"' ), 'Image title attribute must be translated.' );
		$this->assertTrue( str_contains( $out, 'src="https://example.com/banner-en.png"' ), 'Localized image src must be replaced.' );
		$this->assertTrue( str_contains( $out, 'data-src="https://example.com/banner-en.png"' ), 'Localized image data-src must be replaced.' );
		$this->assertTrue( ! str_contains( $out, 'banner-id-300x100.png' ), 'Original image srcset must be stripped when image is localized.' );
		$this->assertTrue( str_contains( $out, 'alt="Promo EN"' ), 'Localized image alt must also translate.' );
		$this->assertTrue( str_contains( $out, 'href="https://example.com/promo-en">Click Promo</a>' ), 'Localized link href and text must both update.' );

		// Verify newly added source wp:image blocks are preserved inside existing translated post_content without losing Korean text.
		$src_with_img = "<!-- wp:heading --><h2>What is Lorem Ipsum?</h2><!-- /wp:heading -->\n\n<!-- wp:image {\"id\":54} --><figure class=\"wp-block-image\"><img src=\"http://localhost/new-img.png\" alt=\"\"/></figure><!-- /wp:image -->\n\n<!-- wp:paragraph --><p><strong><a href=\"https://example.com/link\">Lorem Ipsum</a></strong> Body text</p><!-- /wp:paragraph -->";
		$stale_ko     = "<!-- wp:heading --><h2>로렘 입섬이란 무엇인가요?</h2><!-- /wp:heading -->\n\n<!-- wp:paragraph --><p><strong>로렘 입섬</strong> 본문 텍스트</p><!-- /wp:paragraph -->";
		$merged       = OutputFilter::preserve_new_source_media_and_links( $src_with_img, $stale_ko );
		$this->assertTrue( str_contains( $merged, '로렘 입섬이란 무엇인가요?' ), 'Existing Korean translation must be preserved.' );
		$this->assertTrue( str_contains( $merged, 'http://localhost/new-img.png' ), 'Newly added image must be injected into translated post_content.' );
		$this->assertTrue( str_contains( $merged, '<a href="https://example.com/link">로렘 입섬</a>' ), 'Newly added link inside <strong> must be synced into translated post_content.' );

		// Preview query params on <a> href must still match saved link overrides.
		$preview_link_html = '<a href="https://example.com/promo-id?mlbs_live_preview=1">Klik Promo</a>';
		$preview_link_out  = OutputFilter::apply_visual_strings_to_html(
			$preview_link_html,
			array(
				'https://example.com/promo-id' => 'https://example.com/promo-en',
				'Klik Promo'                   => 'Click Promo',
			)
		);
		$this->assertTrue( str_contains( $preview_link_out, 'href="https://example.com/promo-en">Click Promo</a>' ), 'Preview query params on href must still match saved link overrides.' );
		$this->assertTrue( str_contains( $out, 'placeholder="상품 검색..."' ), 'Input placeholder must be translated.' );
		$this->assertTrue( str_contains( $out, 'value="지금 구독"' ), 'Submit button value must be translated.' );
		$this->assertTrue( str_contains( $out, '<p>모든 권리 보유</p>' ), 'Footer text must be translated.' );

		// Strictly untouched technical / switcher regions
		$this->assertTrue( str_contains( $out, 'var x = "Hero Heading";' ), '<script> contents must never be altered.' );
		$this->assertTrue( str_contains( $out, 'content:"Hero Heading";' ), '<style> contents must never be altered.' );
		$this->assertTrue( str_contains( $out, '<code>Hero Heading</code>' ), '<code> contents must never be altered.' );
		$this->assertTrue( str_contains( $out, '<nav class="mlbs-switcher"><a href="/en/">Hero Heading</a></nav>' ), 'Switcher markup must never be altered.' );
	}

	public function test_build_page_key_isolates_pages_and_is_language_agnostic(): void {
		$p1_en = TranslationRepo::build_page_key( '/hello-world/', 1, 0 );
		$p1_ko = TranslationRepo::build_page_key( '/안녕하세요-세상아/', 1, 0 );
		$p2    = TranslationRepo::build_page_key( '/sample-page/', 2, 0 );
		$t4    = TranslationRepo::build_page_key( '/category/news/', 0, 4 );
		$home  = TranslationRepo::build_page_key( '/', 0, 0 );
		$shop  = TranslationRepo::build_page_key( '/shop/', 0, 0 );

		$this->assertSame( 'p1', $p1_en, 'Singular post key uses post ID.' );
		$this->assertSame( $p1_en, $p1_ko, 'Same post across languages shares the same page key.' );
		$this->assertTrue( $p1_en !== $p2, 'Different posts have strictly isolated page keys.' );
		$this->assertSame( 't4', $t4, 'Taxonomy archive key uses term ID.' );
		$this->assertTrue( $home !== $shop, 'Different non-singular URLs have isolated page keys.' );
	}

	public function test_live_preview_bridge_has_outer_add_item_and_elements_from_point_and_no_60_cap(): void {
		$bridge = (string) file_get_contents( ABSPATH . 'assets/live-editor/live-preview-bridge.js' );
		$this->assertTrue( str_contains( $bridge, 'document.elementsFromPoint' ), 'Bridge must pierce Elementor overlays via elementsFromPoint.' );
		$this->assertTrue( str_contains( $bridge, 'scanRootContainer' ), 'Bridge must recursively scan body and open shadow roots.' );
		$this->assertTrue(
			1 === preg_match( '/\n\tfunction addItem\(/', $bridge ),
			'addItem() must be declared in the outer IIFE scope so registerDynamicItem() never throws ReferenceError.'
		);

		$editor_js = (string) file_get_contents( ABSPATH . 'assets/live-editor/live-editor.js' );
		$this->assertTrue( str_contains( $editor_js, 'domByText' ), 'Structured items must link to rendered domId for preview scroll/patch.' );
		$this->assertTrue( ! str_contains( $editor_js, 'auto-translate-page' ), 'Free Live Editor JS must not contain Pro auto-translate implementation.' );
		$this->assertTrue( ! str_contains( $editor_js, 'hasProAddon' ), 'Free Live Editor JS must not contain hasProAddon gating flags.' );

		$pro_editor_js = (string) file_get_contents( dirname( ABSPATH ) . '/multibasa-pro/assets/live-editor/live-editor-pro.js' );
		$this->assertTrue( str_contains( $pro_editor_js, 'visualChunks' ), 'Pro Live Editor Auto Translate must chunk large Elementor pages safely.' );
		$this->assertTrue( str_contains( $pro_editor_js, 'localeSteps' ), 'Pro Live Editor Auto Translate must isolate heavy scopes before chunked visual batches.' );
		$this->assertTrue( str_contains( $pro_editor_js, 'stripHtmlText' ), 'Pro Live Editor Auto Translate must strip HTML error tags before rendering notice.' );
		$this->assertTrue( str_contains( $pro_editor_js, 'lockedScopes.overwrite' ), 'Pro Auto Translate visual filter must honor locked overwrite_manual snapshot toggle.' );

		$pro_rest = (string) file_get_contents( dirname( ABSPATH ) . '/multibasa-pro/src/Admin/ProRestController.php' );
		$this->assertTrue( str_contains( $pro_rest, 'count( $to_translate ) >= 400' ), 'Pro REST auto-translate-page must not truncate at 60 strings.' );
		$this->assertTrue( str_contains( $pro_rest, 'use MultiBasa\\Database\\TranslationRepo;' ), 'ProRestController must import TranslationRepo for auto_translate_live_page().' );
		$this->assertTrue( str_contains( $pro_rest, 'use MultiBasa\\Core\\Settings;' ), 'ProRestController must import Settings for analytics endpoints.' );
		$this->assertTrue( str_contains( $pro_rest, 'catch ( \\Throwable $e )' ), 'ProRestController auto_translate_live_page() must catch unexpected Throwables cleanly as JSON.' );
		$this->assertTrue( str_contains( $pro_rest, 'set_post_hook_suppression( true, true )' ), 'ProRestController must suppress duplicate SEO/Slug post-save hook passes.' );

		// HTML5 wptexturize entities (&rsquo;, &ndash;) must match plain UTF-8 visual strings
		$tex_html = '<p>Toko&rsquo;s Best &ndash; Coffee</p>';
		$tex_out  = OutputFilter::apply_visual_strings_to_html( $tex_html, array( "Toko\u{2019}s Best \u{2013} Coffee" => 'Kopi Terbaik Toko' ) );
		$this->assertTrue( str_contains( $tex_out, '<p>Kopi Terbaik Toko</p>' ), 'HTML5 wptexturize entities must be translated cleanly.' );

		// Merged inline HTML block (Translation Block) & CSS background-image localization
		$block_html = '<section style="background-image: url(\'https://example.com/hero-en.jpg\');"><p><strong><a href="https://example.com/lorem">Lorem Ipsum</a></strong> is dummy text.</p></section>';
		$block_out  = OutputFilter::apply_visual_strings_to_html(
			$block_html,
			array(
				'https://example.com/hero-en.jpg'                                    => 'https://example.com/hero-ko.jpg',
				'<strong><a href="https://example.com/lorem">Lorem Ipsum</a></strong> is dummy text.' => '<a href="https://example.com/lorem">로렘 입섬</a>은 더미 텍스트입니다.',
			)
		);
		$this->assertTrue( str_contains( $block_out, 'hero-ko.jpg' ), 'CSS inline background-image URL must be localized.' );
		$this->assertTrue( str_contains( $block_out, '<p><a href="https://example.com/lorem">로렘 입섬</a>은 더미 텍스트입니다.</p>' ), 'Merged inline HTML block must be replaced as a single unit.' );

		// Third-party form attributes: <optgroup label="..."> & data-placeholder="..."
		$form_html = '<select data-placeholder="Select country..."><optgroup label="Asia"><option>Indonesia</option></optgroup></select>';
		$form_out  = OutputFilter::apply_visual_strings_to_html(
			$form_html,
			array(
				'Select country...' => 'Pilih negara...',
				'Asia'              => 'Benua Asia',
				'Indonesia'         => 'Republik Indonesia',
			)
		);
		$this->assertTrue( str_contains( $form_out, 'data-placeholder="Pilih negara..."' ), 'data-placeholder attribute must be translated.' );
		$this->assertTrue( str_contains( $form_out, '<optgroup label="Benua Asia">' ), 'optgroup label attribute must be translated.' );
		$this->assertTrue( str_contains( $form_out, '<option>Republik Indonesia</option>' ), 'option text must be translated.' );

		// Excluded CSS selectors (.notranslate, [data-no-translation], custom .sku-code) stay untouched losslessly
		$excl_html = '<main><p>Selamat Datang</p><div class="notranslate"><span>Selamat Datang</span></div><div data-no-translation>Selamat Datang</div><span class="sku-code">Selamat Datang</span></main>';
		$excl_out  = OutputFilter::apply_visual_strings_to_html(
			$excl_html,
			array( 'Selamat Datang' => 'Welcome' ),
			array( '.sku-code' )
		);
		$this->assertTrue( str_contains( $excl_out, '<p>Welcome</p>' ), 'Normal text outside excluded elements must translate.' );
		$this->assertTrue( str_contains( $excl_out, '<div class="notranslate"><span>Selamat Datang</span></div>' ), 'Nested .notranslate block must stay verbatim.' );
		$this->assertTrue( str_contains( $excl_out, '<div data-no-translation>Selamat Datang</div>' ), '[data-no-translation] element must stay verbatim.' );
		$this->assertTrue( str_contains( $excl_out, '<span class="sku-code">Selamat Datang</span>' ), 'Custom excluded selector .sku-code must stay verbatim.' );

		// NBSP & zero-width whitespace normalization parity with Live Editor JS
		$nbsp_html = "<p>\u{00A0}Nama\u{200B}</p>";
		$nbsp_out  = OutputFilter::apply_visual_strings_to_html( $nbsp_html, array( 'Nama' => 'Full Name' ) );
		$this->assertTrue( str_contains( $nbsp_out, 'Full Name' ), 'OutputFilter must trim NBSP and zero-width chars identically to Live Editor JS.' );

		// Numeric-string visual keys ("2", "3") must not throw PHP 8 TypeError on str_contains(int)
		$num_html = '<div><span>2</span><p>Nama Baru</p></div>';
		$num_out  = OutputFilter::apply_visual_strings_to_html(
			$num_html,
			array(
				'2'         => '2',
				'Nama Baru' => 'New Full Name',
			)
		);
		$this->assertTrue( str_contains( $num_out, '<p>New Full Name</p>' ), 'Numeric visual string keys must never abort OutputFilter page translations.' );

		// Textarea form attributes (placeholder/aria-label/title) must translate while textarea body text stays verbatim
		$ta_html = '<form><textarea placeholder="Tulis pesan Anda" aria-label="Kolom Pesan">Isi default tetap < Nama Baru</textarea><input type="submit" value="Kirim Formulir"></form>';
		$ta_out  = OutputFilter::apply_visual_strings_to_html(
			$ta_html,
			array(
				'Tulis pesan Anda'    => 'Write your message',
				'Kolom Pesan'         => 'Message Field',
				'Isi default tetap'   => 'SHOULD_NOT_TRANSLATE',
				'Kirim Formulir'      => 'Submit Form',
			)
		);
		$this->assertTrue( str_contains( $ta_out, 'placeholder="Write your message"' ), 'Textarea placeholder attribute must be translated.' );
		$this->assertTrue( str_contains( $ta_out, 'aria-label="Message Field"' ), 'Textarea aria-label attribute must be translated.' );
		$this->assertTrue( str_contains( $ta_out, '>Isi default tetap < Nama Baru</textarea>' ), 'Textarea inner default value must remain untouched.' );
		$this->assertTrue( str_contains( $ta_out, 'value="Submit Form"' ), 'Submit button value attribute must be translated.' );

		// Embedded syntax-highlighted code blocks, inline SVGs, and nested switcher divs stay untouched
		$embed_html = '<div><p>Nama Baru</p><pre><code><span class="tok">Nama Baru</span></code></pre><svg><g><text>Nama Baru</text></g></svg><div class="mlbs-switcher"><div class="inner"><span>Nama Baru</span></div></div></div>';
		$embed_out  = OutputFilter::apply_visual_strings_to_html( $embed_html, array( 'Nama Baru' => 'New Full Name' ) );
		$this->assertTrue( str_contains( $embed_out, '<p>New Full Name</p>' ), 'Normal paragraph outside embeds must translate.' );
		$this->assertTrue( str_contains( $embed_out, '<pre><code><span class="tok">Nama Baru</span></code></pre>' ), 'Syntax-highlighted pre/code embed must remain verbatim.' );
		$this->assertTrue( str_contains( $embed_out, '<svg><g><text>Nama Baru</text></g></svg>' ), 'Inline SVG text must remain verbatim.' );
		$this->assertTrue( str_contains( $embed_out, '<div class="mlbs-switcher"><div class="inner"><span>Nama Baru</span></div></div>' ), 'Nested divs inside .mlbs-switcher must remain verbatim.' );

		// Lazy image data-orig-src / data-litespeed-src must localize alongside src
		$lazy_out = OutputFilter::apply_visual_strings_to_html(
			'<img data-orig-src="https://example.com/id-hero.png" data-litespeed-src="https://example.com/id-hero.png" src="https://example.com/placeholder.png">',
			array( 'https://example.com/id-hero.png' => 'https://example.com/en-hero.png' )
		);
		$this->assertTrue( str_contains( $lazy_out, 'data-orig-src="https://example.com/en-hero.png"' ), 'data-orig-src attribute must localize.' );
		$this->assertTrue( str_contains( $lazy_out, 'data-litespeed-src="https://example.com/en-hero.png"' ), 'data-litespeed-src attribute must localize.' );

		// Live Editor selector accuracy & source-resolution safeguards
		$this->assertTrue( str_contains( $bridge, 'itemsByEl' ), 'Bridge must track all entries per DOM element in itemsByEl instead of dropping siblings.' );
		$this->assertTrue( str_contains( $bridge, 'IGNORED_ANCESTOR_SEL' ), 'Bridge must skip nested children inside code/pre/svg/template containers.' );
		$this->assertTrue( str_contains( $bridge, 'pickEntryForSelect' ), 'Bridge must resolve native <select> clicks to active <option>.' );
		$this->assertTrue( str_contains( $bridge, 'normalizePointerTarget' ), 'Bridge must normalize SVG icon clicks up to enclosing button/link.' );
		$this->assertTrue( str_contains( $bridge, 'resolveVisualRectElement' ), 'Bridge must anchor <option> selection highlight on its enclosing <select>.' );
		$this->assertTrue( str_contains( $bridge, 'textNodeContainsPoint' ), 'Bridge must verify caretRangeFromPoint coordinates fall inside the textNode rects.' );
		$this->assertTrue( str_contains( $bridge, 'isElementVisibleForPointer' ), 'Bridge pointer hit-testing must exclude hidden or zero-rect elements.' );
		$this->assertTrue( str_contains( $bridge, 'origSourceByNode' ), 'Bridge must preserve original source strings across live preview patches and rescans.' );
		$this->assertTrue( str_contains( $bridge, 'registerDynamicItem(target, e)' ), 'Dynamic fallback must resolve descendants near the pointer coordinates.' );
		$this->assertTrue( ! str_contains( $bridge, 'bestDist <= 180' ), 'Bridge must never jump up to 180px to an unrelated sibling widget.' );

		$dyn_dom_js = (string) file_get_contents( ABSPATH . 'assets/frontend/dynamic-dom.js' );
		$this->assertTrue( str_contains( $dyn_dom_js, 'p.tagName === \'TEXTAREA\'' ) && str_contains( $dyn_dom_js, 'OPTGROUP' ), 'Dynamic DOM script must protect textarea values while translating dynamic textarea attrs and optgroups.' );

		$this->assertTrue( str_contains( $editor_js, 'extractDefaultSnapshotData' ), 'Live Editor must use deterministic structural domPath snapshot anchoring.' );
		$this->assertTrue( str_contains( $editor_js, 'revHijackedByOtherObj' ), 'Live Editor must prevent unrelated posts from hijacking identical-to-default strings.' );
		$this->assertTrue( str_contains( $editor_js, 'domResolvedById' ), 'Live Editor must retain per-domId metadata across duplicate element clicks.' );
		$this->assertTrue( str_contains( $editor_js, 'stripHtmlErrorText' ), 'Live Editor fetch handlers must strip raw HTML error payloads cleanly.' );
		$this->assertTrue( ! str_contains( $editor_js, 'defBucket[bIdx]' ), 'Live Editor must not use drifting flat defBucket[bIdx] positional replacement.' );

		$rest_php = (string) file_get_contents( ABSPATH . 'src/Admin/RestController.php' );
		$this->assertTrue( str_contains( $rest_php, 'ORDER BY (object_id = %d) DESC, is_manual DESC, id DESC LIMIT 1500' ), 'Live Editor context reverse_map query must prioritize active page rows.' );
	}

	private function assertTrue( bool $cond, string $msg ): void {
		if ( ! $cond ) {
			throw new \RuntimeException( $msg );
		}
	}

	private function assertSame( mixed $expected, mixed $actual, string $msg ): void {
		if ( $expected !== $actual ) {
			throw new \RuntimeException( $msg . ' (expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . ')' );
		}
	}
}
