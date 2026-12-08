{{--
    Tag, B2 "Tinta" (mockup .tag and .code).

    Props:
    - status: ok | warn | bad | none (default none). The colour only repeats what the text says,
      so always give a word ("Lulus", "Remedial"), never an empty tag.
    - code: true renders the subject-code chip instead (e.g. MTK), ink on white, no status.

    Slot: the tag text. Extra attributes land on the span.
--}}
@props([
    'status' => 'none',
    'code' => false,
])

@php
    $statusClasses = [
        'ok' => 'bg-ok-bg text-ok',
        'warn' => 'bg-warn-bg text-warn',
        'bad' => 'bg-bad-bg text-bad',
        'none' => 'bg-idle-bg text-idle',
    ];
@endphp

@if ($code)
    <span {{ $attributes->class('inline-grid h-[26px] min-w-[42px] place-items-center whitespace-nowrap rounded border-line-thin border-ink bg-sheet px-1.5 text-[13px] font-bold leading-none tracking-[.03em] text-ink [font-stretch:80%]') }}>{{ $slot }}</span>
@else
    <span {{ $attributes->class([
        'inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded border border-current px-2 text-[12.5px] font-semibold leading-none',
        "before:size-1.5 before:shrink-0 before:rounded-full before:bg-current before:content-['']",
        $statusClasses[$status] ?? $statusClasses['none'],
    ]) }}>{{ $slot }}</span>
@endif
