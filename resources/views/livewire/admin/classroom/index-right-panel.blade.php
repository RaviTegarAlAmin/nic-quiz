{{--
    Right panel of the admin classrooms page (T038 part C): the chosen class with four tabs.
    activeEdit (Alpine) says which form of the overview is open: homeroom, profile or delete; it
    closes when another class or tab is chosen, on Escape, or on close-edit after a save. A tab click calls selectTab, which
    loads the tab's data.
--}}
<div class="flex min-h-0 flex-1 flex-col overflow-y-auto pb-1 pr-1">

    <div x-data="{ activeEdit: null, selected: @entangle('selectedClassroomId') }"
        x-effect="selected; activeEdit = null"
        x-on:keyup.escape.window="activeEdit = null" x-on:close-edit.window="activeEdit = null" class="contents">

        @if (! $selectedClassroomId)
            <x-ui.empty-state title="Pilih kelas untuk melihat detail" :level="2" class="flex-1 content-center">
                Pilih salah satu kelas di daftar kelas.
            </x-ui.empty-state>
        @else
            @php
                $classroomTabs = [
                    'overview' => 'Ringkasan',
                    'teachings' => 'Pengajaran',
                    'schedules' => 'Jadwal',
                    'students' => 'Siswa',
                ];
            @endphp

            <x-ui.card id="detail-kelas" :title="'Kelas '.($currentClassroomOverview['name'] ?? '-')" :level="2">
                <x-ui.tabs id="tab-kelas" label="Bagian detail kelas" block :tabs="$classroomTabs"
                    :selected="$activeTab" wire:key="tab-kelas-{{ $selectedClassroomId }}"
                    x-on:click="if ($event.target.closest('[role=tab]')) { activeEdit = null; $wire.selectTab(selected) }">

                    <div wire:loading.block wire:target="selectTab" class="grid gap-4 py-2">
                        <x-ui.skeleton label="Memuat data kelas" class="w-1/3" />
                        <x-ui.skeleton variant="block" class="h-24" />
                        <x-ui.skeleton :lines="3" />
                    </div>

                    <div wire:loading.remove wire:target="selectTab">
                        @switch($activeTab)
                            @case('overview')
                                @include('livewire.admin.classroom.tabs.overview')
                            @break

                            @case('teachings')
                                @include('livewire.admin.classroom.tabs.teachings')
                            @break

                            @case('schedules')
                                @include('livewire.admin.classroom.tabs.schedules')
                            @break

                            @case('students')
                                @include('livewire.admin.classroom.tabs.students')
                            @break
                        @endswitch
                    </div>
                </x-ui.tabs>
            </x-ui.card>
        @endif

    </div>

</div>
