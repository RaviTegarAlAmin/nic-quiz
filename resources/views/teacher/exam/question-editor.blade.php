{{--
    Question editor (T036), Alpine data questionEditor (resources/js/question-editor.js). The
    questions come from ExamController::edit ($questions with options, $teacher, $exam) and are
    saved by the autosave route (POST /teacher/exams/autosave) every 30 seconds and with Simpan.
    F-27: minimise, delete and "Tambah Pertanyaan" are buttons with names, the correct answer is a
    radio group, and deleting a question asks first (x-ui.confirm "hapus-soal").
--}}
<section aria-labelledby="soal-judul" class="question-editor grid min-w-0 gap-[18px]" x-data="questionEditor({
    questions: {{ Illuminate\Support\Js::from($questions) }},
    teacher_id: {{ Illuminate\Support\Js::from($teacher->id) }},
    exam_id: {{ Illuminate\Support\Js::from($exam->id) }},
    exam_title: {{ Illuminate\Support\Js::from($exam->title) }},
    typeList: {{ Illuminate\Support\Js::from(['Pilihan Ganda' => 'multiple_choice', 'Esai' => 'essay']) }}
})">
    <div class="z-20 lg:sticky lg:top-0">
        <div class="flex min-w-0 flex-wrap items-center justify-between gap-3 rounded-ui border-line border-ink bg-sheet px-4 py-3 shadow-offset">
            <div class="grid min-w-0 gap-1">
                <h2 id="soal-judul" class="m-0 text-lg font-bold leading-tight [font-stretch:85%]">
                    Soal <span class="sr-only">ujian</span>
                    <span class="font-semibold text-ink-2 [overflow-wrap:anywhere]" x-text="exam_title">{{ $exam->title }}</span>
                </h2>
                <div class="flex min-w-0 flex-wrap items-center gap-2 text-meta text-ink-2">
                    <span x-text="questions.length + ' soal'">{{ count($questions) }} soal</span>
                    <span aria-hidden="true">&middot;</span>
                    <span x-show="saveStatus === 'idle'">Belum ada perubahan yang disimpan</span>
                    <x-ui.exam.autosave-badge x-cloak x-show="saveStatus !== 'idle'" saved-text="Tersimpan"
                        x-bind:data-state="saveStatus === 'error' ? 'error' : (saveStatus === 'saving' ? 'saving' : 'saved')" />
                    <span x-cloak x-show="saveStatus === 'saved' && lastSavedAt" x-text="'pukul ' + lastSavedAt"></span>
                </div>
            </div>

            <x-ui.button variant="primary" icon="save" x-on:click="autoSave()" loading-text="Menyimpan..."
                x-bind:disabled="saving" x-bind:data-loading="saving" x-bind:aria-busy="saving ? 'true' : null">Simpan</x-ui.button>
        </div>
    </div>

    <p class="m-0 text-meta text-ink-2">Perubahan disimpan otomatis setiap 30 detik. Tekan Simpan untuk menyimpan sekarang.</p>

    <template x-if="questions.length === 0">
        <x-ui.empty-state title="Belum ada soal" level="3">
            Tambah soal pilihan ganda atau esai dengan tombol Tambah Pertanyaan di bawah.
            <x-slot:icon><x-ui.icon name="list-checks" size="lg" /></x-slot:icon>
        </x-ui.empty-state>
    </template>

    <ol class="m-0 grid list-none gap-[18px] p-0" x-show="questions.length > 0">
        <template x-for="(question, index) in questions" :key="question.id">
            <li class="min-w-0">
                <x-ui.card variant="frame" data-question-card>
                    <x-slot:head>
                        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                            <h3 class="m-0 text-lg font-bold leading-tight [font-stretch:85%]" x-text="'Soal ' + (index + 1)"></h3>
                            <x-ui.tag x-text="question.type === 'multiple_choice' ? 'Pilihan Ganda' : 'Esai'"></x-ui.tag>
                            <span x-show="minimizedQuestion[question.id]" class="min-w-0 flex-1 truncate text-meta text-ink-2"
                                x-text="getRawQuestionPreview(question.question)"></span>
                        </div>
                    </x-slot:head>
                    <x-slot:actions>
                        <div class="flex gap-2">
                            <x-ui.icon-button icon="chevron-up" label="Ciutkan soal"
                                x-bind:class="minimizedQuestion[question.id] && '[&>svg:first-child]:rotate-180'"
                                x-bind:aria-label="(minimizedQuestion[question.id] ? 'Buka soal ' : 'Ciutkan soal ') + (index + 1)"
                                x-bind:title="(minimizedQuestion[question.id] ? 'Buka soal ' : 'Ciutkan soal ') + (index + 1)"
                                x-bind:aria-expanded="minimizedQuestion[question.id] ? 'false' : 'true'"
                                x-bind:aria-controls="'isi-soal-' + question.id"
                                x-on:click="toggleMinimizeQuestion(question.id)" />
                            <x-ui.icon-button icon="trash-2" tone="danger" label="Hapus soal"
                                x-bind:aria-label="'Hapus soal ' + (index + 1)" x-bind:title="'Hapus soal ' + (index + 1)"
                                x-on:click="requestDeleteQuestion(question, index)" />
                        </div>
                    </x-slot:actions>

                    @include('teacher.exam.question-text-editor')
                </x-ui.card>
            </li>
        </template>
    </ol>

    <x-ui.button icon="plus" size="lg" block x-ref="addQuestion" x-on:click="addQuestion()">Tambah Pertanyaan</x-ui.button>

    <x-ui.confirm name="hapus-soal" tone="bad" title="Hapus soal ini?" confirm-label="Ya, hapus soal"
        action="confirmDeleteQuestion()">
        <span x-text="pendingDelete ? 'Soal ' + pendingDelete.number + ' (' + pendingDelete.preview + ')' : 'Soal ini'"></span>
        dihapus beserta pilihan jawabannya. Penghapusan tersimpan bersama perubahan berikutnya dan tidak bisa dibatalkan setelah itu.
    </x-ui.confirm>
</section>
