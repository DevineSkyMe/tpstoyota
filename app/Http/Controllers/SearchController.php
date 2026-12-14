<?php

namespace App\Http\Controllers;

use App\Models\ActivityPlan;
use App\Models\Employee;
use App\Models\Workshop;
use App\Models\WorkshopParticipant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * Global search across the records the current role is allowed to see.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $term = trim((string) $request->input('q', ''));

        $employees = collect();
        $activities = collect();
        $workshops = collect();
        $canAccessActivity = (bool) $user?->canAccessActivity();

        if ($term !== '') {
            $employeeQuery = Employee::with(['plant', 'department'])
                ->where('status', 'active');

            if ($user->isKaryawan()) {
                $employeeQuery->where('id', $user->employee_id ?? 0);
            }

            $employees = $employeeQuery
                ->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('username', 'like', "%{$term}%")
                        ->orWhere('position', 'like', "%{$term}%");
                })
                ->limit(8)
                ->get();

            if ($canAccessActivity) {
                $activityQuery = ActivityPlan::with('employee')
                    ->whereHas('employee', fn ($e) => $e->where('status', 'active'))
                    ->latest();

                if ($user->isKaryawan()) {
                    $activityQuery->where('employee_id', $user->employee_id ?? 0);
                }

                $activities = $activityQuery
                    ->where(function ($q) use ($term) {
                        $q->where('title', 'like', "%{$term}%")
                            ->orWhere('category', 'like', "%{$term}%")
                            ->orWhere('pic', 'like', "%{$term}%");
                    })
                    ->limit(8)
                    ->get();
            }

            $workshopQuery = Workshop::with('batch')
                ->where(function ($q) use ($term) {
                    $q->where('title', 'like', "%{$term}%")
                        ->orWhereHas('batch', function ($b) use ($term) {
                            $b->where('name', 'like', "%{$term}%")
                                ->orWhere('location', 'like', "%{$term}%");
                        });
                });

            if ($user->isKaryawan()) {
                $workshopQuery->whereIn('workshops.id', WorkshopParticipant::where('employee_id', $user->employee_id ?? 0)->pluck('workshop_id'));
            }

            $workshops = $workshopQuery->limit(8)->get();
        }

        return view('search.index', compact(
            'term',
            'employees',
            'activities',
            'workshops',
            'canAccessActivity'
        ));
    }
}
