@extends('layouts.app')

@section('title', __('features.page_title'))

@section('content')
{{-- Editorial Hero Section (@uiarc/hero-simple) --}}
<section class="relative pt-12 pb-14 lg:pt-16 lg:pb-16 border-b border-slate-200/80 dark:border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="max-w-3xl space-y-4">
            <h1 class="text-3xl sm:text-4xl lg:text-[44px] font-medium tracking-tight text-slate-900 leading-[1.15]">
                {{ __('features.hero_title') }}
            </h1>
            <p class="text-base text-slate-600 leading-relaxed font-normal">
                {{ __('features.hero_subtitle') }}
            </p>
        </div>

        {{-- 4-Fact Tabular Strip --}}
        <div class="mt-10 pt-8 border-t border-slate-200/80 grid grid-cols-2 md:grid-cols-4 gap-6 lg:gap-8">
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900">{{ __('features.fact1_val') }}</div>
                <div class="text-xs text-slate-500 font-normal">{!! __('features.fact1_desc') !!}</div>
            </div>
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900">AES-256-GCM</div>
                <div class="text-xs text-slate-500 font-normal">{{ __('features.fact2_desc') }}</div>
            </div>
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900">{{ __('features.fact3_val') }}</div>
                <div class="text-xs text-slate-500 font-normal">{!! __('features.fact3_desc') !!}</div>
            </div>
            <div class="space-y-1">
                <div class="font-mono text-2xl font-medium tracking-tight text-slate-900">PHP 8.2–8.4+</div>
                <div class="text-xs text-slate-500 font-normal">{{ __('features.fact4_desc') }}</div>
            </div>
        </div>
    </div>
</section>

