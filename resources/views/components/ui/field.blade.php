{{--
    Form field wrapper, B2 "Tinta" (docs/mockups/option-b2-tinta.html, .field).
    Label above the control, then the error (alert icon and text, never colour alone), then help.

    Usually rendered for you: pass label, help and error to ui.input, ui.textarea, ui.select,
    ui.checkbox or ui.radio. Use it directly for a group of checkboxes or radios:

        <x-ui.field group for="jenis-kelamin" label="Jenis kelamin" :error="$errors->first('gender')">
            <x-ui.radio name="gender" value="L" label="Laki-laki" />
            <x-ui.radio name="gender" value="P" label="Perempuan" />
        </x-ui.field>

    Props:
    - for: id of the control (single field) or of the group; help and error get "<for>-help"
      and "<for>-error", which the controls put in aria-describedby.
    - label, help, error (string or list of strings; empty shows nothing).
    - required: adds "(wajib)" to the label. optional: adds "(opsional)".
    - group: renders a fieldset with a legend instead of a label, described by help and error.
    - hideLabel: keeps the label for screen readers only.
    - bindFor: Alpine expression for the label's for, when the control sits in an x-for and gets
      its id from x-bind:id (ui.input, ui.select and ui.textarea pass their x-bind:id here).
--}}
@props([
    'for' => null,
    'label' => null,
    'help' => null,
    'error' => null,
    'required' => false,
    'optional' => false,
    'group' => false,
    'hideLabel' => false,
    'bindFor' => null,
])

@php
    $errorMessages = array_values(array_filter((array) $error, fn ($message): bool => filled($message)));
    $helpId = $for ? $for.'-help' : null;
    $errorId = $for ? $for.'-error' : null;
    $describedBy = collect([
        $errorMessages ? $errorId : null,
        filled($help) ? $helpId : null,
    ])->filter()->implode(' ');

    $labelClasses = 'm-0 p-0 text-sm font-semibold text-ink'.($hideLabel ? ' sr-only' : '');
@endphp

@if ($group)
    <fieldset {{ $attributes->class('m-0 grid min-w-0 content-start gap-2 border-0 p-0') }}
        @if ($for) id="{{ $for }}" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
        @if (filled($label))
            <legend class="{{ $labelClasses }} mb-1">
                {{ $label }}
                @if ($required)<span class="font-normal text-ink-2">(wajib)</span>@endif
                @if ($optional)<span class="font-normal text-ink-2">(opsional)</span>@endif
            </legend>
        @endif
@else
    <div {{ $attributes->class('grid min-w-0 content-start gap-1.5') }}>
        @if (filled($label))
            <label @if ($for) for="{{ $for }}" @endif @if (filled($bindFor)) x-bind:for="{{ $bindFor }}" @endif class="{{ $labelClasses }}">
                {{ $label }}
                @if ($required)<span class="font-normal text-ink-2">(wajib)</span>@endif
                @if ($optional)<span class="font-normal text-ink-2">(opsional)</span>@endif
            </label>
        @endif
@endif

        {{ $slot }}

        @if ($errorMessages)
            <div @if ($errorId) id="{{ $errorId }}" @endif class="grid gap-0.5">
                @foreach ($errorMessages as $message)
                    <p class="m-0 flex items-start gap-1.5 text-meta font-semibold leading-snug text-bad">
                        <svg class="mt-px size-4 shrink-0 fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                        <span><span class="sr-only">Kesalahan: </span>{{ $message }}</span>
                    </p>
                @endforeach
            </div>
        @endif

        @if (filled($help))
            <p @if ($helpId) id="{{ $helpId }}" @endif class="m-0 text-meta leading-snug text-ink-2">{{ $help }}</p>
        @endif

@if ($group)
    </fieldset>
@else
    </div>
@endif
