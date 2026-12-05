<?php
/**
 * Companion Pro Add-on Bootstrap for MultiBasa.
 *
 * Hooks cleanly into MultiBasa (Free) via standard WordPress actions/filters to provide
 * separate Pro-only modules:
 * - WooCommerce Multilingual (HPOS)
 * - Elementor v3 & v4 Atomic Integration + Elementor Switcher Widget
 * - SEO Meta (Yoast/Rank Math/AIOSEO), Translated URL Slugs & Multilingual XML Sitemaps
 * - Async Bulk Queue & Auto-Translate on Publish / Update
 * - Theme, Plugin & WordPress Core Gettext (.po/.mo/.json) Editor + AI Batch
 * - Privacy-First Local & Realtime Translation Analytics
 * - Agency White-Label, License Manager & 1-Click Self-Hosted Auto-Updates
 *
 * @package MultiBasa\Pro
 */

declare(strict_types=1);

namespace MultiBasa\Pro;

use MultiBasa\Core\Plugin;
use MultiBasa\Pro\Admin\ProRestController;
use MultiBasa\Pro\Database\AnalyticsRepo;
use MultiBasa\Pro\Database\JobRepo;
use MultiBasa\Pro\Database\ProSchema;
use MultiBasa\Pro\Engine\AutoTranslateHooks;
use MultiBasa\Pro\Engine\QueueWorker;
use MultiBasa\Pro\Frontend\AnalyticsTracker;
use MultiBasa\Pro\Frontend\MultilingualSitemapProvider;
use MultiBasa\Pro\Integrations\ElementorSwitcherWidget;
use MultiBasa\Pro\Integrations\ElementorTranslator;
use MultiBasa\Pro\Integrations\GettextAiBatch;
use MultiBasa\Pro\Integrations\GettextTranslator;
use MultiBasa\Pro\Integrations\SeoTranslator;
use MultiBasa\Pro\Integrations\WooCommerceTranslator;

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
	private ElementorTranslator $elementor;
	private WooCommerceTranslator $woocommerce;
	private SeoTranslator $seo;
	private GettextTranslator $gettext;
	private GettextAiBatch $gettext_ai;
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
		$this->elementor         = new ElementorTranslator( $plugin->settings(), $plugin->translations(), $plugin->translator(), $plugin->router() );
		$this->woocommerce       = new WooCommerceTranslator( $plugin->settings(), $plugin->translations(), $plugin->translator(), $plugin->content(), $plugin->router() );
		$this->seo               = new SeoTranslator( $plugin->settings(), $plugin->translations(), $plugin->translator(), $plugin->router() );
		$this->gettext           = new GettextTranslator( $plugin->settings() );
		$this->gettext_ai        = new GettextAiBatch( $this->gettext, $plugin->translator() );
		$this->rest              = new ProRestController( $plugin, $this );
	}

	public static function instance( Plugin $plugin ): self {
		if ( null === self::$instance ) {
			self::$instance = new self( $plugin );
		}
		return self::$instance;
	}

	/**
	 * Boot Pro companion modules, DB tables, REST routes, admin UI tabs, and auto-updater.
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

		// Register Pro settings keys cleanly via Free's Settings extension filters.
		add_filter( 'multibasa_settings_defaults', array( $this, 'filter_settings_defaults' ) );
		add_filter( 'multibasa_settings_all', array( $this, 'filter_settings_all' ), 10, 3 );
		add_filter( 'multibasa_sanitize_settings', array( $this, 'filter_sanitize_settings' ), 10, 2 );
		add_filter( 'multibasa_translator_safe_settings', array( $this, 'filter_translator_safe_settings' ), 10, 2 );
		add_filter( 'multibasa_import_settings_guard', array( $this, 'filter_import_settings_guard' ), 10, 2 );

		// Admin Shell & UI hooks.
		add_filter( 'multibasa_show_upgrade_menu', '__return_false' );
		add_filter( 'multibasa_admin_brand_label', array( $this, 'filter_admin_brand_label' ) );
		add_filter( 'multibasa_plugin_list_entry', array( $this, 'filter_plugin_list_entry' ) );
		add_filter( 'multibasa_admin_submenus', array( $this, 'filter_admin_submenus' ), 10, 2 );
		add_filter( 'multibasa_admin_tab_slugs', array( $this, 'filter_admin_tab_slugs' ) );
		add_filter( 'multibasa_translator_tabs', array( $this, 'filter_translator_tabs' ) );
		add_filter( 'multibasa_enqueue_addon_assets', array( $this, 'enqueue_admin_assets' ), 10, 2 );
		add_filter( 'multibasa_admin_config', array( $this, 'filter_admin_config' ) );
		add_filter( 'multibasa_admin_stats', array( $this, 'filter_admin_stats' ) );
		add_action( 'multibasa_register_rest_routes', array( $this->rest, 'register_routes' ), 10, 3 );

		// Boot all Pro modules cleanly.
		$this->queue->register_hooks();
		$this->auto_hooks->register_queue_handlers( $this->queue );
		$this->auto_hooks->register_auto_translate_hooks( $this->queue );
		$this->elementor->register_hooks();
		$this->woocommerce->register_hooks( $this->queue );
		$this->seo->register_hooks();
		$this->seo->register_queue_handlers( $this->queue );
		$this->gettext->register_hooks();
		$this->gettext_ai->register_queue_handler( $this->queue );
		$this->analytics_tracker->register_hooks();

		// Register Elementor Switcher Widget & assets.
		add_action( 'elementor/frontend/after_register_styles', array( $this->plugin->switcher(), 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this->plugin->switcher(), 'register_assets' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_elementor_widget' ) );

		// Register Multilingual XML Sitemap provider.
		add_action( 'init', array( $this, 'register_multilingual_sitemap' ), 25 );

		// Hook Translated URL Slugs, WooCommerce routing, Elementor frontend & REST enrichers, and Live Editor Pro fields.
		add_filter( 'multibasa_enable_translated_slugs', array( $this, 'filter_enable_translated_slugs' ) );
		add_filter( 'multibasa_translated_endpoints', array( $this, 'filter_translated_endpoints' ) );
		add_filter( 'multibasa_resolved_post_query_vars', array( $this, 'filter_resolved_post_query_vars' ), 10, 3 );
		add_filter( 'multibasa_should_filter_post_content', array( $this, 'filter_should_filter_post_content' ), 10, 2 );
		add_filter( 'multibasa_derived_excerpt_source', array( $this, 'filter_derived_excerpt_source' ), 10, 3 );
		add_filter( 'multibasa_post_locale_status', array( $this, 'filter_post_locale_status' ), 10, 3 );
		add_action( 'multibasa_before_reload_core_locale', array( $this, 'on_before_reload_core_locale' ), 10, 1 );
		add_action( 'multibasa_translate_post_extra', array( $this, 'on_translate_post_extra' ), 10, 5 );
		add_filter( 'multibasa_list_posts_query_args', array( $this, 'filter_list_posts_query_args' ), 10, 3 );
		add_filter( 'multibasa_list_posts_item', array( $this, 'filter_list_posts_item' ), 10, 3 );
		add_filter( 'multibasa_list_posts_response', array( $this, 'filter_list_posts_response' ), 10, 3 );
		add_filter( 'multibasa_post_editor_extra_fields', array( $this, 'filter_post_editor_extra_fields' ), 10, 3 );
		add_action( 'multibasa_save_manual_post_extra', array( $this, 'on_save_manual_post_extra' ), 10, 4 );
		add_filter( 'multibasa_live_editor_config', array( $this, 'filter_live_editor_config' ), 10, 2 );
		add_filter( 'multibasa_live_editor_page_context', array( $this, 'filter_live_editor_page_context' ), 10, 2 );
		add_filter( 'multibasa_live_editor_queried_post_id', array( $this, 'filter_live_editor_queried_post_id' ) );
		add_filter( 'multibasa_live_editor_context_extra', array( $this, 'filter_live_editor_context_extra' ), 10, 3 );
		add_filter( 'multibasa_live_editor_save_extra', array( $this, 'filter_live_editor_save_extra' ), 10, 4 );

		if ( $this->plugin->router()->is_secondary_language() && ! is_admin() ) {
			add_filter( 'elementor/frontend/the_content', array( $this->plugin->output(), 'rewrite_internal_links_in_html' ), 99 );
			add_filter( 'elementor/frontend/the_content', array( $this->plugin->output(), 'filter_visual_strings_in_fragment' ), 999 );
		}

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
			$this->plugin->translations()->normalize_and_backfill_unicode_slugs( ! empty( $this->plugin->settings()->get( 'auto_translate_slugs', true ) ) );
			update_option( 'mlbs_slug_unicode_v2', 1, false );
		}

		$this->updater->register_hooks();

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

	public function elementor(): ElementorTranslator {
		return $this->elementor;
	}

	public function woocommerce(): WooCommerceTranslator {
		return $this->woocommerce;
	}

	public function seo(): SeoTranslator {
		return $this->seo;
	}

	public function gettext(): GettextTranslator {
		return $this->gettext;
	}

	public function gettext_ai(): GettextAiBatch {
		return $this->gettext_ai;
	}

	public function register_elementor_widget( mixed $widgets_manager ): void {
		if ( ! is_object( $widgets_manager ) || ! method_exists( $widgets_manager, 'register' ) ) {
			return;
		}
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}
		$widgets_manager->register( new ElementorSwitcherWidget() );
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

	public function filter_enable_translated_slugs( bool $enabled ): bool {
		return ! empty( $this->plugin->settings()->get( 'auto_translate_slugs', true ) );
	}

	public function filter_should_filter_post_content( bool $should, int $post_id ): bool {
		if ( ! $should || $post_id <= 0 ) {
			return $should;
		}
		return 'builder' !== (string) get_post_meta( $post_id, '_elementor_edit_mode', true );
	}

	public function on_before_reload_core_locale( string $locale ): void {
		$override_mo = $this->gettext->get_override_dir() . '/default-' . $locale . '.mo';
		if ( file_exists( $override_mo ) && is_readable( $override_mo ) ) {
			unload_textdomain( 'default' );
			load_textdomain( 'default', $override_mo, $locale );
		}
	}

	public function on_translate_post_extra( int $post_id, string $target_locale, bool $overwrite_manual, \WP_Post $post, array $body = array() ): void {
		$all         = $this->plugin->settings()->all();
		$include_seo = ! array_key_exists( 'include_seo', $body ) || ! empty( $body['include_seo'] );

		if ( ! empty( $all['enable_woocommerce'] ) && 'product' === $post->post_type && class_exists( 'WooCommerce' ) ) {
			$this->woocommerce->translate_product_extras( $post_id, $target_locale, $overwrite_manual );
		}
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
		$safe_settings['enable_woocommerce']   = ! empty( $all['enable_woocommerce'] );
		$safe_settings['enable_elementor']     = ! empty( $all['enable_elementor'] );
		$safe_settings['enable_seo']           = ! empty( $all['enable_seo'] );
		$safe_settings['enable_gettext']       = ! empty( $all['enable_gettext'] );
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
	 * @param array<string, string> $endpoints Existing custom endpoints.
	 * @return array<string, string>
	 */
	public function filter_translated_endpoints( array $endpoints ): array {
		$defaults = array(
			'order-pay'                  => 'order-pay',
			'order-received'             => 'order-received',
			'orders'                     => 'orders',
			'view-order'                 => 'view-order',
			'downloads'                  => 'downloads',
			'edit-account'               => 'edit-account',
			'edit-address'               => 'edit-address',
			'payment-methods'            => 'payment-methods',
			'lost-password'              => 'lost-password',
			'customer-logout'            => 'customer-logout',
			'add-payment-method'         => 'add-payment-method',
			'delete-payment-method'      => 'delete-payment-method',
			'set-default-payment-method' => 'set-default-payment-method',
		);
		if ( function_exists( 'WC' ) && is_object( WC() ) && isset( WC()->query ) && is_object( WC()->query ) && method_exists( WC()->query, 'get_query_vars' ) ) {
			foreach ( (array) WC()->query->get_query_vars() as $qvar => $ep_slug ) {
				$ep_str = trim( (string) $ep_slug );
				if ( '' !== $ep_str ) {
					$defaults[ $ep_str ] = (string) $qvar;
				}
			}
		}
		return array_merge( $defaults, $endpoints );
	}

	/**
	 * Resolve WooCommerce Shop page translated slugs to the `product` post type archive.
	 *
	 * @param mixed                $custom     Existing override.
	 * @param array<string, mixed> $query_vars WP query vars.
	 * @param \WP_Post             $post       Resolved post.
	 * @return mixed
	 */
	public function filter_resolved_post_query_vars( mixed $custom, array $query_vars, \WP_Post $post ): mixed {
		if (
			'page' === $post->post_type &&
			function_exists( 'wc_get_page_id' ) &&
			(int) $post->ID > 0 &&
			(int) $post->ID === (int) wc_get_page_id( 'shop' )
		) {
			unset( $query_vars['page'], $query_vars['pagename'] );
			$query_vars['post_type'] = 'product';
			return $query_vars;
		}
		return $custom;
	}

	public function filter_derived_excerpt_source( string $source, int $post_id, string $locale ): string {
		if ( '' !== trim( $source ) || 'builder' !== (string) get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
			return $source;
		}
		$el_rows = $this->plugin->translations()->get_for_object( 'elementor', $post_id, $locale );
		if ( ! empty( $el_rows['strings_map']['translated_text'] ) ) {
			$decoded = json_decode( (string) $el_rows['strings_map']['translated_text'], true );
			if ( is_array( $decoded ) ) {
				return implode( ' ', array_map( 'strval', array_values( $decoded ) ) );
			}
		}
		return $source;
	}

	/**
	 * Update post translation status map for Elementor builder posts.
	 *
	 * @param array{status: string, updated_at: ?string, is_manual: bool} $entry Status entry.
	 * @return array{status: string, updated_at: ?string, is_manual: bool}
	 */
	public function filter_post_locale_status( array $entry, \WP_Post $post, string $locale ): array {
		$post_id = (int) $post->ID;
		if ( 'builder' !== (string) get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
			return $entry;
		}
		$elementor_raw = (string) get_post_meta( $post_id, '_elementor_data', true );
		if ( '' === trim( $elementor_raw ) ) {
			return $entry;
		}
		$el_hash = $this->plugin->translations()->hash_text( $elementor_raw );
		$el_rows = $this->plugin->translations()->get_for_object( 'elementor', $post_id, $locale );
		$el_row  = $el_rows['strings_map'] ?? $el_rows['_elementor_data'] ?? null;

		if ( 'untranslated' === $entry['status'] && is_array( $el_row ) ) {
			$entry['status']     = (string) ( $el_row['source_hash'] ?? '' ) !== $el_hash ? 'outdated' : ( 1 === (int) ( $el_row['is_manual'] ?? 0 ) ? 'manual' : 'translated' );
			$entry['updated_at'] = ! empty( $el_row['updated_at'] ) ? (string) $el_row['updated_at'] : null;
			$entry['is_manual']  = 1 === (int) ( $el_row['is_manual'] ?? 0 );
			return $entry;
		}

		if ( 'untranslated' !== $entry['status'] && ( ! is_array( $el_row ) || (string) ( $el_row['source_hash'] ?? '' ) !== $el_hash ) ) {
			$entry['status'] = 'outdated';
		}
		return $entry;
	}

	/**
	 * @param array<string, mixed> $query_args WP_Query args.
	 * @return array<string, mixed>
	 */
	public function filter_list_posts_query_args( array $query_args, string $post_type, \WP_REST_Request $request ): array {
		if ( 'product' !== $post_type ) {
			return $query_args;
		}
		$wc_cat   = absint( $request->get_param( 'wc_cat' ) ?: 0 );
		$wc_stock = sanitize_key( (string) ( $request->get_param( 'wc_stock' ) ?: '' ) );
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
		return $query_args;
	}

	/**
	 * @param array<string, mixed> $item Serialized post list item.
	 * @return array<string, mixed>
	 */
	public function filter_list_posts_item( array $item, \WP_Post $post ): array {
		$is_elementor    = 'builder' === (string) get_post_meta( (int) $post->ID, '_elementor_edit_mode', true );
		$el_widget_count = 0;
		if ( $is_elementor ) {
			$raw_el = (string) get_post_meta( (int) $post->ID, '_elementor_data', true );
			if ( '' !== trim( $raw_el ) ) {
				$el_tree = json_decode( $raw_el, true );
				if ( is_array( $el_tree ) ) {
					$el_widget_count = count( $this->elementor->extract_strings( $el_tree ) );
				}
			}
		}
		$item['is_elementor']      = $is_elementor;
		$item['elementor_widgets'] = $el_widget_count;
		return $item;
	}

	/**
	 * @param array<string, mixed> $response REST response payload.
	 * @return array<string, mixed>
	 */
	public function filter_list_posts_response( array $response, string $post_type ): array {
		if ( 'product' !== $post_type ) {
			return $response;
		}
		$response['job_type'] = 'woocommerce';
		if ( taxonomy_exists( 'product_cat' ) ) {
			$product_cats = array();
			$raw_cats     = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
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
			$response['product_categories'] = $product_cats;
		}
		return $response;
	}

	/**
	 * @param array<string, mixed> $payload Editor payload.
	 * @return array<string, mixed>
	 */
	public function filter_post_editor_extra_fields( array $payload, \WP_Post $post, string $locale ): array {
		$pid          = (int) $post->ID;
		$is_elementor = 'builder' === (string) get_post_meta( $pid, '_elementor_edit_mode', true );
		$rows         = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $pid, $locale ) : array();

		$payload['is_elementor']     = $is_elementor;
		$payload['elementor_fields'] = $is_elementor ? $this->elementor->get_editor_fields( $pid, $locale ) : array();
		$payload['source']['slug']   = rawurldecode( (string) $post->post_name );
		$payload['translations']['slug'] = \MultiBasa\Core\Settings::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) );
		$payload['is_manual']['slug']    = 1 === (int) ( $rows['slug']['is_manual'] ?? 0 );

		$seo_rows       = '' !== $locale ? $this->plugin->translations()->get_for_object( 'seo', $pid, $locale ) : array();
		$payload['seo'] = array(
			'title'            => (string) ( $seo_rows['_mlbs_seo_title']['translated_text'] ?? $seo_rows['_yoast_wpseo_title']['translated_text'] ?? $seo_rows['rank_math_title']['translated_text'] ?? '' ),
			'meta_description' => (string) ( $seo_rows['_mlbs_meta_desc']['translated_text'] ?? $seo_rows['_yoast_wpseo_metadesc']['translated_text'] ?? $seo_rows['rank_math_description']['translated_text'] ?? '' ),
		);
		return $payload;
	}

	/**
	 * @param array<string, mixed> $body Raw POST body.
	 */
	public function on_save_manual_post_extra( int $post_id, string $locale, array $body, string $source_locale ): void {
		$el_edits = is_array( $body['elementor_fields'] ?? null ) ? $body['elementor_fields'] : array();
		if ( ! empty( $el_edits ) ) {
			$this->elementor->save_manual_fields( $post_id, $locale, $el_edits );
		}
		$fields = is_array( $body['translations'] ?? null ) ? $body['translations'] : array();
		if ( array_key_exists( 'slug', $fields ) || isset( $body['slug'] ) ) {
			$post       = get_post( $post_id );
			$raw_slug   = (string) ( $fields['slug'] ?? $body['slug'] ?? '' );
			$clean_slug = \MultiBasa\Core\Settings::sanitize_unicode_slug( $raw_slug );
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
	 * @param array<string, mixed> $config Live Editor boot config.
	 * @return array<string, mixed>
	 */
	public function filter_live_editor_config( array $config ): array {
		$config['hasProAddon']  = true;
		$config['adminBulkUrl'] = esc_url_raw( admin_url( 'admin.php?page=multibasa-bulk' ) );
		return $config;
	}

	/**
	 * @param array<string, mixed> $ctx Live Editor page context.
	 * @return array<string, mixed>
	 */
	public function filter_live_editor_page_context( array $ctx, int $post_id ): array {
		$ctx['isElementor'] = $post_id > 0 && 'builder' === (string) get_post_meta( $post_id, '_elementor_edit_mode', true );
		$ctx['isProduct']   = 'product' === (string) ( $ctx['postType'] ?? '' );
		return $ctx;
	}

	public function filter_live_editor_queried_post_id( int $post_id ): int {
		if ( $post_id > 0 ) {
			return $post_id;
		}
		if ( function_exists( 'is_shop' ) && is_shop() && function_exists( 'wc_get_page_id' ) ) {
			return max( 0, (int) wc_get_page_id( 'shop' ) );
		}
		return 0;
	}

	/**
	 * Enrich Live Visual Page Translator context with URL Slug, Elementor blocks, and SEO Meta fields.
	 *
	 * @param array<string, mixed> $extra Extra context bundle.
	 * @return array<string, mixed>
	 */
	public function filter_live_editor_context_extra( array $extra, int $post_id, string $locale ): array {
		if ( $post_id <= 0 ) {
			return $extra;
		}
		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return $extra;
		}

		$rows             = $this->plugin->translations()->get_for_object( 'post', $post_id, $locale );
		$is_elementor     = 'builder' === (string) get_post_meta( $post_id, '_elementor_edit_mode', true );
		$elementor_fields = $is_elementor ? $this->elementor->get_editor_fields( $post_id, $locale ) : array();

		$post_fields = is_array( $extra['post_fields'] ?? null ) ? $extra['post_fields'] : array();
		// Insert UTF-8 URL Slug right after post_title, and hide raw post_content when Elementor fields are present.
		$rebuilt = array();
		foreach ( $post_fields as $pf ) {
			$key = (string) ( $pf['key'] ?? '' );
			if ( 'post_content' === $key && $is_elementor && ! empty( $elementor_fields ) ) {
				continue;
			}
			$rebuilt[] = $pf;
			if ( 'post_title' === $key ) {
				$rebuilt[] = array(
					'key'        => 'slug',
					'label'      => 'URL Slug (UTF-8)',
					'multiline'  => false,
					'source'     => rawurldecode( (string) $post->post_name ),
					'translated' => \MultiBasa\Core\Settings::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) ),
					'is_manual'  => 1 === (int) ( $rows['slug']['is_manual'] ?? 0 ),
				);
			}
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

		$rev_entries = is_array( $extra['reverse_entries'] ?? null ) ? $extra['reverse_entries'] : array();
		foreach ( $elementor_fields as $ef ) {
			$tr_el  = (string) ( $ef['translated'] ?? '' );
			$src_el = (string) ( $ef['source'] ?? '' );
			if ( '' !== trim( $tr_el ) && '' !== trim( $src_el ) ) {
				$rev_entries[] = array(
					'source'     => trim( wp_strip_all_tags( $src_el ) ),
					'translated' => $tr_el,
					'kind'       => 'elementor',
					'object_id'  => $post_id,
					'field_key'  => (string) ( $ef['path'] ?? '' ),
					'is_manual'  => false,
					'is_global'  => false,
				);
			}
		}

		$extra['post_fields']      = $rebuilt;
		$extra['elementor_fields'] = $elementor_fields;
		$extra['seo_fields']       = $seo_fields;
		$extra['reverse_entries']  = $rev_entries;
		return $extra;
	}

	/**
	 * Handle Pro field saves (`elementor`, `seo`, and `post_field` `slug`) inside Live Visual Page Translator.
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
			if ( ! \MultiBasa\Core\Roles::can_translate_post( $target_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Akses ditolak.' ), 403 );
			}
			$post = get_post( $target_id );
			if ( ! ( $post instanceof \WP_Post ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Konten tidak ditemukan.' ), 404 );
			}
			$clean = \MultiBasa\Core\Settings::sanitize_unicode_slug( $translated );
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

		if ( 'elementor' === $kind && $target_id > 0 && '' !== $field_key ) {
			if ( ! \MultiBasa\Core\Roles::can_translate_post( $target_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Akses ditolak.' ), 403 );
			}
			$clean = wp_kses_post( $translated );
			$this->elementor->save_manual_fields( $target_id, $locale, array( $field_key => $clean ) );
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
				'enable_woocommerce'        => true,
				'enable_elementor'          => true,
				'enable_seo'                => true,
				'enable_gettext'            => true,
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
				'enable_woocommerce'        => ! array_key_exists( 'enable_woocommerce', $raw ) || ! empty( $raw['enable_woocommerce'] ),
				'enable_elementor'          => ! array_key_exists( 'enable_elementor', $raw ) || ! empty( $raw['enable_elementor'] ),
				'enable_seo'                => ! array_key_exists( 'enable_seo', $raw ) || ! empty( $raw['enable_seo'] ),
				'enable_gettext'            => ! array_key_exists( 'enable_gettext', $raw ) || ! empty( $raw['enable_gettext'] ),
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

	public function filter_admin_brand_label( string $label ): string {
		$wl = $this->plugin->settings()->get( 'white_label', array() );
		if ( is_array( $wl ) && ! empty( $wl['enabled'] ) && $this->license->is_active( 'white_label' ) ) {
			$custom = trim( (string) ( $wl['menu_label'] ?? '' ) );
			if ( '' !== $custom ) {
				return $custom;
			}
		}
		return $label;
	}

	/**
	 * @param array<string, mixed> $entry Plugin list metadata row.
	 * @return array<string, mixed>
	 */
	public function filter_plugin_list_entry( array $entry ): array {
		$wl = $this->plugin->settings()->get( 'white_label', array() );
		if ( is_array( $wl ) && ! empty( $wl['enabled'] ) && $this->license->is_active( 'white_label' ) ) {
			$custom_name = trim( (string) ( $wl['plugin_name'] ?? '' ) );
			if ( '' !== $custom_name ) {
				$entry['Name']  = $custom_name;
				$entry['Title'] = $custom_name;
			}
			if ( ! empty( $wl['hide_links'] ) ) {
				$entry['Author']    = $custom_name ?: 'Agency';
				$entry['AuthorURI'] = '';
				$entry['PluginURI'] = '';
			}
		}
		return $entry;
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
				$out['bulk']    = 'en' === $admin_lang ? 'Bulk & SEO' : 'Massal & SEO';
				$out['gettext'] = 'en' === $admin_lang ? 'Theme & Plugins' : 'Tema & Plugin';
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
		$slugs['gettext']   = 'multibasa-gettext';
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
		$config['hasProAddon'] = true;
		$config['isProActive'] = $this->license->is_active();
		$config['proVersion']  = defined( 'MLBS_PRO_VERSION' ) ? MLBS_PRO_VERSION : '1.0.0';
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
