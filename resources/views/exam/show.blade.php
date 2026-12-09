{{--
    Exam detail (route exams.show, T035 part A), B2 "Tinta" on components/layouts/staff.
    ExamController::show passes only $exam (no relations loaded), so the page shows the exam's own
    fields and the ways on from here; the view runs no query of its own (the signed-in teacher
    comes from the user's cached entity, which the layout already resolves).

    Rule 10: the old view printed a placeholder and nothing of the exam, and the route has no
    owner check. So another teacher's exam shows neither its title nor any action, only that it
    is not theirs.
--}}
@php
    $teacher = auth()->user()?->entity();
    $isOwnExam = $teacher instanceof \App\Models\Teacher && $exam->isExamOwner($teacher->id);
    $examTitle = filled($exam->title) ? $exam->title : 'Ujian tanpa judul';
@endphp

<x-layouts.staff title="Detail Ujian">
    <div class="grid min-w-0 max-w-[960px] grid-cols-1 gap-[18px]">
        <div class="grid min-w-0 gap-2">
            <div>
                <x-ui.link-button :href="route('exams')" size="sm" variant="ghost" icon="arrow-left" class="-ml-3">Daftar ujian</x-ui.link-button>
            </div>
            <h1 class="m-0 min-w-0 text-title font-bold leading-tight [overflow-wrap:anywhere] [font-stretch:85%]">
                {{ $isOwnExam ? $examTitle : 'Detail ujian' }}
            </h1>
        </div>

        @if (! $isOwnExam)
            <x-ui.empty-state title="Ujian ini bukan milik Anda" level="2">
                Hanya guru yang membuat ujian ini yang bisa melihat detailnya. Ujian Anda ada di daftar ujian.
                <x-slot:icon><x-ui.icon name="lock" size="lg" /></x-slot:icon>
                <x-slot:actions>
                    <x-ui.link-button :href="route('exams')" icon="arrow-left">Kembali ke daftar ujian</x-ui.link-button>
                </x-slot:actions>
            </x-ui.empty-state>
        @else
            <x-ui.card id="data-ujian" title="Data ujian" level="2">
                <dl class="m-0 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div class="grid min-w-0 gap-0.5">
                        <dt class="text-sm font-semibold text-ink-2">Dibuat</dt>
                        <dd class="m-0">
                            <time datetime="{{ $exam->created_at?->toIso8601String() }}">{{ $exam->created_at?->translatedFormat('j M Y, H.i') ?? '-' }}</time>
                        </dd>
                    </div>
                    <div class="grid min-w-0 gap-0.5">
                        <dt class="text-sm font-semibold text-ink-2">Terakhir diubah</dt>
                        <dd class="m-0">
                            <time datetime="{{ $exam->updated_at?->toIso8601String() }}">{{ $exam->updated_at?->translatedFormat('j M Y, H.i') ?? '-' }}</time>
                        </dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card id="langkah-ujian" title="Langkah berikutnya" level="2" flush>
                <ul class="m-0 grid list-none divide-y divide-rule-soft p-0">
                    <li class="flex min-w-0 flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="grid min-w-0 gap-0.5">
                            <span class="font-semibold">Soal</span>
                            <span class="text-sm text-ink-2">Tambah, ubah atau hapus soal pilihan ganda dan esai.</span>
                        </div>
                        <x-ui.link-button :href="route('exams.edit', ['exam' => $exam])" size="sm" icon="pencil">Sunting soal</x-ui.link-button>
                    </li>
                    <li class="flex min-w-0 flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="grid min-w-0 gap-0.5">
                            <span class="font-semibold">Penugasan</span>
                            <span class="text-sm text-ink-2">Tugaskan ujian ke kelas, atur jadwalnya dan terbitkan.</span>
                        </div>
                        <x-ui.link-button :href="route('exams.assignments.index', ['exam' => $exam->id])" size="sm" icon="send">Tugaskan ke kelas</x-ui.link-button>
                    </li>
                    <li class="flex min-w-0 flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="grid min-w-0 gap-0.5">
                            <span class="font-semibold">Nilai</span>
                            <span class="text-sm text-ink-2">Lihat nilai siswa dan koreksi jawaban esai.</span>
                        </div>
                        <x-ui.link-button :href="route('teacher.exams.grade.index', ['exam' => $exam])" size="sm" icon="file-chart-column">Lihat nilai</x-ui.link-button>
                    </li>
                </ul>
            </x-ui.card>
        @endif
    </div>
</x-layouts.staff>
