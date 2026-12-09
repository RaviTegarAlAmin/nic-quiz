<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The admin classrooms page (route admin.classrooms, T038) on the staff layout, as an admin: an
 * empty school, a filled one, and both lazy panels loading (x-ui.skeleton, spec rule 5). The
 * panels themselves are tested in AdminClassroomLeftPanelTest and AdminClassroomRightPanelTest.
 * With a production build it writes storage/app/ui/pages/admin-classrooms[-empty|-loading].html
 * for html-shot.
 */
class AdminClassroomPageRenderTest extends TestCase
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

    public function test_the_page_of_an_empty_school_says_so(): void
    {
        Livewire::withoutLazyLoading();

        $response = $this->actingAs($this->adminUser)->get(route('admin.classrooms'));

        $response->assertOk();
        $this->assertStaffLayout($response);
        $response->assertSeeInOrder(['Manajemen Kelas', 'Buat kelas baru', '0 kelas', 'Belum ada kelas', 'Pilih kelas untuk melihat detail']);
        $this->writePage('admin-classrooms-empty', $response);
    }

    public function test_the_page_of_a_filled_school_lists_the_classes(): void
    {
        Livewire::withoutLazyLoading();
        $teacher = Teacher::factory()->for(User::factory()->state(['name' => 'Sri Wahyuni, S.Pd.']))->create(['name' => 'Sri Wahyuni, S.Pd.']);
        foreach ([['7.1', '7', 32, $teacher->id, 30], ['7.2', '7', 32, null, 12], ['8.1', '8', 30, null, 0], ['9.1', '9', 28, null, 28]] as [$name, $grade, $capacity, $homeroomTeacherId, $studentCount]) {
            $classroom = Classroom::factory()->create(['name' => $name, 'grade' => $grade, 'capacity' => $capacity, 'homeroom_teacher_id' => $homeroomTeacherId]);
            Student::factory()->count($studentCount)->for(User::factory())->for($classroom)->create();
        }

        $response = $this->actingAs($this->adminUser)->get(route('admin.classrooms'));

        $response->assertOk();
        $this->assertStaffLayout($response);
        $response->assertSeeInOrder(['Manajemen Kelas', '4 kelas', 'Kelas 7', '7.1', '30/32 siswa', 'Sri Wahyuni, S.Pd.', '7.2', '12/32 siswa', 'Belum ditentukan', 'Kelas 8', '8.1', 'Kelas 9', '9.1', '28/28 siswa']);
        $response->assertSee('Pilih kelas untuk melihat detail');
        $response->assertDontSee('Belum ada kelas');
        $this->writePage('admin-classrooms', $response);
    }

    public function test_both_panels_show_the_skeleton_while_they_load(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.classrooms'));

        $response->assertOk();
        $this->assertStaffLayout($response);
        $response->assertSeeInOrder(['Manajemen Kelas', 'Memuat daftar kelas', 'Memuat detail kelas']);
        $this->assertStringContainsString('motion-safe:animate-pulse', $response->getContent());
        $this->writePage('admin-classrooms-loading', $response);
    }

    /**
     * Rule 10: a teacher on the admin classrooms page gets what it gets today, a 403 from EnsureAdmin.
     */
    public function test_a_teacher_on_the_admin_classrooms_page_gets_what_it_gets_today(): void
    {
        $teacher = Teacher::factory()->for(User::factory())->create();

        $this->actingAs($teacher->user)->get(route('admin.classrooms'))->assertForbidden();
    }

    /**
     * Staff layout with the admin menu, Kelas marked as the current page, one show-toast bridge
     * at most (the left panel's) and nothing from the old layout or a CDN.
     */
    private function assertStaffLayout(TestResponse $response): void
    {
        $html = $response->getContent();

        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('<title>Manajemen Kelas - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu admin"', $html);
        $this->assertStringContainsString('aria-label="Pemberitahuan"', $html);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('admin.classrooms'), '#').'" wire:navigate\s+aria-current="page"#', $html);
        $this->assertLessThanOrEqual(1, substr_count($html, 'x-on:show-toast.window'));
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net', '<x-header', 'bg-gray-200'] as $needle) {
            $this->assertStringNotContainsString($needle, $html);
        }
    }
}
