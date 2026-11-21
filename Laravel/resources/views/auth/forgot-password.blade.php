@extends('layouts.app')

@section('title', 'Lupa Kata Sandi — MultiBasa')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="ui-card p-7">
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Atur Ulang Kata Sandi</h1>
        <p class="text-sm text-slate-600 mt-1">Masukkan email akun pembelian Anda untuk menerima tautan pembuatan kata sandi baru.</p>

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1" for="email">Email Terdaftar</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="ui-input">
            </div>
            <button type="submit" class="ui-btn-primary w-full">Kirim Tautan Reset</button>
        </form>

        <p class="text-sm text-slate-600 mt-5 text-center">
            Sudah ingat kata sandi? <a href="{{ route('login') }}" class="text-teal-700 font-semibold hover:underline">Kembali masuk</a>
        </p>
    </div>
</div>
@endsection
