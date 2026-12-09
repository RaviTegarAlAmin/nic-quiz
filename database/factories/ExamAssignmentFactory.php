<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\Teaching;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamAssignment>
 */
class ExamAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startAt = $this->faker->dateTimeBetween('+1 days', '+7 days');
        $endAt = (clone $startAt)->modify('+2 hours');

        return [
            'exam_id' => Exam::inRandomOrder()->first()->id ?? Exam::factory(),
            'teaching_id' => Teaching::inRandomOrder()->first()->id ?? Teaching::factory(),
            'start_at' => $startAt,
            'end_at' => $endAt,
            'duration' => 120,
            'status' => $this->faker->randomElement(['on_hold', 'ongoing', 'finished', 'not_started']),
        ];

    }

    /**
     * Students can see the assignment.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes): array => ['published' => true]);
    }

    /**
     * The exam window opens later.
     */
    public function notStarted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'not_started',
            'start_at' => now()->addDays(2)->setTime(8, 0),
            'end_at' => now()->addDays(2)->setTime(10, 0),
        ]);
    }

    /**
     * The exam window is open now.
     */
    public function ongoing(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'ongoing',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(2),
        ]);
    }

    /**
     * The teacher paused the exam.
     */
    public function onHold(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'on_hold',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(2),
        ]);
    }

    /**
     * The exam window has closed.
     */
    public function finished(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'finished',
            'start_at' => now()->subDays(3)->subHours(2),
            'end_at' => now()->subDays(3),
        ]);
    }
}
