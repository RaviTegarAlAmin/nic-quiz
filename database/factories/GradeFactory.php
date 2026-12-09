<?php

namespace Database\Factories;

use App\Models\Grade;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Grade>
 */
class GradeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_taker_id' => ExamTakerFactory::new()->finished(),
            'exam_score' => fake()->numberBetween(40, 100),
            'feedback' => null,
        ];
    }
}
