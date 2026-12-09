<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\Option;
use App\Models\Question;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(), // overridden in seeder
            'teacher_id' => Teacher::factory(), // overridden in seeder
            'question' => $this->faker->sentence(12),
            'type' => $this->faker->randomElement(['multiple_choice', 'essay']),
            'weight' => $this->faker->numberBetween(1, 5),
            'ref_answer' => $this->faker->boolean(70) ? $this->faker->sentence(15) : null,
            'ref_answer_embed' => null,
        ];
    }

    /**
     * A multiple-choice question with four options labelled 1 to 4.
     */
    public function multipleChoice(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => 'multiple_choice',
            'ref_answer' => '1',
        ])->afterCreating(function (Question $question): void {
            foreach (range(1, 4) as $label) {
                Option::factory()->for($question)->create(['label' => $label]);
            }
        });
    }

    /**
     * An essay question with a reference answer.
     */
    public function essay(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => 'essay',
            'ref_answer' => $this->faker->sentence(15),
        ]);
    }
}
