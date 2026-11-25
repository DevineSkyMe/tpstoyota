<?php

namespace App\Http\Controllers;

use App\Mail\ActivityReportMail;
use App\Mail\WorkshopReportMail;
use App\Models\ActivityPlan;
use App\Models\Department;
use App\Models\Message;
use App\Models\UserAccount;
use App\Models\Workshop;
use App\Models\WorkshopScoreReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Report hub for Admin.
     */
    public function index(): View
    {
        $workshops = Workshop::withCount(['participants', 'evaluations'])
            ->with('batch', 'scoreReports')
            ->orderByDesc('id')
            ->get();

        $actStats = ActivityPlan::selectRaw(
            "COUNT(*) as total,
             SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
             SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
             SUM(CASE WHEN status = 'delay' THEN 1 ELSE 0 END) as delayed_count"
        )->first();

        $activityStats = [
            'total' => (int) ($actStats?->total ?? 0),
            'in_progress' => (int) ($actStats?->in_progress ?? 0),
            'completed' => (int) ($actStats?->completed ?? 0),
            'delayed' => (int) ($actStats?->delayed_count ?? 0),
        ];

        $reportsSent = Message::where('related_type', 'workshop_score_report')->count();

        return view('reports.index', compact('workshops', 'activityStats', 'reportsSent'));
    }

    /**
     * Automatically generated activity report.
     */
    public function activity(Request $request): View
    {
        [$query, $filters] = $this->activityQuery($request);

        $activities = $query->paginate(15)->withQueryString();
        $printActivities = (clone $query)->get();
        $summary = $this->activitySummary($query);
        $departments = Department::orderBy('name')->get();

        return view('reports.activity', compact('activities', 'printActivities', 'summary', 'filters', 'departments'));
    }

    /**
     * Download the activity report as CSV.
     */
    public function exportActivity(Request $request): StreamedResponse
    {
        [$query] = $this->activityQuery($request);
        $activities = $query->get();

        $filename = 'activity-report-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($activities) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Judul', 'Kategori', 'Karyawan', 'NIK', 'Plant', 'Departemen', 'Mulai', 'Selesai', 'Status', 'Progress (%)']);

            foreach ($activities as $activity) {
                fputcsv($out, [
                    $activity->id,
                    $activity->title,
                    $activity->category,
                    $activity->employee?->name,
                    $activity->employee?->username,
                    $activity->employee?->plant?->name,
                    $activity->employee?->department?->name,
                    optional($activity->planned_start)->format('Y-m-d'),
                    optional($activity->planned_end)->format('Y-m-d'),
                    $activity->status,
                    $activity->progress_pct,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Download the activity report as an Excel-compatible workbook.
     */
    public function exportActivityExcel(Request $request): StreamedResponse
    {
        [$query, $filters] = $this->activityQuery($request);
        $activities = $query->get();

        $filename = 'laporan-activity-'.now()->format('Ymd-His').'.xls';

        return response()->streamDownload(function () use ($activities, $filters) {
            $rows = [
                ['Laporan Activity Kaizen TPS-G'],
                ['Periode', $filters['start_date'].' s/d '.$filters['end_date']],
                [],
                ['ID', 'Judul', 'Kategori', 'Karyawan', 'NIK', 'Plant', 'Departemen', 'Mulai', 'Selesai', 'Status', 'Progress (%)'],
            ];

            foreach ($activities as $activity) {
                $rows[] = [
                    'KZ-'.sprintf('%03d', $activity->id),
                    $activity->title,
                    $activity->category,
                    $activity->employee?->name ?? '-',
                    $activity->employee?->username ?? '-',
                    $activity->employee?->plant?->name ?? '-',
                    $activity->employee?->department?->name ?? '-',
                    optional($activity->planned_start)->format('Y-m-d') ?? '-',
                    optional($activity->planned_end)->format('Y-m-d') ?? '-',
                    str_replace('_', ' ', $activity->status),
                    $activity->progress_pct,
                ];
            }

            echo "\xEF\xBB\xBF";
            echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
            echo '<head><meta charset="UTF-8"><style>td{mso-number-format:"\@";} th{background:#0f172a;color:#fff;font-weight:bold;}</style></head><body><table border="1">';

            foreach ($rows as $row) {
                echo '<tr>';

                foreach ($row as $cell) {
                    $tag = count($rows) > 3 && $row === $rows[3] ? 'th' : 'td';
                    echo '<'.$tag.'>'.e((string) $cell).'</'.$tag.'>';
                }

                echo '</tr>';
            }

            echo '</table></body></html>';
        }, $filename, ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    }

    /**
     * Download the activity report as PDF using the same filtered data.
     */
    public function exportActivityPdf(Request $request): Response
    {
        [$query, $filters] = $this->activityQuery($request);

        $activities = $query->get();
        $summary = $this->activitySummary($query);

        $pdf = Pdf::loadView('reports.activity_pdf', compact('activities', 'summary', 'filters'));
        $pdf->setPaper('A4', 'landscape');

        return $pdf->download('laporan-activity-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * Workshop result report (score recap + pass/fail).
     */
    public function workshop(Workshop $workshop): View
    {
        $workshop->load([
            'batch',
            'participants.employee.plant',
            'participants.employee.department',
            'participants.evaluation',
            'scoreReports.generator',
        ]);

        $evaluations = $workshop->participants
            ->map(fn ($participant) => $participant->evaluation)
            ->filter();

        $summary = [
            'participants' => $workshop->participants->count(),
            'evaluated' => $evaluations->count(),
            'passed' => $evaluations->filter(fn ($evaluation) => $evaluation->isPassed())->count(),
            'failed' => $evaluations->filter(fn ($evaluation) => ! $evaluation->isPassed())->count(),
            'average' => $evaluations->count() ? round($evaluations->avg('composite_score'), 1) : 0,
        ];

        $report = $workshop->scoreReports->sortByDesc('id')->first();
        $canSend = request()->user()->isAdmin();

        return view('reports.workshop', compact('workshop', 'summary', 'report', 'canSend'));
    }

    /**
     * Generate (or refresh) the workshop score report record.
     */
    public function generate(Request $request, Workshop $workshop): RedirectResponse
    {
        $report = WorkshopScoreReport::updateOrCreate(
            ['workshop_id' => $workshop->id],
            [
                'generated_by' => $request->user()->id,
                'pdf_path' => route('reports.workshop', $workshop),
                'generated_at' => now(),
                'status' => 'generated',
            ]
        );

        return redirect()->route('reports.workshop', $workshop)
            ->with('success', "Laporan hasil {$workshop->title} berhasil digenerate (#{$report->id}).");
    }

    /**
     * Send the workshop report to Admin and/or a custom email.
     */
    public function send(Request $request, Workshop $workshop): RedirectResponse
    {
        $validated = $request->validate([
            'target' => ['required', 'in:admin,custom'],
            'custom_email' => ['nullable', 'email'],
        ]);

        if ($validated['target'] === 'custom' && empty($validated['custom_email'])) {
            return back()->with('error', 'Masukkan alamat email tujuan pengiriman laporan.');
        }

        $workshop->load([
            'batch',
            'participants.employee.plant',
            'participants.employee.department',
            'participants.evaluation',
        ]);

        $evaluations = $workshop->participants
            ->map(fn ($participant) => $participant->evaluation)
            ->filter();

        $summary = [
            'participants' => $workshop->participants->count(),
            'evaluated' => $evaluations->count(),
            'passed' => $evaluations->filter(fn ($evaluation) => $evaluation->isPassed())->count(),
            'failed' => $evaluations->filter(fn ($evaluation) => ! $evaluation->isPassed())->count(),
            'average' => $evaluations->count() ? round($evaluations->avg('composite_score'), 1) : 0,
        ];

        $report = WorkshopScoreReport::firstOrCreate(
            ['workshop_id' => $workshop->id],
            [
                'generated_by' => $request->user()->id,
                'pdf_path' => route('reports.workshop', $workshop),
                'generated_at' => now(),
                'status' => 'generated',
            ]
        );

        $sentRecipients = [];
        $failedRecipients = [];

        // 1. Send to the Admin inbox if requested.
        if ($validated['target'] !== 'custom') {
            $recipients = UserAccount::where('role', UserAccount::ROLE_ADMIN)->get();
            // Preload already-notified recipients in 1 query -> O(1) lookup per recipient.
            $alreadySentIds = Message::where('sender_id', $request->user()->id)
                ->where('related_type', 'workshop_score_report')
                ->where('related_id', $report->id)
                ->whereIn('receiver_id', $recipients->pluck('id'))
                ->pluck('receiver_id')
                ->flip();

            foreach ($recipients as $recipient) {
                if (! isset($alreadySentIds[$recipient->id])) {
                    Message::create([
                        'sender_id' => $request->user()->id,
                        'receiver_id' => $recipient->id,
                        'related_type' => 'workshop_score_report',
                        'related_id' => $report->id,
                        'message' => "Laporan hasil {$workshop->title} telah diterbitkan. Silakan buka detail laporan untuk melihat nilai dan keputusan kelulusan peserta.",
                        'attachment_path' => $report->pdf_path,
                        'is_read' => false,
                    ]);
                }

                if ($recipient->email) {
                    // Jika menggunakan domain lokal dummy (.local), lewati SMTP agar Gmail tidak mereject domain yang tidak ada
                    if (str_ends_with(strtolower($recipient->email), '.local')) {
                        $sentRecipients[] = "{$recipient->role_label} (Inbox Portal)";
                    } else {
                        try {
                            Mail::to($recipient->email)->send(new WorkshopReportMail($workshop, $summary, $recipient, $report->pdf_path));
                            $sentRecipients[] = "{$recipient->role_label} ({$recipient->email})";
                        } catch (\Throwable $exception) {
                            report($exception);
                            $failedRecipients[] = "{$recipient->role_label} ({$recipient->email}): ".$exception->getMessage();
                        }
                    }
                }

                if ($recipient->isAdmin()) {
                    $report->sent_to_admin_at = now();
                }
            }
        }

        // 2. Send to custom email if provided
        if (! empty($validated['custom_email'])) {
            try {
                Mail::to($validated['custom_email'])->send(new WorkshopReportMail($workshop, $summary, null, $report->pdf_path));
                $sentRecipients[] = $validated['custom_email'];
            } catch (\Throwable $exception) {
                report($exception);
                $failedRecipients[] = "{$validated['custom_email']}: ".$exception->getMessage();
            }
        }

        $report->status = 'completed';
        $report->save();

        if (empty($sentRecipients) && ! empty($failedRecipients)) {
            return back()->with('error', 'Gagal mengirim email: '.implode(' | ', $failedRecipients));
        }

        $msg = 'Laporan hasil '.$workshop->title.' berhasil dikirim ke '.implode(', ', $sentRecipients).'.';
        if (! empty($failedRecipients)) {
            $msg .= ' (Sebagian gagal: '.implode(' | ', $failedRecipients).')';
        }

        return back()->with('success', $msg);
    }

    /**
     * Send the activity report as PDF to Admin or a custom email.
     */
    public function sendActivity(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target' => ['required', 'in:admin,custom'],
            'custom_email' => ['nullable', 'email'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'department_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
        ]);

        if ($validated['target'] === 'custom' && empty($validated['custom_email'])) {
            return back()->with('error', 'Masukkan alamat email tujuan pengiriman laporan.');
        }

        // Re-build the same query used by the activity() method
        [$query, $filters] = $this->activityQuery($request);

        $activities = $query->get();
        $summary = $this->activitySummary($query);

        $portalUrl = route('reports.activity');
        $sentRecipients = [];
        $failedRecipients = [];

        $sendTo = function (string $email, string $label) use ($activities, $summary, $filters, $portalUrl, &$sentRecipients, &$failedRecipients) {
            if (str_ends_with(strtolower($email), '.local')) {
                $sentRecipients[] = "{$label} (Inbox Portal saja)";

                return;
            }
            try {
                Mail::to($email)->send(new ActivityReportMail($activities, $summary, $filters, $portalUrl));
                $sentRecipients[] = "{$label} ({$email})";
            } catch (\Throwable $e) {
                report($e);
                $failedRecipients[] = "{$label} ({$email}): ".$e->getMessage();
            }
        };

        if ($validated['target'] !== 'custom') {
            foreach (UserAccount::where('role', UserAccount::ROLE_ADMIN)->get() as $recipient) {
                if ($recipient->email) {
                    $sendTo($recipient->email, $recipient->role_label);
                }
            }
        }

        if (! empty($validated['custom_email'])) {
            $sendTo($validated['custom_email'], 'Custom');
        }

        if (empty($sentRecipients) && ! empty($failedRecipients)) {
            return back()->with('error', 'Gagal mengirim email: '.implode(' | ', $failedRecipients));
        }

        $msg = 'Laporan Activity berhasil dikirim ke '.implode(', ', $sentRecipients).'.';
        if (! empty($failedRecipients)) {
            $msg .= ' (Sebagian gagal: '.implode(' | ', $failedRecipients).')';
        }

        return back()->with('success', $msg);
    }

    /**
     * Shared activity report query + filter state.
     */
    private function activityQuery(Request $request): array
    {
        $sortColumns = [
            'id' => 'activity_plans.id',
            'title' => 'activity_plans.title',
            'employee' => 'employees.name',
            'department' => 'departments.name',
            'period' => 'activity_plans.planned_start',
            'status' => 'activity_plans.status',
            'progress' => 'activity_plans.progress_pct',
        ];

        $sort = $request->input('sort', 'id');
        $sort = array_key_exists($sort, $sortColumns) ? $sort : 'id';
        $direction = $request->input('direction', 'desc') === 'asc' ? 'asc' : 'desc';
        $search = trim((string) $request->input('search', ''));
        $searchId = ltrim(preg_replace('/^KZ-?/i', '', $search) ?? '', '0');

        $filters = [
            'start_date' => $request->input('start_date', now()->startOfYear()->toDateString()),
            'end_date' => $request->input('end_date', now()->endOfYear()->toDateString()),
            'department_id' => $request->input('department_id'),
            'status' => $request->input('status'),
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
        ];

        $query = ActivityPlan::query()
            ->select('activity_plans.*')
            ->when(
                in_array($sort, ['employee', 'department'], true),
                fn ($q) => $q->leftJoin('employees', 'activity_plans.employee_id', '=', 'employees.id')
                    ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            )
            ->when($filters['start_date'], fn ($q, $date) => $q->whereDate('activity_plans.planned_start', '>=', $date))
            ->when($filters['end_date'], fn ($q, $date) => $q->whereDate('activity_plans.planned_start', '<=', $date))
            ->when($filters['department_id'], fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))
            ->when($filters['status'], fn ($q, $status) => $q->where('activity_plans.status', $status))
            ->when($search !== '', function ($q) use ($search, $searchId) {
                $q->where(function ($q) use ($search, $searchId) {
                    $q->where('activity_plans.title', 'like', "%{$search}%")
                        ->orWhere('activity_plans.category', 'like', "%{$search}%");

                    if ($searchId !== '' && ctype_digit($searchId)) {
                        $q->orWhere('activity_plans.id', (int) $searchId);
                    }
                });
            })
            ->with(['employee.plant', 'employee.department'])
            ->orderBy($sortColumns[$sort], $direction)
            ->orderBy('activity_plans.id', 'desc');

        return [$query, $filters];
    }

    /**
     * Aggregate report statistics from the full filtered set in a single query.
     */
    private function activitySummary(Builder $query): array
    {
        $base = (clone $query)->reorder()->toBase();
        // Clear `activity_plans.*` selected by activityQuery() so ONLY_FULL_GROUP_BY is satisfied.
        $base->columns = [];

        $row = $base->selectRaw(
            "COUNT(*) as total,
             SUM(CASE WHEN activity_plans.status = 'completed' THEN 1 ELSE 0 END) as completed,
             SUM(CASE WHEN activity_plans.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
             SUM(CASE WHEN activity_plans.status = 'delay' THEN 1 ELSE 0 END) as delayed_count,
             SUM(CASE WHEN activity_plans.status = 'not_started' THEN 1 ELSE 0 END) as not_started,
             COALESCE(AVG(activity_plans.progress_pct), 0) as avg_progress"
        )->first();

        return [
            'total' => (int) ($row?->total ?? 0),
            'completed' => (int) ($row?->completed ?? 0),
            'in_progress' => (int) ($row?->in_progress ?? 0),
            'delayed' => (int) ($row?->delayed_count ?? 0),
            'not_started' => (int) ($row?->not_started ?? 0),
            'avg_progress' => round((float) ($row?->avg_progress ?? 0), 1),
        ];
    }
}
