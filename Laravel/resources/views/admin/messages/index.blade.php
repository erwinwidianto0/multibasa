@extends('layouts.admin')

@section('title', __('admin_messages.page_title'))
@section('page_title', __('admin_messages.page_header'))

@section('admin_content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800/80">
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                {{ __('admin_messages.heading') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal">
                {{ __('admin_messages.subtitle', ['email' => $resolvedContactRecipient]) }}
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ lroute('admin.smtp') }}" class="arc-btn-secondary !text-xs !py-2 !px-3.5">
                <svg class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                </svg>
                <span>{{ __('admin_messages.smtp_settings_link') }}</span>
            </a>
        </div>
    </div>

    {{-- 4 KPI Bento Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">{{ __('admin_messages.stat_total') }}</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format((int) $stats['total']) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400 pt-1 border-t border-slate-100 dark:border-slate-800/80 font-normal">
                {{ __('admin_messages.stat_total_sub') }}
            </div>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">{{ __('admin_messages.stat_unread') }}</span>
            <div class="text-2xl font-medium tabular-nums {{ $stats['unread'] > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">
                {{ number_format((int) $stats['unread']) }}
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 pt-1 border-t border-slate-100 dark:border-slate-800/80 font-normal flex items-center justify-between">
                @if($stats['unread'] > 0)
                    <span class="text-amber-700 dark:text-amber-400 font-medium">{{ __('admin_messages.stat_unread_action') }}</span>
                @else
                    <span>{{ __('admin_messages.stat_unread_clean') }}</span>
                @endif
            </div>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">{{ __('admin_messages.stat_replied') }}</span>
            <div class="text-2xl font-medium text-teal-700 dark:text-teal-400 tabular-nums">{{ number_format((int) $stats['replied']) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400 pt-1 border-t border-slate-100 dark:border-slate-800/80 font-normal">
                {{ __('admin_messages.stat_replied_sub') }}
            </div>
        </div>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-2">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">{{ __('admin_messages.stat_smtp_issue') }}</span>
            <div class="text-2xl font-medium tabular-nums {{ $stats['failed_smtp'] > 0 ? 'text-rose-700 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                {{ number_format((int) $stats['failed_smtp']) }}
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 pt-1 border-t border-slate-100 dark:border-slate-800/80 font-normal">
                {{ $stats['failed_smtp'] > 0 ? __('admin_messages.stat_smtp_err_sub') : __('admin_messages.stat_smtp_ok') }}
            </div>
        </div>
    </div>

    {{-- Main Inbox Card --}}
    <div class="arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-5">
        {{-- Filter & Search Row --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100 dark:border-slate-800/80">
            <nav class="arc-segmented-control overflow-x-auto max-w-full shrink-0" role="tablist">
                @php
                    $statusTabs = [
                        'all' => ['label' => __('admin_messages.filter_all'), 'count' => $stats['total']],
                        'unread' => ['label' => __('admin_messages.status_unread'), 'count' => $stats['unread']],
                        'read' => ['label' => __('admin_messages.status_read'), 'count' => $stats['read']],
                        'replied' => ['label' => __('admin_messages.status_replied'), 'count' => $stats['replied']],
                        'archived' => ['label' => __('admin_messages.status_archived'), 'count' => $stats['archived']],
                    ];
                @endphp
                @foreach($statusTabs as $tabKey => $tabMeta)
                    <a href="{{ lroute('admin.messages', array_filter(['status' => $tabKey === 'all' ? null : $tabKey, 'category' => $categoryFilter !== 'all' ? $categoryFilter : null, 'q' => $searchQuery !== '' ? $searchQuery : null])) }}"
                       role="tab"
                       aria-selected="{{ $statusFilter === $tabKey ? 'true' : 'false' }}"
                       class="arc-segmented-control-item {{ $statusFilter === $tabKey ? 'active' : '' }}">
                        <span>{{ $tabMeta['label'] }}</span>
                        <span class="ml-1.5 text-[11px] opacity-75 tabular-nums">{{ $tabMeta['count'] }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ lroute('admin.messages') }}" class="flex flex-wrap items-center gap-2">
                @if($statusFilter !== 'all')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                <select name="category" class="arc-input !w-auto !py-1.5 text-xs">
                    <option value="all">{{ __('admin_messages.all_categories') }}</option>
                    @foreach(\App\Models\ContactMessage::CATEGORIES as $cat)
                        <option value="{{ $cat }}" {{ $categoryFilter === $cat ? 'selected' : '' }}>
                            {{ match ($cat) { 'support' => __('contact.cat_support'), 'sales' => __('contact.cat_sales'), 'billing' => __('contact.cat_billing'), 'bug' => __('contact.cat_bug'), default => __('contact.cat_general') } }}
                        </option>
                    @endforeach
                </select>
                <input type="search" name="q" value="{{ $searchQuery }}" placeholder="{{ __('admin_messages.search_ph') }}" class="arc-input !w-48 sm:!w-56 !py-1.5 text-xs">
                <button type="submit" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">{{ __('admin_messages.filter_btn') }}</button>
                @if($statusFilter !== 'all' || $categoryFilter !== 'all' || $searchQuery !== '')
                    <a href="{{ lroute('admin.messages') }}" class="text-xs text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white px-2">{{ __('admin_messages.reset_btn') }}</a>
                @endif
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800/80 rounded-xl">
            <table class="arc-table">
                <thead>
                    <tr>
                        <th>{{ __('admin_messages.col_sender') }}</th>
                        <th>{{ __('admin_messages.col_message') }}</th>
                        <th>{{ __('admin_messages.col_status') }}</th>
                        <th>{{ __('admin_messages.col_date') }}</th>
                        <th class="text-right">{{ __('admin_messages.col_action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($messages as $msg)
                        <tr class="{{ $msg->status === \App\Models\ContactMessage::STATUS_UNREAD ? 'bg-teal-50/35 dark:bg-teal-950/20' : '' }}">
                            <td class="align-top whitespace-nowrap">
                                <div class="flex items-start gap-2.5">
                                    @if($msg->status === \App\Models\ContactMessage::STATUS_UNREAD)
                                        <span class="w-2 h-2 rounded-full bg-teal-600 dark:bg-teal-400 mt-1.5 shrink-0" title="{{ __('admin_messages.status_unread') }}"></span>
                                    @endif
                                    <div>
                                        <a href="{{ lroute('admin.messages.show', ['contactMessage' => $msg->id]) }}" class="font-medium text-xs text-slate-900 dark:text-white hover:text-teal-700 dark:hover:text-teal-400">
                                            {{ $msg->name }}
                                        </a>
                                        <div class="text-[11px] font-mono-clean text-slate-500 dark:text-slate-400">{{ $msg->email }}</div>
                                        @if($msg->whatsapp)
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $msg->whatsapp }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="align-top max-w-md">
                                <a href="{{ lroute('admin.messages.show', ['contactMessage' => $msg->id]) }}" class="block group space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $msg->localizedCategoryLabel() }}
                                        </span>
                                        <span class="text-xs font-medium text-slate-900 dark:text-slate-100 group-hover:text-teal-700 dark:group-hover:text-teal-400">
                                            {{ \Illuminate\Support\Str::limit($msg->subject, 65) }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal line-clamp-2">
                                        {{ \Illuminate\Support\Str::limit($msg->message, 110) }}
                                    </p>
                                </a>
                            </td>
                            <td class="align-top whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1.5">
                                    <span class="arc-badge {{ $msg->statusBadgeClass() }}">
                                        {{ $msg->localizedStatusLabel() }}
                                    </span>
                                    @if($msg->mail_sent)
                                        <span class="inline-flex items-center gap-1 text-[11px] text-emerald-700 dark:text-emerald-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            {{ __('admin_messages.smtp_sent_badge') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[11px] text-amber-700 dark:text-amber-400" title="{{ $msg->mail_error }}">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            {{ __('admin_messages.smtp_failed_badge') }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="align-top whitespace-nowrap text-xs text-slate-500 dark:text-slate-400 tabular-nums">
                                <div>{{ $msg->created_at?->locale(current_locale())->translatedFormat('d M Y') }}</div>
                                <div class="text-[11px] opacity-80">{{ $msg->created_at?->format('H:i') }}</div>
                            </td>
                            <td class="align-top whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ lroute('admin.messages.show', ['contactMessage' => $msg->id]) }}" class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                                        {{ __('admin_messages.view_reply_btn') }}
                                    </a>
                                    <form method="POST" action="{{ lroute('admin.messages.delete', ['contactMessage' => $msg->id]) }}" class="inline" onsubmit="return confirm(@js(__('admin_messages.delete_confirm', ['name' => $msg->name])));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="arc-btn-danger !py-1 !px-2 !text-xs" aria-label="{{ __('admin_messages.delete_btn') }}">
                                            {{ __('admin_messages.delete_btn') }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-4 text-center text-slate-500 dark:text-slate-400 text-xs font-normal">
                                {{ __('admin_messages.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($messages->hasPages())
            <div class="pt-2">
                {{ $messages->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
