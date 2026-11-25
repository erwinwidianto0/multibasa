@extends('layouts.portal')

@section('title', 'Domain Terhubung: Customer Portal MultiBasa')
@section('page_title', 'Domain Terhubung')

@section('portal_content')
<div class="space-y-8">
    {{-- Page Header --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">Domain Terhubung</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                Daftar lengkap seluruh situs WordPress yang sedang terhubung dan aktif melakukan sinkronisasi dengan lisensi Pro Anda.
            </p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('portal.licenses') }}" class="arc-btn-secondary !py-2 !px-3.5 !text-xs">Lihat kunci lisensi</a>
            <a href="{{ route('pricing') }}" class="arc-btn-primary !py-2 !px-4 !text-xs">Beli lisensi baru</a>
        </div>
    </div>

    {{-- Domain Statistics Bento Cards --}}
    @php
        $totalDomains = $activations->count();
        $prodDomains = $activations->where('is_local', false)->count();
        $localDomains = $activations->where('is_local', true)->count();
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span>Total domain terhubung</span>
                <span class="w-2 h-2 rounded-full {{ $totalDomains > 0 ? 'bg-teal-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $totalDomains }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">Situs aktif terikat lisensi Pro</div>
        </div>

        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span>Domain produksi (Live)</span>
                <span class="w-2 h-2 rounded-full {{ $prodDomains > 0 ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $prodDomains }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">Situs publik pengunjung aktif</div>
        </div>

        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 shadow-2xs">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span>Domain lokal / staging</span>
                <span class="w-2 h-2 rounded-full {{ $localDomains > 0 ? 'bg-blue-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $localDomains }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">Localhost, test &amp; staging</div>
        </div>
    </div>

    {{-- Main Activations Table --}}
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="space-y-0.5">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Inventaris Domain Aktif</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">Lepas domain kapan saja untuk memindahkan lisensi ke domain lain secara instan.</p>
            </div>
            <span class="text-xs font-mono-clean text-slate-500 dark:text-slate-400">Total: {{ $activations->count() }} domain</span>
        </div>

        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] overflow-x-auto shadow-2xs">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th>Domain Situs</th>
                        <th>Lingkungan</th>
                        <th>Paket Lisensi</th>
                        <th>Kunci Lisensi</th>
                        <th>Versi Plugin</th>
                        <th>Terakhir Terhubung</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activations as $act)
                        <tr>
                            <td class="font-mono-clean font-medium text-slate-900 dark:text-white text-xs">
                                <a href="http://{{ $act->domain }}" target="_blank" rel="noopener noreferrer" class="hover:text-teal-700 dark:hover:text-teal-400 hover:underline flex items-center gap-1.5">
                                    <span>{{ $act->domain }}</span>
                                    <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                    </svg>
                                </a>
                            </td>
                            <td>
                                <span class="arc-badge {{ $act->is_local ? 'arc-badge-accent' : '' }}">
                                    {{ $act->is_local ? 'Lokal / Staging' : 'Produksi' }}
                                </span>
                            </td>
                            <td class="text-xs text-slate-700 dark:text-slate-300">
                                {{ $act->license?->plan?->name ?? 'Pro' }}
                            </td>
                            <td class="font-mono-clean text-xs text-slate-500 dark:text-slate-400">
                                {{ substr($act->license?->license_key ?? '', 0, 14) }}...
                            </td>
                            <td class="font-mono-clean text-xs">v{{ $act->plugin_version }}</td>
                            <td class="text-slate-500 dark:text-slate-400 tabular-nums font-normal text-xs">
                                {{ $act->last_seen_at?->format('d M Y H:i') ?? '-' }}
                            </td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('portal.activations.revoke', ['activation' => $act->id]) }}" class="inline" onsubmit="return confirm('Lepas domain {{ $act->domain }} dari lisensi ini? Slot domain akan langsung bebas dan dapat digunakan di situs lain.');">
                                    @csrf
                                    <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">Lepas domain</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 px-4 text-center text-slate-500 dark:text-slate-400 font-normal">
                                Belum ada domain yang terhubung ke lisensi Pro Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Setup Guide Card --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-4 shadow-2xs">
        <div class="space-y-1">
            <h3 class="text-sm font-medium text-slate-900 dark:text-white">Panduan Menghubungkan Domain Baru</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                Ikuti 3 langkah mudah berikut untuk mengaktifkan lisensi MultiBasa Pro di situs WordPress Anda:
            </p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-teal-800 dark:text-teal-400 font-mono-clean">01 · Salin Kunci</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    Buka halaman <a href="{{ route('portal.licenses') }}" class="text-teal-700 dark:text-teal-400 underline">Lisensi Pro</a> dan salin kunci lisensi Anda.
                </p>
            </div>
            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-teal-800 dark:text-teal-400 font-mono-clean">02 · Buka WordPress</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    Masuk ke WP Admin &rarr; <strong>Pengaturan &rarr; MultiBasa</strong>, lalu buka tab <strong>Lisensi &amp; Pro</strong>.
                </p>
            </div>
            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-teal-800 dark:text-teal-400 font-mono-clean">03 · Aktifkan</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    Tempelkan kunci lisensi dan klik <strong>Aktifkan Lisensi</strong>. Domain akan langsung tercatat di sini.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
