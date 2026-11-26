@extends('admin.seo._layout', [
    'seoPageTitle' => 'Redirects PRO & 404 Monitor: MultiBasa Admin',
    'seoBreadcrumb' => 'SEO / Redirects & 404',
])

@section('seo_heading', 'Redirect Manager PRO & 404 Monitor')
@section('seo_subheading', 'Kelola pengalihan 301/302/307/410/451 (Exact, Prefix, Regex PRO $1), Auto-Redirect saat slug Panduan berubah, serta pantau & alihkan URL 404 dalam 1 klik.')

@section('seo_content')
@php
    $exclude404 = $settings['seo_404_exclude_paths'] ?? "/wp-login.php\n/xmlrpc.php\n/favicon.ico\n/.env";
@endphp

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="arc-bento-card p-4 bg-white dark:bg-[#121620]">
        <div class="text-[11px] uppercase tracking-wide text-slate-400">Total Aturan Redirect</div>
        <div class="text-2xl font-medium text-slate-900 dark:text-white mt-1 tabular-nums">{{ $stats['total_redirects'] ?? 0 }}</div>
    </div>
    <div class="arc-bento-card p-4 bg-white dark:bg-[#121620]">
        <div class="text-[11px] uppercase tracking-wide text-slate-400">Aturan Aktif</div>
        <div class="text-2xl font-medium text-teal-700 dark:text-teal-400 mt-1 tabular-nums">{{ $stats['active_redirects'] ?? 0 }}</div>
    </div>
    <div class="arc-bento-card p-4 bg-white dark:bg-[#121620]">
        <div class="text-[11px] uppercase tracking-wide text-slate-400">Total Hit Redirect</div>
        <div class="text-2xl font-medium text-slate-900 dark:text-white mt-1 tabular-nums">{{ number_format($stats['total_hits'] ?? 0) }}</div>
    </div>
    <div class="arc-bento-card p-4 bg-white dark:bg-[#121620]">
        <div class="text-[11px] uppercase tracking-wide text-slate-400">URL 404 Terekam</div>
        <div class="text-2xl font-medium {{ ($stats['open_404'] ?? 0) > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-teal-700 dark:text-teal-400' }} mt-1 tabular-nums">{{ $stats['open_404'] ?? 0 }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6 items-start">
    <form method="POST" action="{{ route('admin.seo.redirects.store') }}" class="lg:col-span-2 arc-bento-card p-6 bg-white dark:bg-[#121620] space-y-4">
        @csrf
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-sm font-medium text-slate-900 dark:text-white">Tambah Aturan Redirect Baru</h3>
                <p class="text-[11px] text-slate-400">Path sistem terlindungi (/admin, /api, /dashboard, /login) &amp; loop otomatis ditolak.</p>
            </div>
            <span class="arc-badge arc-badge-accent !text-[10px]">PRO + Anti-Loop</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2 space-y-1">
                <label for="source_path" class="text-xs font-medium text-slate-700 dark:text-slate-300">URL / Pola Sumber</label>
                <input id="source_path" name="source_path" type="text" required value="{{ old('source_path') }}" placeholder="/panduan-lama atau ^/docs/(.*)$" class="arc-input !text-xs font-mono-clean">
            </div>
            <div class="space-y-1">
                <label for="match_type" class="text-xs font-medium text-slate-700 dark:text-slate-300">Tipe Pencocokan</label>
                <select id="match_type" name="match_type" class="arc-input !text-xs">
                    <option value="exact" {{ old('match_type') === 'exact' ? 'selected' : '' }}>Exact Match (Persis)</option>
                    <option value="prefix" {{ old('match_type') === 'prefix' ? 'selected' : '' }}>Starts With (Awalan)</option>
                    <option value="regex" {{ old('match_type') === 'regex' ? 'selected' : '' }}>Regex (PRO · $1)</option>
                </select>
            </div>
        </div>

        <div id="regexHintBox" class="hidden p-3 rounded-xl bg-teal-50/70 dark:bg-teal-950/30 border border-teal-200/80 dark:border-teal-800/60 text-[11px] text-teal-900 dark:text-teal-200">
            <strong>Contoh Regex PRO:</strong> Sumber <code class="font-mono-clean">^/blog/(.*)$</code> dengan Tujuan <code class="font-mono-clean">/panduan/$1</code> akan mengalihkan <code class="font-mono-clean">/blog/seo-guide</code> ke <code class="font-mono-clean">/panduan/seo-guide</code>.
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2 space-y-1">
                <label for="destination_url" class="text-xs font-medium text-slate-700 dark:text-slate-300">URL Tujuan</label>
                <input id="destination_url" name="destination_url" type="text" value="{{ old('destination_url') }}" placeholder="/panduan/panduan-baru atau https://..." class="arc-input !text-xs font-mono-clean">
                <p id="destDisabledHint" class="hidden text-[11px] text-amber-600 dark:text-amber-400">Kode 410 / 451 tidak memerlukan URL tujuan (browser menerima status dihapus secara permanen).</p>
            </div>
            <div class="space-y-1">
                <label for="status_code" class="text-xs font-medium text-slate-700 dark:text-slate-300">Kode HTTP</label>
                <select id="status_code" name="status_code" class="arc-input !text-xs">
                    <option value="301" {{ old('status_code', '301') == '301' ? 'selected' : '' }}>301 Permanent Move (SEO Terbaik)</option>
                    <option value="302" {{ old('status_code') == '302' ? 'selected' : '' }}>302 Temporary Move</option>
                    <option value="307" {{ old('status_code') == '307' ? 'selected' : '' }}>307 Temporary Redirect</option>
                    <option value="410" {{ old('status_code') == '410' ? 'selected' : '' }}>410 Content Deleted</option>
                    <option value="451" {{ old('status_code') == '451' ? 'selected' : '' }}>451 Unavailable Legal</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <input name="notes" type="text" value="{{ old('notes') }}" placeholder="Catatan opsional (mis. migrasi URL v2)" class="arc-input !text-xs sm:max-w-xs">
            <button type="submit" class="arc-btn-primary !py-2.5 !px-5 !text-xs">Simpan Redirect</button>
        </div>
    </form>

    <div class="space-y-4">
        <form method="POST" action="{{ route('admin.seo.redirects.settings') }}" class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3.5">
            @csrf
            <h3 class="text-xs font-medium text-slate-900 dark:text-white pb-2 border-b border-slate-100 dark:border-slate-800">Pengaturan Modul Redirect &amp; 404</h3>
            <label class="flex items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <span>Aktifkan Middleware Redirect</span>
                <input type="checkbox" name="seo_mod_redirects" value="1" {{ $redirectsEnabled ? 'checked' : '' }} class="arc-seo-toggle">
            </label>
            <label class="flex items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <span>Auto-Redirect 301 saat ubah slug Panduan</span>
                <input type="checkbox" name="seo_mod_auto_redirect_slug" value="1" {{ $autoRedirectSlug ? 'checked' : '' }} class="arc-seo-toggle">
            </label>
            <label class="flex items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                <span>Aktifkan 404 Monitor Real-Time</span>
                <input type="checkbox" name="seo_mod_404_monitor" value="1" {{ $monitor404Enabled ? 'checked' : '' }} class="arc-seo-toggle">
            </label>
            <div class="space-y-1">
                <label for="seo_404_exclude_paths" class="text-[11px] font-medium text-slate-500">Abaikan path 404 bot/noise (1 path per baris)</label>
                <textarea id="seo_404_exclude_paths" name="seo_404_exclude_paths" rows="2" class="arc-input !text-[11px] font-mono-clean">{{ $exclude404 }}</textarea>
            </div>
            <button type="submit" class="arc-btn-secondary w-full !py-2 !text-xs">Simpan Pengaturan</button>
        </form>

        <div class="arc-bento-card p-5 bg-white dark:bg-[#121620] space-y-3">
            <h3 class="text-xs font-medium text-slate-900 dark:text-white">Impor / Ekspor Redirect CSV</h3>
            <p class="text-[11px] text-slate-400">Kolom: <code class="font-mono-clean">source_path,match_type,destination_url,status_code,is_active,notes</code></p>
            <div class="flex gap-2">
                <a href="{{ route('admin.seo.redirects.export') }}" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">Ekspor CSV</a>
            </div>
            <form method="POST" action="{{ route('admin.seo.redirects.import') }}" enctype="multipart/form-data" class="flex items-center gap-2">
                @csrf
                <input type="file" name="redirects_csv" accept=".csv,text/csv" required class="text-[11px] text-slate-500 min-w-0 flex-1 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-slate-100 dark:file:bg-slate-800 file:text-xs">
                <button type="submit" class="arc-btn-primary !py-1.5 !px-3 !text-xs shrink-0">Impor</button>
            </form>
        </div>
    </div>
</div>

<div class="arc-bento-card p-5 bg-white dark:bg-[#121620] mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h3 class="text-sm font-medium text-slate-900 dark:text-white">Daftar Aturan Redirect</h3>
        <form method="GET" action="{{ route('admin.seo.redirects') }}" class="flex flex-wrap gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari sumber / tujuan..." class="arc-input !py-1.5 !text-xs w-44">
            <select name="match" class="arc-input !py-1.5 !text-xs w-32">
                <option value="">Semua Tipe</option>
                <option value="exact" {{ $matchFilter === 'exact' ? 'selected' : '' }}>Exact</option>
                <option value="prefix" {{ $matchFilter === 'prefix' ? 'selected' : '' }}>Prefix</option>
                <option value="regex" {{ $matchFilter === 'regex' ? 'selected' : '' }}>Regex</option>
            </select>
            <button type="submit" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">Filter</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                    <th class="py-2 pr-3 font-medium">Sumber</th>
                    <th class="py-2 px-3 font-medium">Tujuan</th>
                    <th class="py-2 px-3 text-center font-medium">Tipe</th>
                    <th class="py-2 px-3 text-center font-medium">HTTP</th>
                    <th class="py-2 px-3 text-center font-medium">Hits</th>
                    <th class="py-2 pl-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($redirects as $rule)
                    <tr class="{{ $rule->is_active ? '' : 'opacity-55' }}">
                        <td class="py-2.5 pr-3 font-mono-clean text-slate-900 dark:text-white">
                            <div>{{ $rule->source_path }}</div>
                            @if($rule->notes)
                                <div class="text-[11px] font-sans text-slate-400">{{ $rule->notes }}</div>
                            @endif
                        </td>
                        <td class="py-2.5 px-3 font-mono-clean text-teal-700 dark:text-teal-400">
                            {{ $rule->destination_url ?: '— (' . $rule->status_code . ')' }}
                        </td>
                        <td class="py-2.5 px-3 text-center"><span class="arc-badge !text-[10px]">{{ strtoupper($rule->match_type) }}</span></td>
                        <td class="py-2.5 px-3 text-center font-mono-clean">{{ $rule->status_code }}</td>
                        <td class="py-2.5 px-3 text-center tabular-nums">{{ number_format($rule->hits) }}</td>
                        <td class="py-2.5 pl-3 text-right whitespace-nowrap space-x-2">
                            <form method="POST" action="{{ route('admin.seo.redirects.toggle', $rule) }}" class="inline">
                                @csrf
                                <button type="submit" class="text-xs text-slate-600 dark:text-slate-300 hover:underline">
                                    {{ $rule->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.seo.redirects.delete', $rule) }}" class="inline" onsubmit="return confirm('Hapus aturan redirect ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-rose-600 dark:text-rose-400 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400">Belum ada aturan redirect. Aturan otomatis terbuat saat Anda mengubah slug Panduan terbit.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $redirects->links() }}</div>
</div>

<div class="arc-bento-card p-5 bg-white dark:bg-[#121620]">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h3 class="text-sm font-medium text-slate-900 dark:text-white">404 Monitor Real-Time (Top 25)</h3>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Konversikan URL 404 berulang menjadi Redirect 301/302/410 dalam satu langkah, atau hapus baris noise.</p>
        </div>
        @if($logs404->isNotEmpty())
            <form method="POST" action="{{ route('admin.seo.redirects.404.clear') }}" onsubmit="return confirm('Kosongkan seluruh log 404?');">
                @csrf
                <button type="submit" class="arc-btn-secondary !py-1.5 !px-3 !text-xs">Bersihkan Semua Log 404</button>
            </form>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                    <th class="py-2 pr-3 font-medium">Path 404</th>
                    <th class="py-2 px-3 text-center font-medium">Hits</th>
                    <th class="py-2 px-3 font-medium">Terakhir</th>
                    <th class="py-2 pl-3 text-right font-medium">Alihkan Cepat / Hapus</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($logs404 as $log)
                    <tr>
                        <td class="py-2.5 pr-3">
                            <div class="font-mono-clean text-slate-900 dark:text-white">{{ $log->path }}</div>
                            @if($log->referer)
                                <div class="text-[10px] text-slate-400 truncate max-w-xs">Referer: {{ $log->referer }}</div>
                            @endif
                        </td>
                        <td class="py-2.5 px-3 text-center tabular-nums font-medium text-amber-600 dark:text-amber-400">{{ $log->hits }}</td>
                        <td class="py-2.5 px-3 text-slate-500">{{ $log->last_hit_at?->diffForHumans() ?? '—' }}</td>
                        <td class="py-2.5 pl-3 text-right whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.seo.redirects.404.convert', $log) }}" class="inline-flex items-center gap-1.5">
                                @csrf
                                <select name="status_code" class="arc-input !py-1 !px-1.5 !text-[11px] w-16">
                                    <option value="301">301</option>
                                    <option value="302">302</option>
                                    <option value="410">410</option>
                                </select>
                                <input type="text" name="destination_url" placeholder="/panduan" class="arc-input !py-1 !px-2 !text-[11px] font-mono-clean w-36">
                                <button type="submit" class="arc-btn-primary !py-1 !px-2.5 !text-[11px]">Alihkan</button>
                            </form>
                            <form method="POST" action="{{ route('admin.seo.redirects.404.delete', $log) }}" class="inline ml-1.5">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[11px] text-rose-600 dark:text-rose-400 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-8 text-center text-slate-400">Belum ada hit 404 publik yang tercatat — situs bersih!</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function() {
    var codeSel = document.getElementById('status_code');
    var destInput = document.getElementById('destination_url');
    var destHint = document.getElementById('destDisabledHint');
    var matchSel = document.getElementById('match_type');
    var regexHint = document.getElementById('regexHintBox');

    function syncForm() {
        var noDest = codeSel && (codeSel.value === '410' || codeSel.value === '451');
        if (destInput) {
            destInput.disabled = !!noDest;
            destInput.classList.toggle('opacity-50', !!noDest);
            if (noDest) destInput.value = '';
        }
        if (destHint) destHint.classList.toggle('hidden', !noDest);
        if (regexHint && matchSel) regexHint.classList.toggle('hidden', matchSel.value !== 'regex');
    }
    if (codeSel) codeSel.addEventListener('change', syncForm);
    if (matchSel) matchSel.addEventListener('change', syncForm);
    syncForm();
})();
</script>
@endsection
