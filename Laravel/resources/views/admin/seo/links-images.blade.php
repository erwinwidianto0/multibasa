@extends('admin.seo._layout', [
    'seoPageTitle' => 'Image SEO PRO & Link Manager: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Image SEO & Links',
])

@section('seo_heading', 'Image SEO Otomatis & Link Manager')
@section('seo_subheading', 'Lengkapi atribut alt/title & lazy loading gambar secara non-destruktif saat render, atur rel="nofollow" eksternal, serta pantau Orphan & Broken Links.')

@section('seo_content')
@php
    $autoAlt = !array_key_exists('seo_img_auto_alt', $settings) || $settings['seo_img_auto_alt'] === '1';
    $autoTitle = !empty($settings['seo_img_auto_title']) && $settings['seo_img_auto_title'] === '1';
    $autoLazy = !empty($settings['seo_img_lazy']) && $settings['seo_img_lazy'] === '1';
    $altTpl = $settings['seo_img_alt_template'] ?? '%title% — %filename%';

    $nofollowExternal = !array_key_exists('seo_links_nofollow_external', $settings) || $settings['seo_links_nofollow_external'] === '1';
    $openNewTab = !array_key_exists('seo_links_open_new_tab', $settings) || $settings['seo_links_open_new_tab'] === '1';
    $whitelist = $settings['seo_links_nofollow_whitelist'] ?? "wordpress.org\ngithub.com\nmultibasa.com";
    $totals = $analysis['totals'] ?? ['guides' => 0, 'orphan_count' => 0, 'broken_count' => 0, 'missing_alt_count' => 0];
@endphp

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="arc-bento-card p-4 bg-white dark:bg-[#121620]">
        <div class="text-[11px] uppercase tracking-wide text-slate-400">Panduan Terbit</div>
        <div class="text-2xl font-medium text-slate-900 dark:text-white mt-1 tabular-nums">{{ $totals['guides'] }}</div>
    </div>
    <div class="arc-bento-card p-4 bg-white dark:bg-[#121620]">
        <div class="text-[11px] uppercase tracking-wide text-slate-400">Orphan Guides</div>
        <div class="text-2xl font-medium {{ $totals['orphan_count'] > 2 ? 'text-amber-600 dark:text-amber-400' : 'text-teal-700 dark:text-teal-400' }} mt-1 tabular-nums">{{ $totals['orphan_count'] }}</div>
    </div>
    <div class="arc-bento-card p-4 bg-white dark:bg-[#121620]">
        <div class="text-[11px] uppercase tracking-wide text-slate-400">Broken Links (/panduan)</div>
        <div class="text-2xl font-medium {{ $totals['broken_count'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-700 dark:text-emerald-400' }} mt-1 tabular-nums">{{ $totals['broken_count'] }}</div>
    </div>
    <div class="arc-bento-card p-4 bg-white dark:bg-[#121620]">
        <div class="text-[11px] uppercase tracking-wide text-slate-400">Img Tanpa Alt Mentah</div>
        <div class="text-2xl font-medium text-slate-900 dark:text-white mt-1 tabular-nums">{{ $totals['missing_alt_count'] }}</div>
    </div>
</div>

<form method="POST" action="{{ route('admin.seo.links-images.update') }}" class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    @csrf
    <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-sm font-medium text-slate-900 dark:text-white">Image SEO Otomatis</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Diterapkan saat render konten tanpa mengubah HTML asli di database.</p>
            </div>
            <span class="arc-badge arc-badge-accent !text-[10px]">PRO</span>
        </div>

        <label class="flex items-center gap-2 text-xs text-slate-800 dark:text-slate-200 cursor-pointer">
            <input type="checkbox" name="seo_mod_image_seo" value="1" {{ $imageSeoEnabled ? 'checked' : '' }} class="rounded text-teal-700">
            <span class="font-medium">Aktifkan Image SEO Transformer</span>
        </label>

        <div class="space-y-2.5 pl-1">
            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" name="seo_img_auto_alt" value="1" {{ $autoAlt ? 'checked' : '' }} class="rounded text-teal-700">
                <span>Isi otomatis atribut <code class="font-mono-clean">alt</code> jika kosong</span>
            </label>
            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" name="seo_img_auto_title" value="1" {{ $autoTitle ? 'checked' : '' }} class="rounded text-teal-700">
                <span>Tambahkan atribut <code class="font-mono-clean">title</code> otomatis</span>
            </label>
            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" name="seo_img_lazy" value="1" {{ $autoLazy ? 'checked' : '' }} class="rounded text-teal-700">
                <span>Aktifkan <code class="font-mono-clean">loading="lazy"</code> default</span>
            </label>
        </div>

        <div class="space-y-1.5 pt-2">
            <label for="seo_img_alt_template" class="text-xs font-medium text-slate-700 dark:text-slate-300">Templat Alt Gambar Otomatis</label>
            <input id="seo_img_alt_template" name="seo_img_alt_template" type="text" value="{{ old('seo_img_alt_template', $altTpl) }}" class="arc-input !text-xs font-mono-clean">
            <p class="text-[11px] text-slate-400">Placeholder tersedia: <code class="font-mono-clean">%title%</code>, <code class="font-mono-clean">%filename%</code></p>
        </div>
    </div>

    <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-sm font-medium text-slate-900 dark:text-white">Link Manager (External &amp; Internal)</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Kontrol link keluar dari dokumentasi agar Link Juice tetap terjaga.</p>
            </div>
            <span class="arc-badge arc-badge-accent !text-[10px]">PRO</span>
        </div>

        <label class="flex items-center gap-2 text-xs text-slate-800 dark:text-slate-200 cursor-pointer">
            <input type="checkbox" name="seo_mod_links" value="1" {{ $linksEnabled ? 'checked' : '' }} class="rounded text-teal-700">
            <span class="font-medium">Aktifkan Link Manager Otomatis</span>
        </label>

        <div class="space-y-2.5 pl-1">
            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" name="seo_links_nofollow_external" value="1" {{ $nofollowExternal ? 'checked' : '' }} class="rounded text-teal-700">
                <span>Tambahkan <code class="font-mono-clean">rel="nofollow"</code> pada link eksternal (non-whitelist)</span>
            </label>
            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" name="seo_links_open_new_tab" value="1" {{ $openNewTab ? 'checked' : '' }} class="rounded text-teal-700">
                <span>Buka link eksternal di tab baru (<code class="font-mono-clean">target="_blank" rel="noopener noreferrer"</code>)</span>
            </label>
        </div>

        <div class="space-y-1.5 pt-2">
            <label for="seo_links_nofollow_whitelist" class="text-xs font-medium text-slate-700 dark:text-slate-300">Whitelist Domain Dofollow (pisah koma / baris baru)</label>
            <textarea id="seo_links_nofollow_whitelist" name="seo_links_nofollow_whitelist" rows="3" class="arc-input !text-xs font-mono-clean">{{ old('seo_links_nofollow_whitelist', $whitelist) }}</textarea>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Image &amp; Link SEO</button>
        </div>
    </div>
