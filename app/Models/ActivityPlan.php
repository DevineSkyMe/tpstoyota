<?php

namespace App\Models;

use Database\Factories\ActivityPlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ActivityPlan extends Model
{
    /** @use HasFactory<ActivityPlanFactory> */
    use HasFactory;

    public const PILLARS = [
        'HITOZUKURI',
        'MONOZUKURI',
    ];

    protected $fillable = [
        'title',
        'description',
        'category',
        'pillar',
        'pillar_details',
        'planned_start',
        'planned_end',
        'actual_start',
        'actual_end',
        'status',
        'progress_pct',
        'pic',
        'notes',
        'batch',
        'image_path',
        'employee_id',
    ];

    protected function casts(): array
    {
        return [
            'planned_start' => 'date',
            'planned_end' => 'date',
            'actual_start' => 'date',
            'actual_end' => 'date',
            'progress_pct' => 'integer',
            'pillar_details' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function progressUpdates(): HasMany
    {
        return $this->hasMany(ActivityProgress::class);
    }

    public function pendingProgressUpdates(): HasMany
    {
        return $this->hasMany(ActivityProgress::class)
            ->where('approval_status', ActivityProgress::STATUS_PENDING);
    }

    public function followups(): HasMany
    {
        return $this->hasMany(ActivityFollowup::class);
    }

    public function kaizenSaving(): HasOne
    {
        return $this->hasOne(KaizenSaving::class);
    }

    /**
     * Return selected pillars as an ordered list (e.g. ['HITOZUKURI', 'MONOZUKURI']).
     *
     * @return array<int, string>
     */
    public function pillarList(): array
    {
        $raw = trim((string) ($this->pillar ?? ''));
        if ($raw === '') {
            return [];
        }

        $parts = array_map(static fn (string $v): string => strtoupper(trim($v)), explode(',', $raw));

        return array_values(array_intersect(self::PILLARS, $parts));
    }

    /**
     * Normalize one or multiple pillar selections into a canonical comma-separated string.
     *
     * @param  array<int, mixed>|string|null  $input
     */
    public static function encodePillars(array|string|null $input): ?string
    {
        if (is_string($input)) {
            $input = explode(',', $input);
        }

        if (! is_array($input)) {
            return null;
        }

        $normalized = array_map(static fn ($v): string => strtoupper(trim((string) $v)), $input);
        $ordered = array_values(array_intersect(self::PILLARS, $normalized));

        return $ordered === [] ? null : implode(',', $ordered);
    }

    /**
     * Return structured per-pillar card details keyed by pillar name ('HITOZUKURI', 'MONOZUKURI').
     * Falls back cleanly to top-level activity attributes for legacy single-card records.
     *
     * @return array<string, array<string, mixed>>
     */
    public function pillarDetailsMap(): array
    {
        $stored = is_array($this->pillar_details) ? $this->pillar_details : [];
        $activePillars = $this->pillarList();
        $result = [];

        foreach ($activePillars as $p) {
            if (isset($stored[$p]) && is_array($stored[$p])) {
                $result[$p] = $stored[$p];
            } else {
                $result[$p] = [
                    'category' => $this->category,
                    'title' => $this->title,
                    'description' => $this->description,
                    'planned_start' => $this->planned_start?->format('Y-m-d'),
                    'planned_end' => $this->planned_end?->format('Y-m-d'),
                    'status' => $this->status,
                    'progress_pct' => (int) ($this->progress_pct ?? 0),
                ];
            }
        }

        return $result;
    }
}
