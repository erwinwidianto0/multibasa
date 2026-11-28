<aside class="arc-auth-aside" aria-label="{{ __('auth.aside_eyebrow') }}">
    <div class="space-y-4">
        <div class="arc-auth-aside-eyebrow">{{ __('auth.aside_eyebrow') }}</div>
        <h2 class="text-lg font-medium tracking-tight text-[var(--foreground)] leading-snug">
            {{ __('auth.aside_title') }}
        </h2>
        <p class="text-xs text-[var(--text-secondary)] leading-relaxed">
            {{ __('auth.aside_desc') }}
        </p>

        <ul class="arc-auth-aside-list pt-2">
            <li class="arc-auth-aside-item">
                <span class="arc-auth-aside-icon" aria-hidden="true">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <div class="text-xs font-medium text-[var(--foreground)]">{{ __('auth.aside_pt1_title') }}</div>
                    <p class="text-[11.5px] text-[var(--text-secondary)] leading-relaxed mt-0.5">{{ __('auth.aside_pt1_desc') }}</p>
                </div>
            </li>
            <li class="arc-auth-aside-item">
                <span class="arc-auth-aside-icon" aria-hidden="true">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <div class="text-xs font-medium text-[var(--foreground)]">{{ __('auth.aside_pt2_title') }}</div>
                    <p class="text-[11.5px] text-[var(--text-secondary)] leading-relaxed mt-0.5">{{ __('auth.aside_pt2_desc') }}</p>
                </div>
            </li>
            <li class="arc-auth-aside-item">
                <span class="arc-auth-aside-icon" aria-hidden="true">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <div class="text-xs font-medium text-[var(--foreground)]">{{ __('auth.aside_pt3_title') }}</div>
                    <p class="text-[11.5px] text-[var(--text-secondary)] leading-relaxed mt-0.5">{{ __('auth.aside_pt3_desc') }}</p>
                </div>
            </li>
        </ul>
    </div>

    <div class="pt-4 border-t border-[var(--border)] text-[11.5px] text-[var(--text-muted)] leading-relaxed">
        {{ __('auth.aside_note') }}
        <a href="{{ lroute('contact') }}" class="text-[var(--accent-strong)] font-medium hover:underline ml-0.5">{{ __('nav.contact') }} &rarr;</a>
    </div>
</aside>
