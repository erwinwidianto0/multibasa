@extends('admin.seo._layout', [
    'seoPageTitle' => 'Social & Open Graph: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Social & Open Graph',
])

@section('seo_heading', 'Social & Open Graph')
@section('seo_subheading', 'Atur pratinjau kartu tautan di WhatsApp, X (Twitter), Facebook, dan LinkedIn termasuk pengaturan Watermark OG PRO.')

@section('seo_content')
<form method="POST" action="{{ route('admin.seo.social.update') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    @csrf

    <div class="lg:col-span-2 arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-5">
        <div class="space-y-1.5">
            <label for="og_image_url" class="text-xs font-medium text-slate-700 dark:text-slate-300">Default OG Image URL (1200x630px)</label>
            <input type="text" id="og_image_url" name="og_image_url"
                   value="{{ old('og_image_url', $settings['og_image_url'] ?? asset('images/multibasa-logo.png')) }}"
                   class="arc-input font-mono-clean">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="seo_og_site_name" class="text-xs font-medium text-slate-700 dark:text-slate-300">Open Graph Site Name</label>
                <input type="text" id="seo_og_site_name" name="seo_og_site_name"
                       value="{{ old('seo_og_site_name', $settings['seo_og_site_name'] ?? 'MultiBasa') }}"
                       class="arc-input">
            </div>
            <div class="space-y-1.5">
                <label for="seo_og_locale" class="text-xs font-medium text-slate-700 dark:text-slate-300">Open Graph Locale</label>
                <input type="text" id="seo_og_locale" name="seo_og_locale"
                       value="{{ old('seo_og_locale', $settings['seo_og_locale'] ?? 'id_ID') }}"
                       class="arc-input font-mono-clean">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
            <div class="space-y-1.5">
                <label for="seo_twitter_card" class="text-xs font-medium text-slate-700 dark:text-slate-300">Tipe Kartu X / Twitter</label>
                @php $tc = old('seo_twitter_card', $settings['seo_twitter_card'] ?? 'summary_large_image'); @endphp
                <select id="seo_twitter_card" name="seo_twitter_card" class="arc-input">
                    <option value="summary_large_image" {{ $tc === 'summary_large_image' ? 'selected' : '' }}>Summary Large Image</option>
                    <option value="summary" {{ $tc === 'summary' ? 'selected' : '' }}>Summary Compact</option>
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="seo_twitter_site" class="text-xs font-medium text-slate-700 dark:text-slate-300">Twitter Site (@akun)</label>
                <input type="text" id="seo_twitter_site" name="seo_twitter_site" placeholder="@multibasa"
                       value="{{ old('seo_twitter_site', $settings['seo_twitter_site'] ?? '') }}"
                       class="arc-input font-mono-clean">
            </div>
            <div class="space-y-1.5">
                <label for="seo_twitter_creator" class="text-xs font-medium text-slate-700 dark:text-slate-300">Twitter Creator (@penulis)</label>
                <input type="text" id="seo_twitter_creator" name="seo_twitter_creator" placeholder="@multibasa"
                       value="{{ old('seo_twitter_creator', $settings['seo_twitter_creator'] ?? '') }}"
                       class="arc-input font-mono-clean">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="seo_fb_app_id" class="text-xs font-medium text-slate-700 dark:text-slate-300">Facebook App ID</label>
                <input type="text" id="seo_fb_app_id" name="seo_fb_app_id"
                       value="{{ old('seo_fb_app_id', $settings['seo_fb_app_id'] ?? '') }}"
                       class="arc-input font-mono-clean">
            </div>
            <div class="space-y-1.5">
                <label for="seo_fb_page_url" class="text-xs font-medium text-slate-700 dark:text-slate-300">URL Halaman Facebook</label>
                <input type="url" id="seo_fb_page_url" name="seo_fb_page_url"
                       value="{{ old('seo_fb_page_url', $settings['seo_fb_page_url'] ?? '') }}"
                       class="arc-input font-mono-clean">
            </div>
        </div>

        <div class="p-4 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40 space-y-3">
            <label class="flex items-start gap-2.5 cursor-pointer">
                <input type="checkbox" name="seo_og_watermark_enabled" value="1"
                       {{ !empty($settings['seo_og_watermark_enabled']) && $settings['seo_og_watermark_enabled'] === '1' ? 'checked' : '' }}
                       class="mt-0.5 rounded text-teal-700">
                <span class="text-xs">
                    <span class="font-medium text-slate-900 dark:text-white">Watermark Social Image (PRO)</span>
                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">Menambahkan penanda merek teks pada metadata kartu berbagi sosial Panduan.</span>
                </span>
            </label>
            <input type="text" name="seo_og_watermark_text"
                   value="{{ old('seo_og_watermark_text', $settings['seo_og_watermark_text'] ?? 'MULTIBASA.COM') }}"
                   placeholder="Teks watermark (contoh: MULTIBASA.COM)"
                   class="arc-input !text-xs font-mono-clean">
        </div>

        <div class="flex justify-end">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Social &amp; Open Graph</button>
        </div>
    </div>

    <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
            <h3 class="text-xs font-medium text-slate-900 dark:text-white">Pratinjau Media Sosial</h3>
            <span class="arc-badge !text-[10px]">Open Graph</span>
        </div>
        <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 overflow-hidden bg-slate-50 dark:bg-slate-900/60">
            <div class="h-32 bg-slate-800 flex items-center justify-center overflow-hidden">
                <img src="{{ !empty($settings['og_image_url']) ? $settings['og_image_url'] : asset('images/multibasa-logo.svg') }}"
                     alt="OG Preview"
                     class="h-full w-full object-cover"
                     onerror="this.src='{{ asset('images/multibasa-logo.svg') }}'">
            </div>
            <div class="p-3 space-y-1">
                <div class="text-[10px] font-mono-clean uppercase text-slate-400">{{ parse_url($canonicalBase, PHP_URL_HOST) ?: 'multibasa.com' }}</div>
                <div class="text-xs font-medium text-slate-900 dark:text-white line-clamp-1">{{ $settings['meta_title'] ?? 'MultiBasa' }}</div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2">{{ $settings['meta_description'] ?? 'Plugin WordPress BYOK.' }}</div>
            </div>
        </div>
    </div>
</form>
@endsection
