@extends('layouts.portal')

@section('title', 'Ringkasan Akun: Customer Portal MultiBasa')
@section('page_title', 'Ringkasan Akun')

@section('portal_content')
<div class="space-y-8" id="summary">
    {{-- Header Profile & Actions --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">Selamat datang, {{ $user->name }}</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                Kelola lisensi WordPress Pro, aktivasi domain, unduhan rilis, serta riwayat transaksi Anda.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if(!empty($whatsappSupport))
                <a href="https://wa.me/{{ $whatsappSupport }}?text={{ urlencode('Halo Support MultiBasa, saya butuh bantuan akun '.$user->email) }}"
                   target="_blank" rel="noopener noreferrer" class="arc-btn-secondary !py-2 !px-3.5 !text-xs flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.312.045-.697.073-2.146-.525-1.745-.722-2.882-2.484-2.969-2.599-.087-.116-.708-.94-0.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.299.144.347.491 1.2.534 1.287.043.087.072.188.014.303-.058.116-.087.188-.173.289l-.26.303c-.087.087-.179.182-.077.357.101.174.453.747.971 1.209.668.594 1.232.781 1.406.868.174.087.275.072.376-.044.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.203c.043.072.043.419-.101.824z"/>
                    </svg>
                    <span>WhatsApp support</span>
                </a>
            @endif
            <a href="{{ route('pricing') }}" class="arc-btn-primary !py-2 !px-4 !text-xs">Beli lisensi baru</a>
        </div>
    </div>

    {{-- Top Bento KPI Cards (Arc metric-card pattern) --}}
    @php
        $activeLicensesCount = $licenses->filter(fn($l) => $l->isUsable())->count();
        $totalActivationsCount = $licenses->sum(fn($l) => $l->activeActivations->count());
        $paidOrdersCount = $orders->where('status', 'paid')->count();
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ route('portal.licenses') }}" class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 block hover:border-teal-500/50 transition-all shadow-2xs group">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span class="group-hover:text-teal-700 dark:group-hover:text-teal-300 font-medium transition-colors">Lisensi pro aktif</span>
                <span class="w-2 h-2 rounded-full {{ $activeLicensesCount > 0 ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $activeLicensesCount }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">Dari total {{ $licenses->count() }} lisensi terdaftar &rarr;</div>
        </a>

        <a href="{{ route('portal.domains') }}" class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 block hover:border-teal-500/50 transition-all shadow-2xs group">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span class="group-hover:text-teal-700 dark:group-hover:text-teal-300 font-medium transition-colors">Domain terhubung</span>
                <span class="w-2 h-2 rounded-full {{ $totalActivationsCount > 0 ? 'bg-teal-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $totalActivationsCount }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">Situs WordPress aktif sinkronisasi &rarr;</div>
        </a>

        <a href="{{ route('portal.orders') }}" class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-5 space-y-1.5 block hover:border-teal-500/50 transition-all shadow-2xs group">
            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400 text-xs font-normal">
                <span class="group-hover:text-teal-700 dark:group-hover:text-teal-300 font-medium transition-colors">Transaksi selesai</span>
                <span class="w-2 h-2 rounded-full {{ $paidOrdersCount > 0 ? 'bg-blue-500' : 'bg-slate-300 dark:bg-slate-700' }}"></span>
            </div>
            <div class="text-2xl font-mono-clean font-medium text-slate-900 dark:text-white tabular-nums">{{ $paidOrdersCount }}</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">Faktur resmi dan pembayaran lunas &rarr;</div>
        </a>
    </div>

    {{-- Latest Release Card (If Usable License Exists) --}}
    @php
        $primaryUsableLicense = $licenses->first(fn($l) => $l->isUsable());
    @endphp
    @if($latestRelease && $primaryUsableLicense)
        <div class="border border-teal-200/80 dark:border-teal-800/60 rounded-[20px] bg-teal-50/50 dark:bg-teal-950/20 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-teal-100 dark:bg-teal-900/60 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-700/60 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                    </svg>
                </div>
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-sm text-slate-900 dark:text-white">MultiBasa Pro v{{ $latestRelease->version }} Tersedia</span>
                        <span class="arc-badge arc-badge-ok">Rilis Resmi</span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-400 font-normal">
                        Rilis stabil terbaru siap diinstal via WordPress Auto-Updater atau unduh manual paket zip.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('portal.licenses.download', ['license' => $primaryUsableLicense->id]) }}" class="arc-btn-primary !py-2 !px-4 !text-xs whitespace-nowrap">
                    Unduh Pro v{{ $latestRelease->version }} (.zip)
                </a>
            </div>
        </div>
    @endif

    {{-- Active Licenses Preview Section --}}
    <section class="space-y-4" id="licenses">
        <div class="flex items-center justify-between">
            <div class="space-y-0.5">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Lisensi pro saya</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">Kunci lisensi dienkripsi dan terlindungi</p>
            </div>
            @if($licenses->isNotEmpty())
                <a href="{{ route('portal.licenses') }}" class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline flex items-center gap-1">
                    <span>Kelola semua lisensi ({{ $licenses->count() }})</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @endif
        </div>

        @if($licenses->isEmpty())
            <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-8 text-center space-y-3 shadow-2xs">
                <svg class="w-8 h-8 text-slate-400 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
                <div class="text-sm font-medium text-slate-900 dark:text-white">Belum ada lisensi aktif</div>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto font-normal">
                    Belum ada lisensi aktif pada akun ini. Pilih paket di halaman harga untuk membuka kuota bahasa tanpa batas.
                </p>
                <div class="pt-2">
                    <a href="{{ route('pricing') }}" class="arc-btn-primary !py-2 !px-4 !text-xs">Lihat paket harga</a>
                </div>
            </div>
        @else
            @foreach($licenses as $license)
                @php
                    $usedAct = $license->activeActivations->count();
                    $maxAct = $license->isUnlimited() ? 0 : (int) $license->max_activations;
                    $pct = $maxAct > 0 ? min(100, (int) round(($usedAct / $maxAct) * 100)) : 0;
                @endphp
                <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-6 shadow-2xs">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-5">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-base text-slate-900 dark:text-white">Paket {{ $license->plan?->name ?? 'Pro' }}</span>
                                <span class="arc-badge {{ $license->isUsable() ? 'arc-badge-ok' : 'arc-badge-err' }}">
                                    {{ $license->isRevoked() ? 'Dicabut' : ($license->isExpired() ? 'Kedaluwarsa' : 'Aktif') }}
                                </span>
                                @if($license->expires_at === null)
                                    <span class="arc-badge arc-badge-accent">Lifetime</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <code class="font-mono-clean text-sm sm:text-base font-medium bg-slate-100 dark:bg-[#181d29] border border-slate-200/80 dark:border-slate-800 px-3 py-1 rounded-lg text-slate-900 dark:text-white" id="key-{{ $license->id }}">{{ $license->license_key }}</code>
                                <button type="button" class="arc-btn-secondary !py-1 !px-2.5 !text-xs" onclick="window.mlbsCopyText(this, document.getElementById('key-{{ $license->id }}').textContent)">Salin kunci lisensi</button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if(! $license->isRevoked() && $license->expires_at !== null)
                                <a href="{{ route('portal.licenses.renew', ['license' => $license->id]) }}" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">
                                    Perpanjang lisensi (+1 Thn)
                                </a>
                            @endif
                            @if(! $license->isRevoked())
                                @foreach($plans as $upPlan)
                                    @if((int) $upPlan->price_idr > (int) ($license->plan?->price_idr ?? 0))
                                        <a href="{{ route('portal.licenses.upgrade', ['license' => $license->id, 'plan' => $upPlan->slug]) }}" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">
                                            Upgrade ke {{ $upPlan->name }}
                                        </a>
                                    @endif
                                @endforeach
                            @endif
                            @if($license->isUsable() && $latestRelease)
                                <a href="{{ route('portal.licenses.download', ['license' => $license->id]) }}" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs">
                                    Unduh Pro v{{ $latestRelease->version }} (.zip)
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Quota Meter --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-center text-sm font-normal">
                        <div>
                            <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-400 tabular-nums">
                                <span>
                                    Kuota domain aktif: <strong class="font-medium text-slate-900 dark:text-white">{{ $usedAct }} / {{ $license->isUnlimited() ? 'Unlimited' : $maxAct }}</strong>
                                </span>
                                <span class="text-slate-500 dark:text-slate-400 text-[11px]">Lepas domain kapan saja</span>
                            </div>
                            @if(! $license->isUnlimited())
                                <div class="h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden mt-2 border border-slate-200/60 dark:border-slate-700/60">
                                    <div class="h-full bg-teal-700 dark:bg-teal-500 transition-all duration-300" style="width: {{ $pct }}%"></div>
                                </div>
                            @endif
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-400 md:text-right">
                            Masa berlaku:
                            <strong class="font-medium text-slate-900 dark:text-white tabular-nums">
                                {{ $license->expires_at ? $license->expires_at->format('d M Y') : 'Seumur hidup (Lifetime)' }}
                            </strong>
                        </div>
                    </div>

                    {{-- Activated Domains Table Preview --}}
                    <div id="domains">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Domain teraktivasi pada lisensi ini</span>
                            <a href="{{ route('portal.domains') }}" class="text-xs text-teal-700 dark:text-teal-400 hover:underline">Kelola semua domain &rarr;</a>
                        </div>
                        @if($license->activeActivations->isEmpty())
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal py-2">Belum ada situs WordPress yang mengaktifkan lisensi ini.</p>
                        @else
                            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                                <table class="arc-table">
                                    <thead>
                                        <tr>
                                            <th>Domain</th>
                                            <th>Lingkungan</th>
                                            <th>Versi plugin</th>
                                            <th>Terakhir terhubung</th>
                                            <th class="text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($license->activeActivations as $act)
                                            <tr>
                                                <td class="font-mono-clean font-medium text-slate-900 dark:text-white text-xs">{{ $act->domain }}</td>
                                                <td>
                                                    <span class="arc-badge {{ $act->is_local ? 'arc-badge-accent' : '' }}">
                                                        {{ $act->is_local ? 'Lokal / Staging' : 'Produksi' }}
                                                    </span>
                                                </td>
                                                <td class="font-mono-clean text-xs">v{{ $act->plugin_version }}</td>
                                                <td class="text-slate-500 dark:text-slate-400 tabular-nums font-normal text-xs">{{ $act->last_seen_at?->format('d M Y H:i') ?? '-' }}</td>
                                                <td class="text-right">
                                                    <form method="POST" action="{{ route('portal.activations.revoke', ['activation' => $act->id]) }}" class="inline" onsubmit="return confirm('Lepas domain {{ $act->domain }} dari lisensi ini?');">
                                                        @csrf
                                                        <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">Lepas domain</button>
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

    {{-- Order & Invoice History Bento --}}
    <section class="space-y-4" id="orders">
        <div class="flex items-center justify-between">
            <div class="space-y-0.5">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Riwayat order dan invoice</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">Status pembayaran dan faktur resmi pajak</p>
            </div>
            @if($orders->isNotEmpty())
                <a href="{{ route('portal.orders') }}" class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline flex items-center gap-1">
                    <span>Lihat semua order ({{ $orders->count() }})</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @endif
        </div>

        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] overflow-x-auto shadow-2xs">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Paket</th>
                        <th>Metode</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders->take(5) as $ord)
                        <tr>
                            <td class="font-mono-clean font-medium text-slate-900 dark:text-white text-xs">{{ $ord->order_number }}</td>
                            <td class="text-xs text-slate-700 dark:text-slate-300">{{ $ord->plan?->name }}</td>
                            <td class="text-xs text-slate-600 dark:text-slate-400 font-normal">{{ $ord->gateway === 'midtrans' ? 'Midtrans' : 'Transfer manual' }}</td>
                            <td class="tabular-nums font-medium text-xs text-slate-900 dark:text-white">{{ $ord->formattedPayableIdr() }}</td>
                            <td>
                                <span class="arc-badge {{ $ord->status === 'paid' ? 'arc-badge-ok' : (in_array($ord->status, ['rejected', 'expired', 'refunded'], true) ? 'arc-badge-err' : 'arc-badge-warn') }}">
                                    {{ $ord->status }}
                                </span>
                            </td>
                            <td class="text-right space-x-2 text-xs">
                                <a href="{{ route('orders.show', ['orderNumber' => $ord->order_number]) }}" class="text-teal-700 dark:text-teal-400 font-medium hover:underline">
                                    {{ $ord->status === 'rejected' ? 'Unggah ulang bukti' : 'Detail' }}
                                </a>
                                @if($ord->status === 'paid')
                                    <a href="{{ route('portal.orders.invoice', ['order' => $ord->id]) }}" class="text-slate-700 dark:text-slate-300 font-medium hover:underline">Invoice</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 px-4 text-center text-slate-500 dark:text-slate-400 font-normal">Belum ada riwayat pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Account Security Bento Card --}}
    <section class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-4 shadow-2xs" id="security">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Keamanan akun</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">Kelola kata sandi akun dan keamanan kredensial.</p>
            </div>
            <a href="{{ route('portal.security') }}" class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline">
                Buka pengaturan keamanan &rarr;
            </a>
        </div>
        <form method="POST" action="{{ route('portal.password.update') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="current_password">Kata sandi saat ini</label>
                <input id="current_password" name="current_password" type="password" required class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="new_password">Kata sandi baru (min. 8 karakter)</label>
                <input id="new_password" name="password" type="password" required minlength="8" class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1" for="new_password_confirmation">Ulangi kata sandi baru</label>
                <input id="new_password_confirmation" name="password_confirmation" type="password" required minlength="8" class="arc-input !rounded-[14px]">
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="arc-btn-secondary !py-2 !px-4 !text-xs !rounded-[14px]">Simpan kata sandi baru</button>
            </div>
        </form>
    </section>
</div>
@endsection
