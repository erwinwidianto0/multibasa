@extends('layouts.admin')

@section('title', __('admin_cache.page_title'))
@section('page_title', __('admin_cache.page_header'))

@section('admin_content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/80">
        <div>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900">
                {{ __('admin_cache.heading') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 font-normal mt-0.5">
                {{ __('admin_cache.subtitle') }}
            </p>
        </div>
    </div>

    {{-- Status Alert --}}
    @if(session('status'))
        <div class="p-4 rounded-2xl bg-teal-50 border border-teal-200 text-teal-900 text-xs flex items-center gap-2.5 shadow-2xs">
            <svg class="w-4 h-4 text-teal-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="font-medium leading-relaxed">{{ session('status') }}</span>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs space-y-1 shadow-2xs">
            <div class="font-medium">{{ __('admin_cache.error_heading') }}</div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Bento Grid: Cache Status Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Card 1: Configuration Cache --}}
        <div class="arc-card p-4 bg-white border border-slate-200/90 shadow-2xs space-y-1">
            <span class="text-[11px] font-mono uppercase tracking-wider text-slate-400">{{ __('admin_cache.config_label') }}</span>
            <div class="flex items-center justify-between pt-1">
                <span class="text-sm font-medium text-slate-900">{{ $status['config_cached'] ? __('admin_cache.cached') : __('admin_cache.realtime_env') }}</span>
                <span class="w-2 h-2 rounded-full {{ $status['config_cached'] ? 'bg-teal-500' : 'bg-slate-300' }}"></span>
            </div>
            <p class="text-[11px] text-slate-500">{{ __('admin_cache.config_sub') }}</p>
        </div>

        {{-- Card 2: Routes Cache --}}
        <div class="arc-card p-4 bg-white border border-slate-200/90 shadow-2xs space-y-1">
            <span class="text-[11px] font-mono uppercase tracking-wider text-slate-400">{{ __('admin_cache.routes_label') }}</span>
            <div class="flex items-center justify-between pt-1">
                <span class="text-sm font-medium text-slate-900">{{ $status['routes_cached'] ? __('admin_cache.cached') : __('admin_cache.realtime_web') }}</span>
                <span class="w-2 h-2 rounded-full {{ $status['routes_cached'] ? 'bg-teal-500' : 'bg-slate-300' }}"></span>
            </div>
            <p class="text-[11px] text-slate-500">{{ __('admin_cache.routes_sub') }}</p>
        </div>

        {{-- Card 3: Events Cache --}}
        <div class="arc-card p-4 bg-white border border-slate-200/90 shadow-2xs space-y-1">
            <span class="text-[11px] font-mono uppercase tracking-wider text-slate-400">{{ __('admin_cache.events_label') }}</span>
            <div class="flex items-center justify-between pt-1">
                <span class="text-sm font-medium text-slate-900">{{ $status['events_cached'] ? __('admin_cache.cached') : __('admin_cache.realtime') }}</span>
                <span class="w-2 h-2 rounded-full {{ $status['events_cached'] ? 'bg-teal-500' : 'bg-slate-300' }}"></span>
            </div>
            <p class="text-[11px] text-slate-500">{{ __('admin_cache.events_sub') }}</p>
        </div>

        {{-- Card 4: Database Settings --}}
        <div class="arc-card p-4 bg-white border border-slate-200/90 shadow-2xs space-y-1">
            <span class="text-[11px] font-mono uppercase tracking-wider text-slate-400">{{ __('admin_cache.db_label') }}</span>
            <div class="flex items-center justify-between pt-1">
                <span class="text-sm font-medium text-slate-900 font-mono">{{ __('admin_cache.db_keys', ['count' => $status['site_settings_count']]) }}</span>
                <span class="w-2 h-2 rounded-full bg-teal-500"></span>
            </div>
            <p class="text-[11px] text-slate-500">{{ __('admin_cache.db_sub') }}</p>
        </div>
    </div>

    {{-- Main Action: Clear All System Caches (Hero Card) --}}
    <div class="arc-card p-6 bg-gradient-to-br from-teal-50/60 via-white to-slate-50/50 border border-teal-200/80 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="p-2 rounded-xl bg-teal-600 text-white shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-base font-medium text-slate-900">{{ __('admin_cache.all_heading') }}</h2>
                    <p class="text-xs text-slate-600 font-normal mt-0.5 max-w-2xl leading-relaxed">
                        {!! __('admin_cache.all_desc_html') !!}
                    </p>
                </div>
            </div>
            <form method="POST" action="{{ lroute('admin.cache.clear') }}" class="shrink-0" onsubmit="return confirm(@js(__('admin_cache.all_confirm')));">
                @csrf
                <input type="hidden" name="type" value="all">
                <button type="submit" class="arc-btn-primary !py-2.5 !px-5 inline-flex items-center gap-2 shadow-sm cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 00-3.7-3.7 48.678 48.678 0 00-7.324 0 4.006 4.006 0 00-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3l-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 003.7 3.7 48.656 48.656 0 007.324 0 4.006 4.006 0 003.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3l-3 3" />
                    </svg>
                    <span>{{ __('admin_cache.all_btn') }}</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Granular Cleaning Cards --}}
    <div class="space-y-3">
        <h3 class="text-xs font-mono uppercase tracking-wider text-slate-500 font-medium">{{ __('admin_cache.granular_heading') }}</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Granular 1: Blade Views --}}
            <div class="arc-card p-5 bg-white border border-slate-200/90 shadow-2xs flex items-center justify-between gap-4">
                <div class="space-y-0.5">
                    <h4 class="text-sm font-medium text-slate-900">{{ __('admin_cache.views_title') }}</h4>
                    <p class="text-xs text-slate-500">{!! __('admin_cache.views_desc_html') !!}</p>
                </div>
                <form method="POST" action="{{ lroute('admin.cache.clear') }}" class="shrink-0">
                    @csrf
                    <input type="hidden" name="type" value="views">
                    <button type="submit" class="arc-btn-secondary !text-xs !py-1.5 !px-3 cursor-pointer">
                        {{ __('admin_cache.views_btn') }}
                    </button>
                </form>
            </div>

            {{-- Granular 2: Route Cache --}}
            <div class="arc-card p-5 bg-white border border-slate-200/90 shadow-2xs flex items-center justify-between gap-4">
                <div class="space-y-0.5">
                    <h4 class="text-sm font-medium text-slate-900">{{ __('admin_cache.routes_title') }}</h4>
                    <p class="text-xs text-slate-500">{{ __('admin_cache.routes_desc') }}</p>
                </div>
                <form method="POST" action="{{ lroute('admin.cache.clear') }}" class="shrink-0">
                    @csrf
                    <input type="hidden" name="type" value="routes">
                    <button type="submit" class="arc-btn-secondary !text-xs !py-1.5 !px-3 cursor-pointer">
                        {{ __('admin_cache.routes_btn') }}
                    </button>
                </form>
            </div>

            {{-- Granular 3: Config Cache --}}
            <div class="arc-card p-5 bg-white border border-slate-200/90 shadow-2xs flex items-center justify-between gap-4">
                <div class="space-y-0.5">
                    <h4 class="text-sm font-medium text-slate-900">{{ __('admin_cache.config_title') }}</h4>
                    <p class="text-xs text-slate-500">{!! __('admin_cache.config_desc_html') !!}</p>
                </div>
                <form method="POST" action="{{ lroute('admin.cache.clear') }}" class="shrink-0">
                    @csrf
                    <input type="hidden" name="type" value="config">
                    <button type="submit" class="arc-btn-secondary !text-xs !py-1.5 !px-3 cursor-pointer">
                        {{ __('admin_cache.config_btn') }}
                    </button>
                </form>
            </div>

            {{-- Granular 4: Application & Database Settings Cache --}}
            <div class="arc-card p-5 bg-white border border-slate-200/90 shadow-2xs flex items-center justify-between gap-4">
                <div class="space-y-0.5">
                    <h4 class="text-sm font-medium text-slate-900">{{ __('admin_cache.app_title') }}</h4>
                    <p class="text-xs text-slate-500">{{ __('admin_cache.app_desc') }}</p>
                </div>
                <form method="POST" action="{{ lroute('admin.cache.clear') }}" class="shrink-0">
                    @csrf
                    <input type="hidden" name="type" value="app">
                    <button type="submit" class="arc-btn-secondary !text-xs !py-1.5 !px-3 cursor-pointer">
                        {{ __('admin_cache.app_btn') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
