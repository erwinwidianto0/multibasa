<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pembaruan Plugin MultiBasa v{{ $release->version }}</title>
</head>
<body style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f8fafc;color:#0f172a;padding:24px;margin:0;">
    <div style="max-width:580px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        {{-- Brand Header --}}
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:24px;">
            <div style="width:34px;height:34px;background:#0f766e;border-radius:8px;display:inline-block;text-align:center;line-height:34px;color:#ffffff;font-weight:bold;font-size:16px;">
                M
            </div>
            <span style="font-weight:600;font-size:16px;color:#0f172a;vertical-align:middle;margin-left:8px;">MultiBasa</span>
        </div>

        {{-- Release Pill --}}
        <div style="margin-bottom:16px;">
            <span style="display:inline-block;padding:4px 10px;background:#f0fdfa;color:#0f766e;border:1px solid #ccfbf1;border-radius:20px;font-size:12px;font-weight:600;">
                Rilis Baru: MultiBasa Pro v{{ $release->version }}
            </span>
        </div>

        <h2 style="margin:0 0 12px;font-size:20px;color:#0f172a;font-weight:600;">
            Pembaruan Plugin MultiBasa Telah Tersedia!
        </h2>

        <p style="margin:0 0 16px;font-size:14px;color:#475569;line-height:1.6;">
            Halo <strong>{{ $recipientName }}</strong>,<br>
            Versi terbaru plugin WordPress MultiBasa (<strong>v{{ $release->version }}</strong>) kini resmi dirilis. Pembaruan ini menghadirkan peningkatan performa, pembaruan kompatibilitas, dan stabilitas fitur penerjemahan otomatis situs Anda.
        </p>

        {{-- Meta Specs Box --}}
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px 16px;margin:16px 0;font-size:12px;color:#334155;display:flex;gap:16px;">
            <div><strong>Kompatibilitas WordPress:</strong> {{ $release->requires_wp }}+ (Tested up to {{ $release->tested_up_to }})</div>
            <div style="margin-top:4px;"><strong>Minimal PHP:</strong> {{ $release->requires_php }}+</div>
        </div>

        {{-- Changelog Box --}}
        <div style="margin:20px 0;">
            <div style="font-size:13px;font-weight:600;color:#0f172a;margin-bottom:8px;text-transform:uppercase;letter-spacing:0.5px;">
                Catatan Rilis (Changelog):
            </div>
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px;font-size:13px;color:#334155;line-height:1.6;">
                {!! $release->changelog_html !!}
            </div>
        </div>

        {{-- Action Button --}}
        <p style="margin:28px 0 16px;">
            <a href="{{ $portalUrl }}" style="display:inline-block;background:#0f766e;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:12px 24px;border-radius:10px;box-shadow:0 1px 2px rgba(0,0,0,0.08);">
                Buka Customer Portal &amp; Unduh Rilis
            </a>
        </p>

        {{-- Customer Portal Upgrade Guide --}}
        <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:12px 14px;font-size:12px;color:#1e40af;line-height:1.5;margin-top:20px;">
            <strong>Cara Memperbarui Plugin Pro:</strong> Unduh arsip `.zip` versi terbaru dari tombol <strong>Customer Portal</strong> di atas, lalu unggah melalui menu <strong>Dashboard WordPress &rarr; Plugin &rarr; Tambah Baru &rarr; Unggah Plugin</strong> (pilih timpa versi terpasang dengan aman). Seluruh pengaturan dan terjemahan Anda tetap utuh.
        </div>

        {{-- Footer --}}
        <div style="margin-top:28px;padding-top:16px;border-top:1px solid #f1f5f9;font-size:11px;color:#94a3b8;line-height:1.5;">
            Email ini dikirimkan otomatis kepada Anda sebagai pengguna terdaftar platform MultiBasa.<br>
            MultiBasa — AI Translation Infrastructure for WordPress. Kedaulatan data 100% lokal di hosting Anda.
        </div>
    </div>
</body>
</html>
