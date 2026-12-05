<?php

namespace Tests\Feature;

use App\Mail\ActivityReportMail;
use App\Mail\WorkshopReportMail;
use App\Models\ActivityPlan;
use App\Models\Employee;
use App\Models\MaterialGrade;
use App\Models\UserAccount;
use App\Models\Workshop;
use App\Models\WorkshopMaterial;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ActivityReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function as(string $role): UserAccount
    {
        $user = UserAccount::where('role', $role)->orderBy('id')->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    private function employeeId(): int
    {
        return Employee::query()->orderBy('id')->firstOrFail()->id;
    }

    public function test_admin_activity_dashboard_renders_actual_summary_and_table(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        ActivityPlan::factory()->count(16)->create([
            'employee_id' => $this->employeeId(),
            'planned_start' => now()->startOfYear()->addDay()->toDateString(),
            'planned_end' => now()->startOfYear()->addDays(10)->toDateString(),
            'status' => 'in_progress',
            'progress_pct' => 55,
        ]);

        $expectedTotal = ActivityPlan::query()
            ->whereDate('planned_start', '>=', now()->startOfYear())
            ->whereDate('planned_start', '<=', now()->endOfYear())
            ->count();

        $this->get(route('reports.activity'))
            ->assertOk()
            ->assertSee('Laporan Activity Otomatis')
            ->assertSee('Kaizen TPS-G')
            ->assertSee('Total Activity')
            ->assertSee('Average Progress')
            ->assertSee('Cari Activity')
            ->assertSee('Daftar Activity Kaizen')
            ->assertSee('Export Excel')
            ->assertSee('Export PDF')
            ->assertSee($expectedTotal.' data');
    }

    public function test_admin_activity_dashboard_searches_by_title_and_id_and_sorts_results(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        $date = [
            'planned_start' => now()->startOfYear()->addDay()->toDateString(),
            'planned_end' => now()->startOfYear()->addDays(10)->toDateString(),
        ];

        ActivityPlan::factory()->create($date + [
            'employee_id' => $this->employeeId(),
            'title' => 'Alpha Audit Kaizen',
            'status' => 'completed',
            'progress_pct' => 100,
        ]);

        $beta = ActivityPlan::factory()->create($date + [
            'employee_id' => $this->employeeId(),
            'title' => 'Beta Audit Kaizen',
            'status' => 'not_started',
            'progress_pct' => 0,
        ]);

        $this->get(route('reports.activity', ['search' => 'Alpha Audit']))
            ->assertOk()
            ->assertSee('Alpha Audit Kaizen')
            ->assertDontSee('Beta Audit Kaizen');

        $this->get(route('reports.activity', ['search' => 'KZ-'.sprintf('%03d', $beta->id)]))
            ->assertOk()
            ->assertSee('Beta Audit Kaizen')
            ->assertDontSee('Alpha Audit Kaizen');

        $this->get(route('reports.activity', [
            'search' => 'Audit Kaizen',
            'sort' => 'title',
            'direction' => 'asc',
        ]))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Audit Kaizen', 'Beta Audit Kaizen']);
    }

    public function test_admin_can_export_filtered_activity_report_to_excel_and_pdf(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        $activity = ActivityPlan::factory()->create([
            'employee_id' => $this->employeeId(),
            'title' => 'Export Check Kaizen',
            'planned_start' => now()->startOfYear()->addDay()->toDateString(),
            'planned_end' => now()->startOfYear()->addDays(10)->toDateString(),
            'status' => 'completed',
            'progress_pct' => 100,
        ]);

        $excel = $this->get(route('reports.activity.excel', ['search' => 'Export Check']));
        $excel->assertOk();

        $this->assertStringContainsString('Export Check Kaizen', $excel->streamedContent());

        $pdf = $this->get(route('reports.activity.pdf', ['search' => 'Export Check']));
        $pdf->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));
        $this->assertNotEmpty($activity->fresh());
    }

    public function test_omdd_has_no_activity_menu_or_links(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('activity'), false)
            ->assertDontSee(route('activity.create'), false)
            ->assertDontSee(route('reports.activity'), false)
            ->assertDontSee('Jishuken Logs')
            ->assertDontSee('Submit Activity')
            ->assertDontSee('Kaizen Projects')
            ->assertDontSee('Under Review');

        $this->get(route('search', ['q' => 'kaizen']))
            ->assertOk()
            ->assertDontSee(route('activity'), false)
            ->assertDontSee('Activity (', false);

        $employee = Employee::orderBy('id')->firstOrFail();

        $this->get(route('employees.show', $employee))
            ->assertOk()
            ->assertDontSee(route('activity.create'), false)
            ->assertDontSee('Riwayat Kaizen & Proyek TPS');

        $this->get(route('profile'))
            ->assertOk()
            ->assertDontSee(route('activity.show', 1), false)
            ->assertDontSee('Riwayat Activity');
    }

    public function test_omdd_cannot_open_activity_report_exports(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $this->get(route('reports.activity.excel'))->assertForbidden();
        $this->get(route('reports.activity.pdf'))->assertForbidden();
    }

    public function test_report_print_and_email_views_render_tmmin_letterhead(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        $expectedTexts = [
            'TOYOTA',
            'TMMIN',
            'PT. TOYOTA MOTOR MANUFACTURING INDONESIA',
            'Head Office, Jl. Laks. Yos Sudarso, Sunter II',
            'Jakarta 14330 - Indonesia',
            '62-021-651.5551 (Hunting)',
            '62-021-651.5327',
        ];

        $activityResponse = $this->get(route('reports.activity'))->assertOk();
        foreach ($expectedTexts as $text) {
            $activityResponse->assertSee($text);
        }

        $workshop = Workshop::with(['batch', 'participants.employee.department', 'participants.evaluation'])
            ->orderBy('id')
            ->firstOrFail();

        $workshopResponse = $this->get(route('reports.workshop', $workshop))->assertOk();
        foreach ($expectedTexts as $text) {
            $workshopResponse->assertSee($text);
        }

        Mail::fake();

        $this->post(route('reports.activity.send'), [
            'target' => 'custom',
            'custom_email' => 'report-test@example.com',
        ])->assertRedirect();

        Mail::assertSent(ActivityReportMail::class, function (ActivityReportMail $mail) use ($expectedTexts) {
            $html = $mail->render();
            foreach ($expectedTexts as $text) {
                if (! str_contains($html, $text)) {
                    return false;
                }
            }

            return count($mail->attachments()) === 1;
        });

        $this->post(route('reports.workshop.send', $workshop), [
            'target' => 'custom',
            'custom_email' => 'report-test@example.com',
        ])->assertRedirect();

        Mail::assertSent(WorkshopReportMail::class, function (WorkshopReportMail $mail) use ($expectedTexts) {
            $html = $mail->render();
            foreach ($expectedTexts as $text) {
                if (! str_contains($html, $text)) {
                    return false;
                }
            }

            return count($mail->attachments()) === 1;
        });
    }

    public function test_workshop_report_includes_each_material_score(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        $workshop = Workshop::orderBy('id')->firstOrFail();
        $participant = $workshop->participants()->orderBy('id')->firstOrFail();

        $materials = WorkshopMaterial::factory()
            ->count(2)
            ->for($workshop)
            ->sequence(
                ['title' => 'Materi Uji Alpha', 'sort_order' => 1],
                ['title' => 'Materi Uji Beta', 'sort_order' => 2],
            )
            ->create();

        foreach ($materials as $index => $material) {
            MaterialGrade::factory()->create([
                'material_id' => $material->id,
                'participant_id' => $participant->id,
                'employee_id' => $participant->employee_id,
                'score' => $index === 0 ? '2.4' : '1.2',
            ]);
        }

        $workshop->load('materials.grades');

        $this->get(route('reports.workshop', $workshop))
            ->assertOk()
            ->assertSee('Materi Uji Alpha')
            ->assertSee('Materi Uji Beta')
            ->assertSee('2,4')
            ->assertSee('1,2');

        $pdfHtml = view('reports.workshop_pdf', [
            'workshop' => $workshop,
            'summary' => [
                'participants' => $workshop->participants()->count(),
                'evaluated' => 0,
                'passed' => 0,
                'failed' => 0,
                'average' => 0,
            ],
        ])->render();

        $this->assertStringContainsString('Materi Uji Alpha', $pdfHtml);
        $this->assertStringContainsString('Materi Uji Beta', $pdfHtml);
        $this->assertStringContainsString('2,4', $pdfHtml);
        $this->assertStringContainsString('1,2', $pdfHtml);
    }
}
