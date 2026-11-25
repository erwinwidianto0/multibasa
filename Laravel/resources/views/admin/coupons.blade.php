@extends('layouts.admin')

@section('title', 'Kupon Promo: MultiBasa Admin')
@section('page_title', 'Kupon Promo')

@section('admin_content')
{{-- Create Promo Coupon Form Bento Card --}}
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div>
        <h1 class="text-base font-medium text-slate-900">Buat kupon promo diskon</h1>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">Kupon promo dapat berupa potongan persentase (%) atau potongan nominal tetap (Rp).</p>
    </div>

    <form method="POST" action="{{ route('admin.coupons.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-4 pt-1">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Kode kupon</label>
            <input type="text" name="code" required placeholder="PROMO25" class="arc-input font-mono-clean uppercase">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Tipe diskon</label>
            <select name="discount_type" class="arc-input">
                <option value="percent">Persentase (%)</option>
                <option value="fixed">Nominal tetap (Rp)</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Nilai potongan</label>
            <input type="number" name="discount_value" required min="1" placeholder="25" class="arc-input tabular-nums">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Batas pakai (0 = Unlimited)</label>
            <input type="number" name="max_uses" value="0" min="0" class="arc-input tabular-nums">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Berlaku s/d (opsional)</label>
            <input type="date" name="expires_at" class="arc-input tabular-nums">
        </div>
        <div class="sm:col-span-5 pt-1">
            <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs shadow-xs">Simpan kupon promo</button>
        </div>
    </form>
</div>

{{-- Coupons List Bento Card --}}
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div class="border-b border-slate-100 pb-3">
        <h2 class="text-base font-medium text-slate-900">Daftar kupon promo aktif</h2>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">Pantau riwayat penggunaan kupon dan kuota penukaran.</p>
    </div>

    <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
        <table class="arc-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nilai diskon</th>
                    <th>Penggunaan</th>
                    <th>Masa berlaku</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($coupons as $c)
                    <tr>
                        <td class="font-mono-clean font-medium text-xs text-slate-900">{{ $c->code }}</td>
                        <td class="tabular-nums font-medium text-xs text-teal-800">
                            {{ $c->discount_type === 'percent' ? $c->discount_value.'%' : 'Rp '.number_format($c->discount_value, 0, ',', '.') }}
                        </td>
                        <td class="tabular-nums text-xs font-normal text-slate-700">
                            {{ $c->used_count }} / {{ $c->max_uses === 0 ? 'Unlimited' : $c->max_uses }}
                        </td>
                        <td class="tabular-nums text-xs font-normal text-slate-500">
                            {{ $c->expires_at?->format('d M Y') ?? 'Tanpa batas' }}
                        </td>
                        <td>
                            <span class="arc-badge {{ $c->is_active ? 'arc-badge-ok' : '' }}">
                                {{ $c->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-right space-x-1.5 whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.coupons.toggle', ['coupon' => $c->id]) }}" class="inline">
                                @csrf
                                <button type="submit" class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                                    {{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.coupons.delete', ['coupon' => $c->id]) }}" class="inline" onsubmit="return confirm('Hapus kupon {{ $c->code }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 px-4 text-center text-slate-500 font-normal text-xs">
                            Belum ada kupon promo yang dibuat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
