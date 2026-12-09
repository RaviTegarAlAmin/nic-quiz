{{--
    Add a classroom (App\Livewire\Admin\Classroom\AddClassroom), B2 "Tinta". Fields name, capacity
    and grade; the action addClassroom() runs from a confirm dialog, as the old view asked first.
--}}
<div class="min-w-0">
    <x-ui.card title="Tambah kelas" variant="box" :level="2">
        <form class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-4" novalidate
            x-on:submit.prevent="$dispatch('open-modal', 'tambah-kelas')">
            <div class="min-w-0 md:col-span-2">
                <x-ui.input id="tambah-kelas-nama" name="name" wire:model.blur="name" label="Nama kelas"
                    placeholder="Contoh: 9D" autocomplete="off" required />
            </div>
            <x-ui.input id="tambah-kelas-kapasitas" name="capacity" type="number" wire:model.blur="capacity"
                label="Kapasitas" min="1" max="36" inputmode="numeric" required />
            <x-ui.select id="tambah-kelas-tingkat" name="grade" wire:model.blur="grade" label="Tingkat"
                placeholder="Pilih tingkat" :options="[7 => 'Kelas 7', 8 => 'Kelas 8', 9 => 'Kelas 9']" required />

            <div class="md:col-span-4">
                <x-ui.button type="submit" variant="primary" icon="plus">Tambah kelas</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <x-ui.confirm name="tambah-kelas" tone="info" title="Tambah kelas baru?" confirm-label="Ya, tambah"
        loading-text="Menyimpan..." action="$wire.addClassroom()">
        Kelas dengan nama dan tingkat ini dibuat dan muncul di daftar kelas.
    </x-ui.confirm>
</div>
