<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for PoParser & MoCompiler (.po, .mo, WP 6.5+ .l10n.php, Jed .json, anti-traversal).
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Integrations\MoCompiler;
use MultiBasa\Integrations\PoParser;
use MultiBasa\Integrations\SourceStringExtractor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PoMoCompilerTest {

	public function test_po_parse_serialize_and_compile_mo_l10n_php_and_jed_json(): void {
		$sample_po = <<<'PO'
msgid ""
msgstr ""
"Language: id_ID\n"
"Content-Type: text/plain; charset=UTF-8\n"

#: checkout.php:10
msgid "Add to "
"cart"
msgstr "Tambah ke "
"Keranjang"

msgctxt "verb"
msgid "Post"
msgstr "Terbitkan"

msgid "%d item"
msgid_plural "%d items"
msgstr[0] "%d produk"
msgstr[1] "%d produk"

#, fuzzy
msgid "Draft string"
msgstr "Jangan masuk MO"

#~ msgid "Obsolete"
#~ msgstr "Lama"
PO;

		$parser = new PoParser();
		$parsed = $parser->parse( $sample_po );
		if ( 4 !== count( $parsed['entries'] ) ) {
			throw new \RuntimeException( 'Expected 4 non-obsolete PO entries, got ' . count( $parsed['entries'] ) );
		}

		// Round-trip serialize -> parse preserves entries.
		$serialized = $parser->serialize( $parsed['entries'], $parsed['headers'] );
		$reparsed   = $parser->parse( $serialized );
		if ( 'Add to cart' !== $reparsed['entries'][0]['original'] || 'Tambah ke Keranjang' !== $reparsed['entries'][0]['translation'] ) {
			throw new \RuntimeException( 'PO serialize round-trip mismatch.' );
		}

		// Compile .mo binary (skips fuzzy entry -> header + 3 entries = 4).
		$compiler = new MoCompiler();
		$mo_bytes = $compiler->compile_mo( $parsed['entries'], $parsed['headers'] );
		$hdr      = unpack( 'Vmagic/Vrev/Vcount', substr( $mo_bytes, 0, 12 ) );
		if ( ! is_array( $hdr ) || 0x950412de !== $hdr['magic'] || 4 !== $hdr['count'] ) {
			throw new \RuntimeException( 'Compiled .mo header invalid.' );
		}

		// Verify .po / .mo / .json writes succeed inside protected canonical storage and executable .l10n.php writes are blocked.
		$orig_uploads = $GLOBALS['mlbs_test_uploads'] ?? null;
		$orig_docroot = $_SERVER['DOCUMENT_ROOT'] ?? null;
		$tmp_dir      = sys_get_temp_dir() . '/mlbs-test-' . bin2hex( random_bytes( 4 ) );
		mkdir( $tmp_dir, 0755, true );
		$GLOBALS['mlbs_test_uploads']    = $tmp_dir;
		$GLOBALS['mlbs_test_transients'] = array();
		$_SERVER['DOCUMENT_ROOT']        = (string) ( realpath( sys_get_temp_dir() ) ?: sys_get_temp_dir() );

		$storage  = new \MultiBasa\Core\LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) );
		$compiler = new MoCompiler( $storage );

		try {
			$ok_mo = $compiler->write_override_file( 'shop-id_ID.mo', $mo_bytes );
			$out_dir = $compiler->resolve_read_base_dir();
			if ( ! $ok_mo || '' === $out_dir || ! file_exists( $out_dir . '/shop-id_ID.mo' ) ) {
				throw new \RuntimeException( 'write_override_file failed for valid .mo.' );
			}

			if ( $compiler->write_override_file( 'shop-id_ID.l10n.php', '<?php return array();' ) ) {
				throw new \RuntimeException( 'write_override_file must reject .l10n.php executable PHP writes.' );
			}

			// Compile Jed JSON.
			$jed = json_decode( $compiler->compile_jed_json( $parsed['entries'], 'shop', 'id_ID' ), true );
			if ( ! is_array( $jed ) || 'Tambah ke Keranjang' !== ( $jed['locale_data']['shop']['Add to cart'][0] ?? '' ) ) {
				throw new \RuntimeException( 'Compiled Jed JSON mismatch.' );
			}

			// Security: reject path traversal & disallowed extensions.
			if ( $compiler->write_override_file( '../../wp-config.php', 'evil' ) ) {
				throw new \RuntimeException( 'Path traversal MUST be rejected!' );
			}
			if ( $compiler->write_override_file( 'shell.php', 'evil' ) ) {
				throw new \RuntimeException( 'Arbitrary .php extension MUST be rejected!' );
			}
			if ( '' !== $compiler->resolve_override_file( '../escape.mo' ) ) {
				throw new \RuntimeException( 'Reader must reject traversal!' );
			}
		} finally {
			$storage->uninstall_cleanup_storage();
			if ( is_dir( $tmp_dir ) ) {
				@rmdir( $tmp_dir );
			}
			if ( null !== $orig_uploads ) {
				$GLOBALS['mlbs_test_uploads'] = $orig_uploads;
			}
			if ( null === $orig_docroot ) {
				unset( $_SERVER['DOCUMENT_ROOT'] );
			} else {
				$_SERVER['DOCUMENT_ROOT'] = $orig_docroot;
			}
		}
	}

	public function test_live_php_source_extractor_discovers_strings_without_pot(): void {
		$tmp_dir = sys_get_temp_dir() . '/mlbs-extract-' . bin2hex( random_bytes( 4 ) );
		mkdir( $tmp_dir . '/patterns', 0755, true );

		$sample_php = <<<'PHP'
<?php
$a = __( 'Buy Now', 'demo-theme' );
$b = esc_html_x( 'Sign up', 'CTA button', 'demo-theme' );
$c = _n( '%d product', '%d products', 2, 'demo-theme' );
$d = __( 'Other plugin string', 'other-plugin' );
$e = esc_attr__( 'Concat ' . 'String', 'demo-theme' );
PHP;
		file_put_contents( $tmp_dir . '/patterns/hero.php', $sample_php );

		$extractor = new SourceStringExtractor();
		$entries   = $extractor->extract_from_path( $tmp_dir, 'demo-theme' );

		unlink( $tmp_dir . '/patterns/hero.php' );
		rmdir( $tmp_dir . '/patterns' );
		rmdir( $tmp_dir );

		// Must find 4 entries for 'demo-theme' and skip 'other-plugin'.
		if ( 4 !== count( $entries ) ) {
			throw new \RuntimeException( 'Expected 4 extracted PHP strings for demo-theme, got ' . count( $entries ) );
		}
		$originals = array_column( $entries, 'original' );
		if ( ! in_array( 'Buy Now', $originals, true ) || ! in_array( 'Concat String', $originals, true ) || in_array( 'Other plugin string', $originals, true ) ) {
			throw new \RuntimeException( 'Extracted PHP strings mismatch: ' . implode( ', ', $originals ) );
		}
	}

	public function test_core_frontend_extractor_discovers_default_domain_wordpress_strings(): void {
		$tmp_inc = sys_get_temp_dir() . '/mlbs-wpinc-' . bin2hex( random_bytes( 4 ) );
		mkdir( $tmp_inc . '/blocks', 0755, true );

		file_put_contents(
			$tmp_inc . '/comment-template.php',
			"<?php\n\$a = __( 'Leave a Reply' );\n\$b = _x( 'Post Comment', 'noun' );\n\$c = __( 'Plugin Only', 'other-plugin' );\n"
		);
		file_put_contents(
			$tmp_inc . '/blocks/search.php',
			"<?php\n\$s = __( 'Search' );\n"
		);

		$extractor = new SourceStringExtractor();
		$entries   = $extractor->extract_core_frontend( $tmp_inc );

		unlink( $tmp_inc . '/comment-template.php' );
		unlink( $tmp_inc . '/blocks/search.php' );
		rmdir( $tmp_inc . '/blocks' );
		rmdir( $tmp_inc );

		$originals = array_column( $entries, 'original' );
		if ( 3 !== count( $entries ) || ! in_array( 'Leave a Reply', $originals, true ) || ! in_array( 'Search', $originals, true ) || in_array( 'Plugin Only', $originals, true ) ) {
			throw new \RuntimeException( 'WordPress Core frontend extraction mismatch: ' . implode( ', ', $originals ) );
		}
	}
}
