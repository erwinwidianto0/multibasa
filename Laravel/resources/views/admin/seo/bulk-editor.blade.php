@extends('admin.seo._layout', [
    'seoPageTitle' => __('admin_seo.blk_page_title'),
    'seoBreadcrumb' => __('admin_seo.blk_breadcrumb'),
])

@section('seo_heading', __('admin_seo.blk_heading'))
@section('seo_subheading', __('admin_seo.blk_sub'))

@section('seo_content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div class="flex flex-wrap items-center gap-2">
        <span class="arc-badge {{ $avgScore >= 75 ? 'arc-badge-ok' : 'arc-badge-accent' }} tabular-nums">{{ __('admin_seo.blk_avg', ['score' => $avgScore]) }}</span>
        <span class="arc-badge tabular-nums">{{ __('admin_seo.blk_count_badge', ['count' => $totalGuides]) }}</span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ lroute('admin.seo.bulk-editor.export') }}" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">{{ __('admin_seo.blk_export') }}</a>
        <form method="POST" action="{{ lroute('admin.seo.bulk-editor.import') }}" enctype="multipart/form-data" class="flex items-center gap-2">
            @csrf
            <input type="file" name="bulk_csv" accept=".csv,text/csv" required class="text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-slate-100 dark:file:bg-slate-800 file:text-xs">
            <button type="submit" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">{{ __('admin_seo.blk_import') }}</button>
        </form>
    </div>
</div>

