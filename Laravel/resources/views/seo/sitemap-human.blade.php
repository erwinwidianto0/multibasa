<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light only">
    <meta name="robots" content="noindex, follow">
    @php
        $type = $parsed['type'] ?? 'urlset';
        $rows = $parsed['rows'] ?? [];
        $hasImages = (bool) ($parsed['has_images'] ?? false);
        $hasVideos = (bool) ($parsed['has_videos'] ?? false);
        $hasNews = (bool) ($parsed['has_news'] ?? false);
        $pageTitle = match ($type) {
            'sitemapindex' => 'XML Sitemap Index',
            'kml' => 'KML Locations File',
            default => 'XML Sitemap',
        };
        $brandName = trim((string) ($settings['seo_schema_name'] ?? 'MultiBasa')) ?: 'MultiBasa';
        $htmlSitemapOn = (bool) ($htmlSitemapEnabled ?? true);
        $rawUrl = request()->fullUrlWithQuery(['raw' => '1']);
    @endphp
    <title>{{ $pageTitle }} — {{ $brandName }}</title>
    <style>
        :root {
            color-scheme: light only;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: #ffffff;
            color: #334155;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, Helvetica, Arial, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        a {
            color: #0f766e;
            text-decoration: none;
            transition: color 120ms ease;
        }

        a:hover {
            color: #115e59;
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        .sm-hero {
            background: linear-gradient(68deg, #0f766e 0%, #0d9488 55%, #0284c7 100%);
            color: #ffffff;
            padding: 34px 24px 32px;
        }

        .sm-hero-inner {
            max-width: 1000px;
            margin: 0 auto;
        }

        .sm-hero h1 {
            margin: 0 0 10px;
            font-size: 29px;
            font-weight: 700;
            letter-spacing: -0.02em;
            line-height: 1.2;
            color: #ffffff;
        }

        .sm-hero p {
            margin: 0;
            max-width: 760px;
            font-size: 14px;
            line-height: 1.65;
            color: rgba(255, 255, 255, 0.93);
        }

        .sm-hero p a {
            color: #ffffff;
            text-decoration: underline;
            text-underline-offset: 2px;
            font-weight: 500;
        }

        .sm-main {
            max-width: 1000px;
            margin: 28px auto 72px;
            padding: 0 24px;
        }

        .sm-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px 16px;
            margin-bottom: 14px;
        }

        .sm-summary {
            margin: 0;
            color: #475569;
            font-size: 13.5px;
        }

        .sm-summary strong {
            color: #0f172a;
            font-weight: 600;
        }

        .sm-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .sm-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #ffffff;
            color: #0f766e;
            font-size: 12.5px;
            font-weight: 500;
            line-height: 1.3;
        }

        .sm-btn:hover {
            background: #f0fdfa;
            border-color: #99f6e4;
            text-decoration: none;
        }

        .sm-card {
            border: 1px solid #e2e8f0;
            border-top: none;
            border-radius: 6px;
            overflow: hidden;
            background: #ffffff;
        }

        .sm-table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13.5px;
        }

        thead th {
            background: #0f766e;
            color: #ffffff;
            padding: 11px 18px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.01em;
            white-space: nowrap;
        }

        thead th.num,
        tbody td.num {
            text-align: center;
            width: 84px;
        }

        thead th.lastmod-col,
        tbody td.lastmod-col {
            text-align: right;
            width: 220px;
        }

        tbody tr {
            background: #ffffff;
            border-bottom: 1px solid #eceff3;
            transition: background-color 110ms ease;
        }

        tbody tr:nth-of-type(even) {
            background: #f9fafb;
        }

        tbody tr:hover {
            background: #f0fdfa;
        }

        tbody tr:last-of-type {
            border-bottom: none;
        }

        tbody td {
            padding: 12px 18px;
            vertical-align: top;
        }

        .sm-loc {
            display: inline-block;
            font-weight: 500;
            color: #0f766e;
            word-break: break-all;
        }

        .sm-submeta {
            margin-top: 4px;
            font-size: 12px;
            color: #64748b;
            word-break: break-all;
        }

        .sm-submeta a {
            color: #475569;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11.5px;
        }

        .sm-submeta a:hover {
            color: #0f766e;
        }

        .sm-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12.5px;
            color: #64748b;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .sm-empty {
            padding: 28px 18px;
            text-align: center;
            color: #64748b;
        }

        @media (max-width: 700px) {
            .sm-hero {
                padding: 26px 16px 24px;
            }

            .sm-hero h1 {
                font-size: 24px;
            }

            .sm-hero p {
                font-size: 13px;
            }

            .sm-main {
                margin: 20px auto 52px;
                padding: 0 12px;
            }

            thead th,
            tbody td {
                padding: 10px 14px;
            }

            thead th.lastmod-col,
            tbody td.lastmod-col {
                width: auto;
                text-align: left;
            }
        }
    </style>
