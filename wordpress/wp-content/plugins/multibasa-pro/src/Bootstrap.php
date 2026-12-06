<?php
/**
 * Companion Pro Add-on Bootstrap for MultiBasa.
 *
 * Hooks cleanly into MultiBasa (Free) via standard WordPress actions/filters to provide
 * 4 separate Pro-only modules:
 * - SEO Meta (Yoast/Rank Math/AIOSEO), Translated UTF-8 URL Slugs & Multilingual XML Sitemaps
 * - Async Bulk Queue & Auto-Translate on Publish / Update
 * - Privacy-First Local & Realtime Translation Analytics
 * - Agency White-Label & Customer Portal License Manager
 *
 * @package MultiBasa\Pro
 */

declare(strict_types=1);

namespace MultiBasa\Pro;

use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;
use MultiBasa\Pro\Admin\ProRestController;
use MultiBasa\Pro\Database\AnalyticsRepo;
use MultiBasa\Pro\Database\JobRepo;
use MultiBasa\Pro\Database\ProSchema;
use MultiBasa\Pro\Engine\AutoTranslateHooks;
use MultiBasa\Pro\Engine\QueueWorker;
use MultiBasa\Pro\Frontend\AnalyticsTracker;
use MultiBasa\Pro\Frontend\MultilingualSitemapProvider;
use MultiBasa\Pro\Frontend\SlugRouter;
use MultiBasa\Pro\Integrations\SeoTranslator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Bootstrap {

	private static ?self $instance = null;
	private Plugin $plugin;
	private bool $booted = false;

	private LicenseClient $license;
	private SelfHostedUpdater $updater;
	private JobRepo $jobs;
	private AnalyticsRepo $analytics;
	private QueueWorker $queue;
	private AutoTranslateHooks $auto_hooks;
	private AnalyticsTracker $analytics_tracker;
	private SlugRouter $slug_router;
	private SeoTranslator $seo;
	private ProRestController $rest;

	private function __construct( Plugin $plugin ) {
		$this->plugin            = $plugin;
		$this->license           = new LicenseClient( $plugin->crypto() );
		$this->updater           = new SelfHostedUpdater(
			$this->license,
			defined( 'MLBS_PRO_BASENAME' ) ? (string) MLBS_PRO_BASENAME : 'multibasa-pro/multibasa-pro.php'
		);
		$this->jobs              = new JobRepo();
		$this->analytics         = new AnalyticsRepo();
		$this->queue             = new QueueWorker( $this->jobs );
		$this->auto_hooks        = new AutoTranslateHooks( $plugin->settings(), $plugin->content() );
		$this->analytics_tracker = new AnalyticsTracker( $plugin->settings(), $plugin->router(), $this->analytics );
		$this->slug_router       = new SlugRouter( $plugin->settings(), $plugin->translations(), $plugin->router() );
		$this->seo               = new SeoTranslator( $plugin->settings(), $plugin->translations(), $plugin->translator(), $plugin->router(), $this->slug_router );
		$this->rest              = new ProRestController( $plugin, $this );
	}

	public static function instance( Plugin $plugin ): self {
		if ( null === self::$instance ) {
			self::$instance = new self( $plugin );
		}
		return self::$instance;
	}

	/**
	 * Boot Pro companion modules, DB tables, REST routes, and admin UI tabs.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		ProSchema::maybe_upgrade();

		if ( ! wp_next_scheduled( 'mlbs_daily_license_check' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'mlbs_daily_license_check' );
		}
		add_action(
			'mlbs_daily_license_check',
			function (): void {
				$this->license->validate( false );
			}
		);

		// Register Pro settings & catalog import filters cleanly via Free's extension points.
		add_filter( 'multibasa_settings_defaults', array( $this, 'filter_settings_defaults' ) );
		add_filter( 'multibasa_settings_all', array( $this, 'filter_settings_all' ), 10, 3 );
		add_filter( 'multibasa_sanitize_settings', array( $this, 'filter_sanitize_settings' ), 10, 2 );
		add_filter( 'multibasa_translator_safe_settings', array( $this, 'filter_translator_safe_settings' ), 10, 2 );
		add_filter( 'multibasa_import_settings_guard', array( $this, 'filter_import_settings_guard' ), 10, 2 );
		add_filter( 'multibasa_import_allowed_object_types', array( $this, 'filter_import_allowed_object_types' ) );
		add_filter( 'multibasa_import_translated_text', array( $this, 'filter_import_translated_text' ), 10, 5 );
		add_filter( 'multibasa_excluded_query_vars', array( $this, 'filter_excluded_query_vars' ) );

		// Admin Shell & UI hooks (all WordPress Core or neutral extension points).
		add_filter( 'all_plugins', array( $this, 'filter_all_plugins' ), 20 );
		add_action( 'admin_menu', array( $this, 'apply_white_label_admin_menu' ), 999 );
		add_filter( 'multibasa_admin_submenus', array( $this, 'filter_admin_submenus' ), 10, 2 );
		add_filter( 'multibasa_admin_tab_slugs', array( $this, 'filter_admin_tab_slugs' ) );
		add_filter( 'multibasa_translator_tabs', array( $this, 'filter_translator_tabs' ) );
		add_filter( 'multibasa_enqueue_addon_assets', array( $this, 'enqueue_admin_assets' ), 10, 2 );
		add_filter( 'multibasa_admin_config', array( $this, 'filter_admin_config' ) );
		add_filter( 'multibasa_admin_stats', array( $this, 'filter_admin_stats' ) );
		add_filter( 'multibasa_post_list_config', array( $this, 'filter_post_list_config' ), 10, 2 );
		add_action( 'multibasa_enqueue_post_list_assets', array( $this, 'enqueue_post_list_addon_assets' ), 10, 2 );
		add_action( 'multibasa_register_rest_routes', array( $this->rest, 'register_routes' ), 10, 3 );

		// Boot all 4 Pro-only modules cleanly (including translated slug resolution).
		$this->slug_router->register_hooks();
		$this->queue->set_item_validator( array( $this, 'validate_queued_item_access' ) );
		$this->queue->register_hooks();
		$this->auto_hooks->register_queue_handlers( $this->queue );
		$this->auto_hooks->register_auto_translate_hooks( $this->queue );
		$this->seo->register_hooks();
		$this->seo->register_queue_handlers( $this->queue );
		$this->analytics_tracker->register_hooks();

		// Register async queue handlers for WooCommerce & Gettext services.
		$this->queue->register_handler(
			'woocommerce',
			function ( mixed $item, string $target_locale, array $options ): bool {
				return $this->plugin->woocommerce()->translate_product(
					(int) $item,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);
		$this->queue->register_handler(
			'gettext',
			function ( mixed $item, string $target_locale ): bool {
				if ( ! is_array( $item ) || empty( $item['domain'] ) || empty( $item['indices'] ) ) {
					return false;
				}
				$res = $this->plugin->gettext_ai()->translate_indices(
					(string) $item['domain'],
					$target_locale,
					(array) $item['indices']
				);
				return ! empty( $res['ok'] );
			}
		);
		add_filter( 'rest_pre_dispatch', array( $this, 'intercept_gettext_ai_batch_rest' ), 10, 3 );

		// Register Multilingual XML Sitemap provider.
		add_action( 'init', array( $this, 'register_multilingual_sitemap' ), 25 );

		// Hook SEO Meta enrichers, Live Editor Pro assets/fields, and Slug migrations (priority 10 after Free's priority 5).
		add_action( 'multibasa_translate_post_extra', array( $this, 'on_translate_post_extra' ), 10, 5 );
		add_filter( 'multibasa_post_editor_extra_fields', array( $this, 'filter_post_editor_extra_fields' ), 10, 3 );
		add_action( 'multibasa_save_manual_post_extra', array( $this, 'on_save_manual_post_extra' ), 10, 4 );
		add_filter( 'multibasa_live_editor_config', array( $this, 'filter_live_editor_config' ), 10, 2 );
		add_filter( 'multibasa_live_editor_enqueue_assets', array( $this, 'filter_live_editor_enqueue_assets' ), 10, 3 );
		add_filter( 'multibasa_live_editor_context_extra', array( $this, 'filter_live_editor_context_extra' ), 10, 3 );
		add_filter( 'multibasa_live_editor_can_save_item', array( $this, 'filter_live_editor_can_save_item' ), 10, 3 );
		add_filter( 'multibasa_live_editor_save_authorize', array( $this, 'filter_live_editor_save_authorize' ), 10, 3 );
		add_filter( 'multibasa_live_editor_save_extra', array( $this, 'filter_live_editor_save_extra' ), 10, 4 );
		add_filter( 'multibasa_live_editor_translated_string', array( $this, 'filter_live_editor_translated_string' ), 10, 3 );
		add_action(
			'multibasa_after_purge_translations',
			function ( array $locales = array(), bool $include_manual = false, bool $include_gettext = false ): void {
				$this->jobs->cancel_active_for_locales( $locales, $include_gettext );
			},
			10,
			3
		);

		// Prune analytics table on MultiBasa daily log prune cron.
		add_action(
			'mlbs_prune_logs',
			function (): void {
				$retention = (int) $this->plugin->settings()->get( 'analytics_retention_days', 90 );
				$this->analytics->prune_older_than( $retention );
			}
		);

		// One-time Unicode slug normalization for Pro sites.
		if ( function_exists( 'get_option' ) && ! get_option( 'mlbs_slug_unicode_v2' ) ) {
			$this->slug_router->normalize_and_backfill_unicode_slugs( ! empty( $this->plugin->settings()->get( 'auto_translate_slugs', true ) ) );
			update_option( 'mlbs_slug_unicode_v2', 1, false );
		}

		do_action( 'mlbs_pro_booted', $this );
	}

	public function license(): LicenseClient {
		return $this->license;
	}

	public function updater(): SelfHostedUpdater {
		return $this->updater;
	}

	public function jobs(): JobRepo {
		return $this->jobs;
	}

	public function queue(): QueueWorker {
		return $this->queue;
	}

	public function analytics(): AnalyticsRepo {
		return $this->analytics;
	}

	public function analytics_tracker(): AnalyticsTracker {
		return $this->analytics_tracker;
	}

	public function seo(): SeoTranslator {
		return $this->seo;
	}

	public function slug_router(): SlugRouter {
		return $this->slug_router;
	}

	/**
	 * Re-validate object existence, publish/privacy status, and owner authorization
	 * immediately before a queued background item executes.
	 *
	 * @param string $job_type   Queued job type.
	 * @param mixed  $item       Item ID or archive/domain slug.
	 * @param int    $created_by User ID that enqueued the job (0 for system/WP-CLI).
	 * @return bool|string True if allowed, or error reason string to skip safely.
	 */
	public function validate_queued_item_access( string $job_type, mixed $item, int $created_by ): bool|string {
		if ( $created_by > 0 ) {
			if ( ! Roles::can_user_translate( $created_by ) ) {
				return 'Pemilik antrean tidak lagi memiliki hak akses terjemahan.';
			}
			if ( in_array( $job_type, array( 'posts', 'woocommerce', 'seo', 'slugs', 'media', 'menus' ), true ) ) {
				return Roles::can_user_translate_post( $created_by, absint( $item ) )
					? true
					: 'Konten tidak ditemukan, dihapus, atau berubah menjadi privat/dilindungi.';
			}
			if ( 'comments' === $job_type ) {
				return Roles::can_user_translate_comment( $created_by, absint( $item ) )
					? true
					: 'Komentar tidak lagi disetujui atau konten induknya tidak dapat diakses.';
			}
			if ( 'terms' === $job_type ) {
				return Roles::can_user_translate_term( $created_by, absint( $item ) )
					? true
					: 'Istilah taksonomi tidak valid atau tidak bersifat publik.';
			}
			if ( 'users' === $job_type ) {
				return Roles::can_user_translate_user( $created_by, absint( $item ) )
					? true
					: 'Profil penulis tidak ditemukan atau tidak memiliki akses.';
			}
			if ( 'archives' === $job_type ) {
				$slug = sanitize_key( (string) $item );
				$pto  = '' !== $slug && function_exists( 'get_post_type_object' ) ? get_post_type_object( $slug ) : null;
				return is_object( $pto ) && function_exists( 'is_post_type_viewable' ) && is_post_type_viewable( $pto )
					? true
					: 'Tipe arsip tidak valid atau tidak lagi bersifat publik.';
			}
			if ( in_array( $job_type, array( 'site', 'gettext' ), true ) ) {
				return Roles::can_user_manage( $created_by )
					? true
					: 'Hanya Administrator yang dapat menjalankan antrean pengaturan situs/gettext.';
			}
			return 'Tipe antrean tidak dikenal.';
		}

		// System/WP-CLI jobs (`created_by === 0`): still reject deleted/trashed/spam/non-viewable targets.
		if ( in_array( $job_type, array( 'posts', 'woocommerce', 'seo', 'slugs', 'media', 'menus' ), true ) ) {
			$post = function_exists( 'get_post' ) ? get_post( absint( $item ) ) : null;
			return ( $post instanceof \WP_Post ) && ! in_array( $post->post_status, array( 'trash', 'auto-draft' ), true )
				? true
				: 'Konten telah dihapus atau masuk ke tempat sampah.';
		}
		if ( 'comments' === $job_type ) {
			$comment = function_exists( 'get_comment' ) ? get_comment( absint( $item ) ) : null;
			return ( $comment instanceof \WP_Comment ) && ! in_array( (string) $comment->comment_approved, array( 'trash', 'spam', 'post-trashed' ), true )
				? true
				: 'Komentar telah dihapus atau ditandai spam.';
		}
		if ( 'terms' === $job_type ) {
			return function_exists( 'get_term' ) && ( get_term( absint( $item ) ) instanceof \WP_Term )
				? true
				: 'Istilah taksonomi sudah dihapus.';
		}
		if ( 'users' === $job_type ) {
			return function_exists( 'get_userdata' ) && ( get_userdata( absint( $item ) ) instanceof \WP_User )
				? true
				: 'Pengguna sudah dihapus.';
		}
		if ( 'archives' === $job_type ) {
			$slug = sanitize_key( (string) $item );
			$pto  = '' !== $slug && function_exists( 'get_post_type_object' ) ? get_post_type_object( $slug ) : null;
			return is_object( $pto ) && function_exists( 'is_post_type_viewable' ) && is_post_type_viewable( $pto )
				? true
				: 'Tipe arsip tidak valid atau tidak bersifat publik.';
		}
		return in_array( $job_type, array( 'site', 'gettext' ), true );
	}

	/**
	 * Upgrade Gettext AI Batch REST requests to async background queue when Pro is active.
	 *
	 * @param mixed            $result  Response to replace the requested version with, or null.
	 * @param \WP_REST_Server  $server  Server instance.
	 * @param \WP_REST_Request $request Request used to generate the response.
	 * @return mixed
	 */
	public function intercept_gettext_ai_batch_rest( mixed $result, \WP_REST_Server $server, \WP_REST_Request $request ): mixed {
		unset( $server );
		if ( null !== $result || 'POST' !== $request->get_method() || '/multibasa/v1/gettext/ai-batch' !== $request->get_route() ) {
			return $result;
		}
		if ( ! Roles::can_manage() ) {
			return $result;
		}
		$body   = $request->get_json_params();
		$domain = preg_replace( '/[^a-zA-Z0-9._-]/', '', (string) ( $body['domain'] ?? '' ) ) ?? '';
		$locale = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		if ( '' === $domain || ! isset( \MultiBasa\Core\Settings::locale_catalog()[ $locale ] ) ) {
			return $result;
		}

		$missing = $this->plugin->gettext_ai()->find_missing_indices( $domain, $locale, true );
		if ( empty( $missing ) ) {
			return rest_ensure_response(
				array(
					'ok'     => false,
					'mode'   => 'async',
					'job_id' => 0,
					'job'    => null,
				)
			);
		}
		$chunks = array_chunk( $missing, 25 );
		$items  = array();
		foreach ( $chunks as $chunk ) {
			$items[] = array(
				'domain'  => $domain,
				'indices' => $chunk,
			);
		}
		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$job_id  = $this->queue->enqueue( 'gettext', $locale, $items, array( 'domain' => $domain ), $user_id );
		$job     = $job_id > 0 ? $this->jobs->find( $job_id ) : null;
		return rest_ensure_response(
			array(
				'ok'      => $job_id > 0,
				'mode'    => 'async',
				'job_id'  => $job_id,
				'job'     => $job,
				'message' => $job_id > 0 ? sprintf( 'Antrean AI string #%d dimulai untuk domain %s.', $job_id, $domain ) : '',
			)
		);
	}

	/**
	 * Exclude Pro analytics beacon query parameter from frontend HTML output filter.
	 *
	 * @param array<int, string> $vars Excluded query vars.
	 * @return array<int, string>
	 */
	public function filter_excluded_query_vars( array $vars ): array {
		$vars[] = 'mlbs_track';
		return array_values( array_unique( $vars ) );
	}

	public function register_multilingual_sitemap(): void {
		if ( ! function_exists( 'wp_register_sitemap_provider' ) || ! class_exists( '\WP_Sitemaps_Provider' ) ) {
			return;
		}
		if ( count( $this->plugin->router()->get_active_language_map() ) < 2 ) {
			return;
		}
		wp_register_sitemap_provider(
			'multibasa',
			new MultilingualSitemapProvider( $this->plugin->settings(), $this->plugin->translations(), $this->plugin->router() )
		);
	}

	/**
	 * @param array<int, string> $types Existing allowed import object types.
	 * @return array<int, string>
	 */
	public function filter_import_allowed_object_types( array $types ): array {
		$types[] = 'seo';
		return array_values( array_unique( $types ) );
	}

	/**
	 * Sanitize Pro slug rows during catalog import without placing slug logic in Free.
	 *
	 * @param mixed                $value Already filtered value or null.
	 * @param string               $tr    Raw translated text.
	 * @param string               $otype Object type.
	 * @param string               $fkey  Field key.
	 * @param array<string, mixed> $entry Raw import row.
	 * @return mixed
	 */
	public function filter_import_translated_text( mixed $value, string $tr, string $otype, string $fkey, array $entry = array() ): mixed {
		if ( null !== $value ) {
			return $value;
		}
		if ( 'slug' === $fkey ) {
			return SlugRouter::sanitize_unicode_slug( $tr );
		}
		return null;
	}

	public function on_translate_post_extra( int $post_id, string $target_locale, bool $overwrite_manual, \WP_Post $post, array $body = array() ): void {
		$all         = $this->plugin->settings()->all();
		$include_seo = ! array_key_exists( 'include_seo', $body ) || ! empty( $body['include_seo'] );

		if ( $include_seo && ! empty( $all['auto_translate_slugs'] ) ) {
			$this->seo->translate_post_slug( $post_id, $target_locale, $overwrite_manual );
		}
		if ( $include_seo && ! empty( $all['enable_seo'] ) ) {
			$this->seo->translate_post_seo_full( $post_id, $target_locale, $overwrite_manual );
		}
	}

	/**
	 * @param array<string, mixed> $merged   Merged settings.
	 * @param array<string, mixed> $saved    Raw saved settings.
	 * @param array<string, mixed> $defaults Defaults.
	 * @return array<string, mixed>
	 */
	public function filter_settings_all( array $merged, array $saved, array $defaults ): array {
		if ( isset( $defaults['white_label'], $saved['white_label'] ) && is_array( $saved['white_label'] ) ) {
			$merged['white_label'] = array_merge( $defaults['white_label'], $saved['white_label'] );
		}
		return $merged;
	}

	/**
	 * @param array<string, mixed> $safe_settings Safe settings for non-admin translators.
	 * @param array<string, mixed> $all           Full settings.
	 * @return array<string, mixed>
	 */
	public function filter_translator_safe_settings( array $safe_settings, array $all ): array {
		$safe_settings['auto_translate_slugs'] = ! empty( $all['auto_translate_slugs'] );
		$safe_settings['enable_seo']           = ! empty( $all['enable_seo'] );
		return $safe_settings;
	}

	/**
	 * Preserve opt-in analytics flags during JSON settings import.
	 *
	 * @param array<string, mixed> $import_data Incoming import payload.
	 * @param array<string, mixed> $current     Current site settings.
	 * @return array<string, mixed>
	 */
	public function filter_import_settings_guard( array $import_data, array $current ): array {
		$import_data['enable_analytics']         = ! empty( $current['enable_analytics'] );
		$import_data['analytics_identify_users'] = ! empty( $current['analytics_identify_users'] );
		$import_data['analytics_respect_dnt']    = ! empty( $current['analytics_respect_dnt'] );
		return $import_data;
	}

	/**
	 * @param array<string, mixed> $payload Editor payload.
	 * @return array<string, mixed>
	 */
	public function filter_post_editor_extra_fields( array $payload, \WP_Post $post, string $locale ): array {
		$pid                             = (int) $post->ID;
		$rows                            = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $pid, $locale ) : array();
		$payload['source']['slug']       = rawurldecode( (string) $post->post_name );
		$payload['translations']['slug'] = SlugRouter::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) );
		$payload['is_manual']['slug']    = 1 === (int) ( $rows['slug']['is_manual'] ?? 0 );

		$seo_rows       = '' !== $locale ? $this->plugin->translations()->get_for_object( 'seo', $pid, $locale ) : array();
		$payload['seo'] = array(
			'title'            => (string) ( $seo_rows['_mlbs_seo_title']['translated_text'] ?? $seo_rows['_yoast_wpseo_title']['translated_text'] ?? $seo_rows['rank_math_title']['translated_text'] ?? '' ),
			'meta_description' => (string) ( $seo_rows['_mlbs_meta_desc']['translated_text'] ?? $seo_rows['_yoast_wpseo_metadesc']['translated_text'] ?? $seo_rows['rank_math_description']['translated_text'] ?? '' ),
		);
		$payload['extra_fields'] = array(
			array(
				'key'   => 'slug',
				'label' => 'URL Slug',
			),
		);
		return $payload;
	}

	/**
	 * @param array<string, mixed> $body Raw POST body.
	 */
	public function on_save_manual_post_extra( int $post_id, string $locale, array $body, string $source_locale ): void {
		$fields = is_array( $body['translations'] ?? null ) ? $body['translations'] : array();
		if ( array_key_exists( 'slug', $fields ) || isset( $body['slug'] ) ) {
			$post       = get_post( $post_id );
			$raw_slug   = (string) ( $fields['slug'] ?? $body['slug'] ?? '' );
			$clean_slug = SlugRouter::sanitize_unicode_slug( $raw_slug );
			if ( $post instanceof \WP_Post && '' !== trim( (string) $post->post_name ) ) {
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
			}
		}
	}

	/**
	 * @param array<string, mixed> $config Post list modal config.
	 * @return array<string, mixed>
	 */
	public function filter_post_list_config( array $config ): array {
		$config['bulkPageUrl'] = esc_url_raw( admin_url( 'admin.php?page=multibasa-bulk' ) );
		return $config;
	}

	public function enqueue_post_list_addon_assets(): void {
		if ( ! defined( 'MLBS_PRO_DIR' ) || ! defined( 'MLBS_PRO_URL' ) ) {
			return;
		}
		$js_path = MLBS_PRO_DIR . 'assets/admin/post-list-addon.js';
		if ( file_exists( $js_path ) ) {
			wp_enqueue_script(
				'mlbs-pro-post-list-addon',
				MLBS_PRO_URL . 'assets/admin/post-list-addon.js',
				array( 'mlbs-post-list-translate' ),
				MLBS_PRO_VERSION . '.' . (string) filemtime( $js_path ),
				true
			);
		}
	}

	/**
	 * @param array<string, mixed> $config Live Editor boot config.
	 * @return array<string, mixed>
	 */
	public function filter_live_editor_config( array $config ): array {
		$config['adminBulkUrl'] = esc_url_raw( admin_url( 'admin.php?page=multibasa-bulk' ) );
		return $config;
	}

	/**
	 * Enqueue Pro Live Visual Translator add-on assets (Auto Translation Builder & SEO/Slug UI).
	 *
	 * @param array{styles: array<int, string>, scripts: array<int, string>} $handles Registered asset handles.
	 * @return array{styles: array<int, string>, scripts: array<int, string>}
	 */
	public function filter_live_editor_enqueue_assets( array $handles ): array {
		if ( ! defined( 'MLBS_PRO_DIR' ) || ! defined( 'MLBS_PRO_URL' ) ) {
			return $handles;
		}
		$css_path = MLBS_PRO_DIR . 'assets/live-editor/live-editor-pro.css';
		if ( file_exists( $css_path ) ) {
			wp_register_style(
				'mlbs-live-editor-pro',
				MLBS_PRO_URL . 'assets/live-editor/live-editor-pro.css',
				array( 'mlbs-live-editor-shell' ),
				MLBS_PRO_VERSION . '.' . (string) filemtime( $css_path )
			);
			$handles['styles'][] = 'mlbs-live-editor-pro';
		}
		$js_path = MLBS_PRO_DIR . 'assets/live-editor/live-editor-pro.js';
		if ( file_exists( $js_path ) ) {
			wp_register_script(
				'mlbs-live-editor-pro',
				MLBS_PRO_URL . 'assets/live-editor/live-editor-pro.js',
				array( 'mlbs-live-editor-shell' ),
				MLBS_PRO_VERSION . '.' . (string) filemtime( $js_path ),
				true
			);
			$handles['scripts'][] = 'mlbs-live-editor-pro';
		}
		return $handles;
	}

	/**
	 * Enrich Live Visual Page Translator context with UTF-8 URL Slug, SEO Meta fields,
	 * and Pro SEO reverse lookup entries via Free's generic extension container.
	 *
	 * @param array<string, mixed> $extra Extra context bundle.
	 * @return array<string, mixed>
	 */
	public function filter_live_editor_context_extra( array $extra, int $post_id, string $locale ): array {
		$rev_entries  = is_array( $extra['reverse_entries'] ?? null ) ? $extra['reverse_entries'] : array();
		$extra_fields = is_array( $extra['extra_fields'] ?? null ) ? $extra['extra_fields'] : array();

		// Add SEO reverse entries safely scoped to posts the current user can translate.
		global $wpdb;
		if ( $wpdb instanceof \wpdb ) {
			$t_table        = \MultiBasa\Database\Schema::translations_table();
			$is_full_editor = Roles::can_translate();
			if ( $is_full_editor ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$seo_db = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT object_id, field_key, source_text, translated_text, is_manual FROM %i WHERE target_locale = %s AND status = 'published' AND object_type = 'seo' ORDER BY is_manual DESC, id DESC LIMIT 400",
						$t_table,
						$locale
					),
					ARRAY_A
				);
			} elseif ( $post_id > 0 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$seo_db = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT object_id, field_key, source_text, translated_text, is_manual FROM %i WHERE target_locale = %s AND status = 'published' AND object_type = 'seo' AND object_id = %d ORDER BY is_manual DESC, id DESC LIMIT 50",
						$t_table,
						$locale,
						$post_id
					),
					ARRAY_A
				);
			} else {
				$seo_db = array();
			}
			if ( is_array( $seo_db ) ) {
				foreach ( $seo_db as $sr ) {
					$oid = (int) ( $sr['object_id'] ?? 0 );
					if ( $oid > 0 && ! Roles::can_translate_post( $oid ) ) {
						continue;
					}
					$src_p = trim( wp_strip_all_tags( (string) ( $sr['source_text'] ?? '' ) ) );
					$tr_p  = trim( wp_strip_all_tags( (string) ( $sr['translated_text'] ?? '' ) ) );
					if ( '' === $src_p || '' === $tr_p || mb_strlen( $tr_p, 'UTF-8' ) > 500 ) {
						continue;
					}
					$rev_entries[] = array(
						'source'     => $src_p,
						'translated' => $tr_p,
						'kind'       => 'seo',
						'object_id'  => $oid,
						'field_key'  => (string) ( $sr['field_key'] ?? '' ),
						'is_manual'  => 1 === (int) ( $sr['is_manual'] ?? 0 ),
						'is_global'  => false,
					);
				}
			}
		}

		if ( $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( $post instanceof \WP_Post ) {
				$rows         = $this->plugin->translations()->get_for_object( 'post', $post_id, $locale );
				$extra_fields[] = array(
					'uid'        => 'post:slug',
					'kind'       => 'post_field',
					'key'        => 'slug',
					'label'      => 'URL Slug (UTF-8)',
					'typeLabel'  => 'URL Slug (UTF-8)',
					'region'     => 'meta',
					'multiline'  => false,
					'isSlug'     => true,
					'source'     => rawurldecode( (string) $post->post_name ),
					'translated' => SlugRouter::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) ),
					'is_manual'  => 1 === (int) ( $rows['slug']['is_manual'] ?? 0 ),
				);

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

				$seo_items = array(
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
				foreach ( $seo_items as $sf ) {
					$extra_fields[] = array(
						'uid'        => 'seo:' . $sf['key'],
						'kind'       => 'seo',
						'key'        => $sf['key'],
						'label'      => $sf['label'],
						'typeLabel'  => 'SEO · ' . $sf['label'],
						'region'     => 'meta',
						'multiline'  => $sf['multiline'],
						'isSlug'     => false,
						'source'     => $sf['source'],
						'translated' => $sf['translated'],
						'is_manual'  => $sf['is_manual'],
					);
				}
			}
		}

		$extra['extra_fields']    = $extra_fields;
		$extra['reverse_entries'] = $rev_entries;
		return $extra;
	}

	/**
	 * @param mixed                $allowed Existing permission boolean or null.
	 * @param string               $kind    Save kind.
	 * @param array<string, mixed> $body    Request JSON body.
	 * @return mixed
	 */
	public function filter_live_editor_can_save_item( mixed $allowed, string $kind, array $body ): mixed {
		if ( null !== $allowed || 'seo' !== $kind ) {
			return $allowed;
		}
		$post_id   = absint( $body['post_id'] ?? 0 );
		$object_id = absint( $body['object_id'] ?? $post_id );
		$target_id = $object_id > 0 ? $object_id : $post_id;
		return $target_id > 0 && Roles::can_translate_post( $target_id );
	}

	/**
	 * @param mixed                $authorized Existing authorization boolean or null.
	 * @param string               $kind       Save kind.
	 * @param array<string, mixed> $body       Request JSON body.
	 * @return mixed
	 */
	public function filter_live_editor_save_authorize( mixed $authorized, string $kind, array $body ): mixed {
		if ( null !== $authorized || 'seo' !== $kind ) {
			return $authorized;
		}
		$post_id   = absint( $body['post_id'] ?? 0 );
		$object_id = absint( $body['object_id'] ?? $post_id );
		$target_id = $object_id > 0 ? $object_id : $post_id;
		return $target_id > 0 && Roles::can_translate_post( $target_id );
	}

	/**
	 * Format translated string when Live Editor requests slug normalization.
	 *
	 * @param string               $translated Raw translated string.
	 * @param array<string, mixed> $body       Request payload.
	 * @return string
	 */
	public function filter_live_editor_translated_string( string $translated, array $body ): string {
		if ( ! empty( $body['is_slug'] ) ) {
			return SlugRouter::sanitize_unicode_slug( $translated );
		}
		return $translated;
	}

	/**
	 * Handle Pro field saves (`seo`, and `post_field` `slug`) inside Live Visual Page Translator.
	 *
	 * @param mixed                $response      Existing response or null.
	 * @param string               $kind          Save kind.
	 * @param array<string, mixed> $body          Request JSON body.
	 * @param string               $source_locale Source WP locale.
	 * @return mixed
	 */
	public function filter_live_editor_save_extra( mixed $response, string $kind, array $body, string $source_locale ): mixed {
		if ( $response instanceof \WP_REST_Response ) {
			return $response;
		}
		$locale      = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$post_id     = absint( $body['post_id'] ?? 0 );
		$object_id   = absint( $body['object_id'] ?? $post_id );
		$target_id   = $object_id > 0 ? $object_id : $post_id;
		$field_key   = sanitize_text_field( (string) ( $body['field_key'] ?? '' ) );
		$source_text = (string) ( $body['source_text'] ?? '' );
		$translated  = (string) ( $body['translated_text'] ?? '' );

		if ( 'post_field' === $kind && 'slug' === $field_key && $target_id > 0 ) {
			if ( ! Roles::can_translate_post( $target_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Akses ditolak.' ), 403 );
			}
			$post = get_post( $target_id );
			if ( ! ( $post instanceof \WP_Post ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Konten tidak ditemukan.' ), 404 );
			}
			$clean = SlugRouter::sanitize_unicode_slug( $translated );
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $target_id,
					'field_key'       => 'slug',
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => (string) $post->post_name,
					'translated_text' => $clean,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
			return rest_ensure_response( array( 'ok' => true, 'translated_text' => $clean ) );
		}

		if ( 'seo' === $kind && $target_id > 0 && '' !== $field_key ) {
			if ( ! \MultiBasa\Core\Roles::can_translate_post( $target_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Akses ditolak.' ), 403 );
			}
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
						'object_id'       => $target_id,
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

		return $response;
	}

	/**
	 * @param array<string, mixed> $defaults Base defaults from Free.
	 * @return array<string, mixed>
	 */
	public function filter_settings_defaults( array $defaults ): array {
		return array_merge(
			$defaults,
			array(
				'auto_translate_slugs'      => true,
				'enable_seo'                => true,
				'auto_translate_on_publish' => false,
				'auto_translate_on_update'  => false,
				'auto_translate_post_types' => array( 'post', 'page', 'product' ),
				'enable_analytics'          => false,
				'analytics_exclude_admins'  => true,
				'analytics_identify_users'  => false,
				'analytics_respect_dnt'     => false,
				'analytics_retention_days'  => 90,
				'white_label'               => array(
					'enabled'     => false,
					'plugin_name' => 'MultiBasa',
					'menu_label'  => 'MultiBasa',
					'hide_links'  => false,
				),
			)
		);
	}

	/**
	 * @param array<string, mixed> $sanitized Base sanitized settings from Free.
	 * @param array<string, mixed> $raw       Raw incoming settings input.
	 * @return array<string, mixed>
	 */
	public function filter_sanitize_settings( array $sanitized, array $raw ): array {
		$wl_in  = is_array( $raw['white_label'] ?? null ) ? $raw['white_label'] : array();
		$wl_out = array(
			'enabled'     => ! empty( $wl_in['enabled'] ),
			'plugin_name' => sanitize_text_field( (string) ( $wl_in['plugin_name'] ?? 'MultiBasa' ) ) ?: 'MultiBasa',
			'menu_label'  => sanitize_text_field( (string) ( $wl_in['menu_label'] ?? 'MultiBasa' ) ) ?: 'MultiBasa',
			'hide_links'  => ! empty( $wl_in['hide_links'] ),
		);

		$retention_raw  = (int) ( $raw['analytics_retention_days'] ?? 90 );
		$retention_days = in_array( $retention_raw, array( 30, 90, 180 ), true ) ? $retention_raw : 90;

		$raw_pts  = is_array( $raw['auto_translate_post_types'] ?? null ) ? $raw['auto_translate_post_types'] : array( 'post', 'page', 'product' );
		$clean_pt = array();
		foreach ( $raw_pts as $pt ) {
			$slug = sanitize_key( (string) $pt );
			if ( '' !== $slug ) {
				$clean_pt[] = $slug;
			}
		}

		return array_merge(
			$sanitized,
			array(
				'auto_translate_slugs'      => ! array_key_exists( 'auto_translate_slugs', $raw ) || ! empty( $raw['auto_translate_slugs'] ),
				'enable_seo'                => ! array_key_exists( 'enable_seo', $raw ) || ! empty( $raw['enable_seo'] ),
				'auto_translate_on_publish' => ! empty( $raw['auto_translate_on_publish'] ),
				'auto_translate_on_update'  => ! empty( $raw['auto_translate_on_update'] ),
				'auto_translate_post_types' => array_values( array_unique( $clean_pt ) ),
				'enable_analytics'          => ! empty( $raw['enable_analytics'] ),
				'analytics_exclude_admins'  => ! array_key_exists( 'analytics_exclude_admins', $raw ) || ! empty( $raw['analytics_exclude_admins'] ),
				'analytics_identify_users'  => ! empty( $raw['analytics_identify_users'] ),
				'analytics_respect_dnt'     => ! empty( $raw['analytics_respect_dnt'] ),
				'analytics_retention_days'  => $retention_days,
				'white_label'               => $wl_out,
			)
		);
	}

	/**
	 * Apply Agency White-Label to WP Admin top-level menu directly via WordPress Core globals.
	 */
	public function apply_white_label_admin_menu(): void {
		$wl = $this->plugin->settings()->get( 'white_label', array() );
		if ( ! is_array( $wl ) || empty( $wl['enabled'] ) || ! $this->license->is_active( 'white_label' ) ) {
			return;
		}
		$custom = trim( (string) ( $wl['menu_label'] ?? '' ) );
		if ( '' === $custom || empty( $GLOBALS['menu'] ) || ! is_array( $GLOBALS['menu'] ) ) {
			return;
		}
		foreach ( $GLOBALS['menu'] as $idx => $item ) {
			if ( is_array( $item ) && 'multibasa' === ( $item[2] ?? '' ) ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				$GLOBALS['menu'][ $idx ][0] = esc_html( $custom );
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				$GLOBALS['menu'][ $idx ][3] = esc_html( $custom );
			}
		}
	}

	/**
	 * Apply Agency White-Label metadata directly via WordPress Core's `all_plugins` filter.
	 *
	 * @param mixed $plugins Installed plugins map.
	 * @return mixed
	 */
	public function filter_all_plugins( mixed $plugins ): mixed {
		if ( ! is_array( $plugins ) ) {
			return $plugins;
		}
		$wl = $this->plugin->settings()->get( 'white_label', array() );
		if ( ! is_array( $wl ) || empty( $wl['enabled'] ) || ! $this->license->is_active( 'white_label' ) ) {
			return $plugins;
		}
		$custom_name = trim( (string) ( $wl['plugin_name'] ?? '' ) );
		$targets     = array_filter(
			array(
				defined( 'MLBS_BASENAME' ) ? (string) MLBS_BASENAME : '',
				defined( 'MLBS_PRO_BASENAME' ) ? (string) MLBS_PRO_BASENAME : '',
			)
		);
		foreach ( $targets as $key ) {
			if ( ! isset( $plugins[ $key ] ) || ! is_array( $plugins[ $key ] ) ) {
				continue;
			}
			if ( '' !== $custom_name ) {
				$suffix                  = ( defined( 'MLBS_PRO_BASENAME' ) && $key === MLBS_PRO_BASENAME ) ? ' Pro' : '';
				$plugins[ $key ]['Name']  = $custom_name . $suffix;
				$plugins[ $key ]['Title'] = $custom_name . $suffix;
			}
			if ( ! empty( $wl['hide_links'] ) ) {
				$plugins[ $key ]['Author']    = '' !== $custom_name ? $custom_name : 'Agency';
				$plugins[ $key ]['AuthorURI'] = '';
				$plugins[ $key ]['PluginURI'] = '';
			}
		}
		return $plugins;
	}

	/**
	 * @param array<string, string> $submenus Submenu map.
	 * @return array<string, string>
	 */
	public function filter_admin_submenus( array $submenus, string $admin_lang = 'id' ): array {
		$out = array();
		foreach ( $submenus as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'dashboard' === $key ) {
				$out['analytics'] = 'Analytics';
			}
			if ( 'content' === $key ) {
				$out['bulk'] = 'en' === $admin_lang ? 'Bulk & SEO' : 'Massal & SEO';
			}
		}
		$out['license'] = 'en' === $admin_lang ? 'License & Pro' : 'Lisensi & Pro';
		return $out;
	}

	/**
	 * @param array<string, string> $slugs Tab slug map.
	 * @return array<string, string>
	 */
	public function filter_admin_tab_slugs( array $slugs ): array {
		$slugs['analytics'] = 'multibasa-analytics';
		$slugs['bulk']      = 'multibasa-bulk';
		$slugs['license']   = 'multibasa-license';
		return $slugs;
	}

	/**
	 * @param array<int, string> $tabs Allowed non-admin translator tabs.
	 * @return array<int, string>
	 */
	public function filter_translator_tabs( array $tabs ): array {
		$tabs[] = 'bulk';
		return array_values( array_unique( $tabs ) );
	}

	/**
	 * @param array<int, string> $deps Existing script dependencies.
	 * @return array<int, string>
	 */
	public function enqueue_admin_assets( array $deps ): array {
		if ( ! defined( 'MLBS_PRO_DIR' ) || ! defined( 'MLBS_PRO_URL' ) ) {
			return $deps;
		}
		$js_path = MLBS_PRO_DIR . 'assets/build/index.js';
		if ( ! file_exists( $js_path ) ) {
			return $deps;
		}
		$asset_path = MLBS_PRO_DIR . 'assets/build/index.asset.php';
		$asset      = file_exists( $asset_path )
			? require $asset_path
			: array(
				'dependencies' => array( 'wp-element', 'wp-api-fetch' ),
				'version'      => MLBS_PRO_VERSION,
			);
		$pro_deps   = is_array( $asset['dependencies'] ?? null ) ? $asset['dependencies'] : array();
		$pro_ver    = (string) ( $asset['version'] ?? MLBS_PRO_VERSION );

		if ( file_exists( MLBS_PRO_DIR . 'assets/build/index.css' ) ) {
			wp_enqueue_style( 'mlbs-pro-admin', MLBS_PRO_URL . 'assets/build/index.css', array( 'mlbs-admin-spa' ), $pro_ver );
		}
		wp_enqueue_script( 'mlbs-pro-admin', MLBS_PRO_URL . 'assets/build/index.js', $pro_deps, $pro_ver, true );
		$deps[] = 'mlbs-pro-admin';
		return $deps;
	}

	/**
	 * @param array<string, mixed> $config Admin SPA boot config.
	 * @return array<string, mixed>
	 */
	public function filter_admin_config( array $config ): array {
		$is_pro_active                    = $this->license->is_active();
		$can_white_label                  = $this->license->is_active( 'white_label' );
		$wl                               = $this->plugin->settings()->get( 'white_label', array() );
		$admin_lang                       = (string) ( $config['adminLang'] ?? 'id' );
		$config['isProActive']            = $is_pro_active;
		$config['canWhiteLabel']          = $can_white_label;
		$config['proVersion']             = defined( 'MLBS_PRO_VERSION' ) ? MLBS_PRO_VERSION : '1.0.0';
		$config['editionBadge']           = $is_pro_active ? 'Pro' : 'Pro Add-on';
		$config['editionTone']            = $is_pro_active ? 'info' : 'neutral';
		$config['primaryTranslateTab']    = 'bulk';
		$config['primaryTranslateLabel']  = 'en' === $admin_lang ? 'Bulk translate' : 'Terjemahkan massal';
		if ( $can_white_label && is_array( $wl ) && ! empty( $wl['enabled'] ) ) {
			$config['whiteLabelName'] = trim( (string) ( $wl['menu_label'] ?? '' ) );
		}
		return $config;
	}

	/**
	 * @param array<string, mixed> $stats Dashboard stats payload.
	 * @return array<string, mixed>
	 */
	public function filter_admin_stats( array $stats ): array {
		$lic_state   = $this->license->get_state();
		$catalog     = \MultiBasa\Core\Settings::locale_catalog();
		$raw_jobs    = $this->jobs->list_recent( 10 );
		$recent_jobs = array();
		foreach ( $raw_jobs as $j ) {
			$items_list    = is_array( $j['payload']['items'] ?? null ) ? $j['payload']['items'] : array();
			$j_status      = (string) ( $j['status'] ?? 'queued' );
			$j_failed      = (int) ( $j['failed_items'] ?? 0 );
			$updated_ts    = strtotime( (string) ( $j['updated_at'] ?? '' ) . ' UTC' );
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

		$stats['is_pro_active']                       = $this->license->is_active();
		$stats['has_pro_addon']                       = true;
		$stats['recent_jobs']                         = $recent_jobs;
		$stats['woocommerce']                         = class_exists( 'WooCommerce' );
		$stats['elementor']                           = defined( 'ELEMENTOR_VERSION' );
		$stats['system_health']['cron_engine']        = function_exists( 'as_enqueue_async_action' ) ? 'Action Scheduler' : 'WP-Cron';
		$stats['system_health']['license_plan']       = (string) ( $lic_state['plan'] ?? '' );
		$stats['system_health']['license_expires_at'] = $lic_state['expires_at'] ?? null;
		return $stats;
	}

	public function get_license_state(): \WP_REST_Response {
		$state = $this->license->validate( true );
		return rest_ensure_response(
			array(
				'state'           => $state,
				'is_active'       => $this->license->is_active(),
				'can_white_label' => $this->license->is_active( 'white_label' ),
				'current_domain'  => $this->license->normalize_domain( home_url() ),
				'is_local_domain' => $this->license->is_local_domain( $this->license->normalize_domain( home_url() ) ),
				'api_base_url'    => $this->license->get_api_base_url(),
			)
		);
	}

	public function activate_license( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		$key  = sanitize_text_field( (string) ( $body['license_key'] ?? '' ) );
		$res  = $this->license->activate( $key );
		return rest_ensure_response( $res );
	}

	public function deactivate_license(): \WP_REST_Response {
		return rest_ensure_response( $this->license->deactivate() );
	}

	public function validate_license(): \WP_REST_Response {
		return rest_ensure_response( array( 'state' => $this->license->validate( true ) ) );
	}
}
