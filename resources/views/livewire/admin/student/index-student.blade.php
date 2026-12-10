{{--
    Data Siswa (App\Livewire\Admin\Student\IndexStudent, T039 part A), B2 "Tinta": the mockup's
    admin section. Head with the actions, a row of counts, a toolbar that picks the class, the
    class's table (IndexStudentDataTable, paged there) and the dialogs.

    Data from the class: $classrooms as [['id', 'name', 'grade', 'male_student', 'female_student',
    'total_student'], ...], $currentClassroom (one of those), $currentClassroomId, $currentStudents,
    $formStudentId and $selectedStudent. Names kept: changeCurrentClassroom(id), openUploadModal(),
    deleteStudent(), the entangled modalform, modalEdit, modalUpload and modalDelete, and the table's
    $parent.openEditModal(id) and $parent.openDeleteModal(id).

    Dialogs (F-32): Tambah Siswa and Sunting Data Siswa are x-ui.side-panel, the upload is
    x-ui.modal, the delete is x-ui.confirm. The forms live in the child components; the panel
    footers submit and reset them through the form attribute.

    The classes dispatch `show-toast` with [{ message, type: success | failed }]; the root turns it
    into the layout's `toast` event (ok | bad).

    Left out of the mockup, because no data or action exists for them (spec rule 10): the search,
    the status filter and column, the row checkboxes with the bulk bar, the "belum pernah login"
    count and the class capacity.
--}}
@php
    $formatNumber = fn (int $number): string => number_format($number, 0, ',', '.');

    $classroomRows = collect($classrooms);
    $schoolStudentCount = (int) $classroomRows->sum('total_student');
    $classroomOptions = $classroomRows
        ->sortBy('name', SORT_NATURAL)
        ->mapWithKeys(fn (array $classroom): array => [$classroom['id'] => $classroom['name'].' ('.$classroom['total_student'].' siswa)'])
        ->all();

    $classroomName = $currentClassroom['name'] ?? null;
    $classStudentCount = $currentClassroom ? collect($currentStudents)->count() : 0;
    $selectedStudentName = $selectedStudent->name ?? '';
@endphp

