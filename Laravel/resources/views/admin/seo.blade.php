@extends('layouts.admin')

@section('title', 'Pengaturan SEO & Skrip Web: MultiBasa Admin')
@section('page_title', 'SEO & Skrip Web')

@section('admin_content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/80">
        <div>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900">
                Pengaturan SEO &amp; Skrip Web
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 font-normal mt-0.5">
                Konfigurasi meta tags mesin pencari, kartu media sosial (Open Graph), dan injeksi kode skrip kustom untuk storefront publik.
            </p>
        </div>
        <div>
            <a href="{{ route('home') }}" target="_blank" class="arc-btn-secondary !text-xs !py-1.5 !px-3 inline-flex items-center gap-1.5">
                <span>Pratinjau Storefront</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
            </a>
        </div>
    </div>

    {{-- Status Alert --}}
    @if(session('status'))
        <div class="p-4 rounded-2xl bg-teal-50 border border-teal-200 text-teal-900 text-xs flex items-center gap-2.5">
            <svg class="w-4 h-4 text-teal-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="font-medium">{{ session('status') }}</span>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs space-y-1">
            <div class="font-medium">Terdapat kesalahan pada isian form:</div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.seo.update') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        @csrf

        {{-- Left Form Column (2 Cols) --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Card 1: Meta Tag & Identitas SEO --}}
            <div class="arc-card p-6 bg-white border border-slate-200/90 shadow-2xs space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-teal-50 text-teal-800 border border-teal-200/80">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-medium text-slate-900">Meta Tag &amp; Mesin Pencari</h2>
                            <p class="text-[11px] text-slate-500 font-normal">Informasi identitas situs yang dibaca oleh Google, Bing, dan bot pencari lainnya.</p>
                        </div>
                    </div>
                </div>

                {{-- Meta Title --}}
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="meta_title" class="text-xs font-medium text-slate-800">Judul Meta Default (Meta Title)</label>
                        <span class="text-[11px] text-slate-400 font-mono" id="titleCount">0 / 60</span>
                    </div>
                    <input type="text"
                           id="meta_title"
                           name="meta_title"
                           value="{{ old('meta_title', $settings['meta_title'] ?? 'MultiBasa: Plugin Terjemahan AI WordPress BYOK') }}"
                           class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 bg-white text-slate-900"
                           placeholder="MultiBasa: Plugin Terjemahan AI WordPress BYOK"
                           maxlength="255">
                    <p class="text-[11px] text-slate-500 font-normal">Judul fallback situs ketika halaman tidak mendefinisikan judul spesifik.</p>
                </div>

                {{-- Meta Description --}}
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="meta_description" class="text-xs font-medium text-slate-800">Deskripsi Meta (Meta Description)</label>
                        <span class="text-[11px] text-slate-400 font-mono" id="descCount">0 / 160</span>
                    </div>
                    <textarea id="meta_description"
                              name="meta_description"
                              rows="3"
                              class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 bg-white text-slate-900 leading-relaxed"
                              placeholder="Ringkasan informatif tentang produk atau website Anda untuk hasil pencarian Google...">{{ old('meta_description', $settings['meta_description'] ?? 'MultiBasa adalah plugin WordPress revolusioner untuk menerjemahkan konten, WooCommerce HPOS, Elementor, dan Gettext menggunakan model AI mandiri (BYOK) tanpa biaya sewa per kata.') }}</textarea>
                    <p class="text-[11px] text-slate-500 font-normal">Panjang ideal antara 140–160 karakter agar tidak terpotong di hasil pencarian Google.</p>
                </div>

                {{-- Meta Keywords & Robots --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="meta_keywords" class="text-xs font-medium text-slate-800">Kata Kunci Meta (Keywords)</label>
                        <input type="text"
                               id="meta_keywords"
                               name="meta_keywords"
                               value="{{ old('meta_keywords', $settings['meta_keywords'] ?? 'wordpress plugin, translate wordpress, ai translation, byok, woocommerce multilingual, elementor translator') }}"
                               class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 bg-white text-slate-900"
                               placeholder="kata kunci, dipisahkan koma">
                    </div>
                    <div class="space-y-1.5">
                        <label for="robots_indexing" class="text-xs font-medium text-slate-800">Direktif Robot (Robots Tag)</label>
                        <select id="robots_indexing"
                                name="robots_indexing"
                                class="w-full text-xs px-3 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 bg-white text-slate-900">
                            @php $currRobots = old('robots_indexing', $settings['robots_indexing'] ?? 'index, follow'); @endphp
                            <option value="index, follow" {{ $currRobots === 'index, follow' ? 'selected' : '' }}>index, follow (Rekomendasi Publik)</option>
                            <option value="noindex, follow" {{ $currRobots === 'noindex, follow' ? 'selected' : '' }}>noindex, follow (Jangan indeks halaman ini)</option>
                            <option value="noindex, nofollow" {{ $currRobots === 'noindex, nofollow' ? 'selected' : '' }}>noindex, nofollow (Privat penuh / Staging)</option>
                            <option value="index, nofollow" {{ $currRobots === 'index, nofollow' ? 'selected' : '' }}>index, nofollow (Indeks tanpa telusuri link)</option>
                        </select>
                    </div>
                </div>

                {{-- Canonical Base URL & OG Image --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <div class="space-y-1.5">
                        <label for="canonical_base_url" class="text-xs font-medium text-slate-800">Basis Canonical URL</label>
                        <input type="url"
                               id="canonical_base_url"
                               name="canonical_base_url"
                               value="{{ old('canonical_base_url', $settings['canonical_base_url'] ?? config('app.url')) }}"
                               class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 bg-white text-slate-900 font-mono-clean"
                               placeholder="https://multibasa.com">
                        <p class="text-[11px] text-slate-500 font-normal">Domain rujukan resmi untuk mencegah isu duplicate content.</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="og_image_url" class="text-xs font-medium text-slate-800">Gambar Berbagi Sosial (OG Image URL)</label>
                        <input type="text"
                               id="og_image_url"
                               name="og_image_url"
                               value="{{ old('og_image_url', $settings['og_image_url'] ?? asset('images/multibasa-logo.png')) }}"
                               class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 bg-white text-slate-900 font-mono-clean"
                               placeholder="/images/og-share.png atau URL absolut">
                        <p class="text-[11px] text-slate-500 font-normal">Gambar thumbnail saat link dibagikan ke WhatsApp, X/Twitter, FB (rasio 1200x630px).</p>
                    </div>
                </div>
            </div>

            {{-- Card 2: Custom Code Injection (Head, Body Open, Footer) --}}
            <div class="arc-card p-6 bg-white border border-slate-200/90 shadow-2xs space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-teal-50 text-teal-800 border border-teal-200/80">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-medium text-slate-900">Injeksi Skrip &amp; Kode Kustom</h2>
                            <p class="text-[11px] text-slate-500 font-normal">Sisipkan kode pelacak, meta verifikasi, Google Tag Manager, atau widget pihak ketiga secara aman.</p>
                        </div>
                    </div>
                </div>

                {{-- Custom Head Code --}}
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="custom_head_code" class="text-xs font-medium text-slate-800">
                            Kode Kustom Header (<code class="font-mono text-[11px] text-teal-800 bg-teal-50 px-1 py-0.5 rounded">&lt;head&gt;...&lt;/head&gt;</code>)
                        </label>
                        <span class="text-[11px] text-slate-400">Google Analytics, GTM, Meta Verifikasi GSC, CSS</span>
                    </div>
                    <textarea id="custom_head_code"
                              name="custom_head_code"
                              rows="5"
                              spellcheck="false"
                              class="w-full text-xs font-mono px-3.5 py-3 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 bg-slate-900 text-slate-100 leading-relaxed selection:bg-teal-700"
                              placeholder="<!-- Contoh: Google Tag Manager / Google Analytics -->
<script async src=&quot;https://www.googletagmanager.com/gtag/js?id=G-XXXXX&quot;></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-XXXXX');
</script>">{{ old('custom_head_code', $settings['custom_head_code'] ?? '') }}</textarea>
                    <p class="text-[11px] text-slate-500 font-normal">Diinjeksikan tepat di dalam tag <code class="font-mono text-[10px] text-slate-700">&lt;head&gt;</code> sebelum penutup pada seluruh halaman publik.</p>
                </div>

                {{-- Custom Body Open Code --}}
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="custom_body_open_code" class="text-xs font-medium text-slate-800">
                            Kode Kustom Awal Body (<code class="font-mono text-[11px] text-teal-800 bg-teal-50 px-1 py-0.5 rounded">&lt;body&gt; [di sini]</code>)
                        </label>
                        <span class="text-[11px] text-slate-400">Google Tag Manager (noscript), Pixel noscript</span>
                    </div>
                    <textarea id="custom_body_open_code"
                              name="custom_body_open_code"
                              rows="4"
                              spellcheck="false"
                              class="w-full text-xs font-mono px-3.5 py-3 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 bg-slate-900 text-slate-100 leading-relaxed selection:bg-teal-700"
                              placeholder="<!-- Contoh: Google Tag Manager (noscript) -->
<noscript><iframe src=&quot;https://www.googletagmanager.com/ns.html?id=GTM-XXXXX&quot;
height=&quot;0&quot; width=&quot;0&quot; style=&quot;display:none;visibility:hidden&quot;></iframe></noscript>">{{ old('custom_body_open_code', $settings['custom_body_open_code'] ?? '') }}</textarea>
                    <p class="text-[11px] text-slate-500 font-normal">Diinjeksikan seketika setelah tag pembuka <code class="font-mono text-[10px] text-slate-700">&lt;body&gt;</code>.</p>
                </div>

                {{-- Custom Footer Code --}}
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="custom_footer_code" class="text-xs font-medium text-slate-800">
                            Kode Kustom Footer (<code class="font-mono text-[11px] text-teal-800 bg-teal-50 px-1 py-0.5 rounded">[di sini] &lt;/body&gt;</code>)
                        </label>
                        <span class="text-[11px] text-slate-400">Live Chat (Tawk.to/Crisp), Floating WhatsApp, Custom JS</span>
                    </div>
                    <textarea id="custom_footer_code"
                              name="custom_footer_code"
                              rows="4"
                              spellcheck="false"
                              class="w-full text-xs font-mono px-3.5 py-3 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600 bg-slate-900 text-slate-100 leading-relaxed selection:bg-teal-700"
                              placeholder="<!-- Contoh: Live Chat Widget atau Custom Tracking Script -->
<script>
  // Skrip tambahan di akhir halaman
</script>">{{ old('custom_footer_code', $settings['custom_footer_code'] ?? '') }}</textarea>
                    <p class="text-[11px] text-slate-500 font-normal">Diinjeksikan di bagian paling bawah halaman sebelum tag penutup <code class="font-mono text-[10px] text-slate-700">&lt;/body&gt;</code>.</p>
                </div>
            </div>

            {{-- Save Action --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="submit" class="arc-btn-primary !text-xs !py-2.5 !px-5 inline-flex items-center gap-2 shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Simpan Konfigurasi SEO &amp; Skrip</span>
                </button>
            </div>
        </div>

        {{-- Right Column (Preview & Guidelines) --}}
        <div class="space-y-6">
            {{-- SERP Google Live Preview Card --}}
            <div class="arc-card p-5 bg-white border border-slate-200/90 shadow-2xs space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-teal-600"></span>
                        <h3 class="text-xs font-medium text-slate-900">Pratinjau Hasil Google (SERP)</h3>
                    </div>
                    <span class="text-[10px] font-mono-clean text-slate-400">Live Preview</span>
                </div>

                {{-- Google SERP Snippet Box --}}
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5 font-sans">
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 rounded-full bg-teal-700 flex items-center justify-center text-[10px] text-white font-bold">M</div>
                        <div class="leading-none">
                            <div class="text-[11px] font-medium text-slate-800">MultiBasa</div>
                            <div class="text-[10px] text-slate-400 font-mono-clean truncate" id="previewUrl">https://multibasa.com</div>
                        </div>
                    </div>
                    <div class="text-sm font-medium text-blue-700 hover:underline leading-snug line-clamp-1 cursor-pointer pt-0.5" id="previewTitle">
                        {{ $settings['meta_title'] ?? 'MultiBasa: Plugin Terjemahan AI WordPress BYOK' }}
                    </div>
                    <div class="text-[11px] text-slate-600 leading-relaxed line-clamp-2" id="previewDesc">
                        {{ $settings['meta_description'] ?? 'MultiBasa adalah plugin WordPress revolusioner untuk menerjemahkan konten, WooCommerce HPOS, Elementor, dan Gettext...' }}
                    </div>
                </div>

                <div class="text-[11px] text-slate-500 font-normal leading-relaxed">
                    Tampilan di atas mensimulasikan kartu hasil pencarian organik pada browser desktop Google.
                </div>
            </div>

            {{-- Social Share / WhatsApp Card Preview --}}
            <div class="arc-card p-5 bg-white border border-slate-200/90 shadow-2xs space-y-3">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h3 class="text-xs font-medium text-slate-900">Pratinjau Media Sosial / WhatsApp</h3>
                    <span class="text-[10px] font-mono-clean text-slate-400">Open Graph</span>
                </div>

                <div class="rounded-xl border border-slate-200/80 overflow-hidden bg-slate-50">
                    <div class="h-28 bg-slate-800 flex items-center justify-center overflow-hidden relative">
                        <img id="previewOgImg"
                             src="{{ !empty($settings['og_image_url']) ? $settings['og_image_url'] : asset('images/multibasa-logo.svg') }}"
                             alt="OG Image Preview"
                             class="h-full w-full object-cover"
                             onerror="this.src='{{ asset('images/multibasa-logo.svg') }}'">
                    </div>
                    <div class="p-3 space-y-1">
                        <div class="text-[10px] text-slate-400 font-mono-clean uppercase tracking-wider">MULTIBASA.COM</div>
                        <div class="text-xs font-medium text-slate-900 line-clamp-1" id="previewSocialTitle">
                            {{ $settings['meta_title'] ?? 'MultiBasa: Plugin Terjemahan AI WordPress BYOK' }}
                        </div>
                        <div class="text-[11px] text-slate-500 line-clamp-2 font-normal" id="previewSocialDesc">
                            {{ $settings['meta_description'] ?? 'MultiBasa adalah plugin WordPress revolusioner untuk menerjemahkan konten...' }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Engineering Guidelines Card --}}
            <div class="arc-card p-5 bg-white border border-slate-200/90 shadow-2xs space-y-2.5">
                <h3 class="text-xs font-medium text-slate-900 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-teal-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Panduan Keamanan &amp; Performa</span>
                </h3>
                <ul class="text-[11px] text-slate-600 space-y-2 font-normal leading-relaxed list-disc list-inside">
                    <li>Semua skrip kustom hanya diinjeksikan pada <strong>Storefront publik</strong>. Portal pelanggan dan panel admin tetap terisolasi dan steril.</li>
                    <li>Pengaturan disimpan terpusat di tabel <code class="font-mono text-[10px] text-slate-700 bg-slate-100 px-1 py-0.5 rounded">site_settings</code> dan di-cache secara permanen. Menyimpan form akan me-refresh cache seketika tanpa latency request.</li>
                    <li>Pastikan tag HTML/JS yang disisipkan ditutup dengan benar (<code class="font-mono text-[10px]">&lt;/script&gt;</code>) untuk mencegah malformasi struktur dokumen DOM.</li>
                </ul>
            </div>
        </div>
    </form>
</div>

{{-- Interactive Real-time SERP & Social Preview Script --}}
<script>
(function() {
    const titleInput = document.getElementById('meta_title');
    const descInput = document.getElementById('meta_description');
    const ogImgInput = document.getElementById('og_image_url');
    const canonicalInput = document.getElementById('canonical_base_url');

    const titleCount = document.getElementById('titleCount');
    const descCount = document.getElementById('descCount');

    const previewTitle = document.getElementById('previewTitle');
    const previewDesc = document.getElementById('previewDesc');
    const previewUrl = document.getElementById('previewUrl');
    const previewSocialTitle = document.getElementById('previewSocialTitle');
    const previewSocialDesc = document.getElementById('previewSocialDesc');
    const previewOgImg = document.getElementById('previewOgImg');

    function updatePreview() {
        if (titleInput) {
            const val = titleInput.value.trim() || 'MultiBasa: Plugin Terjemahan AI WordPress BYOK';
            if (previewTitle) previewTitle.textContent = val;
            if (previewSocialTitle) previewSocialTitle.textContent = val;
            if (titleCount) {
                const len = titleInput.value.length;
                titleCount.textContent = len + ' / 60';
                titleCount.className = len > 60 ? 'text-[11px] text-amber-600 font-mono font-medium' : 'text-[11px] text-slate-400 font-mono';
            }
        }

        if (descInput) {
            const val = descInput.value.trim() || 'MultiBasa adalah plugin WordPress revolusioner untuk menerjemahkan konten, WooCommerce HPOS, Elementor, dan Gettext...';
            if (previewDesc) previewDesc.textContent = val;
            if (previewSocialDesc) previewSocialDesc.textContent = val;
            if (descCount) {
                const len = descInput.value.length;
                descCount.textContent = len + ' / 160';
                descCount.className = (len > 160 || len < 120 && len > 0) ? 'text-[11px] text-amber-600 font-mono font-medium' : 'text-[11px] text-slate-400 font-mono';
            }
        }

        if (canonicalInput && previewUrl) {
            previewUrl.textContent = canonicalInput.value.trim() || 'https://multibasa.com';
        }

        if (ogImgInput && previewOgImg) {
            const url = ogImgInput.value.trim();
            if (url) {
                previewOgImg.src = url;
            }
        }
    }

    if (titleInput) titleInput.addEventListener('input', updatePreview);
    if (descInput) descInput.addEventListener('input', updatePreview);
    if (canonicalInput) canonicalInput.addEventListener('input', updatePreview);
    if (ogImgInput) ogImgInput.addEventListener('input', updatePreview);

    updatePreview();
})();
</script>
@endsection
