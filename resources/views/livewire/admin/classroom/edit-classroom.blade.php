{{--
    Edit a classroom (App\Livewire\Admin\Classroom\EditClassroom), B2 "Tinta". Fields name,
    capacity and grade start from the classroom; the action editClassroom() is kept. Ids carry the
    classroom id, since one copy is rendered per classroom.
--}}
@php
    $idPrefix = 'ubah-kelas-'.($classroom?->id ?? 'baru');
@endphp

<div class="min-w-0">
    <form class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-4" novalidate wire:submit="editClassroom">
        <div class="min-w-0 md:col-span-2">
            <x-ui.input :id="$idPrefix.'-nama'" name="name" wire:model.blur="name" label="Nama kelas"
                autocomplete="off" required />
        </div>
        <x-ui.input :id="$idPrefix.'-kapasitas'" name="capacity" type="number" wire:model.blur="capacity"
            label="Kapasitas" min="1" max="36" inputmode="numeric" required />
        <x-ui.select :id="$idPrefix.'-tingkat'" name="grade" wire:model.blur="grade" label="Tingkat"
            :options="[7 => 'Kelas 7', 8 => 'Kelas 8', 9 => 'Kelas 9']" required />

        <div class="md:col-span-4">
            <x-ui.button type="submit" variant="primary" icon="save" loading-text="Menyimpan..."
                wire:target="editClassroom" wire:loading.attr="disabled" wire:loading.class="is-loading">
                Simpan perubahan
            </x-ui.button>
        </div>
    </form>
</div>
