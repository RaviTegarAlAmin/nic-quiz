<?php

namespace Tests\Feature;

use App\Livewire\Admin\Teacher\AddTeacher;
use App\Livewire\Admin\Teacher\DeleteTeacher;
use App\Livewire\Admin\Teacher\EditTeacher;
use App\Livewire\Admin\Teacher\IndexTeacher;
use App\Livewire\Admin\Teacher\IndexTeacherDataTable;
use App\Livewire\Admin\Teacher\Upload;
use App\Models\Admin;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\Constraints\SeeInOrder;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The admin teachers page (route admin.teachers.index, T039 part B) on the staff layout, as an
 * admin: empty, one page and several pages of teachers, each dialog open (add and edit in a side
 * panel, the import in a modal with the drop zone, delete in a confirm), and add, edit, delete
 * and import still working through the existing Livewire actions. With a production build it
 * writes storage/app/ui/pages/admin-teachers[-...].html for html-shot.
 */
class AdminTeacherPageTest extends TestCase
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

    public function test_the_page_without_teachers_says_so(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.teachers.index'));

        $response->assertOk();
        $this->assertStaffLayout($response);
        $response->assertSeeInOrder(['Data Guru', 'Impor Excel', 'Ekspor', 'Tambah Guru']);
        $response->assertSeeInOrder(['0', 'Guru', '0', 'Laki-laki', '0', 'Perempuan']);
        $response->assertSeeInOrder(['0 guru', 'Belum ada data guru', 'Tambahkan guru satu per satu atau impor dari file Excel.']);
        $response->assertDontSee('<table', false);
        $response->assertDontSee('aria-label="Halaman guru"', false);
        $response->assertSee('href="'.route('admin.download.teachers').'"', false);
        $this->writePage('admin-teachers-empty', $response);
    }

    public function test_one_page_of_teachers(): void
    {
        $this->createTeachers(3);

        $response = $this->actingAs($this->adminUser)->get(route('admin.teachers.index'));

        $response->assertOk();
        $this->assertStaffLayout($response);
        $response->assertSeeInOrder(['3', 'Guru', '2', 'Laki-laki', '1', 'Perempuan']);
        $response->assertSeeInOrder(['3 guru', 'Nama', 'NIP', 'Jenis kelamin', 'Tanggal lahir', 'Alamat', 'Aksi']);
        $response->assertSeeInOrder(['Guru 01, S.Pd.', '198001012001', 'Laki-Laki', 'Guru 02, S.Pd.', 'Guru 03, S.Pd.']);
        $response->assertSee('Menampilkan 1–3 dari 3 guru');
        $response->assertDontSee('aria-label="Halaman guru"', false);
        $response->assertSee('aria-label="Sunting Guru 01, S.Pd."', false);
        $response->assertSee('aria-label="Hapus Guru 01, S.Pd."', false);
        $this->writePage('admin-teachers', $response);
    }

    public function test_several_pages_of_teachers(): void
    {
        $this->createTeachers(23);

        $response = $this->actingAs($this->adminUser)->get(route('admin.teachers.index'));

        $response->assertOk();
        $this->assertStaffLayout($response);
        $response->assertSee('23 guru');
        $response->assertSee('Guru 10, S.Pd.');
        $response->assertDontSee('Guru 11, S.Pd.');
        $response->assertSee('Menampilkan 1–10 dari 23 guru');
        $response->assertSee('aria-label="Halaman guru"', false);
        $response->assertSee('aria-label="Halaman 3"', false);
        $this->writePage('admin-teachers-pages', $response);

        Livewire::test(IndexTeacherDataTable::class)
            ->call('gotoPage', 3)
            ->assertSee('Guru 21, S.Pd.')
            ->assertSee('Guru 23, S.Pd.')
            ->assertDontSee('Guru 10, S.Pd.')
            ->assertSee('Menampilkan 21–23 dari 23 guru')
            ->set('search', 'Guru 0')
            ->assertSee('9 guru cocok')
            ->assertSee('Menampilkan 1–9 dari 9 guru')
            ->set('search', 'tidak ada')
            ->assertSee('Tidak ada guru yang cocok')
            ->assertSee('Tidak ada guru dengan nama, NIP atau alamat');
    }

    public function test_each_dialog_opens(): void
    {
        $teachers = $this->createTeachers(3);
        $teacher = $teachers->first();

        // The buttons and events still set the booleans the dialogs are bound to.
        Livewire::test(IndexTeacher::class)->call('openAddModal')->assertSet('modalAdd', true);
        Livewire::test(IndexTeacher::class)->call('openUploadModal')->assertSet('modalUpload', true);
        Livewire::test(IndexTeacher::class)->dispatch('open-teacher-edit', teacherId: $teacher->id)
            ->assertSet('modalEdit', true)->assertSet('selectedTeacherId', $teacher->id);
        Livewire::test(IndexTeacher::class)->dispatch('open-teacher-delete', teacherId: $teacher->id)
            ->assertSet('modalDelete', true)->assertSet('selectedTeacherId', $teacher->id);

        $html = $this->renderDialog('tambah', ['modalAdd' => true]);
        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('id="teacher-name"', $html);
        $this->assertHtmlSeesInOrder($html, ['Tambah Guru', 'Akun masuk guru dibuat dengan email dari NIP-nya.', 'Nama guru', 'NIP', 'Jenis kelamin', 'Tanggal lahir', 'Alamat', 'Simpan Guru', 'Batal']);

        $html = $this->renderDialog('impor', ['modalUpload' => true]);
        $this->assertHtmlSeesInOrder($html, ['Impor Data Guru', 'File Excel guru', 'Seret file ke sini', 'Format .xlsx atau .xls, paling besar 10 MB.', 'Batal', 'Impor']);
        $this->assertMatchesRegularExpression('#<input[^>]*id="teacher-excel-upload"[^>]*type="file"|<input[^>]*type="file"[^>]*id="teacher-excel-upload"#', $html);
        $this->assertStringContainsString('accept=".xlsx,.xls"', $html);

        $html = $this->renderDialog('sunting', ['modalEdit' => true, 'selectedTeacherId' => $teacher->id]);
        $this->assertStringContainsString('id="edit-teacher-name"', $html);
        $this->assertHtmlSeesInOrder($html, ['Sunting Guru', 'Nama guru', 'NIP', 'Jenis kelamin', 'Tanggal lahir', 'Alamat', 'Simpan Perubahan', 'Batal']);

        $html = $this->renderDialog('hapus', ['modalDelete' => true, 'selectedTeacherId' => $teacher->id]);
        $this->assertStringContainsString('role="alertdialog"', $html);
        $this->assertStringContainsString('id="hapus-guru-isi"', $html);
        $this->assertHtmlSeesInOrder($html, ['Hapus guru ini?', 'Data guru', 'Guru 01, S.Pd.', '198001012001', 'beserta akun masuknya', 'Tindakan ini tidak bisa dibatalkan.', 'Batal', 'Ya, hapus']);
    }

    /**
     * F-32: every dialog is x-ui; the old modal-form, toast and hand-made table are gone.
     */
    public function test_the_views_use_no_old_dialog(): void
    {
        $files = collect(File::files(resource_path('views/livewire/admin/teacher')))
            ->push(new \SplFileInfo(resource_path('views/admin/Teacher/Index.blade.php')));

        foreach ($files as $file) {
            $source = File::get($file->getPathname());
            foreach (['<x-modal-form', '<x-modal', '<x-toast', '<x-card', '<x-header', '<x-tag', '<x-button', '<x-label', 'layout.main', '<table'] as $oldPart) {
                $this->assertStringNotContainsString($oldPart, $source, $file->getFilename().' still has '.$oldPart);
            }
        }
    }

    public function test_adding_a_teacher_still_works(): void
    {
        Livewire::test(AddTeacher::class)
            ->set('name', 'Dewi Lestari, S.Pd.')
            ->set('nip', '199001012020')
            ->set('gender', 'Perempuan')
            ->set('born_date', '1990-01-01')
            ->set('address', 'Jl. Merdeka 10, Sukajadi')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('refresh-teacher-table')
            ->assertDispatched('close-teacher-add');

        $teacher = Teacher::where('nip', '199001012020')->sole();
        $this->assertSame('Dewi Lestari, S.Pd.', $teacher->name);
        $this->assertSame('199001012020@mtsnic.com', $teacher->user->email);

        Livewire::test(AddTeacher::class)
            ->set('address', 'Jl.')
            ->call('save')
            ->assertHasErrors(['name', 'nip', 'gender', 'born_date', 'address'])
            ->assertSee('id="teacher-address-error"', false);

        Livewire::test(IndexTeacher::class)
            ->call('openAddModal')
            ->dispatch('close-teacher-add')
            ->assertSet('modalAdd', false);
    }

    public function test_editing_a_teacher_still_works(): void
    {
        $teacher = $this->createTeachers(1)->first();

        Livewire::test(EditTeacher::class, ['teacherId' => $teacher->id])
            ->assertSet('name', 'Guru 01, S.Pd.')
            ->set('name', 'Guru Satu, M.Pd.')
            ->set('nip', '198001019999')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('refresh-teacher-table')
            ->assertDispatched('close-teacher-edit');

        $teacher->refresh();
        $this->assertSame('Guru Satu, M.Pd.', $teacher->name);
        $this->assertSame('198001019999@mtsnic.com', $teacher->user->email);

        Livewire::test(IndexTeacher::class)
            ->dispatch('open-teacher-edit', teacherId: $teacher->id)
            ->dispatch('close-teacher-edit')
            ->assertSet('modalEdit', false)
            ->assertSet('selectedTeacherId', null);
    }

    public function test_deleting_a_teacher_still_works(): void
    {
        [$teacher, $otherTeacher] = $this->createTeachers(2)->all();
        $userId = $teacher->user_id;

        Livewire::test(DeleteTeacher::class, ['teacherId' => $teacher->id])
            ->assertSee('Guru 01, S.Pd.')
            ->call('delete')
            ->assertDispatched('refresh-teacher-table')
            ->assertDispatched('close-teacher-delete');

        $this->assertNull(User::find($userId));
        $this->assertNull(Teacher::find($teacher->id));

        Livewire::test(IndexTeacher::class)
            ->dispatch('open-teacher-delete', teacherId: $otherTeacher->id)
            ->dispatch('close-teacher-delete')
            ->assertSet('modalDelete', false)
            ->assertSet('selectedTeacherId', null);
    }

    public function test_importing_teachers_from_excel_still_works(): void
    {
        $file = UploadedFile::fake()->createWithContent('guru.xlsx', $this->teacherWorkbook());

        Livewire::test(Upload::class)
            ->set('excelFile', $file)
            ->assertSee('guru.xlsx')
            ->call('import')
            ->assertHasNoErrors()
            ->assertDispatched('close-teacher-upload')
            ->assertDispatched('refresh-teacher-table')
            ->assertDispatched('show-toast', fn (string $name, array $params): bool => ($params[0]['type'] ?? null) === 'success');

        $teacher = Teacher::where('nip', '197505052000')->sole();
        $this->assertSame('Rahmat Hidayat, S.Ag.', $teacher->name);
        $this->assertSame('Laki-Laki', $teacher->gender);

        Livewire::test(Upload::class)
            ->call('import')
            ->assertHasErrors(['excelFile'])
            ->assertSee('id="teacher-excel-upload-error"', false);
    }

    /**
     * Rule 10: a teacher on the admin teachers page gets what it gets today, a 403 from EnsureAdmin.
     */
    public function test_a_teacher_on_the_admin_teachers_page_gets_what_it_gets_today(): void
    {
        $teacher = $this->createTeachers(1)->first();

        $this->actingAs($teacher->user)->get(route('admin.teachers.index'))->assertForbidden();
    }

    /**
     * Staff layout with the admin menu, Guru marked as the current page, nothing from a CDN.
     */
    private function assertStaffLayout(TestResponse $response): void
    {
        $html = $response->getContent();

        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('<title>Data Guru - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu admin"', $html);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('admin.teachers.index'), '#').'" wire:navigate\s+aria-current="page"#', $html);
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net'] as $cdn) {
            $this->assertStringNotContainsString($cdn, $html);
        }
    }

    /**
     * Teachers "Guru 01, S.Pd." onwards with NIP 1980010120nn, odd ones men, even ones women.
     *
     * @return Collection<int, Teacher>
     */
    private function createTeachers(int $count): Collection
    {
        return collect(range(1, $count))->map(function (int $number): Teacher {
            $name = sprintf('Guru %02d, S.Pd.', $number);
            $nip = sprintf('1980010120%02d', $number);

            return Teacher::factory()
                ->for(User::factory()->state(['name' => $name, 'email' => $nip.'@mtsnic.com']))
                ->create([
                    'name' => $name,
                    'nip' => $nip,
                    'gender' => $number % 2 === 1 ? 'Laki-Laki' : 'Perempuan',
                    'born_date' => '1980-01-01',
                    'address' => 'Jl. Kenanga '.$number.', Sukajadi',
                ]);
        });
    }

    /**
     * An .xlsx in the importer's layout: headings on row 4, one teacher on row 5.
     */
    private function teacherWorkbook(): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'Data Guru');
        $sheet->fromArray(['NIP', 'Nama', 'Gender', 'Tanggal Lahir', 'Alamat'], null, 'A4');
        $sheet->fromArray(['197505052000', 'Rahmat Hidayat, S.Ag.', 'Laki-Laki', '1975-05-05', 'Jl. Melati 3, Cicendo'], null, 'A5');
        $sheet->getCell('A5')->setValueExplicit('197505052000', DataType::TYPE_STRING);

        $path = tempnam(sys_get_temp_dir(), 'guru').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $contents = File::get($path);
        File::delete($path);

        return $contents;
    }

    /**
     * Render the page with IndexTeacher started in the given state (its public properties, set
     * from the tag), in the staff layout under a route named admin.teachers.* so the menu marks
     * "Guru", and return the HTML. The written page is static: wire:id is dropped, so Livewire
     * does not start, and each $wire.entangle() becomes the property's value.
     *
     * @param  array<string, bool|int>  $properties
     */
    private function renderDialog(string $state, array $properties): string
    {
        $name = 'admin-teachers-'.$state;
        Route::middleware('web')->get('/_guru/'.$name, fn (): string => Blade::render(
            '<x-layouts.staff title="Data Guru"><livewire:admin.teacher.index-teacher :modal-add="$modalAdd" :modal-edit="$modalEdit" :modal-delete="$modalDelete" :modal-upload="$modalUpload" :selected-teacher-id="$selectedTeacherId" /></x-layouts.staff>',
            [...['modalAdd' => false, 'modalEdit' => false, 'modalDelete' => false, 'modalUpload' => false, 'selectedTeacherId' => null], ...$properties],
        ))->name('admin.teachers.'.$state);

        $response = $this->actingAs($this->adminUser)->get('/_guru/'.$name);
        $response->assertOk();
        $this->assertStaffLayout($response);

        $html = preg_replace('/\swire:id="[^"]*"/', '', $response->getContent());
        $html = preg_replace_callback(
            "/\\\$wire\.entangle\((?:'|&#039;)(\w+)(?:'|&#039;)\)/",
            fn (array $match): string => ($properties[$match[1]] ?? false) === true ? 'true' : 'false',
            $html,
        );
        $this->assertStringNotContainsString('entangle(', $html);

        $this->writePage($name, TestResponse::fromBaseResponse(response($html)));

        return $html;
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
}
