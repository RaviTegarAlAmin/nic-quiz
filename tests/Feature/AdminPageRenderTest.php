<?php

namespace Tests\Feature;

use App\Models\Admin;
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
 * Renders every admin page of docs/specs/m3-student-pages.md (table "Admin") as an admin, with
 * factory data, and, when a production build exists, writes each page to
 * storage/app/ui/pages/before/<page>.html for html-shot: the pages as they are before T033,
 * T038 and T039 rebuild them (see docs/ui/README.md, "Pages").
 */
class AdminPageRenderTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();
        Livewire::withoutLazyLoading();

        $this->createAdminWithSchool();
    }

    public function test_the_admin_dashboard_renders(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Admin');
        $response->assertSee('Daftar Kelas');
        $response->assertSee('Sri Wahyuni, S.Pd.');
        $response->assertSee('Jadwal Pelajaran');
        $response->assertSeeInOrder(['Kelas 7', 'Kelas 8', 'Kelas 9']);
        $response->assertSee('Istirahat');
        $this->writePage('before/admin-dashboard', $response);
    }

    public function test_the_admin_classrooms_page_renders(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.classrooms'));

        $response->assertOk();
        $response->assertSee('Manajemen Kelas');
        $response->assertSeeInOrder(['7.1', '8.2']);
        $this->writePage('before/admin-classrooms', $response);
    }

    public function test_the_admin_students_page_renders(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.students.index'));

        $response->assertOk();
        $response->assertSee('Data Siswa');
        $response->assertSeeInOrder(['8.2', '6 Siswa']);
        $this->writePage('before/admin-students', $response);
    }

    public function test_the_admin_teachers_page_renders(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.teachers.index'));

        $response->assertOk();
        $response->assertSee('Data Guru');
        $response->assertSee('Direktori Guru');
        $response->assertSee('Sri Wahyuni, S.Pd.');
        $response->assertSee('Budi Santoso, S.Pd.');
        $this->writePage('before/admin-teachers', $response);
    }

    /**
     * Rule 10: a teacher on an admin route gets what it gets today, a 403 from EnsureAdmin.
     */
    public function test_a_teacher_on_an_admin_route_gets_what_it_gets_today(): void
    {
        $teacher = Teacher::where('name', 'Budi Santoso, S.Pd.')->sole();

        $this->actingAs($teacher->user)->get(route('admin.students.index'))->assertForbidden();
    }

    /**
     * An admin, and a school of five classes in grades 7 to 9 (one without a homeroom teacher),
     * six teachers, five subjects taught in every class, students in every class but 9.1, and
     * a week of periods (three lessons and a break a day) with lessons scheduled for 7.1 and 8.2.
     */
    private function createAdminWithSchool(): void
    {
        $this->adminUser = User::factory()->create(['name' => 'Admin Tata Usaha', 'email' => 'admin@example.test']);
        Admin::factory()->create(['name' => 'Admin Tata Usaha', 'user_id' => $this->adminUser->id, 'gender' => 'Perempuan']);

        $teachers = collect([
            ['Sri Wahyuni, S.Pd.', 'Perempuan'],
            ['Budi Santoso, S.Pd.', 'Laki-Laki'],
            ['Ahmad Fauzi, S.Pd.', 'Laki-Laki'],
            ['Dewi Lestari, S.Pd.', 'Perempuan'],
            ['Hendra Gunawan, S.Pd.', 'Laki-Laki'],
            ['Nur Aisyah, S.Pd.', 'Perempuan'],
        ])->map(fn (array $teacher, int $index): Teacher => Teacher::factory()
            ->for(User::factory()->state(['name' => $teacher[0]]))
            ->create([
                'name' => $teacher[0],
                'gender' => $teacher[1],
                'nip' => '19850312201001'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'born_date' => now()->subYears(30 + 4 * $index)->startOfDay(),
                'address' => 'Jl. Merdeka No. '.($index + 3).', Cianjur',
            ]));

        $classrooms = collect([
            ['7.1', '7', 0],
            ['7.2', '7', 1],
            ['8.1', '8', 2],
            ['8.2', '8', 3],
            ['9.1', '9', null],
        ])->mapWithKeys(fn (array $classroom): array => [$classroom[0] => Classroom::factory()->create([
            'name' => $classroom[0],
            'grade' => $classroom[1],
            'homeroom_teacher_id' => $classroom[2] === null ? null : $teachers[$classroom[2]]->id,
        ])]);

        $studentNames = [
            '7.1' => ['Lukman Hakim', 'Maya Anggraini', 'Nanda Pratiwi', 'Oki Setiawan'],
            '7.2' => ['Putri Rahmawati', 'Raka Aditya', 'Salsa Nabila'],
            '8.1' => ['Galih Prakoso', 'Hana Safitri', 'Joko Susilo', 'Kartika Sari', 'Tegar Wibowo'],
            '8.2' => ['Rina Aulia Putri', 'Ahmad Rizki Pratama', 'Bunga Citra Lestari', 'Dimas Saputra', 'Fajar Nugroho', 'Indah Permatasari'],
        ];
        $girls = ['Maya Anggraini', 'Nanda Pratiwi', 'Putri Rahmawati', 'Salsa Nabila', 'Hana Safitri', 'Kartika Sari', 'Rina Aulia Putri', 'Bunga Citra Lestari', 'Indah Permatasari'];
        $nis = 2324080;
        foreach ($studentNames as $classroomName => $names) {
            foreach ($names as $name) {
                Student::factory()
                    ->for(User::factory()->state(['name' => $name]))
                    ->for($classrooms[$classroomName])
                    ->create([
                        'name' => $name,
                        'gender' => in_array($name, $girls, true) ? 'Perempuan' : 'Laki-Laki',
                        'nis' => (string) ++$nis,
                    ]);
            }
        }

        $courses = collect([
            ['Matematika', 'MTK', 1],
            ['IPA', 'IPA', 0],
            ['Bahasa Indonesia', 'IND', 2],
            ['Bahasa Inggris', 'ENG', 3],
            ['Pendidikan Pancasila', 'PKN', 4],
        ]);
        $teachings = [];
        foreach ($courses as [$courseName, $courseCode, $teacherIndex]) {
            $course = Course::factory()->create(['name' => $courseName, 'code' => $courseCode]);
            foreach ($classrooms as $classroomName => $classroom) {
                $teachings[$classroomName][$courseCode] = Teaching::factory()->for($course)->for($teachers[$teacherIndex])->for($classroom)->create();
            }
        }

        $lessons = [
            '7.1' => ['IPA', 'MTK', 'IND', 'ENG', 'PKN', 'MTK'],
            '8.2' => ['MTK', 'IPA', 'ENG', 'IND', 'MTK', 'PKN'],
        ];
        $lessonIndex = 0;
        foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $day) {
            foreach ([['1', '07:00:00', 40, 'lecture'], ['2', '07:40:00', 40, 'lecture'], ['I', '08:20:00', 20, 'break'], ['3', '08:40:00', 40, 'lecture']] as [$code, $startAt, $duration, $type]) {
                $period = Period::forceCreate(['day' => $day, 'start_at' => $startAt, 'duration' => $duration, 'type' => $type, 'code' => $code]);
                if ($type === 'lecture' && in_array($day, ['Senin', 'Selasa'], true)) {
                    foreach ($lessons as $classroomName => $codes) {
                        Schedule::create(['teaching_id' => $teachings[$classroomName][$codes[$lessonIndex]]->id, 'period_id' => $period->id]);
                    }
                    $lessonIndex++;
                }
            }
        }
    }
}
