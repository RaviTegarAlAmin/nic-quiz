<div class="flex min-h-0 flex-1 flex-col pb-1 pr-1">
    <x-ui.card>
        <div class="grid gap-4">
            <x-ui.skeleton label="Memuat detail kelas" class="w-1/3" />
            <div class="flex gap-2">
                <x-ui.skeleton variant="block" class="h-8 w-24" />
                <x-ui.skeleton variant="block" class="h-8 w-24" />
                <x-ui.skeleton variant="block" class="h-8 w-24" />
            </div>
            <div class="flex items-center gap-3">
                <x-ui.skeleton variant="circle" class="size-11" />
                <x-ui.skeleton :lines="2" class="flex-1" />
            </div>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <x-ui.skeleton variant="block" />
                <x-ui.skeleton variant="block" />
                <x-ui.skeleton variant="block" />
                <x-ui.skeleton variant="block" />
            </div>
            <x-ui.skeleton :lines="3" />
        </div>
    </x-ui.card>
</div>
