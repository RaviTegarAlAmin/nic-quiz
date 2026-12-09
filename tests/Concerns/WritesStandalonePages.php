<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/**
 * Writes rendered pages to storage/app/ui/pages/<page>.html for html-shot (see docs/ui/README.md,
 * "Pages") when a production build exists. Call setUpStandalonePages() from setUp().
 */
trait WritesStandalonePages
{
    /**
     * Where the rendered pages are written for html-shot (ignored by git). The pages before m3
     * were written to app/ui/pages/before by T014; their screenshots stay in docs/ui/pages/before.
     */
    public const OUTPUT_PATH = 'app/ui/pages';

    private bool $writesHtml = false;

    /**
     * Point Vite at the production build when there is one (and no dev server), otherwise
     * render without Vite and write nothing.
     */
    protected function setUpStandalonePages(): void
    {
        // Livewire keeps "a component was rendered" in a static between tests; without this,
        // its script is injected into pages that have no Livewire component (the exam page).
        Livewire::flushState();

        $this->writesHtml = File::exists(public_path('build/manifest.json')) && ! File::exists(public_path('hot'));

        if ($this->writesHtml) {
            Vite::createAssetPathsUsing(fn (string $path): string => 'file://'.public_path($path));
        } else {
            $this->withoutVite();
        }
    }

    /**
     * Write the page as a standalone HTML file for html-shot. Skipped without a production build.
     */
    private function writePage(string $name, TestResponse $response): void
    {
        if (! $this->writesHtml) {
            return;
        }

        $html = $this->standaloneHtml($response->getContent());

        $this->assertStringNotContainsString('<script type="module" src=', $html);

        $outputPath = storage_path(self::OUTPUT_PATH.'/'.$name.'.html');
        File::ensureDirectoryExists(dirname($outputPath));
        File::put($outputPath, $html);
    }

    /**
     * Make a rendered page work from a file:// URL: the built CSS is inlined with its font URLs
     * pointed at public/build, the built app.js is inlined as a module (browsers refuse module
     * scripts by src from file://; the bundle is one chunk with no imports), images from
     * public/ load from disk, and Livewire's script loads from vendor. CDN links stay as the
     * page has them.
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
        $html = preg_replace_callback(
            '#<script type="module" src="file://([^"]+\.js)"[^>]*></script>#',
            fn (array $match): string => '<script type="module">'.File::get($match[1]).'</script>',
            $html,
        );
        $html = preg_replace_callback(
            '#src="'.preg_quote(url('/'), '#').'/([^"?]+)"#',
            fn (array $match): string => File::exists(public_path($match[1]))
                ? 'src="file://'.public_path($match[1]).'"'
                : $match[0],
            $html,
        );

        return preg_replace(
            '#src="[^"]*/livewire/livewire(\.min)?\.js[^"]*"#',
            'src="file://'.base_path('vendor/livewire/livewire/dist/livewire.min.js').'"',
            $html,
        );
    }
}
