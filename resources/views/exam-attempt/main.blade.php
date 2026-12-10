{{--
    Exam attempt (route exam-attempt), on components/layouts/exam. One question card shows the
    current question; the rail holds the time left, the question grid and the submit box. The
    behaviour is resources/js/exam-attempt.js (Alpine data "examAttempt"); the names it reads from
    this view are listed in T019's report.

    Time: the countdown starts from the server's time at render (serverNow), not the device clock
    (F-6). Counts: an answer counts when it holds more than blank characters, one explicit list in
    App\Support\Exam\AnswerText and in the script (F-9).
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

    $isAnswered = fn (array $question): bool => \App\Support\Exam\AnswerText::hasContent($answersByQuestion->get($question['id'])?->answer);
    $isFlagged = fn (array $question): bool => (bool) $answersByQuestion->get($question['id'])?->marked;

    $answeredCount = $questions->filter($isAnswered)->count();
    $unansweredCount = $questionCount - $answeredCount;
    $flaggedCount = $questions->filter($isFlagged)->count();
    $redirectUrl = route('student.exams.index');

    $attemptConfig = \Illuminate\Support\Js::from([
        'questions' => $questions,
        'answers' => $answersByQuestion,
        'exam_taker_id' => $examTaker->id,
        'exam_taker_status' => $examTaker->status,
        'student_id' => $examTaker->student_id,
        'startAt' => $startAt?->getTimestampMs(),
        'duration' => $examTaker->examAssignment->duration,
        'serverNow' => $serverNow->getTimestampMs(),
        // Where the automatic send at zero goes after success (tick() submits with it).
        'submitRedirectUrl' => $redirectUrl,
    ]);
    // Options are labelled by position (A, B, ...); the answer sent stays the option's label.
    $optionLetter = new \Illuminate\Support\HtmlString('<span x-text="String.fromCharCode(65 + optionIndex)"></span>');

    // The session ended: a save got 401 or 419 (saveState 'expired') or the send did (sessionExpired).
    $sessionEnded = "sessionExpired || saveState === 'expired'";
    // Answers cannot change while the exam is being sent or once it is sent.
    $answersLocked = "submit_status === 'submitting' || submit_type === 'success'";
@endphp

<x-layouts.exam :title="$exam->title" :x-data="$isOngoing ? 'examAttempt('.$attemptConfig.')' : null">
    <x-slot:bar>
        {{-- The back link stays last in the source (focus order). Below sm it is shown beside the title on the
            first row: the title's basis leaves room for the link only, so the status and time wrap below. --}}
        <h1 class="m-0 min-w-0 flex-1 text-lead font-bold leading-tight [font-stretch:85%] max-sm:order-first max-sm:basis-[calc(100%-9.5rem)] md:truncate md:text-question">{{ $exam->title }}</h1>

        @if ($isOngoing)
            {{-- Whether the answers are on the server; the retry sends the unsaved answers now. --}}
            <div class="flex min-w-0 flex-wrap items-center gap-2" data-save-status>
                <x-ui.exam.autosave-badge x-show="! ({{ $sessionEnded }})" x-bind:data-state="saveBadgeState" />
                <x-ui.button size="sm" icon="refresh-cw" x-show="saveState === 'error' && ! sessionExpired" style="display: none"
                    x-on:click="retrySave()">Simpan sekarang</x-ui.button>
            </div>

            {{-- Time left stays in view while the rail is scrolled away (below lg); the rail timer is the one announced. --}}
            <x-ui.exam.timer compact :seconds="$remainingSeconds" :total="$durationSeconds" bind="timeleft"
                aria-hidden="true" data-bar-timer class="lg:hidden" />
        @endif

        <x-ui.link-button :href="route('student.exams.index')" variant="ghost" size="sm" icon="arrow-left" class="ml-auto shrink-0 max-sm:order-first max-sm:self-start">Daftar ujian</x-ui.link-button>
    </x-slot:bar>

    @if (! $isOngoing)
        <x-ui.empty-state title="Ujian ini tidak bisa dikerjakan" :level="2">
            Ujian sudah dikirim atau sudah berakhir.
        </x-ui.empty-state>
    @else
        {{-- The session ended (a save or the send got 401 or 419): log in again in a new tab, then this tab saves again. --}}
        <x-ui.alert title="Sesi masuk sudah berakhir." x-show="{{ $sessionEnded }}" style="display: none" class="mb-5" data-session-expired>
            Jawaban terbaru belum tersimpan. Masuk lagi di tab baru, lalu kembali ke tab ini dan pilih Simpan sekarang. Jangan tutup tab ini.
            <x-slot:actions>
                <x-ui.link-button :href="route('login')" target="_blank" rel="noopener" size="sm" icon-end="external-link">Masuk lagi di tab baru</x-ui.link-button>
                <x-ui.button size="sm" icon="refresh-cw" x-on:click="retrySave()">Simpan sekarang</x-ui.button>
            </x-slot:actions>
        </x-ui.alert>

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
                                        x-bind:disabled="{{ $answersLocked }}"
                                        x-model="currentAnswer.answer"><span x-text="option.option"></span></x-ui.exam.option>
                                </template>
                            </div>
                        </template>

                        <template x-if="currentQuestion && currentQuestion.type === 'essay'">
                            <div class="grid min-w-0 gap-2.5">
                                <x-ui.textarea id="jawaban-esai" label="Jawaban esai" rows="6" aria-describedby="jawaban-esai-catatan"
                                    placeholder="Tulis jawabanmu di sini." x-model="currentAnswer.answer"
                                    x-bind:disabled="{{ $answersLocked }}" />
                                <p id="jawaban-esai-catatan" class="m-0 flex flex-wrap justify-between gap-x-4 gap-y-1 text-meta text-ink-2">
                                    <span x-text="String(currentAnswer?.answer ?? '').trim().split(/\s+/).filter(Boolean).length + ' kata'"></span>
                                    <span>Jawaban esai diperiksa guru.</span>
                                </p>
                            </div>
                        </template>

                        <x-slot:footer>
                            <x-ui.button variant="ghost" icon="x" x-show="currentQuestion?.type !== 'essay' && isAnswered(currentQuestion?.id)"
                                x-bind:disabled="{{ $answersLocked }}" style="display: none"
                                x-on:click="currentAnswer.answer = null">Hapus pilihan</x-ui.button>
                            <div class="ml-auto flex gap-2.5 max-sm:ml-0 max-sm:w-full max-sm:[&>*]:flex-1">
                                <x-ui.button icon="arrow-left" :disabled="true" x-bind:disabled="currentIndex === 0"
                                    x-on:click="prevQuestion()">Kembali</x-ui.button>
                                <x-ui.button variant="primary" icon-end="arrow-right" :disabled="$questionCount < 2"
                                    x-bind:disabled="currentIndex >= questions.length - 1"
                                    x-on:click="nextQuestion()">Lanjut</x-ui.button>
                            </div>
                        </x-slot:footer>
                    </x-ui.exam.question-card>

                    <div class="flex items-center gap-3 px-0.5 text-small text-ink-2">
                        <p class="m-0 shrink-0"
                            x-text="answeredCount + ' dari ' + questions.length + ' soal terjawab'">{{ $answeredCount }} dari {{ $questionCount }} soal terjawab</p>
                        <x-ui.progress size="sm" label="Soal terjawab" :value="$answeredCount" :max="$questionCount" bind="answeredCount" class="flex-1" />
                    </div>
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

                <x-exam-attempt.submit-box :unanswered="$unansweredCount" :redirect-url="$redirectUrl" />
            </aside>
        </div>

        <x-exam-attempt.submit-form :unanswered="$unansweredCount" :redirect-url="$redirectUrl" />
    @endif
</x-layouts.exam>
