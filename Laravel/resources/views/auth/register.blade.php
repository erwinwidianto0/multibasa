@extends('layouts.app')

@section('title', 'Daftar Akun — MultiBasa')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="ui-card p-7">
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Buat Akun MultiBasa</h1>
        <p class="text-sm text-slate-600 mt-1">Satu akun untuk seluruh lisensi dan riwayat invoice Anda.</p>

        <form method="POST" action="{{ route('register.submit') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1" for="name">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required class="ui-input">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="ui-input">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1" for="whatsapp">Nomor WhatsApp (Opsional)</label>
                <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp') }}" placeholder="0812xxxxxxxx" class="ui-input">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1" for="password">Kata Sandi</label>
                <input id="password" name="password" type="password" required minlength="8" class="ui-input">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1" for="password_confirmation">Ulangi Kata Sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="ui-input">
            </div>
            <button type="submit" class="ui-btn-primary w-full">Buat Akun</button>
        </form>

        <p class="text-sm text-slate-600 mt-5 text-center">
            Sudah punya akun? <a href="{{ route('login') }}" class="text-teal-700 font-semibold hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
