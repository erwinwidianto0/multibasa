<?php
/**
 * Companion Pro Add-on Bootstrap for MultiBasa.
 *
 * Hooks cleanly into MultiBasa (Free) via standard WordPress filters/actions to add
 * Unlimited Target Languages, Agency White-Label branding, License Management, and
 * 1-click self-hosted Pro auto-updates.
 *
 * @package MultiBasa\Pro
 */

declare(strict_types=1);

namespace MultiBasa\Pro;

use MultiBasa\Core\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Bootstrap {

	private static ?self $instance = null;
	private Plugin $plugin;
	private bool $booted = false;

	private LicenseClient $license;
	private SelfHostedUpdater $updater;

	private function __construct( Plugin $plugin ) {
		$this->plugin  = $plugin;
		$this->license = new LicenseClient( $plugin->crypto() );
		$this->updater = new SelfHostedUpdater(
			$this->license,
			defined( 'MLBS_PRO_BASENAME' ) ? (string) MLBS_PRO_BASENAME : 'multibasa-pro/multibasa-pro.php'
		);
	}

	public static function instance( Plugin $plugin ): self {
		if ( null === self::$instance ) {
			self::$instance = new self( $plugin );
		}
		return self::$instance;
	}

	/**
	 * Boot Pro companion hooks, license cron, REST routes, admin UI, and auto-updater.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		if ( ! wp_next_scheduled( 'mlbs_daily_license_check' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'mlbs_daily_license_check' );
		}
		add_action(
			'mlbs_daily_license_check',
			function (): void {
				$this->license->validate( false );
			}
		);

		// Feature hooks into MultiBasa (Free).
		add_filter( 'multibasa_show_upgrade_menu', '__return_false' );
		add_filter( 'multibasa_supports_multiple_languages', array( $this, 'filter_supports_multiple_languages' ) );
		add_filter( 'multibasa_admin_brand_label', array( $this, 'filter_admin_brand_label' ) );
		add_filter( 'multibasa_plugin_list_entry', array( $this, 'filter_plugin_list_entry' ) );
		add_filter( 'multibasa_admin_submenus', array( $this, 'filter_admin_submenus' ), 10, 2 );
		add_filter( 'multibasa_admin_tab_slugs', array( $this, 'filter_admin_tab_slugs' ) );
		add_filter( 'multibasa_enqueue_addon_assets', array( $this, 'enqueue_admin_assets' ), 10, 2 );
		add_filter( 'multibasa_admin_config', array( $this, 'filter_admin_config' ) );
		add_filter( 'multibasa_admin_stats', array( $this, 'filter_admin_stats' ) );
		add_action( 'multibasa_register_rest_routes', array( $this, 'register_rest_routes' ), 10, 3 );

		$this->updater->register_hooks();

		do_action( 'mlbs_pro_booted', $this );
	}

	public function license(): LicenseClient {
		return $this->license;
	}

	public function updater(): SelfHostedUpdater {
		return $this->updater;
	}

	public function filter_supports_multiple_languages( bool $supported ): bool {
		return $supported || $this->license->is_active();
	}

	public function filter_admin_brand_label( string $label ): string {
		$wl = $this->plugin->settings()->get( 'white_label', array() );
		if ( is_array( $wl ) && ! empty( $wl['enabled'] ) && $this->license->is_active( 'white_label' ) ) {
			$custom = trim( (string) ( $wl['menu_label'] ?? '' ) );
			if ( '' !== $custom ) {
				return $custom;
			}
		}
		return $label;
	}

	/**
	 * @param array<string, mixed> $entry Plugin list metadata row.
	 * @return array<string, mixed>
	 */
	public function filter_plugin_list_entry( array $entry ): array {
		$wl = $this->plugin->settings()->get( 'white_label', array() );
		if ( is_array( $wl ) && ! empty( $wl['enabled'] ) && $this->license->is_active( 'white_label' ) ) {
			$custom_name = trim( (string) ( $wl['plugin_name'] ?? '' ) );
			if ( '' !== $custom_name ) {
				$entry['Name']  = $custom_name;
				$entry['Title'] = $custom_name;
			}
			if ( ! empty( $wl['hide_links'] ) ) {
				$entry['Author']    = $custom_name ?: 'Agency';
				$entry['AuthorURI'] = '';
				$entry['PluginURI'] = '';
			}
		}
		return $entry;
	}

	/**
	 * @param array<string, string> $submenus Submenu map.
	 * @return array<string, string>
	 */
	public function filter_admin_submenus( array $submenus, string $admin_lang = 'id' ): array {
		$submenus['license'] = 'en' === $admin_lang ? 'License & Pro' : 'Lisensi & Pro';
		return $submenus;
	}

	/**
	 * @param array<string, string> $slugs Tab slug map.
	 * @return array<string, string>
	 */
	public function filter_admin_tab_slugs( array $slugs ): array {
		$slugs['license'] = 'multibasa-license';
		return $slugs;
	}

	/**
	 * @param array<int, string> $deps Existing script dependencies.
	 * @return array<int, string>
	 */
	public function enqueue_admin_assets( array $deps ): array {
		if ( ! defined( 'MLBS_PRO_DIR' ) || ! defined( 'MLBS_PRO_URL' ) ) {
			return $deps;
		}
		$js_path = MLBS_PRO_DIR . 'assets/build/index.js';
		if ( ! file_exists( $js_path ) ) {
			return $deps;
		}
		$asset_path = MLBS_PRO_DIR . 'assets/build/index.asset.php';
		$asset      = file_exists( $asset_path )
			? require $asset_path
			: array(
				'dependencies' => array( 'wp-element', 'wp-api-fetch' ),
				'version'      => MLBS_PRO_VERSION,
			);
		$pro_deps   = is_array( $asset['dependencies'] ?? null ) ? $asset['dependencies'] : array();
		$pro_ver    = (string) ( $asset['version'] ?? MLBS_PRO_VERSION );

		if ( file_exists( MLBS_PRO_DIR . 'assets/build/index.css' ) ) {
			wp_enqueue_style( 'mlbs-pro-admin', MLBS_PRO_URL . 'assets/build/index.css', array( 'mlbs-admin-spa' ), $pro_ver );
		}
		wp_enqueue_script( 'mlbs-pro-admin', MLBS_PRO_URL . 'assets/build/index.js', $pro_deps, $pro_ver, true );
		$deps[] = 'mlbs-pro-admin';
		return $deps;
	}

	/**
	 * @param array<string, mixed> $config Admin SPA boot config.
	 * @return array<string, mixed>
	 */
	public function filter_admin_config( array $config ): array {
		$config['supportsMultipleLanguages'] = $this->license->is_active();
		$config['isProActive']               = $this->license->is_active();
		$config['proVersion']                = defined( 'MLBS_PRO_VERSION' ) ? MLBS_PRO_VERSION : '1.0.0';
		return $config;
	}

	/**
	 * @param array<string, mixed> $stats Dashboard stats payload.
	 * @return array<string, mixed>
	 */
	public function filter_admin_stats( array $stats ): array {
		$lic_state                              = $this->license->get_state();
		$stats['is_pro_active']                 = $this->license->is_active();
		$stats['has_pro_addon']                 = true;
		$stats['supports_multiple_languages']   = $this->license->is_active();
		$stats['system_health']['license_plan'] = (string) ( $lic_state['plan'] ?? '' );
		$stats['system_health']['license_expires_at'] = $lic_state['expires_at'] ?? null;
		return $stats;
	}

	public function register_rest_routes( string $namespace, callable $admin_perm ): void {
		register_rest_route(
			$namespace,
			'/license',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_license_state' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/license/activate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'activate_license' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/license/deactivate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'deactivate_license' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/license/validate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'validate_license' ),
				'permission_callback' => $admin_perm,
			)
		);
	}

	public function get_license_state(): \WP_REST_Response {
		$state = $this->license->validate( true );
		return rest_ensure_response(
			array(
				'state'           => $state,
				'is_active'       => $this->license->is_active(),
				'can_white_label' => $this->license->is_active( 'white_label' ),
				'current_domain'  => $this->license->normalize_domain( home_url() ),
				'is_local_domain' => $this->license->is_local_domain( $this->license->normalize_domain( home_url() ) ),
				'api_base_url'    => $this->license->get_api_base_url(),
			)
		);
	}

	public function activate_license( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		return rest_ensure_response( $this->license->activate( (string) ( $body['license_key'] ?? '' ) ) );
	}

	public function deactivate_license(): \WP_REST_Response {
		return rest_ensure_response( $this->license->deactivate() );
	}

	public function validate_license(): \WP_REST_Response {
		$state = $this->license->validate( true );
		return rest_ensure_response(
			array(
				'ok'        => $this->license->is_active(),
				'state'     => $state,
				'is_active' => $this->license->is_active(),
			)
		);
	}
}
