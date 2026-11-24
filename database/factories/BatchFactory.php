<?php

namespace Database\Factories;

use App\Models\Batch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    protected $model = Batch::class;

    public function definition(): array
    {
        $year = fake()->numberBetween(2024, 2027);
        $number = fake()->numberBetween(1, 9);
        $startDate = fake()->dateTimeBetween('-1 month', '+2 months');
        $endDate = (clone $startDate)->modify('+5 days');

        return [
            'name' => 'Batch '.$number,
            'year' => $year,
            'location' => fake()->randomElement([
                'Toyota Learning Center (TLC) Karawang',
                'Sunter Training Center Room TPS-1',
                'TPS Dojo Karawang Plant 3',
            ]),
            'quota' => fake()->randomElement([20, 25, 30, 35]),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'description' => fake()->optional()->sentence(),
            'status' => fake()->randomElement(['draft', 'scheduled', 'ongoing', 'completed']),
        ];
    }
}
