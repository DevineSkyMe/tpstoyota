@php
    $utilizationCards = [$kp3Utilization, $kp4Utilization];
    $canEditUtilizationRole = auth()->user()?->isAdmin() ?? false;
    $utilizationScopeParams = array_filter([
        'division_id' => $filters['division_id'] ?? null,
        'plant_id' => $filters['plant_id'] ?? null,
        'department_id' => $filters['department_id'] ?? null,
    ], fn ($v) => $v !== null && $v !== '');
@endphp

{{-- 2b. Monozukuri Activity -> Inhouse Jishuken Manufacturing (Level 3 & Level 4 Utilization) --}}
<section aria-label="Monozukuri Activity — Level 3 dan Level 4 Utilization" class="space-y-4">
    {{-- Section Banner --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/70 px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <span class="w-8 h-8 rounded-xl bg-rose-600 text-white font-black text-xs flex items-center justify-center shrink-0">
                M
            </span>
            <div class="min-w-0">
                <h2 class="text-sm md:text-base font-extrabold text-slate-900 dark:text-white tracking-tight truncate">
                    Monozukuri Activity &rarr; Inhouse Jishuken Manufacturing
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Pemanfaatan Key Person Level 3 &amp; Level 4 khusus aktivitas <strong class="text-slate-700 dark:text-slate-200">Monozukuri</strong> (Total &rarr; Analysis Role &rarr; Theme &amp; Cost Reduction).
                </p>
            </div>
        </div>
        <span class="px-3 py-1 rounded-full bg-teal-50 dark:bg-teal-950/50 border border-teal-200 dark:border-teal-800 text-teal-700 dark:text-teal-300 text-[11px] font-bold shrink-0">
            Filter Otomatis: MONOZUKURI
        </span>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
    @foreach ($utilizationCards as $u)
        @php
            $lvl = $u['level'];
            $lvlSlug = strtolower($lvl);
            $isKp3 = $lvl === 'KP3';
        @endphp
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/70 overflow-hidden flex flex-col justify-between">
            {{-- Card Header --}}
            <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="w-2.5 h-2.5 rounded-full {{ $isKp3 ? 'bg-indigo-600' : 'bg-blue-600' }}"></span>
                        <h2 class="text-sm font-extrabold text-slate-900 dark:text-white tracking-wide">{{ $u['title'] }}</h2>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Klik bagian grafik atau legenda untuk melihat daftar personel{{ $canEditUtilizationRole ? ' & atur role' : '' }}.
                    </p>
                </div>

                <div class="shrink-0 flex items-center gap-1.5"
                     title="Rasio personel Active Genba yang sudah memiliki Theme Activity terhadap Total aktif ({{ $u['have_theme'] }}/{{ $u['total'] }} = {{ $u['utilization_pct'] }}% | {{ $u['theme_coverage_pct'] }}% dari Active Genba)">
                    <span class="px-3 py-1 rounded-xl bg-amber-100 dark:bg-amber-950/60 border border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-sm font-black tabular-nums">
                        {{ $u['utilization_pct'] }}%
                    </span>
                </div>
            </div>

            {{-- 3-Stage Donut Funnel Body --}}
            <div class="p-5 flex-1">
                <div class="grid grid-cols-1 sm:grid-cols-11 gap-3 items-start">

                    {{-- PIE 1: TOTAL (Productive vs Retire < 4Y) --}}
                    <div class="sm:col-span-3 flex flex-col items-center space-y-2.5">
                        <p class="text-xs font-extrabold tracking-wider text-slate-800 dark:text-slate-200 uppercase">TOTAL</p>
                        <div class="relative w-32 h-32">
                            <canvas id="util-{{ $lvlSlug }}-total" class="cursor-pointer"></canvas>
                            <button type="button"
                                    data-util-open
                                    data-util-level="{{ $lvl }}"
                                    data-util-bucket="total"
                                    title="Lihat seluruh {{ $u['total'] }} personel {{ $lvl }} aktif"
                                    class="absolute inset-6 rounded-full flex flex-col items-center justify-center text-slate-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                <span class="text-2xl font-black leading-none tabular-nums">{{ $u['total'] }}</span>
                            </button>
                        </div>
                        <div class="w-full space-y-1 text-[11px]">
                            <button type="button" data-util-open data-util-level="{{ $lvl }}" data-util-bucket="productive"
                                    class="w-full flex items-center justify-between gap-1.5 px-2 py-1 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition text-left">
                                <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300 font-medium truncate">
                                    <span class="w-2.5 h-2.5 rounded-xs border-2 border-emerald-600 bg-white shrink-0"></span>
                                    Productive
                                </span>
                                <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ $u['productive'] }}</span>
                            </button>
                            <button type="button" data-util-open data-util-level="{{ $lvl }}" data-util-bucket="akan_retired"
                                    class="w-full flex items-center justify-between gap-1.5 px-2 py-1 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition text-left">
                                <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300 font-medium truncate">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-[#f4a97f] shrink-0"></span>
                                    Retire &lt; 4Y
                                </span>
                                <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ $u['akan_retired'] }}</span>
                            </button>
                        </div>
                    </div>

                    {{-- Arrow 1 -> 2 --}}
                    <div class="hidden sm:flex sm:col-span-1 items-center justify-center pt-16 text-slate-700 dark:text-slate-400" aria-hidden="true">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M4 9h10V5l7 7-7 7v-4H4V9z"/>
                        </svg>
                    </div>

                    {{-- PIE 2: ANALYSIS (Active Genba vs Supervisi/MGT vs Union) --}}
                    <div class="sm:col-span-3 flex flex-col items-center space-y-2.5">
                        <p class="text-xs font-extrabold tracking-wider text-slate-800 dark:text-slate-200 uppercase">ANALYSIS</p>
                        <div class="relative w-32 h-32">
                            <canvas id="util-{{ $lvlSlug }}-analysis" class="cursor-pointer"></canvas>
                            <button type="button"
                                    data-util-open
                                    data-util-level="{{ $lvl }}"
                                    data-util-bucket="productive"
                                    title="Lihat {{ $u['productive'] }} personel Productive {{ $lvl }}"
                                    class="absolute inset-6 rounded-full flex flex-col items-center justify-center text-slate-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                <span class="text-2xl font-black leading-none tabular-nums">{{ $u['productive'] }}</span>
                            </button>
                        </div>
                        <div class="w-full space-y-1 text-[11px]">
                            <button type="button" data-util-open data-util-level="{{ $lvl }}" data-util-bucket="genba_active"
                                    class="w-full flex items-center justify-between gap-1.5 px-2 py-1 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition text-left">
                                <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300 font-medium truncate">
                                    <span class="w-2.5 h-2.5 rounded-xs border-2 border-[#1e3a8a] bg-white shrink-0"></span>
                                    Active (Genba)
                                </span>
                                <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ $u['genba_active'] }}</span>
                            </button>
                            <button type="button" data-util-open data-util-level="{{ $lvl }}" data-util-bucket="supervisi"
                                    class="w-full flex items-center justify-between gap-1.5 px-2 py-1 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition text-left">
                                <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300 font-medium truncate">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-[#3b82f6] shrink-0"></span>
                                    {{ $u['supervisi_label'] }}
                                </span>
                                <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ $u['supervisi'] }}</span>
                            </button>
                            @if ($isKp3 || $u['union'] > 0)
                                <button type="button" data-util-open data-util-level="{{ $lvl }}" data-util-bucket="union"
                                        class="w-full flex items-center justify-between gap-1.5 px-2 py-1 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition text-left">
                                    <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300 font-medium truncate">
                                        <span class="w-2.5 h-2.5 rounded-xs bg-[#f97316] shrink-0"></span>
                                        Union
                                    </span>
                                    <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ $u['union'] }}</span>
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Arrow 2 -> 3 --}}
                    <div class="hidden sm:flex sm:col-span-1 items-center justify-center pt-16 text-slate-700 dark:text-slate-400" aria-hidden="true">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M4 9h10V5l7 7-7 7v-4H4V9z"/>
                        </svg>
                    </div>

                    {{-- PIE 3: THEME (Have Ind'l Theme vs Not Yet from Activity Data) --}}
                    <div class="sm:col-span-3 flex flex-col items-center space-y-2.5">
                        <p class="text-xs font-extrabold tracking-wider text-slate-800 dark:text-slate-200 uppercase">THEME</p>
                        <div class="relative w-32 h-32">
                            <canvas id="util-{{ $lvlSlug }}-theme" class="cursor-pointer"></canvas>
                            <button type="button"
                                    data-util-open
                                    data-util-level="{{ $lvl }}"
                                    data-util-bucket="genba_active"
                                    title="Lihat {{ $u['genba_active'] }} personel Active Genba {{ $lvl }}"
                                    class="absolute inset-6 rounded-full flex flex-col items-center justify-center text-slate-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                <span class="text-2xl font-black leading-none tabular-nums">{{ $u['genba_active'] }}</span>
                            </button>
                        </div>
                        <div class="w-full space-y-1 text-[11px]">
                            <button type="button" data-util-open data-util-level="{{ $lvl }}" data-util-bucket="have_theme"
                                    class="w-full flex items-center justify-between gap-1.5 px-2 py-1 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition text-left">
                                <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300 font-medium truncate">
                                    <span class="w-2.5 h-2.5 rounded-xs border-2 border-slate-500 bg-white shrink-0"></span>
                                    Have Ind'l Theme
                                </span>
                                <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $u['have_theme'] }}</span>
                            </button>
                            <button type="button" data-util-open data-util-level="{{ $lvl }}" data-util-bucket="not_yet"
                                    class="w-full flex items-center justify-between gap-1.5 px-2 py-1 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition text-left">
                                <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300 font-medium truncate">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-[#fbbf24] shrink-0"></span>
                                    Not Yet
                                </span>
                                <span class="font-bold text-amber-600 dark:text-amber-400 tabular-nums">{{ $u['not_yet'] }}</span>
                            </button>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Bottom Summary: Monozukuri Activities Count + Cost Reduction Impact --}}
            <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="space-y-0.5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Monozukuri Activities ({{ $lvl }})</p>
                    <p class="font-extrabold text-slate-900 dark:text-white tabular-nums">
                        {{ $u['activities_total'] }} Activity
                        <span class="font-medium text-slate-500 dark:text-slate-400 text-[11px]">
                            &bull; {{ $u['have_theme'] }}/{{ $u['genba_active'] }} Genba punya theme
                        </span>
                    </p>
                </div>
                <div class="sm:text-right space-y-0.5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Impact to Cost Reduction (SR30)</p>
                    <p class="font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums" title="{{ $u['verified_saving_full'] }}">
                        {{ $u['verified_saving_formatted'] }}
                        <span class="font-medium text-slate-400 text-[11px]">/ thn (ACC)</span>
                    </p>
                </div>
            </div>
        </div>
    @endforeach
    </div>
