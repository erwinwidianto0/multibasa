@extends('layouts.admin')

@section('title', 'Kategori Panduan: MultiBasa Admin')
@section('page_title', 'Kategori Panduan')

@section('admin_content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                Kategori panduan
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                Atur pengelompokan dan urutan pil filter kategori yang tampil pada halaman /panduan.
            </p>
        </div>

        <a href="{{ route('admin.guides.index') }}" class="arc-btn-secondary !py-2 !px-3.5 !text-xs inline-flex items-center gap-1.5 shrink-0">
            <span>Kembali ke semua panduan</span>
        </a>
    </div>

    {{-- WordPress edit-tags.php 2-Column Layout --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Create New Category (4 Cols) --}}
        <div class="xl:col-span-4 arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-base font-medium text-slate-900 dark:text-white">Tambah kategori baru</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                    Kategori baru otomatis muncul di filter halaman panduan.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.guides.categories.store') }}" class="space-y-4">
                @csrf

                <div class="space-y-1.5">
                    <label for="catName" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Nama kategori</label>
                    <input type="text" id="catName" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="Misal: Integrasi API" class="arc-input !text-xs">
                </div>

                <div class="space-y-1.5">
                    <label for="catSlug" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Slug URL (opsional)</label>
                    <input type="text" id="catSlug" name="slug" value="{{ old('slug') }}" maxlength="120" placeholder="integrasi-api" class="arc-input !text-xs font-mono-clean">
                    <p class="text-[11px] text-slate-400">Otomatis dibuat dari nama jika dikosongkan.</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label for="catColor" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Warna label</label>
                        <select id="catColor" name="color" class="arc-input !text-xs">
                            @foreach($colors as $ckey => $clabel)
                                <option value="{{ $ckey }}" {{ old('color', 'teal') === $ckey ? 'selected' : '' }}>{{ $clabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="catOrder" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Urutan tampil</label>
                        <input type="number" id="catOrder" name="sort_order" min="0" max="999" value="{{ old('sort_order', ($categories->max('sort_order') ?? 0) + 1) }}" class="arc-input !text-xs tabular-nums">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="catDesc" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Deskripsi singkat</label>
                    <textarea id="catDesc" name="description" rows="2" maxlength="500" placeholder="Catatan ruang lingkup artikel dalam kategori ini." class="arc-input !text-xs">{{ old('description') }}</textarea>
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-medium text-teal-700 dark:text-teal-400">Terjemahan Inggris (/en/docs — Opsional)</span>
                    </div>
                    <div class="space-y-1.5">
                        <label for="catEnName" class="block text-[11px] font-medium text-slate-700 dark:text-slate-300">English Name</label>
                        <input type="text" id="catEnName" name="en_name" value="{{ old('en_name') }}" maxlength="120" placeholder="e.g. API Integration" class="arc-input !text-xs">
                    </div>
                    <div class="space-y-1.5">
                        <label for="catEnSlug" class="block text-[11px] font-medium text-slate-700 dark:text-slate-300">English Slug (optional)</label>
                        <input type="text" id="catEnSlug" name="en_slug" value="{{ old('en_slug') }}" maxlength="120" placeholder="api-integration" class="arc-input !text-xs font-mono-clean">
                    </div>
                    <div class="space-y-1.5">
                        <label for="catEnDesc" class="block text-[11px] font-medium text-slate-700 dark:text-slate-300">English Description</label>
                        <textarea id="catEnDesc" name="en_description" rows="2" maxlength="500" placeholder="English summary shown on /en/docs." class="arc-input !text-xs">{{ old('en_description') }}</textarea>
                    </div>
                </div>

                <button type="submit" class="arc-btn-primary w-full !py-2 !text-xs justify-center">
                    Tambah kategori
                </button>
            </form>
        </div>

        {{-- Right Column: Categories Table with Inline Edit & Confirm Morph (8 Cols) --}}
        <div class="xl:col-span-8 arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-base font-medium text-slate-900 dark:text-white">Daftar kategori tersimpan</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                        Mengubah nama kategori langsung memperbarui label pada semua panduan terkait.
                    </p>
                </div>
                <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $categories->count() }} kategori</span>
            </div>

            @if($categories->isEmpty())
                <section class="arc-empty-state" aria-label="Belum ada kategori">
                    <h3 class="arc-empty-state-title">Belum ada kategori panduan</h3>
                    <p class="arc-empty-state-description">Tambahkan kategori pertama melalui formulir di samping untuk mengelompokkan artikel panduan Anda.</p>
                </section>
            @else
                <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                    <table class="arc-table">
                        <caption class="sr-only">Daftar kategori panduan MultiBasa</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="!px-3">Kategori</th>
                                <th scope="col" class="!px-3">Slug</th>
                                <th scope="col" class="!px-3">Panduan</th>
                                <th scope="col" class="!px-3">Urutan</th>
                                <th scope="col" class="!px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($categories as $category)
                                @php $enCat = $category->translation('en'); @endphp
                                <tr class="align-top">
                                    <td class="!px-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="arc-badge arc-badge-cat-{{ $category->color }}">
                                                {{ $category->name }}
                                            </span>
                                            @if($enCat && trim((string) $enCat->name) !== '')
                                                <span class="arc-badge arc-badge-ok !text-[10px]">EN: {{ $enCat->name }}</span>
                                            @else
                                                <span class="arc-badge !text-[10px] bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">ID only</span>
                                            @endif
                                        </div>
                                        @if($category->description)
                                            <p class="text-[11.5px] text-slate-500 dark:text-slate-400 font-normal mt-1 max-w-[210px] leading-relaxed">
                                                {{ $category->description }}
                                            </p>
                                        @endif

                                        {{-- Collapsible Inline Edit Form --}}
                                        <details class="mt-2 group">
                                            <summary class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline cursor-pointer list-none inline-flex items-center gap-1">
                                                <span>Edit kategori</span>
                                            </summary>
                                            <form method="POST" action="{{ route('admin.guides.categories.update', $category) }}" class="mt-3 p-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-[#0f131c] space-y-3 max-w-md">
                                                @csrf
                                                @method('PUT')
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Nama</label>
                                                        <input type="text" name="name" value="{{ $category->name }}" required maxlength="100" class="arc-input !py-1.5 !text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Slug</label>
                                                        <input type="text" name="slug" value="{{ $category->slug }}" maxlength="120" class="arc-input !py-1.5 !text-xs font-mono-clean">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Warna</label>
                                                        <select name="color" class="arc-input !py-1.5 !text-xs">
                                                            @foreach($colors as $ckey => $clabel)
                                                                <option value="{{ $ckey }}" {{ $category->color === $ckey ? 'selected' : '' }}>{{ $clabel }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Urutan</label>
                                                        <input type="number" name="sort_order" min="0" max="999" value="{{ $category->sort_order }}" class="arc-input !py-1.5 !text-xs tabular-nums">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Deskripsi</label>
                                                    <input type="text" name="description" value="{{ $category->description }}" maxlength="500" class="arc-input !py-1.5 !text-xs">
                                                </div>
                                                <div class="pt-2 border-t border-slate-200/80 dark:border-slate-800 space-y-2.5">
                                                    <div class="text-[11px] font-medium text-teal-700 dark:text-teal-400">Versi Bahasa Inggris (/en/docs)</div>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                        <div>
                                                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">English Name</label>
                                                            <input type="text" name="en_name" value="{{ $enCat?->name ?? '' }}" maxlength="120" class="arc-input !py-1.5 !text-xs">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">English Slug</label>
                                                            <input type="text" name="en_slug" value="{{ $enCat?->slug ?? '' }}" maxlength="120" class="arc-input !py-1.5 !text-xs font-mono-clean">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">English Description</label>
                                                        <input type="text" name="en_description" value="{{ $enCat?->description ?? '' }}" maxlength="500" class="arc-input !py-1.5 !text-xs">
                                                    </div>
                                                </div>
                                                <div class="flex justify-end">
                                                    <button type="submit" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs">Simpan kategori</button>
                                                </div>
                                            </form>
                                        </details>
                                    </td>

                                    <td class="!px-3 font-mono-clean text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                        {{ $category->slug }}
                                    </td>

                                    <td class="!px-3 text-xs tabular-nums whitespace-nowrap">
                                        <a href="{{ route('admin.guides.index', ['category' => $category->id]) }}" class="text-slate-700 dark:text-slate-300 hover:text-teal-700 dark:hover:text-teal-400 hover:underline">
                                            {{ $category->guides_count }}
                                        </a>
                                    </td>

                                    <td class="!px-3 text-xs tabular-nums text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                        {{ $category->sort_order }}
                                    </td>

                                    <td class="!px-3 text-right whitespace-nowrap">
                                        <form method="POST"
                                              action="{{ route('admin.guides.categories.destroy', $category) }}"
                                              class="inline-flex justify-end"
                                              data-confirm-morph
                                              data-confirm-prompt="Hapus kategori?"
                                              data-confirm-yes="Hapus"
                                              data-confirm-cancel="Batal">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="text-xs text-rose-600 dark:text-rose-400 hover:underline" data-confirm-trigger>
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
