<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Mapping of TPS Key Person Utilization (All Shop)</title>
    <style>
        @page { size: 960pt 540pt; margin: 0; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 9px;
            color: #0f172a;
            background: #ffffff;
        }
        .slide {
            width: 960pt;
            height: 538pt;
            position: relative;
            page-break-after: always;
            overflow: hidden;
        }
        .slide:last-child { page-break-after: auto; }

        /* Top Toyota Banner */
        .banner {
            width: 100%;
            background: #8e959d;
            color: #ffffff;
            padding: 8pt 18pt;
            border-bottom: 2pt solid #64748b;
        }
        .banner-tbl { width: 100%; border-collapse: collapse; }
        .banner-title {
            font-size: 18pt;
            font-weight: bold;
            letter-spacing: 0.6pt;
            color: #ffffff;
        }
        .banner-logo {
            text-align: right;
            vertical-align: middle;
        }
        .banner-logo img {
            height: 22pt;
            background: #ffffff;
            padding: 2pt 6pt;
            border-radius: 3pt;
        }

        /* Shop Subheader */
        .subbar {
            width: 100%;
            padding: 8pt 18pt 4pt 18pt;
        }
        .subbar-tbl { width: 100%; border-collapse: collapse; }
        .shop-name {
            font-size: 15pt;
            font-weight: bold;
            color: #0f172a;
        }
        .shop-meta {
            text-align: right;
            font-size: 8.5pt;
            font-weight: bold;
            color: #475569;
        }

        /* Visual Bar Chart Strip */
        .chart-box {
            margin: 2pt 18pt 8pt 18pt;
            border: 1pt solid #e2e8f0;
            border-radius: 4pt;
            background: #f8fafc;
            padding: 8pt 16pt 6pt 16pt;
        }
        .chart-tbl {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .chart-col {
            vertical-align: bottom;
            text-align: center;
            height: 82pt;
            padding: 0 26pt;
            border-bottom: 1pt solid #94a3b8;
        }
        .bar-total {
            background: #ED7D31;
            color: #ffffff;
            font-size: 13pt;
            font-weight: bold;
            text-align: center;
            border-radius: 2pt 2pt 0 0;
        }
        .bar-lv3 {
            background: #4472C4;
            color: #ffffff;
            font-size: 10pt;
            font-weight: bold;
            text-align: center;
            border-radius: 2pt 2pt 0 0;
        }
        .bar-lv4 {
            background: #ED7D31;
            color: #ffffff;
            font-size: 10pt;
            font-weight: bold;
            text-align: center;
            border-radius: 2pt;
        }
        .chart-lbl {
            text-align: center;
            font-size: 9pt;
            font-weight: bold;
            color: #334155;
            padding-top: 4pt;
        }

        /* Main Data Table */
        .tbl-wrap { padding: 0 18pt; }
        table.data {
            width: 100%;
            border-collapse: collapse;
        }
        table.data th {
            background: #e2e8f0;
            color: #0f172a;
            font-weight: bold;
            font-size: 8.2pt;
            border: 0.7pt solid #94a3b8;
            padding: 4pt 3pt;
            text-align: center;
        }
        table.data.summary-tbl th {
            background: #44546a;
            color: #ffffff;
        }
        table.data td {
            border: 0.6pt solid #cbd5e1;
            padding: 3.5pt 4pt;
            font-size: 8.2pt;
            vertical-align: middle;
        }
        tr.ongoing td { background: #fff2cc; }
        td.ok-cell {
            background: #dcfce7;
            color: #15803d;
            font-weight: bold;
            text-align: center;
        }
        td.muted-cell {
            color: #94a3b8;
            text-align: center;
        }
        .c { text-align: center; }
        .l { text-align: left; }
        .b { font-weight: bold; }
        .kp4 { color: #c2410c; font-weight: bold; }
        .kp3 { color: #1d4ed8; font-weight: bold; }
        .ongoing-txt { color: #92400e; font-weight: bold; }
        .retire-soon { color: #b91c1c; font-weight: bold; }
        .detail-line { font-size: 7.5pt; line-height: 1.25; }
        .hito-tag { color: #15803d; font-weight: bold; }
        .mono-tag { color: #1d4ed8; font-weight: bold; }

        .footer-note {
            position: absolute;
            left: 18pt;
            right: 18pt;
            bottom: 8pt;
            font-size: 7pt;
            color: #64748b;
        }
    </style>
</head>
<body>

    {{-- SLIDE 1: ALL SHOP SUMMARY (when > 1 shop) --}}
    @if (count($shops) > 1)
        @php
            $summaryChunks = array_chunk($shops, 14);
            $summaryTotalPages = count($summaryChunks);
        @endphp
        @foreach ($summaryChunks as $sIdx => $chunk)
            <div class="slide">
                <div class="banner">
                    <table class="banner-tbl">
                        <tr>
                            <td class="banner-title">MAPPING OF TPS KEY PERSON</td>
                            <td class="banner-logo">
                                @if ($logoDataUri)
                                    <img src="{{ $logoDataUri }}" alt="TOYOTA">
                                @else
                                    <span style="color:#eb0a1e;font-weight:bold;font-size:14pt;background:#fff;padding:2pt 6pt;">TOYOTA</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="subbar">
                    <table class="subbar-tbl">
                        <tr>
                            <td class="shop-name">
                                ALL SHOP SUMMARY{{ $summaryTotalPages > 1 ? ' ('.($sIdx + 1).'/'.$summaryTotalPages.')' : '' }}
                            </td>
                            <td class="shop-meta">
                                TOTAL SHOP: {{ $summary['shops_count'] }} |
                                CERTIFIED KP: {{ $summary['total_kp'] }} (KP 3: {{ $summary['lv3'] }}, KP 4: {{ $summary['lv4'] }}) |
                                ON GOING: {{ $summary['ongoing_kp3'] }} |
                                UTILIZATION: {{ $summary['utilization_pct'] }}%
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="tbl-wrap" style="margin-top:6pt;">
                    <table class="data summary-tbl">
                        <thead>
                            <tr>
                                <th style="width:4%;">NO</th>
                                <th style="width:10%;">DIVISI</th>
                                <th style="width:28%;">SHOP / DEPARTMENT</th>
                                <th style="width:8%;">KP 3</th>
                                <th style="width:8%;">KP 4</th>
                                <th style="width:9%;">TOTAL KP</th>
                                <th style="width:9%;">ON GOING</th>
                                <th style="width:8%;">HITO OK</th>
                                <th style="width:8%;">MONO OK</th>
                                <th style="width:8%;">UTIL %</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($chunk as $i => $sh)
                                @php
                                    $uPct = (int) $sh['utilization_pct'];
                                    $uStyle = $uPct >= 75
                                        ? 'background:#dcfce7;color:#166534;'
                                        : ($uPct >= 40 ? 'background:#fef3c7;color:#92400e;' : 'background:#fee2e2;color:#991b1b;');
                                @endphp
                                <tr style="{{ $i % 2 === 1 ? 'background:#f8fafc;' : '' }}">
                                    <td class="c">{{ ($sIdx * 14) + $i + 1 }}</td>
                                    <td class="c b">{{ $sh['division'] }}</td>
                                    <td class="l b">{{ $sh['title'] }}</td>
                                    <td class="c kp3">{{ $sh['lv3'] }}</td>
                                    <td class="c kp4">{{ $sh['lv4'] }}</td>
                                    <td class="c b">{{ $sh['total'] }}</td>
                                    <td class="c" style="{{ $sh['ongoing_kp3'] > 0 ? 'background:#fff2cc;color:#92400e;font-weight:bold;' : '' }}">{{ $sh['ongoing_kp3'] }}</td>
                                    <td class="c" style="color:#15803d;font-weight:bold;">{{ $sh['hito_ok'] }}/{{ $sh['total_with_ongoing'] }}</td>
                                    <td class="c" style="color:#15803d;font-weight:bold;">{{ $sh['mono_ok'] }}/{{ $sh['total_with_ongoing'] }}</td>
                                    <td class="c b" style="{{ $uStyle }}">{{ $uPct }}%</td>
                                </tr>
                            @endforeach

                            @if ($sIdx === $summaryTotalPages - 1)
                                <tr style="background:#e2e8f0;font-weight:bold;">
                                    <td class="c b"></td>
                                    <td class="c b">TOTAL</td>
                                    <td class="l b">{{ $summary['shops_count'] }} SHOP</td>
                                    <td class="c kp3">{{ $summary['lv3'] }}</td>
                                    <td class="c kp4">{{ $summary['lv4'] }}</td>
                                    <td class="c b">{{ $summary['total_kp'] }}</td>
                                    <td class="c b" style="background:#fff2cc;color:#92400e;">{{ $summary['ongoing_kp3'] }}</td>
                                    <td class="c b" style="color:#15803d;">{{ $summary['hito_ok'] }}/{{ $summary['total_members'] }}</td>
                                    <td class="c b" style="color:#15803d;">{{ $summary['mono_ok'] }}/{{ $summary['total_members'] }}</td>
                                    <td class="c b" style="background:#dbeafe;color:#1e40af;">{{ $summary['utilization_pct'] }}%</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                <div class="footer-note">TPS-G Portal — OMDD Key Person Utilization | Generated {{ $summary['generated_at'] }}</div>
            </div>
        @endforeach
    @endif

    {{-- PER-SHOP SLIDES (1:1 Toyota Format) --}}
    @forelse ($shops as $shop)
        @php
            $allShopRows = $shop['rows'] ?? [];
            $firstPageRows = array_slice($allShopRows, 0, 9);
            $restRows = array_slice($allShopRows, 9);
            $contPages = $restRows !== [] ? array_chunk($restRows, 14) : [];
            $pages = array_merge([['rows' => $firstPageRows, 'showChart' => true]], array_map(fn ($r) => ['rows' => $r, 'showChart' => false], $contPages));
            $totalPages = count($pages);

            $maxH = 74;
            $totVal = max(1, (int) $shop['total']);
            $hTotal = $shop['total'] > 0 ? $maxH : 0;
            $hLv3 = $shop['lv3'] > 0 ? max(16, (int) round(($shop['lv3'] / $totVal) * $maxH)) : 0;
            $hLv4 = $shop['lv4'] > 0 ? max(16, (int) round(($shop['lv4'] / $totVal) * $maxH)) : 0;
            $lv4BottomSpacer = $shop['lv4'] > 0 && $shop['lv3'] > 0 ? min($maxH - $hLv4, $hLv3) : 0;
        @endphp

        @foreach ($pages as $pIdx => $page)
            <div class="slide">
                <div class="banner">
                    <table class="banner-tbl">
                        <tr>
                            <td class="banner-title">MAPPING OF TPS KEY PERSON</td>
                            <td class="banner-logo">
                                @if ($logoDataUri)
                                    <img src="{{ $logoDataUri }}" alt="TOYOTA">
                                @else
                                    <span style="color:#eb0a1e;font-weight:bold;font-size:14pt;background:#fff;padding:2pt 6pt;">TOYOTA</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="subbar">
                    <table class="subbar-tbl">
                        <tr>
                            <td class="shop-name">
                                {{ $shop['title'] }}{{ $totalPages > 1 ? ' ('.($pIdx + 1).'/'.$totalPages.')' : '' }}
                            </td>
                            <td class="shop-meta">
                                DIVISI: {{ $shop['division'] }} |
                                KP 3: {{ $shop['lv3'] }} |
                                KP 4: {{ $shop['lv4'] }} |
                                ON GOING: {{ $shop['ongoing_kp3'] }} |
                                HITO OK: {{ $shop['hito_ok'] }}/{{ $shop['total_with_ongoing'] }} |
                                MONO OK: {{ $shop['mono_ok'] }}/{{ $shop['total_with_ongoing'] }} ({{ $shop['utilization_pct'] }}%)
                            </td>
                        </tr>
                    </table>
                </div>

                @if ($page['showChart'])
                    <div class="chart-box">
                        <table class="chart-tbl">
                            <tr>
                                <td class="chart-col">
                                    @if ($hTotal > 0)
                                        <div class="bar-total" style="height:{{ $hTotal }}pt;line-height:{{ $hTotal }}pt;">{{ $shop['total'] }}</div>
                                    @endif
                                </td>
                                <td class="chart-col">
                                    @if ($hLv3 > 0)
                                        <div class="bar-lv3" style="height:{{ $hLv3 }}pt;line-height:{{ $hLv3 }}pt;">{{ $shop['lv3'] }}</div>
                                    @endif
                                </td>
                                <td class="chart-col">
                                    @if ($hLv4 > 0)
                                        <div class="bar-lv4" style="height:{{ $hLv4 }}pt;line-height:{{ $hLv4 }}pt;">{{ $shop['lv4'] }}</div>
                                        @if ($lv4BottomSpacer > 0)
                                            <div style="height:{{ $lv4BottomSpacer }}pt;"></div>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="chart-lbl">Total</td>
                                <td class="chart-lbl">Lv. 3</td>
                                <td class="chart-lbl">Lv. 4</td>
                            </tr>
                        </table>
                    </div>
                @endif

                <div class="tbl-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th rowspan="2" style="width:3.5%;">NO</th>
                                <th rowspan="2" style="width:8.5%;">NOREG</th>
                                <th rowspan="2" style="width:16%;">NAMA</th>
                                <th rowspan="2" style="width:7%;">SHOP</th>
                                <th rowspan="2" style="width:4.5%;">USIA</th>
                                <th rowspan="2" style="width:6.5%;">PENSIUN</th>
                                <th rowspan="2" style="width:9%;">TPS Lv</th>
                                <th colspan="2" style="width:14%;">UTILIZATION</th>
                                <th rowspan="2" style="width:31%;">DETAIL EXPLANATION</th>
                            </tr>
                            <tr>
                                <th style="width:7%;">HITOZUKURI</th>
                                <th style="width:7%;">MONOZUKURI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($page['rows'] as $row)
                                @php $isOngoing = $row['level_code'] === 'ONGOING_KP3'; @endphp
                                <tr class="{{ $isOngoing ? 'ongoing' : '' }}">
                                    <td class="c">{{ $row['no'] }}</td>
                                    <td class="c">{{ $row['noreg'] }}</td>
                                    <td class="l b">{{ $row['name'] }}</td>
                                    <td class="c">{{ $row['shop_short'] }}</td>
                                    <td class="c">{{ $row['age'] ?? '' }}</td>
                                    <td class="c {{ $row['is_retiring_soon'] ? 'retire-soon' : '' }}">{{ $row['retirement_year'] ?? '' }}</td>
                                    <td class="c {{ $row['level_code'] === 'KP4' ? 'kp4' : ($isOngoing ? 'ongoing-txt' : 'kp3') }}">{{ $row['level_label'] }}</td>
                                    <td class="{{ $row['hito_ok'] ? 'ok-cell' : 'muted-cell' }}">{{ $row['hito_ok'] ? 'OK' : '-' }}</td>
                                    <td class="{{ $row['mono_ok'] ? 'ok-cell' : 'muted-cell' }}">{{ $row['mono_ok'] ? 'OK' : '-' }}</td>
                                    <td class="l">
                                        @if ($row['detail_lines'] !== [])
                                            @foreach ($row['detail_lines'] as $line)
                                                <div class="detail-line">
                                                    @if (str_starts_with($line, 'HITO : '))
                                                        <span class="hito-tag">HITO :</span> {{ substr($line, 7) }}
                                                    @elseif (str_starts_with($line, 'MONO : '))
                                                        <span class="mono-tag">MONO :</span> {{ substr($line, 7) }}
                                                    @else
                                                        {{ $line }}
                                                    @endif
                                                </div>
                                            @endforeach
                                        @else
                                            <span style="color:#94a3b8;">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="footer-note">TPS-G Portal — OMDD Key Person Utilization | {{ $shop['title'] }} | Generated {{ $summary['generated_at'] }}</div>
            </div>
        @endforeach
    @empty
        <div class="slide">
            <div class="banner">
                <table class="banner-tbl">
                    <tr>
                        <td class="banner-title">MAPPING OF TPS KEY PERSON</td>
                        <td class="banner-logo">
                            @if ($logoDataUri)
                                <img src="{{ $logoDataUri }}" alt="TOYOTA">
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
            <div style="padding:80pt 40pt;text-align:center;color:#64748b;font-size:12pt;">
                Tidak ada data Key Person sesuai filter yang dipilih.
            </div>
        </div>
    @endforelse
</body>
</html>
