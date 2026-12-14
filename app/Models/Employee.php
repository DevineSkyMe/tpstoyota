<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    public const UTILIZATION_ROLE_ACTIVE = 'active';

    public const UTILIZATION_ROLE_SUPERVISI = 'supervisi';

    public const UTILIZATION_ROLE_UNION = 'union';

    public const UTILIZATION_ROLES = [
        self::UTILIZATION_ROLE_ACTIVE => 'Active (Genba)',
        self::UTILIZATION_ROLE_SUPERVISI => 'Supervisi / MGT',
        self::UTILIZATION_ROLE_UNION => 'Union',
    ];

    protected $fillable = [
        'name',
        'username',
        'birth_date',
        'position',
        'photo',
        'certificate',
        'current_tps_level',
        'previous_tps_level',
        'tahun_lulus_terakhir',
        'tahun_lulus_saat_ini',
        'last_activity_theme',
        'last_activity_type',
        'batch',
        'registration_year',
        'retirement_year',
        'process_stage',
        'status',
        'utilization_role',
        'plant_id',
        'division_id',
        'department_id',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'registration_year' => 'integer',
            'retirement_year' => 'integer',
        ];
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function userAccount(): HasOne
    {
        return $this->hasOne(UserAccount::class);
    }

    public function activityPlans(): HasMany
    {
        return $this->hasMany(ActivityPlan::class);
    }

    public function workshopCandidates(): HasMany
    {
        return $this->hasMany(WorkshopCandidate::class);
    }

    public function workshopParticipants(): HasMany
    {
        return $this->hasMany(WorkshopParticipant::class);
    }

    public function batchParticipants(): HasMany
    {
        return $this->hasMany(BatchParticipant::class);
    }

    public function workshopEvaluations(): HasMany
    {
        return $this->hasMany(WorkshopEvaluation::class);
    }

    /**
     * Check whether this employee belongs to the OMDD (instructor/assessor) division.
     * OMDD employees remain visible in directories, but are excluded from KPI counts and batches.
     */
    public function isOmddDivision(): bool
    {
        $divisionName = strtoupper(trim((string) ($this->division?->name ?? '')));

        return $divisionName === 'OMDD'
            || str_starts_with($divisionName, 'OMDD ')
            || str_contains($divisionName, '(OMDD)');
    }

    /**
     * Exclude employees belonging to the OMDD division (trainers/instructors).
     */
    public function scopeExcludeOmddDivision(Builder $query): Builder
    {
        return $query->whereNotExists(function (QueryBuilder $sub) {
            $sub->select(DB::raw(1))
                ->from('divisions')
                ->whereColumn('divisions.id', 'employees.division_id')
                ->where(function (QueryBuilder $dq) {
                    $dq->whereRaw('UPPER(TRIM(divisions.name)) = ?', ['OMDD'])
                        ->orWhereRaw('UPPER(TRIM(divisions.name)) LIKE ?', ['OMDD %'])
                        ->orWhereRaw('UPPER(TRIM(divisions.name)) LIKE ?', ['%(OMDD)%']);
                });
        });
    }

    /**
     * Scope to active employees outside the OMDD division (countable KPI & batch-eligible participants).
     */
    public function scopeCountable(Builder $query): Builder
    {
        return $query->where('employees.status', 'active')
            ->excludeOmddDivision();
    }

    /**
     * Apply the same non-OMDD division constraint to a raw Query\Builder query.
     */
    public static function applyNotOmddConstraint(QueryBuilder $query, string $employeeTable = 'employees'): void
    {
        $query->whereNotExists(function (QueryBuilder $sub) use ($employeeTable) {
            $sub->select(DB::raw(1))
                ->from('divisions')
                ->whereColumn('divisions.id', "{$employeeTable}.division_id")
                ->where(function (QueryBuilder $dq) {
                    $dq->whereRaw('UPPER(TRIM(divisions.name)) = ?', ['OMDD'])
                        ->orWhereRaw('UPPER(TRIM(divisions.name)) LIKE ?', ['OMDD %'])
                        ->orWhereRaw('UPPER(TRIM(divisions.name)) LIKE ?', ['%(OMDD)%']);
                });
        });
    }

    /**
     * Determine if an active employee is approaching/past retirement age (> 50 years from birth year).
     */
    public function isRetiredByAge(): bool
    {
        if ($this->status !== 'active' || ! $this->birth_date) {
            return false;
        }

        return (now()->year - (int) $this->birth_date->year) > 50;
    }

    /**
     * Determine if an active employee falls into the "Akan Retired / Retire < 4Y" bucket.
     */
    public function isApproachingRetirement(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->isRetiredByAge()) {
            return true;
        }

        if ($this->retirement_year) {
            $remaining = (int) $this->retirement_year - now()->year;

            return $remaining > 0 && $remaining <= 4;
        }

        return false;
    }

    /**
     * Resolve the utilization role used in Pie 2 (Analysis): 'active' (Genba), 'supervisi' (Supervisi/MGT), or 'union'.
     * Uses explicit `utilization_role` when set; falls back to position heuristics when unset.
     */
    public function resolvedUtilizationRole(): string
    {
        $explicit = strtolower(trim((string) ($this->utilization_role ?? '')));
        if (array_key_exists($explicit, self::UTILIZATION_ROLES)) {
            return $explicit;
        }

        $pos = strtolower(trim((string) ($this->position ?? '')));
        if ($pos !== '') {
            if (str_contains($pos, 'union') || str_contains($pos, 'serikat') || str_contains($pos, 'sp lem')) {
                return self::UTILIZATION_ROLE_UNION;
            }
            if (
                str_contains($pos, 'departemen head')
                || str_contains($pos, 'dept head')
                || str_contains($pos, 'division head')
                || str_contains($pos, 'dph')
                || str_contains($pos, 'manager')
                || str_contains($pos, 'mgt')
                || str_contains($pos, 'supervisor')
                || str_contains($pos, 'supervisi')
            ) {
                return self::UTILIZATION_ROLE_SUPERVISI;
            }
        }

        return self::UTILIZATION_ROLE_ACTIVE;
    }

    /**
     * Canonical TPS level ladder from lowest to highest.
     */
    public const TPS_LEVELS = ['KP1', 'Advance', 'KP3', 'KP4'];

    /**
     * OMDD rubric criteria (columns ws_1..ws_7) with human readable labels.
     */
    public const EVALUATION_CRITERIA = [
        'ws_1' => 'Problem Identification',
        'ws_2' => 'Root Cause Analysis',
        'ws_3' => 'Countermeasure & Yokoten',
        'ws_4' => 'Presentation & Coaching',
        'ws_5' => 'Genba & Safety',
        'ws_6' => 'Standardization',
        'ws_7' => 'Team Leadership',
    ];

    /**
     * Normalize any legacy level spelling to its canonical form.
     */
    public function normalizedTpsLevel(): ?string
    {
        $current = strtoupper(str_replace(['TPS', ' ', '-', '_'], '', trim((string) $this->current_tps_level)));

        return match ($current) {
            'KP1', 'KP01' => 'KP1',
            'ADVANCE' => 'Advance',
            // Legacy alias: KP2 lama kini setara dengan Advance.
            'KP2', 'KP02' => 'Advance',
            'KP3', 'KP03' => 'KP3',
            'KP4', 'KP04' => 'KP4',
            default => null,
        };
    }

    /**
     * Get the next promotional TPS Level:
     * KP1 -> Advance -> KP3 -> KP4.
     */
    public function getNextTpsLevel(): ?string
    {
        $current = $this->normalizedTpsLevel();

        if ($current === null) {
            return 'KP1';
        }

        $index = array_search($current, self::TPS_LEVELS, true);

        return self::TPS_LEVELS[$index + 1] ?? null; // Already at maximum tier (KP4).
    }

    /**
     * Check if employee is eligible for promotion.
     */
    public function canPromote(): bool
    {
        return $this->getNextTpsLevel() !== null;
    }

    /**
     * Promote employee to next TPS level when passing assessment.
     */
    public function promoteToNextLevel(): bool
    {
        $nextLevel = $this->getNextTpsLevel();
        if (! $nextLevel) {
            return false;
        }

        $this->previous_tps_level = $this->current_tps_level;
        $this->current_tps_level = $nextLevel;
        $this->tahun_lulus_saat_ini = (int) date('Y');

        return $this->save();
    }

    /**
     * Build the spider/radar chart payload: the employee's average material
     * score per workshop. This follows the current Batch -> Workshop ->
     * Materi -> Nilai hierarchy instead of the legacy seven-criteria rubric.
     *
     * @return array{labels: array<int, string>, datasets: array<int, array{label: string, data: array<int, float>}>, max: float, step: float}
     */
    public function radarChartData(): array
    {
        $participants = $this->workshopParticipants()
            ->with(['workshop.batch', 'grades'])
            ->get()
            ->filter(fn (WorkshopParticipant $participant): bool => $participant->grades->isNotEmpty())
            ->sortBy(function (WorkshopParticipant $participant): int {
                $workshop = $participant->workshop;
                $number = (int) filter_var($workshop?->batch?->name, FILTER_SANITIZE_NUMBER_INT);

                return $workshop ? ($workshop->year * 1000 + $number) : 0;
            })
            ->values();

        $datasets = [];
        if ($participants->isNotEmpty()) {
            $datasets[] = [
                'label' => 'Rata-rata Nilai',
                'data' => $participants
                    ->map(fn (WorkshopParticipant $participant): float => round(
                        (float) $participant->grades->avg(fn ($grade): float => (float) $grade->score),
                        1
                    ))
                    ->all(),
            ];
        }

        return [
            'labels' => $participants
                ->map(fn (WorkshopParticipant $participant): string => $participant->workshop?->batch?->label
                    ?? $participant->workshop?->title
                    ?? 'Workshop')
                ->all(),
            'datasets' => $datasets,
            'max' => 3.0,
            'step' => 0.5,
        ];
    }

    /**
     * Build one line chart payload per batch the employee has joined.
     * Materials across all workshops within the same batch are merged by title
     * (if 2 or more workshops have the same material, their scores are averaged).
     *
     * @return Collection<int, array{batch: Batch, count_label: string, radar: array{labels: array<int, string>, datasets: array<int, array{label: string, data: array<int, float>}>, max: float, step: float}}>
     */
    public function radarChartDataPerBatch(?int $batchId = null): Collection
    {
        $batchIds = $batchId !== null
            ? collect([$batchId])
            : $this->batchParticipants()->pluck('batch_id');

        if ($batchIds->isEmpty()) {
            return collect();
        }

        // Single flat query: all material grades for this employee across the requested batches.
        $gradeRowsByBatch = DB::table('material_grades as mg')
            ->join('workshop_materials as wm', 'mg.material_id', '=', 'wm.id')
            ->join('workshops as w', 'wm.workshop_id', '=', 'w.id')
            ->select('w.batch_id', 'wm.title as material_title', 'wm.sort_order', 'wm.id as material_id', 'mg.score')
            ->where('mg.employee_id', $this->id)
            ->whereIn('w.batch_id', $batchIds)
            ->orderBy('w.batch_id')
            ->orderBy('wm.sort_order')
            ->orderBy('wm.id')
            ->get()
            ->groupBy('batch_id');

        // Load batch metadata in one query.
        $batches = Batch::whereIn('id', $batchIds)
            ->orderBy('year')
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        return $batchIds
            ->map(function ($bid) use ($batches, $gradeRowsByBatch): ?array {
                $batch = $batches->get($bid);
                if (! $batch) {
                    return null;
                }

                $rows = $gradeRowsByBatch->get($bid, collect());
                if ($rows->isEmpty()) {
                    return null;
                }

                // Merge identical Tangen/materials across all workshops in this batch by averaging their scores.
                $mergedMaterials = $rows
                    ->groupBy(fn ($r): string => WorkshopMaterial::canonicalMergeKey((string) $r->material_title))
                    ->map(function (Collection $group): array {
                        $first = $group->first();

                        return [
                            'title' => trim((string) $first->material_title),
                            'sort_order' => (int) $group->min('sort_order'),
                            'avg_score' => round((float) $group->avg(fn ($r) => (float) $r->score), 1),
                            'occurrences' => $group->count(),
                        ];
                    })
                    ->sortBy(fn (array $m): array => [$m['sort_order'], mb_strtolower($m['title'])])
                    ->values();

                return [
                    'batch' => $batch,
                    'count_label' => $mergedMaterials->count().' materi',
                    'radar' => [
                        'labels' => $mergedMaterials->pluck('title')->all(),
                        'occurrences' => $mergedMaterials->pluck('occurrences')->all(),
                        'datasets' => [
                            [
                                'label' => 'Rata-rata Nilai',
                                'data' => $mergedMaterials->pluck('avg_score')->all(),
                            ],
                        ],
                        'max' => 3.0,
                        'step' => 0.5,
                    ],
                ];
            })
            ->filter()
            ->values();
    }
}
