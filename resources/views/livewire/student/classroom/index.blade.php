{{--
    Student classroom page (route student.classrooms.index), B2 "Tinta" on
    components/layouts/student (layout set on App\Livewire\Student\Classroom\Index).

    Data from Index::mount(), as arrays: $classroom (with homeroom_teacher), $teachings of the
    class (with teacher, course and schedules, ordered by teacher name) and $students of the
    class (id, name, nis, gender, ordered by name). Nothing here runs a query of its own.

    Only what the server passes is shown. The old page's school year ("T.A. 2025/2026") was
    typed into the view and is left out. A schedule row holds only its period id (the period's
    day, time and code are not loaded), so a subject shows how many periods it has per week,
    not when they are.
--}}
@php
    $students = collect($students);
    $teachings = collect($teachings);
    $currentStudentId = auth()->user()?->student?->id;

    $className = filled($classroom['name'] ?? null) ? 'Kelas '.$classroom['name'] : 'Kelasmu';
    $homeroomTeacherName = $classroom['homeroom_teacher']['name'] ?? null;
    $homeroomTeacherId = $classroom['homeroom_teacher']['id'] ?? null;

    $femaleCount = $students->where('gender', 'Perempuan')->count();
    $maleCount = $students->where('gender', 'Laki-Laki')->count();
    $teacherCount = $teachings->pluck('teacher.id')->filter()->unique()->count();

    $summary = collect([
        filled($classroom['grade'] ?? null) ? 'Tingkat '.$classroom['grade'] : null,
        $homeroomTeacherName ? 'Wali kelas '.$homeroomTeacherName : 'Wali kelas belum ditentukan',
    ])->filter()->implode(' · ');
@endphp

<div class="grid min-w-0 grid-cols-1 gap-[18px]">
    <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">{{ $className }}</h1>
        <p class="m-0 text-ink-2 [overflow-wrap:anywhere]">{{ $summary }}</p>
    </div>

    <div class="grid grid-cols-2 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink sm:grid-cols-3 max-sm:[&>:last-child:nth-child(odd)]:col-span-2">
        <x-ui.stat :value="$students->count()" label="Siswa" hint="termasuk kamu" />
        <x-ui.stat :value="$femaleCount" label="Perempuan" :hint="$femaleCount.' dari '.$students->count().' siswa'" />
        <x-ui.stat :value="$maleCount" label="Laki-laki" :hint="$maleCount.' dari '.$students->count().' siswa'" />
    </div>

    <div class="grid min-w-0 grid-cols-1 items-start gap-[18px] xl:grid-cols-[minmax(0,6fr)_minmax(0,7fr)]">
        <x-ui.card id="guru" :title="'Guru dan mata pelajaran ('.$teachings->count().')'" :level="2" flush>
            @if ($teachings->isEmpty())
                <x-ui.empty-state title="Belum ada guru" :level="3" compact>
                    Guru dan mata pelajaranmu akan muncul di sini setelah sekolah mengatur jadwal mengajar kelasmu.
                    <x-slot:icon>
                        <x-ui.icon name="users" size="lg" />
                    </x-slot:icon>
                </x-ui.empty-state>
            @else
                <ul class="m-0 list-none p-0">
                    @foreach ($teachings as $teaching)
                        @php
                            $teacherName = $teaching['teacher']['name'] ?? null;
                            $courseName = $teaching['course']['name'] ?? null;
                            $courseCode = $teaching['course']['code'] ?? null;
                            $periodCount = count($teaching['schedules'] ?? []);
                            $isHomeroomTeacher = $homeroomTeacherId !== null && ($teaching['teacher']['id'] ?? null) === $homeroomTeacherId;
                        @endphp
                        <li wire:key="guru-{{ $teaching['id'] }}"
                            class="grid grid-cols-[44px_minmax(0,1fr)] items-center gap-x-3.5 gap-y-1 border-t border-rule px-3 py-3 first:border-t-0 sm:grid-cols-[48px_minmax(0,1fr)_auto] sm:px-4">
                            @if (filled($courseCode))
                                <span class="min-w-0">
                                    <x-ui.tag code aria-hidden="true">{{ $courseCode }}</x-ui.tag>
                                </span>
                            @else
                                <span aria-hidden="true"></span>
                            @endif

                            <div class="min-w-0">
                                <h3 class="m-0 text-body font-semibold leading-snug [overflow-wrap:anywhere]">{{ $courseName ?? 'Mata pelajaran tanpa nama' }}</h3>
                                <div class="mt-1 flex min-w-0 items-center gap-2 text-meta text-ink-2">
                                    <x-ui.avatar :name="$teacherName ?? ''" size="sm" />
                                    <span class="min-w-0 [overflow-wrap:anywhere]"><span class="sr-only">Guru: </span>{{ $teacherName ?? 'Guru belum ditentukan' }}</span>
                                </div>
                            </div>

                            <div class="col-start-2 flex flex-wrap gap-1.5 justify-self-start sm:col-start-auto sm:justify-self-end">
                                @if ($isHomeroomTeacher)
                                    <x-ui.tag status="ok">Wali kelas</x-ui.tag>
                                @endif
                                @if ($periodCount > 0)
                                    <x-ui.tag>{{ $periodCount }} jam pelajaran/minggu</x-ui.tag>
                                @else
                                    <x-ui.tag>Jadwal belum ada</x-ui.tag>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($teacherCount > 0)
                <x-slot:footer>
                    <span>{{ $teacherCount }} guru mengajar di kelas ini.</span>
                </x-slot:footer>
            @endif
        </x-ui.card>

        <x-ui.card id="siswa" :title="'Daftar siswa ('.$students->count().')'" :level="2" flush>
            <x-ui.table :caption="'Daftar siswa '.$className" min-width="360px" :framed="false">
                <x-slot:head>
                    <th scope="col" class="w-12 text-right">No</th>
                    <th scope="col">Nama</th>
                    <th scope="col">NIS</th>
                    <th scope="col"><abbr title="Laki-laki atau perempuan" class="no-underline">L/P</abbr></th>
                </x-slot:head>
                @foreach ($students as $student)
                    @php
                        $isCurrentStudent = $currentStudentId !== null && ($student['id'] ?? null) === $currentStudentId;
                        $gender = $student['gender'] ?? null;
                    @endphp
                    <tr wire:key="siswa-{{ $student['id'] }}" @if ($isCurrentStudent) data-selected @endif>
                        <td class="text-right tabular-nums text-ink-2">{{ $loop->iteration }}</td>
                        <th scope="row" class="[overflow-wrap:anywhere]">
                            {{ filled($student['name'] ?? null) ? $student['name'] : 'Nama belum diisi' }}
                            @if ($isCurrentStudent)
                                <span class="ml-1.5 align-middle"><x-ui.tag status="ok">Kamu</x-ui.tag></span>
                            @endif
                        </th>
                        <td class="whitespace-nowrap tabular-nums text-meta text-ink-2">{{ filled($student['nis'] ?? null) ? $student['nis'] : '-' }}</td>
                        <td>
                            @if ($gender === 'Laki-Laki')
                                <span aria-hidden="true">L</span><span class="sr-only">Laki-laki</span>
                            @elseif ($gender === 'Perempuan')
                                <span aria-hidden="true">P</span><span class="sr-only">Perempuan</span>
                            @else
                                <span aria-hidden="true">-</span><span class="sr-only">Belum diisi</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <x-slot:empty>Belum ada siswa di kelas ini.</x-slot:empty>
            </x-ui.table>
        </x-ui.card>
    </div>
</div>
