{{--
    Exam attempt (route exam-attempt), on components/layouts/exam. One question card shows the
    current question; the rail holds the time left, the question grid and the submit box. The
    behaviour is resources/js/exam-attempt.js (Alpine data "examAttempt"); the names it reads from
    this view are listed in T019's report.

    Time: the countdown starts from the server's time at render (serverNow), not the device clock
    (F-6). Counts: an answer counts when it holds more than whitespace, here and in the script (F-9).
--}}
@php
    $isOngoing = $examTaker->status == 'ongoing';
    $questionCount = $questions->count();
    $firstQuestion = $questions->first();
    $answersByQuestion = $answers->keyBy('question_id');

    $durationSeconds = (int) $examTaker->examAssignment->duration * 60;
    $startAt = $examTaker->start_at;
    $serverNow = now();
    $elapsedSeconds = $startAt ? intdiv(max(0, $serverNow->getTimestampMs() - $startAt->getTimestampMs()), 1000) : $durationSeconds;
    $remainingSeconds = max(0, $durationSeconds - $elapsedSeconds);

    $hasAnswer = fn (mixed $answer): bool => is_string($answer)
        ? trim(preg_replace('/[\s\x{00A0}\x{200B}]+/u', ' ', $answer)) !== ''
        : filled($answer);
    $isAnswered = fn (array $question): bool => $hasAnswer($answersByQuestion->get($question['id'])?->answer);
    $isFlagged = fn (array $question): bool => (bool) $answersByQuestion->get($question['id'])?->marked;

    $answeredCount = $questions->filter($isAnswered)->count();
    $unansweredCount = $questionCount - $answeredCount;
    $flaggedCount = $questions->filter($isFlagged)->count();

    $attemptConfig = \Illuminate\Support\Js::from([
        'questions' => $questions,
        'answers' => $answersByQuestion,
        'exam_taker_id' => $examTaker->id,
        'exam_taker_status' => $examTaker->status,
        'student_id' => $examTaker->student_id,
        'startAt' => $startAt?->getTimestampMs(),
        'duration' => $examTaker->examAssignment->duration,
        'serverNow' => $serverNow->getTimestampMs(),
    ]);
    $clockExpression = '(s => [Math.floor(s / 3600), Math.floor(s % 3600 / 60), s % 60].map(n => String(n).padStart(2, \'0\')).join(\':\'))(Math.max(0, Math.floor(Number(timeleft) || 0)))';
    $formatClock = fn (int $value): string => sprintf('%02d:%02d:%02d', intdiv($value, 3600), intdiv($value % 3600, 60), $value % 60);
    // Options are labelled by position (A, B, ...); the answer sent stays the option's label.
    $optionLetter = new \Illuminate\Support\HtmlString('<span x-text="String.fromCharCode(65 + optionIndex)"></span>');
    $unansweredText = fn (int $count): string => $count === 0 ? 'Semua soal sudah dijawab.' : $count.' soal belum dijawab.';
@endphp

