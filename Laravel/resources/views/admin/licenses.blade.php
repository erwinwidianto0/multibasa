@extends('layouts.admin')

@section('title', 'Manajemen Lisensi: MultiBasa Admin')
@section('page_title', 'Lisensi & Aktivasi')

@section('admin_content')
{{-- Issue License Form Bento Card --}}
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div>
        <h1 class="text-base font-medium text-slate-900">Terbitkan lisensi manual</h1>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">Menerbitkan lisensi langsung untuk kebutuhan agensi, mitra, atau pengujian internal.</p>
    </div>

    <form method="POST" action="{{ route('admin.licenses.issue') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Nama pemilik</label>
            <input type="text" name="customer_name" required placeholder="Nama lengkap klien" class="arc-input">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Email pemilik</label>
            <input type="email" name="customer_email" required placeholder="klien@perusahaan.com" class="arc-input">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Paket lisensi</label>
            <select name="plan_id" id="admin-issue-plan" class="arc-input">
                @foreach($plans as $plan)
                    <option value="{{ $plan->id }}" data-lifetime="{{ $plan->isLifetime() ? '1' : '0' }}">
                        {{ $plan->name }} ({{ $plan->isUnlimited() ? 'Unlimited' : $plan->max_activations.' domain' }} · {{ $plan->isLifetime() ? 'Lifetime' : 'Tahunan' }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Durasi hari (0 = Lifetime)</label>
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
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 pb-4">
        <div>
            <h2 class="text-base font-medium text-slate-900">Daftar lisensi dan domain teraktivasi</h2>
            <p class="text-xs text-slate-500 mt-0.5 font-normal">Pantau kuota aktif dan seluruh instalasi WordPress yang terhubung.</p>
        </div>

        <form method="GET" action="{{ route('admin.licenses') }}" class="flex flex-wrap items-center gap-2">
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

    <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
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
                            <code class="font-mono-clean font-medium text-xs text-slate-900 bg-slate-100 px-2 py-0.5 rounded border border-slate-200/70">{{ $lic->license_key }}</code>
                            <div class="text-[11px] text-slate-500 mt-1.5 tabular-nums font-normal">
                                Berlaku: {{ $lic->expires_at ? $lic->expires_at->format('d M Y') : 'Seumur hidup (Lifetime)' }}
                            </div>
                        </td>
                        <td class="text-xs font-normal">
                            <div class="font-medium text-slate-900">{{ $lic->user?->name }}</div>
                            <div class="text-slate-500">{{ $lic->user?->email }}</div>
                            <div class="mt-1"><span class="arc-badge">{{ $lic->plan?->name }}</span></div>
                        </td>
                        <td class="text-xs space-y-2 font-normal">
                            <div class="flex flex-wrap items-center gap-1.5 tabular-nums">
                                <span class="font-medium text-slate-900">
                                    {{ $activeCount }} / {{ $lic->isUnlimited() ? 'Unlimited' : $lic->max_activations }}
                                </span>
                                <span class="text-[11px] text-slate-500">domain terhubung</span>
                            </div>

                            @if($lic->activeActivations->isEmpty())
                                <div class="text-[11px] text-slate-400">Belum ada situs WordPress aktif.</div>
                            @else
                                <div class="space-y-1.5">
                                    @foreach($lic->activeActivations as $act)
                                        <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border border-slate-200/80 bg-slate-50/70">
                                            <div>
                                                <span class="font-mono-clean font-medium text-slate-900 text-xs">{{ $act->domain }}</span>
                                                <span class="arc-badge {{ $act->is_local ? 'arc-badge-accent' : '' }} !text-[10px] !py-0 ml-1">
                                                    {{ $act->is_local ? 'Lokal' : 'Produksi' }}
                                                </span>
                                                <div class="text-[11px] text-slate-500 tabular-nums mt-0.5">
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
                        <td colspan="5" class="py-8 px-4 text-center text-slate-500 font-normal text-xs">
                            Tidak ada lisensi yang sesuai kriteria pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($licenses->hasPages())
        <div class="pt-3 border-t border-slate-100">{{ $licenses->links() }}</div>
    @endif
</div>
@endsection
