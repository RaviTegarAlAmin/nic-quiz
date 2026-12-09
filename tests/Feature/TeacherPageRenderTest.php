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
use Livewire\Livewire;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * Renders every teacher page of docs/specs/m3-student-pages.md (table "Teacher") as a teacher,
 * with factory data, and, when a production build exists, writes each page to
 * storage/app/ui/pages/before/<page>.html for html-shot: the pages as they are before T033 to
 * T037 rebuild them (see docs/ui/README.md, "Pages").
 */
class TeacherPageRenderTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private Teacher $teacher;

    /**
     * Exam with every question type (multiple choice, essay, and a rich-text question with a
     * formula in question_delta), assigned to three classes.
     */
    private Exam $exam;

    /**
     * The finished assignment of $exam in class 8.2, with attempts to correct.
     */
    private ExamAssignment $finishedAssignment;

    private ExamTaker $attemptToCorrect;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();
        Livewire::withoutLazyLoading();

        $this->createTeacherWithClassesAndExams();
    }

    public function test_the_teacher_dashboard_renders(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('dashboard.teacher'));

        $response->assertOk();
        $response->assertSee('Budi Santoso, S.Pd.');
        $response->assertSeeInOrder(['Mapel', 'Matematika', ',', 'IPA']);
        $response->assertSee('Kelas yang Anda ajar');
        $response->assertSee('Ujian di kelas Anda');
        $this->writePage('before/teacher-dashboard', $response);
    }

    public function test_the_teacher_exam_list_renders(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('exams'));

        $response->assertOk();
        $response->assertSee('Daftar Ujian');
        $response->assertSee('Ulangan Harian: Persamaan Linear Satu Variabel');
        $response->assertSee('3 pilihan ganda');
        $response->assertSee('3 penugasan');
        $response->assertSee('Kuis Bilangan Bulat');
        $response->assertSee('Ulangan Harian IPA: Bab 3 Gaya dan Gerak');
        $response->assertDontSee('Ujian Guru Lain');
        $this->writePage('before/teacher-exams', $response);
    }

    public function test_the_new_exam_page_renders(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('exams.create'));

        $response->assertOk();
        $response->assertSee('Matematika');
        $this->writePage('before/teacher-exam-create', $response);
    }

    /**
     * The detail page (T035 part A) shows the owner the exam's title instead of the old placeholder.
     */
    public function test_the_exam_detail_page_renders(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('exams.show', $this->exam));

        $response->assertOk();
        $response->assertSee($this->exam->title);
        $response->assertDontSee('Exam Detail Here');
        $this->writePage('before/teacher-exam-show', $response);
    }

    /**
     * The question editor gets every question type: multiple choice with four options, essay,
     * and a rich-text question whose content is in question_delta.
     */
    public function test_the_exam_edit_page_renders_the_question_editor_with_every_question_type(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('exams.edit', $this->exam));

        $response->assertOk();
        $response->assertSee('Ubah Data Ujian');
        $response->assertSee('Ulangan Harian: Persamaan Linear Satu Variabel');
        $html = $response->getContent();
        $this->assertStringContainsString('multiple_choice', $html);
        $this->assertStringContainsString('essay', $html);
        $this->assertStringContainsString('question_delta', $html);
        $this->assertStringContainsString('frac{x}{4} = 3', $html);
        $this->writePage('before/teacher-exam-edit', $response);
    }

    public function test_the_assign_to_classes_page_renders(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('exams.assignments.index', $this->exam));

        $response->assertOk();
        $response->assertSee('Penugasan Ujian');
        $response->assertSee('Daftar Penugasan');
        $response->assertSeeInOrder(['Selesai', 'Berjalan', 'Belum Mulai']);
        $this->writePage('before/teacher-exam-assignments', $response);
    }

    public function test_the_grades_of_one_exam_page_renders(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('teacher.exams.grade.index', $this->exam));

        $response->assertOk();
        $response->assertSee('Penilaian Ulangan Harian: Persamaan Linear Satu Variabel');
        $response->assertSee('Daftar Kelas');
        $this->writePage('before/teacher-exam-grades', $response);
    }

    /**
     * The first attempt in the list has its multiple-choice answers scored and its essay answer
     * not scored yet.
     */
    public function test_the_correction_page_renders_a_multiple_choice_and_an_essay_answer(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('teacher.exams.grade.correction', [
            'exam' => $this->exam,
            'assignment' => $this->finishedAssignment,
            'examTakerId' => $this->attemptToCorrect->id,
        ]));

        $response->assertOk();
        $response->assertSee('Info Siswa');
        $response->assertSee('Rina Aulia Putri');
        $response->assertSee('Jika 2x + 3 = 11, berapakah nilai x?');
        $response->assertSee('Jelaskan langkah-langkah menyelesaikan persamaan 5x - 7 = 3x + 9.');
        $this->writePage('before/teacher-exam-correction', $response);
    }

    public function test_the_teacher_classrooms_page_renders(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('teacher.classrooms'));

        $response->assertOk();
        $response->assertSee('Pilih satu pengajaran');
        $response->assertSeeInOrder(['8.2', 'Matematika']);
        $response->assertSee('IPA');
        $this->writePage('before/teacher-classrooms', $response);
    }

    /**
     * Rule 10: a student on a teacher route gets what it gets today, a 403 from EnsureTeacher.
     */
    public function test_a_student_on_a_teacher_route_gets_what_it_gets_today(): void
    {
        $student = Student::where('name', 'Rina Aulia Putri')->sole();

        $this->actingAs($student->user)->get(route('exams'))->assertForbidden();
    }

    /**
     * Teacher Budi Santoso teaches Matematika in 8.1 and 8.2 (homeroom of 8.2) and IPA in 7.1,
     * each class with students. Exams: one with every question type assigned to all three
     * classes (finished with attempts graded and to correct in 8.2, ongoing in 8.1, not started
     * and unpublished in 7.1), an IPA exam on hold, a draft with no assignment and no question,
     * and another teacher's exam that must not show.
     */
    private function createTeacherWithClassesAndExams(): void
    {
        $user = User::factory()->create(['name' => 'Budi Santoso, S.Pd.', 'email' => 'budi.santoso@example.test']);
        $this->teacher = Teacher::factory()->for($user)->create([
            'name' => 'Budi Santoso, S.Pd.',
            'nip' => '198503122010011004',
            'gender' => 'Laki-Laki',
        ]);
        $otherTeacher = Teacher::factory()->create(['name' => 'Sri Wahyuni, S.Pd.', 'gender' => 'Perempuan']);

        $classrooms = [
            '8.2' => Classroom::factory()->create(['name' => '8.2', 'grade' => '8', 'homeroom_teacher_id' => $this->teacher->id]),
            '8.1' => Classroom::factory()->create(['name' => '8.1', 'grade' => '8', 'homeroom_teacher_id' => $otherTeacher->id]),
            '7.1' => Classroom::factory()->create(['name' => '7.1', 'grade' => '7']),
        ];

        $studentNames = [
            '8.2' => ['Rina Aulia Putri', 'Ahmad Rizki Pratama', 'Bunga Citra Lestari', 'Dimas Saputra', 'Fajar Nugroho', 'Indah Permatasari'],
            '8.1' => ['Galih Prakoso', 'Hana Safitri', 'Joko Susilo', 'Kartika Sari'],
            '7.1' => ['Lukman Hakim', 'Maya Anggraini', 'Nanda Pratiwi'],
        ];
        $girls = ['Rina Aulia Putri', 'Bunga Citra Lestari', 'Indah Permatasari', 'Hana Safitri', 'Kartika Sari', 'Maya Anggraini', 'Nanda Pratiwi'];
        $students = [];
        $nis = 2324080;
        foreach ($studentNames as $classroomName => $names) {
            foreach ($names as $name) {
                $students[$classroomName][] = Student::factory()
                    ->for(User::factory()->state(['name' => $name]))
                    ->for($classrooms[$classroomName])
                    ->create([
                        'name' => $name,
                        'gender' => in_array($name, $girls, true) ? 'Perempuan' : 'Laki-Laki',
                        'nis' => (string) ++$nis,
                    ]);
            }
        }

        $math = Course::factory()->create(['name' => 'Matematika', 'code' => 'MTK']);
        $science = Course::factory()->create(['name' => 'IPA', 'code' => 'IPA']);
        $teachings = [
            '8.2' => Teaching::factory()->for($math)->for($this->teacher)->for($classrooms['8.2'])->create(),
            '8.1' => Teaching::factory()->for($math)->for($this->teacher)->for($classrooms['8.1'])->create(),
            '7.1' => Teaching::factory()->for($science)->for($this->teacher)->for($classrooms['7.1'])->create(),
        ];
        Teaching::factory()->for(Course::factory()->create(['name' => 'Bahasa Indonesia', 'code' => 'BIN']))->for($otherTeacher)->for($classrooms['8.2'])->create();

        $this->exam = $this->createExamWithEveryQuestionType($math, 'Ulangan Harian: Persamaan Linear Satu Variabel');
        $this->finishedAssignment = $this->assign($this->exam, $teachings['8.2'], ExamAssignment::factory()->finished()->published());
        $this->assign($this->exam, $teachings['8.1'], ExamAssignment::factory()->ongoing()->published());
        $this->assign($this->exam, $teachings['7.1'], ExamAssignment::factory()->notStarted()->state(['published' => false]));

        $scienceExam = Exam::factory()->create(['title' => 'Ulangan Harian IPA: Bab 3 Gaya dan Gerak', 'teacher_id' => $this->teacher->id, 'course_id' => $science->id]);
        $this->createMultipleChoiceQuestion($scienceExam, 'Satuan gaya dalam SI adalah ...', ['Newton', 'Joule', 'Watt', 'Pascal']);
        $this->createMultipleChoiceQuestion($scienceExam, 'Gaya yang menghambat gerak benda pada permukaan kasar disebut ...', ['Gaya gesek', 'Gaya pegas', 'Gaya magnet', 'Gaya berat']);
        $this->assign($scienceExam, $teachings['7.1'], ExamAssignment::factory()->onHold()->published());

        Exam::factory()->create(['title' => 'Kuis Bilangan Bulat', 'teacher_id' => $this->teacher->id, 'course_id' => $math->id]);
        Exam::factory()->create(['title' => 'Ujian Guru Lain', 'teacher_id' => $otherTeacher->id, 'course_id' => $math->id]);

        $this->createAttempts($students['8.2']);
    }

    /**
     * Two multiple-choice questions (weight 2), one essay (weight 4) and one rich-text
     * multiple-choice question with a formula in question_delta (weight 2).
     */
    private function createExamWithEveryQuestionType(Course $course, string $title): Exam
    {
        $exam = Exam::factory()->create(['title' => $title, 'teacher_id' => $this->teacher->id, 'course_id' => $course->id]);

        $this->createMultipleChoiceQuestion($exam, 'Jika 2x + 3 = 11, berapakah nilai x?', ['4', '7', '3', '5,5']);
        $this->createMultipleChoiceQuestion($exam, 'Bentuk sederhana dari 3(x - 2) + 4 adalah ...', ['3x - 2', '3x + 2', '3x - 6', '3x + 10']);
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

        return $exam;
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

    private function assign(Exam $exam, Teaching $teaching, ExamAssignmentFactory $assignmentFactory): ExamAssignment
    {
        return $assignmentFactory->for($exam)->for($teaching)->create(['duration' => 90]);
    }

    /**
     * In 8.2: Rina's attempt to correct (multiple-choice answers scored, the essay answered and
     * not scored), three graded attempts and one attempt never sent; the last student did not
     * take part.
     *
     * @param  array<int, Student>  $students
     */
    private function createAttempts(array $students): void
    {
        $questions = $this->exam->questions()->orderBy('id')->get();

        foreach (array_slice($students, 0, 5) as $index => $student) {
            $neverSent = $index === 4;
            $graded = in_array($index, [1, 2, 3], true);
            $attemptFactory = ExamTakerFactory::new()->for($this->finishedAssignment)->for($student);
            $attempt = ($neverSent ? $attemptFactory->state([
                'start_at' => now()->subDays(3)->subHours(2),
                'last_active_at' => now()->subDays(3)->subHour(),
            ]) : $attemptFactory->finished())->create();

            foreach ($questions as $questionIndex => $question) {
                $isEssay = $question->type === 'essay';
                $isCorrect = ($index + $questionIndex) % 2 === 0;
                Answer::factory()->for($attempt)->for($question)->create([
                    'answer' => $isEssay ? 'Kedua ruas dikurangi 3x lalu ditambah 7, jadi 2x = 16 dan x = 8.' : ($isCorrect ? '1' : '3'),
                    'marked' => false,
                    'score' => match (true) {
                        $neverSent => null,
                        $isEssay => $graded ? [3, 4, 2.5][$index - 1] : null,
                        default => $isCorrect ? 2 : 0,
                    },
                ]);
            }

            if ($graded) {
                Grade::factory()->for($attempt)->create(['exam_score' => [70, 80, 65][$index - 1]]);
            }

            if ($index === 0) {
                $this->attemptToCorrect = $attempt;
            }
        }
    }
}
