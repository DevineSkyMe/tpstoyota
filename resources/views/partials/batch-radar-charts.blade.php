{{--
    Renders one spider/radar chart card per batch the employee has joined.

    Required variables:
        $batchRadarCharts  – Collection<int, array{batch: Batch, radar: array{...}}>
        $employee          – Employee model instance
--}}
@php
    $sectionTitle = $sectionTitle ?? 'Grafik Perkembangan Nilai per Batch';
    $badgeLabel = $badgeLabel ?? ($batchRadarCharts->count().' Batch • Skala 0,1–3,0');
    $palette = [
        ['border' => '#1d63ed', 'bg' => 'rgba(29,99,237,0.15)',   'light' => '#eff6ff', 'name' => 'blue'],
        ['border' => '#10b981', 'bg' => 'rgba(16,185,129,0.15)',  'light' => '#ecfdf5', 'name' => 'emerald'],
        ['border' => '#f59e0b', 'bg' => 'rgba(245,158,11,0.15)',  'light' => '#fffbeb', 'name' => 'amber'],
        ['border' => '#ef4444', 'bg' => 'rgba(239,68,68,0.15)',   'light' => '#fef2f2', 'name' => 'red'],
        ['border' => '#8b5cf6', 'bg' => 'rgba(139,92,246,0.15)', 'light' => '#f5f3ff', 'name' => 'violet'],
        ['border' => '#06b6d4', 'bg' => 'rgba(6,182,212,0.15)',   'light' => '#ecfeff', 'name' => 'cyan'],
    ];
@endphp

