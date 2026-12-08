{{--
    Modal dialog, B2 "Tinta": sheet with a 2px ink line and offset shadow over a dimmed page.
    Traps focus while open (Alpine x-trap, bundled with Livewire), keeps the page from scrolling,
    closes on Escape, on the close button and on a click on the backdrop, and returns focus to the
    element that opened it. Put it at the top level of the page (not inside a transformed parent).

    <x-ui.modal name="ubah-profil" title="Ubah profil">...</x-ui.modal>
    <x-ui.button x-on:click="$dispatch('open-modal', 'ubah-profil')">Ubah profil</x-ui.button>
    Livewire: $this->dispatch('open-modal', name: 'ubah-profil') or 'close-modal'; or bind it to a
    boolean property with wire:model="showProfile".

    Props:
    - name: key for the open-modal / close-modal window events.
    - title: heading (required); description: short text under it (aria-describedby).
    - size: sm 420 px | md 560 px (default) | lg 760 px.
    - open: true starts open.
    - role: dialog (default) | alertdialog (used by components/ui/confirm).
    - closable: false hides the close button (Escape still closes).
    - preview: renders the open dialog in place, on a dimmed stage, without the overlay or the
      focus trap. Only for the gallery and documentation.

    Slots: default (body), `footer` (button row, right-aligned; inside it close() closes).
    While `closeLocked` is true (set it from the body or footer, as components/ui/confirm does while
    its action runs) close() does nothing, so Escape, the backdrop, the close button and close-modal
    cannot close the dialog mid-action.
    Extra attributes land on the dialog panel; give it an id to fix the heading ids.
--}}
@props([
    'name' => null,
    'title',
    'description' => null,
    'size' => 'md',
    'open' => false,
    'role' => 'dialog',
    'closable' => true,
    'preview' => false,
])

@php
    $model = $attributes->wire('model')->value();
    $dialogId = $attributes->get('id') ?? 'dialog-'.($name ?? Str::lower(Str::random(8)));
    $headingId = $dialogId.'-judul';
    $descriptionId = $description ? $dialogId.'-ket' : null;

    $sizeClass = match ($size) {
        'sm' => 'max-w-[420px]',
        'lg' => 'max-w-[760px]',
        default => 'max-w-[560px]',
    };

    $openExpression = $model ? '$wire.entangle('.Js::from($model).')' : Js::from((bool) $open);
@endphp

<div x-data="{
        open: {{ $openExpression }},
        name: @js($name),
        closeLocked: false,
        close() { if (this.closeLocked) return; this.open = false },
        matches(detail) { return detail === this.name || detail?.name === this.name },
    }"
    @if ($name && ! $preview)
        x-on:open-modal.window="if (matches($event.detail)) open = true"
        x-on:close-modal.window="if (matches($event.detail)) close()"
    @endif
    @class(['contents' => ! $preview])>
    @if ($preview)
        <div class="relative isolate grid place-items-center overflow-hidden rounded-ui border-line-thin border-rule px-3 py-8 sm:px-8">
            <div aria-hidden="true" class="absolute inset-0 -z-10 bg-ink opacity-50"></div>
    @else
        <div x-show="open" @unless ($open) style="display: none" @endunless
            x-transition.opacity.duration.150ms x-on:keydown.escape.prevent.stop="close()"
            class="fixed inset-0 z-50 grid place-items-center overflow-y-auto px-3 py-6 sm:px-6">
            <div aria-hidden="true" x-on:click="close()" class="fixed inset-0 bg-ink opacity-50"></div>
    @endif

        <div @if ($preview) role="group" aria-roledescription="contoh dialog" @else role="{{ $role }}" aria-modal="true" x-trap.inert.noscroll="open" @endif
            aria-labelledby="{{ $headingId }}" @if ($descriptionId) aria-describedby="{{ $descriptionId }}" @endif
            {{ $attributes->whereDoesntStartWith('wire:model')->merge(['id' => $dialogId])->class([
                'relative w-full min-w-0 overflow-hidden rounded-ui border-line border-ink bg-sheet text-ink shadow-offset',
                $sizeClass,
            ]) }}>
            <div class="flex items-start justify-between gap-3 border-b-line-thin border-ink bg-head px-4 py-3 sm:px-5">
                <div class="grid min-w-0 gap-0.5">
                    <h2 id="{{ $headingId }}" class="m-0 text-xl font-bold leading-tight [font-stretch:85%]">{{ $title }}</h2>
                    @if ($description)
                        <p id="{{ $descriptionId }}" class="m-0 text-sm text-ink-2">{{ $description }}</p>
                    @endif
                </div>
                @if ($closable)
                    <x-ui.icon-button icon="x" label="Tutup" x-on:click="close()" class="-mr-1" />
                @endif
            </div>

            <div class="min-w-0 px-4 py-4 sm:px-5">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="flex flex-wrap items-center justify-end gap-2 border-t-line-thin border-rule-soft px-4 py-3 sm:px-5">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
