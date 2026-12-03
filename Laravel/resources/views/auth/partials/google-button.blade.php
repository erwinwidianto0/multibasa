@if(! empty($googleLoginReady))
    <div class="relative my-4 flex items-center justify-center" aria-hidden="true">
        <div class="w-full border-t border-white/15"></div>
        <span class="px-3 text-[11px] uppercase tracking-wider text-slate-400 bg-transparent shrink-0">
            {{ __('auth.or_divider') }}
        </span>
        <div class="w-full border-t border-white/15"></div>
    </div>

    <a href="{{ lroute('auth.google.redirect') }}"
       class="w-full inline-flex items-center justify-center gap-2.5 rounded-xl border border-slate-200/80 dark:border-slate-700/80 bg-white dark:bg-slate-900/90 hover:bg-slate-50 dark:hover:bg-slate-800 px-4 py-2.5 text-sm font-medium text-slate-800 dark:text-slate-100 shadow-xs transition-colors">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
            <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.1-2.96l-3.88-3.05c-1.09.73-2.49 1.16-4.22 1.16-3.24 0-5.98-2.19-6.96-5.13H1.04v3.14C3.05 21.14 7.21 24 12 24Z"/>
            <path fill="#FBBC05" d="M5.04 14.02A7.18 7.18 0 0 1 4.66 12c0-.7.13-1.38.38-2.02V6.84H1.04A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.04 5.16l4-3.14Z"/>
            <path fill="#EA4335" d="M12 4.75c1.8 0 3.41.62 4.68 1.83l3.51-3.51C18.07 1.19 15.3 0 12 0 7.21 0 3.05 2.86 1.04 6.84l4 3.14C6.02 6.94 8.76 4.75 12 4.75Z"/>
        </svg>
        <span>{{ __('auth.continue_with_google') }}</span>
    </a>
@endif
