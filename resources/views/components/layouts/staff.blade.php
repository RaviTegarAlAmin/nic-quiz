{{--
    Staff layout (teacher and admin), B2 "Tinta" (docs/mockups/option-b2-tinta.html, admin
    section: side menu). Same head as the student layout: Vite only, lang="id", skip link, toasts.
    From lg up the menu is a fixed side column; below lg it folds behind a Menu button in a top bar.

    Props:
    - title: page title, shown before "NIC-Quiz" in the browser tab.
    - role: teacher | admin; picks the menu. Defaults to the signed-in user's role, the way the
      old layout/main picked its sidebar.
    - active: key of the current menu item (teacher: dashboard | ujian | kelas; admin: dashboard |
      kelas | siswa | guru); defaults to the current route.

    Toasts: components/ui/toast-region. Dispatch a window event, e.g.
    $dispatch('toast', { type: 'ok', message: 'Data tersimpan.' }) (type: ok | warn | bad | info).
    bad and warn stay until closed. Session flashes 'success' and 'error' show on load.
--}}
@props([
    'title' => null,
    'role' => null,
    'active' => null,
])

@php
    $user = auth()->user();
    $role ??= $user?->isAdmin() ? 'admin' : 'teacher';
    $userName = $user?->getUserProfileName();

    $menus = [
        'teacher' => [
            'dashboard' => ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'route' => 'dashboard.teacher', 'patterns' => ['dashboard.teacher']],
            'ujian' => ['label' => 'Ujian', 'icon' => 'book-open-check', 'route' => 'exams', 'patterns' => ['exams', 'exams.*', 'teacher.exams.*']],
            'kelas' => ['label' => 'Kelas', 'icon' => 'school', 'route' => 'teacher.classrooms', 'patterns' => ['teacher.classrooms*']],
        ],
        'admin' => [
            'dashboard' => ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'route' => 'admin.dashboard', 'patterns' => ['admin.dashboard']],
            'kelas' => ['label' => 'Kelas', 'icon' => 'school', 'route' => 'admin.classrooms', 'patterns' => ['admin.classrooms*']],
            'siswa' => ['label' => 'Siswa', 'icon' => 'graduation-cap', 'route' => 'admin.students.index', 'patterns' => ['admin.students.*']],
            'guru' => ['label' => 'Guru', 'icon' => 'users', 'route' => 'admin.teachers.index', 'patterns' => ['admin.teachers.*']],
        ],
    ];
    $items = $menus[$role] ?? $menus['teacher'];
    $roleLabel = $role === 'admin' ? 'Admin' : 'Guru';
    $menuLabel = $role === 'admin' ? 'Menu admin' : 'Menu guru';
    $homeRoute = reset($items)['route'];

    $active ??= collect($items)->search(fn (array $item): bool => request()->routeIs(...$item['patterns'])) ?: null;
    $onProfile = request()->routeIs('user.profile');

    $flashToasts = collect([
        ['type' => 'ok', 'message' => session('success')],
        ['type' => 'bad', 'message' => session('error')],
    ])->filter(fn (array $toast): bool => filled($toast['message']))->values()->all();

    $focusRing = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo';
    $itemClass = 'flex items-center gap-2.5 rounded-ui border-line-thin px-2.5 py-2 font-semibold no-underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo';
    $itemCurrent = 'border-indigo bg-tint text-indigo-text';
    $itemIdle = 'border-transparent text-ink-2 hover:border-rule hover:bg-sheet hover:text-ink';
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

