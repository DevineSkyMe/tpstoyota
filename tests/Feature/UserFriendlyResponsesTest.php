<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\UserAccount;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UserFriendlyResponsesTest extends TestCase
{
    use DatabaseTransactions;

    private function as(string $role): UserAccount
    {
        $user = UserAccount::where('role', $role)->orderBy('id')->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    public function test_password_change_errors_are_clear_indonesian(): void
    {
        $user = $this->as(UserAccount::ROLE_KARYAWAN);
        $user->forceFill(['password' => 'PassLama#2026'])->save();

        // Same as current password
        $res1 = $this->put(route('settings.password'), [
            'current_password' => 'PassLama#2026',
            'password' => 'PassLama#2026',
            'password_confirmation' => 'PassLama#2026',
        ]);
        $res1->assertSessionHasErrors('password');
        $msg1 = session('errors')->first('password');
        $this->assertStringContainsString('berbeda dari password saat ini', $msg1);
        $this->assertStringNotContainsString('The password', $msg1);

        // Common / weak password (case-insensitive)
        $res2 = $this->put(route('settings.password'), [
            'current_password' => 'PassLama#2026',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);
        $res2->assertSessionHasErrors('password');
        $msg2 = session('errors')->first('password');
        $this->assertStringContainsString('terlalu umum', $msg2);
        $this->assertStringNotContainsString('selected password is invalid', $msg2);

        // Mismatched confirmation
        $res3 = $this->put(route('settings.password'), [
            'current_password' => 'PassLama#2026',
            'password' => 'BaruKuat#2026',
            'password_confirmation' => 'BedaKonfirmasi#2026',
        ]);
        $res3->assertSessionHasErrors('password');
        $this->assertStringContainsString('Konfirmasi password baru tidak cocok', session('errors')->first('password'));
    }

    public function test_activity_and_employee_validation_messages_use_indonesian_field_labels(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        $actRes = $this->post(route('activity.store'), [
            'title' => '',
            'category' => '',
            'planned_start' => '2026-08-10',
            'planned_end' => '2026-08-01',
            'status' => 'invalid_status',
            'progress_pct' => 150,
        ]);
        $actRes->assertSessionHasErrors(['title', 'planned_end', 'status', 'progress_pct']);
        $errors = session('errors');
        $this->assertStringContainsString('Judul wajib diisi', $errors->first('title'));
        $this->assertStringContainsString('Tanggal Selesai Rencana tidak boleh lebih awal', $errors->first('planned_end'));
        $this->assertStringContainsString('Pilihan Status tidak valid', $errors->first('status'));
        $this->assertStringContainsString('Progres (%) tidak boleh lebih besar dari 100', $errors->first('progress_pct'));

        $existingEmp = Employee::orderBy('id')->firstOrFail();
        $empRes = $this->post(route('employees.store'), [
            'name' => 'Uji Duplikat',
            'username' => $existingEmp->username,
            'position' => 'SH',
            'plant_id' => 999999,
            'division_id' => 999999,
            'department_id' => 999999,
            'current_tps_level' => 'KP3',
            'status' => 'active',
        ]);
        $empRes->assertSessionHasErrors(['username', 'plant_id']);
        $this->assertStringContainsString('sudah terdaftar', session('errors')->first('username'));
        $this->assertStringContainsString('Plant yang dipilih tidak ditemukan', session('errors')->first('plant_id'));
    }

    public function test_http_403_and_404_pages_display_friendly_indonesian_guidance(): void
    {
        $this->as(UserAccount::ROLE_KARYAWAN);

        $this->get(route('employees.index'))
            ->assertForbidden()
            ->assertSee('Akses Tidak Diizinkan')
            ->assertSee('Ke Halaman Utama');

        $this->as(UserAccount::ROLE_ADMIN);
        $this->get('/halaman-tidak-pernah-ada-xyz')
            ->assertNotFound()
            ->assertSee('Halaman atau Data Tidak Ditemukan')
            ->assertSee('id="toyota-mechanic"', false)
            ->assertSee('INSPECTION • 404')
            ->assertSee('prefers-reduced-motion', false)
            ->assertDontSee('The route');

        $html500 = view('errors.500')->render();
        $this->assertStringContainsString('id="toyota-mechanic"', $html500);
        $this->assertStringContainsString('ANDON • 500', $html500);
        $this->assertStringContainsString('tps-arm-wrench', $html500);
    }

    public function test_karyawan_can_login_with_plain_nik_trimmed_nik_prefixed_username_or_email(): void
    {
        $account = UserAccount::with('employee')
            ->where('role', UserAccount::ROLE_KARYAWAN)
            ->where('username', 'like', 'tps_%')
            ->whereHas('employee', fn ($q) => $q->where('status', 'active'))
            ->orderBy('id')
            ->firstOrFail();

        $account->forceFill(['password' => 'PassUjiLogin#2026'])->save();
        $nik = (string) $account->employee->username;
        $trimmedNik = ltrim($nik, '0') ?: $nik;

        foreach (array_unique([$nik, $trimmedNik, $account->username, strtoupper((string) $account->email)]) as $identifier) {
            if ($identifier === '') {
                continue;
            }
            $this->post(route('login.store'), [
                'username' => $identifier,
                'password' => 'PassUjiLogin#2026',
            ])->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($account);
            $this->post(route('logout'));
        }
    }
}
