<?php

namespace Tests\Feature;

use App\Livewire\Student\Grade\Index as StudentGradeIndex;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\Grade;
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
 * Renders the student grades page (student.grades.index) of docs/specs/m3-student-pages.md, T018
 * part A, empty, with one grade and with many, and writes each page to storage/app/ui/pages for
 * html-shot when a production build exists (as StudentPageRenderTest does).
 */
class StudentGradesPageRenderTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private Student $student;

    /**
     * @var array<string, Teaching>
     */
    private array $teachings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();

        $this->createStudentInClass();
    }

    /**
     * Many items: four graded exams (pass, remedial, fail), one submitted but not graded yet and
     * one ongoing; only the graded ones are listed, newest first.
     */
    public function test_the_grades_page_lists_every_graded_exam_on_the_student_layout(): void
    {
        $assignments = $this->gradeExams([
            ['MTK', 'Ulangan Harian: Persamaan Linear Satu Variabel', 82.5, 1],
            ['IPA', 'Ulangan Harian IPA: Bab 2 Sistem Pencernaan', 91, 3],
            ['BIN', 'Ulangan Harian: Teks Eksplanasi', 68, 5],
            ['BIG', 'Kuis Simple Present Tense', 42.5, 7],
        ]);
        $ungraded = $this->assignExam($this->teachings['MTK'], 'Kuis Bilangan Bulat Belum Dinilai', ExamAssignment::factory()->finished());
        ExamTakerFactory::new()->finished()->for($ungraded)->for($this->student)->create();

        $response = $this->actingAs($this->student->user)->get(route('student.grades.index'));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('<title>Nilai - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('aria-label="Menu siswa"', $html);
        $this->assertStringNotContainsString('layout.main', $html);
        $response->assertSee('Nilai ujian');
        $response->assertSee('4 ujian sudah dinilai, rata-rata 71,0. 2 di bawah KKM 75.');
        $this->assertSame(4, substr_count($html, 'wire:key="nilai-'));
        $response->assertSeeInOrder([
            'Persamaan Linear Satu Variabel',
            'Bab 2 Sistem Pencernaan',
            'Teks Eksplanasi',
            'Kuis Simple Present Tense',
        ]);
        $response->assertSee('82,5');
        foreach (['Lulus', 'Remedial', 'Tidak lulus'] as $status) {
            $response->assertSee($status);
        }
        $response->assertSee('jauh di bawah KKM 75');
        $response->assertSee('href="'.route('student.exams.result', ['assignment' => $assignments[0]]).'"', false);
        $this->assertSame(4, substr_count($html, 'Lihat hasil<span class="sr-only">'));
        $response->assertDontSee('Kuis Bilangan Bulat Belum Dinilai');
        $response->assertSee('wire:model="query"', false);
        $response->assertSee('wire:model="sortCategory"', false);
        $response->assertSee('wire:submit="search"', false);
        $response->assertSee('wire:submit="sortBy"', false);
        $response->assertSee("\$wire.entangle('order')", false);
        $response->assertSee('Urutkan berdasarkan');
        foreach (['Lihat Detail', 'viewDetail', 'Sort<', 'Tidak ada data'] as $oldText) {
            $response->assertDontSee($oldText, false);
        }
        $this->writePage('student-grades', $response);
    }

    public function test_the_grades_page_renders_one_graded_exam(): void
    {
        $this->gradeExams([['IPA', 'Ulangan Harian IPA: Bab 3 Gaya dan Gerak', 75, 2]]);

        $response = $this->actingAs($this->student->user)->get(route('student.grades.index'));

        $response->assertOk();
        $html = $response->getContent();
        $response->assertSee('1 ujian sudah dinilai, rata-rata 75,0. Semua mencapai KKM 75.');
        $this->assertSame(1, substr_count($html, 'wire:key="nilai-'));
        $response->assertSee('Bab 3 Gaya dan Gerak');
        $response->assertSee('75,0');
        $response->assertSee('Lulus');
        $this->writePage('student-grades-one', $response);
    }

    /**
     * Empty: an ongoing attempt and a submitted, ungraded one are not grades yet.
     */
    public function test_the_grades_page_renders_for_a_student_with_no_grades(): void
    {
        $ungraded = $this->assignExam($this->teachings['MTK'], 'Kuis Bilangan Bulat', ExamAssignment::factory()->finished());
        ExamTakerFactory::new()->finished()->for($ungraded)->for($this->student)->create();

        $response = $this->actingAs($this->student->user)->get(route('student.grades.index'));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('aria-label="Menu siswa"', $html);
        $response->assertSee('Belum ada ujian yang dinilai.');
        $response->assertSee('Belum ada nilai');
        $response->assertSee('setelah gurumu selesai menilai');
        $this->assertStringNotContainsString('wire:key="nilai-', $html);
        $response->assertDontSee('Kuis Bilangan Bulat');
        $response->assertDontSee('wire:submit="search"', false);
        $this->writePage('student-grades-empty', $response);
    }

    /**
     * The existing search action still works with the new view: a match keeps one row, no match
     * shows the "no match" row instead of the empty page.
     */
    public function test_searching_grades_filters_the_rows_and_says_when_nothing_matches(): void
    {
        $this->gradeExams([
            ['MTK', 'Ulangan Harian: Persamaan Linear Satu Variabel', 82.5, 1],
            ['IPA', 'Ulangan Harian IPA: Bab 2 Sistem Pencernaan', 91, 3],
        ]);
        $this->actingAs($this->student->user);

        $component = Livewire::test(StudentGradeIndex::class)
            ->set('query', 'pencernaan')
            ->call('search')
            ->assertSee('Hasil pencarian')
            ->assertSee('1 ujian cocok dengan &quot;pencernaan&quot;', false)
            ->assertSee('Bab 2 Sistem Pencernaan')
            ->assertDontSee('Persamaan Linear Satu Variabel');
        $this->assertSame(1, substr_count($component->html(), 'wire:key="nilai-'));

        $component->set('query', 'geografi')
            ->call('search')
            ->assertSee('0 ujian cocok dengan &quot;geografi&quot;', false)
            ->assertSee('Tidak ada ujian yang cocok dengan "geografi"', false)
            ->assertDontSee('Belum ada nilai');
    }

    /**
     * Search, then clear the field and sort without searching again: the rows stay filtered, so
     * the title and count still name the search that filtered them, not the empty field.
     */
    public function test_sorting_after_clearing_the_search_field_keeps_the_search_title_and_count(): void
    {
        $this->gradeExams([
            ['MTK', 'Ulangan Harian: Persamaan Linear Satu Variabel', 82.5, 1],
            ['IPA', 'Ulangan Harian IPA: Bab 2 Sistem Pencernaan', 91, 3],
            ['BIN', 'Ulangan Harian: Teks Eksplanasi', 68, 5],
            ['BIG', 'Kuis Simple Present Tense', 42.5, 7],
        ]);
        $this->actingAs($this->student->user);

        $component = Livewire::test(StudentGradeIndex::class)
            ->set('query', 'pencernaan')
            ->call('search')
            ->set('query', '')
            ->set('sortCategory', 'score')
            ->call('sortBy')
            ->assertSee('Hasil pencarian')
            ->assertSee('1 ujian cocok dengan &quot;pencernaan&quot;', false)
            ->assertDontSee('Semua nilai')
            ->assertDontSee('Teks Eksplanasi');
        $this->assertSame(1, substr_count($component->html(), 'wire:key="nilai-'));

        $component->call('search')
            ->assertSee('Semua nilai')
            ->assertSee('4 ujian')
            ->assertDontSee('Hasil pencarian');
        $this->assertSame(4, substr_count($component->html(), 'wire:key="nilai-'));
    }

    /**
     * The existing sort action still works: by score, ascending after the direction toggle.
     */
    public function test_sorting_grades_by_score_orders_the_rows(): void
    {
        $this->gradeExams([
            ['MTK', 'Ulangan Harian: Persamaan Linear Satu Variabel', 82.5, 1],
            ['IPA', 'Ulangan Harian IPA: Bab 2 Sistem Pencernaan', 91, 3],
            ['BIN', 'Ulangan Harian: Teks Eksplanasi', 68, 5],
        ]);
        $this->actingAs($this->student->user);

        Livewire::test(StudentGradeIndex::class)
            ->set('sortCategory', 'score')
            ->set('order', 'asc')
            ->call('sortBy')
            ->assertSeeInOrder(['Teks Eksplanasi', 'Persamaan Linear Satu Variabel', 'Bab 2 Sistem Pencernaan'])
            ->assertSee('>Naik<', false);
    }

    /**
     * A student in class 8.2 with four subjects and no exam yet.
     */
    private function createStudentInClass(): void
    {
        $homeroomTeacher = Teacher::factory()->create(['name' => 'Sri Wahyuni, S.Pd.', 'gender' => 'Perempuan']);
        $classroom = Classroom::factory()->create(['name' => '8.2', 'grade' => '8', 'homeroom_teacher_id' => $homeroomTeacher->id]);

        $user = User::factory()->create(['name' => 'Rina Aulia Putri', 'email' => 'rina.putri@example.test']);
        $this->student = Student::factory()->for($user)->for($classroom)->create([
            'name' => 'Rina Aulia Putri',
            'gender' => 'Perempuan',
            'nis' => '2324081',
        ]);

        $this->teachings = collect([
            ['IPA', 'IPA', $homeroomTeacher],
            ['Bahasa Indonesia', 'BIN', Teacher::factory()->create(['name' => 'Ahmad Fauzi, S.Pd.'])],
            ['Bahasa Inggris', 'BIG', Teacher::factory()->create(['name' => 'Dewi Lestari, S.Pd.'])],
            ['Matematika', 'MTK', Teacher::factory()->create(['name' => 'Budi Santoso, S.Pd.'])],
        ])->mapWithKeys(fn (array $subject): array => [$subject[1] => Teaching::factory()
            ->for(Course::factory()->create(['name' => $subject[0], 'code' => $subject[1]]))
            ->for($subject[2])
            ->for($classroom)
            ->create()])->all();

        $ongoing = $this->assignExam($this->teachings['IPA'], 'Ulangan Harian IPA: Bab 4 Usaha dan Energi', ExamAssignment::factory()->ongoing());
        ExamTakerFactory::new()->for($ongoing)->for($this->student)->create(['start_at' => now()->subMinutes(10)]);
    }

    /**
     * Finished exams the student took and that are graded: [course code, title, score, days ago].
     *
     * @param  array<int, array{0: string, 1: string, 2: int|float, 3: int}>  $exams
     * @return array<int, ExamAssignment>
     */
    private function gradeExams(array $exams): array
    {
        return collect($exams)->map(function (array $exam): ExamAssignment {
            [$code, $title, $score, $daysAgo] = $exam;
            $assignment = $this->assignExam($this->teachings[$code], $title, ExamAssignment::factory()->finished());
            $attempt = ExamTakerFactory::new()->finished()->for($assignment)->for($this->student)->create([
                'start_at' => now()->subDays($daysAgo)->subHour(),
                'finished_at' => now()->subDays($daysAgo),
            ]);
            Grade::factory()->for($attempt)->create(['exam_score' => $score]);

            return $assignment;
        })->all();
    }

    /**
     * An exam with no questions (the grades page reads none), assigned and published to the
     * teaching's class.
     */
    private function assignExam(Teaching $teaching, string $title, ExamAssignmentFactory $assignmentFactory): ExamAssignment
    {
        $exam = Exam::factory()->create([
            'title' => $title,
            'teacher_id' => $teaching->teacher_id,
            'course_id' => $teaching->course_id,
        ]);

        return $assignmentFactory->published()->for($exam)->for($teaching)->create(['duration' => 90]);
    }
}
