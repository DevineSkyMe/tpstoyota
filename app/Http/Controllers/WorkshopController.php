<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Workshop;
use App\Models\WorkshopMaterial;
use App\Models\WorkshopParticipant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkshopController extends Controller
{
    /**
     * Display the workshop catalogue for every role.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $canManage = $user->isOmdd();

        $query = Workshop::query()
            ->select('workshops.*')
            ->join('batches', 'workshops.batch_id', '=', 'batches.id')
            ->withCount([
                'participants' => fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('status', 'active')),
                'participants as confirmed_participants_count' => fn ($q) => $q->where('confirmation_status', 'confirmed')
                    ->whereHas('employee', fn ($e) => $e->where('status', 'active')),
                'evaluations' => fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('status', 'active')),
                'materials',
            ])
            ->with('creator', 'batch');

        if ($request->filled('status')) {
            $query->where('workshops.status', $request->input('status'));
        }

        if ($request->filled('batch_id')) {
            $query->where('workshops.batch_id', $request->integer('batch_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('workshops.title', 'like', "%{$search}%")
                    ->orWhere('batches.name', 'like', "%{$search}%")
                    ->orWhere('batches.location', 'like', "%{$search}%");
            });
        }

        $myWorkshopIds = $user->employee_id
            ? WorkshopParticipant::where('employee_id', $user->employee_id)->pluck('workshop_id')->all()
            : [];

        // Participants may only see the workshops they are enrolled in.
        if ($user->isKaryawan()) {
            $query->whereIn('workshops.id', $myWorkshopIds ?: [0]);
        }

        $batches = Batch::orderByDesc('year')->orderByDesc('id')->get();

        $workshops = $query->orderByDesc('batches.year')
            ->orderByDesc('batches.id')
            ->orderByDesc('workshops.id')
            ->paginate(9)
            ->withQueryString();

        return view('workshops.index', compact('workshops', 'batches', 'myWorkshopIds', 'canManage'));
    }

    /**
     * Show a workshop with its materials, participants and grade recap.
     */
    public function show(Request $request, Workshop $workshop): View
    {
        $user = $request->user();
        $canEditWorkshop = $user->isOmdd();
        $canManageMaterials = $user->isOmdd();
        $canEvaluate = $user->isOmdd() || $user->isAdmin();
        // Nilai materi hanya ditulis OMDD; Admin melihat hasilnya saja.
        $canGrade = $user->isOmdd();

        $workshop->load([
            'batch',
            'participants' => fn ($q) => $q->with([
                'employee.plant',
                'employee.department',
                'evaluation',
                'evidences',
                // DB-side ORDER BY name via join → O(N log N) in DB, eliminates PHP sortBy.
            ])->join('employees', 'workshop_participants.employee_id', '=', 'employees.id')
                ->where('employees.status', 'active')
                ->orderBy('employees.name')
                ->select('workshop_participants.*'),
            'evaluations' => fn ($q) => $q->with('evaluator')
                ->whereHas('employee', fn ($e) => $e->where('status', 'active')),
            'materials' => fn ($q) => $q->withCount([
                'grades' => fn ($g) => $g->whereHas('employee', fn ($e) => $e->where('status', 'active')),
            ])
                ->withAvg([
                    'grades' => fn ($g) => $g->whereHas('employee', fn ($e) => $e->where('status', 'active')),
                ], 'score')
                ->orderBy('sort_order')
                ->orderBy('id'),
            'grades' => fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('status', 'active')),
            'scoreReports',
        ]);

        // participants are already sorted by DB; no PHP sortBy needed.
        $participants = $workshop->participants;

        $myParticipant = $user->employee_id
            ? $participants->firstWhere('employee_id', $user->employee_id)
            : null;

        // Participants may only open workshops they have joined.
        if ($user->isKaryawan() && ! $myParticipant) {
            abort(403, 'Anda hanya dapat melihat workshop yang Anda ikuti.');
        }

        $selectableParticipants = $user->isKaryawan()
            ? collect([$myParticipant])->filter()
            : $participants;

        $selectedParticipant = $selectableParticipants->firstWhere('id', $request->integer('participant_id'))
            ?? $selectableParticipants->first();

        $participantOptions = $selectableParticipants->map(fn ($participant): array => [
            'id' => $participant->id,
            'label' => $participant->employee?->name ?? 'Karyawan dihapus',
            'meta' => trim(($participant->employee?->username ?? '').' '.($participant->employee?->current_tps_level ?? '')),
        ])->values()->all();

        $participantGrades = $selectedParticipant
            ? $workshop->grades->where('participant_id', $selectedParticipant->id)->keyBy('material_id')
            : collect();

        // Merge grades across ALL workshops in this batch whenever Tangen/material is the same,
        // and display the averaged score per Tangen in the workshop chart.
        $batchRadarCharts = collect();
        if ($canEvaluate && $selectedParticipant?->employee && $workshop->batch_id) {
            $batchRadarCharts = $selectedParticipant->employee->radarChartDataPerBatch((int) $workshop->batch_id);
        }

        // Number of weeks the workshop runs, used for the weekly evidence tracker.
        $totalWeeks = 1;
        if ($workshop->start_date && $workshop->end_date) {
            $days = $workshop->start_date->diffInDays($workshop->end_date) + 1;
            $totalWeeks = max(1, (int) ceil($days / 7));
        }

        $existingMaterialTitles = $workshop->materials
            ->pluck('title')
            ->map(fn (string $t): string => mb_strtolower(trim($t)))
            ->flip();

        $tangenOptions = [
            '6/12 Tangen' => array_map(
                fn (array $item): array => $item + ['exists' => $existingMaterialTitles->has(mb_strtolower(trim($item['title'])))],
                WorkshopMaterial::TANGEN_6_ITEMS
            ),
            '12 Tangen' => array_map(
                fn (array $item): array => $item + ['exists' => $existingMaterialTitles->has(mb_strtolower(trim($item['title'])))],
                WorkshopMaterial::TANGEN_12_EXTRA_ITEMS
            ),
        ];

        return view('workshops.show', compact(
            'workshop',
            'canEditWorkshop',
            'canManageMaterials',
            'canEvaluate',
            'canGrade',
            'myParticipant',
            'selectedParticipant',
            'participantOptions',
            'participantGrades',
            'batchRadarCharts',
            'tangenOptions',
            'totalWeeks'
        ));
    }

    /**
     * Show the workshop creation form.
     */
    public function create(Request $request): View
    {
        $batches = Batch::orderByDesc('year')->orderByDesc('id')->get();
        $fixedBatch = $request->filled('batch_id')
            ? Batch::findOrFail($request->integer('batch_id'))
            : null;

        return view('workshops.create', compact('batches', 'fixedBatch'));
    }

    /**
     * Store a new workshop under an OMDD batch and enrol the batch roster.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(array_merge($this->rules(), [
            'material_package' => ['nullable', 'string', 'in:none,6_tangen,12_tangen'],
        ]));

        $package = $validated['material_package'] ?? 'none';
        unset($validated['material_package']);

        $batch = Batch::findOrFail($validated['batch_id']);
        $validated['year'] = $batch->year;
        $validated['created_by'] = $request->user()->id;

        $workshop = Workshop::create($validated);
        $batch->syncRosterToWorkshops($request->user()->id);

        $addedMaterials = 0;
        if (in_array($package, ['6_tangen', '12_tangen'], true)) {
            $addedMaterials = WorkshopMaterial::seedPackageForWorkshop($workshop, $package);
        }

        $suffix = $addedMaterials > 0 ? " ({$addedMaterials} materi Tangen otomatis dimuat)" : '';

        return redirect()->route('workshops.show', $workshop)
            ->with('success', "Workshop {$workshop->title} berhasil dibuat{$suffix}.");
    }

    /**
     * Show the workshop edit form.
     */
    public function edit(Workshop $workshop): View
    {
        $batches = Batch::orderByDesc('year')->orderByDesc('id')->get();

        return view('workshops.edit', compact('workshop', 'batches'));
    }

    /**
     * Update a workshop batch.
     */
    public function update(Request $request, Workshop $workshop): RedirectResponse
    {
        $validated = $request->validate($this->rules($workshop->id));
        // The roster belongs to the original batch; moving a workshop would orphan it.
        $validated['batch_id'] = $workshop->batch_id;
        $validated['year'] = Batch::findOrFail($workshop->batch_id)->year;
        $workshop->update($validated);

        return redirect()->route('workshops.show', $workshop)
            ->with('success', "Workshop {$workshop->title} berhasil diperbarui.");
    }

    /**
     * Delete a workshop batch and its dependent stage records.
     */
    public function destroy(Workshop $workshop): RedirectResponse
    {
        $title = $workshop->title;
        $workshop->delete();

        return redirect()->route('workshops.index')
            ->with('success', "Workshop {$title} berhasil dihapus.");
    }

    /**
     * Validation rules shared by create & update.
     */
    private function rules(?int $ignoreId = null): array
    {
        return [
            'batch_id' => ['required', 'exists:batches,id'],
            'title' => ['required', 'string', 'max:150'],
            'status' => ['required', 'string', 'in:draft,scheduled,ongoing,completed'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ];
    }
}
