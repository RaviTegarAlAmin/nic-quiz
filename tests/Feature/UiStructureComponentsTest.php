<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class UiStructureComponentsTest extends TestCase
{
    public function test_tabs_are_a_tablist_with_only_the_selected_tab_in_the_tab_order(): void
    {
        $tabs = [
            'all' => 'Semua',
            'live' => ['label' => 'Berlangsung', 'count' => 2],
            'closed' => ['label' => 'Selesai', 'disabled' => true],
        ];

        $html = Blade::render('<x-ui.tabs id="saring" label="Saring ujian" :tabs="$tabs" controls="daftar-ujian" />', ['tabs' => $tabs]);

        $this->assertStringContainsString('role="tablist" aria-label="Saring ujian"', $html);
        $this->assertMatchesRegularExpression('#aria-controls="daftar-ujian"\s+aria-selected="true" tabindex="0"#', $this->tab($html, 'saring-tab-1'));
        $this->assertMatchesRegularExpression('#aria-selected="false" tabindex="-1"#', $this->tab($html, 'saring-tab-2'));
        $this->assertMatchesRegularExpression('#\sdisabled\s#', $this->tab($html, 'saring-tab-3'));
        $this->assertStringContainsString('x-modelable="selected"', $html);
        $this->assertStringNotContainsString('role="tabpanel"', $html, 'Without a slot the tabs control a region elsewhere.');
    }

    public function test_tabs_skip_a_disabled_first_tab_and_label_their_panel_by_the_selected_tab(): void
    {
        $tabs = ['draft' => ['label' => 'Draf', 'disabled' => true], 'summary' => 'Ringkasan', 'detail' => 'Rincian'];

        $html = Blade::render('<x-ui.tabs id="nilai" label="Bagian nilai" variant="line" :tabs="$tabs">Isi bagian</x-ui.tabs>', ['tabs' => $tabs]);

        $this->assertStringContainsString('aria-selected="true"', $this->tab($html, 'nilai-tab-2'));
        $this->assertStringContainsString('aria-selected="false"', $this->tab($html, 'nilai-tab-1'));
        $this->assertStringContainsString('aria-controls="nilai-panel"', $this->tab($html, 'nilai-tab-3'));
        $this->assertMatchesRegularExpression('#role="tabpanel" id="nilai-panel" tabindex="0"\s+aria-labelledby="nilai-tab-2"#', $html);
    }

    public function test_a_table_is_a_labelled_focusable_region_with_a_hidden_caption(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.table caption="Nilai terbaru Rani Saputri" min-width="640px" loading>
                <x-slot:head><th scope="col">Nama ujian</th><th scope="col">Tanggal</th><th scope="col" class="text-right">Nilai</th></x-slot:head>
                <tr><th scope="row">UH Bab 3</th><td>8 Des</td><td class="text-right">82</td></tr>
                <x-slot:empty>Belum ada nilai.</x-slot:empty>
            </x-ui.table>
            BLADE);

        $this->assertStringContainsString('role="region" aria-label="Nilai terbaru Rani Saputri" tabindex="0" aria-busy="true"', $html);
        $this->assertStringContainsString('<caption class="sr-only">Nilai terbaru Rani Saputri</caption>', $html);
        $this->assertStringContainsString('style="min-width: 640px"', $html);
        $this->assertStringContainsString('UH Bab 3', $html);
        $this->assertStringNotContainsString('Belum ada nilai.', $html);
    }

    public function test_an_empty_table_shows_its_empty_row_across_every_column(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.table caption="Nilai terbaru" caption-visible>
                <x-slot:head><th scope="col">Nama ujian</th><th scope="col">Tanggal</th><th scope="col">Nilai</th></x-slot:head>
                <x-slot:empty>Belum ada nilai.</x-slot:empty>
            </x-ui.table>
            BLADE);

        $this->assertMatchesRegularExpression('#<td colspan="3"[^>]*>Belum ada nilai\.</td>#', $html);
        $this->assertDoesNotMatchRegularExpression('#<caption class="sr-only"#', $html);
        $this->assertStringNotContainsString('aria-busy', $html);
    }

    public function test_pagination_folds_long_runs_around_the_current_page(): void
    {
        $html = Blade::render('<x-ui.pagination :current="10" :last="20" url="?halaman={page}" />');

        $this->assertSame(['1', '…', '9', '10', '11', '…', '20'], $this->pageSequence($html));
        $this->assertStringContainsString('<a href="?halaman=10" aria-current="page" aria-label="Halaman 10"', $html);
        $this->assertStringContainsString('<a href="?halaman=9" rel="prev" aria-label="Halaman sebelumnya"', $html);
        $this->assertStringContainsString('<a href="?halaman=11" rel="next" aria-label="Halaman berikutnya"', $html);
        $this->assertStringContainsString('<span class="grid h-8 min-w-6 place-items-center text-ink-2" aria-hidden="true">…</span>', $html);
    }

    public function test_pagination_never_folds_away_a_single_page(): void
    {
        $nearStart = Blade::render('<x-ui.pagination :current="4" :last="20" url="?halaman={page}" />');
        $nearEnd = Blade::render('<x-ui.pagination :current="17" :last="20" url="?halaman={page}" />');
        $short = Blade::render('<x-ui.pagination :current="4" :last="7" url="?halaman={page}" />');

        $this->assertSame(['1', '2', '3', '4', '5', '…', '20'], $this->pageSequence($nearStart));
        $this->assertSame(['1', '…', '16', '17', '18', '19', '20'], $this->pageSequence($nearEnd));
        $this->assertSame(['1', '2', '3', '4', '5', '6', '7'], $this->pageSequence($short));
    }

    public function test_pagination_disables_rather_than_hides_a_missing_previous_page(): void
    {
        $html = Blade::render('<x-ui.pagination :current="1" :last="3" url="?halaman={page}" />');

        $this->assertStringContainsString('<a role="link" aria-disabled="true" aria-label="Halaman sebelumnya"', $html);
        $this->assertStringNotContainsString('rel="prev"', $html);
        $this->assertStringContainsString('<a href="?halaman=2" rel="next"', $html);
    }

    public function test_livewire_pagination_renders_buttons_for_the_with_pagination_trait(): void
    {
        $html = Blade::render('<x-ui.pagination livewire page-name="siswa" :current="1" :last="3" />');

        $this->assertStringContainsString('<button type="button" disabled aria-label="Halaman sebelumnya"', $html);
        $this->assertStringContainsString('<button type="button" aria-current="page" aria-label="Halaman 1"', $html);
        $this->assertStringContainsString('wire:click="gotoPage(2, \'siswa\')"', $html);
        $this->assertStringContainsString('wire:click="nextPage(\'siswa\')"', $html);
        $this->assertStringNotContainsString('href=', $html);
    }

    public function test_pagination_reads_a_length_aware_paginator_and_summarises_the_range(): void
    {
        $paginator = new LengthAwarePaginator(range(11, 20), 34, 10, 2, ['path' => '/siswa']);

        $html = Blade::render('<x-ui.pagination :paginator="$paginator" item-label="siswa" loading />', ['paginator' => $paginator]);

        $this->assertMatchesRegularExpression('#<p class="m-0" aria-live="polite">\s*Menampilkan 11–20 dari 34 siswa\s*</p>#', $html);
        $this->assertStringContainsString('<nav aria-label="Halaman siswa"', $html);
        $this->assertStringContainsString('href="/siswa?page=1" rel="prev"', $html);
        $this->assertSame(['1', '2', '3', '4'], $this->pageSequence($html));
        $this->assertStringContainsString('2<span aria-hidden="true"> / </span><span class="sr-only"> dari </span>4', $html);
        $this->assertStringContainsString('aria-busy="true"', $html);
    }

    public function test_pagination_with_nothing_to_page_shows_only_the_summary_or_nothing(): void
    {
        $empty = Blade::render('<x-ui.pagination :last="1" :total="0" :per-page="10" item-label="ujian" />');
        $silent = Blade::render('<x-ui.pagination :last="1" :total="8" :per-page="10" :summary="false" />');

        $this->assertStringContainsString('Tidak ada ujian', $empty);
        $this->assertStringNotContainsString('<nav', $empty);
        $this->assertSame('', trim($silent));
    }

    /**
     * The opening tag of the tab with the given id.
     */
    private function tab(string $html, string $id): string
    {
        $this->assertSame(1, preg_match('#<button type="button" role="tab" id="'.$id.'"[^>]*>#', $html, $match), "No tab {$id}.");

        return $match[0];
    }

    /**
     * The numbered pages and folds of the pager, in order ("…" for a fold).
     *
     * @return list<string>
     */
    private function pageSequence(string $html): array
    {
        $this->assertSame(1, preg_match('#<nav.*?</nav>#s', $html, $nav));
        preg_match_all('#aria-label="Halaman (\d+)"|(…)#u', $nav[0], $matches, PREG_SET_ORDER);

        return array_map(fn (array $match): string => $match[1] !== '' ? $match[1] : '…', $matches);
    }
}
