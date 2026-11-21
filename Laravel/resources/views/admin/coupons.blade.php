@extends('layouts.admin')

@section('title', 'Kupon Promo — MultiBasa Admin')

@section('admin_content')
<div class="ui-card p-6">
    <h1 class="text-lg font-bold text-slate-900">Buat Kupon Promo</h1>
    <form method="POST" action="{{ route('admin.coupons.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-4 mt-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Kupon</label>
            <input type="text" name="code" required placeholder="PROMO25" class="ui-input font-mono-clean uppercase">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe</label>
            <select name="discount_type" class="ui-input">
                <option value="percent">Persentase (%)</option>
                <option value="fixed">Nominal Tetap (Rp)</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nilai Diskon</label>
            <input type="number" name="discount_value" required min="1" class="ui-input tabular-nums">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Pakai (0=Unlimited)</label>
            <input type="number" name="max_uses" value="0" min="0" class="ui-input tabular-nums">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Berlaku s/d (Opsional)</label>
            <input type="date" name="expires_at" class="ui-input tabular-nums">
        </div>
        <div class="sm:col-span-5">
            <button type="submit" class="ui-btn-primary">Simpan Kupon</button>
        </div>
    </form>
</div>

<div class="ui-card p-6">
    <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Kupon</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <th class="py-2.5 px-3">Kode</th>
                    <th class="py-2.5 px-3">Diskon</th>
                    <th class="py-2.5 px-3">Terpakai</th>
                    <th class="py-2.5 px-3">Berlaku s/d</th>
                    <th class="py-2.5 px-3">Status</th>
                    <th class="py-2.5 px-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($coupons as $c)
                    <tr>
                        <td class="py-2.5 px-3 font-mono-clean font-bold">{{ $c->code }}</td>
                        <td class="py-2.5 px-3 tabular-nums">
                            {{ $c->discount_type === 'percent' ? $c->discount_value.'%' : 'Rp '.number_format($c->discount_value, 0, ',', '.') }}
                        </td>
                        <td class="py-2.5 px-3 tabular-nums">{{ $c->used_count }} / {{ $c->max_uses === 0 ? 'Unlimited' : $c->max_uses }}</td>
                        <td class="py-2.5 px-3 text-xs text-slate-500 tabular-nums">{{ $c->expires_at ? $c->expires_at->format('d M Y') : 'Tanpa Batas' }}</td>
                        <td class="py-2.5 px-3"><span class="ui-badge {{ $c->isUsable() ? 'ui-badge-ok' : '' }}">{{ $c->isUsable() ? 'Aktif' : 'Nonaktif / Habis' }}</span></td>
                        <td class="py-2.5 px-3 text-right">
                            <form method="POST" action="{{ route('admin.coupons.toggle', ['coupon' => $c->id]) }}" class="inline">
                                @csrf
                                <button type="submit" class="ui-btn-secondary !py-1 !px-2.5 !text-xs">{{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
