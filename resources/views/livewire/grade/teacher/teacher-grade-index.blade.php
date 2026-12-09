{{--
    Grades of one exam (App\Livewire\Grade\Teacher\TeacherGradeIndex), B2 "Tinta" on
    components/layouts/staff (set by grade/teacher/index.blade.php).

    Data from the class: $exam (with questions) and $examAssignments of the exam (with
    teaching.classroom, examTakers.student.classroom and examTakers.grade); after
    changeCurrentAssignment(id): $currentAssignment. Actions kept as they were:
    changeCurrentAssignment(id) and correction(id), which scores every attempt of the chosen class.
    The only query of the view is the old one per row: the number of answered questions.

    Rule 10: the route has no owner check and the old view showed every assignment, attempt and
    score of the exam; this one shows the same, nothing more.
--}}
@php
    $statusLabels = [
        'not_started' => ['label' => 'Belum Mulai', 'tone' => 'none'],
        'ongoing' => ['label' => 'Berjalan', 'tone' => 'ok'],
        'on_hold' => ['label' => 'Ditunda', 'tone' => 'warn'],
        'finished' => ['label' => 'Selesai', 'tone' => 'none'],
    ];
    $formatDay = fn ($date): string => $date ? \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('j M Y') : '-';
    $formatDateTime = fn ($date): array => $date
        ? [\Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('D, j M Y'), \Illuminate\Support\Carbon::parse($date)->format('H.i')]
        : ['-', ''];
    $scoreOf = fn ($examTaker): ?float => is_numeric($examTaker->grade?->exam_score) ? (float) $examTaker->grade->exam_score : null;

    $examTitle = filled($exam->title) ? $exam->title : 'Ujian tanpa judul';
    $questionCount = $exam->questions->count();
    $currentAssignmentId = $currentAssignment?->id;
    $examTakers = $currentAssignment ? $currentAssignment->examTakers : collect();
    $gradedCount = $examTakers->filter(fn ($examTaker) => $scoreOf($examTaker) !== null)->count();
    $currentClassName = $currentAssignment?->teaching?->classroom?->name ?? '-';
@endphp

