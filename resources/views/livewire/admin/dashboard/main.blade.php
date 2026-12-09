{{--
    Admin dashboard (route admin.dashboard, T038 part A), B2 "Tinta" on components/layouts/staff
    (set by Main's #[Layout]). Admin pages other than Data Siswa have no mockup of their own:
    built from the admin section's shell and x-ui components.

    Data: only what Main already holds ($stats, $classrooms, $schedules from
    AdminDashboardService). The schedule picks a grade, then a class (both x-ui.tabs, real
    buttons: F-33), and shows that class's week. Grades and classes are only sorted here.
--}}
@php
    $classroomRows = collect($classrooms)->sortBy('name', SORT_NATURAL)->values();

    $scheduleGrades = collect($schedules)
        ->map(fn (array $gradeClassrooms): array => collect($gradeClassrooms)->sortKeys(SORT_NATURAL)->all())
        ->filter()
        ->sortKeys(SORT_NATURAL);
    $firstClassOfGrade = $scheduleGrades->map(fn (array $gradeClassrooms): string => (string) array_key_first($gradeClassrooms))->all();
    $firstGrade = (string) $scheduleGrades->keys()->first();
    $firstClass = $firstClassOfGrade[$firstGrade] ?? '';
    $gradeTabs = $scheduleGrades->keys()->mapWithKeys(fn ($grade): array => [(string) $grade => 'Kelas '.$grade])->all();

    $formatTime = fn ($time): string => \Carbon\Carbon::parse($time)->format('H.i');
@endphp

<div class="grid min-w-0 grid-cols-1 gap-[18px]">
    <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h1 class="m-0 min-w-0 text-title font-bold leading-tight [overflow-wrap:anywhere] [font-stretch:85%]">Dashboard Admin</h1>
        <p class="m-0 text-ink-2">Ringkasan data sekolah.</p>
    </div>

    <section aria-labelledby="ringkasan-sekolah-judul" class="min-w-0">
        <h2 id="ringkasan-sekolah-judul" class="sr-only">Ringkasan sekolah</h2>

        <div class="grid grid-cols-2 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink lg:grid-cols-4">
            <x-ui.stat :value="$stats['total_students'] ?? 0" label="Siswa" hint="terdaftar" :href="route('admin.students.index')" />
            <x-ui.stat :value="$stats['total_teachers'] ?? 0" label="Guru" hint="terdaftar" :href="route('admin.teachers.index')" />
            <x-ui.stat :value="$stats['total_classrooms'] ?? 0" label="Kelas" hint="terdaftar" :href="route('admin.classrooms')" />
            <x-ui.stat :value="$stats['total_courses'] ?? 0" label="Mata pelajaran" hint="terdaftar" />
        </div>
    </section>

    <x-ui.card id="daftar-kelas" title="Daftar Kelas" level="2" :flush="$classroomRows->isNotEmpty()">
        <x-slot:actions>
            <x-ui.link-button :href="route('admin.classrooms')" size="sm" icon-end="arrow-right">Kelola kelas</x-ui.link-button>
        </x-slot:actions>

        @if ($classroomRows->isEmpty())
            <x-ui.empty-state title="Belum ada kelas" level="3" compact>
                Kelas ditambahkan di halaman Kelas.
                <x-slot:icon><x-ui.icon name="school" size="lg" /></x-slot:icon>
            </x-ui.empty-state>
        @else
            <x-ui.table caption="Daftar kelas dengan wali kelas dan jumlah siswa" min-width="620px" :framed="false" dense>
                <x-slot:head>
                    <th scope="col">Kelas</th>
                    <th scope="col">Tingkat</th>
                    <th scope="col">Wali kelas</th>
                    <th scope="col" class="text-right">Siswa</th>
                    <th scope="col" class="text-right">Kapasitas</th>
                    <th scope="col">Terisi</th>
                </x-slot:head>
    
                @foreach ($classroomRows as $classroom)
                    @php
                        $occupation = (int) $classroom['occupation'];
                    @endphp
                    <tr wire:key="kelas-{{ $classroom['id'] }}">
                        <th scope="row">{{ $classroom['name'] }}</th>
                        <td class="tabular-nums">{{ $classroom['grade'] }}</td>
                        <td>
                            @if ($classroom['homeroom_teacher'])
                                {{ $classroom['homeroom_teacher'] }}
                            @else
                                <x-ui.tag status="warn">Belum ditentukan</x-ui.tag>
                            @endif
                        </td>
                        <td class="text-right tabular-nums">{{ $classroom['total_students'] }}</td>
                        <td class="text-right tabular-nums text-ink-2">{{ $classroom['capacity'] }}</td>
                        <td>
                            <div class="flex items-center gap-2">
                                <x-ui.progress size="sm" class="w-20" :value="$occupation" :label="'Kelas '.$classroom['name'].' terisi'" />
                                <span class="tabular-nums">{{ $occupation }}%</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    <x-ui.card id="jadwal-pelajaran" title="Jadwal Pelajaran" level="2">
        @if ($scheduleGrades->isEmpty())
            <x-ui.empty-state title="Belum ada jadwal" level="3" compact>
                Jadwal muncul setelah kelas dan jam pelajaran dibuat.
                <x-slot:icon><x-ui.icon name="calendar" size="lg" /></x-slot:icon>
            </x-ui.empty-state>
        @else
            <div class="grid min-w-0 gap-3"
                x-data="{
                    activeGrade: {{ \Illuminate\Support\Js::from($firstGrade) }},
                    activeClass: {{ \Illuminate\Support\Js::from($firstClass) }},
                    firstClassOfGrade: {{ \Illuminate\Support\Js::from($firstClassOfGrade) }},
                }"
                x-init="$watch('activeGrade', grade => activeClass = firstClassOfGrade[grade] ?? '')">
                <x-ui.tabs id="jadwal-tingkat" label="Pilih tingkat" :tabs="$gradeTabs" :selected="$firstGrade"
                    controls="jadwal-isi" x-model="activeGrade" />

                @foreach ($scheduleGrades as $grade => $gradeClassrooms)
                    <div wire:key="jadwal-tingkat-{{ $grade }}" x-show="activeGrade === {{ \Illuminate\Support\Js::from((string) $grade) }}"
                        @if ((string) $grade !== $firstGrade) x-cloak style="display: none" @endif class="min-w-0 overflow-x-auto">
                        <x-ui.tabs :id="'jadwal-kelas-'.$grade" :label="'Pilih kelas tingkat '.$grade"
                            :tabs="collect($gradeClassrooms)->keys()->mapWithKeys(fn ($name): array => [(string) $name => (string) $name])->all()"
                            :selected="$firstClassOfGrade[$grade]" controls="jadwal-isi" x-model="activeClass" />
                    </div>
                @endforeach

                <div id="jadwal-isi" class="min-w-0">
                    @foreach ($scheduleGrades as $grade => $gradeClassrooms)
                        @foreach ($gradeClassrooms as $className => $days)
                            @php
                                $isFirst = (string) $grade === $firstGrade && (string) $className === $firstClass;
                            @endphp
                            <section wire:key="jadwal-{{ $grade }}-{{ $className }}"
                                aria-label="Jadwal kelas {{ $className }}"
                                x-show="activeGrade === {{ \Illuminate\Support\Js::from((string) $grade) }} && activeClass === {{ \Illuminate\Support\Js::from((string) $className) }}"
                                @unless ($isFirst) x-cloak style="display: none" @endunless
                                class="grid min-w-0 gap-2.5">
                                @foreach ($days as $day => $periods)
                                    <div class="grid min-w-0 grid-cols-[3.75rem_minmax(0,1fr)] items-start gap-x-3">
                                        <span aria-hidden="true" class="pt-1.5 text-meta font-semibold text-ink-2">{{ $day }}</span>
                                        <ol aria-label="{{ $day }}" class="m-0 flex min-w-0 list-none flex-wrap gap-1.5 p-0">
                                            @foreach ($periods as $code => $period)
                                                @if ($period['course'] === null)
                                                    <li class="grid min-w-[4.25rem] rounded-ui border-line-thin border-dashed border-rule bg-head px-2 py-1 text-ink-2">
                                                        <span class="text-meta font-semibold">{{ ($period['type'] ?? null) === 'lecture' ? 'Belum diisi' : 'Istirahat' }}</span>
                                                        <span class="text-caption tabular-nums">{{ $formatTime($period['start_at']) }}</span>
                                                    </li>
                                                @else
                                                    <li class="grid min-w-[4.25rem] rounded-ui border-line-thin border-ink bg-sheet px-2 py-1" title="{{ $period['course'] }}">
                                                        <span class="text-meta font-bold [font-stretch:80%]">{{ $period['course_code'] }}</span>
                                                        <span class="text-caption tabular-nums text-ink-2">{{ $formatTime($period['start_at']) }}–{{ \Carbon\Carbon::parse($period['start_at'])->addMinutes((int) $period['duration'])->format('H.i') }}</span>
                                                    </li>
                                                @endif
                                            @endforeach
                                        </ol>
                                    </div>
                                @endforeach
                            </section>
                        @endforeach
                    @endforeach
                </div>
            </div>
        @endif
    </x-ui.card>
</div>
