{{--
    Score badge, B2 "Tinta" (mockup .score, .score.mid, .score.low, .score.wait).

    Props:
    - score: number 0-100, or null while the work is not graded yet.
    - kkm: passing grade (default 75). At or above it the score is plain ink.
    - floor: below this the score is "bad" (default 60); between floor and kkm it is "warn".
    - status: ok | warn | bad | none to override the level worked out from the score.
    - pending: text shown when there is no score (default "belum dinilai").

    Status is never colour alone: warn and bad carry a visible icon (arrow down, alert) and a
    screen-reader sentence naming the KKM. Shown with one decimal and a comma, e.g. 64,5.
--}}
@props([
    'score' => null,
    'kkm' => 75,
    'floor' => 60,
    'status' => null,
    'pending' => 'belum dinilai',
])

@php
    $hasScore = is_numeric($score);
    $status ??= match (true) {
        ! $hasScore => 'none',
        $score >= $kkm => 'ok',
        $score >= $floor => 'warn',
        default => 'bad',
    };

    $kkmText = rtrim(rtrim(number_format((float) $kkm, 1, ',', '.'), '0'), ',');
    $srText = match ($status) {
        'warn' => 'di bawah KKM '.$kkmText,
        'bad' => 'jauh di bawah KKM '.$kkmText,
        default => null,
    };

    $iconClass = 'size-[15px] shrink-0 fill-none stroke-current stroke-[2.5] [stroke-linecap:round] [stroke-linejoin:round]';
@endphp

@if ($hasScore)
    <span {{ $attributes->class([
        'inline-flex items-center gap-1 whitespace-nowrap text-[17px] font-bold leading-none tabular-nums [font-stretch:85%]',
        'text-ink' => $status === 'ok',
        'text-warn' => $status === 'warn',
        'text-bad' => $status === 'bad',
        'text-idle' => $status === 'none',
    ]) }}>
        @if ($status === 'warn')
            <svg aria-hidden="true" viewBox="0 0 24 24" class="{{ $iconClass }}"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
        @elseif ($status === 'bad')
            <svg aria-hidden="true" viewBox="0 0 24 24" class="{{ $iconClass }}"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
        @endif
        {{ number_format((float) $score, 1, ',', '.') }}
        @if ($srText)
            <span class="sr-only">({{ $srText }})</span>
        @endif
    </span>
@else
    <span {{ $attributes->class('inline-flex items-center whitespace-nowrap text-sm font-medium text-idle') }}>{{ $pending }}</span>
@endif
