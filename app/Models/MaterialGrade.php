<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialGrade extends Model
{
    use HasFactory;

    protected $fillable = [
        'material_id',
        'participant_id',
        'employee_id',
        'score',
        'notes',
        'graded_by',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:1',
            'graded_at' => 'datetime',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(WorkshopMaterial::class, 'material_id');
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(WorkshopParticipant::class, 'participant_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'graded_by');
    }
}
