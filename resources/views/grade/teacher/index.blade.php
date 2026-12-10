{{--
    Grades of one exam (route teacher.exams.grade.index, T037 part A), B2 "Tinta" on
    components/layouts/staff. The page itself is livewire/grade/teacher/teacher-grade-index.
--}}
<x-layouts.staff title="Penilaian Ujian">
    <livewire:grade.teacher.teacher-grade-index :exam="$exam" />
</x-layouts.staff>
