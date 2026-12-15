<?php
/**
 * Uninstall cleanup for MultiBasa Pro companion add-on.
 *
 * @package MultiBasa\Pro
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$mlbs_pro_cleanup = static function (): void {
	$settings = get_option( 'mlbs_settings', array() );
	if ( is_array( $settings ) && ! empty( $settings['delete_data_on_uninstall'] ) ) {
		global $wpdb;
		foreach ( array( $wpdb->prefix . 'mlbs_jobs', $wpdb->prefix . 'mlbs_analytics' ) as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
		}
		delete_option( 'mlbs_pro_db_version' );
		delete_option( 'mlbs_license_state' );
		delete_option( 'mlbs_pro_license_key' );
		delete_transient( 'mlbs_rt_presence' );
	}
	wp_clear_scheduled_hook( 'mlbs_process_queue' );
	wp_clear_scheduled_hook( 'mlbs_daily_license_check' );
	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		as_unschedule_all_actions( 'mlbs_process_queue', null, 'multibasa' );
	}
};

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $mlbs_sid ) {
		switch_to_blog( (int) $mlbs_sid );
		$mlbs_pro_cleanup();
		restore_current_blog();
	}
} else {
	$mlbs_pro_cleanup();
}
