@extends('layouts.admin')

@section('title', 'Panduan dan Dokumentasi: MultiBasa Admin')
@section('page_title', 'Semua Panduan')

@section('admin_content')
@php
    $sortUrl = function (string $column) use ($status, $categoryId, $search, $sort, $dir): string {
        $nextDir = ($sort === $column && $dir === 'asc') ? 'desc' : 'asc';
        return route('admin.guides.index', array_filter([
            'status' => $status !== 'all' ? $status : null,
            'category' => $categoryId !== '' ? $categoryId : null,
            'search' => $search !== '' ? $search : null,
            'sort' => $column,
            'dir' => $nextDir,
        ], fn ($v) => $v !== null && $v !== ''));
    };

    $hasActiveFilters = $categoryId !== '' || $search !== '';
@endphp

<div class="space-y-6" data-arc-guide-list>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900 dark:text-white">
                Panduan dan dokumentasi
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-normal mt-0.5">
                Tulis, sunting, kategorikan, dan publikasikan artikel panduan yang tampil di halaman /panduan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('docs') }}" target="_blank" rel="noopener" class="arc-btn-secondary !py-2 !px-3.5 !text-xs inline-flex items-center gap-1.5">
                <span>Lihat halaman panduan</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                </svg>
            </a>
            <a href="{{ route('admin.guides.create') }}" class="arc-btn-primary !py-2 !px-4 !text-xs inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Buat panduan baru</span>
            </a>
        </div>
    </div>

    {{-- Arc UI Metric Cards Row --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
        <a href="{{ route('admin.guides.index') }}" class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5 block">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Total panduan</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['total']) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400 font-normal tabular-nums">{{ $stats['categories'] }} kategori aktif</div>
        </a>

        <a href="{{ route('admin.guides.index', ['status' => 'published']) }}" class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5 block">
            <span class="text-xs font-medium text-teal-700 dark:text-teal-400">Diterbitkan</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['published']) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">Tayang publik di /panduan</div>
        </a>

        <a href="{{ route('admin.guides.index', ['status' => 'draft']) }}" class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5 block">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Draf</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['draft']) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">Belum dipublikasikan</div>
        </a>

        <a href="{{ route('admin.guides.index', ['status' => 'trashed']) }}" class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-1.5 block">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Sampah</span>
            <div class="text-2xl font-medium text-slate-900 dark:text-white tabular-nums">{{ number_format($stats['trashed']) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400 font-normal">Dapat dipulihkan kapan saja</div>
        </a>
    </div>

    {{-- Main Collection Card (Segmented Control + Filter Toolbar + Bulk Bar + Sortable Data Table) --}}
    <div class="arc-bento-card p-5 sm:p-6 bg-white dark:bg-[#121620] space-y-4">
        {{-- Top Control Bar: Status Segmented Control & Search/Category Filters --}}
        <div class="flex flex-col 2xl:flex-row 2xl:items-center justify-between gap-3 pb-4 border-b border-slate-100 dark:border-slate-800">
            {{-- Arc Segmented Control for WordPress Status Views --}}
            <nav class="arc-segmented-control overflow-x-auto max-w-full shrink-0" role="group" aria-label="Filter status panduan">
                <a href="{{ route('admin.guides.index', array_filter(['category' => $categoryId ?: null, 'search' => $search ?: null])) }}"
                   class="arc-segmented-control-item {{ $status === 'all' ? 'active' : '' }}"
                   aria-current="{{ $status === 'all' ? 'page' : 'false' }}">
                    <span>Semua</span>
                    <span class="ml-1 text-[11px] opacity-70 tabular-nums">{{ $stats['total'] }}</span>
                </a>
                <a href="{{ route('admin.guides.index', array_filter(['status' => 'published', 'category' => $categoryId ?: null, 'search' => $search ?: null])) }}"
                   class="arc-segmented-control-item {{ $status === 'published' ? 'active' : '' }}"
                   aria-current="{{ $status === 'published' ? 'page' : 'false' }}">
                    <span>Diterbitkan</span>
                    <span class="ml-1 text-[11px] opacity-70 tabular-nums">{{ $stats['published'] }}</span>
                </a>
                <a href="{{ route('admin.guides.index', array_filter(['status' => 'draft', 'category' => $categoryId ?: null, 'search' => $search ?: null])) }}"
                   class="arc-segmented-control-item {{ $status === 'draft' ? 'active' : '' }}"
                   aria-current="{{ $status === 'draft' ? 'page' : 'false' }}">
                    <span>Draf</span>
                    <span class="ml-1 text-[11px] opacity-70 tabular-nums">{{ $stats['draft'] }}</span>
                </a>
                <a href="{{ route('admin.guides.index', array_filter(['status' => 'trashed', 'category' => $categoryId ?: null, 'search' => $search ?: null])) }}"
                   class="arc-segmented-control-item {{ $status === 'trashed' ? 'active' : '' }}"
                   aria-current="{{ $status === 'trashed' ? 'page' : 'false' }}">
                    <span>Sampah</span>
                    <span class="ml-1 text-[11px] opacity-70 tabular-nums">{{ $stats['trashed'] }}</span>
                </a>
            </nav>

            {{-- Search Field & Category Filter --}}
            <form method="GET" action="{{ route('admin.guides.index') }}" class="grid grid-cols-1 sm:flex sm:items-center gap-2 w-full 2xl:w-auto">
                @if($status !== 'all')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <div class="relative sm:flex-1 2xl:flex-initial">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="search"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Cari judul, slug, penulis..."
                           aria-label="Cari panduan"
                           class="arc-input !pl-9 !py-1.5 !text-xs w-full 2xl:!w-56">
                </div>

                <select name="category" aria-label="Filter kategori panduan" class="arc-input w-full sm:!w-auto !py-1.5 !text-xs shrink-0">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (string) $cat->id === $categoryId ? 'selected' : '' }}>
                            {{ $cat->name }} ({{ $cat->guides_count }})
                        </option>
                    @endforeach
                    <option value="uncategorized" {{ $categoryId === 'uncategorized' ? 'selected' : '' }}>Tanpa kategori</option>
                </select>

                <button type="submit" class="arc-btn-secondary !py-1.5 !px-3.5 !text-xs shrink-0 justify-center">Terapkan filter</button>
            </form>
        </div>

        {{-- Arc Filter Toolbar: Active Removable Filter Chips --}}
        @if($hasActiveFilters)
            <div class="arc-filter-toolbar" role="group" aria-label="Filter aktif">
                @if($search !== '')
                    <span class="arc-filter-chip">
                        <span class="text-slate-500 dark:text-slate-400">Pencarian:</span>
                        <span>{{ $search }}</span>
                        <a href="{{ route('admin.guides.index', array_filter(['status' => $status !== 'all' ? $status : null, 'category' => $categoryId ?: null])) }}"
                           class="arc-filter-chip-remove"
                           aria-label="Hapus filter pencarian">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        </a>
                    </span>
                @endif

                @if($categoryId !== '')
                    <span class="arc-filter-chip">
                        <span class="text-slate-500 dark:text-slate-400">Kategori:</span>
                        <span>{{ $categoryId === 'uncategorized' ? 'Tanpa kategori' : ($selectedCategory?->name ?? 'Kategori') }}</span>
                        <a href="{{ route('admin.guides.index', array_filter(['status' => $status !== 'all' ? $status : null, 'search' => $search ?: null])) }}"
                           class="arc-filter-chip-remove"
                           aria-label="Hapus filter kategori">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        </a>
                    </span>
                @endif

                <a href="{{ route('admin.guides.index', $status !== 'all' ? ['status' => $status] : []) }}" class="text-xs font-medium text-teal-700 dark:text-teal-400 hover:underline ml-1">
                    Reset filter
                </a>
            </div>
        @endif

        {{-- WordPress Bulk Actions Bar (Appears dynamically when rows are checked) --}}
        <form method="POST" action="{{ route('admin.guides.bulk') }}" id="guideBulkForm" class="hidden arc-bulk-bar" data-bulk-bar>
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-200">
                    <span class="font-medium tabular-nums" data-bulk-count>0 panduan dipilih</span>
                    <button type="button" class="text-xs text-slate-500 hover:text-slate-900 dark:hover:text-white underline" data-bulk-clear>
                        Bersihkan pilihan
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select name="action" aria-label="Pilih aksi massal" required class="arc-input !w-auto !py-1.5 !text-xs">
                        <option value="">Pilih aksi massal...</option>
                        @if($status === 'trashed')
                            <option value="restore">Pulihkan panduan</option>
                            <option value="force_delete">Hapus permanen</option>
                        @else
                            <option value="publish">Terbitkan panduan</option>
                            <option value="draft">Ubah ke draf</option>
                            <option value="trash">Buang ke sampah</option>
                        @endif
                    </select>
                    <button type="submit" class="arc-btn-primary !py-1.5 !px-3.5 !text-xs">Terapkan aksi</button>
                </div>
            </div>
            <div data-bulk-inputs></div>
        </form>

        {{-- Arc Sortable Data Table --}}
        @if($guides->isEmpty())
            <section class="arc-empty-state" aria-label="Daftar panduan kosong">
                <div class="arc-empty-state-icon" aria-hidden="true">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                    </svg>
                </div>
                <h3 class="arc-empty-state-title">
                    @if($status === 'trashed')
                        Tempat sampah kosong
                    @elseif($hasActiveFilters)
                        Tidak ada panduan yang cocok
                    @else
                        Belum ada panduan di sini
                    @endif
                </h3>
                <p class="arc-empty-state-description">
                    @if($status === 'trashed')
                        Panduan yang dibuang ke sampah akan muncul di sini sebelum dihapus permanen.
                    @elseif($hasActiveFilters)
                        Coba ubah kata kunci pencarian atau hapus filter kategori yang sedang aktif.
                    @else
                        Mulai tulis panduan instalasi atau dokumentasi teknis pertama untuk pengguna MultiBasa.
                    @endif
                </p>
                <div class="mt-4">
                    @if($hasActiveFilters)
                        <a href="{{ route('admin.guides.index') }}" class="arc-btn-secondary !py-2 !px-4 !text-xs">Reset filter</a>
                    @elseif($status === 'trashed')
                        <a href="{{ route('admin.guides.index') }}" class="arc-btn-secondary !py-2 !px-4 !text-xs">Kembali ke semua panduan</a>
                    @else
                        <a href="{{ route('admin.guides.create') }}" class="arc-btn-primary !py-2 !px-4 !text-xs">Buat panduan baru</a>
                    @endif
                </div>
            </section>
        @else
            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-800 rounded-xl">
                <table class="arc-table">
                    <caption class="sr-only">Daftar artikel panduan dan dokumentasi MultiBasa</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="w-10">
                                <input type="checkbox"
                                       class="arc-checkbox"
                                       data-bulk-select-all
                                       aria-label="Pilih semua panduan di halaman ini">
                            </th>
                            <th scope="col" aria-sort="{{ $sort === 'title' ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                <a href="{{ $sortUrl('title') }}" class="inline-flex items-center gap-1 hover:text-slate-900 dark:hover:text-white">
                                    <span>Judul panduan</span>
                                    @if($sort === 'title')
                                        <span aria-hidden="true">{{ $dir === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </a>
                            </th>
                            <th scope="col">Kategori</th>
                            <th scope="col" aria-sort="{{ $sort === 'status' ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                <a href="{{ $sortUrl('status') }}" class="inline-flex items-center gap-1 hover:text-slate-900 dark:hover:text-white">
                                    <span>Status</span>
                                    @if($sort === 'status')
                                        <span aria-hidden="true">{{ $dir === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </a>
                            </th>
                            @if($status !== 'trashed')
                                <th scope="col">Unggulan</th>
                            @endif
                            <th scope="col">Penulis</th>
                            <th scope="col" aria-sort="{{ $sort === 'published_at' ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                <a href="{{ $sortUrl('published_at') }}" class="inline-flex items-center gap-1 hover:text-slate-900 dark:hover:text-white">
                                    <span>Tanggal</span>
                                    @if($sort === 'published_at')
                                        <span aria-hidden="true">{{ $dir === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </a>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($guides as $guide)
                            @php
                                $catColor = $guide->category?->color ?? 'neutral';
                            @endphp
                            <tr class="group align-top">
                                <td class="w-10">
                                    <input type="checkbox"
                                           class="arc-checkbox"
                                           value="{{ $guide->id }}"
                                           data-bulk-row
                                           aria-label="Pilih panduan {{ $guide->title }}">
                                </td>

                                <td class="min-w-[230px] max-w-sm">
                                    <div class="flex items-start gap-3">
                                        <img src="{{ $guide->resolveImageUrl() }}"
                                             alt=""
                                             width="48"
                                             height="32"
                                             loading="lazy"
                                             class="w-12 h-8 object-cover rounded-lg border border-slate-200/80 dark:border-slate-700/80 bg-slate-50 dark:bg-slate-800 shrink-0 mt-0.5">
                                        <div class="min-w-0 flex-1 space-y-1">
                                            <div class="flex items-start gap-2">
                                                @if($status === 'trashed')
                                                    <span class="font-medium text-xs sm:text-[13px] text-slate-700 dark:text-slate-300 leading-snug line-clamp-2">
                                                        {{ $guide->title }}
                                                    </span>
                                                @else
                                                    <a href="{{ route('admin.guides.edit', $guide) }}" class="font-medium text-xs sm:text-[13px] text-slate-900 dark:text-white hover:text-teal-700 dark:hover:text-teal-400 transition-colors leading-snug line-clamp-2">
                                                        {{ $guide->title }}
                                                    </a>
                                                @endif
                                            </div>

                                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-mono-clean text-slate-400 dark:text-slate-500 truncate">
                                                <span>/panduan/{{ $guide->slug }}</span>
                                                @if($guide->hasCompleteTranslation('en'))
                                                    <span class="arc-badge arc-badge-ok !py-0 !px-1.5 !text-[10px]">ID + EN</span>
                                                @else
                                                    <span class="arc-badge !py-0 !px-1.5 !text-[10px] bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">ID only</span>
                                                @endif
                                            </div>

                                            {{-- WordPress-Style Inline Row Actions --}}
                                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 pt-0.5 text-[11.5px]">
                                                @if($status === 'trashed')
                                                    <form method="POST" action="{{ route('admin.guides.restore', $guide->id) }}" class="inline">
                                                        @csrf
                                                        <button type="submit" class="text-teal-700 dark:text-teal-400 hover:underline font-medium">
                                                            Pulihkan
                                                        </button>
                                                    </form>
                                                    <span class="text-slate-300 dark:text-slate-700" aria-hidden="true">|</span>
                                                    <form method="POST"
                                                          action="{{ route('admin.guides.force-delete', $guide->id) }}"
                                                          class="inline"
                                                          data-confirm-morph
                                                          data-confirm-prompt="Hapus permanen?"
                                                          data-confirm-yes="Hapus"
                                                          data-confirm-cancel="Batal">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" class="text-rose-600 dark:text-rose-400 hover:underline" data-confirm-trigger>
                                                            Hapus permanen
                                                        </button>
                                                    </form>
                                                @else
                                                    <a href="{{ route('admin.guides.edit', $guide) }}" class="text-teal-700 dark:text-teal-400 hover:underline font-medium">
                                                        Edit
                                                    </a>
                                                    <span class="text-slate-300 dark:text-slate-700" aria-hidden="true">|</span>
                                                    @if($guide->status === \App\Models\Guide::STATUS_PUBLISHED)
                                                        <a href="{{ route('docs.show', ['slug' => $guide->slug]) }}" target="_blank" rel="noopener" class="text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:underline">
                                                            Lihat
                                                        </a>
                                                    @else
                                                        <a href="{{ route('docs.show', ['slug' => $guide->slug, 'preview' => 1]) }}" target="_blank" rel="noopener" class="text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:underline">
                                                            Pratinjau
                                                        </a>
                                                    @endif
                                                    <span class="text-slate-300 dark:text-slate-700" aria-hidden="true">|</span>
                                                    <form method="POST" action="{{ route('admin.guides.duplicate', $guide) }}" class="inline">
                                                        @csrf
                                                        <button type="submit" class="text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:underline">
                                                            Duplikat
                                                        </button>
                                                    </form>
                                                    <span class="text-slate-300 dark:text-slate-700" aria-hidden="true">|</span>
                                                    <form method="POST"
                                                          action="{{ route('admin.guides.destroy', $guide) }}"
                                                          class="inline"
                                                          data-confirm-morph
                                                          data-confirm-prompt="Buang ke sampah?"
                                                          data-confirm-yes="Buang"
                                                          data-confirm-cancel="Batal">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" class="text-rose-600 dark:text-rose-400 hover:underline" data-confirm-trigger>
                                                            Buang ke sampah
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="whitespace-nowrap">
                                    @if($guide->category)
                                        <span class="arc-badge arc-badge-cat-{{ $catColor }}">
                                            {{ $guide->category->name }}
                                        </span>
                                    @else
                                        <span class="arc-badge">Tanpa kategori</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap">
                                    @if($status === 'trashed')
                                        <span class="arc-badge arc-badge-err">Sampah</span>
                                    @elseif($guide->status === \App\Models\Guide::STATUS_PUBLISHED)
                                        <span class="arc-badge arc-badge-ok">
                                            <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                            <span>Diterbitkan</span>
                                        </span>
                                    @else
                                        <span class="arc-badge">
                                            <span class="w-1.5 h-1.5 rounded-full bg-current opacity-60" aria-hidden="true"></span>
                                            <span>Draf</span>
                                        </span>
                                    @endif
                                </td>

                                @if($status !== 'trashed')
                                    <td class="whitespace-nowrap">
                                        <button type="button"
                                                role="switch"
                                                aria-checked="{{ $guide->is_featured ? 'true' : 'false' }}"
                                                aria-label="Jadikan {{ $guide->title }} panduan unggulan"
                                                data-arc-switch
                                                data-switch-url="{{ route('admin.guides.toggle-featured', $guide) }}"
                                                class="arc-switch">
                                            <span class="arc-switch-thumb" aria-hidden="true"></span>
                                        </button>
                                    </td>
                                @endif

                                <td class="whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <img src="{{ $guide->resolveAvatarUrl() }}" alt="" width="22" height="22" class="w-5.5 h-5.5 rounded-full shrink-0 border border-slate-200 dark:border-slate-700">
                                        <div class="text-xs text-slate-700 dark:text-slate-300 font-normal">
                                            {{ $guide->author_name }}
                                        </div>
                                    </div>
                                </td>

                                <td class="whitespace-nowrap text-xs text-slate-500 dark:text-slate-400 font-normal tabular-nums">
                                    <div>{{ $guide->formattedDate() }}</div>
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500">{{ $guide->read_time }} menit baca</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($guides->hasPages())
                <div class="pt-2">
                    {{ $guides->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
