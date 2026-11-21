@extends('layouts.admin')

@section('title', 'Order & Verifikasi Transfer — MultiBasa Admin')

@section('admin_content')
<div class="ui-card p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Daftar Order &amp; Verifikasi Transfer Manual</h1>
            <p class="text-xs text-slate-500">Pantau pembayaran Midtrans otomatis maupun bukti transfer manual dari penyimpanan privat.</p>
        </div>
        <form method="GET" action="{{ route('admin.orders') }}" class="flex flex-wrap gap-2">
            <select name="gateway" class="ui-input !w-auto !py-1.5 text-xs">
                <option value="">Semua Metode</option>
                <option value="midtrans" {{ $gatewayFilter === 'midtrans' ? 'selected' : '' }}>Midtrans</option>
                <option value="manual_bank" {{ $gatewayFilter === 'manual_bank' ? 'selected' : '' }}>Manual Bank</option>
            </select>
            <select name="status" class="ui-input !w-auto !py-1.5 text-xs">
                <option value="">Semua Status</option>
                <option value="awaiting_verification" {{ $statusFilter === 'awaiting_verification' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="paid" {{ $statusFilter === 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Rejected</option>
                <option value="expired" {{ $statusFilter === 'expired' ? 'selected' : '' }}>Expired</option>
                <option value="refunded" {{ $statusFilter === 'refunded' ? 'selected' : '' }}>Refunded</option>
            </select>
            <button type="submit" class="ui-btn-secondary !py-1.5 !px-3 !text-xs">Filter</button>
        </form>
    </div>

    <div class="space-y-3">
        @forelse($orders as $ord)
            <div class="border border-slate-200 rounded-xl p-4 bg-white space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono-clean font-bold text-slate-900">{{ $ord->order_number }}</span>
                            <span class="ui-badge {{ $ord->status === 'paid' ? 'ui-badge-ok' : (in_array($ord->status, ['rejected', 'expired', 'refunded'], true) ? 'ui-badge-err' : 'ui-badge-warn') }}">
                                {{ $ord->status }}
                            </span>
                            <span class="ui-badge">{{ $ord->gateway === 'midtrans' ? 'Midtrans' : 'Transfer Manual' }}</span>
                        </div>
                        <div class="text-xs text-slate-600 mt-1">
                            {{ $ord->customer_name }} · {{ $ord->customer_email }} · Paket <strong>{{ $ord->plan?->name }}</strong>
                            @if($ord->bankAccount)
                                · {{ $ord->bankAccount->bank_name }} ({{ $ord->bankAccount->account_number }})
                            @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="font-bold text-teal-800 tabular-nums">{{ $ord->formattedPayableIdr() }}</div>
                        @if($ord->unique_code > 0)
                            <div class="text-xs text-slate-500 tabular-nums">Kode unik: {{ $ord->unique_code }}</div>
                        @endif
                    </div>
                </div>

                @if($ord->license)
                    <div class="text-xs bg-teal-50 border border-teal-200 rounded-lg px-3 py-2">
                        License Key: <code class="font-mono-clean font-bold text-slate-900">{{ $ord->license->license_key }}</code>
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($ord->payment_proof_path)
                            <a href="{{ route('admin.orders.proof', ['order' => $ord->id]) }}" target="_blank" class="ui-btn-secondary !py-1.5 !px-3 !text-xs">
                                Lihat Bukti Transfer (Privat)
                            </a>
                        @endif
                        @if(!in_array($ord->status, ['paid', 'refunded'], true))
                            <form method="POST" action="{{ route('admin.orders.approve', ['order' => $ord->id]) }}" class="inline" onsubmit="return confirm('Setujui order {{ $ord->order_number }} dan terbitkan lisensi?');">
                                @csrf
                                <button type="submit" class="ui-btn-primary !py-1.5 !px-3 !text-xs">Approve &amp; Terbitkan Lisensi</button>
                            </form>
                        @endif
                    </div>

                    @if($ord->gateway === 'manual_bank' && !in_array($ord->status, ['paid', 'refunded'], true))
                        <form method="POST" action="{{ route('admin.orders.reject', ['order' => $ord->id]) }}" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            @csrf
                            <input type="text" name="rejection_reason" required placeholder="Alasan penolakan..." class="ui-input w-full sm:!w-56 !py-1.5 !text-xs">
                            <button type="submit" class="ui-btn-danger !py-1.5 !px-3 !text-xs">Tolak</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">Belum ada data order yang cocok dengan filter.</p>
        @endforelse
    </div>

    <div>{{ $orders->links() }}</div>
</div>
@endsection
