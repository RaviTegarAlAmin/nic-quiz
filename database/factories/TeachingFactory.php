<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Teacher;
use App\Models\Teaching;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Teaching>
 */
class TeachingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'teacher_id' => Teacher::factory(),
            'classroom_id' => Classroom::factory(),
        ];
    }
}
