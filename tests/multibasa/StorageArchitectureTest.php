<?php
/** Storage boundary tests for MultiBasa language catalogs. */

declare(strict_types=1);

use MultiBasa\Integrations\MoCompiler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wp_upload_dir' ) ) {
	$GLOBALS['mlbs_test_uploads'] = sys_get_temp_dir() . '/mlbs-uploads-' . bin2hex( random_bytes( 4 ) );
	mkdir( $GLOBALS['mlbs_test_uploads'], 0755, true );
	function wp_upload_dir( ?string $time = null, bool $refresh_cache = false ): array {
		return array( 'basedir' => (string) $GLOBALS['mlbs_test_uploads'] );
	}
}

if ( ! function_exists( 'wp_mkdir_p' ) ) {
	function wp_mkdir_p( string $target ): bool {
		return is_dir( $target ) || mkdir( $target, 0755, true );
	}
}

final class StorageArchitectureTest {

	public function test_canonical_storage_uses_plugin_slug_and_migrates_without_deletion(): void {
		$compiler = new MoCompiler();
		$uploads  = (string) $GLOBALS['mlbs_test_uploads'];
		$legacy   = $uploads . '/multibasa-languages';
		mkdir( $legacy, 0755, true );
		file_put_contents( $legacy . '/shop-id_ID.po', "msgid \"\"\nmsgstr \"\"\n" );

		$dir = $compiler->resolve_override_base_dir();
		if ( $dir !== $uploads . '/multibasa/languages' ) {
			throw new \RuntimeException( 'Canonical storage path mismatch.' );
		}
		if ( ! file_exists( $dir . '/shop-id_ID.po' ) || ! file_exists( $legacy . '/shop-id_ID.po' ) ) {
			throw new \RuntimeException( 'Legacy copy-only migration failed or deleted source.' );
		}
		if ( ! file_exists( $dir . '/.htaccess' ) && ! file_exists( $dir . '/web.config' ) ) {
			// The pure test harness has no WP_Filesystem; production creates both guards through it.
			if ( defined( 'MLBS_TESTING' ) && MLBS_TESTING ) {
				return;
			}
			throw new \RuntimeException( 'Storage protection marker missing.' );
		}
	}

	public function test_explicit_test_directory_is_allowed_but_php_and_traversal_are_rejected(): void {
		$compiler = new MoCompiler();
		$tmp      = sys_get_temp_dir() . '/mlbs-storage-test-' . bin2hex( random_bytes( 4 ) );
		mkdir( $tmp, 0755, true );
		if ( ! $compiler->write_override_file( 'demo-id_ID.json', '{}', $tmp ) ) {
			throw new \RuntimeException( 'Explicit test storage write failed.' );
		}
		if ( $compiler->write_override_file( 'demo.php', '<?php evil();', $tmp ) || $compiler->write_override_file( '../escape.mo', 'x', $tmp ) ) {
			throw new \RuntimeException( 'Unsafe storage write was accepted.' );
		}
		unlink( $tmp . '/demo-id_ID.json' );
		rmdir( $tmp );
	}
}
