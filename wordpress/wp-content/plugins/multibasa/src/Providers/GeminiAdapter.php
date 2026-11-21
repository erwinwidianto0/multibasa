<?php
/**
 * Google Gemini REST API BYOK Adapter (Free & Paid tiers, structured JSON output).
 *
 * Security: API key is sent via the `x-goog-api-key` header (never in the URL query string).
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

	private string $api_key;
	private string $model;
	private PromptBuilder $prompts;

	public function __construct( string $api_key, string $model = 'gemini-2.5-flash', ?PromptBuilder $prompts = null ) {
		$this->api_key = trim( $api_key );
		$this->model   = '' !== trim( $model ) ? trim( $model ) : 'gemini-2.5-flash';
		$this->prompts = $prompts ?? new PromptBuilder();
	}

	public function get_id(): string {
		return 'gemini';
	}

	public function get_label(): string {
		return 'Google Gemini';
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
			throw new ProviderException( 'Google Gemini API key is not configured.', 401 );
		}

		$safe_model = (string) preg_replace( '/[^a-zA-Z0-9._-]/', '', $this->model );
		$endpoint   = 'https://generativelanguage.googleapis.com/v1beta/models/' . $safe_model . ':generateContent';

		$payload = array(
			'systemInstruction' => array(
				'parts' => array(
					array( 'text' => $this->prompts->build_system_prompt( $source_locale, $target_locale, $context ) ),
				),
			),
			'contents'          => array(
				array(
					'role'  => 'user',
					'parts' => array(
						array( 'text' => $this->prompts->build_user_prompt( $items ) ),
					),
				),
			),
			'generationConfig'  => array(
				'temperature'      => 0.2,
				'responseMimeType' => 'application/json',
			),
		);

		$response = wp_safe_remote_post(
			$endpoint,
			array(
				'timeout' => 45,
				'headers' => array(
					'Content-Type'   => 'application/json',
					'x-goog-api-key' => $this->api_key,
				),
				'body'    => (string) wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new ProviderException( 'Gemini network error: ' . $response->get_error_message(), 503 );
		}

		$code        = (int) wp_remote_retrieve_response_code( $response );
		$body        = (string) wp_remote_retrieve_body( $response );
		$retry_after = $this->parse_retry_after( wp_remote_retrieve_header( $response, 'retry-after' ) );

		if ( $code < 200 || $code >= 300 ) {
			$decoded = json_decode( $body, true );
			$msg     = is_array( $decoded ) && isset( $decoded['error']['message'] )
				? (string) $decoded['error']['message']
				: "Gemini API returned HTTP {$code}.";
			throw new ProviderException( $msg, $code, $retry_after );
		}

		$data = json_decode( $body, true );
		$text = (string) ( $data['candidates'][0]['content']['parts'][0]['text'] ?? '' );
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
					'message'    => 'Gemini responded without translated output.',
					'latency_ms' => $ms,
				);
			}
			return array(
				'ok'         => true,
				'message'    => sprintf( 'Terhubung ke Google Gemini (%s) — %dms', $this->model, $ms ),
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
