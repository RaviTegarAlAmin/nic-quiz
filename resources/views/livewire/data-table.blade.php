{{--
    Assignment table of one exam (App\Livewire\DataTable, used only by
    livewire/exam-assignment/assign-classes), B2 "Tinta".

    Data from the class: $model, the exam's assignments (with teaching.classroom), newest first.
    Actions kept as they were: changeStatus(id, status), publishExam(id) and delete(id). Publishing,
    withdrawing and deleting each ask first in one shared x-ui.confirm; the row's button puts the
    assignment in `chosen` before it opens the dialog (F-26, F-33).
--}}
@php
    $statusLabels = [
        'not_started' => ['label' => 'Belum Mulai', 'tone' => 'none'],
        'ongoing' => ['label' => 'Berjalan', 'tone' => 'ok'],
        'on_hold' => ['label' => 'Ditunda', 'tone' => 'warn'],
        'finished' => ['label' => 'Selesai', 'tone' => 'none'],
    ];
    $formatDate = fn ($date): array => $date
        ? [\Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('D, j M Y'), \Illuminate\Support\Carbon::parse($date)->format('H:i')]
        : ['-', ''];
@endphp

<div class="grid min-w-0 gap-3" x-data="{ chosen: { id: null, kelas: '' } }">
    <x-ui.card id="daftar-penugasan" title="Daftar Penugasan" :level="2" flush>
        <x-slot:actions>
            <span class="text-sm text-ink-2">{{ $model->count() }} penugasan</span>
        </x-slot:actions>

        @if ($model->isEmpty())
            <x-ui.empty-state title="Belum ada penugasan" :level="3" compact>
                Pilih kelas di atas, isi waktunya, lalu buat penugasan.
                <x-slot:icon>
                    <x-ui.icon name="calendar" size="lg" />
                </x-slot:icon>
            </x-ui.empty-state>
        @else
            <x-ui.table caption="Daftar penugasan ujian ini per kelas" min-width="1080px" :framed="false"
                wire:loading.class="is-loading" wire:target="changeStatus, publishExam, delete">
                <x-slot:head>
                    <th scope="col">Kelas</th>
                    <th scope="col">Mulai</th>
                    <th scope="col">Berakhir</th>
                    <th scope="col" class="text-right">Durasi</th>
                    <th scope="col">Status</th>
                    <th scope="col">Terbit</th>
                    <th scope="col">Jalannya ujian</th>
                    <th scope="col">Penugasan</th>
                </x-slot:head>

                @foreach ($model as $data)
                    @php
                        $className = $data->teaching?->classroom?->name ?? '-';
                        $status = $statusLabels[$data->status] ?? ['label' => 'Status tidak dikenal', 'tone' => 'bad'];
                        [$startDate, $startTime] = $formatDate($data->start_at);
                        [$endDate, $endTime] = $formatDate($data->end_at);
                        $chooseExpression = 'chosen = { id: '.$data->id.', kelas: '.\Illuminate\Support\Js::from($className).' }';
                    @endphp
                    <tr wire:key="penugasan-{{ $data->id }}">
                        <th scope="row" class="whitespace-nowrap">Kelas {{ $className }}</th>
                        <td class="whitespace-nowrap">
                            <span class="block">{{ $startDate }}</span>
                            <span class="block tabular-nums text-meta text-ink-2">{{ $startTime }}</span>
                        </td>
                        <td class="whitespace-nowrap">
                            <span class="block">{{ $endDate }}</span>
                            <span class="block tabular-nums text-meta text-ink-2">{{ $endTime }}</span>
                        </td>
                        <td class="whitespace-nowrap text-right tabular-nums">{{ $data->duration }} menit</td>
                        <td><x-ui.tag :status="$status['tone']">{{ $status['label'] }}</x-ui.tag></td>
                        <td>
                            @if ($data->published)
                                <x-ui.tag status="ok">Terbit</x-ui.tag>
                            @else
                                <x-ui.tag>Belum terbit</x-ui.tag>
                            @endif
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                @if ($data->status == 'ongoing')
                                    <x-ui.button size="sm" icon="pause" wire:click="changeStatus({{ $data->id }}, 'on_hold')">Tunda<span class="sr-only"> ujian kelas {{ $className }}</span></x-ui.button>
                                @else
                                    <x-ui.button size="sm" icon="play" wire:click="changeStatus({{ $data->id }}, 'ongoing')">Jalankan<span class="sr-only"> ujian kelas {{ $className }}</span></x-ui.button>
                                @endif
                                <x-ui.button size="sm" icon="x" wire:click="changeStatus({{ $data->id }}, 'finished')">Hentikan<span class="sr-only"> ujian kelas {{ $className }}</span></x-ui.button>
                            </div>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                @if ($data->published)
                                    <x-ui.button size="sm" icon="rotate-ccw"
                                        x-on:click="{{ $chooseExpression }}; $dispatch('open-modal', 'tarik-penugasan')">Tarik<span class="sr-only"> ujian dari kelas {{ $className }}</span></x-ui.button>
                                @else
                                    <x-ui.button size="sm" variant="primary" icon="send"
                                        x-on:click="{{ $chooseExpression }}; $dispatch('open-modal', 'terbitkan-penugasan')">Terbitkan<span class="sr-only"> ujian ke kelas {{ $className }}</span></x-ui.button>
                                @endif
                                <x-ui.button size="sm" icon="trash-2"
                                    x-on:click="{{ $chooseExpression }}; $dispatch('open-modal', 'hapus-penugasan')">Hapus<span class="sr-only"> penugasan kelas {{ $className }}</span></x-ui.button>
                            </div>
                        </td>
                    </tr>
                @endforeach

            </x-ui.table>
        @endif
    </x-ui.card>

    <x-ui.confirm name="terbitkan-penugasan" title="Terbitkan ujian ke kelas ini?" tone="info" confirm-label="Ya, terbitkan"
        action="$wire.publishExam(chosen.id)">
        Siswa kelas <strong x-text="chosen.kelas"></strong> akan melihat ujian ini di daftar ujian mereka.
    </x-ui.confirm>

    <x-ui.confirm name="tarik-penugasan" title="Tarik ujian dari kelas ini?" confirm-label="Ya, tarik"
        action="$wire.publishExam(chosen.id)">
        Siswa kelas <strong x-text="chosen.kelas"></strong> tidak lagi melihat ujian ini sampai Anda menerbitkannya lagi.
    </x-ui.confirm>

    <x-ui.confirm name="hapus-penugasan" title="Hapus penugasan ini?" tone="bad" confirm-label="Ya, hapus penugasan"
        loading-text="Menghapus..." action="$wire.delete(chosen.id)">
        Penugasan untuk kelas <strong x-text="chosen.kelas"></strong> dihapus, beserta pengerjaan siswa kelas itu.
        Ujian dan soalnya tetap ada.
    </x-ui.confirm>
</div>
