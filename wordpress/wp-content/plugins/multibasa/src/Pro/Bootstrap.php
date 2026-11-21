<?php
/**
 * Pro Extension Bootstrap (lives strictly inside src/Pro/ — stripped from WP.org Free builds).
 *
 * @package MultiBasa\Pro
 */

declare(strict_types=1);

namespace MultiBasa\Pro;

use MultiBasa\Core\Plugin;
use MultiBasa\Pro\Integrations\ElementorTranslator;
use MultiBasa\Pro\Integrations\GettextAiBatch;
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
	private ElementorTranslator $elementor;
	private WooCommerceTranslator $woocommerce;
	private SeoTranslator $seo;
	private GettextAiBatch $gettext_ai;

	private function __construct( Plugin $plugin ) {
		$this->plugin      = $plugin;
		$this->license     = new LicenseClient( $plugin->crypto() );
		$this->updater     = new SelfHostedUpdater( $this->license );
		$this->elementor   = new ElementorTranslator(
			$plugin->settings(),
			$plugin->translations(),
			$plugin->translator(),
			$plugin->router(),
			$this->license
		);
		$this->woocommerce = new WooCommerceTranslator(
			$plugin->settings(),
			$plugin->translations(),
			$plugin->translator(),
			$plugin->content(),
			$plugin->router(),
			$this->license
		);
		$this->seo         = new SeoTranslator(
			$plugin->settings(),
			$plugin->translations(),
			$plugin->translator(),
			$plugin->router(),
			$this->license
		);
		$this->gettext_ai  = new GettextAiBatch(
			$plugin->gettext(),
			$plugin->translator()
		);
	}

	public static function instance( Plugin $plugin ): self {
		if ( null === self::$instance ) {
			self::$instance = new self( $plugin );
		}
		return self::$instance;
	}

	/**
	 * Boot Pro integrations, license daily check, and 1-click Pro auto-updater cleanly.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		// Schedule daily non-blocking license validation.
		if ( ! wp_next_scheduled( 'mlbs_daily_license_check' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'mlbs_daily_license_check' );
		}
		add_action(
			'mlbs_daily_license_check',
			function (): void {
				$this->license->validate( false );
			}
		);

		$this->updater->register_hooks();
		$this->elementor->register_hooks();
		$this->woocommerce->register_hooks( $this->plugin->queue() );
		$this->seo->register_hooks();
		$this->gettext_ai->register_queue_handler( $this->plugin->queue() );

		do_action( 'mlbs_pro_booted', $this );
	}

	public function license(): LicenseClient {
		return $this->license;
	}

	public function updater(): SelfHostedUpdater {
		return $this->updater;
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
}
