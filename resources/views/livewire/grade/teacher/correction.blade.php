{{--
    Correction (App\Livewire\Grade\Teacher\Correction, T037 B), inside grade/teacher/correction.
    One attempt at a time: the student, a list to pick another one with previous and next, then
    the exam's questions (paginated) with that student's answers.

    Names the class reads (rule 9, unchanged): wire:model.live="currentExamTakerId",
    wire:click="previousExamTaker" and "nextExamTaker", wire:change="changePerPage(...)", the
    entangled minimize.<question id>, and the page buttons of WithPagination.

    Question text uses the exam page's viewer (F-25, resources/js/exam-attempt.js
    renderCurrentQuestion): a read-only Quill with KaTeX, the question_delta when the question is
    rich text (or has no HTML), otherwise the question's HTML turned into Quill content by Quill's
    clipboard (so only what the editor can make is kept, no raw tags). Until the script runs, and
    without it, a plain-text version is shown, formulas as their TeX source. A question with no
    text at all says so instead of showing an empty box.

    Multiple choice: the options as on the exam page (A, B, ... by position), disabled; the
    student's choice keeps its tick and a "Pilihan siswa" tag, the correct option a "Kunci" tag
    (the old view marked it by colour). Essay: the student's answer, its score and the
    similarity (score / weight), as the old view showed. Scores are what CorrectionService stored.
--}}
@php
    $formatNumber = fn (float $number): string => rtrim(rtrim(number_format($number, 2, ',', '.'), '0'), ',');
    $hasExamTakers = $examTakers->isNotEmpty();
    $position = $hasExamTakers ? $examTakers->search(fn ($examTaker) => $examTaker->id === $currentExamTakerId) : false;
    $isFirst = $position === false || $position <= 0;
    $isLast = $position === false || $position >= $examTakers->count() - 1;
    $studentOptions = $examTakers->mapWithKeys(fn ($examTaker) => [$examTaker->id => $examTaker->student?->name ?? 'Siswa tanpa nama'])->all();
    $navigationTargets = 'currentExamTakerId,previousExamTaker,nextExamTaker,changePerPage';

    /**
     * What the viewer shows for a question: the delta, the HTML, and a plain-text fallback.
     *
     * @return array{delta: array{ops: array<int, mixed>}|null, html: string|null, text: string|null}
     */
    $questionContent = function ($question): array {
        $stored = $question->question_delta;
        $ops = is_array($stored) ? ($stored['ops'] ?? (array_is_list($stored) ? $stored : null)) : null;
        $ops = is_array($ops) && $ops !== [] ? $ops : null;
        $html = trim((string) $question->question);
        $htmlText = trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ["</p>\n", "\n", "\n", "\n"], $html)), ENT_QUOTES | ENT_HTML5));
        $useDelta = $ops !== null && ($question->is_rich_text || $htmlText === '');

        $text = $useDelta
            ? trim(collect($ops)->map(fn ($op): string => match (true) {
                is_string($op['insert'] ?? null) => $op['insert'],
                is_string($op['insert']['formula'] ?? null) => ' '.$op['insert']['formula'].' ',
                default => '',
            })->implode(''))
            : $htmlText;

        return [
            'delta' => $useDelta ? ['ops' => $ops] : null,
            'html' => ! $useDelta && $htmlText !== '' ? $html : null,
            'text' => $text !== '' ? $text : null,
        ];
    };
@endphp

