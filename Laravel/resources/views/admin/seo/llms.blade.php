@extends('admin.seo._layout', [
    'seoPageTitle' => 'llms.txt & llms-full.txt (AI SEO): MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / llms.txt (AI SEO)',
])

@section('seo_heading', 'llms.txt & llms-full.txt (AI Discovery SEO)')
@section('seo_subheading', 'Standar llmstxt.org ala Rank Math agar ChatGPT, Claude, Gemini, dan Perplexity membaca produk, harga paket, serta dokumentasi Anda secara akurat.')

@section('seo_content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <form method="POST" action="{{ route('admin.seo.llms.update') }}" class="lg:col-span-2 arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
        @csrf

        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
            <label class="flex items-center gap-3 text-xs cursor-pointer">
                <input type="checkbox" name="seo_mod_llms" value="1" {{ $llmsEnabled ? 'checked' : '' }} class="arc-seo-toggle">
                <span>
                    <span class="font-medium text-slate-900 dark:text-white block">Aktifkan /llms.txt dan /llms-full.txt</span>
                    <span class="text-[11px] text-slate-400">Artikel berstatus draf dan <code class="font-mono-clean">noindex</code> dikecualikan otomatis.</span>
                </span>
            </label>
            <div class="flex items-center gap-3 text-xs font-mono-clean">
                <a href="{{ route('seo.llms-txt') }}" target="_blank" rel="noopener" class="text-teal-700 dark:text-teal-400 hover:underline">/llms.txt &rarr;</a>
                <a href="{{ route('seo.llms-full-txt') }}" target="_blank" rel="noopener" class="text-teal-700 dark:text-teal-400 hover:underline">/llms-full.txt &rarr;</a>
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="seo_llms_mode" class="text-xs font-medium text-slate-700 dark:text-slate-300">Mode Generasi Konten</label>
            <select id="seo_llms_mode" name="seo_llms_mode" class="arc-input">
                <option value="auto" {{ $llmsMode === 'auto' ? 'selected' : '' }}>Auto-Generate dari Storefront, Paket Harga &amp; Panduan Terbit (Direkomendasikan)</option>
                <option value="custom" {{ $llmsMode === 'custom' ? 'selected' : '' }}>Editor Markdown Manual Penuh (/llms.txt)</option>
            </select>
        </div>

        <div id="llmsAutoWrap" class="{{ $llmsMode === 'auto' ? '' : 'hidden' }} space-y-1.5">
            <label for="seo_llms_custom_notes" class="text-xs font-medium text-slate-700 dark:text-slate-300">Catatan Tambahan Mode Otomatis (Opsional · Markdown)</label>
            <textarea id="seo_llms_custom_notes" name="seo_llms_custom_notes" rows="4"
                      placeholder="- Lisensi Agency bersifat Unlimited Domain &amp; Lifetime tanpa biaya perpanjangan.&#10;- BYOK mendukung Gemini 4, DeepL, OpenAI, Groq, dan LibreTranslate."
                      class="arc-input font-mono-clean !text-xs">{{ old('seo_llms_custom_notes', $settings['seo_llms_custom_notes'] ?? '') }}</textarea>
            <p class="text-[11px] text-slate-400">Akan ditambahkan di bagian bawah <code class="font-mono-clean">/llms.txt</code> setelah daftar Halaman, Paket &amp; Lisensi, dan Artikel Panduan.</p>
        </div>

        <div id="llmsManualWrap" class="{{ $llmsMode === 'custom' ? '' : 'hidden' }} space-y-2">
            <div class="flex items-center justify-between gap-2">
                <label for="seo_llms_manual_content" class="text-xs font-medium text-slate-700 dark:text-slate-300">Konten Manual /llms.txt (Markdown)</label>
                <button type="button" id="copyAutoToManualBtn" class="text-[11px] text-teal-700 dark:text-teal-400 hover:underline">Salin Output Auto ke Editor</button>
            </div>
            <textarea id="seo_llms_manual_content" name="seo_llms_manual_content" rows="10"
                      placeholder="# MultiBasa&#10;&#10;> Ringkasan singkat situs Anda untuk AI..."
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed">{{ old('seo_llms_manual_content', $settings['seo_llms_manual_content'] ?? '') }}</textarea>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Konfigurasi llms.txt</button>
        </div>
    </form>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3 lg:sticky lg:top-20">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-xs font-medium text-slate-900 dark:text-white">Pratinjau Live /llms.txt</h3>
            <span class="arc-badge arc-badge-ok !text-[10px]">Markdown</span>
        </div>
        <pre id="llmsPreviewPre" class="p-3 rounded-xl bg-slate-900 text-slate-100 font-mono-clean text-[11px] overflow-x-auto max-h-[480px] leading-relaxed whitespace-pre-wrap">{{ $livePreview }}</pre>
    </div>
</div>

<script>
(function() {
    var modeSel = document.getElementById('seo_llms_mode');
    var autoWrap = document.getElementById('llmsAutoWrap');
    var manualWrap = document.getElementById('llmsManualWrap');
    var copyBtn = document.getElementById('copyAutoToManualBtn');
    var manualBox = document.getElementById('seo_llms_manual_content');
    var previewPre = document.getElementById('llmsPreviewPre');

    function syncMode() {
        var isCustom = modeSel && modeSel.value === 'custom';
        if (autoWrap) autoWrap.classList.toggle('hidden', isCustom);
        if (manualWrap) manualWrap.classList.toggle('hidden', !isCustom);
    }
    if (modeSel) modeSel.addEventListener('change', syncMode);
    if (copyBtn && manualBox && previewPre) {
        copyBtn.addEventListener('click', function() {
            manualBox.value = previewPre.textContent || '';
        });
    }
})();
</script>
@endsection
