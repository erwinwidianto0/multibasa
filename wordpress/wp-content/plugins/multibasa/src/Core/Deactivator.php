<?php
/**
 * Deactivation cleanup handler for MultiBasa.
 *
 * @package MultiBasa\Core
 */

declare(strict_types=1);

namespace MultiBasa\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Deactivator {

	/**
	 * Clear plugin cron hooks and flush rewrite rules on deactivation.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'mlbs_process_queue' );
		wp_clear_scheduled_hook( 'mlbs_prune_logs' );
		wp_clear_scheduled_hook( 'mlbs_daily_license_check' );
		flush_rewrite_rules();
	}
}
