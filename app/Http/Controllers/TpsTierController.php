<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\KaizenSaving;
use App\Models\Kp3Target;
use App\Models\Kp4Target;
use App\Models\Plant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TpsTierController extends Controller
{
    /**
     * Display TPS Key Person 4 (KP 4) specialists and dashboard.
     */
    public function kp4(Request $request): View
    {
        $query = Employee::with(['plant', 'department'])
            ->withCount('activityPlans')
            ->where('current_tps_level', 'KP4');

        $this->applyTierFilters($query, $request);

        // Count only active, non-OMDD KP4 employees for the KPI card (OMDD remains readable in the roster).
        $totalKp4 = (clone $query)->countable()->count();
        $employees = $query->orderBy('name')->paginate(8)->withQueryString();
        $plants = Plant::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $graduationYears = Employee::where('current_tps_level', 'KP4')
            ->where('status', 'active')
            ->whereNotNull('tahun_lulus_saat_ini')
            ->where('tahun_lulus_saat_ini', '!=', '')
            ->distinct()
            ->orderByDesc('tahun_lulus_saat_ini')
            ->pluck('tahun_lulus_saat_ini');

        $kp4Journey = $this->buildKp4JourneyData(
            $request->filled('plant_id') ? $request->integer('plant_id') : null,
            $request->filled('department_id') ? $request->integer('department_id') : null
        );

        $kp4SavingAmount = Schema::hasTable('kaizen_savings')
            ? (int) KaizenSaving::where('status', KaizenSaving::STATUS_VERIFIED)
                ->whereHas('activityPlan.employee', fn (Builder $q) => $q->where('status', 'active')->where('current_tps_level', 'KP4'))
                ->sum('annualized_saving')
            : 0;

        $totalProjectsCoached = 28;
        $totalYieldSavings = KaizenSaving::formatRupiah($kp4SavingAmount, true);
        $yokotenReplications = 14;

        return view('tps.kp4', compact(
            'employees',
            'plants',
            'departments',
            'graduationYears',
            'totalKp4',
            'kp4Journey',
            'totalProjectsCoached',
            'totalYieldSavings',
            'yokotenReplications'
        ));
    }

    /**
     * Save yearly KP 4 promotion targets for upcoming years.
     */
    public function saveKp4Targets(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'targets' => ['required', 'array'],
            'targets.*' => ['nullable', 'integer', 'min:0', 'max:500'],
        ]);

        $currentYear = now()->year;
        $minYear = $currentYear + 1;
        $maxYear = max(2030, $currentYear + 10);

        foreach ($validated['targets'] as $year => $count) {
            $yearInt = (int) $year;
            if ($yearInt < $minYear || $yearInt > $maxYear) {
                continue;
            }

            Kp4Target::updateOrCreate(
                ['year' => $yearInt],
                [
                    'target_count' => max(0, (int) ($count ?? 0)),
                    'updated_by' => $request->user()?->id,
                ]
            );
        }

        return redirect()->route('tps.kp4', $request->only(['search', 'plant_id', 'department_id', 'graduation_year', 'status']))
            ->with('success', 'Target kenaikan KP 4 untuk tahun-tahun berikutnya berhasil disimpan.');
    }

    /**
     * Build the "TPS Key Person Level 4 Journey" dual-axis combo chart dataset:
     * yearly KP4 graduations, yearly retirements, future planned KP4 batches,
     * and cumulative active KP4 headcount.
     *
     * @return array<string, mixed>
     */
    private function buildKp4JourneyData(?int $plantId = null, ?int $departmentId = null): array
    {
        $currentYear = now()->year;
        $startYear = 2015;
        $endYear = max(2030, $currentYear + 4);

        $kp4Records = Employee::query()
            ->select(['id', 'tahun_lulus_saat_ini', 'registration_year', 'retirement_year', 'birth_date', 'created_at', 'status'])
            ->where('current_tps_level', 'KP4')
            ->excludeOmddDivision()
            ->when($plantId, fn (Builder $q, int $id) => $q->where('plant_id', $id))
            ->when($departmentId, fn (Builder $q, int $id) => $q->where('department_id', $id))
            ->get();

        $lv4ByYear = [];
        $pensiunByYear = [];
        $plannedByYear = [];
        $baselineTotal = 0;

        foreach ($kp4Records as $emp) {
            $gradYear = $this->resolveValidYear($emp->tahun_lulus_saat_ini)
                ?? $this->resolveValidYear($emp->registration_year)
                ?? ($emp->created_at ? (int) $emp->created_at->year : $currentYear);

            $retireYear = $this->resolveValidYear($emp->retirement_year)
                ?? ($emp->birth_date ? (int) $emp->birth_date->year + 55 : null);

            if ($gradYear < $startYear) {
                $baselineTotal++;
            } elseif ($gradYear <= $endYear) {
                $lv4ByYear[$gradYear] = ($lv4ByYear[$gradYear] ?? 0) + 1;
            }

            if ($retireYear !== null) {
                if ($retireYear < $startYear) {
                    $baselineTotal--;
                } elseif ($retireYear <= $endYear) {
                    $pensiunByYear[$retireYear] = ($pensiunByYear[$retireYear] ?? 0) + 1;
                }
            }
        }

        // Include scheduled/draft future KP4 batches as fallback planned intake when viewing overall roster.
        if (! $plantId && ! $departmentId) {
            $futureBatches = Batch::query()
                ->withCount('participants')
                ->where('target_tps_level', 'KP4')
                ->where('year', '>', $currentYear)
                ->where('year', '<=', $endYear)
                ->get();

            foreach ($futureBatches as $batch) {
                $plannedCount = $batch->participants_count > 0
                    ? (int) $batch->participants_count
                    : (int) ($batch->quota ?? 0);
                if ($plannedCount > 0) {
                    $plannedByYear[(int) $batch->year] = ($plannedByYear[(int) $batch->year] ?? 0) + $plannedCount;
                }
            }

            // Manual KP4 targets override future batch fallback counts when saved.
            if (Schema::hasTable('kp4_targets')) {
                $savedTargets = Kp4Target::whereBetween('year', [$currentYear + 1, $endYear])
                    ->pluck('target_count', 'year');

                foreach ($savedTargets as $year => $count) {
                    $plannedByYear[(int) $year] = (int) $count;
                }
            }
        }

        $years = range($startYear, $endYear);
        $targetYears = [];
        for ($y = $currentYear + 1; $y <= $endYear; $y++) {
            $targetYears[$y] = (int) ($plannedByYear[$y] ?? 0);
        }

        $lv4Series = [];
        $plannedSeries = [];
        $pensiunSeries = [];
        $totalSeries = [];
        $totalByYear = [];

        $runningTotal = max(0, $baselineTotal);

        foreach ($years as $year) {
            $lv4 = (int) ($lv4ByYear[$year] ?? 0);
            $planned = (int) ($plannedByYear[$year] ?? 0);
            $pensiun = (int) ($pensiunByYear[$year] ?? 0);

            $runningTotal = max(0, $runningTotal + $lv4 + $planned - $pensiun);

            $lv4Series[] = $lv4;
            $plannedSeries[] = $planned;
            $pensiunSeries[] = $pensiun;
            $totalSeries[] = $runningTotal;
            $totalByYear[$year] = $runningTotal;
        }

        $upcomingPensiun = 0;
        for ($y = $currentYear; $y <= $endYear; $y++) {
            $upcomingPensiun += (int) ($pensiunByYear[$y] ?? 0);
        }

        return [
            'years' => $years,
            'current_year' => $currentYear,
            'baseline_total' => max(0, $baselineTotal),
            'lv4' => $lv4Series,
            'planned' => $plannedSeries,
            'pensiun' => $pensiunSeries,
            'total' => $totalSeries,
            'target_years' => $targetYears,
            'has_planned' => array_sum($plannedSeries) > 0,
            'summary' => [
                'current_year_added' => (int) ($lv4ByYear[$currentYear] ?? 0),
                'current_year_pensiun' => (int) ($pensiunByYear[$currentYear] ?? 0),
                'current_total' => (int) ($totalByYear[$currentYear] ?? 0),
                'projected_end_year' => $endYear,
                'projected_end_total' => (int) ($totalByYear[$endYear] ?? 0),
                'upcoming_pensiun' => $upcomingPensiun,
            ],
        ];
    }

    /**
     * Apply shared search, plant, department, graduation year, and status/retirement filters.
     */
    private function applyTierFilters(Builder $query, Request $request): void
    {
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }

        if ($request->filled('plant_id')) {
            $query->where('plant_id', $request->input('plant_id'));
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->input('department_id'));
        }

        if ($request->filled('graduation_year')) {
            $query->where('tahun_lulus_saat_ini', (string) $request->input('graduation_year'));
        }

        if ($request->filled('status')) {
            $status = $request->input('status');
            $currentYear = now()->year;

            if ($status === 'akan_retired') {
                $retiredCutoffYear = $currentYear - 50;
                $query->where('status', 'active')
                    ->whereNotNull('birth_date')
                    ->whereYear('birth_date', '<', $retiredCutoffYear);
            } elseif ($status === 'pensiun') {
                $query->where(function (Builder $q) use ($currentYear) {
                    $q->where('status', 'inactive')
                        ->orWhere(function (Builder $sub) use ($currentYear) {
                            $sub->whereNotNull('retirement_year')
                                ->where('retirement_year', '<=', $currentYear);
                        });
                });
            } elseif (in_array($status, ['active', 'inactive'], true)) {
                $query->where('status', $status);
            } else {
                $query->where('status', 'active');
            }
        } else {
            // Default roster shows only active employees; inactive/exited employees are excluded unless explicitly selected.
            $query->where('status', 'active');
        }
    }

    private function resolveValidYear(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $year = (int) $value;

        return ($year >= 1990 && $year <= 2100) ? $year : null;
    }

    /**
     * Display TPS Key Person 3 (KP 3) implementers and pipeline dashboard.
     */
    public function kp3(Request $request): View
    {
        $query = Employee::with(['plant', 'department'])
            ->withCount('activityPlans')
            ->where('current_tps_level', 'KP3');

        $this->applyTierFilters($query, $request);

        $totalKp3 = (clone $query)->countable()->count();
        $employees = $query->orderBy('name')->paginate(8)->withQueryString();
        $plants = Plant::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        $kp3Journey = $this->buildKp3JourneyData(
            $request->filled('plant_id') ? $request->integer('plant_id') : null,
            $request->filled('department_id') ? $request->integer('department_id') : null
        );

        // pipelineToKp4: employees with KP3 who have at least one candidate record.
        // withExists avoids a PHP filter loop — O(log N) subquery.
        $pipelineToKp4 = Employee::where('current_tps_level', 'KP3')
            ->countable()
            ->whereHas('workshopCandidates')
            ->count();
        $activeGenbaKaizen = 19;
        $certificationPassRate = '92%';

        return view('tps.kp3', compact(
            'employees',
            'plants',
            'departments',
            'totalKp3',
            'kp3Journey',
            'pipelineToKp4',
            'activeGenbaKaizen',
            'certificationPassRate'
        ));
    }

    /**
     * Save yearly KP 3 participant targets for current & upcoming years.
     */
    public function saveKp3Targets(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'targets' => ['required', 'array'],
            'targets.*' => ['nullable', 'integer', 'min:0', 'max:500'],
        ]);

        $currentYear = now()->year;
        $maxYear = max(2030, $currentYear + 10);

        foreach ($validated['targets'] as $year => $count) {
            $yearInt = (int) $year;
            if ($yearInt < $currentYear || $yearInt > $maxYear) {
                continue;
            }

            Kp3Target::updateOrCreate(
                ['year' => $yearInt],
                [
                    'target_count' => max(0, (int) ($count ?? 0)),
                    'updated_by' => $request->user()?->id,
                ]
            );
        }

        return redirect()->route('tps.kp3', $request->only(['search', 'plant_id', 'department_id', 'status']))
            ->with('success', 'Target kenaikan KP 3 untuk tahun-tahun berikutnya berhasil disimpan.');
    }

    /**
     * Build the 4-bar "TPS Key Person Level 3 Journey" dual-axis combo chart dataset:
     * Peserta, Lv 3, Level up4, Pensiun (left axis) + cumulative Total line (right axis).
     *
     * @return array<string, mixed>
     */
    private function buildKp3JourneyData(?int $plantId = null, ?int $departmentId = null): array
    {
        $currentYear = now()->year;
        $startYear = 2014;
        $endYear = max(2030, $currentYear + 4);

        $records = Employee::query()
            ->select(['id', 'current_tps_level', 'tahun_lulus_saat_ini', 'registration_year', 'retirement_year', 'birth_date', 'created_at', 'status'])
            ->whereIn('current_tps_level', ['KP3', 'KP4'])
            ->excludeOmddDivision()
            ->when($plantId, fn (Builder $q, int $id) => $q->where('plant_id', $id))
            ->when($departmentId, fn (Builder $q, int $id) => $q->where('department_id', $id))
            ->get();

        $actualPesertaByYear = [];
        $levelUp4ByYear = [];
        $pensiunByYear = [];
        $baselineTotal = 0;

        foreach ($records as $emp) {
            $entryYear = $this->resolveValidYear($emp->registration_year)
                ?? $this->resolveValidYear($emp->tahun_lulus_saat_ini)
                ?? ($emp->created_at ? (int) $emp->created_at->year : $currentYear);

            if ($entryYear < $startYear) {
                $baselineTotal++;
            } elseif ($entryYear <= $endYear) {
                $actualPesertaByYear[$entryYear] = ($actualPesertaByYear[$entryYear] ?? 0) + 1;
            }

            if ($emp->current_tps_level === 'KP4') {
                $grad4Year = $this->resolveValidYear($emp->tahun_lulus_saat_ini);
                if ($grad4Year !== null) {
                    if ($grad4Year < $startYear) {
                        $baselineTotal--;
                    } elseif ($grad4Year <= $endYear) {
                        $levelUp4ByYear[$grad4Year] = ($levelUp4ByYear[$grad4Year] ?? 0) + 1;
                    }
                }
            } else {
                // KP3 retirement tracking
                $retireYear = $this->resolveValidYear($emp->retirement_year)
                    ?? ($emp->birth_date ? (int) $emp->birth_date->year + 55 : null);

                if ($retireYear !== null) {
                    if ($retireYear < $startYear) {
                        $baselineTotal--;
                    } elseif ($retireYear <= $endYear) {
                        $pensiunByYear[$retireYear] = ($pensiunByYear[$retireYear] ?? 0) + 1;
                    }
                }
            }
        }

        // Load future/current KP3 batch quotas as fallback & manual kp3_targets override (overall roster).
        $targetByYear = [];
        if (! $plantId && ! $departmentId) {
            $futureBatches = Batch::query()
                ->withCount('participants')
                ->where('target_tps_level', 'KP3')
                ->where('year', '>=', $currentYear)
                ->where('year', '<=', $endYear)
                ->get();

            foreach ($futureBatches as $batch) {
                $plannedCount = $batch->participants_count > 0
                    ? (int) $batch->participants_count
                    : (int) ($batch->quota ?? 0);
                if ($plannedCount > 0) {
                    $targetByYear[(int) $batch->year] = ($targetByYear[(int) $batch->year] ?? 0) + $plannedCount;
                }
            }

            if (Schema::hasTable('kp3_targets')) {
                $savedTargets = Kp3Target::whereBetween('year', [$currentYear, $endYear])
                    ->pluck('target_count', 'year');

                foreach ($savedTargets as $year => $count) {
                    $targetByYear[(int) $year] = (int) $count;
                }
            }
        }

        $years = range($startYear, $endYear);
        $targetYears = [];
        for ($y = $currentYear; $y <= $endYear; $y++) {
            $targetYears[$y] = (int) ($targetByYear[$y] ?? 0);
        }

        $pesertaSeries = [];
        $actualPesertaSeries = [];
        $lv3Series = [];
        $levelUp4Series = [];
        $pensiunSeries = [];
        $totalSeries = [];
        $totalByYear = [];

        $runningTotal = max(0, $baselineTotal);

        foreach ($years as $year) {
            $actualPeserta = (int) ($actualPesertaByYear[$year] ?? 0);
            $peserta = $year > $currentYear
                ? (int) ($targetByYear[$year] ?? 0)
                : ($year === $currentYear && isset($targetByYear[$year]) && $targetByYear[$year] > 0
                    ? max($actualPeserta, (int) $targetByYear[$year])
                    : $actualPeserta);

            $levelUp4 = (int) ($levelUp4ByYear[$year] ?? 0);
            $pensiun = (int) ($pensiunByYear[$year] ?? 0);
            $lv3 = max(0, $peserta - $levelUp4 - $pensiun);

            $runningTotal = max(0, $runningTotal + $lv3 - $levelUp4 - $pensiun);

            $pesertaSeries[] = $peserta;
            $actualPesertaSeries[] = $actualPeserta;
            $lv3Series[] = $lv3;
            $levelUp4Series[] = $levelUp4;
            $pensiunSeries[] = $pensiun;
            $totalSeries[] = $runningTotal;
            $totalByYear[$year] = $runningTotal;
        }

        $upcomingPensiun = 0;
        for ($y = $currentYear; $y <= $endYear; $y++) {
            $upcomingPensiun += (int) ($pensiunByYear[$y] ?? 0);
        }

        return [
            'years' => $years,
            'current_year' => $currentYear,
            'baseline_total' => max(0, $baselineTotal),
            'peserta' => $pesertaSeries,
            'actual_peserta' => $actualPesertaSeries,
            'lv3' => $lv3Series,
            'level_up4' => $levelUp4Series,
            'pensiun' => $pensiunSeries,
            'total' => $totalSeries,
            'target_years' => $targetYears,
            'summary' => [
                'current_year_peserta' => $pesertaSeries[array_search($currentYear, $years, true)] ?? 0,
                'current_total' => (int) ($totalByYear[$currentYear] ?? 0),
                'projected_end_year' => $endYear,
                'projected_end_total' => (int) ($totalByYear[$endYear] ?? 0),
                'upcoming_pensiun' => $upcomingPensiun,
            ],
        ];
    }

    /**
     * Display TPS Advance (KP 1 & Advance / Entry & Practitioner) practitioners.
     */
    public function advance(Request $request): View
    {
        $query = Employee::with(['plant', 'department'])
            ->withCount('activityPlans')
            ->whereIn('current_tps_level', ['KP1', 'Advance']);

        $this->applyTierFilters($query, $request);

        $totalAdvance = (clone $query)->countable()->count();
        $employees = $query->orderBy('name')->paginate(8)->withQueryString();
        $plants = Plant::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        $readinessScore = '84%';
        $completed5SCourses = 32;
        $mentorshipPairs = 18;

        return view('tps.advance', compact(
            'employees',
            'plants',
            'departments',
            'totalAdvance',
            'readinessScore',
            'completed5SCourses',
            'mentorshipPairs'
        ));
    }
}
