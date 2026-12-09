{{--
    Delete a teacher (App\Livewire\Admin\Teacher\DeleteTeacher, T039 part B): the message of
    IndexTeacher's x-ui.confirm "hapus-guru". The confirm button finds this component by the id
    below and calls its delete(); the dialog stays open and locked until it returns.
--}}
<div id="hapus-guru-isi" class="grid gap-1">
    <p class="m-0">
        Data guru <strong>{{ $teacher?->name ?? '-' }}</strong> dengan NIP <strong>{{ $teacher?->nip ?? '-' }}</strong>
        dihapus{{ $teacher?->user_id ? ' beserta akun masuknya' : '' }}.
    </p>
    <p class="m-0">Tindakan ini tidak bisa dibatalkan.</p>
</div>
