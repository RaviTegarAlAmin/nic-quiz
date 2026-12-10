{{--
    Exam layout, B2 "Tinta" (docs/mockups/option-b2-tinta.html, exam page .exam-bar). No navigation:
    a sticky bar the page fills (title, time left, back link) above the main content, the skip
    link and the toast area. Same head as the student layout: Vite only, lang="id".

    Scripts and styles come from the Vite bundle (F-19): app.css, exam-attempt.css (Quill and
    KaTeX styles and the question viewer, F-8) and app.js (Quill, KaTeX, resources/js/exam-attempt.js).
    Alpine with its focus plugin comes with Livewire's script, as on every student page;
    components/ui/modal needs x-trap.

    Props:
    - title: page title, shown before "NIC-Quiz" in the browser tab.

    Slots: `bar` (the content of the sticky bar), default (main content), `head`, `scripts`.
    Extra attributes (x-data) land on the wrapper of the bar and the main content, so both share
    one Alpine scope.
--}}
@props([
    'title' => null,
])

@php
    $flashToasts = collect([
        ['type' => 'ok', 'message' => session('success')],
        ['type' => 'bad', 'message' => session('error')],
    ])->filter(fn (array $toast): bool => filled($toast['message']))->values()->all();
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' - NIC-Quiz' : 'NIC-Quiz' }}</title>
    @vite(['resources/css/app.css', 'resources/css/exam-attempt.css', 'resources/js/app.js'])
    @livewireStyles
    {{ $head ?? '' }}
</head>

<body class="ui-tinta min-h-screen bg-ground">
    <a href="#konten"
        class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-ui focus:border-line focus:border-ink focus:bg-sheet focus:px-4 focus:py-2 focus:font-semibold focus:shadow-offset focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">
        Lewati ke konten utama
    </a>

    <div {{ $attributes->class(['min-h-screen']) }}>
        <header class="sticky top-0 z-30 border-b-line border-ink bg-sheet">
            <div class="mx-auto flex min-h-[60px] max-w-[1376px] flex-wrap items-center gap-x-[18px] gap-y-2 px-3 py-2.5 md:px-5">
                {{ $bar ?? '' }}
            </div>
        </header>

        <main id="konten" tabindex="-1" class="mx-auto max-w-[1376px] px-3 py-5 focus:outline-none md:px-5 md:py-6">
            {{ $slot }}
        </main>
    </div>

    <x-ui.toast-region :toasts="$flashToasts">{{ $toasts ?? '' }}</x-ui.toast-region>

    @livewireScripts
    {{ $scripts ?? '' }}
</body>

</html>
