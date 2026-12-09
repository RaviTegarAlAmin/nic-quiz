{{--
    Teacher classrooms (App\Livewire\Classroom\Teacher\ClassroomIndex), B2 "Tinta" on
    components/layouts/staff (set by classroom/teacher/classroom.blade.php).

    Data from the class: $teachings of the teacher (with classroom and course); after
    changeCurrentTeaching(id): $currentTeaching, $currentClassroom, $currentStudents of that class
    (ordered by name) and $examAssignments of that teaching. Nothing here runs a query of its own.

    The old cards had "Jadwal :" and "Kode :" with nothing behind them: the schedule is not
    loaded, so it is left out; the code shown is the subject code the course already has.
--}}
@php
    $currentTeachingId = $currentTeaching?->id;
    $students = collect($currentStudents ?? []);
    $assignmentCount = collect($examAssignments ?? [])->count();
    $femaleCount = $students->where('gender', 'Perempuan')->count();
    $maleCount = $students->where('gender', 'Laki-Laki')->count();
    $currentLabel = $currentClassroom ? 'Kelas '.$currentClassroom->name.' · '.($currentTeaching?->course?->name ?? 'Mata pelajaran tanpa nama') : null;
@endphp

<div class="grid min-w-0 grid-cols-1 gap-[18px]">
    <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">Kelas</h1>
        <p class="m-0 text-ink-2">
            @if ($teachings->isEmpty())
                Belum ada pengajaran.
            @else
                {{ $teachings->count() }} pengajaran · pilih satu untuk melihat siswanya.
            @endif
        </p>
    </div>

    @if ($teachings->isEmpty())
        <x-ui.empty-state title="Belum ada kelas yang Anda ajar" :level="2">
            Kelas dan mata pelajaran Anda muncul di sini setelah admin sekolah mengatur pengajaran Anda.
            <x-slot:icon>
                <x-ui.icon name="school" size="lg" />
            </x-slot:icon>
        </x-ui.empty-state>
    @else
        <section aria-labelledby="pengajaran-judul" class="grid min-w-0 gap-3">
            <h2 id="pengajaran-judul" class="sr-only">Pengajaran</h2>
            <ul class="m-0 grid list-none grid-cols-1 gap-3 p-0 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($teachings as $teaching)
                    @php
                        $isCurrent = $currentTeachingId === $teaching->id;
                        $courseCode = $teaching->course?->code;
                    @endphp
                    <li wire:key="pengajaran-{{ $teaching->id }}" class="min-w-0">
                        <button type="button" wire:click="changeCurrentTeaching({{ $teaching->id }})"
                            aria-pressed="{{ $isCurrent ? 'true' : 'false' }}"
                            aria-controls="kelas-terpilih"
                            @class([
                                'grid w-full min-w-0 grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3.5 rounded-ui border-ink px-4 py-3.5 text-left text-ink transition-[background-color,box-shadow]',
                                'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo',
                                'border-line bg-tint shadow-offset' => $isCurrent,
                                'border-line-thin bg-sheet hover:bg-head' => ! $isCurrent,
                            ])>
                            @if (filled($courseCode))
                                <x-ui.tag code aria-hidden="true">{{ $courseCode }}</x-ui.tag>
                            @else
                                <span aria-hidden="true"></span>
                            @endif
                            <span class="grid min-w-0">
                                <span class="text-lead font-bold leading-tight [font-stretch:85%] [overflow-wrap:anywhere]">Kelas {{ $teaching->classroom?->name ?? '-' }}</span>
                                <span class="text-meta text-ink-2 [overflow-wrap:anywhere]">{{ $teaching->course?->name ?? 'Mata pelajaran tanpa nama' }}</span>
                            </span>
                            <span aria-hidden="true" @class([
                                'grid size-7 place-items-center rounded-full border-line-thin',
                                'border-ink bg-ink text-sheet' => $isCurrent,
                                'border-rule text-transparent' => ! $isCurrent,
                            ])>
                                <x-ui.icon name="check" size="sm" />
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>

        <div id="kelas-terpilih" class="grid min-w-0 gap-[18px]"
            wire:loading.attr="aria-busy" wire:target="changeCurrentTeaching">
            @if ($currentClassroom)
                <h2 class="m-0 text-2xl font-bold leading-tight [font-stretch:85%] [overflow-wrap:anywhere]">{{ $currentLabel }}</h2>

                <div class="grid grid-cols-1 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink sm:grid-cols-2"
                    wire:loading.class="opacity-50" wire:target="changeCurrentTeaching">
                    <x-ui.stat :value="$students->count()" label="Siswa" :hint="$maleCount.' laki-laki · '.$femaleCount.' perempuan'" />
                    <x-ui.stat :value="$assignmentCount" label="Ujian" hint="ditugaskan di pengajaran ini" />
                </div>

                <x-ui.card id="daftar-siswa" :title="'Daftar siswa ('.$students->count().')'" :level="3" flush>
                    <x-ui.table :caption="'Daftar siswa kelas '.$currentClassroom->name" min-width="760px" :framed="false"
                        wire:loading.class="is-loading" wire:target="changeCurrentTeaching">
                        <x-slot:head>
                            <th scope="col" class="w-12 text-right">No</th>
                            <th scope="col">Nama</th>
                            <th scope="col">NIS</th>
                            <th scope="col"><abbr title="Laki-laki atau perempuan" class="no-underline">L/P</abbr></th>
                            <th scope="col">Tanggal lahir</th>
                            <th scope="col">Alamat</th>
                        </x-slot:head>
                        @foreach ($students as $student)
                            @php
                                $bornDate = filled($student->born_date) ? \Illuminate\Support\Carbon::parse($student->born_date)->locale('id')->translatedFormat('j F Y') : null;
                            @endphp
                            <tr wire:key="siswa-{{ $student->id }}">
                                <td class="text-right tabular-nums text-ink-2">{{ $loop->iteration }}</td>
                                <th scope="row" class="[overflow-wrap:anywhere]">{{ filled($student->name) ? $student->name : 'Nama belum diisi' }}</th>
                                <td class="whitespace-nowrap tabular-nums text-meta text-ink-2">{{ filled($student->nis) ? $student->nis : '-' }}</td>
                                <td>
                                    @if ($student->gender === 'Laki-Laki')
                                        <span aria-hidden="true">L</span><span class="sr-only">Laki-laki</span>
                                    @elseif ($student->gender === 'Perempuan')
                                        <span aria-hidden="true">P</span><span class="sr-only">Perempuan</span>
                                    @else
                                        <span aria-hidden="true">-</span><span class="sr-only">Belum diisi</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">{{ $bornDate ?? '-' }}</td>
                                <td class="min-w-[220px] text-ink-2 [overflow-wrap:anywhere]">{{ filled($student->address) ? $student->address : '-' }}</td>
                            </tr>
                        @endforeach
                        <x-slot:empty>Belum ada siswa di kelas ini.</x-slot:empty>
                    </x-ui.table>
                </x-ui.card>
            @else
                <div wire:loading.remove wire:target="changeCurrentTeaching">
                    <x-ui.empty-state title="Pilih satu pengajaran" :level="2">
                        Jumlah siswa, ujian yang ditugaskan dan daftar siswa kelasnya muncul di sini.
                        <x-slot:icon>
                            <x-ui.icon name="users" size="lg" />
                        </x-slot:icon>
                    </x-ui.empty-state>
                </div>
                <div wire:loading wire:target="changeCurrentTeaching" class="grid gap-3">
                    <x-ui.skeleton variant="block" class="h-24" label="Memuat data kelas" />
                    <x-ui.skeleton variant="block" class="h-48" />
                </div>
            @endif
        </div>
    @endif
</div>
