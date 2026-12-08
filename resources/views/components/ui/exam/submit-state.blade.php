{{--
    Submit box for the exam rail, B2 "Tinta" (mockup .submit and .confirm), in each state of
    sending the exam. The states follow submit_type in resources/js/exam-attempt.js:
    '' -> idle, 'manual' -> confirm, 'times_up' -> times-up, 'submitting', 'success', 'failed'.

        <x-ui.exam.submit-state :unanswered="10">
            <x-ui.button variant="primary" size="lg" block x-on:click="submit_form = true; submit_type = 'manual'">Selesai &amp; Kirim</x-ui.button>
        </x-ui.exam.submit-state>

        <x-ui.exam.submit-state state="confirm" :unanswered="10">
            <x-ui.button size="sm" class="flex-1">Batal</x-ui.button>
            <x-ui.button variant="primary" size="sm" class="flex-1">Konfirmasi</x-ui.button>
        </x-ui.exam.submit-state>

    Props:
    - state: idle (default) | confirm | times-up | submitting | success | failed.
    - unanswered: number of unanswered questions, said in idle and confirm.
    - redirectSeconds: in success, "Kamu diarahkan ke daftar ujian dalam 5 detik."
    - title: replaces the state's title (idle has none).

    Slots: default (the buttons for this state, laid out in a row; in idle one full-width
    button), `message` (replaces the state's sentence, e.g. to bind a live count with x-text).

    Each state has a title in words and an icon, so the state is not colour alone. submitting
    and success are a polite status, times-up and failed an alert. To switch states live, render
    one per state and show it with x-show (or let Livewire re-render it).
    Extra attributes land on the outer box.
--}}
@props([
    'state' => 'idle',
    'unanswered' => null,
    'redirectSeconds' => null,
    'title' => null,
])

@php
    $unansweredText = match (true) {
        ! is_numeric($unanswered) => null,
        (int) $unanswered === 0 => 'Semua soal sudah dijawab.',
        default => (int) $unanswered.' soal belum dijawab.',
    };

    $states = [
        'idle' => [
            'title' => null,
            'icon' => null,
            'message' => 'Pastikan semua soal sudah dijawab sebelum mengirim.',
            'tone' => null,
            'role' => null,
        ],
        'confirm' => [
            'title' => 'Akhiri ujian sekarang?',
            'icon' => 'circle-question-mark',
            'message' => 'Jawaban tidak bisa diubah setelah dikirim.',
            'tone' => 'warn',
            'role' => null,
        ],
        'times-up' => [
            'title' => 'Waktu habis.',
            'icon' => 'timer',
            'message' => 'Jawaban yang sudah tersimpan dikirim sekarang. Soal yang belum dijawab dinilai kosong.',
            'tone' => 'bad',
            'role' => 'alert',
        ],
        'submitting' => [
            'title' => 'Mengirim jawaban...',
            'icon' => 'loader-circle',
            'message' => 'Jangan tutup atau muat ulang halaman ini.',
            'tone' => 'idle',
            'role' => 'status',
        ],
        'success' => [
            'title' => 'Jawaban terkirim.',
            'icon' => 'circle-check',
            'message' => is_numeric($redirectSeconds)
                ? 'Kamu diarahkan ke daftar ujian dalam '.(int) $redirectSeconds.' detik.'
                : 'Nilai muncul setelah guru membuka hasilnya.',
            'tone' => 'ok',
            'role' => 'status',
        ],
        'failed' => [
            'title' => 'Jawaban belum terkirim.',
            'icon' => 'circle-alert',
            'message' => 'Periksa koneksi internet, lalu coba lagi. Jawaban yang sudah tersimpan tidak hilang.',
            'tone' => 'bad',
            'role' => 'alert',
        ],
    ];

    $current = $states[$state] ?? $states['idle'];
    $current['title'] = $title ?? $current['title'];
    $showsCount = in_array($state, ['idle', 'confirm'], true) && $unansweredText !== null;

    $toneClass = match ($current['tone']) {
        'warn' => 'border-warn bg-warn-bg',
        'bad' => 'border-bad bg-bad-bg',
        'ok' => 'border-ok bg-ok-bg',
        'idle' => 'border-ink bg-head',
        default => null,
    };
    $iconToneClass = match ($current['tone']) {
        'warn' => 'text-warn',
        'bad' => 'text-bad',
        'ok' => 'text-ok',
        default => 'text-ink',
    };
    $hasActions = trim((string) $slot) !== '';
@endphp

<div {{ $attributes->merge(['data-state' => $state])->class(['min-w-0 rounded-ui border-line-thin border-ink bg-sheet px-4 pb-4 pt-3.5 text-ink']) }}>
    @if ($current['tone'] === null)
        <div class="grid gap-3">
            <p class="m-0 text-sm text-ink-2">
                {{ isset($message) ? $message : $current['message'] }}
                @if ($showsCount)
                    <b class="font-bold text-ink">{{ $unansweredText }}</b>
                @endif
            </p>
            @if ($hasActions)
                <div class="grid gap-2">{{ $slot }}</div>
            @endif
        </div>
    @else
        <div @if ($current['role']) role="{{ $current['role'] }}" @endif
            class="{{ $toneClass }} grid gap-2.5 rounded-ui border-line-thin p-3 text-sm">
            <div class="grid grid-cols-[auto_minmax(0,1fr)] items-start gap-2.5">
                <x-ui.icon :name="$current['icon']" :class="Arr::toCssClasses([$iconToneClass, 'mt-px', 'motion-safe:animate-spin' => $state === 'submitting'])" />
                <p class="m-0">
                    <b class="font-bold">{{ $current['title'] }}</b>
                    {{ isset($message) ? $message : $current['message'] }}
                    @if ($showsCount)
                        <b class="font-bold">{{ $unansweredText }}</b>
                    @endif
                </p>
            </div>
            @if ($hasActions)
                <div class="flex flex-wrap gap-2">{{ $slot }}</div>
            @endif
        </div>
    @endif
</div>
