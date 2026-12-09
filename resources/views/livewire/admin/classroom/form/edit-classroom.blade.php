<div class="grid gap-3 rounded-ui border-line-thin border-ink bg-head p-3.5">
    <h3 class="m-0 text-body font-bold">Ubah data kelas</h3>

    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
        <x-ui.input wire:model="name" id="kelas-{{ $classroomId }}-nama" label="Nama kelas" placeholder="Contoh: 9A" required />

        <x-ui.select wire:model.blur="grade" id="kelas-{{ $classroomId }}-tingkat" label="Tingkat" placeholder="Pilih tingkat"
            :options="[7 => '7', 8 => '8', 9 => '9']" required />

        <x-ui.input wire:model="capacity" id="kelas-{{ $classroomId }}-kapasitas" type="number" min="1" inputmode="numeric"
            label="Kapasitas" placeholder="Contoh: 32" required />
    </div>

    <div class="flex flex-wrap justify-end gap-2">
        <x-ui.button size="sm" x-on:click="activeEdit = null" wire:loading.attr="disabled" wire:target="save">
            Batal
        </x-ui.button>
        <x-ui.button size="sm" variant="primary" icon="save" wire:click="save" wire:target="save"
            wire:loading.attr="disabled" wire:loading.class="is-loading" loading-text="Menyimpan...">
            Simpan
        </x-ui.button>
    </div>
</div>
