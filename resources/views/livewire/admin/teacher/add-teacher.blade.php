{{--
    Add a teacher (App\Livewire\Admin\Teacher\AddTeacher, T039 part B), B2 "Tinta". Rendered in
    IndexTeacher's x-ui.side-panel; Batal calls the panel's close().
--}}
<form wire:submit="save" class="grid min-w-0 gap-3.5" novalidate>
    <x-ui.input id="teacher-name" name="name" wire:model="name" label="Nama guru" autocomplete="off" required />
    <x-ui.input id="teacher-nip" name="nip" wire:model="nip" label="NIP" inputmode="numeric" autocomplete="off" required />
    <div class="grid min-w-0 grid-cols-1 gap-3.5 sm:grid-cols-2">
        <x-ui.select id="teacher-gender" name="gender" wire:model="gender" label="Jenis kelamin" placeholder="Pilih"
            :options="['Laki-Laki' => 'Laki-Laki', 'Perempuan' => 'Perempuan']" required />
        <x-ui.input id="teacher-born-date" name="born_date" type="date" wire:model="born_date" label="Tanggal lahir" required />
    </div>
    <x-ui.textarea id="teacher-address" name="address" wire:model="address" label="Alamat" rows="3"
        help="Minimal 5 karakter, misalnya nama jalan dan kecamatan." required />

    <div class="flex flex-wrap gap-2 pt-1">
        <x-ui.button type="submit" variant="primary" icon="plus" class="flex-1" wire:target="save"
            wire:loading.attr="disabled" wire:loading.class="is-loading" loading-text="Menyimpan...">Simpan Guru</x-ui.button>
        <x-ui.button x-on:click="close()">Batal</x-ui.button>
    </div>
</form>
