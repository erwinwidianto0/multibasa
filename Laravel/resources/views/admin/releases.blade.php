@extends('layouts.admin')

@section('title', 'Rilis MultiBasa Pro (.zip): MultiBasa Admin')
@section('page_title', 'Rilis Pro (.zip)')

@section('admin_content')
{{-- Upload New Pro Release Bento Card --}}
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div>
        <h1 class="text-base font-medium text-slate-900">Upload rilis baru MultiBasa Pro (.zip)</h1>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">
            Arsip <code class="font-mono-clean bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200/60">.zip</code> disimpan di penyimpanan privat <code class="font-mono-clean bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200/60">storage/app/private/releases/</code> dan hanya dapat diunduh lewat URL bertanda tangan (10 menit).
        </p>
    </div>

    <form method="POST" action="{{ route('admin.releases.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Plugin slug</label>
            <input type="text" name="plugin_slug" value="{{ old('plugin_slug', $defaultSlug) }}" class="arc-input font-mono-clean">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Versi (misal: 1.0.0 atau baca dari manifest)</label>
            <input type="text" name="version" value="{{ old('version') }}" placeholder="1.0.0" class="arc-input font-mono-clean">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Berkas Pro .zip</label>
            <input type="file" name="zip_file" accept=".zip" required class="arc-input file:mr-3 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">release-manifest.json (opsional)</label>
            <input type="file" name="manifest_file" accept=".json" class="arc-input file:mr-3 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
        </div>
        <div class="grid grid-cols-3 gap-2.5 sm:col-span-2">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Requires WP</label>
                <input type="text" name="requires_wp" value="{{ old('requires_wp', '6.4') }}" class="arc-input font-mono-clean">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tested up to</label>
                <input type="text" name="tested_up_to" value="{{ old('tested_up_to', '6.8') }}" class="arc-input font-mono-clean">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Requires PHP</label>
                <input type="text" name="requires_php" value="{{ old('requires_php', '8.0') }}" class="arc-input font-mono-clean">
            </div>
        </div>
        <div class="sm:col-span-2">
            <label class="block text-xs font-medium text-slate-700 mb-1">Catatan rilis (changelog HTML)</label>
            <textarea name="changelog_html" rows="3" required class="arc-input font-mono-clean">{{ old('changelog_html', '<h4>1.0.0</h4><ul><li>Rilis perdana MultiBasa Pro.</li></ul>') }}</textarea>
        </div>
        <div class="sm:col-span-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
            <div class="space-y-1.5">
                <label class="flex items-center gap-2 text-xs text-slate-700 font-normal cursor-pointer">
                    <input type="checkbox" name="is_published" value="1" checked class="text-teal-600 focus:ring-teal-500 rounded">
                    <span>Langsung publikasikan untuk auto-updater WordPress</span>
                </label>
                <label class="flex items-center gap-2 text-xs text-slate-700 font-normal cursor-pointer">
                    <input type="checkbox" name="notify_users" value="1" class="text-teal-600 focus:ring-teal-500 rounded">
                    <span>Kirim email notifikasi update ke seluruh list user/klien terdaftar</span>
                </label>
            </div>
            <button type="submit" class="arc-btn-primary !py-2 !px-4 !text-xs shadow-xs shrink-0">Simpan dan publikasikan rilis</button>
        </div>
    </form>
</div>

{{-- Saved Releases Table Bento Card --}}
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div class="border-b border-slate-100 pb-3">
        <h2 class="text-base font-medium text-slate-900">Daftar rilis tersimpan</h2>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">Riwayat berkas rilis dan status publikasi auto-updater.</p>
    </div>

    <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
        <table class="arc-table">
            <thead>
                <tr>
                    <th>Versi</th>
                    <th>Path privat</th>
                    <th>SHA-256</th>
                    <th>Syarat lingkungan</th>
                    <th>Status</th>
                    <th>Notifikasi</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($releases as $rel)
                    <tr>
                        <td class="font-mono-clean font-medium text-xs text-slate-900">
                            {{ $rel->plugin_slug }} v{{ $rel->version }}
                        </td>
                        <td class="font-mono-clean text-xs text-slate-600 max-w-xs truncate" title="{{ $rel->zip_path }}">
                            {{ $rel->zip_path }}
                        </td>
                        <td class="font-mono-clean text-xs text-slate-500 tabular-nums">
                            {{ substr($rel->sha256, 0, 16) }}...
                        </td>
                        <td class="text-xs font-normal text-slate-600">
                            WP {{ $rel->requires_wp }}+ · PHP {{ $rel->requires_php }}+
                        </td>
                        <td>
                            <span class="arc-badge {{ $rel->is_published ? 'arc-badge-ok' : '' }}">
                                {{ $rel->is_published ? 'Published' : 'Draft' }}
                            </span>
                        </td>
                        <td>
                            @if($rel->notified_at)
                                <span class="arc-badge arc-badge-ok font-mono-clean text-[11px]" title="Terakhir dikirim: {{ $rel->notified_at->format('d M Y H:i') }}">
                                    Tersiar ({{ $rel->notified_count }})
                                </span>
                            @else
                                <span class="arc-badge font-mono-clean text-[11px] text-slate-400">
                                    Belum
                                </span>
                            @endif
                        </td>
                        <td class="text-right space-x-1.5 whitespace-nowrap">
                            @if($rel->is_published)
                                <form method="POST" action="{{ route('admin.releases.notify', ['release' => $rel->id]) }}" class="inline" onsubmit="return confirm('Kirimkan email notifikasi pembaruan rilis v{{ $rel->version }} ke seluruh user/klien terdaftar?');">
                                    @csrf
                                    <button type="submit" class="arc-btn-secondary !py-1 !px-2.5 !text-xs text-teal-700 hover:text-teal-800 border-teal-200 bg-teal-50/50 hover:bg-teal-100/50 cursor-pointer" title="Kirim email pemberitahuan update ke list klien">
                                        Kirim Notifikasi Update
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.releases.toggle', ['release' => $rel->id]) }}" class="inline">
                                @csrf
                                <button type="submit" class="arc-btn-secondary !py-1 !px-2.5 !text-xs">
                                    {{ $rel->is_published ? 'Jadikan draft' : 'Publikasikan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.releases.delete', ['release' => $rel->id]) }}" class="inline" onsubmit="return confirm('Hapus permanen rilis v{{ $rel->version }} beserta berkas .zip privatnya?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="arc-btn-danger !py-1 !px-2.5 !text-xs">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-8 px-4 text-center text-slate-500 font-normal text-xs">
                            Belum ada arsip rilis Pro diunggah.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
