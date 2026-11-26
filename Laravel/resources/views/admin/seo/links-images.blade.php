@extends('admin.seo._layout', [
    'seoPageTitle' => 'Image SEO PRO & Link Manager: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Image SEO & Links',
])

@section('seo_heading', 'Image SEO Otomatis & Link Manager')
@section('seo_subheading', 'Lengkapi atribut alt/title & lazy loading gambar secara non-destruktif saat render, kelola tautan eksternal nofollow, serta pantau Orphan & Broken Links.')

@section('seo_content')
@php
    $autoAlt = !array_key_exists('seo_img_auto_alt', $settings) || $settings['seo_img_auto_alt'] === '1';
    $autoTitle = !empty($settings['seo_img_auto_title']) && $settings['seo_img_auto_title'] === '1';
    $autoLazy = !empty($settings['seo_img_lazy']) && $settings['seo_img_lazy'] === '1';
    $altTpl = $settings['seo_img_alt_template'] ?? '%title% — %filename%';

    $nofollowExternal = !array_key_exists('seo_links_nofollow_external', $settings) || $settings['seo_links_nofollow_external'] === '1';
    $openNewTab = !array_key_exists('seo_links_open_new_tab', $settings) || $settings['seo_links_open_new_tab'] === '1';
    $whitelist = $settings['seo_links_nofollow_whitelist'] ?? "wordpress.org\ngithub.com\nmultibasa.com\ndevelopers.google.com";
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
        <div class="text-2xl font-medium {{ $totals['broken_count'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-teal-700 dark:text-teal-400' }} mt-1 tabular-nums">{{ $totals['broken_count'] }}</div>
    </div>
    <div class="arc-bento-card p-4 bg-white dark:bg-[#121620]">
        <div class="text-[11px] uppercase tracking-wide text-slate-400">Img Tanpa Alt Mentah</div>
        <div class="text-2xl font-medium text-slate-900 dark:text-white mt-1 tabular-nums">{{ $totals['missing_alt_count'] }}</div>
    </div>
</div>

