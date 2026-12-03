<?php
/**
 * Pro Module: 1-Click WordPress Self-Hosted Auto-Updater.
 *
 * Lives strictly inside src/Pro/. Queries POST /api/v1/releases/check on the Laravel
 * License Server and hooks `pre_set_site_transient_update_plugins` + `plugins_api`
 * so customers get native 1-click Pro updates and changelog modals in WP Admin.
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
	private string $plugin_basename;

	public function __construct( LicenseClient $license, ?string $plugin_basename = null ) {
		$this->license         = $license;
		$this->plugin_basename = $plugin_basename ?? ( defined( 'MLBS_PRO_BASENAME' ) ? (string) MLBS_PRO_BASENAME : 'multibasa-pro/multibasa-pro.php' );
	}

	/**
	 * Register WordPress update transient & plugin details modal hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject_update' ), 20, 1 );
		add_filter( 'plugins_api', array( $this, 'plugin_info_modal' ), 20, 3 );
	}

	/**
	 * Inject new Pro version + temporary signed download URL into WP update transient.
	 *
	 * @param mixed $transient Update plugins transient object.
	 * @return mixed
	 */
	public function inject_update( mixed $transient ): mixed {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$info = $this->fetch_release_info();
		if (
			! empty( $info['new_version'] ) &&
			version_compare( (string) $info['new_version'], $this->license->get_current_version(), '>' )
		) {
			$transient->response[ $this->plugin_basename ] = (object) array(
				'slug'         => $this->license->get_plugin_slug(),
				'plugin'       => $this->plugin_basename,
				'new_version'  => (string) $info['new_version'],
				'url'          => $this->license->get_api_base_url(),
				'package'      => (string) ( $info['download_url'] ?? '' ),
				'requires'     => (string) ( $info['requires'] ?? '6.4' ),
				'tested'       => (string) ( $info['tested'] ?? '7.1' ),
				'requires_php' => (string) ( $info['requires_php'] ?? '8.0' ),
			);
		}

		return $transient;
	}

	/**
	 * Power the native WordPress "View version X.Y.Z details" modal popup.
	 *
	 * @param mixed  $result Existing API result.
	 * @param string $action Requested action.
	 * @param object $args   Request arguments.
	 * @return mixed
	 */
	public function plugin_info_modal( mixed $result, string $action, object $args ): mixed {
		if ( 'plugin_information' !== $action || (string) ( $args->slug ?? '' ) !== $this->license->get_plugin_slug() ) {
			return $result;
		}

		$info = $this->fetch_release_info();
		if ( empty( $info['new_version'] ) ) {
			return $result;
		}

		return (object) array(
			'name'          => 'MultiBasa Pro',
			'slug'          => $this->license->get_plugin_slug(),
			'version'       => (string) $info['new_version'],
			'author'        => '<a href="' . esc_url( $this->license->get_api_base_url() ) . '">MultiBasa</a>',
			'homepage'      => $this->license->get_api_base_url(),
			'requires'      => (string) ( $info['requires'] ?? '6.4' ),
			'tested'        => (string) ( $info['tested'] ?? '7.1' ),
			'requires_php'  => (string) ( $info['requires_php'] ?? '8.0' ),
			'last_updated'  => (string) ( $info['last_updated'] ?? '' ),
			'download_link' => (string) ( $info['download_url'] ?? '' ),
			'sections'      => is_array( $info['sections'] ?? null ) ? $info['sections'] : array(),
		);
	}

	/**
	 * Query POST /api/v1/releases/check (cached 5 minutes so 10-minute signed URLs stay fresh).
	 *
	 * @param bool $force Bypass transient cache.
	 * @return array<string, mixed>
	 */
	public function fetch_release_info( bool $force = false ): array {
		$license_key = $this->license->get_decrypted_key();
		if ( '' === $license_key ) {
			return array();
		}

		$cache_key = 'mlbs_upd_' . md5( $this->license->get_plugin_slug() . $this->license->get_current_version() );
		if ( ! $force ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$data = $this->license->post_json(
			'/api/v1/releases/check',
			array(
				'license_key'     => $license_key,
				'domain'          => $this->license->normalize_domain( home_url() ),
				'plugin_slug'     => $this->license->get_plugin_slug(),
				'current_version' => $this->license->get_current_version(),
			)
		);

		if ( ! empty( $data['ok'] ) ) {
			set_transient( $cache_key, $data, 300 );
		}

		return $data;
	}
}
