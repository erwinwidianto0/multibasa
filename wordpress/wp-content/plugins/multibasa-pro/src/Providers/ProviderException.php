<?php
/**
 * Structured exception for BYOK AI translation providers (carries HTTP status & Retry-After).
 *
 * @package MultiBasa\Providers
 */

declare(strict_types=1);

namespace MultiBasa\Providers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ProviderException extends \RuntimeException {

	private int $http_status;
	private ?int $retry_after;

	/**
	 * Constructor.
	 *
	 * @param string $message     Safe error message (never include API keys).
	 * @param int    $http_status HTTP status code (e.g., 429, 503, 401, 400).
	 * @param ?int   $retry_after Optional Retry-After seconds from provider header or body.
	 */
	public function __construct( string $message, int $http_status = 0, ?int $retry_after = null ) {
		parent::__construct( $message, $http_status );
		$this->http_status = $http_status;
		$this->retry_after = $retry_after;
	}

	public function get_http_status(): int {
		return $this->http_status;
	}

	public function get_retry_after(): ?int {
		return $this->retry_after;
	}

	/**
	 * True when the error indicates a token/quota/rate limit (HTTP 429/456 or quota message).
	 */
	public function is_rate_limit(): bool {
		if ( in_array( $this->http_status, array( 429, 456 ), true ) ) {
			return true;
		}

		return 1 === preg_match(
			'/rate[\s_-]*limit|quota|resource_exhausted|too many requests|tokens?\s+per\s+min|requests?\s+per\s+min|\bTPM\b|\bRPM\b|limit\s+exceeded|please\s+retry\s+in|try\s+again\s+in/i',
			$this->getMessage()
		);
	}

	/**
	 * True when the error is transient/rate-limited and eligible for automatic backoff retry.
	 */
	public function is_retryable(): bool {
		if ( $this->is_rate_limit() ) {
			return true;
		}
		return in_array( $this->http_status, array( 408, 429, 500, 502, 503, 504 ), true );
	}

	/**
	 * Extract retry delay in seconds from HTTP `Retry-After` header, Google `retryDelay` JSON,
	 * or provider error messages (e.g., "Please retry in 38.4s", "try again in 1m20s").
	 *
	 * @param mixed  $header  Raw `Retry-After` header value.
	 * @param string $body    Optional raw JSON response body.
	 * @param string $message Optional parsed error message.
	 * @return ?int Delay in seconds, or null if not specified.
	 */
	public static function parse_retry_after( mixed $header, string $body = '', string $message = '' ): ?int {
		if ( is_string( $header ) && '' !== trim( $header ) ) {
			$h = trim( $header );
			if ( is_numeric( $h ) ) {
				return max( 1, (int) ceil( (float) $h ) );
			}
			$ts = strtotime( $h );
			if ( false !== $ts && $ts > time() ) {
				return max( 1, $ts - time() );
			}
		}

		// Google Gemini API JSON `details[].retryDelay` (e.g., "42s" or "38.4s").
		if ( '' !== $body && preg_match( '/"retryDelay"\s*:\s*"(\d+(?:\.\d+)?)s"/i', $body, $m ) ) {
			return max( 1, (int) ceil( (float) $m[1] ) + 2 );
		}

		$haystack = $message . "\n" . $body;
		if ( '' !== trim( $haystack ) ) {
			// Match "1m20s" / "2m 15s" style durations.
			if ( preg_match( '/(?:retry|try\s+again)\s+(?:in|after)\s+(\d+)m\s*(\d+(?:\.\d+)?)?s/i', $haystack, $m ) ) {
				$mins = (int) $m[1];
				$secs = isset( $m[2] ) && '' !== $m[2] ? (int) ceil( (float) $m[2] ) : 0;
				return max( 1, ( $mins * 60 ) + $secs + 2 );
			}
			// Match "38.4s", "45 seconds", "12 sec".
			if ( preg_match( '/(?:retry|try\s+again)\s+(?:in|after)\s+(\d+(?:\.\d+)?)\s*(?:seconds?|secs?|s)\b/i', $haystack, $m ) ) {
				return max( 1, (int) ceil( (float) $m[1] ) + 2 );
			}
			// Match milliseconds (e.g., "try again in 850ms").
			if ( preg_match( '/(?:retry|try\s+again)\s+(?:in|after)\s+(\d+(?:\.\d+)?)\s*ms\b/i', $haystack, $m ) ) {
				return max( 2, (int) ceil( ( (float) $m[1] ) / 1000.0 ) + 1 );
			}
		}

		return null;
	}
}
