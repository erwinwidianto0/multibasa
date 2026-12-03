<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\TranslateMissingGuideLocalesJob;
use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\GuideCategoryTranslation;
use App\Models\GuideTranslation;
use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Ai\AiTranslatorService;
use App\Services\GuideHtmlSanitizer;
use App\Services\Seo\GuideSeoScorer;
use App\Services\Seo\SeoSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function __construct(
        private readonly GuideHtmlSanitizer $sanitizer,
    ) {}

    public function index(Request $request): View
    {
        Guide::ensureBootstrapped();

        $status = (string) $request->input('status', 'all');
        if (!in_array($status, ['all', 'published', 'draft', 'trashed'], true)) {
            $status = 'all';
        }

        $categoryId = trim((string) $request->input('category', ''));
        $search = trim((string) $request->input('search', ''));
        $sort = (string) $request->input('sort', 'published_at');
        $dir = strtolower((string) $request->input('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $allowedSorts = ['title', 'status', 'read_time', 'published_at', 'updated_at'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'published_at';
        }

        $query = $status === 'trashed'
            ? Guide::onlyTrashed()->with(Guide::translationRelations())
            : Guide::query()->with(Guide::translationRelations());

        if ($status === 'published') {
            $query->where('status', Guide::STATUS_PUBLISHED);
        } elseif ($status === 'draft') {
            $query->where('status', Guide::STATUS_DRAFT);
        }

        if ($categoryId !== '') {
            if ($categoryId === 'uncategorized') {
                $query->whereNull('guide_category_id');
            } elseif (ctype_digit($categoryId)) {
                $query->where('guide_category_id', (int) $categoryId);
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhere('author_name', 'like', "%{$search}%");
            });
        }

        if ($sort === 'published_at') {
            $query->orderByRaw('COALESCE(published_at, created_at) ' . ($dir === 'asc' ? 'ASC' : 'DESC'))
                ->orderBy('id', 'desc');
        } else {
            $query->orderBy($sort, $dir)->orderBy('id', 'desc');
        }

        $guides = $query->paginate(15)->withQueryString();
        $categories = GuideCategory::query()
            ->with(GuideCategory::translationRelations())
            ->withCount('guides')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $selectedCategory = ctype_digit($categoryId)
            ? $categories->firstWhere('id', (int) $categoryId)
            : null;

        $stats = [
            'total' => Guide::query()->count(),
            'published' => Guide::published()->count(),
            'draft' => Guide::draft()->count(),
            'trashed' => Guide::onlyTrashed()->count(),
            'categories' => $categories->count(),
        ];

        return view('admin.guides.index', [
            'guides' => $guides,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'stats' => $stats,
            'status' => $status,
            'categoryId' => $categoryId,
            'search' => $search,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    public function create(Request $request): View
    {
        Guide::ensureBootstrapped();

        $user = $request->user();
        $guide = new Guide([
            'status' => Guide::STATUS_DRAFT,
            'author_name' => $user?->name ?? __('admin_guides.author_team'),
            'author_role' => __('admin_guides.author_tech_team'),
            'author_avatar' => 'images/avatars/avatar-1.svg',
            'image_path' => null,
            'read_time' => 4,
            'is_featured' => false,
            'user_id' => $user?->id,
        ]);

        $scorer = app(GuideSeoScorer::class);
        $targetLocales = locale_manager()->allMeta(locale_manager()->prefixedLocales());
        $translationsByLocale = [];
        foreach (array_keys($targetLocales) as $loc) {
            $translationsByLocale[$loc] = new GuideTranslation(['locale' => $loc]);
        }

        return view('admin.guides.form', [
            'guide' => $guide,
            'isEdit' => false,
            'categories' => GuideCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
            'admins' => User::query()->where('is_admin', true)->orderBy('name')->get(),
            'presetImages' => Guide::PRESET_IMAGES,
            'presetAvatars' => Guide::PRESET_AVATARS,
            'categoryColors' => GuideCategory::localizedColors(),
            'seoAnalysis' => $scorer->score($guide),
            'internalLinkSuggestions' => $scorer->suggestInternalLinks($guide),
            'enTranslation' => $translationsByLocale['en'] ?? new GuideTranslation(['locale' => 'en']),
            'targetLocales' => $targetLocales,
            'translationsByLocale' => $translationsByLocale,
            'aiSettings' => app(AiTranslatorService::class)->getPublicSettings(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Guide::ensureBootstrapped();

        $data = $this->validateGuide($request);
        $sanitizedHtml = $this->sanitizer->sanitize($data['content_html']);

        $slugSource = trim((string) ($data['slug'] ?? '')) !== ''
            ? (string) $data['slug']
            : (string) $data['title'];
        $slug = Guide::generateUniqueSlug($slugSource);

        $status = $this->resolveRequestedStatus($request, (string) $data['status']);
        $publishedAt = $this->resolvePublishedAt($data['published_at'] ?? null, $status, null);

        $imagePath = $this->resolveImagePath($request, $data, null);
        $readTime = isset($data['read_time']) && (int) $data['read_time'] > 0
            ? (int) $data['read_time']
            : Guide::estimateReadTime($sanitizedHtml);

        $guide = Guide::query()->create([
            'guide_category_id' => !empty($data['guide_category_id']) ? (int) $data['guide_category_id'] : null,
            'user_id' => !empty($data['user_id']) ? (int) $data['user_id'] : $request->user()?->id,
            'title' => trim((string) $data['title']),
            'slug' => $slug,
            'excerpt' => trim((string) $data['excerpt']),
            'content_html' => $sanitizedHtml,
            'author_name' => trim((string) ($data['author_name'] ?? '')) !== '' ? trim((string) $data['author_name']) : ($request->user()?->name ?? __('admin_guides.author_team')),
            'author_role' => trim((string) ($data['author_role'] ?? '')) !== '' ? trim((string) $data['author_role']) : null,
            'author_avatar' => $this->resolveAvatar($data['author_avatar'] ?? null),
            'image_path' => $imagePath,
            'image_alt' => trim((string) ($data['image_alt'] ?? '')) !== '' ? trim((string) $data['image_alt']) : trim((string) $data['title']),
            'read_time' => $readTime,
            'status' => $status,
            'is_featured' => $request->boolean('is_featured'),
            'meta_title' => trim((string) ($data['meta_title'] ?? '')) !== '' ? trim((string) $data['meta_title']) : null,
            'meta_description' => trim((string) ($data['meta_description'] ?? '')) !== '' ? trim((string) $data['meta_description']) : null,
            'focus_keywords' => trim((string) ($data['focus_keywords'] ?? '')) !== '' ? trim((string) $data['focus_keywords']) : null,
            'seo_robots' => trim((string) ($data['seo_robots'] ?? '')) !== '' ? trim((string) $data['seo_robots']) : null,
            'canonical_url' => trim((string) ($data['canonical_url'] ?? '')) !== '' ? trim((string) $data['canonical_url']) : null,
            'og_title' => trim((string) ($data['og_title'] ?? '')) !== '' ? trim((string) $data['og_title']) : null,
            'og_description' => trim((string) ($data['og_description'] ?? '')) !== '' ? trim((string) $data['og_description']) : null,
            'og_image' => trim((string) ($data['og_image'] ?? '')) !== '' ? trim((string) $data['og_image']) : null,
            'schema_type' => trim((string) ($data['schema_type'] ?? '')) !== '' ? trim((string) $data['schema_type']) : 'TechArticle',
            'published_at' => $publishedAt,
        ]);

        $scoreResult = app(GuideSeoScorer::class)->score($guide);
        $guide->update(['seo_score' => $scoreResult['score']]);

        $this->syncAllTranslations($guide, $request, $data, $status, false);
        if (Guide::hasTranslationsTable()) {
            $guide->load('translations');
        }

        SiteSetting::set(Guide::SEED_FLAG_KEY, '1');

        if ($status === Guide::STATUS_PUBLISHED) {
            $this->dispatchMissingTranslationsIfEnabled($guide);
            try {
                app(\App\Services\Seo\SeoSettingsService::class)->autoPingGuideIfEnabled($guide);
            } catch (\Throwable) {
                // Non-blocking IndexNow notification failure must never abort Guide save.
            }
        }

        $message = $status === Guide::STATUS_PUBLISHED
            ? __('admin_flash.guide_published', ['title' => $guide->title])
            : __('admin_flash.guide_draft_saved', ['title' => $guide->title]);

        return redirect()
            ->to(lroute('admin.guides.edit', $guide))
            ->with('status', $message);
    }

    public function edit(Guide $guide): View
    {
        Guide::ensureBootstrapped();
        if (Guide::hasTranslationsTable()) {
            $guide->load('translations');
        }

        $scorer = app(GuideSeoScorer::class);
        $targetLocales = locale_manager()->allMeta(locale_manager()->prefixedLocales());
        $translationsByLocale = [];
        foreach (array_keys($targetLocales) as $loc) {
            $translationsByLocale[$loc] = $guide->translation($loc) ?? new GuideTranslation(['locale' => $loc]);
        }

        return view('admin.guides.form', [
            'guide' => $guide,
            'isEdit' => true,
            'categories' => GuideCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
            'admins' => User::query()->where('is_admin', true)->orderBy('name')->get(),
            'presetImages' => Guide::PRESET_IMAGES,
            'presetAvatars' => Guide::PRESET_AVATARS,
            'categoryColors' => GuideCategory::localizedColors(),
            'seoAnalysis' => $scorer->score($guide),
            'internalLinkSuggestions' => $scorer->suggestInternalLinks($guide),
            'enTranslation' => $translationsByLocale['en'] ?? new GuideTranslation(['locale' => 'en']),
            'targetLocales' => $targetLocales,
            'translationsByLocale' => $translationsByLocale,
            'aiSettings' => app(AiTranslatorService::class)->getPublicSettings(),
        ]);
    }

    public function update(Request $request, Guide $guide): RedirectResponse
    {
        $data = $this->validateGuide($request, $guide->id);
        $sanitizedHtml = $this->sanitizer->sanitize($data['content_html']);

        $oldSlug = (string) $guide->slug;
        $wasPublished = $guide->status === Guide::STATUS_PUBLISHED;

        $slugSource = trim((string) ($data['slug'] ?? '')) !== ''
            ? (string) $data['slug']
            : (string) $data['title'];
        $slug = Guide::generateUniqueSlug($slugSource, $guide->id);

        $status = $this->resolveRequestedStatus($request, (string) $data['status']);
        $publishedAt = $this->resolvePublishedAt($data['published_at'] ?? null, $status, $guide->published_at);

        $oldImagePath = $guide->image_path;
        $imagePath = $this->resolveImagePath($request, $data, $oldImagePath);

        $readTime = isset($data['read_time']) && (int) $data['read_time'] > 0
            ? (int) $data['read_time']
            : Guide::estimateReadTime($sanitizedHtml);

        $guide->update([
            'guide_category_id' => !empty($data['guide_category_id']) ? (int) $data['guide_category_id'] : null,
            'user_id' => !empty($data['user_id']) ? (int) $data['user_id'] : $guide->user_id,
            'title' => trim((string) $data['title']),
            'slug' => $slug,
            'excerpt' => trim((string) $data['excerpt']),
            'content_html' => $sanitizedHtml,
            'author_name' => trim((string) ($data['author_name'] ?? '')) !== '' ? trim((string) $data['author_name']) : $guide->author_name,
            'author_role' => trim((string) ($data['author_role'] ?? '')) !== '' ? trim((string) $data['author_role']) : null,
            'author_avatar' => $this->resolveAvatar($data['author_avatar'] ?? $guide->author_avatar),
            'image_path' => $imagePath,
            'image_alt' => trim((string) ($data['image_alt'] ?? '')) !== '' ? trim((string) $data['image_alt']) : trim((string) $data['title']),
            'read_time' => $readTime,
            'status' => $status,
            'is_featured' => $request->boolean('is_featured'),
            'meta_title' => trim((string) ($data['meta_title'] ?? '')) !== '' ? trim((string) $data['meta_title']) : null,
            'meta_description' => trim((string) ($data['meta_description'] ?? '')) !== '' ? trim((string) $data['meta_description']) : null,
            'focus_keywords' => trim((string) ($data['focus_keywords'] ?? '')) !== '' ? trim((string) $data['focus_keywords']) : null,
            'seo_robots' => trim((string) ($data['seo_robots'] ?? '')) !== '' ? trim((string) $data['seo_robots']) : null,
            'canonical_url' => trim((string) ($data['canonical_url'] ?? '')) !== '' ? trim((string) $data['canonical_url']) : null,
            'og_title' => trim((string) ($data['og_title'] ?? '')) !== '' ? trim((string) $data['og_title']) : null,
            'og_description' => trim((string) ($data['og_description'] ?? '')) !== '' ? trim((string) $data['og_description']) : null,
            'og_image' => trim((string) ($data['og_image'] ?? '')) !== '' ? trim((string) $data['og_image']) : null,
            'schema_type' => trim((string) ($data['schema_type'] ?? '')) !== '' ? trim((string) $data['schema_type']) : 'TechArticle',
            'published_at' => $publishedAt,
        ]);

        $scoreResult = app(GuideSeoScorer::class)->score($guide);
        $guide->update(['seo_score' => $scoreResult['score']]);

        $this->syncAllTranslations($guide, $request, $data, $status, $wasPublished);
        if (Guide::hasTranslationsTable()) {
            $guide->load('translations');
        }

        if (
            $wasPublished
            && $status === Guide::STATUS_PUBLISHED
            && $oldSlug !== ''
            && $oldSlug !== $slug
            && app(SeoSettingsService::class)->isModuleEnabled('seo_mod_auto_redirect_slug')
            && SeoRedirect::ensureTableExists()
        ) {
            $oldPath = '/panduan/' . ltrim($oldSlug, '/');
            $newPath = '/panduan/' . ltrim($slug, '/');
            if (! SeoRedirect::isProtectedPath($oldPath)) {
                SeoRedirect::query()->updateOrCreate(
                    ['source_path' => $oldPath, 'match_type' => SeoRedirect::MATCH_EXACT],
                    [
                        'destination_url' => $newPath,
                        'status_code' => 301,
                        'is_active' => true,
                        'notes' => 'Auto-Redirect saat slug Panduan #' . $guide->id . ' berubah',
                    ]
                );
            }
        }

        if ($oldImagePath !== null && $oldImagePath !== $imagePath) {
            $this->deleteUnusedGuideMedia($oldImagePath);
        }

        if ($status === Guide::STATUS_PUBLISHED) {
            $this->dispatchMissingTranslationsIfEnabled($guide);
            try {
                app(\App\Services\Seo\SeoSettingsService::class)->autoPingGuideIfEnabled($guide);
            } catch (\Throwable) {
                // Non-blocking IndexNow notification failure must never abort Guide save.
            }
        }

        $message = $status === Guide::STATUS_PUBLISHED
            ? __('admin_flash.guide_updated_published', ['title' => $guide->title])
            : __('admin_flash.guide_updated_draft', ['title' => $guide->title]);

        return redirect()
            ->to(lroute('admin.guides.edit', $guide))
            ->with('status', $message);
    }

    public function autoTranslate(Request $request, AiTranslatorService $ai): JsonResponse
    {
        // Long guides are translated in several AI requests; never let PHP's default 30s limit kill the JSON response.
        @set_time_limit(300);

        $allowedLocales = locale_manager()->prefixedLocales();

        $data = $request->validate([
            'target_locale' => ['required', 'string', Rule::in($allowedLocales)],
            'guide_id' => ['nullable', 'integer', 'min:1'],
            'persist' => ['nullable', 'boolean'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content_html' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'focus_keywords' => ['nullable', 'string', 'max:255'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'author_role' => ['nullable', 'string', 'max:150'],
        ], [
            'title.required' => __('admin_guides.trans_err_no_source'),
        ]);

        $targetLocale = (string) $data['target_locale'];
        $guideId = isset($data['guide_id']) ? (int) $data['guide_id'] : null;

        try {
            $res = $ai->translateGuidePayload([
                'title' => (string) $data['title'],
                'slug' => (string) ($data['slug'] ?? ''),
                'excerpt' => (string) ($data['excerpt'] ?? ''),
                'content_html' => (string) ($data['content_html'] ?? ''),
                'meta_title' => (string) ($data['meta_title'] ?? ''),
                'meta_description' => (string) ($data['meta_description'] ?? ''),
                'focus_keywords' => (string) ($data['focus_keywords'] ?? ''),
                'image_alt' => (string) ($data['image_alt'] ?? ''),
                'author_role' => (string) ($data['author_role'] ?? ''),
            ], $targetLocale, 'id');

            $translation = $res['translation'];
            $slugCandidate = trim((string) ($translation['slug'] ?? ''));
            if ($slugCandidate === '' || Str::slug($slugCandidate) === '') {
                $slugCandidate = Str::slug((string) (($data['slug'] ?? '') ?: $data['title'])) . '-' . $targetLocale;
            }
            $translation['slug'] = Guide::generateUniqueTranslationSlug($slugCandidate, $targetLocale, $guideId);

            // Edit mode: persist immediately so every finished language is live (hreflang + sitemap)
            // even if a later language fails or the editor tab is closed mid-batch.
            $saved = false;
            if ($guideId !== null && $request->boolean('persist') && Guide::hasTranslationsTable()) {
                $guide = Guide::query()->find($guideId);
                if ($guide instanceof Guide) {
                    $saved = $this->persistTranslation($guide, $targetLocale, $translation);
                }
            }

            return response()->json([
                'ok' => true,
                'locale' => $targetLocale,
                'translation' => $translation,
                'saved' => $saved,
                'provider' => $res['provider'],
                'model' => $res['model'],
                'latency_ms' => $res['latency_ms'],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'locale' => $targetLocale,
                'message' => Str::limit($e->getMessage(), 400),
            ], 422);
        }
    }

    private function dispatchMissingTranslationsIfEnabled(Guide $guide): void
    {
        try {
            $ai = app(AiTranslatorService::class);
            if (! $ai->isAutoBackgroundEnabled() || ! $ai->isConfigured()) {
                return;
            }

            $missing = false;
            foreach (locale_manager()->prefixedLocales() as $loc) {
                if (! $guide->hasCompleteTranslation($loc)) {
                    $missing = true;
                    break;
                }
            }

            if (! $missing) {
                return;
            }

            if (config('queue.default') === 'sync' && ! app()->runningUnitTests()) {
                TranslateMissingGuideLocalesJob::dispatchAfterResponse($guide->id, 9, false);
            } else {
                TranslateMissingGuideLocalesJob::dispatch($guide->id, 9, false);
            }
        } catch (\Throwable) {
            // Non-blocking background dispatch must never abort guide save.
        }
    }

    /**
     * @param  array<string, string>  $t
     */
    private function persistTranslation(Guide $guide, string $locale, array $t): bool
    {
        $title = trim((string) ($t['title'] ?? ''));
        $html = trim((string) ($t['content_html'] ?? ''));
        if ($title === '' || trim(strip_tags($html)) === '') {
            return false;
        }

        $html = $this->sanitizer->sanitize($html);
        $excerpt = trim((string) ($t['excerpt'] ?? ''));
        if ($excerpt === '') {
            $excerpt = Str::limit(trim(strip_tags($html)), 240);
        }

        $nullable = static fn (string $key, int $max) => trim((string) ($t[$key] ?? '')) !== ''
            ? Str::limit(trim((string) $t[$key]), $max, '')
            : null;

        GuideTranslation::query()->updateOrCreate(
            ['guide_id' => $guide->id, 'locale' => $locale],
            [
                'title' => Str::limit($title, 200, ''),
                'slug' => (string) $t['slug'],
                'excerpt' => Str::limit($excerpt, 600, ''),
                'content_html' => $html,
                'author_role' => $nullable('author_role', 120),
                'image_alt' => $nullable('image_alt', 200) ?? Str::limit($title, 200, ''),
                'meta_title' => $nullable('meta_title', 200),
                'meta_description' => $nullable('meta_description', 320),
                'focus_keywords' => $nullable('focus_keywords', 255),
            ]
        );

        $guide->touch();

        return true;
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'image.mimes' => __('admin_flash.guide_img_mimes'),
            'image.max' => __('admin_flash.guide_img_max'),
        ]);

        $file = $request->file('image');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'png';
        }

        $filename = 'guide-' . strtolower((string) Str::ulid()) . '.' . $ext;
        Storage::disk('guide_media')->putFileAs('', $file, $filename);

        $storedPath = 'guide_media:' . $filename;

        return response()->json([
            'ok' => true,
            'path' => $storedPath,
            'url' => route('media.guides', ['filename' => $filename]),
            'filename' => $filename,
        ]);
    }

    public function duplicate(Guide $guide): RedirectResponse
    {
        $copyTitle = $guide->title . __('admin_guides.copy_suffix');
        $clone = $guide->replicate(['slug', 'status', 'is_featured', 'published_at']);
        $clone->title = $copyTitle;
        $clone->slug = Guide::generateUniqueSlug($guide->slug . '-salinan');
        $clone->status = Guide::STATUS_DRAFT;
        $clone->is_featured = false;
        $clone->published_at = null;
        $clone->save();

        return redirect()
            ->to(lroute('admin.guides.edit', $clone))
            ->with('status', __('admin_flash.guide_duplicated'));
    }

    public function toggleStatus(Request $request, Guide $guide): RedirectResponse|JsonResponse
    {
        $nextStatus = $guide->status === Guide::STATUS_PUBLISHED
            ? Guide::STATUS_DRAFT
            : Guide::STATUS_PUBLISHED;

        $guide->status = $nextStatus;
        if ($nextStatus === Guide::STATUS_PUBLISHED && $guide->published_at === null) {
            $guide->published_at = now();
        }
        $guide->save();

        if ($nextStatus === Guide::STATUS_PUBLISHED) {
            try {
                app(SeoSettingsService::class)->autoPingGuideIfEnabled($guide);
            } catch (\Throwable) {
                // Non-blocking IndexNow notification failure must never abort status toggle.
            }
        }

        $label = $nextStatus === Guide::STATUS_PUBLISHED ? __('admin_guides.status_published') : __('admin_guides.status_draft');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => $nextStatus,
                'label' => $label,
            ]);
        }

        return back()->with('status', __('admin_flash.guide_status_changed', ['title' => $guide->title, 'label' => $label]));
    }

    public function toggleFeatured(Request $request, Guide $guide): RedirectResponse|JsonResponse
    {
        $guide->is_featured = !$guide->is_featured;
        $guide->save();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'is_featured' => (bool) $guide->is_featured,
                'label' => $guide->is_featured ? __('admin_guides.featured_label') : __('admin_guides.standard_label'),
            ]);
        }

        $msg = $guide->is_featured
            ? __('admin_flash.guide_featured_on', ['title' => $guide->title])
            : __('admin_flash.guide_featured_off', ['title' => $guide->title]);

        return back()->with('status', $msg);
    }

    public function destroy(Request $request, Guide $guide): RedirectResponse|JsonResponse
    {
        $title = $guide->title;
        $guide->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => __('admin_flash.guide_trashed_json'),
            ]);
        }

        return redirect()
            ->to(lroute('admin.guides.index'))
            ->with('status', __('admin_flash.guide_trashed', ['title' => $title]));
    }

    public function restore(int $id): RedirectResponse
    {
        $guide = Guide::onlyTrashed()->findOrFail($id);
        $guide->restore();

        if ($guide->status === Guide::STATUS_PUBLISHED) {
            try {
                app(SeoSettingsService::class)->autoPingGuideIfEnabled($guide);
            } catch (\Throwable) {
                // Non-blocking IndexNow ping.
            }
        }

        return redirect()
            ->to(lroute('admin.guides.index', ['status' => 'trashed']))
            ->with('status', __('admin_flash.guide_restored', ['title' => $guide->title]));
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $guide = Guide::onlyTrashed()->findOrFail($id);
        $title = $guide->title;
        $imagePath = $guide->image_path;

        $guide->forceDelete();

        if ($imagePath !== null) {
            $this->deleteUnusedGuideMedia($imagePath);
        }

        return redirect()
            ->to(lroute('admin.guides.index', ['status' => 'trashed']))
            ->with('status', __('admin_flash.guide_force_deleted', ['title' => $title]));
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:publish,draft,trash,restore,force_delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => __('admin_flash.guide_bulk_ids_required'),
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $action = (string) $data['action'];
        $affected = 0;

        DB::transaction(function () use ($action, $ids, &$affected): void {
            if ($action === 'publish') {
                $guides = Guide::query()->whereIn('id', $ids)->get();
                foreach ($guides as $guide) {
                    $guide->status = Guide::STATUS_PUBLISHED;
                    if ($guide->published_at === null) {
                        $guide->published_at = now();
                    }
                    $guide->save();
                    $affected++;
                }
            } elseif ($action === 'draft') {
                $affected = Guide::query()
                    ->whereIn('id', $ids)
                    ->update(['status' => Guide::STATUS_DRAFT]);
            } elseif ($action === 'trash') {
                $affected = Guide::query()->whereIn('id', $ids)->delete();
            } elseif ($action === 'restore') {
                $affected = Guide::onlyTrashed()->whereIn('id', $ids)->restore();
            } elseif ($action === 'force_delete') {
                $trashed = Guide::onlyTrashed()->whereIn('id', $ids)->get();
                foreach ($trashed as $guide) {
                    $img = $guide->image_path;
                    $guide->forceDelete();
                    if ($img !== null) {
                        $this->deleteUnusedGuideMedia($img);
                    }
                    $affected++;
                }
            }
        });

        $labels = [
            'publish' => __('admin_flash.guide_bulk_publish', ['count' => $affected]),
            'draft' => __('admin_flash.guide_bulk_draft', ['count' => $affected]),
            'trash' => __('admin_flash.guide_bulk_trash', ['count' => $affected]),
            'restore' => __('admin_flash.guide_bulk_restore', ['count' => $affected]),
            'force_delete' => __('admin_flash.guide_bulk_force_delete', ['count' => $affected]),
        ];

        return back()->with('status', $labels[$action] ?? __('admin_flash.guide_bulk_done'));
    }

    public function categories(): View
    {
        Guide::ensureBootstrapped();

        $categories = GuideCategory::query()
            ->with(GuideCategory::translationRelations())
            ->withCount('guides')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $ai = app(AiTranslatorService::class);
        $targetLocales = locale_manager()->allMeta(locale_manager()->prefixedLocales());

        return view('admin.guides.categories', [
            'categories' => $categories,
            'colors' => GuideCategory::localizedColors(),
            'targetLocales' => $targetLocales,
            'aiConfigured' => $ai->isConfigured(),
            'aiSettings' => $ai->getPublicSettings(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse|JsonResponse
    {
        Guide::ensureBootstrapped();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:guide_categories,name'],
            'slug' => ['nullable', 'string', 'max:120'],
            'color' => ['nullable', 'string', Rule::in(array_keys(GuideCategory::COLORS))],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'en_name' => ['nullable', 'string', 'max:120'],
            'en_slug' => ['nullable', 'string', 'max:120'],
            'en_description' => ['nullable', 'string', 'max:500'],
            'translations' => ['nullable', 'array'],
            'translations.*.name' => ['nullable', 'string', 'max:120'],
            'translations.*.slug' => ['nullable', 'string', 'max:120'],
            'translations.*.description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => __('admin_flash.cat_name_required'),
            'name.unique' => __('admin_flash.cat_name_unique'),
        ]);

        $slugInput = trim((string) ($data['slug'] ?? ''));
        $slug = GuideCategory::generateUniqueSlug($slugInput !== '' ? $slugInput : (string) $data['name']);
        $nextOrder = isset($data['sort_order'])
            ? (int) $data['sort_order']
            : ((int) GuideCategory::query()->max('sort_order') + 1);

        $category = GuideCategory::query()->create([
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'color' => (string) ($data['color'] ?? 'teal'),
            'description' => trim((string) ($data['description'] ?? '')) !== '' ? trim((string) $data['description']) : null,
            'sort_order' => $nextOrder,
        ]);

        $this->syncCategoryTranslation($category, $data);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'category' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'color' => $category->color,
                ],
            ], 201);
        }

        return redirect()
            ->to(lroute('admin.guides.categories'))
            ->with('status', __('admin_flash.cat_created', ['name' => $category->name]));
    }

    public function updateCategory(Request $request, GuideCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('guide_categories', 'name')->ignore($category->id)],
            'slug' => ['nullable', 'string', 'max:120'],
            'color' => ['required', 'string', Rule::in(array_keys(GuideCategory::COLORS))],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'en_name' => ['nullable', 'string', 'max:120'],
            'en_slug' => ['nullable', 'string', 'max:120'],
            'en_description' => ['nullable', 'string', 'max:500'],
            'translations' => ['nullable', 'array'],
            'translations.*.name' => ['nullable', 'string', 'max:120'],
            'translations.*.slug' => ['nullable', 'string', 'max:120'],
            'translations.*.description' => ['nullable', 'string', 'max:500'],
        ]);

        $slugInput = trim((string) ($data['slug'] ?? ''));
        $slug = GuideCategory::generateUniqueSlug(
            $slugInput !== '' ? $slugInput : (string) $data['name'],
            $category->id
        );

        $category->update([
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'color' => (string) $data['color'],
            'description' => trim((string) ($data['description'] ?? '')) !== '' ? trim((string) $data['description']) : null,
            'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : $category->sort_order,
        ]);

        $this->syncCategoryTranslation($category, $data);

        return redirect()
            ->to(lroute('admin.guides.categories'))
            ->with('status', __('admin_flash.cat_updated', ['name' => $category->name]));
    }

    public function autoTranslateCategory(Request $request, GuideCategory $category): JsonResponse
    {
        @set_time_limit(240);

        $allowedTargets = array_merge(['all'], locale_manager()->prefixedLocales());
        $data = $request->validate([
            'target_locale' => ['required', 'string', Rule::in($allowedTargets)],
            'force' => ['nullable', 'boolean'],
            'source_name' => ['nullable', 'string', 'max:120'],
            'source_slug' => ['nullable', 'string', 'max:120'],
            'source_description' => ['nullable', 'string', 'max:500'],
        ]);

        $ai = app(AiTranslatorService::class);
        if (! $ai->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => (string) __('admin_ai.err_not_configured'),
            ], 422);
        }

        if (! Schema::hasTable('guide_category_translations')) {
            Guide::ensureBootstrapped();
            GuideCategory::resetSchemaCache();
        }

        $targetParam = (string) $data['target_locale'];
        $targets = $targetParam === 'all' ? locale_manager()->prefixedLocales() : [$targetParam];
        $force = $targetParam === 'all' ? $request->boolean('force', false) : true;

        $sourceFields = [
            'name' => trim((string) ($data['source_name'] ?? '')) !== '' ? trim((string) $data['source_name']) : (string) $category->name,
            'slug' => trim((string) ($data['source_slug'] ?? '')) !== '' ? trim((string) $data['source_slug']) : (string) $category->slug,
            'description' => array_key_exists('source_description', $data) && $data['source_description'] !== null
                ? trim((string) $data['source_description'])
                : (string) ($category->description ?? ''),
        ];

        $existingMap = $category->translations()->get()->keyBy('locale');
        $translated = [];
        $skipped = [];
        $errors = [];
        $lastProvider = null;
        $lastModel = null;

        foreach ($targets as $loc) {
            $existing = $existingMap->get($loc);
            if (! $force && $existing && trim((string) $existing->name) !== '') {
                $skipped[] = $loc;
                continue;
            }

            try {
                $res = $ai->translateCategoryPayload($sourceFields, $loc, 'id');
                $tr = $res['translation'];
                $uniqueSlug = GuideCategory::generateUniqueTranslationSlug(
                    $tr['slug'] !== '' ? $tr['slug'] : $tr['name'],
                    $loc,
                    $category->id
                );

                GuideCategoryTranslation::query()->updateOrCreate(
                    ['guide_category_id' => $category->id, 'locale' => $loc],
                    [
                        'name' => $tr['name'],
                        'slug' => $uniqueSlug,
                        'description' => $tr['description'] !== '' ? $tr['description'] : null,
                    ]
                );

                $translated[$loc] = [
                    'name' => $tr['name'],
                    'slug' => $uniqueSlug,
                    'description' => $tr['description'],
                ];
                $lastProvider = $res['provider'];
                $lastModel = $res['model'];
            } catch (\Throwable $e) {
                $errors[$loc] = $e->getMessage();
            }
        }

        $totalLocales = count(locale_manager()->prefixedLocales());
        $doneLocales = $category->translations()->where('name', '!=', '')->count();

        if ($translated === [] && $errors !== []) {
            $firstErr = (string) reset($errors);

            return response()->json([
                'ok' => false,
                'message' => $firstErr,
                'errors' => $errors,
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'category_id' => $category->id,
            'translated' => $translated,
            'skipped' => $skipped,
            'errors' => $errors,
            'translated_count' => count($translated),
            'coverage_done' => $doneLocales,
            'coverage_total' => $totalLocales,
            'provider' => $lastProvider,
            'model' => $lastModel,
        ]);
    }

    public function destroyCategory(GuideCategory $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        return redirect()
            ->to(lroute('admin.guides.categories'))
            ->with('status', __('admin_flash.cat_deleted', ['name' => $name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateGuide(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'guide_category_id' => ['nullable', 'integer', 'exists:guide_categories,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'excerpt' => ['required', 'string', 'max:600'],
            'content_html' => ['required', 'string'],
            'author_name' => ['nullable', 'string', 'max:150'],
            'author_role' => ['nullable', 'string', 'max:150'],
            'author_avatar' => ['nullable', 'string', 'max:255'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'image_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'read_time' => ['nullable', 'integer', 'min:1', 'max:120'],
            'status' => ['required', 'string', Rule::in([Guide::STATUS_DRAFT, Guide::STATUS_PUBLISHED])],
            'is_featured' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'focus_keywords' => ['nullable', 'string', 'max:255'],
            'seo_robots' => ['nullable', 'string', 'max:80'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'schema_type' => ['nullable', Rule::in(['TechArticle', 'Article', 'HowTo', 'FAQPage', 'VideoObject'])],
            'en_title' => ['nullable', 'string', 'max:200'],
            'en_slug' => ['nullable', 'string', 'max:200'],
            'en_excerpt' => ['nullable', 'string', 'max:600'],
            'en_content_html' => ['nullable', 'string'],
            'en_author_role' => ['nullable', 'string', 'max:120'],
            'en_image_alt' => ['nullable', 'string', 'max:200'],
            'en_meta_title' => ['nullable', 'string', 'max:200'],
            'en_meta_description' => ['nullable', 'string', 'max:320'],
            'en_focus_keywords' => ['nullable', 'string', 'max:255'],
            'en_og_title' => ['nullable', 'string', 'max:200'],
            'en_og_description' => ['nullable', 'string', 'max:320'],
            'translations' => ['nullable', 'array'],
            'translations.*.title' => ['nullable', 'string', 'max:200'],
            'translations.*.slug' => ['nullable', 'string', 'max:200'],
            'translations.*.excerpt' => ['nullable', 'string', 'max:600'],
            'translations.*.content_html' => ['nullable', 'string'],
            'translations.*.author_role' => ['nullable', 'string', 'max:120'],
            'translations.*.image_alt' => ['nullable', 'string', 'max:200'],
            'translations.*.meta_title' => ['nullable', 'string', 'max:200'],
            'translations.*.meta_description' => ['nullable', 'string', 'max:320'],
            'translations.*.focus_keywords' => ['nullable', 'string', 'max:255'],
            'translations.*.og_title' => ['nullable', 'string', 'max:200'],
            'translations.*.og_description' => ['nullable', 'string', 'max:320'],
            'translations.*.delete' => ['nullable', 'in:0,1'],
        ], [
            'title.required' => __('admin_flash.guide_title_required'),
            'excerpt.required' => __('admin_flash.guide_excerpt_required'),
            'content_html.required' => __('admin_flash.guide_content_required'),
            'image_file.mimes' => __('admin_flash.guide_cover_mimes'),
            'image_file.max' => __('admin_flash.guide_cover_max'),
        ]);
    }

    private function resolveRequestedStatus(Request $request, string $fallbackStatus): string
    {
        $intent = (string) $request->input('submit_action', '');
        if ($intent === 'save_draft') {
            return Guide::STATUS_DRAFT;
        }
        if ($intent === 'publish') {
            return Guide::STATUS_PUBLISHED;
        }

        // 'update' or omitted intent respects the Status Publikasi dropdown selection.
        return $fallbackStatus;
    }

    private function resolvePublishedAt(mixed $input, string $status, ?Carbon $existing): ?Carbon
    {
        if (is_string($input) && trim($input) !== '') {
            return Carbon::parse($input);
        }

        if ($status === Guide::STATUS_PUBLISHED) {
            return $existing ?? now();
        }

        return $existing;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function resolveImagePath(Request $request, array $data, ?string $currentPath): ?string
    {
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'png';
            }
            $filename = 'guide-' . strtolower((string) Str::ulid()) . '.' . $ext;
            Storage::disk('guide_media')->putFileAs('', $file, $filename);

            return 'guide_media:' . $filename;
        }

        if ($request->exists('image_path')) {
            $submitted = trim((string) ($data['image_path'] ?? ''));
            if ($submitted === '') {
                return null;
            }
            if (array_key_exists($submitted, Guide::PRESET_IMAGES)) {
                return $submitted;
            }
            if (str_starts_with($submitted, 'guide_media:')) {
                $filename = substr($submitted, strlen('guide_media:'));
                if ($filename !== '' && preg_match('/^[a-zA-Z0-9._-]+$/', $filename) === 1 && Storage::disk('guide_media')->exists($filename)) {
                    return $submitted;
                }
            }
        }

        return $currentPath !== null && $currentPath !== '' ? $currentPath : null;
    }

    private function resolveAvatar(?string $avatar): string
    {
        $trimmed = trim((string) ($avatar ?? ''));
        if ($trimmed !== '' && array_key_exists($trimmed, Guide::PRESET_AVATARS)) {
            return $trimmed;
        }

        return 'images/avatars/avatar-1.svg';
    }

    private function deleteUnusedGuideMedia(string $imagePath): void
    {
        if (!str_starts_with($imagePath, 'guide_media:')) {
            return;
        }

        $filename = substr($imagePath, strlen('guide_media:'));
        if ($filename === '' || preg_match('/^[a-zA-Z0-9._-]+$/', $filename) !== 1) {
            return;
        }

        $stillReferenced = Guide::withTrashed()->where('image_path', $imagePath)->exists();
        if (!$stillReferenced && Storage::disk('guide_media')->exists($filename)) {
            Storage::disk('guide_media')->delete($filename);
        }
    }

    /**
     * Synchronize all 9 non-default language translations (en, ja, ar, es, zh, de, fr, pt, ko),
     * preserving 100% backward compatibility with legacy en_* form fields.
     *
     * @param  array<string, mixed>  $data
     */
    private function syncAllTranslations(Guide $guide, Request $request, array $data, string $status, bool $wasPublished): void
    {
        if (! Schema::hasTable('guide_translations')) {
            return;
        }

        $submittedMap = is_array($data['translations'] ?? null) ? $data['translations'] : [];
        $prefixedLocales = locale_manager()->prefixedLocales();

        foreach ($prefixedLocales as $locale) {
            $row = is_array($submittedMap[$locale] ?? null) ? $submittedMap[$locale] : [];

            // Backward compatibility: fallback to legacy en_* fields when translations[en] fields are absent/empty.
            if ($locale === 'en') {
                $legacyFields = [
                    'title' => 'en_title',
                    'slug' => 'en_slug',
                    'excerpt' => 'en_excerpt',
                    'content_html' => 'en_content_html',
                    'author_role' => 'en_author_role',
                    'image_alt' => 'en_image_alt',
                    'meta_title' => 'en_meta_title',
                    'meta_description' => 'en_meta_description',
                    'focus_keywords' => 'en_focus_keywords',
                    'og_title' => 'en_og_title',
                    'og_description' => 'en_og_description',
                ];
                foreach ($legacyFields as $field => $legacyKey) {
                    if (trim((string) ($row[$field] ?? '')) === '' && trim((string) ($data[$legacyKey] ?? '')) !== '') {
                        $row[$field] = $data[$legacyKey];
                    }
                }
            }

            if ((string) ($row['delete'] ?? '0') === '1') {
                GuideTranslation::query()
                    ->where('guide_id', $guide->id)
                    ->where('locale', $locale)
                    ->delete();

                continue;
            }

            $locTitle = trim((string) ($row['title'] ?? ''));
            $locRawHtml = (string) ($row['content_html'] ?? '');
            $hasContent = trim(strip_tags($locRawHtml)) !== '';

            if ($locTitle === '' && ! $hasContent) {
                continue;
            }

            $existing = GuideTranslation::query()
                ->where('guide_id', $guide->id)
                ->where('locale', $locale)
                ->first();
            $oldLocSlug = (string) ($existing?->slug ?? '');

            $effectiveTitle = $locTitle !== '' ? $locTitle : (string) $guide->title;
            $slugInput = trim((string) ($row['slug'] ?? ''));
            $slugCandidate = $slugInput !== '' ? $slugInput : $effectiveTitle;
            if (Str::slug($slugCandidate) === '') {
                $slugCandidate = (string) $guide->slug . '-' . $locale;
            }
            $locSlug = Guide::generateUniqueTranslationSlug($slugCandidate, $locale, $guide->id);
            $locHtml = $hasContent ? $this->sanitizer->sanitize($locRawHtml) : '<p>' . e($effectiveTitle) . '</p>';
            $locExcerpt = trim((string) ($row['excerpt'] ?? ''));
            if ($locExcerpt === '') {
                $locExcerpt = Str::limit(trim(strip_tags($locHtml)) ?: (string) $guide->excerpt, 240);
            }

            GuideTranslation::query()->updateOrCreate(
                ['guide_id' => $guide->id, 'locale' => $locale],
                [
                    'title' => $effectiveTitle,
                    'slug' => $locSlug,
                    'excerpt' => $locExcerpt,
                    'content_html' => $locHtml,
                    'author_role' => trim((string) ($row['author_role'] ?? '')) !== '' ? trim((string) ($row['author_role'])) : null,
                    'image_alt' => trim((string) ($row['image_alt'] ?? '')) !== '' ? trim((string) ($row['image_alt'])) : $effectiveTitle,
                    'meta_title' => trim((string) ($row['meta_title'] ?? '')) !== '' ? trim((string) ($row['meta_title'])) : null,
                    'meta_description' => trim((string) ($row['meta_description'] ?? '')) !== '' ? trim((string) ($row['meta_description'])) : null,
                    'focus_keywords' => trim((string) ($row['focus_keywords'] ?? '')) !== '' ? trim((string) ($row['focus_keywords'])) : null,
                    'og_title' => trim((string) ($row['og_title'] ?? '')) !== '' ? trim((string) ($row['og_title'])) : null,
                    'og_description' => trim((string) ($row['og_description'] ?? '')) !== '' ? trim((string) ($row['og_description'])) : null,
                ]
            );

            if (
                $wasPublished
                && $status === Guide::STATUS_PUBLISHED
                && $oldLocSlug !== ''
                && $oldLocSlug !== $locSlug
                && app(SeoSettingsService::class)->isModuleEnabled('seo_mod_auto_redirect_slug')
                && SeoRedirect::ensureTableExists()
            ) {
                $oldPath = rawurldecode(locale_manager()->route('docs.show', ['slug' => $oldLocSlug], $locale, false));
                $newPath = rawurldecode(locale_manager()->route('docs.show', ['slug' => $locSlug], $locale, false));
                if (! SeoRedirect::isProtectedPath($oldPath)) {
                    SeoRedirect::query()->updateOrCreate(
                        ['source_path' => $oldPath, 'match_type' => SeoRedirect::MATCH_EXACT],
                        [
                            'destination_url' => $newPath,
                            'status_code' => 301,
                            'is_active' => true,
                            'notes' => 'Auto-Redirect saat slug Panduan ' . strtoupper($locale) . ' #' . $guide->id . ' berubah',
                        ]
                    );
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncCategoryTranslation(GuideCategory $category, array $data): void
    {
        if (! Schema::hasTable('guide_category_translations')) {
            return;
        }

        $prefixedLocales = locale_manager()->prefixedLocales();
        $translationsInput = is_array($data['translations'] ?? null) ? $data['translations'] : [];

        // Backward compatibility for legacy en_name / en_slug / en_description fields.
        if (! isset($translationsInput['en']) && trim((string) ($data['en_name'] ?? '')) !== '') {
            $translationsInput['en'] = [
                'name' => $data['en_name'] ?? '',
                'slug' => $data['en_slug'] ?? '',
                'description' => $data['en_description'] ?? '',
            ];
        }

        foreach ($prefixedLocales as $loc) {
            if (! isset($translationsInput[$loc]) || ! is_array($translationsInput[$loc])) {
                continue;
            }
            $row = $translationsInput[$loc];
            $locName = trim((string) ($row['name'] ?? ''));
            if ($locName === '') {
                continue;
            }
            $slugInput = trim((string) ($row['slug'] ?? ''));
            $locSlug = GuideCategory::generateUniqueTranslationSlug($slugInput !== '' ? $slugInput : $locName, $loc, $category->id);
            $locDesc = trim((string) ($row['description'] ?? ''));

            GuideCategoryTranslation::query()->updateOrCreate(
                ['guide_category_id' => $category->id, 'locale' => $loc],
                [
                    'name' => $locName,
                    'slug' => $locSlug,
                    'description' => $locDesc !== '' ? $locDesc : null,
                ]
            );
        }
    }
}
