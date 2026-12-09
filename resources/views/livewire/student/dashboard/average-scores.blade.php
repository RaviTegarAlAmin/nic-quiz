{{--
    Student dashboard: average score per subject (mockup B2 "Rata-rata per mata pelajaran").

    Data from App\Livewire\Student\Dashboard\AverageScores: $averageScores (one row per course:
    name, code, average or null, graded_exams), $averageTotal (only set when there are rows),
    $gradedExams and $finishedExams. Courses without a graded exam have no average and are not
    listed. Highest and lowest are worked out here from the listed rows, so a course without a
    score is never named as either.
--}}
@php
    $kkm = 75;
    $formatScore = fn (float $score): string => number_format($score, 1, ',', '.');

    $gradedCourses = collect($averageScores)
        ->filter(fn (array $course): bool => is_numeric($course['average'] ?? null))
        ->sortByDesc(fn (array $course): float => (float) $course['average'])
        ->values();

    $highestCourse = $gradedCourses->first();
    $lowestCourse = $gradedCourses->last();
    $coursesUnderKkm = $gradedCourses->filter(fn (array $course): bool => (float) $course['average'] < $kkm)->count();
    $overallAverage = isset($averageTotal) && $gradedCourses->isNotEmpty() ? (float) $averageTotal : null;
@endphp

<div>
    <x-ui.card id="rata-rata-mapel" title="Rata-rata per mata pelajaran" :level="2" variant="box" flush>
        @if ($gradedCourses->isNotEmpty())
            <x-slot:actions>
                <span class="text-meta text-ink-2">Garis tegak = KKM {{ $kkm }}</span>
            </x-slot:actions>
        @endif

        @if ($gradedCourses->isEmpty())
            <x-ui.empty-state title="Belum ada nilai" compact>
                Rata-rata tiap mata pelajaran muncul di sini setelah gurumu menilai ujianmu.
            </x-ui.empty-state>
        @else
            <x-ui.stat class="border-b-line-thin border-ink"
                :value="$formatScore($overallAverage)"
                label="Rata-rata nilai"
                :hint="$gradedExams.' dari '.$finishedExams.' ujian selesai sudah dinilai, KKM '.$kkm" />

            <ul class="m-0 list-none divide-y divide-rule p-0" aria-label="Rata-rata nilai tiap mata pelajaran">
                @foreach ($gradedCourses as $course)
                    <li wire:key="rata-rata-{{ $course['code'] ?? $loop->index }}"
                        class="grid grid-cols-[auto_minmax(0,1fr)_4.5rem] items-center gap-x-3 gap-y-2 px-4 py-2.5 sm:grid-cols-[auto_minmax(0,11rem)_minmax(0,1fr)_4.5rem]">
                        <x-ui.tag code>{{ $course['code'] }}</x-ui.tag>
                        <span class="min-w-0 truncate text-sm font-semibold" title="{{ $course['name'] }}">{{ $course['name'] }}</span>
                        <x-ui.progress class="col-span-2 col-start-2 row-start-2 sm:col-span-1 sm:col-start-3 sm:row-start-1"
                            :value="$course['average']"
                            :kkm="$kkm"
                            :label="'Rata-rata '.$course['name']" />
                        <x-ui.score-badge class="col-start-3 row-start-1 justify-self-end sm:col-start-4"
                            :score="$course['average']"
                            :kkm="$kkm" />
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($gradedCourses->isNotEmpty())
            <x-slot:footer>
                @if ($gradedCourses->count() > 1)
                    <span>Tertinggi {{ $formatScore((float) $highestCourse['average']) }} ({{ $highestCourse['name'] }}). Terendah {{ $formatScore((float) $lowestCourse['average']) }} ({{ $lowestCourse['name'] }}).</span>
                @else
                    <span>Baru satu mata pelajaran yang dinilai.</span>
                @endif
                <span>{{ $coursesUnderKkm > 0 ? $coursesUnderKkm.' mapel di bawah KKM' : 'Semua mapel mencapai KKM' }}</span>
            </x-slot:footer>
        @endif
    </x-ui.card>
</div>