<form method="POST" action="{{ route('admin.seo.links-images.update') }}" class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    @csrf
    <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <div class="flex items-center gap-1.5">
                    <h3 class="text-sm font-medium text-slate-900 dark:text-white">Image SEO Otomatis</h3>
                    <span class="arc-badge arc-badge-accent !text-[10px] !py-0">PRO</span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Diterapkan otomatis saat render HTML tanpa merusak konten asli di database.</p>
            </div>
            <input type="checkbox" id="imgSeoToggle" name="seo_mod_image_seo" value="1" {{ $imageSeoEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
        </div>

        <div class="space-y-3">
            <label class="flex items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <span>Isi otomatis atribut <code class="font-mono-clean">alt</code> jika kosong</span>
                <input type="checkbox" id="imgAutoAlt" name="seo_img_auto_alt" value="1" {{ $autoAlt ? 'checked' : '' }} class="arc-seo-toggle">
            </label>
            <label class="flex items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <span>Tambahkan atribut <code class="font-mono-clean">title</code> otomatis</span>
                <input type="checkbox" id="imgAutoTitle" name="seo_img_auto_title" value="1" {{ $autoTitle ? 'checked' : '' }} class="arc-seo-toggle">
            </label>
            <label class="flex items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <span>Aktifkan <code class="font-mono-clean">loading="lazy"</code> untuk kecepatan halaman</span>
                <input type="checkbox" id="imgAutoLazy" name="seo_img_lazy" value="1" {{ $autoLazy ? 'checked' : '' }} class="arc-seo-toggle">
            </label>
        </div>

        <div class="space-y-1.5 pt-2">
            <label for="seo_img_alt_template" class="text-xs font-medium text-slate-700 dark:text-slate-300">Pola Teks Alt Otomatis</label>
            <input id="seo_img_alt_template" name="seo_img_alt_template" type="text" value="{{ old('seo_img_alt_template', $altTpl) }}" class="arc-input !text-xs font-mono-clean">
            <div class="flex items-center gap-1.5 pt-0.5">
                <span class="text-[11px] text-slate-400">Variabel:</span>
                <button type="button" data-alt-tok="%title%" class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-mono-clean text-slate-700 dark:text-slate-300">%title%</button>
                <button type="button" data-alt-tok="%filename%" class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-mono-clean text-slate-700 dark:text-slate-300">%filename%</button>
            </div>
        </div>

        <div class="p-3 rounded-xl bg-slate-900 text-slate-100 font-mono-clean text-[11px] space-y-1">
            <div class="text-[10px] text-slate-400 uppercase tracking-wider">Contoh Hasil Render Gambar</div>
            <div id="imgTransformPreview" class="text-teal-300 break-all"></div>
        </div>
    </div>

    <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <div class="flex items-center gap-1.5">
                    <h3 class="text-sm font-medium text-slate-900 dark:text-white">Link Manager (External &amp; Internal)</h3>
                    <span class="arc-badge arc-badge-accent !text-[10px] !py-0">PRO</span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Kontrol tautan keluar di Panduan agar Link Juice &amp; keamanan tab baru terjaga.</p>
            </div>
            <input type="checkbox" id="linksToggle" name="seo_mod_links" value="1" {{ $linksEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
        </div>

        <div class="space-y-3">
            <label class="flex items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <span>Tambahkan <code class="font-mono-clean">rel="nofollow"</code> pada link eksternal (non-whitelist)</span>
                <input type="checkbox" id="linksNofollow" name="seo_links_nofollow_external" value="1" {{ $nofollowExternal ? 'checked' : '' }} class="arc-seo-toggle">
            </label>
            <label class="flex items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <span>Buka link eksternal di tab baru (<code class="font-mono-clean">target="_blank"</code>)</span>
                <input type="checkbox" id="linksNewTab" name="seo_links_open_new_tab" value="1" {{ $openNewTab ? 'checked' : '' }} class="arc-seo-toggle">
            </label>
        </div>

        <div class="space-y-1.5 pt-2">
            <label for="seo_links_nofollow_whitelist" class="text-xs font-medium text-slate-700 dark:text-slate-300">Whitelist Domain Dofollow (1 domain per baris)</label>
            <textarea id="seo_links_nofollow_whitelist" name="seo_links_nofollow_whitelist" rows="3" class="arc-input !text-xs font-mono-clean">{{ old('seo_links_nofollow_whitelist', $whitelist) }}</textarea>
        </div>

        <div class="p-3 rounded-xl bg-slate-900 text-slate-100 font-mono-clean text-[11px] space-y-1">
            <div class="text-[10px] text-slate-400 uppercase tracking-wider">Contoh Hasil Render Link Eksternal</div>
            <div id="linkTransformPreview" class="text-teal-300 break-all"></div>
        </div>

        <div class="flex justify-end pt-1">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Image &amp; Link SEO</button>
        </div>
    </div>
</form>

@if(!empty($analysis['broken_links']))
<div class="arc-bento-card p-5 bg-white dark:bg-[#121620] mb-6 border-rose-200 dark:border-rose-900/60">
    <h3 class="text-sm font-medium text-rose-700 dark:text-rose-400 mb-3">Tautan Internal /panduan Rusak ({{ count($analysis['broken_links']) }})</h3>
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
                        <td class="py-2.5 pr-4 font-mono-clean text-rose-600 dark:text-rose-400">{{ $bl['broken_href'] }}</td>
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
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Panduan dengan Incoming Link = 0 ditandai Orphan agar Anda bisa menautkannya dari panduan lain demi memperkuat struktur SEO internal.</p>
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

<script>
(function() {
    var imgOn = document.getElementById('imgSeoToggle');
    var autoAlt = document.getElementById('imgAutoAlt');
    var autoTitle = document.getElementById('imgAutoTitle');
    var autoLazy = document.getElementById('imgAutoLazy');
    var tpl = document.getElementById('seo_img_alt_template');
    var imgPrev = document.getElementById('imgTransformPreview');

    var linksOn = document.getElementById('linksToggle');
    var nf = document.getElementById('linksNofollow');
    var nt = document.getElementById('linksNewTab');
    var linkPrev = document.getElementById('linkTransformPreview');

    function syncPreviews() {
        if (imgPrev) {
            var altVal = (tpl && tpl.value.trim() ? tpl.value.trim() : '%title% — %filename%')
                .replace(/%title%/g, 'Panduan Setup MultiBasa')
                .replace(/%filename%/g, 'setup wizard');
            var attrs = 'src="/media/setup-wizard.png"';
            if (imgOn && imgOn.checked) {
                if (autoAlt && autoAlt.checked) attrs += ' alt="' + altVal + '"';
                if (autoTitle && autoTitle.checked) attrs += ' title="' + altVal + '"';
                if (autoLazy && autoLazy.checked) attrs += ' loading="lazy"';
            }
            imgPrev.textContent = '<img ' + attrs + '>';
        }
        if (linkPrev) {
            var rels = [];
            var extra = '';
            if (linksOn && linksOn.checked) {
                if (nf && nf.checked) rels.push('nofollow');
                if (nt && nt.checked) {
                    extra += ' target="_blank"';
                    rels.push('noopener', 'noreferrer');
                }
            }
            if (rels.length) extra += ' rel="' + rels.join(' ') + '"';
            linkPrev.textContent = '<a href="https://situs-luar.example"' + extra + '>Kunjungi Situs</a>';
        }
    }

    document.querySelectorAll('[data-alt-tok]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!tpl) return;
            var t = btn.getAttribute('data-alt-tok');
            tpl.value = (tpl.value.trim() ? tpl.value.trim() + ' — ' : '') + t;
            syncPreviews();
        });
    });

    [imgOn, autoAlt, autoTitle, autoLazy, tpl, linksOn, nf, nt].forEach(function(el) {
        if (el) { el.addEventListener('change', syncPreviews); el.addEventListener('input', syncPreviews); }
    });
    syncPreviews();
})();
</script>
@endsection
