<?php
/**
 * Deterministic UTF-8 Safe HTML, Gutenberg, Shortcode & Placeholder Tokenizer.
 *
 * Shields non-translatable markup and inline tokens before sending text to AI
 * providers, then restores them intact and verifies zero token loss.
 * Compatible with PHP 8.0-8.4+ (never uses deprecated utf8_encode or HTML-ENTITIES).
 *
 * @package MultiBasa\Engine
 */

declare(strict_types=1);

namespace MultiBasa\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class HtmlTokenizer {

	/**
	 * HTML tags whose inner text must never be translated.
	 *
	 * @var array<int, string>
	 */
	private const SKIP_TAGS = array(
		'script', 'style', 'code', 'pre', 'svg', 'noscript', 'textarea',
		'iframe', 'embed', 'object', 'video', 'audio', 'source', 'canvas', 'template',
	);

	/**
	 * HTML attributes containing human-readable copy.
	 *
	 * @var array<int, string>
	 */
	private const TRANSLATABLE_ATTRS = array( 'alt', 'title', 'placeholder', 'aria-label' );

	/**
	 * Shield non-translatable inline tokens (shortcodes, URLs, printf/gettext placeholders, locked glossary terms).
	 *
	 * @param string             $text         Raw text segment.
	 * @param array<int, string> $locked_terms Glossary terms that must remain verbatim.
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

		// 2. Protect URLs & email addresses.
		$text = (string) preg_replace_callback(
			'/\b(?:https?:\/\/|mailto:)[^\s<>"\']+|\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}\b/',
			static fn( array $m ): string => $replace_with_token( 'URL', $m[0] ),
			$text
		);

		// 3. Protect printf/gettext & mustache placeholders (%s, %1$d, %2$.2f, %%, {var}, {{var}}).
		$text = (string) preg_replace_callback(
			'/%(?:\d+\$)?[+-]?(?:0|\'.)?-?\d*(?:\.\d+)?[bcdeEfFgGosuxX]|%%|\{\{[a-zA-Z0-9_.-]+\}\}|\{[a-zA-Z0-9_.-]+\}/',
			static fn( array $m ): string => $replace_with_token( 'PH', $m[0] ),
			$text
		);

		// 4. Protect locked glossary terms (longest first to prevent partial collision).
		$clean_terms = array();
		foreach ( $locked_terms as $term ) {
			$t = trim( (string) $term );
			if ( '' !== $t ) {
				$clean_terms[] = $t;
			}
		}
		$clean_terms = array_values( array_unique( $clean_terms ) );
		usort(
			$clean_terms,
			static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a )
		);

		foreach ( $clean_terms as $term ) {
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
	 * Restore shielded tokens and verify none were dropped or altered by the AI provider.
	 *
	 * @param string                $translated Translated string containing [[...]] placeholders.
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
	 * Parse an HTML/Gutenberg fragment into DOM + translatable text/attribute segments.
	 *
	 * Preserves Gutenberg <!-- wp:... --> comments, UTF-8 / emoji, and skips excluded CSS selectors
	 * (`.notranslate`, `[data-no-translation]`, `[translate="no"]`, plus custom configured selectors).
	 *
	 * @param string             $html               HTML or Gutenberg content.
	 * @param array<int, string> $excluded_selectors Optional CSS selectors to skip during DOM walk.
	 * @return array{dom: \DOMDocument, segments: array<string, array{node: \DOMNode, attr: ?string, text: string}>}
	 */
	public function parse_html_segments( string $html, array $excluded_selectors = array() ): array {
		$dom         = new \DOMDocument( '1.0', 'UTF-8' );
		$prev_errors = libxml_use_internal_errors( true );

		$encoded = mb_encode_numericentity(
			$html,
			array( 0x80, 0x10FFFF, 0, ~0 ),
			'UTF-8'
		);

		$wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="mlbs-root">'
			. $encoded
			. '</div></body></html>';

		$dom->loadHTML( $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev_errors );

		$normalized_selectors = array_values(
			array_unique(
				array_merge(
					array( '.notranslate', '[data-no-translation]', '[translate="no"]' ),
					array_filter( array_map( static fn( $s ): string => trim( (string) $s ), $excluded_selectors ) )
				)
			)
		);

		$segments = array();
		$root     = $dom->getElementById( 'mlbs-root' );
		if ( null !== $root ) {
			$index = 0;
			$this->walk_dom( $root, $segments, $index, $normalized_selectors );
		}

		return array(
			'dom'      => $dom,
			'segments' => $segments,
		);
	}

