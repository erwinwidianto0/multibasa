<?php
/**
 * OpenAI & OpenAI-Compatible BYOK Adapter (OpenAI, OpenRouter, Groq, custom endpoints).
 *
 * Security: validates custom endpoint URLs via wp_http_validate_url() and sends
 * requests exclusively through wp_safe_remote_post() to prevent SSRF.
 *
 * @package MultiBasa\Providers
 */

declare(strict_types=1);

namespace MultiBasa\Providers;

use MultiBasa\Engine\PromptBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class OpenAICompatibleAdapter implements ProviderInterface {

	private string $api_key;
	private string $model;
	private string $base_url;
	private PromptBuilder $prompts;

	public function __construct(
		string $api_key,
		string $model = 'gpt-4o-mini',
		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Dedicated BYOK multi-provider translator supporting WP 6.4+.
		string $base_url = 'https://api.openai.com/v1',
		?PromptBuilder $prompts = null
	) {
		$this->api_key  = trim( $api_key );
		$this->model    = '' !== trim( $model ) ? trim( $model ) : 'gpt-4o-mini';
		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Dedicated BYOK multi-provider translator supporting WP 6.4+.
		$this->base_url = rtrim( trim( '' !== $base_url ? $base_url : 'https://api.openai.com/v1' ), '/' );
		$this->prompts  = $prompts ?? new PromptBuilder();
	}

	public function get_id(): string {
		return 'openai';
	}

	public function get_label(): string {
		return 'OpenAI / Compatible';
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
			throw new ProviderException( 'OpenAI-compatible API key is not configured.', 401 );
		}

		$endpoint = $this->base_url . '/chat/completions';
		if ( ! wp_http_validate_url( $endpoint ) ) {
			throw new ProviderException( 'Custom OpenAI endpoint URL failed SSRF safety validation.', 400 );
		}

		$payload = array(
			'model'           => $this->model,
			'temperature'     => 0.2,
			'response_format' => array( 'type' => 'json_object' ),
			'messages'        => array(
				array(
					'role'    => 'system',
					'content' => $this->prompts->build_system_prompt( $source_locale, $target_locale, $context ),
				),
				array(
					'role'    => 'user',
					'content' => $this->prompts->build_user_prompt( $items ),
				),
			),
		);

		$response = wp_safe_remote_post(
			$endpoint,
			array(
				'timeout' => 45,
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $this->api_key,
				),
				'body'    => (string) wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new ProviderException( 'OpenAI network error: ' . esc_html( $response->get_error_message() ), 503 );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );

		if ( $code < 200 || $code >= 300 ) {
			$decoded     = json_decode( $body, true );
			$msg         = is_array( $decoded ) && isset( $decoded['error']['message'] )
				? (string) $decoded['error']['message']
				: "OpenAI-compatible API returned HTTP {$code}.";
			$retry_after = ProviderException::parse_retry_after(
				wp_remote_retrieve_header( $response, 'retry-after' ),
				$body,
				$msg
			);
			throw new ProviderException( esc_html( $msg ), absint( $code ), absint( $retry_after ) );
		}

		$data = json_decode( $body, true );
		$text = (string) ( $data['choices'][0]['message']['content'] ?? '' );
		if ( '' === $text ) {
			throw new ProviderException( 'OpenAI-compatible API returned empty content.', 502 );
		}

		$parsed = $this->prompts->parse_json_response( $text, $items );
		if ( null === $parsed ) {
			throw new ProviderException( 'OpenAI-compatible API returned invalid JSON payload.', 502 );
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
			return array(
				'ok'         => ! empty( $out['ping'] ),
				'message'    => ! empty( $out['ping'] )
					? sprintf( 'Terhubung ke %s (%s) — %dms', $this->model, wp_parse_url( $this->base_url, PHP_URL_HOST ) ?: 'API', $ms )
					: 'API merespons tanpa hasil terjemahan.',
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
}
