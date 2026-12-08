{{--
    Tabs, B2 "Tinta" (mockup .seg in a box head, and the .tabs underline of the top bar).
    A real tablist: arrow keys, Home and End move between tabs (disabled ones are skipped), only
    the selected tab is in the tab order, and the selection is aria-selected plus a tint or an
    underline, never colour alone.

        <x-ui.tabs id="saring-ujian" label="Saring ujian" :tabs="$tabs" selected="all" controls="daftar-ujian" />
        <x-ui.tabs id="saring-ujian" label="Saring ujian" :tabs="$tabs" :selected="$filter" wire:model.live="filter" />
        <x-ui.tabs id="nilai" label="Bagian nilai" :tabs="$tabs" variant="line" x-model="bagian">
            <div x-show="selected === 'ringkasan'">...</div>   (the slot is the tab panel)
        </x-ui.tabs>

    Props:
    - tabs: [value => 'Label'] or [value => ['label' => ..., 'count' => 5, 'icon' => 'play',
      'disabled' => true, 'preview' => 'hover' | 'focus']]. preview is gallery only: it holds that
      state without a pointer or keyboard.
    - selected: the value selected on render. With Livewire pass the property too, so a re-render
      keeps it.
    - label: aria-label of the tablist (required, says what the tabs choose).
    - id: base of the tab and panel ids (default random; pass one under Livewire so ids stay put).
    - variant: segment (default, mockup .seg) | line (underline, for page sections).
    - block: true stretches the tabs over the full width (phones, narrow box heads).
    - controls: id of the region the tabs filter when it lives elsewhere (e.g. a list in the card
      body). With a default slot the slot itself becomes that region (role="tabpanel").

    The selected value lives in Alpine as `selected` (x-modelable), so wire:model and x-model on the
    component bind to it, and the slot can read it. Extra attributes land on the outer element.
--}}
@props([
    'tabs' => [],
    'selected' => null,
    'label',
    'id' => null,
    'variant' => 'segment',
    'block' => false,
    'controls' => null,
])

@php
    $baseId = $id ?: 'tabs-'.\Illuminate\Support\Str::random(6);

    $tabItems = collect($tabs)->values()->map(function ($tab, int $index) use ($tabs, $baseId): array {
        $value = (string) array_keys($tabs)[$index];
        $tab = is_array($tab) ? $tab : ['label' => $tab];

        return $tab + ['value' => $value, 'id' => $baseId.'-tab-'.($index + 1)];
    });
    $tabIds = $tabItems->pluck('id', 'value')->all();

    $selectedValue = (string) ($selected ?? $tabItems->first(fn (array $tab): bool => empty($tab['disabled']))['value'] ?? '');
    $hasPanel = $slot->hasActualContent();
    $panelId = $hasPanel ? $baseId.'-panel' : $controls;
    $isLine = $variant === 'line';

    $listClasses = $isLine
        ? ['flex min-w-0 gap-1 overflow-x-auto border-b-line-thin border-ink', 'w-full' => $block]
        : ['min-w-0 overflow-hidden rounded-ui border-line-thin border-ink bg-sheet', $block ? 'flex w-full' : 'inline-flex'];

    $tabBase = $isLine
        ? '-mb-[1.5px] flex h-11 items-center gap-[7px] whitespace-nowrap border-b-[3px] border-transparent px-3 text-[14.5px] font-semibold text-ink-2 hover:bg-head hover:text-ink aria-selected:border-indigo aria-selected:text-indigo-text aria-selected:hover:bg-transparent'
        : 'flex items-center gap-1.5 whitespace-nowrap border-l-line-thin border-ink px-[11px] py-[5px] text-[13.5px] font-semibold text-ink first:border-l-0 hover:bg-head aria-selected:bg-tint aria-selected:text-indigo-text aria-selected:hover:bg-tint';

    $tabClasses = [
        'relative m-0 cursor-pointer select-none bg-transparent leading-snug',
        'transition-colors duration-100 ease-out motion-reduce:transition-none',
        'focus-visible:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-indigo',
        'disabled:cursor-not-allowed disabled:text-idle',
        $isLine ? 'disabled:hover:bg-transparent' : 'disabled:bg-ground disabled:hover:bg-ground',
        $tabBase,
        'flex-1 justify-center' => $block,
    ];
@endphp

<div {{ $attributes->class(['min-w-0', 'w-full' => $block, 'inline-block max-w-full' => ! $block && ! $isLine])->merge([
    'x-data' => '{
        selected: '.\Illuminate\Support\Js::from($selectedValue).',
        tabIds: '.\Illuminate\Support\Js::from($tabIds).',
        moveFocus(step) {
            const tabs = [...this.$refs.tablist.querySelectorAll(\'[role=tab]:not([disabled])\')];
            if (tabs.length === 0) { return; }
            const index = tabs.indexOf(document.activeElement);
            const next = step === \'first\' ? tabs[0] : step === \'last\' ? tabs[tabs.length - 1] : tabs[(index + step + tabs.length) % tabs.length];
            next.focus();
            next.click();
        },
    }',
    'x-modelable' => 'selected',
]) }}>
    <div role="tablist" aria-label="{{ $label }}" x-ref="tablist" @class($listClasses)
        x-on:keydown.arrow-right.prevent="moveFocus(1)" x-on:keydown.arrow-left.prevent="moveFocus(-1)"
        x-on:keydown.home.prevent="moveFocus('first')" x-on:keydown.end.prevent="moveFocus('last')">
        @foreach ($tabItems as $tab)
            @php
                $isSelected = $tab['value'] === $selectedValue;
                $valueJs = \Illuminate\Support\Js::from($tab['value']);
                $preview = $tab['preview'] ?? null;
            @endphp
            <button type="button" role="tab" id="{{ $tab['id'] }}"
                @if ($panelId) aria-controls="{{ $panelId }}" @endif
                aria-selected="{{ $isSelected ? 'true' : 'false' }}" tabindex="{{ $isSelected ? '0' : '-1' }}"
                @disabled(! empty($tab['disabled']))
                x-bind:aria-selected="selected === {{ $valueJs }} ? 'true' : 'false'"
                x-bind:tabindex="selected === {{ $valueJs }} ? 0 : -1"
                x-on:click="selected = {{ $valueJs }}"
                @class([
                    ...$tabClasses,
                    '!bg-head !text-ink' => $preview === 'hover',
                    'z-10 outline outline-2 -outline-offset-2 outline-indigo' => $preview === 'focus',
                ])>
                @if (! empty($tab['icon']))
                    <x-ui.icon :name="$tab['icon']" size="sm" />
                @endif
                <span>{{ $tab['label'] }}</span>
                @if (isset($tab['count']))
                    <span class="text-xs font-semibold text-ink-2">{{ $tab['count'] }}</span>
                @endif
            </button>
        @endforeach
    </div>

    @if ($hasPanel)
        <div role="tabpanel" id="{{ $panelId }}" tabindex="0"
            @if (isset($tabIds[$selectedValue])) aria-labelledby="{{ $tabIds[$selectedValue] }}" @endif
            x-bind:aria-labelledby="tabIds[selected]"
            class="min-w-0 rounded-ui pt-3 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">
            {{ $slot }}
        </div>
    @endif
</div>
