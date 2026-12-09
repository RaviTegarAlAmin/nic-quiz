{{--
    Exam timer, B2 "Tinta" (mockup exam rail: "Sisa waktu" box, .timer).

        <x-ui.exam.timer :seconds="4360" :total="5400" started="09.22" ends="10.52" />
        <x-ui.exam.timer :seconds="$remaining" :total="$duration * 60" bind="timeleft" />   live, inside x-data="examAttempt(...)"

    Props:
    - seconds: remaining seconds when rendered (clamped to 0..total). With `bind` and no seconds
      the first paint shows the full `total` (or no nearly-up state without a total), never
      "Waktu habis" before the script has run.
    - total: the exam length in seconds; draws the bar (time used, in ink) and the head label
      ("90 menit"). Without it there is no bar.
    - warnAt: at or below this many seconds the timer is "nearly up" (default 300, 5 minutes):
      digits turn red and a line with an icon says "Waktu hampir habis", so the state is not
      colour alone. At 0 the line says "Waktu habis".
    - started / ends: clock times shown under the bar ("Dimulai 09.22", "Selesai paling lambat 10.52").
    - title: head text (default "Sisa waktu"). level: heading level 2 to 4 (default 2).
    - bind: an Alpine expression for the remaining seconds (e.g. "timeleft" from
      resources/js/exam-attempt.js). The digits, the bar and the nearly-up state then follow it
      live; the server values are the first paint.
    - compact: a small chip (timer icon and digits) for a sticky bar, e.g. the exam layout's top
      bar below lg. It has no head, bar, times or status line; nearly up it turns red (border,
      fill and digits). It is a role="timer" <span> named by `title`; when a full timer on the
      same page is the one announced, pass aria-hidden="true".

        <x-ui.exam.timer compact :seconds="$remaining" bind="timeleft" aria-hidden="true" class="lg:hidden" />

    The nearly-up look hangs on data-low / data-out on the root, so it is the same server-rendered
    and live. The digits are role="timer" (not announced every second); the nearly-up line is a
    polite status. Extra attributes land on the <section>; with an `id` it is labelled by its
    heading (`<id>-judul`).
--}}
@props([
    'seconds' => null,
    'total' => null,
    'warnAt' => 300,
    'started' => null,
    'ends' => null,
    'title' => 'Sisa waktu',
    'level' => 2,
    'bind' => null,
    'compact' => false,
])

@php
    $total = is_numeric($total) && $total > 0 ? (int) $total : null;
    $showServerState = $seconds !== null || $total !== null || ! filled($bind);
    $seconds = max(0, (int) ($seconds ?? (filled($bind) ? $total : 0)));
    if ($total !== null) {
        $seconds = min($seconds, $total);
    }
    $warnAt = (int) $warnAt;

    $formatClock = fn (int $value): string => sprintf('%02d:%02d:%02d', intdiv($value, 3600), intdiv($value % 3600, 60), $value % 60);
    $usedPercent = $total !== null ? round(($total - $seconds) / $total * 100, 2) : null;
    $isLow = $showServerState && $seconds <= $warnAt;
    $isOut = $showServerState && $seconds === 0;

    $headingTag = 'h'.min(4, max(2, (int) $level));
    $headingId = $attributes->has('id') ? $attributes->get('id').'-judul' : null;
    $totalLabel = $total !== null ? (($total % 60 === 0) ? intdiv($total, 60).' menit' : $formatClock($total)) : null;

    $liveAttributes = [];
    $clockExpression = null;
    if (filled($bind)) {
        $remaining = 'Math.max(0, Math.floor(Number('.$bind.') || 0))';
        $liveAttributes = [
            'x-bind:data-low' => "({$remaining}) <= {$warnAt} ? '' : null",
            'x-bind:data-out' => "({$remaining}) === 0 ? '' : null",
        ];
        $clockExpression = "(s => [Math.floor(s / 3600), Math.floor(s % 3600 / 60), s % 60].map(n => String(n).padStart(2, '0')).join(':'))({$remaining})";
    }
@endphp

@if ($compact)
<span {{ $attributes->merge(['role' => 'timer', 'aria-label' => $title, 'data-low' => $isLow ? '' : null, 'data-out' => $isOut ? '' : null] + $liveAttributes)->class([
    'group/timer inline-flex items-center gap-1.5 whitespace-nowrap rounded-ui border-line-thin border-ink bg-head px-2.5 py-1 text-base font-bold tabular-nums text-ink [font-stretch:85%]',
    'data-[low]:border-bad data-[low]:bg-bad-bg data-[low]:text-bad',
]) }}>
    <x-ui.icon name="timer" size="sm" />
    <span @if ($clockExpression) x-text="{{ $clockExpression }}" @endif>{{ $formatClock($seconds) }}</span>
</span>
@else
<section {{ $attributes->merge(['aria-labelledby' => $headingId, 'data-low' => $isLow ? '' : null, 'data-out' => $isOut ? '' : null] + $liveAttributes)->class([
    'group/timer min-w-0 overflow-hidden rounded-ui border-line-thin border-ink bg-sheet text-ink',
]) }}>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b-line-thin border-ink bg-head px-4 py-3">
        <{{ $headingTag }} @if ($headingId) id="{{ $headingId }}" @endif class="m-0 text-lg font-bold leading-tight [font-stretch:85%]">{{ $title }}</{{ $headingTag }}>
        @if ($totalLabel)
            <span class="text-meta font-semibold text-ink-2 [font-stretch:85%]">{{ $totalLabel }}</span>
        @endif
    </div>

    <div class="grid gap-2 px-4 pb-4 pt-3.5">
        <span role="timer"
            @if ($clockExpression) x-text="{{ $clockExpression }}" @endif
            class="text-clock font-bold leading-none tracking-[-0.01em] tabular-nums [font-stretch:80%] group-data-[low]/timer:text-bad">{{ $formatClock($seconds) }}</span>

        @if ($usedPercent !== null)
            <span aria-hidden="true" class="relative h-2 overflow-hidden rounded-sm border-line-thin border-ink bg-sheet">
                <span style="width: {{ $usedPercent }}%"
                    @if (filled($bind)) x-bind:style="'width: ' + (Math.round(({{ $total }} - Math.min({{ $total }}, {{ $remaining }})) / {{ $total }} * 10000) / 100) + '%'" @endif
                    class="absolute inset-y-0 left-0 bg-ink group-data-[low]/timer:bg-bad"></span>
            </span>
        @endif

        <p role="status" class="m-0 hidden items-center gap-1.5 text-sm font-semibold text-bad group-data-[low]/timer:flex">
            <x-ui.icon name="triangle-alert" size="sm" />
            <span class="group-data-[out]/timer:hidden">Waktu hampir habis. Periksa jawabanmu, lalu kirim.</span>
            <span class="hidden group-data-[out]/timer:inline">Waktu habis. Jawaban dikirim otomatis.</span>
        </p>

        @if (filled($started) || filled($ends))
            <div class="flex flex-wrap justify-between gap-x-3 text-meta text-ink-2">
                @if (filled($started))
                    <span>Dimulai {{ $started }}</span>
                @endif
                @if (filled($ends))
                    <span>Selesai paling lambat {{ $ends }}</span>
                @endif
            </div>
        @endif
    </div>
</section>
@endif
