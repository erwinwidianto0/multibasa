<?php
/**
 * 1-Click AI Batch Translator for WordPress Core, Theme & Plugin .po/.mo Strings.
 *
 * Translates untranslated and fuzzy gettext strings using BYOK AI while preserving
 * %s / %1$d / plural placeholders, then automatically compiles .po + .mo + Jed .json
 * inside protected MultiBasa storage.
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Integrations;

use MultiBasa\Engine\TranslationService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class GettextAiBatch {

	private GettextTranslator $gettext;
	private TranslationService $service;

	public function __construct( GettextTranslator $gettext, TranslationService $service ) {
		$this->gettext = $gettext;
		$this->service = $service;
	}

	public function register_queue_handler( object $queue ): void {
		if ( ! method_exists( $queue, 'register_handler' ) ) {
			return;
		}
		$queue->register_handler(
			'gettext',
			function ( mixed $chunk_descriptor, string $target_locale, array $options ): void {
				if ( ! is_array( $chunk_descriptor ) ) {
					return;
				}
				$domain  = sanitize_key( (string) ( $chunk_descriptor['domain'] ?? '' ) );
				$indices = is_array( $chunk_descriptor['indices'] ?? null ) ? $chunk_descriptor['indices'] : array();
				if ( '' === $domain || empty( $indices ) ) {
					return;
				}
				$this->translate_indices( $domain, $target_locale, $indices );
			}
		);
	}

	/**
	 * Find all untranslated (and optionally fuzzy) entry indices for a domain/locale.
	 *
	 * @return array<int, int>
	 */
	public function find_missing_indices( string $domain, string $target_locale, bool $include_fuzzy = true ): array {
		$catalog = $this->gettext->load_catalog( $domain, $target_locale );
		$indices = array();

		foreach ( $catalog['entries'] as $idx => $entry ) {
			$has_plural = ! empty( $entry['plural'] );
			$is_empty   = $has_plural
				? '' === trim( implode( '', (array) ( $entry['translations'] ?? array() ) ) )
				: '' === trim( (string) ( $entry['translation'] ?? '' ) );
			$is_fuzzy   = $include_fuzzy && ! empty( $entry['fuzzy'] );

			if ( $is_empty || $is_fuzzy ) {
				$indices[] = (int) $idx;
			}
		}

		return $indices;
	}

	/**
	 * Translate up to `$limit` untranslated/fuzzy strings synchronously for standalone usage.
	 *
	 * @return array{ok: bool, translated: int, remaining: int}
	 */
	public function translate_missing_batch( string $domain, string $target_locale, int $limit = 40, bool $include_fuzzy = true ): array {
		$missing = $this->find_missing_indices( $domain, $target_locale, $include_fuzzy );
		if ( empty( $missing ) ) {
			return array(
				'ok'         => true,
				'translated' => 0,
				'remaining'  => 0,
			);
		}

		$batch_size = max( 1, min( 60, $limit ) );
		$slice      = array_slice( $missing, 0, $batch_size );
		$res        = $this->translate_indices( $domain, $target_locale, $slice );

		return array(
			'ok'         => (bool) $res['ok'],
			'translated' => (int) $res['translated'],
			'remaining'  => ! empty( $res['ok'] ) ? max( 0, count( $missing ) - count( $slice ) ) : count( $missing ),
			'error'      => (string) ( $res['error'] ?? '' ),
			'storage'    => $res['storage'] ?? null,
		);
	}

	public function enqueue_missing( object $queue, string $domain, string $target_locale, bool $include_fuzzy = true ): int {
		if ( ! method_exists( $queue, 'enqueue' ) ) {
			return 0;
		}
		$indices = $this->find_missing_indices( $domain, $target_locale, $include_fuzzy );

		if ( empty( $indices ) ) {
			return 0;
		}

		$chunks = array();
		foreach ( array_chunk( $indices, 40 ) as $group ) {
			$chunks[] = array(
				'domain'  => $domain,
				'indices' => $group,
			);
		}

		return (int) $queue->enqueue( 'gettext', $target_locale, $chunks, array( 'batch_size' => 1 ) );
	}

	/**
	 * @param string          $domain        Text domain.
	 * @param string          $target_locale Target locale.
	 * @param array<int, int> $indices       Entry indices to translate.
	 * @return array{ok: bool, translated: int}
	 */
	public function translate_indices( string $domain, string $target_locale, array $indices ): array {
		$catalog = $this->gettext->load_catalog( $domain, $target_locale );
		$entries = $catalog['entries'];
		$batch   = array();

		foreach ( $indices as $idx ) {
			$i = (int) $idx;
			if ( ! isset( $entries[ $i ] ) ) {
				continue;
			}
			$entry = $entries[ $i ];
			$orig  = (string) ( $entry['original'] ?? '' );
			if ( '' !== $orig ) {
				$batch[ "s_{$i}" ] = $orig;
			}
			if ( ! empty( $entry['plural'] ) ) {
				$batch[ "p_{$i}" ] = (string) $entry['plural'];
			}
		}

		if ( empty( $batch ) ) {
			return array( 'ok' => true, 'translated' => 0 );
		}

		$result     = $this->service->translate_plain_batch( $batch, $target_locale, 'en_US' );
		$translated = $result['translations'];
		$count      = 0;

		foreach ( $indices as $idx ) {
			$i = (int) $idx;
			if ( ! isset( $entries[ $i ] ) ) {
				continue;
			}
			if ( ! empty( $entries[ $i ]['plural'] ) ) {
				$entries[ $i ]['translations'] = array(
					(string) ( $translated[ "s_{$i}" ] ?? $entries[ $i ]['original'] ),
					(string) ( $translated[ "p_{$i}" ] ?? $entries[ $i ]['plural'] ),
				);
				$entries[ $i ]['fuzzy']        = false;
				++$count;
			} elseif ( isset( $translated[ "s_{$i}" ] ) ) {
				$entries[ $i ]['translation'] = (string) $translated[ "s_{$i}" ];
				$entries[ $i ]['fuzzy']       = false;
				++$count;
			}
		}

		$saved = $this->gettext->save_and_compile( $domain, $target_locale, $entries, $catalog['headers'] );

		return array(
			'ok'         => $saved['ok'],
			'translated' => ! empty( $saved['ok'] ) ? $count : 0,
			'error'      => (string) ( $saved['error'] ?? '' ),
			'storage'    => $saved['storage'] ?? null,
		);
	}
}
