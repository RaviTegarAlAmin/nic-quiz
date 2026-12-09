{{--
    Student grades (route student.grades.index), B2 "Tinta" on components/layouts/student.

    Data from App\Livewire\Student\Grade\Index: $student, $examsData (every graded attempt of the
    student: id, assignment_id, name, finished_at, course, score) and $currentExamsData (the rows
    after search and sort). Nothing here runs a query of its own.

    The class's names stay as they were: wire:model "query" with search(), wire:model
    "sortCategory" with sortBy(), and "order" entangled for the direction toggle (sent with the
    next sort). The summary counts all graded exams; the table shows the current rows.
    Status follows the score badge: KKM 75, below 60 "Tidak lulus". "Lihat hasil" opens the
    exam's result page (student.exams.result) by the attempt's assignment.
--}}
@php
    $kkm = 75;
    $floor = 60;

    $allScores = collect($examsData)->pluck('score')->filter(fn ($score): bool => is_numeric($score));
    $belowKkm = $allScores->filter(fn ($score): bool => $score < $kkm)->count();
    $formatScore = fn ($score): string => number_format((float) $score, 1, ',', '.');

    $summary = match (true) {
        count($examsData) === 0 => 'Belum ada ujian yang dinilai.',
        $allScores->isEmpty() => count($examsData).' ujian sudah dinilai.',
        default => count($examsData).' ujian sudah dinilai, rata-rata '.$formatScore($allScores->avg()).'.'
            .($belowKkm > 0 ? ' '.$belowKkm.' di bawah KKM '.$kkm.'.' : ' Semua mencapai KKM '.$kkm.'.'),
    };

    // The rows stay filtered until the next search, whatever the field holds now, so the title
    // and count follow the term stored by search() at the end of $searchDescription.
    $isSearching = filled($searchDescription);
    $searchedTerm = $isSearching && preg_match('/"(.*)"$/s', $searchDescription, $termMatch) ? $termMatch[1] : '';
    $rows = collect($currentExamsData ?? []);
@endphp

