<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Period;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teaching;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * Renders the student classroom page (route student.classrooms.index, T018 part B) with
 * factory data: filled, empty and the loading placeholder. With a production build each page
 * is written to storage/app/ui/pages/<page>.html for html-shot, as StudentPageRenderTest does.
 */
class StudentClassroomPageRenderTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();
    }

    /**
     * Filled: class 8.2 with a homeroom teacher who also teaches, four subjects (two with
     * periods), eight students of both genders.
     */
    public function test_the_classroom_page_shows_the_class_its_teachers_and_its_students(): void
    {
        Livewire::withoutLazyLoading();
        $student = $this->createFilledClassroom();

        $response = $this->actingAs($student->user)->get(route('student.classrooms.index'));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('<title>Kelas - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu siswa"', $html);
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('student.classrooms.index'), '#').'"[^>]*aria-current="page"#', $html);
        $response->assertSee('<h1 class="m-0 min-w-0 text-title font-bold leading-tight [font-stretch:85%]">Kelas 8.2</h1>', false);
        $response->assertSee('Tingkat 8 · Wali kelas Sri Wahyuni, S.Pd.');
        $response->assertSee('Guru dan mata pelajaran (4)');
        $response->assertSee('Daftar siswa (8)');
        $this->assertSame(4, substr_count($html, 'wire:key="guru-'));
        $this->assertSame(8, substr_count($html, 'wire:key="siswa-'));
        $response->assertSeeInOrder(['Ahmad Fauzi, S.Pd.', 'Budi Santoso, S.Pd.', 'Dewi Lestari, S.Pd.', 'Sri Wahyuni, S.Pd.']);
        $response->assertSee('3 jam pelajaran/minggu');
        $response->assertSee('2 jam pelajaran/minggu');
        $this->assertSame(2, substr_count($html, 'Jadwal belum ada'));
        $this->assertSame(1, substr_count($html, '>Wali kelas</span>'));
        $response->assertSee('4 guru mengajar di kelas ini.');
        $response->assertSee('<span class="sr-only">Perempuan</span>', false);
        $response->assertSee('<span class="sr-only">Laki-laki</span>', false);
        $this->assertSame(1, preg_match_all('#<tr wire:key="siswa-\d+"\s+data-selected\s*>#', $html));
        $this->assertMatchesRegularExpression('#<tr wire:key="siswa-'.$student->id.'"\s+data-selected\s*>#', $html);
        $response->assertSee('2324081');
        $response->assertDontSee('T.A. 2025/2026');
        $response->assertDontSee('Belum Ditentukan');
        $this->assertStringNotContainsString('bg-gray-', $html);
        $this->assertStringNotContainsString('lucide', $html);

        preg_match_all('#<span class="[^"]*row-span-2[^"]*">(\d+)</span>#', $html, $stats);
        $this->assertSame(['8', '4', '4'], $stats[1]);
        $this->writePage('student-classroom', $response);
    }

    /**
     * Empty: a student alone in class 7.1, with no homeroom teacher and no teaching.
     */
    public function test_the_classroom_page_renders_a_class_without_teachers_or_homeroom_teacher(): void
    {
        Livewire::withoutLazyLoading();
        $classroom = Classroom::factory()->create(['name' => '7.1', 'grade' => '7', 'homeroom_teacher_id' => null]);
        $user = User::factory()->create(['name' => 'Bagas Wicaksono']);
        $student = Student::factory()->for($user)->for($classroom)->create(['name' => 'Bagas Wicaksono', 'gender' => 'Laki-Laki', 'nis' => '2425001']);

        $response = $this->actingAs($student->user)->get(route('student.classrooms.index'));

        $response->assertOk();
        $html = $response->getContent();
        $response->assertSee('Kelas 7.1');
        $response->assertSee('Tingkat 7 · Wali kelas belum ditentukan');
        $response->assertSee('Guru dan mata pelajaran (0)');
        $response->assertSee('Belum ada guru');
        $response->assertSee('setelah sekolah mengatur jadwal mengajar kelasmu');
        $response->assertDontSee('guru mengajar di kelas ini');
        $this->assertStringNotContainsString('wire:key="guru-', $html);
        $this->assertSame(1, substr_count($html, 'wire:key="siswa-'));
        $response->assertSee('Bagas Wicaksono');
        $response->assertSee('Kamu');
        $this->writePage('student-classroom-empty', $response);
    }

    /**
     * The page is lazy: the first response is the layout with the skeleton placeholder (spec
     * rule 5), no spinner, no old grey blocks and no numbers.
     */
    public function test_the_classroom_placeholder_uses_the_skeleton(): void
    {
        $student = $this->createFilledClassroom();

        $response = $this->actingAs($student->user)->get(route('student.classrooms.index'));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('aria-label="Menu siswa"', $html);

        preg_match('#<main id="konten".*?</main>#s', $html, $main);
        $this->assertNotEmpty($main);
        $this->assertStringContainsString('aria-busy="true"', $main[0]);
        $this->assertStringContainsString('role="status"', $main[0]);
        $this->assertStringContainsString('Memuat data kelas', $main[0]);
        $this->assertGreaterThan(20, substr_count($main[0], 'bg-rule-soft motion-safe:animate-pulse'));
        $this->assertStringNotContainsString('animate-spin', $main[0]);
        $this->assertStringNotContainsString('bg-gray-', $main[0]);
        $this->assertDoesNotMatchRegularExpression('#>\s*\d+([.,]\d+)?\s*<#', $main[0]);
        $response->assertDontSee('Sri Wahyuni');
        $this->writePage('student-classroom-loading', $response);
    }

    /**
     * Class 8.2: Sri Wahyuni is the homeroom teacher and teaches IPA; three more teachers.
     * IPA has three periods a week, Matematika two, the others none.
     */
    private function createFilledClassroom(): Student
    {
        $homeroomTeacher = Teacher::factory()->create(['name' => 'Sri Wahyuni, S.Pd.', 'gender' => 'Perempuan']);
        $classroom = Classroom::factory()->create(['name' => '8.2', 'grade' => '8', 'homeroom_teacher_id' => $homeroomTeacher->id]);

        $user = User::factory()->create(['name' => 'Rina Aulia Putri']);
        $student = Student::factory()->for($user)->for($classroom)->create([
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
            ['IPA', 'IPA', $homeroomTeacher, 3],
            ['Bahasa Indonesia', 'BIN', Teacher::factory()->create(['name' => 'Ahmad Fauzi, S.Pd.', 'gender' => 'Laki-Laki']), 0],
            ['Bahasa Inggris', 'BIG', Teacher::factory()->create(['name' => 'Dewi Lestari, S.Pd.', 'gender' => 'Perempuan']), 0],
            ['Matematika', 'MTK', Teacher::factory()->create(['name' => 'Budi Santoso, S.Pd.', 'gender' => 'Laki-Laki']), 2],
        ]);

        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        foreach ($teachings as [$courseName, $courseCode, $teacher, $periodCount]) {
            $teaching = Teaching::factory()
                ->for(Course::factory()->create(['name' => $courseName, 'code' => $courseCode]))
                ->for($teacher)
                ->for($classroom)
                ->create();

            for ($period = 0; $period < $periodCount; $period++) {
                $periodRow = Period::forceCreate(['day' => $days[$period], 'start_at' => '07:30:00', 'duration' => 40]);
                Schedule::create(['teaching_id' => $teaching->id, 'period_id' => $periodRow->id]);
            }
        }

        return $student;
    }
}
