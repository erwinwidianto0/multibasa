@extends('layouts.admin')

@section('title', 'Log Webhook Pembayaran: MultiBasa Admin')
@section('page_title', 'Log Webhook')

@section('admin_content')
<div class="arc-bento-card p-6 bg-white space-y-4">
    <div class="border-b border-slate-100 pb-3">
        <h1 class="text-base font-medium text-slate-900">Audit log webhook pembayaran</h1>
        <p class="text-xs text-slate-500 mt-0.5 font-normal">Rekam jejak immutable seluruh callback Midtrans beserta status validasi SHA-512.</p>
    </div>

    <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
        <table class="arc-table">
            <thead>
                <tr>
                    <th>Waktu callback</th>
                    <th>Gateway</th>
                    <th>Event ID</th>
                    <th>Validasi SHA-512</th>
                    <th>Status dan payload</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr class="align-top">
                        <td class="tabular-nums whitespace-nowrap text-xs font-normal text-slate-600">
                            {{ $log->created_at?->format('d M Y H:i:s') }}
                        </td>
                        <td class="font-medium text-xs text-slate-900">{{ $log->gateway }}</td>
                        <td class="font-mono-clean text-xs text-slate-600">{{ $log->event_id ?? '-' }}</td>
                        <td>
                            <span class="arc-badge {{ $log->signature_valid ? 'arc-badge-ok' : 'arc-badge-err' }}">
                                {{ $log->signature_valid ? 'Valid' : 'Invalid' }}
                            </span>
                        </td>
                        <td class="text-slate-600 font-normal text-xs space-y-1">
                            <div class="text-slate-800">{{ $log->error ?: ($log->processed_at ? 'Diproses sukses' : 'Tercatat') }}</div>
                            @if($log->payload)
                                @php
                                    $decodedPayload = json_decode((string) $log->payload, true);
                                    $prettyPayload = is_array($decodedPayload)
                                        ? json_encode($decodedPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                                        : (string) $log->payload;
                                @endphp
                                <details class="mt-1">
                                    <summary class="cursor-pointer text-[11px] font-medium text-teal-700 hover:underline">Lihat Payload JSON</summary>
                                    <pre class="mt-1.5 p-3 rounded-lg bg-slate-900 text-slate-100 font-mono-clean text-[11px] overflow-x-auto max-w-lg border border-slate-800 leading-relaxed">{{ $prettyPayload }}</pre>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 px-4 text-center text-slate-500 font-normal text-xs">
                            Belum ada log webhook tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <div class="pt-3 border-t border-slate-100">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
