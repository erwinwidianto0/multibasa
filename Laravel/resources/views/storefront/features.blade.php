@extends('layouts.app')

@section('title', 'Fitur dan Arsitektur Teknis: MultiBasa')

@section('content')
{{-- Editorial Hero Section (@uiarc/hero-simple) --}}
<section class="relative pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 bg-white/60 dark:bg-transparent dark:border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-4">
            <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-medium tracking-tight text-slate-900 leading-[1.15]">
                Arsitektur teknis dan kapabilitas lengkap MultiBasa
            </h1>
            <p class="text-base text-slate-600 leading-relaxed font-normal">
                MultiBasa dirancang dengan prinsip kedaulatan data penuh: seluruh konten terjemahan tersimpan di database MySQL lokal server Anda, dirender di sisi server tanpa script pelambat di browser, dan terhubung langsung ke API resmi penyedia AI tanpa server perantara.
            </p>
        </div>

        {{-- 4-Fact Tabular Strip --}}
        <div class="mt-10 pt-8 border-t border-slate-200/80 grid grid-cols-2 md:grid-cols-4 gap-6 lg:gap-8">
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900">100% lokal</div>
                <div class="text-xs text-slate-500 font-normal">Tabel MySQL lokal (<code class="font-mono text-[11px] text-teal-800">wp_mlbs_translations</code>)</div>
            </div>
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900">AES-256-GCM</div>
                <div class="text-xs text-slate-500 font-normal">Enkripsi kunci API BYOK at rest</div>
            </div>
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900">0 ms script</div>
                <div class="text-xs text-slate-500 font-normal">Diproses native PHP filter tanpa CLS</div>
            </div>
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900">PHP 8.2–8.4+</div>
                <div class="text-xs text-slate-500 font-normal">Kompatibel penuh WP 6.5 s.d. 6.8+</div>
            </div>
        </div>
    </div>
</section>

