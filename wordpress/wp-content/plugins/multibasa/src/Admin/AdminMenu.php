<?php
/**
 * WordPress Admin Menu & Scoped React SPA Enqueue Handler.
 *
 * Strictly enqueues React SPA bundles ONLY on MultiBasa's own $hook_suffix screen
 * and exposes extension hooks for separately installed companion add-ons.
 *
 * @package MultiBasa\Admin
 */

declare(strict_types=1);

namespace MultiBasa\Admin;

use MultiBasa\Core\LanguageStorage;
use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;
use MultiBasa\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AdminMenu {

	private Plugin $plugin;

	/**
	 * Map of registered WP Admin `$hook_suffix` => SPA tab ID.
	 *
	 * @var array<string, string>
	 */
	private array $page_hooks = array();

	/**
	 * Map of SPA tab ID => WordPress Admin `page` query slug.
	 *
	 * @var array<string, string>
	 */
	private const TAB_SLUGS = array(
		'dashboard' => 'multibasa',
		'wizard'    => 'multibasa-wizard',
		'languages' => 'multibasa-languages',
		'providers' => 'multibasa-providers',
		'content'   => 'multibasa-content',
		'gettext'   => 'multibasa-gettext',
		'glossary'  => 'multibasa-glossary',
		'switcher'  => 'multibasa-switcher',
		'upgrade'   => 'multibasa-upgrade',
	);

	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_notices', array( $this, 'render_storage_notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_upgrade_menu_style' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'all_plugins', array( $this, 'filter_plugin_list_name' ), 20, 1 );
		if ( defined( 'MLBS_BASENAME' ) ) {
			add_filter( 'plugin_action_links_' . MLBS_BASENAME, array( $this, 'filter_plugin_action_links' ) );
			add_filter( 'plugin_row_meta', array( $this, 'filter_plugin_row_meta' ), 10, 2 );
		}
	}

	/**
	 * Alert administrators when language storage migration fails or direct HTTP exposure is detected.
	 */
	public function render_storage_notice(): void {
		if ( ! Roles::can_manage() ) {
			return;
		}
		$probe     = function_exists( 'get_transient' ) ? get_transient( LanguageStorage::PROBE_TRANSIENT ) : false;
		$leg_probe = function_exists( 'get_transient' ) ? get_transient( LanguageStorage::LEGACY_PROBE_TRANSIENT ) : false;
		$blocked   = function_exists( 'get_option' ) ? get_option( LanguageStorage::BLOCKED_NOTICE_OPTION, array() ) : array();
		$leg_block = function_exists( 'get_option' ) ? get_option( LanguageStorage::LEGACY_BLOCKED_NOTICE_OPTION, array() ) : array();
		$migration = function_exists( 'get_option' ) ? get_option( LanguageStorage::MIGRATION_OPTION, array() ) : array();
		$exposed   = is_array( $probe ) && 'exposed' === ( $probe['status'] ?? '' );
		$unprot    = ! $exposed && is_array( $blocked ) && ! empty( $blocked['status'] );
		$leg_exp   = ( is_array( $leg_probe ) && 'exposed' === ( $leg_probe['status'] ?? '' ) )
			|| ( is_array( $leg_block ) && ! empty( $leg_block['status'] ) );
		$mig_bad   = is_array( $migration ) && in_array( (string) ( $migration['status'] ?? '' ), array( 'partial', 'failed', 'legacy_unprotected' ), true );

		if ( ! $exposed && ! $unprot && ! $leg_exp && ! $mig_bad ) {
			return;
		}

		$gettext_url = admin_url( 'admin.php?page=multibasa-gettext' );
		if ( $exposed ) {
			echo '<div class="notice notice-error"><p>'
				. esc_html__( 'MultiBasa Keamanan Penyimpanan: Direktori katalog bahasa merespons HTTP publik. Penulisan katalog dihentikan sampai aturan deny server web (atau UPLOADS di luar document root) aktif.', 'multibasa' )
				. ' <a href="' . esc_url( $gettext_url ) . '">' . esc_html__( 'Periksa Tema & Plugin', 'multibasa' ) . '</a></p></div>';
		} elseif ( $unprot ) {
			$detail = '' !== (string) ( $blocked['error'] ?? '' )
				? (string) $blocked['error']
				: __( 'Proteksi HTTP langsung pada direktori katalog bahasa belum terverifikasi, sehingga penulisan katalog dihentikan.', 'multibasa' );
			echo '<div class="notice notice-error"><p>'
				. esc_html__( 'MultiBasa Keamanan Penyimpanan: ', 'multibasa' )
				. esc_html( $detail )
				. ' '
				. esc_html__( 'Konfigurasikan aturan deny server web atau pindahkan UPLOADS ke luar document root lalu uji ulang.', 'multibasa' )
				. ' <a href="' . esc_url( $gettext_url ) . '">' . esc_html__( 'Buka Instruksi & Verifikasi', 'multibasa' ) . '</a></p></div>';
		}
		if ( $leg_exp ) {
			$leg_msg = ( is_array( $leg_block ) && ! empty( $leg_block['error'] ) )
				? (string) $leg_block['error']
				: __( 'Direktori lama wp-content/uploads/multibasa-languages/ masih terdeteksi belum terlindungi dari akses HTTP langsung. Terapkan aturan blokir HTTP atau migrasikan berkas ke direktori terlindungi dan hapus salinan lama yang terbuka.', 'multibasa' );
			echo '<div class="notice notice-error"><p>'
				. esc_html__( 'MultiBasa Direktori Legacy: ', 'multibasa' )
				. esc_html( $leg_msg )
				. ' <a href="' . esc_url( $gettext_url ) . '">' . esc_html__( 'Tinjau & Migrasikan', 'multibasa' ) . '</a></p></div>';
		}
		if ( $mig_bad ) {
			$failed_n = (int) ( $migration['failed_count'] ?? 0 );
			echo '<div class="notice notice-warning"><p>'
				. esc_html(
					sprintf(
						/* translators: %d: number of files that failed migration verification */
						__( 'MultiBasa Migrasi Penyimpanan: %d berkas di folder lama multibasa-languages/ memerlukan verifikasi sebelum/saat disalin ke multibasa/languages/. Berkas lama tetap aman dan tidak dihapus.', 'multibasa' ),
						$failed_n
					)
				)
				. ' <a href="' . esc_url( $gettext_url ) . '">' . esc_html__( 'Verifikasi Ulang', 'multibasa' ) . '</a></p></div>';
		}
	}

	/**
	 * Style only MultiBasa's own Upgrade submenu item as a clean pill button in the WP Admin sidebar.
	 *
	 * Scoped strictly to `#toplevel_page_multibasa` (WP.org Guideline #11 compliant).
	 *
	 * @return void
	 */
	public function enqueue_upgrade_menu_style(): void {
		if ( ! (bool) apply_filters( 'multibasa_show_upgrade_menu', true ) ) {
			return;
		}

		$css = '#toplevel_page_multibasa .wp-submenu li a[href="admin.php?page=multibasa-upgrade"]{'
			. 'background:linear-gradient(135deg,#0d9488 0%,#059669 100%);'
			. 'color:#ffffff !important;'
			. 'font-weight:600;'
			. 'margin:6px 10px 4px;'
			. 'padding:6px 10px;'
			. 'border-radius:5px;'
			. 'text-align:center;'
			. 'box-shadow:0 1px 2px rgba(0,0,0,0.25);'
			. 'transition:filter 0.15s ease;'
			. '}'
			. '#toplevel_page_multibasa .wp-submenu li a[href="admin.php?page=multibasa-upgrade"]:hover,'
			. '#toplevel_page_multibasa .wp-submenu li a[href="admin.php?page=multibasa-upgrade"]:focus,'
			. '#toplevel_page_multibasa .wp-submenu li.current a[href="admin.php?page=multibasa-upgrade"]{'
			. 'background:linear-gradient(135deg,#0f766e 0%,#047857 100%);'
			. 'color:#ffffff !important;'
			. 'box-shadow:0 2px 4px rgba(0,0,0,0.3);'
			. '}'
			. '#toplevel_page_multibasa .wp-submenu li a[href="admin.php?page=multibasa-upgrade"] .mlbs-wp-upgrade-label{'
			. 'color:#ffffff !important;'
			. 'display:inline-flex;'
			. 'align-items:center;'
			. 'justify-content:center;'
			. 'gap:5px;'
			. '}';

		wp_add_inline_style( 'common', $css );
	}

	/**
	 * Add clean Settings and optional Get MultiBasa Pro links on WP Admin -> Plugins.
	 *
	 * @param mixed $links Existing plugin action links.
	 * @return array<int|string, string>
	 */
	public function filter_plugin_action_links( mixed $links ): array {
		$out   = is_array( $links ) ? $links : array();
		$label = __( 'Settings', 'multibasa' );
		array_unshift(
			$out,
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::TAB_SLUGS['dashboard'] ) ) . '">' . esc_html( $label ) . '</a>'
		);
		if ( (bool) apply_filters( 'multibasa_show_upgrade_menu', true ) ) {
			$out[] = '<a href="' . esc_url( 'https://multibasa.com/en/pricing' ) . '" target="_blank" rel="noopener noreferrer" style="color:#0f766e;font-weight:600;">' . esc_html__( 'Get MultiBasa Pro', 'multibasa' ) . '</a>';
		}
		return $out;
	}

	/**
	 * Add Docs & FAQs link to the plugin row meta on WP Admin -> Plugins.
	 *
	 * @param mixed  $links Existing row meta links.
	 * @param string $file  Plugin basename.
	 * @return array<int|string, string>
	 */
	public function filter_plugin_row_meta( mixed $links, string $file ): array {
		$out = is_array( $links ) ? $links : array();
		if ( ! defined( 'MLBS_BASENAME' ) || $file !== MLBS_BASENAME ) {
			return $out;
		}
		$out[] = '<a href="' . esc_url( 'https://multibasa.com/en/docs' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Docs & FAQs', 'multibasa' ) . '</a>';
		return $out;
	}

	/**
	 * Allow companion add-on plugins to filter plugin list metadata cleanly.
	 *
	 * @param mixed $plugins All installed plugins array.
	 * @return mixed
	 */
	public function filter_plugin_list_name( mixed $plugins ): mixed {
		if ( ! is_array( $plugins ) || ! defined( 'MLBS_BASENAME' ) || ! isset( $plugins[ MLBS_BASENAME ] ) ) {
			return $plugins;
		}

		$plugins[ MLBS_BASENAME ] = apply_filters( 'multibasa_plugin_list_entry', $plugins[ MLBS_BASENAME ] );
		return $plugins;
	}

	public function register_menu(): void {
		$brand          = $this->resolve_brand_label();
		$can_manage     = Roles::can_manage();
		$translate_cap  = $can_manage ? 'manage_options' : Roles::CAP_TRANSLATE;
		$translator_set = (array) apply_filters( 'multibasa_translator_tabs', array( 'dashboard', 'content', 'glossary' ) );

		$top_hook = (string) add_menu_page(
			$brand,
			$brand,
			$translate_cap,
			self::TAB_SLUGS['dashboard'],
			array( $this, 'render_page' ),
			'dashicons-translation',
			58
		);
		if ( '' !== $top_hook ) {
			$this->page_hooks[ $top_hook ] = 'dashboard';
		}

		$admin_lang = $this->plugin->settings()->resolve_admin_language();
		$submenus   = 'en' === $admin_lang
			? array(
				'dashboard' => 'Overview',
				'wizard'    => 'Setup Wizard',
				'languages' => 'Languages & URLs',
				'providers' => 'AI Providers',
				'content'   => 'Content & Editor',
				'gettext'   => 'Theme & Plugins',
				'glossary'  => 'Glossary',
				'switcher'  => 'Switcher & Settings',
			)
			: array(
				'dashboard' => 'Ringkasan',
				'wizard'    => 'Mulai Setup',
				'languages' => 'Bahasa & URL',
				'providers' => 'Provider AI',
				'content'   => 'Konten & Editor',
				'gettext'   => 'Tema & Plugin',
				'glossary'  => 'Glosarium',
				'switcher'  => 'Switcher & Sistem',
			);
		if ( (bool) apply_filters( 'multibasa_show_upgrade_menu', true ) ) {
			$submenus['upgrade'] = 'en' === $admin_lang ? 'Go Pro' : 'MultiBasa Pro';
		}
		$submenus = (array) apply_filters( 'multibasa_admin_submenus', $submenus, $admin_lang );
		$tab_slugs = (array) apply_filters( 'multibasa_admin_tab_slugs', self::TAB_SLUGS );

		foreach ( $submenus as $tab_id => $label ) {
			if ( ! isset( $tab_slugs[ $tab_id ] ) ) {
				continue;
			}
			$slug       = $tab_slugs[ $tab_id ];
			$cap        = in_array( $tab_id, $translator_set, true ) ? $translate_cap : 'manage_options';
			$menu_label = 'upgrade' === $tab_id
				? '<span class="mlbs-wp-upgrade-label">&#9733; ' . esc_html( $label ) . '</span>'
				: $label;
			$hook       = (string) add_submenu_page(
				self::TAB_SLUGS['dashboard'],
				$label . ' — ' . $brand,
				$menu_label,
				$cap,
				$slug,
				array( $this, 'render_page' )
			);
			if ( '' !== $hook ) {
				$this->page_hooks[ $hook ] = $tab_id;
			}
		}
	}

	public function render_page(): void {
		if ( ! Roles::can_translate() ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin mengakses halaman ini.', 'multibasa' ) );
		}

		$screen         = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$screen_id      = is_object( $screen ) ? (string) ( $screen->id ?? '' ) : '';
		$tab_id         = $this->page_hooks[ $screen_id ] ?? 'dashboard';
		$translator_set = (array) apply_filters( 'multibasa_translator_tabs', array( 'dashboard', 'content', 'glossary' ) );
		if ( ! Roles::can_manage() && ! in_array( $tab_id, $translator_set, true ) ) {
			wp_die( esc_html__( 'Hanya Administrator yang dapat mengakses pengaturan ini.', 'multibasa' ) );
		}

		echo '<div class="wrap mlbs-wrap"><div id="mlbs-admin-root"></div></div>';
	}

	/**
	 * Enqueue compiled @wordpress/scripts React SPA strictly on MultiBasa's own admin pages.
	 *
	 * @param string $hook_suffix Current WP Admin page hook.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( ! isset( $this->page_hooks[ $hook_suffix ] ) ) {
			return;
		}

		$initial_tab    = $this->page_hooks[ $hook_suffix ];
		$can_manage     = Roles::can_manage();
		$translator_set = (array) apply_filters( 'multibasa_translator_tabs', array( 'dashboard', 'content', 'glossary' ) );
		$tab_slugs      = (array) apply_filters( 'multibasa_admin_tab_slugs', self::TAB_SLUGS );
		if ( ! $can_manage ) {
			$tab_slugs = array_intersect_key( $tab_slugs, array_flip( $translator_set ) );
			if ( ! isset( $tab_slugs[ $initial_tab ] ) ) {
				$initial_tab = 'dashboard';
			}
		}

		$asset_path = MLBS_DIR . 'assets/build/admin/index.asset.php';
		$asset      = file_exists( $asset_path )
			? require $asset_path
			: array(
				'dependencies' => array( 'wp-element', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
				'version'      => MLBS_VERSION,
			);

		$deps = is_array( $asset['dependencies'] ?? null ) ? $asset['dependencies'] : array();
		$ver  = (string) ( $asset['version'] ?? MLBS_VERSION );

		wp_enqueue_style( 'wp-components' );

		$admin_css_path = MLBS_DIR . 'assets/build/admin/index.css';
		if ( file_exists( $admin_css_path ) ) {
			$css_ver = $ver . '.' . (string) filemtime( $admin_css_path );
			wp_enqueue_style( 'mlbs-admin-spa', MLBS_URL . 'assets/build/admin/index.css', array( 'wp-components' ), $css_ver );
		}
		// Load the exact frontend switcher stylesheet so Admin Live Preview matches the real frontend 1:1.
		$switcher_css_path = MLBS_DIR . 'assets/frontend/switcher.css';
		if ( file_exists( $switcher_css_path ) ) {
			$sw_ver = $ver . '.' . (string) filemtime( $switcher_css_path );
			wp_enqueue_style( 'mlbs-switcher-preview', MLBS_URL . 'assets/frontend/switcher.css', array( 'mlbs-admin-spa' ), $sw_ver );
		}

		// Allow companion add-on plugins to enqueue their own admin tab scripts cleanly.
		$addon_deps = (array) apply_filters( 'multibasa_enqueue_addon_assets', array(), $hook_suffix );
		foreach ( $addon_deps as $dep_handle ) {
			if ( is_string( $dep_handle ) && '' !== $dep_handle ) {
				$deps[] = $dep_handle;
			}
		}

		$admin_js_path = MLBS_DIR . 'assets/build/admin/index.js';
		if ( file_exists( $admin_js_path ) ) {
			$js_ver = $ver . '.' . (string) filemtime( $admin_js_path );
			wp_enqueue_script( 'mlbs-admin-spa', MLBS_URL . 'assets/build/admin/index.js', $deps, $js_ver, true );
			wp_set_script_translations( 'mlbs-admin-spa', 'multibasa', MLBS_DIR . 'languages' );

			// Pass ONLY non-sensitive boot config — NEVER pass BYOK API keys or entitlement data.
			$brand_label = $this->resolve_brand_label();
			$tab_slugs   = (array) apply_filters( 'multibasa_admin_tab_slugs', self::TAB_SLUGS );
			$logo_url    = (string) apply_filters( 'multibasa_admin_logo_url', esc_url_raw( MLBS_URL . 'assets/images/logo.svg' ) );
			$boot_config = (array) apply_filters(
				'multibasa_admin_config',
				array(
					'restUrl'           => esc_url_raw( rest_url( RestController::NAMESPACE ) ),
					'nonce'             => wp_create_nonce( 'wp_rest' ),
					'flagsUrl'          => esc_url_raw( MLBS_URL . 'assets/flags/' ),
					'logoUrl'           => '' !== $logo_url ? esc_url_raw( $logo_url ) : '',
					'adminBaseUrl'      => esc_url_raw( admin_url( 'admin.php' ) ),
					'profileUrl'        => esc_url_raw( admin_url( 'profile.php' ) ),
					'initialTab'        => $initial_tab,
					'tabSlugs'          => $tab_slugs,
					'siteLocale'        => (string) get_locale(),
					'wpAdminLocale'     => function_exists( 'determine_locale' ) ? (string) determine_locale() : (string) get_locale(),
					'adminLang'         => $this->plugin->settings()->resolve_admin_language(),
					'version'           => MLBS_VERSION,
					'showUpgradeMenu'   => (bool) apply_filters( 'multibasa_show_upgrade_menu', true ),
					'canManageSettings' => $can_manage,
					'canTranslate'      => Roles::can_translate(),
					'brandName'         => $brand_label,
					'catalog'           => Settings::locale_catalog(),
				)
			);
			wp_localize_script( 'mlbs-admin-spa', 'mlbsAdminConfig', $boot_config );
		}
	}

	private function resolve_brand_label(): string {
		$label = (string) apply_filters( 'multibasa_admin_brand_label', 'MultiBasa' );
		return '' !== trim( $label ) ? $label : 'MultiBasa';
	}
}
