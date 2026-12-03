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
                </div>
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
        syncCustomVisibility();
    });

    mSel.addEventListener('change', syncCustomVisibility);
    syncCustomVisibility();
})();
</script>
@endpush
@endsection
