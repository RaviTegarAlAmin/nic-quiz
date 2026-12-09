{{--
    Student exam list (route student.exams.index), B2 "Tinta" on components/layouts/student.

    Data from StudentExamController::index: $student (with classroom) and $assignments, the
    published assignments of the student's class with exam.questions, teaching.course,
    teaching.teacher and examTakerForStudent loaded. Nothing here runs a query of its own.

    Three groups, each left out when empty: open now (ongoing and on hold), scheduled (not
    started) and ended (finished). What a row offers depends on the assignment and the
    student's attempt:
    - ongoing: "Mulai" (no attempt yet) or "Lanjutkan" (attempt started) behind a confirm
      dialog that posts to student.exams.start; a submitted attempt shows "Sudah dikirim".
    - on hold: a disabled "Ditunda" button.
    - not started: "Belum dibuka" with the start time.
    - finished: "Lihat hasil" when the student has an attempt; without one the result route
      has nothing to show, so the row says "Tidak dikerjakan" instead of linking to a 404.
    Times are shown as stored (the app runs on UTC).
--}}
@php
    $groups = [
        'buka' => [
            'title' => 'Sedang dibuka',
            'items' => $assignments->whereIn('status', ['ongoing', 'on_hold'])->values(),
        ],
        'jadwal' => [
            'title' => 'Akan datang',
            'items' => $assignments->where('status', 'not_started')->values(),
        ],
        'selesai' => [
            'title' => 'Sudah berakhir',
            'items' => $assignments->where('status', 'finished')->values(),
        ],
    ];
    $groups = array_filter($groups, fn (array $group): bool => $group['items']->isNotEmpty());

    $openCount = isset($groups['buka']) ? $groups['buka']['items']->count() : 0;
    $summary = match (true) {
        $assignments->isEmpty() => 'Belum ada ujian untuk kelasmu.',
        $openCount > 0 => $assignments->count().' ujian, '.$openCount.' sedang dibuka.',
        default => $assignments->count().' ujian, tidak ada yang sedang dibuka.',
    };

    $moment = fn ($value): ?\Illuminate\Support\Carbon => $value ? \Illuminate\Support\Carbon::parse($value)->locale('id') : null;
@endphp

