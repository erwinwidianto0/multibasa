<?php
/**
 * Custom database schema creation and versioned auto-upgrade via dbDelta().
 *
 * @package MultiBasa\Database
 */

declare(strict_types=1);

namespace MultiBasa\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Schema {

	public const DB_VERSION_OPTION = 'mlbs_db_version';

	public static function translations_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'mlbs_translations';
	}

	public static function glossary_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'mlbs_glossary';
	}

	public static function logs_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'mlbs_logs';
	}

	/**
	 * Create or upgrade core MultiBasa custom tables using dbDelta().
	 *
	 * @return void
	 */
	public static function install(): void {
		global $wpdb;

		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$charset_collate = $wpdb->get_charset_collate();
		$t_trans         = self::translations_table();
		$t_glossary      = self::glossary_table();
		$t_logs          = self::logs_table();

		$sql_translations = "CREATE TABLE {$t_trans} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			object_type VARCHAR(32) NOT NULL DEFAULT 'string',
			object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			field_key VARCHAR(100) NOT NULL DEFAULT '',
			source_locale VARCHAR(16) NOT NULL,
			target_locale VARCHAR(16) NOT NULL,
			source_hash CHAR(64) NOT NULL,
			source_text LONGTEXT NOT NULL,
			translated_text LONGTEXT NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'published',
			is_manual TINYINT(1) NOT NULL DEFAULT 0,
			provider VARCHAR(32) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_hash_locale_ctx (source_hash(64), target_locale(16), object_type(20), object_id, field_key(50)),
			KEY idx_object_locale (object_type(20), object_id, target_locale(16)),
			KEY idx_slug_lookup (object_type(20), field_key(50), target_locale(16)),
			KEY idx_status (status)
		) {$charset_collate};";

		$sql_glossary = "CREATE TABLE {$t_glossary} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			source_term VARCHAR(191) NOT NULL,
			target_term VARCHAR(191) NOT NULL DEFAULT '',
			target_locale VARCHAR(16) NOT NULL,
			lock_term TINYINT(1) NOT NULL DEFAULT 0,
			case_sensitive TINYINT(1) NOT NULL DEFAULT 0,
			notes VARCHAR(255) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_term_locale (source_term(150), target_locale(16)),
			KEY idx_locale (target_locale)
		) {$charset_collate};";

		$sql_logs = "CREATE TABLE {$t_logs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			provider VARCHAR(32) NOT NULL DEFAULT '',
			action VARCHAR(48) NOT NULL DEFAULT 'translate',
			target_locale VARCHAR(16) NOT NULL DEFAULT '',
			chars_in INT UNSIGNED NOT NULL DEFAULT 0,
			chars_out INT UNSIGNED NOT NULL DEFAULT 0,
			status VARCHAR(20) NOT NULL DEFAULT 'ok',
			message TEXT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_created_at (created_at),
			KEY idx_provider_status (provider, status)
		) {$charset_collate};";

		// dbDelta() returns planned changes, not a reliable success flag. Reset and
		// inspect wpdb's error state after every statement so a failed upgrade never
		// advances the schema version marker.
		foreach ( array( $sql_translations, $sql_glossary, $sql_logs ) as $sql ) {
			$wpdb->last_error = '';
			dbDelta( $sql );
			if ( '' !== (string) $wpdb->last_error ) {
				return;
			}
		}

		$all_exist = true;
		foreach ( array( $t_trans, $t_glossary, $t_logs ) as $tbl ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Activation table-existence verification after dbDelta().
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tbl ) ) !== $tbl ) {
				$all_exist = false;
				break;
			}
		}

		if ( $all_exist ) {
			update_option( self::DB_VERSION_OPTION, defined( 'MLBS_DB_VERSION' ) ? MLBS_DB_VERSION : '1.1.0', false );
		}
	}

	/**
	 * Automatically run incremental DB upgrades after 1-click plugin updates without reactivation.
	 *
	 * @return void
	 */
	public static function maybe_upgrade(): void {
		$target    = defined( 'MLBS_DB_VERSION' ) ? MLBS_DB_VERSION : '1.1.0';
		$installed = (string) get_option( self::DB_VERSION_OPTION, '' );

		if ( '' === $installed || version_compare( $installed, $target, '<' ) ) {
			self::install();
		}
	}
}
