<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics &amp; Kaizen Intelligence — TPS Portal</title>
    @include('partials.theme')
</head>
<body class="h-full overflow-hidden bg-[#f4f7fc] text-slate-800 antialiased selection:bg-blue-600 selection:text-white">

    @php
        $totalDivisor = max($totalEmployees, 1);
        $kp4Pct = round(($totalKp4 / $totalDivisor) * 100, 1);
        $kp3Pct = round(($totalKp3 / $totalDivisor) * 100, 1);
        $advPct = round(($totalAdvance / $totalDivisor) * 100, 1);
        $maxPlantTotal = max(1, (int) ($plants->max('total') ?? 1));
        $maxDeptSaving = max(1, (int) ($departments->max('verified_saving') ?? 1));
        $achievementBarPct = min(100, max(0, (float) ($savingOverview['achievement_pct'] ?? 0)));
        $canAccessActivity = auth()->user()?->canAccessActivity() ?? false;
        $isAdmin = auth()->user()?->isAdmin() ?? false;
    @endphp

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

                <!-- 1. Page Header -->
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div class="space-y-1.5">
                        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                            <a href="{{ route('dashboard') }}" class="text-slate-500 hover:text-blue-600 transition">Home</a>
                            <span class="text-slate-300" aria-hidden="true">/</span>
                            <span class="text-slate-900 font-semibold">Analytics &amp; Intelligence</span>
                        </nav>
                        <h1 class="text-2xl md:text-[28px] font-extrabold text-slate-900 tracking-[-0.02em] leading-tight">
                            TPS Intelligence &amp; Cadence Analytics
                        </h1>
                        <p class="text-xs md:text-sm text-slate-500 max-w-2xl leading-relaxed">
                            Ringkasan persebaran Key Person lintas pabrik, dinamika kenaikan level TPS, progres Kaizen &amp; workshop OMDD, serta realisasi Verified Kaizen Saving.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 tabular-nums">
                            <svg class="w-3.5 h-3.5 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                            Periode {{ $currentYear }}
                        </span>
                        <a href="{{ route('tps-mapping.index') }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#d9480f] hover:bg-[#b83b0a] text-white text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 focus-visible:ring-offset-2">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>
                            </svg>
                            Mapping TPS (.pptx)
                        </a>
                        @if ($isAdmin)
                            <a href="{{ route('reports.activity') }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                                </svg>
                                Laporan Activity
                            </a>
                        @endif
                    </div>
                </div>

                <!-- 2. Executive KPI Strip (4 Balanced Cards) -->
                <section aria-label="Ringkasan KPI Utama" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

                    <!-- KPI 1: Total Key Persons -->
                    <a href="{{ route('employees.index') }}"
                       class="group bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-3 transition hover:border-blue-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-500">Total Key Persons</span>
                            <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 group-hover:bg-blue-50 group-hover:text-blue-600 flex items-center justify-center transition">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </span>
                        </div>
                        <div>
                            <p class="text-3xl font-extrabold text-slate-900 tracking-[-0.02em] tabular-nums">{{ $totalEmployees }}</p>
                            <p class="text-[11px] text-slate-500 mt-1.5 tabular-nums">
                                {{ $plants->count() }} pabrik &bull; {{ $totalAdvance }} Advance
                            </p>
                        </div>
                    </a>

                    <!-- KPI 2: KP 4 Master -->
                    <a href="{{ route('tps.kp4') }}"
                       class="group bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-3 transition hover:border-blue-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-500">KP 4 Master</span>
                            <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                                </svg>
                            </span>
                        </div>
                        <div>
                            <div class="flex items-baseline gap-2">
                                <p class="text-3xl font-extrabold text-blue-600 tracking-[-0.02em] tabular-nums">{{ $totalKp4 }}</p>
                                <span class="text-xs font-semibold text-slate-400 tabular-nums">{{ $kp4Pct }}%</span>
                            </div>
                            @if ($kp4Growth['promoted_in'] > 0)
                                <p class="text-[11px] text-emerald-600 font-semibold mt-1.5 tabular-nums">
                                    +{{ $kp4Growth['promoted_in'] }} naik ke KP 4 (+{{ $kp4Growth['pct'] }}% di {{ $currentYear }})
                                </p>
                            @else
                                <p class="text-[11px] text-slate-500 mt-1.5 tabular-nums">
                                    Master tier &bull; belum ada kenaikan di {{ $currentYear }}
                                </p>
                            @endif
                        </div>
                    </a>

                    <!-- KPI 3: KP 3 Implementer -->
                    <a href="{{ route('tps.kp3') }}"
                       class="group bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-3 transition hover:border-indigo-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-500">KP 3 Implementer</span>
                            <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>
                                </svg>
                            </span>
                        </div>
                        <div>
                            <div class="flex items-baseline gap-2">
                                <p class="text-3xl font-extrabold text-indigo-600 tracking-[-0.02em] tabular-nums">{{ $totalKp3 }}</p>
                                <span class="text-xs font-semibold text-slate-400 tabular-nums">{{ $kp3Pct }}%</span>
                            </div>
                            @if ($kp3Growth['net'] > 0)
                                <p class="text-[11px] text-emerald-600 font-semibold mt-1.5 tabular-nums">
                                    +{{ $kp3Growth['net'] }} net (+{{ $kp3Growth['pct'] }}% di {{ $currentYear }})
                                    @if ($kp3Growth['promoted_out'] > 0)
                                        &bull; {{ $kp3Growth['promoted_out'] }} naik KP4
                                    @endif
                                </p>
                            @elseif ($kp3Growth['net'] < 0)
                                <p class="text-[11px] text-blue-600 font-semibold mt-1.5 tabular-nums">
                                    {{ $kp3Growth['net'] }} net ({{ $kp3Growth['promoted_out'] }} naik ke KP 4 di {{ $currentYear }})
                                </p>
                            @elseif ($kp3Growth['promoted_in'] > 0)
                                <p class="text-[11px] text-blue-600 font-semibold mt-1.5 tabular-nums">
                                    +{{ $kp3Growth['promoted_in'] }} masuk &bull; {{ $kp3Growth['promoted_out'] }} naik KP 4
                                </p>
                            @else
                                <p class="text-[11px] text-slate-500 mt-1.5 tabular-nums">
                                    Standard tier &bull; belum ada mutasi di {{ $currentYear }}
                                </p>
                            @endif
                        </div>
                    </a>

                    <!-- KPI 4: Verified Kaizen Saving -->
                    @if ($canAccessActivity)
                        <a href="{{ route('activity') }}"
                           class="group bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-3 transition hover:border-emerald-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                    @else
                        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-3">
                    @endif
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-500">Verified Saving / Thn</span>
                            <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                                </svg>
                            </span>
                        </div>
                        <div>
                            <p class="text-2xl sm:text-[26px] font-extrabold text-emerald-600 tracking-[-0.02em] tabular-nums truncate"
                               title="{{ \App\Models\KaizenSaving::formatRupiah($savingOverview['verified_total']) }}">
                                {{ \App\Models\KaizenSaving::formatRupiah($savingOverview['verified_total'], true) }}
                            </p>
                            <p class="text-[11px] text-slate-500 mt-1.5 tabular-nums">
                                {{ $savingOverview['verified_count'] }} proyek ACC
                                @if ($savingOverview['pending_count'] > 0)
                                    &bull; <span class="text-amber-600 font-semibold">{{ $savingOverview['pending_count'] }} menunggu ACC</span>
                                @endif
                            </p>
                        </div>
                    @if ($canAccessActivity)
                        </a>
                    @else
                        </div>
                    @endif
                </section>

                <!-- 2b. Level 3 & Level 4 Utilization 3-Pie Funnel -->
                @include('analytics.partials.utilization-funnel')

                <!-- 3. Primary Analytical Grid: Cross-Plant Deployment (8) + Program Health (4) -->
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

                    <!-- 3A. Cross-Plant Level Distribution -->
                    <section class="xl:col-span-8 bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div class="space-y-0.5">
                                <h2 class="text-base font-bold text-slate-900 tracking-[-0.01em]">
                                    Persebaran Level TPS Antar Pabrik
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Klik nama pabrik atau segmen batang untuk melihat daftar Key Person di lokasi tersebut.
                                </p>
                            </div>

                            <!-- Interactive Tier Focus & Sort Controls -->
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 text-[11px] font-semibold" role="group" aria-label="Fokus level TPS">
                                    <button type="button" data-tier-filter="all"
                                            class="px-2.5 py-1 rounded-lg bg-white text-slate-900 shadow-sm transition">
                                        Semua
                                    </button>
                                    <button type="button" data-tier-filter="kp4"
                                            class="px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition">
                                        KP 4
                                    </button>
                                    <button type="button" data-tier-filter="kp3"
                                            class="px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition">
                                        KP 3
                                    </button>
                                    <button type="button" data-tier-filter="advance"
                                            class="px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition">
                                        Advance
                                    </button>
                                </div>

                                <button type="button" id="plant-sort-toggle" data-sort="total"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                                        title="Ubah urutan pabrik">
                                    <svg class="w-3.5 h-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m3 16 4 4 4-4"/><path d="M7 20V4"/><path d="m21 8-4-4-4 4"/><path d="M17 4v16"/>
                                    </svg>
                                    <span id="plant-sort-label">Urut: Terbanyak</span>
                                </button>
                            </div>
                        </div>

                        <!-- Legend -->
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="flex flex-wrap items-center gap-4 font-semibold text-slate-600">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> KP 4 Master
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span> KP 3 Implementer
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Advance / KP 1
                                </span>
                            </div>
                            <span class="text-[11px] text-slate-400">
                                Panjang batang proporsional terhadap jumlah personel
                            </span>
                        </div>

                        <!-- Plant Distribution Rows -->
                        <div id="plant-list" class="divide-y divide-slate-100">
                            @forelse($plants->sortByDesc('total')->values() as $p)
                                @php
                                    $plantTotal = (int) $p['total'];
                                    $t = max($plantTotal, 1);
                                    $w4 = round(($p['kp4'] / $t) * 100, 2);
                                    $w3 = round(($p['kp3'] / $t) * 100, 2);
                                    $wa = round(($p['advance'] / $t) * 100, 2);
                                    $barScale = $plantTotal > 0 ? max(8, round(($plantTotal / $maxPlantTotal) * 100, 1)) : 0;
                                @endphp
                                <div class="plant-row py-3.5 first:pt-1 last:pb-1 space-y-2"
                                     data-plant-name="{{ strtolower($p['name']) }}"
                                     data-total="{{ $plantTotal }}"
                                     data-kp4="{{ $p['kp4'] }}"
                                     data-kp3="{{ $p['kp3'] }}"
                                     data-advance="{{ $p['advance'] }}">
                                    <div class="flex items-center justify-between gap-3">
                                        <button type="button"
                                                class="group inline-flex items-center gap-1.5 text-left text-sm font-bold text-slate-800 hover:text-blue-600 transition rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                                                title="Lihat seluruh Key Person di {{ $p['name'] }}"
                                                data-tps-open
                                                data-plant-id="{{ $p['id'] }}"
                                                data-plant-name="{{ $p['name'] }}"
                                                data-tier="all"
                                                data-tier-label="Semua Level TPS">
                                            <span>{{ $p['name'] }}</span>
                                            <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-blue-600 group-hover:translate-x-0.5 transition" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <polyline points="9 18 15 12 9 6"/>
                                            </svg>
                                        </button>
                                        <span class="plant-row-count text-xs font-bold text-slate-700 tabular-nums">
                                            {{ $plantTotal }} <span class="font-medium text-slate-400">personel</span>
                                        </span>
                                    </div>

                                    <!-- Relative Stacked Bar -->
                                    <div class="w-full bg-slate-100 h-6 rounded-lg overflow-hidden p-0.5">
                                        @if ($plantTotal > 0)
                                            <div class="plant-bar-track h-full rounded-md overflow-hidden flex gap-0.5 transition-all duration-200"
                                                 style="width: {{ $barScale }}%;"
                                                 data-base-width="{{ $barScale }}">
                                                @if ($p['kp4'] > 0)
                                                    <button type="button"
                                                            class="tier-seg bg-blue-600 hover:bg-blue-700 h-full flex items-center justify-center text-[10px] font-bold text-white tabular-nums transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white"
                                                            style="width: {{ $w4 }}%;"
                                                            data-seg-tier="kp4"
                                                            data-seg-base="{{ $w4 }}"
                                                            title="KP 4: {{ $p['kp4'] }} personel — klik untuk melihat daftar"
                                                            data-tps-open
                                                            data-plant-id="{{ $p['id'] }}"
                                                            data-plant-name="{{ $p['name'] }}"
                                                            data-tier="kp4"
                                                            data-tier-label="KP 4">
                                                        @if ($w4 >= 16)<span>{{ $p['kp4'] }}</span>@endif
                                                    </button>
                                                @endif
                                                @if ($p['kp3'] > 0)
                                                    <button type="button"
                                                            class="tier-seg bg-indigo-500 hover:bg-indigo-600 h-full flex items-center justify-center text-[10px] font-bold text-white tabular-nums transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white"
                                                            style="width: {{ $w3 }}%;"
                                                            data-seg-tier="kp3"
                                                            data-seg-base="{{ $w3 }}"
                                                            title="KP 3: {{ $p['kp3'] }} personel — klik untuk melihat daftar"
                                                            data-tps-open
                                                            data-plant-id="{{ $p['id'] }}"
                                                            data-plant-name="{{ $p['name'] }}"
                                                            data-tier="kp3"
                                                            data-tier-label="KP 3">
                                                        @if ($w3 >= 16)<span>{{ $p['kp3'] }}</span>@endif
                                                    </button>
                                                @endif
                                                @if ($p['advance'] > 0)
                                                    <button type="button"
                                                            class="tier-seg bg-amber-500 hover:bg-amber-600 h-full flex items-center justify-center text-[10px] font-bold text-white tabular-nums transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white"
                                                            style="width: {{ $wa }}%;"
                                                            data-seg-tier="advance"
                                                            data-seg-base="{{ $wa }}"
                                                            title="Advance: {{ $p['advance'] }} personel — klik untuk melihat daftar"
                                                            data-tps-open
                                                            data-plant-id="{{ $p['id'] }}"
                                                            data-plant-name="{{ $p['name'] }}"
                                                            data-tier="advance"
                                                            data-tier-label="Advance">
                                                        @if ($wa >= 16)<span>{{ $p['advance'] }}</span>@endif
                                                    </button>
                                                @endif
                                            </div>
                                        @else
                                            <div class="h-full flex items-center px-2 text-[11px] text-slate-400">
                                                Belum ada personel terdaftar
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Clickable Tier Pills -->
                                    <div class="flex flex-wrap items-center justify-end gap-3 text-[11px] font-semibold tabular-nums">
                                        <button type="button"
                                                class="inline-flex items-center gap-1 text-slate-600 hover:text-blue-600 transition rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                                                data-tps-open data-plant-id="{{ $p['id'] }}" data-plant-name="{{ $p['name'] }}"
                                                data-tier="kp4" data-tier-label="KP 4">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                                            KP4: <span class="text-slate-900">{{ $p['kp4'] }}</span>
                                        </button>
                                        <button type="button"
                                                class="inline-flex items-center gap-1 text-slate-600 hover:text-indigo-600 transition rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                                data-tps-open data-plant-id="{{ $p['id'] }}" data-plant-name="{{ $p['name'] }}"
                                                data-tier="kp3" data-tier-label="KP 3">
                                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                            KP3: <span class="text-slate-900">{{ $p['kp3'] }}</span>
                                        </button>
                                        <button type="button"
                                                class="inline-flex items-center gap-1 text-slate-600 hover:text-amber-600 transition rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"
                                                data-tps-open data-plant-id="{{ $p['id'] }}" data-plant-name="{{ $p['name'] }}"
                                                data-tier="advance" data-tier-label="Advance">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Advance: <span class="text-slate-900">{{ $p['advance'] }}</span>
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="py-10 text-center space-y-1">
                                    <p class="text-sm font-bold text-slate-700">Belum ada data pabrik</p>
                                    <p class="text-xs text-slate-500">Tambahkan data pabrik dan karyawan untuk melihat distribusi Key Person.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>

                    <!-- 3B. Program Health & Tier Composition -->
                    <aside class="xl:col-span-4 bg-white rounded-2xl border border-slate-200 p-6 divide-y divide-slate-100">

                        <!-- Block 1: Tier Composition -->
                        <div class="pb-5 space-y-3.5">
                            <div>
                                <h2 class="text-base font-bold text-slate-900 tracking-[-0.01em]">Komposisi Level TPS</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Proporsi seluruh Key Person aktif &amp; terdaftar</p>
                            </div>

                            <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden flex gap-0.5" aria-hidden="true">
                                <div class="bg-blue-600 h-full" style="width: {{ $kp4Pct }}%"></div>
                                <div class="bg-indigo-500 h-full" style="width: {{ $kp3Pct }}%"></div>
                                <div class="bg-amber-500 h-full" style="width: {{ $advPct }}%"></div>
                            </div>

                            <div class="space-y-2 text-xs">
                                <a href="{{ route('tps.kp4') }}"
                                   class="flex items-center justify-between py-1.5 px-2 -mx-2 rounded-lg hover:bg-slate-50 transition">
                                    <span class="inline-flex items-center gap-2 font-semibold text-slate-700">
                                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                                        KP 4 Master
                                    </span>
                                    <span class="font-bold text-slate-900 tabular-nums">
                                        {{ $totalKp4 }} <span class="text-slate-400 font-medium">({{ $kp4Pct }}%)</span>
                                    </span>
                                </a>
                                <a href="{{ route('tps.kp3') }}"
                                   class="flex items-center justify-between py-1.5 px-2 -mx-2 rounded-lg hover:bg-slate-50 transition">
                                    <span class="inline-flex items-center gap-2 font-semibold text-slate-700">
                                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                                        KP 3 Implementer
                                    </span>
                                    <span class="font-bold text-slate-900 tabular-nums">
                                        {{ $totalKp3 }} <span class="text-slate-400 font-medium">({{ $kp3Pct }}%)</span>
                                    </span>
                                </a>
                                <a href="{{ route('tps.advance') }}"
                                   class="flex items-center justify-between py-1.5 px-2 -mx-2 rounded-lg hover:bg-slate-50 transition">
                                    <span class="inline-flex items-center gap-2 font-semibold text-slate-700">
                                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                        Advance / KP 1
                                    </span>
                                    <span class="font-bold text-slate-900 tabular-nums">
                                        {{ $totalAdvance }} <span class="text-slate-400 font-medium">({{ $advPct }}%)</span>
                                    </span>
                                </a>
                            </div>
                        </div>

                        <!-- Block 2: Kaizen Activity Completion -->
                        <div class="py-5 space-y-2.5">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800">Penyelesaian Proyek Kaizen</span>
                                <span class="text-lg font-extrabold text-slate-900 tabular-nums">{{ $completionRate }}%</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-blue-600 transition-all duration-300"
                                     style="width: {{ min(100, max(0, $completionRate)) }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-slate-500 tabular-nums">
                                <span>{{ $completedKaizen }} dari {{ $totalKaizen }} proyek selesai</span>
                                @if ($canAccessActivity)
                                    <a href="{{ route('activity') }}" class="font-semibold text-blue-600 hover:underline">Lihat &rarr;</a>
                                @endif
                            </div>
                        </div>

                        <!-- Block 3: Workshop OMDD Pass Rate -->
                        <div class="pt-5 space-y-2.5">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800">Kelulusan Workshop OMDD</span>
                                <span class="text-lg font-extrabold text-emerald-600 tabular-nums">{{ $passRate }}%</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                                     style="width: {{ min(100, max(0, $passRate)) }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-slate-500 tabular-nums">
                                <span>{{ $passedCount }} dari {{ $totalEvaluations }} evaluasi lulus</span>
                                <a href="{{ route('evaluations.index') }}" class="font-semibold text-blue-600 hover:underline">Evaluasi &rarr;</a>
                            </div>
                        </div>

                    </aside>
                </div>

                <!-- 4. Verified Kaizen Saving per Departemen -->
                <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div class="space-y-0.5">
                            <h2 class="text-base font-bold text-slate-900 tracking-[-0.01em]">
                                Verified Kaizen Saving per Departemen
                            </h2>
                            <p class="text-xs text-slate-500">
                                Akumulasi penghematan tahunan terverifikasi (ACC Admin) berdasarkan proyek Kaizen tiap departemen.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold tabular-nums">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                {{ $savingOverview['verified_count'] }} ACC
                            </span>
                            @if ($savingOverview['pending_count'] > 0)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-xs font-bold tabular-nums">
                                    {{ $savingOverview['pending_count'] }} Pending
                                </span>
                            @endif
                            @if ($canAccessActivity)
                                <a href="{{ route('activity') }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
                                    Kelola Activity
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- 3-Column Financial Summary -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4">
                            <p class="text-[11px] font-semibold text-emerald-800">Verified Annualized Saving</p>
                            <p class="text-2xl font-extrabold text-emerald-700 mt-1 tabular-nums">
                                {{ \App\Models\KaizenSaving::formatRupiah($savingOverview['verified_total'], true) }}
                            </p>
                            <p class="text-[11px] text-emerald-700 mt-1 tabular-nums">
                                {{ \App\Models\KaizenSaving::formatRupiah($savingOverview['verified_total']) }} / tahun
                            </p>
                        </div>

                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
                            <p class="text-[11px] font-semibold text-slate-600">Net Saving (Setelah Biaya)</p>
                            <p class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums">
                                {{ \App\Models\KaizenSaving::formatRupiah($savingOverview['net_total'], true) }}
                            </p>
                            <p class="text-[11px] text-slate-500 mt-1 tabular-nums">
                                {{ \App\Models\KaizenSaving::formatRupiah($savingOverview['net_total']) }} bersih
                            </p>
                        </div>

                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 flex flex-col justify-between gap-2">
                            <div class="flex items-baseline justify-between gap-2">
                                <p class="text-[11px] font-semibold text-slate-600">Target vs Realisasi</p>
                                <span class="text-xs font-extrabold text-emerald-600 tabular-nums">
                                    {{ $savingOverview['target_total'] > 0 ? $savingOverview['achievement_pct'].'%' : '—' }}
                                </span>
                            </div>
                            <p class="text-2xl font-extrabold text-slate-900 tabular-nums">
                                {{ \App\Models\KaizenSaving::formatRupiah($savingOverview['target_total'], true) }}
                            </p>
                            <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                <div class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                                     style="width: {{ $achievementBarPct }}%"></div>
                            </div>
                        </div>
                    </div>

                    @if ($savingOverview['verified_total'] === 0 && $savingOverview['pending_count'] === 0)
                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-0.5">
                                <p class="text-xs font-bold text-slate-800">Belum ada klaim Kaizen Saving yang diverifikasi</p>
                                <p class="text-xs text-slate-500">
                                    Karyawan dapat mengisi realisasi Before/After pada halaman Detail Activity, lalu Admin melakukan verifikasi ACC agar angka tampil otomatis di sini.
                                </p>
                            </div>
                            @if ($canAccessActivity)
                                <a href="{{ route('activity') }}"
                                   class="shrink-0 inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold transition">
                                    Buka Daftar Activity
                                </a>
                            @endif
                        </div>
                    @endif

                    <!-- Department Leaderboard -->
                    <div class="overflow-x-auto -mx-6 px-6">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    <th class="py-2.5 pr-4">Departemen</th>
                                    <th class="py-2.5 px-3 text-right">Key Persons</th>
                                    <th class="py-2.5 px-3 text-right">Proyek ACC</th>
                                    <th class="py-2.5 px-4 hidden md:table-cell w-48">Kontribusi</th>
                                    <th class="py-2.5 pl-4 text-right">Verified / Tahun</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                @forelse($departments as $dept)
                                    @php
                                        $deptShare = $savingOverview['verified_total'] > 0
                                            ? round(($dept->verified_saving / $maxDeptSaving) * 100, 1)
                                            : 0;
                                    @endphp
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="py-3.5 pr-4 font-bold text-slate-900">
                                            {{ $dept->name }}
                                        </td>
                                        <td class="py-3.5 px-3 text-right text-slate-600 tabular-nums">
                                            {{ $dept->employees_count }}
                                        </td>
                                        <td class="py-3.5 px-3 text-right tabular-nums">
                                            @if ($dept->verified_projects > 0)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[11px]">
                                                    {{ $dept->verified_projects }} proyek
                                                </span>
                                            @else
                                                <span class="text-slate-400">0</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 hidden md:table-cell">
                                            <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $deptShare }}%"></div>
                                            </div>
                                        </td>
                                        <td class="py-3.5 pl-4 text-right font-extrabold tabular-nums {{ $dept->verified_saving > 0 ? 'text-emerald-600' : 'text-slate-400' }}"
                                            title="{{ \App\Models\KaizenSaving::formatRupiah($dept->verified_saving) }}">
                                            {{ \App\Models\KaizenSaving::formatRupiah($dept->verified_saving, true) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-8 text-center text-slate-500">
                                            Belum ada data departemen.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

            </main>

            <!-- Footer Component -->
            @include('partials.footer')

        </div>

    </div>

    <!-- TPS Tier Members Modal (with In-Modal Tier Tabs, Search & Skeleton Loader) -->
    <div id="tps-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="tps-modal-title">
        <div id="tps-modal-backdrop" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <div class="relative z-10 flex min-h-full items-center justify-center p-4">
            <div class="w-full max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
                <div class="p-5 border-b border-slate-100 space-y-3 shrink-0">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h3 id="tps-modal-title" class="text-lg font-extrabold text-slate-900 truncate">Daftar Key Person</h3>
                            <p id="tps-modal-count" class="text-xs text-slate-500 mt-0.5 tabular-nums"></p>
                        </div>
                        <button type="button" id="tps-modal-close"
                                class="shrink-0 w-9 h-9 inline-flex items-center justify-center rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-100 hover:text-slate-900 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                                aria-label="Tutup modal">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </button>
                    </div>

                    <!-- In-modal Tier Switcher & Instant Filter -->
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                        <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 text-[11px] font-semibold shrink-0" role="tablist" aria-label="Filter level TPS">
                            <button type="button" data-modal-tier="all" class="px-2.5 py-1 rounded-lg transition">Semua</button>
                            <button type="button" data-modal-tier="kp4" class="px-2.5 py-1 rounded-lg transition">KP 4</button>
                            <button type="button" data-modal-tier="kp3" class="px-2.5 py-1 rounded-lg transition">KP 3</button>
                            <button type="button" data-modal-tier="advance" class="px-2.5 py-1 rounded-lg transition">Advance</button>
                        </div>
                        <div class="relative flex-1">
                            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                            </svg>
                            <input type="search"
                                   id="tps-modal-search"
                                   placeholder="Filter nama, NIK, atau departemen..."
                                   class="w-full pl-8 pr-3 py-1.5 bg-slate-50 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        </div>
                    </div>
                </div>

                <div id="tps-modal-body" class="overflow-y-auto divide-y divide-slate-100 flex-1"></div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            /* -------------------------------------------------------------
             * 1. Cross-Plant Interactive Tier Focus & Sort
             * ----------------------------------------------------------- */
            var plantList = document.getElementById('plant-list');
            var filterBtns = document.querySelectorAll('[data-tier-filter]');
            var sortBtn = document.getElementById('plant-sort-toggle');
            var sortLabel = document.getElementById('plant-sort-label');
            var activeTierFilter = 'all';
            var activeSort = 'total';

            function applyPlantView() {
                if (!plantList) return;
                var rows = Array.prototype.slice.call(plantList.querySelectorAll('.plant-row'));
                var attrKey = activeTierFilter === 'all' ? 'total' : activeTierFilter;

                // Compute max for current focused tier
                var maxForTier = 1;
                rows.forEach(function (row) {
                    var val = parseInt(row.getAttribute('data-' + attrKey) || '0', 10);
                    if (val > maxForTier) maxForTier = val;
                });

                // Sort rows
                rows.sort(function (a, b) {
                    if (activeSort === 'name') {
                        return (a.getAttribute('data-plant-name') || '').localeCompare(b.getAttribute('data-plant-name') || '');
                    }
                    var va = parseInt(a.getAttribute('data-' + attrKey) || '0', 10);
                    var vb = parseInt(b.getAttribute('data-' + attrKey) || '0', 10);
                    if (vb !== va) return vb - va;
                    return (a.getAttribute('data-plant-name') || '').localeCompare(b.getAttribute('data-plant-name') || '');
                });

                rows.forEach(function (row) {
                    plantList.appendChild(row);
                    var countVal = parseInt(row.getAttribute('data-' + attrKey) || '0', 10);
                    var totalVal = parseInt(row.getAttribute('data-total') || '0', 10);
                    var countEl = row.querySelector('.plant-row-count');
                    if (countEl) {
                        var suffix = activeTierFilter === 'all'
                            ? 'personel'
                            : (activeTierFilter === 'advance' ? 'Advance' : activeTierFilter.toUpperCase());
                        countEl.innerHTML = countVal + ' <span class="font-medium text-slate-400">' + suffix + '</span>';
                    }

                    var track = row.querySelector('.plant-bar-track');
                    if (!track) return;

                    var segs = track.querySelectorAll('.tier-seg');
                    if (activeTierFilter === 'all') {
                        track.style.width = (track.getAttribute('data-base-width') || '0') + '%';
                        segs.forEach(function (seg) {
                            seg.classList.remove('hidden');
                            seg.style.width = (seg.getAttribute('data-seg-base') || '0') + '%';
                        });
                    } else {
                        var scaled = countVal > 0 ? Math.max(8, Math.round((countVal / maxForTier) * 100)) : 0;
                        track.style.width = scaled + '%';
                        segs.forEach(function (seg) {
                            if (seg.getAttribute('data-seg-tier') === activeTierFilter && countVal > 0) {
                                seg.classList.remove('hidden');
                                seg.style.width = '100%';
                            } else {
                                seg.classList.add('hidden');
                            }
                        });
                    }

                    row.classList.toggle('opacity-50', activeTierFilter !== 'all' && countVal === 0 && totalVal > 0);
                });
            }

            filterBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    activeTierFilter = btn.getAttribute('data-tier-filter') || 'all';
                    filterBtns.forEach(function (b) {
                        var isSelected = b === btn;
                        b.classList.toggle('bg-white', isSelected);
                        b.classList.toggle('text-slate-900', isSelected);
                        b.classList.toggle('shadow-sm', isSelected);
                        b.classList.toggle('text-slate-600', !isSelected);
                    });
                    applyPlantView();
                });
            });

            if (sortBtn) {
                sortBtn.addEventListener('click', function () {
                    activeSort = activeSort === 'total' ? 'name' : 'total';
                    sortBtn.setAttribute('data-sort', activeSort);
                    if (sortLabel) {
                        sortLabel.textContent = activeSort === 'total' ? 'Urut: Terbanyak' : 'Urut: Nama A–Z';
                    }
                    applyPlantView();
                });
            }

            /* -------------------------------------------------------------
             * 2. TPS Tier Members Modal
             * ----------------------------------------------------------- */
            var endpoint = @json(route('analytics.members'));
            var modal = document.getElementById('tps-modal');
            var backdrop = document.getElementById('tps-modal-backdrop');
            var closeBtn = document.getElementById('tps-modal-close');
            var title = document.getElementById('tps-modal-title');
            var count = document.getElementById('tps-modal-count');
            var body = document.getElementById('tps-modal-body');
            var searchInput = document.getElementById('tps-modal-search');
            var modalTierBtns = document.querySelectorAll('[data-modal-tier]');

            var lastFocus = null;
            var currentPlantId = null;
            var currentPlantName = '';
            var currentTier = 'all';
            var currentMembers = [];

            var levelClasses = {
                'KP4': 'bg-blue-50 text-blue-700 border-blue-200',
                'KP3': 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'Advance': 'bg-amber-50 text-amber-700 border-amber-200',
                'KP1': 'bg-teal-50 text-teal-700 border-teal-200'
            };

            function escapeHtml(value) {
                return String(value === null || value === undefined ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function initials(name) {
                var parts = String(name || '?').trim().split(/\s+/).slice(0, 2);
                return parts.map(function (p) { return p.charAt(0).toUpperCase(); }).join('') || '?';
            }

            function skeletonHtml() {
                var row = '<div class="flex items-center justify-between gap-3 px-5 py-3.5 animate-pulse">' +
                    '<div class="flex items-center gap-3 flex-1">' +
                        '<div class="w-9 h-9 rounded-xl bg-slate-200 shrink-0"></div>' +
                        '<div class="space-y-1.5 flex-1">' +
                            '<div class="h-3.5 bg-slate-200 rounded w-40"></div>' +
                            '<div class="h-2.5 bg-slate-100 rounded w-56"></div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="h-5 w-14 bg-slate-200 rounded-full"></div>' +
                '</div>';
                return row + row + row + row;
            }

            function syncModalTabs(tier) {
                modalTierBtns.forEach(function (btn) {
                    var active = btn.getAttribute('data-modal-tier') === tier;
                    btn.classList.toggle('bg-white', active);
                    btn.classList.toggle('text-slate-900', active);
                    btn.classList.toggle('shadow-sm', active);
                    btn.classList.toggle('text-slate-600', !active);
                });
            }

            function openModal() {
                if (modal.classList.contains('hidden')) {
                    lastFocus = document.activeElement;
                    modal.classList.remove('hidden');
                    document.body.style.overflow = 'hidden';
                }
            }

            function closeModal() {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
                if (lastFocus && typeof lastFocus.focus === 'function') {
                    lastFocus.focus();
                }
            }

            function rowHtml(member) {
                var badge = levelClasses[member.level] || 'bg-slate-50 text-slate-700 border-slate-200';
                var meta = [member.position, member.department].filter(Boolean).map(escapeHtml).join(' &bull; ');
                return '<a href="' + escapeHtml(member.url) + '" class="group flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-slate-50">' +
                    '<div class="flex items-center gap-3 min-w-0">' +
                        '<span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 text-xs font-extrabold flex items-center justify-center shrink-0">' + escapeHtml(initials(member.name)) + '</span>' +
                        '<div class="min-w-0">' +
                            '<p class="text-sm font-bold text-slate-800 group-hover:text-blue-600 transition truncate">' + escapeHtml(member.name) + '</p>' +
                            '<p class="text-[11px] text-slate-500 truncate">' + (meta || '&mdash;') + '</p>' +
                        '</div>' +
                    '</div>' +
                    '<div class="flex items-center gap-3 shrink-0">' +
                        '<div class="text-right space-y-1">' +
                            '<span class="block text-[11px] font-mono text-slate-400 tabular-nums">' + escapeHtml(member.nik) + '</span>' +
                            '<span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-bold ' + badge + '">' + escapeHtml(member.level) + '</span>' +
                        '</div>' +
                        '<svg class="w-4 h-4 text-slate-300 group-hover:text-blue-600 transition" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>' +
                    '</div>' +
                '</a>';
            }

            function renderFilteredMembers() {
                var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
                var filtered = !q ? currentMembers : currentMembers.filter(function (m) {
                    var hay = [m.name, m.nik, m.department, m.position, m.level].join(' ').toLowerCase();
                    return hay.indexOf(q) !== -1;
                });

                var tierText = currentTier === 'all' ? 'Semua Level' : currentTier.toUpperCase();
                count.textContent = filtered.length + ' Key Person (' + tierText + ')' + (q ? ' cocok dengan "' + q + '"' : '');

                if (filtered.length === 0) {
                    body.innerHTML = '<div class="p-8 text-center space-y-1">' +
                        '<p class="text-sm font-bold text-slate-700">Tidak ada Key Person ditemukan</p>' +
                        '<p class="text-xs text-slate-500">' + (q ? 'Coba ubah kata kunci pencarian atau pilih tab level lain.' : 'Belum ada personel pada level ini di ' + escapeHtml(currentPlantName) + '.') + '</p>' +
                    '</div>';
                    return;
                }

                body.innerHTML = filtered.map(rowHtml).join('');
            }

            function fetchMembers(plantId, plantName, tier) {
                currentPlantId = plantId;
                currentPlantName = plantName;
                currentTier = tier || 'all';
                currentMembers = [];

                title.textContent = plantName;
                count.textContent = 'Memuat daftar Key Person...';
                if (searchInput) searchInput.value = '';
                syncModalTabs(currentTier);
                body.innerHTML = skeletonHtml();
                openModal();

                fetch(endpoint + '?plant_id=' + encodeURIComponent(plantId) + '&tier=' + encodeURIComponent(currentTier), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                    .then(function (response) {
                        if (!response.ok) throw new Error('HTTP ' + response.status);
                        return response.json();
                    })
                    .then(function (data) {
                        currentMembers = data.members || [];
                        renderFilteredMembers();
                    })
                    .catch(function () {
                        count.textContent = 'Gagal memuat data';
                        body.innerHTML = '<div class="p-8 text-center space-y-2">' +
                            '<p class="text-sm font-bold text-rose-600">Gagal memuat daftar Key Person</p>' +
                            '<p class="text-xs text-slate-500">Periksa koneksi lalu coba lagi.</p>' +
                        '</div>';
                    });
            }

            document.querySelectorAll('[data-tps-open]').forEach(function (trigger) {
                trigger.addEventListener('click', function () {
                    fetchMembers(
                        trigger.getAttribute('data-plant-id'),
                        trigger.getAttribute('data-plant-name'),
                        trigger.getAttribute('data-tier')
                    );
                });
            });

            modalTierBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!currentPlantId) return;
                    fetchMembers(currentPlantId, currentPlantName, btn.getAttribute('data-modal-tier'));
                });
            });

            if (searchInput) {
                searchInput.addEventListener('input', renderFilteredMembers);
            }

            closeBtn.addEventListener('click', closeModal);
            backdrop.addEventListener('click', closeModal);
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });
        })();
    </script>

</body>
</html>
