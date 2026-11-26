<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Seo\SeoSettingsService;
use Illuminate\Http\Response;

class SeoPublicController extends Controller
{
    public function __construct(
        private readonly SeoSettingsService $seo,
    ) {}

    public function sitemap(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_sitemap', $settings)) {
            abort(404);
        }

        return response($this->seo->unifiedSitemapXml($settings), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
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
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function sitemapXsl(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_sitemap', $settings)) {
            abort(404);
        }

        return response($this->seo->sitemapXsl(), 200, [
            'Content-Type' => 'application/xslt+xml; charset=UTF-8',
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
            'Cache-Control' => 'public, max-age=3600',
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
            'Cache-Control' => 'public, max-age=3600',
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
            'Cache-Control' => 'public, max-age=3600',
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
            'Cache-Control' => 'public, max-age=3600',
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
            'Cache-Control' => 'public, max-age=3600',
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
            'Cache-Control' => 'public, max-age=3600',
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
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function locationsKml(): Response
    {
        $settings = $this->seo->allSettings();
        if (! $this->seo->isModuleEnabled('seo_mod_schema', $settings) || ! $this->seo->isModuleEnabled('seo_mod_local_kml', $settings)) {
            abort(404);
        }

        return response($this->seo->generateLocationsKml($settings), 200, [
            'Content-Type' => 'application/vnd.google-earth.kml+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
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
}
