@extends('layouts.app')

@section('title', 'Order '.$order->order_number.' — MultiBasa')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-5">
    <div class="ui-card p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
            <div>
                <div class="text-xs text-slate-500">Nomor Pesanan</div>
                <h1 class="text-xl font-bold font-mono-clean text-slate-900">{{ $order->order_number }}</h1>
            </div>
            @php
                $badgeClass = match ($order->status) {
                    'paid' => 'ui-badge-ok',
                    'awaiting_verification', 'pending' => 'ui-badge-warn',
                    'rejected', 'expired', 'refunded' => 'ui-badge-err',
                    default => '',
                };
                $statusLabel = match ($order->status) {
                    'paid' => 'Lunas · Lisensi Aktif',
                    'awaiting_verification' => 'Menunggu Verifikasi Admin',
                    'pending' => 'Menunggu Pembayaran',
                    'rejected' => 'Bukti Ditolak — Unggah Ulang',
                    'expired' => 'Kedaluwarsa',
                    'refunded' => 'Dana Dikembalikan',
                    default => $order->status,
                };
            @endphp
            <span class="ui-badge {{ $badgeClass }}">{{ $statusLabel }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 py-4 border-b border-slate-200 text-sm">
            <div>
                <div class="text-xs text-slate-500">Paket</div>
                <div class="font-semibold text-slate-900 mt-0.5">MultiBasa Pro — {{ $order->plan?->name }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Metode</div>
                <div class="font-semibold text-slate-900 mt-0.5">
                    {{ $order->gateway === 'midtrans' ? 'Midtrans (Otomatis)' : 'Manual Bank Transfer' }}
                </div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Nominal Pembayaran</div>
                <div class="font-bold text-teal-800 tabular-nums text-base mt-0.5">{{ $order->formattedPayableIdr() }}</div>
            </div>
        </div>

        @php $lic = $effectiveLicense ?? $order->license; @endphp
        @if($order->status === 'paid' && $lic)
            <div class="mt-5 p-5 rounded-xl bg-teal-50 border border-teal-200 space-y-3">
                <div class="text-xs font-semibold uppercase tracking-wider text-teal-800">Lisensi MultiBasa Pro Anda Aktif</div>
                @if(!empty($canViewFullKey))
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <code class="font-mono-clean text-lg font-bold text-slate-900" id="issued-key">{{ $lic->license_key }}</code>
                        <button type="button" class="ui-btn-secondary !py-1.5 !px-3 !text-xs" onclick="window.mlbsCopyText(this, document.getElementById('issued-key').textContent)">Salin Key</button>
                    </div>
                @else
                    <div class="space-y-1.5">
                        <code class="font-mono-clean text-base font-bold text-slate-900">{{ $maskedLicenseKey }}</code>
                        <p class="text-xs text-teal-900">Demi keamanan lisensi Anda, License Key penuh dikirim ke email pembelian dan dapat diakses setelah masuk ke Customer Portal.</p>
                    </div>
                @endif
                <div class="pt-1 flex flex-wrap gap-3">
                    <a href="{{ route('dashboard') }}" class="ui-btn-primary">Buka Customer Portal &amp; Unduh Pro .zip</a>
                </div>
            </div>
        @elseif($order->gateway === 'midtrans')
            <div class="mt-5 space-y-3">
                <p class="text-sm text-slate-600">
                    Selesaikan pembayaran melalui Midtrans (QRIS, Virtual Account, atau E-Wallet). Status pesanan dan License Key akan aktif otomatis setelah webhook Midtrans terverifikasi.
                </p>
                @if($order->snap_token && $midtransClientKey)
                    <button type="button" id="pay-midtrans-btn" class="ui-btn-primary">Bayar Sekarang via Midtrans</button>
                    <script src="{{ $midtransSnapJsUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
                    <script>
                        document.getElementById('pay-midtrans-btn')?.addEventListener('click', function () {
                            if (window.snap) {
                                window.snap.pay(@json($order->snap_token), {
                                    onSuccess: function () { window.location.reload(); },
                                    onPending: function () { window.location.reload(); },
                                    onError: function () { alert('Pembayaran belum berhasil. Silakan coba lagi.'); }
                                });
                            }
                        });
                    </script>
                @elseif($order->payment_url)
                    <a href="{{ $order->payment_url }}" class="ui-btn-primary">Lanjut ke Halaman Pembayaran Midtrans</a>
                @else
                    <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-sm">
                        Mode pengembangan lokal: kunci Midtrans belum diisi di <code class="font-mono-clean">.env</code>. Pembayaran dapat disimulasikan melalui webhook <code class="font-mono-clean">POST /api/v1/webhooks/midtrans</code> atau beralih ke Manual Bank Transfer.
                    </div>
                @endif
            </div>
        @else
            {{-- Manual Bank Transfer Instructions + Proof Upload --}}
            <div class="mt-5 space-y-5">
                @if($order->status === 'rejected' && $order->rejection_reason)
                    <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
                        <strong>Alasan Penolakan Admin:</strong> {{ $order->rejection_reason }}
                    </div>
                @endif

                <div class="p-5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Instruksi Transfer Bank</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <div class="text-xs text-slate-500">Bank Tujuan</div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $order->bankAccount?->bank_name ?? 'Bank' }}</div>
                            <div class="text-xs text-slate-600">a.n. {{ $order->bankAccount?->account_holder }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500">Nomor Rekening</div>
                            <div class="flex items-center gap-2 mt-0.5">
                                <code class="font-mono-clean font-bold text-slate-900 text-base" id="bank-acc">{{ $order->bankAccount?->account_number }}</code>
                                <button type="button" class="ui-btn-secondary !py-1 !px-2 !text-xs" onclick="window.mlbsCopyText(this, document.getElementById('bank-acc').textContent)">Salin</button>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-xs text-slate-500 tabular-nums">Nominal Transfer Persis (Termasuk Kode Unik {{ $order->unique_code }})</div>
                            @php
                                $formatted = number_format((int) $order->payable_amount_idr, 0, ',', '.');
                                $prefix = substr($formatted, 0, -3);
                                $last3 = substr($formatted, -3);
                            @endphp
                            <div class="text-2xl font-bold tabular-nums text-slate-900 mt-0.5">
                                Rp {{ $prefix }}<span class="bg-teal-100 text-teal-900 px-1 rounded">{{ $last3 }}</span>
                            </div>
                        </div>
                        <button type="button" class="ui-btn-secondary !py-1.5 !px-3 !text-xs tabular-nums" onclick="window.mlbsCopyText(this, '{{ (int) $order->payable_amount_idr }}')">
                            Salin Nominal ({{ (int) $order->payable_amount_idr }})
                        </button>
                    </div>
                </div>

                @if(!empty($canUploadProof))
                    <form method="POST" action="{{ route('orders.upload-proof', ['orderNumber' => $order->order_number]) }}" enctype="multipart/form-data" class="p-5 rounded-xl border border-slate-200 bg-white space-y-3">
                        @csrf
                        <h2 class="text-sm font-semibold text-slate-900">
                            {{ $order->status === 'awaiting_verification' ? 'Bukti Transfer Terkirim (Unggah Ulang Jika Perlu)' : 'Unggah Bukti Transfer' }}
                        </h2>
                        <p class="text-xs text-slate-600">Format yang diterima: JPG, PNG, WebP, atau PDF (maksimal 3 MB). Berkas disimpan di penyimpanan privat khusus admin.</p>
                        <input type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="ui-input">
                        <button type="submit" class="ui-btn-primary">Kirim Bukti Transfer</button>
                    </form>
                @endif
            </div>
        @endif

        @if(!empty($whatsappSupport))
            <div class="mt-5 pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
                <span>Butuh bantuan verifikasi atau kendala pembayaran untuk pesanan <code class="font-mono-clean font-semibold">{{ $order->order_number }}</code>?</span>
                <a href="https://wa.me/{{ $whatsappSupport }}?text={{ urlencode('Halo Admin MultiBasa, mohon bantuan terkait pesanan '.$order->order_number) }}"
                   target="_blank" rel="noopener noreferrer" class="ui-btn-secondary !py-1.5 !px-3 !text-xs">
                    Hubungi WhatsApp Support
                </a>
            </div>
        @endif
    </div>
</div>
@endsection
