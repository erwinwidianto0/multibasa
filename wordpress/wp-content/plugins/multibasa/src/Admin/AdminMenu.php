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
use MultiBasa\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AdminMenu {

	private Plugin $plugin;
	private string $page_hook = '';

	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function register_menu(): void {
		$brand = $this->resolve_brand_label();

		$this->page_hook = (string) add_menu_page(
			$brand,
			$brand,
			'manage_options',
			'multibasa',
			array( $this, 'render_page' ),
			'dashicons-translation',
			58
		);
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin mengakses halaman ini.', 'multibasa' ) );
		}

		echo '<div class="wrap"><div id="mlbs-admin-root"></div></div>';
	}

	/**
	 * Enqueue compiled @wordpress/scripts React SPA strictly on MultiBasa's own admin page.
	 *
	 * @param string $hook_suffix Current WP Admin page hook.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( '' === $this->page_hook || $hook_suffix !== $this->page_hook ) {
			return;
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

			wp_enqueue_script( 'mlbs-pro-admin', MLBS_URL . 'assets/build/pro/index.js', $pro_deps, $pro_ver, true );
			$deps[] = 'mlbs-pro-admin';
		}

		if ( file_exists( MLBS_DIR . 'assets/build/admin/index.js' ) ) {
			wp_enqueue_script( 'mlbs-admin-spa', MLBS_URL . 'assets/build/admin/index.js', $deps, $ver, true );
			wp_set_script_translations( 'mlbs-admin-spa', 'multibasa', MLBS_DIR . 'languages' );

			// Pass ONLY non-sensitive boot config — NEVER pass BYOK API keys or license keys!
			wp_localize_script(
				'mlbs-admin-spa',
				'mlbsAdminConfig',
				array(
					'restUrl'    => esc_url_raw( rest_url( RestController::NAMESPACE ) ),
					'nonce'      => wp_create_nonce( 'wp_rest' ),
					'flagsUrl'   => esc_url_raw( MLBS_URL . 'assets/flags/' ),
					'siteLocale' => (string) get_locale(),
					'version'    => MLBS_VERSION,
					'isProBuild' => defined( 'MLBS_IS_PRO_BUILD' ) && MLBS_IS_PRO_BUILD,
					'brandName'  => $this->resolve_brand_label(),
					'catalog'    => Settings::locale_catalog(),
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
