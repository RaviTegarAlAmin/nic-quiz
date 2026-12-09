{{--
    File drop zone, B2 "Tinta", for the upload dialogs (students and teachers from Excel).
    A real <input type="file"> (visually hidden, still in the tab order) with a dashed zone as its
    label: click, Enter or Space opens the file picker, and a file dropped on the zone is put into
    the input and fires "change", so wire:model uploads it as if it had been picked.

        <x-ui.file-drop wire:model="excelFile" accept=".xlsx,.xls" label="File Excel siswa"
            help="Format .xlsx atau .xls, paling besar 10 MB."
            :file-name="$excelFile?->getClientOriginalName()" />

    States: idle; drag-over (a file is held over the zone); file chosen (fileName, or the name
    the browser reports after a pick or drop); error (an error message or invalid); disabled.

    Props:
    - label: what file is asked for (required), the input's name. help, error, invalid, required:
      as ui.input; the error is read from the errors for the input's name or wire:model.
    - prompt: the main line in the zone (default "Seret file ke sini").
    - fileName, fileSize: the chosen file, shown in place of the prompt (fileSize as text, "48 KB").
    - disabled: no picking and no dropping.
    - preview: drag. Gallery only: shows the drag-over state without a file held over it.
    Everything else (id, name, accept, wire:model, multiple, ...) goes on the <input>. The id
    defaults to one built from name or wire:model.
--}}
@props([
    'label',
    'help' => null,
    'error' => null,
    'invalid' => false,
    'required' => false,
    'prompt' => 'Seret file ke sini',
    'fileName' => null,
    'fileSize' => null,
    'disabled' => false,
    'preview' => null,
])

@php
    $fieldName = (string) ($attributes->get('name') ?: $attributes->wire('model')->value());
    $errorKey = trim(preg_replace('/\[([^\]]*)\]/', '.$1', $fieldName), '.');
    $idBase = trim(preg_replace('/[^A-Za-z0-9_]+/', '-', $errorKey), '-');
    $inputId = $attributes->get('id')
        ?: 'f-'.($idBase !== '' ? $idBase : \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)));

    $errorMessages = $error ?? (isset($errors) && $errorKey !== '' ? $errors->get($errorKey) : []);
    $errorMessages = array_values(array_filter((array) $errorMessages, fn ($message): bool => filled($message)));
    $isInvalid = $invalid || $errorMessages !== [];
    $hasFile = filled($fileName);

    $describedBy = collect([
        $attributes->get('aria-describedby'),
        $errorMessages ? $inputId.'-error' : null,
        filled($help) ? $inputId.'-help' : null,
    ])->filter()->implode(' ');

    $inputAttributes = $attributes
        ->except(['aria-describedby'])
        ->merge([
            'id' => $inputId,
            'type' => 'file',
            'required' => $required,
            'disabled' => $disabled,
            'aria-invalid' => $isInvalid ? 'true' : null,
            'aria-describedby' => $describedBy !== '' ? $describedBy : null,
        ])
        ->class('peer sr-only');

    $zoneTone = match (true) {
        $disabled => 'cursor-not-allowed border-rule bg-ground text-ink-2',
        $isInvalid => 'cursor-pointer border-bad bg-sheet hover:bg-head',
        default => 'cursor-pointer border-ink bg-sheet hover:border-indigo hover:bg-head',
    };

    $tileTone = match (true) {
        $disabled => 'border-rule bg-ground text-idle',
        $isInvalid => 'border-bad bg-bad-bg text-bad shadow-[2px_2px_0_var(--bad)]',
        $hasFile => 'border-ink bg-ok-bg text-ok shadow-[2px_2px_0_var(--ink)]',
        default => 'border-ink bg-sheet text-ink shadow-[2px_2px_0_var(--ink)]',
    };
@endphp

