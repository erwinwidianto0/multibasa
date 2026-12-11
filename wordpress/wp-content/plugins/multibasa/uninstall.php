<?php
/**
 * Multisite-safe uninstall cleanup for MultiBasa.
 *
 * Only removes database tables and options when the administrator has explicitly
 * opted in via Settings -> Delete all data on uninstall.
 *
 * @package MultiBasa
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$mlbs_cleanup_site = static function (): void {
	$settings = get_option( 'mlbs_settings', array() );
	if ( ! is_array( $settings ) || empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	global $wpdb;
	$tables = array(
		$wpdb->prefix . 'mlbs_translations',
		$wpdb->prefix . 'mlbs_glossary',
		$wpdb->prefix . 'mlbs_logs',
	);

	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
	}

	$options = array(
		'mlbs_settings',
		'mlbs_db_version',
		'mlbs_api_keys',
		'mlbs_telemetry_state',
		'mlbs_flush_rewrite_rules',
		'mlbs_roles_version',
		'mlbs_official_packs',
		'mlbs_storage_migration_state',
		'mlbs_storage_blocked_notice',
		'mlbs_storage_legacy_blocked_notice',
		'mlbs_legacy_html_sanitized_version',
		'mlbs_legacy_html_sanitized_cursor',
		'mlbs_slug_unicode_v2',
		'mlbs_lang_config_cache',
	);
	foreach ( $options as $opt ) {
		delete_option( $opt );
	}
	delete_transient( 'mlbs_storage_http_probe_v1' );
	delete_transient( 'mlbs_legacy_storage_http_probe_v1' );
	delete_transient( 'mlbs_telemetry_opt_out_backoff' );
	delete_transient( 'mlbs_legacy_html_migration_lock' );

	// Safely remove compiled files strictly inside verified `uploads/multibasa` root only.
	if ( ! class_exists( '\MultiBasa\Core\LanguageStorage' ) && file_exists( __DIR__ . '/src/Core/LanguageStorage.php' ) ) {
		require_once __DIR__ . '/src/Core/LanguageStorage.php';
	}
	if ( class_exists( '\MultiBasa\Core\LanguageStorage' ) ) {
		( new \MultiBasa\Core\LanguageStorage() )->uninstall_cleanup_storage();
	}

	// Remove custom MultiBasa Translator role & delegated capabilities cleanly.
	$mlbs_roles_obj = function_exists( 'wp_roles' ) ? wp_roles() : null;
	if ( is_object( $mlbs_roles_obj ) && is_array( $mlbs_roles_obj->roles ) ) {
		foreach ( array_keys( $mlbs_roles_obj->roles ) as $mlbs_role_slug ) {
			$mlbs_role = get_role( (string) $mlbs_role_slug );
			if ( $mlbs_role instanceof \WP_Role && $mlbs_role->has_cap( 'mlbs_translate_content' ) ) {
				$mlbs_role->remove_cap( 'mlbs_translate_content' );
			}
		}
	}
	if ( function_exists( 'remove_role' ) ) {
		remove_role( 'mlbs_translator' );
	}

	wp_clear_scheduled_hook( 'mlbs_prune_logs' );
	wp_clear_scheduled_hook( 'mlbs_weekly_telemetry_ping' );
	wp_clear_scheduled_hook( 'mlbs_telemetry_opt_out_retry' );
};

if ( is_multisite() ) {
	$mlbs_site_ids = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $mlbs_site_ids as $mlbs_site_id ) {
		switch_to_blog( (int) $mlbs_site_id );
		$mlbs_cleanup_site();
		restore_current_blog();
	}
} else {
	$mlbs_cleanup_site();
}
