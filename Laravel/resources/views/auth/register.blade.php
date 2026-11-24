@extends('layouts.app')

@section('title', 'Daftar Akun: MultiBasa')

@section('content')
<div class="relative min-h-[82vh] flex items-center justify-center px-4 py-12 overflow-hidden">
    {{-- Arc Subtle Background Concentric Rings (login-centered block) --}}
    <div class="absolute inset-0 flex items-center justify-center pointer-events-none -z-10" aria-hidden="true">
        <svg class="w-[840px] h-[840px] opacity-[0.045] text-slate-900" viewBox="0 0 840 840" fill="none">
            <circle cx="420" cy="420" r="140" stroke="currentColor" stroke-width="1" />
            <circle cx="420" cy="420" r="260" stroke="currentColor" stroke-width="1" stroke-dasharray="4 6" />
            <circle cx="420" cy="420" r="380" stroke="currentColor" stroke-width="1" />
        </svg>
    </div>

    {{-- Arc Unified Centered Registration Card --}}
    <div class="w-full max-w-[420px] border border-slate-200/90 rounded-[24px] bg-white p-7 sm:p-8 space-y-6">
        <div class="space-y-2">
            <div class="flex items-center gap-2 mb-2">
                <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-7 h-7 rounded-lg shrink-0" width="28" height="28">
                <span class="font-medium text-[15px] tracking-tight text-slate-900">MultiBasa</span>
            </div>
            <h1 class="text-xl font-medium tracking-tight text-slate-900">Buat akun pelanggan</h1>
            <p class="text-xs text-slate-500 font-normal leading-relaxed">
                Satu akun terpusat untuk mengelola seluruh lisensi, domain aktif, dan faktur transaksi Anda.
            </p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1" for="name">Nama lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="Nama Anda" class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1" for="email">Alamat email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="nama@domain.com" class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1" for="whatsapp">Nomor WhatsApp (opsional)</label>
                <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp') }}" placeholder="0812xxxxxxxx" class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1" for="password">Kata sandi (min. 8 karakter)</label>
                <input id="password" name="password" type="password" required minlength="8" placeholder="••••••••" class="arc-input !rounded-[14px]">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1" for="password_confirmation">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" placeholder="••••••••" class="arc-input !rounded-[14px]">
            </div>
            <button type="submit" class="arc-btn-primary w-full !py-2.5 !text-xs !rounded-[14px]">Buat akun sekarang</button>
        </form>

        <div class="text-xs text-slate-500 pt-3 border-t border-slate-100 text-center font-normal">
            Sudah memiliki akun? <a href="{{ route('login') }}" class="text-teal-700 font-medium hover:underline">Masuk di sini</a>
        </div>
    </div>
</div>
@endsection
