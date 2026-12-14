<?php

namespace App\Http\Controllers;

use App\Models\ActivityFollowup;
use App\Models\ActivityPlan;
use App\Models\ActivityProgress;
use App\Models\Department;
use App\Models\Employee;
use App\Models\KaizenSaving;
use App\Models\Workshop;
use App\Support\SecureFileUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ActivityController extends Controller
{
    /**
     * Display the Activity Monitoring Log page with filters, KPIs and pagination.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $hasSavingsTable = Schema::hasTable('kaizen_savings');
        $withRelations = ['employee.department', 'employee.plant', 'followups'];
        if ($hasSavingsTable) {
            $withRelations[] = 'kaizenSaving';
        }

        $query = ActivityPlan::with($withRelations)
            ->whereHas('employee', fn ($e) => $e->where('status', 'active'))
            ->withCount([
                'progressUpdates as pending_progress_count' => fn ($q) => $q->where('approval_status', ActivityProgress::STATUS_PENDING),
                'progressUpdates as approved_progress_count' => fn ($q) => $q->where('approval_status', ActivityProgress::STATUS_APPROVED),
            ]);

        // Karyawan only sees their own activity logs.
        if ($user->isKaryawan()) {
            $employeeId = $user->employee_id;

            if (! $employeeId) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('employee_id', $employeeId);
            }
        }

        // Search by Project ID, Agent Name, NIK, or Kaizen Topic
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('pic', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($empQ) use ($search) {
                        $empQ->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by Department
        if ($request->filled('department_id')) {
            $query->whereHas('employee', function ($q) use ($request) {
                $q->where('department_id', $request->input('department_id'));
            });
        }

        // Filter by TPS Level
        if ($request->filled('level')) {
            $query->whereHas('employee', function ($q) use ($request) {
                $q->where('current_tps_level', $request->input('level'));
            });
        }

        // Filter by Status (not_started, in_progress, delay, completed)
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter by Date Range
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('planned_start', [$request->input('start_date'), $request->input('end_date')]);
        }

        $perPage = max(5, min(100, $request->integer('rows', $request->integer('per_page', 10))));
        $activities = $query->latest()->paginate($perPage)->withQueryString();

        // KPI Counts combined into a single aggregate query (O(log N) / single pass).
        $scope = ActivityPlan::query()
            ->whereHas('employee', fn ($e) => $e->where('status', 'active'));
        if ($user->isKaryawan()) {
            $scope->where('employee_id', $user->employee_id ?? 0);
        }

        $weekAgo = now()->subDays(7);
        $kpi = $scope->selectRaw(
            "COUNT(*) as total,
             SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
             SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
             SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as this_week,
             SUM(CASE WHEN status = 'delay' OR (status = 'in_progress' AND progress_pct >= 70) THEN 1 ELSE 0 END) as reviews_due",
            [$weekAgo]
        )->first();

        $totalActivities = (int) ($kpi?->total ?? 0);
        $inProgressActivities = (int) ($kpi?->in_progress ?? 0);
        $completedActivities = (int) ($kpi?->completed ?? 0);
        $thisWeekNew = (int) ($kpi?->this_week ?? 0);
        $reviewsDue = (int) ($kpi?->reviews_due ?? 0);

        $completionRate = $totalActivities > 0
            ? round(($completedActivities / $totalActivities) * 100, 1)
            : 0;

        // Progress updates still awaiting an Admin decision (ACC).
        $pendingReviews = ActivityProgress::query()
            ->where('approval_status', ActivityProgress::STATUS_PENDING)
            ->whereHas('activityPlan.employee', fn ($e) => $e->where('status', 'active'))
            ->when($user->isKaryawan(), function ($q) use ($user) {
                $q->whereHas('activityPlan', fn ($a) => $a->where('employee_id', $user->employee_id ?? 0));
            })
            ->count();

        // Verified & pending Kaizen Saving summary.
        $verifiedSavingTotal = 0;
        $pendingSavingCount = 0;
        if ($hasSavingsTable) {
            $savingStats = KaizenSaving::query()
                ->whereHas('activityPlan.employee', fn ($e) => $e->where('status', 'active'))
                ->when($user->isKaryawan(), function ($q) use ($user) {
                    $q->whereHas('activityPlan', fn ($a) => $a->where('employee_id', $user->employee_id ?? 0));
                })
                ->selectRaw(
                    "SUM(CASE WHEN status = 'verified' THEN annualized_saving ELSE 0 END) as verified_total,
                     SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_cnt"
                )
                ->first();

            $verifiedSavingTotal = (int) ($savingStats?->verified_total ?? 0);
            $pendingSavingCount = (int) ($savingStats?->pending_cnt ?? 0);
        }

        // Dropdowns & Filters Master Data
        $departments = Department::orderBy('name')->get();
        $tpsLevels = ['KP4', 'KP3', 'Advance', 'KP1'];

        // Current Genba Milestone
        $activeMilestone = Workshop::whereIn('status', ['scheduled', 'ongoing'])->orderBy('start_date')->first()
            ?? Workshop::latest('start_date')->first();

        return view('activity.index', compact(
            'activities',
            'totalActivities',
            'inProgressActivities',
            'completedActivities',
            'thisWeekNew',
            'reviewsDue',
            'completionRate',
            'pendingReviews',
            'verifiedSavingTotal',
            'pendingSavingCount',
            'departments',
            'tpsLevels',
            'activeMilestone'
        ));
    }

    /**
     * Show the form for creating a new activity plan.
     */
    public function create(Request $request): View
    {
        $user = $request->user();
        $lockedEmployee = $user->isKaryawan() ? $user->employee : null;

        if ($user->isKaryawan() && ! $lockedEmployee) {
            abort(403, 'Akun Anda belum terhubung ke data karyawan. Hubungi Admin.');
        }

        $employees = $lockedEmployee
            ? collect([$lockedEmployee])
            : Employee::where('status', 'active')->orderBy('name')->get();

        $departments = Department::orderBy('name')->get();

        return view('activity.create', compact('employees', 'departments', 'lockedEmployee'));
    }

    /**
     * Store a newly created activity plan in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $this->validateActivityPayload($request, false);

        $includeSaving = ($validated['include_saving'] ?? '0') === '1';
        $savingCategory = $validated['saving_category'] ?? null;
        $targetAnnualSaving = $validated['target_annual_saving'] ?? null;
        $implementationCost = $validated['implementation_cost'] ?? null;
        $calculationBasis = isset($validated['calculation_basis']) ? trim((string) $validated['calculation_basis']) : null;

        $attributes = $this->extractActivityAttributes($validated);

        $employee = $user->isKaryawan()
            ? $user->employee
            : Employee::find($validated['employee_id'] ?? null);

        if (! $employee) {
            return back()->withInput()->withErrors(['employee_id' => 'Key Person / PIC wajib dipilih.']);
        }

        if ($employee->status !== 'active') {
            return back()->withInput()->withErrors(['employee_id' => 'Karyawan berstatus nonaktif/keluar tidak dapat ditambahkan ke activity aktif.']);
        }

        $attributes['employee_id'] = $employee->id;
        $attributes['pic'] = ($attributes['pic'] ?? null) ?: $employee->name;

        $activity = ActivityPlan::create($attributes);

        $hasSavingData = $includeSaving
            || ($targetAnnualSaving !== null && $targetAnnualSaving !== '')
            || ($implementationCost !== null && $implementationCost !== '')
            || ($calculationBasis !== null && $calculationBasis !== '')
            || $request->hasFile('evidence');

        if (Schema::hasTable('kaizen_savings') && $hasSavingData) {
            $annual = (int) ($targetAnnualSaving ?? 0);
            $cost = (int) ($implementationCost ?? 0);
            $savingData = [
                'activity_plan_id' => $activity->id,
                'saving_category' => $savingCategory ?: KaizenSaving::keyFromActivityCategory($activity->category),
                'calculation_basis' => $calculationBasis !== '' ? $calculationBasis : null,
                'target_annual_saving' => $annual,
                'monthly_saving' => (int) round($annual / 12),
                'annualized_saving' => $annual,
                'implementation_cost' => $cost,
                'net_saving' => $annual - $cost,
                'status' => KaizenSaving::STATUS_ESTIMATED,
                'submitted_by' => $user->id,
            ];

            if ($request->hasFile('evidence')) {
                $stored = SecureFileUpload::storeDocument(
                    $request->file('evidence'),
                    'kaizen-savings',
                    'ks-act'.$activity->id,
                    'evidence'
                );
                $savingData['evidence_path'] = $stored['path'];
            }

            KaizenSaving::create($savingData);
        }

        return redirect()->route('activity.show', $activity->id)
            ->with('success', "Proyek Kaizen '{$activity->title}' berhasil didaftarkan ke Activity Log.");
    }

    /**
     * Display the specified activity plan with milestones & progress logs.
     */
    public function show(Request $request, int $id): View
    {
        $relations = [
            'employee.department',
            'employee.plant',
            'progressUpdates' => fn ($q) => $q->with(['submittedBy.employee', 'reviewer'])->latest(),
            'followups.admin',
        ];
        if (Schema::hasTable('kaizen_savings')) {
            $relations[] = 'kaizenSaving.submitter';
            $relations[] = 'kaizenSaving.verifier';
        }

        $activity = ActivityPlan::with($relations)->findOrFail($id);

        $this->authorizeView($request, $activity);

        return view('activity.show', compact('activity'));
    }

    /**
     * Show the form for editing the specified activity plan.
     */
    public function edit(int $id): View
    {
        $activity = Schema::hasTable('kaizen_savings')
            ? ActivityPlan::with('kaizenSaving')->findOrFail($id)
            : ActivityPlan::findOrFail($id);
        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        return view('activity.edit', compact('activity', 'employees', 'departments'));
    }

    /**
     * Update the specified activity plan in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $activity = ActivityPlan::findOrFail($id);

        $validated = $this->validateActivityPayload($request, true);

        $includeSaving = ($validated['include_saving'] ?? '0') === '1';
        $savingCategory = $validated['saving_category'] ?? null;
        $targetAnnualSaving = $validated['target_annual_saving'] ?? null;
        $implementationCost = $validated['implementation_cost'] ?? null;
        $calculationBasis = isset($validated['calculation_basis']) ? trim((string) $validated['calculation_basis']) : null;

        $attributes = $this->extractActivityAttributes($validated);
        $attributes['employee_id'] = $validated['employee_id'];

        $activity->update($attributes);

        $hasSavingData = $includeSaving
            || ($targetAnnualSaving !== null && $targetAnnualSaving !== '')
            || ($implementationCost !== null && $implementationCost !== '')
            || ($calculationBasis !== null && $calculationBasis !== '')
            || $request->hasFile('evidence');

        $resolvedCategoryKey = KaizenSaving::keyFromActivityCategory($activity->category);

        if (Schema::hasTable('kaizen_savings') && $hasSavingData) {
            $existing = $activity->kaizenSaving;
            $annual = $targetAnnualSaving !== null && $targetAnnualSaving !== ''
                ? (int) $targetAnnualSaving
                : (int) ($existing?->annualized_saving ?: ($existing?->target_annual_saving ?? 0));
            $cost = $implementationCost !== null && $implementationCost !== ''
                ? (int) $implementationCost
                : (int) ($existing?->implementation_cost ?? 0);

            $savingData = [
                'saving_category' => $savingCategory ?: $resolvedCategoryKey,
                'calculation_basis' => $calculationBasis !== null && $calculationBasis !== ''
                    ? $calculationBasis
                    : $existing?->calculation_basis,
                'target_annual_saving' => $annual,
                'monthly_saving' => (int) round($annual / 12),
                'annualized_saving' => $annual,
                'implementation_cost' => $cost,
                'net_saving' => $annual - $cost,
            ];

            if ($request->hasFile('evidence')) {
                $stored = SecureFileUpload::storeDocument(
                    $request->file('evidence'),
                    'kaizen-savings',
                    'ks-act'.$activity->id,
                    'evidence',
                    $existing?->evidence_path
                );
                $savingData['evidence_path'] = $stored['path'];
            }

            if ($existing) {
                $existing->update($savingData);
            } else {
                KaizenSaving::create(array_merge($savingData, [
                    'activity_plan_id' => $activity->id,
                    'status' => KaizenSaving::STATUS_ESTIMATED,
                    'submitted_by' => $request->user()->id,
                ]));
            }
        } elseif (Schema::hasTable('kaizen_savings') && $activity->kaizenSaving) {
            $activity->kaizenSaving->update([
                'saving_category' => $resolvedCategoryKey,
            ]);
        }

        return redirect()->route('activity.show', $activity->id)
            ->with('success', "Proyek Kaizen '{$activity->title}' berhasil diperbarui.");
    }

    /**
     * Remove the specified activity plan from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $activity = ActivityPlan::findOrFail($id);
        $title = $activity->title;
        $activity->delete();

        return redirect()->route('activity')
            ->with('success', "Proyek Kaizen '{$title}' berhasil dihapus.");
    }

    /**
     * Admin records a monitoring / follow-up note for an activity.
     */
    public function storeFollowup(Request $request, int $id): RedirectResponse
    {
        $activity = ActivityPlan::findOrFail($id);

        $validated = $request->validate([
            'followup_note' => 'required|string|max:1000',
            'status' => 'nullable|in:pending,in_review,resolved,escalated',
        ]);

        ActivityFollowup::create([
            'activity_plan_id' => $activity->id,
            'admin_id' => $request->user()->id,
            'followup_note' => $validated['followup_note'],
            'status' => $validated['status'] ?? 'pending',
        ]);

        return back()->with('success', 'Catatan monitoring berhasil ditambahkan.');
    }

    /**
     * Karyawan may only inspect their own activity records.
     */
    private function authorizeView(Request $request, ActivityPlan $activity): void
    {
        $user = $request->user();

        if ($user->isKaryawan() && (int) $activity->employee_id !== (int) $user->employee_id) {
            abort(403, 'Anda hanya dapat melihat activity milik sendiri.');
        }
    }

    /**
     * Validate either dual/per-pillar card payload (`pillar_items`) or legacy flat activity payload.
     *
     * @return array<string, mixed>
     */
    private function validateActivityPayload(Request $request, bool $requireEmployeeId): array
    {
        $commonRules = [
            'employee_id' => $requireEmployeeId ? 'required|exists:employees,id' : 'nullable|exists:employees,id',
            'actual_start' => 'nullable|date',
            'actual_end' => 'nullable|date',
            'pic' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'batch' => 'nullable|string|max:50',
            'include_saving' => 'nullable|in:0,1',
            'saving_category' => 'nullable|string|in:'.implode(',', array_keys(KaizenSaving::CATEGORIES)),
            'target_annual_saving' => 'nullable|integer|min:0|max:999999999999',
            'implementation_cost' => 'nullable|integer|min:0|max:999999999999',
            'calculation_basis' => 'nullable|string|max:2000',
            'evidence' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf,xls,xlsx,doc,docx|max:5120',
        ];

        if ($request->has('pillar_items')) {
            $rules = array_merge($commonRules, [
                'pillars' => 'required|array|min:1',
                'pillars.*' => 'string|in:'.implode(',', ActivityPlan::PILLARS),
                'pillar_items' => 'required|array',
            ]);

            $requestedPillars = array_values(array_intersect(
                ActivityPlan::PILLARS,
                array_map(static fn ($v) => strtoupper((string) $v), (array) $request->input('pillars', []))
            ));

            foreach ($requestedPillars as $p) {
                $rules["pillar_items.{$p}.category"] = 'required|string|max:50';
                $rules["pillar_items.{$p}.title"] = 'required|string|max:200';
                $rules["pillar_items.{$p}.description"] = 'nullable|string';
                $rules["pillar_items.{$p}.planned_start"] = 'required|date';
                $rules["pillar_items.{$p}.planned_end"] = "required|date|after_or_equal:pillar_items.{$p}.planned_start";
                $rules["pillar_items.{$p}.status"] = 'required|string|in:not_started,in_progress,delay,completed';
                $rules["pillar_items.{$p}.progress_pct"] = 'required|integer|min:0|max:100';
            }

            return $request->validate($rules);
        }

        return $request->validate(array_merge($commonRules, [
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'category' => 'required|string|max:50',
            'pillar' => 'nullable|string|max:30',
            'pillars' => 'nullable|array',
            'pillars.*' => 'string|in:'.implode(',', ActivityPlan::PILLARS),
            'planned_start' => 'required|date',
            'planned_end' => 'required|date|after_or_equal:planned_start',
            'status' => 'required|string|in:not_started,in_progress,delay,completed',
            'progress_pct' => 'required|integer|min:0|max:100',
        ]));
    }

    /**
     * Build ActivityPlan column attributes from validated request data (supports 1 or 2 pillar cards).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function extractActivityAttributes(array $validated): array
    {
        $hasDetailsCol = Schema::hasColumn('activity_plans', 'pillar_details');

        if (isset($validated['pillar_items']) && is_array($validated['pillar_items'])) {
            $selectedPillars = array_values(array_intersect(
                ActivityPlan::PILLARS,
                array_map(static fn ($v) => strtoupper((string) $v), (array) ($validated['pillars'] ?? []))
            ));

            $details = [];
            $titles = [];
            $descriptions = [];
            $starts = [];
            $ends = [];
            $statuses = [];
            $progresses = [];
            $primaryCategory = null;

            foreach ($selectedPillars as $p) {
                $item = $validated['pillar_items'][$p] ?? [];
                $cardTitle = trim((string) ($item['title'] ?? ''));
                $cardCategory = trim((string) ($item['category'] ?? ''));
                $cardDesc = isset($item['description']) && trim((string) $item['description']) !== ''
                    ? trim((string) $item['description'])
                    : null;
                $cardStart = (string) ($item['planned_start'] ?? now()->toDateString());
                $cardEnd = (string) ($item['planned_end'] ?? $cardStart);
                $cardStatus = (string) ($item['status'] ?? 'in_progress');
                $cardProgress = (int) ($item['progress_pct'] ?? 0);

                $details[$p] = [
                    'category' => $cardCategory,
                    'title' => $cardTitle,
                    'description' => $cardDesc,
                    'planned_start' => $cardStart,
                    'planned_end' => $cardEnd,
                    'status' => $cardStatus,
                    'progress_pct' => $cardProgress,
                ];

                $primaryCategory ??= $cardCategory;
                $titles[] = $cardTitle;
                if ($cardDesc !== null) {
                    $descriptions[] = count($selectedPillars) > 1 ? "[{$p}] {$cardDesc}" : $cardDesc;
                }
                $starts[] = $cardStart;
                $ends[] = $cardEnd;
                $statuses[] = $cardStatus;
                $progresses[] = $cardProgress;
            }

            $uniqueTitles = array_values(array_unique($titles));
            $combinedTitle = Str::limit(implode(' / ', $uniqueTitles), 200, '');

            if (count(array_unique($statuses)) === 1) {
                $combinedStatus = $statuses[0];
            } elseif (in_array('delay', $statuses, true)) {
                $combinedStatus = 'delay';
            } else {
                $combinedStatus = 'in_progress';
            }

            $attrs = [
                'title' => $combinedTitle,
                'description' => $descriptions !== [] ? implode("\n\n", $descriptions) : null,
                'category' => $primaryCategory ?: KaizenSaving::CATEGORIES[KaizenSaving::DEFAULT_CATEGORY],
                'pillar' => implode(',', $selectedPillars),
                'planned_start' => min($starts),
                'planned_end' => max($ends),
                'actual_start' => $validated['actual_start'] ?? null,
                'actual_end' => $validated['actual_end'] ?? null,
                'status' => $combinedStatus,
                'progress_pct' => (int) round(array_sum($progresses) / max(1, count($progresses))),
                'pic' => $validated['pic'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'batch' => $validated['batch'] ?? null,
            ];

            if ($hasDetailsCol) {
                $attrs['pillar_details'] = $details;
            }

            return $attrs;
        }

        // Legacy flat payload fallback
        $encodedPillar = ActivityPlan::encodePillars($validated['pillars'] ?? $validated['pillar'] ?? null);
        $attrs = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
            'planned_start' => $validated['planned_start'],
            'planned_end' => $validated['planned_end'],
            'actual_start' => $validated['actual_start'] ?? null,
            'actual_end' => $validated['actual_end'] ?? null,
            'status' => $validated['status'],
            'progress_pct' => (int) $validated['progress_pct'],
            'pic' => $validated['pic'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'batch' => $validated['batch'] ?? null,
        ];

        if ($encodedPillar !== null) {
            $attrs['pillar'] = $encodedPillar;
        }

        return $attrs;
    }
}
