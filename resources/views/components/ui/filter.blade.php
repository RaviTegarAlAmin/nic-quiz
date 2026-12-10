{{--
    Compact filter select for a table toolbar, B2 "Tinta" (docs/mockups/option-b2-tinta.html,
    .tools .sel). Sized to sit beside ui.search; the label is for screen readers only, so the
    first option should say what is filtered ("Semua status"). Use ui.select in forms.

        <x-ui.filter wire:model.live="status" label="Status" placeholder="Semua status"
            :options="['active' => 'Aktif', 'never' => 'Belum login', 'inactive' => 'Nonaktif']"
            :active="$status !== ''" />

    Props:
    - label: what is filtered (required), read by screen readers.
    - options: [value => label]; the slot can hold <option> elements instead (or as well).
    - value: the selected value when options is used without wire:model or x-model.
    - placeholder: a first "" option meaning no filter, e.g. "Semua status".
    - active: tints the select while it narrows the list, so a filtered table is easy to spot.
      The selected option's text says the same, so the state is not colour alone.
    - preview: hover | focus. Gallery only: shows that state without a pointer or keyboard.
    Everything else (id, name, wire:model, x-model, disabled, ...) goes on the <select>.
--}}
@props([
    'label',
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'active' => false,
    'preview' => null,
])

@php
    $fieldName = (string) ($attributes->get('name') ?: $attributes->wire('model')->value());
    $idBase = trim(preg_replace('/[^A-Za-z0-9_]+/', '-', $fieldName), '-');
    $selectId = $attributes->get('id')
        ?: 'saring-'.($idBase !== '' ? $idBase : \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)));

    $toneClasses = $active
        ? 'border-indigo bg-tint text-indigo-text'
        : 'border-ink bg-sheet text-ink';

    $stateClasses = match ($preview) {
        'focus' => 'border-indigo outline outline-2 outline-offset-2 outline-indigo',
        'hover' => 'border-indigo'.($active ? '' : ' bg-head').' focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo',
        default => 'enabled:hover:border-indigo'.($active ? '' : ' enabled:hover:bg-head').' focus-visible:border-indigo focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo',
    };
@endphp

<div class="relative inline-flex min-w-0 max-w-full items-center">
    <label for="{{ $selectId }}" class="sr-only">{{ $label }}</label>
    <select {{ $attributes->merge(['id' => $selectId])->class([
        'h-[38px] min-w-0 max-w-full cursor-pointer appearance-none truncate rounded-ui border-line-thin py-0 pl-2.5 pr-8 text-sm font-semibold',
        'disabled:cursor-not-allowed disabled:border-rule disabled:bg-ground disabled:text-ink-2',
        $toneClasses,
        $stateClasses,
    ]) }}>
        @if (filled($placeholder))
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($value !== null && (string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
    <x-ui.icon name="chevron-down" size="sm" class="pointer-events-none absolute right-2.5" />
</div>
