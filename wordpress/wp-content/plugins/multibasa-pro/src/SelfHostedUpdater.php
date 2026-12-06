<?php
/**
 * Pro Module: Customer Portal Release Metadata Helper.
 *
 * WordPress.org Guideline #8 compliance: this companion add-on NEVER injects external
 * package URLs into WordPress Core plugin updater transients (`pre_set_site_transient_update_plugins`,
 * `update_plugins_*`, or `plugins_api`). Pro updates are downloaded manually by licensed
 * customers from https://multibasa.com/dashboard and uploaded via Plugins -> Add New -> Upload Plugin.
 *
 * @package MultiBasa\Pro
 */

declare(strict_types=1);

namespace MultiBasa\Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SelfHostedUpdater {

	private LicenseClient $license;

	public function __construct( LicenseClient $license, ?string $plugin_basename = null ) {
		unset( $plugin_basename );
		$this->license = $license;
	}

	/**
	 * No-op hook registrar: native WordPress auto-updater hooks are intentionally disabled.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		// Intentionally empty: Pro package downloads happen exclusively via Customer Portal.
	}

	/**
	 * Fetch read-only release version metadata from Laravel `/api/v1/releases/check`.
	 *
	 * @param bool $force Bypass transient cache.
	 * @return array<string, mixed>
	 */
	public function fetch_release_info( bool $force = false ): array {
		$cache_key = 'mlbs_rel_meta_' . md5( $this->license->get_plugin_slug() . '|' . $this->license->get_current_version() );

		if ( ! $force ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$data = $this->license->post_json(
			'/api/v1/releases/check',
			array(
				'plugin_slug'     => $this->license->get_plugin_slug(),
				'current_version' => $this->license->get_current_version(),
			)
		);

		if ( ! empty( $data['ok'] ) && ! empty( $data['new_version'] ) ) {
			$sanitized = array(
				'ok'           => true,
				'slug'         => sanitize_key( (string) ( $data['slug'] ?? 'multibasa-pro' ) ),
				'new_version'  => sanitize_text_field( (string) $data['new_version'] ),
				'requires'     => sanitize_text_field( (string) ( $data['requires'] ?? '6.4' ) ),
				'tested'       => sanitize_text_field( (string) ( $data['tested'] ?? '7.1' ) ),
				'requires_php' => sanitize_text_field( (string) ( $data['requires_php'] ?? '8.0' ) ),
				'last_updated' => sanitize_text_field( (string) ( $data['last_updated'] ?? '' ) ),
				'portal_url'   => esc_url_raw( $this->license->get_api_base_url() . '/dashboard' ),
			);
			set_transient( $cache_key, $sanitized, 6 * HOUR_IN_SECONDS );
			return $sanitized;
		}

		return array();
	}
}
