@extends('layouts.app')

@section('title', 'MultiBasa — Plugin Terjemahan AI WordPress BYOK Tanpa Biaya Per Kata')

@section('content')
<section class="bg-white border-b border-slate-200">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 lg:py-20 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-6 space-y-5">
            <span class="ui-badge ui-badge-accent">BYOK · Gemini, DeepL, OpenAI &amp; LibreTranslate</span>
            <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-bold tracking-tight text-slate-900 leading-[1.15]">
                Terjemahkan WordPress &amp; WooCommerce dengan AI — tanpa bayar per kata.
            </h1>
            <p class="text-base text-slate-600 leading-relaxed">
                Hubungkan API Key milik Anda sendiri. Terjemahkan artikel, halaman Elementor, produk WooCommerce, SEO Yoast/RankMath, hingga string tema <code class="font-mono-clean text-sm bg-slate-100 px-1.5 py-0.5 rounded">.po/.mo/.l10n.php</code> dan simpan permanen di database WordPress Anda.
            </p>
            <div class="flex flex-wrap items-center gap-3 pt-1">
                <a href="{{ route('download.free') }}" class="ui-btn-primary">
                    Download Gratis (.zip){{ $latestRelease ? ' · v'.$latestRelease->version : '' }}
                </a>
                <a href="#harga" class="ui-btn-secondary">Lihat Paket Pro</a>
                <a href="#perbandingan" class="text-sm font-medium text-slate-600 hover:text-teal-700 px-2 py-1">
                    Bandingkan Free vs Pro
                </a>
            </div>
            <div class="pt-2 flex flex-wrap gap-x-6 gap-y-2 text-xs text-slate-500">
                <span>1 file plugin: langsung gratis (maks. 1 bahasa target), upgrade Pro cukup masukkan License Key</span>
                <span>WordPress 6.4–6.8+ &amp; PHP 8.0–8.4+</span>
                <span>WooCommerce HPOS &amp; Elementor v4 Ready</span>
            </div>
        </div>

        {{-- Interactive Real Product Preview (ID <-> EN <-> JA) --}}
        <div class="lg:col-span-6">
            <div class="ui-card overflow-hidden shadow-xs" id="mlbs-live-demo">
                <div class="bg-slate-50 border-b border-slate-200 px-4 py-2.5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                        <code id="demo-url" class="font-mono-clean text-xs text-slate-600 bg-white border border-slate-200 px-2.5 py-1 rounded truncate">
                            https://kopinusantara.id/produk/kopi-gayo/
                        </code>
                    </div>
                    <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-xs font-semibold" role="tablist" aria-label="Pilih bahasa pratinjau">
                        <button type="button" data-demo-lang="id" class="px-2.5 py-1 rounded-md bg-teal-700 text-white">ID</button>
                        <button type="button" data-demo-lang="en" class="px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900">EN</button>
                        <button type="button" data-demo-lang="ja" class="px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900">JA</button>
                    </div>
                </div>
                <div class="p-5 space-y-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="text-xs font-medium text-teal-700 uppercase tracking-wider" id="demo-cat">Kopi Arabika · WooCommerce</div>
                            <h2 class="text-lg font-bold text-slate-900 mt-1" id="demo-title">Biji Kopi Arabika Gayo Aceh — Sangrai Medium</h2>
                        </div>
                        <span class="font-bold text-slate-900 tabular-nums text-base whitespace-nowrap" id="demo-price">Rp 145.000</span>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed" id="demo-desc">
                        Dipetik dari dataran tinggi Gayo 1.500 mdpl dengan aroma cokelat hitam, rempah hangat, dan rasa bersih. Cocok untuk V60 maupun espresso.
                    </p>
                    <div class="flex items-center justify-between gap-3 pt-1">
                        <span class="inline-flex items-center px-3.5 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold" id="demo-cta">Tambah ke Keranjang</span>
                        <span class="font-mono-clean text-[11px] text-slate-500" id="demo-hreflang">hreflang="id-ID"</span>
                    </div>
                    <div class="border-t border-slate-200 pt-3.5">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pratinjau SEO Google (Yoast / RankMath)</div>
                        <div class="text-sm font-semibold text-teal-800 mt-1" id="demo-seo-title">Jual Kopi Arabika Gayo Aceh Asli — Kopi Nusantara</div>
                        <div class="text-xs text-slate-600 mt-0.5" id="demo-seo-desc">Pesan biji kopi Arabika Gayo sangrai segar langsung dari petani Aceh. Pengiriman cepat ke seluruh Indonesia.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="fitur" class="max-w-6xl mx-auto px-4 sm:px-6 py-16">
    <div class="max-w-2xl">
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Dirancang untuk Kecepatan, SEO &amp; Biaya Operasional Terkendali</h2>
        <p class="text-sm text-slate-600 mt-2">Tidak ada ketergantungan proxy berbayar. Semua hasil terjemahan tersimpan di database WordPress Anda sendiri.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-8">
        @php
            $features = [
                ['title' => 'BYOK Multi-Provider AI', 'desc' => 'Pilih Google Gemini, DeepL Free (:fx) / Pro, OpenAI / OpenRouter / Groq, atau LibreTranslate. API key dienkripsi AES-256-GCM.'],
                ['title' => 'HTML & Shortcode Shield', 'desc' => 'Melindungi blok Gutenberg, shortcode, URL, placeholder %s/%1$d, dan istilah merek agar markup halaman tidak pernah rusak.'],
                ['title' => 'SEO Subdirectory & hreflang', 'desc' => 'URL rapi /en/artikel/ kompatibel dengan LiteSpeed & WP Rocket, lengkap tag hreflang, x-default, translated slug, dan mode RTL Arab.'],
                ['title' => 'WooCommerce & Elementor', 'desc' => 'Terjemahkan variasi produk, atribut, kompatibel HPOS, serta JSON _elementor_data secara aman tanpa merusak layout desain.'],
                ['title' => 'Editor .po / .mo / .l10n.php', 'desc' => 'Pindai string tema & plugin, edit side-by-side atau terjemahkan otomatis via AI, lalu kompilasi ganda ke format WordPress 6.5+ Performant Translations.'],
                ['title' => 'Edit Manual Terkunci', 'desc' => 'Ubah terjemahan secara manual kapan saja. MultiBasa otomatis mengunci hasil edit manusia agar tidak tertimpa saat batch AI berikutnya berjalan.'],
            ];
        @endphp
        @foreach($features as $feat)
            <div class="ui-card p-5">
                <h3 class="text-base font-semibold text-slate-900">{{ $feat['title'] }}</h3>
                <p class="text-sm text-slate-600 mt-2 leading-relaxed">{{ $feat['desc'] }}</p>
            </div>
        @endforeach
    </div>
