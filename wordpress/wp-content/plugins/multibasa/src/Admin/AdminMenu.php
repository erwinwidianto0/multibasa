<?php
/**
 * WordPress Admin Menu & Scoped React SPA Enqueue Handler.
 *
 * Strictly enqueues React SPA bundles ONLY on MultiBasa's own $hook_suffix screen
 * and supports Agency White-Label menu branding when active on Pro tier.
 *
 * @package MultiBasa\Admin
 */

declare(strict_types=1);

namespace MultiBasa\Admin;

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
		'analytics' => 'multibasa-analytics',
		'wizard'    => 'multibasa-wizard',
		'languages' => 'multibasa-languages',
		'providers' => 'multibasa-providers',
		'bulk'      => 'multibasa-bulk',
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
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_upgrade_menu_style' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'all_plugins', array( $this, 'filter_plugin_list_name' ), 20, 1 );
		if ( defined( 'MLBS_BASENAME' ) ) {
			add_filter( 'plugin_action_links_' . MLBS_BASENAME, array( $this, 'filter_plugin_action_links' ) );
			add_filter( 'plugin_row_meta', array( $this, 'filter_plugin_row_meta' ), 10, 2 );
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
		$label = 'en' === $this->plugin->settings()->resolve_admin_language() ? 'Settings' : 'Pengaturan';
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
		$translator_set = array( 'dashboard', 'bulk', 'gettext', 'glossary' );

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
				'analytics' => 'Analytics',
				'wizard'    => 'Setup Wizard',
				'languages' => 'Languages & URLs',
				'providers' => 'AI Providers',
				'bulk'      => 'Bulk Translate',
				'gettext'   => 'Theme & Plugins',
				'glossary'  => 'Glossary',
				'switcher'  => 'Switcher & Settings',
			)
			: array(
				'dashboard' => 'Ringkasan',
				'analytics' => 'Analytics',
				'wizard'    => 'Mulai Setup',
				'languages' => 'Bahasa & URL',
				'providers' => 'Provider AI',
				'bulk'      => 'Terjemahan Massal',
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
		$translator_set = array( 'dashboard', 'bulk', 'gettext', 'glossary' );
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
		$is_pro         = defined( 'MLBS_IS_PRO_BUILD' ) && MLBS_IS_PRO_BUILD;
		$can_manage     = Roles::can_manage();
		$translator_set = array( 'dashboard', 'bulk', 'gettext', 'glossary' );
		$tab_slugs      = self::TAB_SLUGS;
		if ( ! $is_pro ) {
			unset( $tab_slugs['license'] );
		}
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

		if ( file_exists( MLBS_DIR . 'assets/build/admin/index.css' ) ) {
			wp_enqueue_style( 'mlbs-admin-spa', MLBS_URL . 'assets/build/admin/index.css', array( 'wp-components' ), $ver );
		}
		// Load the exact frontend switcher stylesheet so Admin Live Preview matches the real frontend 1:1.
		if ( file_exists( MLBS_DIR . 'assets/frontend/switcher.css' ) ) {
			wp_enqueue_style( 'mlbs-switcher-preview', MLBS_URL . 'assets/frontend/switcher.css', array( 'mlbs-admin-spa' ), $ver );
		}

		// Allow companion add-on plugins to enqueue their own admin tab scripts cleanly.
		$addon_deps = (array) apply_filters( 'multibasa_enqueue_addon_assets', array(), $hook_suffix );
		foreach ( $addon_deps as $dep_handle ) {
			if ( is_string( $dep_handle ) && '' !== $dep_handle ) {
				$deps[] = $dep_handle;
			}
		}

		if ( file_exists( MLBS_DIR . 'assets/build/admin/index.js' ) ) {
			wp_enqueue_script( 'mlbs-admin-spa', MLBS_URL . 'assets/build/admin/index.js', $deps, $ver, true );
			wp_set_script_translations( 'mlbs-admin-spa', 'multibasa', MLBS_DIR . 'languages' );

			// Pass ONLY non-sensitive boot config — NEVER pass BYOK API keys or license keys!
			$brand_label = $this->resolve_brand_label();
			$tab_slugs   = (array) apply_filters( 'multibasa_admin_tab_slugs', self::TAB_SLUGS );
			$boot_config = (array) apply_filters(
				'multibasa_admin_config',
				array(
					'restUrl'                   => esc_url_raw( rest_url( RestController::NAMESPACE ) ),
					'nonce'                     => wp_create_nonce( 'wp_rest' ),
					'flagsUrl'                  => esc_url_raw( MLBS_URL . 'assets/flags/' ),
					'logoUrl'                   => esc_url_raw( MLBS_URL . 'assets/images/logo.svg' ),
					'isWhiteLabel'              => 'MultiBasa' !== $brand_label,
					'adminBaseUrl'              => esc_url_raw( admin_url( 'admin.php' ) ),
					'profileUrl'                => esc_url_raw( admin_url( 'profile.php' ) ),
					'initialTab'                => $initial_tab,
					'tabSlugs'                  => $tab_slugs,
					'siteLocale'                => (string) get_locale(),
					'wpAdminLocale'             => function_exists( 'determine_locale' ) ? (string) determine_locale() : (string) get_locale(),
					'adminLang'                 => $this->plugin->settings()->resolve_admin_language(),
					'version'                   => MLBS_VERSION,
					'supportsMultipleLanguages' => $this->plugin->supports_multiple_languages(),
					'showUpgradeMenu'           => (bool) apply_filters( 'multibasa_show_upgrade_menu', true ),
					'canManageSettings'         => $can_manage,
					'canTranslate'              => Roles::can_translate(),
					'brandName'                 => $brand_label,
					'catalog'                   => Settings::locale_catalog(),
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
