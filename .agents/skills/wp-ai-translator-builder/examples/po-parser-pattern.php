<?php
/**
 * Reference Pattern: Pure-PHP GNU Gettext (.po / .pot) Parser
 *
 * Compatible with PHP 8.0, 8.1, 8.2, 8.3, and 8.4+ (zero deprecations, zero external binaries).
 * Handles multiline quoted strings, escape sequences, msgctxt, msgid_plural, msgstr[n],
 * fuzzy flags (#, fuzzy), and skips obsolete entries (#~).
 *
 * @package WordPressAITranslator\Examples
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PoParserPattern {

	/**
	 * Parse raw .po or .pot content into headers and structured translation entries.
	 *
	 * @param string $content Raw UTF-8 contents of a .po or .pot file.
	 * @return array{headers: array<string, string>, entries: array<int, array<string, mixed>>}
	 */
	public function parse( string $content ): array {
		// Strip UTF-8 BOM if present and normalize line endings.
		if ( str_starts_with( $content, "\xEF\xBB\xBF" ) ) {
			$content = substr( $content, 3 );
		}
		$lines = preg_split( '/\r\n|\r|\n/', $content );
		if ( ! is_array( $lines ) ) {
			return array(
				'headers' => array(),
				'entries' => array(),
			);
		}

		$headers     = array();
		$entries     = array();
		$current     = $this->empty_entry();
		$active_key  = null;
		$active_idx  = 0;
		$has_content = false;

		$flush = static function () use ( &$current, &$has_content, &$headers, &$entries, &$active_key, &$active_idx ): void {
			if ( ! $has_content ) {
				return;
			}

			if ( '' === $current['original'] && null === $current['context'] ) {
				// Header block (empty msgid).
				foreach ( explode( "\n", (string) $current['translation'] ) as $hline ) {
					$pos = strpos( $hline, ':' );
					if ( false !== $pos ) {
						$hkey             = trim( substr( $hline, 0, $pos ) );
						$hval             = trim( substr( $hline, $pos + 1 ) );
						$headers[ $hkey ] = $hval;
					}
				}
			} elseif ( '' !== $current['original'] ) {
				$entries[] = $current;
			}

			$current     = array(
				'original'     => '',
				'plural'       => null,
				'context'      => null,
				'translation'  => '',
				'translations' => array(),
				'fuzzy'        => false,
				'references'   => array(),
			);
			$active_key  = null;
			$active_idx  = 0;
			$has_content = false;
		};

		foreach ( $lines as $raw_line ) {
			$line = trim( (string) $raw_line );

			// Blank line terminates current entry.
			if ( '' === $line ) {
				$flush();
				continue;
			}

			// Obsolete entries (#~ ...) are ignored cleanly.
			if ( str_starts_with( $line, '#~' ) ) {
				continue;
			}

			// Comments & flags.
			if ( str_starts_with( $line, '#' ) ) {
				if ( str_starts_with( $line, '#,' ) && str_contains( $line, 'fuzzy' ) ) {
					$current['fuzzy'] = true;
				} elseif ( str_starts_with( $line, '#:' ) ) {
					$refs = trim( substr( $line, 2 ) );
					if ( '' !== $refs ) {
						$current['references'][] = $refs;
					}
				}
				continue;
			}

			// Directives: msgctxt, msgid, msgid_plural, msgstr, msgstr[n].
			if ( preg_match( '/^msgctxt\s+(".*")$/', $line, $m ) ) {
				$current['context'] = $this->unquote( $m[1] );
				$active_key         = 'context';
				$has_content        = true;
			} elseif ( preg_match( '/^msgid_plural\s+(".*")$/', $line, $m ) ) {
				$current['plural'] = $this->unquote( $m[1] );
				$active_key        = 'plural';
				$has_content       = true;
			} elseif ( preg_match( '/^msgid\s+(".*")$/', $line, $m ) ) {
				$current['original'] = $this->unquote( $m[1] );
				$active_key          = 'original';
				$has_content         = true;
			} elseif ( preg_match( '/^msgstr\[(\d+)\]\s+(".*")$/', $line, $m ) ) {
				$active_idx                            = (int) $m[1];
				$current['translations'][ $active_idx ] = $this->unquote( $m[2] );
				$active_key                            = 'translations';
				$has_content                           = true;
			} elseif ( preg_match( '/^msgstr\s+(".*")$/', $line, $m ) ) {
				$current['translation'] = $this->unquote( $m[1] );
				$active_key             = 'translation';
				$has_content            = true;
			} elseif ( str_starts_with( $line, '"' ) && str_ends_with( $line, '"' ) && null !== $active_key ) {
				// Multiline continuation string.
				$chunk = $this->unquote( $line );
				if ( 'translations' === $active_key ) {
					$current['translations'][ $active_idx ] = ( $current['translations'][ $active_idx ] ?? '' ) . $chunk;
				} else {
					$current[ $active_key ] = (string) ( $current[ $active_key ] ?? '' ) . $chunk;
				}
			}
		}

		$flush();

		return array(
			'headers' => $headers,
			'entries' => $entries,
		);
	}

	/**
	 * Create an empty entry skeleton.
	 *
	 * @return array<string, mixed>
	 */
	private function empty_entry(): array {
		return array(
			'original'     => '',
			'plural'       => null,
			'context'      => null,
			'translation'  => '',
			'translations' => array(),
			'fuzzy'        => false,
			'references'   => array(),
		);
	}

	/**
	 * Decode a C-escaped Gettext quoted string literal.
	 *
	 * @param string $quoted Quoted string including leading & trailing double quotes.
	 * @return string Unescaped UTF-8 string.
	 */
	private function unquote( string $quoted ): string {
		$inner = substr( $quoted, 1, -1 );
		if ( '' === $inner ) {
			return '';
		}

		return (string) preg_replace_callback(
			'/\\\\([nrt"\\\\])/',
			static function ( array $m ): string {
				return match ( $m[1] ) {
					'n'     => "\n",
					'r'     => "\r",
					't'     => "\t",
					'"'     => '"',
					'\\'    => '\\',
					default => $m[0],
				};
			},
			$inner
		);
	}
}
