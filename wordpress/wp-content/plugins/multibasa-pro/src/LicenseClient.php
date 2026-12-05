<?php
/**
 * Pro Module: Self-Hosted Laravel License Client.
 *
 * Lives strictly inside src/Pro/ (stripped automatically from WordPress.org Free builds).
 * Pairs 1:1 with Laravel /api/v1/licenses/* REST API.
 * Features: 24h validation cache, 7-day outage grace period, graceful expiration
 * (existing translations never break!), strict per-domain quota tracking, and
 * encrypted license key storage isolated inside this companion add-on.
 *
 * @package MultiBasa\Pro
 */

declare(strict_types=1);

namespace MultiBasa\Pro;

use MultiBasa\Core\Crypto;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LicenseClient {

	public const STATE_OPTION          = 'mlbs_license_state';
	private const KEY_OPTION            = 'mlbs_pro_license_key';
	private const CACHE_TTL_SECONDS    = 86400;  // 24 hours.
	private const GRACE_PERIOD_SECONDS = 604800; // 7 days if license server is temporarily offline.

	private Crypto $crypto;
	private string $api_base_url;
	private string $plugin_slug;
	private string $current_version;

	public function __construct(
		Crypto $crypto,
		?string $api_base_url = null,
		string $plugin_slug = 'multibasa-pro',
		?string $current_version = null
	) {
		$default_url = $this->resolve_default_api_url();
		if ( null === $api_base_url && function_exists( 'apply_filters' ) ) {
			$default_url = (string) apply_filters( 'mlbs_license_api_url', $default_url );
		}

		$this->crypto          = $crypto;
		$this->api_base_url    = rtrim( null !== $api_base_url ? $api_base_url : $default_url, '/' );
		$this->plugin_slug     = $plugin_slug;
		$this->current_version = $current_version ?? ( defined( 'MLBS_PRO_VERSION' ) ? (string) MLBS_PRO_VERSION : '1.0.0' );
	}

	/**
	 * Resolve default License Server base URL (production `https://multibasa.com`, or auto-detected
	 * local sibling `Laravel/public` when testing inside local localhost monorepo).
	 */
	private function resolve_default_api_url(): string {
		if ( defined( 'MLBS_LICENSE_API_URL' ) && '' !== trim( (string) MLBS_LICENSE_API_URL ) ) {
			return (string) MLBS_LICENSE_API_URL;
		}

		// Local monorepo convenience: if WP is running on localhost/127.0.0.1 and sibling Laravel/public exists.
		if ( function_exists( 'home_url' ) && defined( 'ABSPATH' ) ) {
			$home   = (string) home_url();
			$host   = $this->normalize_domain( $home );
			$parent = dirname( rtrim( (string) ABSPATH, '/\\' ) );
			if ( in_array( $host, array( 'localhost', '127.0.0.1' ), true ) && file_exists( $parent . '/Laravel/public/index.php' ) ) {
				$scheme    = (string) ( wp_parse_url( $home, PHP_URL_SCHEME ) ?: 'http' );
				$port      = wp_parse_url( $home, PHP_URL_PORT );
				$home_path = rtrim( (string) ( wp_parse_url( $home, PHP_URL_PATH ) ?: '' ), '/' );
				$base_path = dirname( $home_path );
				$base_path = ( '/' === $base_path || '.' === $base_path || '\\' === $base_path ) ? '' : rtrim( $base_path, '/' );

				return $scheme . '://' . $host . ( $port ? ':' . (int) $port : '' ) . $base_path . '/Laravel/public';
			}
		}

		return 'https://multibasa.com';
	}

	/**
	 * Normalize a WordPress site URL to match the Laravel server's DomainNormalizer.
	 *
	 * @param string $url Raw site URL (e.g., home_url()).
	 * @return string Normalized host (e.g., 'tokosaya.id').
	 */
	public function normalize_domain( string $url ): string {
		$lower = strtolower( trim( $url ) );
		$host  = function_exists( 'wp_parse_url' )
			? wp_parse_url( $lower, PHP_URL_HOST )
			: parse_url( $lower, PHP_URL_HOST ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- CLI unit test fallback outside WP.
		if ( ! is_string( $host ) || '' === $host ) {
			return '';
		}
		if ( str_starts_with( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}
		return $host;
	}

	/**
	 * Check whether the normalized domain is local/staging (informational environment label; still counts toward quota).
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
	 * Check whether the license (or a specific tier feature like 'white_label') is active.
	 *
	 * @param ?string $feature Optional feature flag name.
	 * @return bool
	 */
	public function is_active( ?string $feature = null ): bool {
		$state = $this->get_state();
		if ( 'active' !== (string) ( $state['status'] ?? '' ) ) {
			return false;
		}

		if ( ! empty( $state['expires_at'] ) ) {
			$exp = strtotime( (string) $state['expires_at'] );
			if ( false !== $exp && time() > $exp ) {
				return false;
			}
		}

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
				'message' => 'Masukkan License Key terlebih dahulu.',
			);
		}

		$domain   = $this->normalize_domain( home_url() );
		$response = $this->post_json(
			'/api/v1/licenses/activate',
			array(
				'license_key'    => $key,
				'domain'         => $domain,
				'plugin_slug'    => $this->plugin_slug,
				'plugin_version' => $this->current_version,
				'wp_version'     => get_bloginfo( 'version' ),
				'php_version'    => PHP_VERSION,
			)
		);

		if ( empty( $response['ok'] ) ) {
			return array(
				'ok'      => false,
				'message' => (string) ( $response['message'] ?? 'Aktivasi lisensi gagal. Periksa kembali License Key Anda.' ),
			);
		}

		$this->save_license_key( $key );

		$state = array(
			'key_masked'       => $this->crypto->mask( $key ),
			'status'           => (string) ( $response['status'] ?? 'active' ),
			'plan'             => (string) ( $response['plan'] ?? 'personal' ),
			'features'         => is_array( $response['features'] ?? null ) ? $response['features'] : array(),
			'activations_used' => (int) ( $response['activations_used'] ?? 1 ),
			'max_activations'  => (int) ( $response['max_activations'] ?? 1 ),
			'is_local'         => (bool) ( $response['is_local'] ?? $this->is_local_domain( $domain ) ),
			'expires_at'       => ! empty( $response['expires_at'] ) ? (string) $response['expires_at'] : null,
			'last_ok_at'       => time(),
			'next_check_at'    => time() + self::CACHE_TTL_SECONDS,
		);

		update_option( self::STATE_OPTION, $state, false );

		return array(
			'ok'      => true,
			'message' => 'Lisensi MultiBasa Pro berhasil diaktifkan.',
			'state'   => $state,
		);
	}

	/**
	 * Deactivate this domain on the Laravel server to free a domain slot for site migration.
	 *
	 * @return array{ok: bool, message: string}
	 */
	public function deactivate(): array {
		$key = $this->get_license_key();
		if ( '' !== $key ) {
			$this->post_json(
				'/api/v1/licenses/deactivate',
				array(
					'license_key' => $key,
					'domain'      => $this->normalize_domain( home_url() ),
					'plugin_slug' => $this->plugin_slug,
				)
			);
		}

		delete_option( self::KEY_OPTION );
		delete_option( self::STATE_OPTION );

		return array(
			'ok'      => true,
			'message' => 'Lisensi dilepas dari domain ini.',
		);
	}

	/**
	 * Daily scheduled validation with 7-day outage grace resilience.
	 *
	 * @param bool $force Bypass 24h cache TTL.
	 * @return array<string, mixed>
	 */
	public function validate( bool $force = false ): array {
		$state = $this->get_state();
		$key   = $this->get_license_key();

		if ( '' === $key || empty( $state ) ) {
			return $state;
		}
		if ( ! $force && time() < (int) ( $state['next_check_at'] ?? 0 ) ) {
			return $state;
		}

		$response = $this->post_json(
			'/api/v1/licenses/validate',
			array(
				'license_key'    => $key,
				'domain'         => $this->normalize_domain( home_url() ),
				'plugin_slug'    => $this->plugin_slug,
				'plugin_version' => $this->current_version,
			)
		);

		// Temporary network/server maintenance: keep active within 7-day grace window.
		if ( ! isset( $response['status'] ) && empty( $response['code'] ) ) {
			$state['next_check_at'] = time() + 3600;
			update_option( self::STATE_OPTION, $state, false );
			return $state;
		}

		$state['status']           = ! empty( $response['ok'] ) ? (string) ( $response['status'] ?? 'active' ) : (string) ( $response['status'] ?? ( $response['code'] ?? 'invalid' ) );
		$state['plan']             = (string) ( $response['plan'] ?? ( $state['plan'] ?? 'personal' ) );
		$state['features']         = is_array( $response['features'] ?? null ) ? $response['features'] : ( 'active' === $state['status'] ? ( $state['features'] ?? array() ) : array() );
		$state['activations_used'] = (int) ( $response['activations_used'] ?? ( 'active' === $state['status'] ? ( $state['activations_used'] ?? 0 ) : 0 ) );
		$state['max_activations']  = (int) ( $response['max_activations'] ?? ( $state['max_activations'] ?? 1 ) );
		$state['is_local']         = (bool) ( $response['is_local'] ?? ( $state['is_local'] ?? false ) );
		$state['expires_at']       = array_key_exists( 'expires_at', $response )
			? ( ! empty( $response['expires_at'] ) ? (string) $response['expires_at'] : null )
			: ( $state['expires_at'] ?? null );
		$state['next_check_at']    = time() + self::CACHE_TTL_SECONDS;

		if ( 'active' === $state['status'] ) {
			$state['last_ok_at'] = time();
		}

		update_option( self::STATE_OPTION, $state, false );
		return $state;
	}

	/**
	 * Read safe persisted license state (never includes decrypted key).
	 *
	 * @return array<string, mixed>
	 */
	public function get_state(): array {
		$raw = function_exists( 'get_option' ) ? get_option( self::STATE_OPTION, array() ) : array();
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * Internal helper returning decrypted license key for updater requests only.
	 */
	public function get_decrypted_key(): string {
		return $this->get_license_key();
	}

	/** Read the add-on secret, migrating the legacy core key once. */
	private function get_license_key(): string {
		$stored = function_exists( 'get_option' ) ? (string) get_option( self::KEY_OPTION, '' ) : '';
		if ( '' !== $stored ) {
			return $this->decrypt_license_key( $stored );
		}
		$legacy = function_exists( 'get_option' ) ? get_option( Crypto::KEYS_OPTION, array() ) : array();
		if ( ! is_array( $legacy ) || empty( $legacy['license'] ) ) {
			return '';
		}
		$key = $this->crypto->decrypt( (string) $legacy['license'] );
		if ( '' !== $key ) {
			$this->save_license_key( $key );
			unset( $legacy['license'] );
			update_option( Crypto::KEYS_OPTION, $legacy, false );
		}
		return $key;
	}

	private function save_license_key( string $key ): bool {
		return update_option( self::KEY_OPTION, $this->encrypt_license_key( $key ), false );
	}

	private function crypto_key(): string {
		return hash( 'sha256', (string) ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' ) . '|' . (string) ( defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '' ) . '|' . (string) ( defined( 'AUTH_SALT' ) ? AUTH_SALT : '' ), true );
	}

	private function encrypt_license_key( string $plaintext ): string {
		$iv = random_bytes( 12 );
		$tag = '';
		$enc = openssl_encrypt( $plaintext, 'aes-256-gcm', $this->crypto_key(), OPENSSL_RAW_DATA, $iv, $tag, '', 16 );
		return false === $enc ? '' : 'v1:gcm:' . base64_encode( $iv . $tag . $enc );
	}

	private function decrypt_license_key( string $stored ): string {
		$raw = str_starts_with( $stored, 'v1:gcm:' ) ? base64_decode( substr( $stored, 7 ), true ) : false;
		if ( false === $raw || strlen( $raw ) < 29 ) {
			return '';
		}
		$plain = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', $this->crypto_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );
		return false === $plain ? '' : $plain;
	}

	public function get_api_base_url(): string {
		return $this->api_base_url;
	}

	public function get_plugin_slug(): string {
		return $this->plugin_slug;
	}

	public function get_current_version(): string {
		return $this->current_version;
	}

	/**
	 * Send JSON POST request safely to the Laravel License Server.
	 *
	 * @param string               $path Relative API path.
	 * @param array<string, mixed> $body Payload array.
	 * @return array<string, mixed>
	 */
	public function post_json( string $path, array $body ): array {
		$url = $this->api_base_url . $path;
		// phpcs:disable PluginCheck.CodeAnalysis.Localhost.Found -- Deliberate local dev HTTP bypass when pointing Pro license API base URL to local Laravel server.
		$is_local_dev = str_starts_with( $url, 'http://localhost/' )
			|| str_starts_with( $url, 'http://localhost:' )
			|| str_starts_with( $url, 'http://127.0.0.1' );
		// phpcs:enable PluginCheck.CodeAnalysis.Localhost.Found

		$valid_url = $is_local_dev
			? ( false !== filter_var( $url, FILTER_VALIDATE_URL ) )
			: (bool) wp_http_validate_url( $url );

		if ( ! $valid_url ) {
			return array(
				'ok'      => false,
				'message' => 'URL server lisensi tidak valid: ' . $this->api_base_url,
			);
		}

		$args = array(
			'timeout' => 15,
			'headers' => array(
				'Accept'       => 'application/json',
				'Content-Type' => 'application/json',
			),
			'body'    => (string) wp_json_encode( $body ),
		);

		$res = $is_local_dev ? wp_remote_post( $url, $args ) : wp_safe_remote_post( $url, $args );

		if ( is_wp_error( $res ) ) {
			return array(
				'ok'      => false,
				'message' => 'Tidak dapat menghubungi server lisensi (' . $this->api_base_url . '): ' . $res->get_error_message(),
			);
		}

		$code    = (int) wp_remote_retrieve_response_code( $res );
		$decoded = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		return is_array( $decoded )
			? $decoded
			: array(
				'ok'      => false,
				'message' => sprintf( 'Respons server lisensi (%s) tidak valid (HTTP %d).', $this->api_base_url, $code ),
			);
	}
}
