<?php
/**
 * Multisite-safe activation handler for MultiBasa.
 *
 * @package MultiBasa\Core
 */

declare(strict_types=1);

namespace MultiBasa\Core;

use MultiBasa\Database\Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Activator {

	/**
	 * Run plugin activation on single site or across Multisite network.
	 *
	 * @param bool $network_wide Whether network-activated on Multisite.
	 * @return void
	 */
	public static function activate( bool $network_wide = false ): void {
		if ( is_multisite() && $network_wide ) {
			$site_ids = get_sites( array( 'fields' => 'ids' ) );
			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::activate_site();
				restore_current_blog();
			}
			return;
		}

		self::activate_site();
	}

	/**
	 * Install tables, default settings, scheduled maintenance, and rewrite flag for the current site.
	 *
	 * @return void
	 */
	public static function activate_site(): void {
		Schema::install();
		( new \MultiBasa\Database\TranslationRepo() )->maybe_run_legacy_html_migration();

		$settings = new Settings();
		$settings->ensure_defaults();

		Roles::sync( (array) $settings->get( 'translator_roles', array() ) );

		if ( ! wp_next_scheduled( 'mlbs_prune_logs' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'mlbs_prune_logs' );
		}

		update_option( 'mlbs_flush_rewrite_rules', 1, false );
	}

	/**
	 * Hook callback for newly created sites in a WordPress Multisite network.
	 *
	 * @param \WP_Site $new_site Newly initialized site object.
	 * @return void
	 */
	public static function on_new_site( \WP_Site $new_site ): void {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( defined( 'MLBS_BASENAME' ) && is_plugin_active_for_network( MLBS_BASENAME ) ) {
			switch_to_blog( (int) $new_site->blog_id );
			self::activate_site();
			restore_current_blog();
		}
	}
}
