@extends('layouts.app')

@php
    $isTerms = ($docType ?? 'terms') === 'terms';
    $isId = current_locale() === 'id';
    $pageTitle = $isTerms
        ? ($isId ? 'Ketentuan Layanan — MultiBasa' : 'Terms of Service — MultiBasa')
        : ($isId ? 'Kebijakan Privasi — MultiBasa' : 'Privacy Policy — MultiBasa');
    $metaDesc = $isTerms
        ? ($isId ? 'Ketentuan layanan resmi penggunaan plugin dan layanan MultiBasa.' : 'Official Terms of Service for MultiBasa WordPress plugin and services.')
        : ($isId ? 'Kebijakan privasi MultiBasa terkait BYOK AI, telemetri opsional, dan analitik lokal.' : 'MultiBasa Privacy Policy covering BYOK AI, optional telemetry, and local analytics.');
@endphp

@section('title', $pageTitle)
@section('meta_description', $metaDesc)

@section('content')
<section class="relative overflow-hidden bg-white dark:bg-zinc-950 py-16 sm:py-24">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 border-b border-zinc-200 dark:border-zinc-800 pb-8">
            <span class="inline-flex items-center rounded-full bg-teal-50 dark:bg-teal-950/60 px-3 py-1 text-xs font-semibold text-teal-700 dark:text-teal-300 ring-1 ring-inset ring-teal-600/20">
                MultiBasa Legal
            </span>
            <h1 class="mt-4 text-3xl sm:text-4xl font-bold tracking-tight text-zinc-900 dark:text-white">
                {{ $isTerms ? ($isId ? 'Ketentuan Layanan' : 'Terms of Service') : ($isId ? 'Kebijakan Privasi' : 'Privacy Policy') }}
            </h1>
            <p class="mt-3 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $isId ? 'Terakhir diperbarui: 2026' : 'Last updated: 2026' }}
            </p>
        </div>

        @if ($isTerms)
            <div class="prose prose-zinc dark:prose-invert max-w-none space-y-6 text-zinc-700 dark:text-zinc-300 leading-relaxed">
                <div>
                    <h2 class="text-xl font-semibold text-zinc-900 dark:text-white">1. {{ $isId ? 'Lisensi & Penggunaan Plugin' : 'Plugin License & Usage' }}</h2>
                    <p class="mt-2">
                        {{ $isId
                            ? 'Plugin MultiBasa (WordPress.org Free Edition) dilisensikan di bawah GPLv2 atau yang lebih baru. Anda bebas menginstal, menggunakan, dan memodifikasi plugin sesuai ketentuan lisensi GPL.'
                            : 'MultiBasa (WordPress.org Free Edition) is licensed under the GPLv2 or later. You are free to install, use, and modify the plugin under the terms of the GPL license.' }}
                    </p>
                </div>
                <div>
                    <h2 class="text-xl font-semibold text-zinc-900 dark:text-white">2. {{ $isId ? 'Layanan AI Pihak Ketiga (BYOK)' : 'Third-Party AI Services (BYOK)' }}</h2>
                    <p class="mt-2">
                        {{ $isId
                            ? 'MultiBasa beroperasi dengan model Bring-Your-Own-Key (BYOK). Permintaan terjemahan dikirim langsung dari situs WordPress Anda ke penyedia AI pilihan Anda (Google Gemini, DeepL, OpenAI, OpenRouter, Groq, atau LibreTranslate) menggunakan API key Anda sendiri.'
                            : 'MultiBasa operates on a Bring-Your-Own-Key (BYOK) model. Translation requests are sent directly from your WordPress site to your chosen AI provider (Google Gemini, DeepL, OpenAI, OpenRouter, Groq, or LibreTranslate) using your own API key.' }}
                    </p>
                </div>
                <div>
                    <h2 class="text-xl font-semibold text-zinc-900 dark:text-white">3. {{ $isId ? 'Telemetri Diagnostik Opsional' : 'Optional Diagnostic Telemetry' }}</h2>
                    <p class="mt-2">
                        {{ $isId
                            ? 'Telemetri diagnostik dinonaktifkan secara default dan hanya aktif apabila Anda memilih opt-in secara eksplisit. Anda dapat menonaktifkan dan menghapus catatan telemetri kapan saja dari pengaturan plugin.'
                            : 'Diagnostic telemetry is disabled by default and only runs if you explicitly opt in. You may opt out and permanently delete telemetry records at any time from the plugin settings.' }}
                    </p>
                </div>
                <div>
                    <h2 class="text-xl font-semibold text-zinc-900 dark:text-white">4. {{ $isId ? 'Kontak' : 'Contact' }}</h2>
                    <p class="mt-2">
                        {{ $isId
                            ? 'Pertanyaan terkait ketentuan ini dapat dikirimkan melalui halaman Kontak di multibasa.com.'
                            : 'Questions regarding these terms may be submitted via the Contact page at multibasa.com.' }}
                    </p>
                </div>
            </div>
        @else
            <div class="prose prose-zinc dark:prose-invert max-w-none space-y-6 text-zinc-700 dark:text-zinc-300 leading-relaxed">
                <div>
                    <h2 class="text-xl font-semibold text-zinc-900 dark:text-white">1. {{ $isId ? 'Penyimpanan Data Lokal di WordPress' : 'Local Data Storage in WordPress' }}</h2>
                    <p class="mt-2">
                        {{ $isId
                            ? 'Seluruh konten terjemahan, glosarium, dan analitik pengunjung lokal (jika diaktifkan) disimpan sepenuhnya di dalam database WordPress Anda sendiri. MultiBasa tidak pernah mengumpulkan atau menyimpan konten situs web Anda di server kami.'
                            : 'All translations, glossaries, and local visitor analytics (if enabled) are stored exclusively inside your own WordPress database. MultiBasa never collects or stores your website content on our servers.' }}
                    </p>
                </div>
                <div>
                    <h2 class="text-xl font-semibold text-zinc-900 dark:text-white">2. {{ $isId ? 'Keamanan API Key (BYOK)' : 'API Key Security (BYOK)' }}</h2>
                    <p class="mt-2">
                        {{ $isId
                            ? 'API key penyedia AI Anda dienkripsi saat disimpan di WordPress menggunakan AES-256-GCM dan tidak pernah dikirimkan ke server MultiBasa.'
                            : 'Your AI provider API keys are encrypted at rest inside WordPress using AES-256-GCM and are never transmitted to MultiBasa servers.' }}
                    </p>
                </div>
                <div>
                    <h2 class="text-xl font-semibold text-zinc-900 dark:text-white">3. {{ $isId ? 'Telemetri Diagnostik Opt-In' : 'Opt-In Diagnostic Telemetry' }}</h2>
                    <p class="mt-2">
                        {{ $isId
                            ? 'Jika diaktifkan secara sukarela oleh administrator, plugin hanya mengirimkan metadata teknis non-pribadi (hash situs, domain, versi plugin/WordPress/PHP, bahasa default, jumlah bahasa target, dan nama penyedia AI aktif) ke multibasa.com/api/v1/telemetry/ping. Menonaktifkan opt-in akan menghapus data secara permanen melalui /api/v1/telemetry/opt-out.'
                            : 'When voluntarily enabled by an administrator, the plugin sends only non-personal technical metadata (site hash, domain, plugin/WordPress/PHP version, default locale, target language count, and active AI provider name) to multibasa.com/api/v1/telemetry/ping. Disabling opt-in permanently deletes the record via /api/v1/telemetry/opt-out.' }}
                    </p>
                </div>
                <div>
                    <h2 class="text-xl font-semibold text-zinc-900 dark:text-white">4. {{ $isId ? 'Analitik Lokal Tanpa Cookie' : 'Cookieless Local Analytics' }}</h2>
                    <p class="mt-2">
                        {{ $isId
                            ? 'Analitik pengunjung & perpindahan bahasa di plugin MultiBasa bersifat opt-in, tanpa cookie, tanpa penyimpanan IP mentah (menggunakan hash HMAC harian), dan mendukung header DNT/GPC serta WordPress Privacy Exporter/Eraser.'
                            : 'Visitor and language-switch analytics in the MultiBasa plugin are opt-in, cookieless, store zero raw IP addresses (using a daily rotating HMAC hash), and respect DNT/GPC headers as well as the WordPress Privacy Exporter/Eraser.' }}
                    </p>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
