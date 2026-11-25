@extends('layouts.admin')

@section('title', 'Rekening Bank Manual: MultiBasa Admin')
@section('page_title', 'Rekening Bank')

@section('admin_content')
{{-- Add Bank Account Form Bento Card --}}
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div>
        <h1 class="text-base font-medium text-slate-900">Tambah rekening bank tujuan</h1>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">Rekening aktif akan muncul di pilihan Manual Bank Transfer halaman checkout pelanggan.</p>
    </div>

    <form method="POST" action="{{ route('admin.bank-accounts.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Nama bank</label>
            <input type="text" name="bank_name" required placeholder="Contoh: BCA, Mandiri, BRI, BSI" class="arc-input">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Nomor rekening</label>
            <input type="text" name="account_number" required placeholder="8210459901" class="arc-input font-mono-clean">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Atas nama pemilik rekening</label>
            <input type="text" name="account_holder" required placeholder="PT MultiBasa Digital Nusantara" class="arc-input">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Cabang kantor bank (opsional)</label>
            <input type="text" name="branch" placeholder="KCU Jakarta Thamrin" class="arc-input">
        </div>
        <div class="sm:col-span-2 pt-1">
            <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs shadow-xs">Simpan rekening bank</button>
        </div>
    </form>
</div>

{{-- Bank Accounts List Bento Card --}}
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div class="border-b border-slate-100 pb-3">
        <h2 class="text-base font-medium text-slate-900">Daftar rekening bank penerima</h2>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">Rekening aktif ditandai dengan badge status hijau.</p>
    </div>

    <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
        <table class="arc-table">
            <thead>
                <tr>
                    <th>Bank</th>
                    <th>Nomor rekening</th>
                    <th>Atas nama</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($accounts as $acc)
                    <tr>
                        <td class="font-medium text-xs text-slate-900">{{ $acc->bank_name }}</td>
                        <td class="font-mono-clean text-xs text-slate-700">{{ $acc->account_number }}</td>
                        <td class="text-xs text-slate-600 font-normal">
                            {{ $acc->account_holder }}
                            @if($acc->branch)
                                <span class="text-slate-400">· {{ $acc->branch }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="arc-badge {{ $acc->is_active ? 'arc-badge-ok' : '' }}">
                                {{ $acc->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-right space-x-2">
                            <form method="POST" action="{{ route('admin.bank-accounts.toggle', ['bankAccount' => $acc->id]) }}" class="inline">
                                @csrf
                                <button type="submit" class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                                    {{ $acc->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.bank-accounts.delete', ['bankAccount' => $acc->id]) }}" class="inline" onsubmit="return confirm('Hapus rekening {{ $acc->bank_name }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-6 px-3 text-center text-slate-500 font-normal text-xs">
                            Belum ada rekening bank yang tersimpan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
