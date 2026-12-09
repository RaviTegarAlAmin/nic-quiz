{{--
    Question grid with legend, B2 "Tinta" (mockup exam rail: "Daftar Soal", .grid, .qn, .legend).
    Every number is a link to its own question card (components/ui/exam/question-card, id
    "soal-<n>"), so it scrolls there whatever the question type, also without JavaScript.

        <x-ui.exam.question-grid :items="$gridItems" />

    items: one array per question, in order:
        ['number' => 27, 'answer' => $answerText, 'flagged' => false, 'current' => false]
    - number: the question number.
    - answer: the saved answer (option letter, or essay text). The question counts as answered
      when it holds something other than whitespace, so an essay is answered as soon as it has
      text. Pass 'answered' => true|false instead to decide it yourself.
    - flagged, current: marked "Tandai soal" / the question on screen.
    - target: the card's id when it is not "<prefix><number>".
    - attributes: extra attributes for this link (e.g. ['x-on:click' => 'currentIndex = 26']).

    Props:
    - items: as above.
    - prefix: card id prefix (default "soal-"), must match the cards.
    - title: head text (default "Daftar Soal"). level: heading level 2 to 4 (default 2).
    - legend: false hides the legend.

    Live (Alpine) use: leave `items` empty and render the links in the slot, each
    <li><a href="#soal-N" data-qn [data-answered] [data-flagged] [aria-current="step"]
    aria-label="Soal N, dijawab, ditandai">N</a></li>; the grid styles anything with data-qn, so
    bind those attributes (x-bind:data-answered="... ? '' : null"). The counts in the head and
    the legend then come from the props answered, unanswered and flagged, or are left out.
    - live: Alpine expressions that keep those counts up to date, e.g.
      ['answered' => 'answeredCount', 'unanswered' => 'unansweredCount', 'flagged' => 'flaggedCount']
      (resources/js/exam-attempt.js). The props stay the first paint.

    States, never by colour alone: answered has a tint fill and a bar along the bottom; current
    is ink with an indigo offset; flagged has a corner triangle. The link's label says all three.
--}}
@props([
    'items' => [],
    'prefix' => 'soal-',
    'title' => 'Daftar Soal',
    'level' => 2,
    'legend' => true,
    'answered' => null,
    'unanswered' => null,
    'flagged' => null,
    'live' => [],
])

@php
    $hasAnswer = function (mixed $answer): bool {
        if (is_string($answer)) {
            return trim(preg_replace('/[\s\x{00A0}\x{200B}]+/u', ' ', $answer)) !== '';
        }

        return filled($answer);
    };

    $questions = collect($items)->map(function (array $item) use ($hasAnswer, $prefix): array {
        $isAnswered = (bool) ($item['answered'] ?? $hasAnswer($item['answer'] ?? null));
        $isFlagged = (bool) ($item['flagged'] ?? false);
        $isCurrent = (bool) ($item['current'] ?? false);
        $label = collect([
            'Soal '.$item['number'],
            $isAnswered ? 'dijawab' : 'belum dijawab',
            $isFlagged ? 'ditandai' : null,
            $isCurrent ? 'sedang dibuka' : null,
        ])->filter()->implode(', ');

        return [
            'number' => $item['number'],
            'href' => '#'.($item['target'] ?? $prefix.$item['number']),
            'attributes' => new \Illuminate\View\ComponentAttributeBag(($item['attributes'] ?? []) + [
                'data-answered' => $isAnswered ? '' : null,
                'data-flagged' => $isFlagged ? '' : null,
                'aria-current' => $isCurrent ? 'step' : null,
                'aria-label' => $label,
            ]),
            'answered' => $isAnswered,
            'flagged' => $isFlagged,
        ];
    });

    if ($questions->isNotEmpty()) {
        $answered = $questions->where('answered', true)->count();
        $unanswered = $questions->count() - $answered;
        $flagged = $questions->where('flagged', true)->count();
    }
    $total = is_numeric($answered) && is_numeric($unanswered) ? $answered + $unanswered : null;

    $liveAnswered = filled($live['answered'] ?? null) ? '('.$live['answered'].')' : null;
    $liveUnanswered = filled($live['unanswered'] ?? null) ? '('.$live['unanswered'].')' : null;
    $liveFlagged = filled($live['flagged'] ?? null) ? '('.$live['flagged'].')' : null;
    $liveTotal = $liveAnswered && $liveUnanswered ? "({$liveAnswered} + {$liveUnanswered})" : null;

    $headingTag = 'h'.min(4, max(2, (int) $level));
    $headingId = ($attributes->get('id') ?: 'daftar-soal').'-judul';

    $swatchClass = 'relative size-4 shrink-0 rounded-[3px] border-line-thin';
    $countClass = 'font-bold tabular-nums';
@endphp

