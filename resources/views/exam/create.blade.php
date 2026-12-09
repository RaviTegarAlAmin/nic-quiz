{{--
    New exam (route exams.create, T035 part A), B2 "Tinta" on components/layouts/staff. The same
    add-exam form as the exam list's dialog, in a card. $courses: the subjects the teacher teaches,
    from ExamController::create. After the exam is made the form goes to the exam list.
--}}
<x-layouts.staff title="Buat Ujian">
    <div class="grid min-w-0 max-w-[960px] grid-cols-1 gap-[18px]">
        <div class="grid min-w-0 gap-2">
            <div>
                <x-ui.link-button :href="route('exams')" size="sm" variant="ghost" icon="arrow-left" class="-ml-3">Daftar ujian</x-ui.link-button>
            </div>
            <h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">Buat ujian baru</h1>
            <p class="m-0 text-ink-2">Beri judul dan pilih mapelnya. Setelah itu isi soalnya, lalu tugaskan ke kelas.</p>
        </div>

        <x-ui.card id="ujian-baru" title="Data ujian" level="2">
            @livewire('exam.add-exam', ['courses' => $courses])
        </x-ui.card>
    </div>
</x-layouts.staff>
