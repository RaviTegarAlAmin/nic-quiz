{{--
    Progress bar, B2 "Tinta" (mockup .track with the KKM line, and the thin exam .progress .bar).

    Props:
    - value: current value (clamped to 0..max).
    - max: default 100.
    - label: accessible name, required ("Rata-rata Fisika", "Soal terjawab"); a missing or empty
      label throws, so an unnamed bar fails the render tests.
    - kkm: optional; draws an ink tick at that value. A value below it gets a striped warn fill,
      and the screen-reader text says "di bawah KKM", so the state is not colour alone.
    - size: md (12px, score bars, default) | sm (8px, exam progress).
    - valueText: optional aria-valuetext; defaults to the value (comma decimal) and the KKM note.

    - bind: optional Alpine expression for the value (e.g. "answeredCount" from
      resources/js/exam-attempt.js). The fill width, aria-valuenow and aria-valuetext then follow
      it live against the server `max`; `value` stays the first paint. For bars without a KKM
      (the KKM fill and note are not live).

        <x-ui.progress size="sm" label="Soal terjawab" :value="$answered" :max="$total" bind="answeredCount" />

    Extra attributes (wire:*, x-*, class, style) land on the track; a caller `style` is appended
    after the --kkm variable. Without `bind`, re-render through Livewire to change the value.
--}}
@props([
    'value' => 0,
    'max' => 100,
    'label',
    'kkm' => null,
    'size' => 'md',
    'valueText' => null,
    'bind' => null,
])

@php
    if (! isset($label) || blank($label)) {
        throw new InvalidArgumentException('x-ui.progress needs a label (its accessible name).');
    }

    $max = max((float) $max, 1);
    $value = min(max((float) $value, 0), $max);
    $percent = round($value / $max * 100, 2);
    $hasKkm = is_numeric($kkm);
    $kkmPercent = $hasKkm ? round(min(max((float) $kkm, 0), $max) / $max * 100, 2) : null;
    $isUnderKkm = $hasKkm && $value < (float) $kkm;

    $formatNumber = fn (float $number): string => rtrim(rtrim(number_format($number, 1, ',', '.'), '0'), ',') ?: '0';
    $valueText ??= $formatNumber($value).($max == 100 ? '' : ' dari '.$formatNumber($max))
        .($hasKkm ? ($isUnderKkm ? ', di bawah KKM ' : ', mencapai KKM ').$formatNumber((float) $kkm) : '');

    $liveAttributes = [];
    $liveFillStyle = null;
    if (filled($bind)) {
        $liveValue = "Math.min({$max}, Math.max(0, Number({$bind}) || 0))";
        $liveAttributes = [
            'x-bind:aria-valuenow' => $liveValue,
            'x-bind:aria-valuetext' => "String({$liveValue}).replace('.', ',')".($max == 100 ? '' : " + ' dari ".$formatNumber($max)."'"),
        ];
        $liveFillStyle = "'width: ' + (Math.round({$liveValue} / {$max} * 10000) / 100) + '%'";
    }
@endphp

<div role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="{{ $max }}" aria-valuenow="{{ $value }}" aria-valuetext="{{ $valueText }}"
    {{ $attributes->merge(($hasKkm ? ['style' => '--kkm: '.$kkmPercent.'%'] : []) + $liveAttributes)->class([
        'relative w-full min-w-0 rounded-sm border-line-thin border-ink',
        'h-3 bg-head' => $size !== 'sm',
        'h-2 bg-sheet' => $size === 'sm',
        "after:absolute after:-bottom-[5px] after:-top-[5px] after:left-[var(--kkm)] after:border-l-2 after:border-ink after:content-['']" => $hasKkm,
    ]) }}>
    <span aria-hidden="true" style="width: {{ $percent }}%"
        @if ($liveFillStyle) x-bind:style="{{ $liveFillStyle }}" x-bind:class="{ 'border-r-line-thin border-ink': ({{ $liveValue }}) > 0 && ({{ $liveValue }}) < {{ $max }} }" @endif
        @class([
        'absolute inset-y-0 left-0 rounded-l-[1px]',
        'border-r-line-thin border-ink' => $percent > 0 && $percent < 100,
        'bg-indigo' => ! $isUnderKkm,
        'bg-[repeating-linear-gradient(135deg,var(--warn-bg)_0_4px,color-mix(in_srgb,var(--warn)_25%,var(--warn-bg))_4px_7px)]' => $isUnderKkm,
    ])></span>
</div>
