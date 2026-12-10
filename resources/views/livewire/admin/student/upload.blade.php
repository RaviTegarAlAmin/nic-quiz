{{--
    Import students from Excel (App\Livewire\Admin\Student\Upload), B2 "Tinta": the body of the
    "Impor data siswa" dialog on the Data Siswa page. The file goes up through wire:model on
    x-ui.file-drop (pick or drop); import() reads it. The button stays here, in this component, so
    it shows the upload and the import in progress.
--}}
<form wire:submit="import" class="grid min-w-0 gap-4" novalidate>
    <x-ui.file-drop id="impor-siswa-file" wire:model="excelFile" accept=".xlsx,.xls" label="File Excel siswa"
        help="Format .xlsx atau .xls, paling besar 10 MB." required
        :file-name="$excelFile?->getClientOriginalName()" />

    <div class="flex flex-wrap items-center justify-end gap-2">
        <span wire:loading wire:target="excelFile" class="text-meta text-ink-2">Mengunggah file...</span>
        <x-ui.button type="submit" variant="primary" icon="upload" loading-text="Mengimpor..."
            wire:loading.attr="disabled" wire:loading.class="is-loading" wire:target="excelFile,import">
            Impor
        </x-ui.button>
    </div>
</form>
