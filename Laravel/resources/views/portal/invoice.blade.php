<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->order_number }}: MultiBasa</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/multibasa-logo.svg') }}">
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .arc-card { border: 1px solid #e2e8f0 !important; box-shadow: none !important; }
        }
    </style>
</head>
<body class="bg-slate-50/70 min-h-screen py-10 px-4 text-slate-900 selection:bg-teal-100 selection:text-teal-900">
<div class="max-w-2xl mx-auto space-y-4">
    {{-- Back Link & Print Bar --}}
    <div class="no-print flex items-center justify-between text-xs">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-slate-600 hover:text-slate-900 font-normal transition-colors">
            <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Kembali ke Customer Portal</span>
        </a>
        <button type="button" onclick="window.print()" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs shadow-xs">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
            </svg>
            <span>Cetak atau Simpan PDF</span>
        </button>
    </div>

    {{-- Invoice Paper Card --}}
    <div class="arc-card p-8 sm:p-10 space-y-7 bg-white shadow-xs">
        {{-- Header & Meta --}}
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200/80 pb-6">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-10 h-10 rounded-lg shrink-0" width="40" height="40">
                <div>
                    <div class="font-medium text-lg text-slate-900 leading-tight">MultiBasa</div>
                    <div class="text-xs text-slate-500 font-normal">PT MultiBasa Digital Nusantara · Indonesia</div>
                </div>
            </div>
            <div class="text-right">
                <div class="text-xs text-slate-500 font-medium">Invoice pembayaran</div>
                <div class="font-mono-clean font-medium text-slate-900 text-sm mt-0.5">{{ $order->order_number }}</div>
                <div class="text-xs text-slate-500 tabular-nums mt-0.5 font-normal">{{ ($order->paid_at ?? $order->created_at)?->format('d M Y H:i') }} WIB</div>
            </div>
        </div>

        {{-- Billed To & Payment Status --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 text-sm font-normal">
            <div class="space-y-1">
                <div class="text-xs text-slate-500">Ditagihkan kepada</div>
                <div class="font-medium text-slate-900 text-base">{{ $order->customer_name }}</div>
                <div class="text-xs text-slate-600">{{ $order->customer_email }}</div>
                @if($order->customer_whatsapp)
                    <div class="text-xs text-slate-600 tabular-nums">WA: {{ $order->customer_whatsapp }}</div>
                @endif
            </div>
            <div class="sm:text-right space-y-1">
                <div class="text-xs text-slate-500">Status dan metode pembayaran</div>
                <div>
                    <span class="arc-badge {{ $order->status === 'paid' ? 'arc-badge-ok' : (in_array($order->status, ['rejected', 'expired', 'refunded'], true) ? 'arc-badge-err' : 'arc-badge-warn') }}">
                        {{ $order->status === 'paid' ? 'Lunas' : ucfirst($order->status) }}
                    </span>
                </div>
                <div class="text-xs text-slate-600">
                    {{ $order->gateway === 'midtrans' ? 'Midtrans (Pembayaran Otomatis)' : 'Manual Bank Transfer' }}
                </div>
            </div>
        </div>

        {{-- Items Table --}}
        <div class="border-t border-b border-slate-200/80 py-2">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th class="py-2.5 text-left text-xs font-medium text-slate-600">Deskripsi item</th>
                        <th class="py-2.5 text-right text-xs font-medium text-slate-600">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="py-3.5">
                            <div class="font-medium text-slate-900 text-sm">
                                @if(($order->order_type ?? 'new') === 'renewal')
                                    Perpanjangan lisensi (+1 tahun): MultiBasa Pro {{ $order->plan?->name }}
                                @elseif(($order->order_type ?? 'new') === 'upgrade')
                                    Upgrade paket lisensi: MultiBasa Pro {{ $order->plan?->name }}
                                @else
                                    Lisensi MultiBasa Pro: {{ $order->plan?->name }}
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 font-normal mt-0.5">
                                {{ $order->plan?->isLifetime() ? 'Seumur hidup (Lifetime)' : 'Periode 1 tahun' }} · {{ $order->plan?->isUnlimited() ? 'Domain Unlimited' : ($order->plan?->max_activations.' domain aktif') }}
                            </div>
                        </td>
                        <td class="py-3.5 text-right tabular-nums font-medium text-slate-900 text-sm">Rp {{ number_format((int) $order->amount_idr, 0, ',', '.') }}</td>
                    </tr>
                    @if($order->discount_idr > 0)
                    <tr>
                        <td class="py-2.5 text-slate-600 font-normal text-xs">Potongan kupon promo ({{ $order->coupon_code }})</td>
                        <td class="py-2.5 text-right tabular-nums text-teal-700 font-medium text-xs">- Rp {{ number_format((int) $order->discount_idr, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    @if($order->unique_code > 0)
                    <tr>
                        <td class="py-2.5 text-slate-600 font-normal text-xs">Kode unik verifikasi bank transfer</td>
                        <td class="py-2.5 text-right tabular-nums font-medium text-slate-700 text-xs">+ Rp {{ number_format((int) $order->unique_code, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- Total Row --}}
        <div class="flex items-center justify-between text-base font-medium text-slate-900 pt-1">
            <span>{{ $order->status === 'paid' ? 'Total dibayar' : 'Total tagihan' }}</span>
            <span class="tabular-nums text-teal-800 text-lg">{{ $order->formattedPayableIdr() }}</span>
        </div>

        {{-- License Key Info Callout --}}
        @php $invLic = $order->license ?? $order->targetLicense; @endphp
        @if($invLic)
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600 space-y-1.5 font-normal">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-slate-500">License Key diterbitkan:</span>
                    <code class="font-mono-clean font-medium text-slate-900 text-xs bg-white px-2 py-0.5 rounded border border-slate-200">{{ $invLic->license_key }}</code>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-200/60 text-slate-500">
                    <span>Status: <strong class="font-medium text-slate-900">{{ $invLic->isRevoked() ? 'Dicabut' : ($invLic->isExpired() ? 'Kedaluwarsa' : 'Aktif') }}</strong></span>
                    <span>Masa berlaku: <strong class="font-medium text-slate-900">{{ $invLic->expires_at ? $invLic->expires_at->format('d M Y') : 'Seumur hidup (Lifetime)' }}</strong></span>
                </div>
            </div>
        @endif

        {{-- Electronic Document Footer --}}
        <div class="text-[11px] text-slate-500 text-center font-normal pt-2 border-t border-slate-100">
            Dokumen ini merupakan bukti transaksi sah yang diterbitkan secara elektronik oleh Sistem MultiBasa.
        </div>
    </div>
</div>
</body>
</html>
