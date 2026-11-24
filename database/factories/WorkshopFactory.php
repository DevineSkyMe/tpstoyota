<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\UserAccount;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workshop>
 */
class WorkshopFactory extends Factory
{
    protected $model = Workshop::class;

    public function definition(): array
    {
        $year = (int) date('Y');

        $startDate = fake()->dateTimeBetween('-1 month', '+3 months');
        $endDate = (clone $startDate)->modify('+5 days');

        return [
            'batch_id' => Batch::factory()->state(['year' => $year]),
            'year' => $year,
            'title' => "Workshop TPS-G {$year} — ".fake()->unique()->word(),
            'status' => fake()->randomElement(['draft', 'scheduled', 'ongoing', 'completed']),
            'created_by' => UserAccount::factory()->admin(),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
        ];
    }
}
