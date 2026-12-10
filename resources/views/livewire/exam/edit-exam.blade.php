{{--
    Exam data on the edit page (App\Livewire\Exam\EditExam, T036). Locked: the title is read-only
    and the buttons are "Sunting data ujian" and "Hapus ujian" (behind a confirm). Unlocked: save,
    reset and cancel. The subject cannot change here. Actions and properties are the class's own.
--}}
<div>
    <x-ui.card id="data-ujian" title="Data ujian" level="2">
        <div class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <x-ui.input wire:model.blur="title" id="judul-ujian" label="Judul ujian" required :disabled="$examlocked" />
            <x-ui.input id="mapel-ujian" label="Mata pelajaran" :value="$courseName" disabled
                help="Mata pelajaran tidak bisa diubah setelah ujian dibuat." />
        </div>

        <x-slot:footer>
            @if ($examlocked)
                <div class="flex flex-wrap gap-2">
                    <x-ui.button icon="pencil" wire:click="unlockExam" wire:target="unlockExam"
                        wire:loading.attr="disabled" wire:loading.class="is-loading">Sunting data ujian</x-ui.button>
                    <x-ui.button variant="danger" icon="trash-2" x-on:click="$dispatch('open-modal', 'hapus-ujian')">Hapus ujian</x-ui.button>
                </div>
            @else
                <div class="flex flex-wrap gap-2">
                    <x-ui.button variant="primary" icon="save" wire:click="updateExam" wire:target="updateExam"
                        wire:loading.attr="disabled" wire:loading.class="is-loading" loading-text="Menyimpan...">Simpan perubahan</x-ui.button>
                    <x-ui.button icon="rotate-ccw" wire:click="resetData">Kosongkan judul</x-ui.button>
                    <x-ui.button variant="ghost" wire:click="lockExam">Batal</x-ui.button>
                </div>
            @endif
        </x-slot:footer>
    </x-ui.card>

    <x-ui.confirm name="hapus-ujian" tone="bad" title="Hapus ujian ini?" confirm-label="Ya, hapus ujian"
        loading-text="Menghapus..." action="$wire.deleteExam()">
        <strong>{{ $exam->title }}</strong> dihapus beserta semua soalnya. Ini tidak bisa dibatalkan.
    </x-ui.confirm>
</div>