</form>

@if(!empty($analysis['broken_links']))
<div class="arc-bento-card p-5 bg-white dark:bg-[#121620] mb-6 border-red-200 dark:border-red-900/60">
    <h3 class="text-sm font-medium text-red-700 dark:text-red-400 mb-3">Tautan Internal /panduan Rusak ({{ count($analysis['broken_links']) }})</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                    <th class="py-2 pr-4 font-medium">Panduan Sumber</th>
                    <th class="py-2 pr-4 font-medium">Href Rusak</th>
                    <th class="py-2 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($analysis['broken_links'] as $bl)
                    <tr>
                        <td class="py-2.5 pr-4 text-slate-900 dark:text-white">{{ $bl['guide_title'] }}</td>
                        <td class="py-2.5 pr-4 font-mono-clean text-red-600 dark:text-red-400">{{ $bl['broken_href'] }}</td>
                        <td class="py-2.5 text-right">
                            <a href="{{ route('admin.guides.edit', $bl['guide_id']) }}" class="text-teal-700 dark:text-teal-400 hover:underline">Perbaiki &rarr;</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="arc-bento-card p-5 bg-white dark:bg-[#121620]">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-sm font-medium text-slate-900 dark:text-white">Internal Link Counter &amp; Deteksi Orphan Guides</h3>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Panduan tanpa link masuk (Incoming = 0) ditandai sebagai Orphan agar segera dihubungkan dari panduan lain.</p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                    <th class="py-2.5 pr-4 font-medium">Artikel Panduan</th>
                    <th class="py-2.5 px-3 text-center font-medium">Internal Out</th>
                    <th class="py-2.5 px-3 text-center font-medium">External Out</th>
                    <th class="py-2.5 px-3 text-center font-medium">Incoming Link</th>
                    <th class="py-2.5 px-3 text-center font-medium">Img Tanpa Alt</th>
                    <th class="py-2.5 pl-3 text-right font-medium">Edit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($analysis['rows'] ?? [] as $row)
                    <tr>
                        <td class="py-2.5 pr-4">
                            <div class="font-medium text-slate-900 dark:text-white">{{ $row['title'] }}</div>
                            <div class="text-[11px] text-slate-400 font-mono-clean">/panduan/{{ $row['slug'] }}</div>
                        </td>
                        <td class="py-2.5 px-3 text-center tabular-nums text-slate-700 dark:text-slate-300">{{ $row['internal_out'] }}</td>
                        <td class="py-2.5 px-3 text-center tabular-nums text-slate-700 dark:text-slate-300">{{ $row['external_out'] }}</td>
                        <td class="py-2.5 px-3 text-center">
                            @if($row['is_orphan'])
                                <span class="arc-badge arc-badge-err !text-[10px]">Orphan (0)</span>
                            @else
                                <span class="arc-badge arc-badge-ok !text-[10px] tabular-nums">{{ $row['incoming'] }}</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3 text-center tabular-nums {{ $row['missing_alt_count'] > 0 ? 'text-amber-600 dark:text-amber-400 font-medium' : 'text-slate-400' }}">
                            {{ $row['missing_alt_count'] }}
                        </td>
                        <td class="py-2.5 pl-3 text-right">
                            <a href="{{ route('admin.guides.edit', $row['id']) }}" class="text-teal-700 dark:text-teal-400 hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400">Belum ada panduan yang dipublikasikan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
