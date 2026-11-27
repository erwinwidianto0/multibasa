<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Guide;
use App\Services\Seo\SeoSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SeoPublicController extends Controller
{
    public function __construct(
        private readonly SeoSettingsService $seo,
    ) {}

    /**
     * Exact Rank Math behavior: /sitemap.xml permanently redirects (301) to canonical /sitemap_index.xml
     * so crawlers and legacy tools converge on a single XML source of truth without duplicate sitemaps.
     */
    public function sitemap(): RedirectResponse
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_sitemap', $settings)) {
            abort(404);
        }

        return redirect()->route('seo.sitemap-index', [], 301)->withHeaders([
            'X-Robots-Tag' => 'noindex, follow',
            'Cache-Control' => 'public, max-age=300, must-revalidate',
        ]);
    }

    /**
     * Rank Math-style human-readable clickable HTML Sitemap (/sitemap).
     */
    public function htmlSitemap(): View
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isHtmlSitemapEnabled($settings)) {
            abort(404);
        }

        return view('storefront.sitemap', [
            'sitemapData' => $this->seo->htmlSitemapData($settings),
            'canonicalBase' => $this->seo->canonicalBase($settings),
        ]);
    }

    public function sitemapIndex(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_sitemap', $settings)) {
            abort(404);
        }

        return response($this->seo->sitemapIndexXml($settings), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, follow',
            'Cache-Control' => 'public, max-age=300, must-revalidate',
        ]);
    }

    public function sitemapCss(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_sitemap', $settings)) {
            abort(404);
        }

        return response($this->seo->sitemapCss(), 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, follow',
            'Cache-Control' => 'public, max-age=300, must-revalidate',
        ]);
    }

    public function sitemapXsl(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_sitemap', $settings)) {
            abort(404);
        }

        return response($this->seo->sitemapXsl(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, follow',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function pageSitemap(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_sitemap', $settings)) {
            abort(404);
        }

        return response($this->seo->pageSitemapXml($settings), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, follow',
            'Cache-Control' => 'public, max-age=300, must-revalidate',
        ]);
    }

    public function guideSitemap(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_sitemap', $settings)) {
            abort(404);
        }

        return response($this->seo->guideSitemapXml($settings), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, follow',
            'Cache-Control' => 'public, max-age=300, must-revalidate',
        ]);
    }

    public function categorySitemap(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_sitemap', $settings)) {
            abort(404);
        }

        return response($this->seo->categorySitemapXml($settings), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, follow',
            'Cache-Control' => 'public, max-age=300, must-revalidate',
        ]);
    }

    public function videoSitemap(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_sitemap', $settings) || ! $this->seo->isModuleEnabled('seo_mod_video_sitemap', $settings)) {
            abort(404);
        }

        return response($this->seo->videoSitemapXml($settings), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, follow',
            'Cache-Control' => 'public, max-age=300, must-revalidate',
        ]);
    }

    public function newsSitemap(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_sitemap', $settings) || ! $this->seo->isModuleEnabled('seo_mod_news_sitemap', $settings)) {
            abort(404);
        }

        return response($this->seo->newsSitemapXml($settings), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, follow',
            'Cache-Control' => 'public, max-age=900',
        ]);
    }

    public function rssFeed(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_rss', $settings)) {
            abort(404);
        }

        return response($this->seo->rssFeedXml($settings), 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    public function robotsTxt(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_robots', $settings)) {
            abort(404);
        }

        return response($this->seo->generateRobotsTxt($settings), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300, must-revalidate',
        ]);
    }

    public function llmsTxt(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_llms', $settings)) {
            abort(404);
        }

        return response($this->seo->generateLlmsTxt($settings), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300, must-revalidate',
        ]);
    }

    public function llmsFullTxt(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_llms', $settings)) {
            abort(404);
        }

        return response($this->seo->generateLlmsFullTxt($settings), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300, must-revalidate',
        ]);
    }

    public function locationsKml(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_schema', $settings) || ! $this->seo->isModuleEnabled('seo_mod_local_kml', $settings)) {
            abort(404);
        }

        return response($this->seo->generateLocationsKml($settings), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, follow',
            'Cache-Control' => 'public, max-age=300, must-revalidate',
        ]);
    }

    public function indexNowKeyFile(string $key): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_indexnow', $settings)) {
            abort(404);
        }

        $configured = trim((string) ($settings['seo_indexnow_key'] ?? ''));
        if ($configured === '' || ! hash_equals($configured, $key)) {
            abort(404);
        }

        return response($configured, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Render dynamic 1200x630 Branded Open Graph PNG card stamped with custom watermark text (PRO).
     */
    public function ogImage(string $slug): Response
    {
        $settings = $this->seo->allSettings();
        $cleanSlug = preg_replace('/\.png$/i', '', trim($slug)) ?? '';
        $guide = $cleanSlug !== '' ? Guide::published()->with('category')->where('slug', $cleanSlug)->first() : null;

        $title = $guide !== null ? (string) ($guide->og_title ?: $guide->meta_title ?: $guide->title) : (string) ($settings['meta_title'] ?? SeoSettingsService::DEFAULT_SITE_TITLE);
        $category = $guide?->category?->name ?? 'PANDUAN RESMI';
        $watermark = strtoupper(trim((string) ($settings['seo_og_watermark_text'] ?? 'MULTIBASA.COM')) ?: 'MULTIBASA.COM');

        if (! function_exists('imagecreatetruecolor')) {
            $fallbackPath = public_path('images/og-multibasa.png');
            if (is_file($fallbackPath)) {
                return response((string) file_get_contents($fallbackPath), 200, [
                    'Content-Type' => 'image/png',
                    'Cache-Control' => 'public, max-age=86400',
                ]);
            }
            abort(404);
        }

        $w = 1200;
        $h = 630;
        $im = imagecreatetruecolor($w, $h);
        $bg = imagecolorallocate($im, 11, 14, 20);
        $card = imagecolorallocate($im, 18, 22, 32);
        $teal = imagecolorallocate($im, 15, 118, 110);
        $tealSoft = imagecolorallocate($im, 20, 184, 166);
        $border = imagecolorallocate($im, 34, 42, 58);
        $white = imagecolorallocate($im, 248, 250, 252);
        $muted = imagecolorallocate($im, 148, 163, 184);

        imagefilledrectangle($im, 0, 0, $w, $h, $bg);
        imagefilledrectangle($im, 64, 64, $w - 64, $h - 64, $card);
        imagerectangle($im, 64, 64, $w - 64, $h - 64, $border);
        imagefilledrectangle($im, 64, 64, $w - 64, 72, $teal);

        $fontCandidatesBold = [
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
        ];
        $fontCandidatesReg = [
            '/System/Library/Fonts/Supplemental/Arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
        ];
        $fontBold = null;
        foreach ($fontCandidatesBold as $fp) {
            if (is_file($fp)) {
                $fontBold = $fp;
                break;
            }
        }
        $fontReg = $fontBold;
        foreach ($fontCandidatesReg as $fp) {
            if (is_file($fp)) {
                $fontReg = $fp;
                break;
            }
        }

        $wrapped = explode("\n", wordwrap(Str::limit($title, 96, '...'), 34, "\n", true));
        $wrapped = array_slice($wrapped, 0, 3);

        if (function_exists('imagettftext') && $fontBold !== null && $fontReg !== null) {
            imagettftext($im, 15, 0, 112, 148, $tealSoft, $fontBold, strtoupper($category));
            $y = 240;
            foreach ($wrapped as $line) {
                imagettftext($im, 34, 0, 112, $y, $white, $fontBold, $line);
                $y += 54;
            }
            imagettftext($im, 18, 0, 112, 512, $tealSoft, $fontBold, $watermark);
            imagettftext($im, 15, 0, 815, 512, $muted, $fontReg, 'MultiBasa SEO Suite');
        } else {
            imagestring($im, 5, 112, 130, strtoupper($category), $tealSoft);
            $y = 210;
            foreach ($wrapped as $line) {
                imagestring($im, 5, 112, $y, $line, $white);
                $y += 32;
            }
            imagestring($im, 5, 112, 500, $watermark, $tealSoft);
        }

        ob_start();
        imagepng($im, null, 6);
        $png = (string) ob_get_clean();
        imagedestroy($im);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
