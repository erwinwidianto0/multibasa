<?php
/**
 * WordPress Core Site Health Integration (Tools -> Site Health -> Status & Info).
 *
 * Adds live status checks (Permalinks, Protected Language Storage, AI Provider
 * readiness + failover) and a safe debug info section with zero sensitive credentials exposed.
 *
 * @package MultiBasa\Admin
 */

declare(strict_types=1);

namespace MultiBasa\Admin;

use MultiBasa\Core\LanguageStorage;
use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;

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
		$tests['direct']['multibasa_storage']    = array(
			'label' => __( 'MultiBasa — Keamanan Penyimpanan Katalog Bahasa', 'multibasa' ),
			'test'  => array( $this, 'test_storage_protection' ),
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
	 * Test 2: Verify private language catalog directory writability, server deny guards,
	 * HTTP direct-access protection, and legacy migration integrity.
	 *
	 * @return array<string, mixed>
	 */
	public function test_storage_protection(): array {
		$storage = $this->plugin->gettext()->get_storage_status( true, true );
		$mig     = is_array( $storage['migration'] ?? null ) ? $storage['migration'] : array();
		$gettext = function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=multibasa-gettext' ) : 'admin.php?page=multibasa-gettext';

		if ( 'exposed' === ( $storage['status'] ?? '' ) ) {
			return array(
				'label'       => __( 'Direktori katalog bahasa MultiBasa dapat diakses publik via HTTP', 'multibasa' ),
				'status'      => 'critical',
				'badge'       => array(
					'label' => 'MultiBasa',
					'color' => 'red',
				),
				'description' => '<p>' . esc_html__( 'Uji HTTP langsung berhasil membaca berkas uji dari direktori katalog bahasa. Server Anda tidak menerapkan aturan blokir .htaccess/web.config (mis. Nginx atau AllowOverride None), sehingga MultiBasa menolak penulisan katalog baru hingga akses langsung diblokir.', 'multibasa' ) . '</p><pre><code>' . esc_html( (string) ( $storage['nginx_snippet'] ?? LanguageStorage::NGINX_DENY_SNIPPET ) ) . '</code></pre>',
				'actions'     => '<p><a href="' . esc_url( $gettext ) . '">' . esc_html__( 'Buka Pengelola Katalog Bahasa', 'multibasa' ) . '</a></p>',
				'test'        => 'multibasa_storage',
			);
		}

		if ( empty( $storage['ok'] ) || empty( $storage['writable'] ) || empty( $storage['is_effectively_protected'] ) ) {
			$err  = ! empty( $storage['errors'] )
				? implode( ' ', (array) $storage['errors'] )
				: __( 'Direktori penyimpanan belum terbukti terlindungi dari akses HTTP langsung atau tidak dapat ditulis.', 'multibasa' );
			$desc = '<p>' . esc_html( $err ) . '</p>'
				. '<p>' . esc_html__( 'MultiBasa menerapkan kebijakan fail-closed: penulisan katalog dan migrasi dihentikan hingga UPLOADS berada di luar document root atau server web terbukti memblokir akses HTTP langsung (HTTP 403/401/410).', 'multibasa' ) . '</p>';
			if ( empty( $storage['outside_docroot'] ) ) {
				$desc .= '<pre><code>' . esc_html( (string) ( $storage['nginx_snippet'] ?? LanguageStorage::NGINX_DENY_SNIPPET ) ) . '</code></pre>';
			}
			return array(
				'label'       => __( 'Penyimpanan katalog bahasa MultiBasa belum terverifikasi aman (penulisan dihentikan)', 'multibasa' ),
				'status'      => 'critical',
				'badge'       => array(
					'label' => 'MultiBasa',
					'color' => 'red',
				),
				'description' => $desc,
				'actions'     => '<p><a href="' . esc_url( $gettext ) . '">' . esc_html__( 'Periksa Status Penyimpanan', 'multibasa' ) . '</a></p>',
				'test'        => 'multibasa_storage',
			);
		}

		$leg_prot = is_array( $storage['legacy_protection'] ?? null ) ? $storage['legacy_protection'] : array();
		if ( ! empty( $leg_prot['exists'] ) && empty( $leg_prot['is_effectively_protected'] ) ) {
			$leg_status  = (string) ( $leg_prot['status'] ?? 'unverified' );
			$is_leg_exp  = 'exposed' === $leg_status || 'unsafe_path' === $leg_status;
			$leg_err_msg = ! empty( $leg_prot['errors'] )
				? implode( ' ', (array) $leg_prot['errors'] )
				: __( 'Direktori legacy multibasa-languages/ belum terbukti aman dari akses HTTP langsung.', 'multibasa' );
			$desc        = '<p>' . esc_html( $leg_err_msg ) . '</p>'
				. '<p>' . esc_html__( 'Blokir akses HTTP ke wp-content/uploads/multibasa-languages/, migrasikan berkas ke multibasa/languages/ yang terlindungi (atau pindahkan UPLOADS ke luar document root), lalu hapus direktori lama bila tidak lagi dibutuhkan.', 'multibasa' ) . '</p>';
			if ( empty( $leg_prot['outside_docroot'] ) && ! empty( $leg_prot['nginx_snippet'] ) ) {
				$desc .= '<pre><code>' . esc_html( (string) $leg_prot['nginx_snippet'] ) . '</code></pre>';
			}
			return array(
				'label'       => $is_leg_exp
					? __( 'Direktori legacy multibasa-languages/ MultiBasa berisiko terpapar HTTP', 'multibasa' )
					: __( 'Direktori legacy multibasa-languages/ MultiBasa belum terverifikasi aman', 'multibasa' ),
				'status'      => $is_leg_exp ? 'critical' : 'recommended',
				'badge'       => array(
					'label' => 'MultiBasa',
					'color' => $is_leg_exp ? 'red' : 'orange',
				),
				'description' => $desc,
				'actions'     => '<p><a href="' . esc_url( $gettext ) . '">' . esc_html__( 'Tinjau & Migrasikan Penyimpanan Legacy', 'multibasa' ) . '</a></p>',
				'test'        => 'multibasa_storage',
			);
		}

		if ( in_array( (string) ( $mig['status'] ?? 'none' ), array( 'partial', 'failed', 'legacy_unprotected' ), true ) ) {
			return array(
				'label'       => __( 'Migrasi katalog bahasa lama MultiBasa perlu ditinjau', 'multibasa' ),
				'status'      => 'recommended',
				'badge'       => array(
					'label' => 'MultiBasa',
					'color' => 'orange',
				),
				'description' => '<p>' . esc_html__( 'Sebagian berkas di folder lama multibasa-languages/ gagal disalin atau diverifikasi ke multibasa/languages/. Berkas lama tetap dipertahankan tanpa dihapus.', 'multibasa' ) . '</p>',
				'actions'     => '<p><a href="' . esc_url( $gettext ) . '">' . esc_html__( 'Jalankan Verifikasi Ulang Migrasi', 'multibasa' ) . '</a></p>',
				'test'        => 'multibasa_storage',
			);
		}

		return array(
			'label'       => __( 'Penyimpanan katalog bahasa MultiBasa terlindungi dengan aman', 'multibasa' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => 'MultiBasa',
				'color' => 'green',
			),
			'description' => '<p>' . esc_html(
				sprintf(
					/* translators: 1: storage path, 2: server type, 3: protection result */
					__( 'Katalog .po/.mo/.json tersimpan di %1$s (%2$s, status proteksi: %3$s).', 'multibasa' ),
					(string) ( $storage['display_path'] ?? 'wp-content/uploads/multibasa/languages/' ),
					(string) ( $storage['server_type'] ?? 'unknown' ),
					! empty( $storage['outside_docroot'] ) ? 'outside document root' : (string) ( $storage['http_probe_status'] ?? 'verified' )
				)
			) . '</p>',
			'actions'     => '',
			'test'        => 'multibasa_storage',
		);
	}

	/**
	 * Test 3: Verify primary BYOK AI provider is configured (and report fallback failover status).
	 *
	 * @return array<string, mixed>
	 */
	public function test_ai_provider(): array {
		$provider       = (string) $this->plugin->settings()->get( 'provider', 'gemini' );
		$fallback       = (string) $this->plugin->settings()->get( 'fallback_provider', '' );
		$decrypt_failed = $this->plugin->crypto()->get_decryption_failed_providers();
		$ready          = $this->plugin->provider_factory()->is_configured( $provider );
		$fb_ready       = '' !== $fallback && $this->plugin->provider_factory()->is_configured( $fallback );
		$prov_url       = function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=multibasa-providers' ) : 'admin.php?page=multibasa-providers';

		if ( in_array( $provider, $decrypt_failed, true ) ) {
			return array(
				'label'       => __( 'API key Provider AI MultiBasa tidak dapat didekripsi', 'multibasa' ),
				'status'      => 'critical',
				'badge'       => array(
					'label' => 'MultiBasa',
					'color' => 'red',
				),
				'description' => '<p>' . esc_html(
					sprintf(
						/* translators: %s: comma-separated provider slugs whose ciphertext failed to decrypt */
						__( 'Kunci terenkripsi untuk provider (%s) gagal didekripsi karena AUTH_KEY/SALT WordPress berubah atau ekstensi OpenSSL tidak tersedia. Simpan ulang API key Anda di menu Provider AI.', 'multibasa' ),
						implode( ', ', $decrypt_failed )
					)
				) . '</p>',
				'actions'     => '<p><a href="' . esc_url( $prov_url ) . '">' . esc_html__( 'Simpan Ulang API Key MultiBasa', 'multibasa' ) . '</a></p>',
				'test'        => 'multibasa_provider',
			);
		}

		if ( $ready ) {
			$extra = '';
			if ( $fb_ready ) {
				/* translators: %s: Fallback AI provider identifier. */
				$extra = sprintf( __( ' Failover otomatis aktif ke provider cadangan (%s).', 'multibasa' ), $fallback );
			}
			if ( ! empty( $decrypt_failed ) ) {
				/* translators: %s: Other provider identifiers failing decryption. */
				$extra .= sprintf( __( ' Catatan: kunci tersimpan untuk (%s) gagal didekripsi dan perlu disimpan ulang.', 'multibasa' ), implode( ', ', $decrypt_failed ) );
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
		$storage       = $this->plugin->gettext()->get_storage_status( false, false );
		$mig           = is_array( $storage['migration'] ?? null ) ? $storage['migration'] : array();
		$sitemap       = $this->plugin->sitemap_engine()->get_active_sitemap_summary();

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
						(int) ( $stats['total_entries'] ?? 0 ),
						(int) ( $stats['manual_entries'] ?? 0 )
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
				'catalog_storage'  => array(
					'label' => __( 'Direktori Katalog Bahasa', 'multibasa' ),
					'value' => sprintf(
						'%s (server: %s, protected: %s, outside_docroot: %s, probe: %s, migration: %s)',
						(string) ( $storage['display_path'] ?? 'wp-content/uploads/multibasa/languages/' ),
						(string) ( $storage['server_type'] ?? 'unknown' ),
						! empty( $storage['is_effectively_protected'] ) ? 'yes' : 'no',
						! empty( $storage['outside_docroot'] ) ? 'yes' : 'no',
						(string) ( $storage['http_probe_status'] ?? 'not_checked' ),
						(string) ( $mig['status'] ?? 'none' )
					),
				),
				'xml_sitemap'      => array(
					'label' => __( 'XML Sitemap Multibahasa', 'multibasa' ),
					'value' => sprintf(
						'%s [%s] (%s, %d bahasa target)',
						(string) ( $sitemap['label'] ?? 'WordPress Core' ),
						(string) ( $sitemap['mode'] ?? 'child' ),
						(string) ( $sitemap['index_url'] ?? '' ),
						count( (array) ( $sitemap['languages'] ?? $sitemap['language_sitemaps'] ?? array() ) )
					),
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