	/**
	 * Apply translated text segments back into DOM nodes/attributes and serialize to UTF-8 HTML.
	 *
	 * @param \DOMDocument                                                         $dom          Parsed DOM.
	 * @param array<string, array{node: \DOMNode, attr: ?string, text: string}>    $segments     Extracted segments.
	 * @param array<string, string>                                                $translations Map of segment key => translated text.
	 * @return string Serialized HTML fragment.
	 */
	public function apply_and_serialize( \DOMDocument $dom, array $segments, array $translations ): string {
		foreach ( $segments as $key => $meta ) {
			if ( ! isset( $translations[ $key ] ) ) {
				continue;
			}
			$translated = $translations[ $key ];
			$node       = $meta['node'];
			$attr       = $meta['attr'];

			if ( null !== $attr && $node instanceof \DOMElement ) {
				$node->setAttribute( $attr, $translated );
			} elseif ( XML_TEXT_NODE === $node->nodeType ) {
				// Preserve leading & trailing whitespace from original DOM text node.
				$orig    = $meta['text'];
				$leading = '';
				$trail   = '';
				if ( preg_match( '/^(\s+)/u', $orig, $m_lead ) ) {
					$leading = $m_lead[1];
				}
				if ( preg_match( '/(\s+)$/u', $orig, $m_trail ) ) {
					$trail = $m_trail[1];
				}
				$node->nodeValue = $leading . trim( $translated ) . $trail;
			}
		}

		$root = $dom->getElementById( 'mlbs-root' );
		if ( null === $root ) {
			return '';
		}

		$output = '';
		foreach ( $root->childNodes as $child ) {
			$output .= (string) $dom->saveHTML( $child );
		}

		// Decode ONLY non-ASCII numeric entities (>= 0x80) that parse_html_segments() encoded via
		// mb_encode_numericentity(), preserving HTML/XML syntax entities (&amp;, &quot;, &lt;, &gt;)
		// so Google Maps embed URLs and Gutenberg/Greenshift JSON block comments stay 100% intact.
		return (string) preg_replace_callback(
			'/&#(?:x([0-9a-fA-F]+)|([0-9]+));/',
			static function ( array $m ): string {
				$cp = '' !== $m[1] ? hexdec( $m[1] ) : (int) $m[2];
				if ( $cp < 0x80 || $cp > 0x10FFFF || ( $cp >= 0xD800 && $cp <= 0xDFFF ) ) {
					return $m[0];
				}
				return html_entity_decode( '&#' . (int) $cp . ';', ENT_NOQUOTES | ENT_HTML5, 'UTF-8' );
			},
			$output
		);
	}

	/**
	 * Split a key => text map into batches bounded by max character count (default 3,000 chars).
	 *
	 * @param array<string, string> $items     Associative items map.
	 * @param int                   $max_chars Soft char limit per batch.
	 * @param int                   $max_items Max items per batch.
	 * @return array<int, array<string, string>>
	 */
	public function chunk_items( array $items, int $max_chars = 3000, int $max_items = 40 ): array {
		$chunks       = array();
		$current      = array();
		$current_size = 0;

		foreach ( $items as $key => $text ) {
			$len = function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
			if ( ! empty( $current ) && ( ( $current_size + $len ) > $max_chars || count( $current ) >= $max_items ) ) {
				$chunks[]     = $current;
				$current      = array();
				$current_size = 0;
			}
			$current[ (string) $key ] = $text;
			$current_size            += $len;
		}

		if ( ! empty( $current ) ) {
			$chunks[] = $current;
		}

		return $chunks;
	}

