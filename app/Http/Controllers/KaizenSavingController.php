<?php

namespace App\Http\Controllers;

use App\Models\ActivityPlan;
use App\Models\KaizenSaving;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KaizenSavingController extends Controller
{
    /**
     * Save or submit a Kaizen Saving realization claim for an Activity Plan.
     * Karyawan may submit for their own activity; Admin may submit/adjust any activity.
     */
    public function upsert(Request $request, int $id): RedirectResponse
    {
        $activity = ActivityPlan::with('kaizenSaving')->findOrFail($id);
        $user = $request->user();

        if ($user->isKaryawan() && (int) $activity->employee_id !== (int) $user->employee_id) {
            abort(403, 'Anda hanya dapat mengajukan Kaizen Saving untuk activity milik sendiri.');
        }

        $existing = $activity->kaizenSaving;
        if ($existing && $existing->isVerified() && ! $user->isAdmin()) {
            return back()->with('error', 'Kaizen Saving sudah diverifikasi (ACC) dan terkunci. Hubungi Admin jika perlu penyesuaian.');
        }

        $validated = $request->validate([
            'saving_category' => ['required', 'string', 'in:'.implode(',', array_keys(KaizenSaving::CATEGORIES))],
            'target_annual_saving' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'before_cost_monthly' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'after_cost_monthly' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'monthly_saving' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'implementation_cost' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'calculation_basis' => ['nullable', 'string', 'max:2000'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,xls,xlsx,doc,docx', 'max:5120'],
            'submit_action' => ['nullable', 'string', 'in:draft,submit'],
        ]);

        $before = isset($validated['before_cost_monthly']) && $validated['before_cost_monthly'] !== ''
            ? (int) $validated['before_cost_monthly']
            : null;
        $after = isset($validated['after_cost_monthly']) && $validated['after_cost_monthly'] !== ''
            ? (int) $validated['after_cost_monthly']
            : null;

        // Auto-calculate monthly saving from Before vs After when both are filled; otherwise use direct input.
        if ($validated['saving_category'] === 'intangible') {
            $monthlySaving = (int) ($validated['monthly_saving'] ?? 0);
        } elseif ($before !== null && $after !== null) {
            $monthlySaving = max(0, $before - $after);
        } else {
            $monthlySaving = (int) ($validated['monthly_saving'] ?? 0);
        }

        $implementationCost = (int) ($validated['implementation_cost'] ?? 0);
        $annualizedSaving = $monthlySaving * 12;
        $netSaving = $annualizedSaving - $implementationCost;
        $targetAnnual = isset($validated['target_annual_saving']) && $validated['target_annual_saving'] !== ''
            ? (int) $validated['target_annual_saving']
            : (int) ($existing?->target_annual_saving ?? 0);

        $isSubmitting = ($validated['submit_action'] ?? 'submit') === 'submit';
        $nextStatus = $isSubmitting ? KaizenSaving::STATUS_PENDING : KaizenSaving::STATUS_ESTIMATED;

        $attributes = [
            'saving_category' => $validated['saving_category'],
            'calculation_basis' => $validated['calculation_basis'] ?? null,
            'target_annual_saving' => $targetAnnual,
            'before_cost_monthly' => $before,
            'after_cost_monthly' => $after,
            'monthly_saving' => $monthlySaving,
            'annualized_saving' => $annualizedSaving,
            'implementation_cost' => $implementationCost,
            'net_saving' => $netSaving,
            'status' => $nextStatus,
            'submitted_by' => $user->id,
            'submitted_at' => $isSubmitting ? now() : ($existing?->submitted_at),
            'verified_by' => null,
            'verified_at' => null,
            'verifier_note' => null,
        ];

        if ($request->hasFile('evidence')) {
            $file = $request->file('evidence');
            $directory = public_path('uploads/kaizen-savings');

            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $filename = sprintf(
                'ks-act%d-%d.%s',
                $activity->id,
                time(),
                strtolower($file->getClientOriginalExtension() ?: 'pdf')
            );

            $file->move($directory, $filename);
            $attributes['evidence_path'] = 'uploads/kaizen-savings/'.$filename;
        }

        KaizenSaving::updateOrCreate(
            ['activity_plan_id' => $activity->id],
            $attributes
        );

        $message = $isSubmitting
            ? 'Klaim Kaizen Saving berhasil diajukan dan menunggu verifikasi Admin.'
            : 'Estimasi Kaizen Saving berhasil disimpan.';

        return back()->with('success', $message);
    }

    /**
     * Admin verifies (ACC) or requests revision on a submitted Kaizen Saving claim.
     */
    public function verify(Request $request, int $id): RedirectResponse
    {
        $activity = ActivityPlan::with('kaizenSaving')->findOrFail($id);
        $saving = $activity->kaizenSaving;

        if (! $saving) {
            return back()->with('error', 'Belum ada data Kaizen Saving untuk diverifikasi.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:verified,revision'],
            'verifier_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['decision'] === KaizenSaving::STATUS_REVISION && empty(trim((string) ($validated['verifier_note'] ?? '')))) {
            return back()
                ->withErrors(['verifier_note' => 'Tuliskan catatan koreksi saat meminta revisi Kaizen Saving.'])
                ->withInput();
        }

        $saving->update([
            'status' => $validated['decision'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'verifier_note' => $validated['verifier_note'] ?? null,
        ]);

        $msg = $validated['decision'] === KaizenSaving::STATUS_VERIFIED
            ? 'Kaizen Saving berhasil diverifikasi (ACC) dan tercatat pada analitik & laporan.'
            : 'Kaizen Saving dikembalikan ke karyawan untuk revisi.';

        return back()->with('success', $msg);
    }
}
