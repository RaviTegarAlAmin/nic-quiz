{{--
    Assign an exam to classes (route exams.assignments.index), B2 "Tinta" on
    components/layouts/staff. The page itself is livewire/exam-assignment/assign-classes, with the
    assignment table livewire/data-table inside it.
--}}
<x-layouts.staff title="Penugasan Ujian">
    <livewire:exam-assignment.assign-classes :exam="$exam" />
</x-layouts.staff>
