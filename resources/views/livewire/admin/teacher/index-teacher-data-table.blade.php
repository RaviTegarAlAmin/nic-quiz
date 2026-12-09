{{--
    Teacher list (App\Livewire\Admin\Teacher\IndexTeacherDataTable, T039 part B), B2 "Tinta":
    toolbar with the search, the table, and the pager (WithPagination, 10 a page). The row
    buttons dispatch open-teacher-edit and open-teacher-delete to IndexTeacher, as before.
--}}
<section aria-label="Daftar guru" class="grid min-w-0 gap-3">
    <x-ui.table-toolbar label="Saring guru" :count="number_format($teachers->total(), 0, ',', '.').' guru'.($search !== '' ? ' cocok' : '')">
        <x-ui.search wire:model.live.debounce.300ms="search" id="cari-guru" label="Cari guru" placeholder="Cari nama, NIP, atau alamat" />
    </x-ui.table-toolbar>

    @if ($teachers->isEmpty())
        <x-ui.empty-state :title="$search !== '' ? 'Tidak ada guru yang cocok' : 'Belum ada data guru'" :level="2"
            wire:loading.class="opacity-50" wire:target="search">
            @if ($search !== '')
                Tidak ada guru dengan nama, NIP atau alamat "{{ $search }}". Coba kata lain.
            @else
                Tambahkan guru satu per satu atau impor dari file Excel.
            @endif
        </x-ui.empty-state>
    @else
    <x-ui.table caption="Daftar guru" min-width="760px" dense
        wire:loading.class="is-loading" wire:loading.attr="aria-busy" wire:target="search,gotoPage,previousPage,nextPage">
        <x-slot:head>
            <th scope="col">Nama</th>
            <th scope="col">NIP</th>
            <th scope="col">Jenis kelamin</th>
            <th scope="col">Tanggal lahir</th>
            <th scope="col">Alamat</th>
            <th scope="col" class="text-right">Aksi</th>
        </x-slot:head>

        @foreach ($teachers as $teacher)
            <tr wire:key="guru-{{ $teacher->id }}">
                <th scope="row">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <x-ui.avatar :name="$teacher->name" size="sm" />
                        <div class="grid min-w-0">
                            <span>{{ $teacher->name }}</span>
                            <span class="text-caption font-normal text-ink-2">{{ $teacher->user?->email ?? '-' }}</span>
                        </div>
                    </div>
                </th>
                <td class="whitespace-nowrap tabular-nums">{{ $teacher->nip }}</td>
                <td class="whitespace-nowrap">{{ $teacher->gender }}</td>
                <td class="whitespace-nowrap tabular-nums">{{ $teacher->born_date }}</td>
                <td class="max-w-[260px] text-ink-2">{{ $teacher->address }}</td>
                <td>
                    <div class="flex items-center justify-end gap-1.5">
                        <x-ui.icon-button icon="pencil" :label="'Sunting '.$teacher->name"
                            wire:click="$dispatch('open-teacher-edit', { teacherId: {{ $teacher->id }} })" />
                        <x-ui.icon-button icon="trash" tone="danger" :label="'Hapus '.$teacher->name"
                            wire:click="$dispatch('open-teacher-delete', { teacherId: {{ $teacher->id }} })" />
                    </div>
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    <x-ui.pagination :paginator="$teachers" item-label="guru" livewire
        wire:loading.class="is-loading" wire:target="search,gotoPage,previousPage,nextPage" />
    @endif
</section>
