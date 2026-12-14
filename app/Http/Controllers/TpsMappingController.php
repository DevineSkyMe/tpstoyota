<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\KaizenSaving;
use App\Support\TpsMappingBuilder;
use App\Support\TpsMappingPptxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class TpsMappingController extends Controller
{
    private ?bool $hasKaizenSavingsTable = null;

    private ?bool $hasActivityPillarColumn = null;

    public function __construct(
        private readonly TpsMappingBuilder $builder,
        private readonly TpsMappingPptxExporter $pptxExporter,
    ) {}

    private function hasKaizenSavingsTable(): bool
    {
        return $this->hasKaizenSavingsTable ??= Schema::hasTable('kaizen_savings');
    }

    private function hasActivityPillarColumn(): bool
    {
        return $this->hasActivityPillarColumn ??= Schema::hasColumn('activity_plans', 'pillar');
    }

    /**
     * Live interactive "Mapping of TPS Key Person Utilization (All Shop)" dashboard.
     */
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $mapping = $this->builder->build($filters);

        return view('reports.tps_mapping', array_merge($mapping, [
            'kp3Utilization' => $this->buildTierUtilization('KP3', $filters),
            'kp4Utilization' => $this->buildTierUtilization('KP4', $filters),
        ]));
    }

    /**
     * Return the Key Persons inside a specific slice of the Level 3 / Level 4 Utilization pies.
     */
    public function utilizationMembers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'level' => ['required', 'string', 'in:KP3,KP4'],
            'bucket' => ['required', 'string', 'in:total,productive,akan_retired,genba_active,supervisi,union,have_theme,not_yet'],
            'division_id' => ['nullable', 'integer', 'min:1'],
            'plant_id' => ['nullable', 'integer', 'min:1'],
            'department_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $level = $validated['level'];
        $bucket = $validated['bucket'];

        $employees = $this->activeEmployeesForTier($level, $validated, true);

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
     * Download native, editable PowerPoint (.pptx) matching Toyota's All-Shop Mapping template.
     */
    public function exportPptx(Request $request): BinaryFileResponse
    {
        $mapping = $this->builder->build($this->extractFilters($request));
        $filePath = $this->pptxExporter->generate($mapping);

        $scopeSlug = $this->filenameSlug($mapping['shops']);
        $filename = sprintf('Mapping_TPS_KP_Utilization_%s_%s.pptx', $scopeSlug, now()->format('Ymd'));

        return response()
            ->download($filePath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Download 16:9 widescreen PDF slides mirroring the PowerPoint presentation layout.
     */
    public function exportPdf(Request $request): Response
    {
        $mapping = $this->builder->build($this->extractFilters($request));
        $logoPath = public_path('images/toyota-logo.png');
        $logoDataUri = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('reports.tps_mapping_pdf', array_merge($mapping, [
            'logoDataUri' => $logoDataUri,
        ]))
            ->setPaper([0, 0, 960, 540])
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false);

        $scopeSlug = $this->filenameSlug($mapping['shops']);
        $filename = sprintf('Mapping_TPS_KP_Utilization_%s_%s.pdf', $scopeSlug, now()->format('Ymd'));

        return $pdf->download($filename);
    }

    /**
     * Fetch active, non-retired employees for a TPS level with Monozukuri themed activity counts.
     *
     * @param  array<string, mixed>  $scopeFilters
     * @return Collection<int, Employee>
     */
    private function activeEmployeesForTier(string $level, array $scopeFilters = [], bool $withRelations = false): Collection
    {
        $currentYear = now()->year;
        $hasPillarCol = $this->hasActivityPillarColumn();

        return Employee::query()
            ->when($withRelations, fn ($q) => $q->with(['plant:id,name', 'department:id,name']))
            ->select(['id', 'name', 'username', 'position', 'plant_id', 'division_id', 'department_id', 'retirement_year', 'utilization_role', 'current_tps_level', 'status'])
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
            ->when(! empty($scopeFilters['division_id']), fn ($q) => $q->where('division_id', (int) $scopeFilters['division_id']))
            ->when(! empty($scopeFilters['plant_id']), fn ($q) => $q->where('plant_id', (int) $scopeFilters['plant_id']))
            ->when(! empty($scopeFilters['department_id']), fn ($q) => $q->where('department_id', (int) $scopeFilters['department_id']))
            ->orderBy('name')
            ->get();
    }

    /**
     * Build the 3-Stage Utilization Donut Funnel for KP3 or KP4:
     *   Pie 1 (Total): Productive vs Retire < 4Y (Akan Retired)
     *   Pie 2 (Analysis): Active (Genba) vs Supervisi/MGT vs Union
     *   Pie 3 (Theme): Have Ind'l Theme vs Not Yet (automatically computed from activity_plans)
     * Plus bottom Monozukuri Activities count & Verified Cost Reduction (Kaizen Saving).
     *
     * @param  array<string, mixed>  $scopeFilters
     * @return array<string, mixed>
     */
    private function buildTierUtilization(string $level, array $scopeFilters = []): array
    {
        $employees = $this->activeEmployeesForTier($level, $scopeFilters);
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
     * Extract validated query filters shared across web view, PPTX, and PDF exports.
     *
     * @return array<string, mixed>
     */
    private function extractFilters(Request $request): array
    {
        return $request->validate([
            'division_id' => ['nullable', 'integer', 'min:1'],
            'plant_id' => ['nullable', 'integer', 'min:1'],
            'department_id' => ['nullable', 'integer', 'min:1'],
            'level' => ['nullable', 'string', 'in:all,KP3,KP4,ongoing_kp3'],
            'utilization' => ['nullable', 'string', 'in:all,ok_both,ok_any,hito_only,mono_only,not_yet'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
    }

    /**
     * Build a clean filename segment (e.g. "All_Shop" or "PRESS" for a single-shop export).
     *
     * @param  array<int, array<string, mixed>>  $shops
     */
    private function filenameSlug(array $shops): string
    {
        if (count($shops) === 1) {
            return Str::of((string) ($shops[0]['title'] ?? 'Shop'))
                ->replaceMatches('/[^A-Za-z0-9]+/', '_')
                ->trim('_')
                ->limit(40, '')
                ->toString() ?: 'Shop';
        }

        return 'All_Shop';
    }
}
