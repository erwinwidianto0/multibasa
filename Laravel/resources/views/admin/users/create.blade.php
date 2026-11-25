@extends('layouts.admin')

@section('title', 'Tambah Pengguna Baru: MultiBasa Admin')
@section('page_title', 'Tambah Pengguna Baru')

@section('admin_content')
<div class="space-y-6 max-w-4xl">
    {{-- Header & Back Navigation --}}
    <div class="flex items-center justify-between pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div>
            <a href="{{ route('admin.users') }}" class="inline-flex items-center gap-1.5 text-xs text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 mb-1 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke Manajemen User</span>
            </a>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                Tambah Pengguna Baru
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                Daftarkan akun pengguna baru ke dalam sistem portal dan tentukan hak aksesnya.
            </p>
        </div>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200 text-xs space-y-1">
            <div class="font-medium">Terdapat kesalahan pada isian form:</div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-700 dark:text-rose-300">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Create Form Bento Card --}}
    <div class="arc-bento-card p-6 sm:p-8 bg-white dark:bg-[#121620] space-y-6">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                {{-- Nama Lengkap --}}
                <div class="space-y-1.5">
                    <label for="name" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Nama Lengkap <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="Contoh: Erwin Widianto" class="arc-input">
                </div>

                {{-- Alamat Email --}}
                <div class="space-y-1.5">
                    <label for="email" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Alamat Email <span class="text-red-500">*</span>
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="klien@perusahaan.com" class="arc-input">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-normal">Digunakan untuk autentikasi login dan penerimaan kredensial.</p>
                </div>

                {{-- Nomor WhatsApp --}}
                <div class="space-y-1.5 sm:col-span-2">
                    <label for="whatsapp" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Nomor WhatsApp (Opsional)
                    </label>
                    <input type="text" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" placeholder="08123456789 atau +628123456789" class="arc-input font-mono-clean">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-normal">Nomor aktif untuk verifikasi pesanan atau bantuan darurat.</p>
                </div>

                {{-- Kata Sandi --}}
                <div class="space-y-1.5">
                    <label for="password" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Kata Sandi <span class="text-red-500">*</span>
                    </label>
                    <input type="password" id="password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="arc-input">
                </div>

                {{-- Konfirmasi Kata Sandi --}}
                <div class="space-y-1.5">
                    <label for="password_confirmation" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Konfirmasi Kata Sandi <span class="text-red-500">*</span>
                    </label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi" class="arc-input">
                </div>
            </div>

            {{-- Role Administrator Toggle --}}
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="is_admin" value="1" {{ old('is_admin') ? 'checked' : '' }} class="mt-0.5 rounded text-teal-600 focus:ring-teal-500">
                    <div>
                        <div class="text-xs font-medium text-slate-900 dark:text-white">Tetapkan sebagai Administrator</div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal leading-relaxed mt-0.5">
                            Memberikan akses penuh ke Super Admin Panel (/admin), verifikasi pembayaran, manajemen lisensi, dan pengaturan sistem.
                        </p>
                    </div>
                </label>
            </div>

            {{-- Action Buttons --}}
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                <a href="{{ route('admin.users') }}" class="arc-btn-secondary !py-2 !px-4 !text-xs">
                    Batal
                </a>
                <button type="submit" class="arc-btn-primary !py-2 !px-5 !text-xs">
                    Simpan Pengguna Baru
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
