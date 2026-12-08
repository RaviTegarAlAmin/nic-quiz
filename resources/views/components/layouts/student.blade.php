{{--
    Student layout, B2 "Tinta" (docs/mockups/option-b2-tinta.html, student app bar).
    Top tab bar (Dashboard, Ujian, Nilai, Kelas), profile menu, skip link and toast area.
    Below md the tabs collapse into a menu (Alpine, bundled with Livewire).

    Props:
    - title: page title, shown before "NIC-Quiz" in the browser tab.
    - active: dashboard | ujian | nilai | kelas; defaults to the current route.
    - studentName, classroomName: shown in the profile menu; default to the signed-in student.

    Toasts: dispatch a window event, e.g. $dispatch('toast', { type: 'ok', message: 'Jawaban tersimpan.' })
    (type: ok | warn | bad | info). Session flashes 'success' and 'error' show on load.
--}}
@props([
    'title' => null,
    'active' => null,
    'studentName' => null,
    'classroomName' => null,
])

@php
    $student = auth()->user()?->student;
    $studentName ??= $student?->name ?? auth()->user()?->getUserProfileName();
    $classroomName ??= $student?->classroom?->name;

    $initials = collect(preg_split('/\s+/', trim((string) $studentName)))
        ->filter()
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');

    $tabs = [
        'dashboard' => ['label' => 'Dashboard', 'route' => 'student.dashboard', 'pattern' => 'student.dashboard',
            'icon' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>'],
        'ujian' => ['label' => 'Ujian', 'route' => 'student.exams.index', 'pattern' => 'student.exams*',
            'icon' => '<path d="M12 21V7"/><path d="m16 12 2 2 4-4"/><path d="M22 6V4a1 1 0 0 0-1-1h-5a4 4 0 0 0-4 4 4 4 0 0 0-4-4H3a1 1 0 0 0-1 1v13a1 1 0 0 0 1 1h6a3 3 0 0 1 3 3 3 3 0 0 1 3-3h6a1 1 0 0 0 1-1v-1.3"/>'],
        'nilai' => ['label' => 'Nilai', 'route' => 'student.grades.index', 'pattern' => 'student.grades*',
            'icon' => '<path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"/><path d="M14 2v5a1 1 0 0 0 1 1h5"/><path d="M8 18v-1"/><path d="M12 18v-6"/><path d="M16 18v-3"/>'],
        'kelas' => ['label' => 'Kelas', 'route' => 'student.classrooms.index', 'pattern' => 'student.classrooms*',
            'icon' => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>'],
    ];

    $active ??= collect($tabs)->search(fn (array $tab): bool => request()->routeIs($tab['pattern'])) ?: null;

    $flashToasts = collect([
        ['type' => 'ok', 'message' => session('success')],
        ['type' => 'bad', 'message' => session('error')],
    ])->filter(fn (array $toast): bool => filled($toast['message']))->values();

    $iconClass = 'size-[18px] shrink-0 fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]';
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' - NIC-Quiz' : 'NIC-Quiz' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{ $head ?? '' }}
</head>

<body class="ui-tinta min-h-screen">
    <a href="#konten"
        class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-ui focus:border-line focus:border-ink focus:bg-sheet focus:px-4 focus:py-2 focus:font-semibold focus:shadow-offset focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">
        Lewati ke konten utama
    </a>

    <header x-data="{ menuOpen: false }" x-on:keydown.escape.window="if (menuOpen) { menuOpen = false; $refs.menuButton.focus() }"
        class="sticky top-0 z-30 border-b-line border-ink bg-sheet">
        <div class="mx-auto flex h-[60px] max-w-[1376px] items-center gap-3 px-3 md:gap-7 md:px-5">
            <a href="{{ route('student.dashboard') }}"
                class="flex items-center gap-2 whitespace-nowrap rounded-ui text-lg font-bold no-underline [font-stretch:85%] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">
                <span aria-hidden="true"
                    class="grid size-7 place-items-center rounded-[5px] border-line-thin border-ink bg-indigo text-[15px] text-white shadow-[2px_2px_0_var(--ink)]">N</span>
                NIC-Quiz
            </a>

            <nav aria-label="Menu siswa" class="hidden h-full md:block">
                <ul class="m-0 flex h-full list-none gap-1 p-0">
                    @foreach ($tabs as $key => $tab)
                        <li>
                            <a href="{{ route($tab['route']) }}" wire:navigate
                                @if ($active === $key) aria-current="page" @endif
                                @class([
                                    '-mb-[2px] flex h-full items-center gap-[7px] border-b-[3px] px-3 font-semibold no-underline focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-indigo',
                                    'border-indigo text-indigo-text' => $active === $key,
                                    'border-transparent text-ink-2 hover:bg-head hover:text-ink' => $active !== $key,
                                ])>
                                <svg class="{{ $iconClass }}" viewBox="0 0 24 24" aria-hidden="true">{!! $tab['icon'] !!}</svg>
                                {{ $tab['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="ml-auto flex items-center gap-2">
                <div x-data="{ profileOpen: false }" x-on:keydown.escape="profileOpen = false; $refs.profileButton.focus()"
                    x-on:click.outside="profileOpen = false" class="relative">
                    <button type="button" x-ref="profileButton" x-on:click="profileOpen = ! profileOpen"
                        x-bind:aria-expanded="profileOpen.toString()" aria-expanded="false"
                        aria-controls="menu-profil"
                        class="flex items-center gap-2.5 rounded-ui px-1.5 py-1 text-right hover:bg-head focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">
                        <span class="hidden sm:block">
                            <span class="block text-sm font-semibold leading-tight">{{ $studentName }}</span>
                            @if ($classroomName)
                                <span class="block text-[12.5px] text-ink-2">Kelas {{ $classroomName }}</span>
                            @endif
                        </span>
                        <span aria-hidden="true"
                            class="grid size-[34px] shrink-0 place-items-center rounded-full border-line-thin border-ink bg-tint text-[13px] font-bold text-indigo-text">{{ $initials }}</span>
                        <span class="sr-only">Buka menu profil</span>
                    </button>

                    <div id="menu-profil" x-show="profileOpen" x-transition.opacity.duration.100ms style="display: none"
                        class="absolute right-0 top-full z-40 mt-2 w-56 overflow-hidden rounded-ui border-line border-ink bg-sheet shadow-offset">
                        <div class="border-b-line-thin border-ink bg-head px-4 py-3 sm:hidden">
                            <span class="block text-sm font-semibold">{{ $studentName }}</span>
                            @if ($classroomName)
                                <span class="block text-[12.5px] text-ink-2">Kelas {{ $classroomName }}</span>
                            @endif
                        </div>
                        <a href="{{ route('user.profile') }}"
                            class="flex items-center gap-2.5 px-4 py-2.5 font-semibold no-underline hover:bg-head focus-visible:bg-tint focus-visible:outline-none">
                            <svg class="{{ $iconClass }}" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                            Profil saya
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="border-t-line-thin border-rule-soft">
                            @csrf
                            <button type="submit"
                                class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left font-semibold text-bad hover:bg-bad-bg focus-visible:bg-bad-bg focus-visible:outline-none">
                                <svg class="{{ $iconClass }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>

                <button type="button" x-ref="menuButton" x-on:click="menuOpen = ! menuOpen" x-bind:aria-expanded="menuOpen.toString()"
                    aria-expanded="false" aria-controls="menu-siswa-ponsel"
                    class="flex h-[38px] items-center gap-2 rounded-ui border-line-thin border-ink bg-sheet px-3 font-semibold shadow-[2px_2px_0_var(--ink)] hover:bg-head focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo md:hidden">
                    <svg x-show="! menuOpen" class="{{ $iconClass }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></svg>
                    <svg x-show="menuOpen" style="display: none" class="{{ $iconClass }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    Menu
                </button>
            </div>
        </div>

        <nav id="menu-siswa-ponsel" aria-label="Menu siswa" x-show="menuOpen" x-transition.opacity.duration.100ms
            style="display: none" class="border-t-line-thin border-ink bg-sheet md:hidden">
            <ul class="m-0 list-none p-2">
                @foreach ($tabs as $key => $tab)
                    <li>
                        <a href="{{ route($tab['route']) }}" wire:navigate
                            @if ($active === $key) aria-current="page" @endif
                            @class([
                                'flex items-center gap-2.5 rounded-ui border-l-[3px] px-3 py-3 font-semibold no-underline focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-indigo',
                                'border-indigo bg-tint text-indigo-text' => $active === $key,
                                'border-transparent text-ink-2 hover:bg-head hover:text-ink' => $active !== $key,
                            ])>
                            <svg class="{{ $iconClass }}" viewBox="0 0 24 24" aria-hidden="true">{!! $tab['icon'] !!}</svg>
                            {{ $tab['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </header>

    <main id="konten" tabindex="-1" {{ $attributes->class(['mx-auto max-w-[1376px] px-3 py-5 focus:outline-none md:px-5 md:py-6']) }}>
        {{ $slot }}
    </main>

    <div x-data="{
            toasts: @js($flashToasts),
            nextId: 0,
            init() {
                this.toasts = this.toasts.map((toast) => this.schedule(toast));
            },
            schedule(toast) {
                const id = this.nextId++;
                setTimeout(() => this.dismiss(id), 5000);
                const type = ['ok', 'warn', 'bad'].includes(toast.type) ? toast.type : 'info';
                return { id, type, message: toast.message };
            },
            dismiss(id) {
                this.toasts = this.toasts.filter((toast) => toast.id !== id);
            },
        }" x-on:toast.window="toasts.push(schedule($event.detail))" role="status" aria-live="polite"
        aria-label="Pemberitahuan"
        class="pointer-events-none fixed bottom-4 right-4 z-50 flex w-[min(360px,calc(100vw-2rem))] flex-col gap-2">
        {{ $toasts ?? '' }}
        <template x-for="toast in toasts" x-bind:key="toast.id">
            {{-- Same markup as components/ui/toast, driven by toast.type: icon shape plus a hidden status word. --}}
            <div x-transition.opacity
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

    @livewireScripts
    {{ $scripts ?? '' }}
</body>

</html>
