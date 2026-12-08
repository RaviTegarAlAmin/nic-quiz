{{--
    Table, B2 "Tinta" (mockup .tbl, framed as .st). Write plain <tr>, <th> and <td>: the cells are
    styled from here. The scroller is a labelled, focusable region, so a wide table can be scrolled
    with the keyboard on a phone.

        <x-ui.table caption="Nilai terbaru Rani Saputri, VIII B" min-width="640px">
            <x-slot:head>
                <th scope="col">Nama ujian</th> ... <th scope="col" class="text-right">Nilai</th>
            </x-slot:head>
            @foreach ($results as $result)
                <tr wire:key="hasil-{{ $result->id }}">...</tr>
            @endforeach
            <x-slot:empty>Belum ada nilai. Nilai muncul setelah guru menilai ujianmu.</x-slot:empty>
        </x-ui.table>

    Props:
    - caption: what the table lists (required). Read by screen readers; shown above the table
      when caption-visible is true.
    - min-width: CSS width the table keeps before the region scrolls sideways (e.g. 640px).
    - framed: true (default) draws the 1.5px ink frame; false for a table flush inside a card.
    - dense: tighter cells (admin lists with many rows).
    - columns: colspan of the empty row (default: the number of <th> in the head slot).
    - loading: dims the rows and sets aria-busy. Live: wire:loading.class="is-loading" and
      wire:loading.attr="aria-busy" with wire:target, or x-bind:data-loading / x-bind:aria-busy.

    Slots: `head` (the header cells, one row), default (body rows), `empty` (shown, as one row,
    when the body slot is empty), `foot` (footer rows).
    Rows: data-selected on a <tr> tints it (pair it with a checked checkbox, so selection is not
    colour alone); data-preview="hover" holds the hover look (gallery only). Cells: text-right for
    numbers. A <th scope="row"> in the body is the row's bold name cell.
    Extra attributes (id, wire:*, x-*) land on the scrolling region.
--}}
@props([
    'caption',
    'captionVisible' => false,
    'minWidth' => null,
    'framed' => true,
    'dense' => false,
    'columns' => null,
    'loading' => false,
])

@php
    $hasRows = $slot->hasActualContent();
    $emptyColumns = $columns ?? (isset($head) ? max(1, substr_count((string) $head, '<th')) : 1);

    $cellPadding = $dense
        ? '[&_td]:px-3 [&_td]:py-[7px] [&_th]:px-3 [&_thead_th]:py-2 [&_tbody_th]:py-[7px]'
        : '[&_td]:px-3.5 [&_td]:py-[9px] [&_th]:px-3.5 [&_thead_th]:py-[9px] [&_tbody_th]:py-[9px]';
@endphp

<div {{ $attributes->merge([
    'role' => 'region',
    'aria-label' => $caption,
    'tabindex' => '0',
    'aria-busy' => $loading ? 'true' : null,
    'data-loading' => $loading ? true : null,
])->class([
    'relative min-w-0 overflow-x-auto bg-sheet',
    'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo',
    'rounded-ui border-line-thin border-ink' => $framed,
    '[&:is([data-loading],.is-loading)]:cursor-wait [&:is([data-loading],.is-loading)_tbody]:pointer-events-none [&:is([data-loading],.is-loading)_tbody]:opacity-50',
]) }}>
    <table @if ($minWidth) style="min-width: {{ $minWidth }}" @endif @class([
        'w-full border-collapse bg-sheet text-left text-sm text-ink',
        '[&_thead_th]:whitespace-nowrap [&_thead_th]:border-b-line-thin [&_thead_th]:border-ink [&_thead_th]:bg-head [&_thead_th]:text-[12.5px] [&_thead_th]:font-semibold [&_thead_th]:text-ink-2 [&_thead_th]:[font-stretch:85%]',
        '[&_tbody_th]:font-semibold [&_tbody_th]:text-ink',
        '[&_tbody>tr>*]:border-b [&_tbody>tr>*]:border-rule [&_tbody>tr:last-child>*]:border-b-0 [&_td]:align-middle [&_th]:align-middle',
        '[&_tbody>tr:hover>*]:bg-head [&_tbody>tr[data-preview=hover]>*]:bg-head',
        '[&_tbody>tr[data-selected]>*]:bg-tint [&_tbody>tr[data-selected]:hover>*]:bg-tint-2 [&_tbody>tr[data-selected][data-preview=hover]>*]:bg-tint-2',
        '[&_tfoot>tr>*]:border-t-line-thin [&_tfoot>tr>*]:border-ink [&_tfoot>tr>*]:bg-head [&_tfoot>tr>*]:font-semibold',
        '[&_th]:text-left [&_th.text-right]:text-right',
        $cellPadding,
    ])>
        <caption @class([
            'sr-only' => ! $captionVisible,
            'caption-top px-3.5 py-2.5 text-left text-[13px] font-semibold text-ink-2' => $captionVisible,
        ])>{{ $caption }}</caption>
        @isset($head)
            <thead>
                <tr>{{ $head }}</tr>
            </thead>
        @endisset
        <tbody>
            @if ($hasRows)
                {{ $slot }}
            @elseif (isset($empty))
                <tr>
                    <td colspan="{{ $emptyColumns }}" class="!px-5 !py-[22px] text-center text-ink-2">{{ $empty }}</td>
                </tr>
            @endif
        </tbody>
        @isset($foot)
            <tfoot>{{ $foot }}</tfoot>
        @endisset
    </table>
</div>
