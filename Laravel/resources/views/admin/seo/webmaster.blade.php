@extends('admin.seo._layout', [
    'seoPageTitle' => 'Webmaster & Instant Indexing (IndexNow): MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Webmaster & IndexNow',
])

@section('seo_heading', 'Webmaster Tools & Instant Indexing (IndexNow)')
@section('seo_subheading', 'Verifikasi kepemilikan situs di Google Search Console, Bing, Yandex, Pinterest, hubungkan GA4, serta kirim ping instan IndexNow ke mesin pencari.')

@section('seo_content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 space-y-6">
        <form method="POST" action="{{ route('admin.seo.webmaster.update') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
            @csrf
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">Verifikasi Kepemilikan Webmaster &amp; GA4</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">
                    Tempel token verifikasi <strong>atau seluruh tag HTML <code class="font-mono-clean">&lt;meta ...&gt;</code></strong> — seperti Rank Math, sistem akan otomatis mengekstrak kode verifikasinya.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="seo_verify_google" class="text-xs font-medium text-slate-700 dark:text-slate-300">Google Search Console</label>
                        <a href="https://search.google.com/search-console" target="_blank" rel="noopener" class="text-[10px] text-teal-700 dark:text-teal-400 hover:underline">Buka GSC &rarr;</a>
                    </div>
                    <input type="text" id="seo_verify_google" name="seo_verify_google"
                           value="{{ old('seo_verify_google', $settings['seo_verify_google'] ?? '') }}"
                           placeholder="Tempel token atau <meta name='google-site-verification'...>"
                           class="arc-input font-mono-clean !text-xs">
                </div>
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="seo_verify_bing" class="text-xs font-medium text-slate-700 dark:text-slate-300">Bing Webmaster Tools</label>
                        <a href="https://www.bing.com/webmasters" target="_blank" rel="noopener" class="text-[10px] text-teal-700 dark:text-teal-400 hover:underline">Buka Bing &rarr;</a>
                    </div>
                    <input type="text" id="seo_verify_bing" name="seo_verify_bing"
                           value="{{ old('seo_verify_bing', $settings['seo_verify_bing'] ?? '') }}"
                           placeholder="msvalidate.01 token"
                           class="arc-input font-mono-clean !text-xs">
                </div>
                <div class="space-y-1.5">
                    <label for="seo_verify_yandex" class="text-xs font-medium text-slate-700 dark:text-slate-300">Yandex Webmaster</label>
                    <input type="text" id="seo_verify_yandex" name="seo_verify_yandex"
                           value="{{ old('seo_verify_yandex', $settings['seo_verify_yandex'] ?? '') }}"
                           placeholder="yandex-verification token"
                           class="arc-input font-mono-clean !text-xs">
                </div>
                <div class="space-y-1.5">
                    <label for="seo_verify_pinterest" class="text-xs font-medium text-slate-700 dark:text-slate-300">Pinterest Claim</label>
                    <input type="text" id="seo_verify_pinterest" name="seo_verify_pinterest"
                           value="{{ old('seo_verify_pinterest', $settings['seo_verify_pinterest'] ?? '') }}"
                           placeholder="p:domain_verify token"
                           class="arc-input font-mono-clean !text-xs">
                </div>
            </div>

            <div class="space-y-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                <label for="seo_ga4_measurement_id" class="text-xs font-medium text-slate-700 dark:text-slate-300">Google Analytics 4 Measurement ID (opsional)</label>
                <input type="text" id="seo_ga4_measurement_id" name="seo_ga4_measurement_id"
                       value="{{ old('seo_ga4_measurement_id', $settings['seo_ga4_measurement_id'] ?? '') }}"
                       placeholder="G-XXXXXXXXXX"
                       class="arc-input font-mono-clean sm:max-w-xs">
                <p class="text-[11px] text-slate-400">Otomatis menyuntikkan skrip resmi <code class="font-mono-clean">gtag.js</code> hanya di halaman Storefront publik.</p>
            </div>

            <div class="p-4 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="text-xs">
                        <div class="flex items-center gap-1.5">
                            <span class="font-medium text-slate-900 dark:text-white">Instant Indexing (IndexNow API)</span>
                            <span class="arc-badge arc-badge-accent !text-[10px] !py-0">PRO</span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Otomatis menyajikan berkas <code class="font-mono-clean">/{key}.txt</code> dan memberi tahu Bing, Yandex, &amp; Seznam setiap kali artikel Panduan terbit/diperbarui.</p>
                    </div>
                    <input type="checkbox" name="seo_mod_indexnow" value="1" {{ $indexNowEnabled ? 'checked' : '' }} class="arc-seo-toggle mt-0.5">
                </div>

                <div class="space-y-1.5">
                    <label for="seo_indexnow_key" class="text-xs font-medium text-slate-700 dark:text-slate-300">Kunci API IndexNow (16–128 karakter)</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="text" id="seo_indexnow_key" name="seo_indexnow_key"
                               value="{{ old('seo_indexnow_key', $settings['seo_indexnow_key'] ?? '') }}"
                               placeholder="Klik 'Buat Kunci Baru' di bawah atau isi manual..."
                               class="arc-input font-mono-clean !text-xs flex-1 min-w-[200px]">
                        @if(!empty($settings['seo_indexnow_key']) && $indexNowEnabled)
                            <a href="{{ route('seo.indexnow-key', ['key' => $settings['seo_indexnow_key']]) }}" target="_blank" rel="noopener" class="arc-btn-secondary !py-2 !px-3 !text-xs shrink-0">
                                Cek /{{ substr((string) $settings['seo_indexnow_key'], 0, 8) }}...txt
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="submit" form="generateIndexNowForm" class="arc-btn-secondary !py-2 !px-3.5 !text-xs">Buat / Acak Kunci IndexNow Baru</button>
                <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Verifikasi &amp; IndexNow</button>
            </div>
        </form>
        <form id="generateIndexNowForm" method="POST" action="{{ route('admin.seo.webmaster.key') }}" class="hidden">@csrf</form>

        {{-- Manual / Bulk IndexNow Ping --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div>
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">Kirim Ping IndexNow Manual / Massal</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Kirim URL spesifik atau seluruh halaman Storefront &amp; Panduan terbit sekaligus ke API IndexNow.</p>
            </div>
            <form method="POST" action="{{ route('admin.seo.webmaster.ping') }}" class="space-y-3">
                @csrf
                <div>
                    <label for="indexnow_urls" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Daftar URL (1 per baris)</label>
                    <textarea id="indexnow_urls" name="urls" rows="3" placeholder="{{ $canonicalBase }}/panduan/quickstart-instalasi" class="arc-input font-mono-clean !text-xs"></textarea>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" name="mode" value="custom" class="arc-btn-primary !py-2 !px-4 !text-xs">Kirim URL di Atas</button>
                    <button type="submit" name="mode" value="all_published" class="arc-btn-secondary !py-2 !px-4 !text-xs">Ping Semua Storefront &amp; Panduan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3 lg:sticky lg:top-20">
        <h3 class="text-xs font-medium text-slate-900 dark:text-white pb-2 border-b border-slate-100 dark:border-slate-800">Riwayat Ping IndexNow</h3>
        @if(empty($indexNowLogs))
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Belum ada riwayat pengiriman IndexNow. Aktifkan kunci di sebelah kiri untuk mulai melakukan ping otomatis.</p>
        @else
            <div class="space-y-2.5">
                @foreach(array_slice($indexNowLogs, 0, 8) as $entry)
                    <div class="p-2.5 rounded-lg border border-slate-200/80 dark:border-slate-800 text-[11px] space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="arc-badge {{ !empty($entry['ok']) ? 'arc-badge-ok' : 'arc-badge-err' }} !text-[10px]">
                                {{ !empty($entry['ok']) ? 'OK '.($entry['status'] ?? '') : 'Gagal' }}
                            </span>
                            <span class="text-slate-400 font-mono-clean">{{ $entry['count'] ?? 0 }} URL</span>
                        </div>
                        <div class="text-slate-700 dark:text-slate-300">{{ $entry['message'] ?? '-' }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
