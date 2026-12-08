{{--
    Autosave badge, B2 "Tinta" (mockup exam bar .save): whether the answers are on the server.

        <x-ui.exam.autosave-badge state="saved" time="09.41" />
        <x-ui.exam.autosave-badge state="saving" />
        <x-ui.exam.autosave-badge state="error" />
        <x-ui.exam.autosave-badge x-bind:data-state="saveState" />          live (Alpine)

    Props:
    - state: saved (default) | saving | error.
    - time: clock time of the last save, after the saved text ("Tersimpan otomatis 09.41").
    - savedText: default "Tersimpan otomatis" (the essay card in the mockup says "Tersimpan").

    Every state has its own icon and words, so it is not colour alone: saved is green with a
    cloud tick, saving is amber with a loader (spinning unless reduced motion is on), error is
    red with a warning sign and says that it retries. All three texts are in the markup and the
    root's data-state picks one, so a live x-bind:data-state needs no other change.
    The badge is a polite live region (role="status"). Extra attributes land on the root.
--}}
@props([
    'state' => 'saved',
    'time' => null,
    'savedText' => 'Tersimpan otomatis',
])

@php
    $state = in_array($state, ['saved', 'saving', 'error'], true) ? $state : 'saved';
@endphp

<span role="status" {{ $attributes->merge(['data-state' => $state])->class([
    'group/save inline-flex h-7 max-w-full items-center gap-[7px] whitespace-nowrap rounded border border-current px-2.5 text-[13px] font-semibold leading-none',
    'data-[state=saved]:bg-ok-bg data-[state=saved]:text-ok',
    'data-[state=saving]:bg-warn-bg data-[state=saving]:text-warn',
    'data-[state=error]:bg-bad-bg data-[state=error]:text-bad',
]) }}>
    <span class="hidden items-center gap-[7px] group-data-[state=saved]/save:inline-flex">
        <x-ui.icon name="cloud-check" size="sm" />
        <span>{{ $savedText }}@if (filled($time)) {{ $time }}@endif</span>
    </span>
    <span class="hidden items-center gap-[7px] group-data-[state=saving]/save:inline-flex">
        <x-ui.icon name="loader-circle" size="sm" class="motion-safe:animate-spin" />
        <span>Menyimpan...</span>
    </span>
    <span class="hidden items-center gap-[7px] group-data-[state=error]/save:inline-flex">
        <x-ui.icon name="triangle-alert" size="sm" />
        <span class="truncate">Gagal menyimpan, dicoba lagi</span>
    </span>
</span>
