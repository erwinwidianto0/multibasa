<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Performa SEO MultiBasa</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #0f172a; background: #f8fafc; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 24px;">
        <h1 style="margin: 0 0 8px; font-size: 18px; color: #0f172a;">Laporan Kesehatan SEO MultiBasa</h1>
        <p style="margin: 0 0 18px; font-size: 13px; color: #475569;">Ringkasan otomatis kondisi teknis SEO Storefront &amp; CMS Panduan Anda.</p>

        <div style="padding: 16px; border-radius: 10px; background: #f0fdfa; border: 1px solid #99f6e4; margin-bottom: 18px;">
            <div style="font-size: 12px; color: #0f766e; font-weight: 600;">SKOR KESEHATAN SEO</div>
            <div style="font-size: 28px; font-weight: 700; color: #0f172a; margin-top: 4px;">{{ $audit['score'] ?? 0 }} / 100</div>
            <div style="font-size: 12px; color: #475569; margin-top: 4px;">
                {{ $audit['passed'] ?? 0 }} Lolos &middot; {{ $audit['warnings'] ?? 0 }} Peringatan &middot; {{ $audit['critical'] ?? 0 }} Kritis
            </div>
        </div>

        <table style="width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 18px;">
            <tr>
                <td style="padding: 8px 0; border-bottom: 1px solid #f1f5f9; color: #475569;">Panduan Terbit</td>
                <td style="padding: 8px 0; border-bottom: 1px solid #f1f5f9; text-align: right; font-weight: 600;">{{ $audit['summary']['guides_published'] ?? 0 }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; border-bottom: 1px solid #f1f5f9; color: #475569;">Rata-Rata Skor Panduan</td>
                <td style="padding: 8px 0; border-bottom: 1px solid #f1f5f9; text-align: right; font-weight: 600;">{{ $audit['summary']['avg_guide_score'] ?? 0 }} / 100</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; border-bottom: 1px solid #f1f5f9; color: #475569;">Redirect Aktif</td>
                <td style="padding: 8px 0; border-bottom: 1px solid #f1f5f9; text-align: right; font-weight: 600;">{{ $audit['summary']['active_redirects'] ?? 0 }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; border-bottom: 1px solid #f1f5f9; color: #475569;">Orphan Guides / Tautan Rusak</td>
                <td style="padding: 8px 0; border-bottom: 1px solid #f1f5f9; text-align: right; font-weight: 600;">{{ $linkTotals['orphan_count'] ?? 0 }} / {{ $linkTotals['broken_count'] ?? 0 }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; color: #475569;">URL 404 Terbuka</td>
                <td style="padding: 8px 0; text-align: right; font-weight: 600;">{{ $audit['summary']['open_404_count'] ?? 0 }}</td>
            </tr>
        </table>

        <a href="{{ route('admin.seo.analyzer') }}" style="display: inline-block; padding: 10px 16px; background: #0f766e; color: #ffffff; text-decoration: none; border-radius: 8px; font-size: 13px; font-weight: 500;">
            Buka SEO Analyzer Lengkap
        </a>
    </div>
</body>
</html>
