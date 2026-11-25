@extends('layouts.portal')

@section('title', 'Keamanan Akun: Customer Portal MultiBasa')
@section('page_title', 'Keamanan Akun')

@section('portal_content')
<div class="space-y-8">
    {{-- Page Header --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">Keamanan &amp; Profil Akun</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                Kelola identitas pemilik akun, perbarui kata sandi login, dan pastikan proteksi akses lisensi Anda tetap aman.
            </p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-mono-clean text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/80 dark:border-emerald-800/60">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                <span>Sesi Terautentikasi</span>
            </span>
        </div>
    </div>

    {{-- Profile Details Bento Card --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-5 shadow-2xs">
        <div class="border-b border-slate-100 dark:border-slate-800 pb-4">
            <h2 class="text-base font-medium text-slate-900 dark:text-white">Informasi Profil Pelanggan</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">Identitas akun yang terasosiasi dengan lisensi dan faktur Anda.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-xs">
            <div class="space-y-1">
                <div class="text-slate-500 dark:text-slate-400 font-normal">Nama Lengkap</div>
                <div class="text-sm font-medium text-slate-900 dark:text-white">{{ $user->name }}</div>
            </div>

            <div class="space-y-1">
                <div class="text-slate-500 dark:text-slate-400 font-normal">Alamat Email Terdaftar</div>
                <div class="text-sm font-mono-clean font-medium text-slate-900 dark:text-white">{{ $user->email }}</div>
            </div>

            <div class="space-y-1">
                <div class="text-slate-500 dark:text-slate-400 font-normal">Tanggal Pendaftaran</div>
                <div class="text-sm tabular-nums font-normal text-slate-900 dark:text-white">{{ $user->created_at->format('d M Y H:i') }}</div>
            </div>
        </div>
    </div>

    {{-- Change Password Form Card --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-5 shadow-2xs">
        <div class="border-b border-slate-100 dark:border-slate-800 pb-4">
            <h2 class="text-base font-medium text-slate-900 dark:text-white">Ubah Kata Sandi</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                Gunakan kombinasi minimal 8 karakter huruf, angka, dan simbol untuk keamanan maksimal akun Anda.
            </p>
        </div>

        <form method="POST" action="{{ route('portal.password.update') }}" class="space-y-5 max-w-xl">
            @csrf

            <div class="space-y-1.5">
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300" for="current_password">
                    Kata Sandi Saat Ini <span class="text-red-500">*</span>
                </label>
                <input id="current_password" name="current_password" type="password" required
                       class="arc-input !rounded-xl"
                       placeholder="Masukkan kata sandi lama Anda">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300" for="new_password">
                        Kata Sandi Baru <span class="text-red-500">*</span>
                    </label>
                    <input id="new_password" name="password" type="password" required minlength="8"
                           class="arc-input !rounded-xl"
                           placeholder="Min. 8 karakter">
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300" for="new_password_confirmation">
                        Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span>
                    </label>
                    <input id="new_password_confirmation" name="password_confirmation" type="password" required minlength="8"
                           class="arc-input !rounded-xl"
                           placeholder="Ulangi kata sandi baru">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs !rounded-xl">
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>

    {{-- Security Best Practices Card --}}
    <div class="border border-slate-200/90 dark:border-slate-800/80 rounded-[20px] bg-white dark:bg-[#121620] p-6 sm:p-7 space-y-4 shadow-2xs">
        <div class="space-y-1">
            <h3 class="text-sm font-medium text-slate-900 dark:text-white">Prinsip Keamanan Akun &amp; Kunci Lisensi MultiBasa</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                MultiBasa memprioritaskan kedaulatan data dan keamanan penuh pengguna:
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-slate-900 dark:text-white">Kunci Lisensi Terenkripsi</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    Kunci lisensi Anda dienkripsi dengan standar industri pada database dan hanya dikirimkan melalui saluran HTTPS terverifikasi.
                </p>
            </div>

            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-slate-900 dark:text-white">Proteksi Bukti Pembayaran</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    Seluruh dokumen bukti transfer disimpan pada private storage tertutup yang hanya dapat diakses oleh admin melalui signed route resmi.
                </p>
            </div>

            <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#151924] space-y-1.5">
                <div class="font-medium text-slate-900 dark:text-white">Kedaulatan API Key AI</div>
                <p class="text-slate-600 dark:text-slate-400 font-normal">
                    Kunci API AI (Gemini, DeepL, OpenAI) Anda hanya tersimpan di WordPress lokal Anda dengan enkripsi AES-256-GCM, tanpa pernah dikirim ke server MultiBasa.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
