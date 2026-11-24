@extends('layouts.app')

@section('title', 'Paket Lisensi dan Harga Transparan: MultiBasa')

@section('content')
{{-- Hero Header --}}
<section class="relative pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 bg-white/60">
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
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 items-stretch">
        @foreach($plans as $plan)
            <div class="{{ $plan->isLifetime() ? 'arc-card-premium' : 'arc-card' }} p-6 sm:p-7 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-medium text-slate-900">{{ $plan->name }}</h2>
                        @if($plan->is_featured)
                            <span class="arc-badge arc-badge-accent">Paling populer</span>
                        @elseif($plan->isLifetime())
                            <span class="arc-badge arc-badge-ok">Unlimited · Lifetime</span>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1.5 font-normal">{{ $plan->tagline }}</p>

                    <div class="mt-5 pb-5 border-b border-slate-200/80">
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

                    <ul class="mt-5 space-y-2.5 text-xs sm:text-sm text-slate-700 font-normal">
                        <li class="flex items-center gap-2">
                            <span class="text-teal-700">&#10003;</span>
                            <span>Bahasa target tanpa batas (termasuk RTL Arab)</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="text-teal-700">&#10003;</span>
                            <span>Integrasi WooCommerce HPOS dan Elementor</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="text-teal-700">&#10003;</span>
                            <span>SEO Yoast / RankMath dan slug URL UTF-8</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="text-teal-700">&#10003;</span>
                            <span>Pembaruan otomatis 1-klik di WP Admin</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="text-teal-700">&#10003;</span>
                            <span>Editor string tema dan plugin (.po/.mo/.l10n.php)</span>
                        </li>
                        @if($plan->isLifetime())
                            <li class="flex items-center gap-2 font-medium text-teal-800">
                                <span>&#10003;</span>
                                <span>Domain tanpa batas dan lisensi seumur hidup</span>
                            </li>
                            <li class="flex items-center gap-2 font-medium text-teal-800">
                                <span>&#10003;</span>
                                <span>Agency White-Label (ganti merek di situs klien)</span>
                            </li>
                        @endif
                    </ul>
                </div>

                <div class="mt-8 pt-2">
                    <a href="{{ route('checkout.show', ['plan' => $plan->slug]) }}"
                       class="{{ $plan->is_featured || $plan->isLifetime() ? 'arc-btn-primary' : 'arc-btn-secondary' }} w-full !text-xs sm:!text-sm">
                        Pilih paket {{ $plan->name }}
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

{{-- Comparison: Free vs Pro Table --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="arc-card p-6 sm:p-8 bg-white border-slate-200/90 shadow-2xs space-y-6">
        <div class="max-w-2xl">
            <h2 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900">Perbandingan jujur: MultiBasa Free vs Pro</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">
                Cukup pasang 1 berkas plugin. Berjalan langsung sebagai Free Edition (seluruh modul aktif, maksimal 1 bahasa target), dan langsung terbuka tanpa batas begitu License Key diaktifkan.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th>Fitur dan kapabilitas</th>
                        <th>MultiBasa Free Edition</th>
                        <th class="text-teal-900">MultiBasa Pro Edition</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="font-medium text-slate-900">Jumlah bahasa target</td>
                        <td>Maksimal 1 bahasa target (Default + 1 switcher)</td>
                        <td class="font-medium text-teal-900">Tanpa batas (Unlimited bahasa)</td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900">Post, Page, CPT, antrean AI dan wizard setup</td>
                        <td>Ya (Aktif penuh)</td>
                        <td class="font-medium text-teal-900">Ya (Aktif penuh)</td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900">WooCommerce produk, variasi atribut dan HPOS</td>
                        <td>Ya (Aktif penuh)</td>
                        <td class="font-medium text-teal-900">Ya (Aktif penuh)</td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900">Elementor v3 dan v4 atomic (style 100% utuh)</td>
                        <td>Ya (Aktif penuh)</td>
                        <td class="font-medium text-teal-900">Ya (Aktif penuh)</td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900">SEO Yoast, RankMath, slug UTF-8 dan XML sitemap</td>
                        <td>Ya (Aktif penuh)</td>
                        <td class="font-medium text-teal-900">Ya (Aktif penuh)</td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900">Editor string tema dan plugin (.po/.mo/.l10n.php)</td>
                        <td>Ya (Aktif penuh)</td>
                        <td class="font-medium text-teal-900">Ya (Aktif penuh)</td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900">Pembaruan otomatis 1-klik di WP Admin</td>
                        <td class="text-slate-500">Manual via upload .zip</td>
                        <td class="font-medium text-teal-900">Ya (Pembaruan 1-klik otomatis)</td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900">Agency White-Label (ganti merek di situs klien)</td>
                        <td class="text-slate-500">Tidak tersedia</td>
                        <td class="font-medium text-teal-900">Tersedia pada paket Agency Lifetime</td>
                    </tr>
                </tbody>
            </table>
        </div>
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

{{-- Smooth Collapsible FAQ Accordion --}}
<section class="max-w-4xl mx-auto px-4 sm:px-6 pb-20">
    <div class="space-y-2 mb-8 text-center sm:text-left">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">Pertanyaan umum seputar lisensi</h2>
        <p class="text-xs sm:text-sm text-slate-600 font-normal">Jawaban ringkas atas pertanyaan yang paling sering diajukan.</p>
    </div>

    <div class="space-y-3">
        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>Apakah ada biaya bulanan berdasarkan jumlah kata?</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Tidak ada. MultiBasa menggunakan sistem BYOK (Bring Your Own Key). Anda dapat memanfaatkan kuota gratis dari Google AI Studio atau DeepL Free langsung menggunakan akun Anda sendiri tanpa markup harga dari kami.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>Bagaimana perhitungan kuota domain aktif bekerja?</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Setiap situs tempat plugin diaktifkan (termasuk localhost, staging, atau domain produksi) dihitung sebagai 1 slot domain aktif. Anda dapat mencabut (revoke) domain lama kapan saja dalam 1 klik melalui WP Admin atau Customer Portal untuk memindahkannya ke situs baru.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>Apa keuntungan utama dari paket Agency Lifetime?</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Paket Agency bersifat Unlimited domain (dapat diaktifkan di berapa pun jumlah situs klien Anda) dan berlaku seumur hidup (Lifetime) dengan sekali bayar. Anda tidak perlu membayar biaya tahunan lagi dan mendapatkan fitur Agency White-Label untuk mengganti nama merek plugin di dashboard klien Anda.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>Apa yang terjadi pada terjemahan jika lisensi tahunan saya habis?</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Seluruh hasil terjemahan yang telah tersimpan di database MySQL website Anda tetap berfungsi normal 100% di halaman depan tanpa batasan waktu. Perpanjangan lisensi hanya diperlukan jika Anda ingin terus menerima pembaruan plugin dan dukungan teknis.
            </p>
        </details>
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
