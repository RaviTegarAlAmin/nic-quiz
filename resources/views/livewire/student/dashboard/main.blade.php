{{--
    Student dashboard, B2 "Tinta" (docs/mockups/option-b2-tinta.html, section "Dashboard Siswa"),
    on components/layouts/student (layout set on App\Livewire\Student\Dashboard\Main).

    Order as in the mockup: greeting, exam counts, active exams beside the averages per subject
    (stacked below xl), latest scores. The mockup's hero card with a countdown is left out: the
    service gives no single "next exam" with its window, and the active-exams list already shows
    every open exam with its start button.
    The greeting has no time of day or date: the app runs on UTC, so either could be wrong for
    a student in WIB.
--}}
@php
    $studentName = auth()->user()?->student?->name ?? auth()->user()?->getUserProfileName();
    $firstName = \Illuminate\Support\Str::of((string) $studentName)->trim()->before(' ')->toString();

    $publishedExams = collect($activeExams)->filter(fn (array $exam): bool => (bool) ($exam['published'] ?? false));
    $openCount = $publishedExams->whereIn('assignment_status', ['ongoing', 'on_hold'])->count();
    $plannedCount = $publishedExams->where('assignment_status', 'not_started')->count();

    $summary = match (true) {
        $openCount > 0 && $plannedCount > 0 => "{$openCount} ujian sedang dibuka, {$plannedCount} lagi dijadwalkan.",
        $openCount > 0 => "{$openCount} ujian sedang dibuka.",
        $plannedCount > 0 => "Belum ada ujian yang dibuka, {$plannedCount} dijadwalkan.",
        default => 'Belum ada ujian yang dibuka atau dijadwalkan untukmu.',
    };
@endphp

<div class="grid min-w-0 grid-cols-1 gap-[18px]">
    <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h1 class="m-0 min-w-0 text-title font-bold leading-tight [overflow-wrap:anywhere] [font-stretch:85%]">
            {{ filled($firstName) ? 'Halo, '.$firstName : 'Dashboard' }}
        </h1>
        <p class="m-0 text-ink-2">{{ $summary }}</p>
    </div>

    <livewire:student.dashboard.exam-status-cards :activeExams="$activeExams" :finishedExams="$finishedExams" />

    <div class="grid min-w-0 grid-cols-1 items-start gap-[18px] xl:grid-cols-[minmax(0,7fr)_minmax(0,6fr)]">
        <livewire:student.dashboard.active-exams :activeExams="$activeExams" />

        <livewire:student.dashboard.average-scores :averageScores="$averageScores" :finishedExams="count($finishedExams)" />
    </div>

    <livewire:student.dashboard.latest-scores :latestScores="$latestScores" />
</div>
