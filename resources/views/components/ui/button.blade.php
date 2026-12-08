{{--
    B2 button: ink line, 2 px offset shadow that collapses when pressed, indigo focus ring.

    <x-ui.button variant="primary" icon="play">Mulai Ujian</x-ui.button>
    <x-ui.button type="submit" variant="primary" size="lg" block>Selesai &amp; Kirim</x-ui.button>
    <x-ui.button variant="danger" icon="trash" wire:click="hapus({{ $id }})" wire:confirm="Hapus?">Hapus</x-ui.button>

    variant: primary | secondary (default) | danger | ghost      size: sm | md (default) | lg
    icon / icon-end: Lucide name before / after the text (see components/ui/icon)
    disabled: grey, no shadow, not clickable. pressed: true | false renders aria-pressed (toggle).
    loading: shows a spinner in place of the icon (and loading-text in place of the text) and
        disables the button. The same look follows a data-loading attribute or an is-loading
        class, so it also works live. Always disable it too, or Enter/Space fires it again:
          Livewire  wire:click="kirim" wire:target="kirim"
                    wire:loading.attr="disabled" wire:loading.class="is-loading"
          Alpine    x-bind:data-loading="sending" x-bind:disabled="sending"
        (Livewire allows one wire:loading.attr per element, hence the class for the look.
        Alpine bindings need x-bind: or "::", because Blade reads ":attr" as PHP.)
    href: used by components/ui/link-button; renders an <a> with the same look.
--}}
@props([
    'variant' => 'secondary',
    'size' => 'md',
    'type' => 'button',
    'icon' => null,
    'iconEnd' => null,
    'loading' => false,
    'loadingText' => null,
    'disabled' => false,
    'pressed' => null,
    'block' => false,
    'href' => null,
])

@php
    $isLink = $href !== null;

    $sizeClass = match ($size) {
        'sm' => 'h-8 px-[11px] text-[13.5px]',
        'lg' => 'h-[46px] px-5 text-base',
        default => 'h-[38px] px-3.5 text-[14.5px]',
    };

    $variantClass = match ($variant) {
        'primary' => 'border-ink bg-indigo text-white hover:bg-indigo-press',
        'danger' => 'border-bad bg-sheet text-bad hover:bg-bad-bg',
        'ghost' => 'border-transparent bg-transparent text-ink hover:border-rule hover:bg-head',
        default => 'border-ink bg-sheet text-ink hover:bg-head',
    };

    $shadowClass = match (true) {
        $variant === 'ghost' => 'shadow-none',
        $variant === 'danger' && $size === 'lg' => 'shadow-[3px_3px_0_var(--bad)] active:translate-x-[3px] active:translate-y-[3px] active:shadow-none',
        $variant === 'danger' => 'shadow-[2px_2px_0_var(--bad)] active:translate-x-[2px] active:translate-y-[2px] active:shadow-none',
        $size === 'lg' => 'shadow-offset active:translate-x-[3px] active:translate-y-[3px] active:shadow-none',
        default => 'shadow-[2px_2px_0_var(--ink)] active:translate-x-[2px] active:translate-y-[2px] active:shadow-none',
    };

    $classes = [
        'group inline-flex cursor-pointer select-none items-center justify-center gap-[7px] whitespace-nowrap rounded-ui border-line-thin font-semibold leading-none no-underline',
        'transition-[transform,box-shadow,background-color,border-color] duration-100 ease-out motion-reduce:transition-none',
        'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo',
        $sizeClass,
        $variantClass,
        $shadowClass,
        'aria-pressed:border-indigo aria-pressed:bg-tint aria-pressed:text-indigo-text',
        '[&:is(:disabled,[aria-disabled=true]):not([data-loading],.is-loading)]:cursor-not-allowed [&:is(:disabled,[aria-disabled=true]):not([data-loading],.is-loading)]:border-rule [&:is(:disabled,[aria-disabled=true]):not([data-loading],.is-loading)]:bg-ground [&:is(:disabled,[aria-disabled=true]):not([data-loading],.is-loading)]:text-idle [&:is(:disabled,[aria-disabled=true]):not([data-loading],.is-loading)]:shadow-none [&:is(:disabled,[aria-disabled=true]):not([data-loading],.is-loading)]:translate-x-0 [&:is(:disabled,[aria-disabled=true]):not([data-loading],.is-loading)]:translate-y-0',
        '[&:is([data-loading],.is-loading)]:pointer-events-none [&:is([data-loading],.is-loading)]:cursor-wait',
        'w-full' => $block,
    ];
@endphp

@if ($isLink)
    <a @if ($disabled) role="link" aria-disabled="true" @else href="{{ $href }}" @endif
        {{ $attributes->class($classes) }}>
@else
    <button type="{{ $type }}" @disabled($disabled || $loading) @if ($loading) data-loading aria-busy="true" @endif
        @if ($pressed !== null) aria-pressed="{{ $pressed ? 'true' : 'false' }}" @endif
        {{ $attributes->class($classes) }}>
@endif
    @unless ($isLink)
        <x-ui.icon name="loader-circle" class="hidden motion-safe:animate-spin group-[:is([data-loading],.is-loading)]:block" />
    @endunless
    @if ($icon)
        <x-ui.icon :name="$icon" :class="Arr::toCssClasses(['group-[:is([data-loading],.is-loading)]:hidden', 'group-aria-pressed:fill-current' => in_array($icon, ['bookmark', 'flag'], true)])" />
    @endif
    @if ($loadingText)
        <span class="group-[:is([data-loading],.is-loading)]:hidden">{{ $slot }}</span>
        <span class="hidden group-[:is([data-loading],.is-loading)]:inline">{{ $loadingText }}</span>
    @else
        {{ $slot }}
    @endif
    @if ($iconEnd)
        <x-ui.icon :name="$iconEnd" />
    @endif
@if ($isLink)
    </a>
@else
    </button>
@endif
