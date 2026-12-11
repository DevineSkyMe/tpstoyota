@extends('layouts.app')

@section('title', 'Mapping TPS KP Utilization (All Shop) — TPS Portal')

@section('content')
    @php
        $activeQuery = array_filter([
            'division_id' => $filters['division_id'] ?? null,
            'plant_id' => $filters['plant_id'] ?? null,
            'department_id' => $filters['department_id'] ?? null,
            'level' => ($filters['level'] ?? 'all') !== 'all' ? $filters['level'] : null,
            'utilization' => ($filters['utilization'] ?? 'all') !== 'all' ? $filters['utilization'] : null,
            'search' => ($filters['search'] ?? '') !== '' ? $filters['search'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        $hasFilters = $activeQuery !== [];
        $pptxUrl = route('tps-mapping.pptx', $activeQuery);
        $pdfUrl = route('tps-mapping.pdf', $activeQuery);
        $logoUrl = asset('images/toyota-logo.png');
        $overviewChartShops = array_map(
            static fn (array $s): array => [
                'label' => $s['short'],
                'lv3' => $s['lv3'],
                'lv4' => $s['lv4'],
            ],
            array_slice($shops, 0, 20)
        );
    @endphp

    <div class="space-y-6 max-w-7xl mx-auto">

        {{-- 1. Executive Header + 1-Click Export Buttons --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="space-y-1.5">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                    <a href="{{ route('dashboard') }}" class="text-slate-500 hover:text-blue-600 transition">Home</a>
                    <span class="text-slate-300">/</span>
                    @if (auth()->user()?->isAdmin())
                        <a href="{{ route('reports.index') }}" class="text-slate-500 hover:text-blue-600 transition">Laporan</a>
                        <span class="text-slate-300">/</span>
                    @endif
                    <span class="text-slate-900 dark:text-slate-100 font-semibold">Mapping TPS KP Utilization</span>
                </nav>
                <h1 class="text-2xl md:text-[28px] font-extrabold text-slate-900 dark:text-white tracking-[-0.02em] leading-tight">
                    Mapping of TPS Key Person Utilization
                </h1>
                <p class="text-xs md:text-sm text-slate-500 dark:text-slate-400 max-w-3xl leading-relaxed">
                    Pemetaan real-time Key Person per Shop (KP 3, KP 4, &amp; On Going KP3) beserta status utilisasi
                    <strong class="text-slate-700 dark:text-slate-200">Hitozukuri</strong> &amp;
                    <strong class="text-slate-700 dark:text-slate-200">Monozukuri</strong> otomatis dari data Activity.
                    Siap di-export menjadi slide PowerPoint (<code class="font-mono text-[11px]">.pptx</code>) atau PDF 16:9.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ $pptxUrl }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#d9480f] hover:bg-[#b83b0a] text-white text-xs font-bold shadow-md shadow-orange-600/20 transition">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="3" width="20" height="14" rx="2"/>
                        <line x1="8" y1="21" x2="16" y2="21"/>
                        <line x1="12" y1="17" x2="12" y2="21"/>
                        <path d="M9 12V8h2.5a1.5 1.5 0 0 1 0 3H9"/>
                    </svg>
                    <span>Export PowerPoint (.pptx)</span>
                </a>

                <a href="{{ $pdfUrl }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/>
                    </svg>
                    <span>Export PDF (16:9)</span>
                </a>
            </div>
        </div>

        {{-- 2. Executive KPI Strip (4 Cards) --}}
        <section aria-label="Ringkasan Mapping TPS" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-700/70 p-4 shadow-xs space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Certified Key Person</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                        {{ $summary['shops_count'] }} Shop
                    </span>
                </div>
                <p class="text-2xl font-black text-slate-900 dark:text-white tabular-nums">{{ $summary['total_kp'] }}</p>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                    <span class="px-2 py-0.5 rounded-lg bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300">Lv. 3: {{ $summary['lv3'] }}</span>
                    <span class="px-2 py-0.5 rounded-lg bg-orange-50 dark:bg-orange-950/50 text-orange-700 dark:text-orange-300">Lv. 4: {{ $summary['lv4'] }}</span>
                    @if ($summary['ongoing_kp3'] > 0)
                        <span class="px-2 py-0.5 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300">On Going: {{ $summary['ongoing_kp3'] }}</span>
                    @endif
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-700/70 p-4 shadow-xs space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Hitozukuri OK</span>
                    <span class="text-xs font-extrabold text-emerald-600 tabular-nums">{{ $summary['hito_pct'] }}%</span>
                </div>
                <p class="text-2xl font-black text-slate-900 dark:text-white tabular-nums">
                    {{ $summary['hito_ok'] }}
                    <span class="text-sm font-semibold text-slate-400">/ {{ $summary['total_members'] }}</span>
                </p>
                <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $summary['hito_pct']) }}%"></div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-700/70 p-4 shadow-xs space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Monozukuri OK</span>
                    <span class="text-xs font-extrabold text-blue-600 tabular-nums">{{ $summary['mono_pct'] }}%</span>
                </div>
                <p class="text-2xl font-black text-slate-900 dark:text-white tabular-nums">
                    {{ $summary['mono_ok'] }}
                    <span class="text-sm font-semibold text-slate-400">/ {{ $summary['total_members'] }}</span>
                </p>
                <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div class="h-full rounded-full bg-[#1d63ed]" style="width: {{ min(100, $summary['mono_pct']) }}%"></div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-700/70 p-4 shadow-xs space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Overall Utilization</span>
                    <span class="text-xs font-extrabold text-indigo-600 tabular-nums">{{ $summary['utilization_pct'] }}%</span>
                </div>
                <p class="text-2xl font-black text-slate-900 dark:text-white tabular-nums">
                    {{ $summary['utilized_any'] }}
                    <span class="text-sm font-semibold text-slate-400">/ {{ $summary['total_members'] }}</span>
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Personel aktif minimal 1 pilar (Hito / Mono)</p>
            </div>
        </section>

        {{-- 2b. Monozukuri Activity -> Inhouse Jishuken Manufacturing (Level 3 & Level 4 Utilization) --}}
        @include('reports.partials.utilization-funnel')

        {{-- 3. Multi-Criteria Filter Bar --}}
        <form method="GET" action="{{ route('tps-mapping.index') }}"
              class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-700/70 p-4 shadow-xs space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div>
                    <label for="f-division" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Divisi</label>
                    <select id="f-division" name="division_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 text-xs font-semibold text-slate-800 dark:text-slate-100">
                        <option value="">Semua Divisi</option>
                        @foreach ($filterOptions['divisions'] as $div)
                            <option value="{{ $div->id }}" {{ (int) ($filters['division_id'] ?? 0) === (int) $div->id ? 'selected' : '' }}>
                                {{ $div->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="f-plant" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Plant</label>
                    <select id="f-plant" name="plant_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 text-xs font-semibold text-slate-800 dark:text-slate-100">
                        <option value="">Semua Plant</option>
                        @foreach ($filterOptions['plants'] as $plant)
                            <option value="{{ $plant->id }}" {{ (int) ($filters['plant_id'] ?? 0) === (int) $plant->id ? 'selected' : '' }}>
                                {{ $plant->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="f-dept" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Shop / Departemen</label>
                    <select id="f-dept" name="department_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 text-xs font-semibold text-slate-800 dark:text-slate-100">
                        <option value="">Semua Shop</option>
                        @foreach ($filterOptions['departments'] as $dept)
                            <option value="{{ $dept->id }}" {{ (int) ($filters['department_id'] ?? 0) === (int) $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="f-level" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">TPS Level</label>
                    <select id="f-level" name="level" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 text-xs font-semibold text-slate-800 dark:text-slate-100">
                        <option value="all" {{ ($filters['level'] ?? 'all') === 'all' ? 'selected' : '' }}>KP 3 + KP 4 + On Going</option>
                        <option value="KP4" {{ ($filters['level'] ?? '') === 'KP4' ? 'selected' : '' }}>TPS KP 4</option>
                        <option value="KP3" {{ ($filters['level'] ?? '') === 'KP3' ? 'selected' : '' }}>TPS KP 3</option>
                        <option value="ongoing_kp3" {{ ($filters['level'] ?? '') === 'ongoing_kp3' ? 'selected' : '' }}>On Going KP3</option>
                    </select>
                </div>

                <div>
                    <label for="f-util" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Utilization</label>
                    <select id="f-util" name="utilization" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 text-xs font-semibold text-slate-800 dark:text-slate-100">
                        <option value="all" {{ ($filters['utilization'] ?? 'all') === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="ok_both" {{ ($filters['utilization'] ?? '') === 'ok_both' ? 'selected' : '' }}>Hito &amp; Mono OK</option>
                        <option value="ok_any" {{ ($filters['utilization'] ?? '') === 'ok_any' ? 'selected' : '' }}>Minimal 1 OK</option>
                        <option value="hito_only" {{ ($filters['utilization'] ?? '') === 'hito_only' ? 'selected' : '' }}>Hitozukuri Saja</option>
                        <option value="mono_only" {{ ($filters['utilization'] ?? '') === 'mono_only' ? 'selected' : '' }}>Monozukuri Saja</option>
                        <option value="not_yet" {{ ($filters['utilization'] ?? '') === 'not_yet' ? 'selected' : '' }}>Belum Terutilisasi</option>
                    </select>
                </div>

                <div>
                    <label for="f-search" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Nama / NIK</label>
                    <input id="f-search" type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                           placeholder="Nama, NOREG, Shop…"
                           class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 text-xs font-medium text-slate-800 dark:text-slate-100">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Filter yang aktif otomatis ikut diterapkan saat klik <strong>Export PowerPoint (.pptx)</strong> maupun <strong>Export PDF (16:9)</strong>.
                </p>
                <div class="flex items-center gap-2">
                    @if ($hasFilters)
                        <a href="{{ route('tps-mapping.index') }}"
                           class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 transition">
                            Reset Filter
                        </a>
                    @endif
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>

        {{-- 4. Quick Shop Jump Bar --}}
        @if (count($shops) > 1)
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 shrink-0">Lompat ke Shop:</span>
                @foreach ($shops as $s)
                    <a href="#shop-{{ $s['key'] }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-blue-500 hover:text-blue-600 text-xs font-bold text-slate-700 dark:text-slate-200 shrink-0 transition">
                        <span>{{ $s['short'] }}</span>
                        <span class="px-1.5 py-0.2 rounded-full bg-slate-100 dark:bg-slate-800 text-[10px] font-extrabold text-slate-500 tabular-nums">
                            {{ $s['total_with_ongoing'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- 5. All-Shop Executive Stacked Bar Overview --}}
            <section class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-700/70 shadow-sm overflow-hidden">
                <div class="bg-[#8e959d] dark:bg-slate-800 px-5 py-3 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-sm md:text-base font-extrabold tracking-wide text-white uppercase">
                            MAPPING OF TPS KEY PERSON — ALL SHOP OVERVIEW
                        </p>
                        <p class="text-[11px] text-slate-100/90">
                            Perbandingan Certified KP 3 &amp; KP 4 seluruh Shop ({{ $summary['shops_count'] }} Shop)
                        </p>
                    </div>
                    <img src="{{ $logoUrl }}" alt="TOYOTA" class="h-6 md:h-7 w-auto object-contain bg-white/95 px-2.5 py-1 rounded-md shrink-0">
                </div>
                <div class="p-5">
                    <div class="h-64 w-full">
                        <canvas id="allShopOverviewChart"></canvas>
                    </div>
                </div>
            </section>
        @endif

        {{-- 6. Per-Shop Presentation Slide Cards (1:1 Match with Toyota PPTX Layout) --}}
        @forelse ($shops as $shopIdx => $shop)
            @php
                $singleDeptId = $shop['rows'][0]['department_id'] ?? null;
                $shopPptxUrl = $singleDeptId
                    ? route('tps-mapping.pptx', array_merge($activeQuery, ['department_id' => $singleDeptId]))
                    : $pptxUrl;
            @endphp

            <article id="shop-{{ $shop['key'] }}"
                     class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-700/70 shadow-sm overflow-hidden scroll-mt-6">

                {{-- Toyota Top Slide Banner --}}
                <div class="bg-[#8e959d] dark:bg-slate-800 px-5 py-2.5 flex items-center justify-between gap-4">
                    <h2 class="text-sm md:text-lg font-extrabold tracking-wide text-white uppercase">
                        MAPPING OF TPS KEY PERSON
                    </h2>
                    <img src="{{ $logoUrl }}" alt="TOYOTA" class="h-6 md:h-7 w-auto object-contain bg-white/95 px-2.5 py-1 rounded-md shrink-0">
                </div>

                {{-- Shop Sub-header + KPI Pills + Single-Shop Export --}}
                <div class="px-5 pt-4 pb-3 flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h3 class="text-lg md:text-xl font-black text-slate-900 dark:text-white tracking-tight">
                            {{ $shop['title'] }}
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                            {{ $shop['division'] }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300">
                            Lv. 3: {{ $shop['lv3'] }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 dark:bg-orange-950/50 text-orange-700 dark:text-orange-300">
                            Lv. 4: {{ $shop['lv4'] }}
                        </span>
                        @if ($shop['ongoing_kp3'] > 0)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300">
                                On Going KP3: {{ $shop['ongoing_kp3'] }}
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-1 rounded-lg">
                            HITO OK: {{ $shop['hito_ok'] }}/{{ $shop['total_with_ongoing'] }}
                        </span>
                        <span class="text-xs font-bold text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 px-2.5 py-1 rounded-lg">
                            MONO OK: {{ $shop['mono_ok'] }}/{{ $shop['total_with_ongoing'] }}
                        </span>
                        @if ($singleDeptId)
                            <a href="{{ $shopPptxUrl }}"
                               title="Download slide PPTX khusus shop ini"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-orange-200 dark:border-orange-800 bg-orange-50 dark:bg-orange-950/40 hover:bg-orange-600 hover:text-white text-orange-700 dark:text-orange-300 text-xs font-bold transition">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                                Slide .pptx
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Top Native Waterfall Stacked Bar Chart (Total / Lv. 3 / Lv. 4) --}}
                <div class="px-5 pt-4 pb-2">
                    <div class="h-44 w-full">
                        <canvas id="shopChart_{{ $shopIdx }}"
                                data-shop-chart
                                data-lv3="{{ $shop['lv3'] }}"
                                data-lv4="{{ $shop['lv4'] }}"
                                data-total="{{ $shop['total'] }}"></canvas>
                    </div>
                </div>

                {{-- Exact 10-Column Toyota Utilization Table --}}
                <div class="px-5 pb-5 pt-2 overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                                <th rowspan="2" class="border border-slate-300 dark:border-slate-700 px-2 py-2 text-center font-extrabold w-10">NO</th>
                                <th rowspan="2" class="border border-slate-300 dark:border-slate-700 px-2.5 py-2 text-center font-extrabold w-24">NOREG</th>
                                <th rowspan="2" class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-left font-extrabold min-w-[165px]">NAMA</th>
                                <th rowspan="2" class="border border-slate-300 dark:border-slate-700 px-2 py-2 text-center font-extrabold w-24">SHOP</th>
                                <th rowspan="2" class="border border-slate-300 dark:border-slate-700 px-2 py-2 text-center font-extrabold w-14">USIA</th>
                                <th rowspan="2" class="border border-slate-300 dark:border-slate-700 px-2 py-2 text-center font-extrabold w-20">PENSIUN</th>
                                <th rowspan="2" class="border border-slate-300 dark:border-slate-700 px-2.5 py-2 text-center font-extrabold w-28">TPS Lv</th>
                                <th colspan="2" class="border border-slate-300 dark:border-slate-700 px-2 py-1.5 text-center font-extrabold">UTILIZATION</th>
                                <th rowspan="2" class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-left font-extrabold min-w-[260px]">DETAIL EXPLANATION</th>
                            </tr>
                            <tr class="bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200">
                                <th class="border border-slate-300 dark:border-slate-700 px-2 py-1.5 text-center font-bold w-24">HITOZUKURI</th>
                                <th class="border border-slate-300 dark:border-slate-700 px-2 py-1.5 text-center font-bold w-24">MONOZUKURI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($shop['rows'] as $row)
                                @php
                                    $isOngoing = $row['level_code'] === 'ONGOING_KP3';
                                    $rowClass = $isOngoing
                                        ? 'bg-[#fff2cc] dark:bg-amber-950/35'
                                        : 'bg-white dark:bg-slate-900 hover:bg-slate-50/70 dark:hover:bg-slate-800/40';
                                @endphp
                                <tr class="{{ $rowClass }} transition-colors">
                                    <td class="border border-slate-300 dark:border-slate-700 px-2 py-2 text-center font-semibold tabular-nums text-slate-700 dark:text-slate-300">
                                        {{ $row['no'] }}
                                    </td>
                                    <td class="border border-slate-300 dark:border-slate-700 px-2.5 py-2 text-center font-mono text-slate-700 dark:text-slate-300 tabular-nums">
                                        {{ $row['noreg'] }}
                                    </td>
                                    <td class="border border-slate-300 dark:border-slate-700 px-3 py-2 font-bold text-slate-900 dark:text-white">
                                        <a href="{{ $row['profile_url'] }}" class="hover:text-blue-600 dark:hover:text-blue-400 hover:underline">
                                            {{ $row['name'] }}
                                        </a>
                                    </td>
                                    <td class="border border-slate-300 dark:border-slate-700 px-2 py-2 text-center text-slate-700 dark:text-slate-300">
                                        {{ $row['shop_short'] }}
                                    </td>
                                    <td class="border border-slate-300 dark:border-slate-700 px-2 py-2 text-center tabular-nums text-slate-700 dark:text-slate-300">
                                        {{ $row['age'] ?? '' }}
                                    </td>
                                    <td class="border border-slate-300 dark:border-slate-700 px-2 py-2 text-center tabular-nums {{ $row['is_retiring_soon'] ? 'font-bold text-rose-600 dark:text-rose-400' : 'text-slate-700 dark:text-slate-300' }}">
                                        {{ $row['retirement_year'] ?? '' }}
                                    </td>
                                    <td class="border border-slate-300 dark:border-slate-700 px-2.5 py-2 text-center font-bold {{ $row['level_code'] === 'KP4' ? 'text-[#c2410c] dark:text-orange-400' : ($isOngoing ? 'text-amber-800 dark:text-amber-300' : 'text-[#1d4ed8] dark:text-blue-400') }}">
                                        {{ $row['level_label'] }}
                                    </td>
                                    <td class="border border-slate-300 dark:border-slate-700 px-2 py-2 text-center {{ $row['hito_ok'] ? 'bg-emerald-50/90 dark:bg-emerald-950/40' : '' }}">
                                        @if ($row['hito_ok'])
                                            <span class="font-extrabold text-emerald-700 dark:text-emerald-400">OK</span>
                                        @else
                                            <span class="text-slate-300 dark:text-slate-600">-</span>
                                        @endif
                                    </td>
                                    <td class="border border-slate-300 dark:border-slate-700 px-2 py-2 text-center {{ $row['mono_ok'] ? 'bg-emerald-50/90 dark:bg-emerald-950/40' : '' }}">
                                        @if ($row['mono_ok'])
                                            <span class="font-extrabold text-emerald-700 dark:text-emerald-400">OK</span>
                                        @else
                                            <span class="text-slate-300 dark:text-slate-600">-</span>
                                        @endif
                                    </td>
                                    <td class="border border-slate-300 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200 leading-snug">
                                        @if ($row['detail_lines'] !== [])
                                            <div class="space-y-0.5">
                                                @foreach ($row['detail_lines'] as $line)
                                                    @php
                                                        $hasHitoPrefix = str_starts_with($line, 'HITO : ');
                                                        $hasMonoPrefix = str_starts_with($line, 'MONO : ');
                                                    @endphp
                                                    <p class="text-[11px]">
                                                        @if ($hasHitoPrefix)
                                                            <strong class="text-emerald-700 dark:text-emerald-400">HITO :</strong>
                                                            {{ substr($line, 7) }}
                                                        @elseif ($hasMonoPrefix)
                                                            <strong class="text-blue-700 dark:text-blue-400">MONO :</strong>
                                                            {{ substr($line, 7) }}
                                                        @else
                                                            <span class="text-slate-600 dark:text-slate-400">{{ $line }}</span>
                                                        @endif
                                                    </p>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-slate-300 dark:text-slate-600">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </article>
        @empty
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-700/70 p-12 text-center space-y-2">
                <p class="text-sm font-extrabold text-slate-800 dark:text-slate-100">Tidak ada Key Person yang cocok dengan filter ini.</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Coba ubah pilihan Divisi, Shop, Level, atau Status Utilization.</p>
            </div>
        @endforelse
    </div>
@endsection

@prepend('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>
@endprepend

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Chart === 'undefined') return;

            var isDark = document.documentElement.classList.contains('dark');
            var tickColor = isDark ? '#cbd5e1' : '#334155';
            var gridColor = isDark ? 'rgba(148,163,184,0.16)' : '#e2e8f0';

            // Plugin to draw crisp centered numeric value labels inside each bar segment (just like Toyota PPTX).
            var valueLabelPlugin = {
                id: 'tpsBarValueLabels',
                afterDatasetsDraw: function (chart) {
                    var ctx = chart.ctx;
                    ctx.save();
                    chart.data.datasets.forEach(function (ds, dsIdx) {
                        var meta = chart.getDatasetMeta(dsIdx);
                        if (meta.hidden) return;
                        meta.data.forEach(function (bar, idx) {
                            var val = ds.data[idx];
                            if (!val || val <= 0) return;
                            if (ds._hideIdx && ds._hideIdx.indexOf(idx) !== -1) return;

                            var pos = bar.tooltipPosition();
                            var height = Math.abs(bar.base - bar.y);
                            if (height < 14) return;

                            var isTotal = ds._boldTotalIdx === idx;
                            ctx.fillStyle = isTotal ? '#0f172a' : '#0f172a';
                            if (ds._whiteText) ctx.fillStyle = '#ffffff';
                            ctx.font = (isTotal ? '800 18px ' : '700 13px ') + '"Plus Jakarta Sans", Arial, sans-serif';
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'middle';
                            ctx.fillText(String(val), bar.x, bar.y + height / 2);
                        });
                    });
                    ctx.restore();
                }
            };

            // 1. All-Shop Executive Stacked Overview Chart
            var overviewCanvas = document.getElementById('allShopOverviewChart');
            if (overviewCanvas) {
                var allShops = @json($overviewChartShops);

                new Chart(overviewCanvas.getContext('2d'), {
                    type: 'bar',
                    plugins: [valueLabelPlugin],
                    data: {
                        labels: allShops.map(function (s) { return s.label; }),
                        datasets: [
                            {
                                label: 'TPS KP 3 (Lv. 3)',
                                data: allShops.map(function (s) { return s.lv3; }),
                                backgroundColor: '#4472C4',
                                borderRadius: 3,
                                _whiteText: true
                            },
                            {
                                label: 'TPS KP 4 (Lv. 4)',
                                data: allShops.map(function (s) { return s.lv4; }),
                                backgroundColor: '#ED7D31',
                                borderRadius: 3,
                                _whiteText: true
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: { color: tickColor, font: { weight: '700', size: 11 } }
                            }
                        },
                        scales: {
                            x: {
                                stacked: true,
                                grid: { display: false },
                                ticks: { color: tickColor, font: { size: 11, weight: '600' } }
                            },
                            y: {
                                stacked: true,
                                beginAtZero: true,
                                grid: { color: gridColor },
                                ticks: { precision: 0, color: tickColor, font: { size: 11 } }
                            }
                        }
                    }
                });
            }

            // 2. Per-Shop Toyota Waterfall Stacked Charts (Total / Lv. 3 / Lv. 4)
            document.querySelectorAll('canvas[data-shop-chart]').forEach(function (canvas) {
                var lv3 = parseInt(canvas.dataset.lv3 || '0', 10);
                var lv4 = parseInt(canvas.dataset.lv4 || '0', 10);
                var total = parseInt(canvas.dataset.total || '0', 10);
                var stepSize = total <= 10 ? 1 : (total <= 25 ? 5 : 10);

                new Chart(canvas.getContext('2d'), {
                    type: 'bar',
                    plugins: [valueLabelPlugin],
                    data: {
                        labels: ['Total', 'Lv. 3', 'Lv. 4'],
                        datasets: [
                            {
                                label: 'Lv. 3',
                                data: [0, lv3, lv3],
                                backgroundColor: ['transparent', '#4472C4', 'transparent'],
                                barPercentage: 0.48,
                                categoryPercentage: 0.72,
                                _hideIdx: [0, 2],
                                _whiteText: true
                            },
                            {
                                label: 'Lv. 4',
                                data: [total, 0, lv4],
                                backgroundColor: ['#ED7D31', 'transparent', '#ED7D31'],
                                barPercentage: 0.48,
                                categoryPercentage: 0.72,
                                _hideIdx: [1],
                                _boldTotalIdx: 0,
                                _whiteText: true
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                filter: function (item) {
                                    return item.raw > 0 && !(item.datasetIndex === 0 && item.dataIndex === 2);
                                },
                                callbacks: {
                                    label: function (ctx) {
                                        if (ctx.dataIndex === 0) return 'Total Certified KP: ' + ctx.raw;
                                        if (ctx.dataIndex === 1) return 'TPS KP 3 (Lv. 3): ' + ctx.raw;
                                        return 'TPS KP 4 (Lv. 4): ' + ctx.raw;
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                stacked: true,
                                grid: { display: false },
                                ticks: { color: tickColor, font: { size: 12, weight: '700' } }
                            },
                            y: {
                                stacked: true,
                                beginAtZero: true,
                                suggestedMax: Math.max(total + 1, 2),
                                grid: { color: gridColor },
                                ticks: { stepSize: stepSize, precision: 0, color: tickColor, font: { size: 11 } }
                            }
                        }
                    }
                });
            });
        });
    </script>
@endpush
