<?php
/**
 * Core Translation Orchestration Service.
 *
 * Coordinates cache lookups, glossary injection, HTML/placeholder shielding,
 * chunked BYOK AI calls, token integrity repair retries, persistence (respecting
 * is_manual = 1), and 30-day usage logging.
 *
 * @package MultiBasa\Engine
 */

declare(strict_types=1);

namespace MultiBasa\Engine;

use MultiBasa\Core\Settings;
use MultiBasa\Database\GlossaryRepo;
use MultiBasa\Database\LogRepo;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Providers\ProviderException;
use MultiBasa\Providers\ProviderFactory;
use MultiBasa\Providers\ProviderInterface;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TranslationService {

	private Settings $settings;
	private TranslationRepo $translations;
	private GlossaryRepo $glossary;
	private LogRepo $logs;
	private HtmlTokenizer $tokenizer;
	private ProviderFactory $provider_factory;
	private ?ProviderInterface $provider_override          = null;
	private ?ProviderInterface $fallback_provider_override = null;

	public function __construct(
		Settings $settings,
		TranslationRepo $translations,
		GlossaryRepo $glossary,
		LogRepo $logs,
		HtmlTokenizer $tokenizer,
		ProviderFactory $provider_factory
	) {
		$this->settings         = $settings;
		$this->translations     = $translations;
		$this->glossary         = $glossary;
		$this->logs             = $logs;
		$this->tokenizer        = $tokenizer;
		$this->provider_factory = $provider_factory;
	}

	/**
	 * Inject a custom/mock provider (useful for unit tests or per-request overrides).
	 *
	 * @param ?ProviderInterface $provider Provider instance or null to reset.
	 * @return void
	 */
	public function set_provider_override( ?ProviderInterface $provider ): void {
		$this->provider_override = $provider;
	}

	/**
	 * Inject a custom/mock fallback provider (useful for unit tests).
	 *
	 * @param ?ProviderInterface $provider Fallback provider instance or null to reset.
	 * @return void
	 */
	public function set_fallback_provider_override( ?ProviderInterface $provider ): void {
		$this->fallback_provider_override = $provider;
	}

	/**
	 * Translate a single text or HTML field with full caching, shielding, and DB persistence.
	 *
	 * @param string $source_text            Original source text or HTML.
	 * @param string $target_locale          Target WP locale (e.g., 'en_US').
	 * @param string $object_type            Object type ('post', 'term', 'elementor', 'string').
	 * @param int    $object_id              WordPress object ID (0 for generic strings).
	 * @param string $field_key              Field identifier (e.g., 'post_title', 'post_content').
	 * @param bool   $force_overwrite_manual Whether to overwrite human-edited translations.
	 * @param bool   $persist                Whether to persist to wp_mlbs_translations.
	 * @return array{text: string, cached: bool, provider: string, intact: bool}
	 * @throws ProviderException Propagates retryable/auth provider exceptions to callers/queue.
	 */
	public function translate_field(
		string $source_text,
		string $target_locale,
		string $object_type = 'string',
		int $object_id = 0,
		string $field_key = '',
		bool $force_overwrite_manual = false,
		bool $persist = true
	): array {
		$source_locale = (string) $this->settings->get( 'source_locale', 'id_ID' );

		if ( '' === trim( $source_text ) || $target_locale === $source_locale ) {
			return array(
				'text'     => $source_text,
				'cached'   => true,
				'provider' => 'passthrough',
				'intact'   => true,
			);
		}

		// 1. Check local database / object cache first.
		if ( $persist ) {
			$cached = $this->translations->find_by_source(
				$source_text,
				$target_locale,
				$object_type,
				$object_id,
				$field_key
			);
			if ( is_array( $cached ) && '' !== (string) ( $cached['translated_text'] ?? '' ) ) {
				$is_manual = 1 === (int) $cached['is_manual'];
				if ( $is_manual && ! $force_overwrite_manual ) {
					return array(
						'text'     => (string) $cached['translated_text'],
						'cached'   => true,
						'provider' => 'manual',
						'intact'   => true,
					);
				}

				$same_source_locale = (string) ( $cached['source_locale'] ?? '' ) === $source_locale;
				$echoed_untranslated = ! $is_manual && trim( (string) $cached['translated_text'] ) === trim( $source_text );

				if ( ! $force_overwrite_manual && $same_source_locale && ! $echoed_untranslated ) {
					return array(
						'text'     => (string) $cached['translated_text'],
						'cached'   => true,
						'provider' => (string) ( $cached['provider'] ?? 'cache' ),
						'intact'   => true,
					);
				}
			}
		}

		// 2. Translate via HTML-aware or plain shielded pipeline (with automatic fallback failover if configured).
		$provider    = $this->resolve_provider();
		$used_prov   = $provider->get_id();
		$intact      = true;

		$source_for_ai = $source_text;
		if (
			( 'post' === $object_type && in_array( $field_key, array( 'post_content', 'post_excerpt' ), true ) )
			|| ( 'widget' === $object_type && 'content' === $field_key )
		) {
			$slotted       = \MultiBasa\Frontend\OutputFilter::replace_source_embeds_with_slots( $source_text );
			$source_for_ai = $slotted['html'];
		}

		if ( $this->tokenizer->contains_html( $source_for_ai ) ) {
			$result     = $this->translate_html_content( $source_for_ai, $source_locale, $target_locale, $provider );
			$translated = $result['text'];
			$intact     = $result['intact'];
			$used_prov  = (string) ( $result['provider'] ?? $used_prov );
		} elseif ( '' !== trim( preg_replace( '/<!--\s*mlbs:src-embed:\d+\s*-->/', '', $source_for_ai ) ?? '' ) ) {
			$batch      = $this->translate_shielded_map( array( 's0' => $source_for_ai ), $source_locale, $target_locale, $provider );
			$translated = $batch['translations']['s0'] ?? $source_for_ai;
			$intact     = $batch['intact'];
			$used_prov  = (string) ( $batch['provider'] ?? $used_prov );
		} else {
			$translated = $source_for_ai;
		}

		// 2b. External AI API output MUST ALWAYS be sanitized with wp_kses_post()/plain rules
		// (never granted the `unfiltered_html` allowlist regardless of the triggering user's role).
		$translated = TranslationRepo::sanitize_translation_text( $object_type, $field_key, $source_text, $translated, false );

		// 3. Persist result cleanly (respects is_manual = 1 lock).
		if ( $persist ) {
			$this->translations->upsert(
				array(
					'object_type'     => $object_type,
					'object_id'       => $object_id,
					'field_key'       => $field_key,
					'source_locale'   => $source_locale,
					'target_locale'   => $target_locale,
					'source_text'     => $source_text,
					'translated_text' => $translated,
					'status'          => 'published',
					'is_manual'       => 0,
					'provider'        => $used_prov,
				),
				$force_overwrite_manual
			);
		}

		return array(
			'text'     => $translated,
			'cached'   => false,
			'provider' => $used_prov,
			'intact'   => $intact,
		);
	}

	/**
	 * Translate an associative map of plain/inline strings in chunked batches (used by .po and Elementor).
	 *
	 * @param array<string, string> $items         Map of key => source text.
	 * @param string                $target_locale Target locale.
	 * @param ?string               $source_locale Optional source locale override.
	 * @return array{translations: array<string, string>, intact: bool, provider: string}
	 * @throws ProviderException On provider errors.
	 */
	public function translate_plain_batch(
		array $items,
		string $target_locale,
		?string $source_locale = null
	): array {
		$src      = null !== $source_locale && '' !== $source_locale
			? $source_locale
			: (string) $this->settings->get( 'source_locale', 'id_ID' );
		$provider = $this->resolve_provider();

		$res             = $this->translate_shielded_map( $items, $src, $target_locale, $provider );
		$res['provider'] = (string) ( $res['provider'] ?? $provider->get_id() );
		return $res;
	}

	/**
	 * Translate a single inline HTML fragment while preserving tags/links via HtmlTokenizer.
	 *
	 * @param string  $html          Source HTML fragment.
	 * @param string  $target_locale Target locale.
	 * @param ?string $source_locale Optional source locale override.
	 * @return array{text: string, intact: bool, provider: string}
	 * @throws ProviderException On provider errors.
	 */
	public function translate_html_fragment(
		string $html,
		string $target_locale,
		?string $source_locale = null
	): array {
		$src      = null !== $source_locale && '' !== $source_locale
			? $source_locale
			: (string) $this->settings->get( 'source_locale', 'id_ID' );
		$provider = $this->resolve_provider();

		$res             = $this->translate_html_content( $html, $src, $target_locale, $provider );
		$res['provider'] = (string) ( $res['provider'] ?? $provider->get_id() );
		return $res;
	}

	/**
	 * Translate HTML/Gutenberg fragment while preserving tags, Gutenberg comments, and protected blocks.
	 *
	 * @param string            $html          Source HTML.
	 * @param string            $source_locale Source locale.
	 * @param string            $target_locale Target locale.
	 * @param ProviderInterface $provider      Active provider.
	 * @return array{text: string, intact: bool, provider: string}
	 */
	private function translate_html_content(
		string $html,
		string $source_locale,
		string $target_locale,
		ProviderInterface $provider
	): array {
		$excluded_selectors = (array) $this->settings->get( 'excluded_selectors', array( '.notranslate', '[data-no-translation]' ) );
		$parsed             = $this->tokenizer->parse_html_segments( $html, $excluded_selectors );
		$segments = $parsed['segments'];
		if ( empty( $segments ) ) {
			return array(
				'text'     => $html,
				'intact'   => true,
				'provider' => $provider->get_id(),
			);
		}

		$raw_map = array();
		foreach ( $segments as $key => $meta ) {
			$raw_map[ $key ] = $meta['text'];
		}

		$batch      = $this->translate_shielded_map( $raw_map, $source_locale, $target_locale, $provider );
		$serialized = $this->tokenizer->apply_and_serialize( $parsed['dom'], $segments, $batch['translations'] );

		return array(
			'text'     => '' !== $serialized ? $serialized : $html,
			'intact'   => $batch['intact'],
			'provider' => (string) ( $batch['provider'] ?? $provider->get_id() ),
		);
	}

	/**
	 * Shield, chunk, translate, restore, and verify placeholder integrity (with 1 automatic repair retry).
	 *
	 * @param array<string, string> $raw_map       Map of key => raw string.
	 * @param string                $source_locale Source locale.
	 * @param string                $target_locale Target locale.
	 * @param ProviderInterface     $provider      Provider instance.
	 * @return array{translations: array<string, string>, intact: bool}
	 */
	private function translate_shielded_map(
		array $raw_map,
		string $source_locale,
		string $target_locale,
		ProviderInterface $provider
	): array {
		$locked_terms = $this->safe_locked_terms( $target_locale );
		$glossary     = $this->safe_glossary_pairs( $target_locale );

		$shielded_texts = array();
		$token_maps     = array();
		foreach ( $raw_map as $key => $text ) {
			$shielded                 = $this->tokenizer->shield_inline( $text, $locked_terms );
			$shielded_texts[ $key ]   = $shielded['text'];
			$token_maps[ $key ]       = $shielded['tokens'];
		}

		$context = array(
			'brand_voice'         => (string) $this->settings->get( 'brand_voice', 'natural_professional' ),
			'custom_instructions' => (string) $this->settings->get( 'custom_instructions', '' ),
			'glossary'            => $glossary,
		);

		$chunks          = $this->tokenizer->chunk_items( $shielded_texts, 3000, 40 );
		$final_map       = array();
		$all_intact      = true;
		$chars_in        = 0;
		$chars_out       = 0;
		$active_provider = $provider;
		$used_fallback   = false;

		foreach ( $chunks as $chunk ) {
			foreach ( $chunk as $txt ) {
				$chars_in += strlen( $txt );
			}

			try {
				$translated_chunk = $active_provider->translate_batch( $chunk, $source_locale, $target_locale, $context );
			} catch ( ProviderException $e ) {
				$this->safe_log( $active_provider->get_id(), 'translate', $target_locale, $chars_in, 0, 'error', $e->getMessage() );
				$fallback = ! $used_fallback ? $this->resolve_fallback_provider( $active_provider->get_id() ) : null;
				if ( null !== $fallback ) {
					$this->safe_log(
						$fallback->get_id(),
						'failover',
						$target_locale,
						$chars_in,
						0,
						'warning',
						'Primary ' . $active_provider->get_id() . ' failed (' . $e->getMessage() . '); switched to fallback ' . $fallback->get_id()
					);
					$active_provider = $fallback;
					$used_fallback   = true;
					try {
						$translated_chunk = $active_provider->translate_batch( $chunk, $source_locale, $target_locale, $context );
					} catch ( ProviderException $fb_e ) {
						$this->safe_log( $active_provider->get_id(), 'failover_error', $target_locale, $chars_in, 0, 'error', $fb_e->getMessage() );
						throw $fb_e;
					}
				} else {
					throw $e;
				}
			}

			// Verify placeholder integrity; collect broken keys for a single strict repair retry.
			$repair_needed = array();
			foreach ( $chunk as $key => $shielded_src ) {
				$candidate = (string) ( $translated_chunk[ $key ] ?? '' );
				$restored  = $this->tokenizer->restore_inline( $candidate, $token_maps[ $key ] );
				if ( '' !== $candidate && $restored['intact'] ) {
					$final_map[ $key ] = $restored['text'];
					$chars_out        += strlen( $restored['text'] );
				} else {
					$repair_needed[ $key ] = $shielded_src;
				}
			}

			if ( ! empty( $repair_needed ) ) {
				$repair_ctx                  = $context;
				$repair_ctx['strict_repair'] = true;
				try {
					$repaired_chunk = $active_provider->translate_batch( $repair_needed, $source_locale, $target_locale, $repair_ctx );
				} catch ( ProviderException $e ) {
					$repaired_chunk = array();
				}

				foreach ( $repair_needed as $key => $shielded_src ) {
					$candidate = (string) ( $repaired_chunk[ $key ] ?? '' );
					$restored  = $this->tokenizer->restore_inline( $candidate, $token_maps[ $key ] );
					if ( '' !== $candidate && $restored['intact'] ) {
						$final_map[ $key ] = $restored['text'];
						$chars_out        += strlen( $restored['text'] );
					} else {
						// Safe fallback: preserve source text verbatim rather than corrupting placeholders/shortcodes.
						$all_intact        = false;
						$final_map[ $key ] = $raw_map[ $key ];
						$this->safe_log(
							$active_provider->get_id(),
							'token_repair_fallback',
							$target_locale,
							strlen( $raw_map[ $key ] ),
							0,
							'warning',
							'Placeholder token dropped after retry; kept source segment intact for key: ' . $key
						);
					}
				}
			}
		}

		$this->safe_log( $active_provider->get_id(), 'translate', $target_locale, $chars_in, $chars_out, 'ok', '' );

		return array(
			'translations' => $final_map,
			'intact'       => $all_intact,
			'provider'     => $active_provider->get_id(),
		);
	}

	private function resolve_provider(): ProviderInterface {
		if ( null !== $this->provider_override ) {
			return $this->provider_override;
		}
		return $this->provider_factory->make();
	}

	private function resolve_fallback_provider( string $primary_id ): ?ProviderInterface {
		if ( null !== $this->fallback_provider_override ) {
			return $this->fallback_provider_override;
		}
		$fb_id = (string) $this->settings->get( 'fallback_provider', '' );
		if ( '' === $fb_id || $fb_id === $primary_id || ! $this->provider_factory->is_configured( $fb_id ) ) {
			return null;
		}
		return $this->provider_factory->make( $fb_id );
	}

	/**
	 * Safely fetch locked glossary terms (returns empty array in unit test mode without $wpdb).
	 *
	 * @param string $target_locale Target locale.
	 * @return array<int, string>
	 */
	private function safe_locked_terms( string $target_locale ): array {
		global $wpdb;
		if ( ! is_object( $wpdb ) ) {
			return array();
		}
		return $this->glossary->get_locked_terms( $target_locale );
	}

	/**
	 * Safely fetch glossary pairs (returns empty array in unit test mode without $wpdb).
	 *
	 * @param string $target_locale Target locale.
	 * @return array<string, string>
	 */
	private function safe_glossary_pairs( string $target_locale ): array {
		global $wpdb;
		if ( ! is_object( $wpdb ) ) {
			return array();
		}
		return $this->glossary->get_translation_pairs( $target_locale );
	}

	/**
	 * Safely record usage logs (no-op when $wpdb is unavailable in isolated unit tests).
	 */
	private function safe_log(
		string $provider,
		string $action,
		string $target_locale,
		int $chars_in,
		int $chars_out,
		string $status,
		string $message
	): void {
		global $wpdb;
		if ( ! is_object( $wpdb ) ) {
			return;
		}
		$this->logs->record( $provider, $action, $target_locale, $chars_in, $chars_out, $status, $message );
	}
}
