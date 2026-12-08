{{--
    A link that looks like a button (navigation, not an action). Same variants, sizes and icons
    as components/ui/button; everything else (wire:navigate, target, x-*) passes through.

    <x-ui.link-button :href="route('student.grades')" size="sm">Lihat semua nilai</x-ui.link-button>
    <x-ui.link-button href="#ujian" variant="primary" icon="play">Mulai</x-ui.link-button>
    <x-ui.link-button href="#" disabled>Belum dibuka</x-ui.link-button>   no href, aria-disabled
--}}
@props([
    'href',
    'variant' => 'secondary',
    'size' => 'md',
    'icon' => null,
    'iconEnd' => null,
    'disabled' => false,
    'block' => false,
])

<x-ui.button :href="$href" :variant="$variant" :size="$size" :icon="$icon" :icon-end="$iconEnd" :disabled="$disabled" :block="$block" {{ $attributes }}>{{ $slot }}</x-ui.button>
