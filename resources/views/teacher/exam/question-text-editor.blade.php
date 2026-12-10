{{--
    Body of one question in the editor (T036), inside the x-for of teacher/exam/question-editor:
    question text (Quill), type, weight, and either the options with the correct answer as a radio
    group (multiple choice) or the reference answer (essay). Ids come from x-bind:id per question,
    so every label stays tied to its own control. The x-model names and the log* calls that mark a
    question for the autosave are those of resources/js/question-editor.js.
--}}
<div x-show="!minimizedQuestion[question.id]" x-collapse.duration.300ms x-bind:id="'isi-soal-' + question.id"
    class="grid min-w-0 gap-4">
    <div class="grid min-w-0 gap-4 md:grid-cols-[minmax(0,1fr)_200px]">
        <div class="grid min-w-0 content-start gap-1.5">
            <p class="m-0 text-sm font-semibold text-ink" x-bind:id="'teks-soal-label-' + question.id">Pertanyaan</p>
            <div class="min-w-0">
                <div x-init="$nextTick(() => initQuillEditors($el, question.id, index))"></div>
            </div>
        </div>

        <div class="grid min-w-0 content-start gap-4">
            <x-ui.select label="Tipe soal" :options="['multiple_choice' => 'Pilihan Ganda', 'essay' => 'Esai']"
                x-bind:id="'tipe-soal-' + question.id" x-model="question.type"
                x-on:change="logQuestionType(question.id, question.type)" />

            <x-ui.input type="number" min="1" label="Bobot"
                x-bind:id="'bobot-soal-' + question.id" x-model="question.weight"
                x-on:input.debounce.300ms="logQuestionWeight(question.id, question.weight)" />
        </div>
    </div>

    <template x-if="question.type === 'multiple_choice'">
        <fieldset class="m-0 grid min-w-0 gap-2 border-0 p-0">
            <legend class="mb-1 p-0 text-sm font-semibold text-ink">Pilihan jawaban <span class="font-normal text-ink-2">(pilih satu jawaban benar)</span></legend>
            <p x-show="(question.options || []).length === 0" class="m-0 text-meta text-ink-2">Soal ini belum punya pilihan jawaban.</p>
            <div class="grid min-w-0 grid-cols-1 gap-3 md:grid-cols-2">
                <template x-for="(option, optionIndex) in (question.options || [])" :key="option.id ?? `${question.id}-${optionIndex}`">
                    <div class="grid min-w-0 gap-2 rounded-ui border-line-thin p-3"
                        :class="question.ref_answer == option.label ? 'border-indigo bg-tint' : 'border-rule bg-sheet'">
                        <p class="m-0 text-sm font-semibold text-ink" x-text="'Opsi ' + optionLetter(option.label)"></p>
                        <x-ui.textarea rows="2" x-bind:id="'opsi-' + question.id + '-' + optionIndex" x-bind:name="option.label"
                            x-bind:aria-label="'Teks opsi ' + optionLetter(option.label)" x-model="option.option"
                            x-on:input.debounce.300ms="logOptionChange(question.id, option.id, option.option)" />
                        <x-ui.radio label="Jawaban benar" x-bind:id="'kunci-' + question.id + '-' + optionIndex"
                            x-bind:name="'kunci-' + question.id" x-bind:value="option.label"
                            x-bind:aria-label="'Opsi ' + optionLetter(option.label) + ' jawaban benar'"
                            x-bind:checked="question.ref_answer == option.label"
                            x-on:change="question.ref_answer = option.label; logQuestionRefAnswer(question.id, question.ref_answer)" />
                    </div>
                </template>
            </div>
        </fieldset>
    </template>

    <template x-if="question.type === 'essay'">
        <x-ui.textarea rows="3" label="Jawaban acuan"
            x-bind:id="'jawaban-acuan-' + question.id" x-model="question.ref_answer"
            x-on:input.debounce.300ms="logQuestionRefAnswer(question.id, question.ref_answer)" />
    </template>
</div>
