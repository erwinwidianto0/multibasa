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
use MultiBasa\Engine\HtmlTokenizer;
use MultiBasa\Engine\PromptBuilder;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\LiveEditor;
use MultiBasa\Frontend\OutputFilter;
use MultiBasa\Frontend\Router;
use MultiBasa\Frontend\Switcher;
use MultiBasa\Integrations\ContentTranslator;
use MultiBasa\Integrations\ElementorSwitcherWidget;
use MultiBasa\Integrations\ElementorTranslator;
use MultiBasa\Integrations\GettextAiBatch;
use MultiBasa\Integrations\GettextTranslator;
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
	private Router $router;
	private OutputFilter $output_filter;
	private ContentTranslator $content;
	private ElementorTranslator $elementor;
	private WooCommerceTranslator $woocommerce;
	private WooCommercePricing $woocommerce_pricing;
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
		$this->router           = new Router( $this->settings, $this->translations );
		$this->output_filter    = new OutputFilter( $this->router, $this->translations );
		$this->content          = new ContentTranslator( $this->settings, $this->translations, $this->translator );
		$this->elementor           = new ElementorTranslator( $this->settings, $this->translations, $this->translator, $this->router );
		$this->woocommerce         = new WooCommerceTranslator( $this->settings, $this->translations, $this->translator, $this->content, $this->router );
		$this->woocommerce_pricing = new WooCommercePricing( $this->settings, $this->router );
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

		// Boot multilingual URL router, locale switching, RTL & SEO hreflang early.
		$this->router->register_hooks();

		// Boot frontend translation output filter (no-op on default language).
		$this->output_filter->register_hooks();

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
	 * @param array<string, mixed> $payload Editor payload.
	 * @return array<string, mixed>
	 */
	public function filter_post_editor_extra_fields( array $payload, \WP_Post $post, string $locale ): array {
		$pid                         = (int) $post->ID;
		$is_elementor                = 'builder' === (string) get_post_meta( $pid, '_elementor_edit_mode', true );
		$payload['is_elementor']     = $is_elementor;
		$payload['elementor_fields'] = $is_elementor ? $this->elementor->get_editor_fields( $pid, $locale ) : array();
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

		$extra['elementor_fields'] = $elementor_fields;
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
		if ( $response instanceof \WP_REST_Response || 'elementor' !== $kind ) {
			return $response;
		}
		$locale     = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$post_id    = absint( $body['post_id'] ?? 0 );
		$object_id  = absint( $body['object_id'] ?? $post_id );
		$target_id  = $object_id > 0 ? $object_id : $post_id;
		$field_key  = sanitize_text_field( (string) ( $body['field_key'] ?? '' ) );
		$translated = (string) ( $body['translated_text'] ?? '' );

		if ( $target_id <= 0 || '' === $field_key ) {
			return $response;
		}
		if ( ! Roles::can_translate_post( $target_id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Akses ditolak.' ), 403 );
		}
		$clean = wp_kses_post( $translated );
		$this->elementor->save_manual_fields( $target_id, $locale, array( $field_key => $clean ) );
		return rest_ensure_response( array( 'ok' => true, 'translated_text' => $clean ) );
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
