<?php
/**
 * Factory resolving the active BYOK AI provider adapter.
 *
 * @package MultiBasa\Providers
 */

declare(strict_types=1);

namespace MultiBasa\Providers;

use MultiBasa\Core\Crypto;
use MultiBasa\Core\Settings;
use MultiBasa\Engine\PromptBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ProviderFactory {

	private Settings $settings;
	private Crypto $crypto;
	private PromptBuilder $prompts;

	public function __construct( Settings $settings, Crypto $crypto, ?PromptBuilder $prompts = null ) {
		$this->settings = $settings;
		$this->crypto   = $crypto;
		$this->prompts  = $prompts ?? new PromptBuilder();
	}

	/**
	 * Build a provider adapter for the requested or currently configured provider slug.
	 *
	 * @param ?string $provider_id Optional provider override ('gemini'|'deepl'|'openai'|'libretranslate').
	 * @return ProviderInterface
	 */
	public function make( ?string $provider_id = null ): ProviderInterface {
		$all    = $this->settings->all();
		$id     = null !== $provider_id && '' !== $provider_id ? $provider_id : (string) ( $all['provider'] ?? 'gemini' );
		$models = is_array( $all['provider_models'] ?? null ) ? $all['provider_models'] : array();
		$key    = $this->crypto->get_provider_key( $id );

		return match ( $id ) {
			'deepl'          => new DeepLAdapter( $key ),
			'openai'         => new OpenAICompatibleAdapter(
				$key,
				(string) ( $models['openai'] ?? 'gpt-4o-mini' ),
				(string) ( $all['openai_base_url'] ?? 'https://api.openai.com/v1' ),
				$this->prompts
			),
			'libretranslate' => new LibreTranslateAdapter(
				(string) ( $all['libretranslate_url'] ?? '' ),
				$key
			),
			default          => new GeminiAdapter(
				$key,
				(string) ( $models['gemini'] ?? GeminiAdapter::DEFAULT_MODEL ),
				$this->prompts
			),
		};
	}
}
