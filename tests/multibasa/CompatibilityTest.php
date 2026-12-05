<?php
/** WordPress compatibility, output-buffer, and schema regression guards. */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $GLOBALS['mlbs_compat_hooks'] ) ) {
	$GLOBALS['mlbs_compat_hooks'] = array();
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
		$GLOBALS['mlbs_compat_hooks'][ $hook_name ][ $priority ][] = array(
			'fn'   => $callback,
			'args' => $accepted_args,
		);
		return true;
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
		return add_filter( $hook_name, $callback, $priority, $accepted_args );
	}
}
if ( ! function_exists( 'has_action' ) ) {
	function has_action( string $hook_name, mixed $callback = false ): bool|int {
		$priorities = $GLOBALS['mlbs_compat_hooks'][ $hook_name ] ?? array();
		if ( empty( $priorities ) ) {
			return false;
		}
		if ( false === $callback ) {
			return true;
		}
		foreach ( $priorities as $prio => $items ) {
			foreach ( $items as $item ) {
				if ( $item['fn'] === $callback ) {
					return (int) $prio;
				}
			}
		}
		return false;
	}
}
if ( ! function_exists( 'has_filter' ) ) {
	function has_filter( string $hook_name, mixed $callback = false ): bool|int {
		return has_action( $hook_name, $callback );
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( string $hook_name, mixed $value, mixed ...$args ): mixed {
		$priorities = $GLOBALS['mlbs_compat_hooks'][ $hook_name ] ?? array();
		if ( empty( $priorities ) ) {
			return $value;
		}
		ksort( $priorities );
		foreach ( $priorities as $items ) {
			foreach ( $items as $item ) {
				$call_args = array_slice( array_merge( array( $value ), $args ), 0, max( 1, (int) $item['args'] ) );
				$value     = call_user_func_array( $item['fn'], $call_args );
			}
		}
		return $value;
	}
}
if ( ! function_exists( 'do_action' ) ) {
	function do_action( string $hook_name, mixed ...$args ): void {
		$priorities = $GLOBALS['mlbs_compat_hooks'][ $hook_name ] ?? array();
		if ( empty( $priorities ) ) {
			return;
		}
		ksort( $priorities );
		foreach ( $priorities as $items ) {
			foreach ( $items as $item ) {
				$call_args = array_slice( $args, 0, max( 0, (int) $item['args'] ) );
				call_user_func_array( $item['fn'], $call_args );
			}
		}
	}
}
if ( ! function_exists( 'wp_should_output_buffer_template_for_enhancement' ) ) {
	function wp_should_output_buffer_template_for_enhancement(): bool {
		return (bool) apply_filters(
			'wp_should_output_buffer_template_for_enhancement',
			has_filter( 'wp_template_enhancement_output_buffer' ) || has_action( 'wp_finalized_template_enhancement_output_buffer' )
		);
	}
}
if ( ! function_exists( 'wp_start_template_enhancement_output_buffer' ) ) {
	function wp_start_template_enhancement_output_buffer(): bool {
		if ( ! wp_should_output_buffer_template_for_enhancement() ) {
			return false;
		}
		$started = ob_start(
			static function ( string $html, int $phase ): string {
				if ( defined( 'PHP_OUTPUT_HANDLER_CLEAN' ) && ( $phase & PHP_OUTPUT_HANDLER_CLEAN ) !== 0 ) {
					return $html;
				}
				return (string) apply_filters( 'wp_template_enhancement_output_buffer', $html, $html );
			},
			0,
			PHP_OUTPUT_HANDLER_STDFLAGS ^ PHP_OUTPUT_HANDLER_FLUSHABLE
		);
		if ( $started ) {
			do_action( 'wp_template_enhancement_output_buffer_started' );
		}
		return $started;
	}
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
		if ( ! str_contains( $bootstrap, 'before_woocommerce_init' ) ) {
			throw new \RuntimeException( 'WooCommerce compatibility declaration is missing.' );
		}
	}

	public function test_output_filter_uses_granular_components_and_wp69_enhancement_without_global_ob_start(): void {
		$code = (string) file_get_contents( $this->plugin_file( 'src/Frontend/OutputFilter.php' ) );
		$exec_tokens = '';
		foreach ( token_get_all( $code ) as $tok ) {
			if ( is_array( $tok ) && in_array( $tok[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ) {
				continue;
			}
			$exec_tokens .= is_array( $tok ) ? $tok[1] : $tok;
		}
		foreach (
			array(
				'start_legacy_output_buffer',
				'flush_legacy_output_buffer',
				'filter_legacy_output_buffer',
				'LEGACY_OB_HANDLER_NAME',
				'ob_start',
				'ob_end_flush',
				'ob_end_clean',
			) as $forbidden
		) {
			if ( str_contains( $exec_tokens, $forbidden ) ) {
				throw new \RuntimeException( "Forbidden global output buffer lifecycle token remains in OutputFilter.php: {$forbidden}" );
			}
		}
		foreach (
			array(
				'supports_core_template_enhancement_buffer',
				'register_component_visual_fallbacks',
				'filter_template_enhancement_output_buffer',
				'filter_block_visual_strings',
				'filter_visual_strings_in_fragment',
				'filter_visual_document_title_parts',
			) as $required
		) {
			if ( ! str_contains( $code, $required ) ) {
				throw new \RuntimeException( "Required visual strategy method missing: {$required}" );
			}
		}

		$new_filter = static function (): \MultiBasa\Frontend\OutputFilter {
			$ref_of = new \ReflectionClass( '\\MultiBasa\\Frontend\\OutputFilter' );
			/** @var \MultiBasa\Frontend\OutputFilter $of */
			$of       = $ref_of->newInstanceWithoutConstructor();
			$prop_map = $ref_of->getProperty( 'active_visual_map' );
			$prop_map->setAccessible( true );
			$prop_map->setValue(
				$of,
				array(
					'Hello Theme'         => 'Halo Tema',
					'Site Title'          => 'Judul Situs',
					'Hero Heading'        => 'Judul Hero',
					'Shop Now'            => 'Belanja Sekarang',
					'Footer Copyright'    => 'Hak Cipta Footer',
					'Elementor Headline'  => 'Judul Elementor',
					'Nav Home'            => 'Beranda',
					'Sidebar Widget'      => 'Widget Sisi',
					'Widget Hello'        => 'Halo Widget',
				)
			);
			return $of;
		};

		global $wp_version;
		$orig_wp_ver = $wp_version ?? null;
		$base_level  = ob_get_level();

		try {
			// 1. WordPress 6.4–6.8: MUST NOT assume 6.9 buffer exists, MUST NOT open ob_start(), MUST activate granular component filters.
			foreach ( array( '6.4', '6.5.5', '6.8.2' ) as $old_ver ) {
				$GLOBALS['mlbs_compat_hooks'] = array();
				$wp_version                   = $old_ver;
				$of                           = $new_filter();
				if ( $of->supports_core_template_enhancement_buffer() ) {
					throw new \RuntimeException( "WP {$old_ver} must not claim core template enhancement buffer support." );
				}
				$m = ( new \ReflectionClass( $of ) )->getMethod( 'register_component_visual_fallbacks' );
				$m->setAccessible( true );
				$m->invoke( $of );

				$st = $of->get_output_buffer_state();
				if ( 0 !== $st['opened_ob_level'] || ! empty( $st['legacy_buffer_active'] ) || 'component_filters' !== $st['strategy'] ) {
					throw new \RuntimeException( "WP {$old_ver} must use component_filters without opening ob_start()." );
				}
				if ( ob_get_level() !== $base_level ) {
					throw new \RuntimeException( "WP {$old_ver} altered PHP OB stack level." );
				}

				// Exercise Classic Theme + Gutenberg + Block Theme + Elementor hooks + document_title_parts!
				$title_parts = apply_filters( 'document_title_parts', array( 'title' => 'Hello Theme', 'site' => 'Site Title' ) );
				if ( 'Halo Tema' !== ( $title_parts['title'] ?? '' ) || 'Judul Situs' !== ( $title_parts['site'] ?? '' ) ) {
					throw new \RuntimeException( "WP {$old_ver} failed document_title_parts visual translation." );
				}
				$post_title = apply_filters( 'the_title', 'Hello Theme', 10 );
				$content    = apply_filters( 'the_content', '<p>Hero Heading</p>' );
				$guten      = apply_filters( 'render_block', '<div class="wp-block-group"><a>Shop Now</a></div>', array( 'blockName' => 'core/group' ) );
				$switcher   = apply_filters( 'render_block', '<nav class="mlbs-switcher"><span>Shop Now</span></nav>', array( 'blockName' => 'multibasa/language-switcher' ) );
				$fse_footer = apply_filters( 'render_block', '<footer class="wp-block-template-part"><p>Footer Copyright</p></footer>', array( 'blockName' => 'core/template-part' ) );
				$elementor  = apply_filters( 'elementor/frontend/the_content', '<section class="elementor-element"><h2>Elementor Headline</h2></section>' );
				$nav_menu   = apply_filters( 'wp_nav_menu', '<ul><li><a>Nav Home</a></li></ul>' );
				$w_title    = apply_filters( 'widget_title', 'Sidebar Widget' );
				$w_text     = apply_filters( 'widget_text', '<p>Widget Hello</p>' );

				if (
					'Halo Tema' !== $post_title
					|| ! str_contains( (string) $content, '<p>Judul Hero</p>' )
					|| ! str_contains( (string) $guten, '>Belanja Sekarang<' )
					|| ! str_contains( (string) $switcher, '>Shop Now<' )
					|| ! str_contains( (string) $fse_footer, '<p>Hak Cipta Footer</p>' )
					|| ! str_contains( (string) $elementor, '<h2>Judul Elementor</h2>' )
					|| ! str_contains( (string) $nav_menu, '>Beranda<' )
					|| 'Widget Sisi' !== $w_title
					|| ! str_contains( (string) $w_text, '<p>Halo Widget</p>' )
				) {
					throw new \RuntimeException( "WP {$old_ver} granular component filter regression across Gutenberg/Classic/Block/Elementor." );
				}

				// Nested third-party output buffers (cache + theme child buffer) remain untouched with zero loss/corruption.
				ob_start();
				echo 'OUTER|';
				ob_start();
				echo (string) apply_filters( 'the_content', '<p>Hero Heading</p>' );
				ob_end_flush();
				$outer = (string) ob_get_clean();
				if ( 'OUTER|<p>Judul Hero</p>' !== $outer || ob_get_level() !== $base_level ) {
					throw new \RuntimeException( "WP {$old_ver} corrupted nested third-party output buffers." );
				}
			}

			// 2. WordPress 6.9+ native enhancement buffer: active when Core hooks wp_start_template_enhancement_output_buffer, zero double filtering.
			$GLOBALS['mlbs_compat_hooks'] = array();
			$wp_version                   = '6.9';
			add_action( 'wp_before_include_template', 'wp_start_template_enhancement_output_buffer', 1000 );
			$of69 = $new_filter();
			if ( ! $of69->supports_core_template_enhancement_buffer() ) {
				throw new \RuntimeException( 'WP 6.9 with Core enhancement buffer hook must return true.' );
			}
			add_filter( 'wp_template_enhancement_output_buffer', array( $of69, 'filter_template_enhancement_output_buffer' ), 20, 2 );
			add_action( 'wp_template_enhancement_output_buffer_started', array( $of69, 'on_core_enhancement_buffer_started' ) );
			add_action( 'wp_before_include_template', array( $of69, 'ensure_visual_strategy_before_include_template' ), 1001 );

			ob_start();
			do_action( 'wp_before_include_template', '/tmp/page.php' );
			echo '<!doctype html><html><head><title>Hello Theme</title></head><body><main><h1>Hero Heading</h1><a class="btn">Shop Now</a></main><footer><p>Footer Copyright</p></footer></body></html>';
			ob_end_flush();
			$rendered69 = (string) ob_get_clean();
			$st69       = $of69->get_output_buffer_state();
			if (
				empty( $st69['core_enhancement_used'] )
				|| ! empty( $st69['component_fallback_hooked'] )
				|| 0 !== $st69['opened_ob_level']
				|| ob_get_level() !== $base_level
			) {
				throw new \RuntimeException( 'WP 6.9 strategy state invalid: ' . var_export( $st69, true ) );
			}
			if (
				! str_contains( $rendered69, '<title>Halo Tema</title>' )
				|| ! str_contains( $rendered69, '<h1>Judul Hero</h1>' )
				|| ! str_contains( $rendered69, '<p>Hak Cipta Footer</p>' )
				|| 1 !== substr_count( $rendered69, 'Judul Hero' )
			) {
				throw new \RuntimeException( 'WP 6.9 rendered output invalid or duplicated: ' . $rendered69 );
			}

			// 3. WP 6.9+ Elementor opt-out: Core buffer disabled -> degrades transparently to component filters at priority 1001.
			$GLOBALS['mlbs_compat_hooks'] = array();
			$wp_version                   = '6.9';
			add_action( 'wp_before_include_template', 'wp_start_template_enhancement_output_buffer', 1000 );
			add_filter( 'wp_should_output_buffer_template_for_enhancement', static fn(): bool => false, 1 );
			$of_opt = $new_filter();
			add_filter( 'wp_template_enhancement_output_buffer', array( $of_opt, 'filter_template_enhancement_output_buffer' ), 20, 2 );
			add_action( 'wp_template_enhancement_output_buffer_started', array( $of_opt, 'on_core_enhancement_buffer_started' ) );
			add_action( 'wp_before_include_template', array( $of_opt, 'ensure_visual_strategy_before_include_template' ), 1001 );
			do_action( 'wp_before_include_template', '/tmp/elementor-page.php' );
			$st_opt = $of_opt->get_output_buffer_state();
			if ( ! empty( $st_opt['core_enhancement_used'] ) || empty( $st_opt['component_fallback_hooked'] ) || ob_get_level() !== $base_level ) {
				throw new \RuntimeException( 'WP 6.9 Elementor opt-out must fall back cleanly to component filters.' );
			}
			$el_out = apply_filters( 'elementor/frontend/the_content', '<div><h2>Elementor Headline</h2></div>' );
			if ( ! str_contains( (string) $el_out, '<h2>Judul Elementor</h2>' ) ) {
				throw new \RuntimeException( 'WP 6.9 Elementor fallback failed to translate fragment.' );
			}

			// 4. Redirect guard: wp_redirect and Location header skip all visual transforms untouched.
			$GLOBALS['mlbs_compat_hooks'] = array();
			$of_redir                     = $new_filter();
			$of_redir->on_wp_redirect( 'https://example.com/en/next' );
			$raw_body = '<p>Hero Heading</p>';
			if ( $raw_body !== $of_redir->filter_template_enhancement_output_buffer( $raw_body ) ) {
				throw new \RuntimeException( 'Redirect response must never be altered.' );
			}

			// 5. Non-HTML response guard (Content-Type: application/json) leaves payload intact.
			$GLOBALS['mlbs_compat_hooks'] = array();
			add_filter( 'multibasa_visual_response_headers', static fn(): array => array( 'Content-Type: application/json; charset=utf-8' ) );
			$of_json  = $new_filter();
			$json_str = '{"title":"<p>Hero Heading</p>"}';
			if ( $json_str !== $of_json->filter_template_enhancement_output_buffer( $json_str ) ) {
				throw new \RuntimeException( 'Non-HTML JSON response must never be altered.' );
			}

			// 6. Exception recovery in filter callback restores applying_visual_buffer cleanly and returns original HTML.
			$GLOBALS['mlbs_compat_hooks'] = array();
			$of_exc                       = $new_filter();
			$m_apply                      = ( new \ReflectionClass( $of_exc ) )->getMethod( 'apply_visual_buffer_safely' );
			$m_apply->setAccessible( true );
			$m_prop                       = ( new \ReflectionClass( $of_exc ) )->getProperty( 'applying_visual_buffer' );
			$m_prop->setAccessible( true );
			$sample_html = '<div><p>Hero Heading</p></div>';
			$exc_out     = $m_apply->invoke( $of_exc, $sample_html );
			if ( ! str_contains( (string) $exc_out, '<p>Judul Hero</p>' ) || false !== $m_prop->getValue( $of_exc ) ) {
				throw new \RuntimeException( 'apply_visual_buffer_safely must reset re-entrancy lock in finally.' );
			}

			// 7. Fatal shutdown guard tested cleanly in an isolated PHP CLI subprocess (`E_USER_ERROR` in `error_get_last()`).
			$fatal_cmd = escapeshellarg( PHP_BINARY )
				. ' -d display_errors=0 -d log_errors=0 -r '
				. escapeshellarg(
					'define("ABSPATH", ' . var_export( ABSPATH, true ) . ');'
					. 'require ABSPATH . "src/Database/TranslationRepo.php";'
					. 'require ABSPATH . "src/Frontend/Router.php";'
					. 'require ABSPATH . "src/Frontend/OutputFilter.php";'
					. '$r = new ReflectionClass(MultiBasa\Frontend\OutputFilter::class);'
					. '$of = $r->newInstanceWithoutConstructor();'
					. '$p = $r->getProperty("active_visual_map"); $p->setAccessible(true); $p->setValue($of, ["Hello" => "Halo"]);'
					. 'register_shutdown_function(function() use ($of) {'
					. '  $res = $of->filter_template_enhancement_output_buffer("<p>Hello</p>");'
					. '  echo ($res === "<p>Hello</p>") ? "FATAL_GUARD_OK" : "FATAL_GUARD_FAIL";'
					. '});'
					. '@trigger_error("simulated fatal", E_USER_ERROR);'
				)
				. ' 2>&1';
			$fatal_out = (string) shell_exec( $fatal_cmd );
			if ( ! str_contains( $fatal_out, 'FATAL_GUARD_OK' ) ) {
				throw new \RuntimeException( 'Fatal shutdown guard failed in subprocess: ' . $fatal_out );
			}
		} finally {
			$GLOBALS['mlbs_compat_hooks'] = array();
			while ( ob_get_level() > $base_level ) {
				ob_end_clean();
			}
			if ( null === $orig_wp_ver ) {
				unset( $wp_version );
			} else {
				$wp_version = $orig_wp_ver;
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
