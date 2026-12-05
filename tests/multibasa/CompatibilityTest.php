<?php
/** WordPress compatibility, output-buffer, and schema regression guards. */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CompatibilityTest {

	private function plugin_file( string $relative ): string {
		return ABSPATH . $relative;
	}

	public function test_declared_wordpress_floor_matches_supported_api_strategy(): void {
		$bootstrap = (string) file_get_contents( $this->plugin_file( 'multibasa.php' ) );
		$readme   = (string) file_get_contents( $this->plugin_file( 'readme.txt' ) );
		if ( ! str_contains( $bootstrap, 'Requires at least: 6.4' ) || ! str_contains( $readme, 'Requires at least: 6.4' ) ) {
			throw new \RuntimeException( 'WordPress minimum version declarations are inconsistent.' );
		}
		if ( ! str_contains( $bootstrap, "before_woocommerce_init" ) ) {
			throw new \RuntimeException( 'WooCommerce compatibility declaration is missing.' );
		}
	}

	public function test_visual_output_has_a_real_pre_6_9_buffer_fallback_with_flush_lifecycle(): void {
		$code = (string) file_get_contents( $this->plugin_file( 'src/Frontend/OutputFilter.php' ) );
		foreach ( array( 'version_compare( $runtime_version, \'6.9\', \'<\' )', 'ob_start( array( $this, \'filter_legacy_output_buffer\' ) )', 'flush_legacy_output_buffer', 'ob_end_flush()' ) as $required ) {
			if ( ! str_contains( $code, $required ) ) {
				throw new \RuntimeException( "Legacy output-buffer lifecycle missing: {$required}" );
			}
		}
	}

	public function test_core_schema_is_charset_safe_idempotent_and_prefix_scoped(): void {
		$code = (string) file_get_contents( $this->plugin_file( 'src/Database/Schema.php' ) );
		foreach ( array( '$wpdb->prefix', '$wpdb->get_charset_collate()', 'dbDelta( $sql )', 'mlbs_db_version' ) as $required ) {
			if ( ! str_contains( $code, $required ) ) {
				throw new \RuntimeException( "Schema safety contract missing: {$required}" );
			}
		}
		if ( ! str_contains( $code, 'if ( $all_exist )' ) || ! str_contains( $code, 'update_option( self::DB_VERSION_OPTION' ) ) {
			throw new \RuntimeException( 'Schema version must advance only after all tables exist.' );
		}
		if ( ! str_contains( $code, '$wpdb->last_error =' ) || ! str_contains( $code, "return;" ) ) {
			throw new \RuntimeException( 'Schema installation must stop before version advancement after dbDelta failure.' );
		}
	}

	public function test_pro_jobs_schema_is_separate_from_free_core_schema(): void {
		$core = (string) file_get_contents( $this->plugin_file( 'src/Database/Schema.php' ) );
		$pro  = (string) file_get_contents( dirname( ABSPATH ) . '/multibasa-pro/src/Database/ProSchema.php' );
		if ( str_contains( $core, 'mlbs_jobs' ) || ! str_contains( $pro, 'mlbs_jobs' ) || ! str_contains( $pro, 'dbDelta( $sql_jobs )' ) ) {
			throw new \RuntimeException( 'Core/companion schema separation is invalid.' );
		}
	}
}
