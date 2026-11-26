<?php

declare(strict_types=1);

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * Extracts normalized heading hierarchy (H2-H4) and injects deterministic
 * anchor IDs into guide HTML for SEO Jump-to sitelinks and interactive TOC.
 */
class GuideTocBuilder
{
    /**
     * @return array{html: string, items: array<int, array{id: string, text: string, level: int, depth: int}>}
     */
    public static function process(?string $html): array
    {
        $raw = trim((string) ($html ?? ''));
        if ($raw === '') {
            return ['html' => '', 'items' => []];
        }

        if (preg_match('/<h[2-4]\b/i', $raw) !== 1) {
            return ['html' => $raw, 'items' => []];
        }

        $previousErrors = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<?xml encoding="utf-8" ?><div id="__arc_toc_root__">' . $raw . '</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        $root = $dom->getElementById('__arc_toc_root__');
        if (!$root instanceof DOMElement) {
            return ['html' => $raw, 'items' => []];
        }

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('.//h2 | .//h3 | .//h4', $root);

        if ($nodes === false || $nodes->length === 0) {
            return ['html' => $raw, 'items' => []];
        }

        $usedIds = [];
        $rawItems = [];
        $fallbackIndex = 1;

        foreach ($nodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }

            $text = trim((string) (preg_replace('/\s+/u', ' ', (string) $node->textContent) ?? ''));
            if ($text === '') {
                continue;
            }

            $level = (int) substr($node->tagName, 1);
            $existingId = trim((string) $node->getAttribute('id'));

            if ($existingId !== '' && preg_match('/^[a-z0-9][a-z0-9\-_]*$/i', $existingId) === 1 && !isset($usedIds[$existingId])) {
                $id = $existingId;
            } else {
                $baseSlug = Str::slug($text);
                if ($baseSlug === '') {
                    $baseSlug = 'bagian-' . $fallbackIndex;
                }
                $id = $baseSlug;
                $suffix = 2;
                while (isset($usedIds[$id])) {
                    $id = $baseSlug . '-' . $suffix;
                    $suffix++;
                }
            }

            $usedIds[$id] = true;
            $node->setAttribute('id', $id);

            $rawItems[] = [
                'id' => $id,
                'text' => $text,
                'level' => $level,
            ];
            $fallbackIndex++;
        }

        if ($rawItems === []) {
            return ['html' => $raw, 'items' => []];
        }

        $minLevel = min(array_column($rawItems, 'level'));
        $items = array_map(
            static fn (array $item): array => [
                'id' => $item['id'],
                'text' => $item['text'],
                'level' => $item['level'],
                'depth' => max(0, min(2, $item['level'] - $minLevel)),
            ],
            $rawItems
        );

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return [
            'html' => trim($output),
            'items' => $items,
        ];
    }
}
