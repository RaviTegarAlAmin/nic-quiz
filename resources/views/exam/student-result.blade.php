{{--
    Student exam result (route student.exams.result), B2 "Tinta" on components/layouts/student.

    Shows only what StudentExamController::result passes (F-13): $assignment->exam (title),
    $student (name, class), $examTaker with its grade (final score, teacher's feedback),
    $questions (the exam's questions, in order) and $questionAnswers (the student's answers with
    their question). No query of its own: per question it prints the question's own text, the
    student's essay text, whether a multiple-choice question was answered, and the answer's
    score out of the question's weight (CorrectionService stores score = weight x result).
    The chosen option's text is not shown (the options are not loaded), and the reference answer
    and the correct option are never printed (owner's open question Q-F2).

    Question text is printed as plain text (tags stripped, then escaped): the stored HTML is not
    cleaned on the server (F-2), so this page adds no raw-HTML output. When `question` is empty
    the text inserts of `question_delta` are used.

    Status from the final score, KKM 75 (in text, not colour alone): at or above 75 "Lulus",
    60 to below 75 "Remedial", below 60 "Tidak lulus"; without a grade "Belum dinilai".

    Once graded, a question without a score counts 0: autosave stores only the questions the
    student changed and CorrectionService scores only the answers that exist, so a question with
    no answer row never gets a score and adds nothing to the final score. Without a grade, an
    attempt that was never sent (no finished_at) says so instead of "sedang dinilai".
--}}
@php
    $kkm = 75;
    $floor = 60;

    $title = filled($assignment->exam?->title) ? $assignment->exam->title : 'Ujian tanpa judul';
    $grade = $examTaker->grade;
    $score = $grade && is_numeric($grade->exam_score) ? (float) $grade->exam_score : null;

    [$statusLevel, $statusText, $statusSentence] = match (true) {
        $score === null => ['none', 'Belum dinilai', 'Nilaimu belum keluar.'],
        $score >= $kkm => ['ok', 'Lulus', 'Nilaimu mencapai KKM '.$kkm.'.'],
        $score >= $floor => ['warn', 'Remedial', 'Nilaimu di bawah KKM '.$kkm.'. Tanyakan jadwal remedial ke gurumu.'],
        default => ['bad', 'Tidak lulus', 'Nilaimu jauh di bawah KKM '.$kkm.'. Tanyakan jadwal remedial ke gurumu.'],
    };

    $formatNumber = fn (float $number): string => rtrim(rtrim(number_format($number, 2, ',', '.'), '0'), ',');

    $answersByQuestion = $questionAnswers->keyBy('question_id');
    $hasAnswer = fn ($answer): bool => $answer !== null && trim((string) $answer->answer) !== '';

    $isGraded = $grade !== null;

    $typeLabels = ['multiple_choice' => 'Pilihan ganda', 'essay' => 'Esai'];
    $countsByType = collect($typeLabels)->map(function (string $label, string $type) use ($questions, $answersByQuestion, $hasAnswer, $isGraded): array {
        $ofType = $questions->where('type', $type);
        $answers = $ofType->map(fn ($question) => $answersByQuestion->get($question->id));
        $scored = $answers->filter(fn ($answer): bool => $answer !== null && is_numeric($answer->score));

        return [
            'label' => $label,
            'count' => $ofType->count(),
            'answered' => $answers->filter($hasAnswer)->count(),
            'allScored' => $ofType->isNotEmpty() && ($isGraded || $scored->count() === $ofType->count()),
            'points' => (float) $scored->sum('score'),
            'weight' => (float) $ofType->sum('weight'),
        ];
    })->filter(fn (array $type): bool => $type['count'] > 0);

    $answeredCount = $countsByType->sum('answered');

    $questionText = function ($question): ?string {
        $text = trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ["</p>\n", "\n", "\n", "\n"], (string) $question->question)), ENT_QUOTES | ENT_HTML5));

        if ($text === '' && is_array($question->question_delta)) {
            $text = trim(collect($question->question_delta['ops'] ?? $question->question_delta)
                ->pluck('insert')
                ->filter(fn ($insert): bool => is_string($insert))
                ->implode(''));
        }

        return $text !== '' ? $text : null;
    };

    $finishedAt = $examTaker->finished_at?->copy()->locale('id');
