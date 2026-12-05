<?php
/**
 * 1-Click AI Batch Translator for WordPress Core, Theme & Plugin .po/.mo/.l10n.php Strings.
 *
 * Included in BOTH Free and Pro editions. Translates untranslated & fuzzy gettext strings
 * using BYOK AI while preserving %s / %1$d / plural placeholders, then automatically
 * compiles .po + .mo + WP 6.5+ .l10n.php + Jed .json.
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Integrations;

use MultiBasa\Pro\Engine\QueueWorker;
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

	public function register_queue_handler( QueueWorker $queue ): void {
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

	public function enqueue_missing( QueueWorker $queue, string $domain, string $target_locale, bool $include_fuzzy = true ): int {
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

		return $queue->enqueue( 'gettext', $target_locale, $chunks, array( 'batch_size' => 1 ) );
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
			'translated' => $count,
		);
	}
}