<x-layouts.student title="Ujian" active="ujian">
    <div class="grid min-w-0 grid-cols-1 gap-[18px]">
        <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">
                Ujian{{ filled($student->classroom?->name) ? ' kelas '.$student->classroom->name : '' }}
            </h1>
            <p class="m-0 text-ink-2">{{ $summary }}</p>
        </div>

        @if ($assignments->isEmpty())
            <x-ui.empty-state title="Belum ada ujian" :level="2">
                Ujian yang diterbitkan gurumu untuk kelasmu akan muncul di sini.
                <x-slot:icon>
                    <x-ui.icon name="calendar" size="lg" />
                </x-slot:icon>
            </x-ui.empty-state>
        @endif

        @foreach ($groups as $groupKey => $group)
            <x-ui.card :id="'ujian-'.$groupKey" :title="$group['title'].' ('.$group['items']->count().')'" :level="2" flush>
                <ul class="m-0 list-none p-0">
                    @foreach ($group['items'] as $assignment)
                        @php
                            $exam = $assignment->exam;
                            $title = filled($exam?->title) ? $exam->title : 'Ujian tanpa judul';
                            $course = $assignment->teaching?->course;
                            $teacherName = $assignment->teaching?->teacher?->name;
                            $attempt = $assignment->examTakerForStudent;
                            $questionCount = $exam?->questions?->count() ?? 0;
                            $startsAt = $moment($assignment->start_at);
                            $endsAt = $moment($assignment->end_at);
                            $state = $assignment->status;
                        @endphp
                        <li id="ujian-{{ $assignment->id }}" data-status="{{ $state }}"
                            @class([
                                'grid grid-cols-[44px_minmax(0,1fr)] items-center gap-x-3.5 gap-y-2 border-t border-rule px-3 py-3 first:border-t-0 sm:grid-cols-[48px_minmax(0,1fr)_auto] sm:px-4',
                                'bg-tint' => $state === 'ongoing' && ! $attempt?->isFinished(),
                            ])>
                            @if (filled($course?->code))
                                <span class="min-w-0">
                                    <x-ui.tag code aria-hidden="true">{{ $course->code }}</x-ui.tag>
                                </span>
                            @else
                                <span aria-hidden="true"></span>
                            @endif

                            <div class="min-w-0">
                                <h3 class="m-0 text-body font-semibold leading-snug [overflow-wrap:anywhere]">{{ $title }}</h3>
                                <div class="mt-0.5 flex flex-wrap gap-x-3.5 gap-y-0.5 text-meta text-ink-2">
                                    @if (filled($course?->name))
                                        <span>{{ $course->name }}</span>
                                    @endif
                                    @if (filled($teacherName))
                                        <span><span class="sr-only">Guru: </span>{{ $teacherName }}</span>
                                    @endif
                                    @if ($state === 'not_started' && $startsAt)
                                        <span class="inline-flex items-center gap-[5px]">
                                            <x-ui.icon name="calendar" size="xs" />
                                            <span>Mulai <time datetime="{{ $startsAt->toIso8601String() }}">{{ $startsAt->translatedFormat('D, j M Y, H.i') }}</time></span>
                                        </span>
                                    @endif
                                    @if ($endsAt)
                                        <span class="inline-flex items-center gap-[5px]">
                                            <x-ui.icon name="clock" size="xs" />
                                            <span>{{ $state === 'finished' ? 'Berakhir' : 'Sampai' }} <time datetime="{{ $endsAt->toIso8601String() }}">{{ $endsAt->translatedFormat('D, j M Y, H.i') }}</time></span>
                                        </span>
                                    @endif
                                    @if (filled($assignment->duration))
                                        <span>{{ $assignment->duration }} menit</span>
                                    @endif
                                    @if ($questionCount > 0)
                                        <span>{{ $questionCount }} soal</span>
                                    @endif
                                    @if ($state === 'on_hold')
                                        <span>Dihentikan sementara oleh guru</span>
                                    @endif
                                </div>
                            </div>

                            <div class="col-start-2 justify-self-start sm:col-start-auto sm:justify-self-end">
                                @if ($state === 'ongoing')
                                    @if ($attempt?->isFinished())
                                        <x-ui.tag status="ok">Sudah dikirim<span class="sr-only">: {{ $title }}</span></x-ui.tag>
                                    @else
                                        @php
                                            $formId = 'mulai-ujian-'.$assignment->id;
                                            $startLabel = $attempt ? 'Lanjutkan' : 'Mulai';
                                        @endphp
                                        <form id="{{ $formId }}" method="POST" action="{{ route('student.exams.start', ['assignment' => $assignment]) }}">
                                            @csrf
                                        </form>
                                        <x-ui.button variant="primary" size="sm" icon="play"
                                            x-data x-on:click="$dispatch('open-modal', '{{ $formId }}')">
                                            {{ $startLabel }}<span class="sr-only"> ujian {{ $title }}</span>
                                        </x-ui.button>
                                    @endif
                                @elseif ($state === 'on_hold')
                                    <x-ui.button size="sm" icon="pause" disabled>
                                        Ditunda<span class="sr-only">: {{ $title }}</span>
                                    </x-ui.button>
                                @elseif ($state === 'not_started')
                                    <x-ui.tag>Belum dibuka</x-ui.tag>
                                @elseif ($attempt)
                                    <x-ui.link-button :href="route('student.exams.result', ['assignment' => $assignment])" size="sm" icon-end="arrow-right">
                                        Lihat hasil<span class="sr-only"> ujian {{ $title }}</span>
                                    </x-ui.link-button>
                                @else
                                    <x-ui.tag>Tidak dikerjakan</x-ui.tag>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endforeach
    </div>

    @foreach ($assignments->where('status', 'ongoing')->reject(fn ($assignment): bool => (bool) $assignment->examTakerForStudent?->isFinished()) as $assignment)
        @php
            $attempt = $assignment->examTakerForStudent;
            $formId = 'mulai-ujian-'.$assignment->id;
        @endphp
        <x-ui.confirm :name="$formId" :form="$formId" tone="info"
            :title="$attempt ? 'Lanjutkan ujian ini?' : 'Mulai ujian sekarang?'"
            :confirm-label="$attempt ? 'Ya, lanjutkan' : 'Ya, mulai'">
            <strong class="block [overflow-wrap:anywhere]">{{ filled($assignment->exam?->title) ? $assignment->exam->title : 'Ujian tanpa judul' }}</strong>
            @if ($attempt)
                Jawaban yang sudah kamu isi tetap tersimpan.
            @elseif (filled($assignment->duration))
                Waktu {{ $assignment->duration }} menit mulai berjalan setelah kamu menekan "Ya, mulai".
            @else
                Waktu pengerjaan mulai berjalan setelah kamu menekan "Ya, mulai".
            @endif
        </x-ui.confirm>
    @endforeach
</x-layouts.student>
