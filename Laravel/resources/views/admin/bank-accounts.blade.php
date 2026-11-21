@extends('layouts.admin')

@section('title', 'Rekening Bank Manual — MultiBasa Admin')

@section('admin_content')
<div class="ui-card p-6">
    <h1 class="text-lg font-bold text-slate-900">Tambah Rekening Bank Tujuan</h1>
    <p class="text-xs text-slate-500 mt-0.5">Rekening aktif akan muncul di pilihan Manual Bank Transfer halaman checkout.</p>

    <form method="POST" action="{{ route('admin.bank-accounts.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bank</label>
            <input type="text" name="bank_name" required placeholder="Contoh: BCA, Mandiri, BRI, BSI" class="ui-input">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Rekening</label>
            <input type="text" name="account_number" required placeholder="8210459901" class="ui-input font-mono-clean">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Atas Nama</label>
            <input type="text" name="account_holder" required placeholder="PT MultiBasa Digital Nusantara" class="ui-input">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Cabang (Opsional)</label>
            <input type="text" name="branch" placeholder="KCU Jakarta" class="ui-input">
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="ui-btn-primary">Simpan Rekening</button>
        </div>
    </form>
</div>

<div class="ui-card p-6">
    <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Rekening Bank</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <th class="py-2.5 px-3">Bank</th>
                    <th class="py-2.5 px-3">Nomor Rekening</th>
                    <th class="py-2.5 px-3">Atas Nama</th>
                    <th class="py-2.5 px-3">Status</th>
                    <th class="py-2.5 px-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($accounts as $acc)
                    <tr>
                        <td class="py-3 px-3 font-semibold">{{ $acc->bank_name }}</td>
                        <td class="py-3 px-3 font-mono-clean">{{ $acc->account_number }}</td>
                        <td class="py-3 px-3">{{ $acc->account_holder }}</td>
                        <td class="py-3 px-3">
                            <span class="ui-badge {{ $acc->is_active ? 'ui-badge-ok' : '' }}">{{ $acc->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="py-3 px-3 text-right space-x-2">
                            <form method="POST" action="{{ route('admin.bank-accounts.toggle', ['bankAccount' => $acc->id]) }}" class="inline">
                                @csrf
                                <button type="submit" class="ui-btn-secondary !py-1 !px-2.5 !text-xs">{{ $acc->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.bank-accounts.delete', ['bankAccount' => $acc->id]) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="ui-btn-danger !py-1 !px-2.5 !text-xs">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