{{-- Visual BYOK Network Topology & Data Pipeline --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-14">
    <div class="max-w-2xl mb-8 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
            Topologi jaringan mandiri vs proksi konvensional
        </h2>
        <p class="text-sm text-slate-600 font-normal leading-relaxed">
            Perbandingan alur komunikasi data antara pendekatan BYOK mandiri MultiBasa dengan layanan penerjemah cloud SaaS per kata.
        </p>
    </div>

    <div class="arc-card p-6 sm:p-8 bg-white border-slate-200/90 shadow-2xs space-y-8">
        {{-- Pipeline Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-base font-medium text-slate-900">Alur transmisi data terjemahan MultiBasa</h3>
                <p class="text-xs text-slate-500 font-normal mt-0.5">Komunikasi HTTPS terenkripsi langsung dari server hosting Anda ke penyedia AI resmi</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-mono font-medium text-teal-800 bg-teal-50 border border-teal-200/80 w-fit">
                <span class="w-1.5 h-1.5 rounded-full bg-teal-600"></span>
                <span>Zero middleman proxy</span>
            </span>
        </div>

        {{-- Interactive 3-Stage Diagram --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
            {{-- Step 1: Local WordPress --}}
            <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3 flex flex-col justify-between">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-mono font-medium text-slate-500">Node 01 &middot; WordPress Server</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-slate-200/70 text-slate-700">Lokal</span>
                    </div>
                    <div class="text-base font-medium text-slate-900">Server Hosting Anda</div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal">
                        Konten dipindai dan dipisahkan menjadi token teks menggunakan <code class="font-mono text-[11px] text-teal-800">HtmlTokenizer</code>. Tag HTML, skrip, dan shortcode dilindungi agar tidak diubah AI.
                    </p>
                </div>
                <div class="pt-3 border-t border-slate-200/60 text-[11px] font-mono text-slate-500">
                    Kueri: <code class="text-slate-800 font-medium">wp_mlbs_translations</code>
                </div>
            </div>

            {{-- Step 2: Direct HTTPS Call --}}
            <div class="p-5 rounded-xl border border-teal-200/90 bg-teal-50/30 space-y-3 flex flex-col justify-between">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-mono font-medium text-teal-800">Pipe 02 &middot; HTTPS Langsung</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-teal-100 text-teal-900">Terenkripsi</span>
                    </div>
                    <div class="text-base font-medium text-slate-900">Direct AI Request (BYOK)</div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal">
                        WordPress menghubungi endpoint resmi penyedia AI via <code class="font-mono text-[11px] text-teal-800">wp_safe_remote_post()</code> dengan header otentikasi resmi. Kunci API didekripsi saat transmisi lalu dihapus dari memori.
                    </p>
                </div>
                <div class="pt-3 border-t border-teal-200/60 text-[11px] font-mono text-teal-900">
                    Protokol: <code class="font-medium">POST /v1/interactions</code>
                </div>
            </div>

            {{-- Step 3: Official AI Provider --}}
            <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3 flex flex-col justify-between">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-mono font-medium text-slate-500">Node 03 &middot; Endpoint Resmi</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-100 text-emerald-900">Resmi</span>
                    </div>
                    <div class="text-base font-medium text-slate-900">Google / DeepL / OpenAI</div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal">
                        Menerima payload teks bersih dan mengembalikan hasil terjemahan berformat JSON Schema terstruktur. Biaya token ditagihkan langsung ke akun Anda tanpa markup pihak ketiga.
                    </p>
                </div>
                <div class="pt-3 border-t border-slate-200/60 text-[11px] font-mono text-slate-500">
                    Tarif grosir: <code class="text-slate-800 font-medium">~$0.10/1M char</code>
                </div>
            </div>
        </div>

        {{-- Contrast Callout Box --}}
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-600">
            <div class="flex items-start sm:items-center gap-2.5">
                <span class="w-4 h-4 rounded-full bg-teal-800 text-white flex items-center justify-center text-[10px] shrink-0 font-mono">&check;</span>
                <span><strong>Jaminan arsitektur:</strong> MultiBasa tidak pernah menyediakan server proksi perantara. Teks website dan kunci API Anda tidak pernah melewati server pengembang plugin.</span>
            </div>
            <a href="{{ route('docs') }}" class="text-teal-800 hover:text-teal-900 font-medium underline underline-offset-2 shrink-0">Lihat dokumentasi BYOK &rarr;</a>
        </div>
    </div>
</section>

{{-- 6 Deep-Dive Bento Technical Modules --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="max-w-2xl mb-10 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
            Modul rekayasa teknis
        </h2>
        <p class="text-sm text-slate-600 font-normal leading-relaxed">
            Enam pilar teknis yang memastikan kecepatan render native, keamanan kredensial, dan stabilitas tata letak WordPress.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
        {{-- Module 1: BYOK Encryption --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">Modul 01 &middot; Keamanan Kredensial</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-teal-50 border border-teal-200 text-teal-900">AES-256-GCM</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    BYOK multi-provider dan enkripsi AES-256-GCM
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Hubungkan langsung akun AI resmi Anda: Google AI Studio Interactions API (gemini-2.5-flash, gemini-3.1-flash-lite, gemini-4), DeepL API Free/Pro, OpenAI GPT-4o, Groq, atau server lokal LibreTranslate. Seluruh API key dienkripsi at rest menggunakan algoritma AES-256-GCM pada tabel <code class="font-mono text-[11px] text-teal-800">wp_options</code> dan tidak pernah dibocorkan ke frontend JavaScript atau log publik.
                </p>
            </div>

            {{-- Interactive Vault Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>wp_options :: mlbs_credentials</span>
                    <span class="text-emerald-400">Encrypted</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">gemini_api_key:</span>
                    <span class="text-slate-200">AIzaSy••••••••••••••••••••3d8F</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">cipher_suite:</span>
                    <span class="text-teal-400">AES-256-GCM (IV 12-byte + Auth Tag)</span>
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">Google Gemini</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">DeepL Free (:fx)</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">OpenAI GPT-4o</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">LibreTranslate</span>
            </div>
        </div>

        {{-- Module 2: Elementor Atomic Non-Destructive --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">Modul 02 &middot; Pembangun Halaman</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-50 border border-emerald-200 text-emerald-900">Zero CSS Invalidate</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    Elementor v3 dan v4 atomic zero-style-breakage
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Plugin lain sering merusak tata letak Elementor karena menimpa struktur JSON internal (<code class="font-mono text-[11px] text-teal-800">_elementor_data</code>) atau menghapus file CSS terkompilasi. MultiBasa menerapkan arsitektur non-destruktif: hanya menyimpan peta string terpisah (<code class="font-mono text-[11px] text-teal-800">strings_map</code>) dan meng-overlay teks saat render melalui filter hook <code class="font-mono text-[11px] text-teal-800">elementor/frontend/builder_content_data</code>.
                </p>
            </div>

            {{-- JSON Structure Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>wp_mlbs_translations :: strings_map</span>
                    <span class="text-teal-400">Non-destructive overlay</span>
                </div>
                <div class="text-[11px] text-slate-300">
                    <span class="text-amber-400">"w_hero.title"</span>: <span class="text-emerald-300">"Modern Multilingual WordPress"</span>,<br>
                    <span class="text-amber-400">"w_cta.button_text"</span>: <span class="text-emerald-300">"Get Started"</span>
                </div>
                <div class="text-[10px] text-slate-400 italic">
                    Struktur elemen, padding, responsivitas, dan custom CSS tetap 100% utuh.
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">Elementor v3/v4</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">strings_map overlay</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Kompatibel v4 Atomic</span>
            </div>
        </div>

        {{-- Module 3: WooCommerce HPOS --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">Modul 03 &middot; E-Commerce Enterprise</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-teal-50 border border-teal-200 text-teal-900">HPOS Ready</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    WooCommerce HPOS dan routing toko zero-404
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Dukungan native untuk High-Performance Order Storage (HPOS). Menerjemahkan judul produk, variasi atribut, kategori, dan deskripsi produk. MultiBasa secara cerdas meresolusi slug halaman Toko (/toko/ &rarr; /en/shop/) langsung ke query produk tanpa layar kosong, serta menangani endpoint akun dan checkout (/orders, /downloads, /order-received) tanpa galat 404.
                </p>
            </div>

            {{-- Routing Table Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>Router :: resolve_translated_slug_query()</span>
                    <span class="text-emerald-400">200 OK</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">/en/shop/</span>
                    <span class="text-slate-200">&rarr; post_type=product (Grid aktif)</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">/id/akun-saya/pesanan/</span>
                    <span class="text-slate-200">&rarr; wc_endpoint=orders (Zero-404)</span>
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">HPOS compatible</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Zero-404 endpoints</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Product variations</span>
            </div>
        </div>

        {{-- Module 4: International SEO --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">Modul 04 &middot; Optimasi SEO Global</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-teal-50 border border-teal-200 text-teal-900">BCP 47 &amp; SERP</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    International SEO Google Search Central dan slug UTF-8
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Mematuhi standar internasional BCP 47 (ja untuk Jepang, bukan jp; ar, ko, zh-Hans, id, en). Menghasilkan tag canonical self-referencing otomatis di halaman terjemahan, tag hreflang lengkap dengan fallback x-default, penyimpanan slug aksara asli UTF-8 bersih (/ar/مرحبًا-بالعالم/), dan penyedia sitemap XML per bahasa yang terdaftar otomatis di /wp-sitemap.xml.
                </p>
            </div>

            {{-- Google SERP Snippet Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>Google Search Central :: hreflang Cluster</span>
                    <span class="text-teal-400">Self-referencing</span>
                </div>
                <div class="text-[11px] text-slate-300 space-y-1">
                    <div>&lt;link rel="alternate" hreflang="ja" href="https://site.com/ja/..." /&gt;</div>
                    <div>&lt;link rel="alternate" hreflang="x-default" href="https://site.com/..." /&gt;</div>
                    <div>&lt;link rel="canonical" href="https://site.com/ja/..." /&gt;</div>
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">BCP 47 language codes</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Auto hreflang</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Clean UTF-8 slugs</span>
            </div>
        </div>

        {{-- Module 5: AST String Extractor & PO/MO/L10n --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">Modul 05 &middot; Kompilasi Gettext</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-50 border border-emerald-200 text-emerald-900">WP 6.5+ Performant</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    Live source string extractor dan kompilasi PO/MO/L10n
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Scanner tokenizer AST PHP murni (token_get_all) yang secara otomatis menemukan string gettext pada tema dan plugin aktif tanpa membutuhkan binary gettext di server hosting. Hasil terjemahan dikompilasi ganda ke file .mo standar dan format WordPress 6.5+ Performant Translations (.l10n.php) untuk performa eksekusi memori yang sangat cepat (~0.1ms).
                </p>
            </div>

            {{-- AST Compiler Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>SourceStringExtractor :: token_get_all()</span>
                    <span class="text-emerald-400">Zero Host Binaries</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">Format output:</span>
                    <span class="text-slate-200">.mo (Binary) + .l10n.php (PHP array)</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">Pemuatan memori:</span>
                    <span class="text-teal-400">~0.1 ms (OPcache cached)</span>
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">AST PHP tokenizer</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">.mo / .l10n.php</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">WP Core packs 1-klik</span>
            </div>
        </div>

        {{-- Module 6: Human Editorial Lock --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">Modul 06 &middot; Kontrol Redaksional</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-teal-50 border border-teal-200 text-teal-900">Anti-Overwrite</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    Kunci pengeditan manual (Human editorial lock)
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Meskipun diterjemahkan otomatis oleh AI, Anda memegang kendali redaksional 100%. Melalui editor side-by-side di WP Admin SPA, Anda dapat menyunting terjemahan manual kapan saja. MultiBasa secara otomatis menandai kolom tersebut sebagai terkunci (locked) agar tidak pernah tertimpa saat proses batch AI berikutnya dijalankan.
                </p>
            </div>

            {{-- Editorial Lock Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>WP Admin SPA :: Editorial Status</span>
                    <span class="text-amber-400">Shield Active</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">Teks manual disunting:</span>
                    <span class="text-emerald-300 font-medium">is_manual = true (Locked)</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">Eksekusi Batch AI:</span>
                    <span class="text-slate-200">Skip automatically (Protected)</span>
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">Side-by-side editor</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Editorial lock</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Zero overwrite</span>
            </div>
        </div>
    </div>
</section>

{{-- AI Provider Comparison Matrix (@uiarc/table) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="arc-card p-6 sm:p-8 bg-white border-slate-200/90 shadow-2xs space-y-6">
        <div class="max-w-2xl space-y-2">
            <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
                Matriks perbandingan model AI yang didukung
            </h2>
            <p class="text-sm text-slate-600 font-normal leading-relaxed">
                Pilih mesin penerjemah yang paling pas untuk kebutuhan kecepatan eksekusi, akurasi kontekstual, dan anggaran token akun Anda.
            </p>
        </div>

        <div class="flex items-center justify-end text-xs text-slate-500 sm:hidden">
            <span>Geser horizontal &rarr;</span>
        </div>
        <div class="overflow-x-auto -mx-6 sm:mx-0">
            <table class="arc-table min-w-[740px]">
                <thead>
                    <tr>
                        <th class="text-left font-medium text-slate-900">Penyedia AI</th>
                        <th class="text-left font-medium text-slate-900">Model yang didukung</th>
                        <th class="text-left font-medium text-slate-900">Batas tier gratis</th>
                        <th class="text-left font-medium text-slate-900">Biaya token grosir</th>
                        <th class="text-left font-medium text-slate-900">Karakteristik &amp; Penggunaan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="font-medium text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-teal-600"></span>
                                <span>Google Gemini</span>
                            </div>
                        </td>
                        <td class="font-mono text-xs text-slate-700">
                            gemini-2.5-flash, gemini-3.1-flash-lite, gemini-4-hydrogen
                        </td>
                        <td class="text-xs text-slate-600">
                            Tersedia kuota gratis dari Google AI Studio
                        </td>
                        <td class="font-mono text-xs text-teal-800 font-medium whitespace-nowrap">
                            ~$0.10 s.d. $0.15 / 1 juta karakter
                        </td>
                        <td class="text-xs text-slate-600 leading-relaxed">
                            Pilihan default paling hemat untuk katalog ribuan produk WooCommerce dan artikel blog masif dengan kecepatan respons tinggi.
                        </td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                <span>DeepL API</span>
                            </div>
                        </td>
                        <td class="font-mono text-xs text-slate-700">
                            DeepL Free (:fx) dan DeepL Pro (v2)
                        </td>
                        <td class="text-xs text-slate-600">
                            500.000 karakter per bulan gratis
                        </td>
                        <td class="font-mono text-xs text-slate-700 whitespace-nowrap">
                            ~$25 / 1 juta karakter (DeepL Pro)
                        </td>
                        <td class="text-xs text-slate-600 leading-relaxed">
                            Standar emas tata bahasa Eropa, istilah hukum, dokumen korporat resmi, dan terjemahan sastra formal.
                        </td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                <span>OpenAI / OpenRouter</span>
                            </div>
                        </td>
                        <td class="font-mono text-xs text-slate-700">
                            gpt-4o, gpt-4o-mini, model open-weights via Groq
                        </td>
                        <td class="text-xs text-slate-600">
                            Tergantung saldo akun pengembang Anda
                        </td>
                        <td class="font-mono text-xs text-slate-700 whitespace-nowrap">
                            ~$0.15 s.d. $0.60 / 1 juta karakter
                        </td>
                        <td class="text-xs text-slate-600 leading-relaxed">
                            Kombinasi fleksibel untuk instruksi persona unik, brand voice khusus, atau model open-source berlatensi rendah via Groq.
                        </td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                <span>LibreTranslate</span>
                            </div>
                        </td>
                        <td class="font-mono text-xs text-slate-700">
                            Self-hosted instance (Docker / Linux service)
                        </td>
                        <td class="text-xs text-emerald-800 font-medium">
                            100% gratis tanpa batasan kuota
                        </td>
                        <td class="font-mono text-xs text-emerald-800 font-medium whitespace-nowrap">
                            $0.00 (Server lokal sendiri)
                        </td>
                        <td class="text-xs text-slate-600 leading-relaxed">
                            Solusi ideal untuk kepatuhan privasi ketat (intranet perbankan, data rekam medis, instalasi pemerintah tanpa akses cloud).
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- Technical System Requirements Section --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="max-w-2xl mb-8 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
            Persyaratan server dan kompatibilitas
        </h2>
        <p class="text-sm text-slate-600 font-normal leading-relaxed">
            MultiBasa dirancang ringan dan mematuhi standar modern PHP serta WordPress core tanpa dependensi library eksternal yang memberatkan server.
        </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="arc-card p-6 bg-white border-slate-200/90 shadow-2xs space-y-2.5">
            <span class="text-xs font-mono text-teal-800 font-medium">Lingkungan PHP</span>
            <h3 class="text-base font-medium text-slate-900">PHP 8.0 s.d. 8.4+</h3>
            <p class="text-xs text-slate-600 leading-relaxed font-normal">
                Diuji bebas dari peringatan <code class="font-mono text-[11px]">E_DEPRECATED</code>, tipe parameter nullable eksplisit, dan kompatibel PHP 8.5.
            </p>
        </div>

        <div class="arc-card p-6 bg-white border-slate-200/90 shadow-2xs space-y-2.5">
            <span class="text-xs font-mono text-teal-800 font-medium">Platform CMS</span>
            <h3 class="text-base font-medium text-slate-900">WordPress 6.4–6.8+</h3>
            <p class="text-xs text-slate-600 leading-relaxed font-normal">
                Mendukung Gutenberg Block Editor, Full Site Editing (FSE), Classic Editor, WooCommerce HPOS, dan Elementor v3/v4 Atomic.
            </p>
        </div>

        <div class="arc-card p-6 bg-white border-slate-200/90 shadow-2xs space-y-2.5">
            <span class="text-xs font-mono text-teal-800 font-medium">Database Server</span>
            <h3 class="text-base font-medium text-slate-900">MySQL 5.7+ / MariaDB</h3>
            <p class="text-xs text-slate-600 leading-relaxed font-normal">
                Tabel mandiri dengan indeks efisien (<code class="font-mono text-[11px]">object_id</code>, <code class="font-mono text-[11px]">locale</code>, <code class="font-mono text-[11px]">field_key</code>) berformat UTF-8 multibyte.
            </p>
        </div>

        <div class="arc-card p-6 bg-white border-slate-200/90 shadow-2xs space-y-2.5">
            <span class="text-xs font-mono text-teal-800 font-medium">Web Server &amp; Cache</span>
            <h3 class="text-base font-medium text-slate-900">Nginx / LiteSpeed / Apache</h3>
            <p class="text-xs text-slate-600 leading-relaxed font-normal">
                Kompatibel penuh dengan aturan rewrite subdirectory, LiteSpeed Cache, WP Rocket, Nginx FastCGI, dan Cloudflare.
            </p>
        </div>
    </div>
</section>

{{-- Next Step CTA (@uiarc/cta-section) --}}
<section class="arc-cta pb-20" data-variant="centered" aria-labelledby="features-cta-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="arc-cta-centered-wrap !py-0">
            <div class="arc-cta-centered">
                <h2 id="features-cta-title" class="arc-cta-title">
                    Siap mencoba di website Anda?
                </h2>
                <p class="arc-cta-description">
                    Unduh edisi gratis sekarang langsung dalam satu file .zip, atau jelajahi paket lisensi Pro untuk multi-bahasa tanpa batas.
                </p>
                <div class="arc-cta-actions">
                    <a href="{{ route('download.free') }}" class="arc-cta-link" data-variant="primary">
                        <span>Download gratis (.zip)</span>
                        <svg class="arc-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                    <a href="{{ route('pricing') }}" class="arc-cta-link" data-variant="secondary">
                        <span>Lihat paket harga</span>
                    </a>
                </div>
                <p class="arc-cta-note">
                    <span>100% data tersimpan di server sendiri &middot; Lisensi perangkat lunak terbuka GPLv2</span>
                </p>
            </div>
        </div>
    </div>
</section>
@endsection
