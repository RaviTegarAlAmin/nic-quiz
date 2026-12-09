{{--
    Student dashboard: active exams (B2 "Tinta", mockup section "Ujian Aktif").

    Data from App\Livewire\Student\Dashboard\ActiveExams: $ongoing, $onhold and $upcoming, rows of
    StudentDashboardService::getActiveAssignments(). Only fields that are filled are shown; an
    empty field leaves its part of the line out instead of printing a placeholder. The service's
    start_at is the student's exam_takers.start_at, not the assignment's: an upcoming exam shows
    it only while it is still ahead.
    The filter is client-side (Alpine): "Berlangsung" is ongoing plus on hold, "Akan Datang" is
    not started.
    Unpublished assignments are left out, as in the exam list (StudentExamController) and the
    upcoming count of ExamStatusCards. An attempt that is already submitted (finished_at filled)
    shows a "Selesai" tag instead of the start button.
--}}
@php
    $isPublished = fn (array $exam): bool => (bool) ($exam['published'] ?? false);

    $liveExams = collect($ongoing)->filter($isPublished)->map(fn (array $exam): array => $exam + ['is_on_hold' => false])
        ->concat(collect($onhold)->filter($isPublished)->map(fn (array $exam): array => $exam + ['is_on_hold' => true]))
        ->values();
    $upcomingExams = collect($upcoming)->filter($isPublished)->values();

    $liveCount = $liveExams->count();
    $soonCount = $upcomingExams->count();
    $totalCount = $liveCount + $soonCount;

    $filterTabs = [
        'all' => ['label' => 'Semua', 'count' => $totalCount],
        'live' => ['label' => 'Berlangsung', 'count' => $liveCount],
        'soon' => ['label' => 'Akan Datang', 'count' => $soonCount],
    ];

    $parseMoment = fn ($value): ?\Carbon\Carbon => filled($value) ? \Carbon\Carbon::parse($value)->locale('id') : null;

    $endLabel = function (\Carbon\Carbon $moment): string {
        return $moment->isToday() ? $moment->format('H.i') : $moment->translatedFormat('D, j M, H.i');
    };

    $daysAwayLabel = function (?\Carbon\Carbon $moment): ?string {
        if ($moment === null) {
            return null;
        }

        $days = (int) now()->startOfDay()->diffInDays($moment->copy()->startOfDay());

        return match ($days) {
            0 => 'Hari ini',
            1 => 'Besok',
            default => $days.' hari lagi',
        };
    };
@endphp

