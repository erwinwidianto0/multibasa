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
		$orig_docroot = $_SERVER['DOCUMENT_ROOT'] ?? null;
		$_SERVER['DOCUMENT_ROOT'] = (string) ( realpath( sys_get_temp_dir() ) ?: sys_get_temp_dir() );
		$uploads      = sys_get_temp_dir() . '/mlbs-default-' . bin2hex( random_bytes( 4 ) );
		mkdir( $uploads, 0755, true );
		$GLOBALS['mlbs_test_uploads']     = $uploads;
		$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/uploads';
		$GLOBALS['mlbs_test_transients']  = array();
		if ( function_exists( 'delete_option' ) ) {
			delete_option( LanguageStorage::MIGRATION_OPTION );
		}

		try {
			$storage  = new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) );
			$compiler = new MoCompiler( $storage );
			$legacy   = $uploads . '/multibasa-languages';
			mkdir( $legacy, 0755, true );
			$po_body = "msgid \"Hello\"\nmsgstr \"Halo\"\n";
			file_put_contents( $legacy . '/shop-id_ID.po', $po_body );

			$dir = $compiler->resolve_override_base_dir( true );
			$this->assertTrue( '' !== $dir, 'Verified HTTP blocked storage must resolve override base dir.' );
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
			if ( null === $orig_docroot ) {
				unset( $_SERVER['DOCUMENT_ROOT'] );
			} else {
				$_SERVER['DOCUMENT_ROOT'] = $orig_docroot;
			}
		}
	}

	public function test_explicit_test_directory_is_allowed_but_php_and_traversal_are_rejected(): void {
		$orig_uploads = $GLOBALS['mlbs_test_uploads'];
		$orig_docroot = $_SERVER['DOCUMENT_ROOT'] ?? null;
		$tmp          = sys_get_temp_dir() . '/mlbs-storage-test-' . bin2hex( random_bytes( 4 ) );
		mkdir( $tmp, 0755, true );
		$GLOBALS['mlbs_test_uploads']    = $tmp;
		$GLOBALS['mlbs_test_transients'] = array();
		$_SERVER['DOCUMENT_ROOT']        = (string) ( realpath( sys_get_temp_dir() ) ?: sys_get_temp_dir() );
		$storage                         = new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) );
		$compiler                        = new MoCompiler( $storage );
		try {
			$this->assertTrue( $compiler->write_override_file( 'demo-id_ID.json', '{}' ), 'Verified canonical storage write failed.' );
			$this->assertTrue( ! $compiler->write_override_file( 'demo.php', '<?php evil();' ), 'PHP output must be rejected.' );
			$this->assertTrue( ! $compiler->write_override_file( 'demo-id_ID.l10n.php', '<?php return [];' ), 'Executable .l10n.php output must be rejected.' );
			$this->assertTrue( ! $compiler->write_override_file( '../escape.mo', 'x' ), 'Path traversal must be rejected.' );
			$this->assertTrue( '' === $compiler->resolve_override_file( '../escape.mo' ), 'Reader must reject traversal.' );
		} finally {
			$storage->uninstall_cleanup_storage();
			@rmdir( $tmp );
			$GLOBALS['mlbs_test_uploads'] = $orig_uploads;
			if ( null === $orig_docroot ) {
				unset( $_SERVER['DOCUMENT_ROOT'] );
			} else {
				$_SERVER['DOCUMENT_ROOT'] = $orig_docroot;
			}
		}
	}

	public function test_non_writable_directory_and_protection_failure_refuse_writing_private_data(): void {
		$orig_uploads                    = $GLOBALS['mlbs_test_uploads'];
		$orig_docroot                    = $_SERVER['DOCUMENT_ROOT'] ?? null;
		$_SERVER['DOCUMENT_ROOT']        = (string) ( realpath( sys_get_temp_dir() ) ?: sys_get_temp_dir() );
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
			if ( null === $orig_docroot ) {
				unset( $_SERVER['DOCUMENT_ROOT'] );
			} else {
				$_SERVER['DOCUMENT_ROOT'] = $orig_docroot;
			}
		}
	}

	public function test_apache_nginx_iis_multisite_custom_uploads_and_outside_docroot_protection(): void {
		$orig_uploads = $GLOBALS['mlbs_test_uploads'];
		$orig_url     = $GLOBALS['mlbs_test_uploads_url'] ?? 'https://example.com/wp-content/uploads';
		$orig_server  = $_SERVER['SERVER_SOFTWARE'] ?? null;
		$orig_docroot = $_SERVER['DOCUMENT_ROOT'] ?? null;
		$_SERVER['DOCUMENT_ROOT'] = (string) ( realpath( sys_get_temp_dir() ) ?: sys_get_temp_dir() );

		$assert_writers_blocked = function ( LanguageStorage $st, string $context ): void {
			$compiler = new MoCompiler( $st );
			$gettext  = new GettextTranslator( new Settings(), null, $compiler );
			$this->assertSame( '', $st->resolve_override_base_dir( false ), "{$context}: resolve_override_base_dir(false) must return ''." );
			$this->assertSame( '', $st->resolve_override_base_dir( true ), "{$context}: resolve_override_base_dir(true) must return ''." );
			$this->assertTrue( ! $st->write_override_file( 'blocked-id_ID.po', "msgid \"A\"\nmsgstr \"B\"\n" ), "{$context}: write_override_file must fail closed." );
			$bundle = $compiler->write_bundle_atomically( array( 'blocked-id_ID.po' => "msgid \"A\"\nmsgstr \"B\"\n" ) );
			$this->assertTrue( empty( $bundle['ok'] ), "{$context}: write_bundle_atomically must fail closed." );
			$save = $gettext->save_and_compile( 'blocked-dom', 'id_ID', array( array( 'original' => 'Hi', 'translation' => 'Hai' ) ) );
			$this->assertTrue( empty( $save['ok'] ), "{$context}: save_and_compile must fail closed." );
		};

		try {
			// 1. Apache blocked (HTTP 403) -> protected & writable.
			$apache_dir                       = sys_get_temp_dir() . '/mlbs-apache-' . bin2hex( random_bytes( 4 ) );
			mkdir( $apache_dir, 0755, true );
			$GLOBALS['mlbs_test_uploads']     = $apache_dir;
			$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/uploads';
			$GLOBALS['mlbs_test_transients']  = array();
			$_SERVER['SERVER_SOFTWARE']       = 'Apache/2.4.58 (Unix)';

			$apache_ok = new LanguageStorage( static fn( string $u, string $t ): array => array( 'status' => 'blocked', 'code' => 403 ) );
			$st_ok     = $apache_ok->ensure_protected_storage( true, false );
			$this->assertTrue( ! empty( $st_ok['ok'] ) && ! empty( $st_ok['is_effectively_protected'] ) && 'protected' === $st_ok['status'], 'Apache + 403 probe must be marked protected.' );
			$this->assertTrue( $apache_ok->write_override_file( 'apache-id_ID.po', "msgid \"Hello\"\nmsgstr \"Halo\"\n" ), 'Apache blocked storage must permit verified write.' );

			// 2. Apache exposed (HTTP 200) -> fail closed + legacy untouched.
			$apache_legacy = $apache_dir . '/multibasa-languages';
			mkdir( $apache_legacy, 0755, true );
			file_put_contents( $apache_legacy . '/secret-id_ID.po', "msgid \"Secret\"\nmsgstr \"Rahasia\"\n" );
			@unlink( $apache_dir . '/multibasa/languages/apache-id_ID.po' );
			$GLOBALS['mlbs_test_transients'] = array();
			$apache_exposed                  = new LanguageStorage( static fn(): array => array( 'status' => 'exposed', 'code' => 200 ) );
			$st_exp                          = $apache_exposed->ensure_protected_storage( true, true );
			$this->assertSame( 'exposed', $st_exp['status'] ?? '', 'Apache serving 200 OK must report exposed.' );
			$this->assertTrue( empty( $st_exp['ok'] ) && empty( $st_exp['is_effectively_protected'] ), 'Exposed Apache directory must fail closed.' );
			$this->assertTrue( ! file_exists( $apache_dir . '/multibasa/languages/secret-id_ID.po' ), 'Exposed storage must not run legacy migration.' );
			$this->assertTrue( file_exists( $apache_legacy . '/secret-id_ID.po' ), 'Legacy file must remain intact when migration is blocked.' );
			$assert_writers_blocked( $apache_exposed, 'Apache exposed' );

			// 3. Apache inconclusive (markers exist, HTTP probe 302/0 inconclusive) -> MUST FAIL CLOSED (never trust .htaccess alone).
			$GLOBALS['mlbs_test_transients'] = array();
			$apache_inconclusive             = new LanguageStorage( static fn(): array => array( 'status' => 'inconclusive', 'code' => 302 ) );
			$st_ap_inc                       = $apache_inconclusive->ensure_protected_storage( true, true );
			$this->assertSame( 'unverified_apache', $st_ap_inc['status'] ?? '', 'Apache inconclusive probe must report unverified_apache.' );
			$this->assertTrue( empty( $st_ap_inc['ok'] ) && empty( $st_ap_inc['is_effectively_protected'] ), 'Apache inconclusive probe must fail closed.' );
			$this->assertTrue( ! file_exists( $apache_dir . '/multibasa/languages/secret-id_ID.po' ), 'Inconclusive storage must block migration.' );
			$this->assertTrue( file_exists( $apache_legacy . '/secret-id_ID.po' ), 'Legacy file must stay intact on inconclusive Apache probe.' );
			$assert_writers_blocked( $apache_inconclusive, 'Apache inconclusive' );

			// 4. Nginx unverified (inconclusive / not_checked, even if MULTIBASA_NGINX_DENY_CONFIGURED were ignored) -> FAIL CLOSED + snippet instructions.
			$nginx_dir                        = sys_get_temp_dir() . '/mlbs-nginx-site/wp-content/media-' . bin2hex( random_bytes( 4 ) );
			mkdir( $nginx_dir, 0755, true );
			$GLOBALS['mlbs_test_uploads']     = $nginx_dir;
			$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/media/sites/3';
			$GLOBALS['mlbs_test_transients']  = array();
			$_SERVER['SERVER_SOFTWARE']       = 'nginx/1.26.2';

			$nginx_unverified = new LanguageStorage( static fn(): array => array( 'status' => 'inconclusive', 'code' => 0 ) );
			$st_ng_unv        = $nginx_unverified->ensure_protected_storage( true, false );
			$this->assertTrue( empty( $st_ng_unv['ok'] ) && empty( $st_ng_unv['is_effectively_protected'] ), 'Nginx unverified MUST fail closed (ok=false, is_effectively_protected=false).' );
			$this->assertSame( 'unverified_nginx', $st_ng_unv['status'] ?? '', 'Must report unverified_nginx status.' );
			$this->assertTrue( str_contains( (string) $st_ng_unv['nginx_snippet'], 'wp-content/media/sites/3/multibasa' ), 'Nginx snippet must honor custom uploads & multisite URL path.' );
			$assert_writers_blocked( $nginx_unverified, 'Nginx unverified' );

			// 4b. Defining MULTIBASA_NGINX_DENY_CONFIGURED without HTTP probe block must STILL fail closed!
			$nginx_ack_cmd = escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg(
				'define("ABSPATH", ' . var_export( ABSPATH, true ) . ');'
				. 'define("MULTIBASA_NGINX_DENY_CONFIGURED", true);'
				. 'require ' . var_export( __DIR__ . '/fs-stub.php', true ) . ';'
				. 'function wp_upload_dir(){ return ["basedir" => ' . var_export( $nginx_dir, true ) . ', "baseurl" => "https://example.com/wp-content/media/sites/3"]; }'
				. '$_SERVER["DOCUMENT_ROOT"] = sys_get_temp_dir();'
				. '$_SERVER["SERVER_SOFTWARE"] = "nginx/1.26.2";'
				. 'require ABSPATH . "src/Core/LanguageStorage.php";'
				. '$st = (new MultiBasa\\Core\\LanguageStorage(fn() => ["status" => "inconclusive", "code" => 0]))->ensure_protected_storage(true, false);'
				. 'echo (empty($st["ok"]) && empty($st["is_effectively_protected"])) ? "NGINX_ACK_BLOCKED" : "NGINX_ACK_BYPASS";'
			);
			$this->assertSame( 'NGINX_ACK_BLOCKED', trim( (string) shell_exec( $nginx_ack_cmd ) ), 'Nginx constant acknowledgement must NEVER bypass fail-closed HTTP verification.' );

			// 5. Nginx exposed -> fail closed.
			$GLOBALS['mlbs_test_transients'] = array();
			$nginx_exposed                   = new LanguageStorage( static fn(): array => array( 'status' => 'exposed', 'code' => 200 ) );
			$st_ng_exp                       = $nginx_exposed->ensure_protected_storage( true, false );
			$this->assertTrue( empty( $st_ng_exp['ok'] ) && empty( $st_ng_exp['is_effectively_protected'] ) && 'exposed' === $st_ng_exp['status'], 'Exposed Nginx must refuse writing private files.' );
			$assert_writers_blocked( $nginx_exposed, 'Nginx exposed' );

			// 6. Nginx blocked (HTTP 403 verified) -> ok=true & is_effectively_protected=true.
			$GLOBALS['mlbs_test_transients'] = array();
			$nginx_blocked                   = new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) );
			$st_ng_blk                       = $nginx_blocked->ensure_protected_storage( true, false );
			$this->assertTrue( ! empty( $st_ng_blk['ok'] ) && ! empty( $st_ng_blk['is_effectively_protected'] ) && 'protected' === $st_ng_blk['status'], 'Nginx verified with 403 HTTP probe is effectively protected.' );
			$this->assertTrue( $nginx_blocked->write_override_file( 'nginx-id_ID.po', "msgid \"Hi\"\nmsgstr \"Hai\"\n" ), 'Verified Nginx storage must allow write.' );

			// 7. IIS blocked & IIS unverified.
			$_SERVER['SERVER_SOFTWARE']      = 'Microsoft-IIS/10.0';
			$GLOBALS['mlbs_test_transients'] = array();
			$iis_storage                     = new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) );
			$st_iis                          = $iis_storage->ensure_protected_storage( true, false );
			$this->assertSame( 'iis', $st_iis['server_type'] ?? '', 'IIS server detection mismatch.' );
			$this->assertTrue( ! empty( $st_iis['ok'] ) && ! empty( $st_iis['protection_files']['web.config'] ) && ! empty( $st_iis['is_effectively_protected'] ), 'IIS blocked with web.config must verify cleanly.' );

			$GLOBALS['mlbs_test_transients'] = array();
			$iis_unverified                  = new LanguageStorage( static fn(): array => array( 'status' => 'inconclusive', 'code' => 0 ) );
			$st_iis_unv                      = $iis_unverified->ensure_protected_storage( true, false );
			$this->assertTrue( empty( $st_iis_unv['ok'] ) && empty( $st_iis_unv['is_effectively_protected'] ) && 'unverified_iis' === ( $st_iis_unv['status'] ?? '' ), 'IIS with inconclusive probe must fail closed.' );

			// 8. Unknown server -> fail closed (ok=false, is_effectively_protected=false).
			$_SERVER['SERVER_SOFTWARE']      = 'CustomReverseProxy/9.0';
			$GLOBALS['mlbs_test_transients'] = array();
			$unk_storage                     = new LanguageStorage( static fn(): array => array( 'status' => 'inconclusive', 'code' => 0 ) );
			$st_unk                          = $unk_storage->ensure_protected_storage( true, false );
			$this->assertSame( 'unknown', $st_unk['server_type'] ?? '', 'Unknown server type mismatch.' );
			$this->assertSame( 'unverified_server', $st_unk['status'] ?? '', 'Unknown server status mismatch.' );
			$this->assertTrue( empty( $st_unk['ok'] ) && empty( $st_unk['is_effectively_protected'] ), 'Unknown server without HTTP block must fail closed.' );
			$assert_writers_blocked( $unk_storage, 'Unknown server' );

			// 9. CLI without HTTP block and inside docroot -> fail closed.
			unset( $_SERVER['SERVER_SOFTWARE'] );
			$GLOBALS['mlbs_test_transients'] = array();
			$cli_storage                     = new LanguageStorage();
			$st_cli                          = $cli_storage->ensure_protected_storage( false, false );
			$this->assertSame( 'cli', $st_cli['server_type'] ?? '', 'CLI SAPI detection mismatch.' );
			$this->assertSame( 'unverified_cli', $st_cli['status'] ?? '', 'CLI inside docroot without probe must report unverified_cli.' );
			$this->assertTrue( empty( $st_cli['ok'] ) && empty( $st_cli['is_effectively_protected'] ), 'CLI without outside-docroot or blocked probe must fail closed.' );
			$assert_writers_blocked( $cli_storage, 'CLI unverified' );

			// 10. Probe not_checked -> fail closed across status & writers.
			$_SERVER['SERVER_SOFTWARE']      = 'Apache/2.4.58 (Unix)';
			$GLOBALS['mlbs_test_transients'] = array();
			$nc_storage                      = new LanguageStorage( static fn(): array => array( 'status' => 'not_checked', 'code' => 0 ) );
			$st_nc                           = $nc_storage->ensure_protected_storage( false, false );
			$this->assertSame( 'not_checked', $st_nc['http_probe_status'] ?? '', 'Probe status must be not_checked.' );
			$this->assertSame( 'not_checked', $st_nc['status'] ?? '', 'Unprobed Apache status must be not_checked.' );
			$this->assertTrue( empty( $st_nc['ok'] ) && empty( $st_nc['is_effectively_protected'] ), 'Probe not_checked must fail closed.' );
			$assert_writers_blocked( $nc_storage, 'Probe not checked' );

			// 11. Probe error (network timeout / WP_Error / HTTP 5xx / handler exception) -> fail closed.
			$GLOBALS['mlbs_test_transients'] = array();
			$err_storage                     = new LanguageStorage( static fn(): array => array( 'status' => 'error', 'code' => 502, 'error' => 'Bad Gateway timeout' ) );
			$st_err                          = $err_storage->ensure_protected_storage( true, false );
			$this->assertSame( 'error', $st_err['http_probe_status'] ?? '', 'Probe status must be error.' );
			$this->assertSame( 'probe_error', $st_err['status'] ?? '', 'Status must be probe_error.' );
			$this->assertTrue( empty( $st_err['ok'] ) && empty( $st_err['is_effectively_protected'] ) && ! empty( $st_err['errors'] ), 'Probe error must fail closed with clear admin instructions.' );
			$assert_writers_blocked( $err_storage, 'Probe error' );

			$GLOBALS['mlbs_test_transients'] = array();
			$throw_storage                   = new LanguageStorage( static function (): array {
				throw new \RuntimeException( 'Loopback socket failure' );
			} );
			$st_throw                        = $throw_storage->ensure_protected_storage( true, false );
			$this->assertSame( 'error', $st_throw['http_probe_status'] ?? '', 'Thrown probe exception must record error status.' );
			$this->assertTrue( empty( $st_throw['ok'] ) && empty( $st_throw['is_effectively_protected'] ), 'Thrown probe exception must fail closed.' );

			// 12. Direct call to migrate_legacy_files() without verified storage protection must fail closed & preserve legacy files!
			$GLOBALS['mlbs_test_transients'] = array();
			$direct_mig                      = $err_storage->migrate_legacy_files( $apache_legacy, $apache_dir . '/multibasa/languages', true );
			$this->assertSame( 'failed', $direct_mig['status'] ?? '', 'Direct migrate_legacy_files must refuse unverified target.' );
			$this->assertTrue( file_exists( $apache_legacy . '/secret-id_ID.po' ), 'Direct blocked migration must preserve legacy files.' );

			// 12b. Canonical migration consistency: even when storage is VERIFIED, reject arbitrary target or arbitrary source dirs!
			$GLOBALS['mlbs_test_uploads']     = $apache_dir;
			$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/uploads';
			$GLOBALS['mlbs_test_transients']  = array();
			$_SERVER['SERVER_SOFTWARE']       = 'Apache/2.4.58 (Unix)';
			$canon_ok                         = new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) );
			$st_canon                         = $canon_ok->ensure_protected_storage( true, false );
			$this->assertTrue( ! empty( $st_canon['is_effectively_protected'] ), 'Canonical storage must verify before migration checks.' );
			$arb_target = $apache_dir . '/arbitrary-mig-target';
			$arb_source = $apache_dir . '/arbitrary-mig-source';
			mkdir( $arb_target, 0755, true );
			mkdir( $arb_source, 0755, true );
			file_put_contents( $arb_source . '/arb-id_ID.po', "msgid \"Arb\"\nmsgstr \"Arb\"\n" );

			$rej_target = $canon_ok->migrate_legacy_files( $apache_legacy, $arb_target, true );
			$this->assertSame( 'failed', $rej_target['status'] ?? '', 'Arbitrary destination directory must be rejected by migrate_legacy_files().' );
			$this->assertTrue( ! file_exists( $arb_target . '/secret-id_ID.po' ), 'Arbitrary target must remain untouched.' );
			$this->assertTrue( file_exists( $apache_legacy . '/secret-id_ID.po' ), 'Legacy source must stay preserved when arbitrary target rejected.' );

			$rej_source = $canon_ok->migrate_legacy_files( $arb_source, (string) $st_canon['dir'], true );
			$this->assertSame( 'failed', $rej_source['status'] ?? '', 'Arbitrary source directory must be rejected by migrate_legacy_files().' );
			$this->assertTrue( ! file_exists( (string) $st_canon['dir'] . '/arb-id_ID.po' ), 'Canonical target must not ingest arbitrary source.' );

			// 12c. Verify LanguageStorage uses WP_Filesystem exclusively and has zero MLBS_TESTING / raw FS bypasses.
			$src_storage = (string) file_get_contents( ABSPATH . 'src/Core/LanguageStorage.php' );
			$this->assertTrue(
				str_contains( $src_storage, "'sslverify'   => true" ) && ! str_contains( $src_storage, "'sslverify'   => false" ) && ! str_contains( $src_storage, "'sslverify' => false" ),
				'LanguageStorage HTTP probe must enforce sslverify => true.'
			);
			$this->assertTrue(
				! str_contains( $src_storage, 'MLBS_TESTING' )
				&& 0 === preg_match( '/(?<!->|::)\b(file_put_contents|file_get_contents|copy|rename|unlink|rmdir|mkdir|scandir)\s*\(/', $src_storage ),
				'LanguageStorage must contain zero MLBS_TESTING branches or raw filesystem fallbacks.'
			);

			$_SERVER['SERVER_SOFTWARE']      = 'LiteSpeed';
			$GLOBALS['mlbs_test_transients'] = array();
			$ls_inconclusive                 = new LanguageStorage( static fn(): array => array( 'status' => 'inconclusive', 'code' => 0 ) );
			$st_ls_inc                       = $ls_inconclusive->ensure_protected_storage( true, false );
			$this->assertSame( 'litespeed', $st_ls_inc['server_type'] ?? '', 'LiteSpeed detection mismatch.' );
			$this->assertSame( 'unverified_litespeed', $st_ls_inc['status'] ?? '', 'LiteSpeed inconclusive must fail closed.' );
			$this->assertTrue( empty( $st_ls_inc['ok'] ) && empty( $st_ls_inc['is_effectively_protected'] ), 'Unverified LiteSpeed must fail closed.' );

			$GLOBALS['mlbs_test_transients'] = array();
			$ls_ok                           = new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 404 ) );
			$st_ls_ok                        = $ls_ok->ensure_protected_storage( true, false );
			$this->assertTrue( ! empty( $st_ls_ok['ok'] ) && ! empty( $st_ls_ok['is_effectively_protected'] ), 'LiteSpeed with verified 404 HTTP block must pass.' );

			$GLOBALS['mlbs_test_transients'] = array();
			$tls_unverified                  = new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403, 'ssl_verified' => false ) );
			$st_tls_fail                     = $tls_unverified->ensure_protected_storage( true, false );
			$this->assertSame( 'probe_error', $st_tls_fail['status'] ?? '', 'Unverified TLS probe must fail as probe_error even if HTTP 403 payload claims blocked.' );
			$this->assertTrue( empty( $st_tls_fail['ok'] ) && empty( $st_tls_fail['is_effectively_protected'] ), 'Unverified TLS response must never grant storage access.' );
			$assert_writers_blocked( $tls_unverified, 'Unverified TLS' );

			// 13. Truly non-public outside document root uploads directory (verified DOCUMENT_ROOT + no public URL mapping).
			$outside_root                    = sys_get_temp_dir() . '/mlbs-outside-parent-' . bin2hex( random_bytes( 4 ) );
			$outside_dir                     = $outside_root . '/uploads-outside';
			$doc_inside_dir                  = $outside_root . '/public_html';
			mkdir( $outside_dir, 0755, true );
			mkdir( $doc_inside_dir, 0755, true );
			$_SERVER['DOCUMENT_ROOT']         = $doc_inside_dir;
			$GLOBALS['mlbs_test_uploads']     = $outside_dir;
			$GLOBALS['mlbs_test_uploads_url'] = '';
			$GLOBALS['mlbs_test_transients']  = array();
			$_SERVER['SERVER_SOFTWARE']       = 'nginx/1.26.2';
			$out_storage                      = new LanguageStorage();
			$st_out                           = $out_storage->ensure_protected_storage( false, false );
			$this->assertTrue( ! empty( $st_out['ok'] ) && ! empty( $st_out['outside_docroot'] ) && ! empty( $st_out['is_effectively_protected'] ), 'Unmapped outside-docroot uploads must be recognized as protected.' );
			$this->assertTrue( $out_storage->write_override_file( 'outside-id_ID.po', "msgid \"Out\"\nmsgstr \"Luar\"\n" ), 'Outside-docroot storage must allow verified writes.' );

			// 14a. Outside DOCUMENT_ROOT WITH a public baseurl (e.g. Bedrock / Nginx alias) MUST NOT bypass HTTP probing!
			$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/custom-uploads';
			$GLOBALS['mlbs_test_transients']  = array();
			$alias_unverified                 = new LanguageStorage( static fn(): array => array( 'status' => 'inconclusive', 'code' => 0 ) );
			$st_alias                         = $alias_unverified->ensure_protected_storage( true, false );
			$this->assertTrue( empty( $st_alias['outside_docroot'] ) && empty( $st_alias['ok'] ) && empty( $st_alias['is_effectively_protected'] ), 'Publicly URL-mapped uploads outside DOCUMENT_ROOT must require verified HTTP denial.' );

			// 14b. Missing DOCUMENT_ROOT (even when uploads are outside ABSPATH) MUST NEVER infer HTTP privacy from ABSPATH!
			unset( $_SERVER['DOCUMENT_ROOT'] );
			$GLOBALS['mlbs_test_uploads']     = $outside_dir;
			$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/app/uploads';
			$GLOBALS['mlbs_test_transients']  = array();
			$no_docroot                       = new LanguageStorage( static fn(): array => array( 'status' => 'inconclusive', 'code' => 0 ) );
			$st_nodoc                         = $no_docroot->ensure_protected_storage( true, false );
			$this->assertTrue( empty( $st_nodoc['outside_docroot'] ) && empty( $st_nodoc['ok'] ) && empty( $st_nodoc['is_effectively_protected'] ), 'Missing DOCUMENT_ROOT must never infer HTTP privacy from ABSPATH.' );
			$assert_writers_blocked( $no_docroot, 'Missing DOCUMENT_ROOT' );

			// 14c. Static guard: zero ABSPATH privacy heuristics in LanguageStorage and zero WP_PLUGIN_DIR / literal wp-content/plugins in resolvers.
			$this->assertTrue( ! str_contains( $src_storage, 'realpath( ABSPATH )' ), 'LanguageStorage must never call realpath( ABSPATH ).' );
			$lcr_src = (string) file_get_contents( ABSPATH . 'src/Compat/LanguageConfigReader.php' );
			$this->assertTrue( ! str_contains( $lcr_src, 'WP_PLUGIN_DIR' ), 'LanguageConfigReader must resolve plugins via plugin_dir_path(), not WP_PLUGIN_DIR.' );
			$gt_src = (string) file_get_contents( ABSPATH . 'src/Integrations/GettextTranslator.php' );
			$this->assertTrue( ! str_contains( $gt_src, "ABSPATH . 'wp-content/plugins'" ), 'GettextTranslator must not hardcode ABSPATH wp-content/plugins.' );
		} finally {
			$GLOBALS['mlbs_test_uploads']     = $orig_uploads;
			$GLOBALS['mlbs_test_uploads_url'] = $orig_url;
			if ( null === $orig_server ) {
				unset( $_SERVER['SERVER_SOFTWARE'] );
			} else {
				$_SERVER['SERVER_SOFTWARE'] = $orig_server;
			}
			if ( null === $orig_docroot ) {
				unset( $_SERVER['DOCUMENT_ROOT'] );
			} else {
				$_SERVER['DOCUMENT_ROOT'] = $orig_docroot;
			}
		}
	}

	public function test_atomic_bundle_temp_cleanup_official_zip_filter_and_uninstall_scope(): void {
		$orig_uploads                    = $GLOBALS['mlbs_test_uploads'];
		$orig_docroot                    = $_SERVER['DOCUMENT_ROOT'] ?? null;
		$_SERVER['DOCUMENT_ROOT']        = (string) ( realpath( sys_get_temp_dir() ) ?: sys_get_temp_dir() );
		$base_tmp                        = sys_get_temp_dir() . '/mlbs-atomic-' . bin2hex( random_bytes( 4 ) );
		$GLOBALS['mlbs_test_uploads']    = $base_tmp;
		$GLOBALS['mlbs_test_transients'] = array();
		mkdir( $base_tmp, 0755, true );

		try {
			$storage  = new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) );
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
			if ( null === $orig_docroot ) {
				unset( $_SERVER['DOCUMENT_ROOT'] );
			} else {
				$_SERVER['DOCUMENT_ROOT'] = $orig_docroot;
			}
		}
	}

	public function test_legacy_storage_protection_conflicts_disk_full_symlinks_and_multisite(): void {
		$orig_uploads = $GLOBALS['mlbs_test_uploads'];
		$orig_url     = $GLOBALS['mlbs_test_uploads_url'] ?? 'https://example.com/wp-content/uploads';
		$orig_docroot = $_SERVER['DOCUMENT_ROOT'] ?? null;
		$root_tmp     = sys_get_temp_dir() . '/mlbs-t3-' . bin2hex( random_bytes( 4 ) );
		mkdir( $root_tmp, 0755, true );
		$_SERVER['DOCUMENT_ROOT'] = (string) ( realpath( $root_tmp ) ?: $root_tmp );

		try {
			// 1. Legacy directory absent -> not_needed & clean.
			$u_absent                     = $root_tmp . '/absent';
			mkdir( $u_absent, 0755, true );
			$GLOBALS['mlbs_test_uploads'] = $u_absent;
			$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/uploads';
			$GLOBALS['mlbs_test_transients']  = array();
			$st_absent                    = ( new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) ) )->ensure_protected_storage( true, true );
			$this->assertTrue( empty( $st_absent['legacy_protection']['exists'] ), 'Missing legacy dir must report exists=false.' );
			$this->assertSame( 'not_needed', $st_absent['legacy_protection']['status'] ?? '', 'Missing legacy dir must report not_needed.' );
			$this->assertTrue( ! empty( $st_absent['legacy_protection']['is_effectively_protected'] ), 'Missing legacy dir check must not fail protection.' );

			// 2. Destination protected (403), legacy dir HTTP-exposed (200 OK):
			// Must protect legacy markers, NEVER mark legacy safe, halt auto-migration, offer explicit opt-in migration, and keep readers isolated from legacy!
			$u_exp                         = $root_tmp . '/legacy-exposed';
			$u_exp_leg                     = $u_exp . '/multibasa-languages';
			mkdir( $u_exp_leg, 0755, true );
			file_put_contents( $u_exp_leg . '/theme-id_ID.po', "msgid \"Home\"\nmsgstr \"Beranda\"\n" );
			file_put_contents( $u_exp_leg . '/short-id_ID.mo', 'TOO_SHORT' );
			file_put_contents( $u_exp_leg . '/php-id_ID.po', "<?php echo 1;\nmsgid \"X\"\nmsgstr \"Y\"\n" );
			$GLOBALS['mlbs_test_uploads']    = $u_exp;
			$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/uploads';
			$GLOBALS['mlbs_test_transients']  = array();
			if ( function_exists( 'delete_option' ) ) {
				delete_option( LanguageStorage::MIGRATION_OPTION );
			}

			$split_storage = new LanguageStorage(
				static fn(): array => array( 'status' => 'blocked', 'code' => 403 ),
				static fn(): array => array( 'status' => 'exposed', 'code' => 200 )
			);
			$st_split = $split_storage->ensure_protected_storage( true, true );
			$this->assertTrue( ! empty( $st_split['ok'] ) && ! empty( $st_split['is_effectively_protected'] ), 'Protected primary dir must verify ok.' );
			$this->assertTrue( ! empty( $st_split['legacy_protection']['exists'] ), 'Legacy folder existence must be detected.' );
			$this->assertSame( 'exposed', $st_split['legacy_protection']['status'] ?? '', 'HTTP 200 legacy dir must report exposed.' );
			$this->assertTrue( empty( $st_split['legacy_protection']['is_effectively_protected'] ), 'Exposed legacy dir must NEVER report is_effectively_protected=true.' );
			$this->assertTrue( file_exists( $u_exp_leg . '/.htaccess' ) && file_exists( $u_exp_leg . '/web.config' ) && file_exists( $u_exp_leg . '/index.php' ), 'Legacy folder must also receive server deny markers.' );
			$this->assertTrue( ! empty( $st_split['can_migrate_to_protected'] ), 'Protected primary dir must expose explicit migration option for exposed legacy.' );
			$this->assertSame( 'legacy_unprotected', $st_split['migration']['status'] ?? '', 'Automatic migration must halt when legacy source is unprotected.' );
			$this->assertTrue( ! file_exists( $u_exp . '/multibasa/languages/theme-id_ID.po' ), 'Auto-migration must not proceed silently while legacy is exposed.' );
			$this->assertSame( '', $split_storage->resolve_override_file( 'theme-id_ID.po' ), 'Readers must never read directly from legacy directory.' );

			// Explicit admin opt-in migration ($allow_exposed_source=true) copies valid files & rejects <28B .mo + PHP-in-.po without deleting source.
			$exp_mig = $split_storage->migrate_legacy_files( $u_exp_leg, (string) $st_split['dir'], true, true );
			$this->assertSame( 'partial', $exp_mig['status'] ?? '', 'Valid .po migrates while invalid .mo/.po fail cleanly.' );
			$this->assertSame( 1, (int) ( $exp_mig['migrated_count'] ?? 0 ), 'Exactly 1 valid .po file must migrate.' );
			$this->assertSame( 2, (int) ( $exp_mig['failed_count'] ?? 0 ), 'Truncated .mo and PHP-tagged .po must both be rejected.' );
			$this->assertTrue( file_exists( $u_exp . '/multibasa/languages/theme-id_ID.po' ) && ! file_exists( $u_exp . '/multibasa/languages/short-id_ID.mo' ) && ! file_exists( $u_exp . '/multibasa/languages/php-id_ID.po' ), 'Only validated catalog copies may exist in canonical target.' );

			// 3. First migration -> Second idempotent run -> Conflict preservation & corrupt-target repair -> Symlink rejection -> Oversize / Disk-full fail-safe.
			$u_mig     = $root_tmp . '/mig-matrix';
			$u_mig_leg = $u_mig . '/multibasa-languages';
			mkdir( $u_mig_leg, 0755, true );
			$mo_valid  = ( new MoCompiler() )->compile_mo( array( array( 'original' => 'Yes', 'translation' => 'Ya' ) ) );
			$po_first  = "msgid \"Open\"\nmsgstr \"Buka\"\n";
			file_put_contents( $u_mig_leg . '/app-id_ID.po', $po_first );
			file_put_contents( $u_mig_leg . '/app-id_ID.mo', $mo_valid );
			$GLOBALS['mlbs_test_uploads']    = $u_mig;
			$GLOBALS['mlbs_test_transients'] = array();
			if ( function_exists( 'delete_option' ) ) {
				delete_option( LanguageStorage::MIGRATION_OPTION );
			}

			$mig_storage = new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) );
			$first_res   = $mig_storage->ensure_protected_storage( true, true );
			$this->assertSame( 'completed', $first_res['migration']['status'] ?? '', 'First verified migration must succeed cleanly.' );
			$this->assertSame( 2, (int) ( $first_res['migration']['migrated_count'] ?? 0 ), 'Both .po and valid >=28B .mo must migrate on first run.' );

			// Idempotent second run.
			$second_res = $mig_storage->migrate_legacy_files( $u_mig_leg, (string) $first_res['dir'], false, false );
			$this->assertSame( 'completed', $second_res['status'] ?? '', 'Second unforced migration must remain idempotent.' );

			// Conflict test: target edited to newer valid catalog -> preserve_target keeps edited version; corrupt target -> repaired!
			$edited_po = "msgid \"Open\"\nmsgstr \"Buka Editor Baru\"\n";
			file_put_contents( $first_res['dir'] . '/app-id_ID.po', $edited_po );
			file_put_contents( $first_res['dir'] . '/app-id_ID.mo', 'CORRUPT' );
			$conflict_res = $mig_storage->migrate_legacy_files( $u_mig_leg, (string) $first_res['dir'], true, false, 'preserve_target' );
			$this->assertSame( 'completed', $conflict_res['status'] ?? '', 'Conflict preservation + corrupt target repair must complete cleanly.' );
			$this->assertSame( $edited_po, file_get_contents( $first_res['dir'] . '/app-id_ID.po' ), 'Conflict preserve_target must keep newer valid edits.' );
			$this->assertSame( $mo_valid, file_get_contents( $first_res['dir'] . '/app-id_ID.mo' ), 'Corrupt canonical .mo must be repaired from verified legacy.' );

			// Symlink file inside legacy dir must fail & never copy target content.
			$outside_secret = $root_tmp . '/secret-outside.txt';
			file_put_contents( $outside_secret, "msgid \"Secret\"\nmsgstr \"Bocor\"\n" );
			if ( function_exists( 'symlink' ) && @symlink( $outside_secret, $u_mig_leg . '/sym-id_ID.po' ) ) {
				$sym_res = $mig_storage->migrate_legacy_files( $u_mig_leg, (string) $first_res['dir'], true, false );
				$this->assertTrue( (int) ( $sym_res['failed_count'] ?? 0 ) >= 1 && ! file_exists( $first_res['dir'] . '/sym-id_ID.po' ), 'Symlink file in legacy directory must be rejected and logged.' );
				@unlink( $u_mig_leg . '/sym-id_ID.po' );
			}

			// Simulate oversized file limit + disk-full truncated copy failure + read-only destination.
			$oversize_po = "msgid \"Oversize\"\nmsgstr \"" . str_repeat( 'X', 2048 ) . "\"\n";
			file_put_contents( $u_mig_leg . '/oversize-id_ID.po', $oversize_po );
			$size_cap_cb = static fn(): int => 1024;
			if ( function_exists( 'add_filter' ) ) {
				add_filter( 'multibasa_max_catalog_file_bytes', $size_cap_cb );
			}
			$cap_res = $mig_storage->migrate_legacy_files( $u_mig_leg, (string) $first_res['dir'], true, false );
			if ( function_exists( 'remove_filter' ) ) {
				remove_filter( 'multibasa_max_catalog_file_bytes', $size_cap_cb );
			}
			$this->assertTrue( (int) ( $cap_res['failed_count'] ?? 0 ) >= 1 && ! file_exists( $first_res['dir'] . '/oversize-id_ID.po' ), 'Oversized legacy file must be rejected cleanly without deletion.' );
			@unlink( $u_mig_leg . '/oversize-id_ID.po' );

			$orig_wp_fs = $GLOBALS['wp_filesystem'] ?? null;
			file_put_contents( $u_mig_leg . '/diskfull-id_ID.po', "msgid \"Full\"\nmsgstr \"Penuh\"\n" );
			$GLOBALS['wp_filesystem'] = new class() extends \Mlbs_Test_WP_Filesystem {
				public function copy( string $s, string $d, bool $overwrite = false, int|false $mode = false ): bool {
					if ( str_contains( $s, 'diskfull-id_ID.po' ) ) {
						// Simulate ENOSPC truncated write on stage.
						file_put_contents( $d, 'PARTIAL' );
						return true;
					}
					return copy( $s, $d );
				}
			};
			$diskfull_res = $mig_storage->migrate_legacy_files( $u_mig_leg, (string) $first_res['dir'], true, false );
			$GLOBALS['wp_filesystem'] = $orig_wp_fs;
			$this->assertTrue( (int) ( $diskfull_res['failed_count'] ?? 0 ) >= 1, 'Disk-full truncated copy must fail checksum/length verification.' );
			$this->assertTrue( ! file_exists( $first_res['dir'] . '/diskfull-id_ID.po' ), 'Broken target must never be promoted on disk-full copy.' );
			$this->assertTrue( empty( glob( $first_res['dir'] . '/.mlbs-migrate-*' ) ), 'Temporary staging files must be cleaned up after disk-full failure.' );
			$this->assertTrue( file_exists( $u_mig_leg . '/diskfull-id_ID.po' ), 'Legacy file must remain intact after disk-full failure.' );
			@unlink( $u_mig_leg . '/diskfull-id_ID.po' );

			@chmod( $first_res['dir'], 0555 );
			if ( ! is_writable( $first_res['dir'] ) ) {
				$ro_mig = $mig_storage->migrate_legacy_files( $u_mig_leg, (string) $first_res['dir'], true, false );
				$this->assertSame( 'failed', $ro_mig['status'] ?? '', 'Read-only destination during migration must fail closed.' );
				$this->assertTrue( file_exists( $u_mig_leg . '/app-id_ID.po' ), 'Legacy files must never be lost on permission-denied failure.' );
				@chmod( $first_res['dir'], 0755 );
			}

			// Symlink legacy directory + `..` traversal spoof on outside-docroot.
			$u_sym = $root_tmp . '/sym-parent';
			mkdir( $u_sym, 0755, true );
			$real_sub = $root_tmp . '/sym-target';
			mkdir( $real_sub, 0755, true );
			if ( function_exists( 'symlink' ) && @symlink( $real_sub, $u_sym . '/multibasa-languages' ) ) {
				$GLOBALS['mlbs_test_uploads']    = $u_sym;
				$GLOBALS['mlbs_test_transients'] = array();
				$st_sym                          = ( new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) ) )->ensure_protected_storage( true, true );
				$this->assertSame( 'unsafe_path', $st_sym['legacy_protection']['status'] ?? '', 'Symlinked legacy directory must fail as unsafe_path.' );
				@unlink( $u_sym . '/multibasa-languages' );
			}
			$spoof_dir = $root_tmp . '/outside-spoof-' . bin2hex( random_bytes( 2 ) ) . '/../inside-docroot';
			mkdir( $root_tmp . '/inside-docroot', 0755, true );
			$GLOBALS['mlbs_test_uploads']    = $spoof_dir;
			$GLOBALS['mlbs_test_transients'] = array();
			$st_spoof                        = ( new LanguageStorage( static fn(): array => array( 'status' => 'inconclusive', 'code' => 0 ) ) )->ensure_protected_storage( true, false );
			$this->assertTrue( empty( $st_spoof['outside_docroot'] ) && empty( $st_spoof['ok'] ), 'Traversal spoof inside-docroot must never pass outside_docroot check.' );

			// 4. Truly non-public outside document root legacy + destination migration.
			$u_out_parent = sys_get_temp_dir() . '/mlbs-real-outside-' . bin2hex( random_bytes( 3 ) );
			$u_out_leg    = $u_out_parent . '/uploads';
			mkdir( $u_out_leg . '/multibasa-languages', 0755, true );
			file_put_contents( $u_out_leg . '/multibasa-languages/out-id_ID.po', "msgid \"Out\"\nmsgstr \"Luar\"\n" );
			$GLOBALS['mlbs_test_uploads']     = $u_out_leg;
			$GLOBALS['mlbs_test_uploads_url'] = '';
			$GLOBALS['mlbs_test_transients']  = array();
			if ( function_exists( 'delete_option' ) ) {
				delete_option( LanguageStorage::MIGRATION_OPTION );
			}
			$st_out_mig = ( new LanguageStorage() )->ensure_protected_storage( false, true );
			$this->assertTrue( ! empty( $st_out_mig['legacy_protection']['outside_docroot'] ) && ! empty( $st_out_mig['legacy_protection']['is_effectively_protected'] ), 'Legacy dir outside docroot must verify cleanly.' );
			$this->assertTrue( file_exists( $u_out_leg . '/multibasa/languages/out-id_ID.po' ), 'Outside-docroot legacy migration must copy verified files cleanly.' );

			// 5. Multisite blog uploads isolation (`sites/2/multibasa-languages` -> `sites/2/multibasa/languages`).
			$u_site2 = $root_tmp . '/uploads/sites/2';
			mkdir( $u_site2 . '/multibasa-languages', 0755, true );
			file_put_contents( $u_site2 . '/multibasa-languages/blog2-ja.po', "msgid \"Hi\"\nmsgstr \"こんにちは\"\n" );
			$GLOBALS['mlbs_test_uploads']     = $u_site2;
			$GLOBALS['mlbs_test_uploads_url'] = 'https://example.com/wp-content/uploads/sites/2';
			$GLOBALS['mlbs_test_transients']  = array();
			if ( function_exists( 'delete_option' ) ) {
				delete_option( LanguageStorage::MIGRATION_OPTION );
			}
			$st_ms2 = ( new LanguageStorage( static fn(): array => array( 'status' => 'blocked', 'code' => 403 ) ) )->ensure_protected_storage( true, true );
			$this->assertTrue( str_ends_with( str_replace( '\\', '/', (string) $st_ms2['dir'] ), '/sites/2/multibasa/languages' ), 'Multisite site 2 storage path must stay isolated.' );
			$this->assertTrue( file_exists( $u_site2 . '/multibasa/languages/blog2-ja.po' ), 'Multisite site 2 legacy catalog must migrate into site 2 storage.' );
		} finally {
			$GLOBALS['mlbs_test_uploads']     = $orig_uploads;
			$GLOBALS['mlbs_test_uploads_url'] = $orig_url;
			if ( null === $orig_docroot ) {
				unset( $_SERVER['DOCUMENT_ROOT'] );
			} else {
				$_SERVER['DOCUMENT_ROOT'] = $orig_docroot;
			}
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