<div class="grid min-w-0 grid-cols-1 gap-[18px]">
    <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">Nilai ujian</h1>
        <p class="m-0 text-ink-2">{{ $summary }}</p>
    </div>

    @if (count($examsData) === 0)
        <x-ui.empty-state title="Belum ada nilai" :level="2">
            Nilai ujianmu muncul di sini setelah gurumu selesai menilai.
            <x-slot:icon>
                <x-ui.icon name="file-chart-column" size="lg" />
            </x-slot:icon>
        </x-ui.empty-state>
    @else
        <x-ui.card id="cari-nilai" variant="box">
            <div x-data="{ order: $wire.entangle('order') }" class="grid min-w-0 grid-cols-1 gap-x-6 gap-y-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <form wire:submit="search" role="search" aria-label="Cari ujian" class="flex min-w-0 items-end gap-2">
                    <div class="min-w-0 flex-1">
                        <x-ui.input wire:model="query" id="cari-ujian" type="search" label="Cari ujian" placeholder="Nama ujian" />
                    </div>
                    <x-ui.button type="submit" icon="search" class="h-10" wire:target="search" wire:loading.attr="disabled" wire:loading.class="is-loading">Cari</x-ui.button>
                </form>

                <form wire:submit="sortBy" class="flex min-w-0 flex-wrap items-end gap-2">
                    <div class="w-full min-w-0 sm:w-auto sm:flex-1">
                        <x-ui.select wire:model="sortCategory" id="urutkan-nilai" label="Urutkan berdasarkan" :options="[
                            'finished_at' => 'Waktu selesai',
                            'course' => 'Mata pelajaran',
                            'name' => 'Nama ujian',
                            'score' => 'Nilai',
                        ]" />
                    </div>
                    <x-ui.button class="h-10" x-on:click="order = order === 'asc' ? 'desc' : 'asc'">
                        <x-ui.icon name="chevron-down" size="sm" class="transition-transform motion-reduce:transition-none" x-bind:class="order === 'asc' && 'rotate-180'" />
                        <span class="sr-only">Arah urutan: </span><span x-text="order === 'asc' ? 'Naik' : 'Turun'">{{ $order === 'asc' ? 'Naik' : 'Turun' }}</span>
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary" class="h-10" wire:target="sortBy" wire:loading.attr="disabled" wire:loading.class="is-loading">Urutkan</x-ui.button>
                </form>
            </div>
        </x-ui.card>

        <x-ui.card id="daftar-nilai" :title="$isSearching ? 'Hasil pencarian' : 'Semua nilai'" :level="2" flush>
            <x-slot:actions>
                <p class="m-0 text-meta text-ink-2" role="status">{{ $rows->count() }} ujian{{ $isSearching ? ' cocok dengan "'.$searchedTerm.'"' : '' }}</p>
            </x-slot:actions>

            <x-ui.table caption="Nilai ujian {{ $student->name }}" min-width="720px" :framed="false"
                wire:target="search,sortBy" wire:loading.class="is-loading" wire:loading.attr="aria-busy">
                <x-slot:head>
                    <th scope="col">Nama ujian</th>
                    <th scope="col" class="text-right">Nilai</th>
                    <th scope="col">Status</th>
                    <th scope="col">Mata pelajaran</th>
                    <th scope="col">Waktu selesai</th>
                    <th scope="col"><span class="sr-only">Hasil</span></th>
                </x-slot:head>

                @foreach ($rows as $exam)
                    @php
                        $title = filled($exam['name'] ?? null) ? $exam['name'] : 'Ujian tanpa judul';
                        $finishedAt = filled($exam['finished_at'] ?? null) ? \Illuminate\Support\Carbon::parse($exam['finished_at'])->locale('id') : null;
                        $hasScore = is_numeric($exam['score'] ?? null);
                        [$statusLevel, $statusText] = match (true) {
                            ! $hasScore => ['none', 'Menunggu'],
                            $exam['score'] >= $kkm => ['ok', 'Lulus'],
                            $exam['score'] >= $floor => ['warn', 'Remedial'],
                            default => ['bad', 'Tidak lulus'],
                        };
                    @endphp
                    <tr wire:key="nilai-{{ $exam['assignment_id'] ?? $exam['id'] }}">
                        <th scope="row" class="min-w-[10rem] max-w-[20rem] [overflow-wrap:anywhere]">{{ $title }}</th>
                        <td class="text-right">
                            <x-ui.score-badge :score="$hasScore ? $exam['score'] : null" :kkm="$kkm" :floor="$floor" />
                        </td>
                        <td class="whitespace-nowrap"><x-ui.tag :status="$statusLevel">{{ $statusText }}</x-ui.tag></td>
                        <td>{{ filled($exam['course'] ?? null) ? $exam['course'] : '-' }}</td>
                        <td class="whitespace-nowrap tabular-nums">
                            @if ($finishedAt)
                                <time datetime="{{ $finishedAt->toIso8601String() }}">{{ $finishedAt->translatedFormat('j M Y, H.i') }}</time>
                            @else
                                <span class="text-ink-2">-</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if (filled($exam['assignment_id'] ?? null))
                                <x-ui.link-button :href="route('student.exams.result', ['assignment' => $exam['assignment_id']])" size="sm" icon-end="arrow-right">
                                    Lihat hasil<span class="sr-only"> ujian {{ $title }}</span>
                                </x-ui.link-button>
                            @endif
                        </td>
                    </tr>
                @endforeach

                <x-slot:empty>
                    Tidak ada ujian yang cocok dengan "{{ $searchedTerm }}". Coba kata lain, atau kosongkan kolom pencarian lalu tekan Cari.
                </x-slot:empty>
            </x-ui.table>
        </x-ui.card>
    @endif
</div>
