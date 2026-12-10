{{--
    Toast area, B2 "Tinta": the one aria-live region of a layout (components/layouts/student; the
    staff layout uses it too). Shows the toasts dispatched as window events and the session
    flashes passed in, each with the markup of components/ui/toast.

        <x-ui.toast-region :toasts="[['type' => 'ok', 'message' => session('success')]]" />
        From anywhere: $dispatch('toast', { type: 'ok', message: 'Jawaban tersimpan.' })
        (type: ok | warn | bad | info; anything else is shown as info).

    Timing (P22): bad and warn toasts stay until the close button is pressed. ok and info close
    after 5 seconds; the countdown pauses while the pointer is over the toast or focus is inside
    it, and goes on with the time that was left.

    Props:
    - toasts: list of ['type' => ..., 'message' => ...] shown on load; empty messages are skipped.

    Slot: extra markup inside the region (e.g. a static x-ui.toast).
--}}
@props([
    'toasts' => [],
])

@php
    $initialToasts = collect($toasts)
        ->filter(fn (array $toast): bool => filled($toast['message'] ?? null))
        ->map(fn (array $toast): array => ['type' => $toast['type'] ?? 'info', 'message' => (string) $toast['message']])
        ->values();
@endphp

<div x-data="{
        toasts: [],
        nextId: 0,
        lifetime: 5000,
        init() {
            @js($initialToasts).forEach((toast) => this.add(toast));
        },
        add(toast) {
            const type = ['ok', 'warn', 'bad'].includes(toast?.type) ? toast.type : 'info';
            const item = {
                id: this.nextId++,
                type,
                message: String(toast?.message ?? ''),
                persistent: type === 'bad' || type === 'warn',
                remaining: this.lifetime,
                startedAt: 0,
                timer: null,
                hovered: false,
                focused: false,
            };
            this.toasts.push(item);
            this.resume(item.id);
        },
        find(id) {
            return this.toasts.find((toast) => toast.id === id);
        },
        resume(id) {
            const toast = this.find(id);
            if (! toast || toast.persistent || toast.timer !== null || toast.hovered || toast.focused) return;
            toast.startedAt = Date.now();
            toast.timer = setTimeout(() => this.dismiss(id), toast.remaining);
        },
        pause(id) {
            const toast = this.find(id);
            if (! toast || toast.timer === null) return;
            clearTimeout(toast.timer);
            toast.timer = null;
            toast.remaining = Math.max(1000, toast.remaining - (Date.now() - toast.startedAt));
        },
        dismiss(id) {
            const toast = this.find(id);
            if (toast) clearTimeout(toast.timer);
            this.toasts = this.toasts.filter((item) => item.id !== id);
        },
    }" x-on:toast.window="add($event.detail)" role="status" aria-live="polite" aria-label="Pemberitahuan"
    {{ $attributes->class(['pointer-events-none fixed bottom-4 right-4 z-50 flex w-[min(360px,calc(100vw-2rem))] flex-col gap-2']) }}>
    {{ $slot }}
    <template x-for="toast in toasts" x-bind:key="toast.id">
        {{-- Same markup as components/ui/toast, driven by toast.type: icon shape plus a hidden status word. --}}
        <div x-transition.opacity x-bind:data-persistent="toast.persistent"
            x-on:mouseenter="toast.hovered = true; pause(toast.id)"
            x-on:mouseleave="toast.hovered = false; resume(toast.id)"
            x-on:focusin="toast.focused = true; pause(toast.id)"
            x-on:focusout="if (! $el.contains($event.relatedTarget)) { toast.focused = false; resume(toast.id) }"
            x-bind:class="{ 'before:bg-ok': toast.type === 'ok', 'before:bg-warn': toast.type === 'warn', 'before:bg-bad': toast.type === 'bad', 'before:bg-indigo': toast.type === 'info' }"
            class="pointer-events-auto relative flex min-w-0 items-start gap-3 overflow-hidden rounded-ui border-line border-ink bg-sheet py-3 pl-5 pr-3 text-ink shadow-offset before:absolute before:inset-y-0 before:left-0 before:w-1.5 before:content-['']">
            <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full"
                x-bind:class="{ 'bg-ok-bg text-ok': toast.type === 'ok', 'bg-warn-bg text-warn': toast.type === 'warn', 'bg-bad-bg text-bad': toast.type === 'bad', 'bg-tint text-indigo-text': toast.type === 'info' }">
                <x-ui.icon name="circle-check" x-show="toast.type === 'ok'" />
                <x-ui.icon name="triangle-alert" x-show="toast.type === 'warn'" />
                <x-ui.icon name="circle-alert" x-show="toast.type === 'bad'" />
                <x-ui.icon name="info" x-show="toast.type === 'info'" />
            </span>
            <div class="grid min-w-0 flex-1 gap-0.5 pt-1">
                <p class="m-0 font-semibold leading-snug">
                    <span class="sr-only" x-text="({ ok: 'Berhasil', warn: 'Perhatian', bad: 'Gagal', info: 'Info' })[toast.type] + ': '"></span><span x-text="toast.message"></span>
                </p>
            </div>
            <x-ui.icon-button icon="x" label="Tutup pemberitahuan" x-on:click="dismiss(toast.id)" />
        </div>
    </template>
</div>
