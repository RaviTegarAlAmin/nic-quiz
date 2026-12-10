{{--
    The "send the exam" dialog: x-ui.confirm (focus trap, Escape and Batal close it, focus goes
    back to the button that opened it). Opened by "Selesai & Kirim" in
    components/exam-attempt/submit-box with $dispatch('open-modal', 'kirim-ujian').

        <x-exam-attempt.submit-form :unanswered="$unansweredCount" :redirect-url="route('student.exams.index')" />

    Ya, kirim runs submit() of resources/js/exam-attempt.js. While its promise is pending the
    button says "Mengirim jawaban..." and the dialog cannot be closed (F-31). submit() settles
    either way; the dialog then closes and the submit box shows success or the failed state with
    its retry button. Closing the dialog without sending puts submit_form and submit_type back.
    When submit_type leaves 'manual' without Ya, kirim (the time ran out and tick() sends), the
    dialog closes so the send is not hidden behind it; Ya, kirim locks the dialog first, so it stays.

    Props:
    - unanswered: the first paint of the unanswered count (live: unansweredCount).
    - redirectUrl: where submit() goes after a successful send.
--}}
@props([
    'unanswered' => 0,
    'redirectUrl',
])

@php
    $unansweredText = (int) $unanswered === 0 ? 'Semua soal sudah dijawab.' : (int) $unanswered.' soal belum dijawab.';
@endphp

<x-ui.confirm name="kirim-ujian" id="kirim-ujian" title="Akhiri ujian sekarang?" confirm-label="Ya, kirim"
    loading-text="Mengirim jawaban..." :action="'submit('.Js::from($redirectUrl).')'"
    x-effect="if (! open && submit_type === 'manual') { submit_form = false; submit_type = '' } if (open && ! closeLocked && submit_type !== 'manual') close()">
    <p class="m-0">
        Jawaban tidak bisa diubah setelah dikirim.
        <b class="font-bold" x-text="unansweredCount === 0 ? 'Semua soal sudah dijawab.' : unansweredCount + ' soal belum dijawab.'">{{ $unansweredText }}</b>
    </p>
</x-ui.confirm>
