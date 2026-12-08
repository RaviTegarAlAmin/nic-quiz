{{--
    Checkbox with its label beside it, B2 "Tinta" (docs/mockups/option-b2-tinta.html,
    input[type="checkbox"]). Checked shows a tick, so the state never rests on colour alone.

        <x-ui.checkbox wire:model.live="selected" value="{{ $student->id }}" label="Pilih {{ $student->name }}" />

    Props:
    - label: the text beside the box (tied by for/id). No label: give aria-label (e.g. in a table).
    - help, error, invalid: as ui.input; help and error sit under the label, in aria-describedby.
    - preview: hover | focus. Gallery only: shows that state without a pointer or keyboard.
    Everything else (id, name, value, checked, wire:model, x-model, disabled, ...) goes on the
    <input>. The id defaults to one built from name or wire:model plus value. Errors are read with
    the dot key of the name: "classrooms[]" reads "classrooms", "answers[12][]" reads "answers.12".
--}}
@props([
    'label' => null,
    'help' => null,
    'error' => null,
    'invalid' => false,
    'required' => false,
    'preview' => null,
])

@php
    $fieldKey = $attributes->get('name') ?: $attributes->wire('model')->value();
    $idSource = trim(preg_replace('/[^A-Za-z0-9_]+/', '-', $fieldKey.'-'.$attributes->get('value')), '-');
    $checkboxId = $attributes->get('id') ?: ($idSource !== '' ? 'f-'.$idSource : 'f-'.\Illuminate\Support\Str::random(8));

    $errorKey = trim(preg_replace('/\[([^\]]*)\]/', '.$1', (string) $fieldKey), '.');
    $errorMessages = $error ?? (isset($errors) && $errorKey !== '' ? $errors->get($errorKey) : []);
    $errorMessages = array_values(array_filter((array) $errorMessages, fn ($message): bool => filled($message)));
    $isInvalid = $invalid || $errorMessages !== [];

    $describedBy = collect([
        $attributes->get('aria-describedby'),
        $errorMessages ? $checkboxId.'-error' : null,
        filled($help) ? $checkboxId.'-help' : null,
    ])->filter()->implode(' ');

    $stateClasses = match (true) {
        $isInvalid => 'border-bad bg-bad-bg',
        $preview === 'focus' => 'border-ink bg-sheet outline outline-2 outline-offset-2 outline-indigo',
        $preview === 'hover' => 'border-indigo bg-sheet',
        default => 'border-ink bg-sheet enabled:group-hover/check:border-indigo',
    };

    $checkboxAttributes = $attributes
        ->except(['aria-describedby'])
        ->merge([
            'id' => $checkboxId,
            'type' => 'checkbox',
            'required' => $required,
            'aria-invalid' => $isInvalid ? 'true' : null,
            'aria-describedby' => $describedBy !== '' ? $describedBy : null,
        ])
        ->class([
            'peer m-0 block size-5 cursor-pointer appearance-none rounded border-line-thin',
            'checked:border-indigo checked:bg-indigo',
            'focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo',
            'disabled:cursor-not-allowed disabled:border-rule disabled:bg-ground disabled:checked:border-ink-2 disabled:checked:bg-ink-2',
            $stateClasses,
        ]);

    $hasText = filled($label) || filled($help) || $errorMessages !== [];
@endphp

<div class="group/check flex min-w-0 items-start gap-2.5 has-[:disabled]:cursor-not-allowed">
    <span class="relative mt-px grid size-5 shrink-0 place-items-center">
        <input {{ $checkboxAttributes }}>
        <svg class="pointer-events-none absolute hidden size-3.5 fill-none stroke-current stroke-[3] text-sheet [stroke-linecap:round] [stroke-linejoin:round] peer-checked:block" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
    </span>
    @if ($hasText)
        <x-ui.field :for="$checkboxId" :help="$help" :error="$errorMessages">
            @if (filled($label))
                <label for="{{ $checkboxId }}" class="cursor-pointer text-[15px] leading-snug text-ink group-has-[:disabled]/check:cursor-not-allowed group-has-[:disabled]/check:text-ink-2">
                    {{ $label }}
                    @if ($required)<span class="text-ink-2">(wajib)</span>@endif
                </label>
            @endif
        </x-ui.field>
    @endif
</div>
