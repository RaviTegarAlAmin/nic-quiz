{{--
    Text input, B2 "Tinta" (docs/mockups/option-b2-tinta.html, .field input).

        <x-ui.input wire:model.blur="form.name" label="Nama" help="Sesuai rapor." required />

    Props:
    - label, help, required, optional, hideLabel: passed to ui.field. With a label, help or error
      message the input is wrapped in ui.field, which ties them to it by id; otherwise it is bare
      (give it an aria-label).
    - error: message(s) to show; by default the errors for the input's name or wire:model.
    - invalid: error styling without a message (e.g. when a group shows the message).
    - preview: hover | focus. Gallery only: shows that state without a pointer or keyboard.
    Everything else (id, name, type, value, placeholder, wire:model, x-model, disabled, ...) goes
    on the <input>. The id defaults to one built from name or wire:model; a list name such as
    "scores[]" gets a random suffix so rows never share an id (pass id when it must be stable).
    Errors are read with the dot key of the name: "answers[12]" reads "answers.12".
    In an Alpine x-for give each copy its own id with x-bind:id; the label follows it.
--}}
@props([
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
    $inputId = $attributes->get('id')
        ?: collect(['f', $idBase, $needsUniqueSuffix ? \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)) : null])->filter()->implode('-');

    $errorMessages = $error ?? (isset($errors) && $errorKey !== '' ? $errors->get($errorKey) : []);
    $errorMessages = array_values(array_filter((array) $errorMessages, fn ($message): bool => filled($message)));
    $isInvalid = $invalid || $errorMessages !== [];
    $hasField = filled($label) || filled($help) || $errorMessages !== [];

    $describedBy = collect([
        $attributes->get('aria-describedby'),
        $errorMessages ? $inputId.'-error' : null,
        filled($help) ? $inputId.'-help' : null,
    ])->filter()->implode(' ');

    $stateClasses = match (true) {
        $isInvalid => 'border-bad focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-indigo',
        $preview === 'focus' => 'border-indigo outline outline-2 outline-offset-2 outline-indigo',
        $preview === 'hover' => 'border-indigo focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-indigo',
        default => 'border-ink enabled:hover:border-indigo focus:border-indigo focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-indigo',
    };

    $inputAttributes = $attributes
        ->except(['aria-describedby'])
        ->merge([
            'id' => $inputId,
            'type' => 'text',
            'required' => $required,
            'aria-invalid' => $isInvalid ? 'true' : null,
            'aria-describedby' => $describedBy !== '' ? $describedBy : null,
        ])
        ->class([
            'block h-10 w-full min-w-0 rounded-ui border-line-thin bg-sheet px-3 text-body text-ink',
            'placeholder:text-idle',
            'disabled:cursor-not-allowed disabled:border-rule disabled:bg-ground disabled:text-ink-2',
            $stateClasses,
        ]);
@endphp

@if ($hasField)
    <x-ui.field :for="$inputId" :bind-for="$attributes->get('x-bind:id')" :label="$label" :help="$help" :error="$errorMessages" :required="$required" :optional="$optional" :hide-label="$hideLabel">
        <input {{ $inputAttributes }}>
    </x-ui.field>
@else
    <input {{ $inputAttributes }}>
@endif
