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
        $res = $this->get($url);
        $this->assertTrue(
            $res->getStatusCode() < 500,
            "[$label] $url returned {$res->getStatusCode()}"
        );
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
            '/', '/activity', '/activity/create', '/workshops', '/workshops/create',
            '/batches', '/batches/create', '/employees', '/employees/create',
            '/candidates', '/candidates/create', '/evaluations', '/reports',
            '/reports/activity', '/messages', '/tps/kp4', '/tps/kp3',
            '/tps/advance', '/analytics', '/profile',
        ] as $url) {
            $this->check('admin', $url);
        }

        if ($c['activity']) {
            $this->check('admin', "/activity/{$c['activity']}");
            $this->check('admin', "/activity/{$c['activity']}/edit");
        }
        if ($c['workshop']) {
            $this->check('admin', "/workshops/{$c['workshop']}");
            $this->check('admin', "/workshops/{$c['workshop']}/edit");
            $this->check('admin', "/reports/workshop/{$c['workshop']}");
        }
        if ($c['batch']) {
            $this->check('admin', "/batches/{$c['batch']}");
            $this->check('admin', "/batches/{$c['batch']}/edit");
        }
        if ($c['employee']) {
            $this->check('admin', "/employees/{$c['employee']}");
            $this->check('admin', "/employees/{$c['employee']}/edit");
        }
        if ($c['candidate']) {
            $this->check('admin', "/candidates/{$c['candidate']}");
        }
        if ($c['message']) {
            $this->check('admin', "/messages/{$c['message']}");
        }
        if ($c['material']) {
            $workshopId = $c['material']->workshop_id;
            $materialId = $c['material']->id;
            $this->check('admin', "/workshops/{$workshopId}/materials/create");
            $this->check('admin', "/workshops/{$workshopId}/materials/{$materialId}");
            $this->check('admin', "/workshops/{$workshopId}/materials/{$materialId}/edit");
            $this->check('admin', "/workshops/{$workshopId}/materials/{$materialId}/grades/create");
            if ($c['grade']) {
                $this->check('admin', "/workshops/{$workshopId}/materials/{$materialId}/grades/{$c['grade']->id}/edit");
            }
            // Kurikulum workshop kini dikelola OMDD.
            $this->forbidden('admin', "/workshops/{$workshopId}/materials/create");
        }
    }

    public function test_omdd_pages_render(): void
    {
        $this->as(UserAccount::ROLE_OMDD);
        $c = $this->common();

        foreach ([
            '/', '/activity', '/workshops', '/workshops/create', '/batches', '/employees', '/candidates',
            '/evaluations', '/messages', '/tps/kp4', '/tps/kp3', '/tps/advance',
            '/analytics', '/profile',
        ] as $url) {
            $this->check('omdd', $url);
        }

        if ($c['candidate']) {
            $this->check('omdd', "/candidates/{$c['candidate']}");
        }
        if ($c['participant']) {
            $this->check('omdd', "/evaluations/{$c['participant']}");
        }
        if ($c['batch']) {
            $this->check('omdd', "/batches/{$c['batch']}");
        }
        if ($c['material']) {
            $workshopId = $c['material']->workshop_id;
            $materialId = $c['material']->id;
            $this->check('omdd', "/workshops/{$workshopId}/materials");
            $this->check('omdd', "/workshops/{$workshopId}/materials/{$materialId}");
            $this->check('omdd', "/workshops/{$workshopId}/materials/{$materialId}/grades/create");
            if ($c['grade']) {
                $this->check('omdd', "/workshops/{$workshopId}/materials/{$materialId}/grades/{$c['grade']->id}/edit");
            }
        }

        // OMDD mengelola kurikulum dan menilai, tetapi bukan laporan admin.
        $this->forbidden('omdd', '/batches/create');
        $this->forbidden('omdd', '/reports');
        if ($c['material']) {
            $this->check('omdd', "/workshops/{$c['material']->workshop_id}/materials/create");
        }
    }
}
