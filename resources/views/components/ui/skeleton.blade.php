{{--
    Skeleton, B2 "Tinta": grey placeholders while content loads. Not in the mockup; built from its
    tokens (rule-soft on sheet, 6px radius). Pulses only when the user allows motion.

    Props:
    - variant: text (default, `lines` lines, the last one shorter) | block (size it with class,
      e.g. h-24) | circle (avatar, size with class, default 34px).
    - lines: number of text lines (default 1).
    - label: when given, a polite status for screen readers ("Memuat nilai"). Leave it empty when
      the surrounding region already says it is busy (aria-busy) or for repeated skeletons.

    Livewire: <x-ui.skeleton wire:loading ... /> next to the real content with wire:loading.remove.
--}}
@props([
    'variant' => 'text',
    'lines' => 1,
    'label' => null,
])

@php
    $lines = max(1, (int) $lines);
    $pieceClass = 'block bg-rule-soft motion-safe:animate-pulse';
    $callerClass = ' '.$attributes->get('class', '');
    $hasHeight = preg_match('/\s(h|size)-/', $callerClass) === 1;
@endphp

<span {{ $attributes->class([
    'min-w-0',
    'grid gap-2' => $variant === 'text',
    $pieceClass.' rounded-ui' => $variant === 'block',
    'h-16' => $variant === 'block' && ! $hasHeight,
    $pieceClass.' shrink-0 rounded-full' => $variant === 'circle',
    'size-[34px]' => $variant === 'circle' && ! $hasHeight,
]) }} @if ($label) role="status" @endif>
    @if ($variant === 'text')
        @for ($line = 1; $line <= $lines; $line++)
            <span aria-hidden="true" @class([$pieceClass, 'h-3 rounded-sm', 'w-3/5' => $lines > 1 && $line === $lines, 'w-full' => $lines === 1 || $line < $lines])></span>
        @endfor
    @endif
    @if ($label)
        <span class="sr-only">{{ $label }}</span>
    @endif
</span>