<x-ui.field :for="$inputId" :label="$label" :help="$help" :error="$errorMessages" :required="$required">
    <div x-data="{ dragging: {{ $preview === 'drag' ? 'true' : 'false' }}, chosen: @js($hasFile ? (string) $fileName : null), size: @js($hasFile ? $fileSize : null) }"
        x-on:dragenter.prevent="dragging = ! $refs.input.disabled"
        x-on:dragover.prevent="dragging = ! $refs.input.disabled"
        x-on:dragleave="if (! $el.contains($event.relatedTarget)) dragging = false"
        x-on:drop.prevent="dragging = false; if (! $refs.input.disabled && $event.dataTransfer.files.length) { $refs.input.files = $event.dataTransfer.files; $refs.input.dispatchEvent(new Event('change', { bubbles: true })); }"
        class="min-w-0">
        <input x-ref="input" x-on:change="if ($event.target.files.length) { chosen = $event.target.files[0].name; size = null; }" {{ $inputAttributes }}>
        <label for="{{ $inputId }}"
            @if ($preview === 'drag') data-dragging @endif
            x-bind:data-dragging="dragging"
            @class([
                'group/drop flex min-h-[148px] min-w-0 flex-col items-center justify-center gap-3 rounded-ui border-line-thin border-dashed px-5 py-6 text-center',
                'transition-[background-color,border-color] duration-100 ease-out motion-reduce:transition-none',
                'peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-indigo',
                $zoneTone,
                'data-[dragging]:border-solid data-[dragging]:border-indigo data-[dragging]:bg-tint' => ! $disabled,
            ])>
            <span aria-hidden="true" @class([
                'grid size-11 place-items-center rounded-ui border-line-thin',
                'transition-[transform,box-shadow,background-color] duration-100 ease-out motion-reduce:transition-none',
                $tileTone,
                'group-data-[dragging]/drop:translate-x-[2px] group-data-[dragging]/drop:translate-y-[2px] group-data-[dragging]/drop:border-ink group-data-[dragging]/drop:bg-indigo group-data-[dragging]/drop:text-white group-data-[dragging]/drop:shadow-none' => ! $disabled,
            ])>
                <span x-show="! chosen" class="group-data-[dragging]/drop:hidden" @if ($hasFile) style="display: none" @endif><x-ui.icon name="file-up" class="block" /></span>
                <span x-show="chosen" class="group-data-[dragging]/drop:hidden" @unless ($hasFile) style="display: none" @endunless><x-ui.icon :name="$isInvalid ? 'circle-alert' : 'check'" class="block" /></span>
                <x-ui.icon name="download" class="hidden group-data-[dragging]/drop:block" />
            </span>

            {{-- Nothing chosen: the prompt. Hidden from screen readers, which hear the label and help. --}}
            <span aria-hidden="true" x-show="! chosen" class="grid gap-0.5 group-data-[dragging]/drop:hidden" @if ($hasFile) style="display: none" @endif>
                <span class="font-semibold text-ink">{{ $prompt }}</span>
                <span class="text-meta text-ink-2">atau <span @class(['font-semibold underline underline-offset-2', 'text-indigo-text' => ! $disabled])>pilih dari komputer</span></span>
            </span>

            {{-- A file chosen: its name, part of the input's accessible name. --}}
            <span x-show="chosen" class="grid min-w-0 max-w-full gap-0.5 group-data-[dragging]/drop:hidden" @unless ($hasFile) style="display: none" @endunless>
                <span class="sr-only">File dipilih:</span>
                <span class="truncate font-semibold text-ink" x-text="chosen">{{ $fileName }}</span>
                <span class="text-meta text-ink-2">
                    <span x-show="size" x-text="size + ', '" @unless (filled($fileSize)) style="display: none" @endunless>{{ $fileSize }}, </span>
                    @unless ($disabled)
                        <span class="font-semibold text-indigo-text underline underline-offset-2">ganti file</span>
                    @endunless
                </span>
            </span>

            <span aria-hidden="true" class="hidden font-semibold text-indigo-text group-data-[dragging]/drop:block">Lepaskan untuk memilih file ini</span>
        </label>
    </div>
</x-ui.field>
