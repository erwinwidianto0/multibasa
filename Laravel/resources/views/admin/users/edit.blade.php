@extends('layouts.admin')

@section('title', __('admin_users.edit_page_title', ['name' => $user->name]))
@section('page_title', __('admin_users.edit_page_header'))

@section('admin_content')
<div class="space-y-6">
    {{-- Header & Back Navigation --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div>
            <a href="{{ lroute('admin.users') }}" class="inline-flex items-center gap-1.5 text-xs text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 mb-1 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>{{ __('admin_users.back_link') }}</span>
            </a>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white flex items-center gap-2.5">
                <span>{{ __('admin_users.edit_heading', ['name' => $user->name]) }}</span>
                @if($user->is_admin)
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-mono-clean font-medium bg-teal-50 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300 border border-teal-200/80 dark:border-teal-800/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-teal-600 dark:bg-teal-400"></span>
                        {{ __('admin_users.role_admin') }}
                    </span>
                @endif
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                {{ __('admin_users.edit_sub') }}
            </p>
        </div>

        <div class="text-xs font-mono-clean text-slate-400 dark:text-slate-500">
            {{ __('admin_users.account_id_date', ['id' => $user->id, 'date' => $user->created_at->locale(current_locale())->translatedFormat('d M Y')]) }}
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Left Column: Form Editor (2 Cols) --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="arc-bento-card p-6 sm:p-7 bg-white dark:bg-[#121620] space-y-6">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_users.edit_info_heading') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">{{ __('admin_users.edit_info_sub') }}</p>
                </div>

                <form method="POST" action="{{ lroute('admin.users.update', $user) }}" class="space-y-6">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        {{-- Full Name --}}
                        <div class="space-y-1.5">
                            <label for="name" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                {{ __('admin_users.name_label') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required class="arc-input">
                        </div>

                        {{-- Email Address --}}
                        <div class="space-y-1.5">
                            <label for="email" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                {{ __('admin_users.email_label') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required class="arc-input font-mono-clean">
                        </div>

                        {{-- WhatsApp Number --}}
                        <div class="space-y-1.5 sm:col-span-2">
                            <label for="whatsapp" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                {{ __('admin_users.wa_label') }}
                            </label>
                            <input type="text" id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $user->whatsapp) }}" placeholder="08123456789 / +628123456789" class="arc-input font-mono-clean">
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 font-normal">{{ __('admin_users.wa_help') }}</p>
                        </div>
                    </div>

                    {{-- Section: Reset Password (Optional) --}}
                    <div class="pt-5 border-t border-slate-100 dark:border-slate-800 space-y-4">
                        <div>
                            <h3 class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_users.reset_pw_heading') }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal mt-0.5">{{ __('admin_users.reset_pw_sub') }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label for="password" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                    {{ __('admin_users.new_pw_label') }}
                                </label>
                                <input type="password" id="password" name="password" minlength="8" placeholder="{{ __('admin_users.new_pw_ph') }}" class="arc-input">
                            </div>

                            <div class="space-y-1.5">
                                <label for="password_confirmation" class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                    {{ __('admin_users.new_pw_confirm_label') }}
                                </label>
                                <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" placeholder="{{ __('admin_users.new_pw_confirm_ph') }}" class="arc-input">
                            </div>
                        </div>
                    </div>

                    {{-- Section: Administrator Role Access --}}
                    <div class="pt-5 border-t border-slate-100 dark:border-slate-800">
                        @if($user->id === auth()->id())
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 text-xs space-y-1">
                                <div class="font-medium text-slate-900 dark:text-white flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-teal-600 dark:text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                    <span>{{ __('admin_users.self_admin_title') }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed font-normal">
                                    {{ __('admin_users.self_admin_desc') }}
                                </p>
                            </div>
                            <input type="hidden" name="is_admin" value="1">
                        @else
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="checkbox" name="is_admin" value="1" {{ old('is_admin', $user->is_admin) ? 'checked' : '' }} class="mt-0.5 rounded text-teal-600 focus:ring-teal-500">
                                <div>
                                    <div class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_users.is_admin_label') }}</div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal leading-relaxed mt-0.5">
                                        {{ __('admin_users.is_admin_edit_desc') }}
                                    </p>
                                </div>
                            </label>
                        @endif
                    </div>

                    {{-- Action Button --}}
                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                        <a href="{{ lroute('admin.users') }}" class="arc-btn-secondary !py-2 !px-4 !text-xs">
                            {{ __('admin_users.back_btn') }}
                        </a>
                        <button type="submit" class="arc-btn-primary !py-2 !px-5 !text-xs">
                            {{ __('admin_users.edit_save') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Right Column: User Related Data & Danger Zone (1 Col) --}}
        <div class="space-y-6">
            {{-- Email Verification Card --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h3 class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_users.email_status_heading') }}</h3>
                    @if($user->hasVerifiedEmail())
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-mono-clean font-medium text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/80 dark:border-emerald-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            {{ __('admin_users.status_verified') }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-mono-clean font-medium text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 border border-amber-200/80 dark:border-amber-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            {{ __('admin_users.status_unverified') }}
                        </span>
                    @endif
                </div>

                @if($user->hasVerifiedEmail())
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                        {!! __('admin_users.email_verified_at_html', ['date' => e($user->email_verified_at->locale(current_locale())->translatedFormat('d M Y H:i'))]) !!}
                    </p>
                @else
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                        {!! __('admin_users.email_unverified_desc_html', ['email' => e($user->email)]) !!}
                    </p>
                    <div class="flex flex-col gap-2 pt-2">
                        <form method="POST" action="{{ lroute('admin.users.verify', $user) }}">
                            @csrf
                            <button type="submit" class="w-full arc-btn-primary !py-2 !text-xs inline-flex items-center justify-center gap-2">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>{{ __('admin_users.mark_verified_btn') }}</span>
                            </button>
                        </form>
                        <form method="POST" action="{{ lroute('admin.users.send-verification', $user) }}">
                            @csrf
                            <button type="submit" class="w-full arc-btn-secondary !py-2 !text-xs inline-flex items-center justify-center gap-2">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                </svg>
                                <span>{{ __('admin_users.resend_verif_btn') }}</span>
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            {{-- Google Sign-In Status Card --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h3 class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_users.edit_google_heading') }}</h3>
                    @if(! empty($user->google_id))
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-mono-clean font-medium text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/80 dark:border-emerald-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            {{ __('portal.google_connected_badge') }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-mono-clean font-medium text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700">
                            {{ __('portal.google_disconnected_badge') }}
                        </span>
                    @endif
                </div>

                @if(! empty($user->google_id))
                    <div class="text-xs font-mono-clean text-slate-800 dark:text-slate-200 break-all">
                        {{ $user->google_email ?: $user->email }}
                    </div>
                    <form method="POST" action="{{ lroute('admin.users.google.disconnect', $user) }}" class="pt-1">
                        @csrf
                        <button type="submit" class="w-full arc-btn-secondary !py-2 !text-xs text-red-600 dark:text-red-400 border-red-200/80 dark:border-red-900/60 hover:bg-red-50 dark:hover:bg-red-950/30">
                            {{ __('portal.google_disconnect_btn') }}
                        </button>
                    </form>
                @elseif($user->id === auth()->id() && ! empty($googleLoginReady))
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal">
                        {{ __('admin_users.my_google_connect_note', ['primary' => $user->email]) }}
                    </p>
                    <a href="{{ lroute('admin.users.my-google.connect') }}"
                       class="w-full arc-btn-secondary !py-2 !text-xs inline-flex items-center justify-center gap-2">
                        <span>{{ __('admin_users.my_google_connect_btn') }}</span>
                    </a>
                @else
                    <p class="text-xs text-slate-400 dark:text-slate-500 font-normal">
                        {{ __('admin_users.edit_google_none') }}
                    </p>
                @endif
            </div>

            {{-- User Licenses Card --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h3 class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_users.linked_licenses_heading') }}</h3>
                    <span class="text-xs tabular-nums text-slate-500 font-medium">{{ __('admin_users.lic_count', ['count' => $user->licenses->count()]) }}</span>
                </div>

                @if($user->licenses->isEmpty())
                    <p class="text-xs text-slate-400 dark:text-slate-500 font-normal">{{ __('admin_users.linked_licenses_none') }}</p>
                @else
                    <div class="space-y-2">
                        @foreach($user->licenses as $lic)
                            <div class="p-3 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/60 dark:bg-[#151924] space-y-1.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-medium text-slate-900 dark:text-white">{{ $lic->plan?->name }}</span>
                                    <span class="arc-badge !text-[10px] !py-0.5 {{ $lic->status === 'active' ? 'arc-badge-accent' : '' }}">
                                        {{ ucfirst($lic->status) }}
                                    </span>
                                </div>
                                <code class="font-mono-clean text-[11px] text-slate-600 dark:text-slate-400 block truncate">{{ $lic->license_key }}</code>
                                <div class="text-[10px] text-slate-400 font-normal">
                                    {{ __('admin_users.valid_prefix') }} {{ $lic->expires_at ? $lic->expires_at->locale(current_locale())->translatedFormat('d M Y') : __('admin_common.lifetime') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Recent Orders Card --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h3 class="text-xs font-medium text-slate-900 dark:text-white">{{ __('admin_users.orders_heading') }}</h3>
                    <span class="text-xs tabular-nums text-slate-500 font-medium">{{ __('admin_users.order_count', ['count' => $user->orders->count()]) }}</span>
                </div>

                @if($user->orders->isEmpty())
                    <p class="text-xs text-slate-400 dark:text-slate-500 font-normal">{{ __('admin_users.orders_none') }}</p>
                @else
                    <div class="space-y-2">
                        @foreach($user->orders->take(5) as $ord)
                            <div class="p-2.5 rounded-xl border border-slate-100 dark:border-slate-800 bg-slate-50/40 dark:bg-[#151924] text-xs flex items-center justify-between">
                                <div>
                                    <div class="font-mono-clean font-medium text-slate-900 dark:text-white text-[11px]">{{ $ord->order_number }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $ord->created_at->locale(current_locale())->translatedFormat('d M Y') }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="font-medium text-slate-900 dark:text-white tabular-nums text-[11px]">Rp {{ number_format($ord->payable_amount_idr, 0, ',', '.') }}</div>
                                    <span class="text-[10px] {{ $ord->status === 'paid' ? 'text-teal-700 dark:text-teal-400' : 'text-slate-500' }}">
                                        {{ $ord->localizedStatusLabel() }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Danger Zone: Delete User --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] border-rose-200/80 dark:border-rose-900/60 space-y-3">
                <div class="border-b border-rose-100 dark:border-rose-950 pb-2">
                    <h3 class="text-xs font-medium text-rose-700 dark:text-rose-400">{{ __('admin_users.danger_heading') }}</h3>
                </div>

                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-normal leading-relaxed">
                    {{ __('admin_users.danger_sub') }}
                </p>

                @if($user->id === auth()->id())
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 text-[11px] text-slate-500 dark:text-slate-400 font-normal">
                        {{ __('admin_users.danger_self_note') }}
                    </div>
                @else
                    <form method="POST" action="{{ lroute('admin.users.delete', $user) }}" onsubmit="return confirm(@js(__('admin_users.delete_perm_confirm', ['name' => $user->name])));">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full py-2 px-3 rounded-xl text-xs font-medium text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 hover:bg-rose-100 dark:hover:bg-rose-900/40 transition-colors text-center">
                            {{ __('admin_users.danger_delete_btn') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
