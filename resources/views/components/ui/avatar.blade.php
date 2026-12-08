{{--
    Avatar, B2 "Tinta" (mockup .avatar): initials in an inked circle, or a photo.

    Props:
    - name: full name; the initials are its first two words ("Rani Saputri" -> "RS").
    - src: optional photo URL.
    - size: sm (28px) | md (34px, default) | lg (44px).
    - decorative: true (default) hides it from screen readers, for use next to the visible name.
      false names it with `name`.
--}}
@props([
    'name' => '',
    'src' => null,
    'size' => 'md',
    'decorative' => true,
])

@php
    $initials = collect(preg_split('/\s+/', trim((string) $name)))
        ->filter()
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');

    $sizeClasses = [
        'sm' => 'size-7 text-[11.5px]',
        'md' => 'size-[34px] text-[13px]',
        'lg' => 'size-11 text-[15px]',
    ];
@endphp

<span {{ $attributes->merge($decorative ? ['aria-hidden' => 'true'] : ['role' => 'img', 'aria-label' => $name])->class([
    'inline-grid shrink-0 place-items-center overflow-hidden rounded-full border-line-thin border-ink bg-tint font-bold leading-none text-indigo-text',
    $sizeClasses[$size] ?? $sizeClasses['md'],
]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="" class="size-full object-cover">
    @else
        {{ $initials }}
    @endif
</span>
