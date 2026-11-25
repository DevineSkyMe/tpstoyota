<?php

namespace App\Http\Controllers\Api;

use App\Models\ActivityPlan;
use App\Models\BatchStat;
use App\Models\Employee;
use App\Models\Workshop;
use App\Models\WorkshopEvaluation;
use Illuminate\Http\JsonResponse;

class DashboardApiController extends BaseApiController
{
    /**
     * Get dashboard summary metrics & KPI statistics.
     */
    public function stats(): JsonResponse
    {
        $empKpi = Employee::selectRaw(
            "SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
             SUM(CASE WHEN current_tps_level = 'KP4' THEN 1 ELSE 0 END) as kp4,
             SUM(CASE WHEN current_tps_level = 'KP3' THEN 1 ELSE 0 END) as kp3,
             SUM(CASE WHEN current_tps_level = 'Advance' THEN 1 ELSE 0 END) as advance,
             SUM(CASE WHEN current_tps_level = 'KP1' THEN 1 ELSE 0 END) as kp1"
        )->first();

        $actKpi = ActivityPlan::selectRaw(
            "COUNT(*) as total, SUM(CASE WHEN status IN ('in_progress', 'delay') THEN 1 ELSE 0 END) as under_review"
        )->first();

        $evalKpi = WorkshopEvaluation::selectRaw(
            "COUNT(*) as total, SUM(CASE WHEN LOWER(final_decision) = 'pass' THEN 1 ELSE 0 END) as passed"
        )->first();

        $totalAgents = (int) ($empKpi?->active_count ?? 0);
        $kaizenProjects = (int) ($actKpi?->total ?? 0);
        $underReview = (int) ($actKpi?->under_review ?? 0);

        $totalEvaluated = (int) ($evalKpi?->total ?? 0);
        $passedCount = (int) ($evalKpi?->passed ?? 0);
        $successRate = $totalEvaluated > 0 ? round(($passedCount / $totalEvaluated) * 100, 1) : 0;

        $tpsDistribution = [
            'kp4' => (int) ($empKpi?->kp4 ?? 0),
            'kp3' => (int) ($empKpi?->kp3 ?? 0),
            'advance' => (int) ($empKpi?->advance ?? 0),
            'kp1' => (int) ($empKpi?->kp1 ?? 0),
        ];

        $latestWorkshop = Workshop::latest('start_date')->first();
        $batchStats = BatchStat::latest()->take(5)->get();

        $data = [
            'metrics' => [
                'total_agents' => $totalAgents,
                'kaizen_projects' => $kaizenProjects,
                'under_review' => $underReview,
                'success_rate' => $successRate.'%',
                'pass_count' => $passedCount,
                'total_evaluated' => $totalEvaluated,
            ],
            'system_status' => [
                'engine' => 'OMDD Engine Synced',
                'cadence_period' => 'FY2025 Q1 Jishuken',
                'evaluation_window' => [
                    'start' => '2025-10-24',
                    'end' => '2025-11-12',
                    'formatted' => 'Oct 24 – Nov 12, 2025',
                ],
            ],
            'tps_distribution' => $tpsDistribution,
            'active_workshop' => $latestWorkshop,
            'batch_stats' => $batchStats,
        ];

        return $this->sendResponse($data, 'Dashboard statistics retrieved successfully');
    }
}
