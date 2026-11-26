<?php

declare(strict_types=1);

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class GuideHtmlSanitizer
{
    /**
     * Strict allowlist of safe editorial HTML tags.
     *
     * @var array<int, string>
     */
    private const ALLOWED_TAGS = [
        'p', 'h2', 'h3', 'h4',
        'strong', 'b', 'em', 'i', 's', 'del', 'u',
        'a', 'ul', 'ol', 'li',
        'blockquote', 'pre', 'code', 'hr', 'br',
        'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'div', 'span',
    ];

    /**
     * Tags whose entire subtree must be dropped (not unwrapped).
     *
     * @var array<int, string>
     */
    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed',
        'form', 'input', 'textarea', 'select', 'button',
        'svg', 'math', 'template', 'noscript', 'link', 'meta', 'base',
    ];

    /**
     * Allowed class tokens on structural/code elements.
     *
     * @var array<int, string>
     */
    private const ALLOWED_CLASS_PATTERNS = [
        '/^arc-blog-reader-callout$/',
        '/^language-[a-z0-9-]+$/',
    ];

    public function sanitize(?string $html): string
    {
        $raw = trim((string) ($html ?? ''));
        if ($raw === '') {
            return '';
        }

        $previousErrors = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<?xml encoding="utf-8" ?><div id="mlbs-sanitizer-root">' . $raw . '</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        $root = $dom->getElementById('mlbs-sanitizer-root');
        if (!$root instanceof DOMElement) {
            return e(strip_tags($raw));
        }

        $this->sanitizeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $parent->removeChild($child);
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $parent->removeChild($child);
                continue;
            }

            // Convert H1 inside body content down to H2 to preserve single-H1 accessibility.
            if ($tag === 'h1' && $child->ownerDocument !== null) {
                $replacement = $child->ownerDocument->createElement('h2');
                while ($child->firstChild !== null) {
                    $replacement->appendChild($child->firstChild);
                }
                $parent->replaceChild($replacement, $child);
                $this->sanitizeChildren($replacement);
                continue;
            }

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unwrap unknown/disallowed tag while preserving safe inner text/elements.
                $this->sanitizeChildren($child);
                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);
                continue;
            }

            $this->sanitizeAttributes($child, $tag);
            $this->sanitizeChildren($child);
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $attrNames = [];
        foreach ($element->attributes as $attr) {
            $attrNames[] = $attr->name;
        }

        foreach ($attrNames as $attrName) {
            $lower = strtolower($attrName);
            $value = trim($element->getAttribute($attrName));

            // Always remove event handlers or inline styles.
            if (str_starts_with($lower, 'on') || $lower === 'style') {
                $element->removeAttribute($attrName);
                continue;
            }

            if ($tag === 'a') {
                if ($lower === 'href') {
                    if (!$this->isSafeHref($value)) {
                        $element->removeAttribute($attrName);
                    }
                    continue;
                }
                if ($lower === 'target') {
                    if ($value === '_blank') {
                        $element->setAttribute('rel', 'noopener noreferrer');
                    } else {
                        $element->removeAttribute($attrName);
                    }
                    continue;
                }
                if ($lower === 'rel' || $lower === 'title') {
                    continue;
                }
            }

            if ($tag === 'img') {
                if ($lower === 'src') {
                    if (!$this->isSafeImageSrc($value)) {
                        $element->removeAttribute($attrName);
                    }
                    continue;
                }
                if (in_array($lower, ['alt', 'title', 'width', 'height', 'loading'], true)) {
                    continue;
                }
            }

            if ($lower === 'class' && in_array($tag, ['div', 'span', 'pre', 'code'], true)) {
                $filtered = $this->filterClasses($value);
                if ($filtered !== '') {
                    $element->setAttribute('class', $filtered);
                } else {
                    $element->removeAttribute($attrName);
                }
                continue;
            }

            $element->removeAttribute($attrName);
        }
    }

    private function isSafeHref(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        $decoded = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/[\x00-\x20]+/', '', $decoded) ?? '';

        if (str_starts_with($normalized, '/') || str_starts_with($normalized, '#')) {
            return !str_starts_with($normalized, '//');
        }

        $scheme = strtolower((string) parse_url($normalized, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true);
    }

    private function isSafeImageSrc(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        $decoded = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/[\x00-\x20]+/', '', $decoded) ?? '';

        if (str_starts_with($normalized, '/') && !str_starts_with($normalized, '//')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($normalized, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }

    private function filterClasses(string $classString): string
    {
        $tokens = preg_split('/\s+/', trim($classString)) ?: [];
        $safe = [];

        foreach ($tokens as $token) {
            foreach (self::ALLOWED_CLASS_PATTERNS as $pattern) {
                if (preg_match($pattern, $token) === 1) {
                    $safe[] = $token;
                    break;
                }
            }
        }

        return implode(' ', array_unique($safe));
    }
}
