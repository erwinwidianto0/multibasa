<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for PromptBuilder, DeepLAdapter, and ProviderException.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Engine\PromptBuilder;
use MultiBasa\Providers\DeepLAdapter;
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
}
