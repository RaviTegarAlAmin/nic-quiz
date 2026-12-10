{{--
    UI gallery: every B2 "Tinta" component in every state, inside the student layout.
    Not routed and not linked from any menu. tests/Feature/UiGalleryTest.php renders it to
    storage/app/ui/gallery.html for html-shot (see docs/ui/README.md).

    Each part owns one section file in resources/views/ui/gallery/<part>.blade.php, so parallel
    tasks never edit this file. A missing section file is skipped.
--}}
@php
    $sections = [
        'foundations' => 'Dasar',
        'actions' => 'Tombol dan ikon',
        'forms' => 'Formulir',
        'display' => 'Tampilan data',
        'structure' => 'Struktur',
        'overlays' => 'Lapisan',
        'exam' => 'Ujian',
        'staff' => 'Guru dan admin',
    ];
@endphp

<x-layouts.student title="Galeri komponen" active="dashboard" student-name="Rani Saputri" classroom-name="VIII B">
    <div class="grid gap-8">
        <header class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-3">
            <div class="grid gap-2">
                <h1 class="m-0 text-title font-bold leading-tight [font-stretch:85%]">Galeri komponen</h1>
                <p class="m-0 max-w-[70ch] text-ink-2">
                    Semua komponen B2 Tinta dalam setiap keadaannya, dengan isi aplikasi sendiri. Halaman ini hanya
                    untuk pengembang dan dibandingkan dengan mockup <code>docs/mockups/option-b2-tinta.html</code>.
                </p>
            </div>
            <nav aria-label="Bagian galeri">
                <ul class="m-0 flex list-none flex-wrap gap-1 p-0">
                    @foreach ($sections as $part => $label)
                        @if (view()->exists('ui.gallery.'.$part))
                            <li>
                                <a href="#galeri-{{ $part }}"
                                    class="block rounded-ui px-3 py-1.5 text-sm font-semibold text-ink-2 no-underline hover:bg-sheet hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">{{ $label }}</a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </nav>
        </header>

        @foreach ($sections as $part => $label)
            @includeIf('ui.gallery.'.$part, ['sectionId' => 'galeri-'.$part, 'sectionTitle' => $label])
        @endforeach
    </div>
</x-layouts.student>
