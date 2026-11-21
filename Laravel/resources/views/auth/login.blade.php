@extends('layouts.app')

@section('title', 'Masuk — MultiBasa')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="ui-card p-7">
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Masuk ke Customer Portal</h1>
        <p class="text-sm text-slate-600 mt-1">Kelola License Key, domain aktif, dan unduh pembaruan MultiBasa Pro.</p>

        <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="ui-input">
            </div>
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-sm font-medium text-slate-700" for="password">Kata Sandi</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-teal-700 hover:underline">Lupa kata sandi?</a>
                </div>
                <input id="password" name="password" type="password" required class="ui-input">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat sesi saya</span>
            </label>
            <button type="submit" class="ui-btn-primary w-full">Masuk</button>
        </form>

        <p class="text-sm text-slate-600 mt-5 text-center">
            Belum punya akun? <a href="{{ route('register') }}" class="text-teal-700 font-semibold hover:underline">Daftar sekarang</a>
        </p>
    </div>
</div>
@endsection
