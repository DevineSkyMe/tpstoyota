<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Batch extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'year',
        'from_tps_level',
        'target_tps_level',
        'location',
        'quota',
        'start_date',
        'end_date',
        'description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'quota' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function workshops(): HasMany
    {
        return $this->hasMany(Workshop::class);
    }

    public function batchParticipants(): HasMany
    {
        return $this->hasMany(BatchParticipant::class);
    }

    /**
     * The batch roster: active, non-OMDD employees who attend every workshop in this batch.
     */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'batch_participants')
            ->where('employees.status', 'active')
            ->excludeOmddDivision()
            ->withPivot('id', 'added_by', 'decision', 'decision_notes', 'decided_by', 'decided_at')
            ->withTimestamps();
    }

    /**
     * Keep workshop enrolment in sync with the batch roster. Safe to call
     * repeatedly: existing workshop participants are left untouched.
     */
    public function syncRosterToWorkshops(int $confirmedBy): void
    {
        $workshopIds = $this->workshops()->pluck('id');

        if ($workshopIds->isEmpty()) {
            return;
        }

        $employeeIds = $this->participants()->pluck('employees.id');

        if ($employeeIds->isEmpty()) {
            return;
        }

        $now = now();
        $rows = [];

        foreach ($employeeIds as $employeeId) {
            foreach ($workshopIds as $workshopId) {
                $rows[] = [
                    'workshop_id' => $workshopId,
                    'employee_id' => $employeeId,
                    'confirmed_by' => $confirmedBy,
                    'confirmation_status' => 'confirmed',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        // Single bulk insertOrIgnore using unique (workshop_id, employee_id) instead of O(P * W) queries.
        WorkshopParticipant::insertOrIgnore($rows);
    }

    public function removeParticipant(int $employeeId): void
    {
        $this->batchParticipants()->where('employee_id', $employeeId)->delete();

        WorkshopParticipant::whereIn('workshop_id', $this->workshops()->pluck('id'))
            ->where('employee_id', $employeeId)
            ->delete();
    }

    public function getLabelAttribute(): string
    {
        return trim($this->name.' '.($this->year ? '('.$this->year.')' : ''));
    }

    /**
     * Ordered TPS level progression steps: KP1 -> Advance -> KP3 -> KP4.
     *
     * @return array<int, array{from: string, to: string, value: string, label: string}>
     */
    public static function levelProgressions(): array
    {
        $levels = Employee::TPS_LEVELS;
        $paths = [];

        for ($i = 0; $i < count($levels) - 1; $i++) {
            $from = $levels[$i];
            $to = $levels[$i + 1];
            $paths[] = [
                'from' => $from,
                'to' => $to,
                'value' => $from.'->'.$to,
                'label' => $from.' → '.$to,
            ];
        }

        return $paths;
    }

    /**
     * Sort key for TPS levels in ascending ladder order (KP1 -> Advance -> KP3 -> KP4).
     */
    public static function tpsLevelOrder(?string $level): int
    {
        if ($level === null) {
            return 99;
        }

        $index = array_search($level, Employee::TPS_LEVELS, true);

        return $index === false ? 99 : $index;
    }

    public function hasLevelScope(): bool
    {
        return $this->from_tps_level !== null && $this->target_tps_level !== null;
    }

    public function levelRangeLabel(): ?string
    {
        if (! $this->hasLevelScope()) {
            return null;
        }

        return $this->from_tps_level.' → '.$this->target_tps_level;
    }

    /**
     * Check whether an employee's current TPS level matches the batch source level.
     */
    public function matchesEmployeeLevel(Employee $employee): bool
    {
        if ($this->from_tps_level === null) {
            return true;
        }

        return $employee->normalizedTpsLevel() === $this->from_tps_level;
    }

    /**
     * Aggregate material grades across all workshops in this batch per participant.
     *
     * When 2 or more workshops in the same batch contain the same material
     * (matched case-insensitively by trimmed title), those grades are merged into
     * one entry using their mean score, and the participant's overall batch average
     * is computed across the unified materials.
     *
     * @param  array<int, int>|Collection<int, int>  $employeeIds
     * @return Collection<int, array{
     *     avg_score: float,
     *     material_count: int,
     *     raw_grade_count: int,
     *     merged_duplicates: int,
     *     materials: Collection<int, array{title: string, sort_order: int, avg_score: float, occurrences: int}>
     * }>
     */
    public function mergedMaterialScoresForParticipants(array|Collection $employeeIds): Collection
    {
        $ids = collect($employeeIds)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        if (empty($ids)) {
            return collect();
        }

        $query = DB::table('material_grades as mg')
            ->join('workshop_materials as wm', 'mg.material_id', '=', 'wm.id')
            ->join('workshops as w', 'wm.workshop_id', '=', 'w.id')
            ->join('employees as e', 'mg.employee_id', '=', 'e.id')
            ->where('w.batch_id', $this->id)
            ->where('e.status', 'active')
            ->whereIn('mg.employee_id', $ids);

        Employee::applyNotOmddConstraint($query, 'e');

        $rows = $query
            ->select('mg.employee_id', 'mg.score', 'wm.title as material_title', 'wm.sort_order', 'wm.id as material_id')
            ->orderBy('wm.sort_order')
            ->orderBy('wm.id')
            ->get()
            ->groupBy('employee_id');

        return $rows->map(function (Collection $empRows): array {
            $byMaterial = $empRows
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

            $mergedDuplicates = $byMaterial->filter(fn (array $m): bool => $m['occurrences'] > 1)->count();

            return [
                'avg_score' => round((float) $byMaterial->avg('avg_score'), 1),
                'material_count' => $byMaterial->count(),
                'raw_grade_count' => $empRows->count(),
                'merged_duplicates' => $mergedDuplicates,
                'materials' => $byMaterial,
            ];
        });
    }
}
