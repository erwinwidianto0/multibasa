<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for TranslationService repair retry & QueueWorker backoff.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Crypto;
use MultiBasa\Core\Settings;
use MultiBasa\Database\GlossaryRepo;
use MultiBasa\Database\LogRepo;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Engine\HtmlTokenizer;
use MultiBasa\Engine\PromptBuilder;
use MultiBasa\Pro\Engine\QueueWorker;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Providers\ProviderException;
use MultiBasa\Providers\ProviderFactory;
use MultiBasa\Providers\ProviderInterface;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class QueueAndRetryTest {

	public function test_translation_service_repairs_dropped_placeholder_on_retry(): void {
		$settings = new Settings();
		$crypto   = new Crypto();
		$service  = new TranslationService(
			$settings,
			new TranslationRepo(),
			new GlossaryRepo(),
			new LogRepo(),
			new HtmlTokenizer(),
			new ProviderFactory( $settings, $crypto, new PromptBuilder() )
		);

		$calls = 0;
		$mock  = new class( $calls ) implements ProviderInterface {
			private int $calls;
			public function __construct( int &$calls ) {
				$this->calls = &$calls;
			}
			public function get_id(): string {
				return 'mock';
			}
			public function get_label(): string {
				return 'Mock';
			}
			public function translate_batch( array $items, string $source_locale, string $target_locale, array $context = array() ): array {
				++$this->calls;
				$out = array();
				foreach ( $items as $k => $v ) {
					if ( 1 === $this->calls ) {
						// Deliberately drop [[PH_0]] on first attempt to verify automatic repair retry.
						$out[ $k ] = 'Total items';
					} else {
						$out[ $k ] = 'Total [[PH_0]] items';
					}
				}
				return $out;
			}
			public function test_connection(): array {
				return array( 'ok' => true, 'message' => 'ok', 'latency_ms' => 1 );
			}
		};

		$service->set_provider_override( $mock );
		$res = $service->translate_field( 'Total %1$d barang', 'en_US', 'string', 0, '', false, false );

		if ( 2 !== $calls ) {
			throw new \RuntimeException( 'Expected exactly 2 provider calls (initial + repair), got ' . $calls );
		}
		if ( ! $res['intact'] || 'Total %1$d items' !== $res['text'] ) {
			throw new \RuntimeException( 'Repair retry failed: ' . $res['text'] );
		}
	}

	public function test_queue_worker_exponential_backoff_and_retry_after_header(): void {
		if ( 5 !== QueueWorker::calculate_backoff( 0 ) ) {
			throw new \RuntimeException( 'Retry 0 backoff should be 5s.' );
		}
		if ( 15 !== QueueWorker::calculate_backoff( 1 ) ) {
			throw new \RuntimeException( 'Retry 1 backoff should be 15s.' );
		}
		if ( 45 !== QueueWorker::calculate_backoff( 2 ) ) {
			throw new \RuntimeException( 'Retry 2 backoff should be 45s.' );
		}
		if ( 22 !== QueueWorker::calculate_backoff( 0, 22 ) ) {
			throw new \RuntimeException( 'Retry-After header should override default backoff.' );
		}
		if ( 300 !== QueueWorker::calculate_backoff( 0, 9999 ) ) {
			throw new \RuntimeException( 'Retry-After must cap cleanly at 300s.' );
		}
		if ( 15 !== QueueWorker::calculate_backoff( 0, null, true ) || 60 !== QueueWorker::calculate_backoff( 3, null, true ) ) {
			throw new \RuntimeException( 'Rate-limit cooldown backoff schedule mismatch.' );
		}

		// Verify token/quota rate-limit detection & provider retryDelay/message parsing.
		$rate_ex = new ProviderException( 'Quota exceeded for tokens per minute (TPM). Please retry in 38.4s.', 429 );
		if ( ! $rate_ex->is_rate_limit() || ! $rate_ex->is_retryable() ) {
			throw new \RuntimeException( 'HTTP 429 token quota exception must be detected as rate_limit & retryable.' );
		}
		$parsed_google = ProviderException::parse_retry_after( null, '{"error":{"details":[{"retryDelay":"42s"}]}}', '' );
		if ( 44 !== $parsed_google ) {
			throw new \RuntimeException( 'Google retryDelay parsing mismatch: ' . var_export( $parsed_google, true ) );
		}
		$parsed_msg = ProviderException::parse_retry_after( null, '', 'Rate limit reached. Please try again in 1m20s.' );
		if ( 82 !== $parsed_msg ) {
			throw new \RuntimeException( 'Message 1m20s retry parsing mismatch: ' . var_export( $parsed_msg, true ) );
		}
	}

	public function test_translation_service_failover_to_fallback_provider_on_primary_error(): void {
		$settings = new Settings();
		$crypto   = new Crypto();
		$service  = new TranslationService(
			$settings,
			new TranslationRepo(),
			new GlossaryRepo(),
			new LogRepo(),
			new HtmlTokenizer(),
			new ProviderFactory( $settings, $crypto, new PromptBuilder() )
		);

		$primary_calls  = 0;
		$fallback_calls = 0;

		$failing_primary = new class( $primary_calls ) implements ProviderInterface {
			private int $calls;
			public function __construct( int &$calls ) {
				$this->calls = &$calls;
			}
			public function get_id(): string {
				return 'gemini';
			}
			public function get_label(): string {
				return 'Gemini Primary';
			}
			public function translate_batch( array $items, string $source_locale, string $target_locale, array $context = array() ): array {
				++$this->calls;
				throw new ProviderException( 'Quota exceeded (429)', 429 );
			}
			public function test_connection(): array {
				return array( 'ok' => false, 'message' => 'rate limited', 'latency_ms' => 10 );
			}
		};

		$backup_provider = new class( $fallback_calls ) implements ProviderInterface {
			private int $calls;
			public function __construct( int &$calls ) {
				$this->calls = &$calls;
			}
			public function get_id(): string {
				return 'deepl';
			}
			public function get_label(): string {
				return 'DeepL Fallback';
			}
			public function translate_batch( array $items, string $source_locale, string $target_locale, array $context = array() ): array {
				++$this->calls;
				$out = array();
				foreach ( $items as $k => $v ) {
					$out[ $k ] = 'Fallback: ' . $v;
				}
				return $out;
			}
			public function test_connection(): array {
				return array( 'ok' => true, 'message' => 'ok', 'latency_ms' => 5 );
			}
		};

		$service->set_provider_override( $failing_primary );
		$service->set_fallback_provider_override( $backup_provider );

		$res = $service->translate_field( 'Halo Dunia', 'en_US', 'string', 0, '', false, false );
		if ( 1 !== $primary_calls || 1 !== $fallback_calls ) {
			throw new \RuntimeException( "Expected 1 primary & 1 fallback call, got primary={$primary_calls}, fallback={$fallback_calls}" );
		}
		if ( 'Fallback: Halo Dunia' !== $res['text'] || 'deepl' !== ( $res['provider'] ?? '' ) ) {
			throw new \RuntimeException( 'Failover translation or provider attribution mismatch: ' . json_encode( $res ) );
		}

		$batch = $service->translate_plain_batch( array( 'a' => 'Satu', 'b' => 'Dua' ), 'en_US' );
		if ( 'deepl' !== ( $batch['provider'] ?? '' ) || 'Fallback: Satu' !== ( $batch['translations']['a'] ?? '' ) ) {
			throw new \RuntimeException( 'Batch failover failed: ' . json_encode( $batch ) );
		}
	}
}
