@extends('layouts.portal')

@section('title', 'Lisensi Pro Saya: Customer Portal MultiBasa')
@section('page_title', 'Lisensi Pro Saya')

@section('portal_content')
<div class="space-y-8">
    {{-- Page Header --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">Lisensi Pro Saya</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                Kelola lisensi aktif, kuota aktivasi situs WordPress, unduhan rilis resmi, serta perpanjangan dan upgrade tier.
            </p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('pricing') }}" class="arc-btn-primary !py-2 !px-4 !text-xs">Beli lisensi baru</a>
        </div>
    </div>

    {{-- Latest Release Notification (If Any Usable License) --}}
    @php
        $primaryUsableLicense = $licenses->first(fn($l) => $l->isUsable());
    @endphp
    @if($latestRelease && $primaryUsableLicense)
        <div class="border border-teal-200/80 dark:border-teal-800/60 rounded-[20px] bg-teal-50/50 dark:bg-teal-950/20 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-teal-100 dark:bg-teal-900/60 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-700/60 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                    </svg>
                </div>
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-sm text-slate-900 dark:text-white">MultiBasa Pro v{{ $latestRelease->version }} Tersedia</span>
                        <span class="arc-badge arc-badge-ok">Rilis Resmi</span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-400 font-normal">
                        Unduh paket rilis terverifikasi dan instal di situs WordPress Anda atau gunakan pembaruan otomatis via lisensi aktif.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('portal.licenses.download', ['license' => $primaryUsableLicense->id]) }}" class="arc-btn-primary !py-2 !px-4 !text-xs whitespace-nowrap">
                    Unduh Pro v{{ $latestRelease->version }} (.zip)
                </a>
            </div>
        </div>
    @endif

    {{-- Full License List --}}
    <div class="space-y-6">
        @if($licenses->isEmpty())
            <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-10 text-center space-y-4 shadow-2xs">
                <svg class="w-10 h-10 text-slate-400 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
                <div class="space-y-1">
                    <div class="text-base font-medium text-slate-900 dark:text-white">Belum ada lisensi terdaftar</div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto font-normal">
                        Anda belum memiliki lisensi MultiBasa Pro aktif. Dapatkan lisensi untuk membuka bahasa tanpa batas, auto-updater, dan dukungan agensi.
                    </p>
                </div>
                <div>
                    <a href="{{ route('pricing') }}" class="arc-btn-primary !py-2 !px-5 !text-xs">Pilih Paket Lisensi</a>
                </div>
            </div>
        @else
            @foreach($licenses as $license)
                @php
                    $usedAct = $license->activeActivations->count();
                    $maxAct = $license->isUnlimited() ? 0 : (int) $license->max_activations;
                    $pct = $maxAct > 0 ? min(100, (int) round(($usedAct / $maxAct) * 100)) : 0;
                @endphp
                <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-6 shadow-2xs">
                    {{-- License Header Card --}}
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-5">
                        <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-lg text-slate-900 dark:text-white">Paket {{ $license->plan?->name ?? 'Pro' }}</span>
                                <span class="arc-badge {{ $license->isUsable() ? 'arc-badge-ok' : 'arc-badge-err' }}">
                                    {{ $license->isRevoked() ? 'Dicabut' : ($license->isExpired() ? 'Kedaluwarsa' : 'Aktif') }}
                                </span>
                                @if($license->expires_at === null)
                                    <span class="arc-badge arc-badge-accent">Lifetime</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <code class="font-mono-clean text-sm sm:text-base font-medium bg-slate-100 dark:bg-[#181d29] border border-slate-200/80 dark:border-slate-800 px-3.5 py-1.5 rounded-xl text-slate-900 dark:text-white" id="key-{{ $license->id }}">{{ $license->license_key }}</code>
                                <button type="button" class="arc-btn-secondary !py-1.5 !px-3 !text-xs flex items-center gap-1.5" onclick="window.mlbsCopyText(this, document.getElementById('key-{{ $license->id }}').textContent)">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    </svg>
                                    <span>Salin kunci lisensi</span>
                                </button>
                            </div>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="flex flex-wrap items-center gap-2">
                            @if(! $license->isRevoked() && $license->expires_at !== null)
                                <a href="{{ route('portal.licenses.renew', ['license' => $license->id]) }}" class="arc-btn-secondary !py-2 !px-3.5 !text-xs">
                                    Perpanjang lisensi (+1 Thn)
                                </a>
                            @endif
                            @if(! $license->isRevoked())
                                @foreach($plans as $upPlan)
                                    @if((int) $upPlan->price_idr > (int) ($license->plan?->price_idr ?? 0))
                                        <a href="{{ route('portal.licenses.upgrade', ['license' => $license->id, 'plan' => $upPlan->slug]) }}" class="arc-btn-secondary !py-2 !px-3.5 !text-xs">
                                            Upgrade ke {{ $upPlan->name }}
                                        </a>
                                    @endif
                                @endforeach
                            @endif
                            @if($license->isUsable() && $latestRelease)
                                <a href="{{ route('portal.licenses.download', ['license' => $license->id]) }}" class="arc-btn-primary !py-2 !px-4 !text-xs">
                                    Unduh Pro v{{ $latestRelease->version }} (.zip)
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Quota Meter & Period Info --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-center text-sm font-normal">
                        <div>
                            <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-400 tabular-nums">
                                <span>
                                    Kuota domain terpakai: <strong class="font-medium text-slate-900 dark:text-white">{{ $usedAct }} / {{ $license->isUnlimited() ? 'Unlimited' : $maxAct }}</strong>
                                </span>
                                <span class="text-slate-500 dark:text-slate-400 text-[11px]">Bebas lepas & pindah domain</span>
                            </div>
                            @if(! $license->isUnlimited())
                                <div class="h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden mt-2 border border-slate-200/60 dark:border-slate-700/60">
                                    <div class="h-full bg-teal-700 dark:bg-teal-500 transition-all duration-300" style="width: {{ $pct }}%"></div>
                                </div>
                            @endif
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-400 md:text-right space-y-0.5">
                            <div>
                                Status masa berlaku:
                                <strong class="font-medium text-slate-900 dark:text-white tabular-nums">
                                    {{ $license->expires_at ? $license->expires_at->format('d M Y') : 'Seumur hidup (Lifetime)' }}
                                </strong>
                            </div>
                            <div class="text-[11px] text-slate-400">
                                Dibuat pada {{ $license->created_at->format('d M Y') }}
                            </div>
                        </div>
                    </div>

                    {{-- Connected Domains Sub-table --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Domain terhubung pada lisensi ini ({{ $license->activeActivations->count() }})</span>
                            @if($license->activeActivations->isNotEmpty())
                                <span class="text-[11px] text-slate-400">Sinkronisasi status otomatis via API WordPress</span>
                            @endif
                        </div>
                        @if($license->activeActivations->isEmpty())
                            <div class="p-4 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-center">
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                                    Belum ada situs WordPress yang terhubung. Salin kunci lisensi di atas dan masukkan pada menu <strong>Pengaturan &rarr; MultiBasa &rarr; Lisensi &amp; Pro</strong> di situs WordPress Anda.
                                </p>
                            </div>
                        @else
                            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                                <table class="arc-table">
                                    <thead>
                                        <tr>
                                            <th>Domain</th>
                                            <th>Lingkungan</th>
                                            <th>Versi plugin</th>
                                            <th>Terakhir terhubung</th>
                                            <th class="text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($license->activeActivations as $act)
                                            <tr>
                                                <td class="font-mono-clean font-medium text-slate-900 dark:text-white text-xs">{{ $act->domain }}</td>
                                                <td>
                                                    <span class="arc-badge {{ $act->is_local ? 'arc-badge-accent' : '' }}">
                                                        {{ $act->is_local ? 'Lokal / Staging' : 'Produksi' }}
                                                    </span>
                                                </td>
                                                <td class="font-mono-clean text-xs">v{{ $act->plugin_version }}</td>
                                                <td class="text-slate-500 dark:text-slate-400 tabular-nums font-normal text-xs">{{ $act->last_seen_at?->format('d M Y H:i') ?? '-' }}</td>
                                                <td class="text-right">
                                                    <form method="POST" action="{{ route('portal.activations.revoke', ['activation' => $act->id]) }}" class="inline" onsubmit="return confirm('Lepas domain {{ $act->domain }} dari lisensi ini? Slot domain akan langsung bebas.');">
                                                        @csrf
                                                        <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">Lepas domain</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>
@endsection
