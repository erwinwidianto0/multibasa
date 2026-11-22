<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin Panel — MultiBasa')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/multibasa-logo.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/multibasa-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-15 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.index') }}" class="flex items-center gap-2 text-slate-900 no-underline">
                    <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-7 h-7 rounded-md shrink-0" width="28" height="28">
                    <span class="font-bold text-sm">MultiBasa Admin</span>
                </a>
                <span class="ui-badge ui-badge-accent">License Server</span>
            </div>
            <div class="flex items-center gap-3 text-xs">
                <a href="{{ route('home') }}" class="text-slate-600 hover:text-slate-900">Lihat Storefront</a>
                <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Portal User</a>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="ui-btn-secondary !py-1 !px-2.5 !text-xs">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 grid grid-cols-1 lg:grid-cols-[220px_minmax(0,1fr)] gap-6 items-start">
        <aside class="ui-card p-2 flex flex-row lg:flex-col gap-1 overflow-x-auto">
            @php
                $nav = [
                    ['route' => 'admin.index', 'label' => 'Ringkasan'],
                    ['route' => 'admin.orders', 'label' => 'Order & Verifikasi'],
                    ['route' => 'admin.bank-accounts', 'label' => 'Rekening Bank'],
                    ['route' => 'admin.licenses', 'label' => 'Lisensi'],
                    ['route' => 'admin.releases', 'label' => 'Rilis Pro (.zip)'],
                    ['route' => 'admin.coupons', 'label' => 'Kupon Promo'],
                    ['route' => 'admin.webhooks', 'label' => 'Log Webhook'],
                ];
            @endphp
            @foreach($nav as $item)
                @php $active = request()->routeIs($item['route']); @endphp
                <a href="{{ route($item['route']) }}"
                   class="px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap border {{ $active ? 'bg-teal-50 border-teal-200 text-teal-800 font-semibold' : 'border-transparent text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </aside>

        <main class="space-y-5 min-w-0">
            @if(session('status'))
                <div class="rounded-lg border border-teal-200 bg-teal-50 text-teal-900 px-4 py-3 text-sm font-medium">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 text-red-800 px-4 py-3 text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('admin_content')
        </main>
    </div>
</body>
</html>
