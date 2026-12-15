<?php
/**
 * Plugin Name:       MultiBasa Pro
 * Plugin URI:        https://multibasa.com/
 * Description:       Companion Pro add-on for MultiBasa: Async Bulk Queue (WP-Cron/Action Scheduler) & Auto-Translate on Publish/Update, Live Editor Auto-Page, Cookieless Local & Realtime Analytics, and Agency White-Label. Requires MultiBasa (Free).
 * Version:           1.1.4
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Requires Plugins:  multibasa
 * Author:            MultiBasa
 * Author URI:        https://multibasa.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       multibasa-pro
 * WC requires at least: 8.0
 * WC tested up to:      9.8
 *
 * @package MultiBasa\Pro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'MLBS_PRO_LOADED' ) ) {
	return;
}
define( 'MLBS_PRO_LOADED', true );

define( 'MLBS_PRO_VERSION', '1.1.4' );
define( 'MLBS_PRO_FILE', __FILE__ );
define( 'MLBS_PRO_BASENAME', plugin_basename( __FILE__ ) );
define( 'MLBS_PRO_DIR', plugin_dir_path( __FILE__ ) );
define( 'MLBS_PRO_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix   = 'MultiBasa\\Pro\\';
		$base_dir = MLBS_PRO_DIR . 'src/';
		$len      = strlen( $prefix );
		if ( 0 !== strncmp( $prefix, $class_name, $len ) ) {
			return;
		}
		$relative_class = substr( $class_name, $len );
		$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';
		if ( file_exists( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook(
	__FILE__,
	static function (): void {
		\MultiBasa\Pro\Database\ProSchema::install();
	}
);

register_deactivation_hook(
	__FILE__,
	static function (): void {
		wp_clear_scheduled_hook( 'mlbs_process_queue' );
		wp_clear_scheduled_hook( 'mlbs_daily_license_check' );
	}
);

// Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				__FILE__,
				true
			);
		}
	}
);

// Register excluded query vars early (priority 5, before MultiBasa Free boots at priority 10)
// so Router always recognizes `mlbs_track` on the initial request.
add_filter(
	'multibasa_excluded_query_vars',
	static function ( mixed $vars ): array {
		$list   = is_array( $vars ) ? $vars : array();
		$list[] = 'mlbs_track';
		return array_values( array_unique( array_map( 'strval', $list ) ) );
	},
	5
);

add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! class_exists( '\MultiBasa\Core\Plugin' ) ) {
			add_action(
				'admin_notices',
				static function (): void {
					if ( ! current_user_can( 'activate_plugins' ) ) {
						return;
					}
					echo '<div class="notice notice-warning"><p><strong>MultiBasa Pro</strong> requires the <strong>MultiBasa</strong> (Free) plugin to be installed and activated.</p></div>';
				}
			);
			return;
		}

		\MultiBasa\Pro\Bootstrap::instance( \MultiBasa\Core\Plugin::instance() )->boot();
	},
	20
);
