{{--
    Loading placeholder of the student dashboard (Main is #[Lazy]). Same grid as main.blade.php,
    built from x-ui.skeleton (spec rule 5): greeting, the three exam counts, active exams beside
    the averages, latest scores. The card titles are the real ones; nothing else is invented.
--}}
<div class="grid min-w-0 grid-cols-1 gap-[18px]" aria-busy="true">
    <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-2">
        <x-ui.skeleton variant="block" class="h-9 w-56 max-w-full" label="Memuat dashboard" />
        <x-ui.skeleton class="w-72 max-w-full" />
    </div>

    <div class="grid grid-cols-2 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink sm:grid-cols-3 max-sm:[&>:last-child:nth-child(odd)]:col-span-2">
        @for ($stat = 0; $stat < 3; $stat++)
            {{-- Same cell as x-ui.stat: the number above the label below sm, beside it from sm. --}}
            <div class="grid min-w-0 content-start gap-y-1.5 bg-sheet p-3 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-center sm:gap-x-3.5 sm:gap-y-0 sm:px-[18px] sm:py-3.5">
                <x-ui.skeleton variant="block" class="h-10 w-8" />
                <x-ui.skeleton :lines="2" class="w-40 max-w-full" />
            </div>
        @endfor
    </div>

    <div class="grid min-w-0 grid-cols-1 items-start gap-[18px] xl:grid-cols-[minmax(0,7fr)_minmax(0,6fr)]">
        <x-ui.card title="Ujian Aktif" :level="2" flush>
            <ul class="m-0 list-none p-0" aria-hidden="true">
                @for ($row = 0; $row < 3; $row++)
                    <li class="grid grid-cols-[44px_minmax(0,1fr)] items-center gap-x-3.5 border-t border-rule px-3 py-[11px] first:border-t-0 sm:grid-cols-[48px_minmax(0,1fr)_auto] sm:px-4">
                        <x-ui.skeleton variant="block" class="h-6 w-11" />
                        <x-ui.skeleton :lines="2" />
                        <x-ui.skeleton variant="block" class="hidden h-8 w-20 sm:block" />
                    </li>
                @endfor
            </ul>
        </x-ui.card>

        <x-ui.card title="Rata-rata per mata pelajaran" :level="2" variant="box" flush>
            <ul class="m-0 list-none divide-y divide-rule p-0" aria-hidden="true">
                @for ($row = 0; $row < 4; $row++)
                    <li class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3 px-4 py-2.5">
                        <x-ui.skeleton variant="block" class="h-6 w-11" />
                        <x-ui.skeleton />
                        <x-ui.skeleton variant="block" class="h-6 w-12" />
                    </li>
                @endfor
            </ul>
        </x-ui.card>
    </div>

    <x-ui.card title="Nilai terbaru" :level="2" variant="box" flush>
        <ul class="m-0 list-none divide-y divide-rule p-0" aria-hidden="true">
            @for ($row = 0; $row < 5; $row++)
                <li class="grid grid-cols-[minmax(0,2fr)_minmax(0,1fr)_auto] items-center gap-4 px-4 py-3">
                    <x-ui.skeleton />
                    <x-ui.skeleton />
                    <x-ui.skeleton variant="block" class="h-6 w-14" />
                </li>
            @endfor
        </ul>
    </x-ui.card>
</div>
