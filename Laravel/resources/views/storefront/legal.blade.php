@extends('layouts.app')

@php
    $isTerms = ($docType ?? 'terms') === 'terms';
    $pageTitle = $isTerms ? __('legal.terms_meta_title') : __('legal.privacy_meta_title');
    $metaDesc = $isTerms ? __('legal.terms_meta_desc') : __('legal.privacy_meta_desc');
    $sections = $isTerms
        ? [
            ['id' => 'license', 'title' => __('legal.terms_s1_title'), 'body' => __('legal.terms_s1_body')],
            ['id' => 'byok-ai', 'title' => __('legal.terms_s2_title'), 'body' => __('legal.terms_s2_body')],
            ['id' => 'telemetry', 'title' => __('legal.terms_s3_title'), 'body' => __('legal.terms_s3_body')],
            ['id' => 'pro-plans', 'title' => __('legal.terms_s4_title'), 'body' => __('legal.terms_s4_body')],
            ['id' => 'disclaimer', 'title' => __('legal.terms_s5_title'), 'body' => __('legal.terms_s5_body')],
            ['id' => 'contact', 'title' => __('legal.terms_s6_title'), 'body' => __('legal.terms_s6_body')],
        ]
        : [
            ['id' => 'local-storage', 'title' => __('legal.privacy_s1_title'), 'body' => __('legal.privacy_s1_body')],
            ['id' => 'security', 'title' => __('legal.privacy_s2_title'), 'body' => __('legal.privacy_s2_body')],
            ['id' => 'telemetry', 'title' => __('legal.privacy_s3_title'), 'body' => __('legal.privacy_s3_body')],
            ['id' => 'analytics', 'title' => __('legal.privacy_s4_title'), 'body' => __('legal.privacy_s4_body')],
            ['id' => 'account-billing', 'title' => __('legal.privacy_s5_title'), 'body' => __('legal.privacy_s5_body')],
            ['id' => 'privacy-rights', 'title' => __('legal.privacy_s6_title'), 'body' => __('legal.privacy_s6_body')],
        ];
@endphp

@section('title', $pageTitle)
@section('meta_description', $metaDesc)

@section('content')
<section class="relative overflow-hidden bg-white dark:bg-zinc-950 py-16 sm:py-24">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 border-b border-zinc-200 dark:border-zinc-800 pb-8">
            <span class="inline-flex items-center rounded-full bg-teal-50 dark:bg-teal-950/60 px-3 py-1 text-xs font-semibold text-teal-700 dark:text-teal-300 ring-1 ring-inset ring-teal-600/20">
                {{ __('legal.badge') }}
            </span>
            <h1 class="mt-4 text-3xl sm:text-4xl font-bold tracking-tight text-zinc-900 dark:text-white">
                {{ $isTerms ? __('legal.terms_title') : __('legal.privacy_title') }}
            </h1>
            <p class="mt-3 text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('legal.last_updated') }}
            </p>
        </div>

        <div class="space-y-8 text-zinc-700 dark:text-zinc-300 leading-relaxed">
            @foreach ($sections as $idx => $sec)
                <article id="{{ $sec['id'] }}" class="scroll-mt-28 rounded-2xl border border-zinc-200/80 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/40 p-6 sm:p-7">
                    <h2 class="text-lg sm:text-xl font-semibold text-zinc-900 dark:text-white">
                        {{ $idx + 1 }}. {{ $sec['title'] }}
                    </h2>
                    <p class="mt-3 text-sm sm:text-base leading-relaxed text-zinc-700 dark:text-zinc-300">
                        {{ $sec['body'] }}
                    </p>
                    @if ($isTerms && $sec['id'] === 'license')
                        <div class="mt-5 overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950/70">
                            <table class="w-full text-start text-xs sm:text-sm border-collapse">
                                <thead>
                                    <tr class="border-b border-zinc-200 dark:border-zinc-800 bg-zinc-100/80 dark:bg-zinc-900">
                                        <th class="px-4 py-2.5 font-semibold text-zinc-900 dark:text-white">{{ __('legal.matrix_col_feature') }}</th>
                                        <th class="px-4 py-2.5 font-semibold text-teal-700 dark:text-teal-300">{{ __('legal.matrix_col_free') }}</th>
                                        <th class="px-4 py-2.5 font-semibold text-zinc-900 dark:text-white">{{ __('legal.matrix_col_pro') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/80 text-zinc-700 dark:text-zinc-300">
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium">{{ __('legal.matrix_r1_label') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_included') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_included') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium">{{ __('legal.matrix_r2_label') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_included') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_included') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium">{{ __('legal.matrix_r3_label') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_included') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_included') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium">{{ __('legal.matrix_r4_label') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_included') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_included') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium">{{ __('legal.matrix_r5_label') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_core_only') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_pro_addon') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium">{{ __('legal.matrix_r6_label') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_manual_sync') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_pro_addon') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium">{{ __('legal.matrix_r7_label') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_not_in_free') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_pro_addon') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium">{{ __('legal.matrix_r8_label') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_not_in_free') }}</td>
                                        <td class="px-4 py-2.5">{{ __('legal.matrix_pro_addon') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="mt-12 pt-8 border-t border-zinc-200 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                @if ($isTerms)
                    <a href="{{ lroute('privacy') }}"
                       class="inline-flex items-center gap-2 rounded-lg border border-zinc-300 dark:border-zinc-700 px-4 py-2 text-sm font-medium text-zinc-800 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors">
                        {{ __('legal.switch_to_privacy') }}
                    </a>
                @else
                    <a href="{{ lroute('terms') }}"
                       class="inline-flex items-center gap-2 rounded-lg border border-zinc-300 dark:border-zinc-700 px-4 py-2 text-sm font-medium text-zinc-800 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors">
                        {{ __('legal.switch_to_terms') }}
                    </a>
                @endif
                <a href="{{ lroute('contact') }}"
                   class="inline-flex items-center gap-2 rounded-lg bg-teal-600 hover:bg-teal-700 px-4 py-2 text-sm font-medium text-white transition-colors">
                    {{ __('legal.contact_cta') }}
                </a>
            </div>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                info@multibasa.com
            </p>
        </div>
    </div>
</section>
@endsection
