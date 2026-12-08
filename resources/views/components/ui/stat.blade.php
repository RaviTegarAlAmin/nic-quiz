{{--
    Stat, B2 "Tinta" (mockup .stats .stat): a big number with a label and a short note.

    Props:
    - value: the number, already formatted (e.g. "79,7").
    - label: what the number counts ("Ujian Selesai").
    - hint: optional note under the label ("semester ganjil").
    - href: optional; the whole stat becomes a link with a hover and focus state.

    Slot: optional, replaces the hint (e.g. a tag). The stat has no outer border: put several in
    a row with a 1.5px ink gap so the lines also work when the row wraps, e.g.
    <div class="grid grid-cols-2 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink lg:grid-cols-4">.
--}}
@props([
    'value' => null,
    'label' => null,
    'hint' => null,
    'href' => null,
])

@php
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class([
    'grid min-w-0 grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3.5 bg-sheet px-[18px] py-3.5 text-ink no-underline',
    'hover:bg-head focus-visible:relative focus-visible:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-indigo' => $href,
]) }}>
    <span class="row-span-2 text-[46px] font-bold leading-none tabular-nums [font-stretch:80%]">{{ $value }}</span>
    <span class="self-end text-[15px] font-bold leading-tight">{{ $label }}</span>
    <span class="self-start text-[13px] leading-snug text-ink-2">{{ $slot->isEmpty() ? $hint : $slot }}</span>
</{{ $tag }}>
