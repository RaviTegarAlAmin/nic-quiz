{{--
    Left panel of the admin classrooms page (App\Livewire\Admin\Classroom\IndexLeftPanel), B2 "Tinta".

    Data from the class: $classrooms as [grade => [['id', 'name', 'teacher_id', 'homeroom_teacher',
    'capacity', 'total_students', 'occupancy'], ...]] and the form fields name, grade, capacity.
    Actions kept as they were: createClassroom() and the browser event classroom-selected
    { classroomId } that the right panel listens to.

    The class dispatches `show-toast` with [{ message, type: success | failed }] (the right panel
    does too); the root turns it into the layout's `toast` event (ok | bad). A show-toast with the
    same type and message as the previous one within 1s is dropped: on delete both DeleteClassroom
    and the right panel send "Kelas Berhasil Dihapus".
--}}
@php
    $classroomCount = collect($classrooms)->flatten(1)->count();
    $gradeOptions = collect([7, 8, 9])
        ->merge(array_keys($classrooms ?? []))
        ->unique()
        ->sort()
        ->mapWithKeys(fn ($gradeLevel): array => [$gradeLevel => 'Kelas '.$gradeLevel])
        ->all();
@endphp

<div class="flex h-full min-h-0 min-w-0 flex-col gap-3"
    x-data="{ formOpen: false, selectedClassroom: null, lastToast: null }"
    x-on:show-toast.window="const toast = $event.detail?.[0] ?? {}; const relayed = { type: ({ success: 'ok', warning: 'warn', failed: 'bad' })[toast.type] ?? 'info', message: toast.message ?? '' }; const now = Date.now(); const isRepeat = lastToast !== null && lastToast.type === relayed.type && lastToast.message === relayed.message && now - lastToast.at < 1000; if (! isRepeat) { lastToast = { ...relayed, at: now }; $dispatch('toast', relayed) }">

    <div class="flex-shrink-0">
        <x-ui.button variant="primary" icon="plus" block
            aria-controls="buat-kelas-form" x-bind:aria-expanded="formOpen ? 'true' : 'false'"
            x-on:click="formOpen = !formOpen; if (formOpen) $nextTick(() => $refs.newClassroomName.focus())">
            Buat kelas baru
        </x-ui.button>

        <div id="buat-kelas-form" x-show="formOpen" x-cloak class="mt-3">
            <x-ui.card title="Kelas baru" variant="box" :level="2">
                <form wire:submit="createClassroom" class="grid min-w-0 gap-3" novalidate>
                    <x-ui.input id="kelas-baru-nama" name="name" wire:model="name" label="Nama kelas"
                        placeholder="Contoh: 9D" maxlength="50" autocomplete="off" x-ref="newClassroomName" required />
                    <x-ui.select id="kelas-baru-tingkat" name="grade" wire:model="grade" label="Tingkat"
                        placeholder="Pilih tingkat" :options="$gradeOptions" required />
                    <x-ui.input id="kelas-baru-kapasitas" name="capacity" type="number" wire:model="capacity"
                        label="Kapasitas" help="Jumlah siswa paling banyak." min="1" inputmode="numeric" required />
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="submit" variant="primary" icon="plus" loading-text="Menyimpan..."
                            wire:target="createClassroom" wire:loading.attr="disabled" wire:loading.class="is-loading">
                            Tambah kelas
                        </x-ui.button>
                        <x-ui.button variant="ghost" x-on:click="formOpen = false">Tutup</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>

    <section aria-labelledby="daftar-kelas-judul" class="flex min-h-0 min-w-0 flex-col gap-2 md:flex-1">
        <div class="flex flex-shrink-0 items-baseline justify-between gap-2">
            <h2 id="daftar-kelas-judul" class="m-0 text-lg font-bold leading-tight [font-stretch:85%]">Daftar Kelas</h2>
            <span class="text-meta text-ink-2">{{ $classroomCount }} kelas</span>
        </div>

        @if ($classroomCount === 0)
            <x-ui.empty-state title="Belum ada kelas" :level="3">
                Buat kelas baru dengan tombol di atas.
            </x-ui.empty-state>
        @else
            <div class="grid max-h-[22rem] min-h-0 content-start gap-3 overflow-y-auto pb-1 pr-1 md:max-h-none md:flex-1">
                @foreach ($classrooms as $gradeLevel => $classroomGroup)
                    <div class="grid min-w-0 gap-2" wire:key="tingkat-{{ $gradeLevel }}">
                        <h3 class="m-0 text-meta font-semibold uppercase tracking-[.04em] text-ink-2">Kelas {{ $gradeLevel }}</h3>
                        <ul class="m-0 grid list-none gap-2 p-0">
                            @foreach ($classroomGroup as $classroom)
                                @php
                                    $occupancy = (int) ($classroom['occupancy'] ?? 0);
                                @endphp
                                <li wire:key="kelas-{{ $classroom['id'] }}"
                                    class="relative grid min-w-0 gap-2 rounded-ui border-line-thin border-ink bg-sheet px-3 py-2.5 text-ink transition-[box-shadow,background-color,border-color] duration-100 ease-out hover:bg-head motion-reduce:transition-none has-[button[aria-pressed=true]]:border-indigo has-[button[aria-pressed=true]]:bg-tint has-[button[aria-pressed=true]]:shadow-[2px_2px_0_var(--indigo)] has-[button:focus-visible]:outline has-[button:focus-visible]:outline-2 has-[button:focus-visible]:outline-offset-2 has-[button:focus-visible]:outline-indigo">
                                    <button type="button"
                                        class="grid w-full min-w-0 cursor-pointer gap-1 bg-transparent p-0 text-left text-ink focus:outline-none after:absolute after:inset-0 after:content-['']"
                                        x-bind:aria-pressed="selectedClassroom === {{ $classroom['id'] }} ? 'true' : 'false'"
                                        x-on:click="selectedClassroom = {{ $classroom['id'] }}; $dispatch('classroom-selected', { classroomId: {{ $classroom['id'] }} })">
                                        <span class="flex min-w-0 items-baseline justify-between gap-2">
                                            <span class="min-w-0 truncate font-semibold">{{ $classroom['name'] }}</span>
                                            <span class="shrink-0 text-meta text-ink-2">{{ $classroom['total_students'] ?? 0 }}/{{ $classroom['capacity'] ?? 0 }} siswa</span>
                                        </span>
                                        <span class="min-w-0 truncate text-meta text-ink-2">
                                            Wali kelas:
                                            @if (filled($classroom['homeroom_teacher'] ?? null))
                                                <span class="font-semibold text-ink">{{ $classroom['homeroom_teacher'] }}</span>
                                            @else
                                                <span class="italic">Belum ditentukan</span>
                                            @endif
                                        </span>
                                    </button>
                                    <div class="pointer-events-none flex min-w-0 items-center gap-2">
                                        <x-ui.progress size="sm" :value="$occupancy" :label="'Keterisian kelas '.$classroom['name']" />
                                        <span class="w-10 shrink-0 text-right text-meta text-ink-2" aria-hidden="true">{{ $occupancy }}%</span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
