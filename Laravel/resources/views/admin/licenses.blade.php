@extends('layouts.admin')

@section('title', 'Manajemen Lisensi — MultiBasa Admin')

@section('admin_content')
<div class="ui-card p-6">
    <h1 class="text-lg font-bold text-slate-900">Terbitkan Lisensi Manual</h1>
    <p class="text-xs text-slate-500 mt-0.5">Untuk klien agensi, kompensasi, atau pengujian internal.</p>

    <form method="POST" action="{{ route('admin.licenses.issue') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pemilik</label>
            <input type="text" name="customer_name" required class="ui-input">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Pemilik</label>
            <input type="email" name="customer_email" required class="ui-input">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Paket</label>
            <select name="plan_id" id="admin-issue-plan" class="ui-input">
                @foreach($plans as $plan)
                    <option value="{{ $plan->id }}" data-lifetime="{{ $plan->isLifetime() ? '1' : '0' }}">
                        {{ $plan->name }} ({{ $plan->isUnlimited() ? 'Unlimited' : $plan->max_activations.' domain' }} · {{ $plan->isLifetime() ? 'Lifetime' : 'Tahunan' }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Durasi Hari (0 = Lifetime)</label>
            <input type="number" name="expires_days" id="admin-issue-days" value="365" min="0" class="ui-input tabular-nums">
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="ui-btn-primary">Buat License Key Baru</button>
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

<div class="ui-card p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">Daftar Lisensi &amp; Domain Teraktivasi</h2>
            <p class="text-xs text-slate-500 mt-0.5">Menampilkan kuota aktif dan seluruh domain WordPress yang sedang terhubung (termasuk localhost maupun domain produksi).</p>
        </div>

        <form method="GET" action="{{ route('admin.licenses') }}" class="flex flex-wrap items-center gap-2">
            <input type="search" name="q" value="{{ $search ?? '' }}" placeholder="Cari key, email, domain..." class="ui-input !w-48 sm:!w-56 !py-1.5 !text-xs">
            <select name="status" class="ui-input !w-auto !py-1.5 !text-xs">
                <option value="">Semua Status</option>
                <option value="active" {{ ($statusFilter ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="expired" {{ ($statusFilter ?? '') === 'expired' ? 'selected' : '' }}>Expired</option>
                <option value="revoked" {{ ($statusFilter ?? '') === 'revoked' ? 'selected' : '' }}>Revoked</option>
            </select>
            <select name="plan_id" class="ui-input !w-auto !py-1.5 !text-xs">
                <option value="0">Semua Paket</option>
                @foreach($plans as $plan)
                    <option value="{{ $plan->id }}" {{ (int) ($planFilter ?? 0) === (int) $plan->id ? 'selected' : '' }}>{{ $plan->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="ui-btn-secondary !py-1.5 !px-3 !text-xs">Cari</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <th class="py-2.5 px-3">License Key</th>
                    <th class="py-2.5 px-3">Pemilik &amp; Paket</th>
                    <th class="py-2.5 px-3">Kuota &amp; Domain Aktif</th>
                    <th class="py-2.5 px-3">Status</th>
                    <th class="py-2.5 px-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($licenses as $lic)
                    @php
                        $activeCount = $lic->activeActivations->count();
                    @endphp
                    <tr class="align-top">
                        <td class="py-3 px-3">
                            <code class="font-mono-clean font-semibold text-xs text-slate-900">{{ $lic->license_key }}</code>
                            <div class="text-[11px] text-slate-500 mt-1 tabular-nums">
                                Exp: {{ $lic->expires_at ? $lic->expires_at->format('d M Y') : 'Lifetime' }}
                            </div>
                        </td>
                        <td class="py-3 px-3 text-xs">
                            <div class="font-semibold text-slate-900">{{ $lic->user?->name }}</div>
                            <div class="text-slate-500">{{ $lic->user?->email }}</div>
                            <div class="mt-1"><span class="ui-badge">{{ $lic->plan?->name }}</span></div>
                        </td>
                        <td class="py-3 px-3 text-xs space-y-2">
                            <div class="flex flex-wrap items-center gap-1.5 tabular-nums">
                                <span class="font-semibold text-slate-900">
                                    {{ $activeCount }} / {{ $lic->isUnlimited() ? 'Unlimited' : $lic->max_activations }}
                                </span>
                                <span class="text-[11px] text-slate-500">domain aktif</span>
                            </div>

                            @if($lic->activeActivations->isEmpty())
                                <div class="text-[11px] text-slate-500">Belum ada situs WordPress aktif.</div>
                            @else
                                <div class="space-y-1.5">
                                    @foreach($lic->activeActivations as $act)
                                        <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 rounded-md border border-slate-200 bg-slate-50">
                                            <div>
                                                <span class="font-mono-clean font-semibold text-slate-900">{{ $act->domain }}</span>
                                                <span class="ui-badge {{ $act->is_local ? 'ui-badge-accent' : '' }} !text-[10px] !py-0 ml-1">
                                                    {{ $act->is_local ? 'Lokal' : 'Produksi' }}
                                                </span>
                                                <div class="text-[11px] text-slate-500 tabular-nums mt-0.5">
                                                    v{{ $act->plugin_version }} · WP {{ $act->wp_version ?? '-' }} · Terakhir: {{ $act->last_seen_at?->format('d M H:i') ?? '-' }}
                                                </div>
                                            </div>
                                            <form method="POST" action="{{ route('admin.activations.revoke', ['activation' => $act->id]) }}" class="inline" onsubmit="return confirm('Lepas aktivasi domain {{ $act->domain }}?');">
                                                @csrf
                                                <button type="submit" class="ui-btn-danger !py-0.5 !px-2 !text-xs">Lepas</button>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="py-3 px-3">
                            <span class="ui-badge {{ $lic->isUsable() ? 'ui-badge-ok' : 'ui-badge-err' }}">
                                {{ $lic->isRevoked() ? 'revoked' : ($lic->isExpired() ? 'expired' : 'active') }}
                            </span>
                        </td>
                        <td class="py-3 px-3 text-right space-y-2">
                            <form method="POST" action="{{ route('admin.licenses.status', ['license' => $lic->id]) }}" class="inline" onsubmit="return confirm('Ubah status lisensi {{ $lic->license_key }}?');">
                                @csrf
                                <input type="hidden" name="status" value="{{ $lic->status === 'active' ? 'revoked' : 'active' }}">
                                <button type="submit" class="ui-btn-secondary !py-1 !px-2.5 !text-xs">
                                    {{ $lic->status === 'active' ? 'Cabut' : 'Aktifkan' }}
                                </button>
                            </form>

                            <details class="text-left inline-block">
                                <summary class="cursor-pointer text-[11px] font-semibold text-teal-700 hover:underline text-right">Edit Kuota/Exp</summary>
                                <form method="POST" action="{{ route('admin.licenses.update', ['license' => $lic->id]) }}" class="mt-2 p-2.5 rounded-lg border border-slate-200 bg-slate-50 space-y-2 w-48">
                                    @csrf
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700">Maks Domain (0=Unl.)</label>
                                        <input type="number" name="max_activations" min="0" max="9999" value="{{ (int) $lic->max_activations }}" class="ui-input !py-1 !text-xs tabular-nums">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700">Exp (Kosong=Lifetime)</label>
                                        <input type="date" name="expires_at" value="{{ $lic->expires_at?->format('Y-m-d') ?? '' }}" class="ui-input !py-1 !text-xs tabular-nums">
                                    </div>
                                    <button type="submit" class="ui-btn-primary !py-1 !px-2.5 !text-xs w-full">Simpan</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-5 px-3 text-center text-slate-500">Belum ada lisensi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $licenses->links() }}</div>
</div>
@endsection
