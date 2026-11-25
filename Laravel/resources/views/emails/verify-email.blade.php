<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Verifikasi Alamat Email: MultiBasa</title>
</head>
<body style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f8fafc;color:#0f172a;padding:24px;margin:0;">
    <div style="max-width:540px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;">
            <div style="width:32px;height:32px;background:#0f766e;border-radius:8px;display:inline-block;text-align:center;line-height:32px;color:#ffffff;font-weight:bold;font-size:16px;">
                M
            </div>
            <span style="font-weight:600;font-size:16px;color:#0f172a;vertical-align:middle;margin-left:8px;">MultiBasa</span>
        </div>

        <h2 style="margin:0 0 12px;font-size:18px;color:#0f172a;">Selamat Datang di MultiBasa!</h2>
        <p style="margin:0 0 16px;font-size:14px;color:#475569;line-height:1.6;">
            Halo <strong>{{ $recipientName }}</strong>, terima kasih telah membuat akun di MultiBasa. Untuk memastikan keamanan akun dan menerima informasi aktivasi lisensi produk, silakan verifikasi alamat email Anda.
        </p>

        <p style="margin:24px 0;">
            <a href="{{ $verificationUrl }}" style="display:inline-block;background:#0f766e;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:12px 24px;border-radius:10px;box-shadow:0 1px 2px rgba(0,0,0,0.08);">
                Verifikasi Alamat Email Saya
            </a>
        </p>

        <p style="margin:0 0 10px;font-size:12px;color:#64748b;line-height:1.6;">
            Tautan verifikasi ini berlaku selama <strong>60 menit</strong>. Jika Anda tidak merasa membuat akun di MultiBasa, silakan abaikan email ini.
        </p>

        <div style="margin-top:24px;padding-top:16px;border-top:1px solid #f1f5f9;font-size:11px;color:#94a3b8;line-height:1.5;">
            Jika tombol di atas tidak dapat diklik, salin dan tempel URL berikut ke bilah alamat peramban Anda:<br>
            <a href="{{ $verificationUrl }}" style="color:#0f766e;word-break:break-all;">{{ $verificationUrl }}</a>
        </div>
    </div>
</body>
</html>
