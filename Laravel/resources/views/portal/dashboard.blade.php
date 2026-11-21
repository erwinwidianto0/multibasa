@extends('layouts.app')

@section('title', 'Customer Portal — MultiBasa')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Customer Portal</h1>
            <p class="text-sm text-slate-600 mt-0.5">Masuk sebagai {{ $user->name }} ({{ $user->email }})</p>
        </div>
        <a href="{{ route('home') }}#harga" class="ui-btn-secondary !py-2 !px-4 !text-xs">Tambah / Upgrade Paket</a>
    </div>

    {{-- Active Licenses --}}
    <section class="space-y-4">
        <h2 class="text-base font-semibold text-slate-900">Lisensi MultiBasa Pro Anda</h2>

        @if($licenses->isEmpty())
            <div class="ui-card p-6 text-sm text-slate-600">
                Belum ada lisensi aktif pada akun ini. Pilih paket di <a href="{{ route('home') }}#harga" class="text-teal-700 font-semibold hover:underline">halaman harga</a> untuk memulai.
            </div>
        @else
            @foreach($licenses as $license)
                @php
                    $usedProd = $license->activeActivations->where('is_local', false)->count();
                    $usedLocal = $license->activeActivations->where('is_local', true)->count();
                    $maxAct = $license->isUnlimited() ? 0 : (int) $license->max_activations;
                    $pct = $maxAct > 0 ? min(100, (int) round(($usedProd / $maxAct) * 100)) : 0;
                @endphp
                <div class="ui-card p-6 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-900">Paket {{ $license->plan?->name ?? 'Pro' }}</span>
                                <span class="ui-badge {{ $license->isUsable() ? 'ui-badge-ok' : 'ui-badge-err' }}">
                                    {{ $license->isUsable() ? 'Aktif' : ucfirst($license->status) }}
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <code class="font-mono-clean text-base font-bold bg-slate-100 px-3 py-1 rounded-md text-slate-900" id="key-{{ $license->id }}">{{ $license->license_key }}</code>
                                <button type="button" class="ui-btn-secondary !py-1 !px-2.5 !text-xs" onclick="navigator.clipboard?.writeText(document.getElementById('key-{{ $license->id }}').textContent)">Salin Key</button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if($license->isUsable() && $latestRelease)
                                <a href="{{ route('portal.licenses.download', ['license' => $license->id]) }}" class="ui-btn-primary !py-2 !px-4 !text-xs">
                                    Unduh MultiBasa Pro v{{ $latestRelease->version }} (.zip)
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-center text-sm">
                        <div>
                            <div class="flex items-center justify-between text-xs text-slate-600 tabular-nums">
                                <span>
                                    Kuota Domain Produksi: <strong class="text-slate-900">{{ $usedProd }} / {{ $license->isUnlimited() ? 'Unlimited' : $maxAct }}</strong>
                                    @if($usedLocal > 0)
                                        <span class="text-teal-700 font-semibold ml-1">(+ {{ $usedLocal }} lokal/staging)</span>
                                    @endif
                                </span>
                                <span class="text-teal-700">localhost &amp; staging gratis</span>
                            </div>
                            @if(! $license->isUnlimited())
                                <div class="h-2 bg-slate-100 rounded-full overflow-hidden mt-2">
                                    <div class="h-full bg-teal-700" style="width: {{ $pct }}%"></div>
                                </div>
                            @endif
                        </div>
                        <div class="text-xs text-slate-600 md:text-right">
                            Masa berlaku:
                            <strong class="text-slate-900 tabular-nums">
                                {{ $license->expires_at ? $license->expires_at->format('d M Y') : 'Seumur Hidup (Lifetime)' }}
                            </strong>
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Domain Teraktivasi</div>
                        @if($license->activeActivations->isEmpty())
                            <p class="text-xs text-slate-500">Belum ada situs WordPress yang mengaktifkan lisensi ini.</p>
                        @else
                            <div class="overflow-x-auto border border-slate-200 rounded-lg">
                                <table class="w-full text-xs text-left border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500">
                                            <th class="py-2 px-3">Domain</th>
                                            <th class="py-2 px-3">Lingkungan</th>
                                            <th class="py-2 px-3">Versi Plugin</th>
                                            <th class="py-2 px-3">Terakhir Terhubung</th>
                                            <th class="py-2 px-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200">
                                        @foreach($license->activeActivations as $act)
                                            <tr>
                                                <td class="py-2.5 px-3 font-mono-clean font-medium text-slate-900">{{ $act->domain }}</td>
                                                <td class="py-2.5 px-3">
                                                    <span class="ui-badge {{ $act->is_local ? 'ui-badge-accent' : '' }}">
                                                        {{ $act->is_local ? 'Lokal / Staging (Gratis)' : 'Produksi' }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-3 font-mono-clean">v{{ $act->plugin_version }}</td>
                                                <td class="py-2.5 px-3 text-slate-500 tabular-nums">{{ $act->last_seen_at?->format('d M Y H:i') ?? '-' }}</td>
                                                <td class="py-2.5 px-3 text-right">
                                                    <form method="POST" action="{{ route('portal.activations.revoke', ['activation' => $act->id]) }}" class="inline">
                                                        @csrf
                                                        <button type="submit" class="ui-btn-danger !py-1 !px-2.5 !text-xs">Lepas Domain</button>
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
    </section>

    {{-- Order & Invoice History --}}
    <section class="space-y-3">
        <h2 class="text-base font-semibold text-slate-900">Riwayat Order &amp; Invoice</h2>
        <div class="ui-card overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">Order</th>
                        <th class="py-3 px-4">Paket</th>
                        <th class="py-3 px-4">Metode</th>
                        <th class="py-3 px-4">Total</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($orders as $ord)
                        <tr>
                            <td class="py-3 px-4 font-mono-clean font-medium text-slate-900">{{ $ord->order_number }}</td>
                            <td class="py-3 px-4">{{ $ord->plan?->name }}</td>
                            <td class="py-3 px-4 text-xs text-slate-600">{{ $ord->gateway === 'midtrans' ? 'Midtrans' : 'Transfer Manual' }}</td>
                            <td class="py-3 px-4 tabular-nums font-semibold">{{ $ord->formattedPayableIdr() }}</td>
                            <td class="py-3 px-4">
                                <span class="ui-badge {{ $ord->status === 'paid' ? 'ui-badge-ok' : ($ord->status === 'rejected' ? 'ui-badge-err' : 'ui-badge-warn') }}">
                                    {{ $ord->status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right space-x-2">
                                <a href="{{ route('orders.show', ['orderNumber' => $ord->order_number]) }}" class="text-teal-700 font-semibold text-xs hover:underline">
                                    {{ $ord->status === 'rejected' ? 'Unggah Ulang Bukti' : 'Detail' }}
                                </a>
                                @if($ord->status === 'paid')
                                    <a href="{{ route('portal.orders.invoice', ['order' => $ord->id]) }}" class="text-slate-700 font-semibold text-xs hover:underline">Invoice</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 px-4 text-center text-slate-500">Belum ada riwayat pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
