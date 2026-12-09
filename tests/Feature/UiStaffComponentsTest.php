<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class UiStaffComponentsTest extends TestCase
{
    public function test_the_table_toolbar_is_a_named_search_landmark_with_a_live_count(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.table-toolbar label="Saring siswa" count="Kelas XI IPA 2, 34 siswa">
                <x-ui.search wire:model.live="search" label="Cari siswa" placeholder="Cari nama atau NIS" />
                <x-slot:actions><button type="button">Atur ulang</button></x-slot:actions>
            </x-ui.table-toolbar>
            BLADE);

        $this->assertStringContainsString('role="search" aria-label="Saring siswa"', $html);
        $this->assertMatchesRegularExpression('#aria-live="polite">Kelas XI IPA 2, 34 siswa</p>#', $html);
        $this->assertStringContainsString('Atur ulang', $html);
    }

    public function test_the_table_toolbar_count_can_be_a_slot(): void
    {
        $html = Blade::render('<x-ui.table-toolbar label="Saring siswa"><x-slot:count><span x-text="shown">6</span> siswa</x-slot:count></x-ui.table-toolbar>');

        $this->assertMatchesRegularExpression('#aria-live="polite"><span x-text="shown">6</span> siswa</p>#', $html);
    }

    public function test_the_search_field_is_a_labelled_search_input(): void
    {
        $html = Blade::render('<x-ui.search wire:model.live.debounce.300ms="search" label="Cari siswa" placeholder="Cari nama atau NIS" />');

        $this->assertStringContainsString('<label for="cari-search"', $html);
        $this->assertStringContainsString('<span class="sr-only">Cari siswa</span>', $html);
        $this->assertMatchesRegularExpression('#<input[^>]*id="cari-search" type="search"[^>]*wire:model\.live\.debounce\.300ms="search"#', $html);
        $this->assertStringContainsString('focus-within:outline-indigo', $html);
    }

    public function test_the_search_field_can_be_disabled_or_show_focus(): void
    {
        $disabled = Blade::render('<x-ui.search id="cari" label="Cari siswa" disabled />');
        $focused = Blade::render('<x-ui.search id="cari" label="Cari siswa" preview="focus" />');

        $this->assertMatchesRegularExpression('#<input[^>]*\sdisabled#', $disabled);
        $this->assertStringContainsString('has-[:disabled]:bg-ground', $disabled);
        $this->assertMatchesRegularExpression('#<label for="cari" class="[^"]*\boutline-indigo\b#', $focused);
    }

    public function test_the_filter_is_a_labelled_select_with_a_no_filter_option(): void
    {
        $statuses = ['ok' => 'Aktif', 'warn' => 'Belum login'];

        $html = Blade::render('<x-ui.filter wire:model.live="status" label="Status" placeholder="Semua status" :options="$statuses" value="warn" />', ['statuses' => $statuses]);

        $this->assertStringContainsString('<label for="saring-status" class="sr-only">Status</label>', $html);
        $this->assertMatchesRegularExpression('#<select[^>]*id="saring-status"#', $html);
        $this->assertStringContainsString('<option value="">Semua status</option>', $html);
        $this->assertMatchesRegularExpression('#<option value="warn"\s+selected>Belum login</option>#', $html);
        $this->assertStringNotContainsString('bg-tint', $html);
    }

    public function test_an_active_filter_is_tinted_and_a_disabled_filter_is_disabled(): void
    {
        $active = Blade::render('<x-ui.filter id="status" label="Status" active><option>Aktif</option></x-ui.filter>');
        $disabled = Blade::render('<x-ui.filter id="kelas" label="Kelas" disabled><option>XI IPA 2</option></x-ui.filter>');

        $this->assertMatchesRegularExpression('#<select[^>]*class="[^"]*\bbg-tint\b[^"]*\btext-indigo-text\b#', $active);
        $this->assertMatchesRegularExpression('#<select[^>]*\sdisabled#', $disabled);
    }

    public function test_the_bulk_bar_names_its_region_and_announces_the_count(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.bulk-bar :count="3" noun="siswa">
                <button type="button">Hapus</button>
                <x-slot:clear><button type="button">Batalkan pilihan</button></x-slot:clear>
            </x-ui.bulk-bar>
            BLADE);

        $this->assertStringContainsString('role="region" aria-label="Tindakan untuk siswa terpilih"', $html);
        $this->assertDoesNotMatchRegularExpression('#role="region"[^>]*\shidden\s#', $html);
        $this->assertMatchesRegularExpression('#role="status">\s*3 siswa dipilih\s*</p>#', $html);
        $this->assertStringContainsString('Batalkan pilihan', $html);
    }

    public function test_the_bulk_bar_is_hidden_when_nothing_is_selected(): void
    {
        $html = Blade::render('<x-ui.bulk-bar :count="0" noun="guru"><button type="button">Hapus</button></x-ui.bulk-bar>');

        $this->assertMatchesRegularExpression('#role="region" aria-label="Tindakan untuk guru terpilih"\s+hidden#', $html);
        $this->assertStringContainsString('[&amp;[hidden]]:hidden', $html);
    }

    /**
     * With x-show Alpine decides visibility: a hidden attribute rendered for count 0 would keep
     * the bar hidden after x-show clears display, so the bar must not carry it.
     */
    public function test_the_bulk_bar_under_alpine_control_is_never_rendered_hidden(): void
    {
        $html = Blade::render('<x-ui.bulk-bar noun="siswa" x-show="selected.length"><button type="button">Hapus</button></x-ui.bulk-bar>');

        $this->assertMatchesRegularExpression('#<div role="region"[^>]*x-show="selected.length"#', $html);
        preg_match('#<div role="region"[^>]*>#', $html, $bar);
        $this->assertNotEmpty($bar);
        $this->assertDoesNotMatchRegularExpression('#\shidden(\s|>|=)#', $bar[0]);
        $this->assertStringNotContainsString('[&amp;[hidden]]:hidden', $bar[0]);

        $cloaked = Blade::render('<x-ui.bulk-bar :count="0" x-cloak><button type="button">Hapus</button></x-ui.bulk-bar>');
        preg_match('#<div role="region"[^>]*>#', $cloaked, $cloakedBar);
        $this->assertNotEmpty($cloakedBar);
        $this->assertDoesNotMatchRegularExpression('#\shidden(\s|>|=)#', $cloakedBar[0]);
    }

    public function test_the_bulk_bar_summary_can_be_a_slot(): void
    {
        $html = Blade::render('<x-ui.bulk-bar :count="2" x-show="selected.length"><x-slot:summary><span x-text="selected.length">2</span> siswa dipilih</x-slot:summary></x-ui.bulk-bar>');

        $this->assertStringContainsString('x-show="selected.length"', $html);
        $this->assertMatchesRegularExpression('#role="status">\s*<span x-text="selected.length">2</span> siswa dipilih#', $html);
    }

    public function test_the_file_drop_zone_is_a_real_file_input_labelled_by_the_zone(): void
    {
        $html = Blade::render('<x-ui.file-drop wire:model="excelFile" accept=".xlsx,.xls" label="File Excel siswa" help="Format .xlsx atau .xls." />');

        $this->assertMatchesRegularExpression('#<label\s+for="f-excelFile"[^>]*>\s*File Excel siswa#', $html);
        $this->assertMatchesRegularExpression('#<input x-ref="input"[^>]*id="f-excelFile" type="file"[^>]*wire:model="excelFile" accept="\.xlsx,\.xls"#', $html);
        $this->assertStringContainsString('aria-describedby="f-excelFile-help"', $html);
        $this->assertStringContainsString('class="peer sr-only"', $html);
        $this->assertMatchesRegularExpression('#<label for="f-excelFile"\s+x-bind:data-dragging="dragging"#', $html);
        $this->assertStringContainsString('peer-focus-visible:outline-indigo', $html);
        $this->assertStringContainsString("\$refs.input.dispatchEvent(new Event('change', { bubbles: true }))", $html);
        $this->assertStringContainsString('Seret file ke sini', $html);
        $this->assertDoesNotMatchRegularExpression('#\sdisabled[\s>]#', $html);
    }

    public function test_the_file_drop_zone_shows_the_chosen_file(): void
    {
        $html = Blade::render('<x-ui.file-drop id="unggah" label="File Excel siswa" file-name="data-siswa.xlsx" file-size="48 KB" />');

        $this->assertMatchesRegularExpression('#x-text="chosen">data-siswa\.xlsx</span>#', $html);
        $this->assertStringContainsString('chosen: \'data-siswa.xlsx\'', str_replace('&quot;', '\'', $html));
        $this->assertStringContainsString('48 KB, ', $html);
        $this->assertStringContainsString('ganti file', $html);
        $this->assertStringContainsString('bg-ok-bg', $html);
    }

    public function test_the_file_drop_zone_shows_the_validation_error_for_its_model(): void
    {
        view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag([
            'excelFile' => ['File harus berformat .xlsx atau .xls.'],
        ])));

        $html = Blade::render('<x-ui.file-drop wire:model="excelFile" label="File Excel guru" help="Format .xlsx atau .xls." />');

        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="f-excelFile-error f-excelFile-help"', $html);
        $this->assertMatchesRegularExpression('#id="f-excelFile-error".*File harus berformat \.xlsx atau \.xls\.#s', $html);
        $this->assertStringContainsString('border-bad', $html);
    }

    public function test_the_file_drop_zone_can_be_disabled_or_show_drag_over(): void
    {
        $disabled = Blade::render('<x-ui.file-drop id="unggah" label="File Excel siswa" disabled />');
        $dragging = Blade::render('<x-ui.file-drop id="unggah" label="File Excel siswa" preview="drag" />');

        $this->assertMatchesRegularExpression('#<input x-ref="input"[^>]*\sdisabled#', $disabled);
        $this->assertStringContainsString('cursor-not-allowed', $disabled);
        $this->assertStringNotContainsString('data-[dragging]:bg-tint', $disabled);
        $this->assertStringContainsString('dragging: true', $dragging);
        $this->assertMatchesRegularExpression('#<label for="unggah"\s+data-dragging#', $dragging);
        $this->assertStringContainsString('Lepaskan untuk memilih file ini', $dragging);
    }
}
