<?php

namespace Tests\Feature;

use App\Livewire\Exam\AddExam;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\Question;
use App\Models\Teacher;
use App\Models\Teaching;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\Constraints\SeeInOrder;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * T035 part A: the teacher's exam list (route exams) with its add-exam dialog and a delete
 * confirm per exam, the new-exam page (exams.create) and the exam detail (exams.show), on the
 * staff layout. Empty, one exam and many; each dialog open; the add-exam action and the delete
 * route still work with the new views; another teacher's exam shows nothing (rule 10). With a
 * production build it writes storage/app/ui/pages/teacher-exam*.html for html-shot.
 */
class TeacherExamPagesPartATest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private Teacher $teacher;

    private Course $math;

    private Course $science;

    /**
     * @var array<string, Teaching>
     */
    private array $teachings = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();
        Model::preventLazyLoading();

        $this->teacher = $this->createTeacher('Budi Santoso, S.Pd.');
        $this->math = Course::factory()->create(['name' => 'Matematika', 'code' => 'MTK']);
        $this->science = Course::factory()->create(['name' => 'IPA', 'code' => 'IPA']);
        foreach (['7.1' => $this->science, '8.1' => $this->math, '8.2' => $this->math] as $classroomName => $course) {
            $classroom = Classroom::factory()->create(['name' => $classroomName, 'grade' => $classroomName[0]]);
            $this->teachings[$classroomName] = Teaching::factory()->for($course)->for($this->teacher)->for($classroom)->create();
        }
    }

    protected function tearDown(): void
    {
        Model::preventLazyLoading(false);

        parent::tearDown();
    }

    public function test_the_exam_list_without_exams_says_so_and_offers_the_add_dialog(): void
    {
        $otherExam = $this->createOtherTeachersExam();

        $response = $this->actingAs($this->teacher->user)->get(route('exams'));

        $response->assertOk();
        $this->assertStaffLayout($response->getContent(), 'Daftar Ujian');
        $response->assertSeeInOrder(['Daftar Ujian', 'Belum ada ujian. Buat ujian, isi soalnya, lalu tugaskan ke kelas.', 'Tambah Ujian']);
        $response->assertSeeInOrder(['Belum ada ujian', 'Ujian yang Anda buat muncul di sini.', 'Buat ujian pertama']);
        $this->assertAddExamDialog($response);
        $response->assertDontSee('Ujian Guru Lain');
        $response->assertDontSee(route('exams.destroy', $otherExam));
        $response->assertDontSee('role="alertdialog"', false);
        $this->writePage('teacher-exams-empty', $response);
    }

    public function test_the_exam_list_with_one_exam(): void
    {
        $exam = $this->createExam('Ulangan Harian: Persamaan Linear Satu Variabel', $this->math, multipleChoice: 3, essay: 1);
        ExamAssignment::factory()->ongoing()->published()->for($exam)->for($this->teachings['8.2'])->create();
        ExamAssignment::factory()->notStarted()->state(['published' => false])->for($exam)->for($this->teachings['8.1'])->create();
        $this->createOtherTeachersExam();

        $response = $this->actingAs($this->teacher->user)->get(route('exams'));

        $response->assertOk();
        $this->assertStaffLayout($response->getContent(), 'Daftar Ujian');
        $response->assertSee('1 ujian, 1 sudah ditugaskan ke kelas.');
        $response->assertSeeInOrder([
            'Judul ujian', 'Mapel', 'Soal', 'Ditugaskan', 'Dibuat', 'Aksi',
            'Ulangan Harian: Persamaan Linear Satu Variabel', 'MTK', 'Matematika',
            '3 pilihan ganda', '1 esai', '2 penugasan', 'kelas 8.1 dan 8.2',
        ]);
        $this->assertNamedRowActions($response, $exam, 'Ulangan Harian: Persamaan Linear Satu Variabel');
        $this->assertDeleteConfirm($response, $exam, 'Ulangan Harian: Persamaan Linear Satu Variabel', 2);
        $this->assertAddExamDialog($response);
        $response->assertDontSee('Ujian Guru Lain');
        $this->writePage('teacher-exams-one', $response);
    }

    public function test_the_exam_list_with_many_exams_newest_first(): void
    {
        $titles = [
            ['Ulangan Harian IPA: Bab 1 Zat dan Wujudnya', $this->science, ['7.1']],
            ['Ulangan Harian IPA: Bab 2 Suhu dan Kalor', $this->science, ['7.1']],
            ['Ulangan Harian IPA: Bab 3 Gaya dan Gerak', $this->science, []],
            ['Ulangan Harian: Persamaan Linear Satu Variabel', $this->math, ['8.1', '8.2']],
            ['Ulangan Harian: Sistem Persamaan Linear Dua Variabel', $this->math, ['8.2']],
            ['Kuis Bilangan Bulat', $this->math, []],
            ['Penilaian Tengah Semester Matematika Kelas 8 Semester Ganjil Tahun Pelajaran 2026/2027', $this->math, ['8.1', '8.2']],
        ];
        $exams = [];
        foreach ($titles as $index => [$title, $course, $classroomNames]) {
            $exam = $this->createExam($title, $course, multipleChoice: 10 + $index, essay: $index % 3, createdAt: Carbon::parse('2026-11-02 08:00')->addDays($index));
            foreach ($classroomNames as $classroomName) {
                ExamAssignment::factory()->finished()->published()->for($exam)->for($this->teachings[$classroomName])->create();
            }
            $exams[] = $exam;
        }
        $this->createOtherTeachersExam();

        $response = $this->actingAs($this->teacher->user)->get(route('exams'));

        $response->assertOk();
        $this->assertStaffLayout($response->getContent(), 'Daftar Ujian');
        $response->assertSee('7 ujian, 5 sudah ditugaskan ke kelas.');
        $response->assertSeeInOrder([
            'Penilaian Tengah Semester Matematika Kelas 8', '16 pilihan ganda', '0 esai', '2 penugasan', 'kelas 8.1 dan 8.2',
            'Kuis Bilangan Bulat', 'Belum ditugaskan',
            'Ulangan Harian: Sistem Persamaan Linear Dua Variabel', '1 penugasan', 'kelas 8.2',
            'Ulangan Harian: Persamaan Linear Satu Variabel',
            'Ulangan Harian IPA: Bab 3 Gaya dan Gerak', 'Belum ditugaskan',
            'Ulangan Harian IPA: Bab 2 Suhu dan Kalor',
            'Ulangan Harian IPA: Bab 1 Zat dan Wujudnya', '10 pilihan ganda', 'kelas 7.1',
        ]);
        foreach ($exams as $exam) {
            $this->assertNamedRowActions($response, $exam, $exam->title);
            $response->assertSee('id="dialog-hapus-ujian-'.$exam->id.'"', false);
        }
        $this->assertSame(count($exams), substr_count($response->getContent(), 'role="alertdialog"'));
        $response->assertDontSee('Ujian Guru Lain');
        $this->writePage('teacher-exams', $response);

        $this->writeWithDialogOpen('teacher-exams-add-open', $response, 'tambah-ujian');
        $this->writeWithDialogOpen('teacher-exams-delete-open', $response, 'hapus-ujian-'.$exams[6]->id);
    }

    /**
     * The add-exam dialog with its validation messages: the component re-renders in place, so the
     * dialog (Alpine state outside the component) stays open and shows the errors.
     */
    public function test_the_add_exam_form_shows_its_validation_messages(): void
    {
        $courses = $this->teacherCourses();

        $component = Livewire::actingAs($this->teacher->user)
            ->test(AddExam::class, ['courses' => $courses])
            ->set('title', 'UH')
            ->call('addExam')
            ->assertHasErrors(['title' => 'min', 'courseId' => 'required'])
            ->assertSee('Judul ujian minimal harus terdiri dari 5 karakter.')
            ->assertSee('Mata pelajaran wajib dipilih.');

        $html = $component->html();
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="judul-ujian-baru-error', $html);
        $this->assertSame(0, Exam::query()->count());

        $this->writeComponentInDialog('teacher-exams-add-errors', $html);
    }

    public function test_adding_an_exam_still_works_with_the_new_form(): void
    {
        $component = Livewire::actingAs($this->teacher->user)
            ->test(AddExam::class, ['courses' => $this->teacherCourses()]);

        $component->assertSeeHtml('wire:submit="addExam"')
            ->assertSeeHtml('wire:model.blur="title"')
            ->assertSeeHtml('wire:model="courseId"')
            ->assertSeeHtml('<option value="'.$this->math->id.'" >Matematika</option>')
            ->assertSeeHtml('<option value="'.$this->science->id.'" >IPA</option>');

        $component->set('title', 'Kuis Pecahan Desimal')
            ->set('courseId', (string) $this->math->id)
            ->call('addExam')
            ->assertHasNoErrors()
            ->assertRedirect(route('exams'));

        $this->assertDatabaseHas('exams', [
            'title' => 'Kuis Pecahan Desimal',
            'course_id' => $this->math->id,
            'teacher_id' => $this->teacher->id,
        ]);
    }

    public function test_the_delete_form_behind_the_confirm_still_deletes_the_exam(): void
    {
        $exam = $this->createExam('Kuis Bilangan Bulat', $this->math, multipleChoice: 2, essay: 0);

        $html = $this->actingAs($this->teacher->user)->get(route('exams'))->getContent();
        $this->assertMatchesRegularExpression(
            '#<form id="form-hapus-ujian-'.$exam->id.'" action="'.preg_quote(route('exams.destroy', $exam), '#').'" method="POST"#',
            $html,
        );
        $this->assertStringContainsString('<input type="hidden" name="_method" value="DELETE">', $html);

        $this->actingAs($this->teacher->user)
            ->delete(route('exams.destroy', $exam))
            ->assertRedirect(route('exams'));

        $this->assertModelMissing($exam);
    }

    public function test_the_new_exam_page(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('exams.create'));

        $response->assertOk();
        $this->assertStaffLayout($response->getContent(), 'Buat Ujian');
        $response->assertSeeInOrder(['Daftar ujian', 'Buat ujian baru', 'Data ujian', 'Judul ujian', 'Mata pelajaran', 'Pilih mata pelajaran', 'Matematika', 'IPA', 'Buat ujian']);
        $response->assertSee('href="'.route('exams').'"', false);
        $response->assertSee('wire:submit="addExam"', false);
        $this->writePage('teacher-exam-create', $response);
    }

    public function test_the_new_exam_page_of_a_teacher_without_subjects_says_where_they_come_from(): void
    {
        $teacher = $this->createTeacher('Dewi Lestari, S.Pd.');

        $response = $this->actingAs($teacher->user)->get(route('exams.create'));

        $response->assertOk();
        $response->assertSee('Anda belum mengajar mapel apa pun. Mapel yang Anda ajar diatur oleh admin sekolah.');
        $response->assertDontSee('Matematika');
    }

    public function test_the_exam_detail_of_an_own_exam(): void
    {
        $exam = $this->createExam('Ulangan Harian: Persamaan Linear Satu Variabel', $this->math, multipleChoice: 3, essay: 1, createdAt: Carbon::parse('2026-11-02 08:15'));

        $response = $this->actingAs($this->teacher->user)->get(route('exams.show', $exam));

        $response->assertOk();
        $this->assertStaffLayout($response->getContent(), 'Detail Ujian');
        $response->assertDontSee('Exam Detail Here');
        $response->assertSeeInOrder([
            'Daftar ujian', 'Ulangan Harian: Persamaan Linear Satu Variabel',
            'Data ujian', 'Dibuat', '2 Nov 2026, 08.15', 'Terakhir diubah',
            'Langkah berikutnya', 'Soal', 'Sunting soal', 'Penugasan', 'Tugaskan ke kelas', 'Nilai', 'Lihat nilai',
        ]);
        $response->assertSee('href="'.route('exams.edit', $exam).'"', false);
        $response->assertSee('href="'.route('exams.assignments.index', ['exam' => $exam->id]).'"', false);
        $response->assertSee('href="'.route('teacher.exams.grade.index', $exam).'"', false);
        $this->writePage('teacher-exam-show', $response);
    }

    /**
     * Rule 10: the route has no owner check and the old view showed nothing of the exam, so
     * another teacher's exam shows neither its title nor an action.
     */
    public function test_the_exam_detail_of_another_teachers_exam_shows_nothing_of_it(): void
    {
        $otherExam = $this->createOtherTeachersExam();

        $response = $this->actingAs($this->teacher->user)->get(route('exams.show', $otherExam));

        $response->assertOk();
        $response->assertSee('Ujian ini bukan milik Anda');
        $response->assertDontSee('Ujian Guru Lain');
        $response->assertDontSee(route('exams.edit', $otherExam));
        $response->assertDontSee(route('exams.assignments.index', ['exam' => $otherExam->id]));
        $response->assertDontSee(route('teacher.exams.grade.index', $otherExam));
        $this->writePage('teacher-exam-show-other', $response);
    }

    public function test_the_part_a_views_left_the_old_layout(): void
    {
        foreach (['exam/teacher', 'exam/create', 'exam/show'] as $view) {
            $source = File::get(resource_path("views/{$view}.blade.php"));
            $this->assertStringContainsString('<x-layouts.staff', $source, $view);
            $this->assertStringNotContainsString('layout.main', $source, $view);
        }
        $form = File::get(resource_path('views/livewire/exam/add-exam.blade.php'));
        foreach (['x-card', 'x-form-input', 'x-submit-button', 'x-label'] as $oldComponent) {
            $this->assertStringNotContainsString('<'.$oldComponent, $form);
        }
    }

    private function createTeacher(string $name): Teacher
    {
        return Teacher::factory()
            ->for(User::factory()->state(['name' => $name]))
            ->create(['name' => $name]);
    }

    private function createExam(string $title, Course $course, int $multipleChoice, int $essay, ?Carbon $createdAt = null): Exam
    {
        $exam = Exam::factory()->create([
            'title' => $title,
            'teacher_id' => $this->teacher->id,
            'course_id' => $course->id,
            'created_at' => $createdAt ?? Carbon::parse('2026-11-02 08:00'),
            'updated_at' => $createdAt ?? Carbon::parse('2026-11-02 08:00'),
        ]);
        Question::factory()->count($multipleChoice)->multipleChoice()->for($exam)->create(['teacher_id' => $this->teacher->id]);
        Question::factory()->count($essay)->essay()->for($exam)->create(['teacher_id' => $this->teacher->id]);

        return $exam;
    }

    /**
     * Another teacher's class and exam, which this teacher's list must not show.
     */
    private function createOtherTeachersExam(): Exam
    {
        $otherTeacher = $this->createTeacher('Siti Rahmawati, S.Pd.');
        $english = Course::factory()->create(['name' => 'Bahasa Inggris', 'code' => 'BIG']);
        $teaching = Teaching::factory()->for($english)->for($otherTeacher)->for(Classroom::factory()->create(['name' => '9.3', 'grade' => '9']))->create();
        $exam = Exam::factory()->create(['title' => 'Ujian Guru Lain', 'teacher_id' => $otherTeacher->id, 'course_id' => $english->id]);
        ExamAssignment::factory()->ongoing()->published()->for($exam)->for($teaching)->create();

        return $exam;
    }

    /**
     * The subjects the teacher teaches, as ExamController passes them to the form.
     */
    private function teacherCourses(): Collection
    {
        return Course::query()->whereHas('teachings', fn ($query) => $query->where('teacher_id', $this->teacher->id))->get();
    }

    private function assertStaffLayout(string $html, string $title): void
    {
        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('<title>'.$title.' - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu guru"', $html);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('exams'), '#').'" wire:navigate\s+aria-current="page"#', $html);
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net'] as $cdn) {
            $this->assertStringNotContainsString($cdn, $html);
        }
    }

    private function assertAddExamDialog(TestResponse $response): void
    {
        $response->assertSee('x-on:click="$dispatch(\'open-modal\', \'tambah-ujian\')"', false);
        $response->assertSee('id="dialog-tambah-ujian"', false);
        $response->assertSeeInOrder(['Tambah ujian', 'Beri judul dan pilih mapelnya.', 'Judul ujian', 'Mata pelajaran', 'Buat ujian']);
        $response->assertSee('wire:submit="addExam"', false);
    }

    /**
     * Edit, assign and delete are a link, a link and a button whose names say which exam.
     */
    private function assertNamedRowActions(TestResponse $response, Exam $exam, string $title): void
    {
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(route('exams.edit', $exam), '#').'"\s+aria-label="Sunting soal '.preg_quote(e($title), '#').'"#', $html);
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(route('exams.assignments.index', ['exam' => $exam->id]), '#').'"\s+aria-label="Tugaskan '.preg_quote(e($title), '#').' ke kelas"#', $html);
        $this->assertMatchesRegularExpression('#<button type="button"[^>]*aria-label="Hapus ujian '.preg_quote(e($title), '#').'"[^>]*x-on:click="\$dispatch\(\'open-modal\', \'hapus-ujian-'.$exam->id.'\'\)"#s', $html);
        $response->assertSee('href="'.route('teacher.exams.grade.index', $exam).'"', false);
    }

    private function assertDeleteConfirm(TestResponse $response, Exam $exam, string $title, int $assignmentCount): void
    {
        $html = $response->getContent();
        $this->assertStringContainsString('id="dialog-hapus-ujian-'.$exam->id.'"', $html);
        $this->assertThat(array_map(e(...), [
            'Hapus ujian ini?', $title, "dihapus beserta semua soalnya, {$assignmentCount} penugasannya ke kelas, serta jawaban dan nilai siswa.",
            'Ini tidak bisa dibatalkan.', 'Batal', 'Ya, hapus ujian',
        ]), new SeeInOrder(substr($html, strpos($html, 'id="dialog-hapus-ujian-'.$exam->id.'"'))));
        $this->assertMatchesRegularExpression('#<button type="submit"[^>]*form="form-hapus-ujian-'.$exam->id.'"#', $html);
    }

    /**
     * Write the page with one dialog open, the way it looks after its button was pressed: the
     * dialog's Alpine state starts open instead of closed.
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

    /**
     * Write the exam list with the add dialog open and the form's HTML after a failed submit in
     * it. The HTML after an action carries a wire:id but no snapshot, which Livewire's script
     * rejects; the shot is static, so the wire:id is dropped.
     */
    private function writeComponentInDialog(string $name, string $componentHtml): void
    {
        $componentHtml = preg_replace('/\swire:id="[^"]*"/', '', $componentHtml, 1);

        $response = $this->actingAs($this->teacher->user)->get(route('exams'));
        $content = preg_replace_callback('#<form\b[^>]*wire:submit="addExam".*?</form>#s', fn (): string => $componentHtml, $response->getContent(), 1, $count);
        $this->assertSame(1, $count);

        $this->writeWithDialogOpen($name, TestResponse::fromBaseResponse(new Response($content)), 'tambah-ujian');
    }
}
