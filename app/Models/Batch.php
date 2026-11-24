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
            ->withPivot('id', 'added_by')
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

        foreach ($this->participants()->pluck('employees.id') as $employeeId) {
            foreach ($workshopIds as $workshopId) {
                WorkshopParticipant::firstOrCreate(
                    ['workshop_id' => $workshopId, 'employee_id' => $employeeId],
                    ['confirmed_by' => $confirmedBy, 'confirmation_status' => 'confirmed']
                );
            }
        }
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
}
