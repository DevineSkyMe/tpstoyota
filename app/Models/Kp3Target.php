<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kp3Target extends Model
{
    protected $fillable = [
        'year',
        'target_count',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'target_count' => 'integer',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'updated_by');
    }
}