</section>

{{-- Utilization Drill-Down Modal (with optional Admin Quick Role Editor) --}}
<div id="util-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="util-modal-title">
    <div id="util-modal-backdrop" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="relative z-10 flex min-h-full items-center justify-center p-4">
        <div class="w-full max-w-2xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
            <div class="p-5 border-b border-slate-100 dark:border-slate-800 space-y-3 shrink-0">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span id="util-modal-badge" class="px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300 text-[10px] font-extrabold">KP 3</span>
                            <h3 id="util-modal-title" class="text-base font-extrabold text-slate-900 dark:text-white truncate">Detail Utilization</h3>
                        </div>
                        <p id="util-modal-count" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums"></p>
                    </div>
                    <button type="button" id="util-modal-close"
                            class="shrink-0 w-9 h-9 inline-flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                            aria-label="Tutup modal">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <div class="relative flex-1">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               id="util-modal-search"
                               placeholder="Cari nama, NIK, jabatan, atau departemen..."
                               class="w-full pl-8 pr-3 py-1.5 bg-slate-50 dark:bg-slate-800 rounded-xl text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    </div>
                    <span id="util-role-saved-toast" class="hidden px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold shrink-0">
                        Role diperbarui
                    </span>
                </div>
            </div>

            <div id="util-modal-body" class="overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 flex-1"></div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var cards = @json($utilizationCards);
        var membersEndpoint = @json(route('tps-mapping.utilization.members'));
        var roleUpdateBase = @json(url('/tps-mapping/utilization-role'));
        var scopeParams = @json($utilizationScopeParams);
        var csrfToken = @json(csrf_token());
        var canEditRole = @json($canEditUtilizationRole);

        // Plugin to draw crisp slice numbers on non-zero arcs (matching Toyota slide style)
        var sliceNumberPlugin = {
            id: 'utilSliceNumbers',
            afterDatasetsDraw: function (chart) {
                var ctx = chart.ctx;
                var meta = chart.getDatasetMeta(0);
                var data = chart.data.datasets[0].data || [];
                var labelColors = chart.data.datasets[0].labelColors || [];
                var total = data.reduce(function (a, b) { return a + Number(b || 0); }, 0);
                if (total <= 0) return;

                ctx.save();
                ctx.font = '800 11px "Plus Jakarta Sans", sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';

                meta.data.forEach(function (arc, idx) {
                    var val = Number(data[idx] || 0);
                    if (val <= 0) return;
                    if ((val / total) < 0.04) return;
                    var pos = arc.tooltipPosition();
                    ctx.fillStyle = labelColors[idx] || '#0f172a';
                    ctx.fillText(String(val), pos.x, pos.y);
                });
                ctx.restore();
            }
        };

        function makeDonut(canvasId, level, labels, values, buckets, bgColors, borderColors, labelColors) {
            var canvas = document.getElementById(canvasId);
            if (!canvas || typeof Chart === 'undefined') return;

            var total = values.reduce(function (a, b) { return a + Number(b || 0); }, 0);
            var chartValues = total > 0 ? values : [1];
            var chartBg = total > 0 ? bgColors : ['#e2e8f0'];
            var chartBorders = total > 0 ? borderColors : ['#cbd5e1'];

            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: total > 0 ? labels : ['Belum ada data'],
                    datasets: [{
                        data: chartValues,
                        backgroundColor: chartBg,
                        borderColor: chartBorders,
                        borderWidth: 2,
                        hoverOffset: 4,
                        labelColors: total > 0 ? labelColors : ['transparent']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    cutout: '56%',
                    rotation: -90,
                    onClick: function (_, elements) {
                        if (total <= 0 || !elements || !elements.length) return;
                        var idx = elements[0].index;
                        if (buckets[idx]) {
                            openUtilModal(level, buckets[idx]);
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            enabled: total > 0,
                            callbacks: {
                                label: function (ctx) {
                                    var v = Number(ctx.raw || 0);
                                    var pct = total > 0 ? Math.round((v / total) * 100) : 0;
                                    return ' ' + ctx.label + ': ' + v + ' personel (' + pct + '%)';
                                }
                            }
                        }
                    }
                },
                plugins: [sliceNumberPlugin]
            });
        }

        cards.forEach(function (u) {
            var slug = u.level.toLowerCase();

            // Pie 1: TOTAL (Retire < 4Y + Productive)
            makeDonut(
                'util-' + slug + '-total',
                u.level,
                ['Retire < 4Y', 'Productive'],
                [u.akan_retired, u.productive],
                ['akan_retired', 'productive'],
                ['#f4a97f', '#ffffff'],
                ['#ea580c', '#16a34a'],
                ['#7c2d12', '#15803d']
            );

            // Pie 2: ANALYSIS (Supervisi/MGT + Union + Active Genba)
            var aLabels = [u.supervisi_label, 'Union', 'Active (Genba)'];
            var aValues = [u.supervisi, u.union, u.genba_active];
            var aBuckets = ['supervisi', 'union', 'genba_active'];
            var aBg = ['#3b82f6', '#f97316', '#ffffff'];
            var aBorders = ['#2563eb', '#ea580c', '#1e3a8a'];
            var aText = ['#ffffff', '#ffffff', '#1e3a8a'];

            makeDonut('util-' + slug + '-analysis', u.level, aLabels, aValues, aBuckets, aBg, aBorders, aText);

            // Pie 3: THEME (Have Ind'l Theme + Not Yet)
            makeDonut(
                'util-' + slug + '-theme',
                u.level,
                ["Have Ind'l Theme", 'Not Yet'],
                [u.have_theme, u.not_yet],
                ['have_theme', 'not_yet'],
                ['#ffffff', '#fde047'],
                ['#475569', '#d97706'],
                ['#0f172a', '#78350f']
            );
        });

        /* ---------------------------------------------------------------
         * Utilization Drill-Down Modal & Admin Quick Role Switcher
         * ------------------------------------------------------------- */
        var modal = document.getElementById('util-modal');
        var backdrop = document.getElementById('util-modal-backdrop');
        var closeBtn = document.getElementById('util-modal-close');
        var badgeEl = document.getElementById('util-modal-badge');
        var titleEl = document.getElementById('util-modal-title');
        var countEl = document.getElementById('util-modal-count');
        var bodyEl = document.getElementById('util-modal-body');
        var searchEl = document.getElementById('util-modal-search');
        var toastEl = document.getElementById('util-role-saved-toast');

        var currentMembers = [];
        var currentLevel = 'KP3';
        var currentBucketLabel = '';
        var roleChangedDuringSession = false;
        var lastFocus = null;

        function esc(v) {
            return String(v === null || v === undefined ? '' : v)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        function skeletonRows() {
            var r = '<div class="px-5 py-3.5 flex items-center justify-between gap-3 animate-pulse">' +
                '<div class="space-y-1.5 flex-1"><div class="h-3.5 w-40 bg-slate-200 dark:bg-slate-700 rounded"></div><div class="h-2.5 w-56 bg-slate-100 dark:bg-slate-800 rounded"></div></div>' +
                '<div class="h-6 w-24 bg-slate-200 dark:bg-slate-700 rounded-lg"></div></div>';
            return r + r + r;
        }

        function renderRows() {
            var q = (searchEl ? searchEl.value : '').trim().toLowerCase();
            var list = !q ? currentMembers : currentMembers.filter(function (m) {
                return [m.name, m.nik, m.position, m.department, m.plant].join(' ').toLowerCase().indexOf(q) !== -1;
            });

            countEl.textContent = list.length + ' personel' + (q ? ' cocok dengan "' + q + '"' : '');

            if (!list.length) {
                bodyEl.innerHTML = '<div class="p-8 text-center space-y-1">' +
                    '<p class="text-sm font-bold text-slate-700 dark:text-slate-200">Tidak ada personel pada kategori ini</p>' +
                    '<p class="text-xs text-slate-500 dark:text-slate-400">Data terhitung otomatis dari profil karyawan dan data Activity.</p></div>';
                return;
            }

            bodyEl.innerHTML = list.map(function (m) {
                var meta = [m.position, m.plant, m.department].filter(Boolean).map(esc).join(' &bull; ');
                var actBadge = m.activities_count > 0
                    ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">' + m.activities_count + ' Monozukuri</span>'
                    : '<span class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-300 text-[10px] font-bold">Belum ada theme Monozukuri</span>';

                var roleControl = '';
                if (canEditRole) {
                    roleControl = '<select data-quick-role-emp="' + m.id + '" class="px-2 py-1 rounded-lg bg-slate-50 dark:bg-slate-800 text-[11px] font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">' +
                        '<option value="active"' + (m.utilization_role === 'active' ? ' selected' : '') + '>Active (Genba)</option>' +
                        '<option value="supervisi"' + (m.utilization_role === 'supervisi' ? ' selected' : '') + '>Supervisi / MGT</option>' +
                        '<option value="union"' + (m.utilization_role === 'union' ? ' selected' : '') + '>Union</option>' +
                    '</select>';
                }

                return '<div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition">' +
                    '<div class="min-w-0">' +
                        '<div class="flex items-center gap-2 flex-wrap">' +
                            '<a href="' + esc(m.url) + '" class="text-sm font-bold text-slate-800 dark:text-slate-100 hover:text-blue-600 dark:hover:text-blue-400 transition truncate">' + esc(m.name) + '</a>' +
                            '<span class="text-[11px] font-mono text-slate-400">' + esc(m.nik) + '</span>' +
                            actBadge +
                        '</div>' +
                        '<p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">' + (meta || '&mdash;') + (m.retirement_year ? ' &bull; Pensiun ' + esc(m.retirement_year) : '') + '</p>' +
                    '</div>' +
                    '<div class="shrink-0 flex items-center gap-2">' + roleControl + '</div>' +
                '</div>';
            }).join('');

            if (canEditRole) {
                bodyEl.querySelectorAll('[data-quick-role-emp]').forEach(function (sel) {
                    sel.addEventListener('change', function () {
                        var empId = sel.getAttribute('data-quick-role-emp');
                        var nextRole = sel.value;
                        sel.disabled = true;

                        fetch(roleUpdateBase + '/' + encodeURIComponent(empId), {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({ utilization_role: nextRole })
                        })
                            .then(function (r) {
                                if (!r.ok) throw new Error('HTTP ' + r.status);
                                return r.json();
                            })
                            .then(function () {
                                roleChangedDuringSession = true;
                                currentMembers.forEach(function (m) {
                                    if (String(m.id) === String(empId)) m.utilization_role = nextRole;
                                });
                                if (toastEl) {
                                    toastEl.classList.remove('hidden');
                                    setTimeout(function () { toastEl.classList.add('hidden'); }, 2200);
                                }
                            })
                            .catch(function () {
                                alert('Gagal menyimpan perubahan role utilization.');
                            })
                            .finally(function () {
                                sel.disabled = false;
                            });
                    });
                });
            }
        }

        function openUtilModal(level, bucket) {
            currentLevel = level;
            currentMembers = [];
            lastFocus = document.activeElement;

            if (badgeEl) badgeEl.textContent = level === 'KP3' ? 'KP 3' : 'KP 4';
            if (titleEl) titleEl.textContent = 'Memuat data...';
            if (countEl) countEl.textContent = '';
            if (searchEl) searchEl.value = '';
            bodyEl.innerHTML = skeletonRows();

            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';

            var qs = new URLSearchParams(Object.assign({ level: level, bucket: bucket }, scopeParams || {}));
            fetch(membersEndpoint + '?' + qs.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(function (data) {
                    currentBucketLabel = data.bucket_label || bucket;
                    currentMembers = data.members || [];
                    if (titleEl) titleEl.textContent = currentBucketLabel;
                    renderRows();
                })
                .catch(function () {
                    if (titleEl) titleEl.textContent = 'Gagal memuat data';
                    bodyEl.innerHTML = '<div class="p-8 text-center text-xs text-rose-600 font-semibold">Gagal mengambil daftar personel.</div>';
                });
        }

        function closeUtilModal() {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
            if (roleChangedDuringSession) {
                window.location.reload();
                return;
            }
            if (lastFocus && typeof lastFocus.focus === 'function') {
                lastFocus.focus();
            }
        }

        document.querySelectorAll('[data-util-open]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openUtilModal(
                    btn.getAttribute('data-util-level'),
                    btn.getAttribute('data-util-bucket')
                );
            });
        });

        if (searchEl) searchEl.addEventListener('input', renderRows);
        if (closeBtn) closeBtn.addEventListener('click', closeUtilModal);
        if (backdrop) backdrop.addEventListener('click', closeUtilModal);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeUtilModal();
            }
        });
    });
</script>
@endpush
