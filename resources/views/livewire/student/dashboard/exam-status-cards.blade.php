{{--
    Student dashboard, exam counts (B2 "Tinta", mockup .stats): upcoming, active and finished
    exams as a row of x-ui.stat links. Counts come from App\Livewire\Student\Dashboard\ExamStatusCards;
    the on-hold count is read here from $activeExams because the class never fills $onhold.
    Ongoing and on-hold count only published assignments, like the upcoming count of the class,
    the exam list and the active-exams card; the class's $ongoing does not filter, so it is
    recounted here.
    With no exams every stat shows 0 and a hint that says so, so the row keeps its place.
--}}
@php
    $publishedExams = collect($activeExams)->filter(fn (array $exam): bool => (bool) ($exam['published'] ?? false));
    $ongoing = $publishedExams->where('assignment_status', 'ongoing')->count();
    $onHoldCount = $publishedExams->where('assignment_status', 'on_hold')->count();
    $activeCount = $ongoing + $onHoldCount;

    $activeHint = match (true) {
        $ongoing > 0 && $onHoldCount > 0 => "{$ongoing} berlangsung, {$onHoldCount} ditunda",
        $onHoldCount > 0 => "{$onHoldCount} ditunda pengawas",
        $ongoing > 0 => 'sedang berlangsung',
        default => 'tidak ada yang berlangsung',
    };
@endphp

<section aria-labelledby="ringkasan-ujian-judul" class="min-w-0">
    <h2 id="ringkasan-ujian-judul" class="sr-only">Ringkasan ujian</h2>

    <div class="grid grid-cols-2 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink sm:grid-cols-3 max-sm:[&>:last-child:nth-child(odd)]:col-span-2">
        <x-ui.stat :value="$upcoming" label="Ujian Mendatang" :href="route('student.exams.index')"
            :hint="$upcoming > 0 ? 'belum dimulai' : 'belum ada jadwal'" />

        <x-ui.stat :value="$activeCount" label="Ujian Aktif" :href="route('student.exams.index')"
            :hint="$activeHint" />

        <x-ui.stat :value="$finished" label="Ujian Selesai" :href="route('student.grades.index')"
            :hint="$finished > 0 ? 'lihat nilainya' : 'belum ada yang selesai'" />
    </div>
</section>
