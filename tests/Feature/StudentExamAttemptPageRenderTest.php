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
use Illuminate\Support\Js;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The exam attempt page (route exam-attempt) on components/layouts/exam: unanswered, answered,
 * flagged and time nearly up; each answer type, each submit state and a failed save (T020).
 * Writes each page for html-shot when a production build exists; a state the script reaches
 * only after a request is written by starting the page's Alpine data in that state.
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
        foreach (['Previous', 'Next', 'Duration', 'Submit', 'Marked Question', 'Question List', 'Dari 4 Soal', 'Disubmit'] as $english) {
            $this->assertStringNotContainsString('>'.$english, $html);
            $this->assertStringNotContainsString('"'.$english.'"', $html);
            $this->assertStringNotContainsString(' '.$english, strip_tags($html));
        }
        $this->assertStringNotContainsString('x-if="submit_form"', $html);

        $this->assertStringContainsString('x-data="examAttempt(JSON.parse(', $html);
        // Js::from writes every quote of the config as the JSON escape backslash-u0022.
        $jsonQuote = chr(92).'u0022';
        foreach (['questions', 'answers', 'exam_taker_id', 'exam_taker_status', 'student_id', 'startAt', 'duration', 'serverNow', 'submitRedirectUrl'] as $configKey) {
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
     * Multiple choice: real radios in labels (x-ui.exam.option) in a radiogroup named by the
     * heading and the question, locked while the exam is sent, and a named "Hapus pilihan" button.
     */
    public function test_a_multiple_choice_question_uses_real_radios_in_a_named_radiogroup(): void
    {
        $attempt = $this->startAttempt(minutesAgo: 30);
        $this->saveAnswer($attempt, 0, '2');

        $response = $this->attemptPage($attempt);

        $html = $this->decodedHtml($response);
        $this->assertMatchesRegularExpression('#role="radiogroup" aria-labelledby="soal-judul soal-teks"#', $html);
        $this->assertMatchesRegularExpression('#<label[^>]*>\s*<input[^>]*type="radio"[^>]*x-bind:name="\'jawaban-\' \+ currentQuestion\.id"[^>]*x-model="currentAnswer\.answer"#s', $html);
        $this->assertStringContainsString('x-bind:disabled="submit_status === \'submitting\' || submit_type === \'success\'"', $html);
        $this->assertMatchesRegularExpression('#<button type="button"[^>]*x-on:click="currentAnswer\.answer = null"[^>]*>.*?Hapus pilihan#s', $html);
        $this->assertMatchesRegularExpression('#<button type="button"[^>]*x-on:click="markQuestion\(\)"[^>]*>.*?Tandai soal#s', $html);
        $this->assertDoesNotMatchRegularExpression('#<a\s[^>]*>(?:(?!</a>).)*<button#s', $html);
        $this->writePage('exam-attempt-multiple-choice', $response);
    }

    /**
     * Essay: the textarea has a visible label and a word count it is described by; the page is
     * written with the essay (question 4) open.
     */
    public function test_an_essay_question_has_a_labelled_textarea(): void
    {
        $attempt = $this->startAttempt(minutesAgo: 30);
        $this->saveAnswer($attempt, 3, 'Gaya gesek arahnya berlawanan dengan arah gerak benda, sehingga benda melambat.');

        $response = $this->attemptPage($attempt);

        $html = $this->decodedHtml($response);
        $this->assertMatchesRegularExpression('#<label[^>]*for="jawaban-esai"[^>]*>\s*Jawaban esai#', $html);
        $this->assertMatchesRegularExpression('#<textarea[^>]*id="jawaban-esai"[^>]*aria-describedby="jawaban-esai-catatan"|<textarea[^>]*aria-describedby="jawaban-esai-catatan"[^>]*id="jawaban-esai"#', $html);
        $this->assertStringContainsString('x-model="currentAnswer.answer"', $this->element($html, '#<textarea[^>]*>#'));
        $this->assertStringContainsString('id="jawaban-esai-catatan"', $html);
        $this->assertStringContainsString("+ ' kata'", $html);
        $this->writePage('exam-attempt-essay', $this->withAlpineState($response, ['currentIndex' => 3]));
    }

    /**
     * The automatic send at zero (tick() calls submit(submitRedirectUrl)) goes to the exam list
     * after success, so the config the page gives the script holds that URL.
     */
    public function test_the_config_gives_the_automatic_send_the_exam_list_to_go_to(): void
    {
        $response = $this->attemptPage($this->startAttempt(minutesAgo: 30));

        $this->assertSame(1, preg_match("#x-data=\"examAttempt\\(JSON\\.parse\\('([^']*)'\\)\\)\"#", $this->decodedHtml($response), $match));
        $config = json_decode(json_decode('"'.$match[1].'"'), true);

        $this->assertSame(route('student.exams.index'), $config['submitRedirectUrl']);
    }

    /**
     * Idle and the confirm dialog: "Selesai & Kirim" opens x-ui.confirm (alertdialog, focus
     * trap, not closable while the send is pending) whose button runs submit() with the exam list.
     */
    public function test_the_submit_dialog_is_a_confirm_that_runs_submit(): void
    {
        $response = $this->attemptPage($this->startAttempt(minutesAgo: 30));

        $html = $this->decodedHtml($response);
        $this->assertMatchesRegularExpression('#<div[^>]*data-state="idle"[^>]*x-show="! \[\'times_up\', \'submitting\', \'success\', \'failed\'\]\.includes\(submit_type\)"#', $html);
        $this->assertStringContainsString('x-on:click="submit_form = true; submit_type = \'manual\'; $dispatch(\'open-modal\', \'kirim-ujian\')"', $html);

        $dialog = $this->element($html, '#<div\s+role="alertdialog"[^>]*>#');
        $this->assertStringContainsString('aria-modal="true"', $dialog);
        $this->assertStringContainsString('x-trap.inert.noscroll="open"', $dialog);
        $this->assertStringContainsString('aria-labelledby="kirim-ujian-judul"', $dialog);
        $response->assertSee('<h2 id="kirim-ujian-judul" class="m-0 text-xl font-bold leading-tight [font-stretch:85%]">Akhiri ujian sekarang?</h2>', false);
        $response->assertSee('Jawaban tidak bisa diubah setelah dikirim.');
        $response->assertSee('Ya, kirim');
        $response->assertSee('Mengirim jawaban...');
        $this->assertStringContainsString('submit(\''.str_replace('/', '\\/', route('student.exams.index')).'\')', $html);
        // Closing without sending resets the state; the time running out while it is open (submit_type leaves 'manual' without the locked confirm click) closes it.
        $this->assertStringContainsString('x-effect="if (! open && submit_type === \'manual\') { submit_form = false; submit_type = \'\' } if (open && ! closeLocked && submit_type !== \'manual\') close()"', $html);
        $this->writePage('exam-attempt-submit-confirm', $this->withAlpineState($response, ['submit_form' => true, 'submit_type' => 'manual'], openDialog: 'kirim-ujian'));
    }

    /**
     * Each submit state after the dialog: times up, submitting, success (with the redirect
     * count) and failed (with a retry). Each is in the markup, shown by submit_type, with its
     * words, and is written in that state.
     *
     * @return array<string, array{0: string, 1: string, 2: list<string>}>
     */
    public static function submitStates(): array
    {
        return [
            'times up' => ['times_up', 'times-up', ['Waktu habis.', 'Kirim sekarang']],
            'submitting' => ['submitting', 'submitting', ['Mengirim jawaban...', 'Jangan tutup atau muat ulang halaman ini.']],
            'success' => ['success', 'success', ['Jawaban terkirim.', '<span x-text="redirect_time">5</span> detik.', 'Ke daftar ujian']],
            'failed' => ['failed', 'failed', ['Jawaban belum terkirim.', 'Coba kirim lagi']],
        ];
    }

    /**
     * @param  list<string>  $texts
     */
    #[DataProvider('submitStates')]
    public function test_each_submit_state_is_in_the_page_and_shown_by_submit_type(string $submitType, string $state, array $texts): void
    {
        $response = $this->attemptPage($this->startAttempt(minutesAgo: 30));

        $html = $this->decodedHtml($response);
        $box = $this->element($html, '#<div[^>]*data-state="'.$state.'"[^>]*>#');
        $this->assertStringContainsString('x-show="submit_type === \''.$submitType.'\'"', $box);
        $this->assertStringContainsString('style="display: none;"', $box);
        foreach ($texts as $text) {
            $this->assertStringContainsString($text, $html);
        }
        if (in_array($state, ['times-up', 'failed'], true)) {
            $this->assertSame(1, preg_match('#data-state="'.$state.'".*?<div\s+role="alert"#s', $html));
        }

        $state = ['submit_form' => true, 'submit_type' => $submitType] + ($submitType === 'submitting' ? ['submit_status' => 'submitting'] : []);
        $this->writePage('exam-attempt-submit-'.str_replace('_', '-', $submitType), $this->withAlpineState($response, $state));
    }

    /**
     * A failed save: the badge in the bar turns to its error state (words and icon) with a
     * "Simpan sekarang" button that saves again; a session that ended shows an alert with a
     * link to log in again in a new tab.
     */
    public function test_a_failed_save_shows_the_error_badge_with_a_retry(): void
    {
        $response = $this->attemptPage($this->startAttempt(minutesAgo: 30));

        $html = $this->decodedHtml($response);
        $badge = $this->element($html, '#<span role="status"[^>]*data-state="saved"[^>]*>#');
        $this->assertStringContainsString('x-bind:data-state="saveBadgeState"', $badge);
        $this->assertStringContainsString('x-show="! (sessionExpired || saveState === \'expired\')"', $badge);
        $response->assertSee('Tersimpan otomatis');
        $response->assertSee('Menyimpan...');
        $response->assertSee('Gagal menyimpan, dicoba lagi');
        // Both buttons retry now through retrySave(), which starts the retry delays over.
        $this->assertSame(2, preg_match_all('#<button type="button"[^>]*x-on:click="retrySave\(\)"[^>]*>.*?Simpan sekarang#s', $html));
        $this->assertStringNotContainsString('x-on:click="autoSave()"', $html);
        $this->assertStringContainsString('x-show="saveState === \'error\' && ! sessionExpired"', $html);

        $this->writePage('exam-attempt-save-failed', $this->withAlpineState($response, ['saveState' => 'error']));
    }

    /**
     * Session expired: the alert says the latest answers are not on the server and links to the
     * login page in a new tab, with a save button for when the student is back.
     */
    public function test_an_expired_session_asks_to_log_in_again_in_a_new_tab(): void
    {
        $response = $this->attemptPage($this->startAttempt(minutesAgo: 30));

        $html = $this->decodedHtml($response);
        $alert = $this->element($html, '#<div[^>]*data-session-expired[^>]*>#');
        // A save or the send that got 401 or 419: saveState 'expired' or sessionExpired (the send leaves saveState as it was).
        $this->assertStringContainsString('x-show="sessionExpired || saveState === \'expired\'"', $alert);
        $response->assertSee('Sesi masuk sudah berakhir.');
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(route('login'), '#').'"[^>]*target="_blank"[^>]*rel="noopener"[^>]*>.*?Masuk lagi di tab baru#s', $html);

        $this->writePage('exam-attempt-session-expired', $this->withAlpineState($response, ['saveState' => 'expired']));
    }

    /**
     * The unused Livewire attempt page (route exams.attempt, removed in T031) is gone: its URL
     * answers 404 to a signed-in student, while the same attempt still opens on the live page.
     */
    public function test_the_removed_livewire_attempt_url_returns_not_found(): void
    {
        $attempt = $this->startAttempt(minutesAgo: 10);

        $this->assertFalse(app('router')->has('exams.attempt'));

        $this->actingAs($this->student->user)
            ->get('/student/exams/attempt/'.$attempt->id)
            ->assertNotFound();

        $this->attemptPage($attempt);
    }

    /**
     * The page with its Alpine data started in a given state (merged over examAttempt(...)
     * before Alpine makes it reactive), and optionally a dialog opened after Alpine starts.
     * Only for the written screenshot pages; the response itself is not changed.
     *
     * @param  array<string, mixed>  $state
     */
    private function withAlpineState(TestResponse $response, array $state, ?string $openDialog = null): TestResponse
    {
        $html = preg_replace(
            '#x-data="examAttempt\(([^"]*)\)"#',
            'x-data="Object.assign(examAttempt($1), '.e(Js::from($state)).')"',
            $response->getContent(),
            1,
            $count,
        );
        $this->assertSame(1, $count);

        if ($openDialog !== null) {
            $html = str_replace('</body>', '<script>document.addEventListener(\'alpine:initialized\', () => setTimeout(() => '
                .'window.dispatchEvent(new CustomEvent(\'open-modal\', { detail: '.Js::from($openDialog).' }))))</script></body>', $html);
        }

        return TestResponse::fromBaseResponse((clone $response->baseResponse)->setContent($html));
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
     * The page with entities decoded, so assertions on Alpine expressions read the same whether
     * Blade escaped a quote in an attribute or not.
     */
    private function decodedHtml(TestResponse $response): string
    {
        return html_entity_decode($response->getContent(), ENT_QUOTES | ENT_HTML5);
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
