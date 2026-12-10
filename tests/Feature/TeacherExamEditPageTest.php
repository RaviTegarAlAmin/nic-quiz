<?php

namespace Tests\Feature;

use App\Livewire\Exam\EditExam;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * T036: the exam edit page (exams.edit) with the question editor on the staff layout. Every
 * question type and an exam with no question render; delete asks first and the controls are
 * named buttons and radios (F-27); Quill and KaTeX come from the bundle only (F-21, F-23); the
 * autosave request keeps its route and payload shape; the Livewire actions still work. With a
 * production build it writes storage/app/ui/pages/teacher-exam-edit*.html for html-shot.
 */
class TeacherExamEditPageTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private Teacher $teacher;

    private Course $math;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();

        $name = 'Budi Santoso, S.Pd.';
        $this->teacher = Teacher::factory()->for(User::factory()->state(['name' => $name]))->create(['name' => $name]);
        $this->math = Course::factory()->create(['name' => 'Matematika', 'code' => 'MTK']);
    }

    public function test_the_editor_renders_every_question_type(): void
    {
        $exam = $this->createExam('Ulangan Harian: Persamaan Linear Satu Variabel');
        $this->createMultipleChoiceQuestion($exam, 'Jika 2x + 3 = 11, berapakah nilai x?', ['4', '7', '3', '5,5']);
        Question::factory()->essay()->for($exam)->create([
            'teacher_id' => $this->teacher->id,
            'weight' => 4,
            'question' => 'Jelaskan langkah-langkah menyelesaikan persamaan 5x - 7 = 3x + 9.',
            'ref_answer' => 'Kurangi kedua ruas dengan 3x, tambah 7, lalu bagi 2 sehingga x = 8.',
        ]);
        $this->createMultipleChoiceQuestion($exam, 'Nilai x yang memenuhi x/4 = 3 adalah ...', ['12', '7', '3/4', '1'], [
            'is_rich_text' => true,
            'question_delta' => ['ops' => [
                ['insert' => 'Nilai x yang memenuhi '],
                ['insert' => ['formula' => '\frac{x}{4} = 3']],
                ['insert' => " adalah ...\n"],
            ]],
        ]);

        $response = $this->actingAs($this->teacher->user)->get(route('exams.edit', $exam));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStaffLayout($html);
        $response->assertSeeInOrder(['Daftar ujian', 'Sunting ujian', 'Data ujian', 'Judul ujian', 'Mata pelajaran', 'Matematika', 'Sunting data ujian', 'Hapus ujian']);

        // The questions reach the editor's Alpine data with each type, options and the formula.
        $this->assertStringContainsString('x-data="questionEditor({', $html);
        foreach (['multiple_choice', 'essay', 'question_delta', 'frac{x}{4} = 3', 'Kurangi kedua ruas dengan 3x', '5,5'] as $data) {
            $this->assertStringContainsString($data, $html);
        }

        // Multiple choice: an option text and a "Jawaban benar" radio per option, grouped per question.
        $this->assertStringContainsString("<template x-if=\"question.type === 'multiple_choice'\">", $html);
        $this->assertMatchesRegularExpression('#<input\b(?=[^<]*type="radio")[^<]*x-bind:name="\'kunci-\' \+ question.id"#', $html);
        $this->assertMatchesRegularExpression('#<label for="[^"]+"\s+x-bind:for="&\#039;kunci-&\#039; \+ question.id \+ &\#039;-&\#039; \+ optionIndex"[^>]*>Jawaban benar</label>#', $html);
        $response->assertSee('Pilihan jawaban');

        // Essay: the reference answer, labelled.
        $this->assertStringContainsString("<template x-if=\"question.type === 'essay'\">", $html);
        $this->assertMatchesRegularExpression('#<label\s+for="[^"]+"\s+x-bind:for="&\#039;jawaban-acuan-&\#039; \+ question.id"[^>]*>\s*Jawaban acuan#', $html);

        $this->assertNamedControls($html);
        $this->assertDeleteQuestionConfirm($html);

        $this->writePage('teacher-exam-edit', $response);
        $this->writeWithDialogOpen('teacher-exam-edit-hapus-soal', $response, 'hapus-soal');
        $this->writeWithDialogOpen('teacher-exam-edit-hapus-ujian', $response, 'hapus-ujian');
    }

    public function test_the_editor_of_an_exam_without_questions_says_so(): void
    {
        $exam = $this->createExam('Kuis Bilangan Bulat');

        $response = $this->actingAs($this->teacher->user)->get(route('exams.edit', $exam));

        $response->assertOk();
        $this->assertStaffLayout($response->getContent());
        $response->assertSee('questions: []', false);
        $response->assertSee('0 soal');
        $response->assertSeeInOrder(['Belum ada soal', 'Tambah soal pilihan ganda atau esai dengan tombol Tambah Pertanyaan di bawah.', 'Tambah Pertanyaan']);
        $this->assertNamedControls($response->getContent());

        $this->writePage('teacher-exam-edit-empty', $response);
    }

    /**
     * The request the editor sends is unchanged: POST /teacher/exams/autosave with exam_id,
     * teacher_id, new_questions, updated_questions and deleted_questions, and the server still
     * takes that payload.
     */
    public function test_the_autosave_request_keeps_its_route_and_payload_shape(): void
    {
        $script = File::get(resource_path('js/question-editor.js'));
        $this->assertStringContainsString("fetch('/teacher/exams/autosave',", $script);
        $this->assertMatchesRegularExpression(
            '#body: JSON.stringify\(\{\s*exam_id: this.exam_id,\s*teacher_id: this.teacher_id,\s*new_questions: this.newQuestions,\s*updated_questions: this.updatedQuestions,\s*deleted_questions: this.deletedQuestions\s*\}\)#',
            $script,
        );
        $this->assertSame(url('/teacher/exams/autosave'), route('teacher.exams.question-editr'));

        $exam = $this->createExam('Ulangan Harian: Persamaan Linear Satu Variabel');
        $kept = $this->createMultipleChoiceQuestion($exam, 'Jika 2x + 3 = 11, berapakah nilai x?', ['4', '7', '3', '5,5']);
        $deleted = Question::factory()->essay()->for($exam)->create(['teacher_id' => $this->teacher->id]);
        $keptOptions = $kept->options()->orderBy('label')->get();

        $response = $this->actingAs($this->teacher->user)->postJson('/teacher/exams/autosave', [
            'exam_id' => $exam->id,
            'teacher_id' => $this->teacher->id,
            'new_questions' => [[
                'id' => 'temp-question-1',
                'exam_id' => $exam->id,
                'teacher_id' => $this->teacher->id,
                'options' => [
                    ['id' => 'temp-option-1-1', 'label' => 1, 'option' => 'Newton'],
                    ['id' => 'temp-option-1-2', 'label' => 2, 'option' => 'Joule'],
                ],
                'question' => '<p>Satuan gaya adalah ...</p>',
                'question_delta' => ['ops' => [['insert' => "Satuan gaya adalah ...\n"]]],
                'is_rich_text' => false,
                'ref_answer' => 1,
                'type' => 'multiple_choice',
                'weight' => '2',
                'is_new' => true,
            ]],
            'updated_questions' => [[
                ...$kept->toArray(),
                'question' => '<p>Jika 2x + 3 = 13, berapakah nilai x?</p>',
                'weight' => '3',
                'ref_answer' => 2,
                'options' => $keptOptions->map(fn ($option): array => [...$option->toArray(), 'option' => $option->label === 2 ? '5' : $option->option])->all(),
            ]],
            'deleted_questions' => [$deleted->id],
        ]);

        $response->assertOk();
        $response->assertJsonPath('status', 'success');
        $response->assertJsonPath('created_questions.0.temp_id', 'temp-question-1');
        $response->assertJsonPath('updated_question_ids', [$kept->id]);
        $this->assertModelMissing($deleted);
        $this->assertSame(3, $kept->fresh()->weight);
        $this->assertSame('5', $keptOptions[1]->fresh()->option);
        $this->assertSame(2, $exam->questions()->count());
    }

    public function test_saving_and_deleting_the_exam_still_work_with_the_new_view(): void
    {
        $exam = $this->createExam('Kuis Bilangan Bulat');

        Livewire::actingAs($this->teacher->user)
            ->test(EditExam::class, ['exam' => $exam])
            ->assertSeeHtml('wire:click="unlockExam"')
            ->call('unlockExam')
            ->assertSeeHtml('wire:click="updateExam"')
            ->set('title', 'Kuis Bilangan Bulat dan Pecahan')
            ->call('updateExam')
            ->assertHasNoErrors()
            ->assertSet('examlocked', true)
            ->assertDispatched('exam-title-updated', title: 'Kuis Bilangan Bulat dan Pecahan');
        $this->assertSame('Kuis Bilangan Bulat dan Pecahan', $exam->fresh()->title);

        Livewire::actingAs($this->teacher->user)
            ->test(EditExam::class, ['exam' => $exam->fresh()])
            ->call('unlockExam')
            ->set('title', 'abc')
            ->call('updateExam')
            ->assertHasErrors('title')
            ->assertSeeHtml('aria-invalid="true"');

        Livewire::actingAs($this->teacher->user)
            ->test(EditExam::class, ['exam' => $exam->fresh()])
            ->assertSeeHtml('$wire.deleteExam()')
            ->call('deleteExam')
            ->assertRedirect(route('dashboard.teacher'));
        $this->assertModelMissing($exam);
    }

    public function test_the_edit_views_left_the_old_layout_components_and_cdn(): void
    {
        $sources = collect(['exam/edit', 'livewire/exam/edit-exam', 'teacher/exam/question-editor', 'teacher/exam/question-text-editor'])
            ->mapWithKeys(fn (string $view): array => [$view => File::get(resource_path("views/{$view}.blade.php"))]);

        $this->assertStringContainsString('<x-layouts.staff', $sources['exam/edit']);
        foreach ($sources as $view => $source) {
            foreach (['layout.main', 'cdn.jsdelivr.net', '<x-card', '<x-form-input', '<x-submit-button', '<x-label', '<x-modal', '<x-button', '<x-tag', '<x-header'] as $old) {
                $this->assertStringNotContainsString($old, $source, "{$view} still has {$old}");
            }
        }
    }

    private function createExam(string $title): Exam
    {
        return Exam::factory()->create(['title' => $title, 'teacher_id' => $this->teacher->id, 'course_id' => $this->math->id]);
    }

    /**
     * A multiple-choice question of weight 2 whose four options (labels 1 to 4, the first one
     * correct) get the given texts.
     *
     * @param  array<int, string>  $options
     * @param  array<string, mixed>  $attributes
     */
    private function createMultipleChoiceQuestion(Exam $exam, string $text, array $options, array $attributes = []): Question
    {
        $question = Question::factory()->multipleChoice()->for($exam)->create([
            'teacher_id' => $exam->teacher_id,
            'weight' => 2,
            'question' => $text,
            ...$attributes,
        ]);

        foreach ($question->options()->orderBy('label')->get() as $index => $option) {
            $option->update(['option' => $options[$index]]);
        }

        return $question;
    }

    private function assertStaffLayout(string $html): void
    {
        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('<title>Sunting Ujian - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu guru"', $html);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('exams'), '#').'" wire:navigate\s+aria-current="page"#', $html);
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net'] as $cdn) {
            $this->assertStringNotContainsString($cdn, $html);
        }
    }

    /**
     * F-27: minimise, delete, add and save are real buttons with names.
     */
    private function assertNamedControls(string $html): void
    {
        $this->assertMatchesRegularExpression('#<button type="button"\s+aria-label="Ciutkan soal" title="Ciutkan soal"\s+class="[^"]*"\s+x-bind:class=#', $html);
        $this->assertStringContainsString('x-bind:aria-label="(minimizedQuestion[question.id] ? \'Buka soal \' : \'Ciutkan soal \') + (index + 1)"', $html);
        $this->assertStringContainsString('x-bind:aria-expanded="minimizedQuestion[question.id] ? \'false\' : \'true\'"', $html);
        $this->assertMatchesRegularExpression('#<button type="button"[^>]*aria-label="Hapus soal"[^>]*x-on:click="requestDeleteQuestion\(question, index\)"#s', $html);
        $this->assertMatchesRegularExpression('#<button type="button"[^>]*x-on:click="addQuestion\(\)"[^>]*>.*?Tambah Pertanyaan#s', $html);
        $this->assertMatchesRegularExpression('#<button type="button"[^>]*x-on:click="autoSave\(\)"[^>]*>.*?Simpan#s', $html);
        $this->assertStringNotContainsString('@click="addQuestion()"', $html);
        $this->assertStringNotContainsString('addDeletedQuestion(question.id', $html);
    }

    private function assertDeleteQuestionConfirm(string $html): void
    {
        $this->assertStringContainsString('id="dialog-hapus-soal"', $html);
        $dialog = substr($html, strpos($html, 'id="dialog-hapus-soal"'));
        foreach (['Hapus soal ini?', 'dihapus beserta pilihan jawabannya.', 'Batal', 'Ya, hapus soal'] as $text) {
            $this->assertStringContainsString($text, $dialog);
        }
        $this->assertStringContainsString('confirmDeleteQuestion()', $dialog);

        $this->assertStringContainsString('id="dialog-hapus-ujian"', $html);
        $this->assertStringContainsString('$wire.deleteExam()', $html);
    }

    /**
     * Write the page with one dialog open, the way it looks after its button was pressed.
     */
    private function writeWithDialogOpen(string $name, TestResponse $response, string $dialogName): void
    {
        $content = preg_replace(
            "#open: false,(\s*)name: '".preg_quote($dialogName, '#')."'#",
            "open: true,\$1name: '{$dialogName}'",
            $response->getContent(),
            1,
            $count,
        );
        $this->assertSame(1, $count, "The dialog {$dialogName} was not found.");

        $this->writePage($name, TestResponse::fromBaseResponse(new Response($content)));
    }
}