<x-ui.card id="ujian-aktif" title="Ujian Aktif" :level="2" flush x-data="{ filter: 'all' }">
    @if ($totalCount > 0)
        <x-slot:actions>
            <x-ui.tabs id="saring-ujian-aktif" label="Saring ujian aktif" :tabs="$filterTabs" selected="all"
                controls="daftar-ujian-aktif" x-model="filter" />
        </x-slot:actions>
    @endif

    @if ($totalCount === 0)
        <x-ui.empty-state title="Belum ada ujian aktif" :level="3" compact>
            Ujian yang sedang dibuka atau dijadwalkan gurumu akan muncul di sini.
            <x-slot:icon>
                <x-ui.icon name="calendar" size="lg" />
            </x-slot:icon>
        </x-ui.empty-state>
    @else
        <div id="daftar-ujian-aktif" role="tabpanel" aria-labelledby="saring-ujian-aktif-tab-1"
            x-bind:aria-labelledby="{ all: 'saring-ujian-aktif-tab-1', live: 'saring-ujian-aktif-tab-2', soon: 'saring-ujian-aktif-tab-3' }[filter]">
            <ul class="m-0 list-none p-0">
                @foreach ($liveExams as $exam)
                    @php
                        $title = filled($exam['title'] ?? null) ? $exam['title'] : 'Ujian tanpa judul';
                        $endsAt = $parseMoment($exam['end_at'] ?? null);
                        $hasStarted = filled($exam['start_at'] ?? null);
                    @endphp
                    <li wire:key="ujian-aktif-{{ $exam['assignment_id'] }}" x-show="filter !== 'soon'"
                        @class([
                            'grid grid-cols-[44px_minmax(0,1fr)] items-center gap-x-3.5 gap-y-2 border-t border-rule px-3 py-[11px] first:border-t-0 sm:grid-cols-[48px_minmax(0,1fr)_auto] sm:px-4',
                            'bg-tint' => ! $exam['is_on_hold'],
                        ])>
                        @if (filled($exam['code'] ?? null))
                            <span class="min-w-0">
                                <x-ui.tag code aria-hidden="true">{{ $exam['code'] }}</x-ui.tag>
                                @if (filled($exam['course'] ?? null))
                                    <span class="sr-only">{{ $exam['course'] }}</span>
                                @endif
                            </span>
                        @else
                            <span aria-hidden="true"></span>
                        @endif
                        <div class="min-w-0">
                            <h3 class="m-0 text-body font-semibold leading-snug [overflow-wrap:anywhere]">{{ $title }}</h3>
                            <div class="mt-0.5 flex flex-wrap gap-x-3.5 gap-y-0.5 text-meta text-ink-2">
                                @if ($endsAt)
                                    <span class="inline-flex items-center gap-[5px]">
                                        <x-ui.icon name="clock" size="xs" />
                                        <span>Berakhir <time datetime="{{ $endsAt->toIso8601String() }}">{{ $endLabel($endsAt) }}</time></span>
                                    </span>
                                @endif
                                @if (filled($exam['duration'] ?? null))
                                    <span>{{ $exam['duration'] }} menit</span>
                                @endif
                                @if ($exam['is_on_hold'])
                                    <span>Dihentikan sementara oleh guru</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-start-2 justify-self-start sm:col-start-auto sm:justify-self-end">
                            @if (filled($exam['finished_at'] ?? null))
                                <x-ui.tag status="ok">Selesai<span class="sr-only">: {{ $title }}</span></x-ui.tag>
                            @elseif ($exam['is_on_hold'])
                                <x-ui.button size="sm" icon="pause" disabled>
                                    Ditunda<span class="sr-only">: {{ $title }}</span>
                                </x-ui.button>
                            @else
                                <form method="POST" action="{{ route('student.exams.start', ['assignment' => $exam['assignment_id']]) }}">
                                    @csrf
                                    <x-ui.button type="submit" variant="primary" size="sm" icon="play">
                                        {{ $hasStarted ? 'Lanjutkan' : 'Mulai' }}<span class="sr-only"> ujian {{ $title }}</span>
                                    </x-ui.button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach

                @foreach ($upcomingExams as $exam)
                    @php
                        $title = filled($exam['title'] ?? null) ? $exam['title'] : 'Ujian tanpa judul';
                        $startsAt = $parseMoment($exam['start_at'] ?? null);
                        $startsAt = $startsAt?->isFuture() ? $startsAt : null;
                        $daysAway = $daysAwayLabel($startsAt);
                    @endphp
                    <li wire:key="ujian-aktif-{{ $exam['assignment_id'] }}" x-show="filter !== 'live'"
                        class="grid grid-cols-[44px_minmax(0,1fr)] items-center gap-x-3.5 gap-y-2 border-t border-rule px-3 py-[11px] first:border-t-0 sm:grid-cols-[48px_minmax(0,1fr)_auto] sm:px-4">
                        @if (filled($exam['code'] ?? null))
                            <span class="min-w-0">
                                <x-ui.tag code aria-hidden="true">{{ $exam['code'] }}</x-ui.tag>
                                @if (filled($exam['course'] ?? null))
                                    <span class="sr-only">{{ $exam['course'] }}</span>
                                @endif
                            </span>
                        @else
                            <span aria-hidden="true"></span>
                        @endif
                        <div class="min-w-0">
                            <h3 class="m-0 text-body font-semibold leading-snug [overflow-wrap:anywhere]">{{ $title }}</h3>
                            <div class="mt-0.5 flex flex-wrap gap-x-3.5 gap-y-0.5 text-meta text-ink-2">
                                @if ($startsAt)
                                    <span class="inline-flex items-center gap-[5px]">
                                        <x-ui.icon name="calendar" size="xs" />
                                        <span>Mulai <time datetime="{{ $startsAt->toIso8601String() }}">{{ $startsAt->translatedFormat('l, j M, H.i') }}</time></span>
                                    </span>
                                @endif
                                @if (filled($exam['duration'] ?? null))
                                    <span>{{ $exam['duration'] }} menit</span>
                                @endif
                                @if (filled($exam['teacher'] ?? null))
                                    <span><span class="sr-only">Guru: </span>{{ $exam['teacher'] }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-start-2 justify-self-start sm:col-start-auto sm:justify-self-end">
                            @if ($daysAway)
                                <span class="whitespace-nowrap text-meta font-semibold text-ink-2">{{ $daysAway }}</span>
                            @else
                                <x-ui.tag>Belum dibuka</x-ui.tag>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($liveCount === 0)
                <p x-show="filter === 'live'" x-cloak class="m-0 px-4 py-6 text-center text-sm text-ink-2">
                    Tidak ada ujian yang sedang berlangsung.
                </p>
            @endif
            @if ($soonCount === 0)
                <p x-show="filter === 'soon'" x-cloak class="m-0 px-4 py-6 text-center text-sm text-ink-2">
                    Belum ada ujian yang dijadwalkan.
                </p>
            @endif
        </div>
    @endif
</x-ui.card>
