<?php
/**
 * Main plugin service container and lifecycle orchestrator for MultiBasa.
 *
 * @package MultiBasa\Core
 */

declare(strict_types=1);

namespace MultiBasa\Core;

use MultiBasa\Admin\AdminMenu;
use MultiBasa\Admin\MetaBox;
use MultiBasa\Admin\RestController;
use MultiBasa\Admin\SiteHealth;
use MultiBasa\Database\GlossaryRepo;
use MultiBasa\Database\LogRepo;
use MultiBasa\Database\Schema;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Compat\AdminTextTranslator;
use MultiBasa\Compat\CompatRegistry;
use MultiBasa\Compat\LanguageConfigReader;
use MultiBasa\Engine\HtmlTokenizer;
use MultiBasa\Engine\PromptBuilder;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\LiveEditor;
use MultiBasa\Frontend\MultilingualSitemapEngine;
use MultiBasa\Frontend\MultilingualSitemapProvider;
use MultiBasa\Frontend\OutputFilter;
use MultiBasa\Frontend\Router;
use MultiBasa\Frontend\SlugRouter;
use MultiBasa\Frontend\Switcher;
use MultiBasa\Integrations\ContentTranslator;
use MultiBasa\Integrations\ElementorSwitcherWidget;
use MultiBasa\Integrations\ElementorTranslator;
use MultiBasa\Integrations\GettextAiBatch;
use MultiBasa\Integrations\GettextTranslator;
use MultiBasa\Integrations\SeoTranslator;
use MultiBasa\Integrations\WooCommercePricing;
use MultiBasa\Integrations\WooCommerceTranslator;
use MultiBasa\Providers\ProviderFactory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	private static ?self $instance = null;

	private bool $booted = false;
	private Settings $settings;
	private Crypto $crypto;
	private TranslationRepo $translations;
	private GlossaryRepo $glossary;
	private LogRepo $logs;
	private HtmlTokenizer $tokenizer;
	private PromptBuilder $prompts;
	private ProviderFactory $provider_factory;
	private TranslationService $translator;
	private CompatRegistry $compat;
	private LanguageConfigReader $lang_config;
	private Router $router;
	private AdminTextTranslator $admin_texts;
	private OutputFilter $output_filter;
	private ContentTranslator $content;
	private ElementorTranslator $elementor;
	private WooCommerceTranslator $woocommerce;
	private WooCommercePricing $woocommerce_pricing;
	private SlugRouter $slug_router;
	private SeoTranslator $seo;
	private MultilingualSitemapEngine $sitemap_engine;
	private GettextTranslator $gettext;
	private GettextAiBatch $gettext_ai;
	private Switcher $switcher;
	private LiveEditor $live_editor;
	private TelemetryClient $telemetry;
	private Privacy $privacy;
	private AdminMenu $admin_menu;
	private MetaBox $metabox;
	private RestController $rest;
	private SiteHealth $site_health;

	private function __construct() {
		$this->settings         = new Settings();
		$this->crypto           = new Crypto();
		$this->translations     = new TranslationRepo();
		$this->glossary         = new GlossaryRepo();
		$this->logs             = new LogRepo();
		$this->tokenizer        = new HtmlTokenizer();
		$this->prompts          = new PromptBuilder();
		$this->provider_factory = new ProviderFactory( $this->settings, $this->crypto, $this->prompts );
		$this->translator       = new TranslationService(
			$this->settings,
			$this->translations,
			$this->glossary,
			$this->logs,
			$this->tokenizer,
			$this->provider_factory
		);
		$this->compat           = new CompatRegistry();
		$this->lang_config      = new LanguageConfigReader();
		$this->router           = new Router( $this->settings, $this->translations, $this->compat );
		$this->admin_texts      = new AdminTextTranslator( $this->translations, $this->router, $this->lang_config, $this->settings );
		$this->output_filter    = new OutputFilter( $this->router, $this->translations, $this->compat );
		$this->content          = new ContentTranslator( $this->settings, $this->translations, $this->translator );
		$this->elementor           = new ElementorTranslator( $this->settings, $this->translations, $this->translator, $this->router );
		$this->woocommerce         = new WooCommerceTranslator( $this->settings, $this->translations, $this->translator, $this->content, $this->router );
		$this->woocommerce_pricing = new WooCommercePricing( $this->settings, $this->router );
		$this->slug_router         = new SlugRouter( $this->settings, $this->translations, $this->router );
		$this->seo                 = new SeoTranslator( $this->settings, $this->translations, $this->translator, $this->router, $this->slug_router );
		$this->sitemap_engine      = new MultilingualSitemapEngine( $this->settings, $this->translations, $this->router );
		$this->gettext             = new GettextTranslator( $this->settings );
		$this->gettext_ai       = new GettextAiBatch( $this->gettext, $this->translator );
		$this->switcher         = new Switcher( $this->settings, $this->router );
		$this->live_editor      = new LiveEditor( $this );
		$this->telemetry        = new TelemetryClient( $this->settings );
		$this->privacy          = new Privacy( $this->translations );
		$this->admin_menu       = new AdminMenu( $this );
		$this->metabox          = new MetaBox( $this );
		$this->rest             = new RestController( $this );
		$this->site_health      = new SiteHealth( $this );
	}

	/**
	 * Singleton accessor.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Boot core infrastructure and register subsystems cleanly.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		// Auto-run versioned DB schema migrations after plugin upgrades.
		Schema::maybe_upgrade();

		// Boot multilingual URL router, translated URL slugs, locale switching, RTL, SEO hreflang & XML sitemaps early.
		$this->router->register_hooks();
		$this->slug_router->register_hooks();
		$this->seo->register_hooks();
		$this->sitemap_engine->register_hooks();
		add_action( 'admin_init', array( $this, 'maybe_backfill_unicode_slugs' ), 20 );

		// Boot frontend translation output filter and theme/plugin language config layers.
		$this->lang_config->register_hooks();
		$this->admin_texts->register_hooks();
		$this->output_filter->register_hooks();
		add_filter( 'mlbs_translatable_post_meta_keys', array( $this, 'merge_lang_config_post_meta_keys' ), 10, 1 );

		// Boot built-in ecosystem integrations (WooCommerce HPOS + Pricing, Elementor v3/v4 Atomic, Gettext .po/.mo).
		$this->elementor->register_hooks();
		$this->woocommerce->register_hooks();
		$this->woocommerce_pricing->register_hooks();
		$this->gettext->register_hooks();
		$this->register_integration_hooks();

		// Boot frontend switcher (block, shortcode, floating pill) and Live Visual Translator.
		$this->switcher->register_hooks();
		$this->live_editor->register_hooks();
		$this->telemetry->register_hooks();
		$this->privacy->register_hooks();

		// Boot WP Admin SPA menu, per-post MetaBox, Site Health diagnostics, and authenticated REST API.
		$this->admin_menu->register_hooks();
		$this->metabox->register_hooks();
		$this->site_health->register_hooks();
		$this->rest->register_hooks();

		// Support automatic activation for newly created Multisite sub-sites.
		if ( is_multisite() ) {
			add_action( 'wp_initialize_site', array( Activator::class, 'on_new_site' ), 20 );
		}

		// Daily 30-day translation log retention cleanup.
		add_action(
			'mlbs_prune_logs',
			function (): void {
				$this->logs->prune_older_than( 30 );
			}
		);

		add_action(
			'init',
			function (): void {
				Roles::maybe_sync( (array) $this->settings->get( 'translator_roles', array() ) );
			},
			5
		);

		// One-time batched migration: re-sanitize legacy stored translations containing embeds/forms/SVG via wp_kses_post().
		add_action(
			'init',
			function (): void {
				if ( function_exists( 'wp_installing' ) && wp_installing() ) {
					return;
				}
				$this->translations->maybe_run_legacy_html_migration();
			},
			20
		);

		add_action(
			'init',
			static function (): void {
				if ( get_option( 'mlbs_flush_rewrite_rules' ) ) {
					delete_option( 'mlbs_flush_rewrite_rules' );
					flush_rewrite_rules( false );
				}
			},
			99
		);

		// Register WP-CLI commands (`wp multibasa ...`) strictly inside WP-CLI contexts.
		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( '\WP_CLI' ) ) {
			\MultiBasa\Cli\MultiBasaCommand::register( $this );
		}

		/**
		 * Fires after MultiBasa core services finish booting.
		 *
		 * @param self $plugin MultiBasa plugin container instance.
		 */
		do_action( 'mlbs_booted', $this );
	}

	public function settings(): Settings {
		return $this->settings;
	}

	public function crypto(): Crypto {
		return $this->crypto;
	}

	public function translations(): TranslationRepo {
		return $this->translations;
	}

	public function glossary(): GlossaryRepo {
		return $this->glossary;
	}

	public function logs(): LogRepo {
		return $this->logs;
	}

	public function tokenizer(): HtmlTokenizer {
		return $this->tokenizer;
	}

	public function prompts(): PromptBuilder {
		return $this->prompts;
	}

	public function provider_factory(): ProviderFactory {
		return $this->provider_factory;
	}

	public function translator(): TranslationService {
		return $this->translator;
	}

	public function router(): Router {
		return $this->router;
	}

	public function compat(): CompatRegistry {
		return $this->compat;
	}

	public function lang_config(): LanguageConfigReader {
		return $this->lang_config;
	}

	public function admin_texts(): AdminTextTranslator {
		return $this->admin_texts;
	}

	/**
	 * Merge `wpml-config.xml` `<custom-field action="translate">` keys into translatable post meta keys,
	 * skipping `_`-prefixed internal keys and SEO plugin keys already managed by `SeoTranslator`.
	 *
	 * @param mixed $keys Existing meta key list.
	 * @return array<int, string>
	 */
	public function merge_lang_config_post_meta_keys( mixed $keys ): array {
		$list = is_array( $keys ) ? array_values( array_filter( array_map( 'strval', $keys ) ) ) : array();
		foreach ( $this->lang_config->get_custom_field_keys() as $cf_key ) {
			if ( '' === $cf_key || str_starts_with( $cf_key, '_' ) || str_starts_with( $cf_key, 'rank_math_' ) || str_contains( $cf_key, '*' ) ) {
				continue;
			}
			$list[] = $cf_key;
		}
		return array_values( array_unique( $list ) );
	}

	public function output(): OutputFilter {
		return $this->output_filter;
	}

	public function content(): ContentTranslator {
		return $this->content;
	}

	public function elementor(): ElementorTranslator {
		return $this->elementor;
	}

	public function woocommerce(): WooCommerceTranslator {
		return $this->woocommerce;
	}

	public function woocommerce_pricing(): WooCommercePricing {
		return $this->woocommerce_pricing;
	}

	public function slug_router(): SlugRouter {
		return $this->slug_router;
	}

	public function seo(): SeoTranslator {
		return $this->seo;
	}

	public function sitemap_engine(): MultilingualSitemapEngine {
		return $this->sitemap_engine;
	}

	public function gettext(): GettextTranslator {
		return $this->gettext;
	}

	public function gettext_ai(): GettextAiBatch {
		return $this->gettext_ai;
	}

	public function switcher(): Switcher {
		return $this->switcher;
	}

	public function telemetry(): TelemetryClient {
		return $this->telemetry;
	}

	public function site_health(): SiteHealth {
		return $this->site_health;
	}

	/**
	 * Register core integration bridge hooks for WooCommerce, Elementor, and Gettext.
	 */
	private function register_integration_hooks(): void {
		// Register Elementor Switcher Widget & assets.
		add_action( 'elementor/frontend/after_register_styles', array( $this->switcher, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this->switcher, 'register_assets' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_elementor_widget' ) );

		if ( $this->router->is_secondary_language() && ! is_admin() ) {
			add_filter( 'elementor/frontend/the_content', array( $this->output_filter, 'rewrite_internal_links_in_html' ), 99 );
			add_filter( 'elementor/frontend/the_content', array( $this->output_filter, 'filter_visual_strings_in_fragment' ), 999 );
		}

		// Core filters (priority 5 so companion add-ons can enrich cleanly at priority 10).
		add_filter( 'multibasa_should_filter_post_content', array( $this, 'filter_should_filter_post_content' ), 5, 2 );
		add_filter( 'multibasa_derived_excerpt_source', array( $this, 'filter_derived_excerpt_source' ), 5, 3 );
		add_filter( 'multibasa_post_locale_status', array( $this, 'filter_post_locale_status' ), 5, 3 );
		add_action( 'multibasa_before_reload_core_locale', array( $this, 'on_before_reload_core_locale' ), 5, 1 );
		add_filter( 'multibasa_translated_endpoints', array( $this, 'filter_translated_endpoints' ), 5, 1 );
		add_filter( 'multibasa_resolved_post_query_vars', array( $this, 'filter_resolved_post_query_vars' ), 5, 3 );
		add_action( 'multibasa_translate_post_extra', array( $this, 'on_translate_post_extra' ), 5, 5 );
		add_filter( 'multibasa_list_posts_query_args', array( $this, 'filter_list_posts_query_args' ), 5, 3 );
		add_filter( 'multibasa_list_posts_item', array( $this, 'filter_list_posts_item' ), 5, 3 );
		add_filter( 'multibasa_list_posts_response', array( $this, 'filter_list_posts_response' ), 5, 3 );
		add_filter( 'multibasa_post_editor_extra_fields', array( $this, 'filter_post_editor_extra_fields' ), 5, 3 );
		add_action( 'multibasa_save_manual_post_extra', array( $this, 'on_save_manual_post_extra' ), 5, 4 );
		add_filter( 'multibasa_live_editor_page_context', array( $this, 'filter_live_editor_page_context' ), 5, 2 );
		add_filter( 'multibasa_live_editor_queried_post_id', array( $this, 'filter_live_editor_queried_post_id' ), 5, 1 );
		add_filter( 'multibasa_live_editor_context_extra', array( $this, 'filter_live_editor_context_extra' ), 5, 3 );
		add_filter( 'multibasa_live_editor_save_extra', array( $this, 'filter_live_editor_save_extra' ), 5, 4 );
		add_filter( 'multibasa_admin_stats', array( $this, 'filter_admin_stats' ), 5, 1 );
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

	public function filter_should_filter_post_content( bool $should, int $post_id ): bool {
		if ( ! $should || $post_id <= 0 ) {
			return $should;
		}
		return 'builder' !== (string) get_post_meta( $post_id, '_elementor_edit_mode', true );
	}

	public function filter_derived_excerpt_source( string $source, int $post_id, string $locale ): string {
		if ( '' !== trim( $source ) || 'builder' !== (string) get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
			return $source;
		}
		$el_rows = $this->translations->get_for_object( 'elementor', $post_id, $locale );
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
	 * @param array{status: string, updated_at: ?string, is_manual: bool} $entry  Status entry.
	 * @param \WP_Post                                                   $post   Post object.
	 * @param string                                                     $locale Target locale.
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
		$el_hash = $this->translations->hash_text( $elementor_raw );
		$el_rows = $this->translations->get_for_object( 'elementor', $post_id, $locale );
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

	public function on_before_reload_core_locale( string $locale ): void {
		$override_mo = $this->gettext->get_override_file( 'default-' . $locale . '.mo' );
		if ( '' !== $override_mo ) {
			unload_textdomain( 'default' );
			load_textdomain( 'default', $override_mo, $locale );
		}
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

	public function on_translate_post_extra( int $post_id, string $target_locale, bool $overwrite_manual, \WP_Post $post, array $body = array() ): void {
		$all = $this->settings->all();
		if ( ! empty( $all['enable_woocommerce'] ) && 'product' === $post->post_type && class_exists( 'WooCommerce' ) ) {
			$this->woocommerce->translate_product_extras( $post_id, $target_locale, $overwrite_manual );
		}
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
		if ( taxonomy_exists( 'product_cat' ) && Roles::is_viewable_taxonomy( 'product_cat' ) ) {
			$product_cats = array();
			$raw_cats     = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
			if ( is_array( $raw_cats ) ) {
				foreach ( $raw_cats as $t ) {
					if ( $t instanceof \WP_Term && Roles::can_translate_term( (int) $t->term_id ) ) {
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
	 * Register per-language XML sitemap provider (`/wp-sitemap.xml` -> `/wp-sitemap-multibasa-{lang}-1.xml`).
	 */
	public function register_multilingual_sitemap(): void {
		$this->sitemap_engine->register_hooks();
	}

	/**
	 * Normalize legacy percent-encoded `%xx` slugs to clean UTF-8 once after upgrade.
	 */
	public function maybe_backfill_unicode_slugs(): void {
		if ( function_exists( 'wp_installing' ) && wp_installing() ) {
			return;
		}
		if ( '2' === (string) get_option( 'mlbs_slug_unicode_v2', '' ) ) {
			return;
		}
		$this->slug_router->normalize_and_backfill_unicode_slugs( ! empty( $this->settings->get( 'auto_translate_slugs', true ) ) );
		update_option( 'mlbs_slug_unicode_v2', '2', true );
	}

	/**
	 * @param array<string, mixed> $payload Editor payload.
	 * @return array<string, mixed>
	 */
	public function filter_post_editor_extra_fields( array $payload, \WP_Post $post, string $locale ): array {
		$pid                         = (int) $post->ID;
		$is_elementor                = 'builder' === (string) get_post_meta( $pid, '_elementor_edit_mode', true );
		$payload['is_elementor']     = $is_elementor;
		$payload['elementor_fields'] = $is_elementor ? $this->elementor->get_editor_fields( $pid, $locale ) : array();

		$post_rows = '' !== $locale ? $this->translations->get_for_object( 'post', $pid, $locale ) : array();
		$seo_rows  = '' !== $locale ? $this->translations->get_for_object( 'seo', $pid, $locale ) : array();
		$raw_slug  = rawurldecode( (string) $post->post_name );

		$raw_seo_title = (string) ( get_post_meta( $pid, '_yoast_wpseo_title', true )
			?: get_post_meta( $pid, 'rank_math_title', true )
			?: get_post_meta( $pid, '_aioseo_title', true )
			?: get_post_meta( $pid, '_seopress_titles_title', true )
			?: '' );
		$src_seo_title = SeoTranslator::resolve_seo_source_title( $raw_seo_title, (string) $post->post_title );
		$raw_meta_desc = (string) ( get_post_meta( $pid, '_yoast_wpseo_metadesc', true )
			?: get_post_meta( $pid, 'rank_math_description', true )
			?: get_post_meta( $pid, '_aioseo_description', true )
			?: get_post_meta( $pid, '_seopress_titles_desc', true )
			?: ( '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 24, '' ) ) );
		$src_meta_desc = SeoTranslator::trim_seo_length( wp_strip_all_tags( strip_shortcodes( $raw_meta_desc ) ), SeoTranslator::SEO_DESC_MAX_CHARS );
		$src_focus_kw  = trim(
			(string) ( get_post_meta( $pid, '_yoast_wpseo_focuskw', true )
				?: get_post_meta( $pid, 'rank_math_focus_keyword', true )
				?: '' )
		);

		$tr_slug       = (string) ( $post_rows['slug']['translated_text'] ?? '' );
		$tr_seo_title  = (string) ( $seo_rows['_mlbs_seo_title']['translated_text'] ?? $seo_rows['_yoast_wpseo_title']['translated_text'] ?? $seo_rows['rank_math_title']['translated_text'] ?? $seo_rows['_aioseo_title']['translated_text'] ?? $seo_rows['_seopress_titles_title']['translated_text'] ?? '' );
		$tr_meta_desc  = (string) ( $seo_rows['_mlbs_meta_desc']['translated_text'] ?? $seo_rows['_yoast_wpseo_metadesc']['translated_text'] ?? $seo_rows['rank_math_description']['translated_text'] ?? $seo_rows['_aioseo_description']['translated_text'] ?? $seo_rows['_seopress_titles_desc']['translated_text'] ?? '' );
		$tr_focus_kw   = (string) ( $seo_rows['_mlbs_focus_kw']['translated_text'] ?? $seo_rows['_yoast_wpseo_focuskw']['translated_text'] ?? $seo_rows['rank_math_focus_keyword']['translated_text'] ?? '' );

		$payload['source']             = is_array( $payload['source'] ?? null ) ? $payload['source'] : array();
		$payload['translations']       = is_array( $payload['translations'] ?? null ) ? $payload['translations'] : array();
		$payload['is_manual']          = is_array( $payload['is_manual'] ?? null ) ? $payload['is_manual'] : array();
		$payload['source']['slug']     = $raw_slug;
		$payload['source']['seo_title']        = $src_seo_title;
		$payload['source']['meta_description'] = $src_meta_desc;
		$payload['source']['focus_keyword']    = $src_focus_kw;

		$payload['translations']['slug']             = $tr_slug;
		$payload['translations']['seo_title']        = $tr_seo_title;
		$payload['translations']['meta_description'] = $tr_meta_desc;
		$payload['translations']['focus_keyword']    = $tr_focus_kw;

		$payload['is_manual']['slug']             = 1 === (int) ( $post_rows['slug']['is_manual'] ?? 0 );
		$payload['is_manual']['seo_title']        = 1 === (int) ( $seo_rows['_mlbs_seo_title']['is_manual'] ?? $seo_rows['_yoast_wpseo_title']['is_manual'] ?? 0 );
		$payload['is_manual']['meta_description'] = 1 === (int) ( $seo_rows['_mlbs_meta_desc']['is_manual'] ?? $seo_rows['_yoast_wpseo_metadesc']['is_manual'] ?? 0 );
		$payload['is_manual']['focus_keyword']    = 1 === (int) ( $seo_rows['_mlbs_focus_kw']['is_manual'] ?? $seo_rows['_yoast_wpseo_focuskw']['is_manual'] ?? 0 );

		$payload['seo'] = array(
			'slug'             => $tr_slug,
			'title'            => $tr_seo_title,
			'meta_description' => $tr_meta_desc,
			'focus_keyword'    => $tr_focus_kw,
		);

		$payload['extra_fields'] = array(
			array(
				'key'        => 'slug',
				'label'      => 'URL Slug',
				'multiline'  => false,
				'source'     => $raw_slug,
				'translated' => $tr_slug,
				'is_manual'  => $payload['is_manual']['slug'],
			),
			array(
				'key'        => 'seo_title',
				'label'      => 'SEO Title',
				'multiline'  => false,
				'source'     => $src_seo_title,
				'translated' => $tr_seo_title,
				'is_manual'  => $payload['is_manual']['seo_title'],
			),
			array(
				'key'        => 'meta_description',
				'label'      => 'Meta Description',
				'multiline'  => true,
				'source'     => $src_meta_desc,
				'translated' => $tr_meta_desc,
				'is_manual'  => $payload['is_manual']['meta_description'],
			),
			array(
				'key'        => 'focus_keyword',
				'label'      => 'Focus Keyword',
				'multiline'  => false,
				'source'     => $src_focus_kw,
				'translated' => $tr_focus_kw,
				'is_manual'  => $payload['is_manual']['focus_keyword'],
			),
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

		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return;
		}

		$tr_fields = is_array( $body['translations'] ?? null ) ? $body['translations'] : array();
		if ( array_key_exists( 'slug', $tr_fields ) || array_key_exists( 'slug', $body ) ) {
			$raw_slug   = (string) ( $tr_fields['slug'] ?? $body['slug'] ?? '' );
			$clean_slug = SlugRouter::sanitize_unicode_slug( $raw_slug );
			if ( '' === $clean_slug ) {
				$this->translations->delete_field_for_object( 'post', $post_id, 'slug', $locale );
			} else {
				$collision = $this->slug_router->find_object_by_slug( $clean_slug, $locale, 'post' );
				if ( null !== $collision && $collision !== $post_id ) {
					$clean_slug .= '-' . $post_id;
				}
				$this->translations->upsert(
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

		$seo_input = is_array( $body['seo'] ?? null ) ? $body['seo'] : array();
		$seo_map   = array(
			'seo_title'        => array(
				'val'      => $seo_input['title'] ?? $tr_fields['seo_title'] ?? null,
				'keys'     => array( '_mlbs_seo_title', '_yoast_wpseo_title', 'rank_math_title', '_aioseo_title', '_seopress_titles_title' ),
				'max_len'  => SeoTranslator::SEO_TITLE_MAX_CHARS,
				'is_desc'  => false,
				'src'      => SeoTranslator::resolve_seo_source_title(
					(string) ( get_post_meta( $post_id, '_yoast_wpseo_title', true )
						?: get_post_meta( $post_id, 'rank_math_title', true )
						?: get_post_meta( $post_id, '_aioseo_title', true )
						?: get_post_meta( $post_id, '_seopress_titles_title', true )
						?: '' ),
					(string) $post->post_title
				),
			),
			'meta_description' => array(
				'val'      => $seo_input['meta_description'] ?? $tr_fields['meta_description'] ?? null,
				'keys'     => array( '_mlbs_meta_desc', '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description', '_seopress_titles_desc' ),
				'max_len'  => SeoTranslator::SEO_DESC_MAX_CHARS,
				'is_desc'  => true,
				'src'      => (string) ( get_post_meta( $post_id, '_yoast_wpseo_metadesc', true )
					?: get_post_meta( $post_id, 'rank_math_description', true )
					?: get_post_meta( $post_id, '_aioseo_description', true )
					?: get_post_meta( $post_id, '_seopress_titles_desc', true )
					?: $post->post_excerpt
					?: wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 24, '' ) ),
			),
			'focus_keyword'    => array(
				'val'      => $seo_input['focus_keyword'] ?? $tr_fields['focus_keyword'] ?? null,
				'keys'     => array( '_mlbs_focus_kw', '_yoast_wpseo_focuskw', 'rank_math_focus_keyword' ),
				'max_len'  => 0,
				'is_desc'  => false,
				'src'      => (string) ( get_post_meta( $post_id, '_yoast_wpseo_focuskw', true )
					?: get_post_meta( $post_id, 'rank_math_focus_keyword', true )
					?: '' ),
			),
		);

		foreach ( $seo_map as $meta ) {
			if ( null === $meta['val'] ) {
				continue;
			}
			$clean = $meta['is_desc']
				? sanitize_textarea_field( (string) $meta['val'] )
				: sanitize_text_field( (string) $meta['val'] );
			if ( $meta['max_len'] > 0 && '' !== $clean ) {
				$clean = SeoTranslator::trim_seo_length( $clean, $meta['max_len'] );
			}
			foreach ( $meta['keys'] as $fk ) {
				if ( '' === trim( $clean ) ) {
					$this->translations->delete_field_for_object( 'seo', $post_id, $fk, $locale );
					continue;
				}
				$this->translations->upsert(
					array(
						'object_type'     => 'seo',
						'object_id'       => $post_id,
						'field_key'       => $fk,
						'source_locale'   => $source_locale,
						'target_locale'   => $locale,
						'source_text'     => '' !== trim( $meta['src'] ) ? $meta['src'] : $clean,
						'translated_text' => $clean,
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
	 * Enrich Live Visual Page Translator context with Elementor widget blocks.
	 *
	 * @param array<string, mixed> $extra Extra context bundle.
	 * @return array<string, mixed>
	 */
	public function filter_live_editor_context_extra( array $extra, int $post_id, string $locale ): array {
		if ( $post_id <= 0 ) {
			return $extra;
		}
		$is_elementor     = 'builder' === (string) get_post_meta( $post_id, '_elementor_edit_mode', true );
		$elementor_fields = $is_elementor ? $this->elementor->get_editor_fields( $post_id, $locale ) : array();

		if ( $is_elementor && ! empty( $elementor_fields ) ) {
			$post_fields = is_array( $extra['post_fields'] ?? null ) ? $extra['post_fields'] : array();
			$filtered    = array();
			foreach ( $post_fields as $pf ) {
				if ( 'post_content' === (string) ( $pf['key'] ?? '' ) ) {
					continue;
				}
				$filtered[] = $pf;
			}
			$extra['post_fields'] = $filtered;
		}

		$rev_entries = is_array( $extra['reverse_entries'] ?? null ) ? $extra['reverse_entries'] : array();
		foreach ( $elementor_fields as $ef ) {
			$tr_el  = (string) ( $ef['translated'] ?? '' );
			$src_el = (string) ( $ef['source'] ?? '' );
			if ( '' !== trim( $tr_el ) && '' !== trim( $src_el ) ) {
				$rev_entries[] = array(
					'source'     => html_entity_decode( trim( wp_strip_all_tags( $src_el ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
					'translated' => $tr_el,
					'kind'       => 'elementor',
					'object_id'  => $post_id,
					'field_key'  => (string) ( $ef['path'] ?? '' ),
					'is_manual'  => false,
					'is_global'  => false,
				);
			}
		}

		$extra_fields = is_array( $extra['extra_fields'] ?? null ) ? $extra['extra_fields'] : array();
		$post         = get_post( $post_id );
		if ( $post instanceof \WP_Post ) {
			$post_rows = $this->translations->get_for_object( 'post', $post_id, $locale );
			$seo_rows  = $this->translations->get_for_object( 'seo', $post_id, $locale );

			if ( ! empty( $this->settings->get( 'auto_translate_slugs', true ) ) && '' !== trim( (string) $post->post_name ) ) {
				$extra_fields[] = array(
					'kind'       => 'post_field',
					'key'        => 'slug',
					'label'      => 'URL Slug (UTF-8)',
					'multiline'  => false,
					'isSlug'     => true,
					'source'     => rawurldecode( (string) $post->post_name ),
					'translated' => (string) ( $post_rows['slug']['translated_text'] ?? '' ),
					'is_manual'  => 1 === (int) ( $post_rows['slug']['is_manual'] ?? 0 ),
				);
			}

			if ( ! empty( $this->settings->get( 'enable_seo', true ) ) ) {
				$raw_seo_title = (string) ( get_post_meta( $post_id, '_yoast_wpseo_title', true )
					?: get_post_meta( $post_id, 'rank_math_title', true )
					?: get_post_meta( $post_id, '_aioseo_title', true )
					?: get_post_meta( $post_id, '_seopress_titles_title', true )
					?: '' );
				$src_title     = SeoTranslator::resolve_seo_source_title( $raw_seo_title, (string) $post->post_title );
				$raw_desc      = (string) ( get_post_meta( $post_id, '_yoast_wpseo_metadesc', true )
					?: get_post_meta( $post_id, 'rank_math_description', true )
					?: get_post_meta( $post_id, '_aioseo_description', true )
					?: get_post_meta( $post_id, '_seopress_titles_desc', true )
					?: ( '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 24, '' ) ) );
				$src_desc      = SeoTranslator::trim_seo_length( html_entity_decode( wp_strip_all_tags( strip_shortcodes( $raw_desc ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), SeoTranslator::SEO_DESC_MAX_CHARS );
				$src_kw        = trim( (string) ( get_post_meta( $post_id, '_yoast_wpseo_focuskw', true ) ?: get_post_meta( $post_id, 'rank_math_focus_keyword', true ) ?: '' ) );

				$tr_title = (string) ( $seo_rows['_mlbs_seo_title']['translated_text'] ?? $seo_rows['_yoast_wpseo_title']['translated_text'] ?? $seo_rows['rank_math_title']['translated_text'] ?? $seo_rows['_aioseo_title']['translated_text'] ?? $seo_rows['_seopress_titles_title']['translated_text'] ?? '' );
				$tr_desc  = (string) ( $seo_rows['_mlbs_meta_desc']['translated_text'] ?? $seo_rows['_yoast_wpseo_metadesc']['translated_text'] ?? $seo_rows['rank_math_description']['translated_text'] ?? $seo_rows['_aioseo_description']['translated_text'] ?? $seo_rows['_seopress_titles_desc']['translated_text'] ?? '' );
				$tr_kw    = (string) ( $seo_rows['_mlbs_focus_kw']['translated_text'] ?? $seo_rows['_yoast_wpseo_focuskw']['translated_text'] ?? $seo_rows['rank_math_focus_keyword']['translated_text'] ?? '' );

				$extra_fields[] = array(
					'kind'       => 'seo',
					'key'        => 'seo_title',
					'label'      => 'SEO Title',
					'multiline'  => false,
					'source'     => $src_title,
					'translated' => $tr_title,
					'is_manual'  => 1 === (int) ( $seo_rows['_mlbs_seo_title']['is_manual'] ?? $seo_rows['_yoast_wpseo_title']['is_manual'] ?? 0 ),
				);
				$extra_fields[] = array(
					'kind'       => 'seo',
					'key'        => 'meta_description',
					'label'      => 'SEO Meta Description',
					'multiline'  => true,
					'source'     => $src_desc,
					'translated' => $tr_desc,
					'is_manual'  => 1 === (int) ( $seo_rows['_mlbs_meta_desc']['is_manual'] ?? $seo_rows['_yoast_wpseo_metadesc']['is_manual'] ?? 0 ),
				);
				if ( '' !== $src_kw || '' !== $tr_kw ) {
					$extra_fields[] = array(
						'kind'       => 'seo',
						'key'        => 'focus_keyword',
						'label'      => 'Focus Keyword',
						'multiline'  => false,
						'source'     => $src_kw,
						'translated' => $tr_kw,
						'is_manual'  => 1 === (int) ( $seo_rows['_mlbs_focus_kw']['is_manual'] ?? $seo_rows['_yoast_wpseo_focuskw']['is_manual'] ?? 0 ),
					);
				}

				if ( '' !== trim( $tr_title ) && '' !== trim( $src_title ) ) {
					$rev_entries[] = array(
						'source'     => $src_title,
						'translated' => $tr_title,
						'kind'       => 'seo',
						'object_id'  => $post_id,
						'field_key'  => 'seo_title',
						'is_manual'  => 1 === (int) ( $seo_rows['_mlbs_seo_title']['is_manual'] ?? 0 ),
						'is_global'  => false,
					);
				}
				if ( '' !== trim( $tr_desc ) && '' !== trim( $src_desc ) ) {
					$rev_entries[] = array(
						'source'     => $src_desc,
						'translated' => $tr_desc,
						'kind'       => 'seo',
						'object_id'  => $post_id,
						'field_key'  => 'meta_description',
						'is_manual'  => 1 === (int) ( $seo_rows['_mlbs_meta_desc']['is_manual'] ?? 0 ),
						'is_global'  => false,
					);
				}
			}
		}

		$extra['elementor_fields'] = $elementor_fields;
		$extra['extra_fields']     = $extra_fields;
		$extra['reverse_entries']  = $rev_entries;
		return $extra;
	}

	/**
	 * Handle Elementor widget text saves inside Live Visual Page Translator.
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

		if ( 'elementor' === $kind ) {
			if ( $target_id <= 0 || '' === $field_key ) {
				return $response;
			}
			if ( ! Roles::can_translate_post( $target_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Akses ditolak.' ), 403 );
			}
			$is_html = (bool) preg_match( '/<\/?[a-z][^>]*>/i', $source_text );
			$clean   = '' === trim( $translated )
				? ''
				: ( $is_html ? wp_kses_post( $translated ) : sanitize_textarea_field( $translated ) );
			$this->elementor->save_manual_fields( $target_id, $locale, array( $field_key => $clean ) );
			return rest_ensure_response(
				array(
					'ok'              => true,
					'translated_text' => $clean,
					'deleted'         => '' === trim( $clean ),
				)
			);
		}

		if ( 'post_field' === $kind && 'slug' === $field_key ) {
			if ( $target_id <= 0 ) {
				return $response;
			}
			if ( ! Roles::can_translate_post( $target_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah slug konten ini.' ), 403 );
			}
			$clean = SlugRouter::sanitize_unicode_slug( $translated );
			if ( '' === $clean ) {
				$this->translations->delete_field_for_object( 'post', $target_id, 'slug', $locale );
				return rest_ensure_response(
					array(
						'ok'              => true,
						'translated_text' => '',
						'deleted'         => true,
					)
				);
			}
			$collision = $this->slug_router->find_object_by_slug( $clean, $locale, 'post' );
			if ( null !== $collision && $collision !== $target_id ) {
				$clean .= '-' . $target_id;
			}
			$post = get_post( $target_id );
			$src  = $post instanceof \WP_Post ? (string) $post->post_name : $source_text;
			$this->translations->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $target_id,
					'field_key'       => 'slug',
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

		if ( 'seo' === $kind ) {
			if ( $target_id <= 0 || '' === $field_key ) {
				return $response;
			}
			if ( ! Roles::can_translate_post( $target_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit SEO konten ini.' ), 403 );
			}
			$alias_map = array(
				'_mlbs_seo_title'        => 'seo_title',
				'_yoast_wpseo_title'     => 'seo_title',
				'rank_math_title'        => 'seo_title',
				'_aioseo_title'          => 'seo_title',
				'_seopress_titles_title' => 'seo_title',
				'_mlbs_meta_desc'        => 'meta_description',
				'_yoast_wpseo_metadesc'  => 'meta_description',
				'rank_math_description'  => 'meta_description',
				'_aioseo_description'    => 'meta_description',
				'_seopress_titles_desc'  => 'meta_description',
				'_mlbs_focus_kw'         => 'focus_keyword',
				'_yoast_wpseo_focuskw'   => 'focus_keyword',
				'rank_math_focus_keyword' => 'focus_keyword',
			);
			$norm_key  = $alias_map[ $field_key ] ?? $field_key;
			$clean     = 'meta_description' === $norm_key ? sanitize_textarea_field( $translated ) : sanitize_text_field( $translated );
			$max_len   = match ( $norm_key ) {
				'seo_title'        => SeoTranslator::SEO_TITLE_MAX_CHARS,
				'meta_description' => SeoTranslator::SEO_DESC_MAX_CHARS,
				default            => 0,
			};
			if ( $max_len > 0 && '' !== $clean ) {
				$clean = SeoTranslator::trim_seo_length( $clean, $max_len );
			}
			$key_map = array(
				'seo_title'        => array( '_mlbs_seo_title', '_yoast_wpseo_title', 'rank_math_title', '_aioseo_title', '_seopress_titles_title' ),
				'meta_description' => array( '_mlbs_meta_desc', '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description', '_seopress_titles_desc' ),
				'focus_keyword'    => array( '_mlbs_focus_kw', '_yoast_wpseo_focuskw', 'rank_math_focus_keyword' ),
			);
			$keys    = $key_map[ $norm_key ] ?? null;
			if ( null === $keys ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Kolom SEO tidak valid.' ), 400 );
			}
			$auth_source = $source_text;
			$post_obj    = get_post( $target_id );
			if ( $post_obj instanceof \WP_Post ) {
				if ( 'seo_title' === $norm_key ) {
					$raw_t       = (string) ( get_post_meta( $target_id, '_yoast_wpseo_title', true )
						?: get_post_meta( $target_id, 'rank_math_title', true )
						?: get_post_meta( $target_id, '_aioseo_title', true )
						?: get_post_meta( $target_id, '_seopress_titles_title', true )
						?: '' );
					$auth_source = SeoTranslator::resolve_seo_source_title( $raw_t, (string) $post_obj->post_title );
				} elseif ( 'meta_description' === $norm_key ) {
					$raw_d       = (string) ( get_post_meta( $target_id, '_yoast_wpseo_metadesc', true )
						?: get_post_meta( $target_id, 'rank_math_description', true )
						?: get_post_meta( $target_id, '_aioseo_description', true )
						?: get_post_meta( $target_id, '_seopress_titles_desc', true )
						?: ( '' !== trim( (string) $post_obj->post_excerpt ) ? $post_obj->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post_obj->post_content ) ), 24, '' ) ) );
					$auth_source = SeoTranslator::trim_seo_length( html_entity_decode( wp_strip_all_tags( strip_shortcodes( $raw_d ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), SeoTranslator::SEO_DESC_MAX_CHARS );
				} elseif ( 'focus_keyword' === $norm_key ) {
					$auth_source = trim( (string) ( get_post_meta( $target_id, '_yoast_wpseo_focuskw', true ) ?: get_post_meta( $target_id, 'rank_math_focus_keyword', true ) ?: '' ) );
				}
			}
			$deleted = '' === trim( $clean );
			foreach ( $keys as $fk ) {
				if ( $deleted ) {
					$this->translations->delete_field_for_object( 'seo', $target_id, $fk, $locale );
					continue;
				}
				$this->translations->upsert(
					array(
						'object_type'     => 'seo',
						'object_id'       => $target_id,
						'field_key'       => $fk,
						'source_locale'   => $source_locale,
						'target_locale'   => $locale,
						'source_text'     => '' !== trim( $auth_source ) ? $auth_source : $clean,
						'translated_text' => $clean,
						'status'          => 'published',
						'is_manual'       => 1,
						'provider'        => 'manual',
					),
					true
				);
			}
			return rest_ensure_response(
				array(
					'ok'              => true,
					'translated_text' => $clean,
					'deleted'         => $deleted,
				)
			);
		}

		return $response;
	}

	/**
	 * @param array<string, mixed> $stats Dashboard stats payload.
	 * @return array<string, mixed>
	 */
	public function filter_admin_stats( array $stats ): array {
		$stats['woocommerce'] = class_exists( 'WooCommerce' );
		$stats['elementor']   = defined( 'ELEMENTOR_VERSION' );
		return $stats;
	}
}
