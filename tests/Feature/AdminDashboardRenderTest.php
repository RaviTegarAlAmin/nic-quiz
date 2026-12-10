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
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The admin dashboard (route admin.dashboard, T038 part A) on the staff layout, as an admin:
 * an empty school, a filled one, and the lazy placeholder (x-ui.skeleton, spec rule 5).
 * F-33: the class picker of the schedule is buttons, not clickable spans. With a production
 * build it writes storage/app/ui/pages/admin-dashboard[-empty|-loading].html for html-shot.
 */
class AdminDashboardRenderTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();

        $this->adminUser = User::factory()->create(['name' => 'Admin Tata Usaha']);
        Admin::factory()->create(['name' => 'Admin Tata Usaha', 'user_id' => $this->adminUser->id, 'gender' => 'Perempuan']);
    }

    public function test_the_dashboard_of_an_empty_school_says_so(): void
    {
        Livewire::withoutLazyLoading();

        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertOk();
        $this->assertStaffLayout($response);
        $response->assertSeeInOrder(['Dashboard Admin', '0', 'Siswa', '0', 'Guru', '0', 'Kelas', '0', 'Mata pelajaran']);
        $response->assertSeeInOrder(['Daftar Kelas', 'Belum ada kelas', 'Kelas ditambahkan di halaman Kelas.']);
        $response->assertSeeInOrder(['Jadwal Pelajaran', 'Belum ada jadwal', 'Jadwal muncul setelah kelas dan jam pelajaran dibuat.']);
        $response->assertDontSee('Memuat jadwal');
        $this->writePage('admin-dashboard-empty', $response);
    }

    public function test_the_dashboard_of_a_filled_school(): void
    {
        Livewire::withoutLazyLoading();
        $this->createSchool();

        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertOk();
        $this->assertStaffLayout($response);
        $html = $response->getContent();

        $response->assertSeeInOrder(['10', 'Siswa', '3', 'Guru', '4', 'Kelas', '3', 'Mata pelajaran']);
        $response->assertSeeInOrder([
            'Daftar Kelas', 'Kelas', 'Tingkat', 'Wali kelas', 'Siswa', 'Kapasitas', 'Terisi',
            '7.1', 'Sri Wahyuni, S.Pd.', '4', '4', '100%',
            '7.2', 'Budi Santoso, S.Pd.',
            '8.2', 'Ahmad Fauzi, S.Pd.', '6',
            '9.1', 'Belum ditentukan', '0', '0%',
        ]);
        $this->assertStringContainsString('aria-label="Kelas 7.1 terisi"', $html);

        // Grade tabs, then the class tabs of each grade: real buttons (F-33), no clickable span.
        $response->assertSeeInOrder(['Jadwal Pelajaran', 'Kelas 7', 'Kelas 8', 'Kelas 9']);
        $this->assertMatchesRegularExpression('#<button type="button" role="tab" id="jadwal-tingkat-tab-1"[^>]*aria-selected="true"#', $html);
        foreach (['7' => ['7.1', '7.2'], '8' => ['8.2'], '9' => ['9.1']] as $grade => $classNames) {
            $this->assertStringContainsString('aria-label="Pilih kelas tingkat '.$grade.'"', $html);
            foreach ($classNames as $className) {
                $this->assertMatchesRegularExpression('#role="tab" id="jadwal-kelas-'.$grade.'-tab-\d+"[\s\S]*?<span>'.preg_quote($className, '#').'</span>#', $html);
            }
        }
        $this->assertStringNotContainsString('<span x-on:click', $html);

        // The week of 7.1 is shown first: lessons with start and end, a break, an empty period.
        $response->assertSeeInOrder(['aria-label="Jadwal kelas 7.1"', 'aria-label="Senin"', 'IPA', '07.00–07.40', 'MTK', '07.40–08.20', 'Istirahat', '08.20', 'Belum diisi', '08.40'], false);
        $response->assertSee('aria-label="Jadwal kelas 8.2"', false);
        $this->writePage('admin-dashboard', $response);
    }

    public function test_the_placeholder_uses_the_skeleton_while_the_dashboard_loads(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertOk();
        $this->assertStaffLayout($response);
        $response->assertSee('aria-busy="true"', false);
        $response->assertSee('Memuat dashboard');
        $response->assertSeeInOrder(['Dashboard Admin', 'Daftar Kelas', 'Jadwal Pelajaran']);
        $this->assertStringContainsString('motion-safe:animate-pulse', $response->getContent());
        $this->writePage('admin-dashboard-loading', $response);
    }

    /**
     * Rule 5: the placeholder is built from x-ui.skeleton only, with no random row counts.
     */
    public function test_the_placeholder_view_has_no_hand_made_pulse(): void
    {
        $source = File::get(resource_path('views/livewire/admin/dashboard/main-placeholder.blade.php'));

        $this->assertStringContainsString('<x-ui.skeleton', $source);
        $this->assertStringNotContainsString('animate-pulse', $source);
        $this->assertStringNotContainsString('rand(', $source);
    }

    /**
     * Rule 10: a teacher on the admin dashboard gets what it gets today, a 403 from EnsureAdmin.
     */
    public function test_a_teacher_on_the_admin_dashboard_gets_what_it_gets_today(): void
    {
        $teacher = Teacher::factory()->for(User::factory())->create();

        $this->actingAs($teacher->user)->get(route('admin.dashboard'))->assertForbidden();
    }

    /**
     * Staff layout with the admin menu, Dashboard marked as the current page, nothing from a CDN.
     */
    private function assertStaffLayout(TestResponse $response): void
    {
        $html = $response->getContent();

        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('<title>Dashboard - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu admin"', $html);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('admin.dashboard'), '#').'" wire:navigate\s+aria-current="page"#', $html);
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net'] as $cdn) {
            $this->assertStringNotContainsString($cdn, $html);
        }
    }

    /**
     * Four classes (9.1 without a homeroom teacher, 7.1 full at a capacity of 4), three teachers,
     * three subjects taught in every class, ten students, and a Monday of two lessons, a break
     * and an empty period, with lessons scheduled for 7.1 and 8.2.
     */
    private function createSchool(): void
    {
        $teachers = collect(['Sri Wahyuni, S.Pd.', 'Budi Santoso, S.Pd.', 'Ahmad Fauzi, S.Pd.'])
            ->map(fn (string $name): Teacher => Teacher::factory()->for(User::factory()->state(['name' => $name]))->create(['name' => $name]));

        $classrooms = collect([
            ['8.2', '8', 2, 32],
            ['7.2', '7', 1, 32],
            ['9.1', '9', null, 32],
            ['7.1', '7', 0, 4],
        ])->mapWithKeys(fn (array $classroom): array => [$classroom[0] => Classroom::factory()->create([
            'name' => $classroom[0],
            'grade' => $classroom[1],
            'homeroom_teacher_id' => $classroom[2] === null ? null : $teachers[$classroom[2]]->id,
            'capacity' => $classroom[3],
        ])]);

        foreach (['7.1' => 4, '8.2' => 6] as $classroomName => $studentCount) {
            Student::factory()->count($studentCount)->for(User::factory())->for($classrooms[$classroomName])->create();
        }

        $teachings = [];
        foreach ([['Matematika', 'MTK', 0], ['IPA', 'IPA', 1], ['Bahasa Indonesia', 'IND', 2]] as [$courseName, $courseCode, $teacherIndex]) {
            $course = Course::factory()->create(['name' => $courseName, 'code' => $courseCode]);
            foreach ($classrooms as $classroomName => $classroom) {
                $teachings[$classroomName][$courseCode] = Teaching::factory()->for($course)->for($teachers[$teacherIndex])->for($classroom)->create();
            }
        }

        $lessons = ['7.1' => ['IPA', 'MTK'], '8.2' => ['MTK', 'IND']];
        foreach ([['1', '07:00:00', 40, 'lecture'], ['2', '07:40:00', 40, 'lecture'], ['I', '08:20:00', 20, 'break'], ['3', '08:40:00', 40, 'lecture']] as $index => [$code, $startAt, $duration, $type]) {
            $period = Period::forceCreate(['day' => 'Senin', 'start_at' => $startAt, 'duration' => $duration, 'type' => $type, 'code' => $code]);
            if ($index < 2) {
                foreach ($lessons as $classroomName => $codes) {
                    Schedule::create(['teaching_id' => $teachings[$classroomName][$codes[$index]]->id, 'period_id' => $period->id]);
                }
            }
        }
    }
}
