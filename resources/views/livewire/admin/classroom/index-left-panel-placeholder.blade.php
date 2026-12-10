{{--
    Loading placeholder of the admin classrooms left panel (IndexLeftPanel::placeholder), built
    from components/ui/skeleton in the shape of the panel: the "Buat kelas baru" button, the list
    heading and four classroom rows.
--}}
<div class="flex h-full min-h-0 min-w-0 flex-col gap-3">
    <x-ui.skeleton variant="block" class="h-[38px] w-full" label="Memuat daftar kelas" />

    <div class="flex items-center justify-between gap-2">
        <x-ui.skeleton class="w-28" />
        <x-ui.skeleton class="w-12" />
    </div>

    <div class="grid gap-2">
        @foreach (['w-1/3', 'w-2/5', 'w-1/4', 'w-1/3'] as $nameWidth)
            <div class="grid gap-2 rounded-ui border-line-thin border-rule bg-sheet px-3 py-2.5">
                <x-ui.skeleton class="{{ $nameWidth }}" />
                <x-ui.skeleton class="w-3/4" />
                <x-ui.skeleton variant="block" class="h-2 w-full" />
            </div>
        @endforeach
    </div>
</div>
