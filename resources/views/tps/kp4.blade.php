<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TPS Key Person 4 (KP 4) — TPS Portal</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
    @include('partials.theme')
</head>
<body class="h-full overflow-hidden bg-[#f4f7fc] text-slate-800 antialiased selection:bg-blue-600 selection:text-white">

    <div class="flex h-screen overflow-hidden">
        
        <!-- Left Sidebar Component -->
        @include('partials.sidebar')

        <!-- Main Content Wrapper -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            
            <!-- Top Navbar Component -->
            @include('partials.navbar')

            @include('partials.flash')

            <!-- Main Container -->
            <main class="flex-1 overflow-y-auto min-h-0 p-4 md:p-6 lg:p-8 space-y-6 max-w-7xl w-full mx-auto">

                <!-- 1. Header Banner -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                            <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                            <span class="text-slate-300">/</span>
                            <span class="text-slate-900 font-semibold">TPS KP 4 Roster</span>
                        </nav>
                        <div class="flex items-center gap-3">
                            <h1 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">
                                TPS Key Person 4 (KP 4)
                            </h1>
                            <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-700 font-bold text-xs">Master Tier</span>
                        </div>
                        <p class="text-xs text-slate-500 max-w-2xl">
                            Daftar Master Coach Kaizen, Verifikator Jishuken, dan Pemimpin Replikasi Yokoten di tingkat Pabrik & Grup Toyota.
                        </p>
                    </div>
                </div>

                <!-- 2. KPI Metrics Bar for KP 4 -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Total KP 4 Aktif</p>
                        <p class="text-2xl font-black text-blue-600 mt-1">{{ $totalKp4 }} <span class="text-xs font-normal text-slate-500">Personel</span></p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Proyek Dimentori</p>
                        <p class="text-2xl font-black text-slate-900 mt-1">{{ $totalProjectsCoached }} <span class="text-xs font-normal text-slate-500">Kaizen</span></p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Kaizen Yield Savings</p>
                        <p class="text-2xl font-black text-emerald-600 mt-1">{{ $totalYieldSavings }}</p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Yokoten Replications</p>
                        <p class="text-2xl font-black text-indigo-600 mt-1">{{ $yokotenReplications }} <span class="text-xs font-normal text-slate-500">Lines</span></p>
                    </div>
                </div>

                <!-- 2b. TPS Key Person Level 4 Journey Chart (Tampilan Awal sebelum Daftar Pegawai) -->
                <section class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-base font-extrabold text-slate-900 tracking-tight">
                                    TPS Key Person Level 4 Journey
                                </h2>
                                <span class="px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200/70 text-blue-700 text-[10px] font-bold">
                                    {{ $kp4Journey['years'][0] }} – {{ end($kp4Journey['years']) }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Perkembangan jumlah lulusan KP 4 per tahun, estimasi pensiun (usia 55 / tahun pensiun), dan akumulasi total personel KP 4.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <div class="px-3 py-1.5 rounded-xl bg-blue-50/70 border border-blue-100 flex items-center gap-1.5">
                                <span class="text-slate-500 font-medium">{{ $kp4Journey['current_year'] }}:</span>
                                <span class="font-extrabold text-blue-700">+{{ $kp4Journey['summary']['current_year_added'] }} Lv.4</span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="font-extrabold text-slate-800">Total {{ $kp4Journey['summary']['current_total'] }}</span>
                            </div>
                            <div class="px-3 py-1.5 rounded-xl bg-amber-50/70 border border-amber-200/70 flex items-center gap-1.5">
                                <span class="text-amber-700 font-medium">Pensiun {{ $kp4Journey['current_year'] }}–{{ $kp4Journey['summary']['projected_end_year'] }}:</span>
                                <span class="font-extrabold text-amber-800">{{ $kp4Journey['summary']['upcoming_pensiun'] }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-5 space-y-4">
                        {{-- Custom Legend --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 text-[11px] font-semibold text-slate-600">
                            <div class="flex flex-wrap items-center gap-4">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-3.5 h-2.5 rounded-xs bg-[#1d63ed] border border-blue-700"></span>
                                    Lv.4 (Aktual)
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-3.5 h-2.5 rounded-xs bg-blue-100 border border-dashed border-blue-600"></span>
                                    Target Naik KP 4
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-3.5 h-2.5 rounded-xs bg-amber-100 border border-amber-500"></span>
                                    Pensiun
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="inline-flex items-center">
                                        <span class="w-4 h-0.5 bg-slate-800"></span>
                                        <span class="w-2 h-2 -ml-2.5 rounded-full bg-white border-2 border-slate-800"></span>
                                    </span>
                                    Total Kumulatif
                                </span>
                            </div>
                            <span class="text-[10px] text-slate-400">
                                Sumbu kiri: Jumlah/tahun &bull; Sumbu kanan: Total akumulasi
                            </span>
                        </div>

                        <div class="relative h-80 w-full">
                            <canvas id="kp4JourneyChart"></canvas>
                        </div>

                        {{-- Inline Target Form for Upcoming Years (Admin only) --}}
                        @if (auth()->user()?->isAdmin() && ! request()->filled('plant_id') && ! request()->filled('department_id'))
                            <form method="POST" action="{{ route('tps.kp4.targets.save') }}"
                                  class="rounded-xl border border-blue-200/70 bg-blue-50/40 p-4 space-y-3">
                                @csrf
                                @foreach (['search', 'plant_id', 'department_id', 'graduation_year', 'status'] as $keepKey)
                                    @if (request()->filled($keepKey))
                                        <input type="hidden" name="{{ $keepKey }}" value="{{ request($keepKey) }}">
                                    @endif
                                @endforeach

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-extrabold text-slate-900">
                                            Target Kenaikan ke KP 4 (Tahun Berikutnya)
                                        </p>
                                        <p class="text-[11px] text-slate-500">
                                            Isi target jumlah personel yang direncanakan naik ke KP 4 per tahun — grafik &amp; proyeksi total langsung berubah secara live.
                                        </p>
                                    </div>
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white border border-blue-200/80 text-[11px] shrink-0">
                                        <span class="text-slate-500">Proyeksi {{ $kp4Journey['summary']['projected_end_year'] }}:</span>
                                        <strong id="kp4-projected-total" class="text-blue-700 font-black">{{ $kp4Journey['summary']['projected_end_total'] }}</strong>
                                        <span class="text-slate-400">personel</span>
                                    </div>
                                </div>

                                <div class="flex flex-col lg:flex-row lg:items-end gap-3">
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 flex-1">
                                        @foreach ($kp4Journey['target_years'] as $targetYear => $targetVal)
                                            <div class="space-y-1">
                                                <label for="kp4-target-{{ $targetYear }}" class="block text-[10px] font-bold uppercase tracking-wider text-slate-600">
                                                    Target {{ $targetYear }}
                                                </label>
                                                <input type="number"
                                                       id="kp4-target-{{ $targetYear }}"
                                                       name="targets[{{ $targetYear }}]"
                                                       data-kp4-target-year="{{ $targetYear }}"
                                                       min="0"
                                                       max="500"
                                                       step="1"
                                                       value="{{ old("targets.{$targetYear}", $targetVal) }}"
                                                       class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-extrabold text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-400">
                                            </div>
                                        @endforeach
                                    </div>

                                    <button type="submit"
                                            class="inline-flex items-center justify-center gap-1.5 shrink-0 px-5 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-500/20 transition">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 13l4 4L19 7"/></svg>
                                        Simpan Target
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </section>

                <!-- 3. Search & Filter Bar -->
                <form method="GET" action="{{ route('tps.kp4') }}" class="bg-white p-4 rounded-2xl border border-slate-200/90 shadow-xs space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                        <div class="relative lg:col-span-4">
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIK, atau jabatan KP 4..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                            </svg>
                        </div>

                        <select name="plant_id" onchange="this.form.submit()" class="lg:col-span-3 px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs cursor-pointer font-medium">
                            <option value="">Semua Plant</option>
                            @foreach($plants as $plant)
                                <option value="{{ $plant->id }}" {{ request('plant_id') == $plant->id ? 'selected' : '' }}>{{ $plant->name }}</option>
                            @endforeach
                        </select>

                        <select name="department_id" onchange="this.form.submit()" class="lg:col-span-2 px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs cursor-pointer font-medium">
                            <option value="">Semua Dept</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>

                        <select name="graduation_year" onchange="this.form.submit()" class="lg:col-span-2 px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs cursor-pointer font-medium">
                            <option value="">Semua Thn Lulus</option>
                            @foreach($graduationYears as $yr)
                                <option value="{{ $yr }}" {{ request('graduation_year') == $yr ? 'selected' : '' }}>Lulus {{ $yr }}</option>
                            @endforeach
                        </select>

                        <button type="submit" class="lg:col-span-1 px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded-xl hover:bg-slate-900 transition">
                            Filter
                        </button>
                    </div>

                    @if (request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif

                    {{-- Quick Status & Retirement Filter Tabs --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] font-semibold text-slate-400 mr-1">Status:</span>
                            <a href="{{ route('tps.kp4', request()->except(['status', 'page'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ !request('status') ? 'bg-blue-50 text-blue-700 font-bold border border-blue-200/70' : 'text-slate-500 hover:bg-slate-100' }}">
                                Semua
                            </a>
                            <a href="{{ route('tps.kp4', array_merge(request()->except('page'), ['status' => 'active'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ request('status') === 'active' ? 'bg-emerald-50 text-emerald-700 font-bold border border-emerald-200/70' : 'text-slate-500 hover:bg-slate-100' }}">
                                Aktif
                            </a>
                            <a href="{{ route('tps.kp4', array_merge(request()->except('page'), ['status' => 'akan_retired'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ request('status') === 'akan_retired' ? 'bg-amber-100 text-amber-800 font-bold border border-amber-300' : 'text-slate-500 hover:bg-slate-100' }}">
                                Akan Retired
                            </a>
                            <a href="{{ route('tps.kp4', array_merge(request()->except('page'), ['status' => 'pensiun'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ request('status') === 'pensiun' ? 'bg-rose-50 text-rose-700 font-bold border border-rose-200/80' : 'text-slate-500 hover:bg-slate-100' }}">
                                Pensiun / Nonaktif
                            </a>
                        </div>

                        @if (request()->hasAny(['search', 'plant_id', 'department_id', 'graduation_year', 'status']))
                            <a href="{{ route('tps.kp4') }}" class="text-[11px] font-bold text-rose-600 hover:underline">
                                Reset Filter
                            </a>
                        @endif
                    </div>
                </form>

                <!-- 4. KP 4 Cards Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                    @forelse($employees as $emp)
                        @php
                            $isAkanRetired = $emp->isRetiredByAge();
                            $isPensiun = $emp->status !== 'active' || ($emp->retirement_year && (int) $emp->retirement_year <= now()->year);
                            $estRetireYear = $emp->retirement_year ?: ($emp->birth_date ? ((int) $emp->birth_date->year + 55) : null);
                        @endphp
                        <div class="rounded-2xl border p-5 shadow-xs hover:shadow-md transition space-y-4 flex flex-col justify-between {{ $isAkanRetired ? 'bg-amber-50/30 border-amber-200' : 'bg-white border-slate-200/90' }}">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-1.5 flex-wrap">
                                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 text-[10px] font-bold">
                                        TPS KP 4
                                    </span>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        @if ($isPensiun)
                                            <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold">
                                                Pensiun / Nonaktif
                                            </span>
                                        @else
                                            <span class="text-[10px] text-emerald-600 font-bold flex items-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                            </span>
                                            @if ($isAkanRetired)
                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-800 text-[10px] font-bold">
                                                    Akan Retired
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-3">
                                    @include('partials.avatar', [
                                        'photo' => $emp->photo,
                                        'name' => $emp->name,
                                        'size' => 'w-11 h-11 text-sm',
                                        'rounded' => 'rounded-xl',
                                        'bgClass' => 'bg-blue-600',
                                    ])
                                    <div class="truncate">
                                        <h3 class="text-xs font-bold text-slate-900 truncate">{{ $emp->name }}</h3>
                                        <p class="text-[10px] text-slate-400 font-mono">NIK {{ $emp->username }}</p>
                                    </div>
                                </div>

                                <div class="text-[11px] text-slate-500 space-y-1 pt-1 border-t border-slate-100">
                                    <p><strong>Plant:</strong> {{ $emp->plant->name ?? '-' }}</p>
                                    <p><strong>Dept:</strong> {{ $emp->department->name ?? '-' }}</p>
                                    @if ($emp->tahun_lulus_saat_ini)
                                        <p><strong>Lulus KP4:</strong> {{ $emp->tahun_lulus_saat_ini }}</p>
                                    @endif
                                    @if ($estRetireYear)
                                        <p><strong>Est. Pensiun:</strong> {{ $estRetireYear }}</p>
                                    @endif
                                    @if (auth()->user()?->canAccessActivity())
                                        <p><strong>Aktivitas:</strong> {{ $emp->activityPlans->count() }} Proyek Kaizen</p>
                                    @endif
                                </div>
                            </div>

                            <a href="{{ route('employees.show', $emp->id) }}" class="w-full text-center py-2 rounded-xl bg-slate-50 hover:bg-blue-50 hover:text-blue-600 text-slate-700 text-xs font-bold transition">
                                Lihat Profil Lengkap
                            </a>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-slate-400 text-xs">
                            Belum ada pegawai dengan level TPS KP 4 pada filter ini.
                        </div>
                    @endforelse
                </div>

                <div>{{ $employees->links() }}</div>

            </main>

            <!-- Footer Component -->
            @include('partials.footer')

        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            var journey = @json($kp4Journey);
            var canvas = document.getElementById('kp4JourneyChart');
            if (!canvas || typeof Chart === 'undefined') {
                return;
            }

            var currentYearIndex = journey.years.indexOf(journey.current_year);
            var maxBar = Math.max(
                10,
                ...journey.lv4,
                ...journey.planned,
                ...journey.pensiun
            );
            var leftMax = Math.ceil((maxBar * 1.25) / 2) * 2;
            if (leftMax < 20) leftMax = 20;

            var maxTotal = Math.max(10, ...journey.total);
            var rightMax = Math.ceil((maxTotal * 1.15) / 10) * 10;
            if (rightMax < 60) rightMax = 60;

            // Highlight current year column with a dashed box & draw value labels like the reference chart
            var journeyOverlayPlugin = {
                id: 'kp4JourneyOverlay',
                beforeDatasetsDraw: function (chart) {
                    if (currentYearIndex < 0) return;
                    var ctx = chart.ctx;
                    var xScale = chart.scales.x;
                    var chartArea = chart.chartArea;
                    var xCenter = xScale.getPixelForValue(currentYearIndex);
                    var step = journey.years.length > 1
                        ? Math.abs(xScale.getPixelForValue(1) - xScale.getPixelForValue(0))
                        : 48;
                    var boxWidth = Math.min(step * 0.82, 56);

                    ctx.save();
                    ctx.fillStyle = 'rgba(29, 99, 237, 0.05)';
                    ctx.strokeStyle = 'rgba(29, 99, 237, 0.55)';
                    ctx.lineWidth = 1.25;
                    ctx.setLineDash([4, 3]);
                    ctx.fillRect(xCenter - boxWidth / 2, chartArea.top, boxWidth, chartArea.bottom - chartArea.top);
                    ctx.strokeRect(xCenter - boxWidth / 2, chartArea.top, boxWidth, chartArea.bottom - chartArea.top);
                    ctx.restore();
                },
                afterDatasetsDraw: function (chart) {
                    var ctx = chart.ctx;
                    chart.data.datasets.forEach(function (dataset, datasetIndex) {
                        var meta = chart.getDatasetMeta(datasetIndex);
                        if (meta.hidden) return;

                        meta.data.forEach(function (element, index) {
                            var value = dataset.data[index];
                            if (value === null || value === undefined) return;

                            if (dataset.type === 'line') {
                                // Show cumulative total label above each point (skip 0 if bar is right underneath)
                                ctx.save();
                                ctx.font = '700 11px "Plus Jakarta Sans", sans-serif';
                                ctx.fillStyle = '#0f172a';
                                ctx.textAlign = 'center';
                                ctx.textBaseline = 'bottom';
                                ctx.fillText(String(value), element.x, element.y - 8);
                                ctx.restore();
                            } else if (value > 0) {
                                ctx.save();
                                ctx.font = '700 10px "Plus Jakarta Sans", sans-serif';
                                ctx.fillStyle = dataset._labelColor || '#334155';
                                ctx.textAlign = 'center';
                                ctx.textBaseline = 'bottom';
                                ctx.fillText(String(value), element.x, element.y - 4);
                                ctx.restore();
                            }
                        });
                    });
                }
            };

            var datasets = [
                {
                    type: 'bar',
                    label: 'Lv.4 (Aktual)',
                    data: journey.lv4.slice(),
                    yAxisID: 'y',
                    backgroundColor: 'rgba(29, 99, 237, 0.85)',
                    borderColor: '#1d4ed8',
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 26,
                    order: 2,
                    _labelColor: '#1d4ed8'
                },
                {
                    type: 'bar',
                    label: 'Target Naik KP 4',
                    data: journey.planned.slice(),
                    yAxisID: 'y',
                    backgroundColor: 'rgba(147, 197, 253, 0.35)',
                    borderColor: '#1d63ed',
                    borderWidth: 1.5,
                    borderDash: [4, 3],
                    borderRadius: 4,
                    maxBarThickness: 26,
                    order: 2,
                    _labelColor: '#1d63ed'
                },
                {
                    type: 'bar',
                    label: 'Pensiun',
                    data: journey.pensiun.slice(),
                    yAxisID: 'y',
                    backgroundColor: 'rgba(251, 191, 36, 0.35)',
                    borderColor: '#d97706',
                    borderWidth: 1.2,
                    borderRadius: 4,
                    maxBarThickness: 22,
                    order: 2,
                    _labelColor: '#b45309'
                },
                {
                    type: 'line',
                    label: 'Total Kumulatif',
                    data: journey.total.slice(),
                    yAxisID: 'yTotal',
                    borderColor: '#0f172a',
                    backgroundColor: '#0f172a',
                    borderWidth: 2.5,
                    tension: 0,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#0f172a',
                    pointBorderWidth: 2,
                    order: 1
                }
            ];

            var journeyChart = new Chart(canvas, {
                data: {
                    labels: journey.years,
                    datasets: datasets
                },
                plugins: [journeyOverlayPlugin],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    layout: {
                        padding: { top: 22, right: 8, left: 4, bottom: 0 }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { color: '#cbd5e1' },
                            ticks: {
                                color: function (ctx) {
                                    return ctx.index === currentYearIndex ? '#1d63ed' : '#475569';
                                },
                                font: function (ctx) {
                                    return {
                                        size: 11,
                                        weight: ctx.index === currentYearIndex ? '800' : '600'
                                    };
                                }
                            }
                        },
                        y: {
                            type: 'linear',
                            position: 'left',
                            min: 0,
                            max: leftMax,
                            ticks: {
                                stepSize: Math.max(2, Math.round(leftMax / 10)),
                                color: '#64748b',
                                font: { size: 10, weight: '600' }
                            },
                            grid: { color: '#f1f5f9' },
                            border: { display: false }
                        },
                        yTotal: {
                            type: 'linear',
                            position: 'right',
                            min: 0,
                            max: rightMax,
                            ticks: {
                                stepSize: Math.max(10, Math.round(rightMax / 6)),
                                color: '#475569',
                                font: { size: 10, weight: '700' }
                            },
                            grid: { drawOnChartArea: false },
                            border: { display: false }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: function (items) {
                                    var yr = items[0]?.label || '';
                                    return 'Tahun ' + yr + (String(yr) === String(journey.current_year) ? ' (Tahun Berjalan)' : '');
                                },
                                label: function (ctx) {
                                    return ' ' + ctx.dataset.label + ': ' + ctx.parsed.y + ' personel';
                                }
                            }
                        }
                    }
                }
            });

            // Live-update dashed target bars & cumulative Total line as user edits target inputs
            var targetInputs = document.querySelectorAll('[data-kp4-target-year]');
            var projectedTotalEl = document.getElementById('kp4-projected-total');
            if (targetInputs.length > 0) {
                var recalculateTargets = function () {
                    var planned = journey.planned.slice();
                    targetInputs.forEach(function (input) {
                        var yr = parseInt(input.getAttribute('data-kp4-target-year'), 10);
                        var idx = journey.years.indexOf(yr);
                        if (idx >= 0) {
                            var val = parseInt(input.value, 10);
                            planned[idx] = (!isNaN(val) && val > 0) ? Math.min(500, val) : 0;
                        }
                    });

                    var running = Number(journey.baseline_total || 0);
                    var totals = journey.years.map(function (_, i) {
                        running = Math.max(0, running + (journey.lv4[i] || 0) + (planned[i] || 0) - (journey.pensiun[i] || 0));
                        return running;
                    });

                    var newMaxBar = Math.max(10, ...journey.lv4, ...planned, ...journey.pensiun);
                    var newLeftMax = Math.max(20, Math.ceil((newMaxBar * 1.25) / 2) * 2);
                    var newMaxTotal = Math.max(10, ...totals);
                    var newRightMax = Math.max(60, Math.ceil((newMaxTotal * 1.15) / 10) * 10);

                    journeyChart.data.datasets[1].data = planned;
                    journeyChart.data.datasets[3].data = totals;
                    journeyChart.options.scales.y.max = newLeftMax;
                    journeyChart.options.scales.y.ticks.stepSize = Math.max(2, Math.round(newLeftMax / 10));
                    journeyChart.options.scales.yTotal.max = newRightMax;
                    journeyChart.options.scales.yTotal.ticks.stepSize = Math.max(10, Math.round(newRightMax / 6));
                    journeyChart.update('none');

                    if (projectedTotalEl && totals.length > 0) {
                        projectedTotalEl.textContent = String(totals[totals.length - 1]);
                    }
                };

                targetInputs.forEach(function (input) {
                    input.addEventListener('input', recalculateTargets);
                });
            }
        })();
    </script>

</body>
</html>

