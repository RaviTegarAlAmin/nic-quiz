{{--
    Search field for a table toolbar, B2 "Tinta" (docs/mockups/option-b2-tinta.html, .tools .search).
    A magnifier and a borderless type="search" input inside one ink box; the label is for screen
    readers only, so the placeholder says what can be searched.

        <x-ui.search wire:model.live.debounce.300ms="search" label="Cari siswa" placeholder="Cari nama atau NIS" />

    Props:
    - label: what is searched (required), read by screen readers.
    - preview: focus. Gallery only: shows that state without a keyboard.
    Everything else (id, name, value, placeholder, wire:model, x-model, disabled, ...) goes on the
    <input>. The id defaults to one built from name or wire:model.
--}}
@props([
    'label',
    'preview' => null,
])

@php
    $fieldName = (string) ($attributes->get('name') ?: $attributes->wire('model')->value());
    $idBase = trim(preg_replace('/[^A-Za-z0-9_]+/', '-', $fieldName), '-');
    $inputId = $attributes->get('id')
        ?: 'cari-'.($idBase !== '' ? $idBase : \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)));

    $boxClasses = [
        'flex h-[38px] min-w-0 max-w-[340px] flex-[1_1_220px] cursor-text items-center gap-2 rounded-ui border-line-thin bg-sheet px-2.5 text-ink',
        'has-[:disabled]:cursor-not-allowed has-[:disabled]:border-rule has-[:disabled]:bg-ground has-[:disabled]:text-ink-2',
        $preview === 'focus'
            ? 'border-indigo outline outline-2 outline-offset-2 outline-indigo'
            : 'border-ink hover:border-indigo has-[:disabled]:hover:border-rule focus-within:border-indigo focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-indigo',
    ];
@endphp

<label for="{{ $inputId }}" @class($boxClasses)>
    <x-ui.icon name="search" size="sm" />
    <span class="sr-only">{{ $label }}</span>
    <input {{ $attributes->merge([
        'id' => $inputId,
        'type' => 'search',
        'autocomplete' => 'off',
    ])->class([
        'h-full w-full min-w-0 border-0 bg-transparent p-0 text-control text-ink outline-none',
        'placeholder:text-idle disabled:cursor-not-allowed',
    ]) }}>
</label>
