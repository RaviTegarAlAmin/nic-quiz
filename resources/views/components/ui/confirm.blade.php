{{--
    Confirmation dialog, B2 "Tinta" (mockup .confirm: "Akhiri ujian sekarang?"). A modal with
    role="alertdialog": focus starts on the cancel button, Escape or Batal closes it (not while the
    action is pending), focus is
    trapped while open and goes back to the button that opened it.

    <x-ui.confirm name="kirim-ujian" title="Akhiri ujian sekarang?" confirm-label="Ya, kirim"
        action="$wire.kirim()">
        Jawaban tidak bisa diubah setelah dikirim.
    </x-ui.confirm>
    <x-ui.button variant="primary" x-on:click="$dispatch('open-modal', 'kirim-ujian')">Selesai &amp; Kirim</x-ui.button>

    Props:
    - name, title, open, preview, wire:model: as in components/ui/modal.
    - tone: warn (default, irreversible step) | bad (deletes something) | info (plain question).
      The tone sets the icon and the confirm button; the title and text must say the consequence.
    - confirm-label (default "Konfirmasi"), cancel-label (default "Batal").
    - action: Alpine expression run on confirm, e.g. "$wire.hapus(12)". While a returned promise
      is pending the button shows loading-text (default "Memproses...") and the dialog stays open:
      Escape, the backdrop, Batal and close-modal cannot close it until the promise settles. A
      rejected promise, an action that throws or a failed Livewire request (network error, 419,
      500: Livewire never settles the $wire promise then) unlocks the dialog and leaves it open,
      so the user can retry or cancel; focus goes back to the confirm button (it lost focus while
      disabled) and the rejection is caught, so it never reaches the console as unhandled.
    - form: id of a form to submit instead of an action.
    - Neither: the confirm button dispatches a `confirmed` event with { name }.
    - loading: shows the confirm button in its loading state (gallery).

    Slot: the message (what happens, in one or two sentences).
--}}
@props([
    'name' => null,
    'title',
    'tone' => 'warn',
    'confirmLabel' => 'Konfirmasi',
    'cancelLabel' => 'Batal',
    'loadingText' => 'Memproses...',
    'action' => null,
    'form' => null,
    'loading' => false,
    'open' => false,
    'preview' => false,
])

@php
    $toneStyle = match ($tone) {
        'bad' => ['box' => 'border-bad bg-bad-bg', 'icon' => 'trash-2', 'iconClass' => 'text-bad', 'word' => 'Hapus permanen', 'button' => 'danger'],
        'info' => ['box' => 'border-indigo bg-tint', 'icon' => 'circle-question-mark', 'iconClass' => 'text-indigo-text', 'word' => 'Pertanyaan', 'button' => 'primary'],
        default => ['box' => 'border-warn bg-warn-bg', 'icon' => 'triangle-alert', 'iconClass' => 'text-warn', 'word' => 'Perhatian', 'button' => 'primary'],
    };

    $clickExpression = match (true) {
        filled($action) => 'closeLocked = true; '
            .'let button = $el; '
            .'let unlock = () => { closeLocked = false; off?.(); $nextTick(() => button.focus()) }; '
            .'let off = window.Livewire?.hook(\'commit\', ({ fail }) => fail(unlock)); '
            .'Promise.resolve().then(() => '.$action.').then(() => { closeLocked = false; off?.(); close() }, unlock)',
        filled($form) => 'close()',
        default => '$dispatch(\'confirmed\', { name: '.Js::from($name).' }); close()',
    };
@endphp

<x-ui.modal :name="$name" :title="$title" size="sm" role="alertdialog" :open="$open" :preview="$preview" :closable="false"
    {{ $attributes }}>
    <div class="flex items-start gap-3 rounded-ui border-line-thin px-3 py-3 {{ $toneStyle['box'] }}">
        <x-ui.icon :name="$toneStyle['icon']" size="md" :label="$toneStyle['word']" class="mt-0.5 {{ $toneStyle['iconClass'] }}" />
        <div class="m-0 min-w-0 text-control text-ink">{{ $slot }}</div>
    </div>

    <x-slot:footer>
        <div @if ($loading) x-init="closeLocked = true" @endif class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto">
            <x-ui.button :autofocus="! $preview" x-on:click="close()" x-bind:disabled="closeLocked">{{ $cancelLabel }}</x-ui.button>
            <x-ui.button :variant="$toneStyle['button']" :type="$form && ! $action ? 'submit' : 'button'" :form="$form && ! $action ? $form : null"
                :loading-text="$loadingText" :loading="$loading"
                x-bind:data-loading="closeLocked" x-bind:disabled="closeLocked" x-bind:aria-busy="closeLocked ? 'true' : null"
                x-on:click="{{ $clickExpression }}">{{ $confirmLabel }}</x-ui.button>
        </div>
    </x-slot:footer>
</x-ui.modal>
