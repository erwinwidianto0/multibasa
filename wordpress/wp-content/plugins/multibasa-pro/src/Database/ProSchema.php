<?php
/**
 * Database schema manager for MultiBasa Pro companion tables ({prefix}mlbs_jobs & {prefix}mlbs_analytics).
 *
 * @package MultiBasa\Pro\Database
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ProSchema {

	public const DB_VERSION_OPTION = 'mlbs_pro_db_version';
	public const DB_VERSION        = '1.0.1';

	public static function jobs_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'mlbs_jobs';
	}

	public static function analytics_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'mlbs_analytics';
	}

	public static function install(): void {
		global $wpdb;

		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$charset_collate = $wpdb->get_charset_collate();
		$t_jobs          = self::jobs_table();
		$t_analytics     = self::analytics_table();

		$sql_jobs = "CREATE TABLE {$t_jobs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
			job_type VARCHAR(32) NOT NULL,
			target_locale VARCHAR(16) NOT NULL,
			total_items INT UNSIGNED NOT NULL DEFAULT 0,
			processed_items INT UNSIGNED NOT NULL DEFAULT 0,
			failed_items INT UNSIGNED NOT NULL DEFAULT 0,
			status VARCHAR(20) NOT NULL DEFAULT 'queued',
			payload LONGTEXT NULL,
			last_error TEXT NULL,
			retry_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
			next_run_at DATETIME NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_status_next (status, next_run_at),
			KEY idx_created_by (created_by)
		) {$charset_collate};";

		$sql_analytics = "CREATE TABLE {$t_analytics} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			visitor_hash CHAR(16) NOT NULL DEFAULT '',
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			visitor_role VARCHAR(16) NOT NULL DEFAULT 'guest',
			event_type VARCHAR(16) NOT NULL DEFAULT 'view',
			locale VARCHAR(16) NOT NULL DEFAULT '',
			from_locale VARCHAR(16) NOT NULL DEFAULT '',
			page_path VARCHAR(255) NOT NULL DEFAULT '/',
			page_title VARCHAR(160) NOT NULL DEFAULT '',
			object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			switch_source VARCHAR(24) NOT NULL DEFAULT '',
			browser_lang VARCHAR(16) NOT NULL DEFAULT '',
			country_code VARCHAR(8) NOT NULL DEFAULT '',
			device_type VARCHAR(16) NOT NULL DEFAULT 'desktop',
			browser_name VARCHAR(24) NOT NULL DEFAULT '',
			referrer_host VARCHAR(120) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_created_event (created_at, event_type),
			KEY idx_locale_created (locale, created_at),
			KEY idx_visitor_created (visitor_hash, created_at),
			KEY idx_user_id (user_id),
			KEY idx_path_created (page_path(100), created_at)
		) {$charset_collate};";

		dbDelta( $sql_jobs );
		dbDelta( $sql_analytics );

		$all_exist = true;
		foreach ( array( $t_jobs, $t_analytics ) as $tbl ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tbl ) ) !== $tbl ) {
				$all_exist = false;
				break;
			}
		}

		if ( $all_exist ) {
			update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );
		}
	}

	public static function maybe_upgrade(): void {
		$installed = (string) get_option( self::DB_VERSION_OPTION, '' );
		if ( '' === $installed || version_compare( $installed, self::DB_VERSION, '<' ) ) {
			self::install();
		}
	}
}
