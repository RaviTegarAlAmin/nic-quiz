<?php

namespace App\Http\Controllers;

use App\Models\Teacher;

class DashboardController extends Controller
{
    public function teacherDashboard(Teacher $teacher)
    {

        $teacher = auth()->user()->teacher;

        $teacherData = $teacher->load(['teachings.classroom', 'teachings.course', 'teachings.exams']);

        $teachings = $teacherData->teachings;

        $courses = $teachings->pluck('course')->unique('id')->values();

        $classrooms = $teachings->pluck('classroom')->unique('id')->values();

        $exams = $teachings->pluck('exams');

        return view('teacher.dashboard', compact(['teacherData', 'teachings', 'courses', 'classrooms', 'exams', 'teacher']));
    }
}