<div class="grid min-w-0 grid-cols-1 gap-[18px]">
    @unless ($hasExamTakers)
        <x-ui.empty-state title="Belum ada jawaban untuk dikoreksi" :level="2">
            Belum ada siswa di kelas ini yang mengerjakan ujian ini.
        </x-ui.empty-state>
    @else
        <x-ui.card id="info-siswa" title="Info Siswa" :level="2">
            <div class="grid min-w-0 gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,320px)] md:items-start">
                <div class="min-w-0" aria-live="polite">
                    <x-ui.skeleton wire:loading.grid wire:target="{{ $navigationTargets }}" :lines="3" label="Memuat data siswa" />
                    <div wire:loading.remove wire:target="{{ $navigationTargets }}">
                        @if ($currentExamTaker)
                            <dl class="m-0 grid gap-1.5 text-sm">
                                <div class="grid grid-cols-[72px_minmax(0,1fr)] gap-3">
                                    <dt class="text-ink-2">Nama</dt>
                                    <dd class="m-0 font-semibold [overflow-wrap:anywhere]">{{ $currentExamTaker->student?->name ?? 'Siswa tanpa nama' }}</dd>
                                </div>
                                <div class="grid grid-cols-[72px_minmax(0,1fr)] gap-3">
                                    <dt class="text-ink-2">NIS</dt>
                                    <dd class="m-0 tabular-nums">{{ $currentExamTaker->student?->nis ?? '-' }}</dd>
                                </div>
                                <div class="grid grid-cols-[72px_minmax(0,1fr)] gap-3">
                                    <dt class="text-ink-2">Kelas</dt>
                                    <dd class="m-0">{{ $currentExamTaker->student?->classroom?->name ?? '-' }}</dd>
                                </div>
                            </dl>
                            <p class="m-0 mt-3 text-meta text-ink-2">Siswa {{ $position + 1 }} dari {{ $examTakers->count() }}</p>
                        @else
                            <p class="m-0 text-sm text-ink-2">Siswa ini tidak ada di kelas ini. Pilih siswa dari daftar.</p>
                        @endif
                    </div>
                </div>

                <div class="grid min-w-0 gap-3">
                    <x-ui.select id="pilih-siswa" label="Siswa" wire:model.live="currentExamTakerId" :options="$studentOptions"
                        :placeholder="$currentExamTaker ? null : 'Pilih siswa'" />
                    <div class="flex gap-2.5 [&>*]:flex-1">
                        <x-ui.button size="sm" icon="chevron-left" wire:click="previousExamTaker" :disabled="$isFirst"
                            wire:loading.attr="disabled" wire:target="{{ $navigationTargets }}">Sebelumnya</x-ui.button>
                        <x-ui.button size="sm" icon-end="chevron-right" wire:click="nextExamTaker" :disabled="$isLast"
                            wire:loading.attr="disabled" wire:target="{{ $navigationTargets }}">Berikutnya</x-ui.button>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <section aria-labelledby="soal-jawaban-judul" class="grid min-w-0 gap-3.5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 id="soal-jawaban-judul" class="m-0 text-2xl font-bold leading-tight [font-stretch:85%]">Soal dan jawaban</h2>
                <div class="w-full sm:w-44">
                    <x-ui.select id="soal-per-halaman" label="Soal per halaman" wire:change="changePerPage($event.target.value)"
                        :options="[5 => '5', 10 => '10', 15 => '15', 20 => '20', 50 => '50']" :value="$perPage" />
                </div>
            </div>

            @if ($questions->total() === 0)
                <x-ui.empty-state title="Ujian ini tidak punya soal" :level="3">
                    Tidak ada soal yang bisa dikoreksi.
                </x-ui.empty-state>
            @else
                <div class="grid min-w-0 gap-3.5" wire:loading.class="opacity-50" wire:target="{{ $navigationTargets }},gotoPage,previousPage,nextPage">
                    @foreach ($questionAnswers as $index => $questionAnswer)
                        @php
                            $question = $questionAnswer['question'];
                            $answer = $currentExamTaker ? $questionAnswer['answer'] : null;
                            $number = $questions->firstItem() + $index;
                            $isEssay = $question->type === 'essay';
                            $answerText = trim((string) $answer?->answer);
                            $answered = $answerText !== '';
                            $weight = (float) $question->weight;
                            $score = $answer !== null && is_numeric($answer->score) ? (float) $answer->score : null;
                            $content = $questionContent($question);
                            $isCorrect = ! $isEssay && $answered && (string) $answer->answer === (string) $question->ref_answer;
                            $bodyId = 'soal-'.$number.'-isi';
                        @endphp

                        <x-ui.exam.question-card wire:key="question-{{ $question->id }}" id="soal-{{ $number }}" :number="$number"
                            :total="$questions->total()" :type="$question->type" :level="3"
                            x-data="{ minimize: $wire.entangle('minimize.{{ $question->id }}') }">
                            <x-slot:question>
                                <div id="{{ $bodyId }}" x-show="! minimize">
                                    @if ($content['text'] === null)
                                        <p class="m-0 text-sm text-ink-2">Teks soal ini tidak bisa ditampilkan.</p>
                                    @else
                                        <div wire:ignore x-data="{
                                            rendered: false,
                                            source: {{ \Illuminate\Support\Js::from(['delta' => $content['delta'], 'html' => $content['html']]) }},
                                            init() { this.show(0) },
                                            show(tries) {
                                                if (typeof window.Quill === 'undefined' || typeof window.katex === 'undefined') {
                                                    if (tries < 200) { setTimeout(() => this.show(tries + 1), 50) }
                                                    return
                                                }
                                                const viewer = new window.Quill(this.$refs.viewer, { theme: 'snow', readOnly: true, modules: { toolbar: false } })
                                                viewer.setContents(this.source.delta ?? viewer.clipboard.convert({ html: this.source.html ?? '' }))
                                                viewer.disable()
                                                this.rendered = true
                                            },
                                        }">
                                            <p x-show="! rendered" class="m-0 whitespace-pre-line [overflow-wrap:anywhere]" data-question-text>{{ $content['text'] }}</p>
                                            <div x-ref="viewer" x-show="rendered" style="display: none" class="student-question-viewer"></div>
                                        </div>
                                    @endif
                                </div>
                                <p x-show="minimize" style="display: none" class="m-0 truncate text-body text-ink-2">{{ $content['text'] ? \Illuminate\Support\Str::limit($content['text'], 80) : 'Teks soal tidak bisa ditampilkan.' }}</p>
                            </x-slot:question>

                            <x-slot:actions>
                                @if ($answer !== null && ! $isEssay && $answered)
                                    <x-ui.tag :status="$isCorrect ? 'ok' : 'bad'">{{ $isCorrect ? 'Benar' : 'Salah' }}</x-ui.tag>
                                @elseif (! $answered && $currentExamTaker)
                                    <x-ui.tag status="warn">Tidak dijawab</x-ui.tag>
                                @endif
                                <span class="text-sm text-ink-2">
                                    Poin
                                    @if ($score !== null)
                                        <span class="font-semibold tabular-nums text-ink">{{ $formatNumber($score) }} dari {{ $formatNumber($weight) }}</span>
                                    @else
                                        <span class="font-medium text-idle">belum dinilai</span> <span class="tabular-nums">(bobot {{ $formatNumber($weight) }})</span>
                                    @endif
                                </span>
                                <x-ui.button size="sm" variant="ghost" aria-controls="{{ $bodyId }}" x-on:click="minimize = ! minimize"
                                    x-bind:aria-expanded="minimize ? 'false' : 'true'" aria-expanded="true">
                                    <span x-text="minimize ? 'Buka' : 'Ciutkan'">Ciutkan</span><span class="sr-only"> soal {{ $number }}</span>
                                </x-ui.button>
                            </x-slot:actions>

                            <div x-show="! minimize" class="grid min-w-0 gap-2.5">
                                @if ($isEssay)
                                    <div class="rounded-ui border-line-thin border-rule bg-head px-3 py-2.5">
                                        <h4 class="m-0 text-meta font-semibold text-ink-2">Jawaban siswa</h4>
                                        @if ($answered)
                                            <p class="m-0 mt-1 whitespace-pre-line text-body [overflow-wrap:anywhere]">{{ $answer->answer }}</p>
                                        @else
                                            <p class="m-0 mt-1 text-sm text-ink-2">Siswa tidak menjawab soal ini.</p>
                                        @endif
                                    </div>
                                    @if ($score !== null)
                                        <p class="m-0 flex flex-wrap gap-2">
                                            <x-ui.tag>Nilai jawaban: {{ $formatNumber($score) }}</x-ui.tag>
                                            @if ($weight > 0)
                                                <x-ui.tag>Kemiripan jawaban: {{ $formatNumber(round($score / $weight, 4) * 100) }}%</x-ui.tag>
                                            @endif
                                        </p>
                                    @endif
                                @elseif ($question->options->isEmpty())
                                    <p class="m-0 text-sm text-ink-2">Soal ini belum punya pilihan jawaban.</p>
                                @else
                                    @foreach ($question->options as $optionIndex => $option)
                                        @php
                                            $isChosen = $answered && (string) $option->label === (string) $answer->answer;
                                            $isKey = (string) $option->label === (string) $question->ref_answer;
                                        @endphp
                                        <x-ui.exam.option wire:key="option-{{ $option->id }}" :letter="chr(65 + $optionIndex)"
                                            name="koreksi-{{ $question->id }}" value="{{ $option->label }}" :checked="$isChosen" disabled>
                                            <span class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                                                <span class="[overflow-wrap:anywhere]">{{ $option->option }}</span>
                                                @if ($isKey)
                                                    <x-ui.tag status="ok">Kunci</x-ui.tag>
                                                @endif
                                                @if ($isChosen)
                                                    <x-ui.tag :status="$isKey ? 'ok' : 'bad'">Pilihan siswa</x-ui.tag>
                                                @endif
                                            </span>
                                        </x-ui.exam.option>
                                    @endforeach
                                @endif
                            </div>
                        </x-ui.exam.question-card>
                    @endforeach
                </div>

                <x-ui.pagination :paginator="$questions" livewire item-label="soal" />
            @endif
        </section>
    @endunless
</div>
