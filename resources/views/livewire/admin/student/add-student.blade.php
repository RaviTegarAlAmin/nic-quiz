{{--
    Add a student (App\Livewire\Admin\Student\AddStudent), B2 "Tinta": the body of the "Tambah
    Siswa" side panel on the Data Siswa page. The panel's footer submits this form (addStudent)
    and resets it (resetForm) through form="form-tambah-siswa".
--}}
<form id="form-tambah-siswa" wire:submit="addStudent" x-on:reset="$wire.resetForm()" class="grid min-w-0 gap-3.5" novalidate>
    @if ($errors->any())
        <x-ui.alert status="bad">Periksa {{ count($errors->keys()) }} isian sebelum menyimpan.</x-ui.alert>
    @endif

    <x-ui.input id="tambah-siswa-nama" name="name" wire:model.blur="name" :value="$name" label="Nama" autocomplete="off" maxlength="100" required />

    <div class="grid min-w-0 grid-cols-1 gap-3.5 sm:grid-cols-2">
        <x-ui.select id="tambah-siswa-gender" name="gender" wire:model.blur="gender" :value="$gender" label="Jenis Kelamin"
            placeholder="Pilih" :options="['Laki-Laki' => 'Laki-Laki', 'Perempuan' => 'Perempuan']" required />
        <x-ui.input id="tambah-siswa-lahir" name="born_date" type="date" wire:model.blur="born_date" :value="$born_date" label="Tanggal Lahir" required />
    </div>

    <x-ui.input id="tambah-siswa-alamat" name="address" wire:model.blur="address" :value="$address" label="Alamat"
        help="Minimal 5 karakter, misalnya nama jalan dan kecamatan." maxlength="512" required />
</form>
