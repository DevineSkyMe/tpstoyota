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

        return [
            'name' => 'Batch '.$number,
            'year' => $year,
            'description' => fake()->optional()->sentence(),
            'status' => fake()->randomElement(['draft', 'scheduled', 'ongoing', 'completed']),
        ];
    }
}
