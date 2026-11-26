@extends('admin.seo._layout', [
    'seoPageTitle' => 'Bulk SEO Editor PRO: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Bulk SEO Editor',
])

@section('seo_heading', 'Bulk SEO Editor PRO & CSV Impor/Ekspor')
@section('seo_subheading', 'Sunting Focus Keywords, Meta Title, Meta Description, Robots Meta, dan Schema Type banyak Panduan sekaligus dengan penghitung karakter & kalkulasi skor otomatis.')

@section('seo_content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div class="flex flex-wrap items-center gap-2">
        <span class="arc-badge {{ $avgScore >= 75 ? 'arc-badge-ok' : 'arc-badge-accent' }} tabular-nums">Rata-rata Skor: {{ $avgScore }} / 100</span>
        <span class="arc-badge tabular-nums">{{ $totalGuides }} Panduan</span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.seo.bulk-editor.export') }}" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">Ekspor CSV</a>
        <form method="POST" action="{{ route('admin.seo.bulk-editor.import') }}" enctype="multipart/form-data" class="flex items-center gap-2">
            @csrf
            <input type="file" name="bulk_csv" accept=".csv,text/csv" required class="text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-slate-100 dark:file:bg-slate-800 file:text-xs">
            <button type="submit" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">Impor CSV</button>
        </form>
    </div>
</div>

<div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-4">
    <form method="GET" action="{{ route('admin.seo.bulk-editor') }}" class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
        <div class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul, slug, atau keyword..." class="arc-input !py-1.5 !text-xs w-56">
            <select name="filter" class="arc-input !py-1.5 !text-xs w-48">
                <option value="">Semua Panduan</option>
                <option value="low_score" {{ $filter === 'low_score' ? 'selected' : '' }}>Skor SEO &lt; 70</option>
                <option value="missing_meta" {{ $filter === 'missing_meta' ? 'selected' : '' }}>Meta Title / Desc Kosong</option>
                <option value="missing_kw" {{ $filter === 'missing_kw' ? 'selected' : '' }}>Focus Keyword Kosong</option>
            </select>
            <button type="submit" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">Terapkan Filter</button>
        </div>
        <span class="text-[11px] text-slate-400">Target ideal: Title &le; 60 kar · Desc 110–160 kar</span>
    </form>

    <form method="POST" action="{{ route('admin.seo.bulk-editor.update') }}" class="space-y-4">
        @csrf
        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] text-xs text-left align-top">
                <thead>
                    <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                        <th class="py-2 pr-3 font-medium w-52">Panduan &amp; Skor</th>
                        <th class="py-2 px-2 font-medium w-44">Focus Keywords (maks 5)</th>
                        <th class="py-2 px-2 font-medium w-56">Meta Title</th>
                        <th class="py-2 px-2 font-medium w-72">Meta Description</th>
                        <th class="py-2 pl-2 font-medium w-40">Robots &amp; Schema</th>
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
                                <div class="font-medium text-slate-900 dark:text-white leading-snug">{{ $g->title }}</div>
                                <div class="text-[11px] font-mono-clean text-slate-400 mt-0.5">/panduan/{{ $g->slug }}</div>
                                <div class="mt-1.5 flex items-center gap-2">
                                    <span class="arc-badge {{ $badgeCls }} !text-[10px] tabular-nums">Skor {{ $s }}</span>
                                    <a href="{{ route('admin.guides.edit', $g) }}" class="text-[11px] text-teal-700 dark:text-teal-400 hover:underline">Buka Editor &rarr;</a>
                                </div>
                            </td>
                            <td class="py-3 px-2">
                                <input type="text" name="guides[{{ $idx }}][focus_keywords]" value="{{ $g->focus_keywords }}" maxlength="255" placeholder="kw utama, kw kedua..." class="arc-input !py-1.5 !text-xs">
                            </td>
                            <td class="py-3 px-2 space-y-1">
                                <input type="text" name="guides[{{ $idx }}][meta_title]" value="{{ $g->meta_title }}" maxlength="255" placeholder="Default: judul panduan" data-bulk-count-max="60" class="arc-input !py-1.5 !text-xs">
                                <div class="text-[10px] font-mono-clean text-slate-400 text-right tabular-nums" data-bulk-counter></div>
                            </td>
                            <td class="py-3 px-2 space-y-1">
                                <textarea name="guides[{{ $idx }}][meta_description]" rows="2" maxlength="500" placeholder="Default: ringkasan artikel" data-bulk-count-max="160" class="arc-input !py-1.5 !text-xs">{{ $g->meta_description }}</textarea>
                                <div class="text-[10px] font-mono-clean text-slate-400 text-right tabular-nums" data-bulk-counter></div>
                            </td>
                            <td class="py-3 pl-2 space-y-1.5">
                                <select name="guides[{{ $idx }}][seo_robots]" class="arc-input !py-1 !text-[11px]">
                                    <option value="">Default (index, follow)</option>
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
                            <td colspan="5" class="py-8 text-center text-slate-400">Tidak ada panduan yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($guides->isNotEmpty())
            <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-800">
                <div class="text-xs text-slate-400">Menampilkan {{ $guides->count() }} dari {{ $guides->total() }} panduan</div>
                <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Semua &amp; Hitung Skor</button>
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
