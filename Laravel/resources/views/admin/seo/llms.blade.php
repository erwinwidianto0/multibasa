@extends('admin.seo._layout', [
    'seoPageTitle' => 'llms.txt & llms-full.txt (AI SEO): MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / llms.txt (AI SEO)',
])

@section('seo_heading', 'llms.txt &amp; llms-full.txt (AI Discovery SEO)')
@section('seo_subheading', 'Standar llmstxt.org agar ChatGPT, Claude, Gemini, dan Perplexity membaca indeks produk serta dokumentasi Anda secara akurat.')

@section('seo_content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <form method="POST" action="{{ route('admin.seo.llms.update') }}" class="lg:col-span-2 arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
        @csrf

        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
            <label class="flex items-center gap-2 text-xs cursor-pointer">
                <input type="checkbox" name="seo_mod_llms" value="1" {{ $llmsEnabled ? 'checked' : '' }} class="rounded text-teal-700">
                <span class="font-medium text-slate-900 dark:text-white">Aktifkan /llms.txt dan /llms-full.txt</span>
            </label>
            <div class="flex items-center gap-3 text-xs font-mono-clean">
                <a href="{{ route('seo.llms-txt') }}" target="_blank" rel="noopener" class="text-teal-700 dark:text-teal-400 hover:underline">/llms.txt &rarr;</a>
                <a href="{{ route('seo.llms-full-txt') }}" target="_blank" rel="noopener" class="text-teal-700 dark:text-teal-400 hover:underline">/llms-full.txt &rarr;</a>
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="seo_llms_mode" class="text-xs font-medium text-slate-700 dark:text-slate-300">Mode Generasi Konten</label>
            <select id="seo_llms_mode" name="seo_llms_mode" class="arc-input">
                <option value="auto" {{ $llmsMode === 'auto' ? 'selected' : '' }}>Auto-Generate dari Storefront &amp; Artikel Panduan Terbit (Direkomendasikan)</option>
                <option value="custom" {{ $llmsMode === 'custom' ? 'selected' : '' }}>Editor Markdown Manual Penuh (/llms.txt)</option>
            </select>
        </div>

        <div class="space-y-1.5">
            <label for="seo_llms_custom_notes" class="text-xs font-medium text-slate-700 dark:text-slate-300">Catatan Tambahan untuk Mode Auto-Generate (Markdown)</label>
            <textarea id="seo_llms_custom_notes" name="seo_llms_custom_notes" rows="4"
                      placeholder="- Lisensi Agency bersifat Unlimited Domain &amp; Lifetime.&#10;- BYOK mendukung Gemini 4, DeepL, OpenAI, dan LibreTranslate."
                      class="arc-input font-mono-clean !text-xs">{{ old('seo_llms_custom_notes', $settings['seo_llms_custom_notes'] ?? '') }}</textarea>
        </div>

        <div class="space-y-1.5">
            <label for="seo_llms_manual_content" class="text-xs font-medium text-slate-700 dark:text-slate-300">Konten Manual /llms.txt (dipakai bila mode = Manual)</label>
            <textarea id="seo_llms_manual_content" name="seo_llms_manual_content" rows="7"
                      placeholder="# MultiBasa&#10;&#10;> Ringkasan singkat situs Anda untuk LLM..."
                      class="arc-input font-mono-clean !text-xs">{{ old('seo_llms_manual_content', $settings['seo_llms_manual_content'] ?? '') }}</textarea>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Konfigurasi llms.txt</button>
        </div>
    </form>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-xs font-medium text-slate-900 dark:text-white">Pratinjau Live /llms.txt</h3>
            <span class="arc-badge arc-badge-ok !text-[10px]">Markdown</span>
        </div>
        <pre class="p-3 rounded-xl bg-slate-900 text-slate-100 font-mono-clean text-[11px] overflow-x-auto max-h-[460px] leading-relaxed whitespace-pre-wrap">{{ $livePreview }}</pre>
    </div>
</div>
@endsection
