<?php
/**
 * Reference Pattern: WordPress Pro Self-Hosted License Client & Auto-Updater
 *
 * Lives strictly inside plugin/src/Pro/ (automatically stripped from WordPress.org Free builds!).
 * Pairs 1:1 with the Laravel License Server REST API (/api/v1/licenses/* & /api/v1/releases/check).
 *
 * Compatible with PHP 8.0, 8.1, 8.2, 8.3, and 8.4+.
 * Security: uses wp_safe_remote_post(), POST body (never key in URL query), 24h caching,
 * 7-day outage grace period, and graceful expiration (existing translations never break).
 *
 * @package WordPressAITranslator\Pro\Examples
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SelfHostedLicenseClientPattern {

	private string $api_base_url;
	private string $plugin_slug;
	private string $plugin_basename;
	private string $current_version;
	private string $option_key;

	private const CACHE_TTL_SECONDS        = 86400;  // 24 hours.
	private const GRACE_PERIOD_SECONDS     = 604800; // 7 days if license server is temporarily unreachable.

	/**
	 * Constructor.
	 *
	 * @param string $api_base_url    Laravel server base URL (e.g., 'https://license.example.com').
	 * @param string $plugin_slug     Plugin slug (e.g., 'ai-lingua-wp').
	 * @param string $plugin_basename Plugin basename (e.g., 'ai-lingua-wp/ai-lingua-wp.php').
	 * @param string $current_version Current installed version (e.g., '1.0.0').
	 * @param string $option_key      Option key storing license state (e.g., 'ailw_license_state').
	 */
	public function __construct(
		string $api_base_url,
		string $plugin_slug,
		string $plugin_basename,
		string $current_version,
		string $option_key
	) {
		$this->api_base_url    = untrailingslashit( $api_base_url );
		$this->plugin_slug     = $plugin_slug;
		$this->plugin_basename = $plugin_basename;
		$this->current_version = $current_version;
		$this->option_key      = $option_key;
	}

	/**
	 * Normalize a WordPress site URL to match the Laravel server's domain normalization rules.
	 *
	 * @param string $url Raw site URL (e.g., home_url()).
	 * @return string Normalized host (e.g., 'tokosaya.id').
	 */
	public function normalize_domain( string $url ): string {
		$host = wp_parse_url( strtolower( trim( $url ) ), PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return '';
		}
		if ( str_starts_with( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}
		return $host;
	}

	/**
	 * Determine whether the normalized host is a local/staging environment (does not consume quota).
	 *
	 * @param string $domain Normalized domain from normalize_domain().
	 * @return bool True if local/staging.
	 */
	public function is_local_domain( string $domain ): bool {
		if ( in_array( $domain, array( 'localhost', '127.0.0.1', '::1' ), true ) ) {
			return true;
		}
		foreach ( array( '.local', '.test', '.localhost', '.dev', '.invalid', '.example' ) as $suffix ) {
			if ( str_ends_with( $domain, $suffix ) ) {
				return true;
			}
		}
		foreach ( array( 'staging.', 'dev.', 'test.', 'sandbox.', 'beta.' ) as $prefix ) {
			if ( str_starts_with( $domain, $prefix ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Check whether Pro features should currently be active (includes 7-day outage grace period).
	 *
	 * @param ?string $feature Optional specific feature flag (e.g., 'white_label').
	 * @return bool True if active.
	 */
	public function is_active( ?string $feature = null ): bool {
		$state = $this->get_state();
		if ( 'active' !== ( $state['status'] ?? '' ) ) {
			return false;
		}

		// Respect explicit expiry timestamp when present.
		if ( ! empty( $state['expires_at'] ) ) {
			$exp = strtotime( (string) $state['expires_at'] );
			if ( false !== $exp && time() > $exp ) {
				return false;
			}
		}

		// Ensure cached validation is not older than grace period.
		$last_ok = (int) ( $state['last_ok_at'] ?? 0 );
		if ( $last_ok > 0 && ( time() - $last_ok ) > self::GRACE_PERIOD_SECONDS ) {
			return false;
		}

		if ( null !== $feature ) {
			$features = is_array( $state['features'] ?? null ) ? $state['features'] : array();
			return ! empty( $features[ $feature ] );
		}

		return true;
	}

	/**
	 * Activate a license key against the Laravel License Server.
	 *
	 * @param string $license_key Raw user-entered key.
	 * @return array{ok: bool, message: string, state?: array<string, mixed>}
	 */
	public function activate( string $license_key ): array {
		$key = strtoupper( trim( $license_key ) );
		if ( '' === $key ) {
			return array(
				'ok'      => false,
				'message' => 'License key is required.',
			);
		}

		$response = $this->post_json(
			'/api/v1/licenses/activate',
			array(
				'license_key'    => $key,
				'domain'         => $this->normalize_domain( home_url() ),
				'plugin_slug'    => $this->plugin_slug,
				'plugin_version' => $this->current_version,
				'wp_version'     => get_bloginfo( 'version' ),
				'php_version'    => PHP_VERSION,
			)
		);

		if ( empty( $response['ok'] ) ) {
			return array(
				'ok'      => false,
				'message' => (string) ( $response['message'] ?? 'License activation failed.' ),
			);
		}

		$state = array(
			'key_hash'         => hash( 'sha256', $key ),
			'key_masked'       => substr( $key, 0, 9 ) . '••••' . substr( $key, -4 ),
			'status'           => (string) ( $response['status'] ?? 'active' ),
			'plan'             => (string) ( $response['plan'] ?? 'personal' ),
			'features'         => is_array( $response['features'] ?? null ) ? $response['features'] : array(),
			'activations_used' => (int) ( $response['activations_used'] ?? 1 ),
			'max_activations'  => (int) ( $response['max_activations'] ?? 1 ),
			'expires_at'       => isset( $response['expires_at'] ) ? (string) $response['expires_at'] : null,
			'last_ok_at'       => time(),
			'next_check_at'    => time() + self::CACHE_TTL_SECONDS,
		);

		update_option( $this->option_key, $state, false );

		return array(
			'ok'      => true,
			'message' => 'License activated successfully.',
			'state'   => $state,
		);
	}

	/**
	 * Deactivate the current domain on the Laravel License Server to free an activation slot.
	 *
	 * @param string $license_key Decrypted stored license key.
	 * @return array{ok: bool, message: string}
	 */
	public function deactivate( string $license_key ): array {
		$key = strtoupper( trim( $license_key ) );
		if ( '' === $key ) {
			delete_option( $this->option_key );
			return array(
				'ok'      => true,
				'message' => 'Local license state cleared.',
			);
		}

		$response = $this->post_json(
			'/api/v1/licenses/deactivate',
			array(
				'license_key' => $key,
				'domain'      => $this->normalize_domain( home_url() ),
				'plugin_slug' => $this->plugin_slug,
			)
		);

		// Always clear local state even if remote key was already revoked/deactivated.
		delete_option( $this->option_key );

		return array(
			'ok'      => ! empty( $response['ok'] ),
			'message' => (string) ( $response['message'] ?? 'Domain deactivated.' ),
		);
	}

	/**
	 * Perform scheduled (daily) license validation with 7-day server-outage grace resilience.
	 *
	 * @param string $license_key Decrypted stored license key.
	 * @return bool True if active or still inside outage grace period.
	 */
	public function validate( string $license_key ): bool {
		$state = $this->get_state();
		if ( empty( $state ) ) {
			return false;
		}

		if ( time() < (int) ( $state['next_check_at'] ?? 0 ) ) {
			return $this->is_active();
		}

		$response = $this->post_json(
			'/api/v1/licenses/validate',
			array(
				'license_key'    => strtoupper( trim( $license_key ) ),
				'domain'         => $this->normalize_domain( home_url() ),
				'plugin_slug'    => $this->plugin_slug,
				'plugin_version' => $this->current_version,
			)
		);

		// Network error / server maintenance: keep existing state within 7-day grace window.
		if ( ! isset( $response['status'] ) && empty( $response['code'] ) ) {
			$state['next_check_at'] = time() + 3600; // Retry in 1 hour.
			update_option( $this->option_key, $state, false );
			return $this->is_active();
		}

		$state['status']           = ! empty( $response['ok'] ) ? (string) ( $response['status'] ?? 'active' ) : (string) ( $response['code'] ?? 'invalid' );
		$state['plan']             = (string) ( $response['plan'] ?? ( $state['plan'] ?? 'personal' ) );
		$state['features']         = is_array( $response['features'] ?? null ) ? $response['features'] : array();
		$state['activations_used'] = (int) ( $response['activations_used'] ?? ( $state['activations_used'] ?? 0 ) );
		$state['max_activations']  = (int) ( $response['max_activations'] ?? ( $state['max_activations'] ?? 1 ) );
		$state['expires_at']       = isset( $response['expires_at'] ) ? (string) $response['expires_at'] : ( $state['expires_at'] ?? null );
		$state['next_check_at']    = time() + self::CACHE_TTL_SECONDS;

		if ( 'active' === $state['status'] ) {
			$state['last_ok_at'] = time();
		}

		update_option( $this->option_key, $state, false );
		return $this->is_active();
	}

	/**
	 * Register WordPress core plugin update & changelog modal hooks so buyers get 1-click Pro updates in WP Admin.
	 *
	 * @param callable $key_resolver Callback returning decrypted stored license key string.
	 * @return void
	 */
	public function register_updater_hooks( callable $key_resolver ): void {
		add_filter(
			'pre_set_site_transient_update_plugins',
			function ( mixed $transient ) use ( $key_resolver ): mixed {
				if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
					return $transient;
				}
				$license_key = (string) $key_resolver();
				if ( '' === $license_key ) {
					return $transient;
				}

				$info = $this->fetch_release_info( $license_key );
				if (
					! empty( $info['new_version'] ) &&
					version_compare( (string) $info['new_version'], $this->current_version, '>' )
				) {
					$transient->response[ $this->plugin_basename ] = (object) array(
						'slug'         => $this->plugin_slug,
						'plugin'       => $this->plugin_basename,
						'new_version'  => (string) $info['new_version'],
						'package'      => (string) ( $info['download_url'] ?? '' ),
						'requires'     => (string) ( $info['requires'] ?? '6.4' ),
						'tested'       => (string) ( $info['tested'] ?? '6.8' ),
						'requires_php' => (string) ( $info['requires_php'] ?? '8.0' ),
					);
				}

				return $transient;
			}
		);

		// Power the "View version x.y.z details" modal inside WP Admin Plugins screen.
		add_filter(
			'plugins_api',
			function ( mixed $result, string $action, object $args ) use ( $key_resolver ): mixed {
				if ( 'plugin_information' !== $action || ( $args->slug ?? '' ) !== $this->plugin_slug ) {
					return $result;
				}

				$license_key = (string) $key_resolver();
				if ( '' === $license_key ) {
					return $result;
				}

				$info = $this->fetch_release_info( $license_key );
				if ( empty( $info['new_version'] ) ) {
					return $result;
				}

				return (object) array(
					'name'          => $this->plugin_slug,
					'slug'          => $this->plugin_slug,
					'version'       => (string) $info['new_version'],
					'requires'      => (string) ( $info['requires'] ?? '6.4' ),
					'tested'        => (string) ( $info['tested'] ?? '6.8' ),
					'requires_php'  => (string) ( $info['requires_php'] ?? '8.0' ),
					'last_updated'  => (string) ( $info['last_updated'] ?? '' ),
					'download_link' => (string) ( $info['download_url'] ?? '' ),
					'sections'      => is_array( $info['sections'] ?? null ) ? $info['sections'] : array(),
				);
			},
			10,
			3
		);
	}

	/**
	 * Fetch cached release metadata + temporary signed download URL from Laravel server.
	 *
	 * @param string $license_key Decrypted license key.
	 * @return array<string, mixed>
	 */
	private function fetch_release_info( string $license_key ): array {
		$cache_key = 'wpait_upd_' . md5( $this->plugin_slug . $this->current_version );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$data = $this->post_json(
			'/api/v1/releases/check',
			array(
				'license_key'     => $license_key,
				'domain'          => $this->normalize_domain( home_url() ),
				'plugin_slug'     => $this->plugin_slug,
				'current_version' => $this->current_version,
			)
		);

		if ( ! empty( $data['ok'] ) ) {
			// Cache metadata briefly (5 minutes) so signed 10-minute download URLs stay fresh.
			set_transient( $cache_key, $data, 300 );
		}

		return $data;
	}

	/**
	 * Read persisted license state array.
	 *
	 * @return array<string, mixed>
	 */
	public function get_state(): array {
		$raw = get_option( $this->option_key, array() );
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * Send a safe JSON POST request to the Laravel License Server.
	 *
	 * @param string               $path Relative API path.
	 * @param array<string, mixed> $body Request payload.
	 * @return array<string, mixed> Decoded response array.
	 */
	private function post_json( string $path, array $body ): array {
		$url = $this->api_base_url . $path;
		if ( ! wp_http_validate_url( $url ) ) {
			return array(
				'ok'      => false,
				'message' => 'Invalid license server URL.',
			);
		}

		$res = wp_safe_remote_post(
			$url,
			array(
				'timeout' => 15,
				'headers' => array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json',
				),
				'body'    => (string) wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $res ) ) {
			return array(
				'ok'      => false,
				'message' => $res->get_error_message(),
			);
		}

		$decoded = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		return is_array( $decoded ) ? $decoded : array( 'ok' => false, 'message' => 'Invalid JSON response.' );
	}
}
