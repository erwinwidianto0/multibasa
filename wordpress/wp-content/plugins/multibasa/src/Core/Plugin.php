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
	private Switcher $switcher;
	private LiveEditor $live_editor;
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
		$this->switcher         = new Switcher( $this->settings, $this->router );
		$this->live_editor      = new LiveEditor( $this );
		$this->telemetry        = new TelemetryClient( $this->settings );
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

		// Boot multilingual URL router, locale switching, RTL & SEO hreflang early.
		$this->router->register_hooks();

		// Boot frontend translation output filter (no-op on default language).
		$this->output_filter->register_hooks();

		// Boot frontend switcher (block, shortcode, floating pill) and Live Visual Translator.
		$this->switcher->register_hooks();
		$this->live_editor->register_hooks();
		$this->telemetry->register_hooks();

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

	public function content(): ContentTranslator {
		return $this->content;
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
}
