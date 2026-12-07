<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Guide;

class GuideSeoScorer
{
    /**
     * Evaluate Rank Math-inspired On-Page SEO checks and compute a deterministic 0-100 score.
     *
     * @return array{
     *     score: int,
     *     grade: string,
     *     word_count: int,
     *     primary_keyword: string,
     *     checks: list<array{key: string, passed: bool, label: string, detail: string}>
     * }
     */
    public function score(Guide $guide): array
    {
        $title = trim((string) ($guide->meta_title ?: $guide->title));
        $desc = trim((string) ($guide->meta_description ?: $guide->excerpt));
        $slug = strtolower(trim((string) $guide->slug));
        $html = (string) ($guide->content_html ?? '');
        $plainText = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        $words = $plainText === '' ? [] : (preg_split('/\s+/u', $plainText, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $wordCount = count($words);
        $firstParagraph = mb_strtolower(mb_substr($plainText, 0, 320));

        $keywords = $guide->focusKeywordsList();
        $primary = $keywords[0] ?? '';
        $kwLower = mb_strtolower($primary);
        $kwSlug = str_replace(' ', '-', preg_replace('/[^a-z0-9\s-]/', '', strtolower($primary)) ?? '');

        preg_match_all('/<h[2-4][^>]*>(.*?)<\/h[2-4]>/is', $html, $headingMatches);
        $headingsText = mb_strtolower(strip_tags(implode(' ', $headingMatches[1] ?? [])));
        $headingCount = count($headingMatches[0] ?? []);

        preg_match_all('/<img\b[^>]*alt=["\']([^"\']*)["\'][^>]*>/i', $html, $imgAltMatches);
        $imgAltsLower = mb_strtolower(implode(' ', $imgAltMatches[1] ?? []));
        $coverAltLower = mb_strtolower((string) ($guide->image_alt ?? ''));

        $hasInternalLink = preg_match('/href=["\'][^"\']*\/(?:panduan|fitur|harga|tentang|kontak|en\/docs|en\/features|en\/pricing|en\/about|en\/contact)/i', $html) === 1;
        $hasExternalLink = preg_match('/href=["\']https?:\/\/(?!(?:www\.)?multibasa\.com)/i', $html) === 1;

        $checks = [];

        $hasKw = $kwLower !== '';
        $checks[] = [
            'key' => 'has_focus_keyword',
            'passed' => $hasKw,
            'label' => 'Focus Keyword diisi',
            'detail' => $hasKw ? 'Kata kunci utama: '.$primary : 'Tambahkan minimal 1 Focus Keyword untuk analisis tepat.',
        ];
        $checks[] = [
            'key' => 'kw_in_title',
            'passed' => $hasKw && str_contains(mb_strtolower($title), $kwLower),
            'label' => 'Focus Keyword di Meta Title / Judul',
            'detail' => 'Cantumkan kata kunci utama pada judul artikel.',
        ];
        $checks[] = [
            'key' => 'kw_in_desc',
            'passed' => $hasKw && str_contains(mb_strtolower($desc), $kwLower),
            'label' => 'Focus Keyword di Meta Description',
            'detail' => 'Sertakan kata kunci utama di deskripsi meta.',
        ];
        $checks[] = [
            'key' => 'kw_in_slug',
            'passed' => $kwSlug !== '' && str_contains($slug, $kwSlug),
            'label' => 'Focus Keyword di URL Permalink',
            'detail' => 'Gunakan kata kunci utama pada slug URL.',
        ];
        $checks[] = [
            'key' => 'kw_in_intro',
            'passed' => $hasKw && str_contains($firstParagraph, $kwLower),
            'label' => 'Focus Keyword di paragraf pembuka',
            'detail' => 'Sebutkan kata kunci utama pada 300 karakter pertama isi konten.',
        ];
        $checks[] = [
            'key' => 'kw_in_headings',
            'passed' => $hasKw && str_contains($headingsText, $kwLower),
            'label' => 'Focus Keyword di subheading H2/H3',
            'detail' => 'Masukkan kata kunci pada minimal satu subheading H2/H3.',
        ];
        $checks[] = [
            'key' => 'kw_in_img_alt',
            'passed' => $hasKw && (str_contains($imgAltsLower, $kwLower) || str_contains($coverAltLower, $kwLower)),
            'label' => 'Focus Keyword di teks Alt gambar',
            'detail' => 'Tambahkan teks alternatif deskriptif pada gambar sampul atau isi.',
        ];

        $titleLen = mb_strlen($title);
        $checks[] = [
            'key' => 'title_length',
            'passed' => $titleLen >= 25 && $titleLen <= 65,
            'label' => "Panjang judul ideal ({$titleLen}/65 karakter)",
            'detail' => 'Disarankan 25–65 karakter agar utuh di SERP Google.',
        ];

        $descLen = mb_strlen($desc);
        $checks[] = [
            'key' => 'desc_length',
            'passed' => $descLen >= 90 && $descLen <= 165,
            'label' => "Panjang meta deskripsi ({$descLen}/165 karakter)",
            'detail' => 'Disarankan 90–165 karakter untuk CTR optimal.',
        ];

        $checks[] = [
            'key' => 'content_depth',
            'passed' => $wordCount >= 180,
            'label' => "Kedalaman konten ({$wordCount} kata)",
            'detail' => 'Minimal 180 kata direkomendasikan untuk artikel panduan.',
        ];

        $checks[] = [
            'key' => 'has_headings',
            'passed' => $headingCount >= 2,
            'label' => "Struktur subheading ({$headingCount} H2/H3)",
            'detail' => 'Minimal 2 subheading agar daftar isi (TOC) terbentuk otomatis.',
        ];

        $checks[] = [
            'key' => 'has_internal_link',
            'passed' => $hasInternalLink,
            'label' => 'Memiliki tautan internal',
            'detail' => 'Tautkan ke panduan atau halaman /features /pricing (/id/fitur /id/harga) terkait.',
        ];

        $checks[] = [
            'key' => 'has_external_link',
            'passed' => $hasExternalLink,
            'label' => 'Memiliki referensi eksternal',
            'detail' => 'Tautkan dokumentasi resmi bila relevan.',
        ];

        $passedCount = count(array_filter($checks, static fn (array $c): bool => $c['passed']));
        $score = (int) round(($passedCount / max(1, count($checks))) * 100);
        $grade = $score >= 80 ? 'good' : ($score >= 50 ? 'ok' : 'poor');

        return [
            'score' => $score,
            'grade' => $grade,
            'word_count' => $wordCount,
            'primary_keyword' => $primary,
            'checks' => $checks,
        ];
    }

    /**
     * Suggest related published guides for internal linking (Link Genius PRO).
     *
     * @return list<array{id: int, title: string, url: string, reason: string}>
     */
    public function suggestInternalLinks(Guide $guide, int $limit = 5): array
    {
        $candidates = Guide::published()
            ->when($guide->id !== null, fn ($q) => $q->where('id', '!=', $guide->id))
            ->with('category')
            ->get(['id', 'title', 'slug', 'guide_category_id', 'focus_keywords']);

        $currentHtml = mb_strtolower((string) ($guide->content_html ?? ''));
        $terms = array_filter(array_unique(array_merge(
            $guide->focusKeywordsList(),
            preg_split('/\s+/u', mb_strtolower((string) $guide->title), -1, PREG_SPLIT_NO_EMPTY) ?: []
        )), static fn (string $t): bool => mb_strlen($t) >= 4);

        $scored = [];
        foreach ($candidates as $cand) {
            if (str_contains($currentHtml, '/id/panduan/'.$cand->slug) || str_contains($currentHtml, '/panduan/'.$cand->slug)) {
                continue;
            }

            $points = 0;
            $reasons = [];
            if ($guide->guide_category_id !== null && $cand->guide_category_id === $guide->guide_category_id) {
                $points += 5;
                $reasons[] = 'Kategori sama';
            }

            $candText = mb_strtolower($cand->title.' '.($cand->focus_keywords ?? ''));
            foreach ($terms as $term) {
                if (str_contains($candText, mb_strtolower($term))) {
                    $points += 2;
                }
            }
            if ($points === 0) {
                $points = 1;
                $reasons[] = 'Panduan unggulan';
            } else {
                $reasons[] = 'Relevan topik';
            }

            $scored[] = [
                'points' => $points,
                'item' => [
                    'id' => (int) $cand->id,
                    'title' => (string) $cand->title,
                    'url' => '/id/panduan/'.$cand->slug,
                    'reason' => implode(' · ', array_unique($reasons)),
                ],
            ];
        }

        usort($scored, static fn (array $a, array $b): int => $b['points'] <=> $a['points']);

        return array_map(static fn (array $row): array => $row['item'], array_slice($scored, 0, $limit));
    }
}
