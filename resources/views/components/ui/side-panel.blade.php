{{--
    Side panel, B2 "Tinta" (mockup .drawer: "Tambah Siswa"). Slides in from the right over a
    dimmed page, full width below sm. Traps focus while open, keeps the page from scrolling,
    closes on Escape, the close button or a click on the backdrop, and returns focus to the
    element that opened it. Put it at the top level of the page.

    <x-ui.side-panel name="tambah-siswa" title="Tambah Siswa">
        <form id="form-tambah" wire:submit="simpan" class="grid gap-3.5">...</form>
        <x-slot:footer>
            <x-ui.button type="submit" form="form-tambah" variant="primary" class="flex-1">Tambahkan Siswa</x-ui.button>
            <x-ui.button type="reset" form="form-tambah" variant="danger">Reset</x-ui.button>
        </x-slot:footer>
    </x-ui.side-panel>
    <x-ui.button x-on:click="$dispatch('open-modal', 'tambah-siswa')">Tambah Siswa</x-ui.button>

    Props:
    - name: key for the open-modal / close-modal window events (shared with components/ui/modal);
      Livewire: $this->dispatch('open-modal', name: 'tambah-siswa'), or wire:model="showAdd".
    - title (required), description: short text under the title.
    - width: md 380 px (default) | lg 520 px.
    - open: true starts open.
    - preview: renders the open panel in place, on a dimmed stage, without the overlay or the
      focus trap. Only for the gallery and documentation.

    Slots: default (body, scrolls), `footer` (button row pinned to the bottom; close() closes).
    Extra attributes land on the panel; give it an id to fix the heading ids.
--}}
@props([
    'name' => null,
    'title',
    'description' => null,
    'width' => 'md',
    'open' => false,
    'preview' => false,
])

@php
    $model = $attributes->wire('model')->value();
    $panelId = $attributes->get('id') ?? 'panel-'.($name ?? Str::lower(Str::random(8)));
    $headingId = $panelId.'-judul';
    $descriptionId = $description ? $panelId.'-ket' : null;
    $widthClass = $width === 'lg' ? 'sm:max-w-[520px]' : 'sm:max-w-[340px]';

    $openExpression = $model ? '$wire.entangle('.Js::from($model).')' : Js::from((bool) $open);
@endphp

<div x-data="{
        open: {{ $openExpression }},
        name: @js($name),
        close() { this.open = false },
        matches(detail) { return detail === this.name || detail?.name === this.name },
    }"
    @if ($name && ! $preview)
        x-on:open-modal.window="if (matches($event.detail)) open = true"
        x-on:close-modal.window="if (matches($event.detail)) close()"
    @endif
    @class(['contents' => ! $preview])>
    @if ($preview)
        <div class="relative isolate flex min-h-[440px] justify-end overflow-hidden rounded-ui border-line-thin border-rule pl-10 sm:pl-24">
            <div aria-hidden="true" class="absolute inset-0 -z-10 bg-ink opacity-50"></div>
    @else
        <div x-show="open" @unless ($open) style="display: none" @endunless
            x-transition:leave="transition duration-150" x-on:keydown.escape.prevent.stop="close()"
            class="fixed inset-0 z-50 flex justify-end">
            <div aria-hidden="true" x-on:click="close()" x-show="open" x-transition.opacity.duration.150ms
                class="fixed inset-0 bg-ink opacity-50"></div>
    @endif

        <div @if ($preview) role="group" aria-roledescription="contoh panel" @else role="dialog" aria-modal="true" x-trap.inert.noscroll="open" @endif
            aria-labelledby="{{ $headingId }}" @if ($descriptionId) aria-describedby="{{ $descriptionId }}" @endif
            @unless ($preview)
                x-show="open"
                x-transition:enter="transition-transform duration-200 ease-out motion-reduce:transition-none"
                x-transition:enter-start="translate-x-full"
                x-transition:leave="transition-transform duration-150 ease-in motion-reduce:transition-none"
                x-transition:leave-end="translate-x-full"
            @endunless
            {{ $attributes->whereDoesntStartWith('wire:model')->merge(['id' => $panelId])->class([
                'relative flex w-full min-w-0 flex-col border-l-line border-ink bg-sheet text-ink',
                $preview ? 'max-w-[340px]' : 'h-full max-h-dvh',
                $widthClass,
            ]) }}>
            <div class="flex items-start justify-between gap-3 border-b-line-thin border-ink bg-head px-4 py-3.5">
                <div class="grid min-w-0 gap-0.5">
                    <h2 id="{{ $headingId }}" class="m-0 text-xl font-bold leading-tight [font-stretch:85%]">{{ $title }}</h2>
                    @if ($description)
                        <p id="{{ $descriptionId }}" class="m-0 text-sm text-ink-2">{{ $description }}</p>
                    @endif
                </div>
                <x-ui.icon-button icon="x" size="md" label="Tutup panel" x-on:click="close()" />
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto p-4">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="flex flex-wrap items-center gap-2 border-t-line-thin border-ink px-4 py-3.5">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
