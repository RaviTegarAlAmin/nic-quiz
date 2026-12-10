<?php

namespace Tests\Feature;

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
use App\Services\Grade\OpenAIEmbeddingService;
use Database\Factories\ExamTakerFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\Constraints\SeeInOrder;
use Livewire\Livewire;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The grades page of one exam (route teacher.exams.grade.index, T037 part A) on the staff layout
 * as a teacher: no assignment, the class list, a class with attempts to correct, a class whose
 * attempts are all corrected and a class with no attempt; the Livewire action that scores the
 * class (correction) still saving the scores. With a production build it writes each state for
 * html-shot (docs/ui/pages/teacher-exam-grades-<state>-<width>.png).
 */
class TeacherGradeIndexPageTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private const TEACHER_NAME = 'Budi Santoso, S.Pd.';

    private const EXAM_TITLE = 'Ulangan Harian: Persamaan Linear Satu Variabel';

    private Teacher $teacher;

    private Exam $exam;

    private int $lastNis = 2324080;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();

        $this->teacher = Teacher::factory()
            ->for(User::factory()->state(['name' => self::TEACHER_NAME, 'email' => 'budi.santoso@example.test']))
            ->create(['name' => self::TEACHER_NAME]);
        $this->exam = Exam::factory()
            ->for($this->teacher)
            ->for(Course::factory()->create(['name' => 'Matematika', 'code' => 'MTK']))
            ->create(['title' => self::EXAM_TITLE]);

        foreach (['Jika 2x + 3 = 11, berapakah nilai x?', 'Bentuk sederhana dari 3(x - 2) + 4 adalah ...', 'Nilai x yang memenuhi x/4 = 3 adalah ...'] as $text) {
            Question::factory()->multipleChoice()->for($this->exam)->create([
                'teacher_id' => $this->teacher->id,
                'weight' => 2,
                'question' => $text,
            ]);
        }
    }

    public function test_the_page_renders_with_no_assignment(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('teacher.exams.grade.index', $this->exam));

        $response->assertOk();
        $response->assertSee('<html lang="id">', false);
        $response->assertSee('<title>Penilaian Ujian - NIC-Quiz</title>', false);
        $response->assertSee('aria-label="Menu guru"', false);
        $response->assertSeeInOrder(['Daftar ujian', 'Penilaian '.self::EXAM_TITLE, 'Belum ditugaskan ke kelas mana pun.']);
        $response->assertSee('Belum ada kelas yang mengerjakan ujian ini');
        $response->assertDontSee('Daftar Kelas');
        $response->assertDontSee('wire:click="changeCurrentAssignment', false);
        $response->assertDontSee('wire:click="correction', false);
        $this->assertSame(['Ujian'], $this->currentMenuItems($response->getContent()));
        $this->assertHasNoOldParts($response->getContent());
        $this->writePage('teacher-exam-grades-empty', $response);
    }

    public function test_the_page_renders_the_classes_and_a_class_with_attempts_to_correct(): void
    {
        [$finished, $ongoing] = $this->createAssignments();
        $attempts = $this->createAttempts($finished, [
            'Rina Aulia Putri' => ['answers' => ['1', '3', null], 'sent' => true, 'score' => null],
            'Ahmad Rizki Pratama' => ['answers' => ['1', '1', '1'], 'sent' => true, 'score' => 100],
            'Bunga Citra Lestari' => ['answers' => ['3', '1', '3'], 'sent' => true, 'score' => 33.33],
            'Dimas Saputra' => ['answers' => [null, null, null], 'sent' => false, 'score' => null],
        ]);

        $response = $this->actingAs($this->teacher->user)->get(route('teacher.exams.grade.index', $this->exam));

        $response->assertOk();
        $response->assertSeeInOrder(['Penilaian '.self::EXAM_TITLE, '2 kelas · pilih satu untuk melihat peserta dan nilainya.', 'Daftar Kelas']);
        $response->assertSeeInOrder(['Kelas 8.2', 'Selesai', '90 menit', '4 peserta', 'Kelas 8.1', 'Berjalan', '0 peserta']);
        $response->assertSee('wire:click="changeCurrentAssignment('.$finished->id.')"', false);
        $response->assertSee('wire:click="changeCurrentAssignment('.$ongoing->id.')"', false);
        $this->assertSame(2, substr_count($response->getContent(), 'aria-pressed="false"'));
        $response->assertSee('Pilih satu kelas');
        $response->assertDontSee('Rina Aulia Putri');
        $this->assertSame(['Ujian'], $this->currentMenuItems($response->getContent()));
        $this->assertHasNoOldParts($response->getContent());
        $this->writePage('teacher-exam-grades', $response);

        $component = Livewire::actingAs($this->teacher->user)
            ->test(TeacherGradeIndex::class, ['exam' => $this->exam])
            ->call('changeCurrentAssignment', $finished->id)
            ->assertSet('currentAssignment.id', $finished->id)
            ->assertSee('wire:click="correction('.$finished->id.')"', false);
        $html = $component->html();

        $this->assertSame(1, substr_count($html, 'aria-pressed="true"'));
        $this->assertHtmlSeesInOrder($html, ['Kelas 8.2', 'Peserta', 'Sudah dinilai', 'Belum dinilai', 'Peserta Ujian', 'Nilai Ujian']);
        $this->assertHtmlSeesInOrder($html, ['Ahmad Rizki Pratama', '3 dari 3', 'Selesai', '100,0', 'Koreksi']);
        $this->assertHtmlSeesInOrder($html, ['Bunga Citra Lestari', '3 dari 3', 'Selesai', '33,3', 'jauh di bawah KKM 75']);
        $this->assertHtmlSeesInOrder($html, ['Dimas Saputra', '0 dari 3', 'Tidak dikirim', 'belum dinilai']);
        $this->assertHtmlSeesInOrder($html, ['Rina Aulia Putri', 'NIS', '2 dari 3', 'Selesai', 'belum dinilai']);
        $this->assertMatchesRegularExpression('#<div[^>]*>\s*<span class="[^"]*row-span-2[^"]*">2</span>\s*<span[^>]*>Sudah dinilai</span>#', $html);
        $this->assertMatchesRegularExpression('#<div[^>]*>\s*<span class="[^"]*row-span-2[^"]*">2</span>\s*<span[^>]*>Belum dinilai</span>#', $html);
        $this->assertStringContainsString(
            'href="'.e(route('teacher.exams.grade.correction', [$this->exam, $finished]).'?examTakerId='.$attempts['Rina Aulia Putri']->id).'"',
            $html,
        );
        $this->assertStringContainsString('Koreksi<span class="sr-only"> jawaban Rina Aulia Putri</span>', $html);
        $this->assertStringNotContainsString('id: '.$attempts['Rina Aulia Putri']->student_id, $html);

        $this->writeChosenState('teacher-exam-grades-to-correct', $component->html());
    }

    public function test_a_class_whose_attempts_are_all_corrected(): void
    {
        [$finished] = $this->createAssignments();
        $this->createAttempts($finished, [
            'Rina Aulia Putri' => ['answers' => ['1', '1', '3'], 'sent' => true, 'score' => 66.67],
            'Ahmad Rizki Pratama' => ['answers' => ['1', '1', '1'], 'sent' => true, 'score' => 100],
            'Bunga Citra Lestari' => ['answers' => ['3', '3', '3'], 'sent' => true, 'score' => 0],
        ]);

        $component = Livewire::actingAs($this->teacher->user)
            ->test(TeacherGradeIndex::class, ['exam' => $this->exam])
            ->call('changeCurrentAssignment', $finished->id);
        $html = $component->html();

        $this->assertMatchesRegularExpression('#<span class="[^"]*row-span-2[^"]*">3</span>\s*<span[^>]*>Sudah dinilai</span>#', $html);
        $this->assertMatchesRegularExpression('#<span class="[^"]*row-span-2[^"]*">0</span>\s*<span[^>]*>Belum dinilai</span>#', $html);
        $this->assertHtmlSeesInOrder($html, ['Rina Aulia Putri', '66,7', 'di bawah KKM 75', 'Ahmad Rizki Pratama', '100,0', 'Bunga Citra Lestari', '0,0']);
        $this->assertStringNotContainsString('belum dinilai', $html);
        $this->assertStringNotContainsString('Tidak dikirim', $html);

        $this->writeChosenState('teacher-exam-grades-corrected', $html);
    }

    public function test_a_chosen_class_with_no_attempt_says_so(): void
    {
        [, $ongoing] = $this->createAssignments();

        $html = Livewire::actingAs($this->teacher->user)
            ->test(TeacherGradeIndex::class, ['exam' => $this->exam])
            ->call('changeCurrentAssignment', $ongoing->id)
            ->html();

        $this->assertStringContainsString('Belum ada siswa kelas 8.1 yang mengerjakan ujian ini.', $html);
        $this->assertMatchesRegularExpression('#<span class="[^"]*row-span-2[^"]*">0</span>\s*<span[^>]*>Peserta</span>#', $html);

        $this->writeChosenState('teacher-exam-grades-no-attempt', $html);
    }

    /**
     * The existing action behind "Nilai Ujian" (correction) still scores the chosen class and
     * saves each answer's score and each attempt's grade. Multiple-choice only, so the essay
     * scoring service (OpenAI) is never called.
     */
    public function test_scoring_the_class_still_saves_the_scores(): void
    {
        $this->mock(OpenAIEmbeddingService::class)->shouldNotReceive('embedding');
        [$finished] = $this->createAssignments();
        $attempts = $this->createAttempts($finished, [
            'Rina Aulia Putri' => ['answers' => ['1', '1', '3'], 'sent' => true, 'score' => null],
            'Ahmad Rizki Pratama' => ['answers' => ['1', '1', '1'], 'sent' => true, 'score' => null],
        ]);

        $component = Livewire::actingAs($this->teacher->user)
            ->test(TeacherGradeIndex::class, ['exam' => $this->exam])
            ->call('changeCurrentAssignment', $finished->id)
            ->call('correction', $finished->id)
            ->assertHasNoErrors()
            ->assertDispatched('data-changed');

        $this->assertDatabaseHas('grades', ['exam_taker_id' => $attempts['Rina Aulia Putri']->id, 'exam_score' => 66.67]);
        $this->assertDatabaseHas('grades', ['exam_taker_id' => $attempts['Ahmad Rizki Pratama']->id, 'exam_score' => 100]);
        $this->assertSame([2.0, 2.0, 0.0], $attempts['Rina Aulia Putri']->answers()->orderBy('question_id')->pluck('score')->map(fn ($score): float => (float) $score)->all());

        $component->dispatch('data-changed');
        $this->assertHtmlSeesInOrder($component->html(), ['Rina Aulia Putri', '66,7', 'Ahmad Rizki Pratama', '100,0']);
        $this->assertStringNotContainsString('belum dinilai', $component->html());
    }

    /**
     * Rule 10: a student on the grades route gets what it gets today, a 403.
     */
    public function test_a_student_on_the_grades_route_gets_what_it_gets_today(): void
    {
        $student = Student::factory()->for(User::factory())->for(Classroom::factory()->create(['grade' => '8']))->create();

        $this->actingAs($student->user)->get(route('teacher.exams.grade.index', $this->exam))->assertForbidden();
    }

    /**
     * The exam assigned to 8.2 (finished) and 8.1 (ongoing), both taught by the teacher.
     *
     * @return array{0: ExamAssignment, 1: ExamAssignment}
     */
    private function createAssignments(): array
    {
        $assignments = [];
        foreach (['8.2' => ExamAssignment::factory()->finished()->published(), '8.1' => ExamAssignment::factory()->ongoing()->published()] as $className => $factory) {
            $teaching = Teaching::factory()
                ->for($this->teacher)
                ->for($this->exam->course)
                ->for(Classroom::factory()->create(['name' => $className, 'grade' => '8']))
                ->create();
            $assignments[] = $factory->for($this->exam)->for($teaching)->create(['duration' => 90]);
        }

        return $assignments;
    }

    /**
     * One attempt per student of the assignment's class: the answers to the three questions in
     * order (null: not answered; '1' is correct), whether it was sent, and its grade (null: none).
     *
     * @param  array<string, array{answers: list<?string>, sent: bool, score: int|float|null}>  $attempts
     * @return array<string, ExamTaker>
     */
    private function createAttempts(ExamAssignment $assignment, array $attempts): array
    {
        $questions = $this->exam->questions()->orderBy('id')->get();
        $created = [];

        foreach ($attempts as $name => $attempt) {
            $student = Student::factory()
                ->for(User::factory()->state(['name' => $name]))
                ->for($assignment->teaching->classroom)
                ->create(['name' => $name, 'nis' => (string) ++$this->lastNis]);
            $factory = ExamTakerFactory::new()->for($assignment)->for($student);
            $examTaker = ($attempt['sent'] ? $factory->finished() : $factory->state([
                'start_at' => now()->subDays(3)->subHours(2),
                'last_active_at' => now()->subDays(3)->subHour(),
            ]))->create();

            foreach ($questions as $index => $question) {
                Answer::factory()->for($examTaker)->for($question)->create([
                    'answer' => $attempt['answers'][$index],
                    'marked' => false,
                    'score' => null,
                ]);
            }

            if ($attempt['score'] !== null) {
                Grade::factory()->for($examTaker)->create(['exam_score' => $attempt['score']]);
            }

            $created[$name] = $examTaker;
        }

        return $created;
    }

    /**
     * Write the page with a class chosen: the component's HTML after the action, in the staff
     * layout, served from a route named under teacher.exams so the menu marks "Ujian". The HTML
     * after an action carries a wire:id but no snapshot, which Livewire's script rejects; the
     * shot is static, so the wire:id is dropped.
     */
    private function writeChosenState(string $name, string $componentHtml): void
    {
        $componentHtml = preg_replace('/\swire:id="[^"]*"/', '', $componentHtml, 1);

        Route::middleware('web')->get('/_penilaian/'.$name, fn (): string => Blade::render(
            '<x-layouts.staff title="Penilaian Ujian">{!! $componentHtml !!}</x-layouts.staff>',
            ['componentHtml' => $componentHtml],
        ))->name('teacher.exams.grade.'.$name);

        $response = $this->actingAs($this->teacher->user)->get('/_penilaian/'.$name);

        $response->assertOk();
        $this->assertSame(['Ujian'], $this->currentMenuItems($response->getContent()));
        $this->assertHasNoOldParts($response->getContent());
        $this->writePage($name, $response);
    }

    /**
     * The visible text of every menu link marked aria-current="page".
     *
     * @return list<string>
     */
    private function currentMenuItems(string $html): array
    {
        preg_match_all('#<a\b[^>]*aria-current="page"[^>]*>(.*?)</a>#s', $html, $matches);

        return array_map(fn (string $inner): string => trim(strip_tags($inner)), $matches[1]);
    }

    /**
     * The values, HTML-escaped, appear in the given order in the HTML.
     *
     * @param  list<string>  $values
     */
    private function assertHtmlSeesInOrder(string $html, array $values): void
    {
        $this->assertThat(array_map(e(...), $values), new SeeInOrder($html));
    }

    private function assertHasNoOldParts(string $html): void
    {
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net', 'Info Penugasan', 'Pilih Penugasan', 'Memuat Tabel', 'Loading...'] as $needle) {
            $this->assertStringNotContainsString($needle, $html);
        }
    }
}
