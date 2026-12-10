@php
    $overview = $currentClassroomOverview;
    $homeroomTeacherName = $overview['homeroom_teacher_name'] ?? null;
    $totalStudents = (int) ($overview['total_students'] ?? 0);
    $capacity = (int) ($overview['capacity'] ?? 0);
    $subjects = filled($overview['subjects'] ?? null) ? explode(', ', $overview['subjects']) : [];
@endphp

{{--
    Focus follows the forms: opening one moves focus to its first field; closing one (Batal,
    Escape, a save) returns focus to its toggle, unless focus has already moved elsewhere (a tab
    or another class).
--}}
<div class="grid gap-4 py-1"
    x-init="$watch('activeEdit', (openForm, closedForm) => {
        const closedFormHadFocus = closedForm && ($refs['form-' + closedForm]?.contains(document.activeElement) || document.activeElement === document.body);
        $nextTick(() => {
            if (openForm) {
                $refs['form-' + openForm]?.querySelector('input:not([type=hidden]), select, textarea')?.focus();
            } else if (closedFormHadFocus) {
                $refs['toggle-' + closedForm]?.focus();
            }
        });
    })">

    {{-- Homeroom teacher --}}
    <section aria-labelledby="wali-kelas-judul" class="grid gap-3 rounded-ui border-line-thin border-ink bg-head p-3.5">
        <div class="flex flex-wrap items-center gap-3">
            @if (filled($homeroomTeacherName))
                <x-ui.avatar :name="$homeroomTeacherName" size="lg" />
            @else
                <span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-full border-line-thin border-dashed border-ink-2 bg-sheet text-ink-2">
                    <x-ui.icon name="user" />
                </span>
            @endif

            <div class="min-w-[10rem] flex-1">
                <h3 id="wali-kelas-judul" class="m-0 text-meta font-semibold text-ink-2">Wali kelas</h3>
                <p class="m-0 break-words text-lg font-bold leading-tight [font-stretch:85%]">
                    {{ $homeroomTeacherName ?? 'Belum ditentukan' }}
                </p>
                <p class="m-0 text-meta text-ink-2">
                    {{ filled($overview['nip'] ?? null) ? 'NIP '.$overview['nip'] : 'NIP -' }}
                </p>
            </div>

            <div x-show="!activeEdit">
                <x-ui.button size="sm" icon="square-pen" x-on:click="activeEdit = 'homeroom'"
                    aria-controls="form-wali-kelas" x-ref="toggle-homeroom"
                    x-bind:aria-expanded="activeEdit === 'homeroom' ? 'true' : 'false'">
                    {{ filled($homeroomTeacherName) ? 'Ganti Wali Kelas' : 'Atur Wali Kelas' }}
                </x-ui.button>
            </div>
        </div>

        @if ($subjects !== [])
            <div x-show="!activeEdit" class="flex flex-wrap items-center gap-1.5 text-meta text-ink-2">
                <span>Mengampu:</span>
                @foreach ($subjects as $subject)
                    <span class="rounded border-line-thin border-rule bg-sheet px-2 py-0.5 font-semibold text-ink">{{ $subject }}</span>
                @endforeach
            </div>
        @endif

        <div id="form-wali-kelas" x-show="activeEdit === 'homeroom'" x-cloak x-ref="form-homeroom">
            <livewire:admin.classroom.form.edit-homeroom-teacher :classroom="$currentClassroomOverview" :key="'edit-homeroom-' . $currentClassroomOverview['id']" />
        </div>
    </section>

    {{-- Class data and its actions --}}
    <div class="grid gap-3">
        <div x-show="!activeEdit" class="flex flex-wrap items-center justify-between gap-3">
            <dl class="m-0 flex flex-wrap gap-x-5 gap-y-1 text-sm">
                <div class="flex gap-1.5">
                    <dt class="text-ink-2">Tingkat</dt>
                    <dd class="m-0 font-semibold">{{ $overview['grade'] ?? '-' }}</dd>
                </div>
                <div class="flex gap-1.5">
                    <dt class="text-ink-2">Kapasitas</dt>
                    <dd class="m-0 font-semibold">{{ $capacity }} siswa</dd>
                </div>
            </dl>

            <div class="flex flex-wrap gap-2">
                <x-ui.button size="sm" icon="pencil" aria-controls="form-ubah-kelas"
                    x-on:click="activeEdit = (activeEdit === 'profile' ? null : 'profile')" x-ref="toggle-profile"
                    x-bind:aria-expanded="activeEdit === 'profile' ? 'true' : 'false'">
                    Ubah Kelas
                </x-ui.button>
                <x-ui.button size="sm" variant="danger" icon="trash" aria-controls="form-hapus-kelas"
                    x-on:click="activeEdit = (activeEdit === 'delete' ? null : 'delete')" x-ref="toggle-delete"
                    x-bind:aria-expanded="activeEdit === 'delete' ? 'true' : 'false'">
                    Hapus Kelas
                </x-ui.button>
            </div>
        </div>

        <div id="form-ubah-kelas" x-show="activeEdit === 'profile'" x-cloak x-ref="form-profile">
            <livewire:admin.classroom.form.edit-classroom :classroomData="$currentClassroomOverview" :key="'edit-classroom-' . $currentClassroomOverview['id']" />
        </div>

        <div id="form-hapus-kelas" x-show="activeEdit === 'delete'" x-cloak x-ref="form-delete">
            <livewire:admin.classroom.form.delete-classroom :classroom="$currentClassroomOverview" :key="'delete-classroom-' . $currentClassroomOverview['id']" />
        </div>
    </div>

    {{-- Stats --}}
    <div x-show="!activeEdit" class="grid gap-3">
        <div class="grid grid-cols-2 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink lg:grid-cols-4">
            <x-ui.stat :value="$totalStudents" label="Siswa" hint="terdaftar" />
            <x-ui.stat :value="(int) ($overview['female_students'] ?? 0)" label="Perempuan" hint="siswa" />
            <x-ui.stat :value="(int) ($overview['male_students'] ?? 0)" label="Laki-laki" hint="siswa" />
            <x-ui.stat :value="(int) ($overview['occupancy'] ?? 0).'%'" label="Terisi" hint="dari kapasitas" />
        </div>

        <div class="grid gap-1.5">
            <div class="flex flex-wrap items-center justify-between gap-2 text-meta text-ink-2">
                <span>Kursi terisi</span>
                <span class="font-semibold text-ink">
                    {{ $totalStudents }}/{{ $capacity }} &middot; {{ max($capacity - $totalStudents, 0) }} kursi tersisa
                </span>
            </div>
            <x-ui.progress label="Kursi terisi" :value="$totalStudents" :max="max($capacity, 1)"
                :value-text="$totalStudents.' dari '.$capacity.' kursi'" />
        </div>
    </div>

</div>
