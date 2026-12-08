{{--
    Alert, B2 "Tinta" (mockup .alert): a message that stays in the page, in a full 1.5px frame of
    its status colour with a leading icon. Each status has its own icon and a hidden word
    ("Kesalahan:"), so the meaning never rests on colour alone.

        <x-ui.alert>Periksa 1 isian sebelum menyimpan.</x-ui.alert>
        <x-ui.alert status="warn" title="Ujian ditunda pengawas">Jawabanmu tersimpan. ...</x-ui.alert>
        <x-ui.alert status="bad" title="Data siswa belum tersimpan" :messages="$errors->all()" />
        <x-ui.alert status="ok" dismissible wire:key="sukses">Nilai UH Bab 3 sudah dibuka.</x-ui.alert>

    Props:
    - status: bad (default, as in the mockup) | warn | ok | info.
    - title: a bold first line. Without it the slot itself is bold, in the status colour.
    - messages: a list (e.g. validation errors) shown as bullets under the text.
    - dismissible: adds a close button (Alpine); closing hides it and dispatches "alert-closed".
    - live: true (default) announces it: role="alert" for bad, role="status" for the others.
      Set false for an alert that is simply part of the page on load.

    Slots: default (the message), `actions` (buttons or links under the text).
    Extra attributes (id, wire:key, x-show, ...) land on the outer element.
--}}
@props([
    'status' => 'bad',
    'title' => null,
    'messages' => [],
    'dismissible' => false,
    'live' => true,
])

@php
    $statuses = [
        'bad' => ['icon' => 'circle-alert', 'word' => 'Kesalahan:', 'classes' => 'border-bad bg-bad-bg text-bad', 'role' => 'alert'],
        'warn' => ['icon' => 'triangle-alert', 'word' => 'Peringatan:', 'classes' => 'border-warn bg-warn-bg text-warn', 'role' => 'status'],
        'ok' => ['icon' => 'circle-check', 'word' => 'Berhasil:', 'classes' => 'border-ok bg-ok-bg text-ok', 'role' => 'status'],
        'info' => ['icon' => 'info', 'word' => 'Info:', 'classes' => 'border-indigo bg-tint text-indigo-text', 'role' => 'status'],
    ];
    $config = $statuses[$status] ?? $statuses['bad'];

    $messageList = array_values(array_filter((array) $messages, fn ($message): bool => filled($message)));
    $hasTitle = filled($title);
    $hasBody = $slot->hasActualContent();

    $rootAttributes = [
        'role' => $live ? $config['role'] : null,
    ];
    if ($dismissible) {
        $rootAttributes['x-data'] = '{ shown: true }';
        $rootAttributes['x-show'] = 'shown';
    }
@endphp

<div {{ $attributes->merge($rootAttributes)->class([
    'flex items-start gap-[9px] rounded-ui border-line-thin px-3 py-2.5 text-[13.5px] leading-snug',
    $config['classes'],
]) }}>
    <x-ui.icon :name="$config['icon']" class="mt-px" />
    <div class="grid min-w-0 flex-1 gap-1">
        <span class="sr-only">{{ $config['word'] }}</span>
        @if ($hasTitle)
            <p class="m-0 font-semibold">{{ $title }}</p>
            @if ($hasBody)
                <div class="text-ink">{{ $slot }}</div>
            @endif
        @elseif ($hasBody)
            <div class="font-semibold">{{ $slot }}</div>
        @endif
        @if ($messageList !== [])
            <ul class="m-0 grid list-disc gap-0.5 pl-5 text-ink marker:text-current">
                @foreach ($messageList as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
        @isset($actions)
            <div class="mt-1.5 flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>
    @if ($dismissible)
        <button type="button" aria-label="Tutup pesan" title="Tutup pesan"
            x-on:click="shown = false; $dispatch('alert-closed')"
            class="-my-1 -mr-1.5 grid size-7 shrink-0 cursor-pointer place-items-center rounded-ui border-0 bg-transparent p-0 text-current transition-colors duration-100 hover:bg-sheet focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-indigo motion-reduce:transition-none">
            <x-ui.icon name="x" size="sm" />
        </button>
    @endif
</div>
