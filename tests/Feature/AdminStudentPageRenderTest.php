<?php

namespace Tests\Feature;

use App\Livewire\Admin\Student\AddStudent;
use App\Livewire\Admin\Student\IndexStudent;
use App\Livewire\Admin\Student\IndexStudentDataTable;
use App\Livewire\Admin\Student\Upload;
use App\Models\Admin;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\Constraints\SeeInOrder;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The admin students page (route admin.students.index, T039 part A), the mockup's Data Siswa on
 * the staff layout, as an admin: an empty school, no class chosen, a class with no students, one
 * page, several pages, and each dialog open (Tambah Siswa with an error, Sunting Data Siswa,
 * Impor data siswa, Hapus siswa). With a production build it writes
 * storage/app/ui/pages/admin-students*.html for html-shot.
 */
class AdminStudentPageRenderTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    /**
     * The mockup's first ten names (option-b2-tinta.html, Data Siswa), in name order.
     *
     * @var list<array{0: string, 1: string, 2: string}>
     */
    private const MOCKUP_STUDENTS = [
        ['Adi Nugroho', 'Laki-Laki', 'Jl. Kenanga, Sukajadi'],
        ['Aulia Rahma', 'Perempuan', 'Jl. Cempaka Putih, Coblong'],
        ['Bagas Pratama', 'Laki-Laki', 'Gg. Melati, Cicendo'],
        ['Citra Ayu Lestari', 'Perempuan', 'Jl. Dago Atas, Coblong'],
        ['Dimas Saputra', 'Laki-Laki', 'Jl. Pasirkaliki, Cicendo'],
        ['Fajar Hidayat', 'Laki-Laki', 'Jl. Setiabudi, Sukasari'],
        ['Intan Permatasari', 'Perempuan', 'Jl. Gegerkalong Hilir, Sukasari'],
        ['Muhammad Rizky', 'Laki-Laki', 'Jl. Sukaluyu, Cibeunying Kaler'],
        ['Nabila Zahra', 'Perempuan', 'Jl. Tubagus Ismail, Coblong'],
        ['Rani Saputri', 'Perempuan', 'Jl. Cihampelas, Coblong'],
    ];

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();

        $this->adminUser = User::factory()->create(['name' => 'Admin Sekolah']);
        Admin::factory()->create(['name' => 'Admin Sekolah', 'user_id' => $this->adminUser->id, 'gender' => 'Perempuan']);
    }

    public function test_the_page_of_a_school_without_classes_says_so(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.students.index'));

        $response->assertOk();
        $this->assertStaffLayout($response);
        $response->assertSeeInOrder(['Data Siswa', 'Siswa', 'di 0 kelas', 'Belum ada kelas', 'Buat kelas dulu di halaman Kelas.']);
        $response->assertDontSee('Tambah Siswa');
        $response->assertDontSee('Impor Excel');
        $this->writePage('admin-students-empty', $response);
    }

    public function test_the_page_asks_for_a_class_first_and_offers_each_class_in_the_toolbar(): void
    {
        $this->createSchool(firstClassStudents: 34);

        $response = $this->actingAs($this->adminUser)->get(route('admin.students.index'));

        $response->assertOk();
        $this->assertStaffLayout($response);
        $response->assertSeeInOrder(['Data Siswa', '40', 'di 3 kelas', 'role="search"', 'Pilih kelas', '7A (0 siswa)', '8B (34 siswa)', '9C (6 siswa)', 'Belum ada kelas dipilih', 'Pilih kelas di atas'], false);
        // Spec rule 10: no action before a class is chosen, as before.
        $response->assertDontSee('Tambah Siswa');
        $response->assertDontSee('Impor Excel');
        $this->writePage('admin-students-no-class', $response);
    }

    public function test_a_class_without_students_shows_the_empty_table(): void
    {
        $this->createSchool(firstClassStudents: 0);
        $emptyClassroom = Classroom::where('name', '7A')->firstOrFail();

        $page = Livewire::actingAs($this->adminUser)->test(IndexStudent::class)
            ->call('changeCurrentClassroom', $emptyClassroom->id);
        $html = $page->html();

        $this->assertHtmlSeesInOrder($html, ['Data Siswa', 'Impor Excel', 'Ekspor', 'Tambah Siswa', 'kelas 7A', '0 / 0', 'Kelas 7A, 0 siswa', 'Belum ada siswa di kelas ini.']);
        $this->assertStringNotContainsString('Halaman siswa', $html);
        $this->writeState('class-empty', $html);
    }

    public function test_a_class_on_one_page_lists_every_student_without_a_pager(): void
    {
        $classroom = $this->createSchool(firstClassStudents: 0)['9C'];

        $html = Livewire::actingAs($this->adminUser)->test(IndexStudent::class)
            ->call('changeCurrentClassroom', $classroom->id)
            ->html();

        $this->assertHtmlSeesInOrder($html, ['Data Siswa', 'Kelas 9C, 6 siswa', 'Nama', 'L/P', 'NIS', 'Alamat', 'Aksi', 'Adi Nugroho', 'Sunting Adi Nugroho', 'Hapus Adi Nugroho', 'Dimas Saputra', 'Fajar Hidayat', 'Menampilkan 1–6 dari 6 siswa']);
        $this->assertStringNotContainsString('aria-label="Halaman siswa"', $html);
        $this->assertStringContainsString('wire:click="$parent.openEditModal(', $html);
        $this->assertStringContainsString('wire:click="$parent.openDeleteModal(', $html);
        $this->writeState('one-page', $html);
    }

    public function test_a_class_on_several_pages_shows_ten_rows_and_the_pager(): void
    {
        $classroom = $this->createSchool(firstClassStudents: 34)['8B'];

        $html = Livewire::actingAs($this->adminUser)->test(IndexStudent::class)
            ->call('changeCurrentClassroom', $classroom->id)
            ->html();

        $this->assertHtmlSeesInOrder($html, ['Data Siswa', '40', 'di 3 kelas', '34', 'kelas 8B', '16 / 18', 'Kelas 8B, 34 siswa', ...array_column(self::MOCKUP_STUDENTS, 0), 'Menampilkan 1–10 dari 34 siswa', 'Halaman siswa', 'Halaman 1', 'Halaman 4']);
        $this->assertSame(10, substr_count($html, 'openEditModal('));
        $this->assertStringContainsString('aria-current="page" aria-label="Halaman 1"', $html);
        $this->assertStringContainsString("wire:click=\"gotoPage(2, 'page')\"", $html);
        $this->writeState('', $html);
    }

    public function test_the_last_page_holds_the_remaining_rows(): void
    {
        $classroom = $this->createSchool(firstClassStudents: 34)['8B'];

        $html = Livewire::actingAs($this->adminUser)->test(IndexStudentDataTable::class, ['classroomId' => $classroom->id])
            ->call('gotoPage', 4)
            ->assertOk()
            ->html();

        $this->assertStringContainsString('Menampilkan 31–34 dari 34 siswa', $html);
        $this->assertSame(4, substr_count($html, 'openEditModal('));
        $this->assertStringContainsString('aria-current="page" aria-label="Halaman 4"', $html);
    }

    public function test_the_add_panel_opens_on_the_class_and_shows_an_error_beside_its_field(): void
    {
        $classroom = $this->createSchool(firstClassStudents: 34)['8B'];

        $pageHtml = Livewire::actingAs($this->adminUser)->test(IndexStudent::class)
            ->call('changeCurrentClassroom', $classroom->id)
            ->set('modalform', true)
            ->html();
        $formHtml = Livewire::test(AddStudent::class, ['classroomId' => $classroom->id])
            ->set('name', 'Nadia Putri Ramadhani')
            ->set('gender', 'Perempuan')
            ->set('born_date', '2012-03-14')
            ->set('address', 'Jl.')
            ->call('addStudent')
            ->assertHasErrors(['address' => 'min'])
            ->html();
        // HTML from a request after mount has a wire:id but no snapshot, which Livewire's script
        // cannot boot; without the id the form is static, which is all the written page needs.
        $formHtml = preg_replace('/\swire:id="[^"]*"/', '', $formHtml, 1);
        $html = $this->withChildren($pageHtml, [$this->tableHtml($classroom), $formHtml, $this->uploadHtml()]);

        $this->assertHtmlSeesInOrder($html, ['role="dialog"', 'Tambah Siswa', 'Masuk ke kelas 8B. NIS dibuat otomatis setelah disimpan.', 'id="form-tambah-siswa"', 'Periksa 1 isian sebelum menyimpan.', 'Nama', 'Nadia Putri Ramadhani', 'Jenis Kelamin', 'Tanggal Lahir', 'Alamat', 'aria-invalid="true"', 'Alamat terlalu pendek', 'form="form-tambah-siswa"', 'Tambahkan Siswa', 'Reset']);
        $this->assertStringContainsString('$wire.entangle(&#039;modalform&#039;)', $html);
        $this->assertStringContainsString('x-on:reset="$wire.resetForm()"', $html);
        $this->writeState('panel-add', $html);
    }

    public function test_the_edit_panel_opens_with_the_student_filled_in(): void
    {
        $classroom = $this->createSchool(firstClassStudents: 34)['8B'];
        $student = Student::where('name', 'Aulia Rahma')->firstOrFail();

        $pageHtml = Livewire::actingAs($this->adminUser)->test(IndexStudent::class)
            ->call('changeCurrentClassroom', $classroom->id)
            ->call('openEditModal', $student->id)
            ->assertSet('modalEdit', true)
            ->html();
        $html = $this->withChildren($pageHtml, [$this->tableHtml($classroom), $this->addHtml($classroom), $this->uploadHtml()]);

        $this->assertHtmlSeesInOrder($html, ['Sunting Data Siswa', 'id="form-sunting-siswa"', 'Aulia Rahma', 'Perempuan', $student->born_date, 'Jl. Cempaka Putih, Coblong', 'form="form-sunting-siswa"', 'Ubah Data Siswa', 'Reset']);
        $this->assertStringContainsString('$wire.entangle(&#039;modalEdit&#039;)', $html);
        $this->writeState('panel-edit', $html);
    }

    public function test_the_upload_dialog_opens_with_the_drop_zone(): void
    {
        $classroom = $this->createSchool(firstClassStudents: 34)['8B'];

        $pageHtml = Livewire::actingAs($this->adminUser)->test(IndexStudent::class)
            ->call('changeCurrentClassroom', $classroom->id)
            ->call('openUploadModal')
            ->assertSet('modalUpload', true)
            ->html();
        $html = $this->withChildren($pageHtml, [$this->tableHtml($classroom), $this->addHtml($classroom), $this->uploadHtml()]);

        $this->assertStringContainsString('$wire.entangle(&#039;modalUpload&#039;)', $html);
        $this->assertHtmlSeesInOrder($html, ['Impor data siswa', 'Nama kelas dibaca dari sel B1', 'File Excel siswa', 'type="file"', 'wire:model="excelFile"', 'accept=".xlsx,.xls"', 'Seret file ke sini', 'Impor']);
        $this->assertStringContainsString('Format .xlsx atau .xls, paling besar 10 MB.', $html);
        $this->writeState('panel-upload', $html);
    }

    public function test_the_delete_confirmation_names_the_student_and_the_class(): void
    {
        $classroom = $this->createSchool(firstClassStudents: 34)['8B'];
        $student = Student::where('name', 'Bagas Pratama')->firstOrFail();

        $pageHtml = Livewire::actingAs($this->adminUser)->test(IndexStudent::class)
            ->call('changeCurrentClassroom', $classroom->id)
            ->call('openDeleteModal', $student->id)
            ->assertSet('modalDelete', true)
            ->html();
        $html = $this->withChildren($pageHtml, [$this->tableHtml($classroom), $this->addHtml($classroom), $this->uploadHtml()]);

        $this->assertHtmlSeesInOrder($html, ['role="alertdialog"', 'Hapus siswa?', 'Bagas Pratama', 'dihapus dari kelas 8B. Tindakan ini tidak dapat dibatalkan.', 'Batal', 'Ya, hapus']);
        $this->assertStringContainsString('$wire.deleteStudent()', html_entity_decode($html, ENT_QUOTES));
        $this->writeState('panel-delete', $html);
    }

    /**
     * On a request after the one that mounted them, Livewire::test renders the child components
     * as empty stubs (<form wire:id="..."></form>, the child's root tag). Fill the stubs, in page order, with the
     * children's own HTML, so the page is whole.
     *
     * @param  list<string>  $childHtmls
     */
    private function withChildren(string $pageHtml, array $childHtmls): string
    {
        $stub = '#<([a-z]+) wire:id="([^"]+)"></\1>#';
        foreach ($childHtmls as $childHtml) {
            // The child takes the stub's id: the page's snapshot names its children by those ids.
            $pageHtml = preg_replace_callback($stub, fn (array $match): string => preg_replace('/wire:id="[^"]*"/', 'wire:id="'.$match[2].'"', $childHtml, 1), $pageHtml, 1);
        }

        $this->assertDoesNotMatchRegularExpression($stub, $pageHtml);

        return $pageHtml;
    }

    private function tableHtml(Classroom $classroom): string
    {
        return Livewire::test(IndexStudentDataTable::class, ['classroomId' => $classroom->id])->html();
    }

    private function addHtml(Classroom $classroom): string
    {
        return Livewire::test(AddStudent::class, ['classroomId' => $classroom->id])->html();
    }

    private function uploadHtml(): string
    {
        return Livewire::test(Upload::class)->html();
    }

    /**
     * Rule 10: a teacher on the admin students page gets what it gets today, a 403 from EnsureAdmin.
     */
    public function test_a_teacher_on_the_admin_students_page_gets_what_it_gets_today(): void
    {
        $teacher = Teacher::factory()->for(User::factory())->create();

        $this->actingAs($teacher->user)->get(route('admin.students.index'))->assertForbidden();
    }

    /**
     * Three classes: 7A empty, 8B with $firstClassStudents (16 boys, 18 girls at 34, the mockup's
     * first ten names first), 9C with six of the mockup's names.
     *
     * @return array<string, Classroom>
     */
    private function createSchool(int $firstClassStudents): array
    {
        $classrooms = [];
        foreach (['7A' => '7', '8B' => '8', '9C' => '9'] as $name => $grade) {
            $classrooms[$name] = Classroom::factory()->create(['name' => $name, 'grade' => $grade, 'capacity' => 36]);
        }

        $nis = 2024011201;
        foreach (array_slice(self::MOCKUP_STUDENTS, 0, min(10, $firstClassStudents)) as [$studentName, $gender, $address]) {
            $this->createStudent($classrooms['8B'], $studentName, $gender, $address, $nis++);
        }
        for ($index = 10; $index < $firstClassStudents; $index++) {
            $gender = $index < 21 ? 'Laki-Laki' : 'Perempuan';
            $this->createStudent($classrooms['8B'], 'Zulfa Siswa '.str_pad((string) $index, 2, '0', STR_PAD_LEFT), $gender, 'Jl. Sukajadi No. '.$index.', Bandung', $nis++);
        }

        foreach (array_slice(self::MOCKUP_STUDENTS, 0, 6) as [$studentName, $gender, $address]) {
            $this->createStudent($classrooms['9C'], $studentName, $gender, $address, $nis++);
        }

        return $classrooms;
    }

    private function createStudent(Classroom $classroom, string $name, string $gender, string $address, int $nis): Student
    {
        return Student::factory()->for(User::factory()->state(['name' => trim($name)]))->for($classroom)->create([
            'name' => trim($name),
            'gender' => $gender,
            'address' => $address,
            'nis' => (string) $nis,
            'born_date' => '2011-05-'.str_pad((string) (($nis % 28) + 1), 2, '0', STR_PAD_LEFT),
        ]);
    }

    /**
     * Write the component's HTML in the staff layout, served from a route named under
     * admin.students so the menu marks "Siswa". The HTML is static: the root's wire:id goes and
     * each entangled dialog flag becomes its value, so the open dialog shows without a server.
     */
    private function writeState(string $state, string $componentHtml): void
    {
        $name = 'admin-students'.($state !== '' ? '-'.$state : '');
        $openFlag = ['panel-add' => 'modalform', 'panel-edit' => 'modalEdit', 'panel-upload' => 'modalUpload', 'panel-delete' => 'modalDelete'][$state] ?? null;

        $componentHtml = preg_replace('/\swire:id="[^"]*"/', '', $componentHtml, 1);
        $componentHtml = preg_replace_callback(
            '/\$wire\.entangle\((?:\'|&#039;)(\w+)(?:\'|&#039;)\)/',
            fn (array $match): string => $match[1] === $openFlag ? 'true' : 'false',
            $componentHtml,
        );

        Route::middleware('web')->get('/_siswa/'.$name, fn (): string => Blade::render(
            '<x-layouts.staff title="Data Siswa">{!! $componentHtml !!}</x-layouts.staff>',
            ['componentHtml' => $componentHtml],
        ))->name('admin.students.'.($state !== '' ? $state : 'state'));

        $response = $this->actingAs($this->adminUser)->get('/_siswa/'.$name);

        $response->assertOk();
        $this->assertStaffLayout($response);
        $this->writePage($name, $response);
    }

    /**
     * Staff layout with the admin menu, Siswa marked as the current page, and nothing from the
     * old layout or a CDN.
     */
    private function assertStaffLayout(TestResponse $response): void
    {
        $html = $response->getContent();

        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('<title>Data Siswa - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu admin"', $html);
        $this->assertStringContainsString('aria-label="Pemberitahuan"', $html);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('admin.students.index'), '#').'" wire:navigate\s+aria-current="page"#', $html);
        $this->assertLessThanOrEqual(1, substr_count($html, 'x-on:show-toast.window'));
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net', '<x-header', 'modal-form', 'bg-secondary-400', 'bg-gray-100'] as $needle) {
            $this->assertStringNotContainsString($needle, $html);
        }
    }

    /**
     * The values, HTML-escaped, appear in the given order in the HTML.
     *
     * @param  list<string>  $values
     */
    private function assertHtmlSeesInOrder(string $html, array $values): void
    {
        $this->assertThat(array_map(fn (string $value): string => str_contains($value, '"') || str_contains($value, '=') ? $value : e($value), $values), new SeeInOrder($html));
    }
}
