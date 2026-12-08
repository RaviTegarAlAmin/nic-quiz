{{--
    Square button with only an icon. The label is required: it becomes aria-label and the tooltip.

    <x-ui.icon-button icon="pencil" label="Sunting Rani Saputri" wire:click="sunting(12)" />
    <x-ui.icon-button icon="trash" tone="danger" label="Hapus Rani Saputri" />
    <x-ui.icon-button icon="x" label="Tutup panel" x-on:click="open = false" />

    tone: default | danger (turns red on hover)      size: sm 32 px (default) | md 38 px
    disabled, pressed (true | false, aria-pressed) and loading work as in components/ui/button,
    including live loading; disable it too, or Enter/Space fires it again:
      Livewire  wire:loading.attr="disabled" wire:loading.class="is-loading" wire:target="hapus"
      Alpine    x-bind:data-loading="busy" x-bind:disabled="busy"
    href renders an <a>.
--}}
@props([
    'icon',
    'label',
    'tone' => 'default',
    'size' => 'sm',
    'type' => 'button',
    'href' => null,
    'disabled' => false,
    'loading' => false,
    'pressed' => null,
])

@php
    $classes = [
        'group inline-grid shrink-0 cursor-pointer place-items-center rounded-ui border-line-thin border-rule bg-sheet p-0 text-ink',
        'transition-colors duration-100 ease-out motion-reduce:transition-none hover:bg-head',
        'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo',
        $size === 'md' ? 'size-[38px]' : 'size-8',
        $tone === 'danger' ? 'hover:border-bad hover:bg-bad-bg hover:text-bad' : 'hover:border-ink',
        'aria-pressed:border-indigo aria-pressed:bg-tint aria-pressed:text-indigo-text',
        '[&:is(:disabled,[aria-disabled=true]):not([data-loading],.is-loading)]:cursor-not-allowed [&:is(:disabled,[aria-disabled=true]):not([data-loading],.is-loading)]:border-rule [&:is(:disabled,[aria-disabled=true]):not([data-loading],.is-loading)]:bg-ground [&:is(:disabled,[aria-disabled=true]):not([data-loading],.is-loading)]:text-idle',
        '[&:is([data-loading],.is-loading)]:pointer-events-none [&:is([data-loading],.is-loading)]:cursor-wait',
    ];
@endphp

@if ($href !== null)
    <a @if ($disabled) role="link" aria-disabled="true" @else href="{{ $href }}" @endif
        aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->class($classes) }}>
@else
    <button type="{{ $type }}" @disabled($disabled || $loading) @if ($loading) data-loading aria-busy="true" @endif
        @if ($pressed !== null) aria-pressed="{{ $pressed ? 'true' : 'false' }}" @endif
        aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->class($classes) }}>
@endif
    <x-ui.icon :name="$icon" :class="Arr::toCssClasses(['group-[:is([data-loading],.is-loading)]:hidden', 'group-aria-pressed:fill-current' => in_array($icon, ['bookmark', 'flag'], true)])" />
    <x-ui.icon name="loader-circle" class="hidden motion-safe:animate-spin group-[:is([data-loading],.is-loading)]:block" />
@if ($href !== null)
    </a>
@else
    </button>
@endif
