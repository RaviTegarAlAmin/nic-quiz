{{--
    Teacher classrooms page (route teacher.classrooms), B2 "Tinta" on components/layouts/staff.
    The page itself is livewire/classroom/teacher/classroom-index.
--}}
<x-layouts.staff title="Kelas">
    <livewire:classroom.teacher.classroom-index :teacher="$teacher" />
</x-layouts.staff>
