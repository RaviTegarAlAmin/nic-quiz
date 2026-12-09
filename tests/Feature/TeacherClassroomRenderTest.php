<?php

namespace Tests\Feature;

use App\Livewire\Classroom\Teacher\ClassroomIndex;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\ExamAssignment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teaching;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\Constraints\SeeInOrder;
use Livewire\Livewire;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The teacher classrooms page (route teacher.classrooms, T034 part B) on the staff layout as a
 * teacher: no teaching, one teaching and many teachings, before and after a teaching is chosen
 * (changeCurrentTeaching). With a production build it writes each state for html-shot
 * (docs/ui/pages/teacher-classrooms-<state>-<width>.png).
 */
class TeacherClassroomRenderTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private const TEACHER_NAME = 'Budi Santoso, S.Pd.';

    private int $lastNis = 2324080;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();
    }

    public function test_the_page_renders_with_no_teaching(): void
    {
        $teacher = $this->createTeacher();

        $response = $this->actingAs($teacher->user)->get(route('teacher.classrooms'));

        $response->assertOk();
        $response->assertSee('<html lang="id">', false);
        $response->assertSee('<title>Kelas - NIC-Quiz</title>', false);
        $response->assertSee('aria-label="Menu guru"', false);
        $response->assertSee('Belum ada kelas yang Anda ajar');
        $response->assertDontSee('wire:click="changeCurrentTeaching', false);
        $response->assertDontSee('Info Pengajaran');
        $this->assertHasNoCdn($response->getContent());
        $this->writePage('teacher-classrooms-empty', $response);
    }

    public function test_the_page_renders_one_teaching_before_and_after_it_is_chosen(): void
    {
        $teacher = $this->createTeacher();
        $classroom = Classroom::factory()->create(['name' => '8.2', 'grade' => '8']);
        $teaching = $this->teach($teacher, $classroom, 'Matematika', 'MTK');
        $this->createStudents($classroom, [['Rina Aulia Putri', 'Perempuan']]);
        ExamAssignment::factory()->for($teaching)->create();

        $response = $this->actingAs($teacher->user)->get(route('teacher.classrooms'));

        $response->assertOk();
        $response->assertSee('1 pengajaran');
        $response->assertSeeInOrder(['MTK', 'Kelas 8.2', 'Matematika']);
        $response->assertSee('wire:click="changeCurrentTeaching('.$teaching->id.')"', false);
        $response->assertSee('aria-pressed="false"', false);
        $response->assertSee('Pilih satu pengajaran');
        $response->assertDontSee('Jadwal :');
        $response->assertDontSee('Rina Aulia Putri');
        $this->writePage('teacher-classrooms-one', $response);

        $component = Livewire::actingAs($teacher->user)
            ->test(ClassroomIndex::class, ['teacher' => $teacher])
            ->call('changeCurrentTeaching', $teaching->id)
            ->assertSet('currentClassroom.id', $classroom->id)
            ->assertSee('aria-pressed="true"', false);
        $this->assertHtmlSeesInOrder($component->html(), ['Kelas 8.2 · Matematika', 'Siswa', '0 laki-laki · 1 perempuan', 'Ujian', 'Daftar siswa (1)']);
        $this->assertHtmlSeesInOrder($component->html(), ['Rina Aulia Putri', '2324081', 'Perempuan', '12 Maret 2011', 'Jl. Merdeka No. 1, Cianjur']);

        $this->writeChosenState('teacher-classrooms-one-chosen', $teacher, $component->html());
    }

    public function test_the_page_renders_many_teachings_and_the_chosen_class(): void
    {
        $teacher = $this->createTeacher();
        $otherTeacher = Teacher::factory()->create(['name' => 'Sri Wahyuni, S.Pd.']);
        $classrooms = [
            '8.2' => Classroom::factory()->create(['name' => '8.2', 'grade' => '8']),
            '8.1' => Classroom::factory()->create(['name' => '8.1', 'grade' => '8']),
            '7.1' => Classroom::factory()->create(['name' => '7.1', 'grade' => '7']),
            '9.3' => Classroom::factory()->create(['name' => '9.3', 'grade' => '9']),
        ];
        $math = Course::factory()->create(['name' => 'Matematika', 'code' => 'MTK']);
        $teachings = [
            '8.2' => Teaching::factory()->for($teacher)->for($classrooms['8.2'])->for($math)->create(),
            '8.1' => Teaching::factory()->for($teacher)->for($classrooms['8.1'])->for($math)->create(),
            '7.1' => $this->teach($teacher, $classrooms['7.1'], 'Ilmu Pengetahuan Alam', 'IPA'),
            '9.3' => $this->teach($teacher, $classrooms['9.3'], 'Pendidikan Agama Islam dan Budi Pekerti', 'PAI'),
        ];
        $this->teach($otherTeacher, $classrooms['8.2'], 'Bahasa Indonesia', 'BIN');
        $this->createStudents($classrooms['8.2'], [
            ['Ahmad Rizki Pratama', 'Laki-Laki'], ['Bunga Citra Lestari', 'Perempuan'], ['Dimas Saputra', 'Laki-Laki'],
            ['Fajar Nugroho', 'Laki-Laki'], ['Galih Prakoso', 'Laki-Laki'], ['Hana Safitri', 'Perempuan'],
            ['Indah Permatasari', 'Perempuan'], ['Joko Susilo', 'Laki-Laki'], ['Kartika Sari', 'Perempuan'],
            ['Lukman Hakim', 'Laki-Laki'], ['Maya Anggraini', 'Perempuan'], ['Muhammad Naufal Al-Fatih Ramadhan Syahputra', 'Laki-Laki'],
        ]);
        $this->createStudents($classrooms['8.1'], [['Nanda Pratiwi', 'Perempuan']]);
        ExamAssignment::factory()->count(3)->for($teachings['8.2'])->create();
        ExamAssignment::factory()->for($teachings['8.1'])->create();

        $response = $this->actingAs($teacher->user)->get(route('teacher.classrooms'));

        $response->assertOk();
        $response->assertSee('4 pengajaran');
        $response->assertSeeInOrder(['Kelas 8.2', 'Matematika', 'Kelas 8.1', 'Matematika', 'Kelas 7.1', 'Ilmu Pengetahuan Alam', 'Kelas 9.3', 'Pendidikan Agama Islam dan Budi Pekerti']);
        $response->assertDontSee('Bahasa Indonesia');
        $this->assertSame(['Kelas'], $this->currentMenuItems($response->getContent()));
        $this->writePage('teacher-classrooms-many', $response);

        $component = Livewire::actingAs($teacher->user)
            ->test(ClassroomIndex::class, ['teacher' => $teacher])
            ->call('changeCurrentTeaching', $teachings['8.1']->id)
            ->call('changeCurrentTeaching', $teachings['8.2']->id)
            ->assertSet('currentTeaching.id', $teachings['8.2']->id)
            ->assertDontSee('Nanda Pratiwi');
        $this->assertHtmlSeesInOrder($component->html(), ['Kelas 8.2 · Matematika', '12', '7 laki-laki · 5 perempuan', '3', 'Daftar siswa (12)']);
        $this->assertHtmlSeesInOrder($component->html(), ['Ahmad Rizki Pratama', 'Bunga Citra Lestari', 'Muhammad Naufal Al-Fatih Ramadhan Syahputra']);
        $this->assertSame(1, substr_count($component->html(), 'aria-pressed="true"'));

        $this->writeChosenState('teacher-classrooms-many-chosen', $teacher, $component->html());
    }

    public function test_a_chosen_class_with_no_student_says_so(): void
    {
        $teacher = $this->createTeacher();
        $teaching = $this->teach($teacher, Classroom::factory()->create(['name' => '7.4', 'grade' => '7']), 'Matematika', 'MTK');

        $html = Livewire::actingAs($teacher->user)
            ->test(ClassroomIndex::class, ['teacher' => $teacher])
            ->call('changeCurrentTeaching', $teaching->id)
            ->html();

        $this->assertHtmlSeesInOrder($html, ['Kelas 7.4 · Matematika', '0 laki-laki · 0 perempuan', 'Daftar siswa (0)', 'Belum ada siswa di kelas ini.']);
    }

    /**
     * Rule 10: a student on the teacher classrooms route gets what it gets today, a 403.
     */
    public function test_a_student_on_the_teacher_classrooms_route_gets_what_it_gets_today(): void
    {
        $student = Student::factory()->for(User::factory())->for(Classroom::factory()->create(['grade' => '8']))->create();

        $this->actingAs($student->user)->get(route('teacher.classrooms'))->assertForbidden();
    }

    private function createTeacher(): Teacher
    {
        return Teacher::factory()
            ->for(User::factory()->state(['name' => self::TEACHER_NAME, 'email' => 'budi.santoso@example.test']))
            ->create(['name' => self::TEACHER_NAME]);
    }

    private function teach(Teacher $teacher, Classroom $classroom, string $courseName, string $courseCode): Teaching
    {
        return Teaching::factory()
            ->for($teacher)
            ->for($classroom)
            ->for(Course::factory()->create(['name' => $courseName, 'code' => $courseCode]))
            ->create();
    }

    /**
     * Students of the class with NIS from 2324081 up, born 12 March 2011, on Jl. Merdeka.
     *
     * @param  list<array{0: string, 1: string}>  $students  name and gender
     */
    private function createStudents(Classroom $classroom, array $students): void
    {
        foreach ($students as $index => [$name, $gender]) {
            Student::factory()
                ->for(User::factory()->state(['name' => $name]))
                ->for($classroom)
                ->create([
                    'name' => $name,
                    'gender' => $gender,
                    'nis' => (string) ++$this->lastNis,
                    'born_date' => '2011-03-12',
                    'address' => 'Jl. Merdeka No. '.($index + 1).', Cianjur',
                ]);
        }
    }

    /**
     * Write the page with a teaching chosen: the component's HTML after the action, in the staff
     * layout, served from a route named under teacher.classrooms so the menu marks "Kelas". The
     * HTML after an action carries a wire:id but no snapshot, which Livewire's script rejects; the
     * shot is static, so the wire:id is dropped.
     */
    private function writeChosenState(string $name, Teacher $teacher, string $componentHtml): void
    {
        $componentHtml = preg_replace('/\swire:id="[^"]*"/', '', $componentHtml, 1);

        Route::middleware('web')->get('/_kelas-terpilih/'.$name, fn (): string => Blade::render(
            '<x-layouts.staff title="Kelas">{!! $componentHtml !!}</x-layouts.staff>',
            ['componentHtml' => $componentHtml],
        ))->name('teacher.classrooms.'.$name);

        $response = $this->actingAs($teacher->user)->get('/_kelas-terpilih/'.$name);

        $response->assertOk();
        $this->assertSame(['Kelas'], $this->currentMenuItems($response->getContent()));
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

    private function assertHasNoCdn(string $html): void
    {
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net'] as $needle) {
            $this->assertStringNotContainsString($needle, $html);
        }
    }
}
