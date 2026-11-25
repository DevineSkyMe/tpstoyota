<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'employee_id',
        'added_by',
        'decision',
        'decision_notes',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function adder(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'added_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'decided_by');
    }
}
