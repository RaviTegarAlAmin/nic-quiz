{{--
    Exam edit with the question editor (route exams.edit, T036), B2 "Tinta" on
    components/layouts/staff. The Livewire part (livewire/exam/edit-exam) edits the title and
    deletes the exam; the question editor (teacher/exam/question-editor, Alpine data
    questionEditor in resources/js/question-editor.js) edits the questions and saves them to the
    autosave route. Quill and KaTeX come from the bundle only (F-21, F-23): their scripts are in
    app.js, their styles in resources/css/question-editor.css, which only this page loads.
--}}
<x-layouts.staff title="Sunting Ujian">
    <x-slot:head>
        @vite('resources/css/question-editor.css')
    </x-slot:head>

    <div class="grid min-w-0 max-w-[960px] grid-cols-1 gap-[18px]">
        <div class="grid min-w-0 gap-2">
            <div>
                <x-ui.link-button :href="route('exams')" size="sm" variant="ghost" icon="arrow-left" class="-ml-3">Daftar ujian</x-ui.link-button>
            </div>
            <h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">Sunting ujian</h1>
        </div>

        @livewire('exam.edit-exam', ['exam' => $exam])

        @include('teacher.exam.question-editor')
    </div>
</x-layouts.staff>
