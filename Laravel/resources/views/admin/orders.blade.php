@extends('layouts.admin')

@section('title', 'Order & Verifikasi Transfer: MultiBasa Admin')
@section('page_title', 'Order & Verifikasi')

@section('admin_content')
<div class="arc-bento-card p-6 bg-white space-y-5">
    {{-- Top Filter Bar --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 pb-5">
        <div>
            <h1 class="text-lg font-medium text-slate-900">Daftar order dan verifikasi transfer manual</h1>
            <p class="text-xs text-slate-500 font-normal mt-0.5">Pantau pembayaran Midtrans otomatis maupun bukti transfer manual dari penyimpanan privat.</p>
        </div>
        <form method="GET" action="{{ route('admin.orders') }}" class="flex flex-wrap items-center gap-2">
            <select name="gateway" class="arc-input !w-auto !py-1.5 text-xs">
                <option value="">Semua metode</option>
                <option value="midtrans" {{ $gatewayFilter === 'midtrans' ? 'selected' : '' }}>Midtrans</option>
                <option value="manual_bank" {{ $gatewayFilter === 'manual_bank' ? 'selected' : '' }}>Manual bank</option>
            </select>
            <select name="status" class="arc-input !w-auto !py-1.5 text-xs">
                <option value="">Semua status</option>
                <option value="awaiting_verification" {{ $statusFilter === 'awaiting_verification' ? 'selected' : '' }}>Menunggu verifikasi</option>
                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="paid" {{ $statusFilter === 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Rejected</option>
                <option value="expired" {{ $statusFilter === 'expired' ? 'selected' : '' }}>Expired</option>
                <option value="refunded" {{ $statusFilter === 'refunded' ? 'selected' : '' }}>Refunded</option>
            </select>
            <button type="submit" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs">Filter</button>
        </form>
    </div>

    {{-- Orders List --}}
    <div class="space-y-3.5">
        @forelse($orders as $ord)
            <div class="border border-slate-200/80 rounded-xl p-4 sm:p-5 bg-white space-y-3.5 transition-colors hover:border-slate-300">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono-clean font-medium text-slate-900 text-sm">{{ $ord->order_number }}</span>
                            <span class="arc-badge {{ $ord->status === 'paid' ? 'arc-badge-ok' : (in_array($ord->status, ['rejected', 'expired', 'refunded'], true) ? 'arc-badge-err' : 'arc-badge-warn') }}">
                                {{ $ord->status }}
                            </span>
                            <span class="arc-badge text-[11px]">{{ $ord->gateway === 'midtrans' ? 'Midtrans' : 'Transfer manual' }}</span>
                        </div>
                        <div class="text-xs text-slate-600 font-normal">
                            {{ $ord->customer_name }} · {{ $ord->customer_email }} · Paket <strong class="font-medium text-slate-900">{{ $ord->plan?->name }}</strong>
                            @if($ord->bankAccount)
                                · Rekening: {{ $ord->bankAccount->bank_name }} ({{ $ord->bankAccount->account_number }})
                            @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="font-medium text-teal-800 text-base tabular-nums">{{ $ord->formattedPayableIdr() }}</div>
                        @if($ord->unique_code > 0)
                            <div class="text-xs text-slate-500 tabular-nums font-normal">Kode unik: {{ $ord->unique_code }}</div>
                        @endif
                    </div>
                </div>

                @if($ord->license)
                    <div class="text-xs bg-teal-50/70 border border-teal-200/80 rounded-lg px-3.5 py-2 font-normal flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-teal-900 font-medium">License Key:</span>
                            <code class="font-mono-clean font-medium text-slate-900 bg-white px-2 py-0.5 rounded border border-teal-200/60 ml-1">{{ $ord->license->license_key }}</code>
                        </div>
                        <span class="text-slate-500 text-[11px] tabular-nums">Masa berlaku: {{ $ord->license->expires_at ? $ord->license->expires_at->format('d M Y') : 'Lifetime' }}</span>
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($ord->payment_proof_path)
                            <a href="{{ route('admin.orders.proof', ['order' => $ord->id]) }}" target="_blank" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>Lihat bukti transfer (privat)</span>
                            </a>
                        @endif
                        @if(!in_array($ord->status, ['paid', 'refunded'], true))
                            <form method="POST" action="{{ route('admin.orders.approve', ['order' => $ord->id]) }}" class="inline" onsubmit="return confirm('Setujui order {{ $ord->order_number }} dan terbitkan lisensi?');">
                                @csrf
                                <button type="submit" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs shadow-xs">Setujui dan terbitkan lisensi</button>
                            </form>
                            <button type="button" class="arc-btn-danger !py-1.5 !px-3 !text-xs" onclick="openRejectModal({{ $ord->id }}, '{{ $ord->order_number }}')">
                                Tolak bukti
                            </button>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500 tabular-nums font-normal">
                        Dibuat: {{ $ord->created_at?->format('d M Y H:i') }} WIB
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center text-slate-500 font-normal text-sm bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
                Tidak ada order yang sesuai kriteria filter saat ini.
            </div>
        @endforelse
    </div>

    @if($orders->hasPages())
        <div class="pt-4 border-t border-slate-100">{{ $orders->links() }}</div>
    @endif
</div>

{{-- Reject Proof Modal (Arc Dialog Animation) --}}
<div id="reject-modal" class="fixed inset-0 bg-slate-950/40 backdrop-blur-xs flex items-center justify-center p-4 z-50 hidden" onclick="if(event.target === this) closeRejectModal();">
    <div class="arc-card arc-dialog-panel max-w-md w-full p-6 space-y-4 bg-white shadow-xl border border-slate-200/90 rounded-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-medium text-slate-900">Tolak bukti transfer</h3>
            <button type="button" class="text-slate-400 hover:text-slate-600 p-1" onclick="closeRejectModal()" aria-label="Tutup dialog">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <p class="text-xs text-slate-500 font-normal" id="reject-modal-order-text">Masukkan alasan penolakan agar pembeli dapat mengunggah bukti yang benar.</p>
        <form method="POST" id="reject-form" action="" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Alasan penolakan</label>
                <textarea name="rejection_reason" required rows="3" class="arc-input" placeholder="Contoh: Nominal transfer kurang, bukti buram, atau rekening pengirim tidak cocok."></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs" onclick="closeRejectModal()">Batal</button>
                <button type="submit" class="arc-btn-danger !py-1.5 !px-3.5 !text-xs">Tolak dan minta unggah ulang</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRejectModal(orderId, orderNumber) {
        const modal = document.getElementById('reject-modal');
        const form = document.getElementById('reject-form');
        const desc = document.getElementById('reject-modal-order-text');
        if (!modal || !form) return;
        form.action = "{{ url('admin/orders') }}/" + orderId + "/reject";
        if (desc) desc.textContent = "Alasan penolakan untuk order " + orderNumber + ":";
        modal.classList.remove('hidden');
        modal.classList.add('arc-dialog-backdrop');
    }
    function closeRejectModal() {
        const modal = document.getElementById('reject-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('arc-dialog-backdrop');
        }
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeRejectModal();
    });
</script>
@endsection
