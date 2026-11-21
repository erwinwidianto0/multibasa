<?php
/**
 * Reference Pattern: UTF-8 Safe HTML / Gutenberg / Shortcode / Placeholder Tokenizer
 *
 * Compatible with PHP 8.0, 8.1, 8.2, 8.3, and 8.4+ (avoids deprecated utf8_encode
 * and mb_convert_encoding(..., 'HTML-ENTITIES', 'UTF-8')).
 *
 * @package WordPressAITranslator\Examples
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class HtmlTokenizerPattern {

	/**
	 * Tags whose inner text must never be translated.
	 *
	 * @var array<int, string>
	 */
	private const SKIP_TAGS = array( 'script', 'style', 'code', 'pre', 'svg', 'noscript', 'textarea' );

	/**
	 * Attributes whose values should be extracted for translation.
	 *
	 * @var array<int, string>
	 */
	private const TRANSLATABLE_ATTRS = array( 'alt', 'title', 'placeholder', 'aria-label' );

	/**
	 * Shield non-translatable inline tokens (shortcodes, printf placeholders, URLs, emails, locked terms).
	 *
	 * @param string             $text         Raw text segment.
	 * @param array<int, string> $locked_terms Glossary terms that must remain untranslated.
	 * @return array{text: string, tokens: array<string, string>}
	 */
	public function shield_inline( string $text, array $locked_terms = array() ): array {
		$tokens  = array();
		$counter = 0;

		$replace_with_token = static function ( string $prefix, string $match ) use ( &$tokens, &$counter ): string {
			$token            = '[[' . $prefix . '_' . $counter . ']]';
			$tokens[ $token ] = $match;
			++$counter;
			return $token;
		};

		// 1. Protect WordPress shortcodes: [shortcode attr="val"] or [/shortcode]
		$text = (string) preg_replace_callback(
			'/\[\/?[a-zA-Z0-9_-]+(?:\s+[^\]]*)?\]/',
			static fn( array $m ): string => $replace_with_token( 'SC', $m[0] ),
			$text
		);

		// 2. Protect URLs & mailto links.
		$text = (string) preg_replace_callback(
			'/\b(?:https?:\/\/|mailto:)[^\s<>"\']+/',
			static fn( array $m ): string => $replace_with_token( 'URL', $m[0] ),
			$text
		);

		// 3. Protect printf / gettext placeholders (%s, %1$d, %2$.2f, {{var}}, {var}).
		$text = (string) preg_replace_callback(
			'/%(?:\d+\$)?[+-]?(?:0|\'.)?-?\d*(?:\.\d+)?[bcdeEfFgGosuxX]|%%|\{\{[a-zA-Z0-9_.-]+\}\}|\{[a-zA-Z0-9_.-]+\}/',
			static fn( array $m ): string => $replace_with_token( 'PH', $m[0] ),
			$text
		);

		// 4. Protect locked brand/glossary terms (longest first to avoid partial collisions).
		usort(
			$locked_terms,
			static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a )
		);
		foreach ( $locked_terms as $term ) {
			$term = trim( $term );
			if ( '' === $term ) {
				continue;
			}
			$pattern = '/(?<!\w)' . preg_quote( $term, '/' ) . '(?!\w)/u';
			$text    = (string) preg_replace_callback(
				$pattern,
				static fn( array $m ): string => $replace_with_token( 'GL', $m[0] ),
				$text
			);
		}

		return array(
			'text'   => $text,
			'tokens' => $tokens,
		);
	}

	/**
	 * Restore shielded tokens and verify none were dropped by the AI provider.
	 *
	 * @param string                $translated Translated text containing [[...]] placeholders.
	 * @param array<string, string> $tokens     Token map returned by shield_inline().
	 * @return array{text: string, intact: bool, missing: array<int, string>}
	 */
	public function restore_inline( string $translated, array $tokens ): array {
		$missing = array();
		foreach ( array_keys( $tokens ) as $placeholder ) {
			if ( ! str_contains( $translated, $placeholder ) ) {
				$missing[] = $placeholder;
			}
		}

		$restored = empty( $tokens ) ? $translated : strtr( $translated, $tokens );

		return array(
			'text'    => $restored,
			'intact'  => empty( $missing ),
			'missing' => $missing,
		);
	}

	/**
	 * Extract translatable text nodes and attributes from an HTML/Gutenberg fragment safely across PHP 8.0-8.4+.
	 *
	 * Uses mb_encode_numericentity() instead of deprecated mb_convert_encoding(..., 'HTML-ENTITIES', 'UTF-8').
	 *
	 * @param string $html HTML fragment (may include Gutenberg <!-- wp:... --> comments).
	 * @return array{dom: \DOMDocument, segments: array<string, array{node: \DOMNode, attr: ?string, text: string}>}
	 */
	public function parse_html_segments( string $html ): array {
		$dom = new \DOMDocument( '1.0', 'UTF-8' );
		$prev_errors = libxml_use_internal_errors( true );

		// PHP 8.2/8.4 deprecation-free UTF-8 preservation for DOMDocument::loadHTML().
		$encoded = mb_encode_numericentity(
			$html,
			array( 0x80, 0x10FFFF, 0, ~0 ),
			'UTF-8'
		);

		$wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="wpait-root">'
			. $encoded
			. '</div></body></html>';

		$dom->loadHTML( $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev_errors );

		$segments = array();
		$root     = $dom->getElementById( 'wpait-root' );
		if ( null !== $root ) {
			$index = 0;
			$this->walk_dom( $root, $segments, $index );
		}

		return array(
			'dom'      => $dom,
			'segments' => $segments,
		);
	}

	/**
	 * Serialize the updated DOM back to an inner HTML fragment (UTF-8 decoded).
	 *
	 * @param \DOMDocument $dom Parsed document from parse_html_segments().
	 * @return string Updated HTML fragment.
	 */
	public function serialize_html( \DOMDocument $dom ): string {
		$root = $dom->getElementById( 'wpait-root' );
		if ( null === $root ) {
			return '';
		}

		$output = '';
		foreach ( $root->childNodes as $child ) {
			$output .= (string) $dom->saveHTML( $child );
		}

		return html_entity_decode( $output, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Recursively collect text nodes and translatable attributes while skipping protected tags.
	 *
	 * @param \DOMNode                                                             $node     Current DOM node.
	 * @param array<string, array{node: \DOMNode, attr: ?string, text: string}>    $segments Output map.
	 * @param int                                                                  $index    Segment counter.
	 * @return void
	 */
	private function walk_dom( \DOMNode $node, array &$segments, int &$index ): void {
		if ( XML_ELEMENT_NODE === $node->nodeType ) {
			$tag = strtolower( $node->nodeName );
			if ( in_array( $tag, self::SKIP_TAGS, true ) ) {
				return;
			}

			if ( $node instanceof \DOMElement ) {
				foreach ( self::TRANSLATABLE_ATTRS as $attr ) {
					if ( $node->hasAttribute( $attr ) ) {
						$val = trim( $node->getAttribute( $attr ) );
						if ( '' !== $val ) {
							$segments[ 'seg_' . $index ] = array(
								'node' => $node,
								'attr' => $attr,
								'text' => $val,
							);
							++$index;
						}
					}
				}
			}
		}

		if ( XML_TEXT_NODE === $node->nodeType ) {
			$raw = (string) ( $node->nodeValue ?? '' );
			if ( '' !== trim( $raw ) ) {
				$segments[ 'seg_' . $index ] = array(
					'node' => $node,
					'attr' => null,
					'text' => $raw,
				);
				++$index;
			}
			return;
		}

		foreach ( $node->childNodes as $child ) {
			$this->walk_dom( $child, $segments, $index );
		}
	}
}
