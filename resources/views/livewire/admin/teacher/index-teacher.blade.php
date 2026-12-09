{{--
    Admin teachers (App\Livewire\Admin\Teacher\IndexTeacher, T039 part B), B2 "Tinta", after the
    mockup's admin "Data Siswa": head with the actions, the counts, the table, and the dialogs.

    The dialogs stay bound to the class's booleans (modalAdd, modalEdit, modalDelete, modalUpload)
    with wire:model, so the open-/close-teacher-* events of the child components keep working.
    Add and edit open in an x-ui.side-panel, the upload in an x-ui.modal, delete in an x-ui.confirm
    whose action runs DeleteTeacher::delete() on the child component inside it.

    Toasts: the children dispatch `show-toast` with [{ message, type: success | failed }]; the
    root turns it into the layout's `toast` event (ok | bad).
--}}
<div class="flex min-w-0 flex-col gap-4"
    x-on:show-toast.window="const toast = $event.detail?.[0] ?? {}; $dispatch('toast', { type: ({ success: 'ok', warning: 'warn', failed: 'bad' })[toast.type] ?? 'info', message: toast.message ?? '' })">

    <div class="flex min-w-0 flex-wrap items-end justify-between gap-x-4 gap-y-3">
        <div class="grid min-w-0 gap-1">
            <h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">Data Guru</h1>
            <p class="m-0 text-ink-2">Tambah, sunting dan hapus guru, atau impor banyak guru sekaligus dari file Excel.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button icon="file-up" wire:click="openUploadModal" wire:target="openUploadModal"
                wire:loading.attr="disabled" wire:loading.class="is-loading">Impor Excel</x-ui.button>
            <x-ui.link-button icon="download" :href="route('admin.download.teachers')">Ekspor</x-ui.link-button>
            <x-ui.button variant="primary" icon="plus" wire:click="openAddModal" wire:target="openAddModal"
                wire:loading.attr="disabled" wire:loading.class="is-loading">Tambah Guru</x-ui.button>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink sm:grid-cols-3 max-sm:[&>:last-child:nth-child(odd)]:col-span-2">
        <x-ui.stat :value="number_format($stats['total'], 0, ',', '.')" label="Guru" hint="terdaftar di sekolah" />
        <x-ui.stat :value="number_format($stats['male'], 0, ',', '.')" label="Laki-laki" hint="guru laki-laki" />
        <x-ui.stat :value="number_format($stats['female'], 0, ',', '.')" label="Perempuan" hint="guru perempuan" />
    </div>

    <livewire:admin.teacher.index-teacher-data-table />

    <x-ui.side-panel name="tambah-guru" wire:model="modalAdd" title="Tambah Guru"
        description="Akun masuk guru dibuat dengan email dari NIP-nya.">
        <livewire:admin.teacher.add-teacher />
    </x-ui.side-panel>

    <x-ui.side-panel name="sunting-guru" wire:model="modalEdit" title="Sunting Guru"
        description="Mengubah NIP juga mengubah email akun masuk guru.">
        @if ($selectedTeacherId)
            <livewire:admin.teacher.edit-teacher :teacher-id="$selectedTeacherId" :key="'edit-teacher-' . $selectedTeacherId" />
        @endif
    </x-ui.side-panel>

    <x-ui.modal name="impor-guru" wire:model="modalUpload" title="Impor Data Guru"
        description="Guru dari file Excel ditambahkan ke daftar.">
        <livewire:admin.teacher.upload />
    </x-ui.modal>

    <x-ui.confirm name="hapus-guru" wire:model="modalDelete" tone="bad" title="Hapus guru ini?"
        confirm-label="Ya, hapus" loading-text="Menghapus..."
        action="Livewire.find(document.getElementById('hapus-guru-isi').getAttribute('wire:id')).delete()">
        @if ($selectedTeacherId)
            <livewire:admin.teacher.delete-teacher :teacher-id="$selectedTeacherId" :key="'delete-teacher-' . $selectedTeacherId" />
        @endif
    </x-ui.confirm>
</div>
