<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Seo404Log;
use App\Models\SeoRedirect;
use App\Services\Seo\SeoSettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleSeoRedirects
{
    public function __construct(
        private readonly SeoSettingsService $seo,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = SeoRedirect::normalizePath($request->getPathInfo());

        if (SeoRedirect::isProtectedPath($path)) {
            return $next($request);
        }

        $settings = $this->seo->allSettings();

        if ($this->seo->isModuleEnabled('seo_mod_redirects', $settings) && SeoRedirect::ensureTableExists()) {
            $match = $this->findMatchingRedirect($path);
            if ($match !== null) {
                $match->forceFill([
                    'hits' => ((int) $match->hits) + 1,
                    'last_hit_at' => now(),
                ])->save();

                if (in_array((int) $match->status_code, [410, 451], true)) {
                    abort((int) $match->status_code);
                }

                $dest = trim((string) ($match->destination_url ?? '/'));
                if ($dest === '') {
                    $dest = '/';
                }

                if ($match->match_type === SeoRedirect::MATCH_REGEX && str_contains($dest, '$')) {
                    $pattern = trim((string) $match->source_path);
                    if ($pattern !== '') {
                        $delim = '~'.str_replace('~', '\~', $pattern).'~i';
                        $replaced = @preg_replace($delim, $dest, $path);
                        if (is_string($replaced) && trim($replaced) !== '') {
                            $dest = trim($replaced);
                        }
                    }
                }

                $destNorm = str_starts_with($dest, '/') ? SeoRedirect::normalizePath($dest) : '';
                if ($destNorm === '' || $destNorm !== $path) {
                    $code = in_array((int) $match->status_code, [301, 302, 307], true) ? (int) $match->status_code : 301;

                    return redirect($dest, $code);
                }
            }
        }

        $response = $next($request);

        if ($response->getStatusCode() === 404
            && $this->seo->isModuleEnabled('seo_mod_404_monitor', $settings)
            && ! $this->shouldIgnore404($path, $settings)
            && Seo404Log::ensureTableExists()
        ) {
            try {
                $now = now();
                $referer = substr((string) ($request->headers->get('referer') ?? ''), 0, 500);
                $ua = substr((string) ($request->userAgent() ?? ''), 0, 255);
                $fullUrl = substr((string) $request->fullUrl(), 0, 700);

                $existing = Seo404Log::query()->where('path', $path)->first();
                if ($existing !== null) {
                    $existing->update([
                        'hits' => ((int) $existing->hits) + 1,
                        'full_url' => $fullUrl ?: $existing->full_url,
                        'referer' => $referer !== '' ? $referer : $existing->referer,
                        'user_agent' => $ua !== '' ? $ua : $existing->user_agent,
                        'last_hit_at' => $now,
                    ]);
                } else {
                    Seo404Log::query()->create([
                        'path' => $path,
                        'full_url' => $fullUrl,
                        'referer' => $referer !== '' ? $referer : null,
                        'user_agent' => $ua !== '' ? $ua : null,
                        'hits' => 1,
                        'last_hit_at' => $now,
                    ]);
                }
            } catch (\Throwable) {
                // Never break 404 response if log insert fails.
            }
        }

        return $response;
    }

    private function findMatchingRedirect(string $path): ?SeoRedirect
    {
        try {
            $rules = SeoRedirect::query()->where('is_active', true)->orderBy('id')->get();
        } catch (\Throwable) {
            return null;
        }

        foreach ($rules as $rule) {
            if ($rule->match_type === SeoRedirect::MATCH_EXACT) {
                if (SeoRedirect::normalizePath($rule->source_path) === $path) {
                    return $rule;
                }
            }
        }

        foreach ($rules as $rule) {
            if ($rule->match_type === SeoRedirect::MATCH_PREFIX) {
                $prefix = SeoRedirect::normalizePath($rule->source_path);
                if ($prefix !== '/' && ($path === $prefix || str_starts_with($path, $prefix.'/'))) {
                    return $rule;
                }
            }
        }

        foreach ($rules as $rule) {
            if ($rule->match_type === SeoRedirect::MATCH_REGEX) {
                $pattern = trim((string) $rule->source_path);
                if ($pattern === '' || strlen($pattern) > 250) {
                    continue;
                }
                $delim = '~'.str_replace('~', '\~', $pattern).'~i';
                if (@preg_match($delim, $path) === 1) {
                    return $rule;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, string|null>  $settings
     */
    private function shouldIgnore404(string $path, array $settings): bool
    {
        if (preg_match('/\.(?:ico|css|js|png|jpe?g|webp|gif|svg|woff2?|ttf|map)$/i', $path) === 1) {
            return true;
        }

        $excludesRaw = (string) ($settings['seo_404_exclude_paths'] ?? '');
        foreach (preg_split('/[\r\n,]+/', $excludesRaw) ?: [] as $ex) {
            $ex = trim($ex);
            if ($ex !== '' && str_contains($path, $ex)) {
                return true;
            }
        }

        return false;
    }
}
