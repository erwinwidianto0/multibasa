<?php
/**
 * Deterministic prompt builder for LLM translation adapters (Gemini, OpenAI-compatible).
 *
 * Injects Brand Voice / Tone presets, Indonesian & regional nuance hints, glossary pairs,
 * and strict JSON + placeholder preservation rules.
 *
 * @package MultiBasa\Engine
 */

declare(strict_types=1);

namespace MultiBasa\Engine;

use MultiBasa\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PromptBuilder {

	/**
	 * Tone / Brand Voice guidance descriptions.
	 *
	 * @var array<string, string>
	 */
	private const VOICE_GUIDES = array(
		'natural_professional' => 'Clear, natural, and professional. Avoid literal word-for-word machine phrasing.',
		'friendly_umkm'        => 'Warm, approachable, and trustworthy for small business / e-commerce customers (natural modern Indonesian "Anda/Kami" or friendly English).',
		'formal_business'      => 'Formal corporate and institutional register suitable for official profiles, legal notices, and B2B.',
		'casual'               => 'Relaxed, conversational, modern everyday phrasing without slang overload.',
		'academic'             => 'Precise, objective, and scholarly terminology.',
		'hospitality'          => 'Welcoming, evocative, and polished tone tailored for tourism, hotels, restaurants, and villas.',
	);

	/**
	 * Locale-specific linguistic nuance hints.
	 *
	 * @var array<string, string>
	 */
	private const LOCALE_HINTS = array(
		'id_ID' => 'Modern, natural Bahasa Indonesia (KBBI-aware, luwes, never stiff literal translation).',
		'en_US' => 'Natural, idiomatic American English.',
		'en_GB' => 'Natural, idiomatic British English (UK spelling and conventions).',
		'en_AU' => 'Natural, idiomatic Australian English.',
		'ms_MY' => 'Natural Standard Bahasa Melayu (Malaysian usage, distinct from Indonesian idioms).',
		'ar'    => 'Modern Standard Arabic suitable for right-to-left (RTL) web interfaces.',
		'he_IL' => 'Modern Israeli Hebrew suitable for right-to-left (RTL) web interfaces.',
		'fa_IR' => 'Natural Modern Persian (Farsi) suitable for right-to-left (RTL) web interfaces.',
		'ur'    => 'Natural Modern Urdu suitable for right-to-left (RTL) web interfaces.',
		'ps'    => 'Natural Pashto suitable for right-to-left (RTL) web interfaces.',
		'dv'    => 'Natural Dhivehi (Thaana script) suitable for right-to-left (RTL) web interfaces.',
		'ja'    => 'Polite natural Japanese (Desu/Masu form unless casual tone is specified).',
		'ko_KR' => 'Natural polite Korean (해요체).',
		'zh_CN' => 'Natural Simplified Chinese (Mainland China standard).',
		'zh_TW' => 'Natural Traditional Chinese (Taiwan standard vocabulary and characters).',
		'zh_HK' => 'Natural Traditional Chinese (Hong Kong standard).',
		'vi'    => 'Natural modern Vietnamese with accurate diacritics.',
		'th'    => 'Natural polite Thai suitable for web UI and content.',
		'fil'   => 'Natural modern Filipino (Tagalog-based national standard).',
		'hi_IN' => 'Natural modern Hindi (Devanagari script).',
		'bn_BD' => 'Natural modern Bengali (Bangla script).',
		'pt_BR' => 'Natural Brazilian Portuguese (Português do Brasil).',
		'pt_PT' => 'Natural European Portuguese (Português de Portugal).',
		'es_ES' => 'Natural European Spanish (Español de España).',
		'es_MX' => 'Natural Mexican / Latin American Spanish.',
		'fr_FR' => 'Natural European French.',
		'fr_CA' => 'Natural Canadian French (Québécois standard).',
		'de_DE' => 'Natural Standard German.',
		'tr_TR' => 'Natural modern Turkish.',
		'ru_RU' => 'Natural modern Russian.',
		'uk'    => 'Natural modern Ukrainian.',
	);

	/**
	 * Build deterministic system instruction prompt.
	 *
	 * @param string               $source_locale Source WP locale.
	 * @param string               $target_locale Target WP locale.
	 * @param array<string, mixed> $context       Optional context ('brand_voice', 'custom_instructions', 'glossary', 'strict_repair').
	 * @return string
	 */
	public function build_system_prompt( string $source_locale, string $target_locale, array $context = array() ): string {
		$catalog     = Settings::locale_catalog();
		$source_name = (string) ( $catalog[ $source_locale ]['name'] ?? $source_locale );
		$target_name = (string) ( $catalog[ $target_locale ]['name'] ?? $target_locale );

		$voice_key   = (string) ( $context['brand_voice'] ?? 'natural_professional' );
		$voice_guide = self::VOICE_GUIDES[ $voice_key ] ?? self::VOICE_GUIDES['natural_professional'];
		$locale_hint = self::LOCALE_HINTS[ $target_locale ] ?? "Natural, idiomatic {$target_name}.";

		$lines = array(
			"You are a senior native translator localizing WordPress web content from {$source_name} ({$source_locale}) into {$target_name} ({$target_locale}).",
			"Target Language Style: {$locale_hint}",
			"Brand Voice / Tone: {$voice_guide}",
			'',
			'STRICT RULES (MANDATORY):',
			'1. Return ONLY a valid JSON object mapping EVERY exact input key to its translated string value. Do not add markdown fences, explanations, or extra keys.',
			'2. NEVER modify, translate, split, reorder, or delete placeholder tokens such as [[SC_0]], [[PH_0]], [[URL_0]], [[GL_0]], %s, %1$s, %d, or {{var}}.',
			'3. Preserve original punctuation style, capitalization intent, and line breaks.',
			'4. If a value contains only numbers, codes, or tokens, return it unchanged.',
		);

		if ( ! empty( $context['strict_repair'] ) ) {
			$lines[] = '5. CRITICAL REPAIR: A previous output dropped placeholder tokens. You MUST copy every [[...]] token verbatim into the translated string.';
		}

		$glossary = is_array( $context['glossary'] ?? null ) ? $context['glossary'] : array();
		if ( ! empty( $glossary ) ) {
			$lines[] = '';
			$lines[] = 'MANDATORY GLOSSARY (always use these exact target terms when matching source terms appear):';
			$limit   = 0;
			foreach ( $glossary as $src => $tgt ) {
				$lines[] = '- "' . (string) $src . '" => "' . (string) $tgt . '"';
				++$limit;
				if ( $limit >= 100 ) {
					break;
				}
			}
		}

		$custom = trim( (string) ( $context['custom_instructions'] ?? '' ) );
		if ( '' !== $custom ) {
			$lines[] = '';
			$lines[] = 'ADDITIONAL SITE INSTRUCTIONS: ' . $custom;
		}

		return implode( "\n", $lines );
	}

	/**
	 * Build user payload string containing the exact JSON object to translate.
	 *
	 * @param array<string, string> $items Key => text map.
	 * @return string
	 */
	public function build_user_prompt( array $items ): string {
		$flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
		$json  = function_exists( 'wp_json_encode' )
			? (string) wp_json_encode( $items, $flags )
			: (string) json_encode( $items, $flags );

		return "Translate the values of this JSON object and return ONLY valid JSON with identical keys:\n" . $json;
	}

	/**
	 * Safely parse a JSON key-value object returned by an LLM (strips accidental markdown fences).
	 *
	 * @param string                $raw_text      Model response text.
	 * @param array<string, string> $expected_keys Original input map.
	 * @return ?array<string, string> Parsed map or null on invalid JSON.
	 */
	public function parse_json_response( string $raw_text, array $expected_keys ): ?array {
		$clean = trim( $raw_text );
		if ( str_starts_with( $clean, '```' ) ) {
			$clean = (string) preg_replace( '/^```(?:json)?\s*|\s*```$/', '', $clean );
			$clean = trim( $clean );
		}

		$decoded = json_decode( $clean, true );
		if ( ! is_array( $decoded ) ) {
			// Attempt extracting first {...} JSON object if model wrapped prose around JSON.
			if ( preg_match( '/\{[\s\S]*\}/', $clean, $m ) ) {
				$decoded = json_decode( $m[0], true );
			}
		}

		if ( ! is_array( $decoded ) ) {
			return null;
		}

		$result = array();
		foreach ( array_keys( $expected_keys ) as $key ) {
			$key_str = (string) $key;
			if ( array_key_exists( $key_str, $decoded ) && is_scalar( $decoded[ $key_str ] ) ) {
				$result[ $key_str ] = (string) $decoded[ $key_str ];
			}
		}

		return $result;
	}
}