<div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-4">
    <form method="GET" action="{{ lroute('admin.seo.bulk-editor') }}" class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
        <div class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('admin_seo.blk_search_ph') }}" class="arc-input !py-1.5 !text-xs w-56">
            <select name="filter" class="arc-input !py-1.5 !text-xs w-48">
                <option value="">{{ __('admin_seo.blk_filter_all') }}</option>
                <option value="low_score" {{ $filter === 'low_score' ? 'selected' : '' }}>{{ __('admin_seo.blk_filter_low') }}</option>
                <option value="missing_meta" {{ $filter === 'missing_meta' ? 'selected' : '' }}>{{ __('admin_seo.blk_filter_missing_meta') }}</option>
                <option value="missing_kw" {{ $filter === 'missing_kw' ? 'selected' : '' }}>{{ __('admin_seo.blk_filter_missing_kw') }}</option>
            </select>
            <button type="submit" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">{{ __('admin_guides.apply_filter') }}</button>
        </div>
        <span class="text-[11px] text-slate-400">{{ __('admin_seo.blk_target_hint') }}</span>
    </form>

    <form method="POST" action="{{ lroute('admin.seo.bulk-editor.update') }}" class="space-y-4">
        @csrf
        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] text-xs text-left align-top">
                <thead>
                    <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                        <th class="py-2 pr-3 font-medium w-52">{{ __('admin_seo.blk_col_guide') }}</th>
                        <th class="py-2 px-2 font-medium w-44">{{ __('admin_seo.blk_col_kw') }}</th>
                        <th class="py-2 px-2 font-medium w-56">{{ __('admin_seo.blk_col_title') }}</th>
                        <th class="py-2 px-2 font-medium w-72">{{ __('admin_seo.blk_col_desc') }}</th>
                        <th class="py-2 pl-2 font-medium w-40">{{ __('admin_seo.blk_col_robots') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($guides as $idx => $g)
                        @php
                            $s = (int) $g->seo_score;
                            $badgeCls = $s >= 80 ? 'arc-badge-ok' : ($s >= 50 ? 'arc-badge-accent' : 'arc-badge-err');
                        @endphp
                        <tr>
                            <td class="py-3 pr-3">
                                <input type="hidden" name="guides[{{ $idx }}][id]" value="{{ $g->id }}">
                                <div class="font-medium text-slate-900 dark:text-white leading-snug">{{ $g->localizedTitle(current_locale()) }}</div>
                                <div class="text-[11px] font-mono-clean text-slate-400 mt-0.5">/id/panduan/{{ $g->slug }}</div>
                                <div class="mt-1.5 flex items-center gap-2">
                                    <span class="arc-badge {{ $badgeCls }} !text-[10px] tabular-nums">{{ __('admin_seo.blk_score_badge', ['score' => $s]) }}</span>
                                    <a href="{{ lroute('admin.guides.edit', $g) }}" class="text-[11px] text-teal-700 dark:text-teal-400 hover:underline">{{ __('admin_seo.blk_open_editor') }} &rarr;</a>
                                </div>
                            </td>
                            <td class="py-3 px-2">
                                <input type="text" name="guides[{{ $idx }}][focus_keywords]" value="{{ $g->focus_keywords }}" maxlength="255" placeholder="{{ __('admin_seo.blk_kw_ph') }}" class="arc-input !py-1.5 !text-xs">
                            </td>
                            <td class="py-3 px-2 space-y-1">
                                <input type="text" name="guides[{{ $idx }}][meta_title]" value="{{ $g->meta_title }}" maxlength="255" placeholder="{{ __('admin_seo.blk_ph_title') }}" data-bulk-count-max="60" class="arc-input !py-1.5 !text-xs">
                                <div class="text-[10px] font-mono-clean text-slate-400 text-right tabular-nums" data-bulk-counter></div>
                            </td>
                            <td class="py-3 px-2 space-y-1">
                                <textarea name="guides[{{ $idx }}][meta_description]" rows="2" maxlength="500" placeholder="{{ __('admin_seo.blk_ph_desc') }}" data-bulk-count-max="160" class="arc-input !py-1.5 !text-xs">{{ $g->meta_description }}</textarea>
                                <div class="text-[10px] font-mono-clean text-slate-400 text-right tabular-nums" data-bulk-counter></div>
                            </td>
                            <td class="py-3 pl-2 space-y-1.5">
                                <select name="guides[{{ $idx }}][seo_robots]" class="arc-input !py-1 !text-[11px]">
                                    <option value="">{{ __('admin_seo.blk_robots_default') }}</option>
                                    <option value="index, follow" {{ $g->seo_robots === 'index, follow' ? 'selected' : '' }}>index, follow</option>
                                    <option value="noindex, follow" {{ $g->seo_robots === 'noindex, follow' ? 'selected' : '' }}>noindex, follow</option>
                                    <option value="noindex, nofollow" {{ $g->seo_robots === 'noindex, nofollow' ? 'selected' : '' }}>noindex, nofollow</option>
                                    <option value="index, nofollow" {{ $g->seo_robots === 'index, nofollow' ? 'selected' : '' }}>index, nofollow</option>
                                    <option value="index, follow, noarchive" {{ $g->seo_robots === 'index, follow, noarchive' ? 'selected' : '' }}>index, follow, noarchive</option>
                                </select>
                                <select name="guides[{{ $idx }}][schema_type]" class="arc-input !py-1 !text-[11px]">
                                    @foreach(['TechArticle', 'Article', 'HowTo', 'FAQPage', 'VideoObject'] as $st)
                                        <option value="{{ $st }}" {{ ($g->schema_type ?: 'TechArticle') === $st ? 'selected' : '' }}>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">{{ __('admin_seo.blk_empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($guides->isNotEmpty())
            <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-800">
                <div class="text-xs text-slate-400">{{ __('admin_seo.blk_showing', ['shown' => $guides->count(), 'total' => $guides->total()]) }}</div>
                <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">{{ __('admin_seo.blk_save_btn') }}</button>
            </div>
        @endif
    </form>

    <div class="pt-2">{{ $guides->links() }}</div>
</div>

<script>
(function() {
    document.querySelectorAll('[data-bulk-count-max]').forEach(function(input) {
        var max = parseInt(input.getAttribute('data-bulk-count-max'), 10) || 60;
        var counter = input.parentElement ? input.parentElement.querySelector('[data-bulk-counter]') : null;
        function update() {
            if (!counter) return;
            var len = input.value.length;
            counter.textContent = len + ' / ' + max;
            counter.className = 'text-[10px] font-mono-clean text-right tabular-nums ' + (len > max ? 'text-rose-600 dark:text-rose-400 font-medium' : (len > 0 ? 'text-teal-700 dark:text-teal-400' : 'text-slate-400'));
        }
        input.addEventListener('input', update);
        update();
    });
})();
</script>
@endsection
