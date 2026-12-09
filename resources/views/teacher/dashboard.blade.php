{{--
    Teacher dashboard (route dashboard.teacher), B2 "Tinta" on components/layouts/staff. Teacher
    pages have no mockup of their own: built from the admin section's shell and x-ui components.

    F-24: only real data, all of it from what DashboardController::teacherDashboard already
    passes ($teacher, $teachings with classroom, course and exams, $courses, $classrooms,
    $exams). Teaching::exams() runs through exam_assignments, so each exam in a teaching is one
    assignment to that class. The view runs no query of its own.

    Removed from the old view, because nothing passed to it holds the data (see the T034 report):
    "Ujian Berlangsung" with participant counts, "Nilai Rata-Rata Ujian" with its chart, the
    total number of students and the "Pemberitahuan" about an exam starting soon.
--}}
@php
    $teacherName = $teacher?->name ?? auth()->user()?->getUserProfileName();
    $firstName = collect(preg_split('/\s+/', \Illuminate\Support\Str::before(trim((string) $teacherName), ',')))
        ->first(fn (string $word): bool => $word !== '' && ! str_ends_with($word, '.'))
        ?? '';

    $listNames = function (\Illuminate\Support\Collection $names, int $shown = 3): string {
        $names = $names->filter()->values();
        if ($names->count() <= $shown) {
            return $names->join(', ', ' dan ');
        }

        return $names->take($shown)->join(', ').' dan '.($names->count() - $shown).' lainnya';
    };

    $courseNames = collect($courses)->filter()->pluck('name');
    $classroomNames = collect($classrooms)->filter()->pluck('name')->sort(SORT_NATURAL)->values();

    $teachingRows = collect($teachings)
        ->sortBy(fn ($teaching): string => ($teaching->classroom?->name ?? '').' '.($teaching->course?->name ?? ''), SORT_NATURAL)
        ->values();

    $assignedExams = collect();
    foreach ($teachingRows as $teaching) {
        foreach ($teaching->exams as $exam) {
            $row = $assignedExams->get($exam->id, [
                'title' => $exam->title,
                'course' => $teaching->course,
                'classes' => collect(),
            ]);
            $row['classes']->push($teaching->classroom?->name);
            $assignedExams->put($exam->id, $row);
        }
    }
    $assignedExams = $assignedExams->sortKeysDesc();
    $assignmentCount = collect($exams)->sum(fn ($teachingExams): int => count($teachingExams));
    $examsShown = 8;

    $summary = $teachingRows->isEmpty()
        ? 'Anda belum terdaftar mengajar di kelas mana pun.'
        : "Anda mengajar {$courseNames->count()} mapel di {$classroomNames->count()} kelas.";
@endphp

