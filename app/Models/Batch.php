<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * The batch roster: employees who attend every workshop in this batch.
     */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'batch_participants')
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
}
