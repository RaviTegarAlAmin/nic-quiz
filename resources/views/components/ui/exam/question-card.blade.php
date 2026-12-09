{{--
    Question card, B2 "Tinta" (mockup exam page .q): head with "Pertanyaan 12 dari 28", the
    answer type and actions (flag), the question text, the answer area, and a grey footer.

        <x-ui.exam.question-card :number="12" :total="28" type="multiple_choice">
            <x-slot:question>Diketahui sin α = 3/5 ...</x-slot:question>
            <x-slot:actions>
                <x-ui.button size="sm" icon="bookmark" :pressed="$flagged" wire:click="tandai(12)">Tandai soal</x-ui.button>
            </x-slot:actions>
            <x-ui.exam.option letter="A" name="jawaban-12" value="A" wire:model.live="answers.12">4/5</x-ui.exam.option>
            ...
            <x-slot:footer>...Hapus pilihan, Kembali, Lanjut...</x-slot:footer>
        </x-ui.exam.question-card>

    Props:
    - number, total: the question number and the number of questions.
    - type: multiple_choice | essay (the values questions.type uses). Sets the tag ("Pilihan
      ganda", "Esai"); multiple_choice wraps the slot in a radiogroup named by the heading and the
      question text.
    - id: default "soal-<number>". Stable, so components/ui/exam/question-grid links to it
      ("#soal-12") whatever the type. The card takes focus when a grid number is followed
      (tabindex="-1") and shows an indigo outline while it is the URL target.
    - level: heading level 2 to 4 (default 2).
    - liveNumber, liveType: Alpine expressions, for one card that shows whichever question is
      current (resources/js/exam-attempt.js: "currentIndex + 1", "currentQuestion?.type"). The
      number in the heading, the type tag, data-question, data-type and the radiogroup follow
      them; number and type stay the first paint. Give such a card a fixed `id`.

    Slots: `question` (the text; may be HTML from the question editor), default (options, or the
    essay textarea and its notes), `actions` (head, right: flag button, autosave badge),
    `footer` (grey strip: clear, back, next).
    Extra attributes (wire:key, x-*, data-*) land on the <article>.
--}}
@props([
    'number',
    'total' => null,
    'type' => 'multiple_choice',
    'level' => 2,
    'liveNumber' => null,
    'liveType' => null,
])

@php
    $cardId = $attributes->get('id') ?: 'soal-'.$number;
    $headingId = $cardId.'-judul';
    $questionId = $cardId.'-teks';
    $headingTag = 'h'.min(4, max(2, (int) $level));
    $isEssay = $type === 'essay';
    $typeLabel = $isEssay ? 'Esai' : 'Pilihan ganda';

    $liveAttributes = [];
    $liveIsEssay = filled($liveType) ? "(({$liveType}) === 'essay')" : null;
    if (filled($liveNumber)) {
        $liveAttributes['x-bind:data-question'] = $liveNumber;
    }
    if ($liveIsEssay) {
        $liveAttributes['x-bind:data-type'] = "{$liveIsEssay} ? 'essay' : 'multiple_choice'";
    }
@endphp

<article {{ $attributes->merge([
    'id' => $cardId,
    'tabindex' => '-1',
    'aria-labelledby' => $headingId,
    'data-question' => $number,
    'data-type' => $isEssay ? 'essay' : 'multiple_choice',
] + $liveAttributes)->class([
    'min-w-0 scroll-mt-20 overflow-hidden rounded-ui border-line border-ink bg-sheet text-ink shadow-offset',
    'target:outline target:outline-[3px] target:outline-offset-[3px] target:outline-indigo',
]) }}>
    <div class="flex flex-wrap items-center gap-3 border-b-line-thin border-ink px-3.5 py-3 sm:px-[18px]">
        <{{ $headingTag }} id="{{ $headingId }}" class="m-0 text-lg font-bold leading-tight [font-stretch:85%]">
            Pertanyaan @if (filled($liveNumber))<span x-text="{{ $liveNumber }}">{{ $number }}</span>@else{{ $number }}@endif @if ($total)
                <span class="font-medium text-ink-2">dari {{ $total }}</span>
            @endif
        </{{ $headingTag }}>
        @if ($liveIsEssay)
            <x-ui.tag><span x-text="{{ $liveIsEssay }} ? 'Esai' : 'Pilihan ganda'">{{ $typeLabel }}</span></x-ui.tag>
        @else
            <x-ui.tag>{{ $typeLabel }}</x-ui.tag>
        @endif
        @isset($actions)
            <div class="ml-auto flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    <div @class(['grid gap-3.5 px-3.5 pb-4 pt-4 sm:px-[22px] sm:pb-[22px]', 'sm:pt-5' => ! $isEssay, 'sm:pt-[18px]' => $isEssay])>
        <div id="{{ $questionId }}" @class([
            'max-w-[66ch] leading-normal [&_p]:m-0 [&_p+p]:mt-2',
            'text-lead sm:text-question' => ! $isEssay,
            'text-lead' => $isEssay,
        ])>{{ $question }}</div>

        @if ($liveIsEssay)
            <div @unless ($isEssay) role="radiogroup" aria-labelledby="{{ $headingId }} {{ $questionId }}" @endunless
                x-bind:role="{{ $liveIsEssay }} ? null : 'radiogroup'"
                x-bind:aria-labelledby="{{ $liveIsEssay }} ? null : '{{ $headingId }} {{ $questionId }}'"
                class="grid min-w-0 gap-2.5">{{ $slot }}</div>
        @elseif ($isEssay)
            <div class="grid min-w-0 gap-2.5">{{ $slot }}</div>
        @else
            <div role="radiogroup" aria-labelledby="{{ $headingId }} {{ $questionId }}" class="grid min-w-0 gap-2.5">{{ $slot }}</div>
        @endif
    </div>

    @isset($footer)
        <div class="flex flex-wrap items-center gap-2.5 border-t-line-thin border-ink bg-head px-3.5 py-3 sm:px-[18px]">
            {{ $footer }}
        </div>
    @endisset
</article>
