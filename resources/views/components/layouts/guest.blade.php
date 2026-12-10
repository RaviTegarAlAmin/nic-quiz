{{--
    Guest layout, B2 "Tinta": pages for someone who is not signed in (the two login pages).
    No navigation: the school's name and NIC-Quiz on top, one narrow column for the form.
    Same head as the student layout (Vite only, lang="id", skip link), but only the stylesheet:
    these pages need no script.

        <x-layouts.guest title="Masuk">...</x-layouts.guest>

    Props:
    - title: page title, shown before "NIC-Quiz" in the browser tab.
--}}
@props([
    'title' => null,
])

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ? $title.' - NIC-Quiz' : 'NIC-Quiz' }}</title>
    @vite(['resources/css/app.css'])
</head>

<body class="ui-tinta min-h-screen">
    <a href="#konten"
        class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-ui focus:border-line focus:border-ink focus:bg-sheet focus:px-4 focus:py-2 focus:font-semibold focus:shadow-offset focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">
        Lewati ke konten utama
    </a>

    <header class="border-b-line border-ink bg-sheet">
        <div class="mx-auto flex h-[60px] max-w-[1376px] items-center gap-3 px-3 md:px-5">
            <span class="flex items-center gap-2 whitespace-nowrap text-lg font-bold [font-stretch:85%]">
                <span aria-hidden="true"
                    class="grid size-7 place-items-center rounded-[5px] border-line-thin border-ink bg-indigo text-body text-white shadow-[2px_2px_0_var(--ink)]">N</span>
                NIC-Quiz
            </span>
            <span class="ml-auto hidden text-meta text-ink-2 sm:block">MTs Nurul Islam Cisauk</span>
        </div>
    </header>

    <main id="konten" tabindex="-1" {{ $attributes->class(['mx-auto w-full max-w-[440px] px-3 py-8 focus:outline-none md:py-14']) }}>
        {{ $slot }}
    </main>
</body>

</html>
