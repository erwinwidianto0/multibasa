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
use MultiBasa\Database\AnalyticsRepo;
use MultiBasa\Database\GlossaryRepo;
use MultiBasa\Database\JobRepo;
use MultiBasa\Database\LogRepo;
use MultiBasa\Database\Schema;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Engine\HtmlTokenizer;
use MultiBasa\Engine\PromptBuilder;
use MultiBasa\Engine\QueueWorker;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\AnalyticsTracker;
use MultiBasa\Frontend\LiveEditor;
use MultiBasa\Frontend\OutputFilter;
use MultiBasa\Frontend\Router;
use MultiBasa\Frontend\Switcher;
use MultiBasa\Integrations\ContentTranslator;
use MultiBasa\Integrations\ElementorTranslator;
use MultiBasa\Integrations\GettextAiBatch;
use MultiBasa\Integrations\GettextTranslator;
use MultiBasa\Integrations\SeoTranslator;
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
	private JobRepo $jobs;
	private LogRepo $logs;
	private AnalyticsRepo $analytics;
	private HtmlTokenizer $tokenizer;
	private PromptBuilder $prompts;
	private ProviderFactory $provider_factory;
	private TranslationService $translator;
	private QueueWorker $queue;
	private Router $router;
	private OutputFilter $output_filter;
	private ContentTranslator $content;
	private GettextTranslator $gettext;
	private ElementorTranslator $elementor;
	private WooCommerceTranslator $woocommerce;
	private SeoTranslator $seo;
	private GettextAiBatch $gettext_ai;
	private Switcher $switcher;
	private LiveEditor $live_editor;
	private AnalyticsTracker $analytics_tracker;
	private TelemetryClient $telemetry;
	private AdminMenu $admin_menu;
	private MetaBox $metabox;
	private RestController $rest;
	private SiteHealth $site_health;

	private function __construct() {
		$this->settings         = new Settings();
		$this->crypto           = new Crypto();
		$this->translations     = new TranslationRepo();
		$this->glossary         = new GlossaryRepo();
		$this->jobs             = new JobRepo();
		$this->logs             = new LogRepo();
		$this->analytics        = new AnalyticsRepo();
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
		$this->queue            = new QueueWorker( $this->jobs );
		$this->router           = new Router( $this->settings, $this->translations );
		$this->output_filter    = new OutputFilter( $this->router, $this->translations );
		$this->content          = new ContentTranslator( $this->settings, $this->translations, $this->translator );
		$this->gettext          = new GettextTranslator( $this->settings );
		$this->elementor        = new ElementorTranslator( $this->settings, $this->translations, $this->translator, $this->router );
		$this->woocommerce      = new WooCommerceTranslator( $this->settings, $this->translations, $this->translator, $this->content, $this->router );
		$this->seo              = new SeoTranslator( $this->settings, $this->translations, $this->translator, $this->router );
		$this->gettext_ai       = new GettextAiBatch( $this->gettext, $this->translator );
		$this->switcher          = new Switcher( $this->settings, $this->router );
		$this->live_editor       = new LiveEditor( $this );
		$this->analytics_tracker = new AnalyticsTracker( $this->settings, $this->router, $this->analytics );
		$this->telemetry         = new TelemetryClient( $this->settings );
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

		// Auto-run versioned DB schema migrations after 1-click plugin updates.
		Schema::maybe_upgrade();

		// One-time safe normalization: decode legacy `%xx` slugs to clean UTF-8 & backfill missing slugs from translated titles.
		if ( function_exists( 'get_option' ) && ! get_option( 'mlbs_slug_unicode_v2' ) ) {
			$this->translations->normalize_and_backfill_unicode_slugs( ! empty( $this->settings->get( 'auto_translate_slugs', true ) ) );
			update_option( 'mlbs_slug_unicode_v2', 1, false );
		}

		// Boot multilingual URL router, locale switching, RTL & SEO hreflang early.
		$this->router->register_hooks();

		// Boot frontend translation output filter (no-op on default language).
		$this->output_filter->register_hooks();

		// Boot theme/plugin .mo/.l10n.php override hooks.
		$this->gettext->register_hooks();

		// Boot frontend switcher (block, shortcode, floating pill), Live Visual Translator & opt-in local analytics.
		$this->switcher->register_hooks();
		$this->live_editor->register_hooks();
		$this->analytics_tracker->register_hooks();
		$this->telemetry->register_hooks();

		// Boot WP Admin SPA menu, per-post MetaBox, Site Health diagnostics, and authenticated REST API.
		$this->admin_menu->register_hooks();
		$this->metabox->register_hooks();
		$this->site_health->register_hooks();
		$this->rest->register_hooks();

		// Boot asynchronous queue worker & all translation integrations (available in Free & Pro).
		$this->queue->register_hooks();
		$this->content->register_queue_handlers( $this->queue );
		$this->content->register_auto_translate_hooks( $this->queue );
		$this->elementor->register_hooks();
		$this->woocommerce->register_hooks( $this->queue );
		$this->seo->register_hooks();
		$this->seo->register_queue_handlers( $this->queue );
		$this->gettext_ai->register_queue_handler( $this->queue );

		// Support automatic activation for newly created Multisite sub-sites.
		if ( is_multisite() ) {
			add_action( 'wp_initialize_site', array( Activator::class, 'on_new_site' ), 20 );
		}

		// Daily 30-day log & configured-window analytics retention cleanup.
		add_action(
			'mlbs_prune_logs',
			function (): void {
				$this->logs->prune_older_than( 30 );
				$retention = (int) $this->settings->get( 'analytics_retention_days', 90 );
				$this->analytics->prune_older_than( $retention );
			}
		);

		// Deferred rewrite rule flush on 'init' after activation or routing settings change.
		add_action(
			'init',
			function (): void {
				Roles::maybe_sync( (array) $this->settings->get( 'translator_roles', array() ) );
			},
			5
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

		// Boot Pro extension module when present (stripped automatically from Free WP.org builds).
		if ( class_exists( '\MultiBasa\Pro\Bootstrap' ) ) {
			\MultiBasa\Pro\Bootstrap::instance( $this )->boot();
		}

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

	public function jobs(): JobRepo {
		return $this->jobs;
	}

	public function logs(): LogRepo {
		return $this->logs;
	}

	public function analytics(): AnalyticsRepo {
		return $this->analytics;
	}

	public function analytics_tracker(): AnalyticsTracker {
		return $this->analytics_tracker;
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

	public function queue(): QueueWorker {
		return $this->queue;
	}

	public function router(): Router {
		return $this->router;
	}

	public function content(): ContentTranslator {
		return $this->content;
	}

	public function gettext(): GettextTranslator {
		return $this->gettext;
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
	 * True ONLY when a verified Pro license is currently activated on this site.
	 * Unlicensed installations (even with Pro files present) run in Free Edition mode.
	 */
	public function is_pro_licensed( ?string $feature = null ): bool {
		if ( ! class_exists( '\MultiBasa\Pro\Bootstrap' ) ) {
			return false;
		}
		return \MultiBasa\Pro\Bootstrap::instance( $this )->license()->is_active( $feature );
	}

	/**
	 * Maximum allowed target languages (excluding default site language).
	 * Free / unlicensed mode = 1 target language (default + 1 switcher language); Pro active = 0 (unlimited).
	 */
	public function max_target_locales(): int {
		return $this->is_pro_licensed() ? 0 : 1;
	}
}
