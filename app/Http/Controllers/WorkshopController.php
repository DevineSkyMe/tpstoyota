<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\BatchParticipant;
use App\Models\Employee;
use App\Models\Workshop;
use App\Models\WorkshopParticipant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkshopController extends Controller
{
    /**
     * Display the workshop catalogue for every role.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $canManage = $user->isAdmin() || $user->isOmdd();

        $query = Workshop::query()
            ->select('workshops.*')
            ->join('batches', 'workshops.batch_id', '=', 'batches.id')
            ->withCount([
                'participants',
                'participants as confirmed_participants_count' => fn ($q) => $q->where('confirmation_status', 'confirmed'),
                'evaluations',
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
                    ->orWhere('workshops.location', 'like', "%{$search}%")
                    ->orWhere('batches.name', 'like', "%{$search}%");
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
        $canManage = $user->isAdmin();
        $canManageParticipants = $user->isAdmin() || $user->isOmdd();
        $canManageMaterials = $user->isOmdd();
        $canEvaluate = $user->isOmdd() || $user->isAdmin();
        $canGrade = $canEvaluate;

        $workshop->load([
            'batch',
            'participants' => fn ($q) => $q->with([
                'employee.plant',
                'employee.department',
                'evaluation',
                'evidences.reviewer',
            ])->orderBy('id'),
            'evaluations.evaluator',
            'materials' => fn ($q) => $q->withCount('grades')
                ->withAvg('grades', 'score')
                ->orderBy('sort_order')
                ->orderBy('id'),
            'grades',
            'scoreReports',
        ]);

        $participants = $workshop->participants
            ->sortBy(fn ($participant) => $participant->employee->name ?? '');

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

        // Number of weeks the workshop runs, used for the weekly evidence tracker.
        $totalWeeks = 1;
        if ($workshop->start_date && $workshop->end_date) {
            $days = $workshop->start_date->diffInDays($workshop->end_date) + 1;
            $totalWeeks = max(1, (int) ceil($days / 7));
        }

        $eligibleEmployees = $canManageParticipants
            ? Employee::where('status', 'active')
                ->whereNotIn('id', $workshop->participants->pluck('employee_id'))
                ->orderBy('name')
                ->get()
            : collect();

        $eligibleEmployeeOptions = $eligibleEmployees->map(fn (Employee $employee): array => [
            'id' => $employee->id,
            'label' => $employee->name,
            'meta' => trim($employee->username.' '.($employee->position ?? '')),
        ])->values()->all();

        return view('workshops.show', compact(
            'workshop',
            'canManage',
            'canManageParticipants',
            'canManageMaterials',
            'canEvaluate',
            'canGrade',
            'myParticipant',
            'selectedParticipant',
            'participantOptions',
            'participantGrades',
            'eligibleEmployees',
            'eligibleEmployeeOptions',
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
        $validated = $request->validate($this->rules());

        $batch = Batch::findOrFail($validated['batch_id']);
        $validated['year'] = $batch->year;
        $validated['created_by'] = $request->user()->id;

        $workshop = Workshop::create($validated);
        $batch->syncRosterToWorkshops($request->user()->id);

        return redirect()->route('workshops.show', $workshop)
            ->with('success', "Workshop {$workshop->title} berhasil dibuat.");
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
        $validated['year'] = Batch::findOrFail($validated['batch_id'])->year;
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
     * Admin/OMDD adds an employee; the batch roster is kept in sync so the
     * participant is also enrolled in the sibling workshops.
     */
    public function addParticipant(Request $request, Workshop $workshop): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => [
                'required',
                'exists:employees,id',
                Rule::unique('workshop_participants', 'employee_id')->where('workshop_id', $workshop->id),
            ],
        ]);

        $participant = WorkshopParticipant::create([
            'workshop_id' => $workshop->id,
            'employee_id' => $validated['employee_id'],
            'confirmed_by' => $request->user()->id,
            'confirmation_status' => 'confirmed',
        ]);

        $batch = $workshop->batch;
        if ($batch) {
            BatchParticipant::firstOrCreate([
                'batch_id' => $batch->id,
                'employee_id' => $participant->employee_id,
            ], ['added_by' => $request->user()->id]);

            $batch->syncRosterToWorkshops($request->user()->id);
        }

        return back()->with('success', "Peserta {$participant->employee->name} berhasil ditambahkan.");
    }

    /**
     * Admin confirms a pending participant.
     */
    public function confirmParticipant(Request $request, Workshop $workshop, WorkshopParticipant $participant): RedirectResponse
    {
        abort_unless((int) $participant->workshop_id === (int) $workshop->id, 404);

        $participant->update([
            'confirmation_status' => 'confirmed',
            'confirmed_by' => $request->user()->id,
        ]);

        return back()->with('success', "Peserta {$participant->employee->name} dikonfirmasi.");
    }

    /**
     * Removing from one workshop also removes the employee from the batch
     * roster and every sibling workshop, keeping the hierarchy consistent.
     */
    public function removeParticipant(Workshop $workshop, WorkshopParticipant $participant): RedirectResponse
    {
        abort_unless((int) $participant->workshop_id === (int) $workshop->id, 404);

        $employeeId = $participant->employee_id;
        $participant->delete();
        $workshop->batch?->removeParticipant($employeeId);

        return back()->with('success', 'Peserta dikeluarkan dari batch dan seluruh workshop.');
    }

    /**
     * Validation rules shared by create & update.
     */
    private function rules(?int $ignoreId = null): array
    {
        return [
            'batch_id' => ['required', 'exists:batches,id'],
            'title' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:150'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:500'],
            'status' => ['required', 'string', 'in:draft,scheduled,ongoing,completed'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ];
    }
}
