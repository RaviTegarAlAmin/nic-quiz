{{--
    Bulk action bar, B2 "Tinta" (docs/mockups/option-b2-tinta.html, Data Siswa .bulk): shows how
    many rows are selected and the actions for them. It is hidden while nothing is selected.

        <x-ui.bulk-bar :count="count($selected)" noun="siswa">
            <x-ui.button size="sm" icon="arrow-right-left" wire:click="moveSelected">Pindah kelas</x-ui.button>
            <x-ui.button size="sm" icon="download" wire:click="exportSelected">Ekspor terpilih</x-ui.button>
            <x-ui.button size="sm" variant="danger" icon="trash" wire:click="confirmDeleteSelected">Hapus</x-ui.button>
            <x-slot:clear>
                <x-ui.button size="sm" variant="ghost" wire:click="$set('selected', [])">Batalkan pilihan</x-ui.button>
            </x-slot:clear>
        </x-ui.bulk-bar>

    Alpine (selection kept in the browser): pass x-show="selected.length > 0" and a `summary` slot
    with <span x-text="selected.length"></span> siswa dipilih. With x-show (or x-cloak) Alpine
    decides visibility, so the bar never gets the hidden attribute, whatever count is.

    Props:
    - count: number of selected rows; 0 renders the bar with the hidden attribute, unless the bar
      carries x-show or x-cloak (then count is only the server-side starting number).
    - noun: what a row is ("siswa", "guru", "ujian"), used in "3 siswa dipilih" and the label.
    - label: name of the region (default "Tindakan untuk <noun> terpilih").
    Slots: default (the actions, small buttons), `summary` (replaces "<count> <noun> dipilih"),
    `clear` (the button that clears the selection, kept at the far right).
    The summary is a status region, so a new count is read out.
--}}
@props([
    'count' => 0,
    'noun' => 'baris',
    'label' => null,
])

@php
    $isClientControlled = $attributes->hasAny(['x-show', 'x-cloak']);
@endphp

<div role="region" aria-label="{{ $label ?? 'Tindakan untuk '.$noun.' terpilih' }}" @if (! $isClientControlled && $count < 1) hidden @endif
    {{ $attributes->class(['flex min-w-0 flex-wrap items-center gap-2 rounded-ui border-line-thin border-indigo bg-tint py-[7px] pl-3 pr-2', '[&[hidden]]:hidden' => ! $isClientControlled]) }}>
    <p class="m-0 mr-1.5 font-semibold text-indigo-text" role="status">
        @isset($summary)
            {{ $summary }}
        @else
            {{ $count }} {{ $noun }} dipilih
        @endisset
    </p>
    {{ $slot }}
    @isset($clear)
        <span class="hidden flex-1 sm:block" aria-hidden="true"></span>
        {{ $clear }}
    @endisset
</div>
