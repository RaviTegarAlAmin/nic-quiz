{{--
    The students of one class (App\Livewire\Admin\Student\IndexStudentDataTable), B2 "Tinta": the
    mockup's Data Siswa table and its pager. $students is one page (LengthAwarePaginator, 10 rows)
    of the class's list; the pager uses WithPagination (gotoPage, previousPage, nextPage).
    Edit and delete call the page component: $parent.openEditModal(id), $parent.openDeleteModal(id).
--}}
<div class="grid min-w-0 gap-3">
    <x-ui.table caption="Siswa kelas terpilih, urut nama" min-width="680px" dense
        wire:loading.class="is-loading" wire:loading.attr="aria-busy">
        <x-slot:head>
            <th scope="col">Nama</th>
            <th scope="col"><abbr title="Laki-laki atau perempuan" class="no-underline">L/P</abbr></th>
            <th scope="col">NIS</th>
            <th scope="col">Alamat</th>
            <th scope="col" class="text-right">Aksi</th>
        </x-slot:head>
        @foreach ($students as $student)
            <tr wire:key="siswa-{{ $student->id }}">
                <th scope="row" class="max-w-[260px] truncate" title="{{ $student->name }}">{{ $student->name }}</th>
                <td>
                    <span aria-hidden="true">{{ $student->gender == 'Laki-Laki' ? 'L' : 'P' }}</span>
                    <span class="sr-only">{{ $student->gender == 'Laki-Laki' ? 'Laki-laki' : 'Perempuan' }}</span>
                </td>
                <td class="tabular-nums">{{ $student->nis }}</td>
                <td class="max-w-[280px] truncate text-ink-2" title="{{ $student->address }}">{{ Str::of((string) $student->address)->squish() }}</td>
                <td>
                    <div class="flex justify-end gap-1.5">
                        <x-ui.icon-button icon="pencil" :label="'Sunting '.$student->name"
                            wire:click="$parent.openEditModal({{ $student->id }})" />
                        <x-ui.icon-button icon="trash-2" tone="danger" :label="'Hapus '.$student->name"
                            wire:click="$parent.openDeleteModal({{ $student->id }})" />
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:empty>Belum ada siswa di kelas ini. Tambahkan siswa atau impor dari file Excel.</x-slot:empty>
    </x-ui.table>

    <x-ui.pagination :paginator="$students" item-label="siswa" livewire
        wire:loading.class="is-loading" />
</div>
