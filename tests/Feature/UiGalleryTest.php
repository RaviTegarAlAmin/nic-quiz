<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class UiGalleryTest extends TestCase
{
    /**
     * Where the rendered gallery is written for html-shot (ignored by git).
     */
    public const OUTPUT_PATH = 'app/ui/gallery.html';

    /**
     * The gallery renders every section inside the student layout. Needs no asset build.
     */
    public function test_the_gallery_renders_inside_the_student_layout(): void
    {
        $this->withoutVite();

        $html = view('ui.gallery')->render();

        $this->assertStringContainsString('Lewati ke konten utama', $html);
        $this->assertStringContainsString('aria-label="Menu siswa"', $html);
        foreach (['Dashboard', 'Ujian', 'Nilai', 'Kelas'] as $tabLabel) {
            $this->assertStringContainsString($tabLabel, $html);
        }
        $this->assertMatchesRegularExpression('#aria-current="page"[^>]*>\s*<svg[^>]*>.*?</svg>\s*Dashboard#s', $html);
        $this->assertStringContainsString('Kelas VIII B', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        foreach (['foundations', 'actions', 'forms', 'display', 'structure', 'overlays', 'exam', 'staff'] as $part) {
            $this->assertStringContainsString('id="galeri-'.$part.'"', $html);
        }
    }

    /**
     * The gallery is written to a standalone HTML file for html-shot that loads the built
     * assets and Livewire's script (with Alpine) from disk. Needs a production build.
     */
    public function test_the_gallery_renders_to_a_standalone_html_file(): void
    {
        if (! File::exists(public_path('build/manifest.json')) || File::exists(public_path('hot'))) {
            $this->markTestSkipped('Needs a production build: run `npm run build` and stop the Vite dev server (public/hot).');
        }

        Vite::createAssetPathsUsing(fn (string $path): string => 'file://'.public_path($path));

        $html = $this->standaloneHtml(view('ui.gallery')->render());

        $this->assertStringContainsString('id="galeri-exam"', $html);
        $this->assertStringContainsString('--indigo: #6546E0', $html);
        $this->assertStringContainsString('url(file://'.public_path('build/assets/'), $html);
        $this->assertStringContainsString('livewire/dist/livewire.min.js', $html);
        $this->assertStringNotContainsString('type="module"', $html);

        $outputPath = storage_path(self::OUTPUT_PATH);
        File::ensureDirectoryExists(dirname($outputPath));
        File::put($outputPath, $html);

        $this->assertFileExists($outputPath);
    }

    /**
     * Make the rendered page work from a file:// URL: the built CSS is inlined with its font
     * URLs pointed at public/build, Livewire's script (which starts Alpine) is loaded from
     * vendor, and the app.js module is dropped because browsers refuse module scripts from
     * file:// (it holds Chart.js, Quill and Lucide, which the gallery does not use).
     */
    private function standaloneHtml(string $html): string
    {
        $html = preg_replace_callback(
            '#<link rel="stylesheet" href="file://([^"]+\.css)"[^>]*>#',
            fn (array $match): string => '<style>'.str_replace(
                'url(/build/',
                'url(file://'.public_path('build/'),
                File::get($match[1]),
            ).'</style>',
            $html,
        );
        $html = preg_replace('#<link rel="(?:preload|modulepreload)"[^>]*>\s*#', '', $html);
        $html = preg_replace('#<script type="module"[^>]*></script>\s*#', '', $html);

        return preg_replace(
            '#src="[^"]*/livewire/livewire(\.min)?\.js[^"]*"#',
            'src="file://'.base_path('vendor/livewire/livewire/dist/livewire.min.js').'"',
            $html,
        );
    }

    /**
     * The gallery has no route, so it cannot be opened in production.
     */
    public function test_the_gallery_has_no_route(): void
    {
        $this->get('/ui/gallery')->assertNotFound();
    }
}