	/**
	 * Check whether a string likely contains HTML tags.
	 *
	 * @param string $text Input text.
	 * @return bool
	 */
	public function contains_html( string $text ): bool {
		return 1 === preg_match( '/<[a-zA-Z][^>]*>/', $text );
	}

	/**
	 * Recursively walk DOM nodes to collect translatable text nodes and attributes.
	 *
	 * @param \DOMNode                                                             $node               Current DOM node.
	 * @param array<string, array{node: \DOMNode, attr: ?string, text: string}>    $segments           Output collector.
	 * @param int                                                                  $index              Counter.
	 * @param array<int, string>                                                   $excluded_selectors Normalized CSS selectors to skip.
	 * @return void
	 */
	private function walk_dom( \DOMNode $node, array &$segments, int &$index, array $excluded_selectors = array() ): void {
		if ( XML_ELEMENT_NODE === $node->nodeType ) {
			$tag = strtolower( $node->nodeName );
			if ( in_array( $tag, self::SKIP_TAGS, true ) ) {
				return;
			}

			if ( $node instanceof \DOMElement ) {
				if ( 'mlbs-root' !== $node->getAttribute( 'id' ) && $this->element_matches_excluded_selector( $node, $excluded_selectors ) ) {
					return;
				}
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
			$this->walk_dom( $child, $segments, $index, $excluded_selectors );
		}
	}

	/**
	 * Check whether a DOM element matches any configured simple CSS exclusion selector
	 * (`.class`, `#id`, `[attr]`, `[attr="val"]`, `tag`, `tag.class`, `tag#id`, `tag[attr]`).
	 *
	 * @param \DOMElement        $el        Element to evaluate.
	 * @param array<int, string> $selectors CSS selector list.
	 * @return bool
	 */
	private function element_matches_excluded_selector( \DOMElement $el, array $selectors ): bool {
		if ( empty( $selectors ) ) {
			return false;
		}
		$tag_name = strtolower( $el->tagName );
		$id_val   = trim( $el->getAttribute( 'id' ) );
		$classes  = preg_split( '/\s+/', trim( $el->getAttribute( 'class' ) ) ) ?: array();
		$classes  = array_values( array_filter( $classes ) );

		foreach ( $selectors as $selector ) {
			$sel = trim( $selector );
			if ( '' === $sel ) {
				continue;
			}
			// Attribute selector: [attr], [attr="val"], tag[attr], tag[attr="val"]
			if ( 1 === preg_match( '/^([a-zA-Z0-9_-]*)\[([a-zA-Z0-9_-]+)(?:=[\"\']?([^\"\'\]]+)[\"\']?)?\]$/', $sel, $am ) ) {
				if ( '' !== $am[1] && strtolower( $am[1] ) !== $tag_name ) {
					continue;
				}
				$attr_name = $am[2];
				if ( ! $el->hasAttribute( $attr_name ) ) {
					continue;
				}
				if ( isset( $am[3] ) && '' !== $am[3] && strtolower( trim( $el->getAttribute( $attr_name ) ) ) !== strtolower( $am[3] ) ) {
					continue;
				}
				return true;
			}
			// Class selector: .cls or tag.cls
			if ( 1 === preg_match( '/^([a-zA-Z0-9_-]*)\.([a-zA-Z0-9_-]+)$/', $sel, $cm ) ) {
				if ( '' !== $cm[1] && strtolower( $cm[1] ) !== $tag_name ) {
					continue;
				}
				if ( in_array( $cm[2], $classes, true ) ) {
					return true;
				}
				continue;
			}
			// ID selector: #id or tag#id
			if ( 1 === preg_match( '/^([a-zA-Z0-9_-]*)#([a-zA-Z0-9_-]+)$/', $sel, $im ) ) {
				if ( '' !== $im[1] && strtolower( $im[1] ) !== $tag_name ) {
					continue;
				}
				if ( $id_val === $im[2] ) {
					return true;
				}
				continue;
			}
			// Plain tag selector
			if ( 1 === preg_match( '/^[a-zA-Z0-9_-]+$/', $sel ) && strtolower( $sel ) === $tag_name ) {
				return true;
			}
		}

		return false;
	}
}
