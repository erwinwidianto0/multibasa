<?php
/**
 * Google AI Studio / Gemini Interactions API BYOK Adapter (v1 Interactions API, structured JSON output).
 *
 * Security: API key is sent strictly via the `x-goog-api-key` header (never in the URL query string).
 * Endpoint: `POST https://generativelanguage.googleapis.com/v1/interactions` (`Api-Revision: 2026-05-20`).
 *
 * @package MultiBasa\Providers
 */

declare(strict_types=1);

namespace MultiBasa\Providers;

use MultiBasa\Engine\PromptBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class GeminiAdapter implements ProviderInterface {

	public const DEFAULT_MODEL = 'gemini-4-hydrogen';
	// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Dedicated BYOK multi-provider translator supporting WP 6.4+.
	public const ENDPOINT_URL  = 'https://generativelanguage.googleapis.com/v1/interactions';
	public const API_REVISION  = '2026-05-20';

	private string $api_key;
	private string $model;
	private PromptBuilder $prompts;

	public function __construct( string $api_key, string $model = self::DEFAULT_MODEL, ?PromptBuilder $prompts = null ) {
		$this->api_key = trim( $api_key );
		$this->model   = self::normalize_model( $model );
		$this->prompts = $prompts ?? new PromptBuilder();
	}

	public function get_id(): string {
		return 'gemini';
	}

	public function get_label(): string {
		return 'Google AI Studio (Gemini API)';
	}

	public function get_model(): string {
		return $this->model;
	}

	/**
	 * Official Google AI Studio text & multilingual models supported on the Interactions API.
	 *
	 * Verified against https://ai.google.dev/gemini-api/docs/models & /deprecations (2026-12-04).
	 * Deprecated models (e.g. `gemini-4-argon`, deprecated 2026-12-15 -> `gemini-4-carbon`) are
	 * intentionally omitted from new setup recommendations and upgraded in `normalize_model()`.
	 *
	 * @return array<string, string> Map of model_id => human label.
	 */
	public static function recommended_models(): array {
		return array(
			'gemini-4-hydrogen'        => 'Gemini 4 Hydrogen (Direkomendasikan · Cepat & Seimbang)',
			'gemini-3.5-flash-lite'    => 'Gemini 3.5 Flash-Lite (Tercepat & Paling Hemat)',
			'gemini-3.1-flash-lite'    => 'Gemini 3.1 Flash-Lite (Hemat Volume Tinggi)',
			'gemini-3.8-flash'         => 'Gemini 3.8 Flash (Stabil)',
			'gemini-4-neon'            => 'Gemini 4 Neon (Frontier Cepat · Paid Tier)',
			'gemini-4-carbon'          => 'Gemini 4 Carbon (Penalaran Terkuat · Paid Tier)',
			'gemini-flash-latest'      => 'Gemini Flash Latest (Alias Otomatis)',
			'gemini-flash-lite-latest' => 'Gemini Flash-Lite Latest (Alias Otomatis)',
			'gemini-pro-latest'        => 'Gemini Pro Latest (Alias Otomatis)',
			'gemma-4-31b-it'           => 'Gemma 4 31B IT (Open Model)',
			'gemma-4-26b-a4b-it'       => 'Gemma 4 26B A4B MoE (Open Model)',
		);
	}

	/**
	 * Deprecated or legacy Gemini model IDs with their official replacement targets.
	 *
	 * @return array<string, array{replacement: string, status: string, note: string}>
	 */
	public static function deprecated_models(): array {
		return array(
			'gemini-4-argon'        => array(
				'replacement' => 'gemini-4-carbon',
				'status'      => 'deprecated',
				'note'        => 'Deprecated effective 2026-12-15; automatically routed to gemini-4-carbon.',
			),
			'gemini-2.5-flash'      => array(
				'replacement' => self::DEFAULT_MODEL,
				'status'      => 'legacy',
				'note'        => 'Legacy model restricted to historical projects; upgraded to gemini-4-hydrogen.',
			),
			'gemini-2.5-flash-lite' => array(
				'replacement' => 'gemini-3.5-flash-lite',
				'status'      => 'legacy',
				'note'        => 'Legacy model; upgraded to gemini-3.5-flash-lite.',
			),
			'gemini-2.5-pro'        => array(
				'replacement' => 'gemini-3.8-flash',
				'status'      => 'legacy',
				'note'        => 'Legacy model; upgraded to gemini-3.8-flash.',
			),
		);
	}

	/**
	 * Sanitize a model ID and transparently upgrade deprecated 1.5/2.0/2.5 and 4-argon model strings
	 * to active Google AI Studio equivalents.
	 *
	 * @param string $model Raw configured model string.
	 * @return string Safe active model ID.
	 */
	public static function normalize_model( string $model ): string {
		$clean = (string) preg_replace( '/[^a-zA-Z0-9._-]/', '', trim( $model ) );
		if ( '' === $clean ) {
			return self::DEFAULT_MODEL;
		}

		$lower = strtolower( $clean );
		if ( 'gemini-4-argon' === $lower || str_starts_with( $lower, 'gemini-4-argon-' ) ) {
			return 'gemini-4-carbon';
		}
		if ( str_starts_with( $lower, 'gemini-2.0-flash-lite' ) || str_starts_with( $lower, 'gemini-2.5-flash-lite' ) ) {
			return 'gemini-3.5-flash-lite';
		}
		if ( 'gemini-2.5-pro' === $lower || str_starts_with( $lower, 'gemini-2.5-pro-' ) ) {
			return 'gemini-3.8-flash';
		}
		if (
			str_starts_with( $lower, 'gemini-1.5-' ) ||
			str_starts_with( $lower, 'gemini-2.0-' ) ||
			str_starts_with( $lower, 'gemini-2.5-' )
		) {
			return self::DEFAULT_MODEL;
		}

		return $clean;
	}

	/**
	 * Build a spec-compliant Interactions API (`POST /v1/interactions`) request payload.
	 *
	 * @param array<string, string> $items         Keyed strings to translate.
	 * @param string                $source_locale Source WordPress locale.
	 * @param string                $target_locale Target WordPress locale.
	 * @param array<string, mixed>  $context       Prompt context (brand_voice, glossary, etc.).
	 * @return array<string, mixed>
	 */
	public function build_interaction_payload(
		array $items,
		string $source_locale,
		string $target_locale,
		array $context = array()
	): array {
		$schema_props = array();
		$required     = array();
		foreach ( array_keys( $items ) as $k ) {
			$key                  = (string) $k;
			$schema_props[ $key ] = array( 'type' => 'string' );
			$required[]           = $key;
		}

		$payload = array(
			'model'              => $this->model,
			'system_instruction' => $this->prompts->build_system_prompt( $source_locale, $target_locale, $context ),
			'input'              => $this->prompts->build_user_prompt( $items ),
			'store'              => false,
			'response_format'    => array(
				'type'      => 'text',
				'mime_type' => 'application/json',
				'schema'    => array(
					'type'       => 'object',
					'properties' => $schema_props,
					'required'   => $required,
				),
			),
		);

		// Keep Gemini 4 latency fast for batch translation (`low` is supported across all Gemini 4 models; `minimal` is rejected on Gemini 4).
		if ( str_starts_with( strtolower( $this->model ), 'gemini-4-' ) ) {
			$payload['generation_config'] = array(
				'thinking_level' => 'low',
			);
		}

		return $payload;
	}

	/**
	 * Extract the final model text output from an Interactions API response (`steps[]`),
	 * with safe fallback for legacy `outputs[]` / `candidates[]` payloads.
	 *
	 * @param array<string, mixed> $data Decoded JSON API response.
	 * @return string Extracted model text.
	 */
	public static function extract_interaction_text( array $data ): string {
		// Primary Interactions API schema (`Api-Revision: 2026-05-20`): trailing `model_output` steps.
		if ( isset( $data['steps'] ) && is_array( $data['steps'] ) ) {
			$chunks = array();
			for ( $i = count( $data['steps'] ) - 1; $i >= 0; $i-- ) {
				$step = $data['steps'][ $i ];
				if ( ! is_array( $step ) ) {
					continue;
				}
				if ( 'model_output' === (string) ( $step['type'] ?? '' ) ) {
					$step_text = '';
					foreach ( (array) ( $step['content'] ?? array() ) as $part ) {
						if ( is_array( $part ) && 'text' === (string) ( $part['type'] ?? '' ) && isset( $part['text'] ) ) {
							$step_text .= (string) $part['text'];
						}
					}
					if ( '' !== $step_text ) {
						array_unshift( $chunks, $step_text );
					}
				} elseif ( ! empty( $chunks ) ) {
					break;
				}
			}
			$joined = trim( implode( '', $chunks ) );
			if ( '' !== $joined ) {
				return $joined;
			}
		}

		// Secondary fallback: pre-revision `outputs[]` schema.
		if ( isset( $data['outputs'] ) && is_array( $data['outputs'] ) ) {
			$out = '';
			foreach ( $data['outputs'] as $item ) {
				if ( is_array( $item ) && 'text' === (string) ( $item['type'] ?? '' ) && isset( $item['text'] ) ) {
					$out .= (string) $item['text'];
				}
			}
			if ( '' !== trim( $out ) ) {
				return trim( $out );
			}
		}

		// Legacy generateContent fallback.
		return trim( (string) ( $data['candidates'][0]['content']['parts'][0]['text'] ?? '' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function translate_batch(
		array $items,
		string $source_locale,
		string $target_locale,
		array $context = array()
	): array {
		if ( empty( $items ) ) {
			return array();
		}
		if ( '' === $this->api_key ) {
			throw new ProviderException( 'Google AI Studio (Gemini) API key is not configured.', 401 );
		}

		$payload = $this->build_interaction_payload( $items, $source_locale, $target_locale, $context );

		$response = wp_safe_remote_post(
			self::ENDPOINT_URL,
			array(
				'timeout' => 60,
				'headers' => array(
					'Content-Type'   => 'application/json',
					'x-goog-api-key' => $this->api_key,
					'Api-Revision'   => self::API_REVISION,
				),
				'body'    => (string) wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new ProviderException( 'Gemini network error: ' . esc_html( $response->get_error_message() ), 503 );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );

		if ( $code < 200 || $code >= 300 ) {
			$decoded     = json_decode( $body, true );
			$msg         = is_array( $decoded ) && isset( $decoded['error']['message'] )
				? (string) $decoded['error']['message']
				: "Gemini API returned HTTP {$code}.";
			$retry_after = ProviderException::parse_retry_after(
				wp_remote_retrieve_header( $response, 'retry-after' ),
				$body,
				$msg
			);
			throw new ProviderException( esc_html( $msg ), absint( $code ), absint( $retry_after ) );
		}

		$data = json_decode( $body, true );
		$text = is_array( $data ) ? self::extract_interaction_text( $data ) : '';
		if ( '' === $text ) {
			throw new ProviderException( 'Gemini returned an empty response.', 502 );
		}

		$parsed = $this->prompts->parse_json_response( $text, $items );
		if ( null === $parsed ) {
			throw new ProviderException( 'Gemini returned invalid JSON translation payload.', 502 );
		}

		return $parsed;
	}

	/**
	 * {@inheritDoc}
	 */
	public function test_connection(): array {
		$start = microtime( true );
		try {
			$out = $this->translate_batch( array( 'ping' => 'Hello' ), 'en_US', 'id_ID' );
			$ms  = (int) round( ( microtime( true ) - $start ) * 1000 );
			if ( empty( $out['ping'] ) ) {
				return array(
					'ok'         => false,
					'message'    => 'Google AI Studio (Gemini) responded without translated output.',
					'latency_ms' => $ms,
				);
			}
			return array(
				'ok'         => true,
				'message'    => sprintf( 'Terhubung ke Google AI Studio / Gemini Interactions API (%s) — %dms', $this->model, $ms ),
				'latency_ms' => $ms,
			);
		} catch ( ProviderException $e ) {
			return array(
				'ok'         => false,
				'message'    => $e->getMessage(),
				'latency_ms' => (int) round( ( microtime( true ) - $start ) * 1000 ),
			);
		}
	}

	private function parse_retry_after( mixed $header ): ?int {
		if ( is_string( $header ) && ctype_digit( trim( $header ) ) ) {
			return max( 1, (int) trim( $header ) );
		}
		return null;
	}
}
