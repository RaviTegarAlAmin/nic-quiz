{{--
    Multi-line text, B2 "Tinta" (docs/mockups/option-b2-tinta.html, .essay textarea).

        <x-ui.textarea wire:model.live.debounce.500ms="answer" label="Jawaban esai" rows="6" />

    Props: as ui.input (label, help, error, invalid, required, optional, hideLabel, preview).
    The slot is the initial text (leave it empty with wire:model or x-model).
    Everything else (id, name, rows, maxlength, wire:model, x-model, disabled, ...) goes on the
    <textarea>. Default id and error key: as ui.input. In an Alpine x-for, x-bind:id as in ui.input.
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
    $textareaId = $attributes->get('id')
        ?: collect(['f', $idBase, $needsUniqueSuffix ? \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)) : null])->filter()->implode('-');

    $errorMessages = $error ?? (isset($errors) && $errorKey !== '' ? $errors->get($errorKey) : []);
    $errorMessages = array_values(array_filter((array) $errorMessages, fn ($message): bool => filled($message)));
    $isInvalid = $invalid || $errorMessages !== [];
    $hasField = filled($label) || filled($help) || $errorMessages !== [];

    $describedBy = collect([
        $attributes->get('aria-describedby'),
        $errorMessages ? $textareaId.'-error' : null,
        filled($help) ? $textareaId.'-help' : null,
    ])->filter()->implode(' ');

    $stateClasses = match (true) {
        $isInvalid => 'border-bad focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-indigo',
        $preview === 'focus' => 'border-indigo outline outline-2 outline-offset-2 outline-indigo',
        $preview === 'hover' => 'border-indigo focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-indigo',
        default => 'border-ink enabled:hover:border-indigo focus:border-indigo focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-indigo',
    };

    $textareaAttributes = $attributes
        ->except(['aria-describedby'])
        ->merge([
            'id' => $textareaId,
            'rows' => 5,
            'required' => $required,
            'aria-invalid' => $isInvalid ? 'true' : null,
            'aria-describedby' => $describedBy !== '' ? $describedBy : null,
        ])
        ->class([
            'block min-h-32 w-full min-w-0 resize-y rounded-ui border-line-thin bg-sheet px-3.5 py-3 text-body leading-relaxed text-ink',
            'placeholder:text-idle',
            'disabled:cursor-not-allowed disabled:resize-none disabled:border-rule disabled:bg-ground disabled:text-ink-2',
            $stateClasses,
        ]);
@endphp

@if ($hasField)
    <x-ui.field :for="$textareaId" :bind-for="$attributes->get('x-bind:id')" :label="$label" :help="$help" :error="$errorMessages" :required="$required" :optional="$optional" :hide-label="$hideLabel">
        <textarea {{ $textareaAttributes }}>{{ $slot }}</textarea>
    </x-ui.field>
@else
    <textarea {{ $textareaAttributes }}>{{ $slot }}</textarea>
@endif
