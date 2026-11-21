@extends('layouts.app')

@section('title', 'Buat Kata Sandi Baru — MultiBasa')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="ui-card p-7">
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Buat Kata Sandi Baru</h1>
        <p class="text-sm text-slate-600 mt-1">Gunakan minimal 8 karakter untuk mengamankan akses Customer Portal Anda.</p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="ui-input">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1" for="password">Kata Sandi Baru</label>
                <input id="password" name="password" type="password" required minlength="8" class="ui-input">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1" for="password_confirmation">Ulangi Kata Sandi Baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="ui-input">
            </div>
            <button type="submit" class="ui-btn-primary w-full">Simpan Kata Sandi Baru</button>
        </form>
    </div>
</div>
@endsection
