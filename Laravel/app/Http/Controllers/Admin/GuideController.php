<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guide;
use App\Models\GuideCategory;
use App\Models\GuideCategoryTranslation;
use App\Models\GuideTranslation;
use App\Models\User;
use App\Services\Ai\AiTranslatorService;
use App\Services\GuideHtmlSanitizer;
use App\Services\Guides\GuideEditorialService;
use App\Services\Seo\GuideSeoScorer;
use App\Services\Seo\SeoSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        private readonly GuideEditorialService $editorial,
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

        $ai = app(AiTranslatorService::class);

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
            'aiConfigured' => $ai->isConfigured(),
            'aiSettings' => $ai->getPublicSettings(),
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
        $targetLocales = locale_manager()->allMeta(locale_manager()->translationTargetLocales());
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
        $status = $this->resolveRequestedStatus($request, (string) $data['status']);
        $publishedAt = $this->editorial->resolvePublishedAt($data['published_at'] ?? null, $status, null);
        $imagePath = $this->resolveImagePath($request, $data, null);
        $data['is_featured'] = $request->boolean('is_featured');
        $fallbackAuthor = $request->user()?->name ?? __('admin_guides.author_team');

        $guide = $this->editorial->createGuide(
            $data,
            $imagePath,
            $status,
            $publishedAt,
            $request->user()?->id,
            $fallbackAuthor,
            true,
        );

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
        $targetLocales = locale_manager()->allMeta(locale_manager()->translationTargetLocales());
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
        $status = $this->resolveRequestedStatus($request, (string) $data['status']);
        $publishedAt = $this->editorial->resolvePublishedAt($data['published_at'] ?? null, $status, $guide->published_at);

        $oldImagePath = $guide->image_path;
        $imagePath = $this->resolveImagePath($request, $data, $oldImagePath);

        $data['is_featured'] = $request->boolean('is_featured');
        $guide = $this->editorial->updateGuide($guide, $data, $imagePath, $status, $publishedAt, true);

        if ($oldImagePath !== null && $oldImagePath !== $imagePath) {
            $this->deleteUnusedGuideMedia($oldImagePath);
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

        $allowedLocales = locale_manager()->translationTargetLocales();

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
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:500'],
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
                'og_title' => (string) ($data['og_title'] ?? ''),
                'og_description' => (string) ($data['og_description'] ?? ''),
            ], $targetLocale, 'id');

            $translation = $res['translation'];
            $slugCandidate = trim((string) ($translation['slug'] ?? ''));
            if ($slugCandidate === '' || Guide::sanitizeLocalizedSlug($slugCandidate, $targetLocale) === '') {
                $slugCandidate = Guide::sanitizeLocalizedSlug((string) ($translation['title'] ?? ''), $targetLocale);
            }
            if ($slugCandidate === '') {
                $slugCandidate = Str::slug((string) (($data['slug'] ?? '') ?: $data['title'])) . '-' . $targetLocale;
            }
            $translation['slug'] = Guide::generateUniqueTranslationSlug($slugCandidate, $targetLocale, $guideId);

            // Edit mode: persist immediately so every finished language is live (hreflang + sitemap)
            // even if a later language fails or the editor tab is closed mid-batch.
            $saved = false;
            if ($guideId !== null && $request->boolean('persist') && Guide::hasTranslationsTable()) {
                $guide = Guide::query()->find($guideId);
                if ($guide instanceof Guide) {
                    $saved = $this->editorial->persistTranslation($guide, $targetLocale, $translation);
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

    public function bulkTranslateManifest(Request $request, AiTranslatorService $ai): JsonResponse
    {
        Guide::ensureBootstrapped();

        if (! $ai->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => (string) __('admin_ai.err_not_configured'),
            ], 422);
        }

        $status = (string) $request->input('status', 'all');
        $rawIds = $request->input('guide_ids', []);
        if (is_string($rawIds)) {
            $rawIds = array_filter(array_map('trim', explode(',', $rawIds)));
        }
        $selectedIds = array_values(array_filter(array_map('intval', is_array($rawIds) ? $rawIds : []), static fn (int $id): bool => $id > 0));

        $query = Guide::query()
            ->with(Guide::translationRelations())
            ->orderByDesc('is_featured')
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id');

        if (in_array($status, [Guide::STATUS_PUBLISHED, Guide::STATUS_DRAFT], true)) {
            $query->where('status', $status);
        }

        if ($selectedIds !== []) {
            $query->whereIn('id', $selectedIds);
        }

        $targetLocales = locale_manager()->translationTargetLocales();
        $guides = $query->get();
        $items = [];

        foreach ($guides as $guide) {
            $hasSource = $guide->hasCompleteTranslation('id');
            $readyLocales = [];
            $pendingLocales = [];

            foreach ($targetLocales as $loc) {
                $isReady = $guide->hasCompleteTranslation($loc);
                $needsSlugFix = $isReady && Guide::needsSlugTranslation($guide, $loc);
                if ($isReady && ! $needsSlugFix) {
                    $readyLocales[] = $loc;
                } else {
                    $pendingLocales[] = $loc;
                }
            }

            $items[] = [
                'id' => (int) $guide->id,
                'title' => (string) $guide->title,
                'slug' => (string) $guide->slug,
                'status' => (string) $guide->status,
                'has_source' => $hasSource,
                'ready_locales' => $readyLocales,
                'pending_locales' => $pendingLocales,
                'all_locales' => $targetLocales,
                'endpoint' => lroute('admin.guides.auto-translate-guide', $guide),
            ];
        }

        $pub = $ai->getPublicSettings();

        return response()->json([
            'ok' => true,
            'target_locales' => $targetLocales,
            'total_guides' => count($items),
            'concurrency' => ($pub['provider'] ?? 'gemini') === 'gemini' ? 1 : 2,
            'guides' => $items,
        ]);
    }

    public function autoTranslateGuide(
        Request $request,
        Guide $guide,
        AiTranslatorService $ai,
        SeoSettingsService $seo
    ): JsonResponse {
        @set_time_limit(300);

        $allowedTargets = array_merge(['all'], locale_manager()->translationTargetLocales());
        $data = $request->validate([
            'target_locale' => ['required', 'string', Rule::in($allowedTargets)],
            'force' => ['nullable', 'boolean'],
        ]);

        if (! $ai->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => (string) __('admin_ai.err_not_configured'),
            ], 422);
        }

        if (! $guide->hasCompleteTranslation('id')) {
            return response()->json([
                'ok' => false,
                'message' => (string) __('admin_guides.trans_err_no_source'),
            ], 422);
        }

        if (! Guide::hasTranslationsTable()) {
            Guide::ensureBootstrapped();
            Guide::resetSchemaCache();
        }

        $targetParam = (string) $data['target_locale'];
        $targets = $targetParam === 'all' ? locale_manager()->translationTargetLocales() : [$targetParam];
        $force = $targetParam === 'all'
            ? $request->boolean('force', false)
            : $request->boolean('force', true);

        $sourceFields = [
            'title' => (string) $guide->title,
            'slug' => (string) $guide->slug,
            'excerpt' => (string) $guide->excerpt,
            'content_html' => (string) $guide->content_html,
            'meta_title' => (string) ($guide->meta_title ?? ''),
            'meta_description' => (string) ($guide->meta_description ?? ''),
            'focus_keywords' => (string) ($guide->focus_keywords ?? ''),
            'image_alt' => (string) ($guide->image_alt ?? ''),
            'author_role' => (string) ($guide->author_role ?? ''),
            'og_title' => (string) ($guide->og_title ?? ''),
            'og_description' => (string) ($guide->og_description ?? ''),
        ];

        $translated = [];
        $skipped = [];
        $errors = [];
        $lastProvider = null;
        $lastModel = null;
        $isFatal = false;

        foreach ($targets as $loc) {
            $isComplete = $guide->hasCompleteTranslation($loc);
            $needsSlugFix = $isComplete && Guide::needsSlugTranslation($guide, $loc);

            if (! $force && $isComplete && ! $needsSlugFix) {
                $skipped[] = $loc;
                continue;
            }

            try {
                $res = $ai->translateGuidePayload($sourceFields, $loc, 'id');
                $tr = $res['translation'];

                $slugCandidate = trim((string) ($tr['slug'] ?? ''));
                if ($slugCandidate === '' || Guide::sanitizeLocalizedSlug($slugCandidate, $loc) === '') {
                    $slugCandidate = Guide::sanitizeLocalizedSlug((string) ($tr['title'] ?? ''), $loc);
                }
                if ($slugCandidate === '') {
                    $slugCandidate = Str::slug((string) ($guide->slug ?: $guide->title)) . '-' . $loc;
                }
                $tr['slug'] = Guide::generateUniqueTranslationSlug($slugCandidate, $loc, $guide->id);

                $this->editorial->persistTranslation($guide, $loc, $tr);

                $translated[$loc] = [
                    'title' => (string) ($tr['title'] ?? ''),
                    'slug' => (string) $tr['slug'],
                ];
                $lastProvider = $res['provider'];
                $lastModel = $res['model'];
            } catch (\Throwable $e) {
                report($e);
                $errors[$loc] = Str::limit($e->getMessage(), 350);
                if (
                    $e instanceof \App\Services\Ai\AiProviderException
                    && ! $e->isRetryable()
                    && in_array($e->statusCode(), [401, 403], true)
                ) {
                    $isFatal = true;
                    break;
                }
            }
        }

        $guide->load('translations');
        if ($translated !== [] && $guide->status === Guide::STATUS_PUBLISHED) {
            try {
                $seo->autoPingGuideIfEnabled($guide);
            } catch (\Throwable) {
                // Non-blocking IndexNow ping
            }
        }

        $readyCodes = [];
        foreach (locale_manager()->translationTargetLocales() as $pLoc) {
            if ($guide->hasCompleteTranslation($pLoc)) {
                $readyCodes[] = strtoupper($pLoc);
            }
        }

        if ($translated === [] && $errors !== []) {
            return response()->json([
                'ok' => false,
                'guide_id' => $guide->id,
                'message' => (string) reset($errors),
                'errors' => $errors,
                'fatal' => $isFatal,
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'guide_id' => $guide->id,
            'translated' => $translated,
            'skipped' => $skipped,
            'errors' => $errors,
            'translated_count' => count($translated),
            'coverage_done' => count($readyCodes),
            'coverage_total' => count(locale_manager()->translationTargetLocales()),
            'ready_codes' => $readyCodes,
            'provider' => $lastProvider,
            'model' => $lastModel,
        ]);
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
        $targetLocales = locale_manager()->allMeta(locale_manager()->translationTargetLocales());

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

        $allowedTargets = array_merge(['all'], locale_manager()->translationTargetLocales());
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
        $targets = $targetParam === 'all' ? locale_manager()->translationTargetLocales() : [$targetParam];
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

        $totalLocales = count(locale_manager()->translationTargetLocales());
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

            return $this->editorial->resolvePresetOrExistingMediaPath($submitted, $currentPath !== null && $currentPath !== '' ? $currentPath : null);
        }

        return $currentPath !== null && $currentPath !== '' ? $currentPath : null;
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
     * @param  array<string, mixed>  $data
     */
    private function syncCategoryTranslation(GuideCategory $category, array $data): void
    {
        if (! Schema::hasTable('guide_category_translations')) {
            return;
        }

        $prefixedLocales = locale_manager()->translationTargetLocales();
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
