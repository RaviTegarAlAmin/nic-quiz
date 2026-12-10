<?php

namespace Database\Factories;

use App\Models\Classroom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'grade' => fake()->randomElement(['7', '8', '9']),
            'name' => fn (array $attributes): string => $attributes['grade'].'.'.fake()->unique()->numberBetween(1, 99),
            'capacity' => 32,
        ];
    }
}
