<?php

namespace App\Livewire\Student\Dashboard;

use Livewire\Component;

class AverageScores extends Component
{
    /*
        $averageScores = [
                'name' => course name
                'code' => course code
                'average' => average score per course
                'graded_exams' => graded exams per course useful to count ungraded
        ]

    */
    public $averageScores = [];

    public int $finishedExams = 0;

    public float $averageTotal;

    public int $gradedExams = 0;

    public function mount()
    {

        $this->calculateAverageTotal();

    }

    /*
         - Average From All Course
         - Graded Course counts to calculate the average
         - Graded Exams counts to count ungraded exams
         - A course without a graded exam has a null average and is left out of the total;
           with no graded course at all, averageTotal stays unset
    */
    protected function calculateAverageTotal()
    {

        // Guard
        if (count($this->averageScores) < 1) {
            return;
        }

        // Main Init
        $sum = 0;
        $gradedCourses = 0;

        // Getting necessary data through one loop
        foreach ($this->averageScores as $score) {
            $this->gradedExams += $score['graded_exams'];

            if (! is_null($score['average'])) {
                $sum += $score['average'];
                $gradedCourses += 1;
            }
        }

        if ($gradedCourses === 0) {
            return;
        }

        $this->averageTotal = round($sum / $gradedCourses, 2);

    }

    public function render()
    {
        return view('livewire.student.dashboard.average-scores');
    }
}
