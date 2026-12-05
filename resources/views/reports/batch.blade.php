@extends('layouts.app')

@section('title', 'Laporan Batch ' . $batch->label . ' — TPS Portal')

@section('content')
    @include('reports.partials.print-styles')

    <div class="report-print space-y-6">

        {{-- ======================================================== --}}
        {{-- 1. KOP DOKUMEN RESMI (HANYA CETAK / PDF)                 --}}
        {{-- ======================================================== --}}
        <div class="print-only">
            @include('reports.partials.toyota-letterhead')

            <div style="display:flex;justify-content:space-between;gap:16px;margin-bottom:18px;font-size:8pt;color:#64748b;">
                <span>DOC-OMDD-BATCH-{{ $batch->name }}/{{ $batch->year }}</span>
                <span>Rahasia / Internal Distribution</span>
            </div>

            <div style="text-align:center;margin-bottom:18px;">
                <h1 style="font-size:15pt;font-weight:900;color:#0f172a;margin:0 0 3px 0;letter-spacing:-0.3px;text-transform:uppercase;">
                    Laporan Hasil Evaluasi &amp; Kelulusan Batch
                </h1>
                <p style="font-size:9pt;color:#475569;margin:0;">
                    Rekap Penilaian Kompetensi &amp; Keputusan Kelulusan Peserta Program TPS
                </p>
            </div>

            <div style="background-color:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:10px 14px;margin-bottom:18px;font-size:8.5pt;">
                <table style="width:100%;border-collapse:collapse;">
                    <tr>
                        <td style="width:18%;color:#64748b;font-weight:600;padding:3px 0;">Nama Batch</td>
                        <td style="width:32%;color:#0f172a;font-weight:700;padding:3px 0;">: {{ $batch->label }}</td>
                        <td style="width:18%;color:#64748b;font-weight:600;padding:3px 0;">Lokasi Training</td>
                        <td style="width:32%;color:#0f172a;font-weight:700;padding:3px 0;">: {{ $batch->location ?? 'Sunter Training Center Room TPS-1' }}</td>
                    </tr>
                    <tr>
                        <td style="color:#64748b;font-weight:600;padding:3px 0;">Jalur / Tahun</td>
                        <td style="color:#0f172a;font-weight:700;padding:3px 0;">: {{ $batch->levelRangeLabel() ?? 'TPS' }} / Tahun {{ $batch->year }}</td>
                        <td style="color:#64748b;font-weight:600;padding:3px 0;">Tanggal Cetak</td>
                        <td style="color:#0f172a;font-weight:700;padding:3px 0;">: {{ now()->translatedFormat('d F Y') }}</td>
                    </tr>
                    <tr>
                        <td style="color:#64748b;font-weight:600;padding:3px 0;">Periode Pelaksanaan</td>
                        <td style="color:#0f172a;font-weight:700;padding:3px 0;">:
                            {{ $batch->start_date ? $batch->start_date->format('d M Y') : '-' }} s/d
                            {{ $batch->end_date   ? $batch->end_date->format('d M Y')   : '-' }}
                        </td>
                        <td style="color:#64748b;font-weight:600;padding:3px 0;">Jumlah Workshop</td>
                        <td style="color:#0f172a;font-weight:700;padding:3px 0;">: {{ $summary['workshops'] }} Workshop</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- ======================================================== --}}
        {{-- 2. HEADER WEB (DISEMBUNYIKAN SAAT PRINT)                 --}}
        {{-- ======================================================== --}}
        <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('reports.index') }}" class="text-slate-500 hover:text-slate-700">Laporan</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-900 font-semibold">{{ $batch->label }}</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Laporan Batch: {{ $batch->label }}
                </h1>
                <p class="text-xs text-slate-500">
                    {{ $batch->levelRangeLabel() ?? 'Program TPS' }}
                    &bull; {{ $summary['workshops'] }} workshop
                    &bull; {{ $batch->location ?? 'Lokasi belum ditentukan' }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 self-start">
                @if ($canSend)
                    <button type="button"
                            onclick="document.getElementById('batch-send-email-panel').classList.toggle('hidden')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#1d63ed] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        Kirim ke Email
                    </button>
                @endif
            </div>
        </div>

        {{-- FLASH MESSAGES --}}
        @if (session('success'))
            <div class="no-print flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="no-print flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M5.07 19h13.86a2 2 0 0 0 1.73-3L13.73 4a2 2 0 0 0-3.46 0L3.34 16a2 2 0 0 0 1.73 3z"/></svg>
                {{ session('error') }}
            </div>
        @endif

        {{-- KIRIM EMAIL --}}
        @if ($canSend)
            <div id="batch-send-email-panel" class="no-print hidden">
                <form method="POST" action="{{ route('reports.batch.send', $batch) }}"
                      class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-900">Distribusi Laporan via Email</p>
                            <p class="text-xs text-slate-500">PDF laporan hasil batch dikirim sebagai lampiran.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label class="font-bold text-slate-600">Tujuan Pengiriman</label>
                            <select name="target" id="batch-email-target"
                                    onchange="document.getElementById('batch-custom-email-wrap').classList.toggle('hidden', this.value !== 'custom')"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-400">
                                <option value="admin">Inbox Admin</option>
                                <option value="custom">Email Tertentu</option>
                            </select>
                        </div>
                        <div id="batch-custom-email-wrap" class="hidden space-y-1.5">
                            <label class="font-bold text-slate-600">Alamat Email Tujuan</label>
                            <input type="email" name="custom_email" placeholder="contoh@gmail.com"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-400">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <p class="text-xs text-slate-500">
                            {{ $summary['participants'] }} peserta pada batch ini akan dikirim.
                        </p>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#1d63ed] px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2 11 13"/><path d="m22 2-7 20-4-9-9-4 20-7Z"/></svg>
                            Kirim Laporan PDF
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- TOOLBAR EKSPOR & CETAK --}}
        <div class="no-print flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm">
            <span class="text-xs font-semibold text-slate-500">Ekspor &amp; Cetak Laporan Batch</span>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('reports.batch.export', $batch) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">Export CSV</a>
                <a href="{{ route('reports.batch.excel', $batch) }}" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100">Export Excel</a>
                <a href="{{ route('reports.batch.pdf', $batch) }}" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-100">Export PDF</a>
                <button type="button" onclick="window.print()" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">Cetak</button>
            </div>
        </div>

        {{-- ======================================================== --}}
        {{-- 3. RINGKASAN STATISTIK                                   --}}
        {{-- ======================================================== --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="print-card bg-white rounded-2xl border border-slate-200/90 p-3.5 shadow-xs">
                <p class="report-label text-[10px] uppercase font-bold tracking-wider text-slate-500">Total Peserta</p>
                <p class="report-value text-xl font-black text-slate-900 mt-0.5">{{ $summary['participants'] }}</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Terdaftar</p>
            </div>
            <div class="print-card bg-white rounded-2xl border border-slate-200/90 p-3.5 shadow-xs">
                <p class="report-label text-[10px] uppercase font-bold tracking-wider text-blue-600">Workshop</p>
                <p class="report-value text-xl font-black text-blue-600 mt-0.5">{{ $summary['workshops'] }}</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Dalam batch</p>
            </div>
            <div class="print-card bg-white rounded-2xl border border-slate-200/90 p-3.5 shadow-xs">
                <p class="report-label text-[10px] uppercase font-bold tracking-wider text-slate-500">Sudah Dinilai</p>
                <p class="report-value text-xl font-black text-slate-700 mt-0.5">{{ $summary['evaluated'] }}</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Peserta</p>
            </div>
            <div class="print-card bg-white rounded-2xl border border-emerald-200 p-3.5 shadow-xs">
                <p class="report-label text-[10px] uppercase font-bold tracking-wider text-emerald-700">Lulus</p>
                <p class="report-value text-xl font-black text-emerald-600 mt-0.5">{{ $summary['passed'] }}</p>
                <p class="text-[10px] text-emerald-600/80 mt-0.5">Keputusan OMDD</p>
            </div>
            <div class="print-card bg-white rounded-2xl border border-rose-200 p-3.5 shadow-xs">
                <p class="report-label text-[10px] uppercase font-bold tracking-wider text-rose-700">Tidak Lulus</p>
                <p class="report-value text-xl font-black text-rose-600 mt-0.5">{{ $summary['failed'] }}</p>
                <p class="text-[10px] text-rose-600/80 mt-0.5">Keputusan OMDD</p>
            </div>
            <div class="print-card bg-white rounded-2xl border border-purple-200 p-3.5 shadow-xs">
                <p class="report-label text-[10px] uppercase font-bold tracking-wider text-purple-700">Rata-rata Skor</p>
                <p class="report-value text-xl font-black text-purple-600 mt-0.5">{{ $summary['avg_score_display'] ?? $summary['avg_score'].'%' }}</p>
                <p class="text-[10px] text-purple-600/80 mt-0.5">{{ $summary['score_scale_label'] ?? 'Composite' }}</p>
            </div>
        </div>

        {{-- ======================================================== --}}
        {{-- 4. TABEL PESERTA + HASIL                                 --}}
        {{-- ======================================================== --}}
        <div class="print-card bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 no-print">
                <h2 class="text-sm font-bold text-slate-900">Daftar Peserta &amp; Hasil Kelulusan</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Keputusan lulus/tidak diputuskan oleh OMDD melalui halaman batch.
                    Skor rata-rata dihitung dari seluruh workshop dalam batch ini.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="print-table w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/70 text-[10px] uppercase font-bold text-slate-500 tracking-wider">
                            <th class="py-3 px-3 text-center" style="width:40px;">No</th>
                            <th class="py-3 px-4">Nama Peserta &amp; Departemen</th>
                            <th class="py-3 px-4">NIK</th>
                            <th class="py-3 px-4">Level TPS</th>
                            <th class="py-3 px-4 text-right">Rata-rata Skor</th>
                            <th class="py-3 px-4 text-center">Keputusan</th>
                            <th class="py-3 px-4 no-print">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($participants as $index => $row)
                            @php
                                $emp      = $row['employee'];
                                $decision = $row['decision'];
                                $score    = $row['avg_score'];
                            @endphp
                            <tr class="hover:bg-blue-50/20 transition">
                                <td class="py-3 px-3 text-center font-semibold text-slate-400">{{ $index + 1 }}</td>
                                <td class="py-3 px-4">
                                    <p class="font-bold text-slate-900">{{ $emp?->name ?? '-' }}</p>
                                    <p class="text-[10px] text-slate-500">
                                        {{ $emp?->department?->name ?? '-' }} &bull; {{ $emp?->plant?->name ?? '-' }}
                                    </p>
                                </td>
                                <td class="py-3 px-4 font-mono font-semibold text-slate-600">{{ $emp?->username ?? '-' }}</td>
                                <td class="py-3 px-4 font-medium text-slate-700">{{ $emp?->current_tps_level ?? '-' }}</td>
                                <td class="py-3 px-4 text-right font-bold text-slate-900 text-sm">
                                    {{ $row['score_display'] ?? ($score !== null ? $score . '%' : '-') }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if ($decision === 'pass')
                                        <span class="print-badge-pass inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            LULUS
                                        </span>
                                    @elseif ($decision === 'fail')
                                        <span class="print-badge-fail inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            TIDAK LULUS
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">
                                            Menunggu
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-[11px] text-slate-500 no-print">
                                    {{ $row['decision_notes'] ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-400 font-medium">
                                    Belum ada peserta dalam batch ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ======================================================== --}}
        {{-- 5. DAFTAR WORKSHOP DALAM BATCH                           --}}
        {{-- ======================================================== --}}
        @if ($batch->workshops->isNotEmpty())
            <div class="print-card bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Workshop dalam Batch</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($batch->workshops as $ws)
                        <div class="px-5 py-3 flex items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[10px] font-black uppercase tracking-wide text-slate-400">
                                        Workshop {{ $loop->iteration }}
                                    </span>
                                    <p class="text-xs font-bold text-slate-800">{{ $ws->title }}</p>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $ws->participants->count() }} peserta
                                    &bull; {{ $ws->materials->count() }} materi
                                    @if ($ws->start_date)
                                        &bull; {{ $ws->start_date->format('d M Y') }}
                                        @if ($ws->end_date) – {{ $ws->end_date->format('d M Y') }} @endif
                                    @endif
                                </p>
                            </div>
                            <a href="{{ route('reports.workshop', $ws) }}"
                               class="no-print inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-bold border border-slate-200 transition">
                                Detail Workshop
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ======================================================== --}}
        {{-- 6. LEMBAR PENGESAHAN (HANYA CETAK)                       --}}
        {{-- ======================================================== --}}
        <div class="print-only" style="margin-top:36px;page-break-inside:avoid;">
            <table style="width:100%;border-collapse:collapse;text-align:center;font-size:8.5pt;">
                <tr>
                    <td style="width:33.3%;padding:0 16px;vertical-align:top;">
                        <p style="margin:0 0 2px 0;color:#64748b;font-weight:600;">Disiapkan Oleh:</p>
                        <p style="margin:0;font-weight:700;color:#0f172a;">Assessor / Evaluator OMDD</p>
                        <div style="height:52px;"></div>
                        <div style="border-top:1px solid #475569;width:85%;margin:0 auto;padding-top:4px;">
                            <strong style="color:#0f172a;">OMDD Specialist</strong>
                            <div style="color:#64748b;font-size:7.5pt;margin-top:1px;">Tanggal: .................................</div>
                        </div>
                    </td>
                    <td style="width:33.3%;padding:0 16px;vertical-align:top;">
                        <p style="margin:0 0 2px 0;color:#64748b;font-weight:600;">Diverifikasi Oleh:</p>
                        <p style="margin:0;font-weight:700;color:#0f172a;">Program Development OMDD</p>
                        <div style="height:52px;"></div>
                        <div style="border-top:1px solid #475569;width:85%;margin:0 auto;padding-top:4px;">
                            <strong style="color:#0f172a;">Training Development Section</strong>
                            <div style="color:#64748b;font-size:7.5pt;margin-top:1px;">Tanggal: .................................</div>
                        </div>
                    </td>
                    <td style="width:33.3%;padding:0 16px;vertical-align:top;">
                        <p style="margin:0 0 2px 0;color:#64748b;font-weight:600;">Disetujui Oleh:</p>
                        <p style="margin:0;font-weight:700;color:#0f172a;">Division Head / OMDD</p>
                        <div style="height:52px;"></div>
                        <div style="border-top:1px solid #475569;width:85%;margin:0 auto;padding-top:4px;">
                            <strong style="color:#0f172a;">OMDD Department Head</strong>
                            <div style="color:#64748b;font-size:7.5pt;margin-top:1px;">Tanggal: .................................</div>
                        </div>
                    </td>
                </tr>
            </table>

            <div style="margin-top:24px;padding-top:8px;border-top:1px dashed #cbd5e1;text-align:center;font-size:7.5pt;color:#94a3b8;">
                Dokumen ini merupakan cetakan resmi TPS-G Portal &bull; Operations Management Development Division &bull; &copy; {{ date('Y') }} PT Toyota Motor Manufacturing Indonesia.
            </div>
        </div>

    </div>
@endsection
