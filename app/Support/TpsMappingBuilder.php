<?php

namespace App\Support;

use App\Models\ActivityPlan;
use App\Models\BatchParticipant;
use App\Models\Department;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Plant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Builds the "Mapping of TPS Key Person Utilization (All Shop)" dataset used by
 * the live web report, 16:9 PDF slide export, and native PowerPoint (.pptx) deck.
 */
class TpsMappingBuilder
{
    /**
     * Preferred presentation order for Toyota Manufacturing Divisions.
     *
     * @var array<string, int>
     */
    private const DIVISION_ORDER = [
        'PWPD' => 1,
        'APPD' => 2,
        'PAD' => 3,
        'EPK3D' => 4,
        'EPKD' => 4,
        'EPSD' => 5,
        'PED' => 6,
        'PETD' => 6,
        'OMDD' => 7,
        'PBOD' => 8,
        'VPLD' => 9,
        'PCD' => 10,
    ];

    /**
     * Canonical short shop labels matching Toyota's "Maping TPS KP Utilization All Shop" deck.
     * Any other department falls back automatically to its own name.
     *
     * @var array<string, array{title: string, short: string, order: int}>
     */
    private const SHOP_ALIASES = [
        'press production karawang dept' => ['title' => 'PRESS', 'short' => 'Press', 'order' => 10],
        'press department' => ['title' => 'PRESS', 'short' => 'Press', 'order' => 10],
        'press production sunter dept' => ['title' => 'PRESS SUNTER', 'short' => 'Press Str', 'order' => 11],
        'body production & insp p#1 dept' => ['title' => 'WELDING BODY #1', 'short' => 'WB 1', 'order' => 20],
        'welding body #1' => ['title' => 'WELDING BODY #1', 'short' => 'WB 1', 'order' => 20],
        'frame production dept' => ['title' => 'WELDING FRAME', 'short' => 'Frame', 'order' => 30],
        'body production & insp p#2 dept' => ['title' => 'WELDING BODY #2', 'short' => 'WB 2', 'order' => 40],
        'welding body #2' => ['title' => 'WELDING BODY #2', 'short' => 'WB 2', 'order' => 40],
        'assy production #1 & pio dept' => ['title' => 'ASSEMBLY #1', 'short' => 'Assy 1', 'order' => 50],
        'painting production #1 dept' => ['title' => 'PAINTING #1', 'short' => 'Paint 1', 'order' => 60],
        'quality inspection 1 dept' => ['title' => 'QUALITY #1', 'short' => 'Qc 1', 'order' => 70],
        'assy production #2 dept' => ['title' => 'ASSEMBLY #2', 'short' => 'Assy 2', 'order' => 80],
        'assy production #2' => ['title' => 'ASSEMBLY #2', 'short' => 'Assy 2', 'order' => 80],
        'painting production #2 dept' => ['title' => 'PAINTING #2', 'short' => 'Paint 2', 'order' => 90],
        'quality inspection 2 dept' => ['title' => 'QUALITY #2', 'short' => 'Qc 2', 'order' => 100],
        'logistic operation vehicle plant dept' => ['title' => 'LOGISTIC OPERATION VEHICLE', 'short' => 'Log. Vehicle', 'order' => 110],
        'tps group, prod. & shopfloor dev. dept' => ['title' => 'TPS-G', 'short' => 'TPS-G', 'order' => 120],
        'production dept' => ['title' => 'EPKD', 'short' => 'EPKD', 'order' => 130],
        'tr production dept' => ['title' => 'EPSD', 'short' => 'EPSD', 'order' => 140],
    ];

