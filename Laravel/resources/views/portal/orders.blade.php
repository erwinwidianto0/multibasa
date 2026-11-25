@extends('layouts.portal')

@section('title', 'Riwayat Order & Invoice: Customer Portal MultiBasa')
@section('page_title', 'Riwayat Order & Invoice')

@section('portal_content')
<div class="space-y-8">
    {{-- Page Header --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">Riwayat Order &amp; Invoice</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                Pantau seluruh catatan transaksi pembelian lisensi, status verifikasi transfer manual, serta cetak invoice resmi pajak.
            </p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('pricing') }}" class="arc-btn-primary !py-2 !px-4 !text-xs">Beli lisensi baru</a>
        </div>
    </div>

    {{-- Orders Table Card --}}
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="space-y-0.5">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Daftar Faktur &amp; Transaksi</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">Klik nomor invoice untuk melihat dan mencetak dokumen faktur resmi.</p>
            </div>
            <span class="text-xs font-mono-clean text-slate-500 dark:text-slate-400">Total: {{ $orders->total() }} pesanan</span>
        </div>

        <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] overflow-x-auto shadow-2xs">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th>Nomor Order</th>
                        <th>Paket &amp; Jenis</th>
                        <th>Metode Bayar</th>
                        <th>Total Bayar</th>
                        <th>Status</th>
                        <th>Tanggal Order</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $ord)
                        <tr>
                            <td class="font-mono-clean font-medium text-slate-900 dark:text-white text-xs">
                                <a href="{{ route('orders.show', ['orderNumber' => $ord->order_number]) }}" class="hover:text-teal-700 dark:hover:text-teal-400 hover:underline">
                                    {{ $ord->order_number }}
                                </a>
                            </td>
                            <td>
                                <div class="text-xs font-medium text-slate-800 dark:text-slate-200">{{ $ord->plan?->name ?? 'Lisensi Pro' }}</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400 uppercase font-mono-clean">
                                    {{ $ord->order_type === 'renewal' ? 'Perpanjangan' : ($ord->order_type === 'upgrade' ? 'Upgrade Tier' : 'Pembelian Baru') }}
                                </div>
                            </td>
                            <td class="text-xs text-slate-600 dark:text-slate-400 font-normal">
                                @if($ord->gateway === 'midtrans')
                                    <span class="inline-flex items-center gap-1">
                                        <span>Midtrans</span>
                                        <span class="text-[10px] text-slate-400 font-mono-clean">(Otomatis)</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1">
                                        <span>Transfer Bank</span>
                                        <span class="text-[10px] text-slate-400 font-mono-clean">({{ $ord->bankAccount?->bank_name ?? 'Manual' }})</span>
                                    </span>
                                @endif
                            </td>
                            <td class="tabular-nums font-medium text-xs text-slate-900 dark:text-white">
                                {{ $ord->formattedPayableIdr() }}
                            </td>
                            <td>
                                <span class="arc-badge {{ $ord->status === 'paid' ? 'arc-badge-ok' : (in_array($ord->status, ['rejected', 'expired', 'refunded'], true) ? 'arc-badge-err' : 'arc-badge-warn') }}">
                                    @if($ord->status === 'paid')
                                        Lunas
                                    @elseif($ord->status === 'pending')
                                        Menunggu Pembayaran
                                    @elseif($ord->status === 'awaiting_verification')
                                        Verifikasi Bukti
                                    @elseif($ord->status === 'rejected')
                                        Bukti Ditolak
                                    @elseif($ord->status === 'expired')
                                        Kedaluwarsa
                                    @elseif($ord->status === 'refunded')
                                        Dikembalikan
                                    @else
                                        {{ ucfirst($ord->status) }}
                                    @endif
                                </span>
                            </td>
                            <td class="text-slate-500 dark:text-slate-400 tabular-nums font-normal text-xs">
                                {{ $ord->created_at->format('d M Y H:i') }}
                            </td>
                            <td class="text-right space-x-2 text-xs">
                                <a href="{{ route('orders.show', ['orderNumber' => $ord->order_number]) }}" class="text-teal-700 dark:text-teal-400 font-medium hover:underline">
                                    {{ in_array($ord->status, ['pending', 'rejected'], true) ? 'Unggah bukti' : 'Rincian' }}
                                </a>
                                @if($ord->status === 'paid')
                                    <a href="{{ route('portal.orders.invoice', ['order' => $ord->id]) }}" class="text-slate-700 dark:text-slate-300 font-medium hover:underline">
                                        Invoice
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 px-4 text-center text-slate-500 dark:text-slate-400 font-normal">
                                Belum ada riwayat pesanan yang tercatat pada akun ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Links --}}
        @if($orders->hasPages())
            <div class="pt-2">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
