{{--
    Admin classrooms page (route admin.classrooms, T038), B2 "Tinta" on components/layouts/staff
    (set by Index's #[Layout]). Two lazy panels: the class list (IndexLeftPanel) and the chosen
    class (IndexRightPanel). Toasts: the left panel turns the panels' `show-toast` into the
    layout's `toast` event; this page adds no second bridge.

    From md up the panels sit side by side at the height of the screen and each scrolls itself
    (the right panel's root is the scroller, so its wrapper is a flex column with min-h-0).
    Below md they stack in the page's own scroll, and choosing a class scrolls to its detail.
--}}
<div class="flex min-w-0 flex-col gap-4 md:h-[calc(100dvh-108px)] lg:h-[calc(100dvh-3rem)]"
    x-on:classroom-selected.window="if (window.matchMedia('(max-width: 767px)').matches) $nextTick(() => $refs.classroomDetail.scrollIntoView({ block: 'start' }))">

    <div class="flex min-w-0 flex-shrink-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h1 class="m-0 min-w-0 text-title font-bold leading-tight [overflow-wrap:anywhere] [font-stretch:85%]">Manajemen Kelas</h1>
        <p class="m-0 text-ink-2">Pilih kelas untuk melihat ringkasan, pengajaran, jadwal dan siswanya.</p>
    </div>

    <div class="flex min-w-0 flex-col gap-4 md:min-h-0 md:flex-1 md:flex-row">
        <section aria-label="Daftar kelas" class="flex w-full min-w-0 flex-shrink-0 flex-col md:min-h-0 md:w-64 lg:w-72">
            <livewire:admin.classroom.index-left-panel lazy />
        </section>

        <section x-ref="classroomDetail" aria-label="Detail kelas"
            class="flex min-h-[60vh] min-w-0 scroll-mt-[72px] flex-col md:min-h-0 md:flex-1">
            <livewire:admin.classroom.index-right-panel lazy />
        </section>
    </div>
</div>