    /**
     * Build the full structured mapping payload filtered by query parameters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(array $filters = []): array
    {
        $currentYear = now()->year;
        $divisionId = ! empty($filters['division_id']) ? (int) $filters['division_id'] : null;
        $plantId = ! empty($filters['plant_id']) ? (int) $filters['plant_id'] : null;
        $departmentId = ! empty($filters['department_id']) ? (int) $filters['department_id'] : null;
        $levelFilter = (string) ($filters['level'] ?? 'all'); // all | KP3 | KP4 | ongoing_kp3
        $utilizationFilter = (string) ($filters['utilization'] ?? 'all'); // all | ok_both | ok_any | hito_only | mono_only | not_yet
        $search = trim((string) ($filters['search'] ?? ''));

        // Identify employees who are currently enrolled in an active/scheduled/draft batch targeting KP3.
        $ongoingKp3Map = $this->activeBatchTargetMap('KP3');

        $hasPillarCol = Schema::hasColumn('activity_plans', 'pillar');
        $hasDetailsCol = Schema::hasColumn('activity_plans', 'pillar_details');

        $activityCols = ['id', 'employee_id', 'title', 'description', 'category', 'status', 'progress_pct', 'created_at'];
        if ($hasPillarCol) {
            $activityCols[] = 'pillar';
        }
        if ($hasDetailsCol) {
            $activityCols[] = 'pillar_details';
        }

        $query = Employee::query()
            ->with([
                'plant:id,name',
                'division:id,name',
                'department:id,name',
                'activityPlans' => fn ($q) => $q->select($activityCols)->latest('id'),
            ])
            ->countable()
            ->where(function ($q) use ($currentYear) {
                $q->whereNull('retirement_year')
                    ->orWhere('retirement_year', '>', $currentYear);
            })
            ->where(function ($q) use ($ongoingKp3Map) {
                $q->whereIn('current_tps_level', ['KP3', 'KP4'])
                    ->orWhere('process_stage', 'like', '%On Going KP3%')
                    ->orWhere('process_stage', 'like', '%Ongoing KP3%');

                if ($ongoingKp3Map !== []) {
                    $q->orWhereIn('id', array_keys($ongoingKp3Map));
                }
            });

        if ($divisionId !== null) {
            $query->where('division_id', $divisionId);
        }
        if ($plantId !== null) {
            $query->where('plant_id', $plantId);
        }
        if ($departmentId !== null) {
            $query->where('department_id', $departmentId);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhereHas('department', fn ($dq) => $dq->where('name', 'like', "%{$search}%"));
            });
        }

        $employees = $query->orderBy('name')->get();

        // Transform every employee into a standardized slide-table row.
        $rows = $employees->map(function (Employee $emp) use ($currentYear, $ongoingKp3Map): array {
            $levelCode = $this->resolveLevelCode($emp, $ongoingKp3Map);
            $util = $this->resolveUtilization($emp, $ongoingKp3Map);
            $deptName = trim((string) ($emp->department?->name ?? 'Unassigned'));
            $shopMeta = $this->resolveShopMeta($deptName, $emp->division?->name);
            $age = $emp->birth_date ? max(0, $currentYear - (int) $emp->birth_date->year) : null;

            return [
                'employee_id' => (int) $emp->id,
                'noreg' => (string) $emp->username,
                'name' => strtoupper(trim((string) $emp->name)),
                'raw_name' => trim((string) $emp->name),
                'position' => (string) ($emp->position ?? ''),
                'plant' => (string) ($emp->plant?->name ?? '-'),
                'division' => strtoupper(trim((string) ($emp->division?->name ?? 'LAINNYA'))),
                'department_id' => $emp->department_id ? (int) $emp->department_id : 0,
                'department_name' => $deptName,
                'shop_key' => $shopMeta['key'],
                'shop_title' => $shopMeta['title'],
                'shop_short' => $shopMeta['short'],
                'shop_order' => $shopMeta['order'],
                'age' => $age,
                'retirement_year' => $emp->retirement_year ? (int) $emp->retirement_year : null,
                'is_retiring_soon' => $emp->isApproachingRetirement(),
                'level_code' => $levelCode, // KP3 | KP4 | ONGOING_KP3
                'level_label' => match ($levelCode) {
                    'KP4' => 'TPS KP 4',
                    'KP3' => 'TPS KP 3',
                    default => 'On Going KP3',
                },
                'level_sort' => match ($levelCode) {
                    'KP3' => 1,
                    'KP4' => 2,
                    default => 3,
                },
                'hito_ok' => $util['hito_ok'],
                'mono_ok' => $util['mono_ok'],
                'hito_text' => $util['hito_text'],
                'mono_text' => $util['mono_text'],
                'detail_lines' => $util['detail_lines'],
                'detail_text' => implode("\n", $util['detail_lines']),
                'activities_count' => $emp->activityPlans->count(),
                'utilization_role' => $emp->resolvedUtilizationRole(),
                'profile_url' => route('employees.show', $emp->id),
            ];
        });

        // Apply level & utilization filters cleanly after computing statuses.
        if ($levelFilter !== 'all') {
            $wanted = strtoupper($levelFilter);
            $rows = $rows->filter(fn (array $r): bool => $r['level_code'] === $wanted);
        }

        if ($utilizationFilter !== 'all') {
            $rows = $rows->filter(fn (array $r): bool => match ($utilizationFilter) {
                'ok_both' => $r['hito_ok'] && $r['mono_ok'],
                'ok_any' => $r['hito_ok'] || $r['mono_ok'],
                'hito_only' => $r['hito_ok'] && ! $r['mono_ok'],
                'mono_only' => ! $r['hito_ok'] && $r['mono_ok'],
                'not_yet' => ! $r['hito_ok'] && ! $r['mono_ok'],
                default => true,
            });
        }

        // Group into Shop Slides, ordered by Division -> Shop order -> Shop title.
        $shops = $rows
            ->groupBy('shop_key')
            ->map(function (Collection $shopRows) {
                $sorted = $shopRows
                    ->sortBy(fn (array $r): array => [$r['level_sort'], $r['age'] ?? 999, $r['name']])
                    ->values()
                    ->map(function (array $r, int $idx): array {
                        $r['no'] = $idx + 1;

                        return $r;
                    });

                $first = $sorted->first();
                $lv3 = $sorted->where('level_code', 'KP3')->count();
                $lv4 = $sorted->where('level_code', 'KP4')->count();
                $ongoing = $sorted->where('level_code', 'ONGOING_KP3')->count();
                $certifiedTotal = $lv3 + $lv4;
                $hitoOk = $sorted->where('hito_ok', true)->count();
                $monoOk = $sorted->where('mono_ok', true)->count();
                $utilizedAny = $sorted->filter(fn (array $r): bool => $r['hito_ok'] || $r['mono_ok'])->count();
                $rowCount = $sorted->count();

                // Determine primary division for this shop (most frequent among members).
                $primaryDivision = $sorted->countBy('division')->sortDesc()->keys()->first() ?? 'LAINNYA';
                $divOrder = self::DIVISION_ORDER[$primaryDivision] ?? 99;

                return [
                    'key' => $first['shop_key'],
                    'title' => $first['shop_title'],
                    'short' => $first['shop_short'],
                    'department_name' => $first['department_name'],
                    'division' => $primaryDivision,
                    'division_order' => $divOrder,
                    'shop_order' => $first['shop_order'],
                    'lv3' => $lv3,
                    'lv4' => $lv4,
                    'total' => $certifiedTotal, // Matches Toyota PPTX stacked bar chart (Total = Lv. 3 + Lv. 4)
                    'ongoing_kp3' => $ongoing,
                    'total_with_ongoing' => $rowCount,
                    'hito_ok' => $hitoOk,
                    'mono_ok' => $monoOk,
                    'utilized_any' => $utilizedAny,
                    'utilization_pct' => $rowCount > 0 ? (int) round(($utilizedAny / $rowCount) * 100) : 0,
                    'rows' => $sorted->all(),
                ];
            })
            ->sortBy(fn (array $s): array => [$s['division_order'], $s['shop_order'], $s['title']])
            ->values();

        // Overall KPI summary.
        $allRows = $shops->flatMap(fn (array $s) => $s['rows']);
        $totalLv3 = $shops->sum('lv3');
        $totalLv4 = $shops->sum('lv4');
        $totalCertified = $totalLv3 + $totalLv4;
        $totalOngoing = $shops->sum('ongoing_kp3');
        $totalMembers = $allRows->count();
        $totalHitoOk = $allRows->where('hito_ok', true)->count();
        $totalMonoOk = $allRows->where('mono_ok', true)->count();
        $totalUtilizedAny = $allRows->filter(fn (array $r): bool => $r['hito_ok'] || $r['mono_ok'])->count();

        $summary = [
            'shops_count' => $shops->count(),
            'total_kp' => $totalCertified,
            'lv3' => $totalLv3,
            'lv4' => $totalLv4,
            'ongoing_kp3' => $totalOngoing,
            'total_members' => $totalMembers,
            'hito_ok' => $totalHitoOk,
            'mono_ok' => $totalMonoOk,
            'hito_pct' => $totalMembers > 0 ? (int) round(($totalHitoOk / $totalMembers) * 100) : 0,
            'mono_pct' => $totalMembers > 0 ? (int) round(($totalMonoOk / $totalMembers) * 100) : 0,
            'utilized_any' => $totalUtilizedAny,
            'utilization_pct' => $totalMembers > 0 ? (int) round(($totalUtilizedAny / $totalMembers) * 100) : 0,
            'generated_at' => now()->format('d M Y H:i'),
        ];

        // Dropdown options for UI filters.
        $filterOptions = [
            'divisions' => Division::orderBy('name')->get(['id', 'name']),
            'plants' => Plant::orderBy('name')->get(['id', 'name']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
        ];

        return [
            'shops' => $shops->all(),
            'summary' => $summary,
            'filters' => [
                'division_id' => $divisionId,
                'plant_id' => $plantId,
                'department_id' => $departmentId,
                'level' => $levelFilter,
                'utilization' => $utilizationFilter,
                'search' => $search,
            ],
            'filterOptions' => $filterOptions,
        ];
    }

    /**
     * Find active batch participants currently training toward a target TPS level (e.g. KP3).
     *
     * @return array<int, string> employee_id => batch label
     */
    private function activeBatchTargetMap(string $targetLevel): array
    {
        if (! Schema::hasTable('batch_participants') || ! Schema::hasTable('batches')) {
            return [];
        }

        return BatchParticipant::query()
            ->join('batches', 'batch_participants.batch_id', '=', 'batches.id')
            ->join('employees', 'batch_participants.employee_id', '=', 'employees.id')
            ->where('employees.status', 'active')
            ->whereHas('employee', fn ($e) => $e->excludeOmddDivision())
            ->where('batches.target_tps_level', $targetLevel)
            ->whereIn('batches.status', ['scheduled', 'ongoing', 'draft'])
            ->where(function ($q) {
                $q->whereNull('batch_participants.decision')
                    ->orWhere('batch_participants.decision', 'pending');
            })
            ->pluck('batches.name', 'batch_participants.employee_id')
            ->mapWithKeys(fn ($name, $empId) => [(int) $empId => (string) $name])
            ->all();
    }

