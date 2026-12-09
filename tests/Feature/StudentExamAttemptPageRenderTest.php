<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamTaker;
use App\Models\Question;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teaching;
use App\Models\User;
use Database\Factories\ExamTakerFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The exam attempt page (route exam-attempt) on components/layouts/exam: unanswered, answered,
 * flagged and time nearly up. Writes each page for html-shot when a production build exists.
 */
class StudentExamAttemptPageRenderTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private Student $student;

    private ExamAssignment $assignment;

    /**
     * @var Collection<int, Question>
     */
    private Collection $questions;

    protected function setUp(): void
    {
        parent::setUp();

        // start_at is stored to the second; a frozen whole second keeps the remaining time exact.
        $this->freezeSecond();

        $this->setUpStandalonePages();

        $this->createStudentWithOngoingExam();
    }

    /**
     * Unanswered: no answer saved, 25 of 90 minutes used. The page is on the exam layout with no
     * CDN, Indonesian labels only (F-11), the timer from server time (F-6) and the counter at 0.
     */
    public function test_an_unanswered_attempt_renders_on_the_exam_layout(): void
    {
        $response = $this->attemptPage($this->startAttempt(minutesAgo: 25));

        $html = $response->getContent();
        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('<title>Ulangan Harian IPA: Bab 3 Gaya dan Gerak - NIC-Quiz</title>', $html);
        $this->assertMatchesRegularExpression('#<a href="\#konten"\s+class="sr-only focus:not-sr-only[^"]*">\s*Lewati ke konten utama#', $html);
        $this->assertStringContainsString('<main id="konten" tabindex="-1"', $html);
        $this->assertStringNotContainsString('aria-label="Menu siswa"', $html);
        foreach (['cdn.jsdelivr.net', 'fonts.bunny.net', 'unpkg.com', '<style src='] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $html);
        }
        // The submit dialog (components/exam-attempt/submit/*) is rebuilt by T020 part B.
        $pageWithoutSubmitDialog = strstr($html, 'x-if="submit_form"', true);
        $this->assertNotFalse($pageWithoutSubmitDialog);
        foreach (['Previous', 'Next', 'Duration', 'Submit', 'Marked Question', 'Question List', 'Dari 4 Soal'] as $english) {
            $this->assertStringNotContainsString('>'.$english, $pageWithoutSubmitDialog);
            $this->assertStringNotContainsString('"'.$english.'"', $pageWithoutSubmitDialog);
        }

        $this->assertStringContainsString('x-data="examAttempt(JSON.parse(', $html);
        // Js::from writes every quote of the config as the JSON escape backslash-u0022.
        $jsonQuote = chr(92).'u0022';
        foreach (['questions', 'answers', 'exam_taker_id', 'exam_taker_status', 'student_id', 'startAt', 'duration', 'serverNow'] as $configKey) {
            $this->assertStringContainsString($jsonQuote.$configKey.$jsonQuote.':', $html);
        }

        $timer = $this->element($html, '#<section[^>]*id="waktu"[^>]*>#');
        $this->assertDoesNotMatchRegularExpression('#\sdata-low[\s=>]#', $timer);
        $this->assertStringContainsString('x-bind:data-low=', $timer);
        $response->assertSee('01:05:00');
        $response->assertSee('90 menit');
        $response->assertSee('Pertanyaan <span x-text="currentIndex + 1">1</span>', false);
        $response->assertSee('dari 4');
        $response->assertSee('Kembali');
        $response->assertSee('Lanjut');
        $response->assertSee('Selesai &amp; Kirim', false);

        $response->assertSee('0 dari 4 soal terjawab');
        $response->assertSee('4 soal belum dijawab.');
        $response->assertSee('aria-label="Soal 1, belum dijawab, sedang dibuka"', false);
        $response->assertSee('aria-label="Soal 4, belum dijawab"', false);
        $this->assertSame(4, substr_count($html, 'x-on:click.prevent="goToQuestion('));
        $this->assertDoesNotMatchRegularExpression('#data-qn[^>]*\sdata-answered[\s>]#', $html);
        $this->writePage('exam-attempt-unanswered', $response);
    }

    /**
     * Answered: two choices and an essay of only spaces. The essay does not count (F-9), so the
     * counter, the grid head and the legend say 2 of 4.
     */
    public function test_an_answered_attempt_counts_only_answers_with_content(): void
    {
        $attempt = $this->startAttempt(minutesAgo: 40);
        $this->saveAnswer($attempt, 0, '2');
        $this->saveAnswer($attempt, 1, '4');
        $this->saveAnswer($attempt, 3, "   \n ");

        $response = $this->attemptPage($attempt);

        $html = $response->getContent();
        $response->assertSee('2 dari 4 soal terjawab');
        $response->assertSee('2 soal belum dijawab.');
        $response->assertSee('2 dari 4 soal dijawab');
        $this->assertSame(2, preg_match_all('#data-qn[^>]*\sdata-answered[\s>]#', $html));
        $response->assertSee('aria-label="Soal 1, dijawab, sedang dibuka"', false);
        $response->assertSee('aria-label="Soal 4, belum dijawab"', false);
        $response->assertSee('x-text="(answeredCount) + \'/\' + ((answeredCount) + (unansweredCount))"', false);
        $response->assertSee('x-text="answeredCount + \' dari \' + questions.length + \' soal terjawab\'"', false);
        $this->writePage('exam-attempt-answered', $response);
    }

    /**
     * Flagged: the first question is flagged without an answer, the third answered and flagged.
     * The flag button is pressed and the grid marks both in its labels.
     */
    public function test_a_flagged_attempt_marks_the_flag_button_and_the_grid(): void
    {
        $attempt = $this->startAttempt(minutesAgo: 40);
        $this->saveAnswer($attempt, 0, null, marked: true);
        $this->saveAnswer($attempt, 2, '1', marked: true);

        $response = $this->attemptPage($attempt);

        $html = $response->getContent();
        $this->assertSame(2, preg_match_all('#data-qn[^>]*\sdata-flagged[\s>]#', $html));
        $response->assertSee('aria-label="Soal 1, belum dijawab, ditandai, sedang dibuka"', false);
        $response->assertSee('aria-label="Soal 3, dijawab, ditandai"', false);
        $this->assertMatchesRegularExpression('#<button type="button"\s+aria-pressed="true"[^>]*x-bind:aria-pressed="isFlagged\(currentQuestion\?\.id\)\.toString\(\)"#', $html);
        $response->assertSee('Tandai soal');
        $response->assertSee('1 dari 4 soal terjawab');
        $this->writePage('exam-attempt-flagged', $response);
    }

    /**
     * Time nearly up: 3 minutes left of 90. The rail timer and the bar timer are in their low
     * state when rendered, with the warning in words.
     */
    public function test_an_attempt_with_time_nearly_up_shows_the_warning_from_the_first_paint(): void
    {
        $response = $this->attemptPage($this->startAttempt(minutesAgo: 87));

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('#\sdata-low[\s=>]#', $this->element($html, '#<section[^>]*id="waktu"[^>]*>#'));
        $this->assertMatchesRegularExpression('#\sdata-low[\s=>]#', $this->element($html, '#<span[^>]*data-bar-timer[^>]*>#'));
        $response->assertSee('00:03:00');
        $response->assertSee('Waktu hampir habis. Periksa jawabanmu, lalu kirim.');
        $this->writePage('exam-attempt-time-nearly-up', $response);
    }

    /**
     * An attempt that started at `minutesAgo` minutes before now on the 90-minute exam.
     */
    private function startAttempt(int $minutesAgo): ExamTaker
    {
        return ExamTakerFactory::new()->for($this->assignment)->for($this->student)->create([
            'start_at' => now()->subMinutes($minutesAgo),
            'last_active_at' => now()->subMinute(),
        ]);
    }

    private function saveAnswer(ExamTaker $attempt, int $questionIndex, ?string $answer, bool $marked = false): void
    {
        Answer::factory()->for($attempt)->for($this->questions[$questionIndex])->create([
            'answer' => $answer,
            'marked' => $marked,
        ]);
    }

    private function attemptPage(ExamTaker $attempt): TestResponse
    {
        $response = $this->actingAs($this->student->user)->get(route('exam-attempt', ['examTakerId' => $attempt->id]));

        $response->assertOk();
        $response->assertSee('Ulangan Harian IPA: Bab 3 Gaya dan Gerak');

        return $response;
    }

    /**
     * The first match of an opening-tag pattern, failing the test when there is none.
     */
    private function element(string $html, string $pattern): string
    {
        $this->assertSame(1, preg_match($pattern, $html, $match), $pattern);

        return $match[0];
    }

    /**
     * Rina in class 8.2 with an ongoing 90-minute IPA exam of three multiple-choice questions
     * (options labelled 1 to 4) and one essay.
     */
    private function createStudentWithOngoingExam(): void
    {
        $teacher = Teacher::factory()->create(['name' => 'Sri Wahyuni, S.Pd.', 'gender' => 'Perempuan']);
        $classroom = Classroom::factory()->create(['name' => '8.2', 'grade' => '8', 'homeroom_teacher_id' => $teacher->id]);
        $user = User::factory()->create(['name' => 'Rina Aulia Putri']);
        $this->student = Student::factory()->for($user)->for($classroom)->create(['name' => 'Rina Aulia Putri', 'gender' => 'Perempuan']);

        $teaching = Teaching::factory()
            ->for(Course::factory()->create(['name' => 'IPA', 'code' => 'IPA']))
            ->for($teacher)
            ->for($classroom)
            ->create();

        $exam = Exam::factory()->create([
            'title' => 'Ulangan Harian IPA: Bab 3 Gaya dan Gerak',
            'teacher_id' => $teacher->id,
            'course_id' => $teaching->course_id,
        ]);
        Question::factory()->count(3)->multipleChoice()->for($exam)->create(['teacher_id' => $teacher->id, 'weight' => 2]);
        Question::factory()->essay()->for($exam)->create(['teacher_id' => $teacher->id, 'weight' => 4]);
        $this->questions = $exam->questions()->orderBy('id')->get();

        $this->assignment = ExamAssignment::factory()->ongoing()->published()->for($exam)->for($teaching)->create(['duration' => 90]);
    }
}
