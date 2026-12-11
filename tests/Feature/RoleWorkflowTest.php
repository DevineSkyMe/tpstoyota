<?php

namespace Tests\Feature;

use App\Models\ActivityPlan;
use App\Models\ActivityProgress;
use App\Models\Batch;
use App\Models\BatchParticipant;
use App\Models\Department;
use App\Models\Division;
use App\Models\Employee;
use App\Models\MaterialGrade;
use App\Models\Message;
use App\Models\Plant;
use App\Models\UserAccount;
use App\Models\Workshop;
use App\Models\WorkshopEvidence;
use App\Models\WorkshopMaterial;
use App\Models\WorkshopParticipant;
use App\Models\WorkshopScoreReport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * End-to-end write flows for each role. Wrapped in a transaction so the
 * shared development database is left untouched.
 */
class RoleWorkflowTest extends TestCase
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

    public function test_omdd_can_create_batch_with_location_quota_and_period(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $this->post(route('batches.store'), [
            'name' => 'Batch Uji Lokasi',
            'year' => 2099,
            'location' => 'TPS Dojo Karawang Plant 3',
            'quota' => 40,
            'start_date' => '2099-01-10',
            'end_date' => '2099-01-20',
            'description' => 'Batch untuk menguji lokasi, kuota, dan periode.',
            'status' => 'draft',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('batches', [
            'name' => 'Batch Uji Lokasi',
            'year' => 2099,
            'location' => 'TPS Dojo Karawang Plant 3',
            'quota' => 40,
            'start_date' => '2099-01-10',
            'end_date' => '2099-01-20',
        ]);
    }

    public function test_batch_end_date_must_not_be_before_start_date(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $this->post(route('batches.store'), [
            'name' => 'Batch Tanggal Terbalik',
            'year' => 2099,
            'start_date' => '2099-03-20',
            'end_date' => '2099-03-10',
            'status' => 'draft',
        ])->assertSessionHasErrors('end_date');

        $this->assertDatabaseMissing('batches', ['name' => 'Batch Tanggal Terbalik']);
    }

    public function test_omdd_can_create_batch_with_tps_progression_and_control_participant_levels(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        // Invalid reversed progression (KP3 -> Advance) must be rejected.
        $this->post(route('batches.store'), [
            'name' => 'Batch Jalur Terbalik',
            'year' => 2099,
            'from_tps_level' => 'KP3',
            'target_tps_level' => 'Advance',
            'start_date' => '2099-02-01',
            'end_date' => '2099-02-10',
            'status' => 'draft',
        ])->assertSessionHasErrors('target_tps_level');

        // Valid progression: KP1 -> Advance.
        $this->post(route('batches.store'), [
            'name' => 'Batch KP1 Menuju Advance',
            'year' => 2099,
            'from_tps_level' => 'KP1',
            'target_tps_level' => 'Advance',
            'start_date' => '2099-02-01',
            'end_date' => '2099-02-10',
            'status' => 'scheduled',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $batch = Batch::where('name', 'Batch KP1 Menuju Advance')->firstOrFail();

        $orgIds = [
            'plant_id' => Plant::orderBy('id')->value('id'),
            'division_id' => Division::orderBy('id')->value('id'),
            'department_id' => Department::orderBy('id')->value('id'),
        ];

        $kp1Employee = Employee::factory()->create($orgIds + [
            'name' => 'Kandidat KP1 Valid',
            'current_tps_level' => 'KP1',
            'status' => 'active',
        ]);
        $kp3Employee = Employee::factory()->create($orgIds + [
            'name' => 'Kandidat KP3 Salah Jalur',
            'current_tps_level' => 'KP3',
            'status' => 'active',
        ]);

        // Show page filters eligible options to KP1 only and orders batches by KP1 -> Advance -> KP3 -> KP4.
        $this->get(route('batches.show', $batch))
            ->assertOk()
            ->assertSee('KP1 → Advance')
            ->assertSee('Kandidat KP1 Valid')
            ->assertDontSee('Kandidat KP3 Salah Jalur');

        // Adding a KP3 employee into a KP1 -> Advance batch is blocked.
        $this->post(route('batches.participants.store', $batch), [
            'employee_id' => $kp3Employee->id,
        ])->assertSessionHasErrors('employee_id');

        $this->assertDatabaseMissing('batch_participants', [
            'batch_id' => $batch->id,
            'employee_id' => $kp3Employee->id,
        ]);

        // Adding a matching KP1 employee succeeds.
        $this->post(route('batches.participants.store', $batch), [
            'employee_id' => $kp1Employee->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('batch_participants', [
            'batch_id' => $batch->id,
            'employee_id' => $kp1Employee->id,
        ]);

        // Batch index supports level_flow filtering and KP1 -> Advance -> KP3 -> KP4 sorting.
        Batch::factory()->create([
            'name' => 'Batch KP3 Menuju KP4',
            'year' => 2099,
            'from_tps_level' => 'KP3',
            'target_tps_level' => 'KP4',
        ]);

        $this->get(route('batches.index', ['level_flow' => 'KP1->Advance']))
            ->assertOk()
            ->assertSee('Batch KP1 Menuju Advance')
            ->assertDontSee('Batch KP3 Menuju KP4');

        $this->get(route('batches.index', ['sort' => 'level']))
            ->assertOk()
            ->assertSeeInOrder(['Batch KP1 Menuju Advance', 'Batch KP3 Menuju KP4']);
    }

    public function test_admin_cannot_manage_batches(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);
        $batch = Batch::orderBy('id')->firstOrFail();

        $this->get(route('batches.create'))->assertStatus(403);
        $this->post(route('batches.store'), [])->assertStatus(403);
        $this->get(route('batches.edit', $batch))->assertStatus(403);
        $this->put(route('batches.update', $batch), [])->assertStatus(403);
        $this->delete(route('batches.destroy', $batch))->assertStatus(403);

        $pivotId = DB::table('batch_participants')
            ->where('batch_id', $batch->id)
            ->value('id');
        $this->assertNotNull($pivotId, 'Batch demo harus memiliki peserta.');

        $this->post(route('batches.participants.store', $batch), ['employee_id' => 1])
            ->assertStatus(403);
        $this->delete(route('batches.participants.destroy', [$batch, $pivotId]))
            ->assertStatus(403);

        $this->get(route('batches.show', $batch))
            ->assertStatus(200)
            ->assertDontSee(route('batches.participants.store', $batch), false)
            ->assertDontSee(route('batches.participants.destroy', [$batch, $pivotId]), false)
            ->assertDontSee('Tambah ke Batch')
            ->assertDontSee('Keluarkan peserta ini dari batch');
    }

    public function test_omdd_cannot_remove_participant_who_has_grades(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $grade = MaterialGrade::orderBy('id')->firstOrFail();
        $participant = $grade->participant;
        $batch = $participant->workshop->batch;
        $pivotId = DB::table('batch_participants')
            ->where('batch_id', $batch->id)
            ->where('employee_id', $participant->employee_id)
            ->value('id');
        $this->assertNotNull($pivotId, 'Peserta bernilai harus masih ada di roster batch.');

        $this->delete(route('batches.participants.destroy', [$batch, $pivotId]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('batch_participants', ['id' => $pivotId]);
        $this->assertDatabaseHas('workshop_participants', ['id' => $participant->id]);
        $this->assertDatabaseHas('material_grades', ['id' => $grade->id]);
    }

    public function test_batch_year_propagates_and_workshop_batch_stays_fixed(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $workshop = Workshop::with('batch')->orderBy('id')->firstOrFail();
        $batch = $workshop->batch;
        $otherBatch = Batch::where('id', '!=', $batch->id)->orderBy('id')->firstOrFail();

        $this->put(route('workshops.update', $workshop), [
            'batch_id' => $otherBatch->id,
            'title' => $workshop->title,
            'status' => $workshop->status,
            'start_date' => $workshop->start_date->toDateString(),
            'end_date' => $workshop->end_date->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame($batch->id, (int) $workshop->refresh()->batch_id);

        $this->put(route('batches.update', $batch), [
            'name' => $batch->name,
            'year' => 2098,
            'start_date' => $batch->start_date->toDateString(),
            'end_date' => $batch->end_date->toDateString(),
            'status' => $batch->status,
        ])->assertSessionHasNoErrors();

        $this->assertSame(2098, (int) $workshop->refresh()->year);
    }

    public function test_batch_participant_is_enrolled_in_every_workshop(): void
    {
        $omdd = $this->as(UserAccount::ROLE_OMDD);

        $batch = Batch::with('workshops')->orderBy('id')->firstOrFail();
        $workshopIds = $batch->workshops->pluck('id');
        $rosterIds = $batch->participants()->pluck('employees.id');
        $employee = Employee::whereNotIn('id', $rosterIds)->orderBy('id')->firstOrFail();

        $response = $this->post(route('batches.participants.store', $batch), [
            'employee_id' => $employee->id,
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('batch_participants', [
            'batch_id' => $batch->id,
            'employee_id' => $employee->id,
            'added_by' => $omdd->id,
        ]);

        foreach ($workshopIds as $workshopId) {
            $this->assertDatabaseHas('workshop_participants', [
                'workshop_id' => $workshopId,
                'employee_id' => $employee->id,
                'confirmation_status' => 'confirmed',
            ]);
        }

        $pivotId = DB::table('batch_participants')
            ->where('batch_id', $batch->id)
            ->where('employee_id', $employee->id)
            ->value('id');

        $this->get(route('batches.show', $batch))
            ->assertStatus(200)
            ->assertSee(route('batches.participants.destroy', [$batch, $pivotId]), false);
    }

    public function test_omdd_can_create_workshop_that_inherits_batch_roster(): void
    {
        $omdd = $this->as(UserAccount::ROLE_OMDD);

        $batch = Batch::orderBy('id')->firstOrFail();
        $rosterIds = $batch->participants()->pluck('employees.id');
        $this->assertNotEmpty($rosterIds, 'Batch demo harus memiliki peserta.');

        $this->get(route('workshops.create', ['batch_id' => $batch->id]))
            ->assertStatus(200)
            ->assertSee($batch->label);

        $response = $this->post(route('workshops.store'), [
            'batch_id' => $batch->id,
            'title' => 'Workshop Otomatis OMDD',
            'status' => 'scheduled',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(8)->toDateString(),
        ]);

        $response->assertSessionHasNoErrors();

        $workshop = Workshop::where('title', 'Workshop Otomatis OMDD')->firstOrFail();
        $this->assertSame($batch->year, $workshop->year);
        $this->assertSame($omdd->id, $workshop->created_by);

        foreach ($rosterIds as $employeeId) {
            $this->assertDatabaseHas('workshop_participants', [
                'workshop_id' => $workshop->id,
                'employee_id' => $employeeId,
                'confirmation_status' => 'confirmed',
            ]);
        }
    }

    public function test_omdd_manages_materials(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $workshop = Workshop::orderBy('id')->firstOrFail();
        $this->get(route('workshop-materials.create', $workshop))->assertStatus(200);

        $response = $this->post(route('workshop-materials.store', $workshop), [
            'title' => 'Materi Uji OMDD',
            'description' => 'Materi yang dibuat oleh OMDD.',
            'week_no' => 3,
        ]);

        $response->assertSessionHasNoErrors();

        $material = WorkshopMaterial::where('title', 'Materi Uji OMDD')->firstOrFail();
        $this->assertSame($workshop->id, $material->workshop_id);

        $this->as(UserAccount::ROLE_ADMIN);
        $this->get(route('workshop-materials.create', $workshop))->assertStatus(403);
        $this->post(route('workshop-materials.store', $workshop), [
            'title' => 'Materi Uji Admin',
        ])->assertStatus(403);
    }

    public function test_workshop_recap_shows_all_materials_for_selected_participant(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $workshop = Workshop::with('materials')->orderBy('id')->firstOrFail();
        $materialIds = $workshop->materials->pluck('id');
        $grade = MaterialGrade::whereIn('material_id', $materialIds)->orderBy('id')->firstOrFail();
        $participant = $grade->participant;

        $response = $this->get(route('workshops.show', $workshop).'?participant_id='.$participant->id);

        $response->assertStatus(200)
            ->assertSee('Materi &amp; Form Penilaian Peserta', false)
            ->assertSee($participant->employee->name)
            ->assertSee($grade->material->title)
            ->assertSee('data-searchable-select', false);
    }

    public function test_material_page_has_searchable_participant_dropdown(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $material = WorkshopMaterial::orderBy('id')->firstOrFail();
        $workshop = $material->workshop;

        // Pastikan masih ada peserta yang belum dinilai agar form tampil.
        MaterialGrade::where('material_id', $material->id)->orderBy('id')->first()?->delete();

        $response = $this->get(route('workshop-materials.show', [$workshop, $material]));

        $response->assertStatus(200)
            ->assertSee('Form Nilai Peserta')
            ->assertSee('data-search-input', false)
            ->assertSee('Cari nama atau NIK peserta...', false)
            ->assertSee('name="participant_id"', false);
    }

    public function test_karyawan_can_create_an_activity(): void
    {
        $user = $this->as(UserAccount::ROLE_KARYAWAN);

        $response = $this->post(route('activity.store'), [
            'title' => 'Kaizen Uji Otomatis',
            'description' => 'Pengujian alur pembuatan activity oleh karyawan.',
            'category' => 'Quality',
            'planned_start' => now()->toDateString(),
            'planned_end' => now()->addDays(7)->toDateString(),
            'status' => 'in_progress',
            'progress_pct' => 10,
            'notes' => 'Dibuat oleh test.',
        ]);

        $response->assertSessionHasNoErrors();
        $activity = ActivityPlan::where('title', 'Kaizen Uji Otomatis')->first();
        $this->assertNotNull($activity);
        $this->assertEquals($user->employee_id, $activity->employee_id);
        $response->assertRedirect(route('activity.show', $activity->id));
    }

    public function test_karyawan_only_sees_joined_workshops(): void
    {
        $user = $this->as(UserAccount::ROLE_KARYAWAN);

        $joined = WorkshopParticipant::where('employee_id', $user->employee_id)
            ->where('confirmation_status', 'confirmed')
            ->first();
        $this->assertNotNull($joined, 'Akun karyawan demo harus menjadi peserta minimal satu workshop.');

        // A workshop this employee has NOT joined.
        $admin = UserAccount::where('role', UserAccount::ROLE_ADMIN)->orderBy('id')->firstOrFail();
        $batch = Batch::orderBy('id')->firstOrFail();
        $other = Workshop::create([
            'batch_id' => $batch->id,
            'year' => $batch->year,
            'title' => 'Workshop Rahasia Batch Lain',
            'status' => 'scheduled',
            'start_date' => now()->addMonth()->toDateString(),
            'end_date' => now()->addMonth()->addDays(5)->toDateString(),
            'created_by' => $admin->id,
        ]);

        // Can open a workshop they joined.
        $this->get(route('workshops.show', $joined->workshop_id))->assertStatus(200);

        // Cannot open a workshop they did not join.
        $this->get(route('workshops.show', $other->id))->assertStatus(403);

        // The catalogue lists only joined workshops.
        $response = $this->get(route('workshops.index'));
        $response->assertStatus(200);
        $response->assertSee($joined->workshop->title);
        $response->assertDontSee($other->title);
    }

    public function test_karyawan_can_submit_weekly_evidence(): void
    {
        $user = $this->as(UserAccount::ROLE_KARYAWAN);

        $participant = WorkshopParticipant::where('employee_id', $user->employee_id)
            ->where('confirmation_status', 'confirmed')
            ->first();
        $this->assertNotNull($participant);

        WorkshopEvidence::where('participant_id', $participant->id)->where('week_no', 1)->delete();

        $response = $this->post(route('workshops.evidence.store', $participant->workshop_id), [
            'week_no' => 1,
            'title' => 'Bukti Minggu 1',
            'note' => 'Mengikuti sesi pembukaan workshop.',
            'link_url' => 'https://example.com/bukti-minggu-1',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('workshop_evidences', [
            'participant_id' => $participant->id,
            'week_no' => 1,
            'status' => WorkshopEvidence::STATUS_SUBMITTED,
        ]);
    }

    public function test_karyawan_can_upload_an_evidence_file(): void
    {
        $user = $this->as(UserAccount::ROLE_KARYAWAN);

        $participant = WorkshopParticipant::where('employee_id', $user->employee_id)
            ->where('confirmation_status', 'confirmed')
            ->first();
        $this->assertNotNull($participant);

        WorkshopEvidence::where('participant_id', $participant->id)->where('week_no', 2)->delete();

        $response = $this->post(route('workshops.evidence.store', $participant->workshop_id), [
            'week_no' => 2,
            'title' => 'Bukti File Minggu 2',
            'evidence' => UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"),
        ]);

        $response->assertSessionHasNoErrors();

        $evidence = WorkshopEvidence::where('participant_id', $participant->id)->where('week_no', 2)->first();
        $this->assertNotNull($evidence);
        $this->assertNotNull($evidence->file_path);
        $this->assertFileExists(public_path($evidence->file_path));

        // The DB row rolls back with the transaction; remove the physical file.
        @unlink(public_path($evidence->file_path));
    }

    public function test_omdd_can_review_weekly_evidence(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $participant = WorkshopParticipant::where('confirmation_status', 'confirmed')->orderBy('id')->first();
        $this->assertNotNull($participant);

        $evidence = WorkshopEvidence::updateOrCreate(
            ['participant_id' => $participant->id, 'week_no' => 1],
            [
                'status' => WorkshopEvidence::STATUS_SUBMITTED,
                'note' => 'Bukti untuk pengujian review.',
                'submitted_at' => now(),
            ]
        );

        $response = $this->patch(route('workshops.evidence.review', [$participant->workshop_id, $evidence->id]), [
            'status' => 'approved',
            'review_note' => 'Bukti valid.',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('workshop_evidences', [
            'id' => $evidence->id,
            'status' => WorkshopEvidence::STATUS_APPROVED,
        ]);
    }

    public function test_participants_can_only_be_managed_from_batch(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        $workshop = Workshop::with('batch')->orderBy('id')->firstOrFail();
        $participant = $workshop->participants()->orderBy('id')->firstOrFail();
        $before = $workshop->participants()->count();

        // Write endpoints di level workshop sudah dihapus.
        $this->post("/workshops/{$workshop->id}/participants", ['employee_id' => $participant->employee_id])
            ->assertNotFound();
        $this->patch("/workshops/{$workshop->id}/participants/{$participant->id}/confirm")
            ->assertNotFound();
        $this->delete("/workshops/{$workshop->id}/participants/{$participant->id}")
            ->assertNotFound();

        $this->assertSame($before, $workshop->participants()->count());

        $this->get(route('workshops.show', $workshop))
            ->assertStatus(200)
            ->assertDontSee('Tambah Peserta')
            ->assertSee('Grafik Rata-rata Tangen (Gabungan Workshop)');
    }

    public function test_admin_can_generate_and_send_a_workshop_report(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        $workshop = Workshop::orderBy('id')->first();
        $this->assertNotNull($workshop);

        $this->post(route('reports.workshop.generate', $workshop->id))->assertRedirect();

        // Pastikan pengiriman kali ini benar-benar membuat pesan baru.
        $generated = WorkshopScoreReport::where('workshop_id', $workshop->id)->first();
        if ($generated) {
            Message::where('related_type', 'workshop_score_report')
                ->where('related_id', $generated->id)
                ->delete();
        }

        $this->post(route('reports.workshop.send', $workshop->id), ['target' => 'admin'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $report = WorkshopScoreReport::where('workshop_id', $workshop->id)->firstOrFail();
        $this->assertNotNull($report->sent_to_admin_at, 'Laporan harus ditandai terkirim ke Admin.');
        $this->assertDatabaseHas('messages', [
            'related_type' => 'workshop_score_report',
            'related_id' => $report->id,
            'receiver_id' => UserAccount::where('role', UserAccount::ROLE_ADMIN)->orderBy('id')->value('id'),
        ]);
    }

    public function test_omdd_cannot_open_admin_reports(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $this->get(route('reports.index'))->assertStatus(403);
        $this->get(route('reports.activity'))->assertStatus(403);
        $this->get(route('employees.create'))->assertStatus(403);
    }

    public function test_omdd_can_work_on_batches_and_evaluations(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $this->get(route('batches.index'))->assertStatus(200);
        $this->get(route('workshops.index'))->assertStatus(200);
        $this->get(route('evaluations.index'))->assertStatus(200);
        $this->get(route('reports.index'))->assertStatus(403);
    }

    public function test_omdd_can_grade_a_participant_on_a_material(): void
    {
        $omdd = $this->as(UserAccount::ROLE_OMDD);

        $material = WorkshopMaterial::with('workshop')->orderBy('id')->firstOrFail();
        $workshop = $material->workshop;
        $participant = $workshop->participants()->orderBy('id')->firstOrFail();

        MaterialGrade::where('material_id', $material->id)
            ->where('participant_id', $participant->id)
            ->delete();

        $response = $this->post(route('material-grades.store', [$workshop, $material]), [
            'participant_id' => $participant->id,
            'score' => 3.0,
            'notes' => 'Nilai uji alur OMDD.',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('workshop-materials.show', [$workshop, $material]));

        $this->assertDatabaseHas('material_grades', [
            'material_id' => $material->id,
            'participant_id' => $participant->id,
            'score' => 3.0,
            'graded_by' => $omdd->id,
        ]);
    }

    public function test_material_grade_score_must_be_within_the_new_range(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $material = WorkshopMaterial::with('workshop')->orderBy('id')->firstOrFail();
        $workshop = $material->workshop;
        $participant = $workshop->participants()->orderBy('id')->firstOrFail();

        MaterialGrade::where('material_id', $material->id)
            ->where('participant_id', $participant->id)
            ->delete();

        $this->post(route('material-grades.store', [$workshop, $material]), [
            'participant_id' => $participant->id,
            'score' => 3.1,
        ])->assertSessionHasErrors('score');

        $this->assertDatabaseMissing('material_grades', [
            'material_id' => $material->id,
            'participant_id' => $participant->id,
        ]);
    }

    public function test_material_grade_score_must_follow_one_decimal_steps(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $material = WorkshopMaterial::with('workshop')->orderBy('id')->firstOrFail();
        $workshop = $material->workshop;
        $participant = $workshop->participants()->orderBy('id')->firstOrFail();

        MaterialGrade::where('material_id', $material->id)
            ->where('participant_id', $participant->id)
            ->delete();

        $this->post(route('material-grades.store', [$workshop, $material]), [
            'participant_id' => $participant->id,
            'score' => 2.55,
        ])->assertSessionHasErrors('score');

        $this->assertDatabaseMissing('material_grades', [
            'material_id' => $material->id,
            'participant_id' => $participant->id,
        ]);
    }

    public function test_a_participant_cannot_be_graded_twice_on_the_same_material(): void
    {
        $this->as(UserAccount::ROLE_OMDD);

        $grade = MaterialGrade::orderBy('id')->firstOrFail();
        $material = $grade->material()->firstOrFail();
        $workshop = $material->workshop()->firstOrFail();

        $this->post(route('material-grades.store', [$workshop, $material]), [
            'participant_id' => $grade->participant_id,
            'score' => 2.4,
        ])->assertSessionHasErrors('participant_id');
    }

    public function test_omdd_can_update_and_delete_a_material_grade(): void
    {
        $omdd = $this->as(UserAccount::ROLE_OMDD);

        $grade = MaterialGrade::orderBy('id')->firstOrFail();
        $material = $grade->material()->firstOrFail();
        $workshop = $material->workshop()->firstOrFail();

        $this->put(route('material-grades.update', [$workshop, $material, $grade]), [
            'score' => 1.2,
            'notes' => 'Penyesuaian OMDD.',
        ])->assertSessionHasNoErrors()->assertRedirect(route('workshop-materials.show', [$workshop, $material]));

        $this->assertDatabaseHas('material_grades', [
            'id' => $grade->id,
            'score' => 1.2,
            'graded_by' => $omdd->id,
        ]);

        $this->delete(route('material-grades.destroy', [$workshop, $material, $grade]))
            ->assertRedirect(route('workshop-materials.show', [$workshop, $material]));

        $this->assertDatabaseMissing('material_grades', ['id' => $grade->id]);
    }

    public function test_admin_is_read_only_on_material_grades(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        $grade = MaterialGrade::orderBy('id')->firstOrFail();
        $material = $grade->material()->firstOrFail();
        $workshop = $material->workshop()->firstOrFail();

        $this->get(route('workshop-materials.show', [$workshop, $material]))->assertStatus(200);
        $this->get(route('material-grades.create', [$workshop, $material]))->assertStatus(403);
        $this->get(route('material-grades.edit', [$workshop, $material, $grade]))->assertStatus(403);
        $this->post(route('material-grades.store', [$workshop, $material]), [])->assertStatus(403);
        $this->put(route('material-grades.update', [$workshop, $material, $grade]), [])->assertStatus(403);
        $this->delete(route('material-grades.destroy', [$workshop, $material, $grade]))->assertStatus(403);
    }

    public function test_karyawan_cannot_grade_materials(): void
    {
        $this->as(UserAccount::ROLE_KARYAWAN);

        $grade = MaterialGrade::orderBy('id')->firstOrFail();
        $material = $grade->material()->firstOrFail();
        $workshop = $material->workshop()->firstOrFail();

        $this->get(route('material-grades.create', [$workshop, $material]))->assertStatus(403);
        $this->post(route('material-grades.store', [$workshop, $material]), [
            'participant_id' => $grade->participant_id,
            'score' => 3.0,
        ])->assertStatus(403);
    }

    public function test_karyawan_can_submit_progress_on_own_activity(): void
    {
        $user = $this->as(UserAccount::ROLE_KARYAWAN);

        $activity = ActivityPlan::create([
            'title' => 'Kaizen Progress Otomatis',
            'category' => 'Quality',
            'planned_start' => now()->toDateString(),
            'planned_end' => now()->addDays(7)->toDateString(),
            'status' => 'in_progress',
            'progress_pct' => 20,
            'employee_id' => $user->employee_id,
        ]);

        $response = $this->post(route('activity.progress.store', $activity->id), [
            'status_update' => 'Observasi genba & identifikasi waste',
            'description' => 'Menemukan waste motion pada jalur feeding.',
            'progress_pct' => 40,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('activity_progress', [
            'activity_plan_id' => $activity->id,
            'submitted_by' => $user->id,
            'approval_status' => ActivityProgress::STATUS_PENDING,
            'progress_pct' => 40,
        ]);

        // Unapproved progress must not change the official activity figure.
        $this->assertEquals(20, $activity->fresh()->progress_pct);
    }

    public function test_karyawan_cannot_submit_progress_on_another_activity(): void
    {
        $user = $this->as(UserAccount::ROLE_KARYAWAN);

        $other = Employee::where('id', '!=', $user->employee_id)->orderBy('id')->firstOrFail();

        $activity = ActivityPlan::create([
            'title' => 'Kaizen Milik Orang Lain',
            'category' => 'Quality',
            'planned_start' => now()->toDateString(),
            'planned_end' => now()->addDays(7)->toDateString(),
            'status' => 'in_progress',
            'progress_pct' => 0,
            'employee_id' => $other->id,
        ]);

        $this->post(route('activity.progress.store', $activity->id), [
            'status_update' => 'Percobaan akses tidak sah',
        ])->assertStatus(403);
    }

    public function test_admin_can_acc_progress_with_feedback(): void
    {
        $admin = $this->as(UserAccount::ROLE_ADMIN);

        $owner = UserAccount::where('role', UserAccount::ROLE_KARYAWAN)->orderBy('id')->firstOrFail();

        $activity = ActivityPlan::create([
            'title' => 'Kaizen Untuk ACC',
            'category' => 'Quality',
            'planned_start' => now()->toDateString(),
            'planned_end' => now()->addDays(7)->toDateString(),
            'status' => 'in_progress',
            'progress_pct' => 10,
            'employee_id' => $owner->employee_id,
        ]);

        $progress = ActivityProgress::create([
            'activity_plan_id' => $activity->id,
            'submitted_by' => $owner->id,
            'status_update' => 'Trial layout baru',
            'progress_pct' => 65,
            'approval_status' => ActivityProgress::STATUS_PENDING,
        ]);

        $response = $this->patch(route('activity.progress.review', [$activity->id, $progress->id]), [
            'approval_status' => 'approved',
            'admin_note' => 'Bagus, lanjutkan ke fase evaluasi.',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('activity_progress', [
            'id' => $progress->id,
            'approval_status' => ActivityProgress::STATUS_APPROVED,
            'admin_note' => 'Bagus, lanjutkan ke fase evaluasi.',
            'reviewed_by' => $admin->id,
        ]);

        // Approved progress becomes the activity's official figure.
        $this->assertEquals(65, $activity->fresh()->progress_pct);
    }

    public function test_admin_can_add_a_monitoring_followup(): void
    {
        $admin = $this->as(UserAccount::ROLE_ADMIN);

        $activity = ActivityPlan::orderBy('id')->firstOrFail();

        $response = $this->post(route('activity.followup.store', $activity->id), [
            'followup_note' => 'Pantau keselamatan sebelum implementasi tooling.',
            'status' => 'in_review',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('activity_followups', [
            'activity_plan_id' => $activity->id,
            'admin_id' => $admin->id,
            'followup_note' => 'Pantau keselamatan sebelum implementasi tooling.',
            'status' => 'in_review',
        ]);
    }

    public function test_omdd_can_decide_pass_or_fail_for_batch_participants_and_promote_on_pass(): void
    {
        $omdd = $this->as(UserAccount::ROLE_OMDD);

        $plantId = Plant::orderBy('id')->value('id');
        $divisionId = Division::orderBy('id')->value('id');
        $departmentId = Department::orderBy('id')->value('id');

        $batch = Batch::create([
            'name' => 'Batch Kelulusan Test',
            'year' => 2026,
            'from_tps_level' => 'KP1',
            'target_tps_level' => 'Advance',
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-10',
            'status' => 'ongoing',
        ]);

        $passEmp = Employee::factory()->create([
            'current_tps_level' => 'KP1',
            'status' => 'active',
            'plant_id' => $plantId,
            'division_id' => $divisionId,
            'department_id' => $departmentId,
        ]);

        $failEmp = Employee::factory()->create([
            'current_tps_level' => 'KP1',
            'status' => 'active',
            'plant_id' => $plantId,
            'division_id' => $divisionId,
            'department_id' => $departmentId,
        ]);

        $passPivot = BatchParticipant::create([
            'batch_id' => $batch->id,
            'employee_id' => $passEmp->id,
            'added_by' => $omdd->id,
        ]);

        $failPivot = BatchParticipant::create([
            'batch_id' => $batch->id,
            'employee_id' => $failEmp->id,
            'added_by' => $omdd->id,
        ]);

        // 1. OMDD marks pass -> saves decision and promotes employee to target_tps_level (Advance).
        $this->patch(route('batches.participants.decide', [$batch, $passPivot]), [
            'decision' => 'pass',
        ])->assertRedirect();

        $this->assertDatabaseHas('batch_participants', [
            'id' => $passPivot->id,
            'decision' => 'pass',
            'decided_by' => $omdd->id,
        ]);
        $this->assertSame('Advance', $passEmp->fresh()->current_tps_level);

        // 2. OMDD marks fail -> saves decision without promoting employee.
        $this->patch(route('batches.participants.decide', [$batch, $failPivot]), [
            'decision' => 'fail',
        ])->assertRedirect();

        $this->assertDatabaseHas('batch_participants', [
            'id' => $failPivot->id,
            'decision' => 'fail',
            'decided_by' => $omdd->id,
        ]);
        $this->assertSame('KP1', $failEmp->fresh()->current_tps_level);

        // 3. Batch detail page renders decision badges and counts.
        $this->get(route('batches.show', $batch))
            ->assertOk()
            ->assertSee('LULUS')
            ->assertSee('TIDAK LULUS');

        // 4. OMDD can reset decision to pending.
        $this->patch(route('batches.participants.decide', [$batch, $failPivot]), [
            'decision' => 'pending',
        ])->assertRedirect();

        $this->assertDatabaseHas('batch_participants', [
            'id' => $failPivot->id,
            'decision' => null,
            'decided_by' => null,
        ]);

        // 5. Admin cannot change batch graduation decision.
        $this->as(UserAccount::ROLE_ADMIN);
        $this->patch(route('batches.participants.decide', [$batch, $failPivot]), [
            'decision' => 'pass',
        ])->assertStatus(403);
    }
}