{{-- Visual BYOK Network Topology & Data Pipeline --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-14">
    <div class="max-w-2xl mb-8 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
            {{ __('features.topo_title') }}
        </h2>
        <p class="text-sm text-slate-600 font-normal leading-relaxed">
            {{ __('features.topo_subtitle') }}
        </p>
    </div>

    <div class="arc-card p-6 sm:p-8 bg-white border-slate-200/90 shadow-2xs space-y-8">
        {{-- Pipeline Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-base font-medium text-slate-900">{{ __('features.pipe_title') }}</h3>
                <p class="text-xs text-slate-500 font-normal mt-0.5">{{ __('features.pipe_subtitle') }}</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-mono font-medium text-teal-800 bg-teal-50 border border-teal-200/80 w-fit">
                <span class="w-1.5 h-1.5 rounded-full bg-teal-600"></span>
                <span>Zero middleman proxy</span>
            </span>
        </div>

        {{-- Interactive 3-Stage Diagram --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
            {{-- Step 1: Local WordPress --}}
            <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3 flex flex-col justify-between">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-mono font-medium text-slate-500">Node 01 &middot; WordPress Server</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-slate-200/70 text-slate-700">{{ __('features.node1_badge') }}</span>
                    </div>
                    <div class="text-base font-medium text-slate-900">{{ __('features.node1_title') }}</div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal">
                        {!! __('features.node1_desc') !!}
                    </p>
                </div>
                <div class="pt-3 border-t border-slate-200/60 text-[11px] font-mono text-slate-500">
                    {{ __('features.node1_query') }} <code class="text-slate-800 font-medium">wp_mlbs_translations</code>
                </div>
            </div>

            {{-- Step 2: Direct HTTPS Call --}}
            <div class="p-5 rounded-xl border border-teal-200/90 bg-teal-50/30 space-y-3 flex flex-col justify-between">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-mono font-medium text-teal-800">{{ __('features.pipe2_label') }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-teal-100 text-teal-900">{{ __('features.pipe2_badge') }}</span>
                    </div>
                    <div class="text-base font-medium text-slate-900">Direct AI Request (BYOK)</div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal">
                        {!! __('features.pipe2_desc') !!}
                    </p>
                </div>
                <div class="pt-3 border-t border-teal-200/60 text-[11px] font-mono text-teal-900">
                    {{ __('features.pipe2_proto') }} <code class="font-medium">POST /v1/interactions</code>
                </div>
            </div>

            {{-- Step 3: Official AI Provider --}}
            <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3 flex flex-col justify-between">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-mono font-medium text-slate-500">{{ __('features.node3_label') }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-100 text-emerald-900">{{ __('features.node3_badge') }}</span>
                    </div>
                    <div class="text-base font-medium text-slate-900">Google / DeepL / OpenAI</div>
                    <p class="text-xs text-slate-600 leading-relaxed font-normal">
                        {{ __('features.node3_desc') }}
                    </p>
                </div>
                <div class="pt-3 border-t border-slate-200/60 text-[11px] font-mono text-slate-500">
                    {{ __('features.node3_rate') }} <code class="text-slate-800 font-medium">~$0.10/1M char</code>
                </div>
            </div>
        </div>

        {{-- Contrast Callout Box --}}
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-600">
            <div class="flex items-start sm:items-center gap-2.5">
                <span class="w-4 h-4 rounded-full bg-teal-800 text-white flex items-center justify-center text-[10px] shrink-0 font-mono">&check;</span>
                <span>{!! __('features.topo_guarantee') !!}</span>
            </div>
            <a href="{{ lroute('docs') }}" class="text-teal-800 hover:text-teal-900 font-medium underline underline-offset-2 shrink-0">{{ __('features.topo_docs_link') }} &rarr;</a>
        </div>
    </div>
</section>

{{-- 6 Deep-Dive Bento Technical Modules --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="max-w-2xl mb-10 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
            {{ __('features.modules_title') }}
        </h2>
        <p class="text-sm text-slate-600 font-normal leading-relaxed">
            {{ __('features.modules_subtitle') }}
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
        {{-- Module 1: BYOK Encryption --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">{{ __('features.mod1_tag') }}</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-teal-50 border border-teal-200 text-teal-900">AES-256-GCM</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    {{ __('features.mod1_title') }}
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    {!! __('features.mod1_desc') !!}
                </p>
            </div>

            {{-- Interactive Vault Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>wp_options :: mlbs_credentials</span>
                    <span class="text-emerald-400">Encrypted</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">gemini_api_key:</span>
                    <span class="text-slate-200">AIzaSy••••••••••••••••••••3d8F</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">cipher_suite:</span>
                    <span class="text-teal-400">AES-256-GCM (IV 12-byte + Auth Tag)</span>
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">Google Gemini</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">DeepL Free (:fx)</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">OpenAI GPT-4o</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">LibreTranslate</span>
            </div>
        </div>

        {{-- Module 2: Elementor Atomic Non-Destructive --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">{{ __('features.mod2_tag') }}</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-50 border border-emerald-200 text-emerald-900">Zero CSS Invalidate</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    {{ __('features.mod2_title') }}
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    {!! __('features.mod2_desc') !!}
                </p>
            </div>

            {{-- JSON Structure Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>wp_mlbs_translations :: strings_map</span>
                    <span class="text-teal-400">Non-destructive overlay</span>
                </div>
                <div class="text-[11px] text-slate-300">
                    <span class="text-amber-400">"w_hero.title"</span>: <span class="text-emerald-300">"Modern Multilingual WordPress"</span>,<br>
                    <span class="text-amber-400">"w_cta.button_text"</span>: <span class="text-emerald-300">"Get Started"</span>
                </div>
                <div class="text-[10px] text-slate-400 italic">
                    {{ __('features.mod2_note') }}
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">Elementor v3/v4</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">strings_map overlay</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">{{ __('features.mod2_chip3') }}</span>
            </div>
        </div>

        {{-- Module 3: WooCommerce HPOS --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">{{ __('features.mod3_tag') }}</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-teal-50 border border-teal-200 text-teal-900">HPOS Ready</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    {{ __('features.mod3_title') }}
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    {{ __('features.mod3_desc') }}
                </p>
            </div>

            {{-- Routing Table Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>Router :: resolve_translated_slug_query()</span>
                    <span class="text-emerald-400">200 OK</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">/en/shop/</span>
                    <span class="text-slate-200">&rarr; {{ __('features.mod3_grid') }}</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">/id/akun-saya/pesanan/</span>
                    <span class="text-slate-200">&rarr; wc_endpoint=orders (Zero-404)</span>
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">HPOS compatible</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Zero-404 endpoints</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Product variations</span>
            </div>
        </div>

        {{-- Module 4: International SEO --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">{{ __('features.mod4_tag') }}</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-teal-50 border border-teal-200 text-teal-900">BCP 47 &amp; SERP</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    {{ __('features.mod4_title') }}
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    {{ __('features.mod4_desc') }}
                </p>
            </div>

            {{-- Google SERP Snippet Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>Google Search Central :: hreflang Cluster</span>
                    <span class="text-teal-400">Self-referencing</span>
                </div>
                <div class="text-[11px] text-slate-300 space-y-1">
                    <div>&lt;link rel="alternate" hreflang="ja" href="https://site.com/ja/..." /&gt;</div>
                    <div>&lt;link rel="alternate" hreflang="x-default" href="https://site.com/..." /&gt;</div>
                    <div>&lt;link rel="canonical" href="https://site.com/ja/..." /&gt;</div>
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">BCP 47 language codes</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Auto hreflang</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Clean UTF-8 slugs</span>
            </div>
        </div>

        {{-- Module 5: AST String Extractor & PO/MO/L10n --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">{{ __('features.mod5_tag') }}</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-50 border border-emerald-200 text-emerald-900">WP 6.5+ Performant</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    {{ __('features.mod5_title') }}
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    {{ __('features.mod5_desc') }}
                </p>
            </div>

            {{-- AST Compiler Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>SourceStringExtractor :: token_get_all()</span>
                    <span class="text-emerald-400">Zero Host Binaries</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">{{ __('features.mod5_out') }}</span>
                    <span class="text-slate-200">.mo (Binary) + .l10n.php (PHP array)</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">{{ __('features.mod5_mem') }}</span>
                    <span class="text-teal-400">~0.1 ms (OPcache cached)</span>
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">AST PHP tokenizer</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">.mo / .l10n.php</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">{{ __('features.mod5_chip3') }}</span>
            </div>
        </div>

        {{-- Module 6: Human Editorial Lock --}}
        <div class="arc-card p-6 sm:p-7 bg-white border-slate-200/90 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-mono text-teal-800 font-medium">{{ __('features.mod6_tag') }}</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-teal-50 border border-teal-200 text-teal-900">Anti-Overwrite</span>
                </div>
                <h3 class="text-lg font-medium text-slate-900">
                    {{ __('features.mod6_title') }}
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                    {{ __('features.mod6_desc') }}
                </p>
            </div>

            {{-- Editorial Lock Mockup --}}
            <div class="p-3.5 rounded-lg bg-slate-900 text-slate-300 font-mono text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-1.5">
                    <span>WP Admin SPA :: Editorial Status</span>
                    <span class="text-amber-400">Shield Active</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">{{ __('features.mod6_edited') }}</span>
                    <span class="text-emerald-300 font-medium">is_manual = true (Locked)</span>
                </div>
                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-400">{{ __('features.mod6_batch') }}</span>
                    <span class="text-slate-200">Skip automatically (Protected)</span>
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-1.5 text-[11px] font-mono text-slate-600">
                <span class="bg-slate-100 px-2 py-0.5 rounded">Side-by-side editor</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Editorial lock</span>
                <span class="bg-slate-100 px-2 py-0.5 rounded">Zero overwrite</span>
            </div>
        </div>
    </div>
</section>

{{-- AI Provider Comparison Matrix (@uiarc/table) --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="arc-card p-6 sm:p-8 bg-white border-slate-200/90 shadow-2xs space-y-6">
        <div class="max-w-2xl space-y-2">
            <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
                {{ __('features.matrix_title') }}
            </h2>
            <p class="text-sm text-slate-600 font-normal leading-relaxed">
                {{ __('features.matrix_subtitle') }}
            </p>
        </div>

        <div class="flex items-center justify-end text-xs text-slate-500 sm:hidden">
            <span>{{ __('about.compare_mobile_swipe') }} &rarr;</span>
        </div>
        <div class="overflow-x-auto -mx-6 sm:mx-0">
            <table class="arc-table min-w-[740px]">
                <thead>
                    <tr>
                        <th class="text-left font-medium text-slate-900">{{ __('features.col_provider') }}</th>
                        <th class="text-left font-medium text-slate-900">{{ __('features.col_models') }}</th>
                        <th class="text-left font-medium text-slate-900">{{ __('features.col_free_tier') }}</th>
                        <th class="text-left font-medium text-slate-900">{{ __('features.col_token_cost') }}</th>
                        <th class="text-left font-medium text-slate-900">{{ __('features.col_best_for') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="font-medium text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-teal-600"></span>
                                <span>Google Gemini</span>
                            </div>
                        </td>
                        <td class="font-mono text-xs text-slate-700">
                            gemini-2.5-flash, gemini-3.1-flash-lite, gemini-4-hydrogen
                        </td>
                        <td class="text-xs text-slate-600">
                            {{ __('features.gemini_free') }}
                        </td>
                        <td class="font-mono text-xs text-teal-800 font-medium whitespace-nowrap">
                            {{ __('features.gemini_cost') }}
                        </td>
                        <td class="text-xs text-slate-600 leading-relaxed">
                            {{ __('features.gemini_use') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                <span>DeepL API</span>
                            </div>
                        </td>
                        <td class="font-mono text-xs text-slate-700">
                            {{ __('features.deepl_models') }}
                        </td>
                        <td class="text-xs text-slate-600">
                            {{ __('features.deepl_free') }}
                        </td>
                        <td class="font-mono text-xs text-slate-700 whitespace-nowrap">
                            {{ __('features.deepl_cost') }}
                        </td>
                        <td class="text-xs text-slate-600 leading-relaxed">
                            {{ __('features.deepl_use') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                <span>OpenAI / OpenRouter</span>
                            </div>
                        </td>
                        <td class="font-mono text-xs text-slate-700">
                            {{ __('features.openai_models') }}
                        </td>
                        <td class="text-xs text-slate-600">
                            {{ __('features.openai_free') }}
                        </td>
                        <td class="font-mono text-xs text-slate-700 whitespace-nowrap">
                            {{ __('features.openai_cost') }}
                        </td>
                        <td class="text-xs text-slate-600 leading-relaxed">
                            {{ __('features.openai_use') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="font-medium text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                <span>LibreTranslate</span>
                            </div>
                        </td>
                        <td class="font-mono text-xs text-slate-700">
                            Self-hosted instance (Docker / Linux service)
                        </td>
                        <td class="text-xs text-emerald-800 font-medium">
                            {{ __('features.libre_free') }}
                        </td>
                        <td class="font-mono text-xs text-emerald-800 font-medium whitespace-nowrap">
                            {{ __('features.libre_cost') }}
                        </td>
                        <td class="text-xs text-slate-600 leading-relaxed">
                            {{ __('features.libre_use') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- Technical System Requirements Section --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <div class="max-w-2xl mb-8 space-y-2">
        <h2 class="text-2xl sm:text-3xl font-medium tracking-tight text-slate-900">
            {{ __('features.req_title') }}
        </h2>
        <p class="text-sm text-slate-600 font-normal leading-relaxed">
            {{ __('features.req_subtitle') }}
        </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="arc-card p-6 bg-white border-slate-200/90 shadow-2xs space-y-2.5">
            <span class="text-xs font-mono text-teal-800 font-medium">{{ __('features.req1_tag') }}</span>
            <h3 class="text-base font-medium text-slate-900">{{ __('features.req1_title') }}</h3>
            <p class="text-xs text-slate-600 leading-relaxed font-normal">
                {!! __('features.req1_desc') !!}
            </p>
        </div>

        <div class="arc-card p-6 bg-white border-slate-200/90 shadow-2xs space-y-2.5">
            <span class="text-xs font-mono text-teal-800 font-medium">{{ __('features.req2_tag') }}</span>
            <h3 class="text-base font-medium text-slate-900">WordPress 6.4–6.8+</h3>
            <p class="text-xs text-slate-600 leading-relaxed font-normal">
                {{ __('features.req2_desc') }}
            </p>
        </div>

        <div class="arc-card p-6 bg-white border-slate-200/90 shadow-2xs space-y-2.5">
            <span class="text-xs font-mono text-teal-800 font-medium">{{ __('features.req3_tag') }}</span>
            <h3 class="text-base font-medium text-slate-900">MySQL 5.7+ / MariaDB</h3>
            <p class="text-xs text-slate-600 leading-relaxed font-normal">
                {!! __('features.req3_desc') !!}
            </p>
        </div>

        <div class="arc-card p-6 bg-white border-slate-200/90 shadow-2xs space-y-2.5">
            <span class="text-xs font-mono text-teal-800 font-medium">{{ __('features.req4_tag') }}</span>
            <h3 class="text-base font-medium text-slate-900">Nginx / LiteSpeed / Apache</h3>
            <p class="text-xs text-slate-600 leading-relaxed font-normal">
                {{ __('features.req4_desc') }}
            </p>
        </div>
    </div>
</section>

{{-- Next Step CTA (@uiarc/cta-section) --}}
<section class="arc-cta pb-20" data-variant="centered" aria-labelledby="features-cta-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="arc-cta-centered-wrap !py-0">
            <div class="arc-cta-centered">
                <h2 id="features-cta-title" class="arc-cta-title">
                    {{ __('features.cta_title') }}
                </h2>
                <p class="arc-cta-description">
                    {{ __('features.cta_subtitle') }}
                </p>
                <div class="arc-cta-actions">
                    <a href="{{ route('download.free') }}" class="arc-cta-link" data-variant="primary">
                        <span>{{ __('footer.download_free') }}</span>
                        <svg class="arc-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                    <a href="{{ lroute('pricing') }}" class="arc-cta-link" data-variant="secondary">
                        <span>{{ __('features.cta_pricing_btn') }}</span>
                    </a>
                </div>
                <p class="arc-cta-note">
                    <span>{{ __('features.cta_note') }}</span>
                </p>
            </div>
        </div>
    </div>
</section>
@endsection
