<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Guide;

class ContentSeoTransformer
{
    public function __construct(
        private readonly SeoSettingsService $seo,
    ) {}

    /**
     * Apply Image SEO (auto alt/title/lazy) & Link Manager (external nofollow/new-tab) non-destructively.
     *
     * @param  array<string, string|null>|null  $settings
     */
    public function transformHtml(string $html, string $guideTitle, ?array $settings = null): string
    {
        if (trim($html) === '') {
            return $html;
        }

        $all = $settings ?? $this->seo->allSettings();

        if ($this->seo->isModuleEnabled('seo_mod_image_seo', $all)) {
            $autoAlt = ! array_key_exists('seo_img_auto_alt', $all) || $all['seo_img_auto_alt'] === '1';
            $altTpl = trim((string) ($all['seo_img_alt_template'] ?? '%title% - %filename%')) ?: '%title%';
            $autoTitle = ! empty($all['seo_img_auto_title']) && $all['seo_img_auto_title'] === '1';
            $autoLazy = ! empty($all['seo_img_lazy']) && $all['seo_img_lazy'] === '1';

            $html = preg_replace_callback('/<img\b([^>]*)>/i', static function (array $m) use ($guideTitle, $autoAlt, $altTpl, $autoTitle, $autoLazy): string {
                $attrs = $m[1];
                $filename = 'gambar';
                if (preg_match('/\bsrc=["\']([^"\']+)["\']/i', $attrs, $srcM)) {
                    $base = pathinfo((string) parse_url($srcM[1], PHP_URL_PATH), PATHINFO_FILENAME);
                    if ($base !== '') {
                        $filename = str_replace(['-', '_'], ' ', $base);
                    }
                }

                $computedAlt = trim(str_replace(['%title%', '%filename%'], [$guideTitle, $filename], $altTpl), " -\t\n\r");
                $computedAlt = (string) preg_replace('/\s*[\x{2014}\x{2013}]\s*/u', ' - ', $computedAlt);
                $safeAlt = htmlspecialchars($computedAlt !== '' ? $computedAlt : $guideTitle, ENT_QUOTES, 'UTF-8');

                if ($autoAlt) {
                    if (preg_match('/\balt=["\']\s*["\']/i', $attrs)) {
                        $attrs = preg_replace('/\balt=["\']\s*["\']/i', 'alt="'.$safeAlt.'"', $attrs, 1) ?? $attrs;
                    } elseif (! preg_match('/\balt\s*=/i', $attrs)) {
                        $attrs .= ' alt="'.$safeAlt.'"';
                    }
                }

                if ($autoTitle && ! preg_match('/\btitle\s*=/i', $attrs)) {
                    $attrs .= ' title="'.$safeAlt.'"';
                }

                if ($autoLazy && ! preg_match('/\bloading\s*=/i', $attrs)) {
                    $attrs .= ' loading="lazy"';
                }

                return '<img'.$attrs.'>';
            }, $html) ?? $html;
        }

        if ($this->seo->isModuleEnabled('seo_mod_links', $all)) {
            $nofollowExternal = ! array_key_exists('seo_links_nofollow_external', $all) || $all['seo_links_nofollow_external'] === '1';
            $openNewTab = ! array_key_exists('seo_links_open_new_tab', $all) || $all['seo_links_open_new_tab'] === '1';
            $baseHost = strtolower((string) parse_url($this->seo->canonicalBase($all), PHP_URL_HOST));
            $whitelistRaw = (string) ($all['seo_links_nofollow_whitelist'] ?? 'wordpress.org, github.com, multibasa.com');
            $whitelist = array_values(array_filter(array_map(
                static fn (string $d): string => strtolower(ltrim(trim($d), 'www.')),
                preg_split('/[\r\n,]+/', $whitelistRaw) ?: []
            )));

            $html = preg_replace_callback('/<a\b([^>]*)>/i', static function (array $m) use ($nofollowExternal, $openNewTab, $baseHost, $whitelist): string {
                $attrs = $m[1];
                if (! preg_match('/\bhref=["\'](https?:\/\/[^"\']+)["\']/i', $attrs, $hrefM)) {
                    return $m[0];
                }

                $linkHost = strtolower(ltrim((string) parse_url($hrefM[1], PHP_URL_HOST), 'www.'));
                if ($linkHost === '' || $linkHost === ltrim($baseHost, 'www.') || str_ends_with($linkHost, '.'.ltrim($baseHost, 'www.'))) {
                    return $m[0];
                }

                $whitelisted = false;
                foreach ($whitelist as $w) {
                    if ($linkHost === $w || str_ends_with($linkHost, '.'.$w)) {
                        $whitelisted = true;
                        break;
                    }
                }

                $relTokens = [];
                if (preg_match('/\brel=["\']([^"\']*)["\']/i', $attrs, $relM)) {
                    $relTokens = array_filter(preg_split('/\s+/', trim($relM[1])) ?: []);
                }

                if ($nofollowExternal && ! $whitelisted && ! in_array('nofollow', $relTokens, true)) {
                    $relTokens[] = 'nofollow';
                }

                if ($openNewTab) {
                    if (! preg_match('/\btarget\s*=/i', $attrs)) {
                        $attrs .= ' target="_blank"';
                    }
                    foreach (['noopener', 'noreferrer'] as $secTok) {
                        if (! in_array($secTok, $relTokens, true)) {
                            $relTokens[] = $secTok;
                        }
                    }
                }

                if ($relTokens !== []) {
                    $relStr = implode(' ', array_unique($relTokens));
                    if (preg_match('/\brel=["\'][^"\']*["\']/i', $attrs)) {
                        $attrs = preg_replace('/\brel=["\'][^"\']*["\']/i', 'rel="'.htmlspecialchars($relStr, ENT_QUOTES, 'UTF-8').'"', $attrs, 1) ?? $attrs;
                    } else {
                        $attrs .= ' rel="'.htmlspecialchars($relStr, ENT_QUOTES, 'UTF-8').'"';
                    }
                }

                return '<a'.$attrs.'>';
            }, $html) ?? $html;
        }

        return $html;
    }