<x-layouts.staff title="Dashboard">
    <div class="grid min-w-0 grid-cols-1 gap-[18px]">
        <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h1 class="m-0 min-w-0 text-title font-bold leading-tight [overflow-wrap:anywhere] [font-stretch:85%]">
                {{ filled($firstName) ? 'Halo, '.$firstName : 'Dashboard' }}
            </h1>
            <p class="m-0 text-ink-2">{{ $summary }}</p>
        </div>

        <section aria-labelledby="ringkasan-mengajar-judul" class="min-w-0">
            <h2 id="ringkasan-mengajar-judul" class="sr-only">Ringkasan mengajar</h2>

            <div class="grid grid-cols-2 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink sm:grid-cols-3 max-sm:[&>:last-child:nth-child(odd)]:col-span-2">
                <x-ui.stat :value="$courseNames->count()" label="Mapel"
                    :hint="$courseNames->isNotEmpty() ? $listNames($courseNames) : 'belum ada mapel'" />

                <x-ui.stat :value="$classroomNames->count()" label="Kelas" :href="route('teacher.classrooms')"
                    :hint="$classroomNames->isNotEmpty() ? $listNames($classroomNames, 4) : 'belum ada kelas'" />

                <x-ui.stat :value="$assignedExams->count()" label="Ujian ditugaskan" :href="route('exams')"
                    :hint="$assignmentCount > 0 ? $assignmentCount.' penugasan ke kelas' : 'belum ada penugasan'" />
            </div>
        </section>

        <div class="grid min-w-0 grid-cols-1 items-start gap-[18px] xl:grid-cols-[minmax(0,6fr)_minmax(0,7fr)]">
            <x-ui.card id="kelas-diajar" title="Kelas yang Anda ajar" level="2" :flush="$teachingRows->isNotEmpty()">
                <x-slot:actions>
                    <x-ui.link-button :href="route('teacher.classrooms')" size="sm" icon-end="arrow-right">Lihat kelas</x-ui.link-button>
                </x-slot:actions>

                @if ($teachingRows->isEmpty())
                    <x-ui.empty-state title="Belum ada kelas" level="3" compact>
                        Kelas dan mapel yang Anda ajar diatur oleh admin sekolah.
                        <x-slot:icon><x-ui.icon name="school" size="lg" /></x-slot:icon>
                    </x-ui.empty-state>
                @else
                    <x-ui.table caption="Kelas dan mapel yang Anda ajar" :framed="false">
                        <x-slot:head>
                            <th scope="col">Kelas</th>
                            <th scope="col">Mapel</th>
                            <th scope="col" class="text-right">Ujian ditugaskan</th>
                        </x-slot:head>
                        @foreach ($teachingRows as $teaching)
                            <tr>
                                <th scope="row">{{ $teaching->classroom?->name ?? 'Tanpa kelas' }}</th>
                                <td>
                                    <span class="flex min-w-0 items-center gap-2">
                                        @if (filled($teaching->course?->code))
                                            <x-ui.tag code aria-hidden="true">{{ $teaching->course->code }}</x-ui.tag>
                                        @endif
                                        <span class="min-w-0 [overflow-wrap:anywhere]">{{ $teaching->course?->name ?? 'Tanpa mapel' }}</span>
                                    </span>
                                </td>
                                <td class="text-right tabular-nums">{{ count($teaching->exams) }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>

            <x-ui.card id="ujian-ditugaskan" title="Ujian di kelas Anda" level="2" :flush="$assignedExams->isNotEmpty()">
                <x-slot:actions>
                    <x-ui.link-button :href="route('exams')" size="sm" icon-end="arrow-right">Lihat semua ujian</x-ui.link-button>
                </x-slot:actions>

                @if ($assignedExams->isEmpty())
                    <x-ui.empty-state title="Belum ada ujian yang ditugaskan" level="3" compact>
                        Ujian yang Anda tugaskan ke kelas akan muncul di sini.
                        <x-slot:icon><x-ui.icon name="book-open-check" size="lg" /></x-slot:icon>
                    </x-ui.empty-state>
                @else
                    <ul class="m-0 list-none p-0">
                        @foreach ($assignedExams->take($examsShown) as $examId => $assignedExam)
                            @php
                                $classNames = $assignedExam['classes']->filter()->unique()->sort(SORT_NATURAL)->values();
                            @endphp
                            <li class="flex min-w-0 items-center gap-3 border-b border-rule px-4 py-3 last:border-b-0">
                                @if (filled($assignedExam['course']?->code))
                                    <x-ui.tag code aria-hidden="true" class="shrink-0">{{ $assignedExam['course']->code }}</x-ui.tag>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="m-0 font-semibold leading-snug [overflow-wrap:anywhere]">{{ $assignedExam['title'] }}</p>
                                    <p class="m-0 text-meta text-ink-2">
                                        {{ $assignedExam['course']?->name ?? 'Tanpa mapel' }}
                                        @if ($classNames->isNotEmpty())
                                            &middot; kelas {{ $listNames($classNames, 4) }}
                                        @endif
                                    </p>
                                </div>
                                <span class="shrink-0 whitespace-nowrap text-meta font-semibold tabular-nums text-ink-2">{{ $assignedExam['classes']->count() }} penugasan</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($assignedExams->count() > $examsShown)
                    <x-slot:footer>
                        <span>{{ $examsShown }} dari {{ $assignedExams->count() }} ujian, yang terbaru dibuat lebih dulu.</span>
                    </x-slot:footer>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-layouts.staff>
