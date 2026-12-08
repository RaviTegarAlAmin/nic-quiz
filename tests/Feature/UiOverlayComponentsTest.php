<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class UiOverlayComponentsTest extends TestCase
{
    public function test_a_modal_refuses_to_close_while_it_is_busy(): void
    {
        $html = Blade::render('<x-ui.modal name="ubah-profil" title="Ubah profil">Isi</x-ui.modal>');

        $this->assertStringContainsString('closeLocked: false,', $html);
        $this->assertStringContainsString('close() { if (this.closeLocked) return; this.open = false }', $html);
        $this->assertStringNotContainsString('busy', $html, 'busy is left to callers, e.g. icon-button x-bind:data-loading="busy".');
    }

    public function test_a_confirm_action_keeps_the_dialog_open_until_the_action_settles(): void
    {
        $html = Blade::render(
            '<x-ui.confirm name="kirim-ujian" title="Akhiri ujian sekarang?" confirm-label="Ya, kirim" action="$wire.kirim()">'
            .'Jawaban tidak bisa diubah setelah dikirim.</x-ui.confirm>'
        );

        $this->assertStringContainsString(
            e('closeLocked = true; '
                ."let off = window.Livewire?.hook('commit', ({ fail }) => fail(() => { closeLocked = false; off?.() })); "
                .'Promise.resolve().then(() => $wire.kirim()).finally(() => { closeLocked = false; off?.() }).then(() => close())'),
            $html,
        );
        $this->assertStringNotContainsString('x-data="{ closeLocked', $html, 'A footer scope of its own would hide closeLocked from the modal close().');
        $this->assertSame(1, preg_match_all('#close\(\) \{ if \(this\.closeLocked\) return;#', $html));
    }

    public function test_a_failed_or_throwing_confirm_action_unlocks_the_dialog_without_closing_it(): void
    {
        $html = Blade::render('<x-ui.confirm title="Hapus soal?" action="$wire.hapus(12)">Soal dihapus.</x-ui.confirm>');

        $this->assertStringContainsString(e('fail(() => { closeLocked = false; off?.() })'), $html, 'A failed Livewire request never settles the $wire promise.');
        $this->assertStringContainsString(e('Promise.resolve().then(() => $wire.hapus(12))'), $html, 'A synchronous throw must land inside the chain.');
        $this->assertStringContainsString(e('.finally(() => { closeLocked = false; off?.() }).then(() => close())'), $html, 'close() runs only after the action resolved.');
    }

    public function test_a_loading_confirm_locks_the_dialog(): void
    {
        $html = Blade::render('<x-ui.confirm preview loading title="Mulai ujian sekarang?">Waktu berjalan.</x-ui.confirm>');

        $this->assertStringContainsString('x-init="closeLocked = true"', $html);
    }

    public function test_the_dropdown_menu_is_anchored_in_fixed_position_to_its_trigger(): void
    {
        $left = Blade::render('<x-ui.dropdown label="Unduh" :items="[[\'label\' => \'Cetak\']]" />');
        $right = Blade::render('<x-ui.dropdown icon-only label="Aksi" align="right" :items="[[\'label\' => \'Ubah\']]" />');

        $this->assertStringContainsString('x-anchor.fixed.bottom-start.offset.8="open && $refs.trigger"', $left, 'Anchored lazily: a closed dropdown runs no autoUpdate.');
        $this->assertStringContainsString('x-anchor.fixed.bottom-end.offset.8="open && $refs.trigger"', $right);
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
