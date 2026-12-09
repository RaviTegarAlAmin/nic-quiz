<?php

namespace Tests\Feature;

use App\Models\Admin;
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
use Database\Factories\ExamAssignmentFactory;
use Database\Factories\ExamTakerFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Renders every student page of docs/specs/m3-student-pages.md with factory data and, when a
 * production build exists, writes each page to storage/app/ui/pages/before/<page>.html for
 * html-shot (see docs/ui/README.md, "Pages").
 */
class StudentPageRenderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Where the rendered pages are written for html-shot (ignored by git). The pages before m3
     * were written to app/ui/pages/before by T014; their screenshots stay in docs/ui/pages/before.
     */
    public const OUTPUT_PATH = 'app/ui/pages';

    private bool $writesHtml = false;

    private User $user;

    private Student $student;

    /**
     * @var array{ongoing: ExamAssignment, on_hold: ExamAssignment, not_started: ExamAssignment, finished: ExamAssignment}
     */
    private array $assignments;

    private ExamTaker $ongoingAttempt;

    protected function setUp(): void
    {
        parent::setUp();

        // Livewire keeps "a component was rendered" in a static between tests; without this,
        // its script is injected into pages that have no Livewire component (the exam page).
        Livewire::flushState();

        $this->writesHtml = File::exists(public_path('build/manifest.json')) && ! File::exists(public_path('hot'));

        if ($this->writesHtml) {
            Vite::createAssetPathsUsing(fn (string $path): string => 'file://'.public_path($path));
        } else {
            $this->withoutVite();
        }

        $this->createStudentWithClassAndExams();
    }

    public function test_the_student_login_page_renders(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $this->assertGuestLayout($response);
        $response->assertSee('name="username"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('NIS atau NIP');
        $response->assertSee('action="'.route('login.store').'"', false);
        $response->assertSee('href="'.route('login.admin').'"', false);
        $this->writePage('login', $response);
    }

    public function test_the_admin_login_page_renders(): void
    {
        $response = $this->get(route('login.admin'));

        $response->assertOk();
        $this->assertGuestLayout($response);
        $response->assertSee('name="username"', false);
        $response->assertSee('Email admin');
        $response->assertSee('action="'.route('login.admin.store').'"', false);
        $response->assertSee('href="'.route('login').'"', false);
        $this->writePage('login-admin', $response);
    }

    /**
     * The error is one form-level alert, never at a field: the controller puts an unknown
     * account under "username" and a wrong password under "password", which would tell which
     * accounts exist.
     */
    public function test_a_failed_login_shows_one_form_level_error_and_none_at_the_fields(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), ['username' => '2324081', 'password' => 'salah'])
            ->assertRedirect(route('login'));

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('role="alert"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'Username atau password salah'));
        $response->assertDontSee('f-password-error', false);
        $response->assertDontSee('aria-invalid="true"', false);
        $this->writePage('login-error', $response);
    }

    public function test_a_failed_admin_login_for_an_unknown_account_shows_no_field_error(): void
    {
        $this->from(route('login.admin'))
            ->post(route('login.admin.store'), ['username' => 'tidak@ada.test', 'password' => 'salah'])
            ->assertRedirect(route('login.admin'));

        $response = $this->get(route('login.admin'));

        $response->assertOk();
        $response->assertSee('role="alert"', false);
        $response->assertSee('Username atau password salah');
        $response->assertDontSee('f-username-error', false);
        $response->assertDontSee('aria-invalid="true"', false);
    }

    /**
     * Many items: three active exams (ongoing, on hold, not started), three graded subjects and
     * one without a grade, five latest attempts out of six.
     */
    public function test_the_student_dashboard_renders_its_five_parts(): void
    {
        Livewire::withoutLazyLoading();

        $response = $this->actingAs($this->user)->get(route('student.dashboard'));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('<title>Dashboard - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu siswa"', $html);
        $response->assertSee('Halo, Rina');
        $response->assertSee('2 ujian sedang dibuka, 1 lagi dijadwalkan.');
        $response->assertSee('Bab 3 Gaya dan Gerak');
        $response->assertSee('Persamaan Linear Satu Variabel');
        $this->assertSame(3, substr_count($html, 'wire:key="ujian-aktif-'));
        $this->assertSame(3, substr_count($html, 'wire:key="rata-rata-'));
        $this->assertSame(5, substr_count($html, 'wire:key="nilai-terbaru-'));
        $response->assertSee('3 dari 3 ujian selesai sudah dinilai, KKM 75');
        $response->assertSee('Tertinggi 91,0 (IPA). Terendah 68,0 (Bahasa Indonesia).');
        $response->assertSee('1 mapel di bawah KKM');
        $response->assertDontSee('Sedang dikerjakan');
        $this->assertStringNotContainsString('h-64', $html);
        $this->writePage('student-dashboard', $response);
    }

    /**
     * Active exams follow the exam list: an unpublished assignment is left out of the list, the
     * greeting summary and the stat cards, and a submitted attempt shows "Selesai" instead of a
     * start button. An attempt without finished_at is "Belum selesai", never "Sedang dikerjakan".
     */
    public function test_the_student_dashboard_hides_unpublished_exams_and_marks_submitted_ones(): void
    {
        Livewire::withoutLazyLoading();
        $newStudent = $this->createStudentInNewClass('Bagas Wicaksono', 'Seni Budaya', 'SBK');
        $teaching = Teaching::where('classroom_id', $newStudent->classroom_id)->sole();
        $submitted = $this->assignExam($teaching, 'Praktik Menggambar Ragam Hias', ExamAssignment::factory()->ongoing());
        $unpublished = $this->assignExam($teaching, 'Kuis Draf Belum Terbit', ExamAssignment::factory()->ongoing());
        $unpublished->update(['published' => false]);
        ExamTakerFactory::new()->for($submitted)->for($newStudent)->create(['finished_at' => now()->subMinutes(5), 'status' => 'finished']);
        ExamTakerFactory::new()->for($unpublished)->for($newStudent)->create();

        $response = $this->actingAs($newStudent->user)->get(route('student.dashboard'));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'wire:key="ujian-aktif-'));
        $this->assertStringContainsString('wire:key="ujian-aktif-'.$submitted->id.'"', $html);
        $this->assertStringNotContainsString('wire:key="ujian-aktif-'.$unpublished->id.'"', $html);
        $response->assertSee('1 ujian sedang dibuka.');
        $response->assertSee('Selesai<span class="sr-only">: Praktik Menggambar Ragam Hias</span>', false);
        $this->assertStringNotContainsString(route('student.exams.start', ['assignment' => $submitted->id]), $html);
        $this->assertStringNotContainsString(route('student.exams.start', ['assignment' => $unpublished->id]), $html);
        $response->assertSee('Belum selesai');
        $response->assertDontSee('Sedang dikerjakan');
    }

    /**
     * Empty: no exam, no attempt, no grade, while courses exist (the averages query lists every
     * course with a null average; this divided by zero before).
     */
    public function test_the_student_dashboard_renders_for_a_student_with_no_exams_and_no_grades(): void
    {
        Livewire::withoutLazyLoading();
        $newStudent = $this->createStudentInNewClass('Bagas Wicaksono', 'Seni Budaya', 'SBK');

        $response = $this->actingAs($newStudent->user)->get(route('student.dashboard'));

        $response->assertOk();
        $html = $response->getContent();
        $response->assertSee('Halo, Bagas');
        $response->assertSee('Belum ada ujian yang dibuka atau dijadwalkan untukmu.');
        $response->assertSee('belum ada jadwal');
        $response->assertSee('tidak ada yang berlangsung');
        $response->assertSee('belum ada yang selesai');
        $response->assertSee('Belum ada ujian aktif');
        $response->assertSee('Belum ada nilai');
        $response->assertSee('Belum ada ujian yang kamu kerjakan');
        foreach (['ujian-aktif-', 'rata-rata-', 'nilai-terbaru-'] as $rowKey) {
            $this->assertStringNotContainsString('wire:key="'.$rowKey, $html);
        }
        $this->writePage('student-dashboard-empty', $response);
    }

    /**
     * One item: one finished exam, graded under the KKM; no active exam.
     */
    public function test_the_student_dashboard_renders_one_graded_exam(): void
    {
        Livewire::withoutLazyLoading();
        $newStudent = $this->createStudentInNewClass('Bagas Wicaksono', 'Seni Budaya', 'SBK');
        $assignment = $this->assignExam(Teaching::where('classroom_id', $newStudent->classroom_id)->sole(), 'Kuis Seni Rupa Dua Dimensi', ExamAssignment::factory()->finished());
        $attempt = ExamTakerFactory::new()->finished()->for($assignment)->for($newStudent)->create();
        Grade::factory()->for($attempt)->create(['exam_score' => 70]);

        $response = $this->actingAs($newStudent->user)->get(route('student.dashboard'));

        $response->assertOk();
        $html = $response->getContent();
        $response->assertSee('Belum ada ujian aktif');
        $this->assertSame(1, substr_count($html, 'wire:key="rata-rata-'));
        $this->assertSame(1, substr_count($html, 'wire:key="nilai-terbaru-'));
        $response->assertSee('Kuis Seni Rupa Dua Dimensi');
        $response->assertSee('1 dari 1 ujian selesai sudah dinilai, KKM 75');
        $response->assertSee('Baru satu mata pelajaran yang dinilai.');
        $response->assertSee('1 mapel di bawah KKM');
        $response->assertSee('Remedial');
        $this->writePage('student-dashboard-one', $response);
    }

    /**
     * The dashboard is lazy: the first response is the layout with the skeleton placeholder
     * (spec rule 5), no spinner and no invented numbers.
     */
    public function test_the_student_dashboard_placeholder_uses_the_skeleton(): void
    {
        $response = $this->actingAs($this->user)->get(route('student.dashboard'));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('aria-label="Menu siswa"', $html);

        preg_match('#<main id="konten".*?</main>#s', $html, $main);
        $this->assertNotEmpty($main);
        $this->assertStringContainsString('aria-busy="true"', $main[0]);
        $this->assertStringContainsString('role="status"', $main[0]);
        $this->assertStringContainsString('Memuat dashboard', $main[0]);
        $this->assertGreaterThan(20, substr_count($main[0], 'bg-rule-soft motion-safe:animate-pulse'));
        $this->assertStringNotContainsString('animate-spin', $main[0]);
        $this->assertStringNotContainsString('bg-gray-300', $main[0]);
        $this->assertDoesNotMatchRegularExpression('#>\s*\d+([.,]\d+)?\s*<#', $main[0]);
        $response->assertDontSee('Bab 3 Gaya dan Gerak');
        $this->writePage('student-dashboard-loading', $response);
    }

    /**
     * Many items, one exam in every assignment state: ongoing with an attempt started
     * ("Lanjutkan" behind a confirm), on hold, not started and three finished with a result.
     */
    public function test_the_student_exam_list_renders_every_exam_state(): void
    {
        $response = $this->actingAs($this->user)->get(route('student.exams.index'));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('<title>Ujian - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu siswa"', $html);
        $this->assertStringNotContainsString('layout.main', $html);
        $response->assertSee('Ujian kelas 8.2');
        $response->assertSee('6 ujian, 2 sedang dibuka.');
        $response->assertSeeInOrder(['Sedang dibuka (2)', 'Akan datang (1)', 'Sudah berakhir (3)']);

        $ongoing = $this->assignments['ongoing'];
        $this->assertStringContainsString('data-status="ongoing"', $html);
        $response->assertSee('Lanjutkan<span class="sr-only"> ujian '.e($ongoing->exam->title).'</span>', false);
        $response->assertSee('action="'.route('student.exams.start', ['assignment' => $ongoing]).'"', false);
        $response->assertSee('role="alertdialog"', false);
        $response->assertSee('Lanjutkan ujian ini?');
        $response->assertSee('form="mulai-ujian-'.$ongoing->id.'"', false);

        $response->assertSee('Ditunda<span class="sr-only">: '.e($this->assignments['on_hold']->exam->title).'</span>', false);
        $response->assertSee('Dihentikan sementara oleh guru');
        $this->assertStringNotContainsString(route('student.exams.start', ['assignment' => $this->assignments['on_hold']]), $html);

        $response->assertSee('Belum dibuka');
        $this->assertStringNotContainsString(route('student.exams.start', ['assignment' => $this->assignments['not_started']]), $html);

        $this->assertSame(3, substr_count($html, 'Lihat hasil<span class="sr-only">'));
        $response->assertSee('href="'.route('student.exams.result', ['assignment' => $this->assignments['finished']]).'"', false);
        $response->assertSee('4 soal');
        $response->assertSee('90 menit');
        $this->writePage('student-exams', $response);
    }

    /**
     * The states the main student does not have: an ongoing exam with no attempt ("Mulai"), an
     * ongoing exam already submitted, and a finished exam the student never took (no link to a
     * result that would 404).
     */
    public function test_the_student_exam_list_marks_new_submitted_and_missed_exams(): void
    {
        $newStudent = $this->createStudentInNewClass('Bagas Wicaksono', 'Seni Budaya', 'SBK');
        $teaching = Teaching::where('classroom_id', $newStudent->classroom_id)->sole();
        $fresh = $this->assignExam($teaching, 'Kuis Seni Rupa Dua Dimensi', ExamAssignment::factory()->ongoing());
        $submitted = $this->assignExam($teaching, 'Praktik Menggambar Ragam Hias', ExamAssignment::factory()->ongoing());
        $missed = $this->assignExam($teaching, 'Ulangan Harian: Seni Musik', ExamAssignment::factory()->finished());
        ExamTakerFactory::new()->finished()->for($submitted)->for($newStudent)->create();

        $response = $this->actingAs($newStudent->user)->get(route('student.exams.index'));

        $response->assertOk();
        $html = $response->getContent();
        $response->assertSee('Mulai<span class="sr-only"> ujian Kuis Seni Rupa Dua Dimensi</span>', false);
        $response->assertSee('Mulai ujian sekarang?');
        $response->assertSee('Waktu 90 menit mulai berjalan');
        $response->assertSee('Sudah dikirim<span class="sr-only">: Praktik Menggambar Ragam Hias</span>', false);
        $this->assertStringNotContainsString(route('student.exams.start', ['assignment' => $submitted]), $html);
        $this->assertStringContainsString(route('student.exams.start', ['assignment' => $fresh]), $html);
        $response->assertSee('Tidak dikerjakan');
        $this->assertStringNotContainsString(route('student.exams.result', ['assignment' => $missed]), $html);
        $this->writePage('student-exams-one-each', $response);
    }

    public function test_the_student_exam_list_renders_with_no_exams(): void
    {
        $newStudent = $this->createStudentInNewClass('Bagas Wicaksono', 'Seni Budaya', 'SBK');

        $response = $this->actingAs($newStudent->user)->get(route('student.exams.index'));

        $response->assertOk();
        $response->assertSee('Belum ada ujian untuk kelasmu.');
        $response->assertSee('Belum ada ujian');
        $response->assertDontSee('Sedang dibuka (');
        $response->assertDontSee('role="alertdialog"', false);
        $this->writePage('student-exams-empty', $response);
    }

    public function test_the_exam_attempt_page_renders_an_ongoing_attempt(): void
    {
        $response = $this->actingAs($this->user)->get(route('exam-attempt', ['examTakerId' => $this->ongoingAttempt->id]));

        $response->assertOk();
        $response->assertSee('Bab 3 Gaya dan Gerak');
        $response->assertSee('examAttempt(', false);
        $this->writePage('exam-attempt', $response);
    }

    /**
     * Pass: 82,5 with every answer scored. Only real data (F-13): the question counts, the points
     * per type and per question come from the attempt's answers and the questions' weights; none
     * of the old view's invented numbers, questions or reference answer are left.
     */
    public function test_the_exam_result_page_shows_a_pass_with_real_data_only(): void
    {
        $finished = $this->assignments['finished'];
        $essay = $finished->exam->questions->firstWhere('type', 'essay');
        $essay->update(['ref_answer' => 'Kunci rahasia guru: x sama dengan empat']);

        $response = $this->actingAs($this->user)->get(route('student.exams.result', $finished));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('<title>Hasil Ulangan Harian: Persamaan Linear Satu Variabel - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu siswa"', $html);
        $response->assertSee('Persamaan Linear Satu Variabel');
        $response->assertSee('Rina Aulia Putri');
        $response->assertSee('Kelas 8.2');
        $response->assertSee('82,5');
        $response->assertSee('data-status="Lulus"', false);
        $response->assertSee('Nilaimu mencapai KKM 75.');
        $response->assertSee('4 dari 4');
        $response->assertSee('3 soal, 3 dijawab');
        $response->assertSee('1 soal, 1 dijawab');
        $response->assertSee('6 dari 6');
        $response->assertSee('2,25 dari 4');
        $this->assertSame(3, substr_count($html, '2 dari 2'));
        $this->assertSame(4, substr_count($html, 'id="soal-'));
        $response->assertSee($essay->question);
        $response->assertSee('Nilai x adalah 4 karena kedua ruas dikurangi 3 lalu dibagi 2.');

        $response->assertDontSee('Kunci rahasia guru');
        $response->assertDontSee('Jawaban Acuan');
        $response->assertDontSee('Kemiripan');
        foreach (['Apa ibu kota Indonesia?', 'Jakarta', 'globalisasi', '45 / 50', '5 / 5', '8 / 10'] as $invented) {
            $response->assertDontSee($invented);
        }
        $this->assertStringNotContainsString('>16<', preg_replace('/\s+/', '', $html));
        $this->writePage('student-exam-result', $response);
    }

    public function test_the_exam_result_page_shows_a_remedial_score_in_text(): void
    {
        $response = $this->resultPageWithScore(70);

        $response->assertSee('70,0');
        $response->assertSee('data-status="Remedial"', false);
        $response->assertSee('Nilaimu di bawah KKM 75.');
        $response->assertSee('text-warn', false);
        $response->assertSee('4 dari 6');
        $response->assertSee('3 dari 4');
        $this->writePage('student-exam-result-remedial', $response);
    }

    public function test_the_exam_result_page_shows_a_fail_in_text(): void
    {
        $response = $this->resultPageWithScore(42.5);

        $response->assertSee('42,5');
        $response->assertSee('data-status="Tidak lulus"', false);
        $response->assertSee('Nilaimu jauh di bawah KKM 75.');
        $response->assertSee('Catatan guru');
        $response->assertSee('Pelajari lagi cara memindahkan suku.');
        $response->assertSee('2 dari 6');
        $response->assertSee('2,25 dari 4');
        $this->writePage('student-exam-result-fail', $response);
    }

    /**
     * Graded, one multiple-choice question with no answer row (autosave never sent it, so
     * CorrectionService never scored it): it counts 0 and is marked unanswered, and no
     * "belum dinilai" sits beside the final score. 70 = (2 + 2 + 0 + essay 3) x 100 / 10.
     */
    public function test_the_exam_result_page_counts_a_question_without_an_answer_as_zero_once_graded(): void
    {
        $response = $this->resultPage(70, [2, 2, false, 3]);

        $html = $response->getContent();
        $response->assertSee('70,0');
        $response->assertSee('data-status="Remedial"', false);
        $this->assertStringNotContainsString('belum dinilai', $html);
        $response->assertSee('3 dari 4');
        $response->assertSee('3 soal, 2 dijawab');
        $response->assertSee('4 dari 6');
        $this->assertSame(1, substr_count($html, '0 dari 2'));
        $this->assertSame(1, substr_count($html, 'Tidak dijawab'));
        $response->assertSee('Kamu tidak memilih jawaban.');
        $this->writePage('student-exam-result-missing-answer', $response);
    }

    /**
     * An attempt at a finished exam that was never sent (no finished_at) and has no grade: the
     * page does not claim the answers were collected and are being graded.
     */
    public function test_the_exam_result_page_of_an_attempt_never_sent_says_so(): void
    {
        $response = $this->resultPage(null, [null, null, false, false], submitted: false);

        $response->assertSee('Jawaban tidak dikirim');
        $response->assertSee('Ujian berakhir sebelum jawabanmu dikirim.');
        $response->assertSee('data-status="Belum dinilai"', false);
        $response->assertDontSee('Jawabanmu sudah terkumpul');
        $response->assertDontSee('Nilai belum keluar');
        $response->assertDontSee('Dikirim <time', false);
        $response->assertSee('2 dari 4');
        $this->writePage('student-exam-result-not-sent', $response);
    }

    /**
     * Ungraded: a submitted attempt with no grade and no scores yet. No score, no status word but
     * "Belum dinilai", and the answers the student gave.
     */
    public function test_the_exam_result_page_shows_an_ungraded_attempt(): void
    {
        $response = $this->resultPageWithScore(null);

        $response->assertSee('Nilai belum keluar');
        $response->assertSee('data-status="Belum dinilai"', false);
        $response->assertDontSee('data-status="Lulus"', false);
        $response->assertDontSee('Nilaimu mencapai');
        $this->assertSame(6, substr_count($response->getContent(), 'belum dinilai'));
        $response->assertSee('Tidak dijawab');
        $response->assertSee('Kamu tidak menjawab soal ini.');
        $response->assertSee('3 dari 4');
        $this->writePage('student-exam-result-ungraded', $response);
    }

    public function test_the_student_grades_page_renders(): void
    {
        $response = $this->actingAs($this->user)->get(route('student.grades.index'));

        $response->assertOk();
        $response->assertSee('Persamaan Linear Satu Variabel');
        $this->writePage('student-grades', $response);
    }

    public function test_the_student_classroom_page_renders(): void
    {
        Livewire::withoutLazyLoading();

        $response = $this->actingAs($this->user)->get(route('student.classrooms.index'));

        $response->assertOk();
        $response->assertSee('Kelas 8.2');
        $response->assertSee('Sri Wahyuni');
        $this->writePage('student-classroom', $response);
    }

    public function test_the_profile_page_renders_for_a_student_in_the_student_layout(): void
    {
        $this->user->update(['password' => bcrypt('rahasia-rina')]);

        $response = $this->actingAs($this->user)->get(route('user.profile'));

        $response->assertOk();
        $response->assertSee('<html lang="id">', false);
        $response->assertSee('aria-label="Menu siswa"', false);
        $response->assertSee('Rina Aulia Putri');
        $response->assertSee('2324081');
        $response->assertSee('Kelas 8.2');
        $response->assertSee('action="'.route('user.password.change').'"', false);
        $response->assertSee('name="oldpassword"', false);
        $response->assertSee('name="newpassword_confirmation"', false);
        $response->assertSee('6 sampai 16 karakter.');
        $response->assertSee('maxlength="16"', false);
        $response->assertDontSee('maxlength="24"', false);
        $response->assertDontSee('cdn.jsdelivr.net');
        $this->writePage('student-profile', $response);
    }

    public function test_a_student_with_the_default_password_is_asked_for_a_new_one_only(): void
    {
        $this->user->update(['password' => bcrypt('password')]);

        $response = $this->actingAs($this->user)->get(route('user.profile'));

        $response->assertOk();
        $response->assertSee('Buat kata sandi baru');
        $response->assertDontSee('name="oldpassword"', false);
    }

    public function test_a_password_change_error_shows_as_a_toast_that_stays(): void
    {
        $response = $this->actingAs($this->user)
            ->withSession(['error' => 'The newpassword field confirmation does not match.'])
            ->get(route('user.profile'));

        $response->assertOk();
        $response->assertSee('The newpassword field confirmation does not match.');
        $response->assertSee("persistent: type === 'bad' || type === 'warn'", false);
        $this->writePage('student-profile-error', $response);
    }

    public function test_a_teacher_still_opens_the_profile_page(): void
    {
        $teacher = Teacher::factory()->create(['name' => 'Budi Hartono, S.Pd.', 'nip' => '198601012010011001']);

        $response = $this->actingAs($teacher->user)->get(route('user.profile'));

        $response->assertOk();
        $response->assertSee('Budi Hartono, S.Pd.');
        $response->assertSee('NIP: 198601012010011001');
        $response->assertSee('action="'.route('user.password.change').'"', false);
        $response->assertDontSee('aria-label="Menu siswa"', false);
    }

    /**
     * [x-cloak] hides until Alpine starts, so the staff sidebar must not carry it: it would be
     * hidden on desktop until then. On small screens a class keeps it off-screen instead.
     */
    public function test_the_staff_sidebar_shows_before_alpine_starts(): void
    {
        $teacher = Teacher::factory()->create();

        $html = $this->actingAs($teacher->user)->get(route('user.profile'))->assertOk()->getContent();

        preg_match('#<nav\b[^>]*aria-label="sidebar navigation"[^>]*>#s', $html, $sidebar);
        $this->assertNotEmpty($sidebar);
        $this->assertStringNotContainsString('x-cloak', $sidebar[0]);
        $this->assertStringContainsString('max-md:-translate-x-60', $sidebar[0]);
        $this->assertStringContainsString('md:translate-x-0', $sidebar[0]);
    }

    public function test_the_staff_profile_toast_escapes_the_session_message_as_javascript(): void
    {
        $teacher = Teacher::factory()->create();

        $response = $this->actingAs($teacher->user)
            ->withSession(['success' => "Kata sandi O'Brien diubah"])
            ->get(route('user.profile'));

        $response->assertOk();
        $response->assertSee("showToast('success', 'Kata sandi O\\u0027Brien diubah')", false);
    }

    public function test_an_admin_still_opens_the_profile_page(): void
    {
        $adminUser = User::factory()->create(['email' => 'admin@example.test']);
        Admin::factory()->create(['name' => 'Admin Tata Usaha', 'user_id' => $adminUser->id]);

        $response = $this->actingAs($adminUser)->get(route('user.profile'));

        $response->assertOk();
        $response->assertSee('Admin Tata Usaha');
        $response->assertSee('action="'.route('user.password.change').'"', false);
        $response->assertDontSee('aria-label="Menu siswa"', false);
    }

    /**
     * F-14, F-15, P21 on the student layout: Indonesian page, a skip link that shows on focus and
     * leads to the main content, and profile menu items with a real focus outline.
     */
    public function test_the_student_layout_has_the_skip_link_and_focus_outlines_on_the_profile_menu(): void
    {
        $html = $this->actingAs($this->user)->get(route('user.profile'))->getContent();

        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertMatchesRegularExpression('#<a href="\#konten"\s+class="sr-only focus:not-sr-only focus:fixed[^"]*">\s*Lewati ke konten utama#', $html);
        $this->assertStringContainsString('<main id="konten" tabindex="-1"', $html);

        preg_match('#<div id="menu-profil".*?</form>#s', $html, $profileMenu);
        $this->assertNotEmpty($profileMenu);
        $this->assertSame(2, substr_count($profileMenu[0], 'focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-indigo'));
        $this->assertStringNotContainsString('outline-none', $profileMenu[0]);
    }

    /**
     * P22: bad and warn toasts have no timer; ok and info pause on hover and on focus.
     */
    public function test_toasts_that_report_a_problem_stay_and_the_others_pause_on_hover_and_focus(): void
    {
        $html = $this->actingAs($this->user)->withSession(['success' => 'Password berhasil diperbarui!'])
            ->get(route('user.profile'))->getContent();

        $this->assertSame(1, substr_count($html, 'aria-live="polite"'));
        $this->assertStringContainsString('Password berhasil diperbarui!', $html);
        $this->assertStringContainsString("persistent: type === 'bad' || type === 'warn'", $html);
        $this->assertStringContainsString('if (! toast || toast.persistent || toast.timer !== null || toast.hovered || toast.focused) return;', $html);
        foreach (['x-on:mouseenter="toast.hovered = true; pause(toast.id)"', 'x-on:mouseleave="toast.hovered = false; resume(toast.id)"', 'x-on:focusin="toast.focused = true; pause(toast.id)"'] as $handler) {
            $this->assertStringContainsString($handler, $html);
        }
    }

    /**
     * app.css made [x-cloak] do nothing; it must hide until Alpine starts.
     */
    public function test_x_cloak_hides_content_until_alpine_starts(): void
    {
        $this->assertMatchesRegularExpression('#\[x-cloak\]\s*\{\s*display:\s*none !important;\s*\}#', File::get(resource_path('css/app.css')));
    }

    /**
     * welcome.blade.php loaded Figtree from fonts.bunny.net and no route rendered it.
     */
    public function test_the_unused_welcome_page_is_gone_and_no_login_page_loads_a_cdn(): void
    {
        $this->assertFalse(view()->exists('welcome'));

        foreach (['login', 'login.admin'] as $routeName) {
            $html = $this->get(route($routeName))->getContent();
            foreach (['fonts.bunny.net', 'cdn.jsdelivr.net', 'unpkg.com'] as $host) {
                $this->assertStringNotContainsString($host, $html, $routeName);
            }
        }
    }

    /**
     * One student in class 8.2 with classmates, four subjects, and an exam in every assignment
     * state: ongoing (attempt started, two answers saved, one flagged), on hold, not started,
     * and three finished and graded (one with answers for the result page).
     */
    private function createStudentWithClassAndExams(): void
    {
        $homeroomTeacher = Teacher::factory()->create(['name' => 'Sri Wahyuni, S.Pd.', 'gender' => 'Perempuan']);
        $classroom = Classroom::factory()->create(['name' => '8.2', 'grade' => '8', 'homeroom_teacher_id' => $homeroomTeacher->id]);

        $this->user = User::factory()->create(['name' => 'Rina Aulia Putri', 'email' => 'rina.putri@example.test']);
        $this->student = Student::factory()->for($this->user)->for($classroom)->create([
            'name' => 'Rina Aulia Putri',
            'gender' => 'Perempuan',
            'nis' => '2324081',
        ]);
        Student::factory()->count(7)->for($classroom)->sequence(
            ['name' => 'Ahmad Rizki Pratama', 'gender' => 'Laki-Laki'],
            ['name' => 'Bunga Citra Lestari', 'gender' => 'Perempuan'],
            ['name' => 'Dimas Saputra', 'gender' => 'Laki-Laki'],
            ['name' => 'Fajar Nugroho', 'gender' => 'Laki-Laki'],
            ['name' => 'Indah Permatasari', 'gender' => 'Perempuan'],
            ['name' => 'Muhammad Iqbal', 'gender' => 'Laki-Laki'],
            ['name' => 'Siti Nurhaliza', 'gender' => 'Perempuan'],
        )->create();

        $teachings = collect([
            ['IPA', 'IPA', $homeroomTeacher],
            ['Bahasa Indonesia', 'BIN', Teacher::factory()->create(['name' => 'Ahmad Fauzi, S.Pd.', 'gender' => 'Laki-Laki'])],
            ['Bahasa Inggris', 'BIG', Teacher::factory()->create(['name' => 'Dewi Lestari, S.Pd.', 'gender' => 'Perempuan'])],
            ['Matematika', 'MTK', Teacher::factory()->create(['name' => 'Budi Santoso, S.Pd.', 'gender' => 'Laki-Laki'])],
        ])->mapWithKeys(fn (array $subject): array => [$subject[1] => Teaching::factory()
            ->for(Course::factory()->create(['name' => $subject[0], 'code' => $subject[1]]))
            ->for($subject[2])
            ->for($classroom)
            ->create()]);

        $this->assignments = [
            'ongoing' => $this->assignExam($teachings['IPA'], 'Ulangan Harian IPA: Bab 3 Gaya dan Gerak', ExamAssignment::factory()->ongoing()),
            'on_hold' => $this->assignExam($teachings['BIN'], 'Penilaian Tengah Semester: Teks Prosedur', ExamAssignment::factory()->onHold()),
            'not_started' => $this->assignExam($teachings['BIG'], 'Kuis Simple Past Tense', ExamAssignment::factory()->notStarted()),
            'finished' => $this->assignExam($teachings['MTK'], 'Ulangan Harian: Persamaan Linear Satu Variabel', ExamAssignment::factory()->finished()),
        ];
        $earlierFinished = [
            $this->assignExam($teachings['IPA'], 'Ulangan Harian IPA: Bab 2 Sistem Pencernaan', ExamAssignment::factory()->finished()),
            $this->assignExam($teachings['BIN'], 'Ulangan Harian: Teks Eksplanasi', ExamAssignment::factory()->finished()),
        ];

        $this->ongoingAttempt = ExamTakerFactory::new()->for($this->assignments['ongoing'])->for($this->student)->create([
            'start_at' => now()->subMinutes(25),
            'last_active_at' => now()->subMinute(),
        ]);
        $ongoingQuestions = $this->assignments['ongoing']->exam->questions;
        Answer::factory()->for($this->ongoingAttempt)->for($ongoingQuestions[0])->create(['answer' => '2', 'marked' => false]);
        Answer::factory()->for($this->ongoingAttempt)->for($ongoingQuestions[1])->create(['answer' => '3', 'marked' => true]);

        foreach (['on_hold', 'not_started'] as $state) {
            ExamTakerFactory::new()->for($this->assignments[$state])->for($this->student)->create();
        }

        $gradedAttempt = ExamTakerFactory::new()->finished()->for($this->assignments['finished'])->for($this->student)->create();
        Grade::factory()->for($gradedAttempt)->create(['exam_score' => 82.5]);
        foreach ($this->assignments['finished']->exam->questions as $question) {
            Answer::factory()->for($gradedAttempt)->for($question)->create([
                'answer' => $question->type === 'essay' ? 'Nilai x adalah 4 karena kedua ruas dikurangi 3 lalu dibagi 2.' : '1',
                'marked' => false,
                'score' => $question->type === 'essay' ? 2.25 : 2,
            ]);
        }

        foreach ($earlierFinished as $index => $assignment) {
            $attempt = ExamTakerFactory::new()->finished()->for($assignment)->for($this->student)->create([
                'start_at' => now()->subDays(10 + $index)->subHour(),
                'finished_at' => now()->subDays(10 + $index),
            ]);
            Grade::factory()->for($attempt)->create(['exam_score' => [91, 68][$index]]);
        }
    }

    /**
     * A student alone in a new class 7.1 with one subject and no exam. The dashboard service
     * needs a teaching in the student's class.
     */
    private function createStudentInNewClass(string $name, string $courseName, string $courseCode): Student
    {
        $teacher = Teacher::factory()->create(['name' => 'Hendra Gunawan, S.Pd.', 'gender' => 'Laki-Laki']);
        $classroom = Classroom::factory()->create(['name' => '7.1', 'grade' => '7', 'homeroom_teacher_id' => $teacher->id]);
        Teaching::factory()
            ->for(Course::factory()->create(['name' => $courseName, 'code' => $courseCode]))
            ->for($teacher)
            ->for($classroom)
            ->create();

        $user = User::factory()->create(['name' => $name]);

        return Student::factory()->for($user)->for($classroom)->create(['name' => $name, 'gender' => 'Laki-Laki']);
    }

    /**
     * The result page of a new student's submitted attempt, its final score as CorrectionService
     * computes it (points x 100 / total weight 10). With a score: every question answered and
     * scored (70: 2 + 2 + 0 + essay 3; 42,5: 2 + 0 + 0 + essay 2,25), feedback under 60. Without:
     * no grade, no answer scored, the essay left empty.
     */
    private function resultPageWithScore(?float $score): TestResponse
    {
        $questionScores = match ($score) {
            70.0 => [2, 2, 0, 3],
            42.5 => [2, 0, 0, 2.25],
            default => [null, null, null, null],
        };

        return $this->resultPage($score, $questionScores);
    }

    /**
     * The result page of a new student's attempt at a finished exam with three multiple-choice
     * questions and the essay last. Per question, in order: a score, null for an answer not
     * scored yet, or false for no answer row at all (autosave never sent it). A null score
     * leaves the essay empty. With a final score the attempt has a grade.
     *
     * @param  array<int, int|float|false|null>  $questionScores
     */
    private function resultPage(?float $score, array $questionScores, bool $submitted = true): TestResponse
    {
        $newStudent = $this->createStudentInNewClass('Bagas Wicaksono', 'Seni Budaya', 'SBK');
        $teaching = Teaching::where('classroom_id', $newStudent->classroom_id)->sole();
        $assignment = $this->assignExam($teaching, 'Kuis Seni Rupa Dua Dimensi', ExamAssignment::factory()->finished());
        $attemptFactory = ExamTakerFactory::new()->for($assignment)->for($newStudent);
        $attempt = ($submitted ? $attemptFactory->finished() : $attemptFactory)->create();

        foreach ($assignment->exam->questions->values() as $index => $question) {
            $questionScore = $questionScores[$index];
            if ($questionScore === false) {
                continue;
            }

            $isEssay = $question->type === 'essay';
            Answer::factory()->for($attempt)->for($question)->create([
                'answer' => $isEssay ? ($questionScore === null ? null : 'Garis, bidang dan warna.') : '2',
                'marked' => false,
                'score' => $questionScore,
            ]);
        }

        if ($score !== null) {
            Grade::factory()->for($attempt)->create([
                'exam_score' => $score,
                'feedback' => $score < 60 ? 'Pelajari lagi cara memindahkan suku.' : null,
            ]);
        }

        $response = $this->actingAs($newStudent->user)->get(route('student.exams.result', $assignment));
        $response->assertOk();
        $response->assertSee('Kuis Seni Rupa Dua Dimensi');
        $response->assertSee('Bagas Wicaksono');

        return $response;
    }

    /**
     * An exam with three multiple-choice questions (weight 2) and one essay (weight 4), assigned
     * and published to the teaching's class.
     */
    private function assignExam(Teaching $teaching, string $title, ExamAssignmentFactory $assignmentFactory): ExamAssignment
    {
        $exam = Exam::factory()->create([
            'title' => $title,
            'teacher_id' => $teaching->teacher_id,
            'course_id' => $teaching->course_id,
        ]);
        Question::factory()->count(3)->multipleChoice()->for($exam)->create(['teacher_id' => $teaching->teacher_id, 'weight' => 2]);
        Question::factory()->essay()->for($exam)->create(['teacher_id' => $teaching->teacher_id, 'weight' => 4]);

        return $assignmentFactory->published()->for($exam)->for($teaching)->create(['duration' => 90]);
    }

    /**
     * The guest layout of the login pages: Indonesian, a skip link to the main content, the
     * stylesheet from Vite and no script.
     */
    private function assertGuestLayout(TestResponse $response): void
    {
        $html = $response->getContent();

        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertMatchesRegularExpression('#<a href="\#konten"\s+class="sr-only focus:not-sr-only[^"]*">\s*Lewati ke konten utama#', $html);
        $this->assertStringContainsString('<main id="konten" tabindex="-1"', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    /**
     * Write the page as a standalone HTML file for html-shot. Skipped without a production build.
     */
    private function writePage(string $name, TestResponse $response): void
    {
        if (! $this->writesHtml) {
            return;
        }

        $html = $this->standaloneHtml($response->getContent());

        $this->assertStringNotContainsString('<script type="module" src=', $html);

        $outputPath = storage_path(self::OUTPUT_PATH.'/'.$name.'.html');
        File::ensureDirectoryExists(dirname($outputPath));
        File::put($outputPath, $html);
    }

    /**
     * Make a rendered page work from a file:// URL: the built CSS is inlined with its font URLs
     * pointed at public/build, the built app.js is inlined as a module (browsers refuse module
     * scripts by src from file://; the bundle is one chunk with no imports), images from
     * public/ load from disk, and Livewire's script loads from vendor. CDN links stay as the
     * page has them.
     */
    private function standaloneHtml(string $html): string
    {
        $html = preg_replace_callback(
            '#<link rel="stylesheet" href="file://([^"]+\.css)"[^>]*>#',
            fn (array $match): string => '<style>'.str_replace(
                'url(/build/',
                'url(file://'.public_path('build/'),
                File::get($match[1]),
            ).'</style>',
            $html,
        );
        $html = preg_replace('#<link rel="(?:preload|modulepreload)"[^>]*>\s*#', '', $html);
        $html = preg_replace_callback(
            '#<script type="module" src="file://([^"]+\.js)"[^>]*></script>#',
            fn (array $match): string => '<script type="module">'.File::get($match[1]).'</script>',
            $html,
        );
        $html = preg_replace_callback(
            '#src="'.preg_quote(url('/'), '#').'/([^"?]+)"#',
            fn (array $match): string => File::exists(public_path($match[1]))
                ? 'src="file://'.public_path($match[1]).'"'
                : $match[0],
            $html,
        );

        return preg_replace(
            '#src="[^"]*/livewire/livewire(\.min)?\.js[^"]*"#',
            'src="file://'.base_path('vendor/livewire/livewire/dist/livewire.min.js').'"',
            $html,
        );
    }
}
