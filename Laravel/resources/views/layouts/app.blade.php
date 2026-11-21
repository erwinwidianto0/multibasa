<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'MultiBasa — Plugin Terjemahan AI WordPress BYOK')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-slate-900 no-underline">
                <span class="w-8 h-8 rounded-lg bg-teal-700 text-white font-bold text-sm inline-flex items-center justify-center tracking-tight">MB</span>
                <span class="font-bold text-base tracking-tight">MultiBasa</span>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600" aria-label="Utama">
                <a href="{{ route('home') }}#fitur" class="hover:text-slate-900">Fitur</a>
                <a href="{{ route('home') }}#harga" class="hover:text-slate-900">Harga</a>
                <a href="{{ route('home') }}#perbandingan" class="hover:text-slate-900">Free vs Pro</a>
                <a href="{{ route('home') }}#faq" class="hover:text-slate-900">FAQ</a>
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    @if(auth()->user()->is_admin)
                        <a href="{{ route('admin.index') }}" class="ui-btn-secondary !py-1.5 !px-3 !text-xs">Admin Panel</a>
                    @endif
                    <a href="{{ route('dashboard') }}" class="ui-btn-primary !py-1.5 !px-3.5 !text-xs">Customer Portal</a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="ui-btn-secondary !py-1.5 !px-3 !text-xs">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="ui-btn-secondary !py-1.5 !px-3.5 !text-xs">Masuk</a>
                    <a href="{{ route('home') }}#harga" class="ui-btn-primary !py-1.5 !px-3.5 !text-xs">Beli Lisensi</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if(session('status'))
            <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-5">
                <div class="rounded-lg border border-teal-200 bg-teal-50 text-teal-900 px-4 py-3 text-sm font-medium">
                    {{ session('status') }}
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-5">
                <div class="rounded-lg border border-red-200 bg-red-50 text-red-800 px-4 py-3 text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-t border-slate-200 mt-16">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-sm text-slate-500">
            <div>
                <strong class="text-slate-800">MultiBasa</strong> — Plugin Terjemahan AI WordPress BYOK (Tanpa Biaya Per Kata).
            </div>
            <div class="flex items-center gap-5">
                <a href="{{ route('home') }}#harga" class="hover:text-slate-900">Paket Harga</a>
                <a href="{{ route('login') }}" class="hover:text-slate-900">Portal Pelanggan</a>
                <span>&copy; {{ date('Y') }} MultiBasa</span>
            </div>
        </div>
    </footer>
</body>
</html>
