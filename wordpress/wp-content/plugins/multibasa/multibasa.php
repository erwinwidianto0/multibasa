<?php
/**
 * Plugin Name:       MultiBasa
 * Plugin URI:        https://multibasa.com
 * Description:       Bring-Your-Own-Key (BYOK) AI bilingual translation plugin for WordPress posts, pages, Gutenberg blocks, SEO hreflang, and .po/.mo catalogs.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            MultiBasa
 * Author URI:        https://github.com/erwinwidianto0
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       multibasa
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:      9.8
 *
 * @package MultiBasa
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mlbs_current_basename = plugin_basename( __FILE__ );

if ( defined( 'MLBS_LOADED' ) ) {
	return;
}
define( 'MLBS_LOADED', true );

define( 'MLBS_VERSION', '1.0.0' );
define( 'MLBS_DB_VERSION', '1.1.0' );
define( 'MLBS_FILE', __FILE__ );
define( 'MLBS_BASENAME', $mlbs_current_basename );
define( 'MLBS_DIR', plugin_dir_path( __FILE__ ) );
define( 'MLBS_URL', plugin_dir_url( __FILE__ ) );
define( 'MLBS_SLUG', 'multibasa' );
define( 'MLBS_PREFIX', 'mlbs_' );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix   = 'MultiBasa\\';
		$base_dir = MLBS_DIR . 'src/';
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
	static function ( bool $network_wide = false ): void {
		\MultiBasa\Core\Activator::activate( $network_wide );
	}
);

register_deactivation_hook(
	__FILE__,
	static function (): void {
		\MultiBasa\Core\Deactivator::deactivate();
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

// WordPress 4.6+ automatically loads plugin translations from WordPress.org for the `multibasa` text domain.

add_action(
	'plugins_loaded',
	static function (): void {
		if ( class_exists( '\MultiBasa\Core\Plugin' ) ) {
			\MultiBasa\Core\Plugin::instance()->boot();
		}
	}
);
