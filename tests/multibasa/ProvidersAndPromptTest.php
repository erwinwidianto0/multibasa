<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for PromptBuilder, DeepLAdapter, and ProviderException.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Engine\PromptBuilder;
use MultiBasa\Providers\DeepLAdapter;
use MultiBasa\Providers\GeminiAdapter;
use MultiBasa\Providers\LibreTranslateAdapter;
use MultiBasa\Providers\ProviderException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ProvidersAndPromptTest {

	public function test_prompt_builder_injects_brand_voice_glossary_and_repair_rules(): void {
		$pb  = new PromptBuilder();
		$sys = $pb->build_system_prompt(
			'id_ID',
			'en_US',
			array(
				'brand_voice'         => 'friendly_umkm',
				'glossary'            => array( 'Keranjang' => 'Shopping Cart' ),
				'custom_instructions' => 'Use concise button labels.',
				'strict_repair'       => true,
			)
		);

		if (
			! str_contains( $sys, '"Keranjang" => "Shopping Cart"' ) ||
			! str_contains( $sys, 'CRITICAL REPAIR' ) ||
			! str_contains( $sys, 'Use concise button labels.' )
		) {
			throw new \RuntimeException( 'PromptBuilder did not include expected sections.' );
		}
	}

	public function test_prompt_builder_parses_fenced_json_response(): void {
		$pb     = new PromptBuilder();
		$raw    = "```json\n{\"k1\": \"Hello World\", \"k2\": \"Order Now\"}\n```";
		$parsed = $pb->parse_json_response( $raw, array( 'k1' => 'Halo', 'k2' => 'Pesan' ) );

		if ( ! is_array( $parsed ) || 'Hello World' !== ( $parsed['k1'] ?? '' ) || 'Order Now' !== ( $parsed['k2'] ?? '' ) ) {
			throw new \RuntimeException( 'Failed to parse fenced JSON LLM response.' );
		}
	}

	public function test_deepl_auto_detects_free_vs_pro_endpoint(): void {
		$free = new DeepLAdapter( 'demo-deepl-key' . ':fx' );
		$pro  = new DeepLAdapter( 'demo-deepl-pro-key' );

		if ( 'https://api-free.deepl.com/v2' !== $free->resolve_base_url() ) {
			throw new \RuntimeException( 'DeepL Free endpoint not detected.' );
		}
		if ( 'https://api.deepl.com/v2' !== $pro->resolve_base_url() ) {
			throw new \RuntimeException( 'DeepL Pro endpoint not detected.' );
		}
		if (
			'PT-BR' !== DeepLAdapter::resolve_target_lang( 'pt_BR' ) ||
			'EN-GB' !== DeepLAdapter::resolve_target_lang( 'en_GB' ) ||
			'ZH-HANT' !== DeepLAdapter::resolve_target_lang( 'zh_TW' ) ||
			'ES-419' !== DeepLAdapter::resolve_target_lang( 'es_MX' ) ||
			'EN' !== DeepLAdapter::resolve_source_lang( 'en_GB' ) ||
			'PT' !== DeepLAdapter::resolve_source_lang( 'pt_BR' ) ||
			'ZH' !== DeepLAdapter::resolve_source_lang( 'zh_TW' )
		) {
			throw new \RuntimeException( 'DeepL regional target/source code resolution failed.' );
		}
		if (
			'zt' !== LibreTranslateAdapter::resolve_lang_code( 'zh_TW' ) ||
			'tl' !== LibreTranslateAdapter::resolve_lang_code( 'fil' ) ||
			'nb' !== LibreTranslateAdapter::resolve_lang_code( 'nb_NO' )
		) {
			throw new \RuntimeException( 'LibreTranslate regional/3-letter language code resolution failed.' );
		}
	}

	public function test_provider_exception_marks_429_and_503_retryable_but_not_401(): void {
		$rate_limited = new ProviderException( 'Too many requests', 429, 12 );
		$unauthorized = new ProviderException( 'Bad key', 401 );

		if ( ! $rate_limited->is_retryable() || 12 !== $rate_limited->get_retry_after() ) {
			throw new \RuntimeException( 'HTTP 429 should be retryable with Retry-After=12.' );
		}
		if ( $unauthorized->is_retryable() ) {
			throw new \RuntimeException( 'HTTP 401 should NOT be retryable.' );
		}
	}

	public function test_gemini_interactions_api_v1_payload_models_and_steps_extraction(): void {
		$models = GeminiAdapter::recommended_models();
		foreach ( array( 'gemini-4-hydrogen', 'gemini-3.5-flash-lite', 'gemini-3.8-flash', 'gemini-4-neon', 'gemini-4-carbon', 'gemma-4-31b-it' ) as $expected ) {
			if ( ! isset( $models[ $expected ] ) ) {
				throw new \RuntimeException( "Missing Google AI Studio model in catalog: {$expected}" );
			}
		}
		if ( isset( $models['gemini-4-argon'] ) ) {
			throw new \RuntimeException( 'Deprecated gemini-4-argon must not be listed in recommended_models().' );
		}

		// Deprecated model strings upgrade transparently.
		if ( 'gemini-4-carbon' !== GeminiAdapter::normalize_model( 'gemini-4-argon' ) ) {
			throw new \RuntimeException( 'Deprecated gemini-4-argon should map to gemini-4-carbon.' );
		}
		if ( 'gemini-4-hydrogen' !== GeminiAdapter::normalize_model( 'gemini-2.5-flash' ) ) {
			throw new \RuntimeException( 'Deprecated gemini-2.5-flash should map to gemini-4-hydrogen.' );
		}
		if ( 'gemini-3.5-flash-lite' !== GeminiAdapter::normalize_model( 'gemini-2.5-flash-lite' ) ) {
			throw new \RuntimeException( 'Deprecated gemini-2.5-flash-lite should map to gemini-3.5-flash-lite.' );
		}
		if ( 'gemini-3.8-flash' !== GeminiAdapter::normalize_model( 'gemini-2.5-pro' ) ) {
			throw new \RuntimeException( 'Deprecated gemini-2.5-pro should map to gemini-3.8-flash.' );
		}

		// Interactions API v1 payload uses `store: false`, `response_format` JSON schema, and zero deprecated `temperature`.
		$adapter = new GeminiAdapter( 'demo-gemini-key', 'gemini-4-hydrogen' );
		$payload = $adapter->build_interaction_payload( array( 'title' => 'Halo Dunia' ), 'id_ID', 'en_US' );

		if ( 'gemini-4-hydrogen' !== ( $payload['model'] ?? '' ) || false !== ( $payload['store'] ?? true ) ) {
			throw new \RuntimeException( 'Interactions API payload missing model or stateless store=false.' );
		}
		if ( 'application/json' !== ( $payload['response_format']['mime_type'] ?? '' ) || ! isset( $payload['response_format']['schema']['properties']['title'] ) ) {
			throw new \RuntimeException( 'Interactions API payload missing structured JSON response_format schema.' );
		}
		if ( isset( $payload['generation_config']['temperature'] ) || 'low' !== ( $payload['generation_config']['thinking_level'] ?? '' ) ) {
			throw new \RuntimeException( 'Gemini 4 payload must use thinking_level=low without deprecated temperature.' );
		}

		// Non-Gemini-4 model (e.g., Gemma 4) omits Gemini-4 thinking_level.
		$gemma   = new GeminiAdapter( 'demo-gemini-key', 'gemma-4-31b-it' );
		$g_pay   = $gemma->build_interaction_payload( array( 'title' => 'Halo' ), 'id_ID', 'en_US' );
		if ( isset( $g_pay['generation_config'] ) ) {
			throw new \RuntimeException( 'Gemma 4 payload should not force Gemini-4 thinking_level.' );
		}

		// Multi-step response extraction ignores `thought` steps and joins trailing `model_output` text.
		$extracted = GeminiAdapter::extract_interaction_text(
			array(
				'status' => 'completed',
				'steps'  => array(
					array( 'type' => 'thought', 'summary' => 'Translating title...' ),
					array(
						'type'    => 'model_output',
						'content' => array(
							array( 'type' => 'text', 'text' => '{"title":' ),
							array( 'type' => 'text', 'text' => '"Hello World"}' ),
						),
					),
				),
			)
		);
		if ( '{"title":"Hello World"}' !== $extracted ) {
			throw new \RuntimeException( 'Failed to extract model_output text from Interactions API steps: ' . $extracted );
		}
	}
}
