<?php
/**
 * WordPress.org-Compliant Explicit Opt-In Diagnostic Telemetry Client.
 *
 * Strictly enforces WordPress.org Plugin Guideline #7:
 * - Opt-in is DISABLED (false) by default.
 * - Zero outbound HTTP requests occur unless an administrator explicitly opts in.
 * - Transmits only non-sensitive technical metadata (never API keys, PII, emails, or content).
 * - Opting out unschedules WP-Cron and permanently deletes the record on the remote server.
 *
 * Lives in src/Core/ so it operates identically in both Free and Pro editions.
 *
 * @package MultiBasa\Core
 */

declare(strict_types=1);

namespace MultiBasa\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TelemetryClient {

	public const CRON_HOOK    = 'mlbs_weekly_telemetry_ping';
	public const STATE_OPTION = 'mlbs_telemetry_state';

	private Settings $settings;
	private string $api_base_url;

	public function __construct( Settings $settings, ?string $api_base_url = null ) {
		$this->settings = $settings;

		$default_url = $this->resolve_default_api_url();
		if ( null === $api_base_url && function_exists( 'apply_filters' ) ) {
			$default_url = (string) apply_filters( 'mlbs_telemetry_api_url', $default_url );
		}

		$this->api_base_url = rtrim( null !== $api_base_url ? $api_base_url : $default_url, '/' );
	}

	/**
	 * Resolve default Telemetry Server base URL (production `https://multibasa.com`, or auto-detected
	 * local sibling `Laravel/public` when testing inside local localhost monorepo).
	 */
	private function resolve_default_api_url(): string {
		if ( defined( 'MLBS_TELEMETRY_API_URL' ) && '' !== trim( (string) MLBS_TELEMETRY_API_URL ) ) {
			return (string) MLBS_TELEMETRY_API_URL;
		}
		if ( defined( 'MLBS_LICENSE_API_URL' ) && '' !== trim( (string) MLBS_LICENSE_API_URL ) ) {
			return (string) MLBS_LICENSE_API_URL;
		}

		if ( function_exists( 'home_url' ) && defined( 'ABSPATH' ) ) {
			$home   = (string) home_url();
			$host   = $this->normalize_domain( $home );
			$parent = dirname( rtrim( (string) ABSPATH, '/\\' ) );
			if ( in_array( $host, array( 'localhost', '127.0.0.1' ), true ) && file_exists( $parent . '/Laravel/public/index.php' ) ) {
				$scheme    = (string) ( parse_url( $home, PHP_URL_SCHEME ) ?: 'http' );
				$port      = parse_url( $home, PHP_URL_PORT );
				$home_path = rtrim( (string) ( parse_url( $home, PHP_URL_PATH ) ?: '' ), '/' );
				$base_path = dirname( $home_path );
				$base_path = ( '/' === $base_path || '.' === $base_path || '\\' === $base_path ) ? '' : rtrim( $base_path, '/' );

				return $scheme . '://' . $host . ( $port ? ':' . (int) $port : '' ) . $base_path . '/Laravel/public';
			}
		}

		return 'https://multibasa.com';
	}

	/**
	 * Register WP-Cron hook and keep weekly schedule synced with explicit opt-in consent.
	 */
	public function register_hooks(): void {
		if ( ! function_exists( 'add_action' ) ) {
			return;
		}

		add_action( self::CRON_HOOK, array( $this, 'handle_weekly_cron' ) );

		if ( $this->is_opted_in() ) {
			if ( function_exists( 'wp_next_scheduled' ) && ! wp_next_scheduled( self::CRON_HOOK ) && function_exists( 'wp_schedule_event' ) ) {
				wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', self::CRON_HOOK );
			}
		} elseif ( function_exists( 'wp_next_scheduled' ) && wp_next_scheduled( self::CRON_HOOK ) && function_exists( 'wp_clear_scheduled_hook' ) ) {
			wp_clear_scheduled_hook( self::CRON_HOOK );
		}
	}

	/**
	 * Execute scheduled weekly heartbeat (strictly no-op if opted out).
	 */
	public function handle_weekly_cron(): void {
		$this->send_ping( 'active', true, 5 );
	}

