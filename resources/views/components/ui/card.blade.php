{{--
    Card, B2 "Tinta" (mockup .frame / .box with .box-head).

    Props:
    - title: heading text in the card head; no head when empty and no `head` slot is given.
    - level: heading level of the title, 2 to 4 (default 3).
    - variant: box (1.5px line, no shadow, default; the mockup's content cards) | frame (2px
      line and offset shadow; a card that is the whole screen, such as the login sheet).
    - flush: true drops the body padding (for lists and tables that run to the edge).

    Slots: default (body), `head` (replaces the title), `actions` (right side of the head),
    `footer` (grey strip under the body).
    Extra attributes (id, aria-*, wire:*, x-*) land on the outer element. With an `id` and a
    title the card is a <section> labelled by its heading (`<id>-judul`), otherwise a <div>.
--}}
@props([
    'title' => null,
    'level' => 3,
    'variant' => 'box',
    'flush' => false,
])

@php
    $headingTag = 'h'.min(4, max(2, (int) $level));
    $hasHead = filled($title) || isset($head) || isset($actions);
    $headingId = filled($title) && $attributes->has('id') ? $attributes->get('id').'-judul' : null;
    $wrapperTag = $headingId ? 'section' : 'div';
@endphp

<{{ $wrapperTag }} {{ $attributes->merge($headingId ? ['aria-labelledby' => $headingId] : [])->class([
    'min-w-0 overflow-hidden rounded-ui border-ink bg-sheet text-ink',
    'border-line shadow-offset' => $variant !== 'box',
    'border-line-thin' => $variant === 'box',
]) }}>
    @if ($hasHead)
        <div class="flex flex-wrap items-center justify-between gap-3 border-b-line-thin border-ink bg-head px-4 py-3">
            @isset($head)
                {{ $head }}
            @else
                <{{ $headingTag }} @if ($headingId) id="{{ $headingId }}" @endif class="m-0 min-w-0 text-lg font-bold leading-tight [font-stretch:85%]">{{ $title }}</{{ $headingTag }}>
            @endisset
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div @class(['min-w-0', 'px-4 py-3.5' => ! $flush])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="flex flex-wrap items-center justify-between gap-3 border-t-line-thin border-ink bg-head px-4 py-2.5 text-meta text-ink-2">
            {{ $footer }}
        </div>
    @endisset
</{{ $wrapperTag }}>
