@extends('layouts.app')

@section('title', 'Tentang MultiBasa dan independensi website WordPress')

@section('content')
{{-- Editorial Header --}}
<section class="relative pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 dark:border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-4">
            <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-medium tracking-tight text-slate-900 leading-[1.18]">
                Tentang MultiBasa dan independensi website WordPress
            </h1>
            <p class="text-base text-slate-600 leading-relaxed font-normal">
                MultiBasa dibangun untuk membebaskan pemilik situs WordPress dari skema sewa bulanan berbasis jumlah kata. Kami menghadirkan arsitektur penerjemahan mandiri: seluruh data tersimpan di database server Anda, terhubung langsung ke API resmi penyedia AI, dan berjalan tanpa beban JavaScript di browser pengunjung.
            </p>
        </div>

        {{-- Tabular Facts Strip --}}
        <div class="mt-10 grid grid-cols-2 md:grid-cols-4 gap-4 pt-8 border-t border-slate-200/80">
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 tracking-tight">100% lokal</div>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    Tersimpan di tabel MySQL hosting Anda sendiri (<code class="font-mono text-[11px] text-slate-700 bg-slate-100 px-1 py-0.5 rounded">wp_mlbs_translations</code>).
                </p>
            </div>
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 tracking-tight">0 rupiah</div>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    Bebas biaya sewa per kata, Anda membayar biaya token langsung ke penyedia AI.
                </p>
            </div>
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 tracking-tight">0 ms runtime</div>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    Diproses di sisi server melalui filter WordPress Core tanpa skrip pelambat di browser.
                </p>
            </div>
            <div class="space-y-1">
                <div class="text-xl sm:text-2xl font-mono font-medium text-slate-900 tracking-tight">GPLv2 &amp; PHP 8.4+</div>
                <p class="text-xs text-slate-600 font-normal leading-relaxed">
                    Sesuai standar WordPress.org, berlisensi terbuka, dan teruji di lingkungan modern.
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Contrast Section: Traditional SaaS vs MultiBasa (Arc UI Comparison Table) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16 lg:py-20">
    <div class="max-w-2xl mb-10 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
            Perbandingan pendekatan arsitektur
        </h2>
        <p class="text-sm text-slate-600 font-normal leading-relaxed">
            Memilih cara menerjemahkan website bukan hanya soal fitur, melainkan tentang kepemilikan data dan kendali biaya jangka panjang.
        </p>
    </div>

    {{-- Comparison Table Card (@uiarc/comparison-table) --}}
    <div class="arc-compare-table-card arc-reveal" style="--arc-reveal-delay: 100ms;">
        <div class="flex items-center justify-between text-xs text-slate-500 font-mono-clean px-4 py-2 border-b border-slate-100 md:hidden bg-slate-50/60">
            <span>Tabel komparasi</span>
            <span>Geser horizontal &rarr;</span>
        </div>

        <div class="arc-compare-table-scroller">
            <table class="arc-compare-table">
                <thead>
                    <tr>
                        <th class="col-feature" scope="col">
                            <div class="space-y-1">
                                <span class="text-[11px] font-mono-clean text-slate-400 uppercase tracking-wider block">Parameter</span>
                                <span class="text-sm font-medium text-slate-900 dark:text-white block">Aspek Evaluasi</span>
                            </div>
                        </th>
                        <th class="col-saas" scope="col">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="arc-compare-model-pill saas font-mono-clean shrink-0 whitespace-nowrap">SISTEM SEWA SAAS</span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400 font-mono-clean shrink-0 whitespace-nowrap">Biaya Berulang</span>
                                </div>
                                <span class="text-sm sm:text-base font-medium text-slate-900 dark:text-white block">Plugin Terjemahan SaaS Konvensional</span>
                            </div>
                        </th>
                        <th class="col-multibasa" scope="col">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="arc-compare-pill-hero font-mono-clean shrink-0 whitespace-nowrap">HAK MILIK PENUH (BYOK)</span>
                                    <span class="text-xs text-teal-800 dark:text-teal-300 font-mono-clean font-medium shrink-0 whitespace-nowrap">Aset Mandiri</span>
                                </div>
                                <span class="text-sm sm:text-base font-medium text-teal-950 dark:text-teal-100 block">MultiBasa: Kepemilikan Penuh</span>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {{-- Row 1: Model Biaya --}}
                    <tr>
                        <td class="col-feature">
                            <div class="font-medium text-slate-900 text-sm">Model Biaya &amp; Langganan</div>
                            <div class="text-xs text-slate-500 mt-0.5">Skema tarif &amp; kalkulasi kata</div>
                        </td>
                        <td class="col-saas">
                            <div class="flex items-start gap-3">
                                <span class="arc-compare-icon saas" aria-hidden="true">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </span>
                                <div class="arc-compare-item-body">
                                    <div class="arc-compare-item-title">Biaya Berlangganan Tanpa Henti</div>
                                    <div class="arc-compare-item-desc">Biaya terus berjalan setiap bulan dan berpotensi meningkat seiring bertambahnya jumlah konten, halaman, maupun bahasa yang digunakan.</div>
                                </div>
                            </div>
                        </td>
                        <td class="col-multibasa">
                            <div class="flex items-start gap-3">
                                <span class="arc-compare-mark check" aria-hidden="true">
                                    <svg class="w-5 h-5 text-teal-700 shrink-0" viewBox="0 0 22 22" fill="none">
                                        <circle cx="11" cy="11" r="10" fill="currentColor"/>
                                        <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <div class="arc-compare-item-body">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <div class="arc-compare-item-title !mb-0">Bayar Sekali, Gunakan Selamanya</div>
                                        <span class="arc-compare-chip">Hemat hingga 98%</span>
                                    </div>
                                    <div class="arc-compare-item-desc">Tidak ada biaya berlangganan per bulan atau biaya per kata dari MultiBasa. Anda hanya membayar penggunaan token AI langsung ke penyedia seperti Google atau OpenAI sesuai pemakaian.</div>
                                </div>
                            </div>
                        </td>
                    </tr>

                    {{-- Row 2: Kepemilikan Data --}}
                    <tr>
                        <td class="col-feature">
                            <div class="font-medium text-slate-900 text-sm">Penyimpanan &amp; Privasi Data</div>
                            <div class="text-xs text-slate-500 mt-0.5">Lokasi &amp; kedaulatan database</div>
                        </td>
                        <td class="col-saas">
                            <div class="flex items-start gap-3">
                                <span class="arc-compare-icon saas" aria-hidden="true">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </span>
                                <div class="arc-compare-item-body">
                                    <div class="arc-compare-item-title">Data Terjemahan di Server Pihak Ketiga</div>
                                    <div class="arc-compare-item-desc">Seluruh data terjemahan bergantung pada server penyedia layanan. Jika layanan bermasalah atau langganan berakhir, akses ke terjemahan dapat ikut terhenti.</div>
                                </div>
                            </div>
                        </td>
                        <td class="col-multibasa">
                            <div class="flex items-start gap-3">
                                <span class="arc-compare-mark check" aria-hidden="true">
                                    <svg class="w-5 h-5 text-teal-700 shrink-0" viewBox="0 0 22 22" fill="none">
                                        <circle cx="11" cy="11" r="10" fill="currentColor"/>
                                        <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <div class="arc-compare-item-body">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <div class="arc-compare-item-title !mb-0">100% Data Milik Anda</div>
                                        <span class="arc-compare-chip">Kedaulatan Database</span>
                                    </div>
                                    <div class="arc-compare-item-desc">Seluruh hasil terjemahan tersimpan langsung di database website sendiri. Anda memiliki kendali penuh atas data tanpa bergantung pada server pihak ketiga.</div>
                                </div>
                            </div>
                        </td>
                    </tr>

                    {{-- Row 3: Performa SEO --}}
                    <tr>
                        <td class="col-feature">
                            <div class="font-medium text-slate-900 text-sm">Performa &amp; Skor SEO</div>
                            <div class="text-xs text-slate-500 mt-0.5">Beban browser &amp; Core Web Vitals</div>
                        </td>
                        <td class="col-saas">
                            <div class="flex items-start gap-3">
                                <span class="arc-compare-icon saas" aria-hidden="true">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </span>
                                <div class="arc-compare-item-body">
                                    <div class="arc-compare-item-title">Memperlambat Performa Website</div>
                                    <div class="arc-compare-item-desc">Ketergantungan pada script eksternal dapat menambah beban browser, memengaruhi kecepatan website, dan berpotensi menurunkan performa SEO.</div>
                                </div>
                            </div>
                        </td>
                        <td class="col-multibasa">
                            <div class="flex items-start gap-3">
                                <span class="arc-compare-mark check" aria-hidden="true">
                                    <svg class="w-5 h-5 text-teal-700 shrink-0" viewBox="0 0 22 22" fill="none">
                                        <circle cx="11" cy="11" r="10" fill="currentColor"/>
                                        <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <div class="arc-compare-item-body">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <div class="arc-compare-item-title !mb-0">Performa Cepat dan SEO-Friendly</div>
                                        <span class="arc-compare-chip">0ms Script Browser</span>
                                    </div>
                                    <div class="arc-compare-item-desc">Proses penerjemahan dilakukan di sisi server menggunakan PHP native. Tanpa script JavaScript eksternal yang harus dimuat oleh browser pengunjung.</div>
                                </div>
                            </div>
                        </td>
                    </tr>

                    {{-- Row 4: Kelangsungan Lisensi --}}
                    <tr>
                        <td class="col-feature">
                            <div class="font-medium text-slate-900 text-sm">Kelangsungan Hasil Terjemahan</div>
                            <div class="text-xs text-slate-500 mt-0.5">Status konten jika lisensi berakhir</div>
                        </td>
                        <td class="col-saas">
                            <div class="flex items-start gap-3">
                                <span class="arc-compare-icon saas" aria-hidden="true">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </span>
                                <div class="arc-compare-item-body">
                                    <div class="arc-compare-item-title">Terjemahan Hilang Saat Berhenti Berlangganan</div>
                                    <div class="arc-compare-item-desc">Ketika langganan berakhir, fitur multibahasa dapat dinonaktifkan. Anda berisiko kehilangan akses terhadap hasil terjemahan yang sudah dibuat.</div>
                                </div>
                            </div>
                        </td>
                        <td class="col-multibasa">
                            <div class="flex items-start gap-3">
                                <span class="arc-compare-mark check" aria-hidden="true">
                                    <svg class="w-5 h-5 text-teal-700 shrink-0" viewBox="0 0 22 22" fill="none">
                                        <circle cx="11" cy="11" r="10" fill="currentColor"/>
                                        <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <div class="arc-compare-item-body">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <div class="arc-compare-item-title !mb-0">Terjemahan Tetap Menjadi Milik Anda</div>
                                        <span class="arc-compare-chip">Aktif Seumur Hidup</span>
                                    </div>
                                    <div class="arc-compare-item-desc">Hasil terjemahan yang sudah tersimpan tetap tersedia meskipun lisensi plugin tidak diperpanjang. Konten multibahasa Anda tidak bergantung pada status langganan.</div>
                                </div>
                            </div>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td class="col-feature">
                            <div class="arc-compare-legend">
                                <span>
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 22 22" fill="none">
                                        <circle cx="11" cy="11" r="10" fill="var(--accent)"/>
                                        <path d="M6.6 11.3l3 3 5.9-6.4" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    Aset mandiri
                                </span>
                                <span>
                                    <span class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-slate-100 border border-slate-300 text-slate-500">
                                        <svg class="w-2 h-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                    Ketergantungan SaaS
                                </span>
                            </div>
                        </td>
                        <td class="col-saas">
                            <span class="text-xs text-slate-500 font-normal">Konten bergantung pada kelanjutan bayar sewa bulanan</span>
                        </td>
                        <td class="col-multibasa">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <div class="text-xs text-teal-950 font-medium">100% Native PHP &amp; Aset Tetap</div>
                                    <div class="text-[11px] text-teal-800/80 font-normal">Sekali bayar &middot; Bebas biaya sewa kata selamanya</div>
                                </div>
                                <a href="{{ route('pricing') }}" class="arc-btn-primary !text-xs !py-2 !px-4 !w-auto inline-flex items-center gap-1.5 shadow-sm">
                                    <span>Pilih Paket Lisensi</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>

