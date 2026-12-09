<?php

namespace Tests\Feature;

use App\Livewire\Grade\Teacher\Correction;
use App\Livewire\Grade\Teacher\TeacherGradeIndex;
use App\Models\Answer;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamTaker;
use App\Models\Grade;
use App\Models\Question;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teaching;
use App\Models\User;
use App\Services\Grade\CosineSimilarityService;
use App\Services\Grade\OpenAIEmbeddingService;
use Database\Factories\ExamTakerFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Mockery\MockInterface;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * T037 B: the correction page (teacher.exams.grade.correction) on the staff layout. An
 * assignment without attempts, an attempt to correct (essays not scored yet) and a corrected one
 * render; multiple-choice and essay questions with a formula are shown with the exam page's
 * viewer and a plain-text fallback, never as raw tags or an empty box (F-25); a student still
 * gets 403; the Livewire actions keep working, and a score saved by the grades page's correction
 * action shows on this page. With a production build it writes
 * storage/app/ui/pages/teacher-exam-correction*.html for html-shot.
 */
class TeacherCorrectionPageTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private Teacher $teacher;

    private Exam $exam;

    private ExamAssignment $assignment;

    /**
     * Rina: multiple choice scored (one right, one wrong), essays not scored yet.
     */
    private ExamTaker $attemptToCorrect;

    /**
     * Ahmad: every answer scored and a grade.
     */
    private ExamTaker $correctedAttempt;

    private Classroom $classroom;

    private Teaching $teaching;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();

        $name = 'Budi Santoso, S.Pd.';
        $this->teacher = Teacher::factory()->for(User::factory()->state(['name' => $name]))->create(['name' => $name]);
        $this->classroom = Classroom::factory()->create(['name' => '8.2', 'grade' => '8']);
        $this->teaching = Teaching::factory()
            ->for(Course::factory()->create(['name' => 'Matematika', 'code' => 'MTK']))
            ->for($this->teacher)
            ->for($this->classroom)
            ->create();

        $this->exam = Exam::factory()->create([
            'title' => 'Ulangan Harian: Persamaan Linear Satu Variabel',
            'teacher_id' => $this->teacher->id,
            'course_id' => $this->teaching->course_id,
        ]);
        $this->createQuestions();
        $this->assignment = ExamAssignment::factory()->finished()->published()->for($this->exam)->for($this->teaching)->create(['duration' => 90]);

        $this->attemptToCorrect = $this->createAttempt('Rina Aulia Putri', '2324081', ['1', '3'], [null, null]);
        $this->correctedAttempt = $this->createAttempt('Ahmad Rizki Pratama', '2324082', ['2', '1'], [3, 2.5], 70.83);
    }

    public function test_an_assignment_without_attempts_says_there_is_nothing_to_correct(): void
    {
        $emptyAssignment = ExamAssignment::factory()->finished()->published()->for($this->exam)->for($this->teaching)->create();

        $response = $this->openCorrection($emptyAssignment);

        $response->assertOk();
        $this->assertStaffLayout($response->getContent());
        $response->assertSeeInOrder(['Nilai ujian', 'Ulangan Harian: Persamaan Linear Satu Variabel', 'Belum ada jawaban untuk dikoreksi', 'Belum ada siswa di kelas ini yang mengerjakan ujian ini.']);
        $response->assertDontSee('Info Siswa');

        $this->writePage('teacher-exam-correction-empty', $response);
    }

    public function test_an_attempt_to_correct_shows_each_answer_and_what_is_not_scored_yet(): void
    {
        $response = $this->openCorrection($this->assignment, $this->attemptToCorrect);

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStaffLayout($html);
        $response->assertSeeInOrder(['Info Siswa', 'Rina Aulia Putri', '2324081', '8.2', 'Siswa 1 dari 2']);
        $response->assertSeeInOrder(['Soal dan jawaban', 'id="soal-1-judul"', 'dari 4', 'id="soal-4-judul"', 'dari 4'], false);

        // Multiple choice: right and wrong are words, the key and the student's choice are tagged.
        $response->assertSeeInOrder(['id="soal-1-judul"', 'Benar', '2 dari 2', 'Jika 2x + 3 = 11, berapakah nilai x?', 'Kunci', 'Pilihan siswa', 'id="soal-2-judul"'], false);
        $response->assertSeeInOrder(['id="soal-2-judul"', 'Salah', '0 dari 2', 'Nilai x yang memenuhi', 'id="soal-3-judul"'], false);
        $this->assertMatchesRegularExpression('#<input\b(?=[^>]*name="koreksi-\d+")(?=[^>]*checked="checked")(?=[^>]*disabled="disabled")[^>]*>#', $html);

        // Essays answered and not scored yet: the answer, no score.
        $response->assertSee('Kedua ruas dikurangi 3x lalu ditambah 7, jadi 2x = 16 dan x = 8.');
        $response->assertSee('belum dinilai');
        $response->assertDontSee('Nilai jawaban:');

        $this->writePage('teacher-exam-correction', $response);
    }

    public function test_a_corrected_attempt_shows_the_essay_score_and_similarity(): void
    {
        $response = $this->openCorrection($this->assignment, $this->correctedAttempt);

        $response->assertOk();
        $response->assertSeeInOrder(['Ahmad Rizki Pratama', 'Siswa 2 dari 2']);
        $response->assertSeeInOrder(['id="soal-1-judul"', 'Salah', '0 dari 2', 'Jika 2x + 3 = 11, berapakah nilai x?'], false);
        $response->assertSeeInOrder(['id="soal-2-judul"', 'Benar', '2 dari 2', 'Nilai x yang memenuhi'], false);
        $response->assertSeeInOrder(['3 dari 4', 'Nilai jawaban: 3', 'Kemiripan jawaban: 75%']);
        $response->assertSeeInOrder(['2,5 dari 4', 'Nilai jawaban: 2,5', 'Kemiripan jawaban: 62,5%']);
        $response->assertDontSee('belum dinilai');

        $this->writePage('teacher-exam-correction-corrected', $response);
    }

    /**
     * F-25: the multiple-choice question whose text is only in question_delta and the essay with a
     * formula reach the exam page's viewer (read-only Quill with KaTeX) with their delta, show
     * their text and formula as plain text until it runs, and print no raw tags.
     */
    public function test_questions_with_a_formula_are_readable_on_the_correction_page(): void
    {
        $response = $this->openCorrection($this->assignment, $this->attemptToCorrect);
        $html = $response->getContent();

        $this->assertSame(4, substr_count($html, 'class="student-question-viewer"'));
        $this->assertStringContainsString("new window.Quill(this.\$refs.viewer, { theme: 'snow', readOnly: true, modules: { toolbar: false } })", $html);
        $this->assertStringContainsString("typeof window.katex === 'undefined'", $html);
        $this->assertStringContainsString("viewer.setContents(this.source.delta ?? viewer.clipboard.convert({ html: this.source.html ?? '' }))", $html);

        // Multiple choice, text only in question_delta: its delta goes to the viewer, its text and formula show.
        $this->assertMatchesRegularExpression('#data-question-text>Nilai x yang memenuhi\s+\\\\frac\{x\}\{4\} = 3\s+adalah \.\.\.</p>#', $html);
        $this->assertSame(['formula' => '\frac{x}{4} = 3'], $this->viewerData($html, 2)['delta']['ops'][1]['insert']);
        $this->assertNull($this->viewerData($html, 2)['html']);

        // Essay, rich text with a formula: the delta, not its stored HTML, goes to the viewer.
        $this->assertMatchesRegularExpression('#data-question-text>Faktorkan\s+x\^2 - 9\s+dan jelaskan langkahnya.</p>#', $html);
        $this->assertSame(['formula' => 'x^2 - 9'], $this->viewerData($html, 3)['delta']['ops'][1]['insert']);
        $this->assertNull($this->viewerData($html, 3)['html']);

        // Essay, plain HTML: the HTML goes to the viewer (Quill keeps only what it can show), the text shows.
        $this->assertStringContainsString('data-question-text>Tuliskan dua contoh persamaan linear satu variabel.</p>', $html);
        $this->assertSame(['delta' => null, 'html' => '<p>Tuliskan <strong>dua</strong> contoh persamaan linear satu variabel.</p>'], $this->viewerData($html, 4));

        foreach (['&lt;p&gt;', '&lt;strong&gt;', '&lt;span', 'ql-formula'] as $rawTag) {
            $this->assertStringNotContainsString($rawTag, $html);
        }

        $this->assertStringContainsString("@vite('resources/css/exam-attempt.css')", File::get(resource_path('views/grade/teacher/correction.blade.php')));
        $styles = File::get(resource_path('css/exam-attempt.css'));
        $this->assertStringContainsString("@import 'katex/dist/katex.min.css';", $styles);
        $this->assertStringContainsString("@import './quill-question-viewer.css';", $styles);
    }

    public function test_a_question_without_any_text_says_so_instead_of_an_empty_box(): void
    {
        Question::factory()->essay()->for($this->exam)->create(['teacher_id' => $this->teacher->id, 'question' => '<p><br></p>', 'question_delta' => null, 'is_rich_text' => false]);

        $response = $this->openCorrection($this->assignment, $this->attemptToCorrect);

        $response->assertOk();
        $response->assertSeeInOrder(['id="soal-5-judul"', 'Teks soal ini tidak bisa ditampilkan.', 'Siswa tidak menjawab soal ini.'], false);
        $this->assertSame(4, substr_count($response->getContent(), 'class="student-question-viewer"'));
    }

    public function test_a_student_still_gets_forbidden(): void
    {
        $this->actingAs($this->attemptToCorrect->student->user)
            ->get(route('teacher.exams.grade.correction', ['exam' => $this->exam, 'assignment' => $this->assignment]))
            ->assertForbidden();
    }

    public function test_choosing_a_student_paging_and_minimising_still_work_with_the_new_view(): void
    {
        Livewire::actingAs($this->teacher->user)
            ->test(Correction::class, $this->componentParameters())
            ->assertSet('currentExamTakerId', $this->attemptToCorrect->id)
            ->assertSeeHtml('wire:model.live="currentExamTakerId"')
            ->assertSeeHtml('wire:click="previousExamTaker"')
            ->assertSeeHtml('wire:click="nextExamTaker"')
            ->assertSeeHtml('wire:change="changePerPage($event.target.value)"')
            ->assertSeeHtml("\$wire.entangle('minimize.")
            ->call('nextExamTaker')
            ->assertSet('currentExamTakerId', $this->correctedAttempt->id)
            ->assertSee('Ahmad Rizki Pratama')
            ->assertSee('Kemiripan jawaban: 75%')
            ->call('previousExamTaker')
            ->assertSet('currentExamTakerId', $this->attemptToCorrect->id)
            ->assertSee('Rina Aulia Putri')
            ->set('currentExamTakerId', $this->correctedAttempt->id)
            ->assertSee('Ahmad Rizki Pratama')
            ->call('changePerPage', 2)
            ->assertSet('perPage', 2)
            ->assertSeeHtml('id="soal-2-judul"')
            ->assertDontSeeHtml('id="soal-3-judul"')
            ->call('nextPage')
            ->assertSeeHtml('id="soal-3-judul"')
            ->set('minimize.'.$this->exam->questions()->first()->id, true)
            ->assertSet('minimize.'.$this->exam->questions()->first()->id, true);
    }

    /**
     * Saving a score: the correction action of the grades page (TeacherGradeIndex::correction,
     * CorrectionService, the essay embedding replaced by a fake similarity of 0.5) stores the
     * scores and the grade, and this page shows them.
     */
    public function test_a_score_saved_by_the_correction_action_shows_on_the_page(): void
    {
        $this->mock(OpenAIEmbeddingService::class, fn (MockInterface $mock) => $mock->shouldReceive('embedding')->andReturn([]));
        $this->mock(CosineSimilarityService::class, fn (MockInterface $mock) => $mock->shouldReceive('similarity')->andReturn([0.5, 0.5]));

        Livewire::actingAs($this->teacher->user)
            ->test(TeacherGradeIndex::class, ['exam' => $this->exam])
            ->call('changeCurrentAssignment', $this->assignment->id)
            ->call('correction', $this->assignment->id)
            ->assertHasNoErrors();

        $essayAnswers = Answer::where('exam_taker_id', $this->attemptToCorrect->id)
            ->whereIn('question_id', $this->exam->questions()->where('type', 'essay')->pluck('id'))
            ->pluck('score');
        $this->assertEquals([3.0, 3.0], $essayAnswers->map(fn ($score): float => (float) $score)->all());
        $this->assertEqualsWithDelta(66.67, (float) Grade::where('exam_taker_id', $this->attemptToCorrect->id)->value('exam_score'), 0.01);

        $response = $this->openCorrection($this->assignment, $this->attemptToCorrect);
        $response->assertSeeInOrder(['Rina Aulia Putri', '3 dari 4', 'Nilai jawaban: 3', 'Kemiripan jawaban: 75%']);
        $response->assertDontSee('belum dinilai');
    }

    public function test_the_correction_views_left_the_old_layout_and_components(): void
    {
        foreach (['grade/teacher/correction', 'livewire/grade/teacher/correction'] as $view) {
            $source = File::get(resource_path("views/{$view}.blade.php"));
            foreach (['layout.main', 'cdn.jsdelivr.net', '<x-card', '<x-form-input', '<x-label', '<x-tag', '<x-header', '<x-button'] as $old) {
                $this->assertStringNotContainsString($old, $source, "{$view} still has {$old}");
            }
        }
    }

    private function openCorrection(ExamAssignment $assignment, ?ExamTaker $attempt = null): TestResponse
    {
        return $this->actingAs($this->teacher->user)->get(route('teacher.exams.grade.correction', array_filter([
            'exam' => $this->exam,
            'assignment' => $assignment,
            'examTakerId' => $attempt?->id,
        ])));
    }

    /**
     * The parameters TeacherGradeController::correction passes to the component.
     *
     * @return array{exam: Exam, examTakers: Collection<int, ExamTaker>, examTakerId: null}
     */
    private function componentParameters(): array
    {
        return [
            'exam' => $this->exam->load('questions.options'),
            'examTakers' => ExamTaker::with('student.classroom')->where('exam_assignment_id', $this->assignment->id)->get(),
            'examTakerId' => null,
        ];
    }

    /**
     * The data (delta and html) the nth question viewer on the page gets, decoded from its
     * JSON.parse('...') expression (Illuminate\Support\Js).
     *
     * @return array{delta: array{ops: array<int, mixed>}|null, html: string|null}
     */
    private function viewerData(string $html, int $nth): array
    {
        $parts = explode('source: JSON.parse(', $html);
        $this->assertArrayHasKey($nth, $parts, "Question viewer {$nth} not found.");
        $this->assertSame(1, preg_match("#^'([^']*)'\)#", $parts[$nth], $match));

        return json_decode(json_decode('"'.$match[1].'"', flags: JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * In order: a plain multiple-choice question, a multiple-choice question whose text is only in
     * question_delta (with a formula), a rich-text essay with a formula, and a plain-HTML essay.
     */
    private function createQuestions(): void
    {
        $this->createMultipleChoiceQuestion('Jika 2x + 3 = 11, berapakah nilai x?', ['4', '7', '3', '5,5']);
        $this->createMultipleChoiceQuestion('', ['12', '7', '3/4', '1'], [
            'is_rich_text' => true,
            'question_delta' => ['ops' => [
                ['insert' => 'Nilai x yang memenuhi '],
                ['insert' => ['formula' => '\frac{x}{4} = 3']],
                ['insert' => " adalah ...\n"],
            ]],
        ]);
        Question::factory()->essay()->for($this->exam)->create([
            'teacher_id' => $this->teacher->id,
            'weight' => 4,
            'question' => '<p>Faktorkan <span class="ql-formula" data-value="x^2 - 9">x²−9</span> dan jelaskan langkahnya.</p>',
            'is_rich_text' => true,
            'question_delta' => ['ops' => [
                ['insert' => 'Faktorkan '],
                ['insert' => ['formula' => 'x^2 - 9']],
                ['insert' => " dan jelaskan langkahnya.\n"],
            ]],
            'ref_answer' => 'x^2 - 9 = (x - 3)(x + 3) karena selisih dua kuadrat.',
        ]);
        Question::factory()->essay()->for($this->exam)->create([
            'teacher_id' => $this->teacher->id,
            'weight' => 4,
            'question' => '<p>Tuliskan <strong>dua</strong> contoh persamaan linear satu variabel.</p>',
            'is_rich_text' => false,
            'question_delta' => null,
            'ref_answer' => '2x + 1 = 5 dan 3x - 4 = 8.',
        ]);
    }

    /**
     * A multiple-choice question of weight 2 whose four options (labels 1 to 4, the first one
     * correct) get the given texts.
     *
     * @param  array<int, string>  $options
     * @param  array<string, mixed>  $attributes
     */
    private function createMultipleChoiceQuestion(string $text, array $options, array $attributes = []): Question
    {
        $question = Question::factory()->multipleChoice()->for($this->exam)->create([
            'teacher_id' => $this->teacher->id,
            'weight' => 2,
            'question' => $text,
            ...$attributes,
        ]);

        foreach ($question->options()->orderBy('label')->get() as $index => $option) {
            $option->update(['option' => $options[$index]]);
        }

        return $question;
    }

    /**
     * A sent attempt answering every question: the two multiple-choice labels given (scored 2 when
     * right, 0 when wrong), both essays with the same text and the given essay scores; a grade
     * when one is given.
     *
     * @param  array{0: string, 1: string}  $choices
     * @param  array{0: float|int|null, 1: float|int|null}  $essayScores
     */
    private function createAttempt(string $name, string $nis, array $choices, array $essayScores, ?float $grade = null): ExamTaker
    {
        $student = Student::factory()
            ->for(User::factory()->state(['name' => $name]))
            ->for($this->classroom)
            ->create(['name' => $name, 'nis' => $nis]);
        $attempt = ExamTakerFactory::new()->for($this->assignment)->for($student)->finished()->create();

        $questions = $this->exam->questions()->orderBy('id')->get();
        foreach ($questions->where('type', 'multiple_choice')->values() as $index => $question) {
            Answer::factory()->for($attempt)->for($question)->create([
                'answer' => $choices[$index],
                'marked' => false,
                'score' => $choices[$index] === (string) $question->ref_answer ? 2 : 0,
            ]);
        }
        foreach ($questions->where('type', 'essay')->values() as $index => $question) {
            Answer::factory()->for($attempt)->for($question)->create([
                'answer' => 'Kedua ruas dikurangi 3x lalu ditambah 7, jadi 2x = 16 dan x = 8.',
                'marked' => false,
                'score' => $essayScores[$index],
            ]);
        }

        if ($grade !== null) {
            Grade::factory()->for($attempt)->create(['exam_score' => $grade]);
        }

        return $attempt;
    }

    private function assertStaffLayout(string $html): void
    {
        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('<title>Koreksi Ulangan Harian: Persamaan Linear Satu Variabel - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu guru"', $html);
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net'] as $cdn) {
            $this->assertStringNotContainsString($cdn, $html);
        }
    }
}
