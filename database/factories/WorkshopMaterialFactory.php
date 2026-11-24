<?php

namespace Database\Factories;

use App\Models\Workshop;
use App\Models\WorkshopMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkshopMaterial>
 */
class WorkshopMaterialFactory extends Factory
{
    protected $model = WorkshopMaterial::class;

    public function definition(): array
    {
        return [
            'workshop_id' => Workshop::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'week_no' => fake()->numberBetween(1, 8),
            'link_url' => fake()->optional()->url(),
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }
}