</section>

<section id="harga" class="bg-white border-y border-slate-200 py-16">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Harga Transparan — Tahunan atau Lifetime (Sekali Bayar)</h2>
            <p class="text-sm text-slate-600 mt-2">
                Tidak ada biaya bulanan atau biaya per kata. Pilih lisensi tahunan atau <strong>Paket Agency Unlimited &amp; Lifetime</strong> (sekali bayar seumur hidup). Pembayaran otomatis via <strong>Midtrans (QRIS, VA BCA/BRI/BNI/Mandiri, E-Wallet)</strong> atau <strong>Transfer Bank Manual</strong>.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-9 items-stretch">
            @foreach($plans as $plan)
                <div class="ui-card p-6 flex flex-col justify-between {{ $plan->is_featured ? '!border-[1.5px] !border-teal-700' : '' }}">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-lg font-bold text-slate-900">{{ $plan->name }}</h3>
                            @if($plan->is_featured)
                                <span class="ui-badge ui-badge-accent">Paling Populer</span>
                            @elseif($plan->isLifetime())
                                <span class="ui-badge ui-badge-ok">Unlimited · Lifetime</span>
                            @endif
                        </div>
                        <p class="text-sm text-slate-600 mt-1.5">{{ $plan->tagline }}</p>

                        <div class="mt-5 pb-5 border-b border-slate-200">
                            <div class="text-3xl font-bold tracking-tight text-slate-900 tabular-nums">
                                {{ $plan->formattedPriceIdr() }}
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                @if($plan->isLifetime())
                                    sekali bayar (Lifetime) · Domain Unlimited (tanpa perpanjangan)
                                @else
                                    per tahun · {{ $plan->isUnlimited() ? 'Domain Unlimited' : $plan->max_activations.' Domain Aktif' }} (bebas pindah domain)
                                @endif
                            </div>
                        </div>

                        <ul class="mt-5 space-y-2.5 text-sm text-slate-700">
                            <li>&#10003; Bahasa target tanpa batas (termasuk RTL Arab)</li>
                            <li>&#10003; Bulk AI Translate &amp; antrean otomatis</li>
                            <li>&#10003; Integrasi WooCommerce HPOS &amp; Elementor</li>
                            <li>&#10003; SEO Yoast / RankMath + terjemahan URL slug</li>
                            <li>&#10003; AI Auto-Translate string tema/plugin (.po/.mo)</li>
                            @if($plan->isLifetime())
                                <li class="font-semibold text-teal-800">&#10003; Domain Unlimited &amp; Lisensi Seumur Hidup (Lifetime)</li>
                                <li class="font-semibold text-teal-800">&#10003; Pembaruan 1-klik seumur hidup tanpa biaya tahunan</li>
                            @else
                                <li>&#10003; Pembaruan 1-klik langsung dari WP Admin</li>
                            @endif
                            @if(!empty($plan->features['white_label']))
                                <li class="font-semibold text-teal-800">&#10003; Agency White-Label (ganti merek di situs klien)</li>
                            @endif
                        </ul>
                    </div>

                    <div class="mt-7">
                        <a href="{{ route('checkout.show', ['plan' => $plan->slug]) }}"
                           class="{{ $plan->is_featured ? 'ui-btn-primary' : 'ui-btn-secondary' }} w-full">
                            Pilih Paket {{ $plan->name }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section id="perbandingan" class="max-w-6xl mx-auto px-4 sm:px-6 py-16">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Perbandingan Jujur: Free vs Pro</h2>
            <p class="text-sm text-slate-600 mt-2">Cukup pasang 1 file plugin — otomatis berjalan sebagai Free Edition (semua fitur aktif, maks. 1 bahasa target) dan langsung terbuka Unlimited Bahasa begitu License Key diaktifkan.</p>
        </div>
        <a href="{{ route('download.free') }}" class="ui-btn-secondary">
            Download Gratis (.zip){{ $latestRelease ? ' · v'.$latestRelease->version : '' }}
        </a>
    </div>

    <div class="ui-card overflow-x-auto mt-6">
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <th class="py-3 px-4">Fitur</th>
                    <th class="py-3 px-4">MultiBasa Free</th>
                    <th class="py-3 px-4 text-teal-800">MultiBasa Pro</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <tr><td class="py-3 px-4 font-medium">Jumlah Bahasa Target</td><td class="py-3 px-4">Maks. 1 bahasa target (Default + 1 switch)</td><td class="py-3 px-4 font-semibold text-teal-800">Tanpa Batas (Unlimited Bahasa)</td></tr>
                <tr><td class="py-3 px-4 font-medium">Post, Page, CPT, Bulk Queue &amp; One-Click Wizard</td><td class="py-3 px-4">Ya (Lengkap)</td><td class="py-3 px-4 font-semibold text-teal-800">Ya (Lengkap)</td></tr>
                <tr><td class="py-3 px-4 font-medium">WooCommerce Produk, Variasi &amp; HPOS</td><td class="py-3 px-4">Ya (Lengkap)</td><td class="py-3 px-4 font-semibold text-teal-800">Ya (Lengkap)</td></tr>
                <tr><td class="py-3 px-4 font-medium">Elementor v3 &amp; v4 Atomic (Style 100% Utuh)</td><td class="py-3 px-4">Ya (Lengkap)</td><td class="py-3 px-4 font-semibold text-teal-800">Ya (Lengkap)</td></tr>
                <tr><td class="py-3 px-4 font-medium">SEO Yoast/RankMath, Slug UTF-8 &amp; XML Sitemap</td><td class="py-3 px-4">Ya (Lengkap)</td><td class="py-3 px-4 font-semibold text-teal-800">Ya (Lengkap)</td></tr>
                <tr><td class="py-3 px-4 font-medium">Sistem WP Core, Tema &amp; Plugin (.mo/.l10n.php + AI)</td><td class="py-3 px-4">Ya (Lengkap)</td><td class="py-3 px-4 font-semibold text-teal-800">Ya (Lengkap)</td></tr>
                <tr><td class="py-3 px-4 font-medium">Pembaruan 1-Klik &amp; Prioritas Dukungan</td><td class="py-3 px-4 text-slate-500">Tidak</td><td class="py-3 px-4 font-semibold text-teal-800">Ya (Tahunan / Lifetime di Agency)</td></tr>
                <tr><td class="py-3 px-4 font-medium">Agency White-Label (Ganti Merek di Situs Klien)</td><td class="py-3 px-4 text-slate-500">Tidak</td><td class="py-3 px-4 font-semibold text-teal-800">Paket Agency (Unlimited &amp; Lifetime)</td></tr>
            </tbody>
        </table>
    </div>
</section>

<section id="faq" class="max-w-4xl mx-auto px-4 sm:px-6 pb-8">
    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Pertanyaan yang Sering Diajukan</h2>
    <div class="mt-6 space-y-3">
        <div class="ui-card p-5">
            <h3 class="text-sm font-semibold text-slate-900">Apakah ada biaya bulanan per jumlah kata?</h3>
            <p class="text-sm text-slate-600 mt-1.5">Tidak. MultiBasa memakai sistem BYOK (Bring Your Own Key). Anda bisa memakai tier gratis Gemini atau DeepL Free (500.000 karakter/bulan) langsung dari akun Anda sendiri.</p>
        </div>
        <div class="ui-card p-5">
            <h3 class="text-sm font-semibold text-slate-900">Apa yang terjadi jika masa lisensi Pro saya habis?</h3>
            <p class="text-sm text-slate-600 mt-1.5">Seluruh terjemahan yang sudah tersimpan di website Anda tetap tampil normal 100% di halaman depan. Untuk paket Personal/Business Anda dapat memperpanjang tahunan bila ingin menerima pembaruan plugin, sedangkan <strong>Paket Agency bersifat Unlimited &amp; Lifetime (sekali bayar seumur hidup tanpa perpanjangan)</strong>.</p>
        </div>
        <div class="ui-card p-5">
            <h3 class="text-sm font-semibold text-slate-900">Bisakah saya memindahkan lisensi ke domain atau situs baru?</h3>
            <p class="text-sm text-slate-600 mt-1.5">Ya. Setiap domain aktif (termasuk <code class="font-mono-clean text-xs">localhost</code> maupun domain produksi) dihitung sebagai 1 slot kuota, dan Anda bisa melepas domain lama kapan saja dalam 1 klik melalui WP Admin atau Customer Portal untuk langsung memindahkannya ke situs baru.</p>
        </div>
    </div>
</section>

<script>
(function () {
    const samples = {
        id: {
            url: 'https://kopinusantara.id/produk/kopi-gayo/',
            cat: 'Kopi Arabika · WooCommerce',
            title: 'Biji Kopi Arabika Gayo Aceh — Sangrai Medium',
            price: 'Rp 145.000',
            desc: 'Dipetik dari dataran tinggi Gayo 1.500 mdpl dengan aroma cokelat hitam, rempah hangat, dan rasa bersih. Cocok untuk V60 maupun espresso.',
            cta: 'Tambah ke Keranjang',
            hreflang: 'hreflang="id-ID"',
            seoTitle: 'Jual Kopi Arabika Gayo Aceh Asli — Kopi Nusantara',
            seoDesc: 'Pesan biji kopi Arabika Gayo sangrai segar langsung dari petani Aceh. Pengiriman cepat ke seluruh Indonesia.'
        },
        en: {
            url: 'https://kopinusantara.id/en/product/gayo-coffee/',
            cat: 'Arabica Coffee · WooCommerce',
            title: 'Aceh Gayo Arabica Coffee Beans — Medium Roast',
            price: 'Rp 145.000',
            desc: 'Harvested from the Gayo highlands at 1,500 masl with dark chocolate notes, warm spice, and a clean finish. Ideal for V60 and espresso.',
            cta: 'Add to Cart',
            hreflang: 'hreflang="en-US"',
            seoTitle: 'Authentic Aceh Gayo Arabica Coffee Beans — Kopi Nusantara',
            seoDesc: 'Order freshly roasted Gayo Arabica beans direct from Aceh farmers. Fast nationwide and international shipping.'
        },
        ja: {
            url: 'https://kopinusantara.id/ja/product/gayo-coffee/',
            cat: 'アラビカコーヒー · WooCommerce',
            title: 'アチェ・ガヨ アラビカ珈琲豆 — 中煎り',
            price: 'Rp 145.000',
            desc: '標高1,500mのガヨ高原で収穫。ダークチョコレートとほのかなスパイス、すっきりとした後味が特長でハンドドリップにも最適です。',
            cta: 'カートに追加',
            hreflang: 'hreflang="ja"',
            seoTitle: 'アチェ・ガヨ産アラビカ珈琲豆 — Kopi Nusantara',
            seoDesc: '自家焙煎の新鮮なガヨ・アラビカ豆を産地直送でお届けします。'
        }
    };

    const root = document.getElementById('mlbs-live-demo');
    if (!root) return;
    const buttons = root.querySelectorAll('[data-demo-lang]');
    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const lang = btn.getAttribute('data-demo-lang');
            const d = samples[lang];
            if (!d) return;
            document.getElementById('demo-url').textContent = d.url;
            document.getElementById('demo-cat').textContent = d.cat;
            document.getElementById('demo-title').textContent = d.title;
            document.getElementById('demo-price').textContent = d.price;
            document.getElementById('demo-desc').textContent = d.desc;
            document.getElementById('demo-cta').textContent = d.cta;
            document.getElementById('demo-hreflang').textContent = d.hreflang;
            document.getElementById('demo-seo-title').textContent = d.seoTitle;
            document.getElementById('demo-seo-desc').textContent = d.seoDesc;
            buttons.forEach(function (b) {
                const active = b === btn;
                b.className = active
                    ? 'px-2.5 py-1 rounded-md bg-teal-700 text-white'
                    : 'px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900';
            });
        });
    });
})();
</script>
@endsection
