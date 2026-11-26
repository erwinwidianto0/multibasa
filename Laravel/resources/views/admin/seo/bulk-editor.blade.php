@extends('admin.seo._layout', [
    'seoPageTitle' => 'Bulk SEO Editor PRO: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Bulk SEO Editor',
])

@section('seo_heading', 'Bulk SEO Editor PRO & CSV Impor/Ekspor')
@section('seo_subheading', 'Sunting Focus Keywords, Meta Title, Meta Description, Robots Meta, dan Schema Type banyak Panduan sekaligus dengan penghitungan ulang skor SEO otomatis.')

@section('seo_content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div class="flex flex-wrap items-center gap-2">
        <span class="arc-badge arc-badge-ok tabular-nums">Rata-rata Skor: {{ $avgScore }} / 100</span>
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
    <form method="GET" action="{{ route('admin.seo.bulk-editor') }}" class="flex flex-wrap items-center gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul, slug, atau keyword..." class="arc-input !py-1.5 !text-xs w-56">
        <select name="filter" class="arc-input !py-1.5 !text-xs w-48">
            <option value="">Semua Panduan</option>
            <option value="low_score" {{ $filter === 'low_score' ? 'selected' : '' }}>Skor SEO &lt; 70</option>
            <option value="missing_meta" {{ $filter === 'missing_meta' ? 'selected' : '' }}>Meta Title / Desc Kosong</option>
            <option value="missing_kw" {{ $filter === 'missing_kw' ? 'selected' : '' }}>Focus Keyword Kosong</option>
        </select>
        <button type="submit" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">Terapkan Filter</button>
    </form>

    <form method="POST" action="{{ route('admin.seo.bulk-editor.update') }}" class="space-y-4">
        @csrf
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left align-top">
                <thead>
                    <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                        <th class="py-2 pr-3 font-medium w-48">Panduan &amp; Skor</th>
                        <th class="py-2 px-2 font-medium w-44">Focus Keywords</th>
                        <th class="py-2 px-2 font-medium w-52">Meta Title</th>
                        <th class="py-2 px-2 font-medium w-64">Meta Description</th>
                        <th class="py-2 pl-2 font-medium w-36">Robots &amp; Schema</th>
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
                                <div class="mt-1.5 flex items-center gap-1.5">
                                    <span class="arc-badge {{ $badgeCls }} !text-[10px] tabular-nums">Skor {{ $s }}</span>
                                    <a href="{{ route('admin.guides.edit', $g) }}" class="text-[11px] text-teal-700 dark:text-teal-400 hover:underline">Editor &rarr;</a>
                                </div>
                            </td>
                            <td class="py-3 px-2">
                                <input type="text" name="guides[{{ $idx }}][focus_keywords]" value="{{ $g->focus_keywords }}" maxlength="255" placeholder="kw 1, kw 2..." class="arc-input !py-1.5 !text-xs">
                            </td>
                            <td class="py-3 px-2">
                                <input type="text" name="guides[{{ $idx }}][meta_title]" value="{{ $g->meta_title }}" maxlength="255" placeholder="Default: judul panduan" class="arc-input !py-1.5 !text-xs">
                            </td>
                            <td class="py-3 px-2">
                                <textarea name="guides[{{ $idx }}][meta_description]" rows="2" maxlength="500" placeholder="Default: ringkasan" class="arc-input !py-1.5 !text-xs">{{ $g->meta_description }}</textarea>
                            </td>
                            <td class="py-3 pl-2 space-y-1.5">
                                <select name="guides[{{ $idx }}][seo_robots]" class="arc-input !py-1 !text-[11px]">
                                    <option value="">Default (index, follow)</option>
                                    <option value="index, follow" {{ $g->seo_robots === 'index, follow' ? 'selected' : '' }}>index, follow</option>
                                    <option value="noindex, follow" {{ $g->seo_robots === 'noindex, follow' ? 'selected' : '' }}>noindex, follow</option>
                                    <option value="noindex, nofollow" {{ $g->seo_robots === 'noindex, nofollow' ? 'selected' : '' }}>noindex, nofollow</option>
                                    <option value="index, nofollow" {{ $g->seo_robots === 'index, nofollow' ? 'selected' : '' }}>index, nofollow</option>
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
@endsection
