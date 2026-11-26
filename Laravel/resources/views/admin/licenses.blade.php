@extends('layouts.admin')

@section('title', 'Manajemen Lisensi & Instalasi: MultiBasa Admin')
@section('page_title', 'Lisensi & Aktivasi')

@section('admin_content')
@php
    $tab = ($activeTab ?? 'pro') === 'free' ? 'free' : 'pro';
    $downloadsLastAt = null;
    if (!empty($freeKpis['downloads_last_at'])) {
        try {
            $downloadsLastAt = \Illuminate\Support\Carbon::parse((string) $freeKpis['downloads_last_at']);
        } catch (\Throwable) {
            $downloadsLastAt = null;
        }
    }
    $hasFreeFilters = ($freeSearch ?? '') !== '' || ($freeStatusFilter ?? '') !== '' || ($freeEnvFilter ?? '') !== '' || ($freeVersionFilter ?? '') !== '';
@endphp

<div class="space-y-6">
    {{-- Segmented Navigation Bar: Paid Pro Licenses vs Opt-In Free Installations --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <nav class="arc-segmented-control overflow-x-auto max-w-full shrink-0" role="tablist" aria-label="Kategori manajemen lisensi dan instalasi">
            <a href="{{ route('admin.licenses', ['tab' => 'pro']) }}"
               role="tab"
               aria-selected="{{ $tab === 'pro' ? 'true' : 'false' }}"
               class="arc-segmented-control-item {{ $tab === 'pro' ? 'active' : '' }}">
                <span>Lisensi Pro (Berbayar)</span>
                <span class="ml-1.5 text-[11px] opacity-75 tabular-nums">{{ number_format((int) ($proTotalCount ?? 0)) }}</span>
            </a>
            <a href="{{ route('admin.licenses', ['tab' => 'free']) }}"
               role="tab"
               aria-selected="{{ $tab === 'free' ? 'true' : 'false' }}"
               class="arc-segmented-control-item {{ $tab === 'free' ? 'active' : '' }}">
                <span>Instalasi Gratis (Free Opt-In)</span>
                <span class="ml-1.5 text-[11px] opacity-75 tabular-nums">{{ number_format((int) ($freeTotalCount ?? 0)) }}</span>
            </a>
        </nav>

        <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">
            @if($tab === 'free')
                Hanya situs yang menyetujui Opt-In yang tercatat (patuh WordPress.org Guideline #7).
            @else
                Pantau lisensi berbayar beserta domain WordPress teraktivasi.
            @endif
        </div>
    </div>

    @if($tab === 'pro')
        {{-- Issue License Form Bento Card --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div>
                <h1 class="text-base font-medium text-slate-900 dark:text-white">Terbitkan lisensi manual</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">Menerbitkan lisensi langsung untuk kebutuhan agensi, mitra, atau pengujian internal.</p>
            </div>

            <form method="POST" action="{{ route('admin.licenses.issue') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Nama pemilik</label>
                    <input type="text" name="customer_name" required placeholder="Nama lengkap klien" class="arc-input">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Email pemilik</label>
                    <input type="email" name="customer_email" required placeholder="klien@perusahaan.com" class="arc-input">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Paket lisensi</label>
                    <select name="plan_id" id="admin-issue-plan" class="arc-input">
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" data-lifetime="{{ $plan->isLifetime() ? '1' : '0' }}">
                                {{ $plan->name }} ({{ $plan->isUnlimited() ? 'Unlimited' : $plan->max_activations.' domain' }} · {{ $plan->isLifetime() ? 'Lifetime' : 'Tahunan' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Durasi hari (0 = Lifetime)</label>
                    <input type="number" name="expires_days" id="admin-issue-days" value="365" min="0" class="arc-input tabular-nums">
                </div>
                <div class="sm:col-span-2 pt-1">
                    <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs shadow-xs">Buat License Key baru</button>
                </div>
            </form>
            <script>
                (function () {
                    var sel = document.getElementById('admin-issue-plan');
                    var days = document.getElementById('admin-issue-days');
                    if (!sel || !days) return;
                    function syncDays() {
                        var opt = sel.options[sel.selectedIndex];
                        if (!opt) return;
                        days.value = opt.getAttribute('data-lifetime') === '1' ? '0' : '365';
                    }
                    sel.addEventListener('change', syncDays);
                    syncDays();
                })();
            </script>
        </div>

        {{-- License List & Activation Management Bento Card --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                <div>
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">Daftar lisensi dan domain teraktivasi</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">Pantau kuota aktif dan seluruh instalasi WordPress yang terhubung.</p>
                </div>

                <form method="GET" action="{{ route('admin.licenses') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="pro">
                    <input type="search" name="q" value="{{ $search ?? '' }}" placeholder="Cari key, email, domain..." class="arc-input !w-48 sm:!w-56 !py-1.5 !text-xs">
                    <select name="status" class="arc-input !w-auto !py-1.5 !text-xs">
                        <option value="">Semua status</option>
                        <option value="active" {{ ($statusFilter ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="expired" {{ ($statusFilter ?? '') === 'expired' ? 'selected' : '' }}>Expired</option>
                        <option value="revoked" {{ ($statusFilter ?? '') === 'revoked' ? 'selected' : '' }}>Revoked</option>
                    </select>
                    <select name="plan_id" class="arc-input !w-auto !py-1.5 !text-xs">
                        <option value="0">Semua paket</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" {{ (int) ($planFilter ?? 0) === (int) $plan->id ? 'selected' : '' }}>{{ $plan->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs">Cari</button>
                </form>
            </div>

            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                <table class="arc-table">
                    <thead>
                        <tr>
                            <th>License Key</th>
                            <th>Pemilik dan paket</th>
                            <th>Kuota dan domain aktif</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($licenses as $lic)
                            @php
                                $activeCount = $lic->activeActivations->count();
                            @endphp
                            <tr class="align-top">
                                <td>
                                    <code class="font-mono-clean font-medium text-xs text-slate-900 dark:text-slate-100 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded border border-slate-200/70 dark:border-slate-700">{{ $lic->license_key }}</code>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5 tabular-nums font-normal">
                                        Berlaku: {{ $lic->expires_at ? $lic->expires_at->format('d M Y') : 'Seumur hidup (Lifetime)' }}
                                    </div>
                                </td>
                                <td class="text-xs font-normal">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $lic->user?->name }}</div>
                                    <div class="text-slate-500 dark:text-slate-400">{{ $lic->user?->email }}</div>
                                    <div class="mt-1"><span class="arc-badge">{{ $lic->plan?->name }}</span></div>
                                </td>
                                <td class="text-xs space-y-2 font-normal">
                                    <div class="flex flex-wrap items-center gap-1.5 tabular-nums">
                                        <span class="font-medium text-slate-900 dark:text-white">
                                            {{ $activeCount }} / {{ $lic->isUnlimited() ? 'Unlimited' : $lic->max_activations }}
                                        </span>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400">domain terhubung</span>
                                    </div>

                                    @if($lic->activeActivations->isEmpty())
                                        <div class="text-[11px] text-slate-400 dark:text-slate-500">Belum ada situs WordPress aktif.</div>
                                    @else
                                        <div class="space-y-1.5">
                                            @foreach($lic->activeActivations as $act)
                                                <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border border-slate-200/80 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/50">
                                                    <div>
                                                        <span class="font-mono-clean font-medium text-slate-900 dark:text-slate-100 text-xs">{{ $act->domain }}</span>
                                                        <span class="arc-badge {{ $act->is_local ? 'arc-badge-accent' : '' }} !text-[10px] !py-0 ml-1">
                                                            {{ $act->is_local ? 'Lokal' : 'Produksi' }}
                                                        </span>
                                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums mt-0.5">
                                                            v{{ $act->plugin_version }} · WP {{ $act->wp_version ?? '-' }} · Ping: {{ $act->last_seen_at?->format('d M H:i') ?? '-' }}
                                                        </div>
                                                    </div>
                                                    <form method="POST" action="{{ route('admin.activations.revoke', ['activation' => $act->id]) }}" class="inline" onsubmit="return confirm('Lepas aktivasi domain {{ $act->domain }}?');">
                                                        @csrf
                                                        <button type="submit" class="arc-btn-danger !py-0.5 !px-2 !text-xs">Lepas</button>
                                                    </form>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="arc-badge {{ $lic->isUsable() ? 'arc-badge-ok' : 'arc-badge-err' }}">
                                        {{ $lic->isRevoked() ? 'revoked' : ($lic->isExpired() ? 'expired' : 'active') }}
                                    </span>
                                </td>
                                <td class="text-right space-y-2">
                                    <form method="POST" action="{{ route('admin.licenses.status', ['license' => $lic->id]) }}" class="inline" onsubmit="return confirm('Ubah status lisensi {{ $lic->license_key }}?');">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $lic->status === 'active' ? 'revoked' : 'active' }}">
                                        <button type="submit" class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                                            {{ $lic->status === 'active' ? 'Cabut' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 px-4 text-center text-slate-500 dark:text-slate-400 font-normal text-xs">
                                    Tidak ada lisensi yang sesuai kriteria pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($licenses->hasPages())
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800">{{ $licenses->links() }}</div>
            @endif
        </div>
    @else
        {{-- KPI Summary Bento Grid for Free Installations & Anonymous Downloads --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
                <span class="text-xs font-medium text-teal-700 dark:text-teal-400">Free Aktif (Opt-In)</span>
                <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">
                    {{ number_format((int) ($freeKpis['active_count'] ?? 0)) }}
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                    Situs menyetujui telemetri anonim
                </div>
            </div>

            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Produksi vs Lokal</span>
                <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">
                    {{ number_format((int) ($freeKpis['production_count'] ?? 0)) }}
                    <span class="text-sm font-normal text-slate-400">/</span>
                    <span class="text-lg font-medium text-slate-600 dark:text-slate-300">{{ number_format((int) ($freeKpis['local_count'] ?? 0)) }}</span>
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal tabular-nums">
                    {{ (int) ($freeKpis['production_count'] ?? 0) }} produksi · {{ (int) ($freeKpis['local_count'] ?? 0) }} lokal/staging
                </div>
            </div>

            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Unduhan /download</span>
                <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">
                    {{ number_format((int) ($freeKpis['downloads_total'] ?? 0)) }}
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal tabular-nums">
                    {{ $downloadsLastAt ? 'Terakhir: '.$downloadsLastAt->format('d M Y H:i') : 'Belum ada unduhan tercatat' }}
                </div>
            </div>

            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Konversi ke Pro</span>
                <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">
                    {{ number_format((int) ($freeKpis['upgraded_count'] ?? 0)) }}
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                    Situs Free yang beralih ke lisensi Pro
                </div>
            </div>
        </div>

        {{-- WordPress.org Compliance Transparency Banner --}}
        <div class="arc-bento-card px-4 py-3 bg-teal-50/60 dark:bg-teal-950/25 border-teal-200/70 dark:border-teal-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
            <div class="text-teal-900 dark:text-teal-200 font-normal">
                <strong class="font-medium">Kepatuhan Privasi WordPress.org:</strong>
                Daftar domain di bawah hanya menampilkan instalasi yang secara eksplisit mengaktifkan <em>Opt-In Diagnostik</em> di WP Admin (tanpa API key maupun data pribadi). Saat pengguna menonaktifkan Opt-In, baris domain otomatis dihapus permanen.
            </div>
        </div>

        {{-- Free Installations Table Card --}}
        <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                <div>
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">Daftar instalasi Free (Opt-In)</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">Pantau domain aktif, versi stack WordPress, provider AI yang dipilih, serta riwayat ping mingguan.</p>
                </div>

                <form method="GET" action="{{ route('admin.licenses') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="free">
                    <input type="search" name="fq" value="{{ $freeSearch ?? '' }}" placeholder="Cari domain, versi, AI..." class="arc-input !w-44 sm:!w-52 !py-1.5 !text-xs">
                    <select name="fstatus" class="arc-input !w-auto !py-1.5 !text-xs">
                        <option value="">Semua status</option>
                        <option value="active" {{ ($freeStatusFilter ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="upgraded" {{ ($freeStatusFilter ?? '') === 'upgraded' ? 'selected' : '' }}>Upgraded (Pro)</option>
                        <option value="inactive" {{ ($freeStatusFilter ?? '') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    <select name="fenv" class="arc-input !w-auto !py-1.5 !text-xs">
                        <option value="">Semua lingkungan</option>
                        <option value="production" {{ ($freeEnvFilter ?? '') === 'production' ? 'selected' : '' }}>Produksi</option>
                        <option value="local" {{ ($freeEnvFilter ?? '') === 'local' ? 'selected' : '' }}>Lokal / Staging</option>
                    </select>
                    <select name="fversion" class="arc-input !w-auto !py-1.5 !text-xs">
                        <option value="">Semua versi</option>
                        @foreach($freeVersions ?? [] as $ver)
                            <option value="{{ $ver }}" {{ ($freeVersionFilter ?? '') === $ver ? 'selected' : '' }}>v{{ $ver }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs">Filter</button>
                    @if($hasFreeFilters)
                        <a href="{{ route('admin.licenses', ['tab' => 'free']) }}" class="arc-btn-ghost !py-1.5 !px-2.5 !text-xs">Reset</a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                <table class="arc-table">
                    <thead>
                        <tr>
                            <th>Domain & lingkungan</th>
                            <th>Versi stack</th>
                            <th>Konfigurasi bahasa & AI</th>
                            <th>Status & aktivitas</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($freeInstallations as $inst)
                            @php
                                $statusBadgeClass = match ($inst->status) {
                                    \App\Models\FreeInstallation::STATUS_ACTIVE => 'arc-badge-ok',
                                    \App\Models\FreeInstallation::STATUS_UPGRADED => 'arc-badge-accent',
                                    default => '',
                                };
                            @endphp
                            <tr class="align-top">
                                <td class="text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-mono-clean font-medium text-slate-900 dark:text-white">{{ $inst->domain }}</span>
                                        <span class="arc-badge {{ $inst->is_local ? 'arc-badge-accent' : '' }} !text-[10px] !py-0">
                                            {{ $inst->is_local ? 'Lokal' : 'Produksi' }}
                                        </span>
                                        <span class="arc-badge !text-[10px] !py-0">
                                            {{ strtoupper((string) $inst->edition) }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500 font-mono-clean mt-1">
                                        #{{ substr((string) $inst->site_hash, 0, 12) }}
                                    </div>
                                </td>
                                <td class="text-xs text-slate-700 dark:text-slate-300 tabular-nums font-normal">
                                    <div class="font-medium text-slate-900 dark:text-white">MultiBasa v{{ $inst->plugin_version }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        WP {{ $inst->wp_version ?: '-' }} · PHP {{ $inst->php_version ?: '-' }}
                                    </div>
                                </td>
                                <td class="text-xs text-slate-700 dark:text-slate-300 font-normal">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="arc-badge">{{ $inst->ai_provider ?: 'belum diset' }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 tabular-nums">
                                        {{ $inst->default_locale ?: '-' }} · {{ (int) $inst->target_locales_count }} bahasa target
                                    </div>
                                </td>
                                <td class="text-xs font-normal">
                                    <span class="arc-badge {{ $statusBadgeClass }}">
                                        {{ $inst->status }}
                                    </span>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums mt-1.5">
                                        Pertama: {{ $inst->first_seen_at?->format('d M Y') ?? '-' }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                        Ping: {{ $inst->last_seen_at?->format('d M Y H:i') ?? '-' }}
                                    </div>
                                </td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('admin.licenses.free.delete', ['freeInstallation' => $inst->id]) }}" class="inline" onsubmit="return confirm('Hapus permanen record instalasi {{ $inst->domain }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 px-4 text-center text-slate-500 dark:text-slate-400 font-normal text-xs">
                                    Belum ada situs Free yang mengaktifkan Opt-In diagnostik atau cocok dengan filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($freeInstallations->hasPages())
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800">{{ $freeInstallations->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
