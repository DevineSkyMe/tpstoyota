<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KaizenSaving extends Model
{
    public const STATUS_ESTIMATED = 'estimated';

    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REVISION = 'revision';

    public const DEFAULT_CATEGORY = 'saving_mp_shift';

    public const CATEGORIES = [
        'saving_mp_shift' => 'Saving MP / Shift',
        'open_space' => 'Open Space',
        'reduce_lt_hour' => 'Reduce L.T (Hour)',
        'reduce_convey' => 'Reduce Convey',
        'man_hour_menit' => 'Man Hour (menit)',
        'stagnation_hour' => 'Stagnation (Hour)',
        'touching' => 'Touching',
    ];

    protected $fillable = [
        'activity_plan_id',
        'saving_category',
        'calculation_basis',
        'target_annual_saving',
        'before_cost_monthly',
        'after_cost_monthly',
        'monthly_saving',
        'annualized_saving',
        'implementation_cost',
        'net_saving',
        'evidence_path',
        'status',
        'submitted_by',
        'submitted_at',
        'verified_by',
        'verified_at',
        'verifier_note',
    ];

    protected function casts(): array
    {
        return [
            'target_annual_saving' => 'integer',
            'before_cost_monthly' => 'integer',
            'after_cost_monthly' => 'integer',
            'monthly_saving' => 'integer',
            'annualized_saving' => 'integer',
            'implementation_cost' => 'integer',
            'net_saving' => 'integer',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function activityPlan(): BelongsTo
    {
        return $this->belongsTo(ActivityPlan::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function categoryLabel(): string
    {
        $legacy = [
            'manpower' => 'Manpower / Man-hour',
            'material' => 'Material / Scrap Reduction',
            'energy' => 'Energy & Utility',
            'logistics' => 'Logistics / Space / WIP',
            'intangible' => 'Safety & Quality (Intangible)',
        ];

        return self::CATEGORIES[$this->saving_category]
            ?? $legacy[$this->saving_category]
            ?? ucfirst((string) $this->saving_category);
    }

    /**
     * Resolve a KaizenSaving category key from an ActivityPlan's category label or key.
     */
    public static function keyFromActivityCategory(?string $category): string
    {
        $clean = trim((string) ($category ?? ''));
        if ($clean === '') {
            return self::DEFAULT_CATEGORY;
        }

        if (isset(self::CATEGORIES[$clean])) {
            return $clean;
        }

        $lower = mb_strtolower($clean);
        foreach (self::CATEGORIES as $key => $label) {
            if (mb_strtolower($label) === $lower) {
                return $key;
            }
        }

        return self::DEFAULT_CATEGORY;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_VERIFIED => 'Verified (ACC)',
            self::STATUS_PENDING => 'Menunggu Verifikasi',
            self::STATUS_REVISION => 'Perlu Revisi',
            default => 'Estimasi Plan',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_VERIFIED => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::STATUS_PENDING => 'bg-amber-50 text-amber-700 border-amber-200',
            self::STATUS_REVISION => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-slate-100 text-slate-600 border-slate-200',
        };
    }

    public function paybackMonths(): ?float
    {
        if ($this->implementation_cost <= 0 || $this->monthly_saving <= 0) {
            return null;
        }

        return round($this->implementation_cost / $this->monthly_saving, 1);
    }

    public function getEvidenceUrlAttribute(): ?string
    {
        return $this->evidence_path ? asset($this->evidence_path) : null;
    }

    /**
     * Format Rupiah concisely (full format by default, compact Jt/M when requested).
     */
    public static function formatRupiah(int|float $amount, bool $compact = false): string
    {
        $sign = $amount < 0 ? '-' : '';
        $abs = abs((float) $amount);

        if ($compact) {
            if ($abs >= 1_000_000_000) {
                return $sign.'Rp '.number_format($abs / 1_000_000_000, 2, ',', '.').' M';
            }
            if ($abs >= 1_000_000) {
                return $sign.'Rp '.number_format($abs / 1_000_000, 1, ',', '.').' Jt';
            }
        }

        return $sign.'Rp '.number_format($abs, 0, ',', '.');
    }
}
