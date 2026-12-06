<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TPS Key Person 3 (KP 3) — TPS Portal</title>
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
                            <span class="text-slate-900 font-semibold">TPS KP 3 Roster</span>
                        </nav>
                        <div class="flex items-center gap-3">
                            <h1 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">
                                TPS Key Person 3 (KP 3)
                            </h1>
                            <span class="px-3 py-1 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs">Standard Tier</span>
                        </div>
                        <p class="text-xs text-slate-500 max-w-2xl">
                            Praktisi Kaizen mandiri, pemimpin A3 Problem Solving lini produksi, dan kader utama promosi ke KP 4.
                        </p>
                    </div>
                </div>

                <!-- 2. KPI Metrics Bar for KP 3 -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Total KP 3 Aktif</p>
                        <p class="text-2xl font-black text-indigo-600 mt-1">{{ $totalKp3 }} <span class="text-xs font-normal text-slate-500">Personel</span></p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Pipeline Naik ke KP 4</p>
                        <p class="text-2xl font-black text-blue-600 mt-1">{{ $pipelineToKp4 }} <span class="text-xs font-normal text-slate-500">Kandidat</span></p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Genba Kaizen Berjalan</p>
                        <p class="text-2xl font-black text-slate-900 mt-1">{{ $activeGenbaKaizen }} <span class="text-xs font-normal text-slate-500">Proyek</span></p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Sertifikasi Lulus</p>
                        <p class="text-2xl font-black text-emerald-600 mt-1">{{ $certificationPassRate }}</p>
                    </div>
                </div>

                <!-- 2b. TPS Key Person Level 3 Journey (4-Bar Combo Chart + Target Form) -->
                <section class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-base font-extrabold text-slate-900 tracking-tight">
                                    TPS Key Person Level 3 Journey
                                </h2>
                                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-200/70 text-indigo-700 text-[10px] font-bold">
                                    {{ $kp3Journey['years'][0] }} – {{ end($kp3Journey['years']) }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Distribusi Peserta, lulusan Lv 3, kenaikan Level up4, pensiun per tahun, serta akumulasi Total personel KP 3.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <div class="px-3 py-1.5 rounded-xl bg-indigo-50/70 border border-indigo-100 flex items-center gap-1.5">
                                <span class="text-slate-500 font-medium">{{ $kp3Journey['current_year'] }}:</span>
                                <span class="font-extrabold text-sky-700">{{ $kp3Journey['summary']['current_year_peserta'] }} Peserta</span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="font-extrabold text-slate-800">Total {{ $kp3Journey['summary']['current_total'] }}</span>
                            </div>
                            <div class="px-3 py-1.5 rounded-xl bg-amber-50/70 border border-amber-200/70 flex items-center gap-1.5">
                                <span class="text-amber-700 font-medium">Pensiun {{ $kp3Journey['current_year'] }}–{{ $kp3Journey['summary']['projected_end_year'] }}:</span>
                                <span class="font-extrabold text-amber-800">{{ $kp3Journey['summary']['upcoming_pensiun'] }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-5 space-y-4">
                        {{-- 4-Bar + Line Legend --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 text-[11px] font-semibold text-slate-600">
                            <div class="flex flex-wrap items-center gap-4">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-3.5 h-2.5 rounded-xs bg-[#0ea5e9] border border-sky-700"></span>
                                    Peserta
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-3.5 h-2.5 rounded-xs bg-[#facc15] border border-amber-600"></span>
                                    Lv 3
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-3.5 h-2.5 rounded-xs bg-white border border-slate-700"></span>
                                    Level up4
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-3.5 h-2.5 rounded-xs bg-slate-300 border border-slate-400"></span>
                                    Pensiun
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="inline-flex items-center">
                                        <span class="w-4 h-0.5 bg-slate-900"></span>
                                        <span class="w-2 h-2 -ml-2.5 rounded-full bg-blue-600 border border-slate-900"></span>
                                    </span>
                                    Total
                                </span>
                            </div>
                            <span class="text-[10px] text-slate-400">
                                Sumbu kiri: Jumlah/tahun &bull; Sumbu kanan: Total akumulasi
                            </span>
                        </div>

                        <div class="relative h-80 w-full">
                            <canvas id="kp3JourneyChart"></canvas>
                        </div>

                        {{-- Inline Target Form for KP 3 (Admin only) --}}
                        @if (auth()->user()?->isAdmin() && ! request()->filled('plant_id') && ! request()->filled('department_id'))
                            <form method="POST" action="{{ route('tps.kp3.targets.save') }}"
                                  class="rounded-xl border border-indigo-200/70 bg-indigo-50/40 p-4 space-y-3">
                                @csrf
                                @foreach (['search', 'plant_id', 'department_id', 'status'] as $keepKey)
                                    @if (request()->filled($keepKey))
                                        <input type="hidden" name="{{ $keepKey }}" value="{{ request($keepKey) }}">
                                    @endif
                                @endforeach

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-extrabold text-slate-900">
                                            Target Peserta / Kenaikan KP 3 (Tahun Berjalan &amp; Berikutnya)
                                        </p>
                                        <p class="text-[11px] text-slate-500">
                                            Atur target jumlah peserta KP 3 tiap tahun — ke-4 bar &amp; garis Total langsung terhitung ulang secara live.
                                        </p>
                                    </div>
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white border border-indigo-200/80 text-[11px] shrink-0">
                                        <span class="text-slate-500">Proyeksi {{ $kp3Journey['summary']['projected_end_year'] }}:</span>
                                        <strong id="kp3-projected-total" class="text-indigo-700 font-black">{{ $kp3Journey['summary']['projected_end_total'] }}</strong>
                                        <span class="text-slate-400">personel</span>
                                    </div>
                                </div>

                                <div class="flex flex-col lg:flex-row lg:items-end gap-3">
                                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 flex-1">
                                        @foreach ($kp3Journey['target_years'] as $targetYear => $targetVal)
                                            <div class="space-y-1">
                                                <label for="kp3-target-{{ $targetYear }}" class="block text-[10px] font-bold uppercase tracking-wider text-slate-600">
                                                    Target {{ $targetYear }}
                                                </label>
                                                <input type="number"
                                                       id="kp3-target-{{ $targetYear }}"
                                                       name="targets[{{ $targetYear }}]"
                                                       data-kp3-target-year="{{ $targetYear }}"
                                                       min="0"
                                                       max="500"
                                                       step="1"
                                                       value="{{ old("targets.{$targetYear}", $targetVal) }}"
                                                       class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-extrabold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400">
                                            </div>
                                        @endforeach
                                    </div>

                                    <button type="submit"
                                            class="inline-flex items-center justify-center gap-1.5 shrink-0 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm shadow-indigo-500/20 transition">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 13l4 4L19 7"/></svg>
                                        Simpan Target
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </section>

                <!-- 3. Search & Filter Bar -->
                <form method="GET" action="{{ route('tps.kp3') }}" class="bg-white p-4 rounded-2xl border border-slate-200/90 shadow-xs space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                        <div class="relative lg:col-span-5">
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari personel KP 3..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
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

                        <select name="department_id" onchange="this.form.submit()" class="lg:col-span-3 px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs cursor-pointer font-medium">
                            <option value="">Semua Dept</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>

                        <button type="submit" class="lg:col-span-1 px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded-xl hover:bg-slate-900 transition">
                            Filter
                        </button>
                    </div>

                    @if (request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] font-semibold text-slate-400 mr-1">Status:</span>
                            <a href="{{ route('tps.kp3', request()->except(['status', 'page'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ !request('status') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200/70' : 'text-slate-500 hover:bg-slate-100' }}">Semua</a>
                            <a href="{{ route('tps.kp3', array_merge(request()->except('page'), ['status' => 'active'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ request('status') === 'active' ? 'bg-emerald-50 text-emerald-700 font-bold border border-emerald-200/70' : 'text-slate-500 hover:bg-slate-100' }}">Aktif</a>
                            <a href="{{ route('tps.kp3', array_merge(request()->except('page'), ['status' => 'akan_retired'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ request('status') === 'akan_retired' ? 'bg-amber-100 text-amber-800 font-bold border border-amber-300' : 'text-slate-500 hover:bg-slate-100' }}">Akan Retired</a>
                            <a href="{{ route('tps.kp3', array_merge(request()->except('page'), ['status' => 'pensiun'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ request('status') === 'pensiun' ? 'bg-rose-50 text-rose-700 font-bold border border-rose-200/80' : 'text-slate-500 hover:bg-slate-100' }}">Pensiun / Nonaktif</a>
                        </div>
                        @if (request()->hasAny(['search', 'plant_id', 'department_id', 'status']))
                            <a href="{{ route('tps.kp3') }}" class="text-[11px] font-bold text-rose-600 hover:underline">Reset Filter</a>
                        @endif
                    </div>
                </form>

                <!-- 4. KP 3 Cards Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                    @forelse($employees as $emp)
                        @php
                            $isAkanRetired = $emp->isRetiredByAge();
                            $isPensiun = $emp->status !== 'active' || ($emp->retirement_year && (int) $emp->retirement_year <= now()->year);
                        @endphp
                        <div class="rounded-2xl border p-5 shadow-xs hover:shadow-md transition space-y-4 flex flex-col justify-between {{ $isAkanRetired ? 'bg-amber-50/30 border-amber-200' : 'bg-white border-slate-200/90' }}">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-1.5 flex-wrap">
                                    <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 text-[10px] font-bold">
                                        TPS KP 3
                                    </span>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        @if ($isPensiun)
                                            <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold">Pensiun / Nonaktif</span>
                                        @else
                                            <span class="text-[10px] text-emerald-600 font-bold flex items-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                            </span>
                                            @if ($isAkanRetired)
                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-800 text-[10px] font-bold">Akan Retired</span>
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
                                        'bgClass' => 'bg-indigo-600',
                                    ])
                                    <div class="truncate">
                                        <h3 class="text-xs font-bold text-slate-900 truncate">{{ $emp->name }}</h3>
                                        <p class="text-[10px] text-slate-400 font-mono">NIK {{ $emp->username }}</p>
                                    </div>
                                </div>

                                <div class="text-[11px] text-slate-500 space-y-1 pt-1 border-t border-slate-100">
                                    <p><strong>Plant:</strong> {{ $emp->plant->name ?? '-' }}</p>
                                    <p><strong>Dept:</strong> {{ $emp->department->name ?? '-' }}</p>
                                    @if (auth()->user()?->canAccessActivity())
                                        <p><strong>Proyek:</strong> {{ $emp->activityPlans->count() }} Aktivitas</p>
                                    @endif
                                </div>
                            </div>

                            <a href="{{ route('employees.show', $emp->id) }}" class="w-full text-center py-2 rounded-xl bg-slate-50 hover:bg-indigo-50 hover:text-indigo-600 text-slate-700 text-xs font-bold transition">
                                Lihat Profil Lengkap
                            </a>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-slate-400 text-xs">
                            Belum ada pegawai dengan level TPS KP 3 pada filter ini.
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
            var journey = @json($kp3Journey);
            var canvas = document.getElementById('kp3JourneyChart');
            if (!canvas || typeof Chart === 'undefined') {
                return;
            }

            var currentYearIndex = journey.years.indexOf(journey.current_year);
            var maxBar = Math.max(
                10,
                ...journey.peserta,
                ...journey.lv3,
                ...journey.level_up4,
                ...journey.pensiun
            );
            var leftMax = Math.max(20, Math.ceil((maxBar * 1.25) / 2) * 2);
            var maxTotal = Math.max(10, ...journey.total);
            var rightMax = Math.max(90, Math.ceil((maxTotal * 1.15) / 10) * 10);

            var kp3OverlayPlugin = {
                id: 'kp3JourneyOverlay',
                beforeDatasetsDraw: function (chart) {
                    if (currentYearIndex < 0) return;
                    var ctx = chart.ctx;
                    var xScale = chart.scales.x;
                    var chartArea = chart.chartArea;
                    var xCenter = xScale.getPixelForValue(currentYearIndex);
                    var step = journey.years.length > 1
                        ? Math.abs(xScale.getPixelForValue(1) - xScale.getPixelForValue(0))
                        : 48;
                    var boxWidth = Math.min(step * 0.88, 60);

                    ctx.save();
                    ctx.fillStyle = 'rgba(239, 68, 68, 0.04)';
                    ctx.strokeStyle = 'rgba(220, 38, 38, 0.7)';
                    ctx.lineWidth = 1.5;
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
                                ctx.save();
                                ctx.font = '700 10.5px "Plus Jakarta Sans", sans-serif';
                                ctx.textAlign = 'center';
                                ctx.textBaseline = 'bottom';
                                ctx.lineWidth = 3;
                                ctx.strokeStyle = 'rgba(255,255,255,0.92)';
                                ctx.strokeText(String(value), element.x, element.y - 6);
                                ctx.fillStyle = '#0f172a';
                                ctx.fillText(String(value), element.x, element.y - 6);
                                ctx.restore();
                            } else if (value > 0) {
                                ctx.save();
                                ctx.font = '700 9.5px "Plus Jakarta Sans", sans-serif';
                                ctx.fillStyle = dataset._labelColor || '#334155';
                                ctx.textAlign = 'center';
                                ctx.textBaseline = 'bottom';
                                ctx.fillText(String(value), element.x, element.y - 3);
                                ctx.restore();
                            }
                        });
                    });
                }
            };

            var kp3Chart = new Chart(canvas, {
                data: {
                    labels: journey.years,
                    datasets: [
                        {
                            type: 'bar',
                            label: 'Peserta',
                            data: journey.peserta.slice(),
                            yAxisID: 'y',
                            backgroundColor: '#0ea5e9',
                            borderColor: '#0369a1',
                            borderWidth: 1,
                            borderRadius: 3,
                            barPercentage: 0.9,
                            categoryPercentage: 0.8,
                            order: 2,
                            _labelColor: '#0369a1'
                        },
                        {
                            type: 'bar',
                            label: 'Lv 3',
                            data: journey.lv3.slice(),
                            yAxisID: 'y',
                            backgroundColor: '#facc15',
                            borderColor: '#a16207',
                            borderWidth: 1,
                            borderRadius: 3,
                            barPercentage: 0.9,
                            categoryPercentage: 0.8,
                            order: 2,
                            _labelColor: '#854d0e'
                        },
                        {
                            type: 'bar',
                            label: 'Level up4',
                            data: journey.level_up4.slice(),
                            yAxisID: 'y',
                            backgroundColor: '#ffffff',
                            borderColor: '#334155',
                            borderWidth: 1.2,
                            borderRadius: 3,
                            barPercentage: 0.9,
                            categoryPercentage: 0.8,
                            order: 2,
                            _labelColor: '#334155'
                        },
                        {
                            type: 'bar',
                            label: 'Pensiun',
                            data: journey.pensiun.slice(),
                            yAxisID: 'y',
                            backgroundColor: '#cbd5e1',
                            borderColor: '#94a3b8',
                            borderWidth: 1,
                            borderRadius: 3,
                            barPercentage: 0.9,
                            categoryPercentage: 0.8,
                            order: 2,
                            _labelColor: '#64748b'
                        },
                        {
                            type: 'line',
                            label: 'Total',
                            data: journey.total.slice(),
                            yAxisID: 'yTotal',
                            borderColor: '#0f172a',
                            backgroundColor: '#2563eb',
                            borderWidth: 2.5,
                            tension: 0,
                            pointRadius: 3.5,
                            pointHoverRadius: 6,
                            pointBackgroundColor: '#2563eb',
                            pointBorderColor: '#0f172a',
                            pointBorderWidth: 1.5,
                            order: 1
                        }
                    ]
                },
                plugins: [kp3OverlayPlugin],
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
                                    return ctx.index === currentYearIndex ? '#dc2626' : '#475569';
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
                                stepSize: Math.max(10, Math.round(rightMax / 9)),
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

            // Live-update all 4 bars & cumulative Total line when user edits KP3 target inputs
            var targetInputs = document.querySelectorAll('[data-kp3-target-year]');
            var projectedTotalEl = document.getElementById('kp3-projected-total');
            if (targetInputs.length > 0) {
                var recalculateKp3 = function () {
                    var peserta = journey.peserta.slice();
                    targetInputs.forEach(function (input) {
                        var yr = parseInt(input.getAttribute('data-kp3-target-year'), 10);
                        var idx = journey.years.indexOf(yr);
                        if (idx >= 0) {
                            var val = parseInt(input.value, 10);
                            var targetVal = (!isNaN(val) && val > 0) ? Math.min(500, val) : 0;
                            if (yr === journey.current_year) {
                                var actual = journey.actual_peserta[idx] || 0;
                                peserta[idx] = targetVal > 0 ? Math.max(actual, targetVal) : actual;
                            } else {
                                peserta[idx] = targetVal;
                            }
                        }
                    });

                    var lv3 = [];
                    var totals = [];
                    var running = Number(journey.baseline_total || 0);
                    journey.years.forEach(function (_, i) {
                        var up4 = journey.level_up4[i] || 0;
                        var pen = journey.pensiun[i] || 0;
                        var netLv3 = Math.max(0, (peserta[i] || 0) - up4 - pen);
                        running = Math.max(0, running + netLv3 - up4 - pen);
                        lv3.push(netLv3);
                        totals.push(running);
                    });

                    var newMaxBar = Math.max(10, ...peserta, ...lv3, ...journey.level_up4, ...journey.pensiun);
                    var newLeftMax = Math.max(20, Math.ceil((newMaxBar * 1.25) / 2) * 2);
                    var newMaxTotal = Math.max(10, ...totals);
                    var newRightMax = Math.max(90, Math.ceil((newMaxTotal * 1.15) / 10) * 10);

                    kp3Chart.data.datasets[0].data = peserta;
                    kp3Chart.data.datasets[1].data = lv3;
                    kp3Chart.data.datasets[4].data = totals;
                    kp3Chart.options.scales.y.max = newLeftMax;
                    kp3Chart.options.scales.y.ticks.stepSize = Math.max(2, Math.round(newLeftMax / 10));
                    kp3Chart.options.scales.yTotal.max = newRightMax;
                    kp3Chart.options.scales.yTotal.ticks.stepSize = Math.max(10, Math.round(newRightMax / 9));
                    kp3Chart.update('none');

                    if (projectedTotalEl && totals.length > 0) {
                        projectedTotalEl.textContent = String(totals[totals.length - 1]);
                    }
                };

                targetInputs.forEach(function (input) {
                    input.addEventListener('input', recalculateKp3);
                });
            }
        })();
    </script>

</body>
</html>

