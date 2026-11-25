<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Customer Portal: MultiBasa')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/multibasa-logo.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/multibasa-logo.png') }}">
    <script>
        (function() {
            try {
                const theme = localStorage.getItem('theme');
                const isDark = theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (isDark) {
                    document.documentElement.setAttribute('data-theme', 'dark');
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.setAttribute('data-theme', 'light');
                    document.documentElement.classList.remove('dark');
                }
            } catch(e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen arc-grid-canvas text-slate-900 selection:bg-teal-100 selection:text-teal-900">
    {{-- Arc Site Header (@uiarc/site-header studio layout) --}}
    <header class="arc-site-header sticky" id="siteHeader">
        <div class="arc-site-header-inner">
            <div class="arc-site-header-bar justify-between">
                <div class="arc-site-header-brand-slot">
                    <a href="{{ route('dashboard') }}" class="arc-site-header-brand group">
                        <img src="{{ asset('images/multibasa-logo.svg') }}" alt="MultiBasa" class="w-7 h-7 rounded-lg shrink-0 transition-transform group-hover:scale-105" width="28" height="28">
                        <span class="font-medium text-[15px] tracking-tight text-slate-900">MultiBasa Portal</span>
                    </a>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono-clean text-slate-600 bg-slate-100 border border-slate-200/80 ml-2">
                        Customer portal
                    </span>
                </div>
                <div class="arc-site-header-actions">
                    {{-- Arc Theme Toggle (Light / Dark) --}}
                    <button type="button" class="arc-theme-toggle" aria-label="Ganti mode tampilan (terang/gelap)" title="Ganti mode tampilan">
                        <svg class="w-4 h-4 arc-theme-icon-sun" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                        </svg>
                        <svg class="w-4 h-4 arc-theme-icon-moon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                        </svg>
                    </button>

                    @if(!empty($whatsappSupport))
                        <a href="https://wa.me/{{ $whatsappSupport }}?text={{ urlencode('Halo Support MultiBasa, saya butuh bantuan akun ' . (auth()->user()?->email ?? '')) }}"
                           target="_blank" rel="noopener noreferrer" class="arc-site-header-action secondary hidden sm:inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.312.045-.697.073-2.146-.525-1.745-.722-2.882-2.484-2.969-2.599-.087-.116-.708-.94-0.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.299.144.347.491 1.2.534 1.287.043.087.072.188.014.303-.058.116-.087.188-.173.289l-.26.303c-.087.087-.179.182-.077.357.101.174.453.747.971 1.209.668.594 1.232.781 1.406.868.174.087.275.072.376-.044.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.203c.043.072.043.419-.101.824z"/>
                            </svg>
                            <span>WhatsApp support</span>
                        </a>
                    @endif
                    <a href="{{ route('home') }}" class="arc-site-header-action secondary">Lihat storefront</a>
                    @if(auth()->check() && auth()->user()->is_admin)
                        <a href="{{ route('admin.index') }}" class="arc-site-header-action secondary">Panel admin</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="arc-site-header-action secondary">Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 grid grid-cols-1 lg:grid-cols-[240px_minmax(0,1fr)] gap-8 items-start">
        {{-- Sidebar Navigation (uiarc workspace-sidebar) --}}
        <aside class="space-y-4">
            {{-- User Profile Lockup --}}
            <div class="border border-slate-200/90 rounded-[20px] p-4 bg-white space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-teal-100 text-teal-900 border border-teal-200/80 flex items-center justify-center font-medium text-sm">
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="font-medium text-xs text-slate-900 truncate">{{ auth()->user()->name }}</div>
                        <div class="text-[11px] text-slate-500 truncate font-mono-clean">{{ auth()->user()->email }}</div>
                    </div>
                </div>
                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">Status akun</span>
                    <span class="inline-flex items-center gap-1 text-teal-800 font-medium">
                        <svg class="w-3 h-3 text-teal-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        <span>Terverifikasi</span>
                    </span>
                </div>
            </div>

            {{-- Navigation Card --}}
            <nav class="border border-slate-200/80 rounded-[20px] p-2 flex flex-row lg:flex-col gap-1 overflow-x-auto bg-white text-xs" aria-label="Navigasi portal">
                <a href="#summary" class="px-3 py-2 rounded-xl text-slate-700 hover:text-slate-900 hover:bg-slate-100/70 font-medium transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Ringkasan akun</span>
                </a>
                <a href="#licenses" class="px-3 py-2 rounded-xl text-slate-700 hover:text-slate-900 hover:bg-slate-100/70 font-medium transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                    <span>Lisensi pro saya</span>
                </a>
                <a href="#domains" class="px-3 py-2 rounded-xl text-slate-700 hover:text-slate-900 hover:bg-slate-100/70 font-medium transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                    </svg>
                    <span>Domain terhubung</span>
                </a>
                <a href="#orders" class="px-3 py-2 rounded-xl text-slate-700 hover:text-slate-900 hover:bg-slate-100/70 font-medium transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Riwayat order dan invoice</span>
                </a>
                <a href="#security" class="px-3 py-2 rounded-xl text-slate-700 hover:text-slate-900 hover:bg-slate-100/70 font-medium transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span>Keamanan akun</span>
                </a>
            </nav>

            {{-- Action & Support Card --}}
            <div class="border border-slate-200/80 rounded-[20px] p-4 bg-white space-y-3 text-xs">
                <div class="font-medium text-slate-900">Bantuan & Tindakan</div>
                <div class="space-y-2">
                    <a href="{{ route('pricing') }}" class="arc-btn-primary !w-full !py-2 !text-xs !rounded-[14px] text-center block">
                        Beli lisensi baru
                    </a>
                    <a href="{{ route('docs') }}" class="arc-btn-secondary !w-full !py-2 !text-xs !rounded-[14px] text-center block">
                        Panduan instalasi
                    </a>
                </div>
            </div>
        </aside>

        {{-- Main Portal Content Area --}}
        <main class="space-y-6 min-w-0">
            @if(session('status'))
                <div class="rounded-xl border border-teal-200 bg-teal-50/90 text-teal-950 px-4 py-3 text-sm font-normal">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50/90 text-red-900 px-4 py-3 text-sm font-normal">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('portal_content')
        </main>
    </div>
</body>
</html>
