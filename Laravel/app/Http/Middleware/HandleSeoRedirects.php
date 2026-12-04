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
    /** @var \Illuminate\Support\Collection<int, SeoRedirect>|null */
    private ?\Illuminate\Support\Collection $rulesCache = null;

    public function __construct(
        private readonly SeoSettingsService $seo,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        // Enforce single no-trailing-slash URL convention across all non-root GET/HEAD routes with HTTP 301.
        $rawPath = $request->getPathInfo();
        if ($rawPath !== '/' && str_ends_with($rawPath, '/')) {
            $trimmedPath = rtrim($rawPath, '/');
            $trimmedPath = $trimmedPath === '' ? '/' : $trimmedPath;
            $base = rtrim($request->getBaseUrl(), '/');
            $target = ($base !== '' ? $base : '') . $trimmedPath;
            $rawQs = trim((string) $request->server->get('QUERY_STRING', ''));
            $qs = $rawQs !== '' ? $rawQs : (string) ($request->getQueryString() ?? '');
            if ($qs !== '') {
                $target .= '?' . $qs;
            }

            return redirect($target, 301);
        }

        $this->rulesCache = null;
        $path = SeoRedirect::comparablePath($request->getPathInfo());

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

                $destNorm = str_starts_with($dest, '/') ? SeoRedirect::comparablePath($dest) : '';
                if ($destNorm === '' || $destNorm !== $path) {
                    $code = in_array((int) $match->status_code, [301, 302, 307], true) ? (int) $match->status_code : 301;

                    // Loop guard: if the destination redirects straight back to this path (A->B + B->A left
                    // behind by a reverted slug), let the application decide. A live page wins (200);
                    // only fall back to the redirect when this path is genuinely gone (404).
                    if ($destNorm !== '' && $this->redirectsBackTo($destNorm, $path)) {
                        $response = $next($request);
                        if ($response->getStatusCode() !== 404) {
                            if ($response->getStatusCode() === 200) {
                                // Self-heal: the live URL must never be a redirect source.
                                $match->forceFill([
                                    'is_active' => false,
                                    'notes' => mb_substr(trim((string) $match->notes . ' [auto-disabled: redirect loop, live page]'), 0, 255),
                                ])->save();
                                $this->rulesCache = null;
                            }

                            return $response;
                        }
                    }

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

    private function redirectsBackTo(string $fromPath, string $originPath): bool
    {
        $back = $this->findMatchingRedirect($fromPath);
        if ($back === null) {
            return false;
        }
        $backDest = trim((string) ($back->destination_url ?? ''));

        return str_starts_with($backDest, '/') && SeoRedirect::comparablePath($backDest) === $originPath;
    }

    private function findMatchingRedirect(string $path): ?SeoRedirect
    {
        try {
            $rules = $this->rulesCache ??= SeoRedirect::query()->where('is_active', true)->orderBy('id')->get();
        } catch (\Throwable) {
            return null;
        }

        foreach ($rules as $rule) {
            if ($rule->match_type === SeoRedirect::MATCH_EXACT) {
                if (SeoRedirect::comparablePath((string) $rule->source_path) === $path) {
                    return $rule;
                }
            }
        }

        foreach ($rules as $rule) {
            if ($rule->match_type === SeoRedirect::MATCH_PREFIX) {
                $prefix = SeoRedirect::comparablePath((string) $rule->source_path);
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
