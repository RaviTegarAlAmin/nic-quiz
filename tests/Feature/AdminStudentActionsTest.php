<?php

namespace Tests\Feature;

use App\Livewire\Admin\Student\AddStudent;
use App\Livewire\Admin\Student\EditStudent;
use App\Livewire\Admin\Student\IndexStudent;
use App\Livewire\Admin\Student\Upload;
use App\Models\Admin;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * T039 part A: with the rebuilt Data Siswa views, adding, editing, deleting and uploading
 * students still work through the same Livewire actions (addStudent, updateStudent,
 * openDeleteModal + deleteStudent, import), with the same events and toasts.
 */
class AdminStudentActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    private Classroom $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create();
        Admin::factory()->create(['name' => 'Admin Sekolah', 'user_id' => $this->adminUser->id]);
        $this->classroom = Classroom::factory()->create(['name' => '8B', 'grade' => '8']);
    }

    public function test_adding_a_student_still_works(): void
    {
        Livewire::actingAs($this->adminUser)->test(AddStudent::class, ['classroomId' => $this->classroom->id])
            ->set('name', 'Nadia Putri Ramadhani')
            ->set('gender', 'Perempuan')
            ->set('born_date', '2012-03-14')
            ->set('address', 'Jl. Dago Atas, Coblong')
            ->call('addStudent')
            ->assertHasNoErrors()
            ->assertDispatched('refresh-table')
            ->assertDispatched('show-toast', fn (string $name, array $params): bool => $params[0]['type'] === 'success')
            ->assertSet('name', null);

        $this->assertDatabaseHas('students', [
            'name' => 'Nadia Putri Ramadhani',
            'gender' => 'Perempuan',
            'born_date' => '2012-03-14',
            'address' => 'Jl. Dago Atas, Coblong',
            'classroom_id' => $this->classroom->id,
        ]);
    }

    public function test_adding_a_student_with_a_short_address_shows_the_error_and_saves_nothing(): void
    {
        $html = Livewire::actingAs($this->adminUser)->test(AddStudent::class, ['classroomId' => $this->classroom->id])
            ->set('name', 'Nadia Putri Ramadhani')
            ->set('gender', 'Perempuan')
            ->set('born_date', '2012-03-14')
            ->set('address', 'Jl.')
            ->call('addStudent')
            ->assertHasErrors(['address' => 'min'])
            ->html();

        $this->assertStringContainsString('Alamat terlalu pendek', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertDatabaseMissing('students', ['name' => 'Nadia Putri Ramadhani']);
    }

    public function test_editing_a_student_still_works(): void
    {
        $student = $this->createStudent('Aulia Rahma');

        Livewire::actingAs($this->adminUser)->test(EditStudent::class, ['studentId' => $student->id])
            ->assertSet('name', 'Aulia Rahma')
            ->set('name', 'Aulia Rahma Putri')
            ->set('address', 'Jl. Cempaka Putih No. 4, Coblong')
            ->call('updateStudent')
            ->assertHasNoErrors()
            ->assertDispatched('refresh-table')
            ->assertDispatched('close-edit-modal')
            ->assertDispatched('show-toast', fn (string $name, array $params): bool => $params[0]['type'] === 'success');

        $student->refresh();
        $this->assertSame('Aulia Rahma Putri', $student->name);
        $this->assertSame('Jl. Cempaka Putih No. 4, Coblong', $student->address);
        $this->assertSame('Aulia Rahma Putri', $student->user->name);
    }

    public function test_the_edit_panel_closes_when_the_edit_reports_back(): void
    {
        $student = $this->createStudent('Aulia Rahma');

        Livewire::actingAs($this->adminUser)->test(IndexStudent::class)
            ->call('changeCurrentClassroom', $this->classroom->id)
            ->call('openEditModal', $student->id)
            ->assertSet('modalEdit', true)
            ->assertSet('formStudentId', $student->id)
            ->dispatch('close-edit-modal')
            ->assertSet('modalEdit', false);
    }

    public function test_deleting_a_student_still_works(): void
    {
        $student = $this->createStudent('Bagas Pratama');
        $otherStudent = $this->createStudent('Citra Ayu Lestari');

        Livewire::actingAs($this->adminUser)->test(IndexStudent::class)
            ->call('changeCurrentClassroom', $this->classroom->id)
            ->call('openDeleteModal', $student->id)
            ->assertSet('modalDelete', true)
            ->call('deleteStudent')
            ->assertSet('modalDelete', false)
            ->assertSet('formStudentId', null)
            ->assertDispatched('refresh-table')
            ->assertDispatched('show-toast', fn (string $name, array $params): bool => $params[0]['message'] === 'Siswa Berhasil Dihapus');

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
        $this->assertDatabaseHas('students', ['id' => $otherStudent->id]);
    }

    public function test_uploading_an_excel_file_still_imports_the_students(): void
    {
        $file = $this->studentWorkbook([
            ['2024011299', 'Rani Saputri', 'Perempuan', 'Jl. Cihampelas, Coblong'],
            ['2024011300', 'Muhammad Rizky', 'Laki-Laki', 'Jl. Sukaluyu, Cibeunying Kaler'],
        ]);

        Livewire::actingAs($this->adminUser)->test(Upload::class)
            ->set('excelFile', $file)
            ->assertHasNoErrors()
            ->call('import')
            ->assertHasNoErrors()
            ->assertSet('excelFile', null)
            ->assertDispatched('close-upload-modal')
            ->assertDispatched('refresh-table')
            ->assertDispatched('show-toast', fn (string $name, array $params): bool => $params[0]['type'] === 'success');

        $this->assertDatabaseHas('students', ['nis' => '2024011299', 'name' => 'Rani Saputri', 'classroom_id' => $this->classroom->id]);
        $this->assertDatabaseHas('students', ['nis' => '2024011300', 'name' => 'Muhammad Rizky', 'gender' => 'Laki-Laki']);
    }

    public function test_uploading_a_file_that_is_not_excel_shows_the_error_on_the_drop_zone(): void
    {
        $html = Livewire::actingAs($this->adminUser)->test(Upload::class)
            ->set('excelFile', UploadedFile::fake()->create('siswa.pdf', 12, 'application/pdf'))
            ->call('import')
            ->assertHasErrors('excelFile')
            ->html();

        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="impor-siswa-file-error', $html);
        $this->assertSame(0, Student::count());
    }

    public function test_the_upload_dialog_closes_when_the_upload_reports_back(): void
    {
        Livewire::actingAs($this->adminUser)->test(IndexStudent::class)
            ->call('openUploadModal')
            ->assertSet('modalUpload', true)
            ->dispatch('close-upload-modal')
            ->assertSet('modalUpload', false);
    }

    private function createStudent(string $name): Student
    {
        return Student::factory()->for(User::factory()->state(['name' => $name]))->for($this->classroom)->create(['name' => $name]);
    }

    /**
     * An .xlsx in the shape StudentsImport reads: the class name in B1, headings in row 4, students
     * from row 5.
     *
     * @param  list<array{0: string, 1: string, 2: string, 3: string}>  $rows
     */
    private function studentWorkbook(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'Kelas');
        $sheet->setCellValue('B1', $this->classroom->name);
        $sheet->fromArray(['NIS', 'Nama', 'Gender', 'Alamat'], null, 'A4');
        foreach ($rows as $index => $row) {
            $sheet->setCellValueExplicit('A'.(5 + $index), $row[0], DataType::TYPE_STRING);
            $sheet->fromArray(array_slice($row, 1), null, 'B'.(5 + $index));
        }

        $path = tempnam(sys_get_temp_dir(), 'siswa').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return UploadedFile::fake()->createWithContent('siswa.xlsx', (string) file_get_contents($path));
    }
}
