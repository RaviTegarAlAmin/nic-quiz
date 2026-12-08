{{--
    Empty state, B2 "Tinta" (mockup .empty): dashed panel with an icon tile, a title, a line that
    says what to do next, and optional actions.

    Props:
    - title: what is empty, plainly ("Belum ada ujian untuk VIII B").
    - level: heading level 2 to 4 (default 3).
    - compact: true for use inside a card (no panel line, less padding).

    Slots: default (the next-step sentence), `icon` (an svg; default an inbox), `actions` (buttons).
--}}
@props([
    'title' => null,
    'level' => 3,
    'compact' => false,
])

@php
    $headingTag = 'h'.min(4, max(2, (int) $level));
@endphp

<div {{ $attributes->class([
    'grid justify-items-center gap-2 text-center',
    'rounded-ui border-line-thin border-dashed border-ink-2 bg-head px-5 py-[26px]' => ! $compact,
    'px-4 py-6' => $compact,
]) }}>
    <span aria-hidden="true" class="mb-1 grid size-12 place-items-center rounded-ui border-line-thin border-ink bg-sheet shadow-[2px_2px_0_var(--ink)] [&>svg]:size-6 [&>svg]:fill-none [&>svg]:stroke-current [&>svg]:stroke-2 [&>svg]:[stroke-linecap:round] [&>svg]:[stroke-linejoin:round]">
        @isset($icon)
            {{ $icon }}
        @else
            <x-ui.icon name="inbox" size="lg" />
        @endisset
    </span>
    <{{ $headingTag }} class="m-0 text-lg font-bold leading-tight [font-stretch:85%] [text-wrap:balance]">{{ $title }}</{{ $headingTag }}>
    @if ($slot->isNotEmpty())
        <p class="m-0 max-w-[44ch] text-sm text-ink-2">{{ $slot }}</p>
    @endif
    @isset($actions)
        <div class="mt-1.5 flex flex-wrap justify-center gap-2.5">{{ $actions }}</div>
    @endisset
</div>