<x-layouts.exam :title="$exam->title" :x-data="$isOngoing ? 'examAttempt('.$attemptConfig.')' : null">
    <x-slot:bar>
        <h1 class="m-0 min-w-0 flex-1 text-lead font-bold leading-tight [font-stretch:85%] max-sm:basis-full md:truncate md:text-question">{{ $exam->title }}</h1>

        @if ($isOngoing)
            {{-- Time left stays in view while the rail is scrolled away (below lg); the rail timer is the one announced. --}}
            <span aria-hidden="true" data-bar-timer @if ($remainingSeconds <= 300) data-low @endif
                x-bind:data-low="timeleft <= 300 ? '' : null"
                class="group/bar-timer inline-flex items-center gap-1.5 whitespace-nowrap rounded-ui border-line-thin border-ink bg-head px-2.5 py-1 text-base font-bold tabular-nums [font-stretch:85%] data-[low]:border-bad data-[low]:bg-bad-bg data-[low]:text-bad lg:hidden">
                <x-ui.icon name="timer" size="sm" />
                <span x-text="{{ $clockExpression }}">{{ $formatClock($remainingSeconds) }}</span>
            </span>
        @endif

        <x-ui.link-button :href="route('student.exams.index')" variant="ghost" size="sm" icon="arrow-left" class="ml-auto">Daftar ujian</x-ui.link-button>
    </x-slot:bar>

    @if (! $isOngoing)
        <x-ui.empty-state title="Ujian ini tidak bisa dikerjakan" :level="2">
            Ujian sudah dikirim atau sudah berakhir.
        </x-ui.empty-state>
    @else
        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_330px]">
            <div class="grid min-w-0 gap-5">
                @if ($questionCount === 0)
                    <x-ui.empty-state title="Belum ada soal" :level="2">
                        Guru belum menambahkan soal ke ujian ini.
                    </x-ui.empty-state>
                @else
                    <x-ui.exam.question-card id="soal" :number="1" :total="$questionCount" :type="$firstQuestion['type']"
                        live-number="currentIndex + 1" live-type="currentQuestion?.type">
                        <x-slot:question>
                            <div x-ref="questionViewer" x-init="$nextTick(() => initQuestionViewer($el))"
                                x-effect="renderCurrentQuestion()" class="student-question-viewer"></div>
                        </x-slot:question>

                        <x-slot:actions>
                            <x-ui.button size="sm" icon="bookmark" :pressed="$isFlagged($firstQuestion)"
                                x-bind:aria-pressed="isFlagged(currentQuestion?.id).toString()"
                                x-on:click="markQuestion()">Tandai soal</x-ui.button>
                        </x-slot:actions>

                        <template x-if="currentQuestion && currentQuestion.type !== 'essay'">
                            <div class="grid min-w-0 gap-2.5">
                                <template x-for="(option, optionIndex) in currentQuestion.options" :key="`${currentQuestion.id}-${option.id}`">
                                    <x-ui.exam.option :letter="$optionLetter"
                                        x-bind:name="'jawaban-' + currentQuestion.id" x-bind:value="option.label"
                                        x-model="currentAnswer.answer"><span x-text="option.option"></span></x-ui.exam.option>
                                </template>
                            </div>
                        </template>

                        <template x-if="currentQuestion && currentQuestion.type === 'essay'">
                            <div class="grid min-w-0 gap-2.5">
                                <x-ui.textarea id="jawaban-esai" label="Jawaban esai" rows="6"
                                    placeholder="Tulis jawabanmu di sini." x-model="currentAnswer.answer" />
                            </div>
                        </template>

                        <x-slot:footer>
                            <div class="ml-auto flex gap-2.5 max-sm:ml-0 max-sm:w-full max-sm:[&>*]:flex-1">
                                <x-ui.button icon="arrow-left" :disabled="true" x-bind:disabled="currentIndex === 0"
                                    x-on:click="prevQuestion()">Kembali</x-ui.button>
                                <x-ui.button variant="primary" icon-end="arrow-right" :disabled="$questionCount < 2"
                                    x-bind:disabled="currentIndex >= questions.length - 1"
                                    x-on:click="nextQuestion()">Lanjut</x-ui.button>
                            </div>
                        </x-slot:footer>
                    </x-ui.exam.question-card>

                    <p class="m-0 px-0.5 text-small text-ink-2"
                        x-text="answeredCount + ' dari ' + questions.length + ' soal terjawab'">{{ $answeredCount }} dari {{ $questionCount }} soal terjawab</p>
                @endif
            </div>

            <aside class="grid min-w-0 gap-4 lg:sticky lg:top-[76px]" aria-label="Waktu dan daftar soal">
                <x-ui.exam.timer id="waktu" :seconds="$remainingSeconds" :total="$durationSeconds" bind="timeleft"
                    :started="$startAt?->format('H.i')" :ends="$startAt?->copy()->addSeconds($durationSeconds)->format('H.i')" />

                @if ($questionCount > 0)
                    <x-ui.exam.question-grid id="daftar-soal" :answered="$answeredCount" :unanswered="$unansweredCount" :flagged="$flaggedCount"
                        :live="['answered' => 'answeredCount', 'unanswered' => 'unansweredCount', 'flagged' => 'flaggedCount']">
                        @foreach ($questions as $index => $question)
                            @php
                                $number = $index + 1;
                                $questionId = (int) $question['id'];
                                $label = collect(['Soal '.$number, $isAnswered($question) ? 'dijawab' : 'belum dijawab', $isFlagged($question) ? 'ditandai' : null, $index === 0 ? 'sedang dibuka' : null])->filter()->implode(', ');
                            @endphp
                            <li><a href="#soal" data-qn
                                    @if ($isAnswered($question)) data-answered @endif
                                    @if ($isFlagged($question)) data-flagged @endif
                                    @if ($index === 0) aria-current="step" @endif
                                    aria-label="{{ $label }}"
                                    x-bind:data-answered="isAnswered({{ $questionId }}) ? '' : null"
                                    x-bind:data-flagged="isFlagged({{ $questionId }}) ? '' : null"
                                    x-bind:aria-current="currentIndex === {{ $index }} ? 'step' : null"
                                    x-bind:aria-label="['Soal {{ $number }}', isAnswered({{ $questionId }}) ? 'dijawab' : 'belum dijawab', isFlagged({{ $questionId }}) ? 'ditandai' : '', currentIndex === {{ $index }} ? 'sedang dibuka' : ''].filter(Boolean).join(', ')"
                                    x-on:click.prevent="goToQuestion({{ $index }})">{{ $number }}</a></li>
                        @endforeach
                    </x-ui.exam.question-grid>
                @endif

                <x-ui.exam.submit-state>
                    <x-slot:message>
                        Pastikan semua soal sudah dijawab sebelum mengirim.
                        <b class="font-bold text-ink" x-text="unansweredCount === 0 ? 'Semua soal sudah dijawab.' : unansweredCount + ' soal belum dijawab.'">{{ $unansweredText($unansweredCount) }}</b>
                    </x-slot:message>
                    <x-ui.button variant="primary" size="lg" block icon="send"
                        x-on:click="submit_form = true; submit_type = 'manual'">Selesai &amp; Kirim</x-ui.button>
                </x-ui.exam.submit-state>
            </aside>
        </div>

        <x-exam-attempt.submit-form />
    @endif
</x-layouts.exam>
