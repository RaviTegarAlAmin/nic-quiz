{{--
    Submit box of the exam rail (mockup exam page .submit), one x-ui.exam.submit-state per state
    of sending the exam, shown by submit_type in resources/js/exam-attempt.js:
    '' or 'manual' -> idle (the confirm dialog is components/exam-attempt/submit-form),
    'times_up' -> times-up, 'submitting', 'success', 'failed' (with a retry button).

        <x-exam-attempt.submit-box :unanswered="$unansweredCount" :redirect-url="route('student.exams.index')" />

    Props:
    - unanswered: the first paint of the unanswered count (live: unansweredCount).
    - redirectUrl: where submit() goes after a successful send.

    When the state leaves idle the box scrolls into view (below lg it sits under the question
    card); its role="alert" or "status" announces the change, focus is not moved.
--}}
@props([
    'unanswered' => 0,
    'redirectUrl',
])

@php
    $submitExpression = 'submit('.Js::from($redirectUrl).')';
    $unansweredText = (int) $unanswered === 0 ? 'Semua soal sudah dijawab.' : (int) $unanswered.' soal belum dijawab.';
@endphp

<div class="grid min-w-0 scroll-mt-20 gap-4"
    x-effect="if (['times_up', 'submitting', 'success', 'failed'].includes(submit_type)) $nextTick(() => $el.scrollIntoView({ block: 'nearest' }))"
    data-submit-box>
    <x-ui.exam.submit-state x-show="! ['times_up', 'submitting', 'success', 'failed'].includes(submit_type)">
        <x-slot:message>
            Pastikan semua soal sudah dijawab sebelum mengirim.
            <b class="font-bold text-ink" x-text="unansweredCount === 0 ? 'Semua soal sudah dijawab.' : unansweredCount + ' soal belum dijawab.'">{{ $unansweredText }}</b>
        </x-slot:message>
        <x-ui.button variant="primary" size="lg" block icon="send"
            x-on:click="submit_form = true; submit_type = 'manual'; $dispatch('open-modal', 'kirim-ujian')">Selesai &amp; Kirim</x-ui.button>
    </x-ui.exam.submit-state>

    <x-ui.exam.submit-state state="times-up" x-show="submit_type === 'times_up'" style="display: none">
        <x-ui.button variant="primary" size="sm" icon="send" x-on:click="{{ $submitExpression }}">Kirim sekarang</x-ui.button>
    </x-ui.exam.submit-state>

    <x-ui.exam.submit-state state="submitting" x-show="submit_type === 'submitting'" style="display: none" />

    <x-ui.exam.submit-state state="success" x-show="submit_type === 'success'" style="display: none">
        <x-slot:message>
            Kamu diarahkan ke daftar ujian dalam <span x-text="redirect_time">5</span> detik.
        </x-slot:message>
        <x-ui.link-button :href="$redirectUrl" size="sm" icon-end="arrow-right">Ke daftar ujian</x-ui.link-button>
    </x-ui.exam.submit-state>

    <x-ui.exam.submit-state state="failed" x-show="submit_type === 'failed'" style="display: none">
        <x-ui.button variant="primary" size="sm" icon="refresh-cw" x-on:click="{{ $submitExpression }}">Coba kirim lagi</x-ui.button>
    </x-ui.exam.submit-state>
</div>