<body class="ui-tinta min-h-screen lg:grid lg:grid-cols-[200px_minmax(0,1fr)]">
    <a href="#konten"
        class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-ui focus:border-line focus:border-ink focus:bg-sheet focus:px-4 focus:py-2 focus:font-semibold focus:shadow-offset focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">
        Lewati ke konten utama
    </a>

    <div x-data="{ menuOpen: false }" x-on:keydown.escape.window="if (menuOpen) { menuOpen = false; $refs.menuButton.focus() }"
        class="max-lg:sticky max-lg:top-0 max-lg:z-30 lg:border-r-line lg:border-ink lg:bg-head">
        <div class="flex h-[60px] items-center gap-3 border-b-line border-ink bg-sheet px-3 md:px-5 lg:hidden">
            <a href="{{ route($homeRoute) }}" wire:navigate
                class="flex items-center gap-2 whitespace-nowrap rounded-ui text-lg font-bold no-underline [font-stretch:85%] {{ $focusRing }}">
                <span aria-hidden="true"
                    class="grid size-7 place-items-center rounded-[5px] border-line-thin border-ink bg-indigo text-body text-white shadow-[2px_2px_0_var(--ink)]">N</span>
                NIC-Quiz
            </a>
            <button type="button" x-ref="menuButton" x-on:click="menuOpen = ! menuOpen" x-bind:aria-expanded="menuOpen.toString()"
                aria-expanded="false" aria-controls="menu-staf"
                class="ml-auto flex h-[38px] items-center gap-2 rounded-ui border-line-thin border-ink bg-sheet px-3 font-semibold shadow-[2px_2px_0_var(--ink)] hover:bg-head {{ $focusRing }}">
                <x-ui.icon name="menu" x-show="! menuOpen" />
                <x-ui.icon name="x" x-show="menuOpen" style="display: none" />
                Menu
            </button>
        </div>

        {{-- Visible from lg without waiting for Alpine; below lg the class keeps it folded until the button opens it. --}}
        <nav id="menu-staf" aria-label="{{ $menuLabel }}" x-bind:class="{ 'max-lg:hidden': ! menuOpen }"
            class="flex flex-col gap-1 bg-head px-3 py-3 max-lg:hidden max-lg:max-h-[calc(100dvh-60px)] max-lg:overflow-y-auto max-lg:border-b-line max-lg:border-ink lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto lg:py-4">
            <a href="{{ route($homeRoute) }}" wire:navigate
                class="mb-3 hidden items-center gap-2 self-start whitespace-nowrap rounded-ui px-2 pt-1 text-lg font-bold no-underline [font-stretch:85%] lg:flex {{ $focusRing }}">
                <span aria-hidden="true"
                    class="grid size-7 place-items-center rounded-[5px] border-line-thin border-ink bg-indigo text-body text-white shadow-[2px_2px_0_var(--ink)]">N</span>
                NIC-Quiz
            </a>

            <p class="m-0 px-2.5 pb-1 pt-1 text-meta font-semibold text-ink-2 [font-stretch:85%] lg:pt-2.5">Menu</p>
            <ul class="m-0 grid list-none gap-1 p-0">
                @foreach ($items as $key => $item)
                    <li>
                        <a href="{{ route($item['route']) }}" wire:navigate
                            @if ($active === $key) aria-current="page" @endif
                            @class([$itemClass, $itemCurrent => $active === $key, $itemIdle => $active !== $key])>
                            <x-ui.icon :name="$item['icon']" />
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4 grid gap-1 border-t-line-thin border-rule pt-3 lg:mt-auto">
                <div class="flex min-w-0 items-center gap-2.5 px-2 pb-2">
                    <x-ui.avatar :name="$userName" />
                    <div class="min-w-0">
                        <span class="block truncate text-sm font-semibold leading-tight">{{ $userName }}</span>
                        <span class="block text-caption text-ink-2">{{ $roleLabel }}</span>
                    </div>
                </div>
                <a href="{{ route('user.profile') }}"
                    @if ($onProfile) aria-current="page" @endif
                    @class([$itemClass, $itemCurrent => $onProfile, $itemIdle => ! $onProfile])>
                    <x-ui.icon name="user" />
                    Profil saya
                </a>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit"
                        class="flex w-full items-center gap-2.5 rounded-ui border-line-thin border-transparent px-2.5 py-2 text-left font-semibold text-bad hover:border-bad hover:bg-bad-bg {{ $focusRing }}">
                        <x-ui.icon name="log-out" />
                        Keluar
                    </button>
                </form>
            </div>
        </nav>
    </div>

    <main id="konten" tabindex="-1" {{ $attributes->class(['min-w-0 px-3 py-3.5 focus:outline-none md:px-5 md:py-[18px] lg:px-[22px] lg:pb-[22px]']) }}>
        {{ $slot }}
    </main>

    <x-ui.toast-region :toasts="$flashToasts">{{ $toasts ?? '' }}</x-ui.toast-region>

    @livewireScripts
    {{ $scripts ?? '' }}
</body>

</html>
