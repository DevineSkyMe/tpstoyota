<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkshopMaterial extends Model
{
    use HasFactory;

    /**
     * Kurikulum baku 6/12 Tangen (6 materi dasar TPS).
     *
     * @var array<int, array{tangen: int, title: string, group: string}>
     */
    public const TANGEN_6_ITEMS = [
        ['tangen' => 1, 'title' => 'Tangen 1 : Basic Concept TPS', 'group' => '6/12 Tangen'],
        ['tangen' => 2, 'title' => 'Tangen 2 : Sistem Produksi JIT', 'group' => '6/12 Tangen'],
        ['tangen' => 3, 'title' => 'Tangen 3 : Jidouka', 'group' => '6/12 Tangen'],
        ['tangen' => 4, 'title' => 'Tangen 4 : Standardized Work', 'group' => '6/12 Tangen'],
        ['tangen' => 5, 'title' => 'Tangen 5 : MIFC', 'group' => '6/12 Tangen'],
        ['tangen' => 8, 'title' => 'Tangen 8 : Kanban Concept', 'group' => '6/12 Tangen'],
    ];

    /**
     * Kurikulum lanjutan 12 Tangen (6 materi tambahan TPS).
     *
     * @var array<int, array{tangen: int, title: string, group: string}>
     */
    public const TANGEN_12_EXTRA_ITEMS = [
        ['tangen' => 6, 'title' => 'Tangen 6 : Shoujinka', 'group' => '12 Tangen'],
        ['tangen' => 7, 'title' => 'Tangen 7 : Problem Solving', 'group' => '12 Tangen'],
        ['tangen' => 9, 'title' => 'Tangen 9 : JIT Logistic', 'group' => '12 Tangen'],
        ['tangen' => 10, 'title' => 'Tangen 10 : Sistem Perintah Produksi', 'group' => '12 Tangen'],
        ['tangen' => 11, 'title' => 'Tangen 11 : Line Capacity', 'group' => '12 Tangen'],
        ['tangen' => 12, 'title' => 'Tangen 12 : Layout Concept', 'group' => '12 Tangen'],
    ];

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

    /**
     * Return the ordered list of Tangen materials for a preset package ('6_tangen' or '12_tangen').
     *
     * @return array<int, array{tangen: int, title: string, group: string}>
     */
    public static function tangenPackage(string $package): array
    {
        $items = match ($package) {
            '6_tangen' => self::TANGEN_6_ITEMS,
            '12_tangen' => array_merge(self::TANGEN_6_ITEMS, self::TANGEN_12_EXTRA_ITEMS),
            default => [],
        };

        usort($items, fn (array $a, array $b): int => $a['tangen'] <=> $b['tangen']);

        return $items;
    }

    /**
     * Idempotently add all missing materials from a Tangen package to a workshop.
     *
     * @return int Number of newly created materials.
     */
    public static function seedPackageForWorkshop(Workshop $workshop, string $package): int
    {
        $items = self::tangenPackage($package);
        if (empty($items)) {
            return 0;
        }

        $existingTitles = $workshop->materials()
            ->pluck('title')
            ->map(fn (string $t): string => mb_strtolower(trim($t)))
            ->flip();

        $added = 0;

        foreach ($items as $item) {
            $normalized = mb_strtolower(trim($item['title']));
            if ($existingTitles->has($normalized)) {
                continue;
            }

            $workshop->materials()->create([
                'title' => $item['title'],
                'description' => "Materi kurikulum {$item['group']} TPS.",
                'sort_order' => $item['tangen'],
            ]);

            $existingTitles->put($normalized, true);
            $added++;
        }

        return $added;
    }

    /**
     * Idempotently add a single standard Tangen (1..12) to a workshop.
     * Returns the created model, or null if invalid or already present.
     */
    public static function seedSingleTangenForWorkshop(Workshop $workshop, int $tangenNumber): ?self
    {
        $item = collect(self::tangenPackage('12_tangen'))
            ->firstWhere('tangen', $tangenNumber);

        if (! $item) {
            return null;
        }

        $normalized = mb_strtolower(trim($item['title']));
        $alreadyExists = $workshop->materials()
            ->pluck('title')
            ->contains(fn (string $t): bool => mb_strtolower(trim($t)) === $normalized);

        if ($alreadyExists) {
            return null;
        }

        return $workshop->materials()->create([
            'title' => $item['title'],
            'description' => "Materi kurikulum {$item['group']} TPS.",
            'sort_order' => $item['tangen'],
        ]);
    }

    /**
     * Canonical grouping key so materials with the same Tangen number (e.g. "Tangen 1 : ...")
     * across different workshops in a batch always merge together, falling back to lowercase title.
     */
    public static function canonicalMergeKey(string $title): string
    {
        if (preg_match('/^Tangen\s+(\d+)/i', trim($title), $matches)) {
            return 'tangen_'.((int) $matches[1]);
        }

        return mb_strtolower(trim($title));
    }

    /**
     * Short badge code for UI display (e.g. "T1" for "Tangen 1 : ...", else "M{week}" or "M").
     */
    public function shortBadge(): string
    {
        if (preg_match('/^Tangen\s+(\d+)/i', (string) $this->title, $matches)) {
            return 'T'.$matches[1];
        }

        return $this->week_no ? 'M'.$this->week_no : 'M';
    }
}
