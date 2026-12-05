<?php
/**
 * Comprehensive Storage Architecture, Server Protection, Temporary Hygiene,
 * Legacy Migration & Uninstall Cleanup Tests for MultiBasa.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\LanguageStorage;
use MultiBasa\Core\Settings;
use MultiBasa\Integrations\GettextTranslator;
use MultiBasa\Integrations\MoCompiler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wp_upload_dir' ) ) {
	$GLOBALS['mlbs_test_uploads']     = sys_get_temp_dir() . '/mlbs-uploads-' . bin2hex( random_bytes( 4 ) );
	$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/uploads';
	mkdir( $GLOBALS['mlbs_test_uploads'], 0755, true );
	function wp_upload_dir( ?string $time = null, bool $refresh_cache = false ): array {
		return array(
			'basedir' => (string) $GLOBALS['mlbs_test_uploads'],
			'baseurl' => (string) ( $GLOBALS['mlbs_test_uploads_url'] ?? 'https://example.com/wp-content/uploads' ),
		);
	}
}

if ( ! function_exists( 'wp_mkdir_p' ) ) {
	function wp_mkdir_p( string $target ): bool {
		return is_dir( $target ) || ( is_writable( dirname( $target ) ) && mkdir( $target, 0755, true ) );
	}
}

if ( ! function_exists( 'get_transient' ) ) {
	$GLOBALS['mlbs_test_transients'] = array();
	function get_transient( string $transient ): mixed {
		return $GLOBALS['mlbs_test_transients'][ $transient ] ?? false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( string $transient, mixed $value, int $expiration = 0 ): bool {
		$GLOBALS['mlbs_test_transients'][ $transient ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( string $transient ): bool {
		unset( $GLOBALS['mlbs_test_transients'][ $transient ] );
		return true;
	}
}

if ( ! function_exists( 'wp_tempnam' ) ) {
	function wp_tempnam( string $filename = '', string $dir = '' ): string {
		$base = '' !== $dir ? $dir : sys_get_temp_dir();
		$tmp  = rtrim( $base, '/\\' ) . DIRECTORY_SEPARATOR . 'mlbs-wp-tmp-' . bin2hex( random_bytes( 4 ) ) . '-' . basename( $filename );
		touch( $tmp );
		return $tmp;
	}
}

if ( ! function_exists( 'wp_delete_file' ) ) {
	function wp_delete_file( string $file ): void {
		if ( file_exists( $file ) && ! is_link( $file ) ) {
			unlink( $file );
		}
	}
}

if ( ! function_exists( 'wp_is_writable' ) ) {
	function wp_is_writable( string $path ): bool {
		return is_writable( $path );
	}
}

final class StorageArchitectureTest {

	public function test_canonical_storage_uses_plugin_slug_and_migrates_without_deletion(): void {
		$orig_uploads = $GLOBALS['mlbs_test_uploads'];
		$orig_url     = $GLOBALS['mlbs_test_uploads_url'] ?? 'https://example.com/wp-content/uploads';
		$uploads      = sys_get_temp_dir() . '/mlbs-default-' . bin2hex( random_bytes( 4 ) );
		mkdir( $uploads, 0755, true );
		$GLOBALS['mlbs_test_uploads']     = $uploads;
		$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/uploads';
		$GLOBALS['mlbs_test_transients']  = array();
		if ( function_exists( 'delete_option' ) ) {
			delete_option( LanguageStorage::MIGRATION_OPTION );
		}

		try {
			$compiler = new MoCompiler();
			$legacy   = $uploads . '/multibasa-languages';
			mkdir( $legacy, 0755, true );
			$po_body = "msgid \"Hello\"\nmsgstr \"Halo\"\n";
			file_put_contents( $legacy . '/shop-id_ID.po', $po_body );

			$dir = $compiler->resolve_override_base_dir();
			$this->assertSame( realpath( $uploads ) . '/multibasa/languages', realpath( $dir ), 'Canonical storage path mismatch.' );

			// Legacy source MUST be copied, verified by hash, recorded in option, and NEVER deleted.
			$this->assertTrue( file_exists( $dir . '/shop-id_ID.po' ), 'Migrated .po file missing.' );
			$this->assertTrue( file_exists( $legacy . '/shop-id_ID.po' ), 'Legacy source file must be preserved.' );
			$this->assertSame( hash_file( 'sha256', $legacy . '/shop-id_ID.po' ), hash_file( 'sha256', $dir . '/shop-id_ID.po' ), 'Migrated file checksum must match legacy file.' );

			$mig = $compiler->storage()->get_migration_state();
			$this->assertSame( 'completed', $mig['status'] ?? '', 'Verified migration status must be recorded.' );
			$this->assertSame( 1, (int) ( $mig['migrated_count'] ?? 0 ), 'Migrated count must be 1.' );

			// Both parent (`multibasa`) and leaf (`multibasa/languages`) MUST have all 4 verified markers.
			foreach ( array( $uploads . '/multibasa', $dir ) as $protected_dir ) {
				foreach ( array( '.htaccess', 'web.config', 'index.php', 'index.html' ) as $marker ) {
					$this->assertTrue( file_exists( $protected_dir . '/' . $marker ), "Missing protection marker {$marker} in {$protected_dir}" );
				}
			}

			// Reader & writer share the exact same resolver.
			$gettext     = new GettextTranslator( new Settings(), null, $compiler );
			$writer_file = $compiler->resolve_override_file( 'shop-id_ID.po' );
			$reader_file = $gettext->get_override_file( 'shop-id_ID.po' );
			$this->assertSame( $writer_file, $reader_file, 'Reader and writer must resolve the exact same file path.' );

			// Re-running migration MUST preserve newer valid edits in canonical storage without overwriting!
			$newer_po = "msgid \"Hello\"\nmsgstr \"Halo Baru\"\n";
			file_put_contents( $dir . '/shop-id_ID.po', $newer_po );
			$rerun = $compiler->storage()->migrate_legacy_files( $legacy, $dir, true );
			$this->assertSame( 'completed', $rerun['status'] ?? '', 'Idempotent migration re-run should stay completed.' );
			$this->assertSame( $newer_po, file_get_contents( $dir . '/shop-id_ID.po' ), 'Re-running migration must preserve newer valid catalog edits.' );

			// Empty & malformed legacy files must fail verification with clear error & never overwrite/delete legacy files.
			file_put_contents( $legacy . '/broken-id_ID.json', '{broken-json' );
			file_put_contents( $legacy . '/empty-id_ID.po', '' );
			$partial = $compiler->storage()->migrate_legacy_files( $legacy, $dir, true );
			$this->assertSame( 'partial', $partial['status'] ?? '', 'Corrupt/empty legacy catalogs must report partial status.' );
			$this->assertSame( 2, (int) ( $partial['failed_count'] ?? 0 ), 'Corrupt .json and empty .po must report 2 failures.' );
			$this->assertTrue( ! empty( $partial['errors'] ) && ! file_exists( $dir . '/broken-id_ID.json' ), 'Malformed legacy JSON must not be promoted into canonical storage.' );
			$this->assertTrue( file_exists( $legacy . '/broken-id_ID.json' ), 'Legacy failed files must never be deleted automatically.' );
		} finally {
			$GLOBALS['mlbs_test_uploads']     = $orig_uploads;
			$GLOBALS['mlbs_test_uploads_url'] = $orig_url;
		}
	}

	public function test_explicit_test_directory_is_allowed_but_php_and_traversal_are_rejected(): void {
		$compiler = new MoCompiler();
		$tmp      = sys_get_temp_dir() . '/mlbs-storage-test-' . bin2hex( random_bytes( 4 ) );
		mkdir( $tmp, 0755, true );
		$this->assertTrue( $compiler->write_override_file( 'demo-id_ID.json', '{}', $tmp ), 'Explicit test storage write failed.' );
		$this->assertTrue( ! $compiler->write_override_file( 'demo.php', '<?php evil();', $tmp ), 'PHP output must be rejected.' );
		$this->assertTrue( ! $compiler->write_override_file( 'demo-id_ID.l10n.php', '<?php return [];', $tmp ), 'Executable .l10n.php output must be rejected.' );
		$this->assertTrue( ! $compiler->write_override_file( '../escape.mo', 'x', $tmp ), 'Path traversal must be rejected.' );
		$this->assertTrue( '' === $compiler->resolve_override_file( '../escape.mo', $tmp ), 'Reader must reject traversal.' );
		unlink( $tmp . '/demo-id_ID.json' );
		rmdir( $tmp );
	}

	public function test_non_writable_directory_and_protection_failure_refuse_writing_private_data(): void {
		$orig_uploads                    = $GLOBALS['mlbs_test_uploads'];
		$uploads                         = sys_get_temp_dir() . '/mlbs-ro-' . bin2hex( random_bytes( 4 ) );
		$GLOBALS['mlbs_test_uploads']    = $uploads;
		$GLOBALS['mlbs_test_transients'] = array();
		mkdir( $uploads, 0755, true );
		mkdir( $uploads . '/multibasa/languages', 0755, true );

		try {
			// Make target directory read-only so writing protection files & catalogs cannot succeed.
			chmod( $uploads . '/multibasa/languages', 0555 );
			$storage = new LanguageStorage();
			$status  = $storage->ensure_protected_storage( false, false );
			$this->assertTrue( empty( $status['ok'] ) && empty( $status['writable'] ), 'Non-writable directory must fail protection check.' );
			$this->assertTrue( ! $storage->write_override_file( 'woo-id_ID.mo', 'MO' ), 'Write must fail closed when storage is non-writable.' );
			$this->assertTrue( ! file_exists( $uploads . '/multibasa/languages/woo-id_ID.mo' ), 'No catalog file should exist on failed write.' );

			// Writable directory where `.htaccess` is read-only & missing required deny rules -> fail closed!
			chmod( $uploads . '/multibasa/languages', 0755 );
			file_put_contents( $uploads . '/multibasa/languages/.htaccess', "# weakened rule\n" );
			chmod( $uploads . '/multibasa/languages/.htaccess', 0444 );
			$prot_fail = $storage->ensure_protected_storage( false, false );
			$this->assertTrue( empty( $prot_fail['ok'] ), 'Missing/unwritable .htaccess deny rule must fail closed.' );
			$this->assertSame( 'protection_write_failed', $prot_fail['status'] ?? '', 'Must report protection_write_failed.' );
			$this->assertTrue( ! $storage->write_override_file( 'woo-id_ID.mo', 'MO' ), 'Write must fail closed when protection marker verification fails.' );
		} finally {
			@chmod( $uploads . '/multibasa/languages/.htaccess', 0644 );
			@chmod( $uploads . '/multibasa/languages', 0755 );
			$GLOBALS['mlbs_test_uploads'] = $orig_uploads;
		}
	}

	public function test_apache_nginx_iis_multisite_custom_uploads_and_outside_docroot_protection(): void {
		$orig_uploads = $GLOBALS['mlbs_test_uploads'];
		$orig_url     = $GLOBALS['mlbs_test_uploads_url'] ?? 'https://example.com/wp-content/uploads';
		$orig_server  = $_SERVER['SERVER_SOFTWARE'] ?? null;

		try {
			// 1. Apache with blocked HTTP 403 -> protected; Apache with HTTP 200 (AllowOverride None) -> exposed & blocked from writing!
			$apache_dir                       = sys_get_temp_dir() . '/mlbs-apache-' . bin2hex( random_bytes( 4 ) );
			mkdir( $apache_dir, 0755, true );
			$GLOBALS['mlbs_test_uploads']     = $apache_dir;
			$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/uploads';
			$GLOBALS['mlbs_test_transients']  = array();
			$_SERVER['SERVER_SOFTWARE']       = 'Apache/2.4.58 (Unix)';

			$apache_ok = new LanguageStorage( static fn( string $u, string $t ): array => array( 'status' => 'blocked', 'code' => 403 ) );
			$st_ok     = $apache_ok->ensure_protected_storage( true, false );
			$this->assertTrue( ! empty( $st_ok['ok'] ) && ! empty( $st_ok['is_effectively_protected'] ), 'Apache + 403 probe must be marked protected.' );

			$GLOBALS['mlbs_test_transients'] = array();
			$apache_exposed                  = new LanguageStorage( static fn( string $u, string $t ): array => array( 'status' => 'exposed', 'code' => 200 ) );
			$st_exp                          = $apache_exposed->ensure_protected_storage( true, false );
			$this->assertSame( 'exposed', $st_exp['status'] ?? '', 'Apache serving 200 OK must report exposed.' );
			$this->assertTrue( empty( $st_exp['ok'] ) && empty( $st_exp['is_effectively_protected'] ), 'Exposed Apache directory must fail closed.' );

			// 2. Nginx MUST NEVER claim protected from .htaccess alone; unverified until blocked probe or outside_docroot!
			$nginx_dir                        = sys_get_temp_dir() . '/mlbs-nginx-site/wp-content/media-' . bin2hex( random_bytes( 4 ) );
			mkdir( $nginx_dir, 0755, true );
			$GLOBALS['mlbs_test_uploads']     = $nginx_dir;
			$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/media/sites/3';
			$GLOBALS['mlbs_test_transients']  = array();
			$_SERVER['SERVER_SOFTWARE']       = 'nginx/1.26.2';

			$nginx_unverified = new LanguageStorage( static fn(): array => array( 'status' => 'inconclusive', 'code' => 0 ) );
			$st_ng_unv        = $nginx_unverified->ensure_protected_storage( true, false );
			$this->assertTrue( empty( $st_ng_unv['is_effectively_protected'] ), 'Nginx must NEVER falsely claim protected when HTTP deny is unverified.' );
			$this->assertSame( 'unverified_nginx', $st_ng_unv['status'] ?? '', 'Must report unverified_nginx status.' );
			$this->assertTrue( str_contains( (string) $st_ng_unv['nginx_snippet'], 'wp-content/media/sites/3/multibasa' ), 'Nginx snippet must honor custom uploads & multisite URL path.' );

			$GLOBALS['mlbs_test_transients'] = array();
			$nginx_exposed                   = new LanguageStorage( static fn(): array => array( 'status' => 'exposed', 'code' => 200 ) );
			$st_ng_exp                       = $nginx_exposed->ensure_protected_storage( true, false );
			$this->assertTrue( empty( $st_ng_exp['ok'] ) && 'exposed' === $st_ng_exp['status'], 'Exposed Nginx must refuse writing private files.' );

			$GLOBALS['mlbs_test_transients'] = array();
			$nginx_blocked                   = new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) );
			$st_ng_blk                       = $nginx_blocked->ensure_protected_storage( true, false );
			$this->assertTrue( ! empty( $st_ng_blk['ok'] ) && ! empty( $st_ng_blk['is_effectively_protected'] ), 'Nginx verified with 403 HTTP probe is effectively protected.' );

			// 3. IIS web.config verification
			$_SERVER['SERVER_SOFTWARE']      = 'Microsoft-IIS/10.0';
			$GLOBALS['mlbs_test_transients'] = array();
			$iis_storage                     = new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) );
			$st_iis                          = $iis_storage->ensure_protected_storage( true, false );
			$this->assertSame( 'iis', $st_iis['server_type'] ?? '', 'IIS server detection mismatch.' );
			$this->assertTrue( ! empty( $st_iis['protection_files']['web.config'] ) && ! empty( $st_iis['is_effectively_protected'] ), 'IIS web.config must verify cleanly.' );

			// 4. Outside document root uploads directory (safe even on Nginx without HTTP probe!)
			$outside_dir                     = sys_get_temp_dir() . '/mlbs-outside-docroot-' . bin2hex( random_bytes( 4 ) );
			mkdir( $outside_dir, 0755, true );
			$GLOBALS['mlbs_test_uploads']    = $outside_dir;
			$GLOBALS['mlbs_test_transients'] = array();
			$_SERVER['SERVER_SOFTWARE']      = 'nginx/1.26.2';
			$out_storage                     = new LanguageStorage();
			$st_out                          = $out_storage->ensure_protected_storage( false, false );
			$this->assertTrue( ! empty( $st_out['outside_docroot'] ) && ! empty( $st_out['is_effectively_protected'] ), 'Outside-docroot uploads must be recognized as protected.' );
		} finally {
			$GLOBALS['mlbs_test_uploads']     = $orig_uploads;
			$GLOBALS['mlbs_test_uploads_url'] = $orig_url;
			if ( null === $orig_server ) {
				unset( $_SERVER['SERVER_SOFTWARE'] );
			} else {
				$_SERVER['SERVER_SOFTWARE'] = $orig_server;
			}
		}
	}

	public function test_atomic_bundle_temp_cleanup_official_zip_filter_and_uninstall_scope(): void {
		$orig_uploads                    = $GLOBALS['mlbs_test_uploads'];
		$base_tmp                        = sys_get_temp_dir() . '/mlbs-atomic-' . bin2hex( random_bytes( 4 ) );
		$GLOBALS['mlbs_test_uploads']    = $base_tmp;
		$GLOBALS['mlbs_test_transients'] = array();
		mkdir( $base_tmp, 0755, true );

		try {
			$storage = new LanguageStorage();
			$compiler = new MoCompiler( $storage );
			$gettext  = new GettextTranslator( new Settings(), null, $compiler );

			// 1. Atomic write succeeds and leaves ZERO `.tmp` staging files.
			$res = $gettext->save_and_compile(
				'demo-theme',
				'id_ID',
				array(
					array(
						'original'    => 'Cart',
						'translation' => 'Keranjang',
					),
				)
			);
			$this->assertTrue( ! empty( $res['ok'] ) && 3 === count( $res['files'] ), 'Atomic Gettext bundle write must emit .po, .mo, .json.' );
			$dir       = $storage->resolve_read_base_dir();
			$leftovers = glob( $dir . '/.mlbs-*' );
			$this->assertTrue( empty( $leftovers ), 'Zero .tmp staging files may remain after atomic write.' );

			// 2. Atomic bundle rejection (executable .php inside bundle) rolls back entire batch cleanly.
			$bad = $compiler->write_bundle_atomically(
				array(
					'atomic-ok-id_ID.mo' => 'GOOD',
					'evil-id_ID.php'     => '<?php evil();',
				)
			);
			$this->assertTrue( empty( $bad['ok'] ), 'Atomic bundle with executable .php must fail.' );
			$this->assertTrue( ! file_exists( $dir . '/atomic-ok-id_ID.mo' ), 'Failed atomic bundle must not commit partial files.' );

			// 3. Official language pack ZIP extraction skips PHP files and leaves zero temp ZIPs.
			if ( class_exists( '\ZipArchive' ) ) {
				$mem_zip = tempnam( sys_get_temp_dir(), 'mlbszip' );
				$z       = new \ZipArchive();
				$z->open( $mem_zip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE );
				$z->addFromString( 'sample-id_ID.po', "msgid \"Hi\"\nmsgstr \"Hai\"\n" );
				$z->addFromString( 'sample-id_ID.l10n.php', '<?php return [];' );
				$z->addFromString( '../evil.php', '<?php phpinfo();' );
				$z->close();
				$zip_bytes = (string) file_get_contents( $mem_zip );
				unlink( $mem_zip );

				$this->assertTrue( $storage->extract_official_pack_zip( $zip_bytes, 'sample', 'id_ID' ), 'Official pack extraction must succeed safely.' );
				$this->assertTrue( file_exists( $dir . '/sample-id_ID.po' ), 'Valid .po must be extracted.' );
				$this->assertTrue( ! file_exists( $dir . '/sample-id_ID.l10n.php' ) && ! file_exists( $dir . '/evil.php' ), 'No PHP/traversal files may be extracted.' );
			}

			// 4. Uninstall cleanup removes ONLY uploads/multibasa and leaves sibling legacy/other dirs untouched!
			mkdir( $base_tmp . '/other-plugin', 0755, true );
			file_put_contents( $base_tmp . '/other-plugin/keep.txt', 'preserve' );
			mkdir( $base_tmp . '/multibasa-languages', 0755, true );
			file_put_contents( $base_tmp . '/multibasa-languages/legacy.po', 'preserve-legacy' );

			$storage->uninstall_cleanup_storage();
			$this->assertTrue( ! is_dir( $base_tmp . '/multibasa' ), 'Uninstall storage cleanup must remove uploads/multibasa.' );
			$this->assertTrue( file_exists( $base_tmp . '/other-plugin/keep.txt' ), 'Uninstall cleanup must never touch sibling upload dirs.' );
			$this->assertTrue( file_exists( $base_tmp . '/multibasa-languages/legacy.po' ), 'Uninstall cleanup must not delete outside uploads/multibasa.' );
		} finally {
			$GLOBALS['mlbs_test_uploads'] = $orig_uploads;
		}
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
