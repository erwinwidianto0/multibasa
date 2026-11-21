<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>License Key MultiBasa Pro</title></head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #0f172a; background: #f8fafc; padding: 24px;">
<div style="max-width: 580px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px;">
    <h1 style="margin: 0 0 8px; font-size: 20px;">Pembayaran Diterima — Lisensi MultiBasa Pro Aktif</h1>
    <p style="margin: 0 0 18px; color: #475569; font-size: 14px;">Terima kasih {{ $order->customer_name }}. Lisensi paket <strong>{{ $order->plan?->name ?? 'Pro' }}</strong> Anda telah siap digunakan.</p>

    <div style="background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 8px; padding: 16px; margin-bottom: 18px;">
        <div style="font-size: 12px; color: #0f766e; font-weight: 600;">LICENSE KEY ANDA</div>
        <div style="font-family: monospace; font-size: 20px; font-weight: 700; color: #0f172a; margin-top: 4px;">{{ $license->license_key }}</div>
    </div>

    @if($temporaryPassword)
    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin-bottom: 18px; font-size: 13px;">
        <strong>Akun Customer Portal Anda telah dibuat otomatis:</strong><br>
        Email: <span style="font-family: monospace;">{{ $order->customer_email }}</span><br>
        Kata Sandi Sementara: <span style="font-family: monospace;">{{ $temporaryPassword }}</span>
    </div>
    @endif

    <ol style="font-size: 14px; color: #475569; padding-left: 18px; line-height: 1.6;">
        <li>Masuk ke Customer Portal untuk mengunduh berkas <code>multibasa-pro.zip</code>.</li>
        <li>Upload &amp; aktifkan di WordPress Admin &rarr; Plugins &rarr; Add New &rarr; Upload Plugin.</li>
        <li>Buka menu MultiBasa &rarr; tab Lisensi &amp; Pro, lalu tempel License Key di atas.</li>
    </ol>

    <p style="margin-top: 20px;">
        <a href="{{ route('dashboard') }}" style="display: inline-block; background: #0f766e; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-weight: 600; font-size: 14px;">Buka Customer Portal</a>
    </p>
</div>
</body>
</html>
