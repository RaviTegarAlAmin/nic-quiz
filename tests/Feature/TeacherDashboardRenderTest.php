<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\Teacher;
use App\Models\Teaching;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The teacher dashboard (route dashboard.teacher, T034 part A) on the staff layout, as a teacher
 * with no classes, with one class and one exam, and with many. F-24: it shows only what the
 * controller passes (courses, classes, teachings and the exams assigned through them) and none
 * of the old view's invented exams, scores and counts. With a production build it writes
 * storage/app/ui/pages/teacher-dashboard[-empty|-one].html for html-shot.
 */
class TeacherDashboardRenderTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    /**
     * Text of the old view that no teacher's data produced. ("Pemberitahuan", the old notice
     * card's heading, is checked on the view source only: the layout's toast region uses it as
     * its label.)
     */
    private const INVENTED_TEXT = [
        'Ujian Berlangsung',
        'Nilai Rata-Rata Ujian',
        'Ujian 2 IPA Kelas',
        'Seni Budaya',
        '8 Ujian',
        '147 Murid',
        'Peserta',
        'dimulai dalam 10 jam',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();
        Model::preventLazyLoading();
    }

    protected function tearDown(): void
    {
        Model::preventLazyLoading(false);

        parent::tearDown();
    }

    public function test_the_dashboard_of_a_teacher_without_classes_says_so(): void
    {
        $teacher = $this->createTeacher('Siti Rahmawati, S.Pd.');
        $this->createOtherTeachersClass();

        $response = $this->actingAs($teacher->user)->get(route('dashboard.teacher'));

        $response->assertOk();
        $this->assertStaffLayout($response->getContent());
        $response->assertSee('Halo, Siti');
        $response->assertSee('Anda belum terdaftar mengajar di kelas mana pun.');
        $response->assertSeeInOrder(['0', 'Mapel', 'belum ada mapel', '0', 'Kelas', 'belum ada kelas', '0', 'Ujian ditugaskan', 'belum ada penugasan']);
        $response->assertSeeInOrder(['Kelas yang Anda ajar', 'Belum ada kelas', 'Kelas dan mapel yang Anda ajar diatur oleh admin sekolah.']);
        $response->assertSeeInOrder(['Ujian di kelas Anda', 'Belum ada ujian yang ditugaskan']);
        $response->assertDontSee('Bahasa Inggris');
        $response->assertDontSee('Ujian Guru Lain');
        $this->assertNoInventedText($response->getContent());
        $this->writePage('teacher-dashboard-empty', $response);
    }

    public function test_the_greeting_skips_a_leading_title(): void
    {
        $teacher = $this->createTeacher('Drs. H. Ahmad Fauzi, M.Pd.');

        $response = $this->actingAs($teacher->user)->get(route('dashboard.teacher'));

        $response->assertOk();
        $response->assertSee('Halo, Ahmad');
        $response->assertDontSee('Halo, Drs.');
    }

    public function test_the_dashboard_of_a_teacher_with_one_class_and_one_exam(): void
    {
        $teacher = $this->createTeacher('Budi Santoso, S.Pd.');
        $math = Course::factory()->create(['name' => 'Matematika', 'code' => 'MTK']);
        $teaching = Teaching::factory()->for($math)->for($teacher)->for(Classroom::factory()->create(['name' => '8.2', 'grade' => '8']))->create();
        $exam = Exam::factory()->create(['title' => 'Ulangan Harian: Persamaan Linear Satu Variabel', 'teacher_id' => $teacher->id, 'course_id' => $math->id]);
        ExamAssignment::factory()->ongoing()->published()->for($exam)->for($teaching)->create();
        Exam::factory()->create(['title' => 'Kuis Belum Ditugaskan', 'teacher_id' => $teacher->id, 'course_id' => $math->id]);
        $this->createOtherTeachersClass();

        $response = $this->actingAs($teacher->user)->get(route('dashboard.teacher'));

        $response->assertOk();
        $this->assertStaffLayout($response->getContent());
        $response->assertSee('Halo, Budi');
        $response->assertSee('Anda mengajar 1 mapel di 1 kelas.');
        $response->assertSeeInOrder(['1', 'Mapel', 'Matematika', '1', 'Kelas', '8.2', '1', 'Ujian ditugaskan', '1 penugasan ke kelas']);
        $response->assertSeeInOrder(['Kelas yang Anda ajar', 'Kelas', 'Mapel', 'Ujian ditugaskan', '8.2', 'MTK', 'Matematika', '1']);
        $response->assertSeeInOrder(['Ujian di kelas Anda', 'Ulangan Harian: Persamaan Linear Satu Variabel', 'Matematika', 'kelas 8.2', '1 penugasan']);
        $response->assertDontSee('Kuis Belum Ditugaskan');
        $response->assertDontSee('Bahasa Inggris');
        $response->assertDontSee('Ujian Guru Lain');
        $response->assertDontSee('ujian, yang terbaru dibuat lebih dulu');
        $this->assertNoInventedText($response->getContent());
        $this->writePage('teacher-dashboard-one', $response);
    }

    public function test_the_dashboard_of_a_teacher_with_many_classes_and_exams(): void
    {
        $teacher = $this->createTeacher('Budi Santoso, S.Pd.');
        $courses = [
            'MTK' => Course::factory()->create(['name' => 'Matematika', 'code' => 'MTK']),
            'IPA' => Course::factory()->create(['name' => 'IPA', 'code' => 'IPA']),
            'INF' => Course::factory()->create(['name' => 'Informatika', 'code' => 'INF']),
            'PKN' => Course::factory()->create(['name' => 'Pendidikan Pancasila', 'code' => 'PKN']),
        ];
        $teachings = [];
        foreach (['7.1' => 'IPA', '7.2' => 'IPA', '8.1' => 'MTK', '8.2' => 'MTK', '9.1' => 'INF', '9.2' => 'PKN'] as $classroomName => $code) {
            $classroom = Classroom::factory()->create(['name' => $classroomName, 'grade' => $classroomName[0]]);
            $teachings[$classroomName] = Teaching::factory()->for($courses[$code])->for($teacher)->for($classroom)->create();
        }

        $examTitles = [
            ['Ulangan Harian IPA: Bab 1 Zat dan Wujudnya', ['7.1', '7.2']],
            ['Ulangan Harian IPA: Bab 2 Suhu dan Kalor', ['7.1', '7.2']],
            ['Ulangan Harian IPA: Bab 3 Gaya dan Gerak', ['7.1']],
            ['Ulangan Harian: Persamaan Linear Satu Variabel', ['8.1', '8.2']],
            ['Ulangan Harian: Sistem Persamaan Linear Dua Variabel', ['8.1', '8.2']],
            ['Kuis Bilangan Bulat', ['8.2']],
            ['Penilaian Tengah Semester Matematika Kelas 8', ['8.1', '8.2']],
            ['Kuis Algoritma dan Pemrograman', ['9.1']],
            ['Ulangan Harian Informatika: Jaringan Komputer', ['9.1']],
            ['Ulangan Harian Pendidikan Pancasila: Norma dan Keadilan', ['9.2']],
        ];
        foreach ($examTitles as [$title, $classroomNames]) {
            $course = $teachings[$classroomNames[0]]->course;
            $exam = Exam::factory()->create(['title' => $title, 'teacher_id' => $teacher->id, 'course_id' => $course->id]);
            foreach ($classroomNames as $classroomName) {
                ExamAssignment::factory()->finished()->published()->for($exam)->for($teachings[$classroomName])->create();
            }
        }
        $this->createOtherTeachersClass();

        $response = $this->actingAs($teacher->user)->get(route('dashboard.teacher'));

        $response->assertOk();
        $this->assertStaffLayout($response->getContent());
        $response->assertSee('Anda mengajar 4 mapel di 6 kelas.');
        $response->assertSeeInOrder(['4', 'Mapel', 'IPA, Matematika, Informatika dan 1 lainnya']);
        $response->assertSeeInOrder(['6', 'Kelas', '7.1, 7.2, 8.1, 8.2 dan 2 lainnya']);
        $response->assertSeeInOrder(['10', 'Ujian ditugaskan']);
        $response->assertSee('15 penugasan ke kelas');
        $response->assertSeeInOrder(['7.1', 'IPA', '3', '7.2', 'IPA', '2', '8.1', 'Matematika', '3', '8.2', 'Matematika', '4', '9.1', 'Informatika', '2', '9.2', 'Pendidikan Pancasila', '1']);
        // Newest exam first; eight are listed, the footer says how many there are.
        $response->assertSeeInOrder([
            'Ulangan Harian Pendidikan Pancasila: Norma dan Keadilan',
            'Ulangan Harian Informatika: Jaringan Komputer',
            'Penilaian Tengah Semester Matematika Kelas 8', 'kelas 8.1 dan 8.2', '2 penugasan',
            'Ulangan Harian IPA: Bab 3 Gaya dan Gerak',
            '8 dari 10 ujian, yang terbaru dibuat lebih dulu.',
        ]);
        $response->assertDontSee('Bab 1 Zat dan Wujudnya');
        $response->assertDontSee('Bab 2 Suhu dan Kalor');
        $response->assertDontSee('Bahasa Inggris');
        $response->assertDontSee('Ujian Guru Lain');
        $this->assertNoInventedText($response->getContent());
        $this->writePage('teacher-dashboard', $response);
    }

    /**
     * F-24, checked on the view source: none of the old view's invented exams, classes, scores
     * and counts is left, and the view sits on the staff layout instead of layout.main. Blade
     * comments are left out: the view's header names the removed cards.
     */
    public function test_the_dashboard_view_has_no_hard_coded_exam_class_or_count(): void
    {
        $source = preg_replace('/\{\{--.*?--\}\}/s', '', File::get(resource_path('views/teacher/dashboard.blade.php')));

        $this->assertStringContainsString('<x-layouts.staff', $source);
        $this->assertStringNotContainsString('layout.main', $source);
        foreach ([...self::INVENTED_TEXT, 'Pemberitahuan', '8.1', '8.3', '8.5', 'IPS', '72', '46', '63', '98'] as $needle) {
            $this->assertStringNotContainsString($needle, $source);
        }
    }

    private function createTeacher(string $name): Teacher
    {
        return Teacher::factory()
            ->for(User::factory()->state(['name' => $name]))
            ->create(['name' => $name]);
    }

    /**
     * Another teacher's class, subject and exam, which no teacher's dashboard but theirs shows.
     */
    private function createOtherTeachersClass(): void
    {
        $otherTeacher = $this->createTeacher('Dewi Lestari, S.Pd.');
        $english = Course::factory()->create(['name' => 'Bahasa Inggris', 'code' => 'BIG']);
        $teaching = Teaching::factory()->for($english)->for($otherTeacher)->for(Classroom::factory()->create(['name' => '9.3', 'grade' => '9']))->create();
        $exam = Exam::factory()->create(['title' => 'Ujian Guru Lain', 'teacher_id' => $otherTeacher->id, 'course_id' => $english->id]);
        ExamAssignment::factory()->ongoing()->published()->for($exam)->for($teaching)->create();
    }

    /**
     * Staff layout with the teacher menu, Dashboard marked as the current page, nothing from a CDN.
     */
    private function assertStaffLayout(string $html): void
    {
        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('<title>Dashboard - NIC-Quiz</title>', $html);
        $this->assertStringContainsString('aria-label="Menu guru"', $html);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('dashboard.teacher'), '#').'" wire:navigate\s+aria-current="page"#', $html);
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net'] as $cdn) {
            $this->assertStringNotContainsString($cdn, $html);
        }
    }

    private function assertNoInventedText(string $html): void
    {
        foreach (self::INVENTED_TEXT as $needle) {
            $this->assertStringNotContainsString($needle, $html, "The page still shows \"{$needle}\".");
        }
    }
}
