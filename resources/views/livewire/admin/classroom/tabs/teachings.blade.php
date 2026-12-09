@php
    $teachings = $currentClassroomTeachings ?? [];
@endphp

<div class="grid gap-3 py-1">
    <div>
        <h3 class="m-0 text-lg font-bold leading-tight [font-stretch:85%]">Pengajaran</h3>
        <p class="m-0 text-meta text-ink-2">{{ count($teachings) }} mata pelajaran diampu di kelas ini</p>
    </div>

    @if (empty($teachings))
        <x-ui.empty-state title="Belum ada pengajaran" level="4">
            Mata pelajaran dan guru pengampu belum diatur untuk kelas ini.
        </x-ui.empty-state>
    @else
        <ul class="m-0 grid list-none grid-cols-1 gap-2.5 p-0 md:grid-cols-2">
            @foreach ($teachings as $teaching)
                <li wire:key="teaching-{{ $teaching['teaching_id'] ?? $loop->index }}"
                    class="flex min-w-0 items-center gap-3 rounded-ui border-line-thin border-ink bg-sheet px-3.5 py-3">
                    <x-ui.tag code>{{ $teaching['course_code'] }}</x-ui.tag>
                    <div class="min-w-0">
                        <p class="m-0 truncate text-sm font-semibold">{{ $teaching['course_name'] }}</p>
                        <p class="m-0 truncate text-meta text-ink-2">{{ $teaching['teacher_name'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
