<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Hasil Batch {{ $batch->label }}</title>
</head>
<body style="margin: 0; padding: 24px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f1f5f9; color: #1e293b; line-height: 1.5;">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 680px; margin: 0 auto; background-color: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 12px rgba(15,23,42,0.05);">

        <!-- Header -->
        <tr>
            <td style="padding: 24px 28px 18px 28px; background-color: #ffffff; color: #0f172a; border-bottom: 1px solid #e2e8f0;">
                @include('reports.partials.toyota-letterhead', ['email' => true])
                <h1 style="margin: 14px 0 4px 0; font-size: 18px; font-weight: 800; color: #0f172a; letter-spacing: -0.3px; text-align: center;">
                    Laporan Hasil Evaluasi &amp; Kelulusan Batch
                </h1>
                <p style="margin: 0; font-size: 12px; color: #64748b; text-align: center;">
                    {{ $batch->label }} &bull; {{ $batch->levelRangeLabel() ?? 'Program TPS' }} &bull; {{ $batch->location ?? 'Lokasi belum ditentukan' }}
                </p>
            </td>
        </tr>

        <!-- Meta bar -->
        <tr>
            <td style="padding: 12px 28px; background-color: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 11px; color: #64748b;">
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td><strong style="color:#334155;">Total Peserta:</strong> {{ $summary['participants'] }} orang &bull; {{ $summary['workshops'] }} workshop</td>
                        <td align="right"><strong style="color:#334155;">Dikirim:</strong> {{ now()->format('d M Y, H:i') }} WIB</td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Body -->
        <tr>
            <td style="padding: 24px 28px;">

                <!-- Summary Cards -->
                <div style="margin-bottom: 20px;">
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #64748b; margin-bottom: 8px;">
                        Ringkasan Hasil Batch
                    </div>
                    <table width="100%" cellpadding="0" cellspacing="4">
                        <tr>
                            <td width="16%" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 6px; text-align:center;">
                                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:#64748b;">Peserta</div>
                                <div style="font-size:20px; font-weight:900; color:#0f172a; margin-top:2px;">{{ $summary['participants'] }}</div>
                            </td>
                            <td width="16%" style="background-color:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:10px 6px; text-align:center;">
                                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:#1d4ed8;">Workshop</div>
                                <div style="font-size:20px; font-weight:900; color:#1d63ed; margin-top:2px;">{{ $summary['workshops'] }}</div>
                            </td>
                            <td width="17%" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 6px; text-align:center;">
                                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:#64748b;">Dinilai</div>
                                <div style="font-size:20px; font-weight:900; color:#334155; margin-top:2px;">{{ $summary['evaluated'] }}</div>
                            </td>
                            <td width="17%" style="background-color:#ecfdf5; border:1px solid #a7f3d0; border-radius:10px; padding:10px 6px; text-align:center;">
                                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:#047857;">Lulus</div>
                                <div style="font-size:20px; font-weight:900; color:#059669; margin-top:2px;">{{ $summary['passed'] }}</div>
                            </td>
                            <td width="17%" style="background-color:#fff1f2; border:1px solid #fecdd3; border-radius:10px; padding:10px 6px; text-align:center;">
                                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:#b91c1c;">Tdk Lulus</div>
                                <div style="font-size:20px; font-weight:900; color:#e11d48; margin-top:2px;">{{ $summary['failed'] }}</div>
                            </td>
                            <td width="17%" style="background-color:#faf5ff; border:1px solid #e9d5ff; border-radius:10px; padding:10px 6px; text-align:center;">
                                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:#6b21a8;">Rata-rata</div>
                                <div style="font-size:18px; font-weight:900; color:#7e22ce; margin-top:2px;">{{ $summary['avg_score_display'] ?? $summary['avg_score'].'%' }}</div>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Participant Table -->
                <div style="margin-top: 24px;">
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #64748b; margin-bottom: 8px;">
                        Daftar Peserta &amp; Keputusan Kelulusan
                    </div>
                    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; font-size: 11px;">
                        <thead>
                            <tr style="background-color: #f1f5f9; border-bottom: 1px solid #cbd5e1; text-align: left; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #475569; letter-spacing: 0.5px;">
                                <th style="padding: 8px 10px;">No</th>
                                <th style="padding: 8px 10px;">Peserta</th>
                                <th style="padding: 8px 10px;">NIK</th>
                                <th style="padding: 8px 10px;">Level</th>
                                <th style="padding: 8px 10px; text-align:right;">Rata-rata</th>
                                <th style="padding: 8px 10px; text-align:center;">Keputusan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($participants as $idx => $row)
                                @php
                                    $emp = $row['employee'];
                                    $decision = $row['decision'];
                                    $rowBg = $idx % 2 === 0 ? '#ffffff' : '#f8fafc';
                                    [$badgeBg, $badgeBorder, $badgeColor, $badgeLabel] = match($decision) {
                                        'pass' => ['#ecfdf5', '#a7f3d0', '#047857', 'LULUS'],
                                        'fail' => ['#fff1f2', '#fecdd3', '#b91c1c', 'TIDAK LULUS'],
                                        default => ['#fffbeb', '#fde68a', '#b45309', 'MENUNGGU'],
                                    };
                                @endphp
                                <tr style="background-color: {{ $rowBg }}; border-bottom: 1px solid #e2e8f0;">
                                    <td style="padding: 8px 10px; color: #64748b;">{{ $idx + 1 }}</td>
                                    <td style="padding: 8px 10px;">
                                        <div style="font-weight: 700; color: #0f172a; font-size: 11px;">{{ $emp?->name ?? '-' }}</div>
                                        <div style="font-size: 9px; color: #64748b;">{{ $emp?->department?->name ?? '-' }} &bull; {{ $emp?->plant?->name ?? '-' }}</div>
                                    </td>
                                    <td style="padding: 8px 10px; font-family: monospace; color: #475569; font-size: 10px;">{{ $emp?->username ?? '-' }}</td>
                                    <td style="padding: 8px 10px; color: #334155;">{{ $emp?->current_tps_level ?? '-' }}</td>
                                    <td style="padding: 8px 10px; text-align: right; font-weight: 700; color: #0f172a; font-size: 12px;">
                                        {{ $row['score_display'] ?? ($row['avg_score'] !== null ? $row['avg_score'].'%' : '-') }}
                                    </td>
                                    <td style="padding: 8px 10px; text-align: center;">
                                        <span style="display:inline-block; padding:2px 8px; border-radius:9999px; background-color:{{ $badgeBg }}; border:1px solid {{ $badgeBorder }}; color:{{ $badgeColor }}; font-size:9px; font-weight:700; text-transform:uppercase;">
                                            {{ $badgeLabel }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="padding: 24px; text-align: center; color: #94a3b8; font-style: italic;">
                                        Belum ada peserta dalam batch ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- CTA Button -->
                <div style="margin-top: 28px; text-align: center;">
                    <a href="{{ $portalUrl }}" style="display: inline-block; background-color: #1d63ed; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 10px; font-weight: 700; font-size: 12px; box-shadow: 0 2px 6px rgba(29,99,237,0.25);">
                        Buka Laporan Batch di TPS Portal &rarr;
                    </a>
                </div>
            </td>
        </tr>

        <!-- Footer -->
        <tr>
            <td style="padding: 16px 28px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 10px; color: #94a3b8; text-align: center;">
                TPS Portal &bull; Operations Management Development Division &bull; &copy; {{ date('Y') }} PT Toyota Motor Manufacturing Indonesia.<br>
                Email otomatis ini dikirim sebagai laporan resmi hasil Batch {{ $batch->label }}.
            </td>
        </tr>

    </table>

</body>
</html>
