<?php

namespace Tests\Feature;

use App\Models\ActivityPlan;
use App\Models\Batch;
use App\Models\Employee;
use App\Models\MaterialGrade;
use App\Models\Message;
use App\Models\UserAccount;
use App\Models\Workshop;
use App\Models\WorkshopCandidate;
use App\Models\WorkshopMaterial;
use App\Models\WorkshopParticipant;
use Tests\TestCase;

class RoleSmokeTest extends TestCase
{
    private function as(string $role): void
    {
        $user = UserAccount::where('role', $role)->orderBy('id')->firstOrFail();
        $this->actingAs($user);
    }

    private function check(string $label, string $url): void
    {
        $this->get($url)->assertOk();
    }

    private function forbidden(string $label, string $url): void
    {
        $res = $this->get($url);
        $this->assertSame(
            403,
            $res->getStatusCode(),
            "[$label] $url expected 403, got {$res->getStatusCode()}"
        );
    }

    private function common(): array
    {
        $employee = Employee::orderBy('id')->first();
        $activity = ActivityPlan::orderBy('id')->first();
        $workshop = Workshop::orderBy('id')->first();
        $batch = Batch::orderBy('id')->first();
        $candidate = WorkshopCandidate::orderBy('id')->first();
        $message = Message::orderBy('id')->first();
        $participant = WorkshopParticipant::orderBy('id')->first();
        $material = WorkshopMaterial::with('grades')->orderBy('id')->first();
        $grade = MaterialGrade::orderBy('id')->first();

        return [
            'employee' => $employee?->id,
            'activity' => $activity?->id,
            'workshop' => $workshop?->id,
            'batch' => $batch?->id,
            'candidate' => $candidate?->id,
            'message' => $message?->id,
            'participant' => $participant?->id,
            'material' => $material,
            'grade' => $grade,
        ];
    }

    public function test_karyawan_pages_render(): void
    {
        $this->as(UserAccount::ROLE_KARYAWAN);
        $c = $this->common();

        $karyawan = UserAccount::where('role', UserAccount::ROLE_KARYAWAN)->orderBy('id')->firstOrFail();
        $joined = WorkshopParticipant::where('employee_id', $karyawan->employee_id)->first();

        $this->check('karyawan', '/');
        $this->check('karyawan', '/activity');
        $this->check('karyawan', '/activity/create');
        if ($c['activity']) {
            $this->check('karyawan', "/activity/{$c['activity']}");
        }
        $this->check('karyawan', '/workshops');
        if ($joined) {
            $this->check('karyawan', "/workshops/{$joined->workshop_id}");
        }
        $this->check('karyawan', '/profile');
        $this->check('karyawan', '/messages');
        $this->check('karyawan', '/search?q=kaizen');

        // Hierarchy management and grading are reserved for Admin/OMDD.
        $this->forbidden('karyawan', '/batches');
        if ($c['material']) {
            $this->forbidden('karyawan', "/workshops/{$c['material']->workshop_id}/materials/{$c['material']->id}");
        }
    }

    public function test_admin_pages_render(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);
        $c = $this->common();

        foreach ([
            '/', '/activity', '/activity/create', '/workshops',
            '/batches', '/employees', '/employees/create',
            '/evaluations', '/reports',
            '/reports/activity', '/messages', '/tps/kp4', '/tps/kp3',
            '/tps/advance', '/analytics', '/profile',
        ] as $url) {
            $this->check('admin', $url);
        }

