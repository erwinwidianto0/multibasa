<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Unggah Ulang Bukti Transfer</title></head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #0f172a; background: #f8fafc; padding: 24px;">
<div style="max-width: 580px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px;">
    <h1 style="margin: 0 0 8px; font-size: 20px;">Verifikasi Bukti Transfer Perlu Diperbaiki</h1>
    <p style="margin: 0 0 14px; color: #475569; font-size: 14px;">Halo {{ $order->customer_name }}, bukti transfer untuk order <strong>{{ $order->order_number }}</strong> belum dapat kami setujui karena alasan berikut:</p>

    <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 14px; color: #b91c1c; font-size: 14px; margin-bottom: 18px;">
        {{ $order->rejection_reason }}
    </div>

    <p style="font-size: 14px; color: #475569;">Silakan unggah ulang bukti transfer yang jelas sesuai nominal <strong>{{ $order->formattedPayableIdr() }}</strong>:</p>
    <p><a href="{{ route('orders.show', ['orderNumber' => $order->order_number]) }}" style="display: inline-block; background: #0f766e; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-weight: 600; font-size: 14px;">Unggah Ulang Bukti Transfer</a></p>
</div>
</body>
</html>
