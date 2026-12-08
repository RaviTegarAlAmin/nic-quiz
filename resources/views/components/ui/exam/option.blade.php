{{--
    Answer option for a multiple-choice question, B2 "Tinta" (mockup .opt): the letter in a box,
    the option text, a tick when chosen. It is a real radio button inside a <label>, so arrow keys
    move between options, Space chooses, and wire:model / x-model work as on any radio.
    Put the options of one question in components/ui/exam/question-card (it gives the radiogroup
    and its name).

        <x-ui.exam.option letter="B" name="jawaban-12" value="B" wire:model.live="answers.12">&minus;4/5</x-ui.exam.option>
        <x-ui.exam.option letter="A" name="jawaban-12" value="A" x-model="currentAnswer.answer">4/5</x-ui.exam.option>

    Props:
    - letter: the option letter (A to E), shown in the box and read before the text.
    - preview: hover | focus. Gallery only: shows that state without a pointer or keyboard.

    Chosen: indigo line and tint, the letter box filled, and a tick, so it is not colour alone.
    Disabled (after the exam is sent): grey, not clickable, the chosen one keeps its tick.
    Slot: the option text (may hold inline markup such as a formula).
    Everything else (id, name, value, checked, disabled, wire:model, x-model, x-on:change) goes
    on the <input>.
--}}
@props([
    'letter' => null,
    'preview' => null,
])

@php
    $inputAttributes = $attributes->merge(['type' => 'radio'])->class(['peer sr-only']);

    $previewClass = match ($preview) {
        'hover' => 'bg-head',
        'focus' => 'outline outline-2 outline-offset-2 outline-indigo',
        default => null,
    };
@endphp

<label @class([
    'group/option relative grid min-h-[54px] w-full cursor-pointer grid-cols-[36px_minmax(0,1fr)_22px] items-center gap-2.5 rounded-ui border-line-thin border-ink bg-sheet py-2 pl-[9px] pr-3.5 text-left text-base leading-snug text-ink sm:gap-3.5 sm:text-[17px]',
    'transition-colors duration-100 motion-reduce:transition-none [&:hover:not(:has(:checked,:disabled))]:bg-head',
    'has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-indigo',
    'has-[:checked]:border-indigo has-[:checked]:bg-tint has-[:checked]:shadow-[inset_0_0_0_1px_var(--indigo)]',
    'has-[:disabled]:cursor-not-allowed has-[:disabled]:border-rule has-[:disabled]:bg-ground has-[:disabled]:text-ink-2',
    'has-[:disabled:checked]:border-ink-2 has-[:disabled:checked]:bg-head has-[:disabled:checked]:shadow-none',
    $previewClass,
])>
    <input {{ $inputAttributes }}>
    <span @class([
        'grid size-9 place-items-center rounded-[5px] border-line-thin border-ink text-[15px] font-bold',
        'group-has-[:checked]/option:border-indigo group-has-[:checked]/option:bg-indigo group-has-[:checked]/option:text-white',
        'group-has-[:disabled]/option:border-rule group-has-[:disabled:checked]/option:border-ink-2 group-has-[:disabled:checked]/option:bg-ink-2',
    ])>{{ $letter }}<span class="sr-only">.</span></span>
    <span class="min-w-0 break-words">{{ $slot }}</span>
    <x-ui.icon name="check" class="invisible text-indigo group-has-[:checked]/option:visible group-has-[:disabled:checked]/option:text-ink-2" />
</label>
