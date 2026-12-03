@extends('layouts.admin')

@section('title', __('admin_ai.page_title'))
@section('page_title', __('admin_ai.page_header'))

@section('admin_content')
@php
    $activeProvider = old('provider', $aiSettings['provider'] ?? 'gemini');
    $activeModel = old('model', $aiSettings['model'] ?? 'gemini-4-hydrogen');
    $providerDef = $providers[$activeProvider] ?? $providers['gemini'];
    $presetModels = $providerDef['models'] ?? [];
    $isCustomModel = $activeModel !== '' && ! array_key_exists($activeModel, $presetModels);
@endphp
<div class="space-y-6" data-ai-settings-root>
    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                {{ __('admin_ai.heading') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                {{ __('admin_ai.subtitle') }}
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @if($aiSettings['is_configured'])
                <span class="arc-badge arc-badge-ok">{{ __('admin_ai.status_ready') }} · {{ $aiSettings['provider_label'] }}</span>
            @else
                <span class="arc-badge arc-badge-accent">{{ __('admin_ai.status_unconfigured') }}</span>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Left Column (2 Cols): AI Provider & Style Form --}}
        <form method="POST" action="{{ lroute('admin.ai-translator.update') }}" class="lg:col-span-2 space-y-6">
            @csrf

            {{-- Card 1: AI Provider & Model --}}
            <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_ai.provider_heading') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_ai.provider_sub') }}</p>
                </div>

                <div class="space-y-4 text-xs">
                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1" for="ai_provider">
                            {{ __('admin_ai.provider_label') }} <span class="text-rose-500">*</span>
                        </label>
                        <select id="ai_provider" name="provider" required class="arc-input" data-ai-provider-select>
                            @foreach($providers as $pKey => $pMeta)
                                <option value="{{ $pKey }}" {{ $activeProvider === $pKey ? 'selected' : '' }}>{{ $pMeta['label'] }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">{{ __('admin_ai.provider_help') }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1" for="ai_model">
                                {{ __('admin_ai.model_label') }}
                            </label>
                            <select id="ai_model" name="model" class="arc-input font-mono !text-xs" data-ai-model-select>
                                @foreach($presetModels as $mKey => $mLabel)
                                    <option value="{{ $mKey }}" {{ (!$isCustomModel && $activeModel === $mKey) ? 'selected' : '' }}>{{ $mLabel }}</option>
                                @endforeach
                                <option value="__custom__" {{ $isCustomModel ? 'selected' : '' }}>{{ __('admin_ai.model_custom_option') }}</option>
                            </select>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 {{ $activeProvider === 'gemini' ? '' : 'hidden' }}" data-ai-gemini-hint>
                                {{ __('admin_ai.model_free_hint') }}
                            </p>
                        </div>

                        <div class="{{ $isCustomModel ? '' : 'hidden' }}" data-ai-custom-model-wrap>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1" for="ai_custom_model">
                                {{ __('admin_ai.custom_model_label') }}
                            </label>
                            <input id="ai_custom_model"
                                   name="custom_model"
                                   type="text"
                                   value="{{ old('custom_model', $isCustomModel ? $activeModel : '') }}"
                                   placeholder="gemini-4-hydrogen"
                                   class="arc-input font-mono !text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1" for="ai_api_key">
                            {{ __('admin_ai.key_label') }}
                        </label>
                        <input id="ai_api_key"
                               name="api_key"
                               type="password"
                               autocomplete="new-password"
                               placeholder="{{ $aiSettings['has_api_key'] ? __('admin_ai.key_ph_saved', ['mask' => $aiSettings['masked_api_key']]) : __('admin_ai.key_ph_empty') }}"
                               class="arc-input font-mono !text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 mt-1.5">
                            <p class="text-[11px] text-slate-400 dark:text-slate-500">
                                {{ $aiSettings['has_api_key'] ? __('admin_ai.key_help_saved') : __('admin_ai.key_help_empty') }}
                            </p>
                            @if($aiSettings['has_api_key'])
                                <label class="inline-flex items-center gap-1.5 text-[11px] text-rose-600 dark:text-rose-400 cursor-pointer">
                                    <input type="checkbox" name="clear_api_key" value="1" class="rounded border-slate-300 dark:border-slate-700">
                                    <span>{{ __('admin_ai.clear_key') }}</span>
                                </label>
                            @endif
                        </div>
                    </div>

                    <div class="{{ ($providerDef['supports_endpoint'] ?? false) ? '' : 'hidden' }}" data-ai-endpoint-wrap>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1" for="ai_endpoint">
                            {{ __('admin_ai.endpoint_label') }}
                        </label>
                        <input id="ai_endpoint"
                               name="endpoint"
                               type="url"
                               value="{{ old('endpoint', $aiSettings['endpoint'] ?? '') }}"
                               placeholder="{{ $providerDef['endpoint_placeholder'] ?? '' }}"
                               data-ai-endpoint-input
                               class="arc-input font-mono !text-xs">
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">{{ __('admin_ai.endpoint_help') }}</p>
                    </div>
                </div>
            </div>

            {{-- Card 1b: Multi-Provider Auto-Failover Profiles --}}
            <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5" data-ai-failover-card>
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div>
                        <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_ai.failover_heading') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_ai.failover_sub') }}</p>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-800 dark:text-slate-200 cursor-pointer shrink-0">
                        <input type="checkbox"
                               name="failover_enabled"
                               value="1"
                               {{ old('failover_enabled', ($aiSettings['failover_enabled'] ?? true) ? '1' : '0') === '1' ? 'checked' : '' }}
                               class="rounded border-slate-300 dark:border-slate-700 text-teal-600 focus:ring-teal-500">
                        <span>{{ __('admin_ai.failover_toggle') }}</span>
                    </label>
                </div>

                <div class="space-y-3 text-xs">
                    @php $profilesMap = $aiSettings['profiles'] ?? []; @endphp
                    @foreach($providers as $pKey => $pMeta)
                        @php
                            $prof = $profilesMap[$pKey] ?? [];
                            $isPrimary = $pKey === $activeProvider;
                            $profReady = !empty($prof['is_configured']);
                            $profEnabled = old("profiles.{$pKey}.enabled", ($prof['enabled'] ?? true) ? '1' : '0') === '1';
                            $profModel = old("profiles.{$pKey}.model", $prof['model'] ?? $pMeta['default_model']);
                            $profPriority = old("profiles.{$pKey}.priority", (string) ($prof['priority'] ?? $loop->iteration));
                            $profEndpoint = old("profiles.{$pKey}.endpoint", $prof['endpoint'] ?? '');
                        @endphp
                        <details class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/30 p-3.5"
                                 {{ (!$isPrimary && $profReady) ? 'open' : '' }}>
                            <summary class="cursor-pointer flex flex-wrap items-center justify-between gap-2 list-none">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="font-mono-clean text-[11px] px-1.5 py-0.5 rounded bg-slate-200/70 dark:bg-slate-800 text-slate-700 dark:text-slate-300">#{{ $profPriority }}</span>
                                    <span class="font-medium text-slate-900 dark:text-white truncate">{{ $pMeta['label'] }}</span>
                                    @if($isPrimary)
                                        <span class="arc-badge arc-badge-accent !py-0 !px-1.5 !text-[10px]">{{ __('admin_ai.failover_primary_badge') }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    @if($profReady)
                                        <span class="arc-badge arc-badge-ok !py-0 !px-2 !text-[10px]">{{ __('admin_ai.failover_ready') }}</span>
                                    @else
                                        <span class="arc-badge !py-0 !px-2 !text-[10px] bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ __('admin_ai.failover_empty') }}</span>
                                    @endif
                                </div>
                            </summary>

                            <div class="mt-3 pt-3 border-t border-slate-200/70 dark:border-slate-800 space-y-3">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                    <div class="sm:col-span-3">
                                        <label class="flex items-center gap-2 cursor-pointer pb-2">
                                            <input type="hidden" name="profiles[{{ $pKey }}][enabled]" value="0">
                                            <input type="checkbox"
                                                   name="profiles[{{ $pKey }}][enabled]"
                                                   value="1"
                                                   {{ $profEnabled ? 'checked' : '' }}
                                                   class="rounded border-slate-300 dark:border-slate-700 text-teal-600 focus:ring-teal-500">
                                            <span class="font-medium text-slate-700 dark:text-slate-300">{{ __('admin_ai.failover_use_label') }}</span>
                                        </label>
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_ai.failover_priority_label') }}</label>
                                        <input type="number"
                                               name="profiles[{{ $pKey }}][priority]"
                                               min="1"
                                               max="99"
                                               value="{{ $profPriority }}"
                                               class="arc-input !text-xs tabular-nums">
                                    </div>
                                    <div class="sm:col-span-6">
                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_ai.model_label') }}</label>
                                        <select name="profiles[{{ $pKey }}][model]" class="arc-input font-mono !text-xs">
                                            @foreach(($pMeta['models'] ?? []) as $pmKey => $pmLabel)
                                                <option value="{{ $pmKey }}" {{ $profModel === $pmKey ? 'selected' : '' }}>{{ $pmLabel }}</option>
                                            @endforeach
                                            @if($profModel !== '' && !array_key_exists($profModel, $pMeta['models'] ?? []))
                                                <option value="{{ $profModel }}" selected>{{ $profModel }}</option>
                                            @endif
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_ai.key_label') }}</label>
                                        <input type="password"
                                               name="profiles[{{ $pKey }}][api_key]"
                                               autocomplete="new-password"
                                               placeholder="{{ !empty($prof['has_api_key']) ? __('admin_ai.key_ph_saved', ['mask' => $prof['masked_api_key'] ?? '']) : __('admin_ai.key_ph_empty') }}"
                                               class="arc-input font-mono !text-xs">
                                        @if(!empty($prof['has_api_key']))
                                            <label class="inline-flex items-center gap-1.5 text-[11px] text-rose-600 dark:text-rose-400 cursor-pointer mt-1">
                                                <input type="checkbox" name="profiles[{{ $pKey }}][clear_api_key]" value="1" class="rounded border-slate-300 dark:border-slate-700">
                                                <span>{{ __('admin_ai.clear_key') }}</span>
                                            </label>
                                        @endif
                                    </div>

                                    @if(!empty($pMeta['supports_endpoint']))
                                        <div>
                                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('admin_ai.endpoint_label') }}</label>
                                            <input type="url"
                                                   name="profiles[{{ $pKey }}][endpoint]"
                                                   value="{{ $profEndpoint }}"
                                                   placeholder="{{ $pMeta['endpoint_placeholder'] ?? '' }}"
                                                   class="arc-input font-mono !text-xs">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </details>
                    @endforeach
                </div>
            </div>

            {{-- Card 2: Translation Behavior, Tone & Brand Glossary --}}
            <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_ai.style_heading') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_ai.style_sub') }}</p>
                </div>

                <div class="space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                        <div>
                            <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1" for="ai_tone">
                                {{ __('admin_ai.tone_label') }}
                            </label>
                            <select id="ai_tone" name="tone" class="arc-input">
                                @foreach($tones as $tKey => $tLabel)
                                    <option value="{{ $tKey }}" {{ old('tone', $aiSettings['tone'] ?? 'professional') === $tKey ? 'selected' : '' }}>{{ $tLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="pt-1 sm:pt-5">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox"
                                       name="auto_slug"
                                       value="1"
                                       {{ old('auto_slug', $aiSettings['auto_slug'] ? '1' : '0') === '1' ? 'checked' : '' }}
                                       class="mt-0.5 rounded border-slate-300 dark:border-slate-700 text-teal-600 focus:ring-teal-500">
                                <span>
                                    <span class="block font-medium text-slate-800 dark:text-slate-200">{{ __('admin_ai.auto_slug_label') }}</span>
                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_ai.auto_slug_help') }}</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/40 p-4">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox"
                                   name="auto_bg_enabled"
                                   value="1"
                                   {{ old('auto_bg_enabled', ($aiSettings['auto_bg_enabled'] ?? false) ? '1' : '0') === '1' ? 'checked' : '' }}
                                   class="mt-0.5 rounded border-slate-300 dark:border-slate-700 text-teal-600 focus:ring-teal-500">
                            <span>
                                <span class="block font-medium text-slate-800 dark:text-slate-200">{{ __('admin_ai.auto_bg_label') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 font-normal mt-0.5 leading-relaxed">{{ __('admin_ai.auto_bg_help') }}</span>
                            </span>
                        </label>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1" for="ai_glossary">
                            {{ __('admin_ai.glossary_label') }}
                        </label>
                        <textarea id="ai_glossary"
                                  name="glossary"
                                  rows="4"
                                  placeholder="MultiBasa&#10;WordPress&#10;WooCommerce"
                                  class="arc-input font-mono !text-xs leading-relaxed">{{ old('glossary', $aiSettings['glossary'] ?? '') }}</textarea>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">{{ __('admin_ai.glossary_help') }}</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <button type="submit" class="arc-btn-primary !px-5 !py-2.5 !text-xs">
                    {{ __('admin_ai.save_btn') }}
                </button>
            </div>
        </form>

        {{-- Right Column (1 Col): Test Connection & Active Target Languages --}}
        <div class="space-y-6">
            <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_ai.test_heading') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_ai.test_sub') }}</p>
                </div>

                <form method="POST" action="{{ lroute('admin.ai-translator.test') }}" class="space-y-3">
                    @csrf
                    <button type="submit"
                            class="arc-btn-secondary w-full !py-2.5 !text-xs justify-center"
                            {{ $aiSettings['is_configured'] ? '' : 'disabled' }}>
                        {{ __('admin_ai.test_btn') }}
                    </button>
                    @if(!$aiSettings['is_configured'])
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('admin_ai.test_save_first') }}</p>
                    @endif
                </form>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2 text-[11px] text-slate-500 dark:text-slate-400">
                    <div class="flex items-center justify-between gap-2">
                        <span>{{ __('admin_ai.meta_provider') }}</span>
                        <span class="font-mono-clean text-slate-800 dark:text-slate-200">{{ $aiSettings['provider'] }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span>{{ __('admin_ai.meta_model') }}</span>
                        <span class="font-mono-clean text-slate-800 dark:text-slate-200 truncate max-w-[170px]">{{ $aiSettings['model'] }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span>{{ __('admin_ai.meta_encryption') }}</span>
                        <span class="font-mono-clean text-teal-700 dark:text-teal-400">AES-256-CBC</span>
                    </div>
                    @if(!empty($aiSettings['failover_chain']))
                        <div class="pt-2 border-t border-slate-100 dark:border-slate-800/80 space-y-1">
                            <span class="block text-slate-500 dark:text-slate-400">{{ __('admin_ai.failover_chain_label') }}</span>
                            <div class="flex flex-wrap gap-1">
                                @foreach($aiSettings['failover_chain'] as $idx => $fc)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800/80 text-[10.5px] font-mono-clean text-slate-700 dark:text-slate-200">
                                        <span class="text-teal-700 dark:text-teal-400 font-semibold">{{ $idx + 1 }}.</span>
                                        <span>{{ $fc['provider'] }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
                @php
                    $bgStats = $missingStats ?? ['guides_total' => 0, 'total_pairs' => 0, 'completed_pairs' => 0, 'missing_pairs' => 0];
                    $bgLast = $aiSettings['auto_bg_last_run'] ?? null;
                @endphp
                <div class="flex items-start justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div>
                        <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_ai.bg_heading') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_ai.bg_sub') }}</p>
                    </div>
                    <span class="arc-badge {{ ($bgStats['missing_pairs'] ?? 0) === 0 ? 'arc-badge-ok' : 'arc-badge-accent' }} shrink-0 tabular-nums !text-[10px]">
                        {{ $bgStats['completed_pairs'] ?? 0 }}/{{ $bgStats['total_pairs'] ?? 0 }}
                    </span>
                </div>

                <div class="space-y-1.5 text-[11px] text-slate-600 dark:text-slate-300">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400">{{ __('admin_ai.bg_missing_label') }}</span>
                        <span class="font-mono-clean font-medium tabular-nums">{{ $bgStats['missing_pairs'] ?? 0 }}</span>
                    </div>
                    @if(is_array($bgLast) && !empty($bgLast['at']))
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 dark:text-slate-400">{{ __('admin_ai.bg_last_run_label') }}</span>
                            <span class="font-mono-clean text-slate-700 dark:text-slate-200 tabular-nums">
                                +{{ (int) ($bgLast['translated'] ?? 0) }} / {{ (int) ($bgLast['failed'] ?? 0) }} err
                            </span>
                        </div>
                    @endif
                </div>

                <form method="POST" action="{{ lroute('admin.ai-translator.run-missing') }}" class="space-y-2">
                    @csrf
                    <button type="submit"
                            class="arc-btn-primary w-full !py-2.5 !text-xs justify-center"
                            {{ ($aiSettings['is_configured'] && ($bgStats['missing_pairs'] ?? 0) > 0) ? '' : 'disabled' }}>
                        {{ __('admin_ai.bg_run_btn', ['count' => $bgStats['missing_pairs'] ?? 0]) }}
                    </button>
                </form>
            </div>

            <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-3">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_ai.targets_heading') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal leading-relaxed">{{ __('admin_ai.targets_sub') }}</p>
                <div class="flex flex-wrap gap-1.5 pt-1">
                    @foreach($targetLocales as $tCode => $tMeta)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 text-[11px]">
                            <span class="font-mono-clean font-medium text-teal-700 dark:text-teal-400">{{ $tMeta['short_label'] ?? strtoupper($tCode) }}</span>
                            <span class="text-slate-700 dark:text-slate-300">{{ $tMeta['native_name'] ?? $tMeta['name'] }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const providers = @json($providers);
    const customLabel = @json(__('admin_ai.model_custom_option'));
    const pSel = document.querySelector('[data-ai-provider-select]');
    const mSel = document.querySelector('[data-ai-model-select]');
    const customWrap = document.querySelector('[data-ai-custom-model-wrap]');
    const customInput = document.getElementById('ai_custom_model');
    const epWrap = document.querySelector('[data-ai-endpoint-wrap]');
    const epInput = document.querySelector('[data-ai-endpoint-input]');
    if (!pSel || !mSel) return;

    function syncCustomVisibility() {
        const isCustom = mSel.value === '__custom__';
        if (customWrap) customWrap.classList.toggle('hidden', !isCustom);
        if (!isCustom && customInput) customInput.value = '';
    }

    pSel.addEventListener('change', function () {
        const def = providers[pSel.value] || providers.gemini;
        const models = def.models || {};
        mSel.innerHTML = '';
        Object.keys(models).forEach(function (k) {
            const opt = document.createElement('option');
            opt.value = k;
            opt.textContent = models[k];
            if (k === def.default_model) opt.selected = true;
            mSel.appendChild(opt);
        });
        const customOpt = document.createElement('option');
        customOpt.value = '__custom__';
        customOpt.textContent = customLabel;
        mSel.appendChild(customOpt);
        if (epWrap) epWrap.classList.toggle('hidden', !def.supports_endpoint);
        if (epInput && def.endpoint_placeholder) epInput.placeholder = def.endpoint_placeholder;
        var geminiHint = document.querySelector('[data-ai-gemini-hint]');
        if (geminiHint) geminiHint.classList.toggle('hidden', pSel.value !== 'gemini');
        syncCustomVisibility();
    });

    mSel.addEventListener('change', syncCustomVisibility);
    syncCustomVisibility();
})();
</script>
@endpush
@endsection
