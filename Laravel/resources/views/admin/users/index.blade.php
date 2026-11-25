@extends('layouts.admin')

@section('title', 'Manajemen Pengguna: MultiBasa Admin')
@section('page_title', 'Manajemen Pengguna')

@section('admin_content')
<div class="space-y-6">
    {{-- Header & Primary Action --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                Manajemen Pengguna &amp; Hak Akses
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                Kelola akun administrator, pelanggan berlisensi, riwayat transaksi, dan hak akses portal.
            </p>
        </div>
        <div>
            <a href="{{ route('admin.users.create') }}" class="arc-btn-primary !text-xs !py-2 !px-4 inline-flex items-center gap-2 shadow-xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Pengguna Baru</span>
            </a>
        </div>
    </div>

    {{-- Status Alerts --}}
    @if(session('status'))
        <div class="p-4 rounded-2xl bg-teal-50 dark:bg-teal-950/40 border border-teal-200 dark:border-teal-800 text-teal-900 dark:text-teal-200 text-xs flex items-center gap-2.5">
            <svg class="w-4 h-4 text-teal-700 dark:text-teal-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="font-medium">{{ session('status') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200 text-xs space-y-1">
            <div class="font-medium">Terjadi kendala:</div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-700 dark:text-rose-300">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Bento Metric Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pengguna</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['total_users']) }}</div>
            <div class="text-[11px] text-slate-400 font-normal">Seluruh akun terdaftar</div>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
            <span class="text-xs font-medium text-teal-700 dark:text-teal-400">Administrator</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['admin_users']) }}</div>
            <div class="text-[11px] text-slate-400 font-normal">Hak akses Super Admin</div>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Pelanggan Berlisensi</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['licensed_users']) }}</div>
            <div class="text-[11px] text-slate-400 font-normal">Memiliki lisensi aktif</div>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Registrasi Bulan Ini</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['new_this_month']) }}</div>
            <div class="text-[11px] text-slate-400 font-normal">{{ now()->translatedFormat('F Y') }}</div>
        </div>
    </div>

    {{-- Filter, Search & Table Bento Card --}}
    <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
        {{-- Toolbar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Daftar Pengguna Terdaftar</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">Cari berdasarkan nama, alamat email, atau nomor WhatsApp.</p>
            </div>

            <form method="GET" action="{{ route('admin.users') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, email, WA..." class="arc-input !w-48 sm:!w-64 !py-1.5 !text-xs">
                
                <select name="role" class="arc-input !w-auto !py-1.5 !text-xs">
                    <option value="">Semua Role</option>
                    <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Administrator</option>
                    <option value="customer" {{ $role === 'customer' ? 'selected' : '' }}>Pelanggan</option>
                </select>

                <button type="submit" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs">Filter</button>
                @if($search !== '' || $role !== '')
                    <a href="{{ route('admin.users') }}" class="text-xs text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 underline">Reset</a>
                @endif
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Kontak</th>
                        <th>Lisensi</th>
                        <th>Order</th>
                        <th>Terdaftar</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr class="align-top">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700 flex items-center justify-center font-medium text-xs shrink-0">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-medium text-xs text-slate-900 dark:text-white flex items-center gap-2">
                                            <span>{{ $user->name }}</span>
                                            @if($user->id === auth()->id())
                                                <span class="text-[10px] text-teal-700 dark:text-teal-400 bg-teal-50 dark:bg-teal-950/60 border border-teal-200/80 dark:border-teal-800 px-1.5 py-0.2 rounded font-normal">Anda</span>
                                            @endif
                                        </div>
                                        <div class="mt-1">
                                            @if($user->is_admin)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-mono-clean font-medium bg-teal-50 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300 border border-teal-200/80 dark:border-teal-800/60">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-teal-600 dark:bg-teal-400"></span>
                                                    Administrator
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-mono-clean font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200/80 dark:border-slate-700">
                                                    Pelanggan
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="text-xs font-normal">
                                <div class="flex items-center gap-1.5 font-mono-clean text-slate-700 dark:text-slate-300">
                                    <span>{{ $user->email }}</span>
                                    @if($user->hasVerifiedEmail())
                                        <span class="text-emerald-600 dark:text-emerald-400" title="Email terverifikasi">
                                            <svg class="w-3.5 h-3.5 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </span>
                                    @else
                                        <span class="text-amber-500" title="Email belum diverifikasi">
                                            <svg class="w-3.5 h-3.5 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                            </svg>
                                        </span>
                                    @endif
                                </div>
                                @if(!empty($user->whatsapp))
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 flex items-center gap-1">
                                        <span>WA:</span>
                                        <a href="https://wa.me/{{ preg_replace('/\D+/', '', $user->whatsapp) }}" target="_blank" class="hover:underline text-teal-700 dark:text-teal-400 font-mono-clean">
                                            {{ $user->whatsapp }}
                                        </a>
                                    </div>
                                @else
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">-</div>
                                @endif
                            </td>

                            <td class="text-xs tabular-nums font-normal">
                                @if($user->licenses_count > 0)
                                    <span class="inline-flex items-center gap-1 font-medium text-slate-900 dark:text-white">
                                        {{ $user->licenses_count }} lisensi
                                    </span>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500">0 lisensi</span>
                                @endif
                            </td>

                            <td class="text-xs tabular-nums font-normal">
                                <span class="text-slate-700 dark:text-slate-300">{{ $user->orders_count }} transaksi</span>
                            </td>

                            <td class="text-xs tabular-nums text-slate-500 dark:text-slate-400 font-normal">
                                {{ $user->created_at->format('d M Y') }}
                            </td>

                            <td class="text-right text-xs">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                                        Edit
                                    </a>

                                    @if($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.delete', $user) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun {{ addslashes($user->name) }}? Tindakan ini tidak dapat dibatalkan.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1 rounded text-slate-400 hover:text-red-600 dark:hover:text-red-400 transition-colors" title="Hapus pengguna">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500 dark:text-slate-400 font-normal text-xs">
                                Tidak ada data pengguna yang sesuai dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($users->hasPages())
            <div class="pt-2">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
