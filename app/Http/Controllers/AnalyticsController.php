<?php

namespace App\Http\Controllers;

use App\Models\ActivityPlan;
use App\Models\Department;
use App\Models\Employee;
use App\Models\KaizenSaving;
use App\Models\Plant;
use App\Models\Workshop;
use App\Models\WorkshopEvaluation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    private ?bool $hasKaizenSavingsTable = null;

    private ?bool $hasActivityPillarColumn = null;

    private function hasKaizenSavingsTable(): bool
    {
        return $this->hasKaizenSavingsTable ??= Schema::hasTable('kaizen_savings');
    }

    private function hasActivityPillarColumn(): bool
    {
        return $this->hasActivityPillarColumn ??= Schema::hasColumn('activity_plans', 'pillar');
    }
    /**
     * Display the comprehensive TPS-G Analytics & Kaizen Intelligence Dashboard.
     */
    public function index(): View
    {
        $currentYear = now()->year;
        $yearStr = (string) $currentYear;

        // 1. Overall System KPIs & TPS promotion growth for the current year — single aggregate query.
        $empKpi = Employee::selectRaw(
            "COUNT(*) as total,
             SUM(CASE WHEN current_tps_level = 'KP4' THEN 1 ELSE 0 END) as kp4,
             SUM(CASE WHEN current_tps_level = 'KP3' THEN 1 ELSE 0 END) as kp3,
             SUM(CASE WHEN current_tps_level IN ('KP1', 'Advance') THEN 1 ELSE 0 END) as advance,
             SUM(CASE
                 WHEN current_tps_level = 'KP4'
                  AND tahun_lulus_saat_ini = ?
                  AND previous_tps_level IS NOT NULL
                  AND previous_tps_level != ''
                  AND previous_tps_level != 'KP4'
                 THEN 1 ELSE 0 END) as kp4_promoted_in,
             SUM(CASE
                 WHEN current_tps_level = 'KP3'
                  AND tahun_lulus_saat_ini = ?
                  AND previous_tps_level IS NOT NULL
                  AND previous_tps_level != ''
                  AND previous_tps_level NOT IN ('KP3', 'KP4')
                 THEN 1 ELSE 0 END) as kp3_promoted_in,
             SUM(CASE
                 WHEN current_tps_level = 'KP4'
                  AND tahun_lulus_saat_ini = ?
                  AND previous_tps_level = 'KP3'
                 THEN 1 ELSE 0 END) as kp3_promoted_out",
            [$yearStr, $yearStr, $yearStr]
        )->first();

        $totalEmployees = (int) ($empKpi?->total ?? 0);
        $totalKp4 = (int) ($empKpi?->kp4 ?? 0);
        $totalKp3 = (int) ($empKpi?->kp3 ?? 0);
        $totalAdvance = (int) ($empKpi?->advance ?? 0);

        $kp4PromotedIn = (int) ($empKpi?->kp4_promoted_in ?? 0);
        $kp4Baseline = max(0, $totalKp4 - $kp4PromotedIn);
        $kp4Growth = [
            'promoted_in' => $kp4PromotedIn,
            'pct' => $kp4PromotedIn === 0
                ? 0
                : ($kp4Baseline > 0 ? round(($kp4PromotedIn / $kp4Baseline) * 100, 1) : 100),
        ];

        $kp3PromotedIn = (int) ($empKpi?->kp3_promoted_in ?? 0);
        $kp3PromotedOut = (int) ($empKpi?->kp3_promoted_out ?? 0);
        $kp3Net = $kp3PromotedIn - $kp3PromotedOut;
        $kp3Baseline = max(0, $totalKp3 - $kp3Net);
        $kp3Growth = [
            'promoted_in' => $kp3PromotedIn,
            'promoted_out' => $kp3PromotedOut,
            'net' => $kp3Net,
            'pct' => $kp3Net === 0
                ? 0
                : ($kp3Baseline > 0
                    ? round(($kp3Net / $kp3Baseline) * 100, 1)
                    : ($kp3Net > 0 ? 100 : -100)),
        ];

        // 2. Kaizen & Project Performance — single aggregate query.
        $actKpi = ActivityPlan::selectRaw(
            "COUNT(*) as total, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed"
        )->first();
        $totalKaizen = (int) ($actKpi?->total ?? 0);
        $completedKaizen = (int) ($actKpi?->completed ?? 0);
        $completionRate = $totalKaizen > 0 ? round(($completedKaizen / $totalKaizen) * 100) : 0;

        // 3. Workshop Pass Rate — single aggregate query.
        $evalKpi = WorkshopEvaluation::selectRaw(
            "COUNT(*) as total, SUM(CASE WHEN final_decision = 'pass' THEN 1 ELSE 0 END) as passed"
        )->first();
        $totalEvaluations = (int) ($evalKpi?->total ?? 0);
        $passedCount = (int) ($evalKpi?->passed ?? 0);
        $passRate = $totalEvaluations > 0 ? round(($passedCount / $totalEvaluations) * 100) : 0;

        // 4. Plant Distribution — was O(P×3) extra queries per plant.
        //    Fixed: single GROUP BY query pulls all level counts in one round-trip → O(E log E) in DB.
        /** @var Collection<int, object{plant_id: int, level: string, cnt: int}> $levelRows */
        $levelRows = DB::table('employees')
            ->selectRaw('plant_id, current_tps_level as level, COUNT(*) as cnt')
            ->whereNotNull('plant_id')
            ->groupBy('plant_id', 'current_tps_level')
            ->get()
            ->groupBy('plant_id');

        $plants = Plant::withCount(['employees'])
            ->orderBy('name')
            ->get()
            ->map(function ($plant) use ($levelRows) {
                $rows = $levelRows->get($plant->id, collect());
                $byLevel = $rows->keyBy('level');

                return [
                    'id' => $plant->id,
                    'name' => $plant->name,
                    'total' => $plant->employees_count,
                    'kp4' => (int) ($byLevel->get('KP4')?->cnt ?? 0),
                    'kp3' => (int) ($byLevel->get('KP3')?->cnt ?? 0),
                    'advance' => (int) ($byLevel->get('KP1')?->cnt ?? 0) + (int) ($byLevel->get('Advance')?->cnt ?? 0),
                ];
            });

        // 5. Department Kaizen Performance & Real Verified Kaizen Savings.
        $deptSavings = collect();
        $savingOverview = [
            'target_total' => 0,
            'verified_total' => 0,
            'net_total' => 0,
            'verified_count' => 0,
            'pending_count' => 0,
            'achievement_pct' => 0,
        ];

        if ($this->hasKaizenSavingsTable()) {
            $deptSavings = DB::table('kaizen_savings as ks')
                ->join('activity_plans as ap', 'ks.activity_plan_id', '=', 'ap.id')
                ->join('employees as e', 'ap.employee_id', '=', 'e.id')
                ->where('ks.status', KaizenSaving::STATUS_VERIFIED)
                ->whereNotNull('e.department_id')
                ->groupBy('e.department_id')
                ->selectRaw('e.department_id, SUM(ks.annualized_saving) as verified_saving, COUNT(ks.id) as verified_projects')
                ->get()
                ->keyBy('department_id');

            $sv = DB::table('kaizen_savings')
                ->selectRaw(
                    "COALESCE(SUM(target_annual_saving), 0) as target_total,
                     COALESCE(SUM(CASE WHEN status = 'verified' THEN annualized_saving ELSE 0 END), 0) as verified_total,
                     COALESCE(SUM(CASE WHEN status = 'verified' THEN net_saving ELSE 0 END), 0) as net_total,
                     SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified_count,
                     SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count"
                )
                ->first();

            $targetTotal = (int) ($sv?->target_total ?? 0);
            $verifiedTotal = (int) ($sv?->verified_total ?? 0);

            $savingOverview = [
                'target_total' => $targetTotal,
                'verified_total' => $verifiedTotal,
                'net_total' => (int) ($sv?->net_total ?? 0),
                'verified_count' => (int) ($sv?->verified_count ?? 0),
                'pending_count' => (int) ($sv?->pending_count ?? 0),
                'achievement_pct' => $targetTotal > 0 ? round(($verifiedTotal / $targetTotal) * 100, 1) : 0,
            ];
        }

        $departments = Department::withCount('employees')
            ->get()
            ->map(function (Department $dept) use ($deptSavings): Department {
                $row = $deptSavings->get($dept->id);
                $dept->verified_saving = (int) ($row?->verified_saving ?? 0);
                $dept->verified_projects = (int) ($row?->verified_projects ?? 0);

                return $dept;
            })
            ->sortByDesc(fn (Department $d): array => [$d->verified_saving, $d->employees_count])
            ->take(6)
            ->values();

        // 6. Level 3 & Level 4 Utilization 3-Stage Donut Funnels (Total -> Analysis -> Theme + Activities & Saving)
        $kp3Utilization = $this->buildTierUtilization('KP3');
        $kp4Utilization = $this->buildTierUtilization('KP4');

        return view('analytics.index', compact(
            'currentYear',
            'totalEmployees',
            'totalKp4',
            'totalKp3',
            'totalAdvance',
            'kp4Growth',
            'kp3Growth',
            'totalKaizen',
            'completedKaizen',
            'completionRate',
            'totalEvaluations',
            'passedCount',
            'passRate',
            'plants',
            'departments',
            'savingOverview',
            'kp3Utilization',
            'kp4Utilization'
        ));
    }

    /**
     * Return the Key Persons inside a specific slice of the Level 3 / Level 4 Utilization pies.
     */
    public function utilizationMembers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'level' => ['required', 'string', 'in:KP3,KP4'],
            'bucket' => ['required', 'string', 'in:total,productive,akan_retired,genba_active,supervisi,union,have_theme,not_yet'],
        ]);

        $level = $validated['level'];
        $bucket = $validated['bucket'];

        $employees = $this->activeEmployeesForTier($level, true);

        $filtered = match ($bucket) {
            'total' => $employees,
            'akan_retired' => $employees->filter(fn (Employee $e) => $e->isApproachingRetirement()),
            'productive' => $employees->reject(fn (Employee $e) => $e->isApproachingRetirement()),
            'genba_active' => $employees->reject(fn (Employee $e) => $e->isApproachingRetirement())
                ->filter(fn (Employee $e) => $e->resolvedUtilizationRole() === Employee::UTILIZATION_ROLE_ACTIVE),
            'supervisi' => $employees->reject(fn (Employee $e) => $e->isApproachingRetirement())
                ->filter(fn (Employee $e) => $e->resolvedUtilizationRole() === Employee::UTILIZATION_ROLE_SUPERVISI),
            'union' => $employees->reject(fn (Employee $e) => $e->isApproachingRetirement())
                ->filter(fn (Employee $e) => $e->resolvedUtilizationRole() === Employee::UTILIZATION_ROLE_UNION),
            'have_theme' => $employees->reject(fn (Employee $e) => $e->isApproachingRetirement())
                ->filter(fn (Employee $e) => $e->resolvedUtilizationRole() === Employee::UTILIZATION_ROLE_ACTIVE && (int) $e->themed_activities_count > 0),
            'not_yet' => $employees->reject(fn (Employee $e) => $e->isApproachingRetirement())
                ->filter(fn (Employee $e) => $e->resolvedUtilizationRole() === Employee::UTILIZATION_ROLE_ACTIVE && (int) $e->themed_activities_count === 0),
        };

        $bucketLabels = [
            'total' => 'Total Personel Aktif',
            'productive' => 'Productive (Aktif Non-Pensiun)',
            'akan_retired' => 'Akan Retired (Retire < 4Y)',
            'genba_active' => 'Active di Genba',
            'supervisi' => $level === 'KP4' ? 'MGT / Supervisi' : 'Supervisi',
            'union' => 'Union',
            'have_theme' => 'Sudah Punya Theme Monozukuri',
            'not_yet' => 'Belum Punya Theme Monozukuri (Not Yet)',
        ];

        $members = $filtered->values()->map(fn (Employee $emp) => [
            'id' => $emp->id,
            'name' => $emp->name,
            'nik' => $emp->username,
            'position' => $emp->position,
            'plant' => $emp->plant?->name,
            'department' => $emp->department?->name,
            'retirement_year' => $emp->retirement_year,
            'utilization_role' => $emp->resolvedUtilizationRole(),
            'activities_count' => (int) $emp->themed_activities_count,
            'url' => route('employees.show', $emp->id),
        ]);

        return response()->json([
            'level' => $level,
            'bucket' => $bucket,
            'bucket_label' => $bucketLabels[$bucket] ?? $bucket,
            'total' => $members->count(),
            'members' => $members,
        ]);
    }

    /**
     * Admin quick-update for an employee's Utilization Role ('active', 'supervisi', 'union').
     */
    public function updateUtilizationRole(Request $request, Employee $employee): JsonResponse
    {
        $validated = $request->validate([
            'utilization_role' => ['required', 'string', 'in:'.implode(',', array_keys(Employee::UTILIZATION_ROLES))],
        ]);

        $employee->update(['utilization_role' => $validated['utilization_role']]);

        return response()->json([
            'ok' => true,
            'employee_id' => $employee->id,
            'utilization_role' => $employee->utilization_role,
        ]);
    }

    /**
     * Fetch active, non-retired employees for a TPS level with Monozukuri themed activity counts.
     *
     * @return Collection<int, Employee>
     */
    private function activeEmployeesForTier(string $level, bool $withRelations = false): Collection
    {
        $currentYear = now()->year;
        $hasPillarCol = $this->hasActivityPillarColumn();

        return Employee::query()
            ->when($withRelations, fn ($q) => $q->with(['plant:id,name', 'department:id,name']))
            ->select(['id', 'name', 'username', 'position', 'plant_id', 'department_id', 'retirement_year', 'utilization_role', 'current_tps_level', 'status'])
            ->withCount([
                'activityPlans as themed_activities_count' => function ($q) use ($hasPillarCol) {
                    $q->whereNotNull('title')->where('title', '!=', '');
                    if ($hasPillarCol) {
                        $q->where('pillar', 'like', '%MONOZUKURI%');
                    }
                },
            ])
            ->where('current_tps_level', $level)
            ->where('status', 'active')
            ->where(function ($q) use ($currentYear) {
                $q->whereNull('retirement_year')
                    ->orWhere('retirement_year', '>', $currentYear);
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Build the 3-Stage Utilization Donut Funnel for KP3 or KP4:
     *   Pie 1 (Total): Productive vs Retire < 4Y (Akan Retired)
     *   Pie 2 (Analysis): Active (Genba) vs Supervisi/MGT vs Union
     *   Pie 3 (Theme): Have Ind'l Theme vs Not Yet (automatically computed from activity_plans)
     * Plus bottom Activities count (Hitozukuri/Monozukuri) & Verified Cost Reduction (Kaizen Saving).
     *
     * @return array<string, mixed>
     */
    private function buildTierUtilization(string $level): array
    {
        $employees = $this->activeEmployeesForTier($level);
        $total = $employees->count();

        $akanRetired = $employees->filter(fn (Employee $e) => $e->isApproachingRetirement());
        $productive = $employees->reject(fn (Employee $e) => $e->isApproachingRetirement());

        $genbaActive = $productive->filter(fn (Employee $e) => $e->resolvedUtilizationRole() === Employee::UTILIZATION_ROLE_ACTIVE);
        $supervisi = $productive->filter(fn (Employee $e) => $e->resolvedUtilizationRole() === Employee::UTILIZATION_ROLE_SUPERVISI);
        $union = $productive->filter(fn (Employee $e) => $e->resolvedUtilizationRole() === Employee::UTILIZATION_ROLE_UNION);

        $haveTheme = $genbaActive->filter(fn (Employee $e) => (int) $e->themed_activities_count > 0);
        $notYet = $genbaActive->filter(fn (Employee $e) => (int) $e->themed_activities_count === 0);

        $empIds = $employees->pluck('id');
        $activitiesTotal = 0;
        $verifiedSaving = 0;

        if ($empIds->isNotEmpty()) {
            $hasPillarCol = $this->hasActivityPillarColumn();

            $activitiesTotal = (int) DB::table('activity_plans')
                ->whereIn('employee_id', $empIds)
                ->when($hasPillarCol, fn ($q) => $q->where('pillar', 'like', '%MONOZUKURI%'))
                ->count();

            if ($this->hasKaizenSavingsTable()) {
                $verifiedSaving = (int) DB::table('kaizen_savings as ks')
                    ->join('activity_plans as ap', 'ks.activity_plan_id', '=', 'ap.id')
                    ->whereIn('ap.employee_id', $empIds)
                    ->when($hasPillarCol, fn ($q) => $q->where('ap.pillar', 'like', '%MONOZUKURI%'))
                    ->where('ks.status', KaizenSaving::STATUS_VERIFIED)
                    ->sum('ks.annualized_saving');
            }
        }

        $totalCount = $total;
        $productiveCount = $productive->count();
        $akanRetiredCount = $akanRetired->count();
        $genbaCount = $genbaActive->count();
        $supervisiCount = $supervisi->count();
        $unionCount = $union->count();
        $haveThemeCount = $haveTheme->count();
        $notYetCount = $notYet->count();

        return [
            'level' => $level,
            'title' => $level === 'KP3' ? 'LEVEL 3 UTILIZATION' : 'LEVEL 4 UTILIZATION',
            'supervisi_label' => $level === 'KP4' ? 'MGT / Supervisi' : 'Supervisi',
            'total' => $totalCount,
            'productive' => $productiveCount,
            'akan_retired' => $akanRetiredCount,
            'genba_active' => $genbaCount,
            'supervisi' => $supervisiCount,
            'union' => $unionCount,
            'have_theme' => $haveThemeCount,
            'not_yet' => $notYetCount,
            'utilization_pct' => $totalCount > 0 ? (int) round(($haveThemeCount / $totalCount) * 100) : 0,
            'theme_coverage_pct' => $genbaCount > 0 ? (int) round(($haveThemeCount / $genbaCount) * 100) : 0,
            'activities_total' => $activitiesTotal,
            'verified_saving' => $verifiedSaving,
            'verified_saving_formatted' => KaizenSaving::formatRupiah($verifiedSaving, true),
            'verified_saving_full' => KaizenSaving::formatRupiah($verifiedSaving),
        ];
    }

    /**
     * Return the Key Persons that belong to a plant + TPS tier group.
     *
     * Used by the cross-plant distribution bars on the analytics dashboard:
     * clicking a bar segment asks this endpoint who is inside that tier so
     * the page can list them in a modal.
     */
    public function members(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plant_id' => ['required', 'integer', 'exists:plants,id'],
            'tier' => ['required', 'string', 'in:kp4,kp3,advance,all'],
        ]);

        $levels = match ($validated['tier']) {
            'kp4' => ['KP4'],
            'kp3' => ['KP3'],
            'advance' => ['KP1', 'Advance'],
            default => ['KP1', 'Advance', 'KP3', 'KP4'],
        };

        $plant = Plant::findOrFail($validated['plant_id']);

        $members = Employee::with('department')
            ->where('plant_id', $plant->id)
            ->whereIn('current_tps_level', $levels)
            ->orderBy('name')
            ->get()
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'name' => $employee->name,
                'nik' => $employee->username,
                'position' => $employee->position,
                'department' => $employee->department?->name,
                'level' => $employee->current_tps_level,
                'url' => route('employees.show', $employee->id),
            ])
            ->values();

        return response()->json([
            'plant' => $plant->name,
            'tier' => $validated['tier'],
            'total' => $members->count(),
            'members' => $members,
        ]);
    }
}
