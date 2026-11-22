<?php
/**
 * Pro Extension Bootstrap (lives strictly inside src/Pro/ — stripped from WP.org Free builds).
 *
 * Powers Pro License activation/validation (unlocking Unlimited Target Languages & Agency White-Label)
 * and 1-click self-hosted Pro auto-updates. All core translation integrations (WooCommerce, Elementor,
 * SEO, Gettext AI) live in src/Integrations/ and work in both Free (max 1 target language) and Pro.
 *
 * @package MultiBasa\Pro
 */

declare(strict_types=1);

namespace MultiBasa\Pro;

use MultiBasa\Core\Plugin;
use MultiBasa\Integrations\ElementorTranslator;
use MultiBasa\Integrations\GettextAiBatch;
use MultiBasa\Integrations\SeoTranslator;
use MultiBasa\Integrations\WooCommerceTranslator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Bootstrap {

	private static ?self $instance = null;
	private Plugin $plugin;
	private bool $booted = false;

	private LicenseClient $license;
	private SelfHostedUpdater $updater;

	private function __construct( Plugin $plugin ) {
		$this->plugin  = $plugin;
		$this->license = new LicenseClient( $plugin->crypto() );
		$this->updater = new SelfHostedUpdater( $this->license );
	}

	public static function instance( Plugin $plugin ): self {
		if ( null === self::$instance ) {
			self::$instance = new self( $plugin );
		}
		return self::$instance;
	}

	/**
	 * Boot Pro license daily validation and 1-click Pro auto-updater cleanly.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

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

		do_action( 'mlbs_pro_booted', $this );
	}

	public function license(): LicenseClient {
		return $this->license;
	}

	public function updater(): SelfHostedUpdater {
		return $this->updater;
	}

	public function elementor(): ElementorTranslator {
		return $this->plugin->elementor();
	}

	public function woocommerce(): WooCommerceTranslator {
		return $this->plugin->woocommerce();
	}

	public function seo(): SeoTranslator {
		return $this->plugin->seo();
	}

	public function gettext_ai(): GettextAiBatch {
		return $this->plugin->gettext_ai();
	}
}
