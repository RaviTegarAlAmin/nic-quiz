{{--
    Radio button with its label beside it, B2 "Tinta". Selected shows a filled dot ringed in the
    sheet colour, so the state never rests on colour alone. Group radios in ui.field with group,
    which gives the legend, help and the group's error:

        <x-ui.field group for="semester" label="Semester" :error="$errors->first('semester')">
            <x-ui.radio wire:model.live="semester" value="1" label="Ganjil" :invalid="$errors->has('semester')" />
            <x-ui.radio wire:model.live="semester" value="2" label="Genap" :invalid="$errors->has('semester')" />
        </x-ui.field>

    Props:
    - label: the text beside the button (tied by for/id).
    - help: a line under the label for this option, in aria-describedby.
    - invalid: error styling (the message belongs to the group).
    - preview: hover | focus. Gallery only: shows that state without a pointer or keyboard.
    Everything else (id, name, value, checked, wire:model, x-model, disabled, ...) goes on the
    <input>. The id defaults to one built from name or wire:model plus value. In an Alpine x-for
    give each copy its own id with x-bind:id (and its group x-bind:name); the label follows it.
--}}
@props([
    'label' => null,
    'help' => null,
    'invalid' => false,
    'preview' => null,
])

@php
    $fieldKey = $attributes->get('name') ?: $attributes->wire('model')->value();
    $idSource = trim(preg_replace('/[^A-Za-z0-9_]+/', '-', $fieldKey.'-'.$attributes->get('value')), '-');
    $radioId = $attributes->get('id') ?: ($idSource !== '' ? 'f-'.$idSource : 'f-'.\Illuminate\Support\Str::random(8));

    $describedBy = collect([
        $attributes->get('aria-describedby'),
        filled($help) ? $radioId.'-help' : null,
    ])->filter()->implode(' ');

    $stateClasses = match (true) {
        $invalid => 'border-bad bg-bad-bg',
        $preview === 'focus' => 'border-ink bg-sheet outline outline-2 outline-offset-2 outline-indigo',
        $preview === 'hover' => 'border-indigo bg-sheet',
        default => 'border-ink bg-sheet enabled:group-hover/radio:border-indigo',
    };

    $radioAttributes = $attributes
        ->except(['aria-describedby'])
        ->merge([
            'id' => $radioId,
            'type' => 'radio',
            'aria-invalid' => $invalid ? 'true' : null,
            'aria-describedby' => $describedBy !== '' ? $describedBy : null,
        ])
        ->class([
            'peer m-0 block size-5 cursor-pointer appearance-none rounded-full border-line-thin',
            'checked:border-indigo checked:bg-indigo',
            'focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo',
            'disabled:cursor-not-allowed disabled:border-rule disabled:bg-ground disabled:checked:border-ink-2 disabled:checked:bg-ink-2',
            $stateClasses,
        ]);
@endphp

<div class="group/radio flex min-w-0 items-start gap-2.5 has-[:disabled]:cursor-not-allowed">
    <span class="relative mt-px grid size-5 shrink-0 place-items-center">
        <input {{ $radioAttributes }}>
        <span class="pointer-events-none absolute hidden size-2 rounded-full bg-sheet peer-checked:block" aria-hidden="true"></span>
    </span>
    @if (filled($label) || filled($help))
        <x-ui.field :for="$radioId" :help="$help">
            @if (filled($label))
                <label for="{{ $radioId }}" @if ($attributes->has('x-bind:id')) x-bind:for="{{ $attributes->get('x-bind:id') }}" @endif class="cursor-pointer text-body leading-snug text-ink group-has-[:disabled]/radio:cursor-not-allowed group-has-[:disabled]/radio:text-ink-2">{{ $label }}</label>
            @endif
        </x-ui.field>
    @endif
</div>
