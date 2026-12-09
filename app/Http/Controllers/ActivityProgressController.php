<?php

namespace App\Http\Controllers;

use App\Models\ActivityPlan;
use App\Models\ActivityProgress;
use App\Support\SecureFileUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ActivityProgressController extends Controller
{
    /**
     * The owner of an activity (Karyawan) submits a progress update.
     * Admins may also post an update on behalf of the team.
     */
    public function store(Request $request, int $id): RedirectResponse
    {
        $activity = ActivityPlan::findOrFail($id);
        $user = $request->user();

        if ($user->isKaryawan() && (int) $activity->employee_id !== (int) $user->employee_id) {
            abort(403, 'Anda hanya dapat mengirim perkembangan untuk activity milik sendiri.');
        }

        $activePillars = $activity->pillarList();
        $hasPillarCol = Schema::hasColumn('activity_progress', 'pillar');

        // Dual-pillar slide submission: submit HITOZUKURI, MONOZUKURI, or BOTH in one request (no double refresh).
        if ($request->has('items') && is_array($request->input('items'))) {
            return $this->storeMultiplePillars($request, $activity, $user, $activePillars, $hasPillarCol);
        }

        $validated = $request->validate([
            'pillar' => 'nullable|string|in:'.implode(',', ActivityPlan::PILLARS),
            'status_update' => 'required|string|max:100',
            'description' => 'nullable|string|max:2000',
            'progress_pct' => 'nullable|integer|min:0|max:100',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $pillar = isset($validated['pillar']) && in_array($validated['pillar'], $activePillars, true)
            ? $validated['pillar']
            : (count($activePillars) === 1 ? $activePillars[0] : null);

        $created = $this->createProgressEntry(
            $activity,
            $user->id,
            $pillar,
            trim($validated['status_update']),
            isset($validated['description']) && trim($validated['description']) !== '' ? trim($validated['description']) : null,
            $validated['progress_pct'] ?? null,
            $request->file('image'),
            'image',
            $hasPillarCol
        );

        if (! $created) {
            return back()->with('warning', 'Laporan perkembangan yang sama sudah terkirim dan masih menunggu persetujuan Admin (duplikat dicegah).');
        }

        return back()->with('success', 'Perkembangan activity berhasil dikirim dan menunggu persetujuan Admin.');
    }

    /**
     * Save one or both pillar progress updates (HITOZUKURI / MONOZUKURI) from a single form submit.
     *
     * @param  array<int, string>  $activePillars
     */
    private function storeMultiplePillars(
        Request $request,
        ActivityPlan $activity,
        \App\Models\UserAccount $user,
        array $activePillars,
        bool $hasPillarCol
    ): RedirectResponse {
        $rawItems = (array) $request->input('items', []);
        $rules = [];
        $filledPillars = [];

        foreach ($activePillars as $p) {
            $item = is_array($rawItems[$p] ?? null) ? $rawItems[$p] : [];
            $hasStatus = trim((string) ($item['status_update'] ?? '')) !== '';
            $hasDesc = trim((string) ($item['description'] ?? '')) !== '';
            $hasImage = $request->hasFile("items.{$p}.image");

            if (! $hasStatus && ! $hasDesc && ! $hasImage) {
                continue;
            }

            $filledPillars[] = $p;
            $rules["items.{$p}.status_update"] = 'required|string|max:100';
            $rules["items.{$p}.description"] = 'nullable|string|max:2000';
            $rules["items.{$p}.progress_pct"] = 'nullable|integer|min:0|max:100';
            $rules["items.{$p}.image"] = 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120';
        }

        if ($filledPillars === []) {
            return back()
                ->withInput()
                ->withErrors(['progress_items' => 'Isi Status / Tahap Perkembangan minimal pada salah satu slide (HITOZUKURI atau MONOZUKURI).']);
        }

        $validated = $request->validate($rules);

        $savedPillars = [];
        $skippedPillars = [];

        foreach ($filledPillars as $p) {
            $data = $validated['items'][$p] ?? [];
            $created = $this->createProgressEntry(
                $activity,
                $user->id,
                $p,
                trim((string) ($data['status_update'] ?? '')),
                isset($data['description']) && trim((string) $data['description']) !== '' ? trim((string) $data['description']) : null,
                isset($data['progress_pct']) && $data['progress_pct'] !== '' ? (int) $data['progress_pct'] : null,
                $request->file("items.{$p}.image"),
                "items.{$p}.image",
                $hasPillarCol
            );

            if ($created) {
                $savedPillars[] = $p;
            } else {
                $skippedPillars[] = $p;
            }
        }

        if ($savedPillars === []) {
            return back()->with('warning', 'Laporan perkembangan yang sama sudah terkirim dan masih menunggu persetujuan Admin (duplikat dicegah).');
        }

        $savedText = implode(' & ', $savedPillars);
        $message = "Perkembangan {$savedText} berhasil dikirim dan menunggu persetujuan Admin.";
        if ($skippedPillars !== []) {
            $message .= ' ('.implode(' & ', $skippedPillars).' dilewati karena duplikat pending).';
        }

        return back()->with('success', $message);
    }

    /**
     * Create one ActivityProgress record with duplicate-pending guard and secure image upload.
     */
    private function createProgressEntry(
        ActivityPlan $activity,
        int $userId,
        ?string $pillar,
        string $statusUpdate,
        ?string $description,
        ?int $progressPct,
        ?\Illuminate\Http\UploadedFile $imageFile,
        string $imageFieldName,
        bool $hasPillarCol
    ): bool {
        $pendingDuplicateQuery = ActivityProgress::where('activity_plan_id', $activity->id)
            ->where('submitted_by', $userId)
            ->where('approval_status', ActivityProgress::STATUS_PENDING)
            ->where('status_update', $statusUpdate)
            ->where('description', $description)
            ->where('progress_pct', $progressPct);

        if ($hasPillarCol) {
            $pendingDuplicateQuery->where('pillar', $pillar);
        }

        $pendingDuplicate = $pendingDuplicateQuery->latest('id')->first();

        if ($pendingDuplicate !== null) {
            $sameImage = $imageFile === null && $pendingDuplicate->image_path === null;

            if ($imageFile !== null && $pendingDuplicate->image_path) {
                $existingFull = public_path(ltrim($pendingDuplicate->image_path, '/'));
                $sameImage = is_file($existingFull)
                    && @hash_file('sha256', $existingFull) === SecureFileUpload::hash($imageFile);
            }

            if ($sameImage) {
                return false;
            }
        }

        $attributes = [
            'activity_plan_id' => $activity->id,
            'submitted_by' => $userId,
            'status_update' => $statusUpdate,
            'description' => $description,
            'progress_pct' => $progressPct,
            'approval_status' => ActivityProgress::STATUS_PENDING,
            'admin_note' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];

        if ($hasPillarCol) {
            $attributes['pillar'] = $pillar;
        }

        if ($imageFile !== null) {
            $prefix = 'act'.$activity->id.($pillar ? '-'.strtolower($pillar) : '');
            $stored = SecureFileUpload::storeImage($imageFile, 'activity-progress', $prefix, $imageFieldName);
            $attributes['image_path'] = $stored['path'];
        }

        ActivityProgress::create($attributes);

        return true;
    }

    /**
     * Admin approves (ACC) or rejects a submitted progress update and may
     * leave a feedback note for the owner.
     */
    public function review(Request $request, int $id, int $progressId): RedirectResponse
    {
        $activity = ActivityPlan::findOrFail($id);

        $progress = ActivityProgress::where('activity_plan_id', $activity->id)->findOrFail($progressId);

        $validated = $request->validate([
            'approval_status' => 'required|in:approved,rejected',
            'admin_note' => 'nullable|string|max:1000',
        ]);

        $progress->update([
            'approval_status' => $validated['approval_status'],
            'admin_note' => $validated['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        // An approved update becomes the official progress figure for its pillar & recalculates overall progress.
        if ($validated['approval_status'] === ActivityProgress::STATUS_APPROVED && $progress->progress_pct !== null) {
            $pct = (int) $progress->progress_pct;
            $activePillars = $activity->pillarList();
            $targetPillar = $progress->pillar;

            if ($targetPillar && in_array($targetPillar, $activePillars, true) && Schema::hasColumn('activity_plans', 'pillar_details')) {
                $details = $activity->pillarDetailsMap();
                $details[$targetPillar]['progress_pct'] = $pct;
                $details[$targetPillar]['status'] = $pct >= 100
                    ? 'completed'
                    : (($details[$targetPillar]['status'] ?? 'not_started') === 'not_started' ? 'in_progress' : $details[$targetPillar]['status']);

                $allPcts = array_map(static fn (array $item): int => (int) ($item['progress_pct'] ?? 0), $details);
                $overallPct = (int) round(array_sum($allPcts) / max(1, count($allPcts)));
                $allStatuses = array_map(static fn (array $item): string => (string) ($item['status'] ?? 'in_progress'), $details);

                if (count(array_unique($allStatuses)) === 1) {
                    $overallStatus = $allStatuses[0];
                } elseif (in_array('delay', $allStatuses, true)) {
                    $overallStatus = 'delay';
                } else {
                    $overallStatus = 'in_progress';
                }

                $activity->update([
                    'pillar_details' => $details,
                    'progress_pct' => $overallPct,
                    'status' => $overallStatus,
                    'actual_end' => $overallPct >= 100 ? ($activity->actual_end ?? now()->toDateString()) : $activity->actual_end,
                ]);
            } else {
                $activity->update([
                    'progress_pct' => $pct,
                    'status' => $pct >= 100
                        ? 'completed'
                        : ($activity->status === 'not_started' ? 'in_progress' : $activity->status),
                    'actual_end' => $pct >= 100 ? ($activity->actual_end ?? now()->toDateString()) : $activity->actual_end,
                ]);
            }
        }

        $label = $validated['approval_status'] === ActivityProgress::STATUS_APPROVED ? 'disetujui' : 'ditolak';

        return back()->with('success', "Perkembangan activity berhasil {$label}.");
    }
}