    /**
     * Scan all published guides for internal/external link counts, orphan guides, and broken /panduan/ links.
     *
     * @return array{
     *     rows: list<array{id: int, title: string, slug: string, internal_out: int, external_out: int, incoming: int, is_orphan: bool, missing_alt_count: int}>,
     *     broken_links: list<array{guide_id: int, guide_title: string, guide_slug: string, broken_href: string}>,
     *     totals: array{guides: int, orphan_count: int, broken_count: int, missing_alt_count: int}
     * }
     */
    public function analyzeSiteLinks(): array
    {
        Guide::ensureBootstrapped();

        $guides = Guide::published()
            ->orderBy('id')
            ->get(['id', 'title', 'slug', 'content_html']);

        $publishedSlugs = $guides->pluck('slug')->flip()->all();
        $baseHost = strtolower(ltrim((string) parse_url($this->seo->canonicalBase(), PHP_URL_HOST), 'www.'));
        $internalHosts = array_values(array_unique(array_filter([$baseHost, 'multibasa.com', strtolower(ltrim((string) request()->getHost(), 'www.'))])));

        $incoming = [];
        foreach ($guides as $g) {
            $incoming[$g->slug] = 0;
        }

        $rows = [];
        $brokenLinks = [];
        $totalMissingAlt = 0;

        foreach ($guides as $g) {
            $html = (string) ($g->content_html ?? '');
            preg_match_all('/<a\b[^>]+href=["\']([^"\']+)["\']/i', $html, $linkMatches);

            $internalOut = 0;
            $externalOut = 0;

            foreach ($linkMatches[1] ?? [] as $href) {
                $href = trim((string) $href);
                if ($href === '' || str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:')) {
                    continue;
                }

                $isRelative = str_starts_with($href, '/');
                $host = $isRelative ? $baseHost : strtolower(ltrim((string) parse_url($href, PHP_URL_HOST), 'www.'));
                $path = (string) ($isRelative ? (parse_url($href, PHP_URL_PATH) ?: '') : (parse_url($href, PHP_URL_PATH) ?: ''));

                $isInternalHost = $host === '' || in_array($host, $internalHosts, true);
                if ($isInternalHost) {
                    $internalOut++;
                    if (preg_match('~^/(?:id/)?panduan/([^/\s?#]+)$~iu', rawurldecode(rtrim($path, '/')), $slugM)) {
                        $targetSlug = $slugM[1];
                        if (isset($publishedSlugs[$targetSlug])) {
                            if ($targetSlug !== $g->slug) {
                                $incoming[$targetSlug] = ($incoming[$targetSlug] ?? 0) + 1;
                            }
                        } else {
                            $brokenLinks[] = [
                                'guide_id' => (int) $g->id,
                                'guide_title' => (string) $g->title,
                                'guide_slug' => (string) $g->slug,
                                'broken_href' => $href,
                            ];
                        }
                    }
                } else {
                    $externalOut++;
                }
            }

            preg_match_all('/<img\b([^>]*)>/i', $html, $imgMatches);
            $missingAlt = 0;
            foreach ($imgMatches[1] ?? [] as $imgAttrs) {
                if (! preg_match('/\balt=["\'][^"\']+["\']/i', $imgAttrs)) {
                    $missingAlt++;
                }
            }
            $totalMissingAlt += $missingAlt;

            $rows[] = [
                'id' => (int) $g->id,
                'title' => (string) $g->title,
                'slug' => (string) $g->slug,
                'internal_out' => $internalOut,
                'external_out' => $externalOut,
                'incoming' => 0,
                'is_orphan' => false,
                'missing_alt_count' => $missingAlt,
            ];
        }

        $orphanCount = 0;
        foreach ($rows as $idx => $row) {
            $inc = (int) ($incoming[$row['slug']] ?? 0);
            $rows[$idx]['incoming'] = $inc;
            $rows[$idx]['is_orphan'] = $inc === 0;
            if ($inc === 0) {
                $orphanCount++;
            }
        }

        return [
            'rows' => $rows,
            'broken_links' => $brokenLinks,
            'totals' => [
                'guides' => count($rows),
                'orphan_count' => $orphanCount,
                'broken_count' => count($brokenLinks),
                'missing_alt_count' => $totalMissingAlt,
            ],
        ];
    }
}
