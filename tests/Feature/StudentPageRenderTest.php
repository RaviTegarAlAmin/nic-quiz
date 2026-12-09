<?php

namespace Tests\Feature;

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
     * Where the rendered pages are written for html-shot (ignored by git).
     */
    public const OUTPUT_PATH = 'app/ui/pages/before';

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
        $response->assertSee('name="username"', false);
        $this->writePage('login', $response);
    }

    public function test_the_admin_login_page_renders(): void
    {
        $response = $this->get(route('login.admin'));

        $response->assertOk();
        $response->assertSee('name="username"', false);
        $this->writePage('login-admin', $response);
    }

    public function test_the_student_dashboard_renders_its_five_parts(): void
    {
        Livewire::withoutLazyLoading();

        $response = $this->actingAs($this->user)->get(route('student.dashboard'));

        $response->assertOk();
        $response->assertSee('Bab 3 Gaya dan Gerak');
        $response->assertSee('Persamaan Linear Satu Variabel');
        $this->writePage('student-dashboard', $response);
    }

    public function test_the_student_exam_list_renders(): void
    {
        $response = $this->actingAs($this->user)->get(route('student.exams.index'));

        $response->assertOk();
        foreach (['Bab 3 Gaya dan Gerak', 'Teks Prosedur', 'Simple Past Tense', 'Persamaan Linear Satu Variabel'] as $title) {
            $response->assertSee($title);
        }
        $this->writePage('student-exams', $response);
    }

    public function test_the_exam_attempt_page_renders_an_ongoing_attempt(): void
    {
        $response = $this->actingAs($this->user)->get(route('exam-attempt', ['examTakerId' => $this->ongoingAttempt->id]));

        $response->assertOk();
        $response->assertSee('Bab 3 Gaya dan Gerak');
        $response->assertSee('examAttempt(', false);
        $this->writePage('exam-attempt', $response);
    }

    public function test_the_exam_result_page_renders_a_graded_attempt(): void
    {
        $response = $this->actingAs($this->user)->get(route('student.exams.result', $this->assignments['finished']));

        $response->assertOk();
        $response->assertSee('Persamaan Linear Satu Variabel');
        $response->assertSee('Rina Aulia Putri');
        $this->writePage('student-exam-result', $response);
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

    public function test_the_profile_page_renders_for_a_student(): void
    {
        $response = $this->actingAs($this->user)->get(route('user.profile'));

        $response->assertOk();
        $response->assertSee('Rina Aulia Putri');
        $this->writePage('student-profile', $response);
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
                'score' => $question->type === 'essay' ? 8 : 10,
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
     * An exam with three multiple-choice questions and one essay, assigned and published to the
     * teaching's class.
     */
    private function assignExam(Teaching $teaching, string $title, ExamAssignmentFactory $assignmentFactory): ExamAssignment
    {
        $exam = Exam::factory()->create([
            'title' => $title,
            'teacher_id' => $teaching->teacher_id,
            'course_id' => $teaching->course_id,
        ]);
        Question::factory()->count(3)->multipleChoice()->for($exam)->create(['teacher_id' => $teaching->teacher_id]);
        Question::factory()->essay()->for($exam)->create(['teacher_id' => $teaching->teacher_id]);

        return $assignmentFactory->published()->for($exam)->for($teaching)->create(['duration' => 90]);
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
