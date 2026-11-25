<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Uji Coba Pengiriman Email MultiBasa</title>
</head>
<body style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f8fafc;color:#0f172a;padding:24px;margin:0;">
    <div style="max-width:540px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;">
            <div style="width:32px;height:32px;background:#0f766e;border-radius:8px;display:inline-block;text-align:center;line-height:32px;color:#ffffff;font-weight:bold;font-size:16px;">
                M
            </div>
            <span style="font-weight:600;font-size:16px;color:#0f172a;vertical-align:middle;margin-left:8px;">MultiBasa License Server</span>
        </div>

        <div style="padding:14px 18px;background:#f0fdfa;border:1px solid #ccfbf1;border-radius:12px;margin-bottom:20px;">
            <p style="margin:0;font-size:14px;font-weight:600;color:#0f766e;">
                ✓ Koneksi SMTP Berhasil Diverifikasi
            </p>
            <p style="margin:4px 0 0;font-size:12px;color:#115e59;line-height:1.5;">
                Pesan ini membuktikan bahwa konfigurasi server mail (SMTP) pada MultiBasa Super Admin bekerja dengan normal.
            </p>
        </div>

        <h2 style="margin:0 0 10px;font-size:16px;color:#0f172a;">Detail Pengujian:</h2>
        <table style="width:100%;font-size:13px;border-collapse:collapse;margin-bottom:24px;">
            <tr>
                <td style="padding:8px 0;color:#64748b;width:130px;">Penerima:</td>
                <td style="padding:8px 0;color:#0f172a;font-family:monospace;font-weight:500;">{{ $recipientEmail }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;color:#64748b;">Waktu Pengiriman:</td>
                <td style="padding:8px 0;color:#0f172a;font-family:monospace;">{{ $sentAt }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;color:#64748b;">Status:</td>
                <td style="padding:8px 0;color:#0f766e;font-weight:600;">Terkirim secara langsung (Synchronous)</td>
            </tr>
        </table>

        <p style="margin:0 0 14px;font-size:13px;color:#475569;line-height:1.6;">
            Sistem sekarang siap mengirimkan email transaksional kepada pelanggan, termasuk notifikasi verifikasi email, lisensi produk baru, instruksi transfer bank, dan tautan reset kata sandi.
        </p>

        <div style="border-top:1px solid #f1f5f9;padding-top:16px;margin-top:24px;font-size:11px;color:#94a3b8;line-height:1.5;">
            Email ini dikirim secara otomatis oleh Super Admin MultiBasa melalui fitur uji coba SMTP. Anda tidak perlu membalas email ini.
        </div>
    </div>
</body>
</html>
