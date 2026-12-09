<?php

namespace Database\Seeders;

use App\Models\Classroom;
use Illuminate\Database\Seeder;

class ClassroomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        // Making Classroom
        foreach (Classroom::$classrooms as $classroom) {
            Classroom::factory()->create([
                'name' => $classroom,
                'grade' => strtok($classroom, '.'),
            ]);
        }

    }
}
