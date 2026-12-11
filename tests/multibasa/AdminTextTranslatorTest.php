<?php
/**
 * Unit tests for AdminTextTranslator sanitization, field key encoding, pre_update_option guard,
 * and static JS security invariants for Live Editor coverage & compat layers.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Compat\AdminTextTranslator;

final class AdminTextTranslatorTest {

	public function test_make_storage_field_key_preserves_short_and_hashes_long(): void {
		$short = AdminTextTranslator::make_storage_field_key( 'astra-settings', 'header-button1-text' );
		assert( 'astra-settings|header-button1-text' === $short, 'Short option|path should be preserved verbatim' );
		assert( strlen( $short ) <= 50, 'Short key fits 50-char unique index' );

		$mixed = AdminTextTranslator::make_storage_field_key( 'CookieLawInfo-0.9', 'notify_message' );
		assert( 'CookieLawInfo-0.9|notify_message' === $mixed, 'Mixed case and dots must be preserved' );

		$long_a = AdminTextTranslator::make_storage_field_key( 'astra-settings', 'very-deep-section.header-desktop-items.above.left.button_one_label' );
		$long_b = AdminTextTranslator::make_storage_field_key( 'astra-settings', 'very-deep-section.header-desktop-items.above.left.button_two_label' );
		assert( strlen( $long_a ) === 50 && strlen( $long_b ) === 50, 'Long keys must hash deterministically to 50 chars' );
		assert( $long_a !== $long_b, 'Distinct long keys with identical 33-char prefix must not collide' );
	}

	public function test_sanitize_option_translation_enforces_source_type(): void {
		// URL source rejects javascript:, data:, protocol-relative //, and allows https:// + relative /path.
		assert( '' === AdminTextTranslator::sanitize_option_translation( 'https://example.com/kontak', 'javascript:alert(1)' ), 'javascript: URL must be rejected' );
		assert( '' === AdminTextTranslator::sanitize_option_translation( 'https://example.com/kontak', 'data:text/html,<script>alert(1)</script>' ), 'data: URL must be rejected' );
		assert( '' === AdminTextTranslator::sanitize_option_translation( '/kontak', '//evil.example/phish' ), 'Protocol-relative URL must be rejected' );
		assert( 'https://example.com/contact' === AdminTextTranslator::sanitize_option_translation( 'https://example.com/kontak', 'https://example.com/contact' ), 'Valid https URL allowed' );
		assert( '/contact-us' === AdminTextTranslator::sanitize_option_translation( '/hubungi-kami', '/contact-us' ), 'Valid root-relative URL allowed' );

		// HTML source passes through wp_kses_post (strips script/onerror, preserves safe inline markup).
		$clean_html = AdminTextTranslator::sanitize_option_translation(
			'<p>Hak cipta <strong>Perusahaan</strong></p>',
			'<p>Copyright <strong>Company</strong><script>alert(1)</script><a href="javascript:evil()" onclick="x()">Bad</a></p>'
		);
		assert( ! str_contains( strtolower( $clean_html ), '<script' ), 'Script tags must be stripped from HTML option' );
		assert( ! str_contains( strtolower( $clean_html ), 'onclick=' ), 'Event handlers must be stripped from HTML option' );
		assert( str_contains( $clean_html, '<strong>Company</strong>' ), 'Safe HTML tags preserved' );

		// Plain text source strips tags completely.
		$clean_plain = AdminTextTranslator::sanitize_option_translation( 'Hubungi Kami', '<b>Contact Us</b><script>x()</script>' );
		assert( 'Contact Us' === $clean_plain, 'Plain option must strip HTML tags' );
	}

	public function test_restore_before_update_reverts_translated_leaves_only(): void {
		$translator = new AdminTextTranslator(
			new \MultiBasa\Database\TranslationRepo(),
			new \MultiBasa\Frontend\Router( new \MultiBasa\Core\Settings(), new \MultiBasa\Database\TranslationRepo() ),
			new \MultiBasa\Compat\LanguageConfigReader(),
			new \MultiBasa\Core\Settings()
		);

		// Simulate recorded per-request replacements via reflection to test restore_before_update deterministically in pure PHP.
		$ref = new \ReflectionProperty( AdminTextTranslator::class, 'applied_map' );
		$ref->setAccessible( true );
		$ref->setValue(
			$translator,
			array(
				'astra-settings' => array(
					'header-button1-text' => array(
						'source'     => 'Hubungi Kami',
						'translated' => 'Contact Us',
					),
					'nested.cta'          => array(
						'source'     => 'Mulai Sekarang',
						'translated' => 'Start Now',
					),
				),
			)
		);

		$incoming = array(
			'header-button1-text' => 'Contact Us',
			'unrelated-flag'      => 'updated-by-theme',
			'nested'              => array(
				'cta'   => 'Start Now',
				'other' => 'Keep Me',
			),
		);

		$restored = $translator->restore_before_update( 'astra-settings', $incoming, array() );
		assert( 'Hubungi Kami' === $restored['header-button1-text'], 'Translated top-level leaf must be restored to canonical source' );
		assert( 'Mulai Sekarang' === $restored['nested']['cta'], 'Translated nested leaf must be restored to canonical source' );
		assert( 'updated-by-theme' === $restored['unrelated-flag'], 'Unrelated theme setting updates must be preserved' );
		assert( 'Keep Me' === $restored['nested']['other'], 'Untranslated sibling keys must be preserved' );
	}

	public function test_static_js_security_invariants(): void {
		$js_files = array(
			'assets/shared/dom-rules.js',
			'assets/frontend/dynamic-dom.js',
			'assets/live-editor/live-preview-bridge.js',
			'assets/live-editor/live-editor.js',
		);

		foreach ( $js_files as $rel ) {
			$full = ABSPATH . $rel;
			assert( is_file( $full ), 'Expected JS file missing: ' . $rel );
			$src = file_get_contents( $full );
			assert( is_string( $src ) && '' !== $src, 'JS file empty: ' . $rel );
			assert( 0 === preg_match( '/\beval\s*\(/', $src ), 'eval() forbidden in ' . $rel );
			assert( 0 === preg_match( '/\bnew\s+Function\s*\(/', $src ), 'new Function() forbidden in ' . $rel );
			assert( 0 === preg_match( '/document\.write\s*\(/', $src ), 'document.write() forbidden in ' . $rel );
			assert( 0 === preg_match( '/https?:\/\/(?!www\.w3\.org)/i', $src ), 'Hardcoded external URL forbidden in ' . $rel );
		}

		// dynamic-dom.js must never assign innerHTML.
		$dyn = (string) file_get_contents( ABSPATH . 'assets/frontend/dynamic-dom.js' );
		assert( 0 === preg_match( '/\.innerHTML\s*=/', $dyn ), 'dynamic-dom.js must never assign innerHTML' );

		// live-preview-bridge.js runCompatToggle must resolve trigger strictly from COMPAT_TOGGLES by key, never msg.open/msg.selector.
		$bridge = (string) file_get_contents( ABSPATH . 'assets/live-editor/live-preview-bridge.js' );
		assert( str_contains( $bridge, 'runCompatToggle(String(msg.key))' ), 'compat-toggle message must pass only msg.key' );
		assert( ! str_contains( $bridge, 'msg.open' ) && ! str_contains( $bridge, 'msg.container' ), 'Bridge must never read CSS selectors from postMessage payload' );
	}
}
