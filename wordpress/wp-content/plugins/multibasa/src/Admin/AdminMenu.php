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
		'license'   => 'multibasa-license',
	);

	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'all_plugins', array( $this, 'filter_plugin_list_name' ), 20, 1 );
	}

	/**
	 * Dynamically reflect active edition (or Agency White-Label name) on WP Admin -> Plugins screen.
	 * Unlicensed installs always display cleanly without a "Pro" suffix.
	 *
	 * @param mixed $plugins All installed plugins array.
	 * @return mixed
	 */
	public function filter_plugin_list_name( mixed $plugins ): mixed {
		if ( ! is_array( $plugins ) || ! defined( 'MLBS_BASENAME' ) || ! isset( $plugins[ MLBS_BASENAME ] ) ) {
			return $plugins;
		}

		$wl = $this->plugin->settings()->get( 'white_label', array() );
		if ( is_array( $wl ) && ! empty( $wl['enabled'] ) && $this->plugin->is_pro_licensed( 'white_label' ) ) {
			$custom_name = trim( (string) ( $wl['plugin_name'] ?? '' ) );
			if ( '' !== $custom_name ) {
				$plugins[ MLBS_BASENAME ]['Name']  = $custom_name;
				$plugins[ MLBS_BASENAME ]['Title'] = $custom_name;
			}
			if ( ! empty( $wl['hide_links'] ) ) {
				$plugins[ MLBS_BASENAME ]['Author']    = $custom_name ?: 'Agency';
				$plugins[ MLBS_BASENAME ]['AuthorURI'] = '';
				$plugins[ MLBS_BASENAME ]['PluginURI'] = '';
			}
			return $plugins;
		}

		if ( $this->plugin->is_pro_licensed() ) {
			$pro_title                         = 'MultiBasa Pro - AI Multilingual & Translation Studio (BYOK)';
			$plugins[ MLBS_BASENAME ]['Name']  = $pro_title;
			$plugins[ MLBS_BASENAME ]['Title'] = $pro_title;
		} else {
			$free_title                        = 'MultiBasa - AI Multilingual & Translation Studio (BYOK)';
			$plugins[ MLBS_BASENAME ]['Name']  = $free_title;
			$plugins[ MLBS_BASENAME ]['Title'] = $free_title;
		}

		return $plugins;
	}

	public function register_menu(): void {
		$brand          = $this->resolve_brand_label();
		$is_pro         = defined( 'MLBS_IS_PRO_BUILD' ) && MLBS_IS_PRO_BUILD;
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
		if ( $is_pro ) {
			$submenus['license'] = 'en' === $admin_lang ? 'License & Pro' : 'Lisensi & Pro';
		}

		foreach ( $submenus as $tab_id => $label ) {
			$slug = self::TAB_SLUGS[ $tab_id ];
			$cap  = in_array( $tab_id, $translator_set, true ) ? $translate_cap : 'manage_options';
			$hook = (string) add_submenu_page(
				self::TAB_SLUGS['dashboard'],
				$label . ' — ' . $brand,
				$label,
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

		// Enqueue isolated Pro UI bundle strictly on Pro builds (stripped from WP.org Free .zip).
		if ( defined( 'MLBS_IS_PRO_BUILD' ) && MLBS_IS_PRO_BUILD && file_exists( MLBS_DIR . 'assets/build/pro/index.js' ) ) {
			$pro_asset_path = MLBS_DIR . 'assets/build/pro/index.asset.php';
			$pro_asset      = file_exists( $pro_asset_path )
				? require $pro_asset_path
				: array(
					'dependencies' => array( 'wp-element', 'wp-api-fetch' ),
					'version'      => MLBS_VERSION,
				);
			$pro_deps       = is_array( $pro_asset['dependencies'] ?? null ) ? $pro_asset['dependencies'] : array();
			$pro_ver        = (string) ( $pro_asset['version'] ?? MLBS_VERSION );

			if ( file_exists( MLBS_DIR . 'assets/build/pro/index.css' ) ) {
				wp_enqueue_style( 'mlbs-pro-admin', MLBS_URL . 'assets/build/pro/index.css', array( 'mlbs-admin-spa' ), $pro_ver );
			}
			wp_enqueue_script( 'mlbs-pro-admin', MLBS_URL . 'assets/build/pro/index.js', $pro_deps, $pro_ver, true );
			$deps[] = 'mlbs-pro-admin';
		}

		if ( file_exists( MLBS_DIR . 'assets/build/admin/index.js' ) ) {
			wp_enqueue_script( 'mlbs-admin-spa', MLBS_URL . 'assets/build/admin/index.js', $deps, $ver, true );
			wp_set_script_translations( 'mlbs-admin-spa', 'multibasa', MLBS_DIR . 'languages' );

			// Pass ONLY non-sensitive boot config — NEVER pass BYOK API keys or license keys!
			$is_pro_active = $this->plugin->is_pro_licensed();
			$brand_label   = $this->resolve_brand_label();
			wp_localize_script(
				'mlbs-admin-spa',
				'mlbsAdminConfig',
				array(
					'restUrl'          => esc_url_raw( rest_url( RestController::NAMESPACE ) ),
					'nonce'            => wp_create_nonce( 'wp_rest' ),
					'flagsUrl'         => esc_url_raw( MLBS_URL . 'assets/flags/' ),
					'logoUrl'          => esc_url_raw( MLBS_URL . 'assets/images/logo.svg' ),
					'isWhiteLabel'     => 'MultiBasa' !== $brand_label,
					'adminBaseUrl'     => esc_url_raw( admin_url( 'admin.php' ) ),
					'profileUrl'        => esc_url_raw( admin_url( 'profile.php' ) ),
					'initialTab'       => $initial_tab,
					'tabSlugs'         => $tab_slugs,
					'siteLocale'       => (string) get_locale(),
					'wpAdminLocale'    => function_exists( 'determine_locale' ) ? (string) determine_locale() : (string) get_locale(),
					'adminLang'        => $this->plugin->settings()->resolve_admin_language(),
					'version'          => MLBS_VERSION,
					'isProBuild'        => $is_pro,
					'isProActive'       => $is_pro_active,
					'canManageSettings' => $can_manage,
					'canTranslate'      => Roles::can_translate(),
					'maxTargetLocales'  => $this->plugin->max_target_locales(),
					'brandName'         => $brand_label,
					'catalog'           => Settings::locale_catalog(),
				)
			);
		}
	}

	private function resolve_brand_label(): string {
		$wl = $this->plugin->settings()->get( 'white_label', array() );
		if (
			is_array( $wl ) &&
			! empty( $wl['enabled'] ) &&
			class_exists( '\MultiBasa\Pro\Bootstrap' ) &&
			\MultiBasa\Pro\Bootstrap::instance( $this->plugin )->license()->is_active( 'white_label' )
		) {
			$custom = trim( (string) ( $wl['menu_label'] ?? '' ) );
			if ( '' !== $custom ) {
				return $custom;
			}
		}
		return 'MultiBasa';
	}
}
