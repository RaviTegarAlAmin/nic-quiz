<?php

namespace Tests\Feature;

use App\Livewire\Admin\Classroom\Form\DeleteClassroom;
use App\Livewire\Admin\Classroom\Form\EditClassroom;
use App\Livewire\Admin\Classroom\Form\EditHomeroomTeacher;
use App\Livewire\Admin\Classroom\IndexRightPanel;
use App\Models\Admin;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Period;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teaching;
use App\Models\User;
use App\Services\Classroom\ClassroomQueryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\Constraints\SeeInOrder;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The right panel of the admin classrooms page (T038 part C) as an admin: nothing chosen, the
 * loading placeholder, a chosen class on each of the four tabs (filled and empty), and the three
 * forms of the overview (homeroom teacher, edit, delete). The existing actions behind the forms
 * (change homeroom teacher, edit, delete) still save. With a production build it writes each
 * state for html-shot (docs/ui/pages/admin-classrooms-panel-<state>-<width>.png).
 *
 * ClassroomQueryService::getClassroomOverview uses MySQL-only GROUP_CONCAT ... SEPARATOR, so the
 * tests answer it with the same row shape, built from the factory data.
 */
class AdminClassroomRightPanelTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private User $adminUser;

    /** @var array<string, Teacher> */
    private array $teachers = [];

    /** @var array<string, Classroom> */
    private array $classrooms = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();
        $this->createSchool();

        $this->mock(ClassroomQueryService::class)
            ->shouldReceive('getClassroomOverview')
            ->andReturnUsing(fn (int $classroomId): array => $this->overviewOf($classroomId));
    }

    public function test_the_panel_asks_to_choose_a_class_when_none_is_chosen(): void
    {
        $html = Livewire::actingAs($this->adminUser)->test(IndexRightPanel::class)->html();

        $this->assertStringContainsString('x-on:close-edit.window="activeEdit = null"', $html);

        $this->assertStringContainsString('Pilih kelas untuk melihat detail', $html);
        $this->assertStringNotContainsString('role="tablist"', $html);
        $this->assertHasNoOldParts($html);

        $this->writePanel('empty', $html);
    }

    public function test_the_placeholder_uses_the_skeleton(): void
    {
        $html = view('livewire.admin.classroom.index-right-panel-placeholder')->render();

        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('Memuat detail kelas', $html);
        $this->assertStringContainsString('bg-rule-soft motion-safe:animate-pulse', $html);
        $this->assertStringNotContainsString('bg-gray-200', $html);

        $this->writePanel('loading', $html);
    }

    public function test_a_chosen_class_shows_its_overview_with_the_four_tabs(): void
    {
        $classroom = $this->classrooms['8.2'];
        $html = $this->panelFor($classroom)->html();

        $this->assertSame(4, substr_count($html, 'role="tab"'));
        $this->assertStringContainsString('role="tablist" aria-label="Bagian detail kelas"', $html);
        $this->assertHtmlSeesInOrder($html, ['Kelas 8.2', 'Ringkasan', 'Pengajaran', 'Jadwal', 'Siswa']);
        $this->assertMatchesRegularExpression('#<button type="button" role="tab" id="tab-kelas-tab-1"[^>]*aria-selected="true"#', $html);
        $this->assertSame(3, substr_count($html, 'aria-selected="false"'));
        $this->assertHtmlSeesInOrder($html, ['Wali kelas', 'Sri Wahyuni, S.Pd.', 'NIP 198503122010010001', 'Ganti Wali Kelas']);
        $this->assertHtmlSeesInOrder($html, ['Mengampu:', 'Matematika']);
        $this->assertHtmlSeesInOrder($html, ['Tingkat', '8', 'Kapasitas', '32 siswa', 'Ubah Kelas', 'Hapus Kelas']);
        $this->assertMatchesRegularExpression('#<span class="[^"]*row-span-2[^"]*">4</span>\s*<span[^>]*>Siswa</span>#', $html);
        $this->assertMatchesRegularExpression('#<span class="[^"]*row-span-2[^"]*">2</span>\s*<span[^>]*>Perempuan</span>#', $html);
        $this->assertStringContainsString('role="progressbar" aria-label="Kursi terisi"', $html);
        $this->assertStringContainsString('4/32 · 28 kursi tersisa', html_entity_decode($html));
        $this->assertHasNoOldParts($html);

        $this->writePanel('overview', $html);
    }

    public function test_each_form_of_the_overview_opens(): void
    {
        $classroom = $this->classrooms['8.2'];
        $html = $this->panelFor($classroom)->html();

        $quote = '(?:\'|&\#0?39;)';
        $this->assertMatchesRegularExpression('#<button\b(?=[^>]*aria-controls="form-wali-kelas")(?=[^>]*x-on:click="activeEdit = '.$quote.'homeroom'.$quote.'")#', $html);
        $this->assertMatchesRegularExpression('#<button\b(?=[^>]*aria-controls="form-ubah-kelas")(?=[^>]*x-on:click="activeEdit = \(activeEdit === '.$quote.'profile)#', $html);
        $this->assertMatchesRegularExpression('#<button\b(?=[^>]*aria-controls="form-hapus-kelas")(?=[^>]*x-on:click="activeEdit = \(activeEdit === '.$quote.'delete)#', $html);
        $this->assertMatchesRegularExpression('#id="form-wali-kelas" x-show="activeEdit === '.$quote.'homeroom'.$quote.'"#', $html);
        $this->assertMatchesRegularExpression('#id="form-ubah-kelas" x-show="activeEdit === '.$quote.'profile'.$quote.'"#', $html);
        $this->assertMatchesRegularExpression('#id="form-hapus-kelas" x-show="activeEdit === '.$quote.'delete'.$quote.'"#', $html);
        foreach (['homeroom' => 'form-wali-kelas', 'profile' => 'form-ubah-kelas', 'delete' => 'form-hapus-kelas'] as $form => $formId) {
            $this->assertMatchesRegularExpression('#<button\b(?=[^>]*aria-controls="'.$formId.'")(?=[^>]*x-ref="toggle-'.$form.'")(?=[^>]*x-bind:aria-expanded="activeEdit === '.$quote.$form.$quote.' \? '.$quote.'true'.$quote.' : '.$quote.'false'.$quote.'")#', $html);
            $this->assertMatchesRegularExpression('#id="'.$formId.'"[^>]*x-ref="form-'.$form.'"#', $html);
        }
        $this->assertStringContainsString("\$refs['toggle-' + closedForm]?.focus()", html_entity_decode($html, ENT_QUOTES));
        $this->assertStringContainsString("\$refs['form-' + openForm]?.querySelector(", html_entity_decode($html, ENT_QUOTES));

        foreach (['wali' => 'select', 'nama' => 'input', 'tingkat' => 'select', 'kapasitas' => 'input', 'konfirmasi-hapus' => 'input'] as $field => $control) {
            $fieldId = 'kelas-'.$classroom->id.'-'.$field;
            $this->assertMatchesRegularExpression('#<label\s+for="'.$fieldId.'"#', $html);
            $this->assertMatchesRegularExpression('#<'.$control.'\b[^>]*\bid="'.$fieldId.'"#', $html);
        }
        $this->assertHtmlSeesInOrder($html, ['Pilih wali kelas', 'Pilih guru', 'Ahmad Fauzi, S.Pd.', 'Budi Santoso, S.Pd.', 'Sri Wahyuni, S.Pd.']);
        $this->assertHtmlSeesInOrder($html, ['Hapus kelas 8.2', 'Kelas ini memiliki', '4 siswa', 'Ketik HAPUS KELAS 8.2 untuk konfirmasi']);
        $this->assertStringContainsString('wire:click="save"', $html);
        $this->assertStringContainsString('wire:click="delete"', $html);

        foreach (['homeroom' => 'form-homeroom', 'profile' => 'form-edit', 'delete' => 'form-delete'] as $form => $state) {
            $this->writePanel($state, $html, $form);
        }
    }

    public function test_a_class_without_homeroom_teacher_and_students(): void
    {
        $html = $this->panelFor($this->classrooms['9.1'])->html();

        $this->assertHtmlSeesInOrder($html, ['Wali kelas', 'Belum ditentukan', 'NIP -', 'Atur Wali Kelas']);
        $this->assertStringNotContainsString('Mengampu:', $html);
        $this->assertStringContainsString('Kelas ini belum memiliki siswa.', $html);
        $this->assertStringContainsString('0/28 · 28 kursi tersisa', html_entity_decode($html));

        $this->writePanel('overview-empty', $html);
    }

    public function test_each_tab_opens_filled(): void
    {
        $panel = $this->panelFor($this->classrooms['8.2']);

        $html = $panel->call('selectTab', 'teachings')->assertSet('activeTab', 'teachings')->html();
        $this->assertMatchesRegularExpression('#id="tab-kelas-tab-2"[^>]*aria-selected="true"#', $html);
        $this->assertStringContainsString('2 mata pelajaran diampu di kelas ini', $html);
        $this->assertHtmlSeesInOrder($html, ['IPA', 'IPA', 'Budi Santoso, S.Pd.', 'MTK', 'Matematika', 'Sri Wahyuni, S.Pd.']);
        $this->writePanel('teachings', $html);

        $html = $panel->call('selectTab', 'schedules')->assertSet('activeTab', 'schedules')->html();
        $this->assertStringContainsString('role="region" aria-label="Jadwal mingguan kelas 8.2" tabindex="0"', $html);
        $this->assertHtmlSeesInOrder($html, ['Senin', 'MTK', '07:00–07:40', 'IPA', '07:40–08:20', 'Kosong', 'Selasa']);
        $this->writePanel('schedules', $html);

        $html = $panel->call('selectTab', 'students')->assertSet('activeTab', 'students')->html();
        $this->assertStringContainsString('4 siswa terdaftar di kelas ini', $html);
        $this->assertStringContainsString('aria-label="Siswa kelas 8.2"', $html);
        $this->assertHtmlSeesInOrder($html, ['Ahmad Rizki Pratama', '2324082', 'Laki-laki', 'Bunga Citra Lestari', 'Perempuan', 'Rina Aulia Putri']);
        $this->writePanel('students', $html);

        $html = $panel->call('selectTab', 'overview')->assertSet('activeTab', 'overview')->html();
        $this->assertStringContainsString('Ganti Wali Kelas', $html);
    }

    public function test_each_tab_opens_empty(): void
    {
        $panel = $this->panelFor($this->classrooms['9.1']);

        $html = $panel->call('selectTab', 'teachings')->html();
        $this->assertStringContainsString('Belum ada pengajaran', $html);
        $this->writePanel('teachings-empty', $html);

        $html = $panel->call('selectTab', 'schedules')->html();
        $this->assertStringContainsString('Belum ada jadwal', $html);
        $this->assertStringNotContainsString('Kosong', $html);
        $this->writePanel('schedules-empty', $html);

        $html = $panel->call('selectTab', 'students')->html();
        $this->assertStringContainsString('Belum ada siswa', $html);
        $this->assertStringNotContainsString('<table', $html);
        $this->writePanel('students-empty', $html);
    }

    public function test_changing_the_homeroom_teacher_still_works(): void
    {
        $classroom = $this->classrooms['9.1'];
        $teacher = $this->teachers['Ahmad Fauzi, S.Pd.'];

        Livewire::actingAs($this->adminUser)
            ->test(EditHomeroomTeacher::class, ['classroom' => $this->overviewOf($classroom->id)])
            ->set('selectedTeacherId', $teacher->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('homeroom-teacher-edited')
            ->assertDispatched('close-edit');

        $this->assertSame($teacher->id, $classroom->fresh()->homeroom_teacher_id);

        $html = $this->panelFor($classroom)
            ->dispatch('homeroom-teacher-edited', classroom: ['id' => $classroom->id, 'homeroom_teacher_id' => $teacher->id, 'homeroom_teacher_name' => $teacher->name])
            ->assertDispatched('show-toast')
            ->html();
        $this->assertHtmlSeesInOrder($html, ['Wali kelas', 'Ahmad Fauzi, S.Pd.', 'Ganti Wali Kelas']);
    }

    /**
     * The overview row names the homeroom teacher `teacher_id`; the form starts on that teacher.
     */
    public function test_the_homeroom_form_starts_on_the_current_homeroom_teacher(): void
    {
        Livewire::actingAs($this->adminUser)
            ->test(EditHomeroomTeacher::class, ['classroom' => $this->overviewOf($this->classrooms['8.2']->id)])
            ->assertSet('selectedTeacherId', $this->teachers['Sri Wahyuni, S.Pd.']->id);

        Livewire::actingAs($this->adminUser)
            ->test(EditHomeroomTeacher::class, ['classroom' => $this->overviewOf($this->classrooms['9.1']->id)])
            ->assertSet('selectedTeacherId', null);
    }

    /**
     * After a change the cached overview carries homeroom_teacher_id next to a stale teacher_id;
     * the form, mounted again when the class is chosen again, starts on the new teacher.
     */
    public function test_the_homeroom_form_starts_on_the_teacher_just_chosen(): void
    {
        $classroom = $this->classrooms['8.2'];
        $teacher = $this->teachers['Ahmad Fauzi, S.Pd.'];

        $panel = $this->panelFor($classroom)
            ->dispatch('homeroom-teacher-edited', classroom: ['id' => $classroom->id, 'homeroom_teacher_id' => $teacher->id, 'homeroom_teacher_name' => $teacher->name])
            ->dispatch('classroom-selected', classroomId: $this->classrooms['9.1']->id)
            ->dispatch('classroom-selected', classroomId: $classroom->id)
            ->assertSet('selectedClassroomId', $classroom->id);

        $overview = $panel->get('currentClassroomOverview');
        $this->assertSame($this->teachers['Sri Wahyuni, S.Pd.']->id, $overview['teacher_id']);

        Livewire::actingAs($this->adminUser)
            ->test(EditHomeroomTeacher::class, ['classroom' => $overview])
            ->assertSet('selectedTeacherId', $teacher->id);
    }

    public function test_the_homeroom_form_shows_its_error_on_the_select(): void
    {
        $html = Livewire::actingAs($this->adminUser)
            ->test(EditHomeroomTeacher::class, ['classroom' => $this->overviewOf($this->classrooms['9.1']->id)])
            ->call('save')
            ->assertHasErrors(['selectedTeacherId' => 'required'])
            ->html();

        $this->assertMatchesRegularExpression('#<select[^>]*id="kelas-\d+-wali"[^>]*aria-invalid="true"#', $html);
        $this->assertStringContainsString('id="kelas-'.$this->classrooms['9.1']->id.'-wali-error"', $html);
        $this->assertNull($this->classrooms['9.1']->fresh()->homeroom_teacher_id);
    }

    public function test_editing_the_class_still_works(): void
    {
        $classroom = $this->classrooms['8.2'];

        Livewire::actingAs($this->adminUser)
            ->test(EditClassroom::class, ['classroomData' => $this->overviewOf($classroom->id)])
            ->set('name', '8.3')
            ->set('grade', 8)
            ->set('capacity', 30)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('classroom-edited');

        $classroom->refresh();
        $this->assertSame(['8.3', '8', 30], [$classroom->name, (string) $classroom->grade, (int) $classroom->capacity]);
    }

    public function test_deleting_the_class_still_works(): void
    {
        $classroom = $this->classrooms['9.1'];

        $component = Livewire::actingAs($this->adminUser)
            ->test(DeleteClassroom::class, ['classroom' => $this->overviewOf($classroom->id)])
            ->set('confirmationInput', 'salah')
            ->call('delete')
            ->assertHasErrors('confirmationInput');
        $this->assertStringContainsString('Konfirmasi tidak sesuai.', $component->html());
        $this->assertModelExists($classroom);

        $component->set('confirmationInput', 'hapus kelas 9.1')
            ->call('delete')
            ->assertDispatched('classroom-deleted', classroomId: $classroom->id);
        $this->assertModelMissing($classroom);

        $this->panelFor($this->classrooms['8.2'])
            ->dispatch('classroom-deleted', classroomId: $this->classrooms['8.2']->id)
            ->assertSet('selectedClassroomId', null)
            ->assertSee('Pilih kelas untuk melihat detail');
    }

    /**
     * The panel with the class chosen, as the left panel's "classroom-selected" event does.
     */
    private function panelFor(Classroom $classroom): Testable
    {
        return Livewire::actingAs($this->adminUser)
            ->test(IndexRightPanel::class)
            ->dispatch('classroom-selected', classroomId: $classroom->id)
            ->assertSet('selectedClassroomId', $classroom->id);
    }

    /**
     * The row ClassroomQueryService::getClassroomOverview returns, from the factory data.
     *
     * @return array<string, mixed>
     */
    private function overviewOf(int $classroomId): array
    {
        $classroom = Classroom::with(['students'])->findOrFail($classroomId);
        $teacher = $classroom->homeroom_teacher_id ? Teacher::find($classroom->homeroom_teacher_id) : null;
        $total = $classroom->students->count();

        return [
            'id' => $classroom->id,
            'name' => $classroom->name,
            'grade' => $classroom->grade,
            'capacity' => $classroom->capacity,
            'total_students' => $total,
            'female_students' => $classroom->students->where('gender', 'Perempuan')->count(),
            'male_students' => $classroom->students->where('gender', 'Laki-Laki')->count(),
            'occupancy' => $classroom->capacity ? (int) round($total / $classroom->capacity * 100) : null,
            'teacher_id' => $teacher?->id,
            'homeroom_teacher_name' => $teacher?->name,
            'teacher_gender' => $teacher?->gender,
            'nip' => $teacher?->nip,
            'subjects' => $teacher ? Course::whereIn('id', Teaching::where('teacher_id', $teacher->id)->pluck('course_id'))->orderBy('name')->pluck('name')->unique()->implode(', ') : null,
        ];
    }

    /**
     * An admin; three teachers; class 8.2 (homeroom Sri Wahyuni, four students, two subjects, a
     * lesson in two of three periods on Monday and Tuesday) and class 9.1 (no homeroom teacher,
     * no students, no teaching).
     */
    private function createSchool(): void
    {
        $this->adminUser = User::factory()->create(['name' => 'Admin Tata Usaha', 'email' => 'admin@example.test']);
        Admin::factory()->create(['name' => 'Admin Tata Usaha', 'user_id' => $this->adminUser->id, 'gender' => 'Perempuan']);

        foreach (['Sri Wahyuni, S.Pd.' => 'Perempuan', 'Budi Santoso, S.Pd.' => 'Laki-Laki', 'Ahmad Fauzi, S.Pd.' => 'Laki-Laki'] as $name => $gender) {
            $this->teachers[$name] = Teacher::factory()
                ->for(User::factory()->state(['name' => $name]))
                ->create(['name' => $name, 'gender' => $gender, 'nip' => '19850312201001'.str_pad((string) (count($this->teachers) + 1), 4, '0', STR_PAD_LEFT)]);
        }

        $this->classrooms['8.2'] = Classroom::factory()->create(['name' => '8.2', 'grade' => '8', 'capacity' => 32, 'homeroom_teacher_id' => $this->teachers['Sri Wahyuni, S.Pd.']->id]);
        $this->classrooms['9.1'] = Classroom::factory()->create(['name' => '9.1', 'grade' => '9', 'capacity' => 28, 'homeroom_teacher_id' => null]);

        $nis = 2324080;
        foreach (['Rina Aulia Putri' => 'Perempuan', 'Ahmad Rizki Pratama' => 'Laki-Laki', 'Bunga Citra Lestari' => 'Perempuan', 'Dimas Saputra' => 'Laki-Laki'] as $name => $gender) {
            Student::factory()
                ->for(User::factory()->state(['name' => $name]))
                ->for($this->classrooms['8.2'])
                ->create([
                    'name' => $name,
                    'gender' => $gender,
                    'nis' => (string) ++$nis,
                    'born_date' => '2012-05-14',
                    'address' => 'Jl. Siliwangi No. '.$nis.', Cianjur',
                ]);
        }

        $teachings = [];
        foreach ([['Matematika', 'MTK', 'Sri Wahyuni, S.Pd.'], ['IPA', 'IPA', 'Budi Santoso, S.Pd.']] as [$courseName, $courseCode, $teacherName]) {
            $course = Course::factory()->create(['name' => $courseName, 'code' => $courseCode]);
            $teachings[$courseCode] = Teaching::factory()->for($course)->for($this->teachers[$teacherName])->for($this->classrooms['8.2'])->create();
        }

        foreach (['Senin', 'Selasa'] as $day) {
            foreach ([['1', '07:00:00', 'MTK'], ['2', '07:40:00', 'IPA'], ['3', '08:20:00', null]] as [$code, $startAt, $courseCode]) {
                $period = Period::forceCreate(['day' => $day, 'start_at' => $startAt, 'duration' => 40, 'type' => 'lecture', 'code' => $code]);
                if ($courseCode !== null) {
                    Schedule::create(['teaching_id' => $teachings[$courseCode]->id, 'period_id' => $period->id]);
                }
            }
        }
    }

    /**
     * Write the panel in the staff layout, served from a route named under admin.classrooms so
     * the menu marks "Kelas". The panel's HTML is static here: its wire:id and entangle (which
     * need Livewire's snapshot) are replaced by the chosen class, and with $openForm the overview
     * starts with that form open.
     */
    private function writePanel(string $state, string $panelHtml, ?string $openForm = null): void
    {
        $name = 'admin-classrooms-panel-'.$state;
        $panelHtml = preg_replace('/\swire:id="[^"]*"/', '', $panelHtml, 1);
        $panelHtml = preg_replace("/window\.Livewire\.find\('[^']*'\)\.entangle\('selectedClassroomId'\)/", 'null', $panelHtml);
        $panelHtml = str_replace('x-effect="selected; activeEdit = null"', '', $panelHtml);
        if ($openForm !== null) {
            $panelHtml = str_replace('activeEdit: null', "activeEdit: '".$openForm."'", $panelHtml);
        }

        Route::middleware('web')->get('/_kelas/'.$name, fn (): string => Blade::render(
            '<x-layouts.staff title="Manajemen Kelas"><div class="flex min-h-[60vh] flex-col">{!! $panelHtml !!}</div></x-layouts.staff>',
            ['panelHtml' => $panelHtml],
        ))->name('admin.classrooms.'.$state);

        $response = $this->actingAs($this->adminUser)->get('/_kelas/'.$name);

        $response->assertOk();
        $this->assertHasNoOldParts($response->getContent());
        $this->writePage($name, $response);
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

    private function assertHasNoOldParts(string $html): void
    {
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net', 'Memuat data...', '>Overview<', 'bg-gray-200', 'secondary-50'] as $needle) {
            $this->assertStringNotContainsString($needle, $html);
        }
    }
}
