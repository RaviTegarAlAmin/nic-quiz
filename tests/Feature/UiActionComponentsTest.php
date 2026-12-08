<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use Tests\TestCase;

class UiActionComponentsTest extends TestCase
{
    public function test_button_passes_livewire_and_alpine_attributes_through(): void
    {
        $html = Blade::render('<x-ui.button variant="primary" icon="send" wire:click="kirim" x-bind:aria-pressed="flagged">Kirim Jawaban</x-ui.button>');

        $this->assertStringContainsString('type="button"', $html);
        $this->assertStringContainsString('wire:click="kirim"', $html);
        $this->assertStringContainsString('x-bind:aria-pressed="flagged"', $html);
        $this->assertStringContainsString('bg-indigo', $html);
        $this->assertStringContainsString('Kirim Jawaban', $html);
        $this->assertStringNotContainsString(' disabled', $html);
    }

    public function test_a_loading_button_is_busy_disabled_and_swaps_its_text(): void
    {
        $html = Blade::render('<x-ui.button type="submit" icon="save" loading loading-text="Menyimpan...">Simpan</x-ui.button>');

        $this->assertMatchesRegularExpression('#<button type="submit" disabled\s+data-loading aria-busy="true"#', $html);
        $this->assertStringContainsString('<path d="M21 12a9 9 0 1 1-6.219-8.56"/>', $html);
        $this->assertMatchesRegularExpression('#<span class="group-\[:is\(\[data-loading\],\.is-loading\)\]:hidden">\s*Simpan\s*</span>#', $html);
        $this->assertMatchesRegularExpression('#<span class="hidden group-\[:is\(\[data-loading\],\.is-loading\)\]:inline">Menyimpan...</span>#', $html);
    }

    /**
     * The documented Livewire pattern: wire:loading.attr="disabled" blocks clicks and Enter/Space
     * during the request, wire:loading.class="is-loading" switches on the loading look (one
     * wire:loading.attr per element, so the look cannot ride on a second attribute).
     */
    public function test_buttons_render_the_livewire_loading_pattern_and_style_it(): void
    {
        $directives = 'wire:click="kirim" wire:target="kirim" wire:loading.attr="disabled" wire:loading.class="is-loading"';

        foreach ([
            Blade::render('<x-ui.button variant="primary" icon="send" '.$directives.' loading-text="Mengirim...">Kirim Jawaban</x-ui.button>'),
            Blade::render('<x-ui.icon-button icon="trash" label="Hapus soal" '.$directives.' />'),
        ] as $html) {
            $this->assertStringContainsString('wire:loading.attr="disabled"', $html);
            $this->assertStringContainsString('wire:loading.class="is-loading"', $html);
            $this->assertStringContainsString('wire:target="kirim"', $html);
            $this->assertStringNotContainsString(' disabled ', $html);
            $this->assertStringNotContainsString('data-loading aria-busy', $html);
            $this->assertStringContainsString('[&amp;:is([data-loading],.is-loading)]:pointer-events-none', $html);
            $this->assertStringContainsString(':not([data-loading],.is-loading)]:bg-ground', $html);
            $this->assertStringContainsString('group-[:is([data-loading],.is-loading)]:block', $html);
        }
    }

    public function test_a_pressed_toggle_reports_its_state(): void
    {
        $html = Blade::render('<x-ui.button icon="bookmark" :pressed="true">Ditandai</x-ui.button>');

        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('group-aria-pressed:fill-current', $html);
    }

    public function test_link_button_is_a_link_and_drops_its_href_when_disabled(): void
    {
        $html = Blade::render('<x-ui.link-button href="/siswa/nilai" size="sm" wire:navigate>Lihat semua nilai</x-ui.link-button>');

        $this->assertMatchesRegularExpression('#<a\s+href="/siswa/nilai"[^>]*wire:navigate#', $html);
        $this->assertStringContainsString('h-8', $html);

        $disabled = Blade::render('<x-ui.link-button href="/siswa/ujian/3" disabled>Belum dibuka</x-ui.link-button>');

        $this->assertStringContainsString('aria-disabled="true"', $disabled);
        $this->assertStringNotContainsString('href=', $disabled);
    }

    public function test_icon_button_is_labelled_for_screen_readers(): void
    {
        $html = Blade::render('<x-ui.icon-button icon="trash" tone="danger" label="Hapus Rani Saputri" wire:click="hapus(12)" />');

        $this->assertStringContainsString('aria-label="Hapus Rani Saputri"', $html);
        $this->assertStringContainsString('title="Hapus Rani Saputri"', $html);
        $this->assertStringContainsString('wire:click="hapus(12)"', $html);
        $this->assertStringContainsString('hover:text-bad', $html);
    }

    public function test_icon_is_decorative_unless_it_has_a_label(): void
    {
        $decorative = Blade::render('<x-ui.icon name="clock" size="lg" />');

        $this->assertStringContainsString('aria-hidden="true"', $decorative);
        $this->assertStringContainsString('size-6', $decorative);
        $this->assertStringContainsString('fill-none', $decorative);

        $meaningful = Blade::render('<x-ui.icon name="lock" label="Ujian terkunci" />');

        $this->assertStringContainsString('role="img" aria-label="Ujian terkunci"', $meaningful);
        $this->assertStringNotContainsString('aria-hidden', $meaningful);
    }

    public function test_an_unknown_icon_name_fails_loudly(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Unknown icon [no-such-icon]');

        Blade::render('<x-ui.icon name="no-such-icon" />');
    }

    public function test_the_gallery_section_renders_every_action_component(): void
    {
        $html = view('ui.gallery.actions', ['sectionId' => 'galeri-actions', 'sectionTitle' => 'Tombol dan ikon'])->render();

        $this->assertStringContainsString('id="galeri-actions"', $html);
        $this->assertStringContainsString('Mulai Ujian', $html);
        $this->assertStringContainsString('Belum dibuka', $html);
        $this->assertStringContainsString('aria-label="Sunting Rani Saputri"', $html);
        $this->assertStringContainsString('x-bind:data-loading="saving" x-bind:disabled="saving"', $html);
        $this->assertStringContainsString('wire:loading.attr="disabled" wire:loading.class="is-loading"', $html);
        $this->assertStringNotContainsString('wire:loading.attr="data-loading"', $html);
        $this->assertMatchesRegularExpression('#<h3[^>]*>Tombol: jenis dan keadaan</h3>#', $html);
        $this->assertStringContainsString('loader-circle', $html);
    }
}
