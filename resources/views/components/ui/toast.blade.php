{{--
    Toast, B2 "Tinta": one notice in the layout's toast area (components/layouts/student, which is
    the aria-live region; do not add another). Each type has its own icon shape and a hidden
    status word for screen readers, so the colour is never the only signal.

    <x-ui.toast type="ok">Jawaban tersimpan.</x-ui.toast>
    <x-ui.toast type="bad" title="Jawaban belum terkirim">Periksa koneksi internet, lalu coba lagi.
        <x-slot:action><x-ui.button size="sm" wire:click="kirimUlang">Coba lagi</x-ui.button></x-slot:action>
    </x-ui.toast>
    From anywhere: $dispatch('toast', { type: 'ok', message: 'Jawaban tersimpan.' }) (see the layout).

    Props:
    - type: ok | warn | bad | info (default).
    - title: bold first line; the slot then becomes the detail line. Without it the slot is bold.
    - dismissible: false hides the close button. The close button hides the toast and dispatches
      `toast-closed`.

    Slots: default (message), `action` (one small button under the message).
--}}
@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => true,
])

@php
    $typeStyle = match ($type) {
        'ok' => ['icon' => 'circle-check', 'class' => 'bg-ok-bg text-ok', 'bar' => 'before:bg-ok', 'word' => 'Berhasil'],
        'warn' => ['icon' => 'triangle-alert', 'class' => 'bg-warn-bg text-warn', 'bar' => 'before:bg-warn', 'word' => 'Perhatian'],
        'bad' => ['icon' => 'circle-alert', 'class' => 'bg-bad-bg text-bad', 'bar' => 'before:bg-bad', 'word' => 'Gagal'],
        default => ['icon' => 'info', 'class' => 'bg-tint text-indigo-text', 'bar' => 'before:bg-indigo', 'word' => 'Info'],
    };
@endphp

<div x-data="{ shown: true }" x-show="shown" x-transition.opacity.duration.150ms
    {{ $attributes->class([
        'pointer-events-auto relative flex min-w-0 items-start gap-3 overflow-hidden rounded-ui border-line border-ink bg-sheet py-3 pl-5 pr-3 text-ink shadow-offset',
        "before:absolute before:inset-y-0 before:left-0 before:w-1.5 before:content-['']",
        $typeStyle['bar'],
    ]) }}>
    <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full {{ $typeStyle['class'] }}">
        <x-ui.icon :name="$typeStyle['icon']" />
    </span>

    <div class="grid min-w-0 flex-1 gap-0.5 pt-1">
        <p class="m-0 font-semibold leading-snug">
            <span class="sr-only">{{ $typeStyle['word'] }}: </span>{{ $title ?? $slot }}
        </p>
        @if ($title && $slot->isNotEmpty())
            <p class="m-0 text-sm text-ink-2">{{ $slot }}</p>
        @endif
        @isset($action)
            <div class="mt-1.5 flex flex-wrap gap-2">{{ $action }}</div>
        @endisset
    </div>

    @if ($dismissible)
        <x-ui.icon-button icon="x" label="Tutup pemberitahuan" x-on:click="shown = false; $dispatch('toast-closed')" />
    @endif
</div>
