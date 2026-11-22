<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->order_number }} — MultiBasa</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/multibasa-logo.svg') }}">
    @vite(['resources/css/app.css'])
    <style>
        @media print { .no-print { display: none !important; } body { background: #fff !important; } }
    </style>
</head>
<body class="bg-slate-50 py-10 px-4">
<div class="max-w-2xl mx-auto">
    <div class="no-print mb-4 flex items-center justify-between">
        <a href="{{ route('dashboard') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali ke Customer Portal</a>
        <button type="button" onclick="window.print()" class="ui-btn-primary !py-1.5 !px-4 !text-xs">Cetak / Simpan PDF</button>
    </div>

    <div class="ui-card p-8 space-y-6">
        <div class="flex items-start justify-between border-b border-slate-200 pb-5">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-10 h-10 rounded-lg shrink-0" width="40" height="40">
                <div>
                    <div class="font-bold text-lg text-slate-900 leading-tight">MultiBasa</div>
                    <div class="text-xs text-slate-500">PT MultiBasa Digital Nusantara · Indonesia</div>
                </div>
            </div>
            <div class="text-right">
                <div class="text-xs uppercase text-slate-500 font-semibold">Invoice</div>
                <div class="font-mono-clean font-bold text-slate-900">{{ $order->order_number }}</div>
                <div class="text-xs text-slate-500 tabular-nums mt-0.5">{{ ($order->paid_at ?? $order->created_at)?->format('d M Y H:i') }}</div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <div class="text-xs text-slate-500">Ditagihkan Kepada</div>
                <div class="font-semibold text-slate-900 mt-0.5">{{ $order->customer_name }}</div>
                <div class="text-xs text-slate-600">{{ $order->customer_email }}</div>
                @if($order->customer_whatsapp)
                    <div class="text-xs text-slate-600">{{ $order->customer_whatsapp }}</div>
                @endif
            </div>
            <div class="text-right">
                <div class="text-xs text-slate-500">Status &amp; Metode</div>
                <div class="mt-1">
                    <span class="ui-badge {{ $order->status === 'paid' ? 'ui-badge-ok' : (in_array($order->status, ['rejected', 'expired', 'refunded'], true) ? 'ui-badge-err' : 'ui-badge-warn') }}">
                        {{ strtoupper($order->status) }}
                    </span>
                </div>
                <div class="text-xs text-slate-600 mt-1">{{ $order->gateway === 'midtrans' ? 'Midtrans (Otomatis)' : 'Manual Bank Transfer' }}</div>
            </div>
        </div>

        <table class="w-full text-sm border-collapse border-t border-b border-slate-200">
            <thead>
                <tr class="text-xs text-slate-500 uppercase border-b border-slate-200">
                    <th class="py-2.5 text-left">Deskripsi</th>
                    <th class="py-2.5 text-right">Jumlah</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr>
                    <td class="py-3">
                        <div class="font-semibold text-slate-900">
                            @if(($order->order_type ?? 'new') === 'renewal')
                                Perpanjangan Lisensi (+1 Tahun) — MultiBasa Pro {{ $order->plan?->name }}
                            @elseif(($order->order_type ?? 'new') === 'upgrade')
                                Upgrade Paket Lisensi — MultiBasa Pro {{ $order->plan?->name }}
                            @else
                                Lisensi MultiBasa Pro — {{ $order->plan?->name }}
                            @endif
                        </div>
                        <div class="text-xs text-slate-500">{{ $order->plan?->isLifetime() ? 'Seumur Hidup (Lifetime)' : 'Periode 1 Tahun' }} ({{ $order->plan?->isUnlimited() ? 'Domain Unlimited' : ($order->plan?->max_activations.' Domain Aktif') }})</div>
                    </td>
                    <td class="py-3 text-right tabular-nums">Rp {{ number_format((int) $order->amount_idr, 0, ',', '.') }}</td>
                </tr>
                @if($order->discount_idr > 0)
                <tr>
                    <td class="py-2.5 text-slate-600">Diskon Kupon ({{ $order->coupon_code }})</td>
                    <td class="py-2.5 text-right tabular-nums text-teal-700">- Rp {{ number_format((int) $order->discount_idr, 0, ',', '.') }}</td>
                </tr>
                @endif
                @if($order->unique_code > 0)
                <tr>
                    <td class="py-2.5 text-slate-600">Kode Unik Verifikasi Bank</td>
                    <td class="py-2.5 text-right tabular-nums">+ Rp {{ number_format((int) $order->unique_code, 0, ',', '.') }}</td>
                </tr>
                @endif
            </tbody>
        </table>

        <div class="flex items-center justify-between text-base font-bold text-slate-900">
            <span>{{ $order->status === 'paid' ? 'Total Dibayar' : 'Total Tagihan' }}</span>
            <span class="tabular-nums text-teal-800">{{ $order->formattedPayableIdr() }}</span>
        </div>

        @php $invLic = $order->license ?? $order->targetLicense; @endphp
        @if($invLic)
        <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 text-xs">
            <span class="text-slate-500">License Key:</span>
            <code class="font-mono-clean font-bold text-slate-900 ml-1">{{ $invLic->license_key }}</code>
        </div>
        @endif
    </div>
</div>
</body>
</html>
