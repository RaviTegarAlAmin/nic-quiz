<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class UiOverlayComponentsTest extends TestCase
{
    public function test_a_modal_refuses_to_close_while_it_is_busy(): void
    {
        $html = Blade::render('<x-ui.modal name="ubah-profil" title="Ubah profil">Isi</x-ui.modal>');

        $this->assertStringContainsString('busy: false,', $html);
        $this->assertStringContainsString('close() { if (this.busy) return; this.open = false }', $html);
    }

    public function test_a_confirm_action_keeps_the_dialog_open_until_the_action_settles(): void
    {
        $html = Blade::render(
            '<x-ui.confirm name="kirim-ujian" title="Akhiri ujian sekarang?" confirm-label="Ya, kirim" action="$wire.kirim()">'
            .'Jawaban tidak bisa diubah setelah dikirim.</x-ui.confirm>'
        );

        $this->assertStringContainsString(
            e('busy = true; Promise.resolve($wire.kirim()).finally(() => busy = false).then(() => close())'),
            $html,
        );
        $this->assertStringNotContainsString('x-data="{ busy', $html, 'A footer scope of its own would hide busy from the modal close().');
        $this->assertSame(1, preg_match_all('#close\(\) \{ if \(this\.busy\) return;#', $html));
    }

    public function test_a_loading_confirm_marks_the_dialog_busy(): void
    {
        $html = Blade::render('<x-ui.confirm preview loading title="Mulai ujian sekarang?">Waktu berjalan.</x-ui.confirm>');

        $this->assertStringContainsString('x-init="busy = true"', $html);
    }

    public function test_the_dropdown_menu_is_anchored_in_fixed_position_to_its_trigger(): void
    {
        $left = Blade::render('<x-ui.dropdown label="Unduh" :items="[[\'label\' => \'Cetak\']]" />');
        $right = Blade::render('<x-ui.dropdown icon-only label="Aksi" align="right" :items="[[\'label\' => \'Ubah\']]" />');

        $this->assertStringContainsString('x-anchor.fixed.bottom-start.offset.8="$refs.trigger"', $left);
        $this->assertStringContainsString('x-anchor.fixed.bottom-end.offset.8="$refs.trigger"', $right);
        $this->assertStringNotContainsString('x-teleport', $left);
        $this->assertDoesNotMatchRegularExpression('#role="menu"[^>]*class="[^"]*\bmt-2\b#s', $left);
    }

    public function test_the_gallery_shows_an_open_dropdown_inside_a_table(): void
    {
        $html = view('ui.gallery.overlays', ['sectionId' => 'galeri-overlays', 'sectionTitle' => 'Lapisan'])->render();

        $this->assertSame(1, preg_match('#id="galeri-menu-tabel".*?</table>#s', $html, $tableState));
        $this->assertStringContainsString('aria-label="Aksi untuk Citra Lestari"', $tableState[0]);
        $this->assertStringContainsString('x-anchor.fixed.bottom-end', $tableState[0]);
    }
}
