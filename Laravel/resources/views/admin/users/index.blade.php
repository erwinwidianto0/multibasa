@extends('layouts.admin')

@section('title', __('admin_users.index_page_title'))
@section('page_title', __('admin_users.index_page_header'))

@section('admin_content')
<div class="space-y-6">
    {{-- Header & Primary Action --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                {{ __('admin_users.index_heading') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                {{ __('admin_users.index_sub') }}
            </p>
        </div>
        <div>
            <a href="{{ lroute('admin.users.create') }}" class="arc-btn-primary !text-xs !py-2 !px-4 inline-flex items-center gap-2 shadow-xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>{{ __('admin_users.add_btn') }}</span>
            </a>
        </div>
    </div>

    {{-- Bento Metric Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('admin_users.card_total') }}</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['total_users']) }}</div>
            <div class="text-[11px] text-slate-400 font-normal">{{ __('admin_users.card_total_sub') }}</div>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
            <span class="text-xs font-medium text-teal-700 dark:text-teal-400">{{ __('admin_users.card_admin') }}</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['admin_users']) }}</div>
            <div class="text-[11px] text-slate-400 font-normal">{{ __('admin_users.card_admin_sub') }}</div>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('admin_users.card_licensed') }}</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['licensed_users']) }}</div>
            <div class="text-[11px] text-slate-400 font-normal">{{ __('admin_users.card_licensed_sub') }}</div>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('admin_users.card_new') }}</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['new_this_month']) }}</div>
            <div class="text-[11px] text-slate-400 font-normal">{{ now()->locale(current_locale())->translatedFormat('F Y') }}</div>
        </div>
    </div>

    {{-- Google Sign-In (Gmail OAuth 2.0) Settings Bento Card --}}
    @if(isset($googleLogin))
        <div class="arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_users.google_title') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('admin_users.google_sub') }}</p>
                </div>
                @if(! empty($googleLogin['is_ready']))
                    <span class="arc-badge arc-badge-ok">{{ __('admin_users.google_status_active') }}</span>
                @else
                    <span class="arc-badge bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ __('admin_users.google_status_inactive') }}</span>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0f131c] p-3 text-xs space-y-1">
                <span class="font-medium text-slate-700 dark:text-slate-300">{{ __('admin_users.google_redirect_label') }}</span>
                <div class="font-mono-clean text-[11px] text-teal-700 dark:text-teal-300 break-all select-all">{{ $googleRedirectUri ?? route('auth.google.callback') }}</div>
            </div>

            @if(empty($googleLogin['is_ready']) && ! empty($hasSeoGoogleCreds))
                <div class="rounded-xl border border-teal-200/80 dark:border-teal-800/60 bg-teal-50/70 dark:bg-teal-950/30 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-teal-900 dark:text-teal-200 font-normal">
                        {{ __('admin_users.google_import_seo_note') }}
                    </p>
                    <form method="POST" action="{{ lroute('admin.users.google-import-seo') }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="arc-btn-primary !py-2 !px-3.5 !text-xs">
                            {{ __('admin_users.google_import_seo_btn') }}
                        </button>
                    </form>
                </div>
            @endif

            <form method="POST" action="{{ lroute('admin.users.google-config') }}" class="space-y-4">
                @csrf
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200 cursor-pointer">
                    <input type="checkbox" name="enabled" value="1" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500" @checked(! empty($googleLogin['enabled']))>
                    <span>{{ __('admin_users.google_enable_label') }}</span>
                </label>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="authGoogleClientId" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_users.google_client_id_label') }}</label>
                        <input id="authGoogleClientId" type="text" name="client_id" value="{{ old('client_id', $googleLogin['client_id'] ?? '') }}" placeholder="xxxx.apps.googleusercontent.com" class="arc-input !text-xs font-mono-clean">
                    </div>
                    <div class="space-y-1.5">
                        <label for="authGoogleClientSecret" class="block text-xs font-medium text-slate-700 dark:text-slate-300">{{ __('admin_users.google_client_secret_label') }}</label>
                        <input id="authGoogleClientSecret" type="password" name="client_secret" value="" autocomplete="new-password" placeholder="{{ ! empty($googleLogin['has_client_secret']) ? '•••••••••••••••• (Encrypted)' : 'GOCSPX-...' }}" class="arc-input !text-xs font-mono-clean">
                        @if(! empty($googleLogin['has_client_secret']))
                            <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 mt-1">
                                <input type="checkbox" name="clear_client_secret" value="1" class="rounded border-slate-300">
                                <span>{{ __('admin_users.google_clear_secret') }}</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div>
                    <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs">{{ __('admin_users.google_save_btn') }}</button>
                </div>
            </form>

            {{-- Super Admin Self Gmail Connection Sub-Panel --}}
            @if(! empty($currentAdminUser))
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-medium text-slate-900 dark:text-white">{{ __('admin_users.my_google_heading') }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('admin_users.my_google_sub', ['email' => $currentAdminUser->email]) }}</p>
                        </div>
                        @if(! empty($currentAdminUser->google_id))
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-mono-clean font-medium text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/80 dark:border-emerald-800/60">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                {{ __('portal.google_connected_badge') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-mono-clean font-medium text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700">
                                {{ __('portal.google_disconnected_badge') }}
                            </span>
                        @endif
                    </div>

                    @if(! empty($currentAdminUser->google_id))
                        <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0f131c] p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="w-8 h-8 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
                                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                                        <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.1-2.96l-3.88-3.05c-1.09.73-2.49 1.16-4.22 1.16-3.24 0-5.98-2.19-6.96-5.13H1.04v3.14C3.05 21.14 7.21 24 12 24Z"/>
                                        <path fill="#FBBC05" d="M5.04 14.02A7.18 7.18 0 0 1 4.66 12c0-.7.13-1.38.38-2.02V6.84H1.04A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.04 5.16l4-3.14Z"/>
                                        <path fill="#EA4335" d="M12 4.75c1.8 0 3.41.62 4.68 1.83l3.51-3.51C18.07 1.19 15.3 0 12 0 7.21 0 3.05 2.86 1.04 6.84l4 3.14C6.02 6.94 8.76 4.75 12 4.75Z"/>
                                    </svg>
                                </span>
                                <div class="min-w-0 space-y-0.5">
                                    <div class="text-xs font-medium text-slate-900 dark:text-white truncate font-mono-clean">
                                        {{ $currentAdminUser->google_email ?: $currentAdminUser->email }}
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">
                                        {{ __('admin_users.my_google_connected_note', ['primary' => $currentAdminUser->email]) }}
                                    </p>
                                </div>
                            </div>

                            <form method="POST" action="{{ lroute('admin.users.my-google.disconnect') }}" class="shrink-0">
                                @csrf
                                <button type="submit" class="arc-btn-secondary !py-2 !px-3.5 !text-xs text-red-600 dark:text-red-400 border-red-200/80 dark:border-red-900/60 hover:bg-red-50 dark:hover:bg-red-950/30">
                                    {{ __('portal.google_disconnect_btn') }}
                                </button>
                            </form>
                        </div>
                    @elseif(! empty($googleLogin['is_ready']))
                        <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0f131c] p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-xs text-slate-600 dark:text-slate-400 font-normal">
                                {{ __('admin_users.my_google_connect_note', ['primary' => $currentAdminUser->email]) }}
                            </p>
                            <a href="{{ lroute('admin.users.my-google.connect') }}"
                               class="shrink-0 inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 px-3.5 py-2 text-xs font-medium text-slate-800 dark:text-slate-100 shadow-2xs transition-colors">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                                    <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.1-2.96l-3.88-3.05c-1.09.73-2.49 1.16-4.22 1.16-3.24 0-5.98-2.19-6.96-5.13H1.04v3.14C3.05 21.14 7.21 24 12 24Z"/>
                                    <path fill="#FBBC05" d="M5.04 14.02A7.18 7.18 0 0 1 4.66 12c0-.7.13-1.38.38-2.02V6.84H1.04A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.04 5.16l4-3.14Z"/>
                                    <path fill="#EA4335" d="M12 4.75c1.8 0 3.41.62 4.68 1.83l3.51-3.51C18.07 1.19 15.3 0 12 0 7.21 0 3.05 2.86 1.04 6.84l4 3.14C6.02 6.94 8.76 4.75 12 4.75Z"/>
                                </svg>
                                <span>{{ __('admin_users.my_google_connect_btn') }}</span>
                            </a>
                        </div>
                    @else
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 font-normal">
                            {{ __('admin_users.my_google_need_enable') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- Filter, Search & Table Bento Card --}}
    <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
        {{-- Toolbar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
            <div>
                <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_users.list_heading') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">{{ __('admin_users.list_sub') }}</p>
            </div>

            <form method="GET" action="{{ lroute('admin.users') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('admin_users.search_ph') }}" class="arc-input !w-48 sm:!w-64 !py-1.5 !text-xs">

                <select name="role" class="arc-input !w-auto !py-1.5 !text-xs">
                    <option value="">{{ __('admin_users.all_roles') }}</option>
                    <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>{{ __('admin_users.role_admin') }}</option>
                    <option value="customer" {{ $role === 'customer' ? 'selected' : '' }}>{{ __('admin_users.role_customer') }}</option>
                </select>

                <button type="submit" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs">{{ __('admin_common.filter') }}</button>
                @if($search !== '' || $role !== '')
                    <a href="{{ lroute('admin.users') }}" class="text-xs text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 underline">{{ __('admin_common.reset') }}</a>
                @endif
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th>{{ __('admin_users.col_user') }}</th>
                        <th>{{ __('admin_users.col_contact') }}</th>
                        <th>{{ __('admin_users.col_licenses') }}</th>
                        <th>{{ __('admin_users.col_orders') }}</th>
                        <th>{{ __('admin_users.col_joined') }}</th>
                        <th class="text-right">{{ __('admin_common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr class="align-top">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700 flex items-center justify-center font-medium text-xs shrink-0">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-medium text-xs text-slate-900 dark:text-white flex items-center gap-2">
                                            <span>{{ $user->name }}</span>
                                            @if($user->id === auth()->id())
                                                <span class="text-[10px] text-teal-700 dark:text-teal-400 bg-teal-50 dark:bg-teal-950/60 border border-teal-200/80 dark:border-teal-800 px-1.5 py-0.2 rounded font-normal">{{ __('admin_users.you_badge') }}</span>
                                            @endif
                                        </div>
                                        <div class="mt-1">
                                            @if($user->is_admin)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-mono-clean font-medium bg-teal-50 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300 border border-teal-200/80 dark:border-teal-800/60">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-teal-600 dark:bg-teal-400"></span>
                                                    {{ __('admin_users.role_admin') }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-mono-clean font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200/80 dark:border-slate-700">
                                                    {{ __('admin_users.role_customer') }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="text-xs font-normal">
                                <div class="flex items-center gap-1.5 font-mono-clean text-slate-700 dark:text-slate-300">
                                    <span>{{ $user->email }}</span>
                                    @if($user->hasVerifiedEmail())
                                        <span class="text-emerald-600 dark:text-emerald-400" title="{{ __('admin_users.email_verified_title') }}">
                                            <svg class="w-3.5 h-3.5 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </span>
                                    @else
                                        <span class="text-amber-500" title="{{ __('admin_users.email_unverified_title') }}">
                                            <svg class="w-3.5 h-3.5 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                            </svg>
                                        </span>
                                    @endif
                                </div>
                                @if(!empty($user->google_id))
                                    <div class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-0.5 font-mono-clean">
                                        Google: {{ $user->google_email ?: $user->email }}
                                    </div>
                                @endif
                                @if(!empty($user->whatsapp))
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 flex items-center gap-1">
                                        <span>WA:</span>
                                        <a href="https://wa.me/{{ preg_replace('/\D+/', '', $user->whatsapp) }}" target="_blank" class="hover:underline text-teal-700 dark:text-teal-400 font-mono-clean">
                                            {{ $user->whatsapp }}
                                        </a>
                                    </div>
                                @else
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">-</div>
                                @endif
                            </td>

                            <td class="text-xs tabular-nums font-normal">
                                @if($user->licenses_count > 0)
                                    <span class="inline-flex items-center gap-1 font-medium text-slate-900 dark:text-white">
                                        {{ __('admin_users.lic_count', ['count' => $user->licenses_count]) }}
                                    </span>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500">{{ __('admin_users.lic_count', ['count' => 0]) }}</span>
                                @endif
                            </td>

                            <td class="text-xs tabular-nums font-normal">
                                <span class="text-slate-700 dark:text-slate-300">{{ __('admin_users.order_count_table', ['count' => $user->orders_count]) }}</span>
                            </td>

                            <td class="text-xs tabular-nums text-slate-500 dark:text-slate-400 font-normal">
                                {{ $user->created_at->locale(current_locale())->translatedFormat('d M Y') }}
                            </td>

                            <td class="text-right text-xs">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ lroute('admin.users.edit', $user) }}" class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                                        {{ __('admin_common.edit') }}
                                    </a>

                                    @if($user->id !== auth()->id())
                                        <form method="POST" action="{{ lroute('admin.users.delete', $user) }}" class="inline" onsubmit="return confirm(@js(__('admin_users.delete_confirm', ['name' => $user->name])));">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1 rounded text-slate-400 hover:text-red-600 dark:hover:text-red-400 transition-colors" title="{{ __('admin_users.delete_title') }}">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500 dark:text-slate-400 font-normal text-xs">
                                {{ __('admin_users.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($users->hasPages())
            <div class="pt-2">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
