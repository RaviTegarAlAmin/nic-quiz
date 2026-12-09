{{--
    Select, B2 "Tinta" (docs/mockups/option-b2-tinta.html, .field select and .sel).

        <x-ui.select wire:model.live="classroomId" label="Kelas" :options="$classrooms" placeholder="Pilih kelas" />
        <x-ui.select name="gender" label="Jenis kelamin"><option value="L">Laki-laki</option>...</x-ui.select>

    Props:
    - options: [value => label]; the slot can hold <option> elements instead (or as well).
    - value: the selected value when options is used without wire:model or x-model.
    - placeholder: a first empty option ("" value), e.g. "Pilih kelas".
    - label, help, error, invalid, required, optional, hideLabel, preview: as ui.input.
    Everything else (id, name, wire:model, x-model, disabled, ...) goes on the <select>.
    Default id and error key: as ui.input. In an Alpine x-for, x-bind:id as in ui.input.
--}}
@props([
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'label' => null,
    'help' => null,
    'error' => null,
    'invalid' => false,
    'required' => false,
    'optional' => false,
    'hideLabel' => false,
    'preview' => null,
])

@php
    $fieldName = (string) ($attributes->get('name') ?: $attributes->wire('model')->value());
    $errorKey = trim(preg_replace('/\[([^\]]*)\]/', '.$1', $fieldName), '.');
    $idBase = trim(preg_replace('/[^A-Za-z0-9_]+/', '-', $errorKey), '-');
    $needsUniqueSuffix = $idBase === '' || str_ends_with($fieldName, '[]');
    $selectId = $attributes->get('id')
        ?: collect(['f', $idBase, $needsUniqueSuffix ? \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)) : null])->filter()->implode('-');

    $errorMessages = $error ?? (isset($errors) && $errorKey !== '' ? $errors->get($errorKey) : []);
    $errorMessages = array_values(array_filter((array) $errorMessages, fn ($message): bool => filled($message)));
    $isInvalid = $invalid || $errorMessages !== [];

    $describedBy = collect([
        $attributes->get('aria-describedby'),
        $errorMessages ? $selectId.'-error' : null,
        filled($help) ? $selectId.'-help' : null,
    ])->filter()->implode(' ');

    $stateClasses = match (true) {
        $isInvalid => 'border-bad focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-indigo',
        $preview === 'focus' => 'border-indigo outline outline-2 outline-offset-2 outline-indigo',
        $preview === 'hover' => 'border-indigo bg-head focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-indigo',
        default => 'border-ink enabled:hover:border-indigo enabled:hover:bg-head focus:border-indigo focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-indigo',
    };

    $selectAttributes = $attributes
        ->except(['aria-describedby'])
        ->merge([
            'id' => $selectId,
            'required' => $required,
            'aria-invalid' => $isInvalid ? 'true' : null,
            'aria-describedby' => $describedBy !== '' ? $describedBy : null,
        ])
        ->class([
            'block h-10 w-full min-w-0 cursor-pointer appearance-none rounded-ui border-line-thin bg-sheet py-0 pl-3 pr-9 text-body text-ink',
            'disabled:cursor-not-allowed disabled:border-rule disabled:bg-ground disabled:text-ink-2',
            $stateClasses,
        ]);
@endphp

<x-ui.field :for="$selectId" :bind-for="$attributes->get('x-bind:id')" :label="$label" :help="$help" :error="$errorMessages" :required="$required" :optional="$optional" :hide-label="$hideLabel">
    <div class="relative min-w-0">
        <select {{ $selectAttributes }}>
            @if (filled($placeholder))
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected($value !== null && (string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
            {{ $slot }}
        </select>
        <svg class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 fill-none stroke-current stroke-2 text-ink [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </div>
</x-ui.field>
