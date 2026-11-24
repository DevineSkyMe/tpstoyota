<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkshopMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'workshop_id',
        'title',
        'description',
        'week_no',
        'link_url',
        'file_path',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'week_no' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(MaterialGrade::class, 'material_id');
    }

    public function getAverageScoreAttribute(): float
    {
        return round((float) $this->grades()->avg('score'), 1);
    }
}
