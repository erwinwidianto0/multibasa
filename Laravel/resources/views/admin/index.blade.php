@extends('layouts.admin')

@section('title', 'Ringkasan Admin — MultiBasa')

@section('admin_content')
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="ui-card p-5">
        <div class="text-xs font-medium text-slate-500">Total Pendapatan Lunas</div>
        <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1.5">Rp {{ number_format($stats['revenue_idr'], 0, ',', '.') }}</div>
        <div class="text-xs text-slate-500 mt-1 tabular-nums">{{ $stats['paid_orders'] }} order lunas</div>
    </div>
    <div class="ui-card p-5">
        <div class="text-xs font-medium text-slate-500">Antrean Transfer Manual</div>
        <div class="text-2xl font-bold tabular-nums mt-1.5 {{ $stats['pending_manual'] > 0 ? 'text-amber-700' : 'text-slate-900' }}">{{ $stats['pending_manual'] }}</div>
        <div class="text-xs text-slate-500 mt-1">Menunggu verifikasi bukti</div>
    </div>
    <div class="ui-card p-5">
        <div class="text-xs font-medium text-slate-500">Lisensi Aktif</div>
        <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1.5">{{ $stats['active_licenses'] }}</div>
        <div class="text-xs text-slate-500 mt-1">MultiBasa Pro</div>
    </div>
    <div class="ui-card p-5">
        <div class="text-xs font-medium text-slate-500">Situs WordPress Aktif</div>
        <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1.5">{{ $stats['active_domains'] }}</div>
        <div class="text-xs text-slate-500 mt-1">Produksi + Staging</div>
    </div>
</div>

<div class="ui-card p-6">
    <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-3 mb-4">
        <div>
            <h1 class="text-base font-bold text-slate-900">Antrean Verifikasi Transfer Manual</h1>
            <p class="text-xs text-slate-500 mt-0.5">Periksa bukti transfer dari penyimpanan privat lalu klik Setujui untuk menerbitkan License Key otomatis.</p>
        </div>
        <a href="{{ route('admin.orders', ['status' => 'awaiting_verification']) }}" class="ui-btn-secondary !py-1.5 !px-3 !text-xs">Semua Order</a>
    </div>

    @if($pendingQueue->isEmpty())
        <p class="text-sm text-slate-500">Tidak ada bukti transfer yang menunggu verifikasi saat ini.</p>
    @else
        <div class="space-y-3">
            @foreach($pendingQueue as $ord)
                <div class="p-4 rounded-lg border border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-0.5 text-sm">
                        <div class="flex items-center gap-2">
                            <span class="font-mono-clean font-bold text-slate-900">{{ $ord->order_number }}</span>
                            <span class="ui-badge ui-badge-warn">Menunggu Verifikasi</span>
                        </div>
                        <div class="text-xs text-slate-600">
                            {{ $ord->customer_name }} ({{ $ord->customer_email }}) · {{ $ord->plan?->name }} · {{ $ord->bankAccount?->bank_name }}
                        </div>
                        <div class="text-sm font-bold text-teal-800 tabular-nums">
                            {{ $ord->formattedPayableIdr() }} <span class="text-xs font-normal text-slate-500 tabular-nums">(kode unik: {{ $ord->unique_code }})</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if($ord->payment_proof_path)
                            <a href="{{ route('admin.orders.proof', ['order' => $ord->id]) }}" target="_blank" class="ui-btn-secondary !py-1.5 !px-3 !text-xs">Lihat Bukti</a>
                        @endif
                        <form method="POST" action="{{ route('admin.orders.approve', ['order' => $ord->id]) }}" class="inline">
                            @csrf
                            <button type="submit" class="ui-btn-primary !py-1.5 !px-3 !text-xs">Approve &amp; Terbitkan Lisensi</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<div class="ui-card p-6">
    <h2 class="text-base font-bold text-slate-900 mb-3">Order Terbaru</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <th class="py-2.5 px-3">Order</th>
                    <th class="py-2.5 px-3">Pembeli</th>
                    <th class="py-2.5 px-3">Gateway</th>
                    <th class="py-2.5 px-3">Total</th>
                    <th class="py-2.5 px-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($recentOrders as $ord)
                    <tr>
                        <td class="py-2.5 px-3 font-mono-clean font-semibold">{{ $ord->order_number }}</td>
                        <td class="py-2.5 px-3 text-xs">{{ $ord->customer_name }}<div class="text-slate-500">{{ $ord->customer_email }}</div></td>
                        <td class="py-2.5 px-3 text-xs">{{ $ord->gateway === 'midtrans' ? 'Midtrans' : 'Transfer Manual' }}</td>
                        <td class="py-2.5 px-3 tabular-nums font-semibold">{{ $ord->formattedPayableIdr() }}</td>
                        <td class="py-2.5 px-3"><span class="ui-badge {{ $ord->status === 'paid' ? 'ui-badge-ok' : (in_array($ord->status, ['rejected', 'expired', 'refunded'], true) ? 'ui-badge-err' : 'ui-badge-warn') }}">{{ $ord->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-5 px-3 text-center text-slate-500">Belum ada order.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
