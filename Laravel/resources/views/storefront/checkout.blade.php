@extends('layouts.app')

@section('title', 'Checkout Paket '.$plan->name.': MultiBasa')

@section('content')
@php
    $isLicenseAction = isset($targetLicense) && isset($actionType);
    $effectiveBasePrice = isset($overridePriceIdr) ? (int) $overridePriceIdr : (int) $plan->price_idr;
    $creditAmount = isset($proratedCreditIdr) ? (int) $proratedCreditIdr : 0;
    $formattedEffectivePrice = 'Rp '.number_format($effectiveBasePrice, 0, ',', '.');
@endphp
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-10">
    <div class="mb-6">
        <a href="{{ $isLicenseAction ? route('dashboard') : route('home').'#harga' }}" class="text-sm text-slate-500 hover:text-slate-900 font-normal">
            &larr; {{ $isLicenseAction ? 'Kembali ke Customer Portal' : 'Kembali ke pilihan paket' }}
        </a>
        <h1 class="text-2xl font-medium tracking-tight text-slate-900 mt-2">
            @if($isLicenseAction && $actionType === 'renewal')
                Perpanjang lisensi (+1 tahun): {{ $plan->name }}
            @elseif($isLicenseAction && $actionType === 'upgrade')
                Upgrade lisensi ke paket {{ $plan->name }}
            @else
                Checkout MultiBasa Pro: {{ $plan->name }}
            @endif
        </h1>
        @if($isLicenseAction)
            <p class="text-sm text-slate-600 mt-1 font-normal">
                License Key <code class="font-mono-clean font-medium text-slate-900 bg-slate-100 px-2 py-0.5 rounded">{{ $targetLicense->license_key }}</code> tetap sama: Anda tidak perlu mengganti key di situs WordPress yang sudah aktif.
            </p>
        @endif
    </div>

    <form method="POST" action="{{ $isLicenseAction ? route('portal.licenses.checkout', ['license' => $targetLicense->id]) : route('checkout.store', ['plan' => $plan->slug]) }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @if($isLicenseAction)
            <input type="hidden" name="action_type" value="{{ $actionType }}">
            <input type="hidden" name="plan_slug" value="{{ $plan->slug }}">
        @endif
        <div class="lg:col-span-7 space-y-5">
            <div class="arc-card p-6 space-y-4">
                <h2 class="text-base font-medium text-slate-900 border-b border-slate-200 pb-3">1. Data pembeli</h2>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="customer_name">Nama lengkap</label>
                    <input id="customer_name" name="customer_name" type="text" required {{ $isLicenseAction ? 'readonly' : '' }}
                           value="{{ old('customer_name', auth()->user()?->name) }}" class="arc-input {{ $isLicenseAction ? 'bg-slate-50' : '' }}">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="customer_email">Email (untuk pengiriman lisensi)</label>
                    <input id="customer_email" name="customer_email" type="email" required {{ $isLicenseAction ? 'readonly' : '' }}
                           value="{{ old('customer_email', auth()->user()?->email) }}" class="arc-input {{ $isLicenseAction ? 'bg-slate-50' : '' }}">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="customer_whatsapp">Nomor WhatsApp (opsional)</label>
                        <input id="customer_whatsapp" name="customer_whatsapp" type="text"
                               value="{{ old('customer_whatsapp', auth()->user()?->whatsapp) }}"
                               placeholder="0812xxxxxxxx" class="arc-input">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="coupon_code">Kode kupon (opsional)</label>
                        <input id="coupon_code" name="coupon_code" type="text"
                               value="{{ old('coupon_code') }}"
                               placeholder="Misal: LAUNCH20" class="arc-input font-mono-clean">
                    </div>
                </div>
            </div>

            <div class="arc-card p-6 space-y-4">
                <h2 class="text-base font-medium text-slate-900 border-b border-slate-200 pb-3">2. Metode pembayaran</h2>

                @php $selectedGateway = old('gateway', $midtransReady ? 'midtrans' : 'manual_bank'); @endphp

                <label class="block p-4 rounded-lg border cursor-pointer transition-colors {{ $selectedGateway === 'midtrans' ? 'border-teal-600 bg-teal-50/40' : 'border-slate-200' }}" id="opt-midtrans">
                    <div class="flex items-start gap-3">
                        <input type="radio" name="gateway" value="midtrans" class="mt-1 text-teal-600 focus:ring-teal-500" {{ $selectedGateway === 'midtrans' ? 'checked' : '' }}>
                        <div>
                            <div class="font-medium text-sm text-slate-900">Bayar otomatis via Midtrans (QRIS, Virtual Account, E-Wallet)</div>
                            <div class="text-xs text-slate-600 mt-1 font-normal">
                                Mendukung QRIS, VA BCA / BRI / BNI / Mandiri / Permata, GoPay, dan ShopeePay. Lisensi aktif otomatis dalam hitungan detik setelah pembayaran terkonfirmasi.
                            </div>
                        </div>
                    </div>
                </label>

                <label class="block p-4 rounded-lg border cursor-pointer transition-colors {{ $selectedGateway === 'manual_bank' ? 'border-teal-600 bg-teal-50/40' : 'border-slate-200' }}" id="opt-manual">
                    <div class="flex items-start gap-3">
                        <input type="radio" name="gateway" value="manual_bank" class="mt-1 text-teal-600 focus:ring-teal-500" {{ $selectedGateway === 'manual_bank' ? 'checked' : '' }}>
                        <div class="w-full">
                            <div class="font-medium text-sm text-slate-900">Manual bank transfer (verifikasi admin)</div>
                            <div class="text-xs text-slate-600 mt-1 font-normal">
                                Transfer langsung ke rekening bank lokal dengan kode unik 3 digit, lalu unggah bukti transfer di halaman order.
                            </div>

                            <div id="bank-picker" class="mt-3 space-y-2 {{ $selectedGateway === 'manual_bank' ? '' : 'hidden' }}">
                                <div class="text-xs font-medium text-slate-700">Pilih rekening tujuan:</div>
                                @foreach($banks as $idx => $bank)
                                    <label class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-md border border-slate-200 bg-white text-xs cursor-pointer">
                                        <span class="flex items-center gap-2">
                                            <input type="radio" name="bank_account_id" value="{{ $bank->id }}"
                                                   {{ (int) old('bank_account_id', $idx === 0 ? $bank->id : 0) === $bank->id ? 'checked' : '' }}>
                                            <strong class="font-medium text-slate-900">{{ $bank->bank_name }}</strong>
                                            <span class="font-mono-clean text-slate-600">{{ $bank->account_number }}</span>
                                        </span>
                                        <span class="text-slate-500 font-normal">{{ $bank->account_holder }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </label>
            </div>
        </div>

        <aside class="lg:col-span-5 lg:sticky lg:top-24">
            <div class="arc-card p-6 space-y-4">
                <h2 class="text-base font-medium text-slate-900 border-b border-slate-200 pb-3">Ringkasan pesanan</h2>
                <div class="flex items-start justify-between gap-3 text-sm font-normal">
                    <div>
                        <div class="font-medium text-slate-900">
                            @if($isLicenseAction && $actionType === 'renewal')
                                Perpanjangan +1 tahun: {{ $plan->name }}
                            @elseif($isLicenseAction && $actionType === 'upgrade')
                                Upgrade ke paket {{ $plan->name }}
                            @else
                                MultiBasa Pro: {{ $plan->name }}
                            @endif
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $plan->isUnlimited() ? 'Domain Unlimited' : $plan->max_activations.' domain aktif' }} · {{ $plan->isLifetime() ? 'Lisensi seumur hidup (Lifetime)' : 'Lisensi 1 tahun' }}
                        </div>
                    </div>
                    <div class="font-medium tabular-nums text-slate-900">{{ $plan->formattedPriceIdr() }}</div>
                </div>

                @if($creditAmount > 0)
                    <div class="flex items-center justify-between text-xs text-teal-800 bg-teal-50 border border-teal-200 rounded-md px-3 py-2 tabular-nums">
                        <span>Kredit prorata sisa masa aktif</span>
                        <span class="font-medium">- Rp {{ number_format($creditAmount, 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="border-t border-slate-200 pt-3 flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-900">Total tagihan</span>
                    <span class="text-xl font-medium tabular-nums text-teal-800">{{ $formattedEffectivePrice }}</span>
                </div>

                <p class="text-xs text-slate-500 leading-relaxed font-normal">
                    Untuk transfer manual, kode unik 3 digit (Rp 101–999) akan ditambahkan otomatis di halaman instruksi pembayaran. Diskon kupon dihitung saat order dibuat.
                </p>

                <button type="submit" class="arc-btn-primary w-full">Lanjut ke pembayaran</button>

                <div class="text-xs text-slate-500 bg-slate-50/70 border border-slate-200 rounded-lg p-3 font-normal">
                    Lisensi dan berkas <code class="font-mono-clean">multibasa-pro.zip</code> dikirim otomatis ke email dan Customer Portal segera setelah pembayaran terverifikasi.
                </div>
            </div>
        </aside>
    </form>
</div>

<script>
(function () {
    const radios = document.querySelectorAll('input[name="gateway"]');
    const bankPicker = document.getElementById('bank-picker');
    const optMidtrans = document.getElementById('opt-midtrans');
    const optManual = document.getElementById('opt-manual');
    function toggleCard(el, active) {
        if (!el) return;
        el.classList.toggle('border-teal-600', active);
        el.classList.toggle('bg-teal-50/40', active);
        el.classList.toggle('border-slate-200', !active);
    }
    function sync() {
        const checked = document.querySelector('input[name="gateway"]:checked');
        if (!checked) return;
        const isManual = checked.value === 'manual_bank';
        if (bankPicker) bankPicker.classList.toggle('hidden', !isManual);
        toggleCard(optMidtrans, !isManual);
        toggleCard(optManual, isManual);
    }
    radios.forEach(function (r) { r.addEventListener('change', sync); });
})();
</script>
@endsection
