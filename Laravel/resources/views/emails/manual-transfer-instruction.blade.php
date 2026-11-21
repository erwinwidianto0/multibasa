<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Instruksi Transfer Bank</title></head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #0f172a; background: #f8fafc; padding: 24px;">
<div style="max-width: 580px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px;">
    <h1 style="margin: 0 0 8px; font-size: 20px;">Instruksi Transfer Manual — MultiBasa</h1>
    <p style="margin: 0 0 18px; color: #475569; font-size: 14px;">Halo {{ $order->customer_name }}, silakan transfer sesuai nominal persis di bawah ini agar verifikasi berjalan cepat.</p>

    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 18px;">
        <div style="font-size: 12px; color: #64748b;">Nomor Order</div>
        <div style="font-family: monospace; font-size: 15px; font-weight: 700; margin-bottom: 12px;">{{ $order->order_number }}</div>

        <div style="font-size: 12px; color: #64748b;">Rekening Tujuan</div>
        <div style="font-size: 15px; font-weight: 600;">{{ $order->bankAccount?->bank_name ?? 'Bank' }} — {{ $order->bankAccount?->account_number ?? '-' }}</div>
        <div style="font-size: 13px; color: #475569; margin-bottom: 12px;">a.n. {{ $order->bankAccount?->account_holder ?? '-' }}</div>

        <div style="font-size: 12px; color: #64748b;">Nominal Transfer Persis (Termasuk Kode Unik {{ $order->unique_code }})</div>
        <div style="font-family: monospace; font-size: 22px; font-weight: 700; color: #0f766e;">{{ $order->formattedPayableIdr() }}</div>
    </div>

    <p style="font-size: 14px; color: #475569;">Setelah transfer, unggah bukti transfer Anda melalui tautan berikut:</p>
    <p><a href="{{ route('orders.show', ['orderNumber' => $order->order_number]) }}" style="display: inline-block; background: #0f766e; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-weight: 600; font-size: 14px;">Unggah Bukti Transfer</a></p>
</div>
</body>
</html>
