<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for PoParser & MoCompiler (.po, .mo, WP 6.5+ .l10n.php, Jed .json, anti-traversal).
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Integrations\MoCompiler;
use MultiBasa\Integrations\PoParser;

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

		// Compile WP 6.5+ .l10n.php and load it cleanly.
		$tmp_dir = sys_get_temp_dir() . '/mlbs-test-' . bin2hex( random_bytes( 4 ) );
		mkdir( $tmp_dir, 0755, true );

		$l10n_code = $compiler->compile_l10n_php( $parsed['entries'], $parsed['headers'] );
		$ok_write  = $compiler->write_override_file( 'shop-id_ID.l10n.php', $l10n_code, $tmp_dir );
		if ( ! $ok_write ) {
			throw new \RuntimeException( 'write_override_file failed for valid .l10n.php.' );
		}

		$loaded = require $tmp_dir . '/shop-id_ID.l10n.php';
		if ( 'Tambah ke Keranjang' !== ( $loaded['messages']['Add to cart'] ?? '' ) || 'Terbitkan' !== ( $loaded['messages']["verb\x04Post"] ?? '' ) ) {
			throw new \RuntimeException( 'Compiled .l10n.php messages mismatch.' );
		}
		if ( isset( $loaded['messages']['Draft string'] ) ) {
			throw new \RuntimeException( 'Fuzzy entry should be excluded from compiled .l10n.php.' );
		}

		// Compile Jed JSON.
		$jed = json_decode( $compiler->compile_jed_json( $parsed['entries'], 'shop', 'id_ID' ), true );
		if ( ! is_array( $jed ) || 'Tambah ke Keranjang' !== ( $jed['locale_data']['shop']['Add to cart'][0] ?? '' ) ) {
			throw new \RuntimeException( 'Compiled Jed JSON mismatch.' );
		}

		// Security: reject path traversal & disallowed extensions.
		if ( $compiler->write_override_file( '../../wp-config.php', 'evil', $tmp_dir ) ) {
			throw new \RuntimeException( 'Path traversal MUST be rejected!' );
		}
		if ( $compiler->write_override_file( 'shell.php', 'evil', $tmp_dir ) ) {
			throw new \RuntimeException( 'Arbitrary .php extension MUST be rejected!' );
		}

		// Cleanup temp folder.
		unlink( $tmp_dir . '/shop-id_ID.l10n.php' );
		rmdir( $tmp_dir );
	}
}
