<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BatchController extends Controller
{
    /**
     * List every OMDD intake batch.
     */
    public function index(Request $request): View
    {
        $query = Batch::withCount(['workshops', 'participants']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('year', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $batches = $query->orderByDesc('year')->orderByDesc('id')->paginate(9)->withQueryString();

        return view('batches.index', compact('batches'));
    }

    public function create(): View
    {
        return view('batches.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $batch = Batch::create($validated);

        return redirect()->route('batches.show', $batch)
            ->with('success', "Batch {$batch->name} berhasil dibuat.");
    }

    public function show(Batch $batch): View
    {
        $batch->loadCount(['workshops', 'participants']);
        $batch->load([
            'participants' => fn ($q) => $q->orderBy('name')->orderBy('id'),
            'workshops' => fn ($q) => $q->withCount(['participants', 'materials'])
                ->orderBy('start_date')
                ->orderBy('id'),
        ]);

        $rosterIds = $batch->participants->pluck('id');
        $eligibleEmployees = Employee::where('status', 'active')
            ->whereNotIn('id', $rosterIds)
            ->orderBy('name')
            ->get();

        $eligibleEmployeeOptions = $eligibleEmployees->map(fn (Employee $employee): array => [
            'id' => $employee->id,
            'label' => $employee->name,
            'meta' => trim($employee->username.' '.($employee->position ?? '')),
        ])->values()->all();

        return view('batches.show', compact(
            'batch',
            'eligibleEmployees',
            'eligibleEmployeeOptions'
        ));
    }

    public function edit(Batch $batch): View
    {
        return view('batches.edit', compact('batch'));
    }

    public function update(Request $request, Batch $batch): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $yearChanged = (int) $validated['year'] !== (int) $batch->year;
        $batch->update($validated);

        if ($yearChanged) {
            $batch->workshops()->update(['year' => $batch->year]);
        }

        return redirect()->route('batches.show', $batch)
            ->with('success', "Batch {$batch->name} berhasil diperbarui.");
    }

    public function destroy(Batch $batch): RedirectResponse
    {
        $name = $batch->name;

        // Workshop and all of its dependent records are removed with the batch.
        foreach ($batch->workshops as $workshop) {
            $workshop->delete();
        }

        $batch->delete();

        return redirect()->route('batches.index')
            ->with('success', "Batch {$name} beserta workshop di dalamnya berhasil dihapus.");
    }

    /**
     * Validation rules shared by create & update.
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'location' => ['nullable', 'string', 'max:150'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:500'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:draft,scheduled,ongoing,completed'],
        ];
    }
}
