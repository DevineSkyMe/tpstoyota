<?php

namespace App\Http\Controllers;

use App\Models\Workshop;
use App\Models\WorkshopMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkshopMaterialController extends Controller
{
    /**
     * Material management lives inside the workshop detail page.
     */
    public function index(Workshop $workshop): RedirectResponse
    {
        return redirect()->route('workshops.show', $workshop);
    }

    public function create(Workshop $workshop): View
    {
        return view('workshop-materials.create', compact('workshop'));
    }

    public function store(Request $request, Workshop $workshop): RedirectResponse
    {
        $validated = $this->validateMaterial($request);
        $validated['workshop_id'] = $workshop->id;
        $validated['sort_order'] = $validated['sort_order'] ?? $workshop->materials()->max('sort_order') + 1;

        $material = $workshop->materials()->create($validated);

        return redirect()->route('workshop-materials.show', [$workshop, $material])
            ->with('success', "Materi {$material->title} berhasil ditambahkan.");
    }

    public function show(Workshop $workshop, WorkshopMaterial $material): View
    {
        $this->ensureBelongsToWorkshop($workshop, $material);

        $material->load([
            'grades.employee',
            'grades.grader',
            'workshop.participants.employee',
        ]);

        $participants = $material->workshop->participants->sortBy(fn ($participant) => $participant->employee->name ?? '');
        // O(1) hash lookup instead of O(N) Collection::contains() inside filter().
        $gradedIdSet = $material->grades->pluck('participant_id')->flip();
        $ungradedParticipants = $participants
            ->filter(fn ($participant) => ! isset($gradedIdSet[$participant->id]))
            ->values();
        $ungradedCount = $ungradedParticipants->count();

        $participantOptions = $ungradedParticipants->map(fn ($participant): array => [
            'id' => $participant->id,
            'label' => $participant->employee?->name ?? 'Karyawan dihapus',
            'meta' => trim(($participant->employee?->username ?? '').' '.($participant->employee?->current_tps_level ?? '')),
        ])->values()->all();

        $canGrade = auth()->user()->isOmdd();

        return view('workshop-materials.show', compact(
            'workshop',
            'material',
            'participants',
            'participantOptions',
            'ungradedCount',
            'canGrade'
        ));
    }

    public function edit(Workshop $workshop, WorkshopMaterial $material): View
    {
        $this->ensureBelongsToWorkshop($workshop, $material);

        return view('workshop-materials.edit', compact('workshop', 'material'));
    }

    public function update(Request $request, Workshop $workshop, WorkshopMaterial $material): RedirectResponse
    {
        $this->ensureBelongsToWorkshop($workshop, $material);

        $material->update($this->validateMaterial($request));

        return redirect()->route('workshop-materials.show', [$workshop, $material])
            ->with('success', "Materi {$material->title} berhasil diperbarui.");
    }

    public function destroy(Workshop $workshop, WorkshopMaterial $material): RedirectResponse
    {
        $this->ensureBelongsToWorkshop($workshop, $material);

        $title = $material->title;
        $material->delete();

        return redirect()->route('workshops.show', $workshop)
            ->with('success', "Materi {$title} berhasil dihapus.");
    }

    /**
     * Shared validation rules for create & update.
     */
    private function validateMaterial(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'week_no' => ['nullable', 'integer', 'min:1', 'max:52'],
            'link_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
    }

    private function ensureBelongsToWorkshop(Workshop $workshop, WorkshopMaterial $material): void
    {
        abort_unless((int) $material->workshop_id === (int) $workshop->id, 404);
    }
}
