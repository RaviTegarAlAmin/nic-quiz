<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\WritesStandalonePages;
use Tests\TestCase;

/**
 * The staff layout (components/layouts/staff, T033) as a teacher and as an admin, on the profile
 * page and on a route of each menu item: F-14, F-15 (lang="id", skip link, mobile menu button),
 * F-16 (aria-current on the current item, Indonesian labels), F-18, F-20 (no unpkg, no Lucide
 * script). With a production build it writes the profile pages for html-shot
 * (docs/ui/pages/<role>-profile-<width>.png).
 */
class StaffLayoutRenderTest extends TestCase
{
    use RefreshDatabase;
    use WritesStandalonePages;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStandalonePages();
    }

    public function test_the_profile_page_renders_for_a_teacher_in_the_staff_layout(): void
    {
        $teacher = $this->createTeacher();

        $response = $this->actingAs($teacher->user)->get(route('user.profile'));

        $response->assertOk();
        $response->assertSee('<html lang="id">', false);
        $response->assertSee('<title>Profil saya - NIC-Quiz</title>', false);
        $response->assertSee('aria-label="Menu guru"', false);
        $response->assertDontSee('aria-label="Menu siswa"', false);
        $response->assertDontSee('aria-label="Menu admin"', false);
        $response->assertSeeInOrder(['Dashboard', 'Ujian', 'Kelas', 'Budi Hartono, S.Pd.', 'Guru', 'Profil saya', 'Keluar']);
        $response->assertSeeInOrder(['NIP', '198601012010011001', 'Email', 'budi.hartono@example.test', 'Tanggal lahir', '12 Maret 1986', 'Alamat', 'Jl. Merdeka No. 4, Cianjur']);
        $response->assertSee('action="'.route('user.password.change').'"', false);

        $html = $response->getContent();
        $this->assertSame(['Profil saya'], $this->currentItems($html));
        foreach ([route('dashboard.teacher'), route('exams'), route('teacher.classrooms'), route('user.profile')] as $href) {
            $this->assertStringContainsString('href="'.$href.'"', $html);
        }
        $this->assertHasNoCdn($html);
        $this->writePage('teacher-profile', $response);
    }

    public function test_the_profile_page_renders_for_an_admin_in_the_staff_layout(): void
    {
        $adminUser = $this->createAdmin();

        $response = $this->actingAs($adminUser)->get(route('user.profile'));

        $response->assertOk();
        $response->assertSee('<html lang="id">', false);
        $response->assertSee('aria-label="Menu admin"', false);
        $response->assertDontSee('aria-label="Menu guru"', false);
        $response->assertSeeInOrder(['Dashboard', 'Kelas', 'Siswa', 'Guru', 'Admin Tata Usaha', 'Admin', 'Profil saya', 'Keluar']);
        $response->assertSeeInOrder(['Email', 'admin@example.test', 'Tanggal lahir', '21 Juli 1990', 'Alamat', 'Jl. Siliwangi No. 2, Cianjur']);
        $response->assertDontSee('NIP');

        $html = $response->getContent();
        $this->assertSame(['Profil saya'], $this->currentItems($html));
        foreach ([route('admin.dashboard'), route('admin.classrooms'), route('admin.students.index'), route('admin.teachers.index')] as $href) {
            $this->assertStringContainsString('href="'.$href.'"', $html);
        }
        $this->assertHasNoCdn($html);
        $this->writePage('admin-profile', $response);
    }

    /**
     * F-14, F-15: a skip link that shows on focus and leads to the main content, and a mobile
     * menu button that says whether the menu is open and which element it opens. The menu has
     * no x-cloak, so from lg it shows before Alpine starts; below lg a class folds it.
     */
    public function test_the_staff_layout_has_the_skip_link_and_a_labelled_mobile_menu_button(): void
    {
        $html = $this->actingAs($this->createTeacher()->user)->get(route('user.profile'))->getContent();

        $this->assertMatchesRegularExpression('#<a href="\#konten"\s+class="sr-only focus:not-sr-only focus:fixed[^"]*">\s*Lewati ke konten utama#', $html);
        $this->assertStringContainsString('<main id="konten" tabindex="-1"', $html);
        $this->assertMatchesRegularExpression('#<button type="button" x-ref="menuButton"[^>]*x-bind:aria-expanded="menuOpen.toString\(\)"\s+aria-expanded="false" aria-controls="menu-staf"#', $html);

        preg_match('#<nav id="menu-staf"[^>]*>#', $html, $menu);
        $this->assertNotEmpty($menu);
        $this->assertStringNotContainsString('x-cloak', $menu[0]);
        $this->assertStringContainsString('x-bind:class="{ \'max-lg:hidden\': ! menuOpen }"', $menu[0]);
        $this->assertMatchesRegularExpression('#class="[^"]*\bmax-lg:hidden\b#', $menu[0]);
        $this->assertDoesNotMatchRegularExpression('#class="(?:[^"]*\s)?hidden\b#', $menu[0]);
    }

    /**
     * F-16 for the teacher menu: on an exam route (exams.* and teacher.exams.*) "Ujian" is the one
     * current item, on a classroom route "Kelas".
     */
    public function test_the_teacher_menu_marks_the_current_item(): void
    {
        $teacher = $this->createTeacher();
        $this->registerLayoutRoute('teacher.exams.layout-check');
        $this->registerLayoutRoute('teacher.classrooms.layout-check');

        $this->actingAs($teacher->user);

        $this->assertSame(['Ujian'], $this->currentItems($this->get('/_layout-check/teacher.exams.layout-check')->assertOk()->getContent()));
        $this->assertSame(['Kelas'], $this->currentItems($this->get('/_layout-check/teacher.classrooms.layout-check')->assertOk()->getContent()));
    }

    /**
     * F-16 for the admin menu: every admin.students.* route marks "Siswa" (the old sidebar
     * looked for students* and missed them), admin.teachers.* marks "Guru".
     */
    public function test_the_admin_menu_marks_students_on_every_admin_students_route(): void
    {
        $this->actingAs($this->createAdmin());
        $this->registerLayoutRoute('admin.students.layout-check');
        $this->registerLayoutRoute('admin.teachers.layout-check');

        $html = $this->get('/_layout-check/admin.students.layout-check')->assertOk()->getContent();
        $this->assertSame(['Siswa'], $this->currentItems($html));
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('admin.students.index'), '#').'" wire:navigate\s+aria-current="page"#', $html);

        $this->assertSame(['Guru'], $this->currentItems($this->get('/_layout-check/admin.teachers.layout-check')->assertOk()->getContent()));
    }

    public function test_the_staff_layout_shows_session_messages_as_toasts_escaped_for_javascript(): void
    {
        $response = $this->actingAs($this->createTeacher()->user)
            ->withSession(['success' => "Kata sandi O'Brien diubah", 'error' => '</script><b>x</b>'])
            ->get(route('user.profile'));

        $response->assertOk();
        // @js() writes JSON.parse('...'): the apostrophe arrives as \\u0027 inside the string.
        $response->assertSee('Kata sandi O'.str_repeat(chr(92), 2).'u0027Brien diubah', false);
        $response->assertDontSee('</script><b>x</b>', false);
        $this->assertSame(1, substr_count($response->getContent(), 'aria-live="polite"'));
    }

    /**
     * F-20 for the bundle: the built app.js carries no Lucide runtime (createIcons reads the
     * data-lucide attribute, so that string is in the bundle exactly when Lucide is). Needs a
     * production build (npm run build); skipped without one.
     */
    public function test_the_built_app_script_has_no_lucide_runtime(): void
    {
        $manifestPath = public_path('build/manifest.json');
        if (! File::exists($manifestPath)) {
            $this->markTestSkipped('No production build in public/build.');
        }

        $manifest = json_decode(File::get($manifestPath), true);
        $script = File::get(public_path('build/'.$manifest['resources/js/app.js']['file']));

        $this->assertStringNotContainsString('data-lucide', $script);
    }

    private function createTeacher(): Teacher
    {
        return Teacher::factory()
            ->for(User::factory()->state(['name' => 'Budi Hartono, S.Pd.', 'email' => 'budi.hartono@example.test']))
            ->create([
                'name' => 'Budi Hartono, S.Pd.',
                'nip' => '198601012010011001',
                'born_date' => '1986-03-12',
                'address' => 'Jl. Merdeka No. 4, Cianjur',
            ]);
    }

    private function createAdmin(): User
    {
        $adminUser = User::factory()->create(['name' => 'Admin Tata Usaha', 'email' => 'admin@example.test']);
        Admin::factory()->create(['name' => 'Admin Tata Usaha', 'user_id' => $adminUser->id, 'born_date' => '1990-07-21', 'address' => 'Jl. Siliwangi No. 2, Cianjur']);

        return $adminUser;
    }

    /**
     * A route with the given name that renders only the staff layout, so the menu can be checked
     * on a route name of each item without rendering the old pages that still sit on layout/main.
     */
    private function registerLayoutRoute(string $name): void
    {
        Route::middleware('web')->get('/_layout-check/'.$name, fn (): string => Blade::render(
            '<x-layouts.staff title="Cek menu"><h1>Cek menu</h1></x-layouts.staff>',
        ))->name($name);
    }

    /**
     * The visible text of every link marked aria-current="page".
     *
     * @return list<string>
     */
    private function currentItems(string $html): array
    {
        preg_match_all('#<a\b[^>]*aria-current="page"[^>]*>(.*?)</a>#s', $html, $matches);

        return array_map(fn (string $inner): string => trim(strip_tags($inner)), $matches[1]);
    }

    /**
     * F-18, F-20: the page loads nothing from unpkg or another CDN and no Lucide script.
     */
    private function assertHasNoCdn(string $html): void
    {
        foreach (['unpkg.com', 'cdn.jsdelivr.net', 'fonts.bunny.net', 'lucide@', 'createIcons'] as $needle) {
            $this->assertStringNotContainsString($needle, $html);
        }
    }
}
