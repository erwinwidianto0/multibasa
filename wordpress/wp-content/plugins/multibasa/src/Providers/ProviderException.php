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
	 * @param ?int   $retry_after Optional Retry-After seconds from provider header.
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
	 * True when the error is transient/rate-limited and eligible for exponential backoff retry.
	 */
	public function is_retryable(): bool {
		return in_array( $this->http_status, array( 408, 429, 500, 502, 503, 504 ), true );
	}
}
