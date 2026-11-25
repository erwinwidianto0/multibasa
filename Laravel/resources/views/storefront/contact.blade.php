@extends('layouts.app')

@section('title', 'Kontak dan Saluran Bantuan Resmi: MultiBasa')

@section('content')
{{-- Hero Header --}}
<section class="relative pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 bg-white/60 dark:bg-transparent dark:border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-3">
            <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-medium tracking-tight text-slate-900 leading-[1.15]">
                Hubungi tim MultiBasa
            </h1>
            <p class="text-base text-slate-600 leading-relaxed font-normal">
                Kami siap membantu kendala aktivasi lisensi, integrasi tema dan plugin kustom, konfirmasi transfer manual, atau konsultasi kebutuhan agensi Anda.
            </p>
        </div>
    </div>
</section>

{{-- 4 Verified Contact Channels Bento --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
        {{-- Channel 1: Customer Portal --}}
        <div class="arc-bento-card p-6 sm:p-7 flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-medium text-slate-900">Portal pelanggan MultiBasa</h2>
                    <span class="arc-badge arc-badge-ok">Prioritas utama</span>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Akses terpadu untuk melihat status lisensi, mengunduh rilis .zip terbaru, mengelola domain aktivasi aktif, mengunduh invoice resmi, serta mengajukan perpanjangan atau upgrade tier lisensi.
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('dashboard') }}" class="arc-btn-primary !text-xs">
                    Buka portal pelanggan
                </a>
            </div>
        </div>

        {{-- Channel 2: WhatsApp Agency & Manual Transfer --}}
        <div class="arc-bento-card p-6 sm:p-7 flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-medium text-slate-900">WhatsApp resmi agensi</h2>
                    <span class="arc-badge">Respon cepat</span>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Membutuhkan konsultasi khusus untuk paket Agency Lifetime, implementasi white-label di puluhan situs klien, atau konfirmasi cepat bukti transfer bank manual? Hubungi tim kami langsung via WhatsApp.
                </p>
            </div>
            <div class="pt-2">
                <a href="https://wa.me/6281234567890?text=Halo%20tim%20MultiBasa,%20saya%20ingin%20konsultasi%20lisensi%20dan%20bantuan%20teknis"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="arc-btn-secondary !text-xs">
                    Hubungi via WhatsApp
                </a>
            </div>
        </div>

        {{-- Channel 3: Email Technical Support --}}
        <div class="arc-bento-card p-6 sm:p-7 flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <h2 class="text-lg font-medium text-slate-900">Email teknis resmi</h2>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Untuk pertanyaan teknis mendalam, audit kompatibilitas tema pihak ketiga, atau pengiriman berkas log error sistem. Tim rekayasa kami membaca dan merespons setiap email secara teliti.
                </p>
            </div>
            <div class="pt-2">
                <a href="mailto:support@multibasa.com" class="arc-btn-secondary !text-xs">
                    Kirim email ke support@multibasa.com
                </a>
            </div>
        </div>

        {{-- Channel 4: GitHub Issues --}}
        <div class="arc-bento-card p-6 sm:p-7 flex flex-col justify-between space-y-4">
            <div class="space-y-2">
                <h2 class="text-lg font-medium text-slate-900">Pelaporan bug terbuka (GitHub)</h2>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    Menemukan bug pada integrasi tertentu atau ingin mengusulkan fitur baru? Buka issue secara publik di repositori GitHub kami untuk transparansi pelacakan perbaikan kode.
                </p>
            </div>
            <div class="pt-2">
                <a href="https://github.com/multibasa/multibasa/issues"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="arc-btn-secondary !text-xs">
                    Buka issue di GitHub
                </a>
            </div>
        </div>
    </div>
</section>

{{-- SLA & Service Hours --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="arc-card p-6 sm:p-8 bg-white border-slate-200/90 shadow-2xs space-y-6">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-medium tracking-tight text-slate-900">Standar waktu layanan (SLA)</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 font-normal">
                Kami berkomitmen memberikan bantuan teknis yang manusiawi, solutif, dan tepat waktu tanpa bot penjawab template.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="arc-bento-card p-5 space-y-2">
                <div class="text-xs font-medium text-slate-500">Jam operasional</div>
                <div class="text-base font-medium text-slate-900">Senin sampai Jumat</div>
                <p class="text-xs text-slate-600 font-normal">Pukul 09:00 hingga 18:00 WIB (Waktu Indonesia Barat).</p>
            </div>
            <div class="arc-bento-card p-5 space-y-2">
                <div class="text-xs font-medium text-slate-500">Rata-rata respon</div>
                <div class="text-base font-medium text-slate-900">&lt; 4 jam kerja</div>
                <p class="text-xs text-slate-600 font-normal">Untuk tiket pelanggan Pro dan pesan WhatsApp resmi.</p>
            </div>
            <div class="arc-bento-card p-5 space-y-2">
                <div class="text-xs font-medium text-slate-500">Batas maksimal respon</div>
                <div class="text-base font-medium text-slate-900">Maksimal 24 jam</div>
                <p class="text-xs text-slate-600 font-normal">Termasuk penanganan investigasi kode yang membutuhkan debugging.</p>
            </div>
        </div>
    </div>
</section>

{{-- FAQ Dukungan --}}
<section class="max-w-4xl mx-auto px-4 sm:px-6 pb-20">
    <div class="space-y-2 mb-8 text-center sm:text-left">
        <h2 class="text-2xl font-medium tracking-tight text-slate-900">Pertanyaan umum seputar bantuan teknis</h2>
        <p class="text-xs sm:text-sm text-slate-600 font-normal">Cakupan dan batasan layanan bantuan teknis kami.</p>
    </div>

    <div class="space-y-3">
        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>Apa saja kendala yang dicakup oleh tim dukungan teknis?</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Dukungan kami mencakup bantuan instalasi, aktivasi lisensi, integrasi dengan WooCommerce dan Elementor, konfigurasi API key AI, serta perbaikan bug internal plugin. Kami tidak mencakup kustomisasi CSS tema kustom pihak ketiga di luar fungsionalitas MultiBasa.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>Apakah tim MultiBasa dapat membantu memindahkan lisensi domain saya?</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Anda dapat memindahkan domain sendiri secara mandiri dalam 1 klik melalui menu Lisensi di WP Admin atau Customer Portal. Namun jika Anda mengalami kendala akses situs lama, tim kami dapat membantu me-reset slot aktivasi Anda secara manual.
            </p>
        </details>

        <details class="arc-card p-5 arc-accordion group">
            <summary class="flex items-center justify-between gap-3 text-sm font-medium text-slate-900 select-none">
                <span>Bagaimana jika saya menemukan teks dari tema yang belum otomatis terdeteksi?</span>
                <svg class="w-4 h-4 text-slate-400 arc-chevron shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed pt-3 border-t border-slate-100 mt-3">
                Cukup gunakan fitur pemindai Live Source Extractor pada tab String Tema/Plugin di WP Admin, atau laporkan teks tersebut kepada kami agar kami dapat menambahkan filter kompatibilitas pada pembaruan berikutnya.
            </p>
        </details>
    </div>
</section>
@endsection
