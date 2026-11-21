@extends('layouts.app')

@section('title', 'Checkout Paket '.$plan->name.' — MultiBasa')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-10">
    <div class="mb-6">
        <a href="{{ route('home') }}#harga" class="text-sm text-slate-500 hover:text-slate-900">&larr; Kembali ke pilihan paket</a>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-2">Checkout MultiBasa Pro — {{ $plan->name }}</h1>
    </div>

    <form method="POST" action="{{ route('checkout.store', ['plan' => $plan->slug]) }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        <div class="lg:col-span-7 space-y-5">
            <div class="ui-card p-6 space-y-4">
                <h2 class="text-base font-semibold text-slate-900 border-b border-slate-200 pb-3">1. Data Pembeli</h2>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="customer_name">Nama Lengkap</label>
                    <input id="customer_name" name="customer_name" type="text" required
                           value="{{ old('customer_name', auth()->user()?->name) }}" class="ui-input">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="customer_email">Email (Untuk Pengiriman License Key)</label>
                    <input id="customer_email" name="customer_email" type="email" required
                           value="{{ old('customer_email', auth()->user()?->email) }}" class="ui-input">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="customer_whatsapp">Nomor WhatsApp (Opsional)</label>
                        <input id="customer_whatsapp" name="customer_whatsapp" type="text"
                               value="{{ old('customer_whatsapp', auth()->user()?->whatsapp) }}"
                               placeholder="0812xxxxxxxx" class="ui-input">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1" for="coupon_code">Kode Kupon (Opsional)</label>
                        <input id="coupon_code" name="coupon_code" type="text"
                               value="{{ old('coupon_code') }}"
                               placeholder="Misal: LAUNCH20" class="ui-input font-mono-clean uppercase">
                    </div>
                </div>
            </div>

            <div class="ui-card p-6 space-y-4">
                <h2 class="text-base font-semibold text-slate-900 border-b border-slate-200 pb-3">2. Metode Pembayaran</h2>

                @php $selectedGateway = old('gateway', $midtransReady ? 'midtrans' : 'manual_bank'); @endphp

                <label class="block p-4 rounded-lg border cursor-pointer {{ $selectedGateway === 'midtrans' ? 'border-teal-600 bg-teal-50/40' : 'border-slate-200' }}" id="opt-midtrans">
                    <div class="flex items-start gap-3">
                        <input type="radio" name="gateway" value="midtrans" class="mt-1" {{ $selectedGateway === 'midtrans' ? 'checked' : '' }}>
                        <div>
                            <div class="font-semibold text-sm text-slate-900">Bayar Otomatis via Midtrans (QRIS, Virtual Account, E-Wallet)</div>
                            <div class="text-xs text-slate-600 mt-1">
                                Mendukung QRIS, VA BCA / BRI / BNI / Mandiri / Permata, GoPay, dan ShopeePay. Lisensi aktif otomatis dalam hitungan detik setelah pembayaran terkonfirmasi.
                            </div>
                        </div>
                    </div>
                </label>

                <label class="block p-4 rounded-lg border cursor-pointer {{ $selectedGateway === 'manual_bank' ? 'border-teal-600 bg-teal-50/40' : 'border-slate-200' }}" id="opt-manual">
                    <div class="flex items-start gap-3">
                        <input type="radio" name="gateway" value="manual_bank" class="mt-1" {{ $selectedGateway === 'manual_bank' ? 'checked' : '' }}>
                        <div class="w-full">
                            <div class="font-semibold text-sm text-slate-900">Manual Bank Transfer (Verifikasi Admin)</div>
                            <div class="text-xs text-slate-600 mt-1">
                                Transfer langsung ke rekening bank lokal dengan kode unik 3 digit, lalu unggah bukti transfer di halaman order.
                            </div>

                            <div id="bank-picker" class="mt-3 space-y-2 {{ $selectedGateway === 'manual_bank' ? '' : 'hidden' }}">
                                <div class="text-xs font-semibold text-slate-700">Pilih Rekening Tujuan:</div>
                                @foreach($banks as $idx => $bank)
                                    <label class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-md border border-slate-200 bg-white text-xs">
                                        <span class="flex items-center gap-2">
                                            <input type="radio" name="bank_account_id" value="{{ $bank->id }}"
                                                   {{ (int) old('bank_account_id', $idx === 0 ? $bank->id : 0) === $bank->id ? 'checked' : '' }}>
                                            <strong class="text-slate-900">{{ $bank->bank_name }}</strong>
                                            <span class="font-mono-clean text-slate-600">{{ $bank->account_number }}</span>
                                        </span>
                                        <span class="text-slate-500">{{ $bank->account_holder }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </label>
            </div>
        </div>

        <aside class="lg:col-span-5 lg:sticky lg:top-24">
            <div class="ui-card p-6 space-y-4">
                <h2 class="text-base font-semibold text-slate-900 border-b border-slate-200 pb-3">Ringkasan Pesanan</h2>
                <div class="flex items-start justify-between gap-3 text-sm">
                    <div>
                        <div class="font-semibold text-slate-900">MultiBasa Pro — {{ $plan->name }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $plan->isUnlimited() ? 'Domain Unlimited' : $plan->max_activations.' Domain Aktif' }} · Lisensi 1 Tahun
                        </div>
                    </div>
                    <div class="font-semibold tabular-nums text-slate-900">{{ $plan->formattedPriceIdr() }}</div>
                </div>

                <div class="border-t border-slate-200 pt-3 flex items-center justify-between">
                    <span class="text-sm font-semibold text-slate-900">Total Tagihan</span>
                    <span class="text-xl font-bold tabular-nums text-teal-800">{{ $plan->formattedPriceIdr() }}</span>
                </div>

                <p class="text-xs text-slate-500 leading-relaxed">
                    Untuk Transfer Manual, kode unik 3 digit (Rp 101–999) akan ditambahkan otomatis di halaman instruksi pembayaran. Diskon kupon dihitung saat order dibuat.
                </p>

                <button type="submit" class="ui-btn-primary w-full">Lanjut ke Pembayaran</button>

                <div class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-3">
                    Lisensi &amp; berkas <code class="font-mono-clean">multibasa-pro.zip</code> dikirim otomatis ke email dan Customer Portal segera setelah pembayaran terverifikasi.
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