    /**
     * Resolve whether an employee is KP4, KP3, or On Going KP3.
     *
     * @param  array<int, string>  $ongoingKp3Map
     */
    private function resolveLevelCode(Employee $emp, array $ongoingKp3Map): string
    {
        $norm = $emp->normalizedTpsLevel();
        if ($norm === 'KP4') {
            return 'KP4';
        }
        if ($norm === 'KP3') {
            return 'KP3';
        }
        if (isset($ongoingKp3Map[$emp->id]) || stripos((string) $emp->process_stage, 'kp3') !== false) {
            return 'ONGOING_KP3';
        }

        return 'ONGOING_KP3';
    }

    /**
     * Compute Hitozukuri / Monozukuri OK flags and Toyota-style `HITO : ...` / `MONO : ...` lines.
     *
     * @param  array<int, string>  $ongoingKp3Map
     * @return array{hito_ok: bool, mono_ok: bool, hito_text: ?string, mono_text: ?string, detail_lines: array<int, string>}
     */
    private function resolveUtilization(Employee $emp, array $ongoingKp3Map): array
    {
        $hitoTitles = [];
        $monoTitles = [];

        foreach ($emp->activityPlans as $plan) {
            $pillars = $plan->pillarList();
            $details = $plan->pillarDetailsMap();

            if (in_array('HITOZUKURI', $pillars, true)) {
                $t = trim((string) ($details['HITOZUKURI']['title'] ?? $plan->title ?? ''));
                if ($t !== '') {
                    $hitoTitles[] = $t;
                }
            }

            if (in_array('MONOZUKURI', $pillars, true)) {
                $t = trim((string) ($details['MONOZUKURI']['title'] ?? $plan->title ?? ''));
                if ($t !== '') {
                    $monoTitles[] = $t;
                }
            }

            // Legacy activities created before the pillar column existed count as Monozukuri Kaizen themes.
            if ($pillars === [] && trim((string) $plan->title) !== '') {
                $monoTitles[] = trim((string) $plan->title);
            }
        }

        $hitoTitles = array_values(array_unique($hitoTitles));
        $monoTitles = array_values(array_unique($monoTitles));

        $hitoOk = $hitoTitles !== [];
        $monoOk = $monoTitles !== [];

        $hitoText = $hitoOk ? strtoupper(implode('; ', array_slice($hitoTitles, 0, 2))) : null;
        $monoText = $monoOk ? strtoupper(implode('; ', array_slice($monoTitles, 0, 2))) : null;

        $detailLines = [];
        if ($hitoText !== null) {
            $detailLines[] = 'HITO : '.$hitoText;
        }
        if ($monoText !== null) {
            $detailLines[] = 'MONO : '.$monoText;
        }

        // Helpful contextual fallback when no Activity has been logged yet.
        if ($detailLines === []) {
            $lastTheme = trim((string) ($emp->last_activity_theme ?? ''));
            if ($lastTheme !== '') {
                $detailLines[] = strtoupper($lastTheme);
            } elseif (isset($ongoingKp3Map[$emp->id])) {
                $detailLines[] = strtoupper('ON GOING '.$ongoingKp3Map[$emp->id]);
            } elseif ($emp->resolvedUtilizationRole() === Employee::UTILIZATION_ROLE_SUPERVISI) {
                $detailLines[] = 'SUPERVISI / MGT';
            } elseif ($emp->resolvedUtilizationRole() === Employee::UTILIZATION_ROLE_UNION) {
                $detailLines[] = 'UNION';
            }
        }

        return [
            'hito_ok' => $hitoOk,
            'mono_ok' => $monoOk,
            'hito_text' => $hitoText,
            'mono_text' => $monoText,
            'detail_lines' => $detailLines,
        ];
    }

    /**
     * Resolve canonical shop key, slide title, short badge, and sort order.
     *
     * @return array{key: string, title: string, short: string, order: int}
     */
    private function resolveShopMeta(string $deptName, ?string $divisionName): array
    {
        $normalized = strtolower(trim(preg_replace('/\s+/', ' ', $deptName) ?? ''));

        if (isset(self::SHOP_ALIASES[$normalized])) {
            $alias = self::SHOP_ALIASES[$normalized];

            return [
                'key' => strtolower(preg_replace('/[^a-z0-9]+/i', '_', $alias['title']) ?? $normalized),
                'title' => $alias['title'],
                'short' => $alias['short'],
                'order' => $alias['order'],
            ];
        }

        $cleanTitle = preg_replace('/\s+dept\.?$/i', '', trim($deptName)) ?: $deptName;
        $upperTitle = strtoupper($cleanTitle);
        $short = mb_strlen($cleanTitle) > 18 ? mb_substr($cleanTitle, 0, 16).'…' : $cleanTitle;

        return [
            'key' => 'dept_'.md5($normalized.'|'.strtolower((string) $divisionName)),
            'title' => $upperTitle,
            'short' => $short,
            'order' => 500,
        ];
    }
}
