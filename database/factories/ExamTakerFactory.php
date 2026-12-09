<?php

namespace Database\Factories;

use App\Models\ExamAssignment;
use App\Models\ExamTaker;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * ExamTaker has no HasFactory trait: use `ExamTakerFactory::new()`.
 *
 * @extends Factory<ExamTaker>
 */
class ExamTakerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_assignment_id' => ExamAssignment::factory(),
            'student_id' => Student::factory(),
            'last_active_at' => now(),
            'start_at' => now(),
            'finished_at' => null,
            'status' => 'ongoing',
            'duration_used' => 0,
        ];
    }

    /**
     * The attempt was submitted.
     */
    public function finished(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'finished',
            'start_at' => now()->subDays(3)->subHour(),
            'finished_at' => now()->subDays(3),
            'last_active_at' => now()->subDays(3),
            'duration_used' => 60,
        ]);
    }
}
