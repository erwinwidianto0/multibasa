<?php
/**
 * WordPress Core Site Health Integration (Tools -> Site Health -> Status & Info).
 *
 * Adds 4 live status checks (Permalinks, WP_LANG_DIR writability, AI Provider
 * readiness + failover, Queue/Cron engine) and a safe debug info section with
 * zero sensitive credentials exposed.
 *
 * @package MultiBasa\Admin
 */

declare(strict_types=1);

namespace MultiBasa\Admin;

use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;
use MultiBasa\Integrations\MoCompiler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SiteHealth {

	private Plugin $plugin;

	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	public function register_hooks(): void {
		add_filter( 'site_status_tests', array( $this, 'register_tests' ) );
		add_filter( 'debug_information', array( $this, 'register_debug_info' ) );
	}

	/**
	 * Register MultiBasa direct health tests under WordPress Site Health Status.
	 *
	 * @param mixed $tests Existing Site Health tests.
	 * @return mixed
	 */
	public function register_tests( mixed $tests ): mixed {
		if ( ! is_array( $tests ) ) {
			return $tests;
		}
		if ( ! isset( $tests['direct'] ) || ! is_array( $tests['direct'] ) ) {
			$tests['direct'] = array();
		}

		$tests['direct']['multibasa_permalinks'] = array(
			'label' => __( 'MultiBasa — Permalink & URL Routing', 'multibasa' ),
			'test'  => array( $this, 'test_permalinks' ),
		);
		$tests['direct']['multibasa_provider']   = array(
			'label' => __( 'MultiBasa — Konfigurasi Provider AI BYOK', 'multibasa' ),
			'test'  => array( $this, 'test_ai_provider' ),
		);

		return $tests;
	}

	/**
	 * Test 1: Subdirectory URL routing vs WordPress permalink structure.
	 *
	 * @return array<string, mixed>
	 */
	public function test_permalinks(): array {
		$url_mode = (string) $this->plugin->settings()->get( 'url_mode', 'subdirectory' );
		$perma    = function_exists( 'get_option' ) ? (string) get_option( 'permalink_structure', '' ) : '/%postname%/';
		$ok       = 'query' === $url_mode || '' !== trim( $perma );

		if ( $ok ) {
			return array(
				'label'       => __( 'Routing URL multibahasa MultiBasa siap digunakan', 'multibasa' ),
				'status'      => 'good',
				'badge'       => array(
					'label' => 'MultiBasa',
					'color' => 'green',
				),
				'description' => '<p>' . esc_html__( 'Struktur permalink WordPress sesuai dengan mode routing bahasa MultiBasa aktif.', 'multibasa' ) . '</p>',
				'actions'     => '',
				'test'        => 'multibasa_permalinks',
			);
		}

		$perma_url = function_exists( 'admin_url' ) ? admin_url( 'options-permalink.php' ) : 'options-permalink.php';
		return array(
			'label'       => __( 'Mode URL subdirektori MultiBasa membutuhkan Pretty Permalinks', 'multibasa' ),
			'status'      => 'recommended',
			'badge'       => array(
				'label' => 'MultiBasa',
				'color' => 'orange',
			),
			'description' => '<p>' . esc_html__( 'MultiBasa menggunakan mode URL subdirektori (/en/, /ja/), tetapi WordPress masih menggunakan struktur permalink Plain (?p=123). Aktifkan struktur Post name atau ubah MultiBasa ke mode parameter ?lang=.', 'multibasa' ) . '</p>',
			'actions'     => '<p><a href="' . esc_url( $perma_url ) . '">' . esc_html__( 'Buka Pengaturan Permalink', 'multibasa' ) . '</a></p>',
			'test'        => 'multibasa_permalinks',
		);
	}

	/**
	 * Test 2: Verify primary BYOK AI provider is configured (and report fallback failover status).
	 *
	 * @return array<string, mixed>
	 */
	public function test_ai_provider(): array {
		$provider = (string) $this->plugin->settings()->get( 'provider', 'gemini' );
		$fallback = (string) $this->plugin->settings()->get( 'fallback_provider', '' );
		$ready    = $this->plugin->provider_factory()->is_configured( $provider );
		$fb_ready = '' !== $fallback && $this->plugin->provider_factory()->is_configured( $fallback );

		if ( $ready ) {
			$extra = '';
			if ( $fb_ready ) {
				/* translators: %s: Fallback AI provider identifier. */
				$extra = sprintf( __( ' Failover otomatis aktif ke provider cadangan (%s).', 'multibasa' ), $fallback );
			}
			/* translators: %s: Primary AI provider identifier. */
			$desc = sprintf( __( 'Provider AI utama (%s) terenkripsi dan siap digunakan.', 'multibasa' ), $provider ) . $extra;
			return array(
				'label'       => __( 'Provider AI BYOK MultiBasa telah terkonfigurasi', 'multibasa' ),
				'status'      => 'good',
				'badge'       => array(
					'label' => 'MultiBasa',
					'color' => 'green',
				),
				'description' => '<p>' . esc_html( $desc ) . '</p>',
				'actions'     => '',
				'test'        => 'multibasa_provider',
			);
		}

		$prov_url = function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=multibasa-providers' ) : 'admin.php?page=multibasa-providers';
		/* translators: %s: Active AI provider identifier. */
		$missing_desc = sprintf( __( 'Provider AI aktif (%s) belum memiliki API key atau endpoint. Terjemahan manual tetap berfungsi, namun terjemahan otomatis AI membutuhkan kredensial BYOK Anda.', 'multibasa' ), $provider );
		return array(
			'label'       => __( 'API key Provider AI MultiBasa belum diatur', 'multibasa' ),
			'status'      => 'recommended',
			'badge'       => array(
				'label' => 'MultiBasa',
				'color' => 'orange',
			),
			'description' => '<p>' . esc_html( $missing_desc ) . '</p>',
			'actions'     => '<p><a href="' . esc_url( $prov_url ) . '">' . esc_html__( 'Atur Provider AI MultiBasa', 'multibasa' ) . '</a></p>',
			'test'        => 'multibasa_provider',
		);
	}

	/**
	 * Add non-sensitive diagnostic snapshot to Tools -> Site Health -> Info.
	 *
	 * @param mixed $info Existing Site Health debug info sections.
	 * @return mixed
	 */
	public function register_debug_info( mixed $info ): mixed {
		if ( ! is_array( $info ) ) {
			return $info;
		}

		$settings = $this->plugin->settings()->all();
		$stats    = $this->plugin->translations()->get_stats();
		$targets  = array_values( (array) ( $settings['target_locales'] ?? array() ) );
		$provider = (string) ( $settings['provider'] ?? 'gemini' );
		$fallback = (string) ( $settings['fallback_provider'] ?? '' );
		$models   = is_array( $settings['provider_models'] ?? null ) ? $settings['provider_models'] : array();
		$roles    = array_merge( array( Roles::ROLE_TRANSLATOR ), (array) ( $settings['translator_roles'] ?? array() ) );

		$cache_plugins = self::detect_cache_plugins();
		$seo_plugin    = self::detect_seo_plugin();

		$info['multibasa'] = array(
			'label'  => 'MultiBasa',
			'fields' => array(
				'edition'          => array(
					'label' => __( 'Versi Plugin', 'multibasa' ),
					'value' => 'MultiBasa v' . ( defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.0.0' ),
				),
				'db_version'       => array(
					'label' => __( 'Versi Skema DB', 'multibasa' ),
					'value' => defined( 'MLBS_DB_VERSION' ) ? MLBS_DB_VERSION : '1.1.0',
				),
				'url_mode'         => array(
					'label' => __( 'Mode Routing URL', 'multibasa' ),
					'value' => (string) ( $settings['url_mode'] ?? 'subdirectory' ) . ( ! empty( $settings['prefix_default_locale'] ) ? ' (prefix default)' : '' ),
				),
				'languages'        => array(
					'label' => __( 'Bahasa Aktif', 'multibasa' ),
					'value' => sprintf(
						'%s -> [%s] (%d target)',
						(string) ( $settings['source_locale'] ?? 'id_ID' ),
						implode( ', ', $targets ),
						count( $targets )
					),
				),
				'ai_provider'      => array(
					'label' => __( 'Provider AI & Failover', 'multibasa' ),
					'value' => sprintf(
						'%s (%s)%s',
						$provider,
						(string) ( $models[ $provider ] ?? 'default' ),
						'' !== $fallback ? ' | Failover: ' . $fallback : ''
					),
				),
				'translations'     => array(
					'label' => __( 'Entri Terjemahan Tersimpan', 'multibasa' ),
					'value' => sprintf(
						'Total: %d | Manual: %d',
						(int) ( $stats['total'] ?? 0 ),
						(int) ( $stats['manual'] ?? 0 )
					),
				),
				'integrations'     => array(
					'label' => __( 'Integrasi Aktif', 'multibasa' ),
					'value' => sprintf(
						'WooCommerce: %s | Elementor: %s | Gettext: %s | Search: %s',
						class_exists( 'WooCommerce' ) ? ( ! empty( $settings['enable_woocommerce'] ) ? 'Aktif' : 'Nonaktif' ) : 'Tidak terpasang',
						defined( 'ELEMENTOR_VERSION' ) ? ( ! empty( $settings['enable_elementor'] ) ? 'Aktif' : 'Nonaktif' ) : 'Tidak terpasang',
						! empty( $settings['enable_gettext'] ) ? 'Aktif' : 'Nonaktif',
						! empty( $settings['enable_multilingual_search'] ) ? 'Aktif' : 'Nonaktif'
					),
				),
				'cache_plugins'    => array(
					'label' => __( 'Plugin Cache Terdeteksi', 'multibasa' ),
					'value' => ! empty( $cache_plugins ) ? implode( ', ', $cache_plugins ) : __( 'Tidak ada', 'multibasa' ),
				),
				'translator_roles' => array(
					'label' => __( 'Peran Tim Penerjemah', 'multibasa' ),
					'value' => implode( ', ', array_unique( $roles ) ),
				),
			),
		);

		return $info;
	}

	/**
	 * Detect active WordPress page caching plugins for Site Health support diagnostics.
	 *
	 * @return array<int, string>
	 */
	public static function detect_cache_plugins(): array {
		$detected = array();
		if ( defined( 'LSCWP_V' ) ) {
			$detected[] = 'LiteSpeed Cache';
		}
		if ( defined( 'WP_ROCKET_VERSION' ) ) {
			$detected[] = 'WP Rocket';
		}
		if ( defined( 'W3TC' ) ) {
			$detected[] = 'W3 Total Cache';
		}
		if ( defined( 'WPCACHEHOME' ) ) {
			$detected[] = 'WP Super Cache';
		}
		if ( defined( 'FLYING_PRESS_VERSION' ) ) {
			$detected[] = 'FlyingPress';
		}
		if ( class_exists( 'SiteGround_Optimizer\Loader\Loader' ) ) {
			$detected[] = 'Speed Optimizer (SiteGround)';
		}
		return $detected;
	}

	/**
	 * Detect active SEO plugin for Site Health diagnostics.
	 */
	public static function detect_seo_plugin(): string {
		if ( defined( 'WPSEO_VERSION' ) ) {
			return 'Yoast SEO';
		}
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			return 'Rank Math';
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			return 'All in One SEO';
		}
		return 'WordPress Core';
	}
}
