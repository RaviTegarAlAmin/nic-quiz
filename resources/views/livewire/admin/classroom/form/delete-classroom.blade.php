<div class="grid gap-3 rounded-ui border-line-thin border-bad bg-sheet p-3.5">
    <x-ui.alert status="bad" :live="false" :title="'Hapus kelas '.$classroomName">
        @if ($totalStudents > 0)
            Kelas ini memiliki <strong>{{ $totalStudents }} siswa</strong>. Menghapus kelas tidak menghapus data
            siswa, tetapi siswa kehilangan penempatan kelasnya. Tindakan ini tidak dapat dibatalkan.
        @else
            Kelas ini belum memiliki siswa. Tindakan ini tetap tidak dapat dibatalkan.
        @endif
    </x-ui.alert>

    <x-ui.input wire:model="confirmationInput" id="kelas-{{ $classroomId }}-konfirmasi-hapus" autocomplete="off"
        :placeholder="$this->expectedPhrase" :label="'Ketik '.$this->expectedPhrase.' untuk konfirmasi'" />

    <div class="flex flex-wrap justify-end gap-2">
        <x-ui.button size="sm" x-on:click="activeEdit = null" wire:loading.attr="disabled" wire:target="delete">
            Batal
        </x-ui.button>
        <x-ui.button size="sm" variant="danger" icon="trash" wire:click="delete" wire:target="delete"
            wire:loading.attr="disabled" wire:loading.class="is-loading" loading-text="Menghapus...">
            Hapus Kelas
        </x-ui.button>
    </div>
</div>
