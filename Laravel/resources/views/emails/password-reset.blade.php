<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Atur Ulang Kata Sandi — MultiBasa</title>
</head>
<body style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f8fafc;color:#0f172a;padding:24px;">
    <div style="max-width:540px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;">
        <h2 style="margin:0 0 12px;font-size:18px;color:#0f172a;">Atur Ulang Kata Sandi MultiBasa</h2>
        <p style="margin:0 0 14px;font-size:14px;color:#475569;line-height:1.6;">
            Halo <strong>{{ $recipientName }}</strong>, kami menerima permintaan untuk mengatur ulang kata sandi akun Customer Portal MultiBasa Anda.
        </p>
        <p style="margin:20px 0;">
            <a href="{{ $resetUrl }}" style="display:inline-block;background:#0f766e;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:10px 18px;border-radius:8px;">
                Buat Kata Sandi Baru
            </a>
        </p>
        <p style="margin:0;font-size:12px;color:#64748b;line-height:1.6;">
            Tautan ini berlaku selama 60 menit. Jika Anda tidak merasa meminta pengaturan ulang kata sandi, abaikan email ini.
        </p>
    </div>
</body>
</html>
