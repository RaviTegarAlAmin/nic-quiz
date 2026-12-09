@php
    $students = $currentClassroomStudents ?? [];
@endphp

<div class="grid gap-3 py-1">
    <div>
        <h3 class="m-0 text-lg font-bold leading-tight [font-stretch:85%]">Siswa</h3>
        <p class="m-0 text-meta text-ink-2">{{ count($students) }} siswa terdaftar di kelas ini</p>
    </div>

    @if (empty($students))
        <x-ui.empty-state title="Belum ada siswa" level="4">
            Siswa belum ditempatkan di kelas ini.
        </x-ui.empty-state>
    @else
        <x-ui.table :caption="'Siswa kelas '.($currentClassroomOverview['name'] ?? '')" min-width="680px" dense>
            <x-slot:head>
                <th scope="col" class="text-right">No</th>
                <th scope="col">Nama</th>
                <th scope="col">NIS</th>
                <th scope="col">Jenis kelamin</th>
                <th scope="col">Tanggal lahir</th>
                <th scope="col">Alamat</th>
            </x-slot:head>
            @foreach ($students as $index => $student)
                <tr wire:key="student-{{ $student['id'] }}">
                    <td class="text-right tabular-nums text-ink-2">{{ $index + 1 }}</td>
                    <th scope="row">{{ $student['name'] }}</th>
                    <td class="tabular-nums">{{ $student['nis'] }}</td>
                    <td>{{ $student['gender'] === 'Laki-Laki' ? 'Laki-laki' : 'Perempuan' }}</td>
                    <td class="whitespace-nowrap">{{ \Carbon\Carbon::parse($student['born_date'])->translatedFormat('d M Y') }}</td>
                    <td class="max-w-[220px] truncate text-ink-2" title="{{ $student['address'] }}">
                        {{ Str::of($student['address'])->squish() }}
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</div>
