@extends('layouts.admin')

@section('title', 'Manajemen Lisensi — MultiBasa Admin')

@section('admin_content')
<div class="ui-card p-6">
    <h1 class="text-lg font-bold text-slate-900">Terbitkan Lisensi Manual</h1>
    <p class="text-xs text-slate-500 mt-0.5">Untuk klien agensi, kompensasi, atau pengujian internal.</p>

    <form method="POST" action="{{ route('admin.licenses.issue') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pemilik</label>
            <input type="text" name="customer_name" required class="ui-input">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Pemilik</label>
            <input type="email" name="customer_email" required class="ui-input">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Paket</label>
            <select name="plan_id" class="ui-input">
                @foreach($plans as $plan)
                    <option value="{{ $plan->id }}">{{ $plan->name }} ({{ $plan->isUnlimited() ? 'Unlimited' : $plan->max_activations.' domain' }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Durasi Hari (0 = Lifetime)</label>
            <input type="number" name="expires_days" value="365" min="0" class="ui-input tabular-nums">
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="ui-btn-primary">Buat License Key Baru</button>
        </div>
    </form>
</div>

<div class="ui-card p-6">
    <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Lisensi</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <th class="py-2.5 px-3">License Key</th>
                    <th class="py-2.5 px-3">Pemilik</th>
                    <th class="py-2.5 px-3">Paket</th>
                    <th class="py-2.5 px-3">Domain</th>
                    <th class="py-2.5 px-3">Status</th>
                    <th class="py-2.5 px-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($licenses as $lic)
                    <tr>
                        <td class="py-2.5 px-3 font-mono-clean font-semibold text-xs">{{ $lic->license_key }}</td>
                        <td class="py-2.5 px-3 text-xs">{{ $lic->user?->name }}<div class="text-slate-500">{{ $lic->user?->email }}</div></td>
                        <td class="py-2.5 px-3 text-xs">{{ $lic->plan?->name }}</td>
                        <td class="py-2.5 px-3 tabular-nums text-xs">
                            {{ $lic->productionActivationsCount() }} / {{ $lic->isUnlimited() ? 'Unlimited' : $lic->max_activations }}
                        </td>
                        <td class="py-2.5 px-3">
                            <span class="ui-badge {{ $lic->status === 'active' ? 'ui-badge-ok' : 'ui-badge-err' }}">{{ $lic->status }}</span>
                        </td>
                        <td class="py-2.5 px-3 text-right">
                            <form method="POST" action="{{ route('admin.licenses.status', ['license' => $lic->id]) }}" class="inline">
                                @csrf
                                <input type="hidden" name="status" value="{{ $lic->status === 'active' ? 'revoked' : 'active' }}">
                                <button type="submit" class="ui-btn-secondary !py-1 !px-2.5 !text-xs">
                                    {{ $lic->status === 'active' ? 'Cabut' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-5 px-3 text-center text-slate-500">Belum ada lisensi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $licenses->links() }}</div>
</div>
@endsection
