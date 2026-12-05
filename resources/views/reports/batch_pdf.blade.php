<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Laporan Batch {{ $batch->label }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            background: #ffffff;
        }

        .header {
            background-color: #ffffff;
            color: #0f172a;
            padding: 16px 28px 10px 28px;
        }
        .header-title {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin: 12px 0 3px 0;
            text-align: center;
            text-transform: uppercase;
        }
        .header-subtitle {
            font-size: 9.5px;
            color: #475569;
            text-align: center;
        }

        .meta-wrap { padding: 8px 28px 0 28px; }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #94a3b8;
        }
        .meta-table td {
            padding: 5px 8px;
            font-size: 8.5px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
        }
        .meta-label { color: #475569; font-weight: bold; width: 18%; }

        .summary-wrap { padding: 14px 28px 0 28px; }
        .summary-table { width: 100%; border-collapse: separate; border-spacing: 4px; }
        .summary-table td {
            text-align: center;
            padding: 8px 6px;
            border: 1px solid #94a3b8;
            border-radius: 4px;
            background: #ffffff;
            vertical-align: middle;
        }
        .card-label { font-size: 7.5px; font-weight: bold; text-transform: uppercase; display: block; margin-bottom: 3px; color: #334155; }
        .card-value { font-size: 16px; font-weight: bold; display: block; color: #0f172a; }
        .card-value.blue { color: #1d63ed; }
        .card-value.green { color: #059669; }
        .card-value.red { color: #e11d48; }
        .card-value.purple { color: #7e22ce; }

        .results-wrap { padding: 16px 28px 0 28px; }
        .section-title {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #334155;
            margin-bottom: 6px;
        }
        .results-table { width: 100%; border-collapse: collapse; font-size: 9px; border: 1px solid #475569; }
        .results-table thead th {
            background-color: #ffffff;
            color: #0f172a;
            border: 1px solid #475569;
            padding: 6px 8px;
            text-align: left;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .results-table thead th.right { text-align: right; }
        .results-table thead th.center { text-align: center; }
        .results-table tbody td {
            background-color: #ffffff;
            border: 1px solid #94a3b8;
            padding: 6px 8px;
            vertical-align: middle;
            color: #0f172a;
        }
        .results-table tbody td.right { text-align: right; font-weight: bold; }
        .results-table tbody td.center { text-align: center; }

        .name-cell { font-weight: bold; color: #0f172a; font-size: 9px; }
        .sub-cell { font-size: 7.5px; color: #475569; }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            background: #ffffff;
            border: 1px solid currentColor;
        }
        .badge-pass { color: #047857; }
        .badge-fail { color: #b91c1c; }
        .badge-pending { color: #b45309; }

        .sign-wrap { padding: 24px 28px 0 28px; }
        .sign-table { width: 100%; border-collapse: collapse; text-align: center; font-size: 8.5px; }
        .sign-table td { width: 33.3%; padding: 0 12px; vertical-align: top; }
        .sign-space { height: 48px; }
        .sign-line { border-top: 1px solid #475569; width: 85%; margin: 0 auto; padding-top: 4px; }

        .footer {
            border-top: 1px dashed #cbd5e1;
            padding: 10px 28px;
            margin-top: 18px;
            text-align: center;
            font-size: 7.5px;
            color: #64748b;
        }
    </style>
</head>
<body>

    <div class="header">
        @include('reports.partials.toyota-letterhead', ['pdf' => true])
        <div class="header-title">Laporan Hasil Evaluasi &amp; Kelulusan Batch</div>
        <div class="header-subtitle">
            Rekap Penilaian Kompetensi &amp; Keputusan Kelulusan Peserta Program TPS
        </div>
    </div>

    <div class="meta-wrap">
        <table class="meta-table">
            <tr>
                <td class="meta-label">Nama Batch</td>
                <td>: {{ $batch->label }}</td>
                <td class="meta-label">Lokasi Training</td>
                <td>: {{ $batch->location ?? 'Sunter Training Center Room TPS-1' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Jalur / Tahun</td>
                <td>: {{ $batch->levelRangeLabel() ?? 'TPS' }} / Tahun {{ $batch->year }}</td>
                <td class="meta-label">Tanggal Cetak</td>
                <td>: {{ now()->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td class="meta-label">Periode</td>
                <td>: {{ $batch->start_date ? $batch->start_date->format('d M Y') : '-' }} s/d {{ $batch->end_date ? $batch->end_date->format('d M Y') : '-' }}</td>
                <td class="meta-label">Workshop</td>
                <td>: {{ $summary['workshops'] }} Workshop</td>
            </tr>
        </table>
    </div>

    <div class="summary-wrap">
        <table class="summary-table">
            <tr>
                <td width="16.6%">
                    <span class="card-label">Total Peserta</span>
                    <span class="card-value">{{ $summary['participants'] }}</span>
                </td>
                <td width="16.6%">
                    <span class="card-label">Workshop</span>
                    <span class="card-value blue">{{ $summary['workshops'] }}</span>
                </td>
                <td width="16.6%">
                    <span class="card-label">Sudah Dinilai</span>
                    <span class="card-value">{{ $summary['evaluated'] }}</span>
                </td>
                <td width="16.6%">
                    <span class="card-label">Lulus</span>
                    <span class="card-value green">{{ $summary['passed'] }}</span>
                </td>
                <td width="16.6%">
                    <span class="card-label">Tidak Lulus</span>
                    <span class="card-value red">{{ $summary['failed'] }}</span>
                </td>
                <td width="17%">
                    <span class="card-label">Rata-rata Skor</span>
                    <span class="card-value purple">{{ $summary['avg_score_display'] ?? $summary['avg_score'].'%' }}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="results-wrap">
        <div class="section-title">Daftar Peserta &amp; Hasil Kelulusan</div>
        <table class="results-table">
            <thead>
                <tr>
                    <th class="center" style="width: 32px;">No</th>
                    <th>Nama Peserta &amp; Departemen</th>
                    <th style="width: 75px;">NIK</th>
                    <th style="width: 65px;">Level TPS</th>
                    <th class="right" style="width: 75px;">Rata-rata</th>
                    <th class="center" style="width: 90px;">Keputusan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($participants as $index => $row)
                    @php
                        $emp = $row['employee'];
                        $decision = $row['decision'];
                    @endphp
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td>
                            <div class="name-cell">{{ $emp?->name ?? '-' }}</div>
                            <div class="sub-cell">{{ $emp?->department?->name ?? '-' }} &bull; {{ $emp?->plant?->name ?? '-' }}</div>
                        </td>
                        <td>{{ $emp?->username ?? '-' }}</td>
                        <td>{{ $emp?->current_tps_level ?? '-' }}</td>
                        <td class="right">{{ $row['score_display'] ?? ($row['avg_score'] !== null ? $row['avg_score'].'%' : '-') }}</td>
                        <td class="center">
                            @if ($decision === 'pass')
                                <span class="badge badge-pass">LULUS</span>
                            @elseif ($decision === 'fail')
                                <span class="badge badge-fail">TIDAK LULUS</span>
                            @else
                                <span class="badge badge-pending">MENUNGGU</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="center" style="padding: 16px; color: #64748b;">
                            Belum ada peserta dalam batch ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="sign-wrap">
        <table class="sign-table">
            <tr>
                <td>
                    <div style="color:#475569;">Disiapkan Oleh:</div>
                    <div style="font-weight:bold;color:#0f172a;">Assessor / Evaluator OMDD</div>
                    <div class="sign-space"></div>
                    <div class="sign-line">
                        <strong>OMDD Specialist</strong>
                        <div style="font-size:7.5px;color:#64748b;">Tanggal: .........................</div>
                    </div>
                </td>
                <td>
                    <div style="color:#475569;">Diverifikasi Oleh:</div>
                    <div style="font-weight:bold;color:#0f172a;">Program Development OMDD</div>
                    <div class="sign-space"></div>
                    <div class="sign-line">
                        <strong>Training Development Section</strong>
                        <div style="font-size:7.5px;color:#64748b;">Tanggal: .........................</div>
                    </div>
                </td>
                <td>
                    <div style="color:#475569;">Disetujui Oleh:</div>
                    <div style="font-weight:bold;color:#0f172a;">Division Head / OMDD</div>
                    <div class="sign-space"></div>
                    <div class="sign-line">
                        <strong>OMDD Department Head</strong>
                        <div style="font-size:7.5px;color:#64748b;">Tanggal: .........................</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Dokumen ini merupakan cetakan resmi TPS-G Portal &bull; Operations Management Development Division &bull; &copy; {{ date('Y') }} PT Toyota Motor Manufacturing Indonesia.
    </div>

</body>
</html>