	/**
	 * React immediately when an administrator toggles telemetry_opt_in in WP Admin.
	 */
	public function on_opt_in_changed( bool $was_opted_in, bool $is_opted_in ): void {
		if ( ! $was_opted_in && $is_opted_in ) {
			if ( function_exists( 'wp_next_scheduled' ) && ! wp_next_scheduled( self::CRON_HOOK ) && function_exists( 'wp_schedule_event' ) ) {
				wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', self::CRON_HOOK );
			}
			$this->send_ping( 'active', true, 4 );
			return;
		}

		if ( $was_opted_in && ! $is_opted_in ) {
			if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
				wp_clear_scheduled_hook( self::CRON_HOOK );
			}
			if ( function_exists( 'delete_option' ) ) {
				delete_option( self::STATE_OPTION );
			}
			$this->send_opt_out( true, 4 );
		}
	}

	/**
	 * Cleanup scheduled hook on deactivation and send inactive status ONLY if opted in.
	 */
	public function on_deactivate(): void {
		if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
			wp_clear_scheduled_hook( self::CRON_HOOK );
		}

		if ( $this->is_opted_in() ) {
			$this->send_ping( 'inactive', true, 2 );
		}
	}

	/**
	 * Determine whether the site administrator has explicitly opted in.
	 */
	public function is_opted_in(): bool {
		return ! empty( $this->settings->get( 'telemetry_opt_in', false ) );
	}

	/**
	 * Compute anonymized deterministic SHA-256 site identifier.
	 */
	public function site_hash(): string {
		$home = function_exists( 'home_url' ) ? (string) home_url() : 'http://localhost';
		$home = function_exists( 'untrailingslashit' ) ? untrailingslashit( $home ) : rtrim( $home, '/' );

		return hash( 'sha256', strtolower( $home ) );
	}

	/**
	 * Normalize URL host identically to Laravel DomainNormalizer.
	 */
	public function normalize_domain( string $url ): string {
		$lower = strtolower( trim( $url ) );
		$host  = function_exists( 'wp_parse_url' )
			? wp_parse_url( $lower, PHP_URL_HOST )
			: parse_url( $lower, PHP_URL_HOST );

		if ( ! is_string( $host ) || '' === $host ) {
			return '';
		}

		if ( str_starts_with( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}

		return $host;
	}

	/**
	 * Build strict non-PII technical payload for telemetry heartbeat.
	 *
	 * @return array<string, mixed>
	 */
	public function build_payload( string $status = 'active' ): array {
		global $wp_version;

		$home           = function_exists( 'home_url' ) ? (string) home_url() : 'http://localhost';
		$domain         = $this->normalize_domain( $home );
		$target_locales = $this->settings->get( 'target_locales', array() );
		$target_count   = is_array( $target_locales ) ? count( $target_locales ) : 0;

		return array(
			'site_hash'            => $this->site_hash(),
			'domain'               => '' !== $domain ? $domain : 'localhost',
			'edition'              => ( defined( 'MLBS_IS_PRO_BUILD' ) && MLBS_IS_PRO_BUILD ) ? 'pro' : 'free',
			'plugin_version'       => defined( 'MLBS_VERSION' ) ? (string) MLBS_VERSION : '1.0.0',
			'wp_version'           => isset( $wp_version ) ? (string) $wp_version : '',
			'php_version'          => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
			'default_locale'       => (string) $this->settings->get( 'source_locale', 'id_ID' ),
			'target_locales_count' => $target_count,
			'ai_provider'          => (string) $this->settings->get( 'provider', 'gemini' ),
			'status'               => in_array( $status, array( 'active', 'inactive' ), true ) ? $status : 'active',
		);
	}

	/**
	 * Send telemetry heartbeat ONLY when telemetry_opt_in === true.
	 */
	public function send_ping( string $status = 'active', bool $blocking = true, int $timeout = 4 ): bool {
		if ( ! $this->is_opted_in() ) {
			return false;
		}

		$payload = $this->build_payload( $status );
		$ok      = $this->post_json( '/api/v1/telemetry/ping', $payload, $blocking, $timeout );

		if ( $ok && function_exists( 'update_option' ) ) {
			update_option(
				self::STATE_OPTION,
				array(
					'last_ping_at' => time(),
					'last_status'  => $payload['status'],
				),
				false
			);
		}

		return $ok;
	}

	/**
	 * Request permanent deletion of this site's record when administrator opts out.
	 */
	public function send_opt_out( bool $blocking = true, int $timeout = 4 ): bool {
		return $this->post_json(
			'/api/v1/telemetry/opt-out',
			array( 'site_hash' => $this->site_hash() ),
			$blocking,
			$timeout
		);
	}

	/**
	 * Send JSON POST request reliably across both production TLS hosts and local dev loopback hosts.
	 *
	 * @param string               $path     Relative API path.
	 * @param array<string, mixed> $body     JSON payload array.
	 * @param bool                 $blocking Whether to wait for server response (avoids 10ms premature drops).
	 * @param int                  $timeout  Timeout in seconds.
	 */
	private function post_json( string $path, array $body, bool $blocking = true, int $timeout = 4 ): bool {
		$url          = $this->api_base_url . $path;
		$is_local_dev = str_starts_with( $url, 'http://localhost/' )
			|| str_starts_with( $url, 'http://localhost:' )
			|| str_starts_with( $url, 'http://127.0.0.1' );

		$valid_url = $is_local_dev
			? ( false !== filter_var( $url, FILTER_VALIDATE_URL ) )
			: ( function_exists( 'wp_http_validate_url' ) ? (bool) wp_http_validate_url( $url ) : ( false !== filter_var( $url, FILTER_VALIDATE_URL ) ) );

		if ( ! $valid_url ) {
			return false;
		}

		$json = function_exists( 'wp_json_encode' ) ? wp_json_encode( $body ) : json_encode( $body );
		if ( ! is_string( $json ) ) {
			return false;
		}

		$args = array(
			'timeout'   => max( 1, $timeout ),
			'blocking'  => $blocking,
			'sslverify' => ! $is_local_dev,
			'headers'   => array(
				'Accept'       => 'application/json',
				'Content-Type' => 'application/json',
			),
			'body'      => $json,
		);

		if ( $is_local_dev ) {
			if ( ! function_exists( 'wp_remote_post' ) ) {
				return false;
			}
			$response = wp_remote_post( $url, $args );
		} else {
			if ( ! function_exists( 'wp_safe_remote_post' ) ) {
				return false;
			}
			$response = wp_safe_remote_post( $url, $args );
		}

		if ( function_exists( 'is_wp_error' ) && is_wp_error( $response ) ) {
			return false;
		}

		if ( ! $blocking ) {
			return true;
		}

		if ( function_exists( 'wp_remote_retrieve_response_code' ) ) {
			$code = (int) wp_remote_retrieve_response_code( $response );
			return $code >= 200 && $code < 300;
		}

		return is_array( $response );
	}
}
