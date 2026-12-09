{{--
    Correction of one assignment's attempts (route teacher.exams.grade.correction, T037 B), B2
    "Tinta" on components/layouts/staff. TeacherGradeController::correction passes $exam (with its
    questions and options), $examTakers (the attempts of the assignment, with student and class)
    and $examTakerId (the attempt to open first). The Livewire part (livewire/grade/teacher/
    correction) shows one attempt at a time.

    Questions are shown with the exam page's viewer (F-25): Quill read-only with KaTeX formulas,
    both from the bundle (resources/js/app.js); their styles and the viewer overrides come from
    resources/css/exam-attempt.css, the exam page's stylesheet, which this page loads too.
--}}
<x-layouts.staff :title="'Koreksi '.(filled($exam->title) ? $exam->title : 'Ujian')">
    <x-slot:head>
        @vite('resources/css/exam-attempt.css')
    </x-slot:head>

    <div class="grid min-w-0 max-w-[960px] grid-cols-1 gap-[18px]">
        <div class="grid min-w-0 gap-2">
            <div>
                <x-ui.link-button :href="route('teacher.exams.grade.index', $exam)" size="sm" variant="ghost" icon="arrow-left" class="-ml-3">Nilai ujian</x-ui.link-button>
            </div>
            <h1 class="m-0 min-w-0 text-title font-bold leading-tight [overflow-wrap:anywhere] [font-stretch:85%]">
                <span class="sr-only">Koreksi ujian: </span>{{ filled($exam->title) ? $exam->title : 'Ujian tanpa judul' }}
            </h1>
        </div>

        <livewire:grade.teacher.correction :exam="$exam" :examTakers="$examTakers" :examTakerId="$examTakerId" />
    </div>
</x-layouts.staff>