{{-- Engineering Ledger Timeline --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16 lg:pb-20">
    <div class="max-w-2xl mb-10 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
            Lini masa pengembangan sistem
        </h2>
        <p class="text-sm text-slate-600 font-normal leading-relaxed">
            Tahapan penting perjalanan rekayasa perangkat lunak MultiBasa dari konsep hingga rilis stabil.
        </p>
    </div>

    <div class="arc-card p-6 sm:p-8 lg:p-10 bg-white border-slate-200/90 shadow-2xs">
        <div class="arc-stepper horizontal responsive-stepper" data-interactive="true" aria-label="Lini masa pengembangan MultiBasa">
            <ol class="arc-stepper-list">
                {{-- Step 1 --}}
                <li class="arc-stepper-item" data-status="complete">
                    <span class="arc-stepper-connector" aria-hidden="true">
                        <span class="arc-stepper-fill"></span>
                    </span>
                    <div class="arc-stepper-head" data-reachable="true">
                        <span class="arc-stepper-marker" aria-hidden="true">
                            <span class="arc-stepper-disc">
                                <span class="arc-stepper-glyph">
                                    <svg class="arc-stepper-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5.5 12.5l4.25 4.25L18.5 8" />
                                    </svg>
                                </span>
                            </span>
                        </span>
                        <div class="arc-stepper-text">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="arc-stepper-badge">Tahap 1</span>
                                <span class="arc-stepper-sublabel">AST &amp; Parser</span>
                            </div>
                            <span class="arc-stepper-label">Penyusunan tokenizer isolasi tag HTML</span>
                            <span class="arc-stepper-description">
                                Membangun modul <code class="font-mono text-[11px] text-slate-800 bg-slate-100 px-1 py-0.5 rounded">HtmlTokenizer</code> untuk melindungi struktur tag HTML, script, blok kode, dan shortcode agar tidak ikut diubah oleh model AI saat proses terjemahan berlangsung.
                            </span>
                        </div>
                    </div>
                </li>

                {{-- Step 2 --}}
                <li class="arc-stepper-item" data-status="complete">
                    <span class="arc-stepper-connector" aria-hidden="true">
                        <span class="arc-stepper-fill"></span>
                    </span>
                    <div class="arc-stepper-head" data-reachable="true">
                        <span class="arc-stepper-marker" aria-hidden="true">
                            <span class="arc-stepper-disc">
                                <span class="arc-stepper-glyph">
                                    <svg class="arc-stepper-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5.5 12.5l4.25 4.25L18.5 8" />
                                    </svg>
                                </span>
                            </span>
                        </span>
                        <div class="arc-stepper-text">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="arc-stepper-badge">Tahap 2</span>
                                <span class="arc-stepper-sublabel">BYOK Integration</span>
                            </div>
                            <span class="arc-stepper-label">Integrasi adapter AI resmi &amp; enkripsi AES-256-GCM</span>
                            <span class="arc-stepper-description">
                                Menghubungkan sistem langsung ke Google AI Studio Interactions API (Gemini), DeepL API v2, dan OpenAI dengan enkripsi kunci di database dan manajemen kuota mandiri tanpa server relai.
                            </span>
                        </div>
                    </div>
                </li>

                {{-- Step 3 --}}
                <li class="arc-stepper-item" data-status="complete">
                    <span class="arc-stepper-connector" aria-hidden="true">
                        <span class="arc-stepper-fill"></span>
                    </span>
                    <div class="arc-stepper-head" data-reachable="true">
                        <span class="arc-stepper-marker" aria-hidden="true">
                            <span class="arc-stepper-disc">
                                <span class="arc-stepper-glyph">
                                    <svg class="arc-stepper-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5.5 12.5l4.25 4.25L18.5 8" />
                                    </svg>
                                </span>
                            </span>
                        </span>
                        <div class="arc-stepper-text">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="arc-stepper-badge">Tahap 3</span>
                                <span class="arc-stepper-sublabel">Ecosystem Support</span>
                            </div>
                            <span class="arc-stepper-label">Optimasi WooCommerce HPOS &amp; Elementor v3/v4 Atomic</span>
                            <span class="arc-stepper-description">
                                Mendukung arsitektur High-Performance Order Storage (HPOS) WooCommerce, routing endpoint transaksi tanpa 404, dan rendering data Elementor tanpa merusak tata letak maupun file CSS terkompilasi.
                            </span>
                        </div>
                    </div>
                </li>

                {{-- Step 4 --}}
                <li class="arc-stepper-item" data-status="current">
                    <div class="arc-stepper-head" aria-current="step">
                        <span class="arc-stepper-marker" aria-hidden="true">
                            <span class="arc-stepper-ring"></span>
                            <span class="arc-stepper-disc">
                                <span class="arc-stepper-glyph">
                                    <span class="font-mono text-xs font-semibold">4</span>
                                </span>
                            </span>
                        </span>
                        <div class="arc-stepper-text">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="arc-stepper-badge !bg-teal-600 !text-white !border-teal-700">Tahap 4 &middot; Aktif</span>
                                <span class="arc-stepper-sublabel">Release v1.0.0</span>
                            </div>
                            <span class="arc-stepper-label">Peluncuran edisi Free &amp; edisi Pro agensi</span>
                            <span class="arc-stepper-description">
                                Merilis edisi Free dengan fitur lengkap penerjemahan konten, taksonomi, dan gettext Core, serta menyediakan edisi Pro bagi pengembang yang membutuhkan multi-bahasa tanpa batas dan pembaruan otomatis.
                            </span>
                        </div>
                    </div>
                </li>
            </ol>
        </div>
    </div>
</section>



{{-- Call to Action (@uiarc/cta-section) --}}
<section class="arc-cta pb-20" data-variant="centered" aria-labelledby="about-cta-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="arc-cta-centered-wrap !py-0">
            <div class="arc-cta-centered">
                <h2 id="about-cta-title" class="arc-cta-title">
                    Siap membangun website multibahasa yang mandiri?
                </h2>
                <p class="arc-cta-description">
                    Pelajari cara instalasi dan konfigurasi API key resmi Anda dalam panduan cepat 3 menit, atau jelajahi paket lisensi untuk kebutuhan agensi.
                </p>
                <div class="arc-cta-actions">
                    <a href="{{ route('docs') }}" class="arc-cta-link" data-variant="primary">
                        <span>Buka panduan instalasi</span>
                        <svg class="arc-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                    <a href="{{ route('pricing') }}" class="arc-cta-link" data-variant="secondary">
                        <span>Lihat paket lisensi</span>
                    </a>
                </div>
                <p class="arc-cta-note">
                    <span class="arc-cta-faces" aria-hidden="true">
                        <img src="{{ asset('images/avatars/avatar-1.svg') }}" alt="" width="26" height="26">
                        <img src="{{ asset('images/avatars/avatar-2.svg') }}" alt="" width="26" height="26">
                        <img src="{{ asset('images/avatars/avatar-3.svg') }}" alt="" width="26" height="26">
                        <img src="{{ asset('images/avatars/avatar-4.svg') }}" alt="" width="26" height="26">
                    </span>
                    <span>100% data tersimpan di server Anda &middot; Lisensi perangkat lunak GPLv2</span>
                </p>
            </div>
        </div>
    </div>
</section>
@endsection
