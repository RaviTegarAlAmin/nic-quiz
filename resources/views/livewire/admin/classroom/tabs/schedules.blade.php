@php
    $schedules = $currentClassroomSchedules ?? [];
    $hasLessons = collect($schedules)->flatten(1)->contains(fn ($period): bool => is_array($period) && ! empty($period['schedule_id']));
@endphp

<div class="grid gap-3 py-1">
    <div>
        <h3 class="m-0 text-lg font-bold leading-tight [font-stretch:85%]">Jadwal</h3>
        <p class="m-0 text-meta text-ink-2">Jadwal pelajaran mingguan</p>
    </div>

    @if (! $hasLessons)
        <x-ui.empty-state title="Belum ada jadwal" level="4">
            Jadwal pelajaran belum diatur untuk kelas ini.
        </x-ui.empty-state>
    @else
        <div role="region" aria-label="Jadwal mingguan kelas {{ $currentClassroomOverview['name'] ?? '' }}" tabindex="0"
            class="flex min-w-0 gap-2.5 overflow-x-auto rounded-ui pb-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">
            @foreach ($schedules as $day => $periods)
                <section wire:key="day-{{ $day }}" aria-label="{{ $day }}" class="flex w-28 shrink-0 flex-col gap-1.5">
                    <h4 class="m-0 px-1 text-caption font-semibold text-ink-2">{{ $day }}</h4>

                    @if (empty($periods))
                        <p class="m-0 rounded-ui border-line-thin border-dashed border-rule px-2 py-3 text-center text-meta text-ink-2">
                            Tidak ada jadwal
                        </p>
                    @else
                        <ol class="m-0 flex list-none flex-col gap-1.5 p-0">
                            @foreach ($periods as $periodCode => $period)
                                @if (empty($period['schedule_id']))
                                    <li wire:key="period-{{ $day }}-{{ $periodCode }}"
                                        class="rounded-ui border-line-thin border-dashed border-rule px-2 py-2 text-center text-meta text-ink-2">
                                        Kosong
                                    </li>
                                @else
                                    @php
                                        $startsAt = \Carbon\Carbon::parse($period['start_at']);
                                    @endphp
                                    <li wire:key="period-{{ $period['schedule_id'] }}"
                                        class="min-w-0 rounded-ui border-line-thin border-ink bg-sheet px-2 py-1.5">
                                        <p class="m-0 truncate text-sm font-bold">{{ $period['course_code'] }}</p>
                                        <p class="m-0 truncate text-meta text-ink-2" title="{{ $period['teacher'] }}">
                                            {{ \App\Support\StringFormatter\NameFormatter::shortenName($period['teacher']) }}
                                        </p>
                                        <p class="m-0 text-caption tabular-nums text-ink-2">
                                            {{ $startsAt->format('H:i') }}–{{ $startsAt->copy()->addMinutes($period['duration'])->format('H:i') }}
                                        </p>
                                    </li>
                                @endif
                            @endforeach
                        </ol>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
</div>
