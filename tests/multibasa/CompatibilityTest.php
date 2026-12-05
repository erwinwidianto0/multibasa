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
		foreach (
			array(
				'supports_core_template_enhancement_buffer',
				'start_legacy_output_buffer',
				'flush_legacy_output_buffer',
				'filter_legacy_output_buffer',
				'register_component_visual_fallbacks',
				'is_own_top_output_buffer',
				'PHP_OUTPUT_HANDLER_FLUSHABLE',
				'PHP_OUTPUT_HANDLER_CLEAN',
				'ob_end_flush()',
			) as $required
		) {
			if ( ! str_contains( $code, $required ) ) {
				throw new \RuntimeException( "Legacy output-buffer lifecycle missing: {$required}" );
			}
		}

		// Exercise actual runtime PHP OB lifecycle safely inside an isolated harness buffer.
		$ref_of = new \ReflectionClass( '\\MultiBasa\\Frontend\\OutputFilter' );
		/** @var \MultiBasa\Frontend\OutputFilter $of */
		$of = $ref_of->newInstanceWithoutConstructor();

		$prop_map = $ref_of->getProperty( 'active_visual_map' );
		$prop_map->setAccessible( true );
		$prop_map->setValue( $of, array( 'Hello Theme' => 'Halo Tema' ) );

		$start_m = $ref_of->getMethod( 'start_legacy_output_buffer' );
		$start_m->setAccessible( true );

		// 1. Version availability detection without assuming 6.9 hook exists on 6.4–6.8.
		global $wp_version;
		$orig_wp_ver = $wp_version ?? null;
		try {
			foreach ( array( '6.4', '6.5.5', '6.8.2' ) as $old_ver ) {
				$wp_version = $old_ver;
				if ( $of->supports_core_template_enhancement_buffer() ) {
					throw new \RuntimeException( "WP {$old_ver} must not claim core template enhancement buffer support." );
				}
			}
			$wp_version = '6.9';
			if ( $of->supports_core_template_enhancement_buffer() ) {
				throw new \RuntimeException( 'Core 6.9 buffer must not claim active when core helper functions are absent.' );
			}
		} finally {
			if ( null === $orig_wp_ver ) {
				unset( $wp_version );
			} else {
				$wp_version = $orig_wp_ver;
			}
		}

		// 2. Capture wrapper simulating server/parent buffer + normal MultiBasa flush + level restoration.
		$base_level = ob_get_level();
		ob_start();
		try {
			$started = $start_m->invoke( $of );
			if ( true !== $started ) {
				throw new \RuntimeException( 'Legacy buffer failed to start cleanly.' );
			}
			// Calling start twice must be idempotent without stacking a duplicate buffer.
			$start_m->invoke( $of );
			if ( ob_get_level() !== $base_level + 2 ) {
				throw new \RuntimeException( 'Duplicate legacy buffer must not be stacked.' );
			}
			echo '<html><body><header>Hello Theme</header></body></html>';
			$of->flush_legacy_output_buffer();
			$state_after = $of->get_output_buffer_state();
			if ( ! empty( $state_after['legacy_buffer_active'] ) || ob_get_level() !== $base_level + 1 ) {
				throw new \RuntimeException( 'flush_legacy_output_buffer must flush only its own buffer and preserve outer buffer.' );
			}
			$captured = (string) ob_get_clean();
		} catch ( \Throwable $e ) {
			while ( ob_get_level() > $base_level ) {
				ob_end_clean();
			}
			throw $e;
		}
		if ( ! str_contains( $captured, '<header>Halo Tema</header>' ) ) {
			throw new \RuntimeException( 'Legacy output buffer failed to translate rendered theme HTML: ' . $captured );
		}
		if ( ob_get_level() !== $base_level ) {
			throw new \RuntimeException( 'OB level leaked after normal flush lifecycle.' );
		}

		// 3. Nested theme/plugin buffer left above MultiBasa must NOT be prematurely closed by flush_legacy_output_buffer().
		ob_start();
		try {
			$start_m->invoke( $of );
			echo '<main>Hello Theme</main>';
			ob_start();
			echo '<span>Nested Child</span>';
			$of->flush_legacy_output_buffer(); // Must refuse to close child buffer!
			$st_nested = $of->get_output_buffer_state();
			if ( empty( $st_nested['legacy_buffer_active'] ) || ob_get_level() !== $base_level + 3 ) {
				throw new \RuntimeException( 'flush_legacy_output_buffer must not close another plugin/theme child buffer.' );
			}
			ob_end_flush(); // Theme closes its own child buffer cleanly.
			$of->flush_legacy_output_buffer();
			$nested_out = (string) ob_get_clean();
		} catch ( \Throwable $e ) {
			while ( ob_get_level() > $base_level ) {
				ob_end_clean();
			}
			throw $e;
		}
		if ( ! str_contains( $nested_out, '<main>Halo Tema</main><span>Nested Child</span>' ) || ob_get_level() !== $base_level ) {
			throw new \RuntimeException( 'Nested child buffer output corrupted or level leaked.' );
		}

		// 4. Clean/error phase must never corrupt discarded buffers or keep stale active flags.
		$start_m->invoke( $of );
		echo '<div>Partial Fatal Buffer</div>';
		ob_end_clean();
		$st_cleaned = $of->get_output_buffer_state();
		if ( ! empty( $st_cleaned['legacy_buffer_active'] ) || ob_get_level() !== $base_level ) {
			throw new \RuntimeException( 'Cleaned legacy buffer must clear state and leave base OB level intact.' );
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
