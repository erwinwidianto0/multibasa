@extends('admin.seo._layout', [
    'seoPageTitle' => 'Header & Footer Scripts: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Header & Footer',
])

@section('seo_heading', 'Injeksi Kode Header & Footer')
@section('seo_subheading', 'Sisipkan GTM, pixel analitik, CSS kustom, atau widget live chat secara terisolasi khusus untuk Storefront publik.')

@section('seo_content')
<form method="POST" action="{{ route('admin.seo.scripts.update') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    @csrf

    <div class="lg:col-span-2 arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
        <div class="space-y-1.5">
            <label for="custom_head_code" class="text-xs font-medium text-slate-700 dark:text-slate-300">
                Kode Kustom Header (<code class="font-mono-clean text-teal-700 dark:text-teal-400">&lt;head&gt;...&lt;/head&gt;</code>)
            </label>
            <textarea id="custom_head_code" name="custom_head_code" rows="6" spellcheck="false"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed"
                      placeholder="<!-- Google Tag Manager / Custom CSS -->">{{ old('custom_head_code', $settings['custom_head_code'] ?? '') }}</textarea>
        </div>

        <div class="space-y-1.5">
            <label for="custom_body_open_code" class="text-xs font-medium text-slate-700 dark:text-slate-300">
                Kode Awal Body (<code class="font-mono-clean text-teal-700 dark:text-teal-400">&lt;body&gt; [di sini]</code>)
            </label>
            <textarea id="custom_body_open_code" name="custom_body_open_code" rows="4" spellcheck="false"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed"
                      placeholder="<!-- GTM noscript -->">{{ old('custom_body_open_code', $settings['custom_body_open_code'] ?? '') }}</textarea>
        </div>

        <div class="space-y-1.5">
            <label for="custom_footer_code" class="text-xs font-medium text-slate-700 dark:text-slate-300">
                Kode Kustom Footer (<code class="font-mono-clean text-teal-700 dark:text-teal-400">[di sini] &lt;/body&gt;</code>)
            </label>
            <textarea id="custom_footer_code" name="custom_footer_code" rows="5" spellcheck="false"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed"
                      placeholder="<!-- Live Chat / Custom Footer JS -->">{{ old('custom_footer_code', $settings['custom_footer_code'] ?? '') }}</textarea>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Header &amp; Footer Scripts</button>
        </div>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2.5">
        <h3 class="text-xs font-medium text-slate-900 dark:text-white">Isolasi Keamanan</h3>
        <ul class="text-[11px] text-slate-600 dark:text-slate-400 space-y-2 list-disc list-inside leading-relaxed">
            <li>Skrip di atas <strong>hanya dirender di Storefront publik</strong> (<code class="font-mono-clean">layouts/app</code>).</li>
            <li>Panel Admin (<code class="font-mono-clean">/admin/*</code>) dan Customer Portal (<code class="font-mono-clean">/dashboard/*</code>) tetap terisolasi penuh.</li>
            <li>Pastikan seluruh tag <code class="font-mono-clean">&lt;script&gt;</code> ditutup sempurna agar DOM tidak terpotong.</li>
        </ul>
    </div>
</form>
@endsection
