@extends('admin.seo._layout', [
    'seoPageTitle' => 'Header & Footer Scripts: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Header & Footer',
])

@section('seo_heading', 'Injeksi Kode Header & Footer')
@section('seo_subheading', 'Sisipkan Google Tag Manager, Meta Pixel, CSS kustom, atau widget live chat secara terisolasi khusus di halaman Storefront publik.')

@section('seo_content')
<form method="POST" action="{{ route('admin.seo.scripts.update') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    @csrf

    <div class="lg:col-span-2 arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label for="custom_head_code" class="text-xs font-medium text-slate-700 dark:text-slate-300">
                    Kode Kustom Header (<code class="font-mono-clean text-teal-700 dark:text-teal-400">&lt;head&gt;...&lt;/head&gt;</code>)
                </label>
                <span class="arc-badge {{ !empty($settings['custom_head_code']) ? 'arc-badge-ok' : '' }} !text-[10px]">
                    {{ !empty($settings['custom_head_code']) ? 'Aktif' : 'Kosong' }}
                </span>
            </div>
            <textarea id="custom_head_code" name="custom_head_code" rows="6" spellcheck="false"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed"
                      placeholder="<!-- Google Tag Manager / Meta Pixel / Custom CSS -->">{{ old('custom_head_code', $settings['custom_head_code'] ?? '') }}</textarea>
            <p class="text-[11px] text-slate-400">Dicetak tepat sebelum penutup <code class="font-mono-clean">&lt;/head&gt;</code>. Cocok untuk GTM script, Meta Pixel, atau verifikasi pihak ketiga.</p>
        </div>

        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label for="custom_body_open_code" class="text-xs font-medium text-slate-700 dark:text-slate-300">
                    Kode Awal Body (<code class="font-mono-clean text-teal-700 dark:text-teal-400">&lt;body&gt; [di sini]</code>)
                </label>
                <span class="arc-badge {{ !empty($settings['custom_body_open_code']) ? 'arc-badge-ok' : '' }} !text-[10px]">
                    {{ !empty($settings['custom_body_open_code']) ? 'Aktif' : 'Kosong' }}
                </span>
            </div>
            <textarea id="custom_body_open_code" name="custom_body_open_code" rows="4" spellcheck="false"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed"
                      placeholder="<!-- GTM noscript iframe -->">{{ old('custom_body_open_code', $settings['custom_body_open_code'] ?? '') }}</textarea>
            <p class="text-[11px] text-slate-400">Dicetak tepat setelah tag pembuka <code class="font-mono-clean">&lt;body&gt;</code> (khusus tag <code class="font-mono-clean">&lt;noscript&gt;</code> Google Tag Manager).</p>
        </div>

        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label for="custom_footer_code" class="text-xs font-medium text-slate-700 dark:text-slate-300">
                    Kode Kustom Footer (<code class="font-mono-clean text-teal-700 dark:text-teal-400">[di sini] &lt;/body&gt;</code>)
                </label>
                <span class="arc-badge {{ !empty($settings['custom_footer_code']) ? 'arc-badge-ok' : '' }} !text-[10px]">
                    {{ !empty($settings['custom_footer_code']) ? 'Aktif' : 'Kosong' }}
                </span>
            </div>
            <textarea id="custom_footer_code" name="custom_footer_code" rows="5" spellcheck="false"
                      class="w-full text-xs font-mono-clean px-3.5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-900 text-slate-100 leading-relaxed"
                      placeholder="<!-- Live Chat (Crisp/Tawk.to) / Custom Footer JS -->">{{ old('custom_footer_code', $settings['custom_footer_code'] ?? '') }}</textarea>
            <p class="text-[11px] text-slate-400">Dicetak sebelum penutup <code class="font-mono-clean">&lt;/body&gt;</code> agar tidak menghambat kecepatan render awal (LCP).</p>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Header &amp; Footer Scripts</button>
        </div>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
        <h3 class="text-xs font-medium text-slate-900 dark:text-white">Isolasi Keamanan &amp; Praktik Terbaik</h3>
        <ul class="text-[11px] text-slate-600 dark:text-slate-400 space-y-2 list-disc list-inside leading-relaxed">
            <li>Skrip di sini <strong>hanya berjalan di Storefront publik</strong> (<code class="font-mono-clean">layouts/app</code>).</li>
            <li>Panel Admin (<code class="font-mono-clean">/admin/*</code>) dan Customer Portal (<code class="font-mono-clean">/dashboard/*</code>) tetap terisolasi penuh demi keamanan sesi.</li>
            <li>Jika sudah mengisi <strong>GA4 Measurement ID</strong> di menu <a href="{{ route('admin.seo.webmaster') }}" class="text-teal-700 dark:text-teal-400 hover:underline">Webmaster &amp; IndexNow</a>, jangan menempel ulang tag <code class="font-mono-clean">gtag.js</code> di sini agar tidak terhitung ganda.</li>
        </ul>
    </div>
</form>
@endsection
