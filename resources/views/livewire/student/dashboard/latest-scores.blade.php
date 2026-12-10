{{--
    Student dashboard: the student's five latest attempts (mockup B2 "Nilai terbaru").

    Data from App\Livewire\Student\Dashboard\LatestScores: $latestScores, rows of
    StudentDashboardService::getLatestExamScores() with id, title, name, exam_score and
    finished_at. The query selects both the teacher's and the course's name as "name"; the
    course's comes last and is the one in the row, so it is shown as the subject.
    Status follows the score badge: KKM 75, below 60 "Tidak lulus".
--}}
@php
    $kkm = 75;
    $floor = 60;
@endphp

<div>
    <x-ui.card id="nilai-terbaru" title="Nilai terbaru" :level="2" variant="box" flush>
        <x-slot:actions>
            <x-ui.link-button :href="route('student.grades.index')" size="sm">Lihat semua nilai</x-ui.link-button>
        </x-slot:actions>

        @if (count($latestScores) === 0)
            <x-ui.empty-state title="Belum ada ujian yang kamu kerjakan" compact>
                Nilai ujianmu muncul di sini setelah kamu mengerjakan ujian.
            </x-ui.empty-state>
        @else
            <x-ui.table caption="Lima ujian terakhir yang kamu kerjakan" min-width="640px" :framed="false">
                <x-slot:head>
                    <th scope="col">Nama ujian</th>
                    <th scope="col">Mata pelajaran</th>
                    <th scope="col">Waktu selesai</th>
                    <th scope="col" class="text-right">Nilai</th>
                    <th scope="col">Status</th>
                </x-slot:head>

                @foreach ($latestScores as $score)
                    @php
                        $finishedAt = $score->finished_at ? \Illuminate\Support\Carbon::parse($score->finished_at)->locale('id') : null;
                        $hasScore = is_numeric($score->exam_score);
                        [$statusLevel, $statusText] = match (true) {
                            ! $finishedAt => ['none', 'Belum selesai'],
                            ! $hasScore => ['none', 'Menunggu'],
                            $score->exam_score >= $kkm => ['ok', 'Lulus'],
                            $score->exam_score >= $floor => ['warn', 'Remedial'],
                            default => ['bad', 'Tidak lulus'],
                        };
                    @endphp
                    <tr wire:key="nilai-terbaru-{{ $score->id }}">
                        <th scope="row" class="max-w-[16rem] truncate" title="{{ $score->title }}">{{ $score->title }}</th>
                        <td>{{ $score->name ?? '-' }}</td>
                        <td class="whitespace-nowrap tabular-nums">
                            @if ($finishedAt)
                                <time datetime="{{ $finishedAt->toIso8601String() }}">{{ $finishedAt->translatedFormat('j M Y, H.i') }}</time>
                            @else
                                <span class="text-ink-2">Belum selesai</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <x-ui.score-badge :score="$hasScore ? $score->exam_score : null" :kkm="$kkm" :floor="$floor" :pending="$finishedAt ? 'belum dinilai' : 'belum ada'" />
                        </td>
                        <td><x-ui.tag :status="$statusLevel">{{ $statusText }}</x-ui.tag></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</div>
