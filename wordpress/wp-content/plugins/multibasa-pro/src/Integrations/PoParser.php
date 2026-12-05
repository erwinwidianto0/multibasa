<?php
/**
 * Pure-PHP GNU Gettext (.po / .pot) Parser and Serializer.
 *
 * Compatible with PHP 8.0-8.4+ (zero external msgfmt/gettext binaries).
 * Supports multiline quoted strings, msgctxt, msgid_plural, msgstr[n],
 * fuzzy flags (#, fuzzy), and cleanly ignores obsolete (#~) entries.
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PoParser {

	/**
	 * Parse raw .po / .pot text into headers and structured entries.
	 *
	 * @param string $content Raw UTF-8 file contents.
	 * @return array{headers: array<string, string>, entries: array<int, array<string, mixed>>}
	 */
	public function parse( string $content ): array {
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

			if ( '' === $line ) {
				$flush();
				continue;
			}

			if ( str_starts_with( $line, '#~' ) ) {
				continue;
			}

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
				$active_idx                             = (int) $m[1];
				$current['translations'][ $active_idx ] = $this->unquote( $m[2] );
				$active_key                             = 'translations';
				$has_content                            = true;
			} elseif ( preg_match( '/^msgstr\s+(".*")$/', $line, $m ) ) {
				$current['translation'] = $this->unquote( $m[1] );
				$active_key             = 'translation';
				$has_content            = true;
			} elseif ( str_starts_with( $line, '"' ) && str_ends_with( $line, '"' ) && null !== $active_key ) {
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
	 * Serialize headers and entries back into valid UTF-8 .po format.
	 *
	 * @param array<int, array<string, mixed>> $entries Translation entries.
	 * @param array<string, string>            $headers PO headers.
	 * @return string Valid .po content.
	 */
	public function serialize( array $entries, array $headers = array() ): string {
		$defaults = array(
			'Project-Id-Version'        => 'MultiBasa Override',
			'MIME-Version'              => '1.0',
			'Content-Type'              => 'text/plain; charset=UTF-8',
			'Content-Transfer-Encoding' => '8bit',
			'X-Generator'               => 'MultiBasa',
		);
		$merged   = array_merge( $defaults, $headers );

		$out   = array();
		$out[] = 'msgid ""';
		$out[] = 'msgstr ""';
		foreach ( $merged as $k => $v ) {
			$out[] = '"' . $this->escape( (string) $k ) . ': ' . $this->escape( (string) $v ) . '\n"';
		}
		$out[] = '';

		foreach ( $entries as $entry ) {
			$orig = (string) ( $entry['original'] ?? '' );
			if ( '' === $orig ) {
				continue;
			}

			if ( ! empty( $entry['references'] ) && is_array( $entry['references'] ) ) {
				foreach ( $entry['references'] as $ref ) {
					$out[] = '#: ' . (string) $ref;
				}
			}
			if ( ! empty( $entry['fuzzy'] ) ) {
				$out[] = '#, fuzzy';
			}
			if ( isset( $entry['context'] ) && '' !== (string) $entry['context'] ) {
				$out[] = 'msgctxt "' . $this->escape( (string) $entry['context'] ) . '"';
			}
			$out[] = 'msgid "' . $this->escape( $orig ) . '"';

			if ( isset( $entry['plural'] ) && '' !== (string) $entry['plural'] ) {
				$out[] = 'msgid_plural "' . $this->escape( (string) $entry['plural'] ) . '"';
				$plurs = is_array( $entry['translations'] ?? null ) ? $entry['translations'] : array( '', '' );
				if ( empty( $plurs ) ) {
					$plurs = array( '', '' );
				}
				foreach ( array_values( $plurs ) as $idx => $val ) {
					$out[] = 'msgstr[' . $idx . '] "' . $this->escape( (string) $val ) . '"';
				}
			} else {
				$out[] = 'msgstr "' . $this->escape( (string) ( $entry['translation'] ?? '' ) ) . '"';
			}
			$out[] = '';
		}

		return implode( "\n", $out );
	}

	/**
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

	private function unquote( string $quoted ): string {
		$inner = substr( $quoted, 1, -1 );
		if ( '' === $inner ) {
			return '';
		}
		return (string) preg_replace_callback(
			'/\\\\([nrt"\\\\])/',
			static fn( array $m ): string => match ( $m[1] ) {
				'n'     => "\n",
				'r'     => "\r",
				't'     => "\t",
				'"'     => '"',
				'\\'    => '\\',
				default => $m[0],
			},
			$inner
		);
	}

	private function escape( string $text ): string {
		return str_replace(
			array( '\\', '"', "\n", "\r", "\t" ),
			array( '\\\\', '\"', '\n', '\r', '\t' ),
			$text
		);
	}
}
