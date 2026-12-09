<?php

namespace Tests\Feature;

use App\Livewire\Admin\Classroom\AddClassroom;
use App\Livewire\Admin\Classroom\EditClassroom;
use App\Livewire\Admin\Classroom\IndexLeftPanel;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Tests\TestCase;

/**
 * The left panel of the admin classrooms page and the add and edit classroom forms (T038 part B)
 * on the B2 components: the panel empty and filled, its skeleton placeholder, and the Livewire
 * actions createClassroom, addClassroom and editClassroom still working with the new views.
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

    public function test_add_classroom_renders_on_the_b2_form_and_asks_first(): void
    {
        $html = Livewire::test(AddClassroom::class)->assertOk()->html();

        $this->assertStringContainsString('Tambah kelas', $html);
        $this->assertMatchesRegularExpression('#<label\s+for="tambah-kelas-nama"[^>]*>\s*Nama kelas#', $html);
        $this->assertMatchesRegularExpression('#<label\s+for="tambah-kelas-kapasitas"[^>]*>\s*Kapasitas#', $html);
        $this->assertMatchesRegularExpression('#<label\s+for="tambah-kelas-tingkat"[^>]*>\s*Tingkat#', $html);
        $this->assertStringContainsString("\$dispatch('open-modal', 'tambah-kelas')", $html);
        $this->assertSame(1, substr_count($html, 'role="alertdialog"'));
        $this->assertStringContainsString('Tambah kelas baru?', $html);
        $this->assertStringContainsString('$wire.addClassroom()', $html);
        $this->assertHasNoOldParts($html);
    }

    public function test_add_classroom_still_works(): void
    {
        $this->expectRedirectToTheMissingRoute(fn () => Livewire::test(AddClassroom::class)
            ->set('name', '9D')
            ->set('grade', '9')
            ->set('capacity', 32)
            ->call('addClassroom'));

        $this->assertDatabaseHas('classrooms', ['name' => '9D', 'grade' => '9', 'capacity' => 32]);
    }

    public function test_edit_classroom_renders_with_the_current_values_and_still_works(): void
    {
        $classroom = Classroom::factory()->create(['grade' => '7', 'name' => '7B', 'capacity' => 30]);

        $component = Livewire::test(EditClassroom::class, ['classroom' => $classroom])->assertOk();
        $html = $component->html();

        $this->assertMatchesRegularExpression('#<label\s+for="ubah-kelas-'.$classroom->id.'-nama"[^>]*>\s*Nama kelas#', $html);
        $this->assertStringContainsString('id="ubah-kelas-'.$classroom->id.'-tingkat"', $html);
        $this->assertStringContainsString('wire:submit="editClassroom"', $html);
        $this->assertStringContainsString('Simpan perubahan', $html);
        $this->assertHasNoOldParts($html);

        $component->assertSet('name', '7B');
        $this->expectRedirectToTheMissingRoute(fn () => $component
            ->set('name', '8B')
            ->set('grade', '8')
            ->set('capacity', 28)
            ->call('editClassroom'));

        $this->assertDatabaseHas('classrooms', ['id' => $classroom->id, 'name' => '8B', 'grade' => '8', 'capacity' => 28]);
    }

    /**
     * AddClassroom and EditClassroom save, then redirect to admin.classrooms.index, a route that no
     * longer exists (the page is admin.classrooms). That is the state before this task and is left
     * as it is (front end only); the save itself is what these tests prove still works.
     */
    private function expectRedirectToTheMissingRoute(callable $action): void
    {
        try {
            $action();
            $this->fail('The action was expected to stop at the missing admin.classrooms.index route.');
        } catch (RouteNotFoundException $exception) {
            $this->assertStringContainsString('admin.classrooms.index', $exception->getMessage());
        }
    }

    private function assertHasNoOldParts(string $html): void
    {
        foreach (['x-form', 'x-submit-button', 'toast-legacy', 'bg-gray-', 'text-gray-', 'secondary-', 'warning-', 'bg-white'] as $oldPart) {
            $this->assertStringNotContainsString($oldPart, $html, "Old part {$oldPart} is still in the view.");
        }
    }
}