@endphp

<x-layouts.student :title="'Hasil '.$title" active="ujian">
    <div class="grid min-w-0 grid-cols-1 gap-[18px]">
        <div>
            <x-ui.link-button :href="route('student.exams.index')" variant="ghost" size="sm" icon="arrow-left" class="-ml-3">Daftar ujian</x-ui.link-button>
        </div>

        <div class="grid min-w-0 gap-1">
            <h1 class="m-0 min-w-0 text-title font-bold leading-tight [overflow-wrap:anywhere] [font-stretch:85%]">
                <span class="sr-only">Hasil ujian: </span>{{ $title }}
            </h1>
            <p class="m-0 flex flex-wrap gap-x-3.5 gap-y-0.5 text-ink-2">
                <span>{{ $student->name }}</span>
                @if (filled($student->classroom?->name))
                    <span>Kelas {{ $student->classroom->name }}</span>
                @endif
                @if ($finishedAt)
                    <span>Dikirim <time datetime="{{ $finishedAt->toIso8601String() }}">{{ $finishedAt->translatedFormat('j M Y, H.i') }}</time></span>
                @endif
            </p>
        </div>

        <div class="grid min-w-0 grid-cols-1 items-start gap-[18px] lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
            <x-ui.card id="nilai-akhir" title="Nilai akhir" :level="2">
                @if ($score !== null)
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <p @class([
                            'm-0 text-figure font-bold leading-none tabular-nums [font-stretch:80%]',
                            'text-ink' => $statusLevel === 'ok',
                            'text-warn' => $statusLevel === 'warn',
                            'text-bad' => $statusLevel === 'bad',
                        ])>
                            <span class="sr-only">Nilai akhir: </span>{{ number_format($score, 1, ',', '.') }}
                        </p>
                        <x-ui.tag :status="$statusLevel" data-status="{{ $statusText }}">{{ $statusText }}</x-ui.tag>
                    </div>
                    <p class="m-0 mt-3 text-sm">{{ $statusSentence }}</p>

                    @if (filled($grade->feedback))
                        <div class="mt-4 border-t-line-thin border-rule-soft pt-3">
                            <h3 class="m-0 text-sm font-bold">Catatan guru</h3>
                            <p class="m-0 mt-1 whitespace-pre-line text-sm [overflow-wrap:anywhere]">{{ $grade->feedback }}</p>
                        </div>
                    @endif
                @else
                    @if ($examTaker->isFinished())
                        <x-ui.alert status="info" title="Nilai belum keluar" :live="false" data-status="Belum dinilai">
                            Jawabanmu sudah terkumpul dan sedang dinilai oleh sistem atau gurumu. Buka lagi halaman ini nanti.
                        </x-ui.alert>
                    @else
                        <x-ui.alert status="warn" title="Jawaban tidak dikirim" :live="false" data-status="Belum dinilai">
                            Ujian berakhir sebelum jawabanmu dikirim. Jawaban yang sempat tersimpan tetap bisa dinilai. Nilaimu muncul di sini setelah keluar.
                        </x-ui.alert>
                    @endif
                    <p class="m-0 mt-3 text-meta text-ink-2">KKM {{ $kkm }}. Nilai {{ $kkm }} ke atas lulus.</p>
                @endif
            </x-ui.card>

            <x-ui.card id="ringkasan" title="Ringkasan" :level="2" flush>
                @if ($questions->isEmpty())
                    <x-ui.empty-state title="Ujian ini tidak punya soal" :level="3" compact>
                        Tidak ada soal yang bisa ditampilkan.
                    </x-ui.empty-state>
                @else
                    <dl class="m-0 grid">
                        <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 border-b-line-thin border-rule-soft px-4 py-2.5">
                            <dt class="text-sm text-ink-2">Soal dijawab</dt>
                            <dd class="m-0 text-sm font-semibold tabular-nums">{{ $answeredCount }} dari {{ $questions->count() }}</dd>
                        </div>
                        @foreach ($countsByType as $type)
                            <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 border-b-line-thin border-rule-soft px-4 py-2.5">
                                <dt class="text-sm text-ink-2">Soal {{ mb_strtolower($type['label']) }}</dt>
                                <dd class="m-0 text-sm font-semibold tabular-nums">{{ $type['count'] }} soal, {{ $type['answered'] }} dijawab</dd>
                            </div>
                            <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-3 border-b-line-thin border-rule-soft px-4 py-2.5 last:border-b-0">
                                <dt class="text-sm text-ink-2">Poin {{ mb_strtolower($type['label']) }}</dt>
                                <dd class="m-0 text-sm font-semibold tabular-nums">
                                    @if ($type['allScored'])
                                        {{ $formatNumber($type['points']) }} dari {{ $formatNumber($type['weight']) }}
                                    @else
                                        <span class="font-medium text-idle">belum dinilai</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </x-ui.card>
        </div>

        @if ($questions->isNotEmpty())
            <x-ui.card id="jawaban" title="Jawabanmu" :level="2" flush>
                <ol class="m-0 list-none p-0">
                    @foreach ($questions as $question)
                        @php
                            $answer = $answersByQuestion->get($question->id);
                            $answered = $hasAnswer($answer);
                            $text = $questionText($question);
                            $isEssay = $question->type === 'essay';
                            $answerScore = $answer !== null && is_numeric($answer->score) ? (float) $answer->score : null;
                            $notCounted = $isGraded && $answerScore === null;
                        @endphp
                        <li id="soal-{{ $loop->iteration }}" class="grid gap-3 border-t border-rule px-4 py-4 first:border-t-0">
                            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="m-0 text-body font-bold">Soal {{ $loop->iteration }}</h3>
                                    @if (isset($typeLabels[$question->type]))
                                        <x-ui.tag>{{ $typeLabels[$question->type] }}</x-ui.tag>
                                    @endif
                                    @unless ($answered)
                                        <x-ui.tag status="warn">Tidak dijawab</x-ui.tag>
                                    @endunless
                                </div>
                                <p class="m-0 text-sm text-ink-2">
                                    Poin
                                    @if ($answerScore !== null || $notCounted)
                                        <span class="font-semibold tabular-nums text-ink">{{ $formatNumber($answerScore ?? 0) }} dari {{ $formatNumber((float) $question->weight) }}</span>
                                        @if ($notCounted && $answered)
                                            <span class="font-medium text-idle">(tidak dinilai)</span>
                                        @endif
                                    @else
                                        <span class="font-medium text-idle">belum dinilai</span>
                                    @endif
                                </p>
                            </div>

                            @if ($text !== null)
                                <p class="m-0 whitespace-pre-line text-body [overflow-wrap:anywhere]">{{ $text }}</p>
                            @else
                                <p class="m-0 text-sm text-ink-2">Teks soal tidak bisa ditampilkan di sini.</p>
                            @endif

                            @if ($isEssay)
                                <div class="rounded-ui border-line-thin border-rule bg-head px-3 py-2.5">
                                    <h4 class="m-0 text-meta font-semibold text-ink-2">Jawabanmu</h4>
                                    @if ($answered)
                                        <p class="m-0 mt-1 whitespace-pre-line text-body [overflow-wrap:anywhere]">{{ $answer->answer }}</p>
                                    @else
                                        <p class="m-0 mt-1 text-sm text-ink-2">Kamu tidak menjawab soal ini.</p>
                                    @endif
                                </div>
                            @elseif ($answered)
                                <p class="m-0 text-sm text-ink-2">Kamu memilih satu jawaban.</p>
                            @else
                                <p class="m-0 text-sm text-ink-2">Kamu tidak memilih jawaban.</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>
        @endif
    </div>
</x-layouts.student>