<section {{ $attributes->merge(['aria-labelledby' => $headingId])->class(['min-w-0 overflow-hidden rounded-ui border-line-thin border-ink bg-sheet text-ink']) }}>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b-line-thin border-ink bg-head px-4 py-3">
        <{{ $headingTag }} id="{{ $headingId }}" class="m-0 text-lg font-bold leading-tight [font-stretch:85%]">{{ $title }}</{{ $headingTag }}>
        @if ($total !== null)
            <span class="text-meta font-semibold text-ink-2 [font-stretch:85%]">
                <span aria-hidden="true"@if ($liveTotal) x-text="{{ $liveAnswered }} + '/' + {{ $liveTotal }}"@endif>{{ $answered }}/{{ $total }}</span>
                <span class="sr-only"@if ($liveTotal) x-text="{{ $liveAnswered }} + ' dari ' + {{ $liveTotal }} + ' soal dijawab'"@endif>{{ $answered }} dari {{ $total }} soal dijawab</span>
            </span>
        @endif
    </div>

    <ol @class([
        'm-0 grid list-none grid-cols-7 gap-1.5 px-4 pb-3 pt-3.5',
        '[&_[data-qn]]:relative [&_[data-qn]]:grid [&_[data-qn]]:aspect-square [&_[data-qn]]:place-items-center [&_[data-qn]]:rounded-[5px] [&_[data-qn]]:border-line-thin [&_[data-qn]]:border-ink [&_[data-qn]]:bg-sheet [&_[data-qn]]:text-sm [&_[data-qn]]:font-semibold [&_[data-qn]]:leading-none [&_[data-qn]]:text-ink [&_[data-qn]]:no-underline [&_[data-qn]]:tabular-nums',
        '[&_[data-qn]:hover]:border-indigo',
        '[&_[data-qn]:focus-visible]:outline [&_[data-qn]:focus-visible]:outline-2 [&_[data-qn]:focus-visible]:outline-offset-2 [&_[data-qn]:focus-visible]:outline-indigo',
        '[&_[data-qn][data-answered]:not([aria-current])]:border-indigo [&_[data-qn][data-answered]:not([aria-current])]:bg-tint-2 [&_[data-qn][data-answered]:not([aria-current])]:text-indigo-text',
        "[&_[data-qn][data-answered]]:before:absolute [&_[data-qn][data-answered]]:before:inset-x-[5px] [&_[data-qn][data-answered]]:before:bottom-[4px] [&_[data-qn][data-answered]]:before:h-[3px] [&_[data-qn][data-answered]]:before:rounded-full [&_[data-qn][data-answered]]:before:bg-current [&_[data-qn][data-answered]]:before:content-['']",
        '[&_[data-qn][aria-current]]:border-ink [&_[data-qn][aria-current]]:bg-ink [&_[data-qn][aria-current]]:text-white [&_[data-qn][aria-current]]:shadow-[2px_2px_0_var(--indigo)]',
        "[&_[data-qn][data-flagged]]:after:absolute [&_[data-qn][data-flagged]]:after:-right-px [&_[data-qn][data-flagged]]:after:-top-px [&_[data-qn][data-flagged]]:after:rounded-tr-[4px] [&_[data-qn][data-flagged]]:after:border-solid [&_[data-qn][data-flagged]]:after:[border-width:0_11px_11px_0] [&_[data-qn][data-flagged]]:after:[border-color:transparent_var(--warn)_transparent_transparent] [&_[data-qn][data-flagged]]:after:content-['']",
    ])>
        @if ($questions->isNotEmpty())
            @foreach ($questions as $question)
                <li><a href="{{ $question['href'] }}" data-qn {{ $question['attributes'] }}>{{ $question['number'] }}</a></li>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </ol>

    @if ($legend)
        <ul class="m-0 grid list-none grid-cols-2 gap-x-3 gap-y-1.5 border-t border-rule px-4 pb-3.5 pt-2.5 text-meta">
            <li class="flex items-center gap-2">
                <span aria-hidden="true" class="{{ $swatchClass }} border-indigo bg-tint-2 text-indigo-text before:absolute before:inset-x-[2px] before:bottom-[2px] before:h-[2px] before:rounded-full before:bg-current before:content-['']"></span>
                Dijawab @if (is_numeric($answered))<b class="{{ $countClass }}"@if ($liveAnswered) x-text="{{ $liveAnswered }}"@endif>{{ $answered }}</b>@endif
            </li>
            <li class="flex items-center gap-2">
                <span aria-hidden="true" class="{{ $swatchClass }} border-ink bg-sheet"></span>
                Belum dijawab @if (is_numeric($unanswered))<b class="{{ $countClass }}"@if ($liveUnanswered) x-text="{{ $liveUnanswered }}"@endif>{{ $unanswered }}</b>@endif
            </li>
            <li class="flex items-center gap-2">
                <span aria-hidden="true" class="{{ $swatchClass }} border-ink bg-ink shadow-[1.5px_1.5px_0_var(--indigo)]"></span>
                Sedang dibuka
            </li>
            <li class="flex items-center gap-2">
                <span aria-hidden="true" class="{{ $swatchClass }} border-ink bg-sheet after:absolute after:-right-px after:-top-px after:border-solid after:[border-width:0_8px_8px_0] after:[border-color:transparent_var(--warn)_transparent_transparent] after:content-['']"></span>
                Ditandai @if (is_numeric($flagged))<b class="{{ $countClass }}"@if ($liveFlagged) x-text="{{ $liveFlagged }}"@endif>{{ $flagged }}</b>@endif
            </li>
        </ul>
    @endif
</section>
