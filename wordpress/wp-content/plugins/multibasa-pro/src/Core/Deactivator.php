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
		wp_clear_scheduled_hook( TelemetryClient::CRON_HOOK );

		if ( class_exists( Plugin::class ) ) {
			try {
				Plugin::instance()->telemetry()->on_deactivate();
			} catch ( \Throwable ) {
				// Deactivation must never throw on network/options failure.
			}
		}

		flush_rewrite_rules();
	}
}
