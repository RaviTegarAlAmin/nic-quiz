{{--
    Countdown clock, B2 "Tinta" (mockup dashboard hero: "Ditutup dalam" with jam / menit / detik
    boxes).

        <x-ui.exam.countdown :seconds="7800" />                                    static first paint
        <x-ui.exam.countdown :until="$assignment->end_at" />                       ticks by itself (Alpine)
        <x-ui.exam.countdown label="Dimulai dalam" :until="$assignment->start_at" ended-text="Sudah dibuka" />

    Props:
    - seconds: seconds left when rendered. Ignored when `until` is given.
    - until: the moment it reaches zero (Carbon, DateTime, ISO string or Unix milliseconds). The
      clock then ticks every second through a small inline Alpine component. It counts down from
      the seconds left on the server at render time, so a wrong device clock does not shift it.
    - bind: instead of `until`, an Alpine expression for the seconds left from the caller's scope.
    - label: the line above the clock (default "Ditutup dalam").
    - warnAt: at or below this many seconds the clock is "almost closed" (default 900, 15 minutes):
      the digit boxes turn warn and a line with an icon says "Segera ditutup".
    - endedText: shown in place of the clock at zero (default "Sudah ditutup").

    The clock is role="timer" named by the label plus the time in words ("Ditutup dalam 2 jam
    10 menit"), so a screen reader hears the time, not "02 : 10 : 00". States hang on data-low and
    data-ended on the root, the same whether rendered or ticking. Extra attributes land on the root.
--}}
@props([
    'seconds' => 0,
    'until' => null,
    'bind' => null,
    'label' => 'Ditutup dalam',
    'warnAt' => 900,
    'endedText' => 'Sudah ditutup',
])

@php
    $untilMs = null;
    if ($until !== null && $until !== '') {
        $untilMs = is_numeric($until)
            ? (int) $until
            : \Illuminate\Support\Carbon::parse($until)->getTimestampMs();
        $seconds = (int) max(0, floor(($untilMs - now()->getTimestampMs()) / 1000));
    }
    $seconds = max(0, (int) $seconds);
    $warnAt = (int) $warnAt;

    $units = [
        ['value' => intdiv($seconds, 3600), 'name' => 'jam', 'expression' => 'Math.floor(s / 3600)'],
        ['value' => intdiv($seconds % 3600, 60), 'name' => 'menit', 'expression' => 'Math.floor(s % 3600 / 60)'],
        ['value' => $seconds % 60, 'name' => 'detik', 'expression' => 's % 60'],
    ];

    $spokenTime = function (int $value): string {
        $parts = array_filter([
            intdiv($value, 3600) ? intdiv($value, 3600).' jam' : null,
            intdiv($value % 3600, 60) ? intdiv($value % 3600, 60).' menit' : null,
            $value < 60 ? $value.' detik' : null,
        ]);

        return implode(' ', $parts);
    };

    $isLive = $untilMs !== null || filled($bind);
    $secondsExpression = $untilMs !== null ? 'left' : 'Math.max(0, Math.floor(Number('.$bind.') || 0))';

    $rootAttributes = [
        'data-low' => $seconds > 0 && $seconds <= $warnAt ? '' : null,
        'data-ended' => $seconds === 0 ? '' : null,
    ];
    if ($untilMs !== null) {
        $rootAttributes['x-data'] = '{ end: null, left: '.$seconds.', ticker: null, '
            .'init() { this.end = Date.now() + this.left * 1000; this.ticker = setInterval(() => this.tick(), 1000) }, '
            .'tick() { this.left = Math.max(0, Math.floor((this.end - Date.now()) / 1000)); if (this.left === 0) { clearInterval(this.ticker) } }, '
            .'destroy() { clearInterval(this.ticker) } }';
    }
    if ($isLive) {
        $rootAttributes['x-bind:data-low'] = "(s => s > 0 && s <= {$warnAt} ? '' : null)({$secondsExpression})";
        $rootAttributes['x-bind:data-ended'] = "({$secondsExpression}) === 0 ? '' : null";
    }
    $spokenExpression = "(s => [Math.floor(s / 3600) ? Math.floor(s / 3600) + ' jam' : '', Math.floor(s % 3600 / 60) ? Math.floor(s % 3600 / 60) + ' menit' : '', s < 60 ? s + ' detik' : ''].filter(Boolean).join(' '))({$secondsExpression})";
@endphp

<div {{ $attributes->merge($rootAttributes)->class(['group/countdown grid min-w-0 justify-items-start gap-2.5']) }}>
    <span class="text-meta font-semibold text-ink-2 [font-stretch:85%] group-data-[ended]/countdown:hidden">{{ $label }}</span>

    <div role="timer" aria-label="{{ $label }} {{ $spokenTime($seconds) }}"
        @if ($isLive) x-bind:aria-label="{{ \Illuminate\Support\Js::from($label.' ') }} + {{ $spokenExpression }}" @endif
        class="flex items-start gap-1.5 group-data-[ended]/countdown:hidden">
        @foreach ($units as $unit)
            @unless ($loop->first)
                <span aria-hidden="true" class="pt-2.5 text-display font-semibold leading-none text-ink-2">:</span>
            @endunless
            <span aria-hidden="true" class="grid justify-items-center gap-1">
                <span @if ($isLive) x-text="(s => String({{ $unit['expression'] }}).padStart(2, '0'))({{ $secondsExpression }})" @endif
                    class="min-w-[1.35em] rounded-ui border-line-thin border-ink bg-sheet px-1.5 pb-1.5 pt-2 text-center text-clock font-bold leading-none tabular-nums [font-stretch:80%] max-sm:text-display group-data-[low]/countdown:border-warn group-data-[low]/countdown:bg-warn-bg group-data-[low]/countdown:text-warn">{{ str_pad((string) $unit['value'], 2, '0', STR_PAD_LEFT) }}</span>
                <span class="text-xs font-semibold text-ink-2">{{ $unit['name'] }}</span>
            </span>
        @endforeach
    </div>

    <p class="m-0 hidden items-center gap-1.5 text-sm font-semibold text-warn group-data-[low]/countdown:flex">
        <x-ui.icon name="clock" size="sm" />
        Segera ditutup
    </p>

    <p class="m-0 hidden items-center gap-2 rounded-ui border-line-thin border-ink bg-sheet px-3 py-2 font-semibold group-data-[ended]/countdown:flex">
        <x-ui.icon name="lock" size="sm" />
        {{ $endedText }}
    </p>
</div>
