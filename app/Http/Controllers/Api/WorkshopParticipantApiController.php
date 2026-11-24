<?php

namespace App\Http\Controllers\Api;

use App\Models\WorkshopParticipant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkshopParticipantApiController extends BaseApiController
{
    /**
     * Stage 3 (Admin): List confirmed workshop participants.
     */
    public function index(Request $request): JsonResponse
    {
        $query = WorkshopParticipant::with(['workshop', 'employee.department', 'candidate', 'confirmedBy']);

        if ($request->filled('workshop_id')) {
            $query->where('workshop_id', $request->input('workshop_id'));
        }

        if ($request->filled('status')) {
            $query->where('confirmation_status', $request->input('status'));
        }

        $participants = $query->paginate($request->integer('per_page', 20));

        return $this->sendResponse($participants, 'Workshop participants retrieved successfully');
    }
}