<div class="grid min-w-0 grid-cols-1 gap-[18px]"
    x-on:show-toast.window="const toast = $event.detail?.[0] ?? {}; $dispatch('toast', { type: ({ success: 'ok', warning: 'warn', failed: 'bad' })[toast.type] ?? 'info', message: toast.message ?? '' })">

    <div class="flex min-w-0 flex-wrap items-end justify-between gap-x-4 gap-y-3">
        <div class="grid min-w-0 gap-1">
            <p class="m-0 text-meta text-ink-2">Siswa @if ($classroomName) <span aria-hidden="true">/</span> {{ $classroomName }} @endif</p>
            <h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">Data Siswa</h1>
        </div>

        @if ($currentClassroom)
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button icon="upload" wire:click="openUploadModal" wire:target="openUploadModal"
                    wire:loading.attr="disabled">Impor Excel</x-ui.button>
                <x-ui.button icon="download" :href="route('admin.download.classroom.students', ['classroomId' => $currentClassroom['id']])">Ekspor</x-ui.button>
                <x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-modal', 'tambah-siswa')">Tambah Siswa</x-ui.button>
            </div>
        @endif
    </div>

    <section aria-labelledby="ringkasan-siswa-judul" class="min-w-0">
        <h2 id="ringkasan-siswa-judul" class="sr-only">Ringkasan siswa</h2>
        <div @class([
            'grid gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink',
            'grid-cols-2 sm:grid-cols-3 max-sm:[&>:last-child:nth-child(odd)]:col-span-2' => $currentClassroom,
            'grid-cols-1' => ! $currentClassroom,
        ])>
            <x-ui.stat :value="$formatNumber($schoolStudentCount)" label="Siswa" :hint="'di '.$classroomRows->count().' kelas'" />
            @if ($currentClassroom)
                <x-ui.stat :value="$formatNumber($classStudentCount)" label="Siswa" :hint="'kelas '.$classroomName" />
                <x-ui.stat :value="$currentClassroom['male_student'].' / '.$currentClassroom['female_student']" label="Laki-laki / perempuan" :hint="'kelas '.$classroomName" />
            @endif
        </div>
    </section>

    @if ($classroomRows->isEmpty())
        <x-ui.empty-state title="Belum ada kelas" level="2">
            Siswa dikelola per kelas. Buat kelas dulu di halaman Kelas.
            <x-slot:icon><x-ui.icon name="school" size="lg" /></x-slot:icon>
        </x-ui.empty-state>
    @else
        <x-ui.table-toolbar label="Pilih kelas" :count="$currentClassroom ? 'Kelas '.$classroomName.', '.$formatNumber($classStudentCount).' siswa' : 'Belum ada kelas dipilih'">
            <x-ui.filter id="pilih-kelas-siswa" label="Kelas" placeholder="Pilih kelas" :options="$classroomOptions"
                :value="$currentClassroomId" :active="$currentClassroom !== null"
                x-on:change="if ($event.target.value !== '') $wire.changeCurrentClassroom(Number($event.target.value))"
                wire:loading.attr="disabled" wire:target="changeCurrentClassroom" />
        </x-ui.table-toolbar>

        <div class="min-w-0 transition-opacity duration-100 [&.is-loading]:pointer-events-none [&.is-loading]:opacity-50"
            wire:loading.class="is-loading" wire:target="changeCurrentClassroom">
            @if ($currentClassroom)
                <livewire:admin.student.index-student-data-table :classroom-id="$currentClassroomId" :key="'student-table-' . $currentClassroomId" />
            @else
                <x-ui.empty-state title="Pilih kelas" level="2">
                    Pilih kelas di atas untuk melihat, menambah, menyunting atau mengimpor siswanya.
                    <x-slot:icon><x-ui.icon name="graduation-cap" size="lg" /></x-slot:icon>
                </x-ui.empty-state>
            @endif
        </div>
    @endif

    @if ($currentClassroom)
        <x-ui.side-panel name="tambah-siswa" title="Tambah Siswa" wire:model="modalform"
            :description="'Masuk ke kelas '.$classroomName.'. NIS dibuat otomatis setelah disimpan.'">
            @livewire('admin.student.add-student', ['classroomId' => $currentClassroomId], key('add-student-' . $currentClassroomId))
            <x-slot:footer>
                <x-ui.button type="submit" form="form-tambah-siswa" variant="primary" class="flex-1">Tambahkan Siswa</x-ui.button>
                <x-ui.button type="reset" form="form-tambah-siswa" variant="danger">Reset</x-ui.button>
            </x-slot:footer>
        </x-ui.side-panel>

        <x-ui.modal name="impor-siswa" title="Impor data siswa" wire:model="modalUpload"
            description="Nama kelas dibaca dari sel B1, daftar siswa dari baris 5 (kolom NIS, Nama, Gender, Alamat). Siswa dengan NIS yang sudah ada diperbarui.">
            <livewire:admin.student.upload />
        </x-ui.modal>
    @endif

    <x-ui.side-panel name="sunting-siswa" title="Sunting Data Siswa" wire:model="modalEdit">
        @if ($formStudentId)
            <livewire:admin.student.edit-student :student-id="$formStudentId" :key="'edit-student-' . $formStudentId" />
        @endif
        <x-slot:footer>
            <x-ui.button type="submit" form="form-sunting-siswa" variant="primary" class="flex-1">Ubah Data Siswa</x-ui.button>
            <x-ui.button type="reset" form="form-sunting-siswa" variant="danger">Reset</x-ui.button>
        </x-slot:footer>
    </x-ui.side-panel>

    <x-ui.confirm name="hapus-siswa" tone="bad" title="Hapus siswa?" wire:model="modalDelete"
        confirm-label="Ya, hapus" loading-text="Menghapus..." action="$wire.deleteStudent()">
        <strong>{{ $selectedStudentName }}</strong> dihapus dari kelas {{ $classroomName }}. Tindakan ini tidak dapat dibatalkan.
    </x-ui.confirm>
</div>
