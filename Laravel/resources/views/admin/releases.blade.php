@extends('layouts.admin')

@section('title', 'Rilis MultiBasa Pro (.zip) — Admin')

@section('admin_content')
<div class="ui-card p-6">
    <h1 class="text-lg font-bold text-slate-900">Upload Rilis Baru MultiBasa Pro (.zip)</h1>
    <p class="text-xs text-slate-500 mt-0.5">
        Arsip <code class="font-mono-clean">.zip</code> disimpan ketat di penyimpanan privat <code class="font-mono-clean">storage/app/private/releases/</code> dan hanya dapat diunduh lewat URL bertanda tangan (10 menit).
    </p>

    <form method="POST" action="{{ route('admin.releases.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Plugin Slug</label>
            <input type="text" name="plugin_slug" value="{{ old('plugin_slug', $defaultSlug) }}" class="ui-input font-mono-clean">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Versi (misal: 1.0.0 atau baca dari manifest)</label>
            <input type="text" name="version" value="{{ old('version') }}" placeholder="1.0.0" class="ui-input font-mono-clean">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Berkas Pro .zip</label>
            <input type="file" name="zip_file" accept=".zip" required class="ui-input">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">release-manifest.json (Opsional)</label>
            <input type="file" name="manifest_file" accept=".json" class="ui-input">
        </div>
        <div class="grid grid-cols-3 gap-2 sm:col-span-2">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Requires WP</label>
                <input type="text" name="requires_wp" value="{{ old('requires_wp', '6.4') }}" class="ui-input font-mono-clean">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tested Up To</label>
                <input type="text" name="tested_up_to" value="{{ old('tested_up_to', '6.8') }}" class="ui-input font-mono-clean">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Requires PHP</label>
                <input type="text" name="requires_php" value="{{ old('requires_php', '8.0') }}" class="ui-input font-mono-clean">
            </div>
        </div>
        <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Rilis (Changelog HTML)</label>
            <textarea name="changelog_html" rows="3" required class="ui-input font-mono-clean">{{ old('changelog_html', '<h4>1.0.0</h4><ul><li>Rilis perdana MultiBasa Pro.</li></ul>') }}</textarea>
        </div>
        <div class="sm:col-span-2 flex items-center justify-between">
            <label class="flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="is_published" value="1" checked>
                <span>Langsung publikasikan untuk auto-updater WordPress</span>
            </label>
            <button type="submit" class="ui-btn-primary">Simpan &amp; Publikasikan Rilis</button>
        </div>
    </form>
</div>

<div class="ui-card p-6">
    <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Rilis Tersimpan</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <th class="py-2.5 px-3">Versi</th>
                    <th class="py-2.5 px-3">Path Privat</th>
                    <th class="py-2.5 px-3">SHA-256</th>
                    <th class="py-2.5 px-3">Syarat</th>
                    <th class="py-2.5 px-3">Status</th>
                    <th class="py-2.5 px-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($releases as $rel)
                    <tr>
                        <td class="py-2.5 px-3 font-mono-clean font-bold">{{ $rel->plugin_slug }} v{{ $rel->version }}</td>
                        <td class="py-2.5 px-3 font-mono-clean text-xs text-slate-600">{{ $rel->zip_path }}</td>
                        <td class="py-2.5 px-3 font-mono-clean text-xs text-slate-600">{{ substr($rel->sha256, 0, 16) }}...</td>
                        <td class="py-2.5 px-3 text-xs">WP {{ $rel->requires_wp }}+ · PHP {{ $rel->requires_php }}+</td>
                        <td class="py-2.5 px-3"><span class="ui-badge {{ $rel->is_published ? 'ui-badge-ok' : '' }}">{{ $rel->is_published ? 'Published' : 'Draft' }}</span></td>
                        <td class="py-2.5 px-3 text-right space-x-1.5 whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.releases.toggle', ['release' => $rel->id]) }}" class="inline">
                                @csrf
                                <button type="submit" class="ui-btn-secondary !py-1 !px-2.5 !text-xs">
                                    {{ $rel->is_published ? 'Jadikan Draft' : 'Publikasikan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.releases.delete', ['release' => $rel->id]) }}" class="inline" onsubmit="return confirm('Hapus permanen rilis v{{ $rel->version }} beserta berkas .zip privatnya?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="ui-btn-danger !py-1 !px-2.5 !text-xs">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-5 px-3 text-center text-slate-500">Belum ada arsip rilis Pro diunggah.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
