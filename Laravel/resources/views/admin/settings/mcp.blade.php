@extends('layouts.admin')

@section('title', __('admin_mcp.page_title'))
@section('page_title', __('admin_mcp.page_header'))

@section('admin_content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                {{ __('admin_mcp.heading') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                {{ __('admin_mcp.subtitle') }}
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @if(! empty($mcpConfig['is_ready']))
                <span class="arc-badge arc-badge-ok">{{ __('admin_mcp.status_ready') }}</span>
            @elseif(! empty($mcpConfig['enabled']))
                <span class="arc-badge arc-badge-accent">{{ __('admin_mcp.status_need_token') }}</span>
            @else
                <span class="arc-badge bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ __('admin_mcp.status_disabled') }}</span>
            @endif
        </div>
    </div>

    {{-- One-Time Newly Generated Token Alert --}}
    @if(! empty($freshToken))
        <div class="rounded-2xl border border-emerald-300 dark:border-emerald-700/80 bg-emerald-50/90 dark:bg-emerald-950/50 p-5 space-y-3 shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-sm font-medium text-emerald-950 dark:text-emerald-200">
                    {{ __('admin_mcp.fresh_token_title') }}
                </div>
                <button type="button"
                        data-copy-target="mcpFreshTokenValue"
                        class="arc-btn-primary !py-1.5 !px-3 !text-xs">
                    {{ __('admin_mcp.copy_btn') }}
                </button>
            </div>
            <p class="text-xs text-emerald-900 dark:text-emerald-300 font-normal">
                {{ __('admin_mcp.fresh_token_note') }}
            </p>
            <div id="mcpFreshTokenValue"
                 class="p-3 rounded-xl bg-white dark:bg-[#0d111a] border border-emerald-200 dark:border-emerald-800 font-mono-clean text-xs text-slate-900 dark:text-emerald-300 break-all select-all">{{ $freshToken }}</div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Left Column (2 Cols): Settings, Token & Antigravity Config --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Card 1: Endpoint & Security Policy --}}
            <form method="POST" action="{{ lroute('admin.mcp.update') }}" class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
                @csrf

                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_mcp.policy_heading') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_mcp.policy_sub') }}</p>
                </div>

                {{-- Endpoint URL --}}
                <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0f131c] p-3.5 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_mcp.endpoint_label') }}</span>
                        <button type="button"
                                data-copy-target="mcpEndpointUrl"
                                class="text-[11px] font-medium text-teal-700 dark:text-teal-400 hover:underline cursor-pointer">
                            {{ __('admin_mcp.copy_btn') }}
                        </button>
                    </div>
                    <div id="mcpEndpointUrl" class="font-mono-clean text-xs text-teal-700 dark:text-teal-300 break-all select-all">{{ $endpointUrl }}</div>
                </div>

                <div class="space-y-3 text-xs">
                    <label class="flex items-start gap-2.5 cursor-pointer p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/40 dark:bg-[#151924]">
                        <input type="checkbox" name="enabled" value="1" class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500" @checked(! empty($mcpConfig['enabled']))>
                        <div>
                            <div class="font-medium text-slate-900 dark:text-white">{{ __('admin_mcp.enable_label') }}</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_mcp.enable_help') }}</div>
                        </div>
                    </label>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-2.5 cursor-pointer p-3 rounded-xl border border-slate-200/80 dark:border-slate-800">
                            <input type="checkbox" name="allow_publish" value="1" class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500" @checked(! empty($mcpConfig['allow_publish']))>
                            <div>
                                <div class="font-medium text-slate-900 dark:text-white">{{ __('admin_mcp.allow_publish_label') }}</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_mcp.allow_publish_help') }}</div>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 cursor-pointer p-3 rounded-xl border border-slate-200/80 dark:border-slate-800">
                            <input type="checkbox" name="allow_update" value="1" class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500" @checked(! empty($mcpConfig['allow_update']))>
                            <div>
                                <div class="font-medium text-slate-900 dark:text-white">{{ __('admin_mcp.allow_update_label') }}</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_mcp.allow_update_help') }}</div>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 cursor-pointer p-3 rounded-xl border border-slate-200/80 dark:border-slate-800">
                            <input type="checkbox" name="auto_translate" value="1" class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500" @checked(! empty($mcpConfig['auto_translate']))>
                            <div>
                                <div class="font-medium text-slate-900 dark:text-white">{{ __('admin_mcp.auto_translate_label') }}</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_mcp.auto_translate_help') }}</div>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 cursor-pointer p-3 rounded-xl border border-slate-200/80 dark:border-slate-800">
                            <input type="checkbox" name="allow_delete" value="1" class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500" @checked(! empty($mcpConfig['allow_delete']))>
                            <div>
                                <div class="font-medium text-slate-900 dark:text-white">{{ __('admin_mcp.allow_delete_label') }}</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_mcp.allow_delete_help') }}</div>
                            </div>
                        </label>
                    </div>

                    <div class="pt-1">
                        <label class="block font-medium text-slate-700 dark:text-slate-300 mb-1" for="mcpDefaultAuthor">
                            {{ __('admin_mcp.default_author_label') }}
                        </label>
                        <select id="mcpDefaultAuthor" name="default_user_id" class="arc-input max-w-md">
                            <option value="">{{ __('admin_mcp.default_author_auto') }}</option>
                            @foreach($admins as $adm)
                                <option value="{{ $adm->id }}" @selected((int) ($mcpConfig['default_user_id'] ?? 0) === (int) $adm->id)>
                                    {{ $adm->name }} ({{ $adm->email }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">{{ __('admin_mcp.default_author_help') }}</p>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-3">
                    <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs">
                        {{ __('admin_mcp.save_btn') }}
                    </button>
                </div>
            </form>

            {{-- Card 2: Bearer Token & Antigravity JSON Config --}}
            <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div>
                        <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_mcp.token_heading') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_mcp.token_sub') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ lroute('admin.mcp.token.generate') }}">
                            @csrf
                            <button type="submit" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs">
                                {{ ! empty($mcpConfig['has_token']) ? __('admin_mcp.rotate_token_btn') : __('admin_mcp.generate_token_btn') }}
                            </button>
                        </form>
                        @if(! empty($mcpConfig['has_token']))
                            <form method="POST" action="{{ lroute('admin.mcp.token.revoke') }}">
                                @csrf
                                <button type="submit" class="arc-btn-secondary !py-1.5 !px-3 !text-xs text-red-600 dark:text-red-400 border-red-200/80 dark:border-red-900/60 hover:bg-red-50 dark:hover:bg-red-950/30">
                                    {{ __('admin_mcp.revoke_token_btn') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0f131c] p-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div>
                        <span class="text-slate-500 dark:text-slate-400">{{ __('admin_mcp.current_token_label') }}</span>
                        @if(! empty($mcpConfig['has_token']))
                            <code class="ml-1.5 font-mono-clean text-slate-900 dark:text-white">{{ $mcpConfig['token_hint'] }}</code>
                        @else
                            <span class="ml-1.5 text-amber-600 dark:text-amber-400">{{ __('admin_mcp.no_token_label') }}</span>
                        @endif
                    </div>
                    @if(! empty($mcpConfig['token_created_at']))
                        <span class="text-[11px] font-mono-clean text-slate-400">
                            {{ __('admin_mcp.token_created_prefix') }} {{ \Illuminate\Support\Carbon::parse($mcpConfig['token_created_at'])->locale(current_locale())->diffForHumans() }}
                        </span>
                    @endif
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_mcp.snippet_heading') }}</span>
                        <button type="button"
                                data-copy-target="mcpConfigSnippet"
                                class="text-[11px] font-medium text-teal-700 dark:text-teal-400 hover:underline cursor-pointer">
                            {{ __('admin_mcp.copy_json_btn') }}
                        </button>
                    </div>
                    <pre id="mcpConfigSnippet" class="p-4 rounded-xl bg-slate-950 text-emerald-300 border border-slate-800 text-[11px] leading-relaxed font-mono-clean overflow-x-auto select-all">{{ $antigravitySnippet }}</pre>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed font-normal">
                        {{ __('admin_mcp.snippet_help') }}
                    </p>
                </div>

                <div class="rounded-xl border border-teal-200/70 dark:border-teal-900/50 bg-teal-50/60 dark:bg-teal-950/20 p-4 space-y-1.5 text-xs">
                    <div class="font-medium text-teal-900 dark:text-teal-200">{{ __('admin_mcp.example_prompt_title') }}</div>
                    <p class="text-teal-800 dark:text-teal-300 font-normal font-mono-clean text-[11px]">
                        "{{ __('admin_mcp.example_prompt_text') }}"
                    </p>
                </div>
            </div>
        </div>

        {{-- Right Column (1 Col): Connection Test, Tools List & Audit Log --}}
        <div class="space-y-6">
            {{-- Card 3: Diagnostics & Tools --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-4">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_mcp.tools_heading', ['count' => count($tools)]) }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_mcp.tools_sub') }}</p>
                </div>

                <form method="POST" action="{{ lroute('admin.mcp.test') }}">
                    @csrf
                    <button type="submit" class="w-full arc-btn-secondary !py-2 !text-xs inline-flex items-center justify-center gap-2">
                        {{ __('admin_mcp.test_btn') }}
                    </button>
                </form>

                <div class="space-y-2 max-h-96 overflow-y-auto pr-1">
                    @foreach($tools as $tool)
                        <div class="p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/60 dark:bg-[#151924] space-y-1">
                            <div class="font-mono-clean text-[11px] font-medium text-teal-700 dark:text-teal-300">{{ $tool['name'] }}</div>
                            <p class="text-[11px] text-slate-600 dark:text-slate-400 font-normal leading-relaxed">{{ $tool['description'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Card 4: Recent MCP Audit Logs --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-4">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div>
                        <h2 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_mcp.logs_heading') }}</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">{{ __('admin_mcp.logs_sub') }}</p>
                    </div>
                    @if($logs->isNotEmpty())
                        <form method="POST" action="{{ lroute('admin.mcp.logs.clear') }}">
                            @csrf
                            <button type="submit" class="text-[11px] text-slate-500 hover:text-red-600 dark:hover:text-red-400 underline cursor-pointer">
                                {{ __('admin_mcp.logs_clear_btn') }}
                            </button>
                        </form>
                    @endif
                </div>

                @if($logs->isEmpty())
                    <p class="text-xs text-slate-400 dark:text-slate-500 font-normal py-2">
                        {{ __('admin_mcp.logs_empty') }}
                    </p>
                @else
                    <div class="space-y-2 max-h-96 overflow-y-auto pr-1">
                        @foreach($logs as $log)
                            <div class="p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/50 dark:bg-[#151924] space-y-1 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono-clean text-[11px] font-medium text-slate-900 dark:text-white truncate">
                                        {{ $log->tool_name ?: $log->method }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono-clean {{ $log->status === 'ok' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300' }}">
                                        {{ strtoupper($log->status) }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-600 dark:text-slate-400 font-normal leading-snug break-words">{{ $log->summary }}</p>
                                <div class="flex items-center justify-between text-[10px] font-mono-clean text-slate-400">
                                    <span>{{ $log->latency_ms }} ms</span>
                                    <span>{{ $log->created_at?->locale(current_locale())->diffForHumans() }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-copy-target');
            var el = targetId ? document.getElementById(targetId) : null;
            if (!el) return;
            var text = el.textContent ? el.textContent.trim() : '';
            if (!text) return;

            var original = btn.textContent;
            var markCopied = function () {
                btn.textContent = @json(__('admin_mcp.copied_btn'));
                setTimeout(function () { btn.textContent = original; }, 1800);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(markCopied).catch(function () {});
                return;
            }

            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy');
                markCopied();
            } catch (e) {}
            document.body.removeChild(ta);
        });
    });
});
</script>
@endsection
