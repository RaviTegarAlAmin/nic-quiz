<div class="grid gap-3 rounded-ui border-line-thin border-ink bg-sheet p-3.5">
    <x-ui.select wire:model="selectedTeacherId" id="kelas-{{ $classroomId }}-wali" label="Pilih wali kelas"
        placeholder="Pilih guru" required>
        @foreach ($teachers as $teacher)
            <option value="{{ $teacher['id'] }}" wire:key="guru-{{ $teacher['id'] }}">
                {{ $teacher['name'] }}{{ $teacher['nip'] ? ' — NIP '.$teacher['nip'] : '' }}
            </option>
        @endforeach
    </x-ui.select>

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
