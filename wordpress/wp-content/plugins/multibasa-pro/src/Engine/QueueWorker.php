<?php
/**
 * Asynchronous Bulk Translation Queue Worker.
 *
 * Uses Action Scheduler when available (WooCommerce), automatically falling back
 * to WP-Cron plus an Admin REST heartbeat `tick()` endpoint for shared hosting/XAMPP.
 * Implements HTTP 429/503 exponential backoff (5s -> 15s -> 45s) and Pause/Resume/Cancel.
 *
 * @package MultiBasa\Engine
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Engine;

use MultiBasa\Pro\Database\JobRepo;
use MultiBasa\Providers\ProviderException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class QueueWorker {

	public const CRON_HOOK              = 'mlbs_process_queue';
	public const MAX_RETRIES            = 3;
	public const MAX_RATE_LIMIT_RETRIES = 12;

	/**
	 * Exponential backoff schedule in seconds for transient 5xx errors (retry 1 -> 5s, retry 2 -> 15s, retry 3 -> 45s).
	 *
	 * @var array<int, int>
	 */
	private const BACKOFF_SECONDS = array( 5, 15, 45 );

	/**
	 * Cooldown schedule in seconds for token/rate-limit (HTTP 429 / TPM / RPM) auto-resume.
	 *
	 * @var array<int, int>
	 */
	private const RATE_LIMIT_BACKOFF_SECONDS = array( 15, 30, 45, 60, 60, 60, 90, 90, 120, 120, 180, 180 );

	private JobRepo $jobs;

	/**
	 * Registered job item handlers keyed by job_type ('posts', 'woocommerce', 'gettext', etc.).
	 *
	 * @var array<string, callable>
	 */
	private array $handlers = array();

	/**
	 * Optional per-item runtime authorization/validity callback executed right before processing each item.
	 *
	 * @var ?callable
	 */
	private $item_validator = null;

	public function __construct( JobRepo $jobs ) {
		$this->jobs = $jobs;
	}

	/**
	 * Register a runtime validator callback (`fn(string $job_type, mixed $item, int $created_by): bool|string`).
	 */
	public function set_item_validator( callable $validator ): void {
		$this->item_validator = $validator;
	}

	/**
	 * Register WordPress cron / Action Scheduler hook listeners.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( self::CRON_HOOK, array( $this, 'process_scheduled' ), 10, 1 );
	}

	/**
	 * Register an item processor callback for a job type.
	 *
	 * Handler signature: `function( mixed $item, string $target_locale, array $options ): void`
	 *
	 * @param string   $job_type Job type slug.
	 * @param callable $handler  Item processor callback.
	 * @return void
	 */
	public function register_handler( string $job_type, callable $handler ): void {
		$this->handlers[ $job_type ] = $handler;
	}

	/**
	 * Enqueue a new bulk translation job and schedule background execution.
	 *
	 * @param string               $job_type      Job type ('posts', 'woocommerce', 'gettext').
	 * @param string               $target_locale Target WP locale.
	 * @param array<int, mixed>    $items         List of item IDs or string descriptors to process.
	 * @param array<string, mixed> $options       Optional flags (e.g., 'overwrite_manual', 'batch_size').
	 * @param ?int                 $created_by    Optional explicit creator user ID (defaults to current logged-in user).
	 * @return int Created Job ID.
	 */
	public function enqueue( string $job_type, string $target_locale, array $items, array $options = array(), ?int $created_by = null ): int {
		$items    = array_values( $items );
		$owner_id = null !== $created_by
			? max( 0, $created_by )
			: ( function_exists( 'get_current_user_id' ) ? absint( get_current_user_id() ) : 0 );
		$payload  = array(
			'items'   => $items,
			'cursor'  => 0,
			'options' => $options,
		);

		$job_id = $this->jobs->create( $job_type, $target_locale, $payload, count( $items ), $owner_id );
		if ( $job_id > 0 ) {
			$this->schedule_tick( $job_id, 0 );
		}

		return $job_id;
	}

	/**
	 * Pause, resume, or cancel an existing job.
	 *
	 * @param int    $job_id Job ID.
	 * @param string $action 'pause' | 'resume' | 'cancel'.
	 * @return bool
	 */
	public function control( int $job_id, string $action ): bool {
		return match ( $action ) {
			'pause'  => $this->jobs->set_status( $job_id, 'paused' ),
			'cancel' => $this->jobs->set_status( $job_id, 'cancelled' ),
			'resume' => $this->resume( $job_id ),
			default  => false,
		};
	}

	/**
	 * Cron / Action Scheduler callback.
	 *
	 * @param ?int $job_id Optional explicit Job ID.
	 * @return void
	 */
	public function process_scheduled( ?int $job_id = null ): void {
		if ( null !== $job_id && $job_id > 0 ) {
			$this->tick( $job_id );
			return;
		}

		$next = $this->jobs->get_next_runnable();
		if ( null !== $next ) {
			$this->tick( (int) $next['id'] );
		}
	}

	/**
	 * Process a small batch of items for a single job (safe under < 15s PHP execution limit).
	 *
	 * Commits progress after every item so partial work is never lost on HTTP 429 or timeout.
	 *
	 * @param int $job_id     Job ID.
	 * @param int $batch_size Items per tick (default 5).
	 * @return array<string, mixed> Updated job state summary.
	 */
	public function tick( int $job_id, int $batch_size = 5 ): array {
		$job = $this->jobs->find( $job_id );
		if ( null === $job ) {
			return array(
				'ok'      => false,
				'message' => 'Job not found.',
			);
		}

		if ( in_array( $job['status'], array( 'paused', 'cancelled', 'completed', 'failed' ), true ) ) {
			return array(
				'ok'  => true,
				'job' => $job,
			);
		}

		// Strictly honor scheduled cooldown (`next_run_at`) so Admin heartbeat polling never burns retries while waiting for token limits to reset.
		if ( 'queued' === $job['status'] && ! empty( $job['next_run_at'] ) && (int) ( $job['retry_count'] ?? 0 ) > 0 ) {
			$next_ts = strtotime( (string) $job['next_run_at'] . ' UTC' );
			if ( false !== $next_ts && $next_ts > time() ) {
				return array(
					'ok'           => true,
					'waiting'      => true,
					'retrying'     => true,
					'wait_seconds' => max( 1, $next_ts - time() ),
					'job'          => $job,
				);
			}
		}

		$job_type = (string) $job['job_type'];
		if ( ! isset( $this->handlers[ $job_type ] ) ) {
			$this->jobs->update(
				$job_id,
				array(
					'status'     => 'failed',
					'last_error' => "No registered queue handler for job type: {$job_type}",
				)
			);
			return array(
				'ok'  => false,
				'job' => $this->jobs->find( $job_id ),
			);
		}

		if ( ! $this->jobs->claim_for_tick( $job_id, 120 ) ) {
			return array(
				'ok'     => true,
				'locked' => true,
				'job'    => $this->jobs->find( $job_id ) ?? $job,
			);
		}

		// Reload authoritative row right after acquiring exclusive tick lock.
		$job = $this->jobs->find( $job_id ) ?? $job;

		$payload    = is_array( $job['payload'] ) ? $job['payload'] : array();
		$items      = is_array( $payload['items'] ?? null ) ? $payload['items'] : array();
		$cursor     = (int) ( $payload['cursor'] ?? 0 );
		$options    = is_array( $payload['options'] ?? null ) ? $payload['options'] : array();
		$batch_cap  = max( 1, (int) ( $options['batch_size'] ?? $batch_size ) );
		$processed  = (int) $job['processed_items'];
		$failed     = (int) $job['failed_items'];
		$retries    = (int) $job['retry_count'];
		$locale     = (string) $job['target_locale'];
		$handler    = $this->handlers[ $job_type ];
		$total      = count( $items );
		$processed_in_tick = 0;

		while ( $cursor < $total && $processed_in_tick < $batch_cap ) {
			// Re-check status before each item so Pause/Cancel takes effect immediately.
			$fresh = $this->jobs->find( $job_id );
			if ( null === $fresh || in_array( $fresh['status'], array( 'paused', 'cancelled' ), true ) ) {
				return array(
					'ok'  => true,
					'job' => $fresh ?? $job,
				);
			}

			$created_by = (int) ( $fresh['created_by'] ?? $job['created_by'] ?? 0 );
			if ( null !== $this->item_validator ) {
				$valid = ( $this->item_validator )( $job_type, $items[ $cursor ], $created_by );
				if ( true !== $valid ) {
					$reason = is_string( $valid ) && '' !== $valid
						? $valid
						: 'Item antrean dilewati karena tidak lagi tersedia atau tidak memiliki izin akses.';
					++$cursor;
					++$failed;
					++$processed_in_tick;
					$payload['cursor'] = $cursor;
					$this->jobs->update(
						$job_id,
						array(
							'failed_items' => $failed,
							'retry_count'  => 0,
							'payload'      => $payload,
							'last_error'   => $reason,
						)
					);
					continue;
				}
			}

			try {
				$res = $handler( $items[ $cursor ], $locale, $options );
				if ( false === $res ) {
					throw new \RuntimeException( 'Item terjemahan gagal diproses oleh handler antrean.' );
				}
				++$cursor;
				++$processed;
				$retries = 0;
				++$processed_in_tick;

				$payload['cursor'] = $cursor;
				$this->jobs->update(
					$job_id,
					array(
						'processed_items' => $processed,
						'retry_count'     => 0,
						'payload'         => $payload,
						'last_error'      => null,
					)
				);
			} catch ( ProviderException $e ) {
				$is_rate_limit = $e->is_rate_limit();
				$max_retries   = $is_rate_limit ? self::MAX_RATE_LIMIT_RETRIES : self::MAX_RETRIES;

				if ( $e->is_retryable() && $retries < $max_retries ) {
					$delay = self::calculate_backoff( $retries, $e->get_retry_after(), $is_rate_limit );
					++$retries;
					$next_at = gmdate( 'Y-m-d H:i:s', time() + $delay );
					$msg     = $is_rate_limit
						? sprintf(
							'Kuota token / rate limit tercapai — melanjutkan otomatis dalam %d dtk (percobaan %d/%d): %s',
							$delay,
							$retries,
							$max_retries,
							$e->getMessage()
						)
						: sprintf(
							'Gangguan sementara API — mencoba ulang dalam %d dtk (percobaan %d/%d): %s',
							$delay,
							$retries,
							$max_retries,
							$e->getMessage()
						);

					$this->jobs->update(
						$job_id,
						array(
							'status'      => 'queued',
							'retry_count' => $retries,
							'next_run_at' => $next_at,
							'last_error'  => $msg,
						)
					);
					$this->schedule_tick( $job_id, $delay );

					return array(
						'ok'           => true,
						'retrying'     => true,
						'waiting'      => true,
						'wait_seconds' => $delay,
						'delay'        => $delay,
						'job'          => $this->jobs->find( $job_id ),
					);
				}

				// If token/rate-limit still persists after all automatic cooldown retries, PAUSE on the exact item (never skip or falsely mark completed).
				if ( $is_rate_limit ) {
					$this->jobs->update(
						$job_id,
						array(
							'status'      => 'paused',
							'retry_count' => 0,
							'next_run_at' => null,
							'last_error'  => sprintf(
								'Kuota token API masih habis setelah %d kali percobaan otomatis. Antrean dijeda tepat di item #%d — klik Lanjutkan saat kuota siap: %s',
								$max_retries,
								$cursor + 1,
								$e->getMessage()
							),
						)
					);
					return array(
						'ok'  => true,
						'job' => $this->jobs->find( $job_id ),
					);
				}

				// Non-retryable auth/config error halts job immediately; per-item error advances cursor.
				if ( in_array( $e->get_http_status(), array( 401, 403 ), true ) ) {
					$this->jobs->update(
						$job_id,
						array(
							'status'     => 'failed',
							'last_error' => $e->getMessage(),
						)
					);
					return array(
						'ok'  => false,
						'job' => $this->jobs->find( $job_id ),
					);
				}

				++$cursor;
				++$failed;
				++$processed_in_tick;
				$payload['cursor'] = $cursor;
				$this->jobs->update(
					$job_id,
					array(
						'failed_items' => $failed,
						'retry_count'  => 0,
						'payload'      => $payload,
						'last_error'   => $e->getMessage(),
					)
				);
			} catch ( \Throwable $e ) {
				++$cursor;
				++$failed;
				++$processed_in_tick;
				$payload['cursor'] = $cursor;
				$this->jobs->update(
					$job_id,
					array(
						'failed_items' => $failed,
						'retry_count'  => 0,
						'payload'      => $payload,
						'last_error'   => $e->getMessage(),
					)
				);
			}
		}

		if ( $cursor >= $total ) {
			$final_status = ( $failed > 0 && 0 === $processed ) ? 'failed' : 'completed';
			$this->jobs->update(
				$job_id,
				array(
					'status'      => $final_status,
					'next_run_at' => null,
				)
			);
		} else {
			$this->jobs->update(
				$job_id,
				array(
					'status'      => 'queued',
					'next_run_at' => gmdate( 'Y-m-d H:i:s', time() + 2 ),
				)
			);
			$this->schedule_tick( $job_id, 2 );
		}

		return array(
			'ok'  => true,
			'job' => $this->jobs->find( $job_id ),
		);
	}

	/**
	 * Compute retry delay in seconds (honors Retry-After header/body when present).
	 *
	 * @param int  $retry_index   Zero-based retry attempt index.
	 * @param ?int $retry_after   Provider Retry-After value in seconds.
	 * @param bool $is_rate_limit Whether the failure is a token/quota rate limit (uses longer cooldown window).
	 * @return int Seconds to wait before next tick.
	 */
	public static function calculate_backoff( int $retry_index, ?int $retry_after = null, bool $is_rate_limit = false ): int {
		if ( null !== $retry_after && $retry_after > 0 ) {
			return min( 300, $retry_after );
		}
		if ( $is_rate_limit ) {
			return self::RATE_LIMIT_BACKOFF_SECONDS[ $retry_index ] ?? 180;
		}
		return self::BACKOFF_SECONDS[ $retry_index ] ?? 45;
	}

	private function resume( int $job_id ): bool {
		$ok = $this->jobs->update(
			$job_id,
			array(
				'status'      => 'queued',
				'retry_count' => 0,
				'next_run_at' => function_exists( 'current_time' ) ? current_time( 'mysql', true ) : gmdate( 'Y-m-d H:i:s' ),
				'last_error'  => null,
			)
		);
		if ( $ok ) {
			$this->schedule_tick( $job_id, 0 );
		}
		return $ok;
	}

	/**
	 * Schedule the next background batch using Action Scheduler (preferred) or WP-Cron.
	 *
	 * @param int $job_id        Job ID.
	 * @param int $delay_seconds Delay in seconds.
	 * @return void
	 */
	private function schedule_tick( int $job_id, int $delay_seconds ): void {
		$timestamp = time() + max( 0, $delay_seconds );

		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( $timestamp, self::CRON_HOOK, array( 'job_id' => $job_id ), 'multibasa' );
			return;
		}

		if ( function_exists( 'wp_schedule_single_event' ) ) {
			wp_schedule_single_event( $timestamp, self::CRON_HOOK, array( $job_id ) );
		}
	}
}