</head>
<body>
    <header class="sm-hero">
        <div class="sm-hero-inner">
            <h1>{{ $pageTitle }}</h1>
            @if($type === 'sitemapindex')
                <p>
                    XML Sitemap Index ini dihasilkan secara otomatis agar seluruh halaman website mudah ditemukan dan dirayapi oleh mesin pencari seperti Google dan Bing.
                    Pelajari standar resmi di <a href="https://www.sitemaps.org" target="_blank" rel="noopener noreferrer">sitemaps.org</a>.
                </p>
            @elseif($type === 'kml')
                <p>
                    Berkas KML lokasi geografis ini dihasilkan secara otomatis untuk membantu mesin pencari mengenali alamat dan koordinat lokasi bisnis Anda.
                </p>
            @else
                <p>
                    XML Sitemap ini dihasilkan secara otomatis agar konten website Anda mudah ditemukan dan diindeks oleh mesin pencari seperti Google dan Bing.
                    Pelajari standar resmi di <a href="https://www.sitemaps.org" target="_blank" rel="noopener noreferrer">sitemaps.org</a>.
                </p>
            @endif
        </div>
    </header>

    <main class="sm-main">
        <div class="sm-toolbar">
            <p class="sm-summary">
                @if($type === 'sitemapindex')
                    File XML Sitemap Index ini memuat <strong>{{ count($rows) }}</strong> sub-sitemap aktif:
                @elseif($type === 'kml')
                    Berkas KML ini memuat <strong>{{ count($rows) }}</strong> lokasi terdaftar:
                @else
                    File XML Sitemap ini memuat <strong>{{ count($rows) }}</strong> URL publik terindeks:
                @endif
            </p>
            <div class="sm-actions">
                @if($type !== 'sitemapindex')
                    <a class="sm-btn" href="/sitemap_index.xml">&larr; Sitemap Index</a>
                @endif
                @if($htmlSitemapOn)
                    <a class="sm-btn" href="/sitemap">HTML Peta Situs</a>
                @endif
                <a class="sm-btn" href="{{ $rawUrl }}">Lihat XML Murni</a>
            </div>
        </div>

        <div class="sm-card">
            <div class="sm-table-scroll">
                @if($type === 'kml')
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Lokasi</th>
                                <th>Alamat</th>
                                <th class="lastmod-col">Koordinat (Lng, Lat)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    <td><strong>{{ $row['name'] ?? '' }}</strong></td>
                                    <td>{{ $row['address'] ?? '' }}</td>
                                    <td class="sm-mono lastmod-col">{{ $row['coordinates'] ?? '' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="sm-empty">Belum ada lokasi KML yang dikonfigurasi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                @else
                    <table>
                        <thead>
                            <tr>
                                <th>{{ $type === 'sitemapindex' ? 'Sitemap' : 'URL' }}</th>
                                @if($hasImages)
                                    <th class="num">Images</th>
                                @endif
                                @if($hasVideos)
                                    <th class="num">Videos</th>
                                @endif
                                @if($hasNews)
                                    <th>Publikasi Berita</th>
                                @endif
                                <th class="lastmod-col">Last Modified</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    <td>
                                        <a href="{{ $row['loc'] }}" class="sm-loc">{{ $row['loc'] }}</a>
                                        @if(!empty($row['images']))
                                            <div class="sm-submeta">
                                                @foreach($row['images'] as $imgUrl)
                                                    <span>Image: <a href="{{ $imgUrl }}" target="_blank" rel="noopener noreferrer">{{ $imgUrl }}</a></span>@if(!$loop->last)<br>@endif
                                                @endforeach
                                            </div>
                                        @endif
                                        @if(!empty($row['videos']))
                                            <div class="sm-submeta">
                                                @foreach($row['videos'] as $vid)
                                                    <span>Video: <a href="{{ $vid['player_loc'] ?: $vid['thumbnail_loc'] }}" target="_blank" rel="noopener noreferrer">{{ $vid['title'] }}</a></span>@if(!$loop->last)<br>@endif
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    @if($hasImages)
                                        <td class="sm-mono num">{{ count($row['images'] ?? []) }}</td>
                                    @endif
                                    @if($hasVideos)
                                        <td class="sm-mono num">{{ count($row['videos'] ?? []) }}</td>
                                    @endif
                                    @if($hasNews)
                                        <td>{{ $row['news_title'] ?? '—' }}</td>
                                    @endif
                                    <td class="sm-mono lastmod-col" title="{{ $row['lastmod_raw'] ?? '' }}">
                                        {{ $row['lastmod_display'] ?? '—' }}
                                    </td>
                                </tr>
                            @empty
                                @php $colspan = 2 + ($hasImages ? 1 : 0) + ($hasVideos ? 1 : 0) + ($hasNews ? 1 : 0); @endphp
                                <tr>
                                    <td colspan="{{ $colspan }}" class="sm-empty">Belum ada entri pada sitemap ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </main>
</body>
</html>
