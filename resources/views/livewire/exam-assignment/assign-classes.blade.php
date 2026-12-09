{{--
    Assign an exam to classes (App\Livewire\ExamAssignment\AssignClasses), B2 "Tinta" on
    components/layouts/staff (set by exam-assignment/index.blade.php).

    Data from the class: $exam (with its course), $teachings of the exam's teacher in the exam's
    course (with classroom), the form fields start_at, end_at, duration and the chosen
    $assignedTeaching ids. Actions kept as they were: toggleAssignedTeaching(id) and assignExam(),
    which now runs from a confirm dialog. The assignment table below is livewire/data-table.

    Both components dispatch `show-toast` with [{ message, type: success | warning | failed }];
    the root turns it into the layout's `toast` event (ok | warn | bad).
--}}
@php
    $chosenTeachings = $teachings->filter(fn ($teaching): bool => in_array($teaching->id, $assignedTeaching));
    $chosenNames = $chosenTeachings->map(fn ($teaching): string => $teaching->classroom?->name ?? '-')->values();
    $courseName = $exam->course?->name ?? 'Mata pelajaran tanpa nama';
@endphp

<div class="grid min-w-0 grid-cols-1 gap-[18px]"
    x-data
    x-on:show-toast.window="const toast = $event.detail?.[0] ?? {}; $dispatch('toast', { type: ({ success: 'ok', warning: 'warn', failed: 'bad' })[toast.type] ?? 'info', message: toast.message ?? '' })">
    <div class="grid min-w-0 gap-2">
        <div>
            <x-ui.link-button :href="route('exams.show', $exam)" variant="ghost" size="sm" icon="arrow-left" class="-ml-3">Detail ujian</x-ui.link-button>
        </div>
        <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">Penugasan Ujian</h1>
            <p class="m-0 min-w-0 text-ink-2 [overflow-wrap:anywhere]">
                <span class="font-semibold text-ink">{{ $exam->title }}</span> · {{ $courseName }}
            </p>
        </div>
    </div>

    <x-ui.card id="buat-penugasan" title="Buat penugasan baru" :level="2">
        <div class="grid min-w-0 gap-5">
            <div class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-3">
                <x-ui.input type="datetime-local" id="start_at" name="start_at" wire:model.live="start_at" label="Mulai" required />
                <x-ui.input type="datetime-local" id="end_at" name="end_at" wire:model.live="end_at" label="Berakhir" required />
                <x-ui.input type="number" id="duration" name="duration" wire:model.live="duration" label="Durasi (menit)"
                    help="Waktu mengerjakan, paling sedikit 5 menit." min="5" inputmode="numeric" required />
            </div>

            <x-ui.field group for="pilih-kelas" label="Kelas" required
                :help="$teachings->isEmpty() ? null : 'Pilih satu kelas atau lebih. Tekan lagi untuk membatalkan.'">
                @if ($teachings->isEmpty())
                    <p class="m-0 text-sm text-ink-2">Anda belum mengajar {{ $courseName }} di kelas mana pun, jadi ujian ini belum bisa ditugaskan.</p>
                @else
                    <ul class="m-0 flex list-none flex-wrap gap-2 p-0">
                        @foreach ($teachings as $teaching)
                            @php
                                $isChosen = in_array($teaching->id, $assignedTeaching);
                            @endphp
                            <li wire:key="kelas-{{ $teaching->id }}">
                                <x-ui.button size="sm" :pressed="$isChosen" :icon="$isChosen ? 'check' : 'plus'"
                                    wire:click="toggleAssignedTeaching({{ $teaching->id }})">Kelas {{ $teaching->classroom?->name ?? '-' }}</x-ui.button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.field>
        </div>

        <x-slot:footer>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="m-0 text-sm text-ink-2" aria-live="polite">
                    @if ($chosenNames->isEmpty())
                        Belum ada kelas yang dipilih.
                    @else
                        {{ $chosenNames->count() }} kelas dipilih: {{ $chosenNames->implode(', ') }}.
                    @endif
                </p>
                <x-ui.button variant="primary" icon="plus" :disabled="$chosenNames->isEmpty()"
                    x-on:click="$dispatch('open-modal', 'buat-penugasan')">Buat penugasan</x-ui.button>
            </div>
        </x-slot:footer>
    </x-ui.card>

    <livewire:data-table :model-id="$exam->id" />

    <x-ui.confirm name="buat-penugasan" title="Buat penugasan ini?" tone="info" confirm-label="Ya, buat" loading-text="Menyimpan..."
        action="$wire.assignExam()">
        Ujian ditugaskan ke {{ $chosenNames->count() }} kelas: {{ $chosenNames->implode(', ') ?: '-' }}.
        Siswa baru melihatnya setelah Anda menerbitkannya di Daftar Penugasan.
    </x-ui.confirm>
</div>
