{{--
    Loading placeholder of the admin dashboard (Main is #[Lazy]). Same grid as main.blade.php,
    built from x-ui.skeleton (spec rule 5): heading, the four counts, the class list and the
    schedule. The page and card titles are the real ones; nothing else is invented.
--}}
<div class="grid min-w-0 grid-cols-1 gap-[18px]" aria-busy="true">
    <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-2">
        <h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">Dashboard Admin</h1>
        <x-ui.skeleton class="w-48 max-w-full" label="Memuat dashboard" />
    </div>

    <div class="grid grid-cols-2 gap-[1.5px] overflow-hidden rounded-ui border-line border-ink bg-ink lg:grid-cols-4" aria-hidden="true">
        @for ($stat = 0; $stat < 4; $stat++)
            <div class="flex min-w-0 items-center gap-3.5 bg-sheet px-4 py-4">
                <x-ui.skeleton variant="block" class="h-10 w-8" />
                <x-ui.skeleton :lines="2" class="w-32 max-w-full" />
            </div>
        @endfor
    </div>

    <x-ui.card title="Daftar Kelas" level="2" flush>
        <ul class="m-0 list-none p-0" aria-hidden="true">
            @for ($row = 0; $row < 6; $row++)
                <li class="grid grid-cols-[48px_minmax(0,1fr)_64px] items-center gap-x-3.5 border-t border-rule px-3 py-[9px] first:border-t-0 sm:grid-cols-[48px_32px_minmax(0,1fr)_40px_40px_96px]">
                    <x-ui.skeleton variant="block" class="h-4 w-10" />
                    <x-ui.skeleton class="hidden sm:grid" />
                    <x-ui.skeleton class="w-40 max-w-full" />
                    <x-ui.skeleton class="hidden sm:grid" />
                    <x-ui.skeleton class="hidden sm:grid" />
                    <x-ui.skeleton variant="block" class="h-2 w-full" />
                </li>
            @endfor
        </ul>
    </x-ui.card>

    <x-ui.card title="Jadwal Pelajaran" level="2">
        <div class="grid min-w-0 gap-3" aria-hidden="true">
            <x-ui.skeleton variant="block" class="h-8 w-56 max-w-full" />
            <x-ui.skeleton variant="block" class="h-8 w-40 max-w-full" />
            @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $day)
                <div class="grid min-w-0 grid-cols-[3.75rem_minmax(0,1fr)] items-start gap-x-3">
                    <x-ui.skeleton class="w-12 pt-2" />
                    <div class="flex min-w-0 flex-wrap gap-1.5">
                        @for ($period = 0; $period < 4; $period++)
                            <x-ui.skeleton variant="block" class="h-10 w-[4.25rem]" />
                        @endfor
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>
</div>