        if ($c['activity']) {
            $this->check('admin', "/activity/{$c['activity']}");
            $this->check('admin', "/activity/{$c['activity']}/edit");
        }
        $this->forbidden('admin', '/workshops/create');
        if ($c['workshop']) {
            $this->check('admin', "/workshops/{$c['workshop']}");
            $this->forbidden('admin', "/workshops/{$c['workshop']}/edit");
            $this->check('admin', "/reports/workshop/{$c['workshop']}");
        }
        if ($c['batch']) {
            $this->check('admin', "/batches/{$c['batch']}");
            $this->forbidden('admin', "/batches/{$c['batch']}/edit");
        }
        $this->forbidden('admin', '/batches/create');
        if ($c['employee']) {
            $this->check('admin', "/employees/{$c['employee']}");
            $this->check('admin', "/employees/{$c['employee']}/edit");
        }
        if ($c['message']) {
            $this->check('admin', "/messages/{$c['message']}");
        }
        if ($c['material']) {
            $workshopId = $c['material']->workshop_id;
            $materialId = $c['material']->id;
            $this->forbidden('admin', "/workshops/{$workshopId}/materials/create");
            $this->check('admin', "/workshops/{$workshopId}/materials/{$materialId}");
            $this->forbidden('admin', "/workshops/{$workshopId}/materials/{$materialId}/edit");
            // Nilai materi hanya ditulis OMDD; Admin dapat melihatnya saja.
            $this->forbidden('admin', "/workshops/{$workshopId}/materials/{$materialId}/grades/create");
            if ($c['grade']) {
                $this->forbidden('admin', "/workshops/{$workshopId}/materials/{$materialId}/grades/{$c['grade']->id}/edit");
            }
        }
    }

    public function test_omdd_pages_render(): void
    {
        $this->as(UserAccount::ROLE_OMDD);
        $c = $this->common();

        foreach ([
            '/', '/workshops', '/workshops/create', '/batches', '/batches/create', '/employees',
            '/evaluations', '/messages', '/tps/kp4', '/tps/kp3', '/tps/advance',
            '/analytics', '/profile',
        ] as $url) {
            $this->check('omdd', $url);
        }

        // Activity workspace is not part of the OMDD role at all.
        $this->forbidden('omdd', '/activity');
        $this->forbidden('omdd', '/activity/create');
        if ($c['activity']) {
            $this->forbidden('omdd', "/activity/{$c['activity']}");
            $this->forbidden('omdd', "/activity/{$c['activity']}/edit");
        }
        $this->forbidden('omdd', '/reports/activity');

        if ($c['participant']) {
            $this->check('omdd', "/evaluations/{$c['participant']}");
        }
        if ($c['batch']) {
            $this->check('omdd', "/batches/{$c['batch']}");
            $this->check('omdd', "/batches/{$c['batch']}/edit");
        }
        if ($c['material']) {
            $workshopId = $c['material']->workshop_id;
            $materialId = $c['material']->id;
            $this->get("/workshops/{$workshopId}/materials")->assertRedirect("/workshops/{$workshopId}");
            $this->check('omdd', "/workshops/{$workshopId}/materials/{$materialId}");
            $this->check('omdd', "/workshops/{$workshopId}/materials/{$materialId}/grades/create");
            if ($c['grade']) {
                $this->check('omdd', "/workshops/{$workshopId}/materials/{$materialId}/grades/{$c['grade']->id}/edit");
            }
        }

        // OMDD mengelola batch, kurikulum, dan nilai, tetapi bukan laporan admin.
        $this->forbidden('omdd', '/reports');
        if ($c['material']) {
            $this->check('omdd', "/workshops/{$c['material']->workshop_id}/materials/create");
        }
    }

    public function test_batch_only_form_fields_are_present(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $this->get(route('batches.create'))
            ->assertOk()
            ->assertSee('name="location"', false)
            ->assertSee('name="quota"', false)
            ->assertSee('name="start_date"', false)
            ->assertSee('name="end_date"', false)
            ->assertSee('Lokasi Training')
            ->assertSee('Kuota Peserta');

        $this->get(route('workshops.create'))
            ->assertOk()
            ->assertDontSee('name="location"', false)
            ->assertDontSee('name="quota"', false);
    }

    public function test_material_grade_form_uses_decimal_number_input(): void
    {
        $this->as(UserAccount::ROLE_OMDD);
        $material = WorkshopMaterial::orderBy('id')->firstOrFail();

        $this->get(route('material-grades.create', [$material->workshop, $material]))
            ->assertOk()
            ->assertSee('type="number"', false)
            ->assertSee('name="score"', false)
            ->assertSee('min="0.1"', false)
            ->assertSee('max="3"', false)
            ->assertSee('step="0.1"', false);
    }

    public function test_penilaian_omdd_menu_is_removed_from_navigation(): void
    {
        foreach ([UserAccount::ROLE_ADMIN, UserAccount::ROLE_OMDD] as $role) {
            $this->as($role);

            $this->get(route('dashboard'))
                ->assertOk()
                ->assertDontSee('Penilaian OMDD')
                ->assertDontSee(route('evaluations.index'), false);
        }
    }

    public function test_radar_chart_is_hidden_from_karyawan_profile(): void
    {
        $this->as(UserAccount::ROLE_KARYAWAN);

        $this->get(route('profile'))
            ->assertOk()
            ->assertDontSee('Rata-rata Nilai Workshop')
            ->assertDontSee('profileRadarChart', false);
    }

    public function test_radar_chart_is_visible_only_for_admin_and_omdd_on_profile(): void
    {
        foreach ([UserAccount::ROLE_ADMIN, UserAccount::ROLE_OMDD] as $role) {
            $this->as($role);

            $this->get(route('profile'))
                ->assertOk()
                ->assertSee('Rata-rata Nilai Workshop')
                ->assertSee('Skala 0,1–3,0');
        }
    }

    public function test_workshop_spider_chart_replaces_sidebar_cards_for_admin_and_omdd(): void
    {
        $workshop = Workshop::orderBy('id')->firstOrFail();

        foreach ([UserAccount::ROLE_ADMIN, UserAccount::ROLE_OMDD] as $role) {
            $this->as($role);

            $this->get(route('workshops.show', $workshop))
                ->assertOk()
                ->assertSee('Grafik Rata-rata Tangen (Gabungan Workshop)')
                ->assertSee('batchRadar_', false)
                ->assertDontSee('Kelola Peserta')
                ->assertDontSee('Ringkasan');
        }

        $karyawan = UserAccount::where('role', UserAccount::ROLE_KARYAWAN)->orderBy('id')->firstOrFail();
        $joined = WorkshopParticipant::where('employee_id', $karyawan->employee_id)->first();

        if ($joined) {
            $this->as(UserAccount::ROLE_KARYAWAN);

            $this->get(route('workshops.show', $joined->workshop_id))
                ->assertOk()
                ->assertDontSee('Grafik Rata-rata Tangen (Gabungan Workshop)')
                ->assertDontSee('batchRadar_', false);
        }
    }

    public function test_employee_radar_chart_uses_average_material_scores(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);
        $employee = Employee::findOrFail(1);

        $this->get(route('employees.show', $employee))
            ->assertOk()
            // One line chart per batch (section header).
            ->assertSee('Grafik Perkembangan Nilai per Batch')
            // Chart.js canvas IDs are prefixed with batchRadar_.
            ->assertSee('batchRadar_', false)
            ->assertSee("type: 'line'", false)
            // Score data is still present in each chart's inline script.
            ->assertSee('"data":', false);
    }

    public function test_sidebar_layout_is_consistent_on_main_and_manajemen_tps_pages(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        foreach ([
            route('dashboard'),
            route('employees.index'),
            route('tps.kp4'),
            route('tps.kp3'),
            route('tps.advance'),
            route('analytics'),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('id="portal-sidebar"', false)
                ->assertSee('<div class="flex h-screen overflow-hidden">', false)
                ->assertSee('class="flex-1 flex flex-col min-w-0 overflow-hidden"', false);
        }
    }

    public function test_workshop_menu_is_hidden_from_sidebar(): void
    {
        foreach ([
            UserAccount::ROLE_ADMIN,
            UserAccount::ROLE_OMDD,
            UserAccount::ROLE_KARYAWAN,
        ] as $role) {
            $this->as($role);

            // Sidebar tidak lagi menampilkan menu Workshop untuk role apa pun.
            $this->get(route('dashboard'))
                ->assertStatus(200)
                ->assertDontSee('<span>Workshop</span>', false);
        }

        // Admin/OMDD masuk ke workshop lewat Batch, bukan kartu dashboard workshop.
        foreach ([UserAccount::ROLE_ADMIN, UserAccount::ROLE_OMDD] as $role) {
            $this->as($role);

            $this->get(route('dashboard'))
                ->assertStatus(200)
                ->assertDontSee('href="'.route('workshops.index').'"', false)
                ->assertSee('href="'.route('batches.index').'"', false);
        }
    }
}
