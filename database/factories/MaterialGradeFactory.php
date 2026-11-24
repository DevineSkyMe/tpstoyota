<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\MaterialGrade;
use App\Models\WorkshopMaterial;
use App\Models\WorkshopParticipant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialGrade>
 */
class MaterialGradeFactory extends Factory
{
    protected $model = MaterialGrade::class;

    public function definition(): array
    {
        return [
            'material_id' => WorkshopMaterial::factory(),
            'participant_id' => WorkshopParticipant::factory(),
            'employee_id' => Employee::factory(),
            'score' => fake()->randomFloat(1, 0.1, 3.0),
            'notes' => fake()->optional()->sentence(),
            'graded_by' => null,
            'graded_at' => now(),
        ];
    }
}
