<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use Tests\TestCase;

class UiDisplayComponentsTest extends TestCase
{
    public function test_a_score_at_or_above_the_kkm_is_plain_ink_without_a_warning(): void
    {
        $html = Blade::render('<x-ui.score-badge :score="75" />');

        $this->assertStringContainsString('text-ink', $html);
        $this->assertStringContainsString('75,0', $html);
        $this->assertStringNotContainsString('sr-only', $html);
        $this->assertStringNotContainsString('<svg', $html);
    }

    public function test_a_score_between_floor_and_kkm_warns_with_a_comma_decimal_and_screen_reader_text(): void
    {
        $html = Blade::render('<x-ui.score-badge :score="64.5" />');

        $this->assertStringContainsString('text-warn', $html);
        $this->assertStringContainsString('64,5', $html);
        $this->assertStringContainsString('<span class="sr-only">(di bawah KKM 75)</span>', $html);
        $this->assertStringContainsString('<svg aria-hidden="true"', $html);

        $atFloor = Blade::render('<x-ui.score-badge :score="60" />');

        $this->assertStringContainsString('text-warn', $atFloor);
    }

    public function test_a_score_below_the_floor_is_bad_and_names_a_custom_kkm(): void
    {
        $html = Blade::render('<x-ui.score-badge :score="58" :kkm="72.5" />');

        $this->assertStringContainsString('text-bad', $html);
        $this->assertStringContainsString('58,0', $html);
        $this->assertStringContainsString('<span class="sr-only">(jauh di bawah KKM 72,5)</span>', $html);
    }

    public function test_an_ungraded_score_shows_the_pending_text(): void
    {
        $html = Blade::render('<x-ui.score-badge :score="null" />');

        $this->assertStringContainsString('belum dinilai', $html);
        $this->assertStringContainsString('text-idle', $html);
    }

    public function test_progress_clamps_its_value_and_describes_it(): void
    {
        $over = Blade::render('<x-ui.progress :value="120" label="Rata-rata IPA" />');

        $this->assertStringContainsString('role="progressbar" aria-label="Rata-rata IPA"', $over);
        $this->assertStringContainsString('aria-valuenow="100"', $over);
        $this->assertStringContainsString('aria-valuetext="100"', $over);
        $this->assertStringContainsString('style="width: 100%"', $over);

        $under = Blade::render('<x-ui.progress :value="-5" label="Rata-rata IPA" />');

        $this->assertStringContainsString('aria-valuenow="0"', $under);
        $this->assertStringContainsString('style="width: 0%"', $under);

        $ofMax = Blade::render('<x-ui.progress size="sm" :value="18" :max="28" label="Soal terjawab" />');

        $this->assertStringContainsString('aria-valuemax="28"', $ofMax);
        $this->assertStringContainsString('aria-valuetext="18 dari 28"', $ofMax);
    }

    public function test_progress_under_the_kkm_says_so_and_draws_the_tick(): void
    {
        $html = Blade::render('<x-ui.progress :value="71.2" :kkm="75" label="Rata-rata IPS" />');

        $this->assertStringContainsString('aria-valuetext="71,2, di bawah KKM 75"', $html);
        $this->assertStringContainsString('style="--kkm: 75%;"', $html);
        $this->assertStringContainsString('repeating-linear-gradient', $html);

        $passed = Blade::render('<x-ui.progress :value="80.1" :kkm="75" label="Rata-rata Bahasa Inggris" />');

        $this->assertStringContainsString('aria-valuetext="80,1, mencapai KKM 75"', $passed);
        $this->assertStringContainsString('bg-indigo', $passed);
    }

    public function test_progress_appends_a_caller_style_to_the_kkm_variable(): void
    {
        $html = Blade::render('<x-ui.progress :value="50" :kkm="75" label="Rata-rata IPS" style="margin-top: 4px" />');

        $this->assertSame(2, substr_count($html, 'style='), 'one style on the track, one on the fill');
        $this->assertStringContainsString('style="--kkm: 75%; margin-top: 4px;"', $html);

        $withoutKkm = Blade::render('<x-ui.progress :value="50" label="Soal terjawab" style="margin-top: 4px" />');

        $this->assertStringContainsString('style="margin-top: 4px;"', $withoutKkm);
        $this->assertStringNotContainsString('--kkm', $withoutKkm);
    }

    public function test_a_bound_progress_follows_its_alpine_value_from_the_server_first_paint(): void
    {
        $html = Blade::render('<x-ui.progress size="sm" :value="2" :max="4" label="Soal terjawab" bind="answeredCount" />');

        $this->assertStringContainsString('aria-valuenow="2"', $html);
        $this->assertStringContainsString('aria-valuetext="2 dari 4"', $html);
        $this->assertStringContainsString('style="width: 50%"', $html);
        $this->assertStringContainsString('x-bind:aria-valuenow="Math.min(4, Math.max(0, Number(answeredCount) || 0))"', $html);
        $this->assertStringContainsString('+ &#039; dari 4&#039;"', $html);
        $this->assertStringContainsString('x-bind:style="&#039;width: &#039; + (Math.round(Math.min(4, Math.max(0, Number(answeredCount) || 0)) / 4 * 10000) / 100) + &#039;%&#039;"', $html);

        $static = Blade::render('<x-ui.progress :value="2" :max="4" label="Soal terjawab" />');
        $this->assertStringNotContainsString('x-bind:', $static);
    }

    public function test_progress_without_a_label_fails_loudly(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('x-ui.progress needs a label');

        Blade::render('<x-ui.progress :value="50" />');
    }

    public function test_progress_with_an_empty_label_fails_loudly(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('x-ui.progress needs a label');

        Blade::render('<x-ui.progress :value="50" label="" />');
    }

    public function test_a_card_with_an_id_and_title_is_a_labelled_section(): void
    {
        $html = Blade::render('<x-ui.card id="rata" title="Rata-rata per mata pelajaran" :level="2">Isi</x-ui.card>');

        $this->assertMatchesRegularExpression('#^\s*<section [^>]*aria-labelledby="rata-judul"[^>]*id="rata"#', $html);
        $this->assertMatchesRegularExpression('#<h2\s+id="rata-judul"#', $html);
        $this->assertStringContainsString('</section>', $html);
    }

    public function test_a_card_without_an_id_is_a_plain_div(): void
    {
        $html = Blade::render('<x-ui.card title="Tag dan nilai" variant="box">Isi</x-ui.card>');

        $this->assertMatchesRegularExpression('#^\s*<div class="#', $html);
        $this->assertStringNotContainsString('aria-labelledby', $html);
        $this->assertMatchesRegularExpression('#<h3\s+class="#', $html);
        $this->assertStringContainsString('border-line-thin', $html);
    }

    public function test_the_gallery_section_renders_every_display_component(): void
    {
        $html = view('ui.gallery.display', ['sectionId' => 'galeri-display', 'sectionTitle' => 'Tampilan data'])->render();

        $this->assertStringContainsString('id="galeri-display"', $html);
        $this->assertStringContainsString('aria-labelledby="galeri-display-rata-judul"', $html);
        $this->assertStringContainsString('aria-valuetext="58, di bawah KKM 75"', $html);
        $this->assertStringContainsString('(di bawah KKM 75)', $html);
        $this->assertStringContainsString('Belum ada ujian untuk VIII B', $html);
        $this->assertMatchesRegularExpression('#<a\s+href="\#galeri-display"[^>]*>\s*(<span[^>]*>\s*)?Lihat jadwal ujian#', $html);
        $this->assertStringContainsString('Memuat daftar ujian aktif', $html);
    }
}
