<?php
/**
 * Plugin Name:       MultiBasa - AI Multilingual & Translation Studio (BYOK)
 * Plugin URI:        https://multibasa.id
 * Description:       Production-grade Bring-Your-Own-Key (BYOK) AI translation plugin for WordPress, Gutenberg, Elementor, WooCommerce, SEO metadata, and .po/.mo/.l10n.php strings.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Tested up to:      7.1
 * Requires PHP:      8.0
 * Author:            MultiBasa
 * Author URI:        https://multibasa.id
 * License:           GPL-2.0-or-later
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

// If Pro build is being activated while Free (multibasa/multibasa.php) is already loaded,
// register Pro's activation hook BEFORE the MLBS_LOADED guard so Free is deactivated cleanly.
$mlbs_current_basename = plugin_basename( __FILE__ );
$mlbs_is_pro_file      = file_exists( plugin_dir_path( __FILE__ ) . 'src/Pro/Bootstrap.php' );

if ( $mlbs_is_pro_file && 'multibasa/multibasa.php' !== $mlbs_current_basename ) {
	register_activation_hook(
		__FILE__,
		static function ( bool $network_wide = false ): void {
			if ( ! function_exists( 'is_plugin_active' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			if ( is_plugin_active( 'multibasa/multibasa.php' ) ) {
				deactivate_plugins( 'multibasa/multibasa.php', true );
			}
			if ( class_exists( '\MultiBasa\Core\Activator' ) ) {
				\MultiBasa\Core\Activator::activate( $network_wide );
			}
		}
	);
}

// Guard against simultaneous execution of Free (multibasa) and Pro (multibasa-pro).
if ( defined( 'MLBS_LOADED' ) ) {
	return;
}
define( 'MLBS_LOADED', true );

define( 'MLBS_VERSION', '1.0.0' );
define( 'MLBS_DB_VERSION', '1.0.0' );
define( 'MLBS_FILE', __FILE__ );
define( 'MLBS_BASENAME', $mlbs_current_basename );
define( 'MLBS_DIR', plugin_dir_path( __FILE__ ) );
define( 'MLBS_URL', plugin_dir_url( __FILE__ ) );
define( 'MLBS_SLUG', 'multibasa' );
define( 'MLBS_PREFIX', 'mlbs_' );
define( 'MLBS_IS_PRO_BUILD', $mlbs_is_pro_file );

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

if ( ! ( $mlbs_is_pro_file && 'multibasa/multibasa.php' !== $mlbs_current_basename ) ) {
	register_activation_hook(
		__FILE__,
		static function ( bool $network_wide = false ): void {
			\MultiBasa\Core\Activator::activate( $network_wide );
		}
	);
}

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

// WordPress 6.7+ rule: load plugin textdomain strictly on 'init' (never earlier on 'plugins_loaded').
add_action(
	'init',
	static function (): void {
		load_plugin_textdomain(
			'multibasa',
			false,
			dirname( MLBS_BASENAME ) . '/languages'
		);
	},
	1
);

add_action(
	'plugins_loaded',
	static function (): void {
		if ( class_exists( '\MultiBasa\Core\Plugin' ) ) {
			\MultiBasa\Core\Plugin::instance()->boot();
		}
	}
);
