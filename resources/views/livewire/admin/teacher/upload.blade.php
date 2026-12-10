{{--
    Import teachers from Excel (App\Livewire\Admin\Teacher\Upload, T039 part B), B2 "Tinta".
    Rendered in IndexTeacher's x-ui.modal; the file goes up with wire:model as soon as it is
    picked or dropped on x-ui.file-drop, import() reads it. Batal calls the dialog's close().
--}}
<form wire:submit="import" class="grid min-w-0 gap-4" novalidate>
    <x-ui.file-drop id="teacher-excel-upload" wire:model="excelFile" accept=".xlsx,.xls" label="File Excel guru"
        help="Format .xlsx atau .xls, paling besar 10 MB."
        :file-name="$excelFile ? $excelFile->getClientOriginalName() : null" />

    <p class="m-0 text-meta text-ink-2" wire:loading wire:target="excelFile">Mengunggah file...</p>

    <div class="flex flex-wrap justify-end gap-2">
        <x-ui.button x-on:click="close()">Batal</x-ui.button>
        <x-ui.button type="submit" variant="primary" icon="file-up" wire:target="excelFile,import"
            wire:loading.attr="disabled" wire:loading.class="is-loading" loading-text="Memproses...">Impor</x-ui.button>
    </div>
</form>