<div class="grid min-w-0 grid-cols-1 gap-[18px]">
    <div class="grid min-w-0 gap-2">
        <div>
            <x-ui.link-button :href="route('exams')" size="sm" variant="ghost" icon="arrow-left" class="-ml-3">Daftar ujian</x-ui.link-button>
        </div>
        <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h1 class="m-0 min-w-0 text-title font-bold leading-tight [overflow-wrap:anywhere] [font-stretch:85%]">Penilaian {{ $examTitle }}</h1>
            <p class="m-0 text-ink-2">
                @if ($examAssignments->isEmpty())
                    Belum ditugaskan ke kelas mana pun.
                @else
                    {{ $examAssignments->count() }} kelas · pilih satu untuk melihat peserta dan nilainya.
                @endif
            </p>
        </div>
    </div>

    @if ($examAssignments->isEmpty())
        <x-ui.empty-state title="Belum ada kelas yang mengerjakan ujian ini" :level="2">
            Peserta dan nilainya muncul di sini setelah ujian ditugaskan ke kelas dan siswa mengerjakannya.
            <x-slot:icon>
                <x-ui.icon name="file-chart-column" size="lg" />
            </x-slot:icon>
        </x-ui.empty-state>
    @else
        <section aria-labelledby="daftar-kelas-judul" class="grid min-w-0 gap-3">
            <h2 id="daftar-kelas-judul" class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">Daftar Kelas</h2>
            <ul class="m-0 grid list-none grid-cols-1 gap-3 p-0 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($examAssignments as $assignment)
                    @php
                        $isCurrent = $currentAssignmentId === $assignment->id;
                        $status = $statusLabels[$assignment->status] ?? ['label' => 'Status tidak dikenal', 'tone' => 'bad'];
                    @endphp
                    <li wire:key="penugasan-{{ $assignment->id }}" class="min-w-0">
                        <button type="button" wire:click="changeCurrentAssignment({{ $assignment->id }})"
                            aria-pressed="{{ $isCurrent ? 'true' : 'false' }}"
                            aria-controls="peserta-terpilih"
                            @class([
                                'grid w-full min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-3.5 rounded-ui border-ink px-4 py-3.5 text-left text-ink transition-[background-color,box-shadow]',
                                'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo',
                                'border-line bg-tint shadow-offset' => $isCurrent,
                                'border-line-thin bg-sheet hover:bg-head' => ! $isCurrent,
                            ])>
                            <span class="grid min-w-0 gap-1">
                                <span class="flex min-w-0 flex-wrap items-center gap-2">
                                    <span class="text-lead font-bold leading-tight [font-stretch:85%] [overflow-wrap:anywhere]">Kelas {{ $assignment->teaching?->classroom?->name ?? '-' }}</span>
                                    <x-ui.tag :status="$status['tone']">{{ $status['label'] }}</x-ui.tag>
                                </span>
                                <span class="text-meta text-ink-2">{{ $formatDay($assignment->start_at) }} – {{ $formatDay($assignment->end_at) }} · {{ $assignment->duration }} menit</span>
                                <span class="text-meta text-ink-2">{{ $assignment->examTakers->count() }} peserta</span>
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

        <div id="peserta-terpilih" class="grid min-w-0 gap-[18px]"
            wire:loading.attr="aria-busy" wire:target="changeCurrentAssignment">
            <div wire:loading.grid wire:target="changeCurrentAssignment" class="gap-3">
                <x-ui.skeleton variant="block" class="h-24" label="Memuat peserta ujian" />
                <x-ui.skeleton variant="block" class="h-48" />
            </div>

            @if ($currentAssignment)
                @php
                    [$startDate, $startTime] = $formatDateTime($currentAssignment->start_at);
                    [$endDate, $endTime] = $formatDateTime($currentAssignment->end_at);
                @endphp
                <div class="grid min-w-0 gap-[18px]" wire:loading.remove wire:target="changeCurrentAssignment">
                    <div class="grid min-w-0 gap-1">
                        <h2 class="m-0 text-2xl font-bold leading-tight [font-stretch:85%] [overflow-wrap:anywhere]">Kelas {{ $currentClassName }}</h2>
                        <p class="m-0 text-ink-2">Mulai {{ $startDate }} {{ $startTime }} · Berakhir {{ $endDate }} {{ $endTime }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink sm:grid-cols-3 max-sm:[&>:last-child:nth-child(odd)]:col-span-2">
                        <x-ui.stat :value="$examTakers->count()" label="Peserta" hint="siswa yang mulai mengerjakan" />
                        <x-ui.stat :value="$gradedCount" label="Sudah dinilai" hint="punya nilai akhir" />
                        <x-ui.stat :value="$examTakers->count() - $gradedCount" label="Belum dinilai" hint="menunggu penilaian" />
                    </div>

                    <x-ui.card id="peserta-ujian" title="Peserta Ujian" :level="3" flush>
                        <x-slot:actions>
                            <x-ui.button variant="primary" size="sm" icon="list-checks"
                                wire:click="correction({{ $currentAssignment->id }})" wire:target="correction"
                                wire:loading.attr="disabled" wire:loading.class="is-loading">Nilai Ujian<span class="sr-only"> kelas {{ $currentClassName }}</span></x-ui.button>
                        </x-slot:actions>

                        <p class="m-0 border-b border-rule-soft px-4 py-3 text-sm text-ink-2">
                            <strong class="font-semibold text-ink">Nilai Ujian</strong> menilai jawaban pilihan ganda dan esai semua peserta kelas ini dan menghitung ulang nilai akhirnya.
                            Buka <strong class="font-semibold text-ink">Koreksi</strong> untuk melihat jawaban dan nilai satu siswa.
                        </p>

                        <x-ui.table :caption="'Peserta ujian kelas '.$currentClassName" min-width="900px" :framed="false"
                            wire:loading.class="is-loading" wire:target="correction">
                            <x-slot:head>
                                <th scope="col">Nama</th>
                                <th scope="col">Mulai</th>
                                <th scope="col">Selesai</th>
                                <th scope="col" class="text-right">Soal terisi</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-right">Nilai</th>
                                <th scope="col"><span class="sr-only">Koreksi</span></th>
                            </x-slot:head>

                            @foreach ($examTakers as $examTaker)
                                @php
                                    $studentName = filled($examTaker->student?->name) ? $examTaker->student->name : 'Nama belum diisi';
                                    [$takerStartDate, $takerStartTime] = $formatDateTime($examTaker->start_at);
                                    [$takerEndDate, $takerEndTime] = $formatDateTime($examTaker->finished_at);
                                    $attemptStatus = match (true) {
                                        $examTaker->status !== 'ongoing' => ['label' => 'Selesai', 'tone' => 'ok'],
                                        $currentAssignment->status === 'finished' => ['label' => 'Tidak dikirim', 'tone' => 'warn'],
                                        default => ['label' => 'Mengerjakan', 'tone' => 'none'],
                                    };
                                @endphp
                                <tr wire:key="peserta-{{ $examTaker->id }}">
                                    <th scope="row" class="[overflow-wrap:anywhere]">
                                        <span class="block">{{ $studentName }}</span>
                                        @if (filled($examTaker->student?->nis))
                                            <span class="block text-meta font-normal tabular-nums text-ink-2">NIS {{ $examTaker->student->nis }}</span>
                                        @endif
                                    </th>
                                    <td class="whitespace-nowrap">
                                        <span class="block">{{ $takerStartDate }}</span>
                                        <span class="block tabular-nums text-meta text-ink-2">{{ $takerStartTime }}</span>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <span class="block">{{ $takerEndDate }}</span>
                                        <span class="block tabular-nums text-meta text-ink-2">{{ $takerEndTime }}</span>
                                    </td>
                                    <td class="whitespace-nowrap text-right tabular-nums">{{ $examTaker->filledAnswers()->count() }} dari {{ $questionCount }}</td>
                                    <td><x-ui.tag :status="$attemptStatus['tone']">{{ $attemptStatus['label'] }}</x-ui.tag></td>
                                    <td class="text-right"><x-ui.score-badge :score="$scoreOf($examTaker)" /></td>
                                    <td class="text-right">
                                        <x-ui.link-button size="sm" icon="square-pen"
                                            :href="route('teacher.exams.grade.correction', [$exam, $currentAssignment]).'?examTakerId='.$examTaker->id">Koreksi<span class="sr-only"> jawaban {{ $studentName }}</span></x-ui.link-button>
                                    </td>
                                </tr>
                            @endforeach

                            <x-slot:empty>Belum ada siswa kelas {{ $currentClassName }} yang mengerjakan ujian ini.</x-slot:empty>
                        </x-ui.table>
                    </x-ui.card>
                </div>
            @else
                <div wire:loading.remove wire:target="changeCurrentAssignment">
                    <x-ui.empty-state title="Pilih satu kelas" :level="2">
                        Peserta ujian kelas itu, jumlah yang sudah dinilai dan nilai tiap siswa muncul di sini.
                        <x-slot:icon>
                            <x-ui.icon name="users" size="lg" />
                        </x-slot:icon>
                    </x-ui.empty-state>
                </div>
            @endif
        </div>
    @endif
</div>
