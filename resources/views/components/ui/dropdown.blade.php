{{--
    Dropdown menu, B2 "Tinta" (same look as the profile menu in components/layouts/student).
    The trigger is a components/ui/button (or icon-button). Keyboard: Enter, Space or Arrow Down
    opens it and focuses the first item; Arrow Up/Down move (wrapping), Home/End jump, Escape
    closes it and returns focus to the trigger, Tab closes it. A click outside closes it.
    The menu is placed with Alpine x-anchor (bundled with Livewire) in fixed position under the
    trigger, so a card, table or other overflow box around it does not clip it; it flips above
    the trigger and shifts sideways when the viewport has no room. It is not teleported, so it
    stays inside a modal's focus trap. Do not put it inside a transformed parent.

    <x-ui.dropdown label="Unduh nilai" icon="download" :items="[
        ['label' => 'Unduh PDF', 'icon' => 'file-down', 'href' => route('...')],
        ['label' => 'Cetak', 'icon' => 'printer', 'attributes' => ['x-on:click' => 'window.print()']],
        ['separator' => true],
        ['label' => 'Hapus', 'icon' => 'trash', 'tone' => 'danger', 'attributes' => ['wire:click' => 'hapus(12)']],
    ]" />
    <x-ui.dropdown icon-only icon="ellipsis-vertical" label="Aksi untuk Rani Saputri" :items="[...]" />

    Props:
    - label: trigger text (with icon-only: its aria-label and tooltip).
    - icon: trigger icon; icon-only: square trigger (components/ui/icon-button).
    - variant: trigger variant as in components/ui/button (default secondary).
    - align: left (default) | right edge of the menu against the trigger.
    - items: list of [label, icon?, href?, tone? (danger), disabled?, current?, attributes? (array
      put on the item, e.g. wire:click)] or ['separator' => true].
    - open: true starts open (gallery).

    Slot: optional extra content at the end of the menu (use role="menuitem" on each item).
--}}
@props([
    'label',
    'icon' => null,
    'iconOnly' => false,
    'variant' => 'secondary',
    'align' => 'left',
    'items' => [],
    'open' => false,
])

@php
    $menuId = $attributes->get('id') ?? 'menu-'.Str::lower(Str::random(8));
    $triggerId = $menuId.'-tombol';

    $triggerAttributes = [
        'id' => $triggerId,
        'x-ref' => 'trigger',
        'x-on:click' => 'toggle()',
        'x-on:keydown.arrow-down.prevent' => 'show()',
        'aria-haspopup' => 'menu',
        'aria-controls' => $menuId,
        'aria-expanded' => $open ? 'true' : 'false',
        'x-bind:aria-expanded' => 'open.toString()',
    ];

    $itemBaseClass = 'flex w-full items-center gap-2.5 px-4 py-2.5 text-left font-semibold no-underline focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-indigo';
@endphp

<div x-data="{
        open: @js((bool) $open),
        show() {
            this.open = true;
            this.$nextTick(() => this.$focus.within(this.$refs.menu).first());
        },
        close(returnFocus = true) {
            if (! this.open) return;
            this.open = false;
            if (returnFocus) this.$refs.trigger.focus();
        },
        toggle() { this.open ? this.close() : this.show() },
    }"
    x-on:click.outside="close(false)" x-on:keydown.escape="if (open) { $event.preventDefault(); $event.stopPropagation(); close() }"
    {{ $attributes->except('id')->class('relative inline-block') }}>
    @if ($iconOnly)
        <x-ui.icon-button :icon="$icon ?? 'ellipsis-vertical'" :label="$label" size="md" :attributes="new Illuminate\View\ComponentAttributeBag($triggerAttributes)" />
    @else
        <x-ui.button :variant="$variant" :icon="$icon" icon-end="chevron-down" :attributes="new Illuminate\View\ComponentAttributeBag($triggerAttributes)">{{ $label }}</x-ui.button>
    @endif

    <div id="{{ $menuId }}" x-ref="menu" role="menu" aria-labelledby="{{ $triggerId }}"
        x-show="open" @unless ($open) style="display: none" @endunless
        x-anchor.fixed.{{ $align === 'right' ? 'bottom-end' : 'bottom-start' }}.offset.8="open && $refs.trigger"
        x-transition.opacity.duration.100ms
        x-on:keydown.arrow-down.prevent="$focus.within($refs.menu).wrap().next()"
        x-on:keydown.arrow-up.prevent="$focus.within($refs.menu).wrap().previous()"
        x-on:keydown.home.prevent="$focus.within($refs.menu).first()"
        x-on:keydown.end.prevent="$focus.within($refs.menu).last()"
        x-on:keydown.tab="close(false)"
        x-on:click="if ($event.target.closest('[role=menuitem]:not([aria-disabled=true])')) close()"
        @class([
            'absolute top-full z-50 w-max min-w-[13rem] max-w-[min(20rem,calc(100vw-2rem))] overflow-hidden rounded-ui border-line border-ink bg-sheet py-1 text-ink shadow-offset',
            'right-0' => $align === 'right',
            'left-0' => $align !== 'right',
        ])>
        @foreach ($items as $item)
            @if (! empty($item['separator']))
                <div role="separator" class="my-1 border-t-line-thin border-rule-soft"></div>
                @continue
            @endif

            @php
                $isDisabled = ! empty($item['disabled']);
                $isCurrent = ! empty($item['current']);
                $itemAttributes = new Illuminate\View\ComponentAttributeBag($item['attributes'] ?? []);
                $itemClass = Arr::toCssClasses([
                    $itemBaseClass,
                    'cursor-not-allowed text-idle' => $isDisabled,
                    'text-bad hover:bg-bad-bg focus-visible:bg-bad-bg' => ! $isDisabled && ($item['tone'] ?? null) === 'danger',
                    'bg-tint text-indigo-text hover:bg-tint-2' => ! $isDisabled && $isCurrent,
                    'hover:bg-head focus-visible:bg-tint' => ! $isDisabled && ! $isCurrent && ($item['tone'] ?? null) !== 'danger',
                ]);
            @endphp

            @if (! empty($item['href']) && ! $isDisabled)
                <a href="{{ $item['href'] }}" role="menuitem" @if ($isCurrent) aria-current="page" @endif {{ $itemAttributes->class($itemClass) }}>
            @else
                <button type="button" role="menuitem" @if ($isDisabled) aria-disabled="true" disabled @endif
                    @if ($isCurrent) aria-current="true" @endif {{ $itemAttributes->class($itemClass) }}>
            @endif
                @if (! empty($item['icon']))
                    <x-ui.icon :name="$item['icon']" />
                @endif
                <span class="min-w-0 flex-1">{{ $item['label'] }}</span>
                @if ($isCurrent)
                    <x-ui.icon name="check" label="Terpilih" />
                @endif
            @if (! empty($item['href']) && ! $isDisabled)
                </a>
            @else
                </button>
            @endif
        @endforeach

        {{ $slot }}
    </div>
</div>
