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
		$this->send_ping( 'active', false );
	}

	/**
	 * React immediately when an administrator toggles telemetry_opt_in in WP Admin.
	 */
	public function on_opt_in_changed( bool $was_opted_in, bool $is_opted_in ): void {
		if ( ! $was_opted_in && $is_opted_in ) {
			if ( function_exists( 'wp_next_scheduled' ) && ! wp_next_scheduled( self::CRON_HOOK ) && function_exists( 'wp_schedule_event' ) ) {
				wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', self::CRON_HOOK );
			}
			$this->send_ping( 'active', false );
			return;
		}

		if ( $was_opted_in && ! $is_opted_in ) {
			if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
				wp_clear_scheduled_hook( self::CRON_HOOK );
			}
			if ( function_exists( 'delete_option' ) ) {
				delete_option( self::STATE_OPTION );
			}
			$this->send_opt_out( false );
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
			$this->send_ping( 'inactive', false );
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
	public function send_ping( string $status = 'active', bool $blocking = false ): bool {
		if ( ! $this->is_opted_in() || ! function_exists( 'wp_safe_remote_post' ) ) {
			return false;
		}

		$payload = $this->build_payload( $status );
		$json    = function_exists( 'wp_json_encode' ) ? wp_json_encode( $payload ) : json_encode( $payload );
		if ( ! is_string( $json ) ) {
			return false;
		}

		$response = wp_safe_remote_post(
			$this->api_base_url . '/api/v1/telemetry/ping',
			array(
				'timeout'   => 5,
				'blocking'  => $blocking,
				'sslverify' => ! str_starts_with( $this->api_base_url, 'http://localhost' ) && ! str_starts_with( $this->api_base_url, 'http://127.0.0.1' ),
				'headers'   => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'      => $json,
			)
		);

		if ( function_exists( 'update_option' ) ) {
			update_option(
				self::STATE_OPTION,
				array(
					'last_ping_at' => time(),
					'last_status'  => $payload['status'],
				),
				false
			);
		}

		return ! ( function_exists( 'is_wp_error' ) && is_wp_error( $response ) );
	}

	/**
	 * Request permanent deletion of this site's record when administrator opts out.
	 */
	public function send_opt_out( bool $blocking = false ): bool {
		if ( ! function_exists( 'wp_safe_remote_post' ) ) {
			return false;
		}

		$json = function_exists( 'wp_json_encode' )
			? wp_json_encode( array( 'site_hash' => $this->site_hash() ) )
			: json_encode( array( 'site_hash' => $this->site_hash() ) );
		if ( ! is_string( $json ) ) {
			return false;
		}

		$response = wp_safe_remote_post(
			$this->api_base_url . '/api/v1/telemetry/opt-out',
			array(
				'timeout'   => 5,
				'blocking'  => $blocking,
				'sslverify' => ! str_starts_with( $this->api_base_url, 'http://localhost' ) && ! str_starts_with( $this->api_base_url, 'http://127.0.0.1' ),
				'headers'   => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'      => $json,
			)
		);

		return ! ( function_exists( 'is_wp_error' ) && is_wp_error( $response ) );
	}
}
