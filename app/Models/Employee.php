<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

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
     * Build one spider/radar chart payload per batch the employee has joined.
     * Each chart axis = one workshop within the batch.
     * Each axis value  = employee's average material-grade score in that workshop.
     *
     * Only batches where at least one workshop has graded materials are included.
     *
     * @return Collection<int, array{batch: Batch, radar: array{labels: array<int, string>, datasets: array<int, array{label: string, data: array<int, float>}>, max: float, step: float}}>
     */
    public function radarChartDataPerBatch(): Collection
    {
        // Load all batch memberships with their workshops and this employee's grades.
        $batchParticipants = $this->batchParticipants()
            ->with([
                'batch.workshops' => fn ($q) => $q->orderBy('start_date')->orderBy('id'),
                'batch.workshops.materials.grades' => fn ($q) => $q->where('employee_id', $this->id),
            ])
            ->get();

        return $batchParticipants
            ->map(function (BatchParticipant $bp): ?array {
                $batch = $bp->batch;
                if (! $batch) {
                    return null;
                }

                $workshops = $batch->workshops;

                // Build axis labels + data, skip workshops with no graded materials.
                $labels = [];
                $data = [];

                foreach ($workshops as $workshop) {
                    $grades = $workshop->materials->flatMap(fn ($m) => $m->grades);

                    if ($grades->isEmpty()) {
                        continue;
                    }

                    $avg = round((float) $grades->avg(fn ($g) => (float) $g->score), 1);
                    $labels[] = $workshop->title;
                    $data[] = $avg;
                }

                if (empty($labels)) {
                    return null; // No graded data for this batch → skip chart.
                }

                return [
                    'batch' => $batch,
                    'radar' => [
                        'labels' => $labels,
                        'datasets' => [
                            [
                                'label' => 'Rata-rata Nilai',
                                'data' => $data,
                            ],
                        ],
                        'max' => 3.0,
                        'step' => 0.5,
                    ],
                ];
            })
            ->filter()
            ->sortBy(fn (array $item): int => $item['batch']->year * 10000 + $item['batch']->id)
            ->values();
    }
}
