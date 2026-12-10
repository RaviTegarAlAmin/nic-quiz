<?php

namespace Tests\Feature;

use App\Livewire\DataTable;
use App\Livewire\ExamAssignment\AssignClasses;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teaching;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The assign-to-classes page (route exams.assignments.index, T035 part B) on the staff layout as
 * a teacher: no class and no assignment, and three classes with an assignment in each state; the
 * assign, publish, withdraw and delete dialogs open; and the Livewire actions still working with
 * the new views. With a production build it writes each state for html-shot
 * (docs/ui/pages/teacher-exam-assignments-<state>-<width>.png).
 */
class TeacherExamPagesPartBTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    private const TEACHER_NAME = 'Budi Santoso, S.Pd.';

    private const EXAM_TITLE = 'Ulangan Harian: Persamaan Linear Satu Variabel';

    private Teacher $teacher;

    private Exam $exam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();

        $this->teacher = Teacher::factory()
            ->for(User::factory()->state(['name' => self::TEACHER_NAME, 'email' => 'budi.santoso@example.test']))
            ->create(['name' => self::TEACHER_NAME]);
        $this->exam = Exam::factory()
            ->for($this->teacher)
            ->for(Course::factory()->create(['name' => 'Matematika', 'code' => 'MTK']))
            ->create(['title' => self::EXAM_TITLE]);
    }

    public function test_the_page_renders_with_no_class_and_no_assignment(): void
    {
        $response = $this->actingAs($this->teacher->user)->get(route('exams.assignments.index', $this->exam));

        $response->assertOk();
        $response->assertSee('<html lang="id">', false);
        $response->assertSee('<title>Penugasan Ujian - NIC-Quiz</title>', false);
        $response->assertSee('aria-label="Menu guru"', false);
        $response->assertSeeInOrder(['Penugasan Ujian', self::EXAM_TITLE, 'Matematika', 'Buat penugasan baru']);
        $response->assertSee('Anda belum mengajar Matematika di kelas mana pun');
        $response->assertSee('Belum ada kelas yang dipilih.');
        $response->assertSee('0 penugasan');
        $response->assertSeeInOrder(['Daftar Penugasan', 'Belum ada penugasan', 'Pilih kelas di atas, isi waktunya, lalu buat penugasan.']);
        $response->assertDontSee('Daftar penugasan ujian ini per kelas');
        $response->assertDontSee('wire:click="toggleAssignedTeaching', false);
        $this->assertMatchesRegularExpression('#<button type="button" disabled[^>]*>(?:(?!</button>).)*Buat penugasan\s#s', $response->getContent());
        $this->assertSame(['Ujian'], $this->currentMenuItems($response->getContent()));
        $this->assertSame(4, substr_count($response->getContent(), 'role="alertdialog"'));
        $this->assertHasNoOldParts($response->getContent());
        $this->writePage('teacher-exam-assignments-empty', $response);
    }

    public function test_the_page_renders_three_classes_with_an_assignment_in_each_state(): void
    {
        $assignments = $this->createClassesWithAssignments();

        $response = $this->actingAs($this->teacher->user)->get(route('exams.assignments.index', $this->exam));

        $response->assertOk();
        $html = $response->getContent();
        $response->assertSeeInOrder(['Kelas 8.2', 'Kelas 8.1', 'Kelas 7.1', 'Daftar Penugasan']);
        $response->assertSee('3 penugasan');
        $response->assertDontSee('Kelas 9.3');
        $response->assertSeeInOrder(['Selesai', 'Berjalan', 'Belum Mulai']);
        $response->assertSeeInOrder(['Kelas 8.2', '90 menit', 'Selesai', 'Terbit', 'Jalankan', 'Hentikan', 'Tarik', 'Hapus']);
        $response->assertSeeInOrder(['Kelas 7.1', 'Belum Mulai', 'Belum terbit', 'Jalankan', 'Terbitkan', 'Hapus']);
        foreach ($assignments as $assignment) {
            $response->assertSee('wire:key="penugasan-'.$assignment->id.'"', false);
        }

        $response->assertSee('wire:click="changeStatus('.$assignments['8.1']->id.', \'on_hold\')"', false);
        $response->assertSee('wire:click="changeStatus('.$assignments['7.1']->id.', \'ongoing\')"', false);
        $response->assertSee('wire:click="changeStatus('.$assignments['8.2']->id.', \'finished\')"', false);
        $response->assertSee('wire:click="toggleAssignedTeaching(', false);

        $this->assertRowButton($html, $assignments['8.2']->id, '8.2', 'tarik-penugasan', 'Tarik<span class="sr-only"> ujian dari kelas 8.2</span>');
        $this->assertRowButton($html, $assignments['7.1']->id, '7.1', 'terbitkan-penugasan', 'Terbitkan<span class="sr-only"> ujian ke kelas 7.1</span>');
        $this->assertRowButton($html, $assignments['8.1']->id, '8.1', 'hapus-penugasan', 'Hapus<span class="sr-only"> penugasan kelas 8.1</span>');
        $response->assertDontSee('Hapus Pertanyaan');
        $response->assertDontSee('wire:click="delete(', false);
        $response->assertDontSee('wire:click="publishExam(', false);
        $response->assertSee('$wire.publishExam(chosen.id)', false);
        $response->assertSee('$wire.delete(chosen.id)', false);
        $response->assertSee('Hapus penugasan ini?');
        $response->assertSee('Ya, hapus penugasan');

        $this->assertSame(['Ujian'], $this->currentMenuItems($html));
        $this->assertHasNoOldParts($html);
        $this->writePage('teacher-exam-assignments', $response);
    }

    public function test_the_publish_withdraw_and_delete_dialogs_render_open(): void
    {
        $assignments = $this->createClassesWithAssignments();
        $response = $this->actingAs($this->teacher->user)->get(route('exams.assignments.index', $this->exam));
        $response->assertOk();

        $dialogs = [
            'terbitkan-penugasan' => ['7.1', 'Terbitkan ujian ke kelas ini?', 'Ya, terbitkan'],
            'tarik-penugasan' => ['8.2', 'Tarik ujian dari kelas ini?', 'Ya, tarik'],
            'hapus-penugasan' => ['8.1', 'Hapus penugasan ini?', 'Ya, hapus penugasan'],
        ];

        foreach ($dialogs as $name => [$className, $title, $confirmLabel]) {
            $html = $this->withDialogOpen($response->getContent(), $name, $assignments[$className]->id, $className);

            $this->assertMatchesRegularExpression('#role="alertdialog"[^>]*aria-labelledby="dialog-'.$name.'-judul"#', $html);
            $this->assertStringContainsString('<h2 id="dialog-'.$name.'-judul" class="m-0 text-xl font-bold leading-tight [font-stretch:85%]">'.$title.'</h2>', $html);
            $this->assertStringContainsString($confirmLabel, $html);
            $this->assertStringContainsString("open: true,\n        name: '".$name."'", $html);
            $this->writeHtml('teacher-exam-assignments-'.str_replace('-penugasan', '', $name), $html);
        }
    }

    public function test_the_assign_dialog_names_the_chosen_classes(): void
    {
        $assignments = $this->createClassesWithAssignments();
        $teachings = $this->exam->teacher->teachings()->with('classroom')->get()->keyBy('classroom.name');

        $component = Livewire::actingAs($this->teacher->user)
            ->test(AssignClasses::class, ['exam' => $this->exam])
            ->call('toggleAssignedTeaching', $teachings['8.2']->id)
            ->call('toggleAssignedTeaching', $teachings['7.1']->id)
            ->assertSee('2 kelas dipilih: 8.2, 7.1.')
            ->assertSee('Ujian ditugaskan ke 2 kelas: 8.2, 7.1.')
            ->assertSee('aria-pressed="true"', false);

        $this->assertSame(2, substr_count($component->html(), 'aria-pressed="true"'));
        $this->assertDoesNotMatchRegularExpression('#<button type="button"\s+disabled[^>]*>.*?Buat penugasan\s*</span>#s', $component->html());

        $page = $this->actingAs($this->teacher->user)->get(route('exams.assignments.index', $this->exam))->getContent();
        $page = str_replace(
            ['Belum ada kelas yang dipilih.', 'Ujian ditugaskan ke 0 kelas: -.'],
            ['2 kelas dipilih: 8.2, 7.1.', 'Ujian ditugaskan ke 2 kelas: 8.2, 7.1.'],
            $page,
        );
        foreach ([$teachings['8.2'], $teachings['7.1']] as $teaching) {
            $page = preg_replace(
                '#aria-pressed="false"([^>]*wire:click="toggleAssignedTeaching\('.$teaching->id.'\)")#',
                'aria-pressed="true"$1',
                $page,
            );
        }
        $this->writeHtml('teacher-exam-assignments-assign', $this->withDialogOpen($page, 'buat-penugasan'));
        $this->assertCount(3, $assignments);
    }

    public function test_assign_publish_withdraw_change_status_and_delete_still_work(): void
    {
        $assignments = $this->createClassesWithAssignments();
        $teaching = Teaching::factory()->for($this->teacher)->for($this->exam->course)
            ->for(Classroom::factory()->create(['name' => '9.1', 'grade' => '9']))->create();

        Livewire::actingAs($this->teacher->user)
            ->test(AssignClasses::class, ['exam' => $this->exam])
            ->call('toggleAssignedTeaching', $teaching->id)
            ->set('start_at', now()->addDay()->format('Y-m-d\TH:i'))
            ->set('end_at', now()->addDay()->addHours(2)->format('Y-m-d\TH:i'))
            ->set('duration', 60)
            ->call('assignExam')
            ->assertHasNoErrors()
            ->assertDispatched('show-toast')
            ->assertDispatched('refresh-table')
            ->assertSee('Belum ada kelas yang dipilih.');
        $this->assertDatabaseHas('exam_assignments', ['exam_id' => $this->exam->id, 'teaching_id' => $teaching->id, 'duration' => 60, 'status' => 'not_started']);

        $table = Livewire::actingAs($this->teacher->user)->test(DataTable::class, ['modelId' => $this->exam->id]);

        $table->call('publishExam', $assignments['7.1']->id)->assertDispatched('show-toast');
        $this->assertTrue((bool) $assignments['7.1']->fresh()->published);
        $table->assertSee('Tarik<span class="sr-only"> ujian dari kelas 7.1</span>', false);

        $table->call('publishExam', $assignments['8.2']->id);
        $this->assertFalse((bool) $assignments['8.2']->fresh()->published);
        $table->assertSee('Terbitkan<span class="sr-only"> ujian ke kelas 8.2</span>', false);

        $table->call('changeStatus', $assignments['8.1']->id, 'on_hold');
        $this->assertSame('on_hold', $assignments['8.1']->fresh()->status);

        $table->call('delete', $assignments['8.1']->id)->assertDispatched('show-toast');
        $this->assertModelMissing($assignments['8.1']);
        $table->assertDontSee('penugasan-'.$assignments['8.1']->id, false);
        $table->assertSee('3 penugasan');
    }

    public function test_assign_with_no_time_shows_the_errors_under_the_fields(): void
    {
        $this->createClassesWithAssignments();
        $teachingId = $this->exam->teacher->teachings()->value('id');

        Livewire::actingAs($this->teacher->user)
            ->test(AssignClasses::class, ['exam' => $this->exam])
            ->call('toggleAssignedTeaching', $teachingId)
            ->call('assignExam')
            ->assertHasErrors(['start_at', 'end_at', 'duration'])
            ->assertSee('id="start_at-error"', false)
            ->assertSee('aria-invalid="true"', false);
    }

    /**
     * Rule 10: a student on the assignment route gets what it gets today, a 403.
     */
    public function test_a_student_on_the_assignment_route_gets_what_it_gets_today(): void
    {
        $student = Student::factory()->for(User::factory())->for(Classroom::factory()->create(['grade' => '8']))->create();

        $this->actingAs($student->user)->get(route('exams.assignments.index', $this->exam))->assertForbidden();
    }

    /**
     * The teacher teaches the exam's course in 8.2, 8.1 and 7.1 (and another course in 9.3); the
     * exam is assigned to all three: finished and published in 8.2, ongoing and published in 8.1,
     * not started and not published in 7.1.
     *
     * @return array<string, ExamAssignment>
     */
    private function createClassesWithAssignments(): array
    {
        $assignments = [];
        $states = [
            '8.2' => fn () => ExamAssignment::factory()->finished()->published(),
            '8.1' => fn () => ExamAssignment::factory()->ongoing()->published(),
            '7.1' => fn () => ExamAssignment::factory()->notStarted()->state(['published' => false]),
        ];

        foreach ($states as $className => $state) {
            $teaching = Teaching::factory()
                ->for($this->teacher)
                ->for($this->exam->course)
                ->for(Classroom::factory()->create(['name' => $className, 'grade' => $className[0]]))
                ->create();
            $assignments[$className] = $state()->for($this->exam)->for($teaching)->create([
                'duration' => 90,
                'created_at' => now()->subMinutes(count($assignments)),
            ]);
        }

        Teaching::factory()->for($this->teacher)
            ->for(Course::factory()->create(['name' => 'IPA', 'code' => 'IPA']))
            ->for(Classroom::factory()->create(['name' => '9.3', 'grade' => '9']))
            ->create();

        return $assignments;
    }

    /**
     * The page with one dialog shown as if its button was pressed: the dialog starts open and,
     * for the table's dialogs, the chosen assignment is set. Only for the static screenshot.
     */
    private function withDialogOpen(string $html, string $name, ?int $assignmentId = null, ?string $className = null): string
    {
        $html = preg_replace(
            "#open: false,(\s*)name: '".preg_quote($name, '#')."',(.*?)\sstyle=\"display: none\"#s",
            "open: true,$1name: '".$name."',$2",
            $html,
            1,
            $count,
        );
        $this->assertSame(1, $count, 'Dialog '.$name.' not found.');

        if ($assignmentId !== null) {
            $html = str_replace(
                "x-data=\"{ chosen: { id: null, kelas: '' } }\"",
                "x-data=\"{ chosen: { id: {$assignmentId}, kelas: '{$className}' } }\"",
                $html,
            );
        }

        return $html;
    }

    /**
     * Write a page changed by the test (a dialog open) for html-shot.
     */
    private function writeHtml(string $name, string $html): void
    {
        $this->writePage($name, TestResponse::fromBaseResponse(response($html)));
    }

    /**
     * A real <button> that sets the row's assignment as chosen, opens the named confirm and has
     * the given text (its accessible name) before it closes.
     */
    private function assertRowButton(string $html, int $assignmentId, string $className, string $dialog, string $text): void
    {
        $opens = 'x-on:click="chosen = { id: '.$assignmentId.', kelas: &#039;'.$className.'&#039; }; $dispatch(\'open-modal\', \''.$dialog.'\')">';

        $this->assertMatchesRegularExpression('#<button type="button"[^>]*'.preg_quote($opens, '#').'(?:(?!</button>).)*'.preg_quote($text, '#').'#s', $html);
    }

    /**
     * The visible text of every menu link marked aria-current="page".
     *
     * @return list<string>
     */
    private function currentMenuItems(string $html): array
    {
        preg_match_all('#<a\b[^>]*aria-current="page"[^>]*>(.*?)</a>#s', $html, $matches);

        return array_map(fn (string $inner): string => trim(strip_tags($inner)), $matches[1]);
    }

    private function assertHasNoOldParts(string $html): void
    {
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net', 'Hapus Pertanyaan', 'Pilih Kelas', 'Buat Penugasan Baru'] as $needle) {
            $this->assertStringNotContainsString($needle, $html);
        }
    }
}
