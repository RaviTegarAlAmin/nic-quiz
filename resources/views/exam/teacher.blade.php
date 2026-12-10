{{--
    Teacher exam list (route exams, T035 part A), B2 "Tinta" on components/layouts/staff. Teacher
    pages have no mockup of their own: built from the admin section's shell (head with actions,
    framed table with icon actions) and x-ui components.

    Data: what ExamController::indexTeacher already passes. $exams: the teacher's exams, newest
    first, with course, examAssignments.teaching.classroom and the multiple_choice_count and
    essay_count counts; $courses: the subjects the teacher teaches (for the add-exam form). The
    view runs no query of its own.

    Dialogs: "tambah-ujian" (x-ui.modal with livewire:exam.add-exam) and one x-ui.confirm per
    exam before the DELETE form of exams.destroy is sent. Each row's actions are named buttons
    and links that say which exam they act on.
--}}
@php
    $examRows = collect($exams)->map(function ($exam): array {
        $classroomNames = collect($exam->examAssignments)
            ->map(fn ($assignment): ?string => $assignment->teaching?->classroom?->name)
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL)
            ->values();

        return [
            'exam' => $exam,
            'title' => filled($exam->title) ? $exam->title : 'Ujian tanpa judul',
            'assignmentCount' => count($exam->examAssignments),
            'classroomNames' => $classroomNames,
        ];
    });

    $assignedCount = $examRows->filter(fn (array $row): bool => $row['assignmentCount'] > 0)->count();
    $summary = $examRows->isEmpty()
        ? 'Belum ada ujian. Buat ujian, isi soalnya, lalu tugaskan ke kelas.'
        : "{$examRows->count()} ujian, {$assignedCount} sudah ditugaskan ke kelas.";

    $joinNames = fn (\Illuminate\Support\Collection $names): string => $names->count() > 1
        ? $names->slice(0, -1)->join(', ').' dan '.$names->last()
        : (string) $names->first();
@endphp

<x-layouts.staff title="Daftar Ujian">
    <div class="grid min-w-0 grid-cols-1 gap-[18px]">
        <div class="flex min-w-0 flex-wrap items-end justify-between gap-x-4 gap-y-3">
            <div class="grid min-w-0 gap-1">
                <h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">Daftar Ujian</h1>
                <p class="m-0 text-ink-2">{{ $summary }}</p>
            </div>
            <x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-modal', 'tambah-ujian')">Tambah Ujian</x-ui.button>
        </div>

        @if ($examRows->isEmpty())
            <x-ui.empty-state title="Belum ada ujian" level="2">
                Ujian yang Anda buat muncul di sini. Setelah soalnya diisi, ujian bisa ditugaskan ke kelas yang Anda ajar.
                <x-slot:icon><x-ui.icon name="book-open-check" size="lg" /></x-slot:icon>
                <x-slot:actions>
                    <x-ui.button variant="primary" icon="plus" x-on:click="$dispatch('open-modal', 'tambah-ujian')">Buat ujian pertama</x-ui.button>
                </x-slot:actions>
            </x-ui.empty-state>
        @else
            <x-ui.card id="daftar-ujian" title="Ujian Anda" level="2" flush>
                <x-ui.table caption="Ujian yang Anda buat, yang terbaru lebih dulu" :framed="false" min-width="760px">
                    <x-slot:head>
                        <th scope="col">Judul ujian</th>
                        <th scope="col">Mapel</th>
                        <th scope="col">Soal</th>
                        <th scope="col">Ditugaskan</th>
                        <th scope="col">Dibuat</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($examRows as $row)
                        @php($exam = $row['exam'])
                        <tr wire:key="ujian-{{ $exam->id }}">
                            <th scope="row" class="min-w-[14rem] max-w-[22rem]">
                                <a href="{{ route('teacher.exams.grade.index', ['exam' => $exam]) }}"
                                    class="text-ink underline decoration-rule underline-offset-2 [overflow-wrap:anywhere] hover:decoration-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo">{{ $row['title'] }}<span class="sr-only">, lihat nilai</span></a>
                            </th>
                            <td>
                                <span class="flex min-w-0 items-center gap-2">
                                    @if (filled($exam->course?->code))
                                        <x-ui.tag code aria-hidden="true">{{ $exam->course->code }}</x-ui.tag>
                                    @endif
                                    <span class="whitespace-nowrap">{{ $exam->course?->name ?? 'Tanpa mapel' }}</span>
                                </span>
                            </td>
                            <td class="whitespace-nowrap tabular-nums">
                                <span class="block">{{ (int) $exam->multiple_choice_count }} pilihan ganda</span>
                                <span class="block text-ink-2">{{ (int) $exam->essay_count }} esai</span>
                            </td>
                            <td>
                                @if ($row['assignmentCount'] === 0)
                                    <x-ui.tag>Belum ditugaskan</x-ui.tag>
                                @else
                                    <span class="block tabular-nums">{{ $row['assignmentCount'] }} penugasan</span>
                                    @if ($row['classroomNames']->isNotEmpty())
                                        <span class="block text-ink-2">kelas {{ $joinNames($row['classroomNames']) }}</span>
                                    @endif
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <time datetime="{{ $exam->created_at?->toIso8601String() }}">{{ $exam->created_at?->translatedFormat('j M Y') }}</time>
                            </td>
                            <td>
                                <div class="flex justify-end gap-1.5">
                                    <x-ui.icon-button icon="pencil" :href="route('exams.edit', ['exam' => $exam])" label="Sunting soal {{ $row['title'] }}" />
                                    <x-ui.icon-button icon="send" :href="route('exams.assignments.index', ['exam' => $exam->id])" label="Tugaskan {{ $row['title'] }} ke kelas" />
                                    <x-ui.icon-button icon="trash-2" tone="danger" label="Hapus ujian {{ $row['title'] }}"
                                        x-on:click="$dispatch('open-modal', 'hapus-ujian-{{ $exam->id }}')" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        @endif
    </div>

    <x-ui.modal name="tambah-ujian" title="Tambah ujian" description="Beri judul dan pilih mapelnya. Soal diisi setelah ujian dibuat.">
        <livewire:exam.add-exam :courses="$courses" />
    </x-ui.modal>

    @foreach ($examRows as $row)
        @php($exam = $row['exam'])
        <form id="form-hapus-ujian-{{ $exam->id }}" action="{{ route('exams.destroy', ['exam' => $exam]) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
        <x-ui.confirm name="hapus-ujian-{{ $exam->id }}" id="dialog-hapus-ujian-{{ $exam->id }}" tone="bad"
            title="Hapus ujian ini?" confirm-label="Ya, hapus ujian" form="form-hapus-ujian-{{ $exam->id }}">
            <strong class="[overflow-wrap:anywhere]">{{ $row['title'] }}</strong> dihapus beserta semua soalnya{{ $row['assignmentCount'] > 0 ? ', '.$row['assignmentCount'].' penugasannya ke kelas, serta jawaban dan nilai siswa' : '' }}. Ini tidak bisa dibatalkan.
        </x-ui.confirm>
    @endforeach
</x-layouts.staff>
