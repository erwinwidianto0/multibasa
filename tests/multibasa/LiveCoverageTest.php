<?php
/**
 * Unit tests for Live Editor attribute registry, shared DOM rules, and coverage contracts.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Settings;
use MultiBasa\Frontend\OutputFilter;

final class LiveCoverageTest {

	public function test_clean_attribute_list_enforces_allowlist_denylist_length_and_cap(): void {
		$defaults = ( new Settings() )->defaults()['extra_translatable_attributes'];
		$cleaned  = Settings::clean_attribute_list( $defaults );
		if ( count( $cleaned ) !== 9 ) {
			throw new \RuntimeException( 'Expected all 9 default extra attributes to pass sanitizer, got: ' . count( $cleaned ) );
		}
		foreach ( array( 'aria-description', 'aria-roledescription', 'aria-valuetext', 'data-tooltip', 'data-tippy-content', 'data-original-title', 'data-bs-original-title', 'data-title', 'data-caption' ) as $expected ) {
			if ( ! in_array( $expected, $cleaned, true ) ) {
				throw new \RuntimeException( 'Missing expected default attribute: ' . $expected );
			}
		}

		$dangerous = array(
			'onclick',
			'onmouseover',
			'href',
			'src',
			'srcset',
			'style',
			'action',
			'formaction',
			'value',
			'name',
			'id',
			'class',
			'for',
			'type',
			'content',
			'aria-labelledby',
			'aria-describedby',
			'aria-controls',
			'aria-owns',
			'aria-activedescendant',
			'aria-details',
			'aria-errormessage',
			'aria-flowto',
			'data-settings',
			'data-video-id',
			'data-url',
			'data-href',
			'data-src',
			'data-link',
			'data-json',
			'data-config',
			'data-options',
			'data-props',
			'data-state',
			'data-payload',
			'data-nonce',
			'data-token',
			'data-key',
			'data-uid',
			'data-slug',
			'data-onclick',
			'data-' . str_repeat( 'a', 45 ), // > 48 chars
			'custom-attr',
			'data-bad!attr',
		);
		$rejected = Settings::clean_attribute_list( $dangerous );
		if ( ! empty( $rejected ) ) {
			throw new \RuntimeException( 'Dangerous attributes should be rejected, got: ' . implode( ',', $rejected ) );
		}

		// Verify cap at 24 unique valid entries.
		$many = array();
		for ( $i = 1; $i <= 30; $i++ ) {
			$many[] = 'data-label-item-' . $i;
		}
		$capped = Settings::clean_attribute_list( $many );
		if ( count( $capped ) !== 24 ) {
			throw new \RuntimeException( 'Expected cap of 24 attributes, got: ' . count( $capped ) );
		}
	}

	public function test_step4_attribute_boundary_does_not_overwrite_unregistered_data_foo_title_and_escapes_html(): void {
		$html = '<div title="Info Utama" data-title="Judul Kartu" data-foo-title="Info Utama" data-mlbs-title="Info Utama" data-tooltip="Klik untuk detail" data-bs-original-title="Bantuan cepat" aria-description="Deskripsi tambahan" data-settings=\'{"title":"Info Utama"}\'><canvas>Teks Kanvas</canvas></div>';

		$map = array(
			'Info Utama'         => 'Main "Info" <script>x</script>',
			'Judul Kartu'        => 'Card Title',
			'Klik untuk detail'  => 'Click for details',
			'Bantuan cepat'      => 'Quick help',
			'Deskripsi tambahan' => 'Extra description',
			'Teks Kanvas'        => 'SHOULD_NOT_TRANSLATE_CANVAS',
		);

		$out = OutputFilter::apply_visual_strings_to_html( $html, $map );

		if ( ! str_contains( $out, 'data-foo-title="Info Utama"' ) ) {
			throw new \RuntimeException( 'Unregistered data-foo-title must NOT be overwritten: ' . $out );
		}
		if ( ! str_contains( $out, 'data-mlbs-title="Info Utama"' ) ) {
			throw new \RuntimeException( 'Unregistered data-mlbs-title must NOT be overwritten: ' . $out );
		}
		if ( ! str_contains( $out, 'data-settings=\'{"title":"Info Utama"}\'' ) ) {
			throw new \RuntimeException( 'data-settings JSON attribute must stay untouched: ' . $out );
		}
		if ( ! str_contains( $out, 'data-title="Card Title"' ) ) {
			throw new \RuntimeException( 'Registered data-title should translate: ' . $out );
		}
		if ( ! str_contains( $out, 'data-tooltip="Click for details"' ) ) {
			throw new \RuntimeException( 'Registered data-tooltip should translate: ' . $out );
		}
		if ( ! str_contains( $out, 'data-bs-original-title="Quick help"' ) ) {
			throw new \RuntimeException( 'Registered data-bs-original-title should translate: ' . $out );
		}
		if ( ! str_contains( $out, 'aria-description="Extra description"' ) ) {
			throw new \RuntimeException( 'Registered aria-description should translate: ' . $out );
		}
		if ( str_contains( $out, '<script>' ) || ! str_contains( $out, 'title="Main &quot;Info&quot; &lt;script&gt;x&lt;/script&gt;"' ) ) {
			throw new \RuntimeException( 'Attribute output must be HTML-escaped cleanly: ' . $out );
		}
		if ( ! str_contains( $out, '<canvas>Teks Kanvas</canvas>' ) ) {
			throw new \RuntimeException( '<canvas> inner content must stay shielded: ' . $out );
		}
	}

	public function test_sanitize_effective_attributes_blocks_filter_injected_dangerous_attrs(): void {
		$effective = OutputFilter::sanitize_effective_attributes(
			array(
				'alt',
				'title',
				'onclick',
				'href',
				'src',
				'style',
				'data-url',
				'data-tooltip',
				'aria-labelledby',
				'aria-description',
			)
		);
		foreach ( array( 'onclick', 'href', 'src', 'style', 'data-url', 'aria-labelledby' ) as $bad ) {
			if ( in_array( $bad, $effective, true ) ) {
				throw new \RuntimeException( 'Effective attribute sanitizer failed to strip: ' . $bad );
			}
		}
		foreach ( array( 'alt', 'title', 'data-tooltip', 'aria-description' ) as $good ) {
			if ( ! in_array( $good, $effective, true ) ) {
				throw new \RuntimeException( 'Effective attribute sanitizer dropped valid attribute: ' . $good );
			}
		}
	}

	public function test_dom_rules_enqueue_wiring_and_static_js_security_invariants(): void {
		$plugin_dir  = dirname( __DIR__, 2 ) . '/wordpress/wp-content/plugins/multibasa/';
		$dom_rules   = (string) file_get_contents( $plugin_dir . 'assets/shared/dom-rules.js' );
		$dynamic_dom = (string) file_get_contents( $plugin_dir . 'assets/frontend/dynamic-dom.js' );
		$live_editor = (string) file_get_contents( $plugin_dir . 'src/Frontend/LiveEditor.php' );
		$out_filter  = (string) file_get_contents( $plugin_dir . 'src/Frontend/OutputFilter.php' );

		if ( '' === trim( $dom_rules ) ) {
			throw new \RuntimeException( 'assets/shared/dom-rules.js must exist and be non-empty.' );
		}
		foreach ( array( 'dom-rules.js' => $dom_rules, 'dynamic-dom.js' => $dynamic_dom ) as $name => $js ) {
			if ( preg_match( '/\beval\s*\(|new\s+Function\s*\(|document\.write\s*\(|https?:\/\//i', $js ) ) {
				throw new \RuntimeException( $name . ' violates static security/no-remote-URL invariant.' );
			}
		}
		if ( preg_match( '/\.innerHTML\s*=/', $dynamic_dom ) ) {
			throw new \RuntimeException( 'dynamic-dom.js must never assign innerHTML.' );
		}

		// Verify mlbs-dom-rules dependency wiring in OutputFilter and LiveEditor.
		if ( ! str_contains( $out_filter, "register_dom_rules_script" ) || ! str_contains( $live_editor, "register_dom_rules_script" ) ) {
			throw new \RuntimeException( 'OutputFilter and LiveEditor must register shared mlbs-dom-rules script.' );
		}

		// Verify SKIP_TAGS parity between dom-rules.js and OutputFilter Step 1.
		foreach ( array( 'script', 'style', 'noscript', 'code', 'pre', 'svg', 'template', 'canvas' ) as $tag ) {
			if ( ! str_contains( $dom_rules, strtoupper( $tag ) . ': 1' ) ) {
				throw new \RuntimeException( 'dom-rules.js SKIP_TAGS missing tag: ' . $tag );
			}
			if ( ! str_contains( $out_filter, '<' . $tag . '\b' ) ) {
				throw new \RuntimeException( 'OutputFilter Step 1 missing raw tag protection for: ' . $tag );
			}
		}
	}
}
