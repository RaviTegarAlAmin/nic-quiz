<?php

namespace Tests\Feature;

use App\Livewire\Admin\Classroom\IndexLeftPanel;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The left panel of the admin classrooms page (T038 part B) on the B2 components: the panel empty
 * and filled, its skeleton placeholder, and the Livewire action createClassroom still working
 * with the new view.
 */
class AdminClassroomLeftPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_left_panel_renders_empty_with_the_form_and_an_empty_state(): void
    {
        $html = Livewire::test(IndexLeftPanel::class)->assertOk()->html();

        $this->assertStringContainsString('aria-controls="buat-kelas-form"', $html);
        $this->assertStringContainsString('Buat kelas baru', $html);
        $this->assertStringContainsString('wire:submit="createClassroom"', $html);
        $this->assertMatchesRegularExpression('#<label\s+for="kelas-baru-nama"[^>]*>\s*Nama kelas#', $html);
        $this->assertMatchesRegularExpression('#<label\s+for="kelas-baru-tingkat"[^>]*>\s*Tingkat#', $html);
        $this->assertMatchesRegularExpression('#<label\s+for="kelas-baru-kapasitas"[^>]*>\s*Kapasitas#', $html);
        foreach ([7, 8, 9] as $gradeLevel) {
            $this->assertStringContainsString('<option value="'.$gradeLevel.'" >Kelas '.$gradeLevel.'</option>', $html);
        }
        $this->assertStringContainsString('0 kelas', $html);
        $this->assertStringContainsString('Belum ada kelas', $html);
        $this->assertStringNotContainsString('classroom-selected', $html);
        $this->assertStringContainsString("\$dispatch('toast'", $html);
        $this->assertStringContainsString('const isRepeat = lastToast !== null && lastToast.type === relayed.type && lastToast.message === relayed.message && now - lastToast.at < 1000; if (! isRepeat)', $html);
        $this->assertHasNoOldParts($html);
    }

    public function test_the_left_panel_lists_classrooms_by_grade_as_named_buttons(): void
    {
        $teacher = Teacher::factory()->create(['name' => 'Siti Aminah, S.Pd.']);
        $withTeacher = Classroom::factory()->create(['grade' => '7', 'name' => '7A', 'capacity' => 2, 'homeroom_teacher_id' => $teacher->id]);
        Student::factory()->count(2)->create(['classroom_id' => $withTeacher->id]);
        $withoutTeacher = Classroom::factory()->create(['grade' => '9', 'name' => '9B', 'capacity' => 30]);

        $html = Livewire::test(IndexLeftPanel::class)->assertOk()->html();

        $this->assertStringContainsString('2 kelas', $html);
        $this->assertStringNotContainsString('Belum ada kelas', $html);
        $this->assertMatchesRegularExpression('#Kelas 7</h3>.*7A.*Siti Aminah, S\.Pd\..*Kelas 9</h3>.*9B.*Belum ditentukan#s', $html);
        $this->assertSame(2, substr_count($html, "\$dispatch('classroom-selected'"));
        foreach ([$withTeacher, $withoutTeacher] as $classroom) {
            $this->assertMatchesRegularExpression(
                '#<button type="button"[^>]*x-bind:aria-pressed="selectedClassroom === '.$classroom->id.' \?[^>]*classroomId: '.$classroom->id.' \}\)">\s*<span[^>]*>\s*<span[^>]*>'.$classroom->name.'</span>#',
                $html,
            );
            $this->assertStringContainsString('aria-label="Keterisian kelas '.$classroom->name.'"', $html);
        }
        $this->assertStringContainsString('2/2 siswa', $html);
        $this->assertStringContainsString('0/30 siswa', $html);
        $this->assertDoesNotMatchRegularExpression('#<button[^>]*>(?:(?!</button>).)*<div#s', $html);
        $this->assertHasNoOldParts($html);
    }

    public function test_the_left_panel_placeholder_uses_the_skeleton(): void
    {
        $html = view('livewire.admin.classroom.index-left-panel-placeholder')->render();

        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('Memuat daftar kelas', $html);
        $this->assertGreaterThanOrEqual(10, substr_count($html, 'bg-rule-soft'));
        $this->assertStringNotContainsString('bg-gray-', $html);
    }

    public function test_create_classroom_still_works_from_the_left_panel(): void
    {
        Livewire::test(IndexLeftPanel::class)
            ->set('name', '8C')
            ->set('grade', 8)
            ->set('capacity', 30)
            ->call('createClassroom')
            ->assertHasNoErrors()
            ->assertDispatched('show-toast')
            ->assertSet('name', null)
            ->assertSee('8C');

        $this->assertDatabaseHas('classrooms', ['name' => '8C', 'grade' => '8', 'capacity' => 30]);
    }

    public function test_create_classroom_shows_the_errors_next_to_the_fields(): void
    {
        $html = Livewire::test(IndexLeftPanel::class)
            ->call('createClassroom')
            ->assertHasErrors(['name', 'grade', 'capacity'])
            ->html();

        $this->assertStringContainsString('id="kelas-baru-nama-error"', $html);
        $this->assertStringContainsString('Nama kelas wajib diisi.', $html);
        $this->assertStringContainsString('Tingkat kelas wajib dipilih.', $html);
        $this->assertStringContainsString('Kapasitas wajib diisi.', $html);
        $this->assertDatabaseCount('classrooms', 0);
    }

    public function test_the_left_panel_drops_a_deleted_classroom_and_shows_a_new_homeroom_teacher(): void
    {
        $kept = Classroom::factory()->create(['grade' => '7', 'name' => '7A']);
        $deleted = Classroom::factory()->create(['grade' => '8', 'name' => '8A']);

        Livewire::test(IndexLeftPanel::class)
            ->dispatch('classroom-deleted', classroomId: $deleted->id)
            ->assertDontSee('8A')
            ->dispatch('homeroom-teacher-edited', classroom: [
                'id' => $kept->id,
                'homeroom_teacher_id' => 5,
                'homeroom_teacher_name' => 'Budi Santoso, S.Pd.',
            ])
            ->assertSeeInOrder(['7A', 'Budi Santoso, S.Pd.'])
            ->assertSee('1 kelas');
    }

    private function assertHasNoOldParts(string $html): void
    {
        foreach (['x-form', 'x-submit-button', 'toast-legacy', 'bg-gray-', 'text-gray-', 'secondary-', 'warning-', 'bg-white'] as $oldPart) {
            $this->assertStringNotContainsString($oldPart, $html, "Old part {$oldPart} is still in the view.");
        }
    }
}
