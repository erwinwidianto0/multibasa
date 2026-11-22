<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'MultiBasa — Plugin Terjemahan AI WordPress BYOK')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/multibasa-logo.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/multibasa-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 min-h-16 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-slate-900 no-underline">
                <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-8 h-8 rounded-lg shrink-0" width="32" height="32">
                <span class="font-bold text-base tracking-tight">MultiBasa</span>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600" aria-label="Utama">
                <a href="{{ route('home') }}#fitur" class="hover:text-slate-900">Fitur</a>
                <a href="{{ route('home') }}#harga" class="hover:text-slate-900">Harga</a>
                <a href="{{ route('home') }}#perbandingan" class="hover:text-slate-900">Free vs Pro</a>
                <a href="{{ route('home') }}#faq" class="hover:text-slate-900">FAQ</a>
            </nav>

            <div class="flex flex-wrap items-center gap-2">
                @auth
                    @if(auth()->user()->is_admin)
                        <a href="{{ route('admin.index') }}" class="ui-btn-secondary !py-1.5 !px-2.5 sm:!px-3 !text-xs">Admin</a>
                    @endif
                    <a href="{{ route('dashboard') }}" class="ui-btn-primary !py-1.5 !px-3 !text-xs">Portal</a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="ui-btn-secondary !py-1.5 !px-2.5 sm:!px-3 !text-xs">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="ui-btn-secondary !py-1.5 !px-3 !text-xs">Masuk</a>
                    <a href="{{ route('home') }}#harga" class="ui-btn-primary !py-1.5 !px-3 !text-xs">Beli Lisensi</a>
                @endauth
            </div>
        </div>
        <nav class="md:hidden border-t border-slate-100 bg-slate-50/70 px-4 py-2 flex items-center justify-between gap-3 text-xs font-medium text-slate-600 overflow-x-auto" aria-label="Navigasi Mobile">
            <a href="{{ route('home') }}#fitur" class="hover:text-slate-900 whitespace-nowrap">Fitur</a>
            <a href="{{ route('home') }}#harga" class="hover:text-slate-900 whitespace-nowrap">Harga</a>
            <a href="{{ route('home') }}#perbandingan" class="hover:text-slate-900 whitespace-nowrap">Free vs Pro</a>
            <a href="{{ route('home') }}#faq" class="hover:text-slate-900 whitespace-nowrap">FAQ</a>
        </nav>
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
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-6 h-6 rounded-md shrink-0" width="24" height="24">
                <span><strong class="text-slate-800">MultiBasa</strong> — Plugin Terjemahan AI WordPress BYOK (Tanpa Biaya Per Kata).</span>
            </div>
            <div class="flex items-center gap-5">
                <a href="{{ route('home') }}#harga" class="hover:text-slate-900">Paket Harga</a>
                <a href="{{ route('login') }}" class="hover:text-slate-900">Portal Pelanggan</a>
                <span>&copy; {{ date('Y') }} MultiBasa</span>
            </div>
        </div>
    </footer>
    <script>
        window.mlbsCopyText = function (btn, text) {
            const value = String(text || '').trim();
            if (!value) return;
            const done = function () {
                if (!btn) return;
                const orig = btn.dataset.origLabel || btn.textContent;
                btn.dataset.origLabel = orig;
                btn.textContent = 'Tersalin';
                setTimeout(function () { btn.textContent = orig; }, 1600);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(value).then(done).catch(function () {});
                return;
            }
            const ta = document.createElement('textarea');
            ta.value = value;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); done(); } catch (e) {}
            document.body.removeChild(ta);
        };
    </script>
</body>
</html>
