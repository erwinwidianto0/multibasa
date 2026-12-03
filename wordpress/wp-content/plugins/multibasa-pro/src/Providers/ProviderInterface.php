<?php
/**
 * Unified BYOK translation provider adapter interface.
 *
 * @package MultiBasa\Providers
 */

declare(strict_types=1);

namespace MultiBasa\Providers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface ProviderInterface {

	/**
	 * Unique machine identifier (e.g., 'gemini', 'deepl', 'openai', 'libretranslate').
	 */
	public function get_id(): string;

	/**
	 * Human-readable provider display name.
	 */
	public function get_label(): string;

	/**
	 * Translate an associative array of [key => source_text] in a single batched API call.
	 *
	 * @param array<string, string> $items         Map of key => shielded source string.
	 * @param string                $source_locale Source WP locale (e.g., 'id_ID').
	 * @param string                $target_locale Target WP locale (e.g., 'en_US').
	 * @param array<string, mixed>  $context       ['brand_voice', 'custom_instructions', 'glossary', 'strict_repair'].
	 * @return array<string, string> Map of key => translated string.
	 * @throws ProviderException On HTTP, auth, rate-limit, or malformed response errors.
	 */
	public function translate_batch(
		array $items,
		string $source_locale,
		string $target_locale,
		array $context = array()
	): array;

	/**
	 * Lightweight connectivity check for the Admin UI "Tes Koneksi" button.
	 *
	 * @return array{ok: bool, message: string, latency_ms: int}
	 */
	public function test_connection(): array;
}
