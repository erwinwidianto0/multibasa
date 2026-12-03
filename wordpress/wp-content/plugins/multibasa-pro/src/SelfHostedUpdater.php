<?php
/**
 * Pro Module: 1-Click WordPress Self-Hosted Auto-Updater.
 *
 * Queries POST /api/v1/releases/check on the Laravel License Server and hooks
 * WordPress 5.8+ `update_plugins_multibasa.com`, `pre_set_site_transient_update_plugins`,
 * and `plugins_api` so customers get native `Enable auto-updates`, 1-click Pro updates,
 * and "View details" changelog modals in WP Admin.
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
	 * Register WordPress update transient, Update URI host filter, and plugin details modal hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'update_plugins_multibasa.com', array( $this, 'filter_update_uri' ), 20, 4 );
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject_update' ), 20, 1 );
		add_filter( 'plugins_api', array( $this, 'plugin_info_modal' ), 20, 3 );
	}

	/**
	 * Handle WordPress 5.8+ `Update URI: https://multibasa.com/` native update checks.
	 *
	 * @param array<string, mixed>|false $update      Existing update payload.
	 * @param array<string, mixed>       $plugin_data Parsed plugin headers.
	 * @param string                     $plugin_file Plugin basename.
	 * @param string[]                   $locales     Installed locales.
	 * @return array<string, mixed>|false
	 */
	public function filter_update_uri( $update, array $plugin_data, string $plugin_file, array $locales ) {
		unset( $plugin_data, $locales );
		if ( $plugin_file !== $this->plugin_basename ) {
			return $update;
		}

		$info = $this->fetch_release_info();
		if ( empty( $info['new_version'] ) ) {
			return $update;
		}

		return array(
			'id'           => 'https://multibasa.com/' . $this->license->get_plugin_slug(),
			'slug'         => $this->license->get_plugin_slug(),
			'plugin'       => $this->plugin_basename,
			'version'      => (string) $info['new_version'],
			'url'          => $this->license->get_api_base_url() . '/en/pricing',
			'package'      => (string) ( $info['download_url'] ?? '' ),
			'requires'     => (string) ( $info['requires'] ?? '6.4' ),
			'tested'       => (string) ( $info['tested'] ?? '6.8' ),
			'requires_php' => (string) ( $info['requires_php'] ?? '8.0' ),
		);
	}

	/**
	 * Inject new Pro version (or `no_update` entry when current) into WP update transient.
	 *
	 * Populating `$transient->no_update` when up-to-date is required by WordPress 5.5+
	 * to render the native "Enable auto-updates" toggle and "View details" link.
	 *
	 * @param mixed $transient Update plugins transient object.
	 * @return mixed
	 */
	public function inject_update( mixed $transient ): mixed {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$info = $this->fetch_release_info();
		if ( empty( $info['new_version'] ) ) {
			return $transient;
		}

		$item = (object) array(
			'id'           => 'https://multibasa.com/' . $this->license->get_plugin_slug(),
			'slug'         => $this->license->get_plugin_slug(),
			'plugin'       => $this->plugin_basename,
			'new_version'  => (string) $info['new_version'],
			'url'          => $this->license->get_api_base_url() . '/en/pricing',
			'package'      => (string) ( $info['download_url'] ?? '' ),
			'requires'     => (string) ( $info['requires'] ?? '6.4' ),
			'tested'       => (string) ( $info['tested'] ?? '6.8' ),
			'requires_php' => (string) ( $info['requires_php'] ?? '8.0' ),
		);

		if ( version_compare( (string) $info['new_version'], $this->license->get_current_version(), '>' ) ) {
			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
				$transient->response = array();
			}
			$transient->response[ $this->plugin_basename ] = $item;
			if ( isset( $transient->no_update[ $this->plugin_basename ] ) ) {
				unset( $transient->no_update[ $this->plugin_basename ] );
			}
		} else {
			if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
				$transient->no_update = array();
			}
			$transient->no_update[ $this->plugin_basename ] = $item;
			if ( isset( $transient->response[ $this->plugin_basename ] ) ) {
				unset( $transient->response[ $this->plugin_basename ] );
			}
		}

		return $transient;
	}

	/**
	 * Power the native WordPress "View details" / "View version X.Y.Z details" modal popup.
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
			'author'        => '<a href="' . esc_url( 'https://multibasa.com' ) . '">MultiBasa</a>',
			'homepage'      => 'https://multibasa.com/en/pricing',
			'requires'      => (string) ( $info['requires'] ?? '6.4' ),
			'tested'        => (string) ( $info['tested'] ?? '6.8' ),
			'requires_php'  => (string) ( $info['requires_php'] ?? '8.0' ),
			'last_updated'  => (string) ( $info['last_updated'] ?? '' ),
			'download_link' => (string) ( $info['download_url'] ?? '' ),
			'sections'      => is_array( $info['sections'] ?? null ) ? $info['sections'] : array(),
		);
	}

	/**
	 * Query POST /api/v1/releases/check (cached 5 minutes so 10-minute signed URLs stay fresh).
	 *
	 * Queries release metadata even before a license key is entered (Laravel keeps `download_url`
	 * empty until a valid activated license key is provided), so WP Admin can display native
	 * "Enable auto-updates", update badges, and "View details" changelogs.
	 *
	 * @param bool $force Bypass transient cache.
	 * @return array<string, mixed>
	 */
	public function fetch_release_info( bool $force = false ): array {
		$license_key = $this->license->get_decrypted_key();
		$key_bucket  = '' !== $license_key ? hash( 'sha256', $license_key ) : 'anon';
		$cache_key   = 'mlbs_upd_' . md5( $this->license->get_plugin_slug() . '|' . $this->license->get_current_version() . '|' . $key_bucket );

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
