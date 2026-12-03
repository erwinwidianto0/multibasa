<?php
/**
 * Authenticated WordPress REST API Controller (/wp-json/multibasa/v1/*).
 *
 * Security: Every endpoint defines explicit `permission_callback` (manage_options or
 * edit_post), strict input sanitization, and never exposes raw BYOK API keys.
 *
 * @package MultiBasa\Admin
 */

declare(strict_types=1);

namespace MultiBasa\Admin;

use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;
use MultiBasa\Core\Settings;
use MultiBasa\Integrations\ContentTranslator;
use MultiBasa\Providers\ProviderException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class RestController {

	public const NAMESPACE = 'multibasa/v1';

	private Plugin $plugin;

	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	public function register_hooks(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		$admin_perm     = array( $this, 'can_manage' );
		$translate_perm = array( $this, 'can_translate' );

		// Dashboard & Overview stats.
		register_rest_route(
			self::NAMESPACE,
			'/stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => $translate_perm,
			)
		);

		// Local Visitor & Language-Switch Analytics (100% authenticated & local DB).
		register_rest_route(
			self::NAMESPACE,
			'/analytics',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_analytics' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/analytics/realtime',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_analytics_realtime' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/analytics/export-csv',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'export_analytics_csv' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/analytics/clear',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'clear_analytics' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Setup Wizard full-site inventory for One-Click Translate All Languages.
		register_rest_route(
			self::NAMESPACE,
			'/wizard/site-inventory',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_wizard_site_inventory' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Settings + Export/Import + Cache Purge.
		register_rest_route(
			self::NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => $translate_perm,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => $admin_perm,
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/settings/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'import_settings' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/cache/purge',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'purge_cache' ),
				'permission_callback' => $admin_perm,
			)
		);

		// BYOK AI Providers (encrypted save + test connection).
		register_rest_route(
			self::NAMESPACE,
			'/providers/key',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_provider_key' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/providers/test',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'test_provider' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Posts / CPT / WooCommerce / Taxonomies / Site Identity listing & translation.
		register_rest_route(
			self::NAMESPACE,
			'/posts',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_posts' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/taxonomies',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_taxonomies_and_site' ),
				'permission_callback' => $translate_perm,
			)
		);

		// Dedicated URL Slugs, SEO Meta Description & Menus/Media management tabs.
		register_rest_route(
			self::NAMESPACE,
			'/slugs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_slugs' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/slugs/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_or_translate_slug' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/seo-meta',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_seo_meta' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/seo-meta/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_or_translate_seo_meta' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/menus-media',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_menus_and_media' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/menus-media/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_or_translate_menu_media' ),
				'permission_callback' => $translate_perm,
			)
		);

		// Admin Visual Strings Manager (list, inline edit, delete visual_string rows).
		register_rest_route(
			self::NAMESPACE,
			'/visual-strings',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_visual_strings' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/visual-strings/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_visual_string' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/visual-strings/(?P<id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( $this, 'delete_visual_string' ),
				'permission_callback' => $translate_perm,
			)
		);

		// Bulk Translation Export & Import (JSON, CSV, XLIFF 1.2).
		register_rest_route(
			self::NAMESPACE,
			'/translations/export',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'export_translations' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/translations/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'import_translations' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/site',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'translate_site_and_widgets' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/site/manual',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_manual_site_identity' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/item',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_item_translations' ),
					'permission_callback' => $translate_perm,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_item_translations' ),
					'permission_callback' => $translate_perm,
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/post',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'translate_single_post' ),
				'permission_callback' => array( $this, 'can_edit_requested_post' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/post/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_post_translations' ),
				'permission_callback' => array( $this, 'can_edit_requested_post' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/post/(?P<id>\d+)/manual',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_manual_post_translation' ),
				'permission_callback' => array( $this, 'can_edit_requested_post' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/post/(?P<id>\d+)/exclude',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_post_exclusion' ),
				'permission_callback' => array( $this, 'can_edit_requested_post' ),
			)
		);

		// Live Visual Page Translator (Frontend Builder).
		register_rest_route(
			self::NAMESPACE,
			'/live-editor/context',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_live_editor_context' ),
				'permission_callback' => array( $this, 'can_use_live_editor' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/live-editor/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_live_editor_item' ),
				'permission_callback' => array( $this, 'can_use_live_editor' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/live-editor/translate-string',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'translate_live_editor_string' ),
				'permission_callback' => array( $this, 'can_use_live_editor' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/live-editor/lock-term',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'lock_live_editor_term' ),
				'permission_callback' => array( $this, 'can_use_live_editor' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/live-editor/auto-translate-page',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'auto_translate_live_page' ),
				'permission_callback' => array( $this, 'can_use_live_editor' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/live-editor/media',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_live_editor_media' ),
					'permission_callback' => array( $this, 'can_upload_live_editor_media' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'upload_live_editor_media' ),
					'permission_callback' => array( $this, 'can_upload_live_editor_media' ),
				),
			)
		);

		// Async Jobs Queue (Start, Poll, AJAX Tick Heartbeat, Pause/Resume/Cancel).
		register_rest_route(
			self::NAMESPACE,
			'/jobs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_jobs' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/jobs/start',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'start_job' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/jobs/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_job' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/jobs/(?P<id>\d+)/tick',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'tick_job' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/jobs/(?P<id>\d+)/control',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'control_job' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/jobs/(?P<id>\d+)/retry',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'retry_job' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/jobs/clear-history',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'clear_job_history' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/system/flush-permalinks',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'flush_permalinks' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Theme & Plugin .po / .mo / .l10n.php Translator.
		register_rest_route(
			self::NAMESPACE,
			'/gettext/domains',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_gettext_domains' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/gettext/strings',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_gettext_strings' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/gettext/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_gettext_strings' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/gettext/ai-batch',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'start_gettext_ai_batch' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/gettext/install-core-packs',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'install_core_language_packs' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Glossary CRUD + CSV Import/Export.
		register_rest_route(
			self::NAMESPACE,
			'/glossary',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_glossary' ),
					'permission_callback' => $translate_perm,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_glossary_term' ),
					'permission_callback' => $translate_perm,
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/glossary/(?P<id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( $this, 'delete_glossary_term' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/glossary/export-csv',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'export_glossary_csv' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/glossary/import-csv',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'import_glossary_csv' ),
				'permission_callback' => $translate_perm,
			)
		);

		// Pro License routes (registered only when Pro module exists).
		if ( class_exists( '\MultiBasa\Pro\Bootstrap' ) ) {
			register_rest_route(
				self::NAMESPACE,
				'/license',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_license_state' ),
					'permission_callback' => $admin_perm,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/license/activate',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'activate_license' ),
					'permission_callback' => $admin_perm,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/license/deactivate',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'deactivate_license' ),
					'permission_callback' => $admin_perm,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/license/validate',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'validate_license' ),
					'permission_callback' => $admin_perm,
				)
			);
		}
	}

	public function can_manage(): bool {
		return Roles::can_manage();
	}

	public function can_translate(): bool {
		return Roles::can_translate();
	}

	public function can_edit_requested_post( \WP_REST_Request $request ): bool {
		if ( Roles::can_translate() ) {
			return true;
		}
		$post_id = absint( $request->get_param( 'id' ) ?: $request->get_param( 'post_id' ) );
		if ( $post_id > 0 ) {
			return current_user_can( 'edit_post', $post_id );
		}
		return false;
	}

	public function get_stats(): \WP_REST_Response {
		$settings        = $this->plugin->settings()->all();
		$keys            = $this->plugin->crypto()->get_masked_status();
		$trans           = $this->plugin->translations()->get_stats();
		$usage           = $this->plugin->logs()->get_summary( 30 );
		$raw_jobs        = $this->plugin->jobs()->list_recent( 10 );
		$catalog         = Settings::locale_catalog();
		$active_provider = (string) ( $settings['provider'] ?? 'gemini' );
		$provider_models = is_array( $settings['provider_models'] ?? null ) ? $settings['provider_models'] : array();
		$active_model    = (string) ( $provider_models[ $active_provider ] ?? '' );

		// Accurately check whether the ACTIVE provider is configured (not just any dormant key).
		$has_active_key = 'libretranslate' === $active_provider
			? '' !== trim( (string) ( $settings['libretranslate_url'] ?? '' ) )
			: ! empty( $keys[ $active_provider ]['has_key'] );

		$targets     = array_values( (array) ( $settings['target_locales'] ?? array() ) );
		$max_targets = $this->plugin->max_target_locales();
		if ( $max_targets > 0 && count( $targets ) > $max_targets ) {
			$targets = array_slice( $targets, 0, $max_targets );
		}

		// Compute per-language coverage matrix across all published public posts, pages, products & CPTs.
		$public_types  = \MultiBasa\Integrations\ContentTranslator::get_public_post_types();
		$published_ids = get_posts(
			array(
				'post_type'      => $public_types,
				'post_status'    => 'publish',
				'posts_per_page' => 250,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$published_ids = array_values( array_map( 'intval', is_array( $published_ids ) ? $published_ids : array() ) );
		$total_posts   = count( $published_ids );

		$per_loc_counts = array();
		foreach ( $targets as $tloc ) {
			$per_loc_counts[ (string) $tloc ] = array(
				'translated' => 0,
				'outdated'   => 0,
			);
		}

		$outdated_total = 0;
		foreach ( $published_ids as $pid ) {
			$status_map = $this->plugin->content()->get_post_status_map( $pid );
			foreach ( $targets as $tloc ) {
				$loc_str = (string) $tloc;
				$st      = (string) ( $status_map[ $loc_str ]['status'] ?? 'untranslated' );
				if ( in_array( $st, array( 'translated', 'manual' ), true ) ) {
					++$per_loc_counts[ $loc_str ]['translated'];
				} elseif ( 'outdated' === $st ) {
					++$per_loc_counts[ $loc_str ]['outdated'];
					++$outdated_total;
				}
			}
		}

		// Count manual entries per locale via prepared SQL.
		global $wpdb;
		$t_table        = \MultiBasa\Database\Schema::translations_table();
		$manual_by_loc  = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$manual_rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT target_locale, COUNT(*) AS cnt FROM %i WHERE is_manual = %d GROUP BY target_locale',
				$t_table,
				1
			),
			ARRAY_A
		);
		if ( is_array( $manual_rows ) ) {
			foreach ( $manual_rows as $mr ) {
				$manual_by_loc[ (string) $mr['target_locale'] ] = (int) $mr['cnt'];
			}
		}

		$home_raw          = (string) get_option( 'home', home_url( '/' ) );
		$language_coverage = array();
		foreach ( $targets as $tloc ) {
			$loc_str    = (string) $tloc;
			$fallback_c = strtolower( explode( '_', str_replace( '-', '_', $loc_str ) )[0] );
			$meta       = $catalog[ $loc_str ] ?? array(
				'code'   => $fallback_c,
				'native' => $loc_str,
				'flag'   => 'un',
			);
			$loc_url    = $this->plugin->router()->get_url_for_locale( trailingslashit( $home_raw ), $loc_str );
			$tr_posts   = (int) ( $per_loc_counts[ $loc_str ]['translated'] ?? 0 );
			$out_posts  = (int) ( $per_loc_counts[ $loc_str ]['outdated'] ?? 0 );
			$pct        = $total_posts > 0 ? (int) round( ( $tr_posts / $total_posts ) * 100 ) : 0;

			$language_coverage[] = array(
				'locale'           => $loc_str,
				'code'             => (string) ( $meta['code'] ?? $fallback_c ),
				'native'           => (string) ( $meta['native'] ?? $loc_str ),
				'flag'             => (string) ( $meta['flag'] ?? 'en' ),
				'url'              => esc_url_raw( $loc_url ),
				'live_editor_url'  => esc_url_raw( add_query_arg( 'mlbs_live_editor', '1', $loc_url ) ),
				'total_posts'      => $total_posts,
				'translated_posts' => $tr_posts,
				'outdated_posts'   => $out_posts,
				'manual_entries'   => (int) ( $manual_by_loc[ $loc_str ] ?? 0 ),
				'total_entries'    => (int) ( $trans['by_locale'][ $loc_str ] ?? 0 ),
				'percent'          => min( 100, max( 0, $pct ) ),
			);
		}

		// Slim recent_jobs (omit bulky payload array while keeping can_retry, failed_items, and last_error).
		$recent_jobs = array();
		foreach ( $raw_jobs as $j ) {
			$items_list = is_array( $j['payload']['items'] ?? null ) ? $j['payload']['items'] : array();
			$j_status   = (string) ( $j['status'] ?? 'queued' );
			$j_failed   = (int) ( $j['failed_items'] ?? 0 );
			$updated_ts = strtotime( (string) ( $j['updated_at'] ?? '' ) . ' UTC' );
			$recent_jobs[] = array(
				'id'              => (int) ( $j['id'] ?? 0 ),
				'job_type'        => (string) ( $j['job_type'] ?? 'posts' ),
				'target_locale'   => (string) ( $j['target_locale'] ?? '' ),
				'target_native'   => (string) ( $catalog[ (string) ( $j['target_locale'] ?? '' ) ]['native'] ?? (string) ( $j['target_locale'] ?? '' ) ),
				'total_items'     => (int) ( $j['total_items'] ?? 0 ),
				'processed_items' => (int) ( $j['processed_items'] ?? 0 ),
				'failed_items'    => $j_failed,
				'status'          => $j_status,
				'last_error'      => $j['last_error'] ?? null,
				'can_retry'       => ! empty( $items_list ) && ( 'failed' === $j_status || 'cancelled' === $j_status || ( 'completed' === $j_status && $j_failed > 0 ) ),
				'updated_at'      => $updated_ts ? wp_date( 'Y-m-d H:i', $updated_ts ) : (string) ( $j['updated_at'] ?? '' ),
			);
		}

		// Recent API logs & diagnostics (10 latest entries — never contains API keys).
		$raw_logs    = $this->plugin->logs()->list_recent( 10 );
		$recent_logs = array();
		foreach ( $raw_logs as $lg ) {
			$ts = strtotime( (string) ( $lg['created_at'] ?? '' ) . ' UTC' );
			$recent_logs[] = array(
				'id'            => (int) ( $lg['id'] ?? 0 ),
				'provider'      => (string) ( $lg['provider'] ?? '' ),
				'action'        => (string) ( $lg['action'] ?? '' ),
				'target_locale' => (string) ( $lg['target_locale'] ?? '' ),
				'chars_in'      => (int) ( $lg['chars_in'] ?? 0 ),
				'status'        => (string) ( $lg['status'] ?? 'ok' ),
				'message'       => (string) ( $lg['message'] ?? '' ),
				'created_at'    => $ts ? wp_date( 'Y-m-d H:i', $ts ) : (string) ( $lg['created_at'] ?? '' ),
			);
		}

		// System health & readiness diagnostics.
		$permalink_struct = (string) get_option( 'permalink_structure', '' );
		$url_mode         = (string) ( $settings['url_mode'] ?? 'subdirectory' );
		$permalink_ok     = 'query' === $url_mode || '' !== trim( $permalink_struct );

		$installed_core      = function_exists( 'get_available_languages' ) ? (array) get_available_languages() : array();
		$non_en_targets      = array_values( array_filter( $targets, static fn( string $l ): bool => 'en_US' !== $l ) );
		$core_packs_installed = 0;
		foreach ( $non_en_targets as $nl ) {
			if ( in_array( $nl, $installed_core, true ) ) {
				++$core_packs_installed;
			}
		}

		$license_plan       = '';
		$license_expires_at = null;
		if ( class_exists( '\MultiBasa\Pro\Bootstrap' ) ) {
			$lic_state          = \MultiBasa\Pro\Bootstrap::instance( $this->plugin )->license()->get_state();
			$license_plan       = (string) ( $lic_state['plan'] ?? '' );
			$license_expires_at = $lic_state['expires_at'] ?? null;
		}

		$first_live_url = ! empty( $language_coverage[0]['live_editor_url'] )
			? (string) $language_coverage[0]['live_editor_url']
			: esc_url_raw( add_query_arg( 'mlbs_live_editor', '1', trailingslashit( $home_raw ) ) );

		$system_health = array(
			'provider'             => $active_provider,
			'model'                => $active_model,
			'has_active_key'       => $has_active_key,
			'url_mode'             => $url_mode,
			'permalink_ok'         => $permalink_ok,
			'cron_engine'          => function_exists( 'as_enqueue_async_action' ) ? 'Action Scheduler' : 'WP-Cron',
			'wp_cron_disabled'     => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
			'core_packs_installed' => $core_packs_installed,
			'core_packs_needed'    => count( $non_en_targets ),
			'license_plan'         => $license_plan,
			'license_expires_at'   => $license_expires_at,
			'php_version'          => PHP_VERSION,
			'wp_version'           => function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'version' ) : '',
			'home_live_editor_url' => $first_live_url,
		);

		$onboarding = array(
			'dismissed'        => ! empty( $settings['onboarding_dismissed'] ),
			'step_languages'   => ! empty( $targets ),
			'step_provider'    => $has_active_key,
			'step_translation' => $trans['total_entries'] > 0,
		);

		return rest_ensure_response(
			array(
				'translations'       => $trans,
				'usage'              => $usage,
				'outdated_total'     => $outdated_total,
				'language_coverage'  => $language_coverage,
				'system_health'      => $system_health,
				'recent_jobs'        => $recent_jobs,
				'recent_logs'        => $recent_logs,
				'onboarding'         => $onboarding,
				'is_pro_build'       => defined( 'MLBS_IS_PRO_BUILD' ) && MLBS_IS_PRO_BUILD,
				'is_pro_active'      => $this->plugin->is_pro_licensed(),
				'max_target_locales' => $this->plugin->max_target_locales(),
				'woocommerce'        => class_exists( 'WooCommerce' ),
				'elementor'          => defined( 'ELEMENTOR_VERSION' ),
			)
		);
	}

	/**
	 * Return full site inventory (all published public posts/pages/CPTs, WooCommerce products,
	 * and public taxonomy terms) for the Setup Wizard One-Click Translate All Languages workflow.
	 */
	public function get_wizard_site_inventory(): \WP_REST_Response {
		$excluded_types = array(
			'attachment',
			'revision',
			'nav_menu_item',
			'e-floating-buttons',
			'wp_block',
			'wp_navigation',
			'wp_template',
			'wp_template_part',
			'oembed_cache',
		);

		$public_types = get_post_types( array( 'public' => true ), 'names' );
		$public_types = array_values( array_diff( $public_types, $excluded_types ) );

		$has_wc           = class_exists( 'WooCommerce' );
		$can_translate_wc = $has_wc;

		$product_ids = array();
		if ( $can_translate_wc && in_array( 'product', $public_types, true ) ) {
			$product_ids = get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'posts_per_page' => 250,
					'fields'         => 'ids',
					'orderby'        => 'ID',
					'order'          => 'ASC',
				)
			);
			$product_ids = array_values( array_map( 'intval', is_array( $product_ids ) ? $product_ids : array() ) );
		}

		$content_types = array_values( array_diff( $public_types, array( 'product' ) ) );
		$post_ids      = array();
		$post_count    = 0;
		$page_count    = 0;
		$cpt_count     = 0;

		if ( ! empty( $content_types ) ) {
			$posts = get_posts(
				array(
					'post_type'      => $content_types,
					'post_status'    => 'publish',
					'posts_per_page' => 250,
					'orderby'        => 'ID',
					'order'          => 'ASC',
				)
			);
			foreach ( $posts as $p ) {
				if ( ! ( $p instanceof \WP_Post ) ) {
					continue;
				}
				if ( 'elementor_library' === $p->post_type && 'kit' === (string) get_post_meta( (int) $p->ID, '_elementor_template_type', true ) ) {
					continue;
				}
				$post_ids[] = (int) $p->ID;
				if ( 'post' === $p->post_type ) {
					++$post_count;
				} elseif ( 'page' === $p->post_type ) {
					++$page_count;
				} else {
					++$cpt_count;
				}
			}
		}

		$taxonomies = get_taxonomies( array( 'public' => true ), 'names' );
		unset( $taxonomies['post_format'] );
		$term_ids = array();
		if ( ! empty( $taxonomies ) ) {
			$raw_terms = get_terms(
				array(
					'taxonomy'   => array_values( $taxonomies ),
					'hide_empty' => false,
					'fields'     => 'ids',
					'number'     => 250,
				)
			);
			if ( is_array( $raw_terms ) ) {
				$term_ids = array_values( array_map( 'intval', $raw_terms ) );
			}
		}

		$active_theme = wp_get_theme();
		$theme_domain = sanitize_key( (string) $active_theme->get( 'TextDomain' ) );

		// Navigation Menu items (excluding MultiBasa switcher placeholder).
		$menu_item_ids = array();
		$nav_menus     = wp_get_nav_menus();
		if ( is_array( $nav_menus ) ) {
			foreach ( $nav_menus as $menu ) {
				$m_items = wp_get_nav_menu_items( $menu->term_id );
				if ( ! is_array( $m_items ) ) {
					continue;
				}
				foreach ( $m_items as $mi ) {
					if ( '#mlbs-language-switcher' === (string) ( $mi->url ?? '' ) ) {
						continue;
					}
					if ( '' !== trim( (string) ( $mi->title ?? '' ) ) ) {
						$menu_item_ids[] = (int) $mi->ID;
					}
				}
			}
		}
		$menu_item_ids = array_values( array_unique( $menu_item_ids ) );

		// Media Library images with translatable Alt Text or Caption.
		$media_ids   = array();
		$attachments = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'posts_per_page' => 200,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		foreach ( $attachments as $att ) {
			if ( ! ( $att instanceof \WP_Post ) ) {
				continue;
			}
			$alt = trim( (string) get_post_meta( (int) $att->ID, '_wp_attachment_image_alt', true ) );
			$cap = trim( (string) $att->post_excerpt );
			if ( '' !== $alt || '' !== $cap ) {
				$media_ids[] = (int) $att->ID;
			}
		}

		// Active Gettext domains: WordPress Core (default) + Active Theme + Active Plugins.
		$gettext_domains = array();
		$scanned         = $this->plugin->gettext()->scan_domains();
		foreach ( $scanned as $dom ) {
			if ( empty( $dom['is_active'] ) ) {
				continue;
			}
			$d_key = sanitize_key( (string) ( $dom['domain'] ?? '' ) );
			if ( '' === $d_key || 'multibasa' === $d_key ) {
				continue;
			}
			$gettext_domains[] = array(
				'domain' => $d_key,
				'name'   => (string) ( $dom['name'] ?? $d_key ),
				'type'   => (string) ( $dom['type'] ?? 'plugin' ),
			);
		}

		// Approved WordPress Comments & WooCommerce Product Reviews.
		$raw_comments = get_comments(
			array(
				'status' => 'approve',
				'number' => 250,
				'fields' => 'ids',
			)
		);
		$comment_ids  = array_values( array_map( 'intval', is_array( $raw_comments ) ? $raw_comments : array() ) );

		// WordPress Users with non-empty author biographies.
		$user_ids  = array();
		$raw_users = get_users( array( 'number' => 200 ) );
		if ( is_array( $raw_users ) ) {
			foreach ( $raw_users as $u ) {
				if ( $u instanceof \WP_User && '' !== trim( (string) get_user_meta( (int) $u->ID, 'description', true ) ) ) {
					$user_ids[] = (int) $u->ID;
				}
			}
		}

		// Public Post Type Archives (Blog, Shop/Product, CPTs).
		$archive_slugs = array_values( array_map( static fn( array $a ): string => (string) $a['slug'], ContentTranslator::get_translatable_archives() ) );

		return rest_ensure_response(
			array(
				'post_ids'                  => $post_ids,
				'product_ids'               => $product_ids,
				'term_ids'                  => $term_ids,
				'menu_item_ids'             => $menu_item_ids,
				'media_ids'                 => $media_ids,
				'comment_ids'               => $comment_ids,
				'user_ids'                  => $user_ids,
				'archive_slugs'             => $archive_slugs,
				'gettext_domains'           => $gettext_domains,
				'active_theme_domain'       => $theme_domain,
				'can_translate_woocommerce' => $can_translate_wc,
				'can_translate_gettext_ai'  => true,
				'counts'                    => array(
					'posts'           => $post_count,
					'pages'           => $page_count,
					'products'        => count( $product_ids ),
					'other_cpts'      => $cpt_count,
					'terms'           => count( $term_ids ),
					'menu_items'      => count( $menu_item_ids ),
					'media'           => count( $media_ids ),
					'comments'        => count( $comment_ids ),
					'users'           => count( $user_ids ),
					'archives'        => count( $archive_slugs ),
					'gettext_domains' => count( $gettext_domains ),
					'total_items'     => count( $post_ids ) + count( $product_ids ) + count( $term_ids ) + count( $menu_item_ids ) + count( $media_ids ) + count( $comment_ids ) + count( $user_ids ) + count( $archive_slugs ),
				),
			)
		);
	}

	public function get_analytics( \WP_REST_Request $request ): \WP_REST_Response {
		$settings       = $this->plugin->settings()->all();
		$catalog        = Settings::locale_catalog();
		$default_locale = (string) ( $settings['source_locale'] ?? 'id_ID' );

		$filters = array(
			'days'       => absint( $request->get_param( 'days' ) ?: 30 ),
			'event_type' => sanitize_key( (string) ( $request->get_param( 'event_type' ) ?? 'all' ) ),
			'locale'     => sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?? '' ) ),
			'source'     => sanitize_key( (string) ( $request->get_param( 'source' ) ?? '' ) ),
			'visitor'    => sanitize_key( (string) ( $request->get_param( 'visitor' ) ?? '' ) ),
			'search'     => sanitize_text_field( (string) ( $request->get_param( 'search' ) ?? '' ) ),
			'page'       => absint( $request->get_param( 'page' ) ?: 1 ),
			'per_page'   => absint( $request->get_param( 'per_page' ) ?: 20 ),
		);

		$report    = $this->plugin->analytics()->get_dashboard_report( $filters, $catalog, $default_locale );
		$languages = array();
		foreach ( $this->plugin->router()->get_active_language_map() as $code => $loc ) {
			$meta        = $catalog[ $loc ] ?? array();
			$languages[] = array(
				'locale'     => $loc,
				'code'       => (string) ( $meta['code'] ?? $code ),
				'native'     => (string) ( $meta['native'] ?? $loc ),
				'flag'       => (string) ( $meta['flag'] ?? 'un' ),
				'is_default' => ( $loc === $default_locale ),
			);
		}

		$report['realtime']         = $this->plugin->analytics()->get_realtime_snapshot( $catalog, $default_locale );
		$report['languages']        = $languages;
		$report['default_locale']   = $default_locale;
		$report['enable_analytics'] = ! empty( $settings['enable_analytics'] );
		$report['exclude_admins']   = ! array_key_exists( 'analytics_exclude_admins', $settings ) || ! empty( $settings['analytics_exclude_admins'] );
		$report['home_url']         = esc_url_raw( home_url( '/' ) );

		return rest_ensure_response( $report );
	}

	public function get_analytics_realtime(): \WP_REST_Response {
		$settings       = $this->plugin->settings()->all();
		$catalog        = Settings::locale_catalog();
		$default_locale = (string) ( $settings['source_locale'] ?? 'id_ID' );
		$snapshot       = $this->plugin->analytics()->get_realtime_snapshot( $catalog, $default_locale );

		$snapshot['enable_analytics'] = ! empty( $settings['enable_analytics'] );
		$snapshot['exclude_admins']   = ! array_key_exists( 'analytics_exclude_admins', $settings ) || ! empty( $settings['analytics_exclude_admins'] );

		return rest_ensure_response( $snapshot );
	}

	public function export_analytics_csv( \WP_REST_Request $request ): \WP_REST_Response {
		$catalog = Settings::locale_catalog();
		$filters = array(
			'days'       => absint( $request->get_param( 'days' ) ?: 30 ),
			'event_type' => sanitize_key( (string) ( $request->get_param( 'event_type' ) ?? 'all' ) ),
			'locale'     => sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?? '' ) ),
			'visitor'    => sanitize_key( (string) ( $request->get_param( 'visitor' ) ?? '' ) ),
		);

		return rest_ensure_response(
			array(
				'ok'  => true,
				'csv' => $this->plugin->analytics()->export_csv( $filters, $catalog ),
			)
		);
	}

	public function clear_analytics(): \WP_REST_Response {
		$deleted = $this->plugin->analytics()->clear_all();
		return rest_ensure_response(
			array(
				'ok'      => true,
				'deleted' => $deleted,
			)
		);
	}

	public function get_settings(): \WP_REST_Response {
		$all        = $this->plugin->settings()->all();
		$can_manage = Roles::can_manage();

		if ( ! $can_manage ) {
			$safe_settings = array(
				'source_locale'         => $all['source_locale'] ?? 'id_ID',
				'target_locales'        => $all['target_locales'] ?? array(),
				'url_mode'              => $all['url_mode'] ?? 'subdirectory',
				'prefix_default_locale' => ! empty( $all['prefix_default_locale'] ),
				'admin_language'        => $all['admin_language'] ?? 'auto',
				'auto_translate_slugs'  => ! empty( $all['auto_translate_slugs'] ),
				'enable_woocommerce'    => ! empty( $all['enable_woocommerce'] ),
				'enable_elementor'      => ! empty( $all['enable_elementor'] ),
				'enable_seo'            => ! empty( $all['enable_seo'] ),
				'enable_gettext'        => ! empty( $all['enable_gettext'] ),
			);
			return rest_ensure_response(
				array(
					'settings'           => $safe_settings,
					'keys'               => array(),
					'catalog'            => Settings::locale_catalog(),
					'is_pro_active'      => $this->plugin->is_pro_licensed(),
					'max_target_locales' => $this->plugin->max_target_locales(),
					'can_manage'         => false,
					'assignable_roles'   => array(),
				)
			);
		}

		return rest_ensure_response(
			array(
				'settings'           => $all,
				'keys'               => $this->plugin->crypto()->get_masked_status(),
				'catalog'            => Settings::locale_catalog(),
				'is_pro_active'      => $this->plugin->is_pro_licensed(),
				'max_target_locales' => $this->plugin->max_target_locales(),
				'can_manage'         => true,
				'assignable_roles'   => Roles::get_assignable_roles( (array) ( $all['translator_roles'] ?? array() ) ),
			)
		);
	}

	public function save_settings( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return new \WP_REST_Response( array( 'message' => 'Invalid JSON body.' ), 400 );
		}

		// Keep target_locales unfiltered; WordPress.org Free supports unlimited target languages.

		$was_opted_in = ! empty( $this->plugin->settings()->get( 'telemetry_opt_in', false ) );
		$saved        = $this->plugin->settings()->update( $body, $max_targets );
		$is_opted_in  = ! empty( $saved['telemetry_opt_in'] );
		$this->plugin->telemetry()->on_opt_in_changed( $was_opted_in, $is_opted_in );

		return rest_ensure_response(
			array(
				'ok'                 => true,
				'settings'           => $saved,
				'is_pro_active'      => $this->plugin->is_pro_licensed(),
				'max_target_locales' => $max_targets,
				'assignable_roles'   => Roles::get_assignable_roles( (array) ( $saved['translator_roles'] ?? array() ) ),
			)
		);
	}

	public function import_settings( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) || ! is_array( $body['settings'] ?? null ) ) {
			return new \WP_REST_Response( array( 'message' => 'Format JSON pengaturan tidak valid.' ), 400 );
		}

		$import_data = $body['settings'];
		if ( isset( $import_data['white_label'] ) && is_array( $import_data['white_label'] ) && ! $this->plugin->is_pro_licensed( 'white_label' ) ) {
			$import_data['white_label']['enabled'] = false;
		}

		// WordPress.org Guideline #7: never silently enable telemetry, tracking, or role escalation when importing settings from another site.
		$import_data['telemetry_opt_in']         = ! empty( $this->plugin->settings()->get( 'telemetry_opt_in', false ) );
		$import_data['enable_analytics']         = ! empty( $this->plugin->settings()->get( 'enable_analytics', false ) );
		$import_data['translator_roles']         = (array) $this->plugin->settings()->get( 'translator_roles', array() );
		$import_data['analytics_identify_users'] = ! empty( $this->plugin->settings()->get( 'analytics_identify_users', false ) );
		$import_data['analytics_respect_dnt']    = ! empty( $this->plugin->settings()->get( 'analytics_respect_dnt', false ) );

		$saved = $this->plugin->settings()->update( $import_data, $this->plugin->max_target_locales() );
		return rest_ensure_response(
			array(
				'ok'       => true,
				'settings' => $saved,
			)
		);
	}

	public function purge_cache( \WP_REST_Request $request ): \WP_REST_Response {
		$body           = $request->get_json_params();
		$include_manual = is_array( $body ) && ! empty( $body['include_manual'] );
		$deleted        = $this->plugin->translations()->purge( $include_manual );

		return rest_ensure_response(
			array(
				'ok'      => true,
				'deleted' => $deleted,
			)
		);
	}

	public function save_provider_key( \WP_REST_Request $request ): \WP_REST_Response {
		$body     = $request->get_json_params();
		$provider = sanitize_key( (string) ( $body['provider'] ?? '' ) );
		$api_key  = (string) ( $body['api_key'] ?? '' );

		if ( ! $this->plugin->crypto()->save_provider_key( $provider, $api_key ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Provider tidak valid.' ), 400 );
		}

		return rest_ensure_response(
			array(
				'ok'   => true,
				'keys' => $this->plugin->crypto()->get_masked_status(),
			)
		);
	}

	public function test_provider( \WP_REST_Request $request ): \WP_REST_Response {
		$body     = $request->get_json_params();
		$provider = sanitize_key( (string) ( $body['provider'] ?? '' ) );
		$adapter  = $this->plugin->provider_factory()->make( '' !== $provider ? $provider : null );
		$result   = $adapter->test_connection();

		$this->plugin->logs()->record(
			$adapter->get_id(),
			'test_connection',
			'',
			0,
			0,
			! empty( $result['ok'] ) ? 'ok' : 'error',
			(string) ( $result['message'] ?? '' )
		);

		return rest_ensure_response( $result );
	}

	public function list_posts( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_type     = trim( (string) ( $request->get_param( 'post_type' ) ?: 'post' ) );
		$allowed      = ContentTranslator::get_public_post_types();
		$taxonomies   = ContentTranslator::get_public_taxonomies();
		$search       = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );
		$page         = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page     = 25;
		$trans_status = sanitize_key( (string) ( $request->get_param( 'trans_status' ) ?: 'all' ) );
		$filter_loc   = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$wc_cat       = absint( $request->get_param( 'wc_cat' ) ?: 0 );
		$wc_stock     = sanitize_key( (string) ( $request->get_param( 'wc_stock' ) ?: '' ) );

		// Support ALL WordPress content types directly inside the Content & Products dropdown:
		// 1) Taxonomies (`tax:category`, `tax:post_tag`, `tax:product_cat`, `tax:product_tag`, custom)
		// 2) Comments & WooCommerce Reviews (`comments`)
		// 3) Users / Author Profiles (`users`)
		// 4) Post Type Archives (`archives`)
		if ( str_starts_with( $raw_type, 'tax:' ) || in_array( $raw_type, array( 'comments', 'users', 'archives' ), true ) ) {
			return $this->list_non_post_content( $raw_type, $search, $page, $per_page, $trans_status, $filter_loc, $allowed, $taxonomies );
		}

		$post_type = sanitize_key( $raw_type );
		if ( ! in_array( $post_type, $allowed, true ) ) {
			$post_type = 'post';
		}

		$query_args = array(
			'post_type'      => $post_type,
			'post_status'    => array( 'publish', 'draft', 'private' ),
			's'              => $search,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'posts_per_page' => 'all' === $trans_status ? $per_page : 250,
			'paged'          => 'all' === $trans_status ? $page : 1,
		);

		if ( 'product' === $post_type ) {
			if ( $wc_cat > 0 ) {
				$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => 'product_cat',
						'field'    => 'term_id',
						'terms'    => array( $wc_cat ),
					),
				);
			}
			if ( in_array( $wc_stock, array( 'instock', 'outofstock' ), true ) ) {
				$query_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_stock_status',
						'value' => $wc_stock,
					),
				);
			}
		}

		$query = new \WP_Query( $query_args );
		$items = array();

		foreach ( $query->posts as $post ) {
			if ( ! ( $post instanceof \WP_Post ) ) {
				continue;
			}
			$locales_map = $this->plugin->content()->get_post_status_map( (int) $post->ID );
			if ( 'all' !== $trans_status && '' !== $filter_loc ) {
				$cur_st = (string) ( $locales_map[ $filter_loc ]['status'] ?? 'untranslated' );
				if ( $cur_st !== $trans_status ) {
					continue;
				}
			}

			$is_elementor    = 'builder' === (string) get_post_meta( (int) $post->ID, '_elementor_edit_mode', true );
			$el_widget_count = 0;
			if ( $is_elementor ) {
				$raw_el = (string) get_post_meta( (int) $post->ID, '_elementor_data', true );
				if ( '' !== trim( $raw_el ) ) {
					$el_tree = json_decode( $raw_el, true );
					if ( is_array( $el_tree ) ) {
						$el_widget_count = count( $this->plugin->elementor()->extract_strings( $el_tree ) );
					}
				}
			}

			$permalink = get_permalink( (int) $post->ID );
			$items[]   = array(
				'id'                => (int) $post->ID,
				'title'             => (string) $post->post_title,
				'type'              => (string) $post->post_type,
				'status'            => (string) $post->post_status,
				'modified'          => (string) $post->post_modified,
				'edit_link'         => (string) get_edit_post_link( (int) $post->ID, 'raw' ),
				'live_editor_url'   => ( 'publish' === $post->post_status && is_string( $permalink ) && '' !== $permalink )
					? add_query_arg( 'mlbs_live_editor', '1', $permalink )
					: '',
				'excluded'          => $this->plugin->router()->is_post_excluded( (int) $post->ID ),
				'is_elementor'      => $is_elementor,
				'elementor_widgets' => $el_widget_count,
				'locales'           => $locales_map,
			);
		}

		if ( 'all' !== $trans_status ) {
			$total = count( $items );
			$pages = max( 1, (int) ceil( $total / $per_page ) );
			$page  = min( $page, $pages );
			$items = array_slice( $items, ( $page - 1 ) * $per_page, $per_page );
		} else {
			$total = (int) $query->found_posts;
			$pages = max( 1, (int) $query->max_num_pages );
		}

		$product_cats = array();
		if ( 'product' === $post_type && taxonomy_exists( 'product_cat' ) ) {
			$raw_cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
			if ( is_array( $raw_cats ) ) {
				foreach ( $raw_cats as $t ) {
					if ( $t instanceof \WP_Term ) {
						$product_cats[] = array(
							'id'   => (int) $t->term_id,
							'name' => (string) $t->name,
						);
					}
				}
			}
		}

		return rest_ensure_response(
			array(
				'items'              => $items,
				'page'               => $page,
				'total'              => $total,
				'pages'              => $pages,
				'post_types'         => $allowed,
				'taxonomies'         => $taxonomies,
				'item_kind'          => 'post',
				'job_type'           => 'product' === $post_type ? 'woocommerce' : 'posts',
				'product_categories' => $product_cats,
			)
		);
	}

	/**
	 * Unified list provider for Taxonomies/Tags (`tax:*`), Comments (`comments`), Users (`users`), and Archives (`archives`).
	 *
	 * @param array<int, string>                         $allowed_post_types Public post types.
	 * @param array<int, array{slug: string, label: string}> $taxonomies     Public taxonomies.
	 */
	private function list_non_post_content(
		string $raw_type,
		string $search,
		int $page,
		int $per_page,
		string $trans_status,
		string $filter_loc,
		array $allowed_post_types,
		array $taxonomies
	): \WP_REST_Response {
		$items     = array();
		$item_kind = 'term';
		$job_type  = 'terms';

		if ( str_starts_with( $raw_type, 'tax:' ) ) {
			$tax       = sanitize_key( substr( $raw_type, 4 ) );
			$item_kind = 'term';
			$job_type  = 'terms';
			$raw_terms = taxonomy_exists( $tax ) ? get_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => false,
					'search'     => $search,
					'number'     => 250,
				)
			) : array();
			if ( is_array( $raw_terms ) ) {
				foreach ( $raw_terms as $term ) {
					if ( ! ( $term instanceof \WP_Term ) ) {
						continue;
					}
					$locales_map = $this->plugin->content()->get_term_status_map( $term );
					if ( 'all' !== $trans_status && '' !== $filter_loc && ( $locales_map[ $filter_loc ]['status'] ?? 'untranslated' ) !== $trans_status ) {
						continue;
					}
					$items[] = array(
						'id'        => (int) $term->term_id,
						'title'     => (string) $term->name,
						'subtitle'  => '' !== trim( (string) $term->description ) ? wp_trim_words( wp_strip_all_tags( (string) $term->description ), 12 ) : '',
						'type'      => $tax,
						'status'    => sprintf( '%d konten', (int) $term->count ),
						'item_kind' => 'term',
						'locales'   => $locales_map,
					);
				}
			}
		} elseif ( 'comments' === $raw_type ) {
			$item_kind    = 'comment';
			$job_type     = 'comments';
			$raw_comments = get_comments(
				array(
					'status' => 'approve',
					'search' => $search,
					'number' => 250,
				)
			);
			if ( is_array( $raw_comments ) ) {
				foreach ( $raw_comments as $c ) {
					if ( ! ( $c instanceof \WP_Comment ) ) {
						continue;
					}
					$locales_map = $this->plugin->content()->get_comment_status_map( $c );
					if ( 'all' !== $trans_status && '' !== $filter_loc && ( $locales_map[ $filter_loc ]['status'] ?? 'untranslated' ) !== $trans_status ) {
						continue;
					}
					$post_title = get_the_title( (int) $c->comment_post_ID );
					$items[]    = array(
						'id'        => (int) $c->comment_ID,
						'title'     => wp_trim_words( wp_strip_all_tags( (string) $c->comment_content ), 16 ),
						'subtitle'  => trim( (string) $c->comment_author . ( '' !== $post_title ? ' · ' . $post_title : '' ) ),
						'type'      => 'review' === $c->comment_type ? 'review' : 'comment',
						'status'    => 'approved',
						'item_kind' => 'comment',
						'locales'   => $locales_map,
					);
				}
			}
		} elseif ( 'users' === $raw_type ) {
			$item_kind = 'user';
			$job_type  = 'users';
			$args      = array( 'number' => 200 );
			if ( '' !== $search ) {
				$args['search'] = '*' . $search . '*';
			}
			$raw_users = get_users( $args );
			if ( is_array( $raw_users ) ) {
				foreach ( $raw_users as $u ) {
					if ( ! ( $u instanceof \WP_User ) ) {
						continue;
					}
					$locales_map = $this->plugin->content()->get_user_status_map( $u );
					if ( 'all' !== $trans_status && '' !== $filter_loc ) {
						$cur_st = $locales_map[ $filter_loc ]['status'] ?? 'untranslated';
						if ( 'untranslated' === $trans_status ) {
							if ( ! in_array( $cur_st, array( 'untranslated', 'empty' ), true ) ) {
								continue;
							}
						} elseif ( $cur_st !== $trans_status ) {
							continue;
						}
					}
					$bio     = trim( (string) get_user_meta( (int) $u->ID, 'description', true ) );
					$roles   = is_array( $u->roles ) ? implode( ', ', $u->roles ) : 'user';
					$items[] = array(
						'id'          => (int) $u->ID,
						'title'       => (string) $u->display_name . ' (' . (string) $u->user_login . ')',
						'subtitle'    => '' !== $bio ? wp_trim_words( wp_strip_all_tags( $bio ), 14 ) : 'Belum ada bio profil',
						'type'        => 'user',
						'status'      => $roles,
						'item_kind'   => 'user',
						'locales'     => $locales_map,
						'has_content' => '' !== $bio,
					);
				}
			}
		} elseif ( 'archives' === $raw_type ) {
			$item_kind = 'archive';
			$job_type  = 'archives';
			foreach ( ContentTranslator::get_translatable_archives() as $arch ) {
				if ( '' !== $search && false === stripos( $arch['label'] . ' ' . $arch['slug'], $search ) ) {
					continue;
				}
				$locales_map = $this->plugin->content()->get_archive_status_map( $arch['slug'], $arch['label'] );
				if ( 'all' !== $trans_status && '' !== $filter_loc && ( $locales_map[ $filter_loc ]['status'] ?? 'untranslated' ) !== $trans_status ) {
					continue;
				}
				$items[] = array(
					'id'        => $arch['slug'],
					'title'     => $arch['label'],
					'subtitle'  => '' !== trim( $arch['description'] ) ? wp_trim_words( wp_strip_all_tags( $arch['description'] ), 14 ) : 'Arsip CPT: ' . $arch['slug'],
					'type'      => 'archive',
					'status'    => 'archive',
					'item_kind' => 'archive',
					'locales'   => $locales_map,
				);
			}
		}

		$total = count( $items );
		$pages = max( 1, (int) ceil( $total / $per_page ) );
		$page  = min( $page, $pages );
		$slice = array_slice( $items, ( $page - 1 ) * $per_page, $per_page );

		return rest_ensure_response(
			array(
				'items'              => $slice,
				'page'               => $page,
				'total'              => $total,
				'pages'              => $pages,
				'post_types'         => $allowed_post_types,
				'taxonomies'         => $taxonomies,
				'item_kind'          => $item_kind,
				'job_type'           => $job_type,
				'product_categories' => array(),
			)
		);
	}

	public function list_taxonomies_and_site( \WP_REST_Request $request ): \WP_REST_Response {
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$tax    = sanitize_key( (string) ( $request->get_param( 'taxonomy' ) ?: 'category' ) );

		$public_tax = get_taxonomies( array( 'public' => true, 'show_ui' => true ), 'names' );
		unset( $public_tax['post_format'] );
		$allowed_tax = array_values( $public_tax );
		if ( ! in_array( $tax, $allowed_tax, true ) ) {
			$tax = $allowed_tax[0] ?? 'category';
		}

		$raw_terms = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
				'number'     => 100,
			)
		);

		$terms = array();
		if ( is_array( $raw_terms ) ) {
			foreach ( $raw_terms as $t ) {
				if ( ! ( $t instanceof \WP_Term ) ) {
					continue;
				}
				$terms[] = array(
					'id'       => (int) $t->term_id,
					'name'     => (string) $t->name,
					'taxonomy' => (string) $t->taxonomy,
					'count'    => (int) $t->count,
					'locales'  => $this->plugin->content()->get_term_status_map( $t ),
				);
			}
		}

		$blogname        = (string) get_option( 'blogname', '' );
		$blogdescription = (string) get_option( 'blogdescription', '' );
		$site_rows       = '' !== $locale ? $this->plugin->translations()->get_for_object( 'site', 0, $locale ) : array();

		return rest_ensure_response(
			array(
				'taxonomies' => $allowed_tax,
				'taxonomy'   => $tax,
				'terms'      => $terms,
				'site'       => array(
					'source_blogname'        => $blogname,
					'source_blogdescription' => $blogdescription,
					'blogname'               => (string) ( $site_rows['blogname']['translated_text'] ?? '' ),
					'blogdescription'        => (string) ( $site_rows['blogdescription']['translated_text'] ?? '' ),
				),
			)
		);
	}

	public function translate_site_and_widgets( \WP_REST_Request $request ): \WP_REST_Response {
		$body             = $request->get_json_params();
		$target_locale    = sanitize_text_field( (string) ( $body['target_locale'] ?? '' ) );
		$overwrite_manual = ! empty( $body['overwrite_manual'] );

		if ( '' === $target_locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Pilih bahasa target terlebih dahulu.' ), 400 );
		}

		try {
			$count = $this->plugin->content()->translate_site_identity( $target_locale, $overwrite_manual );
			return rest_ensure_response(
				array(
					'ok'         => true,
					'translated' => $count,
					'message'    => sprintf( 'Judul situs, slogan, dan widget (%d elemen) berhasil diterjemahkan.', $count ),
				)
			);
		} catch ( ProviderException $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => $e->getMessage(),
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		}
	}

	public function save_manual_site_identity( \WP_REST_Request $request ): \WP_REST_Response {
		$body          = $request->get_json_params();
		$locale        = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Bahasa target wajib diisi.' ), 400 );
		}

		$pairs = array(
			'blogname'        => array(
				'src' => (string) get_option( 'blogname', '' ),
				'val' => sanitize_text_field( (string) ( $body['blogname'] ?? '' ) ),
			),
			'blogdescription' => array(
				'src' => (string) get_option( 'blogdescription', '' ),
				'val' => sanitize_text_field( (string) ( $body['blogdescription'] ?? '' ) ),
			),
		);

		foreach ( $pairs as $field_key => $item ) {
			if ( '' === trim( $item['src'] ) ) {
				continue;
			}
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'site',
					'object_id'       => 0,
					'field_key'       => $field_key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => $item['src'],
					'translated_text' => $item['val'],
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
		}

		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * List published content URL slugs & their translated UTF-8 slugs for the dedicated URL Slugs sub-tab.
	 */
	public function list_slugs( \WP_REST_Request $request ): \WP_REST_Response {
		$locale    = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$post_type = sanitize_key( (string) ( $request->get_param( 'post_type' ) ?: 'all' ) );
		$search    = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );

		$public_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $public_types['attachment'], $public_types['elementor_library'], $public_types['e-floating-buttons'] );
		$allowed = array_values( $public_types );
		$types   = ( 'all' === $post_type || ! in_array( $post_type, $allowed, true ) ) ? $allowed : array( $post_type );

		$query = new \WP_Query(
			array(
				'post_type'      => $types,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 60,
				's'              => $search,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);

		$catalog   = Settings::locale_catalog();
		$lang_code = (string) ( $catalog[ $locale ]['code'] ?? strtolower( explode( '_', str_replace( '-', '_', $locale ) )[0] ) );
		$items     = array();

		foreach ( $query->posts as $post ) {
			if ( ! ( $post instanceof \WP_Post ) ) {
				continue;
			}
			$rows = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', (int) $post->ID, $locale ) : array();
			$items[] = array(
				'id'              => (int) $post->ID,
				'title'           => (string) $post->post_title,
				'type'            => (string) $post->post_type,
				'source_slug'     => rawurldecode( (string) $post->post_name ),
				'translated_slug' => Settings::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) ),
				'is_manual'       => 1 === (int) ( $rows['slug']['is_manual'] ?? 0 ),
			);
		}

		return rest_ensure_response(
			array(
				'items'      => $items,
				'post_types' => $allowed,
				'lang_code'  => $lang_code,
			)
		);
	}

	/**
	 * Save manual UTF-8 slug or AI-translate a post's URL slug in 1 click.
	 */
	public function save_or_translate_slug( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = $request->get_json_params();
		$post_id = absint( $body['post_id'] ?? 0 );
		$locale  = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$action  = sanitize_key( (string) ( $body['action'] ?? 'manual' ) );
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}

		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( 'ai' === $action ) {
			try {
				$title_src = '' !== trim( (string) $post->post_title ) ? (string) $post->post_title : str_replace( '-', ' ', rawurldecode( (string) $post->post_name ) );
				$tr        = $this->plugin->translator()->translate_field( $title_src, $locale, 'post', $post_id, 'post_title', false, true );
				$candidate = Settings::sanitize_unicode_slug( (string) ( $tr['text'] ?? '' ) );
				if ( '' === $candidate ) {
					$candidate = Settings::sanitize_unicode_slug( (string) $post->post_name );
				}
				$collision = $this->plugin->translations()->find_object_by_slug( $candidate, $locale, 'post' );
				if ( null !== $collision && $collision !== $post_id ) {
					$candidate .= '-' . $post_id;
				}
				$this->plugin->translations()->upsert(
					array(
						'object_type'     => 'post',
						'object_id'       => $post_id,
						'field_key'       => 'slug',
						'source_locale'   => $source_locale,
						'target_locale'   => $locale,
						'source_text'     => (string) $post->post_name,
						'translated_text' => $candidate,
						'status'          => 'published',
						'is_manual'       => 0,
						'provider'        => 'slug',
					),
					true
				);
				return rest_ensure_response( array( 'ok' => true, 'slug' => $candidate, 'is_manual' => false ) );
			} catch ( ProviderException $e ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => $e->getMessage() ), $e->get_http_status() >= 400 ? $e->get_http_status() : 502 );
			}
		}

		$clean_slug = Settings::sanitize_unicode_slug( (string) ( $body['slug'] ?? '' ) );
		if ( '' !== $clean_slug ) {
			$collision = $this->plugin->translations()->find_object_by_slug( $clean_slug, $locale, 'post' );
			if ( null !== $collision && $collision !== $post_id ) {
				$clean_slug .= '-' . $post_id;
			}
		}

		$this->plugin->translations()->upsert(
			array(
				'object_type'     => 'post',
				'object_id'       => $post_id,
				'field_key'       => 'slug',
				'source_locale'   => $source_locale,
				'target_locale'   => $locale,
				'source_text'     => (string) $post->post_name,
				'translated_text' => $clean_slug,
				'status'          => 'published',
				'is_manual'       => 1,
				'provider'        => 'manual',
			),
			true
		);

		return rest_ensure_response( array( 'ok' => true, 'slug' => $clean_slug, 'is_manual' => true ) );
	}

	/**
	 * Detect active SEO plugin and list SEO Title, Meta Description & Focus Keyword for all published content.
	 */
	public function list_seo_meta( \WP_REST_Request $request ): \WP_REST_Response {
		$locale    = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$post_type = sanitize_key( (string) ( $request->get_param( 'post_type' ) ?: 'all' ) );
		$search    = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );

		$public_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $public_types['attachment'], $public_types['elementor_library'], $public_types['e-floating-buttons'] );
		$allowed = array_values( $public_types );
		$types   = ( 'all' === $post_type || ! in_array( $post_type, $allowed, true ) ) ? $allowed : array( $post_type );

		$seo_plugin = defined( 'WPSEO_VERSION' )
			? 'yoast'
			: ( defined( 'RANK_MATH_VERSION' )
				? 'rankmath'
				: ( defined( 'AIOSEO_VERSION' ) ? 'aioseo' : 'core' ) );

		$query = new \WP_Query(
			array(
				'post_type'      => $types,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 50,
				's'              => $search,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);

		$items = array();
		foreach ( $query->posts as $post ) {
			if ( ! ( $post instanceof \WP_Post ) ) {
				continue;
			}
			$pid  = (int) $post->ID;
			$rows = '' !== $locale ? $this->plugin->translations()->get_for_object( 'seo', $pid, $locale ) : array();

			$src_title = (string) ( get_post_meta( $pid, '_yoast_wpseo_title', true )
				?: get_post_meta( $pid, 'rank_math_title', true )
				?: get_post_meta( $pid, '_aioseo_title', true )
				?: $post->post_title );
			$src_desc  = (string) ( get_post_meta( $pid, '_yoast_wpseo_metadesc', true )
				?: get_post_meta( $pid, 'rank_math_description', true )
				?: get_post_meta( $pid, '_aioseo_description', true )
				?: ( '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 24, '' ) ) );
			$src_kw    = (string) ( get_post_meta( $pid, '_yoast_wpseo_focuskw', true )
				?: get_post_meta( $pid, 'rank_math_focus_keyword', true )
				?: '' );

			$tr_title = (string) ( $rows['_mlbs_seo_title']['translated_text']
				?? $rows['_yoast_wpseo_title']['translated_text']
				?? $rows['rank_math_title']['translated_text']
				?? $rows['_aioseo_title']['translated_text']
				?? '' );
			$tr_desc  = (string) ( $rows['_mlbs_meta_desc']['translated_text']
				?? $rows['_yoast_wpseo_metadesc']['translated_text']
				?? $rows['rank_math_description']['translated_text']
				?? $rows['_aioseo_description']['translated_text']
				?? '' );
			$tr_kw    = (string) ( $rows['_mlbs_focus_kw']['translated_text']
				?? $rows['_yoast_wpseo_focuskw']['translated_text']
				?? $rows['rank_math_focus_keyword']['translated_text']
				?? '' );

			$items[] = array(
				'id'         => $pid,
				'title'      => (string) $post->post_title,
				'type'       => (string) $post->post_type,
				'source'     => array(
					'seo_title'        => $src_title,
					'meta_description' => $src_desc,
					'focus_keyword'    => $src_kw,
				),
				'translated' => array(
					'seo_title'        => $tr_title,
					'meta_description' => $tr_desc,
					'focus_keyword'    => $tr_kw,
				),
				'is_manual'  => 1 === (int) ( $rows['_mlbs_meta_desc']['is_manual'] ?? $rows['_mlbs_seo_title']['is_manual'] ?? 0 ),
			);
		}

		return rest_ensure_response(
			array(
				'items'      => $items,
				'post_types' => $allowed,
				'seo_plugin' => $seo_plugin,
			)
		);
	}

	/**
	 * Save manual SEO Title / Meta Description / Focus Keyword or AI-translate them in 1 click.
	 */
	public function save_or_translate_seo_meta( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = $request->get_json_params();
		$post_id = absint( $body['post_id'] ?? 0 );
		$locale  = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$action  = sanitize_key( (string) ( $body['action'] ?? 'manual' ) );
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}

		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );
		$src_title     = (string) ( get_post_meta( $post_id, '_yoast_wpseo_title', true )
			?: get_post_meta( $post_id, 'rank_math_title', true )
			?: get_post_meta( $post_id, '_aioseo_title', true )
			?: $post->post_title );
		$src_desc      = (string) ( get_post_meta( $post_id, '_yoast_wpseo_metadesc', true )
			?: get_post_meta( $post_id, 'rank_math_description', true )
			?: get_post_meta( $post_id, '_aioseo_description', true )
			?: ( '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 24, '' ) ) );
		$src_kw        = (string) ( get_post_meta( $post_id, '_yoast_wpseo_focuskw', true )
			?: get_post_meta( $post_id, 'rank_math_focus_keyword', true )
			?: '' );

		$is_manual = 'ai' !== $action;
		$provider  = $is_manual ? 'manual' : 'ai';

		if ( 'ai' === $action ) {
			try {
				$batch_in = array();
				if ( '' !== trim( $src_title ) ) {
					$batch_in['seo_title'] = $src_title;
				}
				if ( '' !== trim( $src_desc ) ) {
					$batch_in['meta_description'] = $src_desc;
				}
				if ( '' !== trim( $src_kw ) ) {
					$batch_in['focus_keyword'] = $src_kw;
				}
				$res        = ! empty( $batch_in ) ? $this->plugin->translator()->translate_plain_batch( $batch_in, $locale ) : array( 'translations' => array(), 'provider' => 'ai' );
				$tr_map     = $res['translations'] ?? array();
				$provider   = (string) ( $res['provider'] ?? 'ai' );
				$seo_title  = sanitize_text_field( (string) ( $tr_map['seo_title'] ?? '' ) );
				$meta_desc  = sanitize_textarea_field( (string) ( $tr_map['meta_description'] ?? '' ) );
				$focus_kw   = sanitize_text_field( (string) ( $tr_map['focus_keyword'] ?? '' ) );
			} catch ( ProviderException $e ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => $e->getMessage() ), $e->get_http_status() >= 400 ? $e->get_http_status() : 502 );
			}
		} else {
			$seo_title = sanitize_text_field( (string) ( $body['seo_title'] ?? '' ) );
			$meta_desc = sanitize_textarea_field( (string) ( $body['meta_description'] ?? '' ) );
			$focus_kw  = sanitize_text_field( (string) ( $body['focus_keyword'] ?? '' ) );
		}

		$writes = array(
			array( 'keys' => array( '_mlbs_seo_title', '_yoast_wpseo_title', 'rank_math_title', '_aioseo_title' ), 'src' => $src_title, 'val' => $seo_title ),
			array( 'keys' => array( '_mlbs_meta_desc', '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description' ), 'src' => $src_desc, 'val' => $meta_desc ),
			array( 'keys' => array( '_mlbs_focus_kw', '_yoast_wpseo_focuskw', 'rank_math_focus_keyword' ), 'src' => $src_kw, 'val' => $focus_kw ),
		);

		foreach ( $writes as $w ) {
			if ( '' === trim( $w['val'] ) && '' === trim( $w['src'] ) ) {
				continue;
			}
			foreach ( $w['keys'] as $fk ) {
				$this->plugin->translations()->upsert(
					array(
						'object_type'     => 'seo',
						'object_id'       => $post_id,
						'field_key'       => $fk,
						'source_locale'   => $source_locale,
						'target_locale'   => $locale,
						'source_text'     => '' !== trim( $w['src'] ) ? $w['src'] : $w['val'],
						'translated_text' => $w['val'],
						'status'          => 'published',
						'is_manual'       => $is_manual ? 1 : 0,
						'provider'        => $provider,
					),
					true
				);
			}
		}

		return rest_ensure_response(
			array(
				'ok'               => true,
				'seo_title'        => $seo_title,
				'meta_description' => $meta_desc,
				'focus_keyword'    => $focus_kw,
				'is_manual'        => $is_manual,
			)
		);
	}

	/**
	 * List WordPress Navigation Menu items and Media Library image alt/caption entries for inline translation.
	 */
	public function list_menus_and_media( \WP_REST_Request $request ): \WP_REST_Response {
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );

		// 1. Navigation Menu items across all registered menus (skip MultiBasa switcher placeholder).
		$menus_out = array();
		$wp_menus  = function_exists( 'wp_get_nav_menus' ) ? wp_get_nav_menus() : array();
		if ( is_array( $wp_menus ) ) {
			foreach ( $wp_menus as $menu ) {
				if ( ! ( $menu instanceof \WP_Term ) ) {
					continue;
				}
				$raw_items = wp_get_nav_menu_items( $menu->term_id );
				$m_items   = array();
				if ( is_array( $raw_items ) ) {
					foreach ( $raw_items as $it ) {
						if ( ! is_object( $it ) || '#mlbs-language-switcher' === (string) ( $it->url ?? '' ) ) {
							continue;
						}
						$mid  = (int) ( $it->ID ?? 0 );
						$rows = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $mid, $locale ) : array();
						$m_items[] = array(
							'id'               => $mid,
							'title'            => (string) ( $it->title ?? '' ),
							'translated_title' => (string) ( $rows['post_title']['translated_text'] ?? '' ),
							'is_manual'        => 1 === (int) ( $rows['post_title']['is_manual'] ?? 0 ),
						);
					}
				}
				$menus_out[] = array(
					'id'    => (int) $menu->term_id,
					'name'  => (string) $menu->name,
					'items' => $m_items,
				);
			}
		}

		// 2. Media Library images (Alt Text & Caption).
		$media_posts = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'posts_per_page' => 40,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$media_out = array();
		foreach ( $media_posts as $att ) {
			if ( ! ( $att instanceof \WP_Post ) ) {
				continue;
			}
			$aid   = (int) $att->ID;
			$rows  = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $aid, $locale ) : array();
			$thumb = wp_get_attachment_image_url( $aid, 'thumbnail' );
			$media_out[] = array(
				'id'                 => $aid,
				'title'              => (string) $att->post_title,
				'thumb'              => is_string( $thumb ) ? $thumb : '',
				'source_alt'         => (string) get_post_meta( $aid, '_wp_attachment_image_alt', true ),
				'source_caption'     => (string) $att->post_excerpt,
				'translated_alt'     => (string) ( $rows['_wp_attachment_image_alt']['translated_text'] ?? '' ),
				'translated_caption' => (string) ( $rows['post_excerpt']['translated_text'] ?? '' ),
				'is_manual'          => 1 === (int) ( $rows['_wp_attachment_image_alt']['is_manual'] ?? $rows['post_excerpt']['is_manual'] ?? 0 ),
			);
		}

		return rest_ensure_response(
			array(
				'menus' => $menus_out,
				'media' => $media_out,
			)
		);
	}

	/**
	 * Save manual translation or 1-click AI-translate a Nav Menu item or Media Library image Alt/Caption.
	 */
	public function save_or_translate_menu_media( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = $request->get_json_params();
		$kind    = sanitize_key( (string) ( $body['kind'] ?? 'menu' ) );
		$id      = absint( $body['id'] ?? 0 );
		$locale  = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$action  = sanitize_key( (string) ( $body['action'] ?? 'manual' ) );
		$post    = get_post( $id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}

		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( 'menu' === $kind ) {
			$src_title = (string) ( '' !== trim( (string) $post->post_title ) ? $post->post_title : get_the_title( (int) get_post_meta( $id, '_menu_item_object_id', true ) ) );
			if ( 'ai' === $action ) {
				try {
					$res = $this->plugin->translator()->translate_field( $src_title, $locale, 'post', $id, 'post_title', true, true );
					return rest_ensure_response( array( 'ok' => true, 'translated_title' => (string) ( $res['text'] ?? '' ), 'is_manual' => false ) );
				} catch ( ProviderException $e ) {
					return new \WP_REST_Response( array( 'ok' => false, 'message' => $e->getMessage() ), $e->get_http_status() >= 400 ? $e->get_http_status() : 502 );
				}
			}

			$val = sanitize_text_field( (string) ( $body['translated_title'] ?? '' ) );
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $id,
					'field_key'       => 'post_title',
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src_title ) ? $src_title : $val,
					'translated_text' => $val,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
			return rest_ensure_response( array( 'ok' => true, 'translated_title' => $val, 'is_manual' => true ) );
		}

		// Media attachment Alt Text & Caption.
		$src_alt     = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		$src_caption = (string) $post->post_excerpt;

		if ( 'ai' === $action ) {
			try {
				$batch_in = array();
				if ( '' !== trim( $src_alt ) ) {
					$batch_in['alt'] = $src_alt;
				}
				if ( '' !== trim( $src_caption ) ) {
					$batch_in['caption'] = $src_caption;
				}
				if ( empty( $batch_in ) && '' !== trim( (string) $post->post_title ) ) {
					$batch_in['alt'] = (string) $post->post_title;
				}
				$res        = ! empty( $batch_in ) ? $this->plugin->translator()->translate_plain_batch( $batch_in, $locale ) : array( 'translations' => array(), 'provider' => 'ai' );
				$tr_map     = $res['translations'] ?? array();
				$provider   = (string) ( $res['provider'] ?? 'ai' );
				$tr_alt     = sanitize_text_field( (string) ( $tr_map['alt'] ?? '' ) );
				$tr_caption = sanitize_textarea_field( (string) ( $tr_map['caption'] ?? '' ) );
				$is_manual  = false;
			} catch ( ProviderException $e ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => $e->getMessage() ), $e->get_http_status() >= 400 ? $e->get_http_status() : 502 );
			}
		} else {
			$tr_alt     = sanitize_text_field( (string) ( $body['translated_alt'] ?? '' ) );
			$tr_caption = sanitize_textarea_field( (string) ( $body['translated_caption'] ?? '' ) );
			$provider   = 'manual';
			$is_manual  = true;
		}

		if ( '' !== trim( $tr_alt ) || '' !== trim( $src_alt ) ) {
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $id,
					'field_key'       => '_wp_attachment_image_alt',
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src_alt ) ? $src_alt : (string) $post->post_title,
					'translated_text' => $tr_alt,
					'status'          => 'published',
					'is_manual'       => $is_manual ? 1 : 0,
					'provider'        => $provider,
				),
				true
			);
		}
		if ( '' !== trim( $tr_caption ) || '' !== trim( $src_caption ) ) {
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $id,
					'field_key'       => 'post_excerpt',
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src_caption ) ? $src_caption : $tr_caption,
					'translated_text' => $tr_caption,
					'status'          => 'published',
					'is_manual'       => $is_manual ? 1 : 0,
					'provider'        => $provider,
				),
				true
			);
		}

		return rest_ensure_response(
			array(
				'ok'                 => true,
				'translated_alt'     => $tr_alt,
				'translated_caption' => $tr_caption,
				'is_manual'          => $is_manual,
			)
		);
	}

	public function translate_single_post( \WP_REST_Request $request ): \WP_REST_Response {
		$body             = $request->get_json_params();
		$post_id          = absint( $body['post_id'] ?? 0 );
		$target_locale    = sanitize_text_field( (string) ( $body['target_locale'] ?? '' ) );
		$overwrite_manual = ! empty( $body['overwrite_manual'] );
		$include_seo      = ! array_key_exists( 'include_seo', is_array( $body ) ? $body : array() ) || ! empty( $body['include_seo'] );
		$include_comments = ! empty( $body['include_comments'] );

		if ( $post_id <= 0 || '' === $target_locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'post_id dan target_locale wajib diisi.' ), 400 );
		}

		if ( ! Roles::can_translate() && ! current_user_can( 'edit_post', $post_id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin menerjemahkan konten ini.' ), 403 );
		}

		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Konten tidak ditemukan.' ), 404 );
		}

		try {
			if ( 'product' === $post->post_type && class_exists( 'WooCommerce' ) ) {
				$ok  = $this->plugin->woocommerce()->translate_product( $post_id, $target_locale, $overwrite_manual );
				$res = array(
					'ok'      => $ok,
					'post_id' => $post_id,
					'locale'  => $target_locale,
				);
			} else {
				$res = $this->plugin->content()->translate_post( $post_id, $target_locale, $overwrite_manual );
			}

			if ( $include_seo ) {
				$this->plugin->seo()->translate_post_slug( $post_id, $target_locale, $overwrite_manual );
				$this->plugin->seo()->translate_post_seo_full( $post_id, $target_locale, $overwrite_manual );
			}

			if ( $include_comments ) {
				$comments = get_comments(
					array(
						'post_id' => $post_id,
						'status'  => 'approve',
						'fields'  => 'ids',
						'number'  => 100,
					)
				);
				if ( is_array( $comments ) ) {
					foreach ( $comments as $cid ) {
						$this->plugin->content()->translate_comment( (int) $cid, $target_locale, $overwrite_manual );
					}
				}
			}

			$res['statuses'] = $this->plugin->content()->get_post_status_map( $post_id );
			return rest_ensure_response( $res );
		} catch ( ProviderException $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => $e->getMessage(),
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		}
	}

	public function get_post_translations( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id = absint( $request->get_param( 'id' ) );
		$locale  = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) ) {
			return new \WP_REST_Response( array( 'message' => 'Post tidak ditemukan.' ), 404 );
		}

		$rows             = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $post_id, $locale ) : array();
		$is_elementor     = 'builder' === (string) get_post_meta( $post_id, '_elementor_edit_mode', true );
		$elementor_fields = $is_elementor ? $this->plugin->elementor()->get_editor_fields( $post_id, $locale ) : array();

		return rest_ensure_response(
			array(
				'post_id'          => $post_id,
				'locale'           => $locale,
				'is_elementor'     => $is_elementor,
				'elementor_fields' => $elementor_fields,
				'source'           => array(
					'post_title'   => (string) $post->post_title,
					'post_excerpt' => (string) $post->post_excerpt,
					'post_content' => (string) $post->post_content,
					'slug'         => rawurldecode( (string) $post->post_name ),
				),
				'translations'     => array(
					'post_title'   => (string) ( $rows['post_title']['translated_text'] ?? '' ),
					'post_excerpt' => (string) ( $rows['post_excerpt']['translated_text'] ?? '' ),
					'post_content' => (string) ( $rows['post_content']['translated_text'] ?? '' ),
					'slug'         => Settings::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) ),
				),
				'is_manual'        => array(
					'post_title'   => 1 === (int) ( $rows['post_title']['is_manual'] ?? 0 ),
					'post_excerpt' => 1 === (int) ( $rows['post_excerpt']['is_manual'] ?? 0 ),
					'post_content' => 1 === (int) ( $rows['post_content']['is_manual'] ?? 0 ),
					'slug'         => 1 === (int) ( $rows['slug']['is_manual'] ?? 0 ),
				),
				'statuses'         => $this->plugin->content()->get_post_status_map( $post_id ),
				'excluded'         => $this->plugin->router()->is_post_excluded( $post_id ),
				'live_editor_url'  => 'publish' === $post->post_status ? add_query_arg( 'mlbs_live_editor', '1', (string) get_permalink( $post_id ) ) : '',
			)
		);
	}

	public function save_post_exclusion( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id = absint( $request->get_param( 'id' ) );
		$post    = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return new \WP_REST_Response( array( 'message' => 'Post tidak ditemukan.' ), 404 );
		}
		$body     = $request->get_json_params();
		$excluded = ! empty( $body['excluded'] );
		if ( $excluded ) {
			update_post_meta( $post_id, \MultiBasa\Frontend\Router::EXCLUDE_POST_META_KEY, '1' );
		} else {
			delete_post_meta( $post_id, \MultiBasa\Frontend\Router::EXCLUDE_POST_META_KEY );
		}
		return rest_ensure_response(
			array(
				'ok'       => true,
				'post_id'  => $post_id,
				'excluded' => $excluded,
			)
		);
	}

	/**
	 * Resolve human-readable label and optional Visual Editor launch URL for a `visual_string` scope key.
	 *
	 * @param string $page_key Scope key (`global`, `p12`, `t4`, `u...`).
	 * @return array{label: string, live_url: string}
	 */
	private function describe_visual_scope( string $page_key ): array {
		if ( 'global' === $page_key ) {
			return array(
				'label'    => 'Global (Semua Halaman)',
				'live_url' => add_query_arg( 'mlbs_live_editor', '1', home_url( '/' ) ),
			);
		}
		if ( 1 === preg_match( '/^p(\d+)$/', $page_key, $m ) ) {
			$pid   = (int) $m[1];
			$title = get_the_title( $pid );
			$link  = get_permalink( $pid );
			return array(
				'label'    => '' !== trim( (string) $title ) ? (string) $title . " (#{$pid})" : "Halaman #{$pid}",
				'live_url' => is_string( $link ) && '' !== $link ? add_query_arg( 'mlbs_live_editor', '1', $link ) : '',
			);
		}
		if ( 1 === preg_match( '/^t(\d+)$/', $page_key, $m ) ) {
			$tid  = (int) $m[1];
			$term = get_term( $tid );
			$link = ( $term instanceof \WP_Term ) ? get_term_link( $term ) : '';
			return array(
				'label'    => ( $term instanceof \WP_Term ) ? (string) $term->name . " (Arsip #{$tid})" : "Arsip #{$tid}",
				'live_url' => is_string( $link ) && '' !== $link ? add_query_arg( 'mlbs_live_editor', '1', $link ) : '',
			);
		}
		return array(
			'label'    => 'Halaman (' . $page_key . ')',
			'live_url' => add_query_arg( 'mlbs_live_editor', '1', home_url( '/' ) ),
		);
	}

	public function list_visual_strings( \WP_REST_Request $request ): \WP_REST_Response {
		$locale   = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$search   = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );
		$scope    = sanitize_text_field( (string) ( $request->get_param( 'scope' ) ?: 'all' ) );
		$page     = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page = max( 10, min( 100, absint( $request->get_param( 'per_page' ) ?: 25 ) ) );

		$res = $this->plugin->translations()->list_visual_strings_paginated( $locale, $search, $scope, $page, $per_page );

		$scope_cache = array();
		foreach ( $res['items'] as &$item ) {
			$pk = (string) ( $item['page_key'] ?? 'global' );
			if ( ! isset( $scope_cache[ $pk ] ) ) {
				$scope_cache[ $pk ] = $this->describe_visual_scope( $pk );
			}
			$item['scope_label']     = $scope_cache[ $pk ]['label'];
			$item['live_editor_url'] = $scope_cache[ $pk ]['live_url'];
		}
		unset( $item );

		$scope_options = array();
		foreach ( $res['scopes'] as $sk ) {
			if ( ! isset( $scope_cache[ $sk ] ) ) {
				$scope_cache[ $sk ] = $this->describe_visual_scope( $sk );
			}
			$scope_options[] = array(
				'key'   => $sk,
				'label' => $scope_cache[ $sk ]['label'],
			);
		}

		return rest_ensure_response(
			array(
				'items'  => $res['items'],
				'total'  => $res['total'],
				'pages'  => $res['pages'],
				'page'   => $res['page'],
				'scopes' => $scope_options,
			)
		);
	}

	public function save_visual_string( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		$id   = absint( $body['id'] ?? 0 );
		$text = isset( $body['translated_text'] ) ? wp_kses_post( (string) $body['translated_text'] ) : '';

		if ( $id <= 0 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'ID string visual tidak valid.' ), 400 );
		}
		if ( '' === trim( $text ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Teks terjemahan tidak boleh kosong.' ), 400 );
		}

		$ok = $this->plugin->translations()->update_visual_string_by_id( $id, $text );
		return rest_ensure_response(
			array(
				'ok'              => $ok,
				'id'              => $id,
				'translated_text' => $text,
			)
		);
	}

	public function delete_visual_string( \WP_REST_Request $request ): \WP_REST_Response {
		$id = absint( $request->get_param( 'id' ) );
		if ( $id <= 0 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'ID string visual tidak valid.' ), 400 );
		}
		$ok = $this->plugin->translations()->delete_visual_string_by_id( $id );
		return rest_ensure_response(
			array(
				'ok' => $ok,
				'id' => $id,
			)
		);
	}

	public function export_translations( \WP_REST_Request $request ): \WP_REST_Response {
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$format = sanitize_key( (string) ( $request->get_param( 'format' ) ?: 'json' ) );
		$scope  = sanitize_key( (string) ( $request->get_param( 'scope' ) ?: 'all' ) );
		$src    = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		$bundle = $this->plugin->translations()->export_for_locale( $locale, $format, $scope, $src );
		return rest_ensure_response(
			array(
				'ok'       => true,
				'format'   => $bundle['format'],
				'mime'     => $bundle['mime'],
				'filename' => $bundle['filename'],
				'count'    => $bundle['count'],
				'content'  => $bundle['content'],
			)
		);
	}

	public function import_translations( \WP_REST_Request $request ): \WP_REST_Response {
		$body        = $request->get_json_params();
		$content     = isset( $body['content'] ) ? (string) $body['content'] : '';
		$format      = sanitize_key( (string) ( $body['format'] ?? 'auto' ) );
		$locale      = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$lock_manual = ! array_key_exists( 'lock_manual', $body ) || ! empty( $body['lock_manual'] );

		if ( '' === trim( $content ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Konten file impor tidak boleh kosong.' ), 400 );
		}
		if ( strlen( $content ) > 5 * 1024 * 1024 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Ukuran file impor melebihi batas 5 MB.' ), 400 );
		}

		$parsed = \MultiBasa\Database\TranslationRepo::parse_import_payload( $content, $format, $locale );
		if ( empty( $parsed['ok'] ) ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => (string) ( $parsed['error'] ?? 'Gagal memproses file impor.' ),
				),
				400
			);
		}

		$src = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );
		$res = $this->plugin->translations()->import_entries( $parsed['entries'], $src, $locale, $lock_manual );

		return rest_ensure_response(
			array(
				'ok'       => true,
				'format'   => $parsed['format'],
				'imported' => $res['imported'],
				'skipped'  => $res['skipped'],
			)
		);
	}

	public function save_manual_post_translation( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id          = absint( $request->get_param( 'id' ) );
		$body             = $request->get_json_params();
		$locale           = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$fields           = is_array( $body['translations'] ?? null ) ? $body['translations'] : array();
		$elementor_edits  = is_array( $body['elementor_fields'] ?? null ) ? $body['elementor_fields'] : array();
		$post             = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}

		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );
		$map           = array(
			'post_title'   => array( 'src' => (string) $post->post_title, 'sanitize' => 'text' ),
			'post_excerpt' => array( 'src' => (string) $post->post_excerpt, 'sanitize' => 'kses' ),
			'post_content' => array( 'src' => (string) $post->post_content, 'sanitize' => 'kses' ),
			'slug'         => array( 'src' => (string) $post->post_name, 'sanitize' => 'slug' ),
		);

		foreach ( $map as $key => $meta ) {
			if ( ! array_key_exists( $key, $fields ) ) {
				continue;
			}
			$raw = (string) $fields[ $key ];
			$val = match ( $meta['sanitize'] ) {
				'slug'  => Settings::sanitize_unicode_slug( $raw ),
				'text'  => sanitize_text_field( $raw ),
				default => wp_kses_post( $raw ),
			};
			if ( '' === trim( $meta['src'] ) ) {
				continue;
			}
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $post_id,
					'field_key'       => $key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => $meta['src'],
					'translated_text' => $val,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
		}

		if ( ! empty( $elementor_edits ) ) {
			$this->plugin->elementor()->save_manual_fields( $post_id, $locale, $elementor_edits );
		}

		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * Load side-by-side translation fields for non-post items (`term`, `comment`, `user`, `archive`).
	 */
	public function get_item_translations( \WP_REST_Request $request ): \WP_REST_Response {
		$kind   = sanitize_key( (string) ( $request->get_param( 'kind' ) ?: '' ) );
		$raw_id = trim( (string) ( $request->get_param( 'id' ) ?: '' ) );
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );

		if ( '' === $kind || '' === $raw_id || '' === $locale ) {
			return new \WP_REST_Response( array( 'message' => 'Parameter tidak lengkap.' ), 400 );
		}

		if ( 'term' === $kind ) {
			$tid  = absint( $raw_id );
			$term = get_term( $tid );
			if ( ! ( $term instanceof \WP_Term ) ) {
				return new \WP_REST_Response( array( 'message' => 'Istilah tidak ditemukan.' ), 404 );
			}
			$rows = $this->plugin->translations()->get_for_object( 'term', $tid, $locale );
			return rest_ensure_response(
				array(
					'item_kind'    => 'term',
					'item_id'      => $tid,
					'locale'       => $locale,
					'fields'       => array(
						array( 'key' => 'name', 'label' => 'Nama Istilah', 'multiline' => false, 'source' => (string) $term->name, 'translated' => (string) ( $rows['name']['translated_text'] ?? '' ) ),
						array( 'key' => 'description', 'label' => 'Deskripsi', 'multiline' => true, 'source' => (string) $term->description, 'translated' => (string) ( $rows['description']['translated_text'] ?? '' ) ),
					),
				)
			);
		}

		if ( 'comment' === $kind ) {
			$cid     = absint( $raw_id );
			$comment = get_comment( $cid );
			if ( ! ( $comment instanceof \WP_Comment ) ) {
				return new \WP_REST_Response( array( 'message' => 'Komentar tidak ditemukan.' ), 404 );
			}
			$rows = $this->plugin->translations()->get_for_object( 'comment', $cid, $locale );
			return rest_ensure_response(
				array(
					'item_kind' => 'comment',
					'item_id'   => $cid,
					'locale'    => $locale,
					'fields'    => array(
						array( 'key' => 'comment_content', 'label' => 'Isi Komentar (' . (string) $comment->comment_author . ')', 'multiline' => true, 'source' => (string) $comment->comment_content, 'translated' => (string) ( $rows['comment_content']['translated_text'] ?? '' ) ),
					),
				)
			);
		}

		if ( 'user' === $kind ) {
			$uid  = absint( $raw_id );
			$user = get_userdata( $uid );
			if ( ! ( $user instanceof \WP_User ) ) {
				return new \WP_REST_Response( array( 'message' => 'Pengguna tidak ditemukan.' ), 404 );
			}
			$bio  = (string) get_user_meta( $uid, 'description', true );
			$rows = $this->plugin->translations()->get_for_object( 'user', $uid, $locale );
			return rest_ensure_response(
				array(
					'item_kind' => 'user',
					'item_id'   => $uid,
					'locale'    => $locale,
					'fields'    => array(
						array( 'key' => 'description', 'label' => 'Biografi Penulis (' . (string) $user->display_name . ')', 'multiline' => true, 'source' => $bio, 'translated' => (string) ( $rows['description']['translated_text'] ?? '' ) ),
					),
				)
			);
		}

		if ( 'archive' === $kind ) {
			$slug = sanitize_key( $raw_id );
			$pto  = get_post_type_object( $slug );
			if ( ! is_object( $pto ) ) {
				return new \WP_REST_Response( array( 'message' => 'Arsip tidak ditemukan.' ), 404 );
			}
			$rows  = $this->plugin->translations()->get_for_object( 'archive', 0, $locale );
			$label = (string) ( $pto->labels->name ?? $pto->label ?? $slug );
			$desc  = (string) ( $pto->description ?? '' );
			return rest_ensure_response(
				array(
					'item_kind' => 'archive',
					'item_id'   => $slug,
					'locale'    => $locale,
					'fields'    => array(
						array( 'key' => $slug . ':label', 'label' => 'Judul Arsip', 'multiline' => false, 'source' => $label, 'translated' => (string) ( $rows[ $slug . ':label' ]['translated_text'] ?? '' ) ),
						array( 'key' => $slug . ':description', 'label' => 'Deskripsi Arsip', 'multiline' => true, 'source' => $desc, 'translated' => (string) ( $rows[ $slug . ':description' ]['translated_text'] ?? '' ) ),
					),
				)
			);
		}

		return new \WP_REST_Response( array( 'message' => 'Tipe item tidak didukung.' ), 400 );
	}

	/**
	 * Save manual side-by-side edits for `term`, `comment`, `user`, or `archive` (locked with `is_manual = 1`).
	 */
	public function save_item_translations( \WP_REST_Request $request ): \WP_REST_Response {
		$body          = $request->get_json_params();
		$kind          = sanitize_key( (string) ( $body['item_kind'] ?? '' ) );
		$raw_id        = trim( (string) ( $body['item_id'] ?? '' ) );
		$locale        = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$fields        = is_array( $body['fields'] ?? null ) ? $body['fields'] : array();
		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( ! in_array( $kind, array( 'term', 'comment', 'user', 'archive' ), true ) || '' === $raw_id || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}

		$obj_id = 'archive' === $kind ? 0 : absint( $raw_id );
		foreach ( $fields as $f ) {
			if ( ! is_array( $f ) || empty( $f['key'] ) ) {
				continue;
			}
			$key = sanitize_text_field( (string) $f['key'] );
			$src = (string) ( $f['source'] ?? '' );
			$val = ! empty( $f['multiline'] ) ? wp_kses_post( (string) ( $f['translated'] ?? '' ) ) : sanitize_text_field( (string) ( $f['translated'] ?? '' ) );
			if ( '' === trim( $src ) && '' === trim( $val ) ) {
				continue;
			}
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => $kind,
					'object_id'       => $obj_id,
					'field_key'       => $key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src ) ? $src : $val,
					'translated_text' => $val,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
		}

		return rest_ensure_response( array( 'ok' => true ) );
	}

	public function list_jobs(): \WP_REST_Response {
		return rest_ensure_response( array( 'jobs' => $this->plugin->jobs()->list_recent( 20 ) ) );
	}

	public function start_job( \WP_REST_Request $request ): \WP_REST_Response {
		$body             = $request->get_json_params();
		$job_type         = sanitize_key( (string) ( $body['job_type'] ?? 'posts' ) );
		$target_locale    = sanitize_text_field( (string) ( $body['target_locale'] ?? '' ) );
		$raw_ids          = is_array( $body['ids'] ?? null ) ? $body['ids'] : array();
		$ids              = 'archives' === $job_type
			? array_values( array_filter( array_map( static fn( mixed $v ): string => sanitize_key( (string) $v ), $raw_ids ) ) )
			: array_values( array_filter( array_map( 'absint', $raw_ids ) ) );
		$overwrite_manual = ! empty( $body['overwrite_manual'] );

		if ( '' === $target_locale || empty( $ids ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Pilih minimal 1 item dan bahasa target.' ), 400 );
		}

		$job_id = $this->plugin->queue()->enqueue(
			$job_type,
			$target_locale,
			$ids,
			array(
				'overwrite_manual' => $overwrite_manual,
				'batch_size'       => 3,
			)
		);

		return rest_ensure_response(
			array(
				'ok'     => $job_id > 0,
				'job_id' => $job_id,
				'job'    => $this->plugin->jobs()->find( $job_id ),
			)
		);
	}

	public function get_job( \WP_REST_Request $request ): \WP_REST_Response {
		$job = $this->plugin->jobs()->find( absint( $request->get_param( 'id' ) ) );
		if ( null === $job ) {
			return new \WP_REST_Response( array( 'message' => 'Job tidak ditemukan.' ), 404 );
		}
		return rest_ensure_response( array( 'job' => $job ) );
	}

	public function tick_job( \WP_REST_Request $request ): \WP_REST_Response {
		$res = $this->plugin->queue()->tick( absint( $request->get_param( 'id' ) ), 3 );
		return rest_ensure_response( $res );
	}

	public function control_job( \WP_REST_Request $request ): \WP_REST_Response {
		$body   = $request->get_json_params();
		$action = sanitize_key( (string) ( $body['action'] ?? '' ) );
		$id     = absint( $request->get_param( 'id' ) );
		$ok     = $this->plugin->queue()->control( $id, $action );

		return rest_ensure_response(
			array(
				'ok'  => $ok,
				'job' => $this->plugin->jobs()->find( $id ),
			)
		);
	}

	/**
	 * Re-enqueue a failed, cancelled, or partially failed background translation job.
	 */
	public function retry_job( \WP_REST_Request $request ): \WP_REST_Response {
		$job_id = absint( $request->get_param( 'id' ) );
		$orig   = $this->plugin->jobs()->find( $job_id );
		if ( null === $orig ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Antrean tidak ditemukan.' ), 404 );
		}

		$items = is_array( $orig['payload']['items'] ?? null ) ? $orig['payload']['items'] : array();
		if ( empty( $items ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Daftar item pada antrean ini kosong.' ), 400 );
		}

		$options = is_array( $orig['payload']['options'] ?? null ) ? $orig['payload']['options'] : array();
		$new_id  = $this->plugin->queue()->enqueue(
			(string) $orig['job_type'],
			(string) $orig['target_locale'],
			$items,
			$options
		);

		return rest_ensure_response(
			array(
				'ok'     => $new_id > 0,
				'job_id' => $new_id,
				'job'    => $new_id > 0 ? $this->plugin->jobs()->find( $new_id ) : null,
			)
		);
	}

	/**
	 * Clear finished (completed / failed / cancelled) jobs from the queue history table.
	 */
	public function clear_job_history(): \WP_REST_Response {
		$deleted = $this->plugin->jobs()->clear_finished();
		return rest_ensure_response(
			array(
				'ok'      => true,
				'deleted' => $deleted,
			)
		);
	}

	/**
	 * Flush WordPress rewrite rules on demand from the Dashboard System Health panel.
	 */
	public function flush_permalinks(): \WP_REST_Response {
		flush_rewrite_rules( false );
		return rest_ensure_response(
			array(
				'ok'      => true,
				'message' => 'Aturan permalink & rewrite WordPress berhasil disegarkan.',
			)
		);
	}

	public function list_gettext_domains(): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'domains'                => $this->plugin->gettext()->scan_domains(),
				'installed_core_locales' => $this->plugin->gettext()->get_installed_core_locales(),
			)
		);
	}

	public function install_core_language_packs( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = $request->get_json_params();
		$locales = is_array( $body['locales'] ?? null ) ? array_map( 'strval', $body['locales'] ) : array();
		if ( empty( $locales ) ) {
			$locales = array_values(
				array_unique(
					array_merge(
						array( (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' ) ),
						(array) $this->plugin->settings()->get( 'target_locales', array() )
					)
				)
			);
		}

		$results = $this->plugin->gettext()->install_core_language_packs( $locales );
		return rest_ensure_response(
			array(
				'ok'                     => true,
				'results'                => $results,
				'installed_core_locales' => $this->plugin->gettext()->get_installed_core_locales(),
			)
		);
	}

	public function get_gettext_strings( \WP_REST_Request $request ): \WP_REST_Response {
		$domain = sanitize_key( (string) ( $request->get_param( 'domain' ) ?: '' ) );
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: 'id_ID' ) );
		$rescan = (bool) $request->get_param( 'rescan' );
		if ( '' === $domain ) {
			return new \WP_REST_Response( array( 'message' => 'Domain wajib dipilih.' ), 400 );
		}
		return rest_ensure_response( $this->plugin->gettext()->load_catalog( $domain, $locale, $rescan ) );
	}

	public function save_gettext_strings( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = $request->get_json_params();
		$domain  = sanitize_key( (string) ( $body['domain'] ?? '' ) );
		$locale  = sanitize_text_field( (string) ( $body['locale'] ?? 'id_ID' ) );
		$entries = is_array( $body['entries'] ?? null ) ? $body['entries'] : array();
		$headers = is_array( $body['headers'] ?? null ) ? $body['headers'] : array();

		if ( '' === $domain ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Domain tidak valid.' ), 400 );
		}

		$res = $this->plugin->gettext()->save_and_compile( $domain, $locale, $entries, $headers );
		return rest_ensure_response( $res );
	}

	public function start_gettext_ai_batch( \WP_REST_Request $request ): \WP_REST_Response {
		$body   = $request->get_json_params();
		$domain = sanitize_key( (string) ( $body['domain'] ?? '' ) );
		$locale = sanitize_text_field( (string) ( $body['locale'] ?? 'id_ID' ) );
		$job_id = $this->plugin->gettext_ai()->enqueue_missing( $this->plugin->queue(), $domain, $locale, true );

		return rest_ensure_response(
			array(
				'ok'     => $job_id > 0,
				'job_id' => $job_id,
				'job'    => $job_id > 0 ? $this->plugin->jobs()->find( $job_id ) : null,
			)
		);
	}

	public function list_glossary( \WP_REST_Request $request ): \WP_REST_Response {
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$search = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );

		return rest_ensure_response(
			array(
				'terms' => $this->plugin->glossary()->list_terms( '' !== $locale ? $locale : null, '' !== $search ? $search : null ),
			)
		);
	}

	public function save_glossary_term( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Payload tidak valid.' ), 400 );
		}
		$id = $this->plugin->glossary()->upsert( $body );
		return rest_ensure_response( array( 'ok' => $id > 0, 'id' => $id ) );
	}

	public function delete_glossary_term( \WP_REST_Request $request ): \WP_REST_Response {
		$ok = $this->plugin->glossary()->delete( absint( $request->get_param( 'id' ) ) );
		return rest_ensure_response( array( 'ok' => $ok ) );
	}

	public function export_glossary_csv(): \WP_REST_Response {
		return rest_ensure_response( array( 'csv' => $this->plugin->glossary()->export_csv() ) );
	}

	public function import_glossary_csv( \WP_REST_Request $request ): \WP_REST_Response {
		$body  = $request->get_json_params();
		$csv   = (string) ( $body['csv'] ?? '' );
		$count = $this->plugin->glossary()->import_csv( $csv );
		return rest_ensure_response( array( 'ok' => true, 'imported' => $count ) );
	}

	public function get_license_state(): \WP_REST_Response {
		$client = \MultiBasa\Pro\Bootstrap::instance( $this->plugin )->license();
		// Sync live with Laravel License Server when admin opens License tab (gracefully preserves state if offline).
		$state  = $client->validate( true );
		return rest_ensure_response(
			array(
				'state'            => $state,
				'is_active'        => $client->is_active(),
				'can_white_label'  => $client->is_active( 'white_label' ),
				'current_domain'   => $client->normalize_domain( home_url() ),
				'is_local_domain'  => $client->is_local_domain( $client->normalize_domain( home_url() ) ),
				'api_base_url'     => $client->get_api_base_url(),
			)
		);
	}

	public function activate_license( \WP_REST_Request $request ): \WP_REST_Response {
		$body   = $request->get_json_params();
		$client = \MultiBasa\Pro\Bootstrap::instance( $this->plugin )->license();
		return rest_ensure_response( $client->activate( (string) ( $body['license_key'] ?? '' ) ) );
	}

	public function deactivate_license(): \WP_REST_Response {
		$client = \MultiBasa\Pro\Bootstrap::instance( $this->plugin )->license();
		return rest_ensure_response( $client->deactivate() );
	}

	public function validate_license(): \WP_REST_Response {
		$client = \MultiBasa\Pro\Bootstrap::instance( $this->plugin )->license();
		$state  = $client->validate( true );
		return rest_ensure_response(
			array(
				'ok'        => $client->is_active(),
				'state'     => $state,
				'is_active' => $client->is_active(),
			)
		);
	}

	/**
	 * Capability gate for Live Visual Page Translator REST endpoints.
	 */
	/**
	 * Permission callback for Live Visual Page Translator REST routes.
	 * Enforces strict per-object capability checks to prevent Contributor/Author IDOR or site-wide escalation.
	 */
	public function can_use_live_editor( ?\WP_REST_Request $request = null ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		if ( Roles::can_translate() ) {
			return true;
		}
		if ( $request instanceof \WP_REST_Request ) {
			$body      = $request->get_json_params();
			$post_id   = absint( $request->get_param( 'post_id' ) ?: ( is_array( $body ) ? ( $body['post_id'] ?? 0 ) : 0 ) );
			$object_id = absint( is_array( $body ) ? ( $body['object_id'] ?? $post_id ) : $post_id );
			if ( $object_id > 0 ) {
				return current_user_can( 'edit_post', $object_id );
			}
		}
		return current_user_can( 'edit_others_posts' );
	}

	/**
	 * Load full structured + per-page visual string context for the Live Visual Page Translator sidebar.
	 */
	public function get_live_editor_context( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id  = absint( $request->get_param( 'post_id' ) ?: 0 );
		$term_id  = absint( $request->get_param( 'term_id' ) ?: 0 );
		$locale   = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$page_key = sanitize_key( (string) ( $request->get_param( 'page_key' ) ?: '' ) );
		$url      = esc_url_raw( (string) ( $request->get_param( 'url' ) ?: '' ) );

		$is_full_editor = Roles::can_translate() || current_user_can( 'edit_others_posts' );
		if ( ! $is_full_editor ) {
			if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit halaman ini.' ), 403 );
			}
			$term_id   = 0;
			$post_link = get_permalink( $post_id );
			$rel       = is_string( $post_link ) && '' !== $post_link ? $this->plugin->router()->get_canonical_relative_path( $post_link ) : '/';
			$page_key  = \MultiBasa\Database\TranslationRepo::build_page_key( $rel, $post_id, 0 );
		}

		if ( '' === $locale ) {
			$targets = (array) $this->plugin->settings()->get( 'target_locales', array() );
			$locale  = (string) ( $targets[0] ?? $this->plugin->router()->get_default_locale() );
		}

		if ( '' === $page_key ) {
			$rel      = '' !== $url ? $this->plugin->router()->get_canonical_relative_path( $url ) : '/';
			$page_key = \MultiBasa\Database\TranslationRepo::build_page_key( $rel, $post_id, $term_id );
		}

		$post_fields      = array();
		$elementor_fields = array();
		$seo_fields       = array();
		$statuses         = array();

		if ( $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( $post instanceof \WP_Post ) {
				$rows             = $this->plugin->translations()->get_for_object( 'post', $post_id, $locale );
				$is_elementor     = 'builder' === (string) get_post_meta( $post_id, '_elementor_edit_mode', true );
				$elementor_fields = $is_elementor ? $this->plugin->elementor()->get_editor_fields( $post_id, $locale ) : array();
				$statuses         = $this->plugin->content()->get_post_status_map( $post_id );

				$post_fields = array(
					array(
						'key'        => 'post_title',
						'label'      => 'Judul Halaman / Konten',
						'multiline'  => false,
						'source'     => (string) $post->post_title,
						'translated' => (string) ( $rows['post_title']['translated_text'] ?? '' ),
						'is_manual'  => 1 === (int) ( $rows['post_title']['is_manual'] ?? 0 ),
					),
					array(
						'key'        => 'slug',
						'label'      => 'URL Slug (UTF-8)',
						'multiline'  => false,
						'source'     => rawurldecode( (string) $post->post_name ),
						'translated' => Settings::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) ),
						'is_manual'  => 1 === (int) ( $rows['slug']['is_manual'] ?? 0 ),
					),
					array(
						'key'        => 'post_excerpt',
						'label'      => 'Ringkasan (Excerpt)',
						'multiline'  => true,
						'source'     => (string) $post->post_excerpt,
						'translated' => (string) ( $rows['post_excerpt']['translated_text'] ?? '' ),
						'is_manual'  => 1 === (int) ( $rows['post_excerpt']['is_manual'] ?? 0 ),
					),
				);
				if ( ! $is_elementor || empty( $elementor_fields ) ) {
					$post_fields[] = array(
						'key'        => 'post_content',
						'label'      => 'Konten Utama',
						'multiline'  => true,
						'source'     => (string) $post->post_content,
						'translated' => (string) ( $rows['post_content']['translated_text'] ?? '' ),
						'is_manual'  => 1 === (int) ( $rows['post_content']['is_manual'] ?? 0 ),
					);
				}

				$seo_rows  = $this->plugin->translations()->get_for_object( 'seo', $post_id, $locale );
				$src_title = (string) ( get_post_meta( $post_id, '_yoast_wpseo_title', true )
					?: get_post_meta( $post_id, 'rank_math_title', true )
					?: get_post_meta( $post_id, '_aioseo_title', true )
					?: $post->post_title );
				$src_desc  = (string) ( get_post_meta( $post_id, '_yoast_wpseo_metadesc', true )
					?: get_post_meta( $post_id, 'rank_math_description', true )
					?: get_post_meta( $post_id, '_aioseo_description', true )
					?: ( '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 24, '' ) ) );
				$src_kw    = (string) ( get_post_meta( $post_id, '_yoast_wpseo_focuskw', true )
					?: get_post_meta( $post_id, 'rank_math_focus_keyword', true )
					?: '' );

				$seo_fields = array(
					array(
						'key'        => 'seo_title',
						'label'      => 'SEO Title',
						'multiline'  => false,
						'source'     => $src_title,
						'translated' => (string) ( $seo_rows['_mlbs_seo_title']['translated_text'] ?? $seo_rows['_yoast_wpseo_title']['translated_text'] ?? $seo_rows['rank_math_title']['translated_text'] ?? $seo_rows['_aioseo_title']['translated_text'] ?? '' ),
						'is_manual'  => 1 === (int) ( $seo_rows['_mlbs_seo_title']['is_manual'] ?? 0 ),
					),
					array(
						'key'        => 'meta_description',
						'label'      => 'Meta Description',
						'multiline'  => true,
						'source'     => $src_desc,
						'translated' => (string) ( $seo_rows['_mlbs_meta_desc']['translated_text'] ?? $seo_rows['_yoast_wpseo_metadesc']['translated_text'] ?? $seo_rows['rank_math_description']['translated_text'] ?? $seo_rows['_aioseo_description']['translated_text'] ?? '' ),
						'is_manual'  => 1 === (int) ( $seo_rows['_mlbs_meta_desc']['is_manual'] ?? 0 ),
					),
					array(
						'key'        => 'focus_keyword',
						'label'      => 'Focus Keyword',
						'multiline'  => false,
						'source'     => $src_kw,
						'translated' => (string) ( $seo_rows['_mlbs_focus_kw']['translated_text'] ?? $seo_rows['_yoast_wpseo_focuskw']['translated_text'] ?? $seo_rows['rank_math_focus_keyword']['translated_text'] ?? '' ),
						'is_manual'  => 1 === (int) ( $seo_rows['_mlbs_focus_kw']['is_manual'] ?? 0 ),
					),
				);
			}
		}

		// Site identity (header brand & tagline).
		$site_rows   = $this->plugin->translations()->get_for_object( 'site', 0, $locale );
		$site_fields = array(
			array(
				'key'        => 'blogname',
				'label'      => 'Judul Situs (Site Title)',
				'multiline'  => false,
				'source'     => (string) get_option( 'blogname', '' ),
				'translated' => (string) ( $site_rows['blogname']['translated_text'] ?? '' ),
				'is_manual'  => 1 === (int) ( $site_rows['blogname']['is_manual'] ?? 0 ),
			),
			array(
				'key'        => 'blogdescription',
				'label'      => 'Slogan Situs (Tagline)',
				'multiline'  => false,
				'source'     => (string) get_option( 'blogdescription', '' ),
				'translated' => (string) ( $site_rows['blogdescription']['translated_text'] ?? '' ),
				'is_manual'  => 1 === (int) ( $site_rows['blogdescription']['is_manual'] ?? 0 ),
			),
		);

		$visual_bundle = $this->plugin->translations()->get_visual_strings( $locale, $page_key );

		// Build deterministic reverse lookup map (`rendered translated text => true default-language source + native target`)
		// so clicking ANY translated element on a secondary-language preview ALWAYS displays the default-language source text
		// and pre-fills the current translation in the editor!
		$reverse_map = array();
		$add_rev     = static function ( string $translated_val, array $entry ) use ( &$reverse_map ): void {
			$tr_plain = trim( wp_strip_all_tags( $translated_val ) );
			if ( '' === $tr_plain || '' === trim( (string) ( $entry['source'] ?? '' ) ) ) {
				return;
			}
			$reverse_map[ $tr_plain ] = $entry;
			$norm                     = preg_replace( '/\s+/u', ' ', $tr_plain ) ?? $tr_plain;
			if ( $norm !== $tr_plain && ! isset( $reverse_map[ $norm ] ) ) {
				$reverse_map[ $norm ] = $entry;
			}
		};

		// 1. Stored DB translations for this locale (full editors see sitewide cache; single-post authors see only their own post).
		global $wpdb;
		$t_table = \MultiBasa\Database\Schema::translations_table();
		if ( $is_full_editor ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$db_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT object_type, object_id, field_key, source_text, translated_text, is_manual FROM %i WHERE target_locale = %s AND status = 'published' AND object_type IN ('post','term','comment','user','archive','site','widget','seo') ORDER BY is_manual DESC, id DESC LIMIT 1500",
					$t_table,
					$locale
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$db_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT object_type, object_id, field_key, source_text, translated_text, is_manual FROM %i WHERE target_locale = %s AND status = 'published' AND object_type IN ('post','seo') AND object_id = %d ORDER BY is_manual DESC, id DESC LIMIT 500",
					$t_table,
					$locale,
					$post_id
				),
				ARRAY_A
			);
		}
		if ( is_array( $db_rows ) ) {
			foreach ( $db_rows as $r ) {
				$otype = (string) ( $r['object_type'] ?? '' );
				$oid   = (int) ( $r['object_id'] ?? 0 );
				$fk    = (string) ( $r['field_key'] ?? '' );
				if ( 'slug' === $fk ) {
					continue;
				}
				$src_plain = trim( wp_strip_all_tags( (string) ( $r['source_text'] ?? '' ) ) );
				$tr_plain  = trim( wp_strip_all_tags( (string) ( $r['translated_text'] ?? '' ) ) );
				if ( '' === $src_plain || '' === $tr_plain || mb_strlen( $tr_plain, 'UTF-8' ) > 500 ) {
					continue;
				}
				$kind = match ( $otype ) {
					'post'  => 'post_field',
					'site'  => 'site',
					'seo'   => 'seo',
					default => $otype,
				};
				$add_rev(
					$tr_plain,
					array(
						'source'     => $src_plain,
						'translated' => $tr_plain,
						'kind'       => $kind,
						'object_id'  => $oid,
						'field_key'  => $fk,
						'is_manual'  => 1 === (int) ( $r['is_manual'] ?? 0 ),
						'is_global'  => false,
					)
				);
			}
		}

		// 2. Current page Elementor blocks (`strings_map`).
		foreach ( $elementor_fields as $ef ) {
			$tr_el  = (string) ( $ef['translated'] ?? '' );
			$src_el = (string) ( $ef['source'] ?? '' );
			if ( '' !== trim( $tr_el ) && '' !== trim( $src_el ) ) {
				$add_rev(
					$tr_el,
					array(
						'source'     => trim( wp_strip_all_tags( $src_el ) ),
						'translated' => $tr_el,
						'kind'       => 'elementor',
						'object_id'  => $post_id,
						'field_key'  => (string) ( $ef['path'] ?? '' ),
						'is_manual'  => false,
						'is_global'  => false,
					)
				);
			}
		}

		// 3. Per-page (and opt-in global) visual_string rows for this exact page (highest priority!).
		foreach ( $visual_bundle['rows'] as $vr ) {
			$add_rev(
				(string) $vr['translated_text'],
				array(
					'source'     => (string) $vr['source_text'],
					'translated' => (string) $vr['translated_text'],
					'kind'       => 'visual_string',
					'object_id'  => 0,
					'field_key'  => (string) $vr['field_key'],
					'is_manual'  => ! empty( $vr['is_manual'] ),
					'is_global'  => ! empty( $vr['is_global'] ),
				)
			);
		}

		return rest_ensure_response(
			array(
				'ok'               => true,
				'locale'           => $locale,
				'default_locale'   => (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' ),
				'page_key'         => $page_key,
				'post_id'          => $post_id,
				'term_id'          => $term_id,
				'post_fields'      => $post_fields,
				'elementor_fields' => $elementor_fields,
				'seo_fields'       => $seo_fields,
				'site_fields'      => $site_fields,
				'visual_map'       => $visual_bundle['map'],
				'visual_rows'      => $visual_bundle['rows'],
				'reverse_map'      => $reverse_map,
				'statuses'         => $statuses,
			)
		);
	}

	/**
	 * Save manual translation from the Live Visual Page Translator (`is_manual = 1`).
	 * Supports structured fields (`post_field`, `elementor`, `seo`, `site`) AND strict per-page `visual_string`.
	 */
	public function save_live_editor_item( \WP_REST_Request $request ): \WP_REST_Response {
		$body          = $request->get_json_params();
		$kind          = sanitize_key( (string) ( $body['kind'] ?? 'visual_string' ) );
		$locale        = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$post_id       = absint( $body['post_id'] ?? 0 );
		$object_id     = absint( $body['object_id'] ?? $post_id );
		$page_key      = sanitize_key( (string) ( $body['page_key'] ?? '' ) );
		$field_key     = sanitize_text_field( (string) ( $body['field_key'] ?? '' ) );
		$source_text   = (string) ( $body['source_text'] ?? '' );
		$translated    = (string) ( $body['translated_text'] ?? '' );
		$is_global     = ! empty( $body['is_global'] );
		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Bahasa target wajib diisi.' ), 400 );
		}

		// Strict authorization guard against horizontal/vertical privilege escalation.
		if ( ! Roles::can_translate() && ! current_user_can( 'edit_others_posts' ) ) {
			if ( 'site' === $kind || $is_global ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Hanya Administrator atau Penerjemah yang dapat mengubah elemen global.' ), 403 );
			}
			if ( in_array( $kind, array( 'term', 'comment', 'user', 'archive', 'widget' ), true ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit elemen ini.' ), 403 );
			}
			$target_post_id = in_array( $kind, array( 'post_field', 'elementor', 'seo' ), true ) && $object_id > 0 ? $object_id : $post_id;
			if ( $target_post_id <= 0 || ! current_user_can( 'edit_post', $target_post_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit konten ini.' ), 403 );
			}
			if ( 'visual_string' === $kind ) {
				$post_link = get_permalink( $target_post_id );
				$rel       = is_string( $post_link ) && '' !== $post_link ? $this->plugin->router()->get_canonical_relative_path( $post_link ) : '/';
				$page_key  = \MultiBasa\Database\TranslationRepo::build_page_key( $rel, $target_post_id, 0 );
			}
		}

		if ( 'post_field' === $kind && $object_id > 0 && '' !== $field_key ) {
			$post = get_post( $object_id );
			if ( ! ( $post instanceof \WP_Post ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Konten tidak ditemukan.' ), 404 );
			}
			$clean = match ( $field_key ) {
				'slug'         => Settings::sanitize_unicode_slug( $translated ),
				'post_title'   => sanitize_text_field( $translated ),
				default        => wp_kses_post( $translated ),
			};
			$src = match ( $field_key ) {
				'slug'         => (string) $post->post_name,
				'post_title'   => (string) $post->post_title,
				'post_excerpt' => (string) $post->post_excerpt,
				'post_content' => (string) $post->post_content,
				default        => $source_text,
			};
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $object_id,
					'field_key'       => $field_key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src ) ? $src : $clean,
					'translated_text' => $clean,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
			return rest_ensure_response( array( 'ok' => true, 'translated_text' => $clean ) );
		}

		if ( in_array( $kind, array( 'term', 'comment', 'user', 'archive', 'widget' ), true ) && '' !== $field_key ) {
			$clean = in_array( $field_key, array( 'name', 'title' ), true )
				? sanitize_text_field( $translated )
				: wp_kses_post( $translated );
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => $kind,
					'object_id'       => in_array( $kind, array( 'archive', 'widget' ), true ) ? 0 : $object_id,
					'field_key'       => $field_key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $source_text ) ? $source_text : $clean,
					'translated_text' => $clean,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
			return rest_ensure_response( array( 'ok' => true, 'translated_text' => $clean ) );
		}

		if ( 'elementor' === $kind && $post_id > 0 && '' !== $field_key ) {
			$clean = wp_kses_post( $translated );
			$this->plugin->elementor()->save_manual_fields( $post_id, $locale, array( $field_key => $clean ) );
			return rest_ensure_response( array( 'ok' => true, 'translated_text' => $clean ) );
		}

		if ( 'seo' === $kind && $post_id > 0 && '' !== $field_key ) {
			$clean = 'meta_description' === $field_key ? sanitize_textarea_field( $translated ) : sanitize_text_field( $translated );
			$keys  = match ( $field_key ) {
				'seo_title'        => array( '_mlbs_seo_title', '_yoast_wpseo_title', 'rank_math_title', '_aioseo_title' ),
				'meta_description' => array( '_mlbs_meta_desc', '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description' ),
				'focus_keyword'    => array( '_mlbs_focus_kw', '_yoast_wpseo_focuskw', 'rank_math_focus_keyword' ),
				default            => array( $field_key ),
			};
			foreach ( $keys as $fk ) {
				$this->plugin->translations()->upsert(
					array(
						'object_type'     => 'seo',
						'object_id'       => $post_id,
						'field_key'       => $fk,
						'source_locale'   => $source_locale,
						'target_locale'   => $locale,
						'source_text'     => '' !== trim( $source_text ) ? $source_text : $clean,
						'translated_text' => $clean,
						'status'          => 'published',
						'is_manual'       => 1,
						'provider'        => 'manual',
					),
					true
				);
			}
			return rest_ensure_response( array( 'ok' => true, 'translated_text' => $clean ) );
		}

		if ( 'site' === $kind && in_array( $field_key, array( 'blogname', 'blogdescription' ), true ) ) {
			$clean = sanitize_text_field( $translated );
			$src   = (string) get_option( $field_key, $source_text );
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'site',
					'object_id'       => 0,
					'field_key'       => $field_key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src ) ? $src : $clean,
					'translated_text' => $clean,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
			return rest_ensure_response( array( 'ok' => true, 'translated_text' => $clean ) );
		}

		// Default: strict per-page `visual_string` (global only when explicitly checked by admin).
		$is_image  = ! empty( $body['is_image'] );
		$is_url    = ! empty( $body['is_url'] );
		$is_html   = ! empty( $body['is_html'] );
		if ( $is_image || $is_url ) {
			$clean_src = esc_url_raw( trim( $source_text ) );
			$clean_tr  = esc_url_raw( trim( $translated ) );
		} elseif ( $is_html ) {
			$clean_src = trim( wp_kses_post( $source_text ) );
			$clean_tr  = trim( wp_kses_post( $translated ) );
		} else {
			$clean_src = trim( wp_strip_all_tags( $source_text ) );
			$clean_tr  = sanitize_textarea_field( $translated );
		}
		if ( '' === $clean_src ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Teks atau URL sumber tidak boleh kosong.' ), 400 );
		}
		if ( '' === $page_key ) {
			$page_key = \MultiBasa\Database\TranslationRepo::build_page_key( '/', $post_id, 0 );
		}

		$this->plugin->translations()->upsert_visual_string(
			$clean_src,
			$clean_tr,
			$locale,
			$source_locale,
			$page_key,
			$is_global,
			true,
			'manual',
			true
		);

		return rest_ensure_response(
			array(
				'ok'              => true,
				'translated_text' => $clean_tr,
				'page_key'        => $page_key,
				'is_global'       => $is_global,
			)
		);
	}

	/**
	 * Permission callback for uploading images inside Live Translate.
	 */
	public function can_upload_live_editor_media(): bool {
		return $this->can_use_live_editor() && current_user_can( 'upload_files' );
	}

	/**
	 * List WordPress Media Library images for the Live Translate Image Picker modal.
	 */
	public function list_live_editor_media( \WP_REST_Request $request ): \WP_REST_Response {
		$search = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );
		$page   = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );

		$query = new \WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'image',
				'posts_per_page' => 24,
				'paged'          => $page,
				's'              => $search,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$items = array();
		foreach ( $query->posts as $att ) {
			if ( ! ( $att instanceof \WP_Post ) ) {
				continue;
			}
			$full_url  = (string) wp_get_attachment_url( (int) $att->ID );
			$thumb_arr = wp_get_attachment_image_src( (int) $att->ID, 'medium' );
			$thumb_url = is_array( $thumb_arr ) && ! empty( $thumb_arr[0] ) ? (string) $thumb_arr[0] : $full_url;
			if ( '' === $full_url ) {
				continue;
			}
			$items[] = array(
				'id'    => (int) $att->ID,
				'title' => '' !== trim( (string) $att->post_title ) ? (string) $att->post_title : basename( $full_url ),
				'url'   => esc_url_raw( $full_url ),
				'thumb' => esc_url_raw( $thumb_url ),
			);
		}

		return rest_ensure_response(
			array(
				'ok'          => true,
				'items'       => $items,
				'total_pages' => max( 1, (int) $query->max_num_pages ),
			)
		);
	}

	/**
	 * Handle direct image upload from Live Translate into WordPress Media Library.
	 */
	public function upload_live_editor_media( \WP_REST_Request $request ): \WP_REST_Response {
		$files = $request->get_file_params();
		if ( empty( $files['file'] ) || ! is_array( $files['file'] ) || empty( $files['file']['name'] ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'File gambar wajib dipilih.' ), 400 );
		}

		$check = wp_check_filetype_and_ext( (string) ( $files['file']['tmp_name'] ?? '' ), (string) $files['file']['name'] );
		$mime  = (string) ( $check['type'] ?? '' );
		if ( '' === $mime || ! str_starts_with( $mime, 'image/' ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Hanya file gambar (JPG, PNG, WebP, GIF, SVG) yang diperbolehkan.' ), 400 );
		}

		if ( ! function_exists( 'media_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}

		$att_id = media_handle_upload( 'file', 0 );
		if ( is_wp_error( $att_id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => $att_id->get_error_message() ), 400 );
		}

		$url = (string) wp_get_attachment_url( (int) $att_id );
		return rest_ensure_response(
			array(
				'ok'   => true,
				'item' => array(
					'id'    => (int) $att_id,
					'title' => (string) get_the_title( (int) $att_id ),
					'url'   => esc_url_raw( $url ),
					'thumb' => esc_url_raw( $url ),
				),
			)
		);
	}

	/**
	 * Instant 1-click AI translation for a single string/field inside the Live Visual Page Translator.
	 */
	public function translate_live_editor_string( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = $request->get_json_params();
		$text    = (string) ( $body['text'] ?? '' );
		$locale  = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$is_slug = ! empty( $body['is_slug'] );
		$is_html = ! empty( $body['is_html'] );

		if ( '' === trim( $text ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Teks dan bahasa target wajib diisi.' ), 400 );
		}

		try {
			if ( $is_html ) {
				$res = $this->plugin->translator()->translate_html_fragment( $text, $locale );
				$out = (string) ( $res['text'] ?? '' );
			} else {
				$res = $this->plugin->translator()->translate_plain_batch( array( 'item' => $text ), $locale );
				$out = (string) ( $res['translations']['item'] ?? '' );
			}
			if ( $is_slug ) {
				$out = Settings::sanitize_unicode_slug( $out );
			}
			return rest_ensure_response(
				array(
					'ok'              => '' !== trim( $out ),
					'translated_text' => $out,
					'provider'        => (string) ( $res['provider'] ?? 'ai' ),
				)
			);
		} catch ( ProviderException $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => $e->getMessage(),
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		}
	}

	/**
	 * Lock a term/phrase from Live Translate so Auto AI never translates it (saved to Glossary + current page).
	 */
	public function lock_live_editor_term( \WP_REST_Request $request ): \WP_REST_Response {
		$body          = $request->get_json_params();
		$source_text   = trim( wp_strip_all_tags( (string) ( $body['source_text'] ?? '' ) ) );
		$locale        = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$post_id       = absint( $body['post_id'] ?? 0 );
		$page_key      = sanitize_key( (string) ( $body['page_key'] ?? '' ) );
		$is_global     = ! empty( $body['is_global'] );
		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( '' === $source_text ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Teks sumber tidak boleh kosong.' ), 400 );
		}
		if ( ! Roles::can_translate() ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Hanya Administrator atau Penerjemah yang dapat mengunci istilah ke Glosarium.' ), 403 );
		}

		$glossary_id = $this->plugin->glossary()->upsert(
			array(
				'source_term'    => $source_text,
				'target_term'    => $source_text,
				'target_locale'  => '*',
				'lock_term'      => 1,
				'case_sensitive' => 0,
				'notes'          => 'Locked via MultiBasa Live',
			)
		);

		if ( '' !== $locale ) {
			if ( '' === $page_key ) {
				$page_key = \MultiBasa\Database\TranslationRepo::build_page_key( '/', $post_id, 0 );
			}
			$this->plugin->translations()->upsert_visual_string(
				$source_text,
				$source_text,
				$locale,
				$source_locale,
				$page_key,
				$is_global,
				true,
				'manual',
				true
			);
		}

		return rest_ensure_response(
			array(
				'ok'              => true,
				'glossary_id'     => $glossary_id,
				'translated_text' => $source_text,
			)
		);
	}

	/**
	 * Run Auto Translate Builder for the active rendered page:
	 * Translates structured content (Post/Page/Product/Elementor), Slug + SEO Meta, Comments,
	 * Site Identity, AND all detected per-page DOM strings (Header, Meta, Alt, Placeholder, Sidebar, Footer).
	 */
	public function auto_translate_live_page( \WP_REST_Request $request ): \WP_REST_Response {
		$body             = $request->get_json_params();
		$post_id          = absint( $body['post_id'] ?? 0 );
		$term_id          = absint( $body['term_id'] ?? 0 );
		$page_key         = sanitize_key( (string) ( $body['page_key'] ?? '' ) );
		$target_locale    = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$include_content  = ! array_key_exists( 'include_content', is_array( $body ) ? $body : array() ) || ! empty( $body['include_content'] );
		$include_seo      = ! array_key_exists( 'include_seo', is_array( $body ) ? $body : array() ) || ! empty( $body['include_seo'] );
		$include_comments = ! empty( $body['include_comments'] );
		$include_visual   = ! array_key_exists( 'include_visual', is_array( $body ) ? $body : array() ) || ! empty( $body['include_visual'] );
		$include_site     = ! empty( $body['include_site'] );
		$overwrite_manual      = ! empty( $body['overwrite_manual'] );
		$global_shared_ui      = ! empty( $body['global_shared_ui'] ) && Roles::can_translate();
		$shared_visual_strings = is_array( $body['shared_visual_strings'] ?? null ) ? $body['shared_visual_strings'] : array();
		$shared_lookup         = array();
		foreach ( $shared_visual_strings as $svs ) {
			$c_svs = trim( wp_strip_all_tags( (string) $svs ) );
			if ( '' !== $c_svs ) {
				$shared_lookup[ $c_svs ] = true;
			}
		}
		$visual_strings   = is_array( $body['visual_strings'] ?? null ) ? $body['visual_strings'] : array();
		$source_locale    = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( '' === $target_locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Bahasa target wajib diisi.' ), 400 );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			$include_site = false;
			if ( $post_id > 0 && ! current_user_can( 'edit_post', $post_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin menerjemahkan konten ini.' ), 403 );
			}
			if ( $post_id <= 0 && ! current_user_can( 'edit_others_posts' ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin menerjemahkan halaman arsip ini.' ), 403 );
			}
		}
		if ( '' === $page_key ) {
			$page_key = \MultiBasa\Database\TranslationRepo::build_page_key( '/', $post_id, 0 );
		}

		$summary = array(
			'content_translated' => false,
			'seo_translated'     => false,
			'site_translated'    => false,
			'comments_count'     => 0,
			'visual_count'       => 0,
			'visual_map'         => array(),
		);

		try {
			if ( $include_site ) {
				$this->plugin->content()->translate_site_identity( $target_locale, $overwrite_manual );
				$summary['site_translated'] = true;
			}

			if ( $post_id > 0 ) {
				$post = get_post( $post_id );
				if ( $post instanceof \WP_Post ) {
					if ( $include_content ) {
						if ( 'product' === $post->post_type && class_exists( 'WooCommerce' ) ) {
							$this->plugin->woocommerce()->translate_product( $post_id, $target_locale, $overwrite_manual );
						} else {
							$this->plugin->content()->translate_post( $post_id, $target_locale, $overwrite_manual );
						}
						$summary['content_translated'] = true;
					}

					if ( $include_seo ) {
						$this->plugin->seo()->translate_post_slug( $post_id, $target_locale, $overwrite_manual );
						$this->plugin->seo()->translate_post_seo_full( $post_id, $target_locale, $overwrite_manual );
						$summary['seo_translated'] = true;
					}

					if ( $include_comments ) {
						$comments = get_comments(
							array(
								'post_id' => $post_id,
								'status'  => 'approve',
								'fields'  => 'ids',
								'number'  => 100,
							)
						);
						if ( is_array( $comments ) ) {
							foreach ( $comments as $cid ) {
								$this->plugin->content()->translate_comment( (int) $cid, $target_locale, $overwrite_manual );
								++$summary['comments_count'];
							}
						}
					}
				}
			} elseif ( $term_id > 0 && $include_content ) {
				$this->plugin->content()->translate_term( $term_id, $target_locale, $overwrite_manual );
				$summary['content_translated'] = true;
			}

			// Batch-translate all detected per-page DOM strings (Header, Meta, Alt, Placeholder, Sidebar, Footer) strictly scoped to $page_key!
			if ( $include_visual && ! empty( $visual_strings ) ) {
				$existing = $this->plugin->translations()->get_visual_strings( $target_locale, $page_key );
				$exist_map = $existing['map'];
				$to_translate = array();
				$idx = 0;

				foreach ( $visual_strings as $raw_str ) {
					$clean = trim( wp_strip_all_tags( (string) $raw_str ) );
					if ( '' === $clean || mb_strlen( $clean, 'UTF-8' ) > 4000 ) {
						continue;
					}
					if ( ! $overwrite_manual && isset( $exist_map[ $clean ] ) && '' !== trim( (string) $exist_map[ $clean ] ) ) {
						continue;
					}
					$k = 'v_' . $idx++;
					$to_translate[ $k ] = $clean;
					if ( count( $to_translate ) >= 400 ) {
						break;
					}
				}

				if ( ! empty( $to_translate ) ) {
					// Chunk into safe batches of 20 strings so token limits & response times stay fast.
					$chunks = array_chunk( $to_translate, 20, true );
					foreach ( $chunks as $chunk ) {
						$batch    = $this->plugin->translator()->translate_plain_batch( $chunk, $target_locale );
						$provider = (string) ( $batch['provider'] ?? 'ai' );
						foreach ( $chunk as $k => $src_text ) {
							$tr_text = trim( (string) ( $batch['translations'][ $k ] ?? '' ) );
							if ( '' === $tr_text ) {
								continue;
							}
							$is_shared_global = $global_shared_ui && isset( $shared_lookup[ $src_text ] );
							$this->plugin->translations()->upsert_visual_string(
								$src_text,
								$tr_text,
								$target_locale,
								$source_locale,
								$page_key,
								$is_shared_global,
								false,
								$provider,
								$overwrite_manual
							);
							++$summary['visual_count'];
						}
					}
				}

				$fresh                 = $this->plugin->translations()->get_visual_strings( $target_locale, $page_key );
				$summary['visual_map'] = $fresh['map'];
			}

			return rest_ensure_response(
				array(
					'ok'      => true,
					'locale'  => $target_locale,
					'summary' => $summary,
				)
			);
		} catch ( ProviderException $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => $e->getMessage(),
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		}
	}
}
