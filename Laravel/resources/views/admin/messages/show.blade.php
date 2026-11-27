@extends('layouts.admin')

@section('title', __('admin_messages.detail_title', ['id' => $contactMessage->id]))
@section('page_title', __('admin_messages.page_header'))

@section('admin_content')
<div class="space-y-6">
    {{-- Top Navigation --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ lroute('admin.messages') }}" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>{{ __('admin_messages.back_to_inbox') }}</span>
        </a>
        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 tabular-nums">
            <span>#{{ $contactMessage->id }}</span>
            <span>·</span>
            <span class="uppercase font-mono-clean">{{ $contactMessage->locale }}</span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Message Reader + Direct SMTP Reply --}}
        <div class="lg:col-span-8 space-y-6">
            {{-- Original Message Card --}}
            <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100 dark:border-slate-800/80">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="arc-badge {{ $contactMessage->statusBadgeClass() }}">
                                {{ $contactMessage->localizedStatusLabel() }}
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                {{ $contactMessage->localizedCategoryLabel() }}
                            </span>
                        </div>
                        <h1 class="text-lg sm:text-xl font-medium text-slate-900 dark:text-white leading-snug">
                            {{ $contactMessage->subject }}
                        </h1>
                    </div>
                </div>

                {{-- Sender Info Grid --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 rounded-xl bg-slate-50/80 dark:bg-slate-900/50 border border-slate-200/70 dark:border-slate-800/80 text-xs">
                    <div>
                        <span class="text-slate-500 dark:text-slate-400 block mb-0.5">{{ __('admin_messages.sender_label') }}</span>
                        <div class="font-medium text-slate-900 dark:text-white">{{ $contactMessage->name }}</div>
                        @if($contactMessage->user)
                            <a href="{{ lroute('admin.users.edit', ['user' => $contactMessage->user->id]) }}" class="inline-block mt-1 text-[11px] text-teal-700 dark:text-teal-400 hover:underline">
                                {{ __('admin_messages.account_badge') }}
                            </a>
                        @endif
                    </div>
                    <div>
                        <span class="text-slate-500 dark:text-slate-400 block mb-0.5">{{ __('admin_messages.email_label') }}</span>
                        <a href="mailto:{{ $contactMessage->email }}" class="font-mono-clean text-teal-700 dark:text-teal-400 hover:underline break-all">
                            {{ $contactMessage->email }}
                        </a>
                    </div>
                    <div>
                        <span class="text-slate-500 dark:text-slate-400 block mb-0.5">{{ __('admin_messages.whatsapp_label') }}</span>
                        <div class="font-mono-clean text-slate-700 dark:text-slate-300">
                            {{ $contactMessage->whatsapp ?: '-' }}
                        </div>
                    </div>
                </div>

                {{-- Full Message Text --}}
                <div class="rounded-xl border border-slate-200/80 dark:border-slate-800/80 bg-white dark:bg-[#0d1119] p-5 text-sm text-slate-800 dark:text-slate-200 leading-relaxed whitespace-pre-wrap break-words">{{ $contactMessage->message }}</div>

                <div class="text-xs text-slate-500 dark:text-slate-400 flex flex-wrap items-center justify-between gap-2 pt-1">
                    <span>{{ __('admin_messages.received_at') }}: <strong class="font-medium text-slate-700 dark:text-slate-300">{{ $contactMessage->created_at?->locale(current_locale())->translatedFormat('d M Y, H:i') }}</strong></span>
                    <span>{{ __('admin_messages.locale_label') }}: <strong class="font-medium uppercase text-slate-700 dark:text-slate-300">{{ $contactMessage->locale }}</strong></span>
                </div>
            </div>

            {{-- Reply Card --}}
            <div class="arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
                <div class="border-b border-slate-100 dark:border-slate-800/80 pb-3">
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">{{ __('admin_messages.reply_heading') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-normal">
                        {{ __('admin_messages.reply_sub', ['locale' => strtoupper($contactMessage->locale)]) }}
                    </p>
                </div>

                @if($contactMessage->reply_body)
                    <div class="rounded-xl border border-teal-200/80 dark:border-teal-800/60 bg-teal-50/60 dark:bg-teal-950/30 p-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-teal-900 dark:text-teal-300">{{ __('admin_messages.previous_reply') }}</span>
                            <span class="text-teal-700/80 dark:text-teal-400/80 tabular-nums">
                                {{ __('admin_messages.replied_meta', ['user' => $contactMessage->repliedByUser?->name ?? 'Admin', 'date' => $contactMessage->replied_at?->locale(current_locale())->translatedFormat('d M Y H:i') ?? '-']) }}
                            </span>
                        </div>
                        <div class="text-sm text-slate-800 dark:text-slate-200 whitespace-pre-wrap leading-relaxed">{{ $contactMessage->reply_body }}</div>
                    </div>
                @endif

                <form method="POST" action="{{ lroute('admin.messages.reply', ['contactMessage' => $contactMessage->id]) }}" class="space-y-4">
                    @csrf
                    <div>
                        <textarea name="reply_body" rows="5" required placeholder="{{ __('admin_messages.reply_ph') }}" class="arc-input text-sm leading-relaxed">{{ old('reply_body') }}</textarea>
                        @error('reply_body')
                            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs">
                            {{ __('admin_messages.reply_submit') }}
                        </button>
                        <a href="mailto:{{ $contactMessage->email }}?subject={{ rawurlencode('Re: ' . $contactMessage->subject) }}" class="arc-btn-secondary !py-2 !px-3.5 !text-xs">
                            {{ __('admin_messages.mailto_fallback') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- Right Column: SMTP Delivery, Status & Internal Notes --}}
        <div class="lg:col-span-4 space-y-5">
            {{-- SMTP Delivery Status Card --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3 text-xs">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800/80 pb-2.5">
                    {{ __('admin_messages.smtp_card_title') }}
                </h2>
                <div class="space-y-2">
                    <div>
                        <span class="text-slate-500 dark:text-slate-400 block">{{ __('admin_messages.smtp_recipient_label') }}</span>
                        <span class="font-mono-clean font-medium text-slate-800 dark:text-slate-200 break-all">
                            {{ $contactMessage->recipient_email ?: $resolvedContactRecipient }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-500 dark:text-slate-400 block mb-1">{{ __('admin_messages.smtp_status_label') }}</span>
                        @if($contactMessage->mail_sent)
                            <span class="arc-badge arc-badge-ok">{{ __('admin_messages.smtp_sent_detail') }}</span>
                        @else
                            <span class="arc-badge arc-badge-warn">{{ __('admin_messages.smtp_failed_detail') }}</span>
                        @endif
                    </div>
                    @if($contactMessage->mail_error)
                        <div class="p-2.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/70 text-[11px] text-rose-700 dark:text-rose-300 font-mono-clean break-words">
                            <span class="font-semibold block mb-0.5">{{ __('admin_messages.smtp_error_label') }}</span>
                            {{ $contactMessage->mail_error }}
                        </div>
                    @endif
                </div>
                <div class="pt-2 border-t border-slate-100 dark:border-slate-800/80">
                    <a href="{{ lroute('admin.smtp') }}" class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline">
                        {{ __('admin_messages.smtp_manage_link') }}
                    </a>
                </div>
            </div>

            {{-- Status & Internal Notes Form --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3 text-xs">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800/80 pb-2.5">
                    {{ __('admin_messages.status_card_title') }}
                </h2>
                <form method="POST" action="{{ lroute('admin.messages.status', ['contactMessage' => $contactMessage->id]) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="status" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_messages.status_field') }}</label>
                        <select id="status" name="status" class="arc-input !text-xs">
                            @foreach(\App\Models\ContactMessage::STATUSES as $st)
                                <option value="{{ $st }}" {{ $contactMessage->status === $st ? 'selected' : '' }}>
                                    {{ match ($st) { 'unread' => __('admin_messages.status_unread'), 'read' => __('admin_messages.status_read'), 'replied' => __('admin_messages.status_replied'), 'archived' => __('admin_messages.status_archived') } }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="admin_notes" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_messages.notes_field') }}</label>
                        <textarea id="admin_notes" name="admin_notes" rows="3" placeholder="{{ __('admin_messages.notes_ph') }}" class="arc-input !text-xs">{{ old('admin_notes', $contactMessage->admin_notes) }}</textarea>
                    </div>
                    <button type="submit" class="arc-btn-secondary w-full !py-2 !text-xs">
                        {{ __('admin_messages.status_save_btn') }}
                    </button>
                </form>
            </div>

            {{-- Diagnostics & Delete --}}
            <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3 text-xs">
                <h2 class="text-sm font-medium text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800/80 pb-2.5">
                    {{ __('admin_messages.meta_card_title') }}
                </h2>
                <div class="space-y-1.5 text-slate-500 dark:text-slate-400">
                    <div>{{ __('admin_messages.ip_label') }}: <span class="font-mono-clean text-slate-700 dark:text-slate-300">{{ $contactMessage->ip_address ?: '-' }}</span></div>
                    <div class="break-all">{{ __('admin_messages.source_label') }}: <span class="font-mono-clean text-slate-700 dark:text-slate-300">{{ $contactMessage->source_url ?: '-' }}</span></div>
                </div>
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800/80">
                    <form method="POST" action="{{ lroute('admin.messages.delete', ['contactMessage' => $contactMessage->id]) }}" onsubmit="return confirm(@js(__('admin_messages.delete_confirm', ['name' => $contactMessage->name])));">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="arc-btn-danger w-full !py-2 !text-xs">
                            {{ __('admin_messages.danger_zone') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
