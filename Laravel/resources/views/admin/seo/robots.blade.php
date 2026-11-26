@extends('admin.seo._layout', [
    'seoPageTitle' => 'Robots.txt Dinamis: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Robots.txt',
])

@section('seo_heading', 'Editor Robots.txt Dinamis')
@section('seo_subheading', 'Aturan /robots.txt disajikan langsung dari Laravel tanpa mengedit berkas fisik, dilengkapi 3 preset cepat, peringatan Disallow: /, & tautan Sitemap Index otomatis.')

@section('seo_content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <form method="POST" action="{{ route('admin.seo.robots.update') }}" class="lg:col-span-2 arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
        @csrf
        @php
            $autoSitemap = !array_key_exists('seo_robots_auto_sitemap', $settings) || $settings['seo_robots_auto_sitemap'] === '1';
        @endphp

        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div class="flex flex-wrap gap-2">
                @foreach($presets as $key => $preset)
                    <button type="button"
                            data-robots-preset="{{ base64_encode($preset['content']) }}"
                            class="arc-btn-secondary !py-1.5 !px-3 !text-xs">
                        {{ $preset['label'] }}
                    </button>
                @endforeach
            </div>
            <a href="{{ route('seo.robots-txt') }}" target="_blank" rel="noopener" class="text-xs font-mono-clean text-teal-700 dark:text-teal-400 hover:underline">/robots.txt &rarr;</a>
        </div>

        <div id="robotsDisallowWarn" class="hidden p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/35 border border-amber-200 dark:border-amber-800/70 text-amber-900 dark:text-amber-200 text-xs">
            <strong>Peringatan Kritis:</strong> Terdapat aturan <code class="font-mono-clean font-medium">Disallow: /</code> di bawah <code class="font-mono-clean">User-agent: *</code> yang akan memblokir seluruh mesin pencari dari website Anda! Gunakan ini hanya untuk lingkungan staging.
        </div>

        <div class="space-y-1.5">
            <label for="seo_robots_txt" class="text-xs font-medium text-slate-700 dark:text-slate-300">Konten Aturan Robots.txt</label>
            <textarea id="seo_robots_txt" name="seo_robots_txt" rows="11" spellcheck="false"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed">{{ old('seo_robots_txt', $robotsContent) }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <span>
                    <span class="font-medium text-slate-900 dark:text-white block">Aktifkan /robots.txt Dinamis</span>
                    <span class="text-[11px] text-slate-400">Layani berkas robots.txt secara otomatis.</span>
                </span>
                <input type="checkbox" name="seo_mod_robots" value="1" {{ $robotsEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
            </label>
            <label class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <span>
                    <span class="font-medium text-slate-900 dark:text-white block">Sertakan Sitemap &amp; llms.txt Otomatis</span>
                    <span class="text-[11px] text-slate-400">Otomatis menambah baris <code class="font-mono-clean">Sitemap: /sitemap_index.xml</code>.</span>
                </span>
                <input type="checkbox" id="seo_robots_auto_sitemap" name="seo_robots_auto_sitemap" value="1" {{ $autoSitemap ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
            </label>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Robots.txt</button>
        </div>
    </form>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3 lg:sticky lg:top-20">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-xs font-medium text-slate-900 dark:text-white">Output Live /robots.txt</h3>
            <span class="arc-badge arc-badge-ok !text-[10px]">Real-Time</span>
        </div>
        <pre id="robotsLivePreview" data-canonical-base="{{ rtrim($canonicalBase, '/') }}" class="p-3 rounded-xl bg-slate-900 text-slate-100 font-mono-clean text-[11px] overflow-x-auto leading-relaxed">{{ $renderedPreview }}</pre>
    </div>
</div>

<script>
(function() {
    var box = document.getElementById('seo_robots_txt');
    var warn = document.getElementById('robotsDisallowWarn');
    var autoChk = document.getElementById('seo_robots_auto_sitemap');
    var preview = document.getElementById('robotsLivePreview');

    function sync() {
        if (!box) return;
        var val = box.value.trim();
        var hasRootBlock = /User-agent:\s*\*[\s\S]*?Disallow:\s*\/\s*($|\n)/i.test(val);
        if (warn) warn.classList.toggle('hidden', !hasRootBlock);
        if (preview) {
            var base = preview.getAttribute('data-canonical-base') || '';
            var out = val;
            if (autoChk && autoChk.checked && base) {
                var extra = [];
                if (out.toLowerCase().indexOf('sitemap:') === -1) {
                    extra.push('Sitemap: ' + base + '/sitemap_index.xml');
                }
                if (out.toLowerCase().indexOf('llms.txt') === -1) {
                    extra.push('# AI Discovery: ' + base + '/llms.txt');
                }
                if (extra.length) out += '\n\n' + extra.join('\n');
            }
            preview.textContent = out;
        }
    }
    document.querySelectorAll('[data-robots-preset]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!box) return;
            box.value = atob(btn.getAttribute('data-robots-preset'));
            sync();
        });
    });
    if (box) box.addEventListener('input', sync);
    if (autoChk) autoChk.addEventListener('change', sync);
    sync();
})();
</script>
@endsection
