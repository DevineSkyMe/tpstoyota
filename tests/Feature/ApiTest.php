<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\UserAccount;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use DatabaseTransactions;

    private function asAdmin(): void
    {
        $this->actingAs(UserAccount::where('role', UserAccount::ROLE_ADMIN)->orderBy('id')->firstOrFail());
    }

    public function test_api_rejects_unauthenticated_requests(): void
    {
        $this->getJson('/api/dashboard/stats')->assertUnauthorized();
        $this->getJson('/api/employees')->assertUnauthorized();
    }

    public function test_api_rejects_activity_access_for_omdd(): void
    {
        $this->actingAs(UserAccount::where('role', UserAccount::ROLE_OMDD)->orderBy('id')->firstOrFail());

        $this->getJson('/api/activities')->assertForbidden();
    }

    /**
     * Test Dashboard Stats API.
     */
    public function test_dashboard_stats_api_returns_success(): void
    {
        $this->asAdmin();

        $response = $this->getJson('/api/dashboard/stats');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Dashboard statistics retrieved successfully',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'metrics',
                    'system_status',
                    'tps_distribution',
                ],
            ]);
    }

    /**
     * Test Master Data API.
     */
    public function test_master_data_all_api_returns_success(): void
    {
        $this->asAdmin();

        $response = $this->getJson('/api/master/all');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    'plants',
                    'divisions',
                    'departments',
                    'tps_levels',
                ],
            ]);
    }

    /**
     * Test Employees List API.
     */
    public function test_employees_list_api_returns_success(): void
    {
        $this->asAdmin();

        $response = $this->getJson('/api/employees');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    /**
     * Test Activities List API.
     */
    public function test_activities_list_api_returns_success(): void
    {
        $this->asAdmin();

        $response = $this->getJson('/api/activities');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    /**
     * Test Workshops List API.
     */
    public function test_workshops_list_api_returns_success(): void
    {
        $this->asAdmin();

        $response = $this->getJson('/api/workshops');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    /**
     * Test Workshop Stage 1 (TLC Candidates) API.
     */
    public function test_workshop_candidates_api(): void
    {
        $this->asAdmin();

        $response = $this->getJson('/api/workshop-candidates');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_api_evaluation_uses_web_scoring_scale(): void
    {
        $this->asAdmin();
        $employee = Employee::orderBy('id')->firstOrFail();

        $this->postJson('/api/workshop-evaluations', [
            'employee_id' => $employee->id,
            'ws_1' => 5,
            'ws_2' => 5,
            'ws_3' => 5,
            'ws_4' => 5,
            'ws_5' => 5,
            'ws_6' => 5,
            'ws_7' => 5,
        ])->assertCreated()->assertJsonPath('data.final_decision', 'pass');
    }

    /**
     * Test Workshop Stage 4 (OMDD Evaluations) API.
     */
    public function test_workshop_evaluations_api(): void
    {
        $this->asAdmin();

        $response = $this->getJson('/api/workshop-evaluations');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    /**
     * Test Messages API.
     */
    public function test_messages_api(): void
    {
        $this->asAdmin();

        $response = $this->getJson('/api/messages');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }
}
