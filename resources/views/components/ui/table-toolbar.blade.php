{{--
    Table toolbar, B2 "Tinta" (docs/mockups/option-b2-tinta.html, Data Siswa .tools): search and
    filters on the left, the result count on the right. It is a search landmark, so screen reader
    users can jump to it. Put ui.bulk-bar right under it for actions on the selected rows.

        <x-ui.table-toolbar label="Saring siswa" :count="'Kelas XI IPA 2, '.$students->total().' siswa'">
            <x-ui.search wire:model.live.debounce.300ms="search" label="Cari siswa" placeholder="Cari nama atau NIS" />
            <x-ui.filter wire:model.live="classroomId" label="Kelas" :options="$classrooms" />
            <x-ui.filter wire:model.live="status" label="Status" placeholder="Semua status" :options="$statuses" :active="$status !== ''" />
        </x-ui.table-toolbar>

    Props:
    - label: what the toolbar narrows (required), the landmark's name.
    - count: text that says what the table shows now ("34 siswa", "2 dari 34 siswa"). It is a
      polite live region, so a new count after a search is read out.
    Slots: default (ui.search, ui.filter, ...), `actions` (buttons at the far right, after the
    count, e.g. a reset button).
--}}
@props([
    'label',
    'count' => null,
])

<div role="search" aria-label="{{ $label }}" {{ $attributes->class('flex min-w-0 flex-wrap items-center gap-2') }}>
    {{ $slot }}
    <p class="m-0 ml-auto min-w-0 text-meta text-ink-2" aria-live="polite">{{ $count }}</p>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
