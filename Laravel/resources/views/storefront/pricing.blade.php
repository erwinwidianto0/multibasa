@extends('layouts.app')

@section('title', 'Paket Lisensi dan Harga Transparan: MultiBasa')

@section('content')
{{-- Hero Header --}}
<section class="relative pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 dark:border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 text-center space-y-4">
        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-normal bg-white border border-slate-200/80 shadow-2xs">
            <span class="w-1.5 h-1.5 rounded-full bg-teal-600"></span>
            <span class="text-slate-600">Tanpa biaya per kata · Tanpa biaya bulanan berulang</span>
        </div>
        <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-medium tracking-tight text-slate-900 leading-[1.15]">
            Harga transparan untuk lisensi tahunan dan Lifetime
        </h1>
        <p class="text-base text-slate-600 leading-relaxed max-w-2xl mx-auto font-normal">
            Pilih lisensi tahunan untuk kebutuhan proyek berkala, atau amankan lisensi Agency Unlimited dan Lifetime (sekali bayar seumur hidup tanpa perpanjangan).
        </p>
    </div>
</section>

{{-- Plan Cards Grid --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
    <div class="arc-pricing-cards-grid">
        {{-- Card 0: Free Edition --}}
        <div class="arc-card arc-pricing-card p-6 sm:p-7">
            <div class="arc-pricing-card-head">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-medium text-slate-900">Free Edition</h2>
                    <span class="arc-badge arc-badge-neutral">Gratis</span>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 mt-1.5 font-normal">Coba fitur atau website bilingual 1 bahasa target.</p>
            </div>

            <div class="arc-pricing-card-price mt-5 pb-5 border-b border-slate-200/80 dark:border-slate-800">
                <div class="text-3xl sm:text-4xl font-medium tracking-tight text-slate-900 tabular-nums">
                    Rp 0
                </div>
                <div class="text-xs text-slate-500 mt-1.5 font-normal">
                    gratis selamanya · 1 domain aktif (tanpa kartu kredit)
                </div>
            </div>

            <ul class="arc-pricing-card-features mt-5 space-y-2.5 text-xs sm:text-sm text-slate-700 font-normal">
                <li class="flex items-start gap-2">
                    <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                    <span>Maksimal 1 bahasa target aktif</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                    <span>1 domain aktif (gratis selamanya)</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                    <span>Integrasi WooCommerce HPOS &amp; Elementor</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                    <span>SEO Yoast / RankMath &amp; slug URL UTF-8</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                    <span>Editor string tema &amp; plugin (.po/.mo/.l10n.php)</span>
                </li>
                <li class="flex items-start gap-2 text-slate-400 dark:text-slate-500">
                    <span class="shrink-0">&minus;</span>
                    <span>Pembaruan manual via unduh .zip</span>
                </li>
                <li class="flex items-start gap-2 text-slate-400 dark:text-slate-500">
                    <span class="shrink-0">&minus;</span>
                    <span>Agency White-Label (khusus paket Agency)</span>
                </li>
            </ul>

            <div class="arc-pricing-card-cta mt-6 pt-2">
                <a href="#komparasi-lengkap"
                   data-scroll-compare
                   data-plan-col="free"
                   class="arc-btn-secondary w-full !text-xs sm:!text-sm text-center inline-flex items-center justify-center gap-1.5">
                    <span>Selengkapnya</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><polyline points="19 12 12 19 5 12"></polyline></svg>
                </a>
            </div>
        </div>

        @foreach($plans as $plan)
            <div class="{{ $plan->isLifetime() ? 'arc-card-premium' : 'arc-card' }} arc-pricing-card p-6 sm:p-7">
                <div class="arc-pricing-card-head">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-medium text-slate-900">{{ $plan->name }}</h2>
                        @if($plan->is_featured)
                            <span class="arc-badge arc-badge-accent">Paling populer</span>
                        @elseif($plan->isLifetime())
                            <span class="arc-badge arc-badge-ok">Unlimited · Lifetime</span>
                        @endif
                    </div>
                    @php
                        $cardTagline = ($plan->slug === 'agency' && mb_strlen((string) $plan->tagline) > 65)
                            ? 'Untuk agensi, developer & pengelolaan multi-klien.'
                            : $plan->tagline;
                    @endphp
                    <p class="text-xs sm:text-sm text-slate-600 mt-1.5 font-normal">{{ $cardTagline }}</p>
                </div>

                <div class="arc-pricing-card-price mt-5 pb-5 border-b border-slate-200/80 dark:border-slate-800">
                    <div class="text-3xl sm:text-4xl font-medium tracking-tight text-slate-900 tabular-nums">
                        {{ $plan->formattedPriceIdr() }}
                    </div>
                    <div class="text-xs text-slate-500 mt-1.5 font-normal">
                        @if($plan->isLifetime())
                            sekali bayar (Lifetime) · Domain tanpa batas (tanpa perpanjangan)
                        @else
                            per tahun · {{ $plan->isUnlimited() ? 'Domain tanpa batas' : $plan->max_activations.' domain aktif' }} (bebas pindah domain)
                        @endif
                    </div>
                </div>

                <ul class="arc-pricing-card-features mt-5 space-y-2.5 text-xs sm:text-sm text-slate-700 font-normal">
                    <li class="flex items-start gap-2">
                        <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                        <span>Bahasa target tanpa batas (termasuk RTL Arab)</span>
                    </li>
                    @if($plan->isLifetime())
                        <li class="flex items-start gap-2 font-medium text-teal-800 dark:text-teal-300">
                            <span class="shrink-0">&#10003;</span>
                            <span>Domain tanpa batas &amp; lisensi seumur hidup</span>
                        </li>
                    @else
                        <li class="flex items-start gap-2">
                            <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                            <span>{{ $plan->max_activations }} domain aktif per tahun (bebas pindah domain)</span>
                        </li>
                    @endif
                    <li class="flex items-start gap-2">
                        <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                        <span>Integrasi WooCommerce HPOS &amp; Elementor</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                        <span>SEO Yoast / RankMath &amp; slug URL UTF-8</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                        <span>Editor string tema &amp; plugin (.po/.mo/.l10n.php)</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-teal-700 dark:text-teal-400 shrink-0">&#10003;</span>
                        <span>Pembaruan otomatis 1-klik di WP Admin</span>
                    </li>
                    @if($plan->isLifetime())
                        <li class="flex items-start gap-2 font-medium text-teal-800 dark:text-teal-300">
                            <span class="shrink-0">&#10003;</span>
                            <span>Agency White-Label (ganti merek di situs klien)</span>
                        </li>
                    @else
                        <li class="flex items-start gap-2 text-slate-400 dark:text-slate-500">
                            <span class="shrink-0">&minus;</span>
                            <span>Agency White-Label (khusus paket Agency)</span>
                        </li>
                    @endif
                </ul>

                <div class="arc-pricing-card-cta mt-6 pt-2">
                    <a href="#komparasi-lengkap"
                       data-scroll-compare
                       data-plan-col="{{ $plan->slug }}"
                       class="{{ $plan->is_featured || $plan->isLifetime() ? 'arc-btn-primary' : 'arc-btn-secondary' }} w-full !text-xs sm:!text-sm text-center inline-flex items-center justify-center gap-1.5">
                        <span>Selengkapnya</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><polyline points="19 12 12 19 5 12"></polyline></svg>
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- Interactive Real-Time Savings Calculator --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="arc-card p-6 sm:p-8 bg-white border-slate-200/90 shadow-2xs space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <h2 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900">
                    Simulasi penghematan riil vs layanan SaaS terjemahan
                </h2>
                <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">
                    Pilih estimasi volume kata website Anda untuk melihat proyeksi penghematan tahunan secara langsung:
                </p>
            </div>

            {{-- Preset Buttons --}}
            <div class="flex items-center gap-1.5" role="tablist" aria-label="Pilih volume kata">
                <button type="button" data-calc-words="50000" class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors bg-teal-800 text-white shadow-2xs">50.000 kata</button>
                <button type="button" data-calc-words="200000" class="px-3 py-1.5 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100">200.000 kata</button>
                <button type="button" data-calc-words="1000000" class="px-3 py-1.5 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100">1.000.000 kata</button>
            </div>
        </div>

        {{-- Interactive Comparison Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
            {{-- Box 1: SaaS Cost --}}
            <div class="bg-rose-50/50 border border-rose-200/60 rounded-xl p-5 space-y-2">
                <div class="text-xs font-medium text-rose-800">Estimasi SaaS per kata (Weglot / WPML)</div>
                <div class="text-2xl sm:text-3xl font-medium text-rose-950 tabular-nums" id="calc-saas-price">
                    Rp 2.400.000
                </div>
                <div class="text-xs text-rose-700/80 font-normal">Biaya berulang setiap tahun</div>
            </div>

            {{-- Box 2: MultiBasa BYOK Cost --}}
            <div class="bg-teal-50/50 border border-teal-200/60 rounded-xl p-5 space-y-2">
                <div class="text-xs font-medium text-teal-800">Biaya token MultiBasa (Gemini / DeepL)</div>
                <div class="text-2xl sm:text-3xl font-medium text-teal-950 tabular-nums" id="calc-byok-price">
                    Rp 0
                </div>
                <div class="text-xs text-teal-700/80 font-normal" id="calc-byok-note">Tercakup kuota gratis Google Gemini</div>
            </div>

            {{-- Box 3: Total Savings --}}
            <div class="bg-slate-900 text-white rounded-xl p-5 space-y-2 shadow-xs">
                <div class="text-xs font-medium text-teal-300">Total penghematan tahunan Anda</div>
                <div class="text-2xl sm:text-3xl font-medium text-white tabular-nums" id="calc-savings-price">
                    Hemat ~100%
                </div>
                <div class="text-xs text-slate-300 font-normal" id="calc-savings-detail">Penghematan Rp 2.400.000 per tahun</div>
            </div>
        </div>
    </div>
</section>

{{-- Comparison: Full Arc UI Plan Comparison Table (@uiarc/comparison-table) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20" id="komparasi-lengkap">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-8">
        <div class="max-w-2xl">
            <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
                Perbandingan jujur: MultiBasa Free vs Pro
            </h2>
            <p class="text-sm text-slate-600 mt-2 font-normal leading-relaxed">
                Matriks komparasi seluruh 19+ kapabilitas secara mendalam: Personal, Business, dan Agency Lifetime. Seluruh modul penerjemahan aktif 100% di semua paket.
            </p>
        </div>

        {{-- Differences-Only Switch Control --}}
        <div class="flex items-center gap-4">
            <label class="arc-plan-toggle" title="Hanya tampilkan fitur yang berbeda antar paket">
                <span>Hanya perbedaan</span>
                <input type="checkbox" role="switch" id="planDiffToggle" aria-label="Tampilkan hanya fitur yang berbeda antar paket" />
                <span class="arc-plan-switch" aria-hidden="true">
                    <span class="arc-plan-thumb"></span>
                </span>
            </label>
        </div>
    </div>

    {{-- Mobile Swipe Hint Banner --}}
    <div class="flex items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400 font-mono-clean px-4 py-2.5 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/50 mb-3 md:hidden">
        <div class="flex items-center gap-1.5 min-w-0">
            <svg class="w-4 h-4 text-teal-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 15L12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9"/></svg>
            <span>Matriks 19 Fitur Lengkap</span>
        </div>
        <span class="text-teal-700 dark:text-teal-400 font-medium whitespace-nowrap shrink-0">Geser horizontal &rarr;</span>
    </div>

    {{-- Comparison Table Card (@uiarc/comparison-table) --}}
    <div class="arc-plan-table-card">
        <div class="arc-plan-table-scroller">
            <div class="arc-plan-table" role="table" aria-label="Tabel komparasi lengkap seluruh fitur paket lisensi MultiBasa">
                {{-- Sticky Header Row: Plan Summary Cards as Column Headers --}}
                <div class="arc-plan-head" role="rowgroup">
                    <div class="arc-plan-head-row" role="row">
                        <div class="arc-plan-head-feature" role="columnheader">
                            <span class="text-xs font-mono-clean text-slate-400 uppercase tracking-wider">Fitur & Kapabilitas</span>
                        </div>

                        {{-- Column 0: Free --}}
                        <div class="arc-plan-head-cell" role="columnheader" data-col="free">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <h3 class="text-lg font-medium text-slate-900">Free</h3>
                                    <span class="arc-badge arc-badge-neutral whitespace-nowrap">Gratis</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 font-normal">Coba fitur atau website bilingual 1 bahasa target.</p>
                                <div class="mt-4">
                                    <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">Rp 0</div>
                                    <div class="text-xs text-slate-500 mt-1 font-normal">gratis selamanya · Tanpa kartu kredit</div>
                                </div>
                            </div>
                            <div class="mt-5">
                                <a href="{{ route('download.free') }}" class="arc-btn-secondary !text-xs w-full text-center whitespace-nowrap">
                                    Download Gratis
                                </a>
                            </div>
                        </div>

                        {{-- Column 1: Personal --}}
                        <div class="arc-plan-head-cell" role="columnheader" data-col="personal">
                            <div>
                                <h3 class="text-lg font-medium text-slate-900">Personal</h3>
                                <p class="text-xs text-slate-500 mt-1 font-normal">1 situs portofolio atau blog bisnis.</p>
                                <div class="mt-4">
                                    <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">Rp 199.000</div>
                                    <div class="text-xs text-slate-500 mt-1 font-normal">per tahun · 1 domain aktif</div>
                                </div>
                            </div>
                            <div class="mt-5">
                                <a href="{{ route('checkout.show', ['plan' => 'personal']) }}" class="arc-btn-secondary !text-xs w-full text-center whitespace-nowrap">
                                    Pilih Personal
                                </a>
                            </div>
                        </div>

                        {{-- Column 2: Business --}}
                        <div class="arc-plan-head-cell" role="columnheader" data-col="business">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <h3 class="text-lg font-medium text-slate-900">Business</h3>
                                    <span class="arc-badge arc-badge-accent whitespace-nowrap">Paling populer</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 font-normal">Toko WooCommerce & jaringan usaha.</p>
                                <div class="mt-4">
                                    <div class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900 tabular-nums">Rp 499.000</div>
                                    <div class="text-xs text-slate-500 mt-1 font-normal">per tahun · 5 domain aktif</div>
                                </div>
                            </div>
                            <div class="mt-5">
                                <a href="{{ route('checkout.show', ['plan' => 'business']) }}" class="arc-btn-primary !text-xs w-full text-center whitespace-nowrap">
                                    Pilih Business
                                </a>
                            </div>
                        </div>

                        {{-- Column 3: Agency (Highlighted with [data-own]) --}}
                        <div class="arc-plan-head-cell" role="columnheader" data-col="agency" data-own="true">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <h3 class="text-lg font-medium text-teal-950">Agency</h3>
                                    <span class="arc-badge arc-badge-ok !text-[10px] !px-1.5 !py-0.5 whitespace-nowrap">Unlimited · Lifetime</span>
                                </div>
                                <p class="text-xs text-teal-800/80 mt-1 font-normal">Agensi, developer & multi-klien.</p>
                                <div class="mt-4">
                                    <div class="text-2xl sm:text-3xl font-medium tracking-tight text-teal-950 tabular-nums">Rp 999.000</div>
                                    <div class="text-xs text-teal-700 mt-1 font-normal">sekali bayar · Domain tanpa batas</div>
                                </div>
                            </div>
                            <div class="mt-5">
                                <a href="{{ route('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-primary !text-xs w-full text-center whitespace-nowrap">
                                    Pilih Agency
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Body Row Groups: 4 Organized Sections --}}
                <div role="rowgroup">
                    {{-- SECTION 1: Kapasitas & Lisensi --}}
                    <div class="arc-plan-section-group">
                        <div class="arc-plan-section-row" role="row">
                            <div class="arc-plan-section-title" role="rowheader">Kapasitas & Lisensi</div>
                            <div class="arc-plan-section-band" data-col="free"></div>
                            <div class="arc-plan-section-band" data-col="personal"></div>
                            <div class="arc-plan-section-band" data-col="business"></div>
                            <div class="arc-plan-section-band" data-col="agency" data-own="true"></div>
                        </div>

                        {{-- Row 1: Kuota Domain --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Domain WordPress aktif</span>
                                <span class="arc-plan-hint">Situs terhubung bersamaan (termasuk localhost & staging)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">1 domain</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">1 domain</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">5 domain</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">Tanpa batas (Unlimited)</span>
                            </div>
                        </div>

                        {{-- Row 2: Siklus Tagihan --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Masa aktif lisensi</span>
                                <span class="arc-plan-hint">Siklus durasi lisensi plugin</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">Selamanya</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">1 tahun (Tahunan)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">1 tahun (Tahunan)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">Seumur hidup (Lifetime)</span>
                            </div>
                        </div>

                        {{-- Row 3: Biaya Perpanjangan --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Biaya perpanjangan tahun berikutnya</span>
                                <span class="arc-plan-hint">Dibutuhkan untuk pembaruan & rilis fitur baru</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">Rp 0 (Gratis)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">Rp 199.000 / thn</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">Rp 499.000 / thn</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">Rp 0 (Sekali bayar)</span>
                            </div>
                        </div>

                        {{-- Row 4: Status Terjemahan Jika Lisensi Habis --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Kelangsungan terjemahan jika lisensi habis</span>
                                <span class="arc-plan-hint">Hasil terjemahan tetap normal di website Anda</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text">Aktif selamanya</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">Aktif selamanya</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">Aktif selamanya</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">Aktif selamanya</span>
                            </div>
                        </div>

                        {{-- Row 5: Pindah Lisensi Antar-Domain --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Pemindahan lisensi antar-domain mandiri</span>
                                <span class="arc-plan-hint">Lepas domain lama dan pasang domain baru via Portal</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text text-xs text-slate-500 font-normal">Manual (Bebas)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 2: Fitur Penerjemahan & WordPress --}}
                    <div class="arc-plan-section-group">
                        <div class="arc-plan-section-row" role="row">
                            <div class="arc-plan-section-title" role="rowheader">Fitur Penerjemahan & WordPress</div>
                            <div class="arc-plan-section-band" data-col="free"></div>
                            <div class="arc-plan-section-band" data-col="personal"></div>
                            <div class="arc-plan-section-band" data-col="business"></div>
                            <div class="arc-plan-section-band" data-col="agency" data-own="true"></div>
                        </div>

                        {{-- Row 6: Bahasa Target --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Jumlah bahasa target aktif</span>
                                <span class="arc-plan-hint">Termasuk skrip RTL Arab, Korea, Jepang & aksara dunia</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text font-medium text-slate-700">1 bahasa target</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">Tanpa batas</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text">Tanpa batas</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">Tanpa batas</span>
                            </div>
                        </div>

                        {{-- Row 7: Post, Page, CPT & Slug URL --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Post, Page, CPT & Slug URL UTF-8</span>
                                <span class="arc-plan-hint">URL lokal bersih tanpa double-encoding atau loop redirect</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 8: WooCommerce HPOS --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>WooCommerce HPOS & Produk Variasi</span>
                                <span class="arc-plan-hint">Katalog toko, variasi produk, keranjang belanja & checkout</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 9: Elementor v3 & v4 --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Elementor v3 & v4 Atomic (Style Utuh)</span>
                                <span class="arc-plan-hint">Penerjemahan teks berbasis leaf tanpa merusak CSS/layout</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 10: SEO Multibahasa --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>SEO Yoast, RankMath, Hreflang & Sitemap XML</span>
                                <span class="arc-plan-hint">Standar Google Search Central internasional otomatis</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 11: Editor Gettext --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Editor Gettext Tema & Plugin (.po/.mo/.l10n.php)</span>
                                <span class="arc-plan-hint">Kompilasi Gettext murni native PHP di server Anda</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 3: Penyedia AI (BYOK) & Kedaulatan Data --}}
                    <div class="arc-plan-section-group">
                        <div class="arc-plan-section-row" role="row">
                            <div class="arc-plan-section-title" role="rowheader">Penyedia AI (BYOK) & Kedaulatan Data</div>
                            <div class="arc-plan-section-band" data-col="free"></div>
                            <div class="arc-plan-section-band" data-col="personal"></div>
                            <div class="arc-plan-section-band" data-col="business"></div>
                            <div class="arc-plan-section-band" data-col="agency" data-own="true"></div>
                        </div>

                        {{-- Row 12: Dukungan AI --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Pilihan AI (Gemini, DeepL, OpenAI, Groq)</span>
                                <span class="arc-plan-hint">Koneksi API langsung dengan API Key Anda sendiri</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 13: LibreTranslate Self-Hosted --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>AI Mandiri (LibreTranslate Self-Hosted)</span>
                                <span class="arc-plan-hint">Pilihan 100% offline di server sendiri tanpa biaya pihak ketiga</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 14: Brand Voice & Glosarium --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Kustomisasi Brand Voice & Glosarium Merek</span>
                                <span class="arc-plan-hint">Konsistensi istilah teknis dan panduan nada merek bisnis</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 15: Kedaulatan Data Lokal --}}
                        <div class="arc-plan-row" role="row" data-differs="false">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>100% Terjemahan di Database MySQL Lokal</span>
                                <span class="arc-plan-hint">Bebas dari risiko data disandera di server cloud pihak ketiga</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION 4: Fitur Agensi & Dukungan Teknis --}}
                    <div class="arc-plan-section-group">
                        <div class="arc-plan-section-row" role="row">
                            <div class="arc-plan-section-title" role="rowheader">Fitur Khusus Agensi & Dukungan</div>
                            <div class="arc-plan-section-band" data-col="free"></div>
                            <div class="arc-plan-section-band" data-col="personal"></div>
                            <div class="arc-plan-section-band" data-col="business"></div>
                            <div class="arc-plan-section-band" data-col="agency" data-own="true"></div>
                        </div>

                        {{-- Row 16: Agency White-Label --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Agency White-Label (Ganti Merek Plugin)</span>
                                <span class="arc-plan-hint">Ganti nama, deskripsi & menu plugin di website klien</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">Tidak termasuk</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">Tidak termasuk</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">Tidak termasuk</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">✓ Aktif penuh</span>
                            </div>
                        </div>

                        {{-- Row 17: Kustomisasi Logo & Author --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Kustomisasi logo & author agensi di WP Admin</span>
                                <span class="arc-plan-hint">Tampilkan identitas agensi Anda di dashboard WordPress klien</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">Tidak termasuk</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">Tidak termasuk</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-cross" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                    <span class="sr-only">Tidak termasuk</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text text-teal-800 font-medium">✓ Aktif penuh</span>
                            </div>
                        </div>

                        {{-- Row 18: Auto Update 1-Klik --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Pembaruan otomatis 1-klik di WP Admin</span>
                                <span class="arc-plan-hint">Terhubung langsung ke server rilis resmi MultiBasa</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text text-xs text-slate-400 font-normal">Manual (.zip)</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-mark-wrap">
                                    <svg class="arc-plan-check" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                    <span class="sr-only">Tercakup</span>
                                </span>
                            </div>
                        </div>

                        {{-- Row 19: Prioritas Bantuan --}}
                        <div class="arc-plan-row" role="row" data-differs="true">
                            <div class="arc-plan-feature" role="rowheader">
                                <span>Prioritas bantuan & saluran konsultasi</span>
                                <span class="arc-plan-hint">Dukungan teknis via WhatsApp & portal pelanggan resmi</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="free">
                                <span class="arc-plan-val-text text-xs text-slate-500 font-normal">Komunitas WP.org</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="personal">
                                <span class="arc-plan-val-text">Standar</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="business">
                                <span class="arc-plan-val-text font-medium text-slate-800">Prioritas Cepat</span>
                            </div>
                            <div class="arc-plan-cell" role="cell" data-col="agency" data-own="true">
                                <span class="arc-plan-val-text font-medium text-teal-800">Prioritas VIP Agensi</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Table Foot Row: Legend & Repeat CTAs --}}
                <div role="rowgroup">
                    <div class="arc-plan-foot-row" role="row">
                        <div class="arc-plan-legend" role="cell">
                            <span>
                                <svg class="arc-plan-check" style="width: 16px; height: 16px;" viewBox="0 0 22 22" aria-hidden="true"><circle cx="11" cy="11" r="10" /><path d="M6.6 11.3l3 3 5.9-6.4" /></svg>
                                Tercakup
                            </span>
                            <span>
                                <svg class="arc-plan-cross" style="width: 14px; height: 14px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12" /></svg>
                                Tidak termasuk
                            </span>
                        </div>

                        <div class="arc-plan-foot-cell" role="cell" data-col="free">
                            <a href="{{ route('download.free') }}" class="arc-btn-secondary !text-xs w-full text-center whitespace-nowrap">
                                Download Gratis
                            </a>
                        </div>

                        <div class="arc-plan-foot-cell" role="cell" data-col="personal">
                            <a href="{{ route('checkout.show', ['plan' => 'personal']) }}" class="arc-btn-secondary !text-xs w-full text-center whitespace-nowrap">
                                Pilih Personal
                            </a>
                        </div>

                        <div class="arc-plan-foot-cell" role="cell" data-col="business">
                            <a href="{{ route('checkout.show', ['plan' => 'business']) }}" class="arc-btn-primary !text-xs w-full text-center whitespace-nowrap">
                                Pilih Business
                            </a>
                        </div>

                        <div class="arc-plan-foot-cell" role="cell" data-col="agency" data-own="true">
                            <a href="{{ route('checkout.show', ['plan' => 'agency']) }}" class="arc-btn-primary !text-xs w-full text-center whitespace-nowrap">
                                Pilih Agency
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <p id="planDiffLive" class="sr-only" aria-live="polite">Menampilkan seluruh fitur paket lisensi</p>
    </div>
</section>

{{-- Payment Methods Bento --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="arc-bento-card p-6 sm:p-7 space-y-2.5">
            <h3 class="text-base font-medium text-slate-900">Pembayaran instan via Midtrans gateway</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Pembayaran langsung terverifikasi otomatis dalam detik. Mendukung QRIS (BCA, GoPay, OVO, ShopeePay, DANA), Virtual Account (BCA, Mandiri, BRI, BNI), serta kartu kredit/debit. License Key langsung terbit secara instan begitu transaksi berhasil.
            </p>
        </div>

        <div class="arc-bento-card p-6 sm:p-7 space-y-2.5">
            <h3 class="text-base font-medium text-slate-900">Rekening bank nasional dengan kode unik</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Tersedia rekening resmi BCA, Mandiri, dan BRI. Sistem kami menyertakan kode transfer unik 3 digit untuk verifikasi cepat. Cukup unggah bukti transfer di private storage, dan tim kami akan mengonfirmasi order Anda.
            </p>
        </div>
    </div>
</section>

{{-- Arc UI FAQ Section (@uiarc/faq-section) --}}
<section class="arc-faq py-16 lg:py-20 border-t border-[var(--border)]" data-arc-faq data-variant="search" aria-labelledby="faq-title">
    <div class="arc-faq-stack">
        <div class="arc-faq-intro">
            <h2 id="faq-title" class="arc-faq-title">Pertanyaan umum seputar lisensi</h2>
            <p class="arc-faq-description">Jawaban ringkas atas pertanyaan yang paling sering diajukan mengenai lisensi, sistem BYOK, dan kepemilikan data.</p>
        </div>

        {{-- Live Instant Search Field --}}
        <div class="arc-faq-search-row">
            <div class="arc-faq-search-box">
                <svg class="arc-faq-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input
                    type="search"
                    class="arc-faq-search-input"
                    placeholder="Cari pertanyaan seputar biaya, kuota domain, atau WooCommerce..."
                    aria-label="Cari pertanyaan"
                >
            </div>
            <p class="arc-faq-result-count" aria-live="polite">6 pertanyaan</p>
        </div>

        {{-- FAQ Items List --}}
        <ul class="arc-faq-list" role="list">
            <li class="arc-faq-item" data-open data-category="Lisensi">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="true">
                        <span class="arc-faq-question">Apakah ada biaya bulanan berdasarkan jumlah kata?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            Sama sekali tidak ada. MultiBasa menggunakan model Bring Your Own Key (BYOK) murni. Anda dapat memanfaatkan kuota gratis dari Google AI Studio atau DeepL Free langsung menggunakan akun API key Anda sendiri tanpa markup harga sepeserpun dari kami.
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="Lisensi">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">Bagaimana perhitungan kuota domain aktif bekerja?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            Setiap situs tempat plugin diaktifkan (termasuk localhost, staging, atau domain produksi) dihitung sebagai 1 slot domain aktif. Anda dapat mencabut (revoke) domain lama kapan saja dalam 1 klik melalui WP Admin atau Customer Portal untuk memindahkannya ke situs baru tanpa biaya tambahan.
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="Lisensi">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">Apa keuntungan utama dari paket Agency Lifetime?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            Paket Agency bersifat Unlimited domain (dapat diaktifkan di berapa pun jumlah situs klien Anda) dan berlaku seumur hidup (Lifetime) dengan sekali bayar tanpa perpanjangan tahunan. Anda juga mendapatkan modul Agency White-Label untuk mengganti nama plugin dan author di dashboard klien.
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="Lisensi">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">Apa yang terjadi pada terjemahan jika lisensi tahunan saya habis?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            Seluruh hasil terjemahan yang telah tersimpan di database MySQL hosting Anda tetap berfungsi 100% normal tanpa batas waktu. Lisensi hanya dibutuhkan jika Anda ingin terus menerima pembaruan versi baru, fitur tambahan, dan dukungan prioritas.
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="Teknis">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">Apakah MultiBasa kompatibel dengan WooCommerce HPOS dan Elementor v4?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            Kompatibel penuh. MultiBasa dirancang secara eksplisit mendukung High-Performance Order Storage (HPOS) WooCommerce dan arsitektur Atomic props Elementor v4 tanpa mengubah tata letak layout atau merusak cache CSS builder.
                        </p>
                    </div>
                </div>
            </li>

            <li class="arc-faq-item" data-category="Umum">
                <h3 class="arc-faq-heading">
                    <button type="button" class="arc-faq-trigger" aria-expanded="false">
                        <span class="arc-faq-question">Bisakah saya mencoba MultiBasa secara gratis sebelum membeli?</span>
                        <svg class="arc-faq-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </button>
                </h3>
                <div class="arc-faq-panel">
                    <div class="arc-faq-panel-inner">
                        <p class="arc-faq-answer">
                            Tentu bisa. Anda dapat mengunduh Edisi Gratis (Free Edition) dalam format 1 berkas .zip langsung dari website ini tanpa kartu kredit. Edisi gratis mendukung 1 bahasa target dengan seluruh modul terjemahan (Post, Page, WooCommerce, Elementor, dan SEO) aktif 100%.
                        </p>
                    </div>
                </div>
            </li>
        </ul>

        {{-- Empty Search Results State --}}
        <div class="arc-faq-empty" style="display: none;">
            <p>Tidak ada jawaban yang cocok dengan kata kunci pencarian Anda.</p>
            <button type="button" class="arc-faq-clear">Bersihkan pencarian</button>
        </div>

        {{-- Contact Reassurance Card (@uiarc/faq-section) --}}
        <a href="{{ route('contact') }}" class="arc-faq-contact">
            <span class="arc-faq-contact-text">
                <span>Masih memiliki pertanyaan?</span>
                <span>Tim teknis kami siap membantu Anda via WhatsApp dan tiket bantuan.</span>
            </span>
            <svg class="arc-faq-contact-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
    </div>
</section>

{{-- Interactive Savings Calculator Script --}}
<script>
(function () {
    const calcData = {
        50000: {
            saas: 'Rp 2.400.000',
            byok: 'Rp 0',
            byokNote: 'Tercakup kuota gratis Google Gemini (Google AI Studio)',
            savings: 'Hemat ~100%',
            detail: 'Penghematan Rp 2.400.000 per tahun'
        },
        200000: {
            saas: 'Rp 5.900.000',
            byok: '~Rp 35.000',
            byokNote: 'Biaya token AI langsung ke Google Cloud / Gemini Flash',
            savings: 'Hemat ~99.4%',
            detail: 'Penghematan Rp 5.865.000 per tahun'
        },
        1000000: {
            saas: 'Rp 18.000.000+',
            byok: '~Rp 180.000',
            byokNote: 'Biaya token grosir untuk 1 juta kata (e-commerce masif)',
            savings: 'Hemat ~99.0%',
            detail: 'Penghematan lebih dari Rp 17.800.000 per tahun'
        }
    };

    const calcButtons = document.querySelectorAll('[data-calc-words]');
    const saasPrice = document.getElementById('calc-saas-price');
    const byokPrice = document.getElementById('calc-byok-price');
    const byokNote = document.getElementById('calc-byok-note');
    const savingsPrice = document.getElementById('calc-savings-price');
    const savingsDetail = document.getElementById('calc-savings-detail');

    calcButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const words = btn.getAttribute('data-calc-words');
            const d = calcData[words];
            if (!d) return;

            if (saasPrice) saasPrice.textContent = d.saas;
            if (byokPrice) byokPrice.textContent = d.byok;
            if (byokNote) byokNote.textContent = d.byokNote;
            if (savingsPrice) savingsPrice.textContent = d.savings;
            if (savingsDetail) savingsDetail.textContent = d.detail;

            calcButtons.forEach(b => {
                const active = b === btn;
                b.className = active
                    ? 'px-3 py-1.5 rounded-md text-xs font-medium transition-colors bg-teal-800 text-white shadow-2xs'
                    : 'px-3 py-1.5 rounded-md text-xs font-normal text-slate-600 hover:text-slate-900 bg-slate-100';
            });
        });
    });
})();
</script>
@endsection
