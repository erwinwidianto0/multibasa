@extends('admin.seo._layout', [
    'seoPageTitle' => 'Robots.txt Dinamis: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Robots.txt',
])

@section('seo_heading', 'Editor Robots.txt Dinamis')
@section('seo_subheading', 'Aturan /robots.txt disajikan langsung dari Laravel (tanpa mengedit file fisik) lengkap dengan preset blokir bot AI & tautan Sitemap otomatis.')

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

        <div id="robotsDisallowWarn" class="hidden p-3 rounded-xl bg-amber-50 dark:bg-amber-950/35 border border-amber-200 dark:border-amber-800/70 text-amber-900 dark:text-amber-200 text-xs">
            Peringatan: Terdapat aturan <code class="font-mono-clean font-medium">Disallow: /</code> di bawah <code class="font-mono-clean">User-agent: *</code> yang memblokir mesin pencari mengindeks seluruh website!
        </div>

        <div class="space-y-1.5">
            <label for="seo_robots_txt" class="text-xs font-medium text-slate-700 dark:text-slate-300">Konten Aturan Robots.txt</label>
            <textarea id="seo_robots_txt" name="seo_robots_txt" rows="10" spellcheck="false"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed">{{ old('seo_robots_txt', $robotsContent) }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <input type="checkbox" name="seo_mod_robots" value="1" {{ $robotsEnabled ? 'checked' : '' }} class="rounded text-teal-700">
                <span class="font-medium text-slate-900 dark:text-white">Aktifkan endpoint /robots.txt</span>
            </label>
            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 text-xs cursor-pointer">
                <input type="checkbox" name="seo_robots_auto_sitemap" value="1" {{ $autoSitemap ? 'checked' : '' }} class="rounded text-teal-700">
                <span class="text-slate-700 dark:text-slate-300">Sertakan Sitemap &amp; llms.txt otomatis</span>
            </label>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Robots.txt</button>
        </div>
    </form>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-xs font-medium text-slate-900 dark:text-white">Output Live /robots.txt</h3>
            <span class="arc-badge !text-[10px]">Preview</span>
        </div>
        <pre class="p-3 rounded-xl bg-slate-900 text-slate-100 font-mono-clean text-[11px] overflow-x-auto leading-relaxed">{{ $renderedPreview }}</pre>
    </div>
</div>

<script>
(function() {
    var box = document.getElementById('seo_robots_txt');
    var warn = document.getElementById('robotsDisallowWarn');
    function checkWarn() {
        if (!box || !warn) return;
        var hasRootBlock = /User-agent:\s*\*[\s\S]*?Disallow:\s*\/\s*($|\n)/i.test(box.value);
        warn.classList.toggle('hidden', !hasRootBlock);
    }
    document.querySelectorAll('[data-robots-preset]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!box) return;
            box.value = atob(btn.getAttribute('data-robots-preset'));
            checkWarn();
        });
    });
    if (box) { box.addEventListener('input', checkWarn); checkWarn(); }
})();
</script>
@endsection
