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
        'blockquote', 'cite', 'pre', 'code', 'hr', 'br',
        'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'details', 'summary', 'video',
        'div', 'span', 'iframe',
    ];

    /**
     * Tags whose entire subtree must be dropped (not unwrapped).
     *
     * @var array<int, string>
     */
    private const DROP_WITH_CONTENT = [
        'script', 'style', 'object', 'embed',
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
        '/^arc-image-block$/',
        '/^arc-image-caption$/',
        '/^arc-gallery-(block|grid|item|cols-[234])$/',
        '/^arc-table(-wrapper)?$/',
        '/^arc-embed-(block|responsive)$/',
        '/^arc-accordion-(block|summary|content|chevron|title)$/',
        '/^arc-btn-(group|primary|secondary|dark)$/',
        '/^arc-alert(-[a-z0-9-]+)?$/',
        '/^arc-columns-(block|[23])$/',
        '/^arc-column$/',
        '/^arc-quote-block$/',
        '/^arc-checklist-(block|item|mark|text)$/',
        '/^arc-spacer-block$/',
        '/^arc-divider$/',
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
        // Strictly guard iframes: must have a verified video provider source.
        if ($tag === 'iframe') {
            $src = trim($element->getAttribute('src'));
            if (!$this->isSafeEmbedSrc($src)) {
                $element->parentNode?->removeChild($element);
                return;
            }
        }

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

            if ($lower === 'class') {
                $filtered = $this->filterClasses($value);
                if ($filtered !== '') {
                    $element->setAttribute('class', $filtered);
                } else {
                    $element->removeAttribute($attrName);
                }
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

            if ($tag === 'iframe') {
                if ($lower === 'src') {
                    continue;
                }
                if (in_array($lower, ['title', 'width', 'height', 'allowfullscreen', 'loading'], true)) {
                    continue;
                }
            }

            if ($tag === 'figure' || $tag === 'div') {
                if (in_array($lower, ['data-align', 'data-height', 'data-embed-type', 'data-url'], true)) {
                    $cleaned = preg_replace('/[^a-zA-Z0-9_\-.:\/?&=#]/', '', $value) ?? '';
                    $element->setAttribute($attrName, $cleaned);
                    continue;
                }
            }

            if ($tag === 'details') {
                if ($lower === 'open') {
                    continue;
                }
            }

            if (in_array($tag, ['table', 'thead', 'tbody', 'tr', 'th', 'td'], true)) {
                if (in_array($lower, ['colspan', 'rowspan', 'scope'], true)) {
                    $cleaned = preg_replace('/[^a-zA-Z0-9_-]/', '', $value) ?? '';
                    $element->setAttribute($attrName, $cleaned);
                    continue;
                }
            }

            if ($tag === 'li' && $lower === 'data-checked') {
                $element->setAttribute('data-checked', $value === 'true' ? 'true' : 'false');
                continue;
            }

            if ($tag === 'video' && in_array($lower, ['src', 'controls', 'poster', 'preload'], true)) {
                if ($lower === 'src' && !$this->isSafeImageSrc($value)) {
                    $element->removeAttribute($attrName);
                    continue;
                }
                continue;
            }

            $element->removeAttribute($attrName);
        }

        if ($tag === 'iframe') {
            $element->setAttribute('loading', 'lazy');
            $element->setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation');
        }
    }

    private function isSafeEmbedSrc(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        $decoded = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = trim((string) (preg_replace('/[\x00-\x20]+/', '', $decoded) ?? ''));

        return (bool) preg_match(
            '#^https://(?:www\.)?(?:youtube\.com/embed/|youtube-nocookie\.com/embed/|player\.vimeo\.com/video/)[a-zA-Z0-9_\-\?&=.]+$#i',
            $normalized
        );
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