@if ($batchRadarCharts->isNotEmpty())

    {{-- Section header --}}
    <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-2.5">
            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                {{ $sectionTitle }}
            </h3>
        </div>
        <span class="hidden sm:inline-flex px-3 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700">
            {{ $badgeLabel }}
        </span>
    </div>

    {{-- Responsive grid: 1 col mobile → 2 cols md → 3 cols xl --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">

        @foreach ($batchRadarCharts as $index => $item)
            @php
                $batch      = $item['batch'];
                $radar      = $item['radar'];
                $color      = $palette[$index % count($palette)];
                $chartId    = 'batchRadar_' . $batch->id;
                $workshopCount = count($radar['labels']);
                $cardTitle  = $item['title'] ?? $batch->name;
                $countLabel = $item['count_label'] ?? ($workshopCount . ' workshop');

                // Compute overall average for this batch.
                $allScores  = collect($radar['datasets'][0]['data'] ?? []);
                $batchAvg   = $allScores->isNotEmpty() ? round($allScores->avg(), 2) : 0;

                // Build dataset with colours.
                $datasets = [[
                    'label'            => $radar['datasets'][0]['label'] ?? 'Rata-rata Nilai',
                    'data'             => $radar['datasets'][0]['data'] ?? [],
                    'borderColor'      => $color['border'],
                    'backgroundColor'  => $color['bg'],
                    'borderWidth'      => 2.5,
                    'fill'             => true,
                    'tension'          => 0.25,
                    'pointBackgroundColor' => $color['border'],
                    'pointBorderColor' => '#ffffff',
                    'pointBorderWidth' => 2,
                    'pointRadius'      => 5,
                    'pointHoverRadius' => 7,
                ]];
            @endphp

            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col">

                {{-- Card header --}}
                <div class="px-4 pt-4 pb-3 border-b border-slate-100">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="text-sm font-extrabold text-slate-900 truncate">
                                {{ $cardTitle }}
                            </h4>
                            <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1.5 flex-wrap">
                                <span>{{ $batch->year }}</span>
                                @if(method_exists($batch, 'levelRangeLabel') && $batch->levelRangeLabel())
                                    <span class="text-slate-200">•</span>
                                    <span class="font-semibold text-slate-500">{{ $batch->levelRangeLabel() }}</span>
                                @endif
                                <span class="text-slate-200">•</span>
                                <span>{{ $countLabel }}</span>
                            </p>
                        </div>

                        {{-- Avg score badge --}}
                        <div class="shrink-0 text-right">
                            <p class="text-[9px] uppercase font-bold text-slate-400">Rata-rata</p>
                            <p class="text-base font-black mt-0.5" style="color: {{ $color['border'] }}">
                                {{ number_format($batchAvg, 1) }}
                            </p>
                            <p class="text-[9px] text-slate-400">/ 3.0</p>
                        </div>
                    </div>

                    {{-- Mini progress bar: batchAvg / 3.0 --}}
                    <div class="mt-2.5 h-1 w-full rounded-full bg-slate-100">
                        <div class="h-1 rounded-full transition-all"
                             style="width: {{ min(100, round(($batchAvg / 3.0) * 100)) }}%; background: {{ $color['border'] }}">
                        </div>
                    </div>
                </div>

                {{-- Line chart canvas --}}
                <div class="flex-1 p-4">
                    <div class="relative h-56">
                        <canvas id="{{ $chartId }}"></canvas>
                    </div>
                </div>


                {{-- Chart.js init --}}
                <script>
                (function () {
                    var pointValueLabelPlugin = {
                        id: 'pointValueLabels_{{ $batch->id }}',
                        afterDatasetsDraw: function (chart) {
                            var ctx = chart.ctx;
                            chart.data.datasets.forEach(function (dataset, datasetIndex) {
                                var meta = chart.getDatasetMeta(datasetIndex);
                                if (meta.hidden) return;
                                meta.data.forEach(function (element, index) {
                                    var value = dataset.data[index];
                                    if (value === null || value === undefined) return;
                                    var text = Number(value).toFixed(1);
                                    ctx.save();
                                    ctx.font = '700 11px "Plus Jakarta Sans", sans-serif';
                                    ctx.fillStyle = dataset.borderColor || '#0f172a';
                                    ctx.textAlign = 'center';
                                    ctx.textBaseline = 'bottom';
                                    ctx.fillText(text, element.x, element.y - 8);
                                    ctx.restore();
                                });
                            });
                        }
                    };

                    function initChart_{{ $batch->id }}() {
                        var canvas = document.getElementById(@json($chartId));
                        if (!canvas || typeof Chart === 'undefined') {
                            setTimeout(initChart_{{ $batch->id }}, 200);
                            return;
                        }
                        var occurrences_{{ $batch->id }} = @json($radar['occurrences'] ?? []);
                        new Chart(canvas, {
                            type: 'line',
                            data: {
                                labels: @json($radar['labels']),
                                datasets: @json($datasets),
                            },
                            plugins: [pointValueLabelPlugin],
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: {
                                    mode: 'index',
                                    intersect: false,
                                },
                                layout: {
                                    padding: { top: 20, right: 12, left: 4, bottom: 4 },
                                },
                                scales: {
                                    y: {
                                        min: 0,
                                        max: 3.4,
                                        ticks: {
                                            stepSize: 0.5,
                                            color: '#94a3b8',
                                            font: { size: 10 },
                                            callback: function (value) {
                                                return value <= 3 ? Number(value).toFixed(1) : '';
                                            },
                                        },
                                        grid: { color: '#e2e8f0' },
                                        border: { display: false },
                                    },
                                    x: {
                                        ticks: {
                                            display: false,
                                        },
                                        grid: { display: false },
                                        border: { color: '#e2e8f0' },
                                    },
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        callbacks: {
                                            title: function (items) {
                                                return items[0]?.label || '';
                                            },
                                            label: function (ctx) {
                                                var scoreText = ctx.dataset.label + ': ' + Number(ctx.parsed.y).toFixed(1) + ' / 3.0';
                                                var count = occurrences_{{ $batch->id }}[ctx.dataIndex] || 0;
                                                return count > 1 ? [scoreText, 'Gabungan ' + count + ' workshop'] : scoreText;
                                            },
                                        },
                                    },
                                },
                            },
                        });
                    }
                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', initChart_{{ $batch->id }});
                    } else {
                        initChart_{{ $batch->id }}();
                    }
                })();
                </script>

            </div>{{-- end card --}}
        @endforeach

    </div>{{-- end grid --}}

@else
    <div class="bg-white rounded-2xl border border-slate-200/90 p-8 shadow-sm text-center">
        <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center mx-auto mb-3">
            <svg class="w-6 h-6 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <polygon points="12 2 22 20 2 20"/>
                <line x1="12" y1="8" x2="12" y2="13"/>
                <line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
        </div>
        <p class="text-xs font-semibold text-slate-500">Belum ada data grafik nilai</p>
        <p class="text-[11px] text-slate-400 mt-1">
            {{ $employee->name }} belum terdaftar di batch manapun, atau belum ada nilai materi yang diinput.
        </p>
    </div>
@endif
