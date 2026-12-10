<?php

namespace Database\Factories;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Teacher>
 */
class TeacherFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->name(),
            'nip' => fake()->randomNumber('9', true),
            'gender' => fake()->randomElement(['Laki-Laki', 'Perempuan']),
            'born_date' => fake()->dateTimeBetween('-65 years', '-22 years'),
            'address' => fake()->address(),
        ];
    }
}
