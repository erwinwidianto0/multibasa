@extends('layouts.admin')

@section('title', 'Log Webhook Pembayaran — MultiBasa Admin')

@section('admin_content')
<div class="ui-card p-6">
    <h1 class="text-lg font-bold text-slate-900">Audit Log Webhook Pembayaran</h1>
    <p class="text-xs text-slate-500 mt-0.5">Rekam jejak immutable seluruh callback Midtrans beserta status validasi SHA-512.</p>

    <div class="overflow-x-auto mt-4">
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
                    <th class="py-2.5 px-3">Waktu</th>
                    <th class="py-2.5 px-3">Gateway</th>
                    <th class="py-2.5 px-3">Event ID</th>
                    <th class="py-2.5 px-3">Signature</th>
                    <th class="py-2.5 px-3">Status / Catatan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($logs as $log)
                    <tr>
                        <td class="py-2.5 px-3 tabular-nums whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td class="py-2.5 px-3 font-semibold">{{ $log->gateway }}</td>
                        <td class="py-2.5 px-3 font-mono-clean">{{ $log->event_id ?? '-' }}</td>
                        <td class="py-2.5 px-3">
                            <span class="ui-badge {{ $log->signature_valid ? 'ui-badge-ok' : 'ui-badge-err' }}">
                                {{ $log->signature_valid ? 'Valid' : 'Invalid' }}
                            </span>
                        </td>
                        <td class="py-2.5 px-3 text-slate-600">
                            <div>{{ $log->error ?: ($log->processed_at ? 'Diproses sukses' : 'Tercatat') }}</div>
                            @if($log->payload)
                                @php
                                    $decodedPayload = json_decode((string) $log->payload, true);
                                    $prettyPayload = is_array($decodedPayload)
                                        ? json_encode($decodedPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                                        : (string) $log->payload;
                                @endphp
                                <details class="mt-1">
                                    <summary class="cursor-pointer text-[11px] font-semibold text-teal-700 hover:underline">Lihat Payload JSON</summary>
                                    <pre class="mt-1.5 p-2.5 rounded-md bg-slate-900 text-slate-100 font-mono-clean text-[11px] overflow-x-auto max-w-md">{{ $prettyPayload }}</pre>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 px-3 text-center text-slate-500">Belum ada log webhook.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</div>
@endsection
