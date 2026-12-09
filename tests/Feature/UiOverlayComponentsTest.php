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
                .'let button = $el; '
                .'let unlock = () => { closeLocked = false; off?.(); $nextTick(() => button.focus()) }; '
                ."let off = window.Livewire?.hook('commit', ({ fail }) => fail(unlock)); "
                .'Promise.resolve().then(() => $wire.kirim()).then(() => { closeLocked = false; off?.(); close() }, unlock)'),
            $html,
        );
        $this->assertStringNotContainsString('x-data="{ closeLocked', $html, 'A footer scope of its own would hide closeLocked from the modal close().');
        $this->assertSame(1, preg_match_all('#close\(\) \{ if \(this\.closeLocked\) return;#', $html));
    }

    /**
     * P23: a failed request or a rejected promise unlocks the dialog, puts focus back on the
     * confirm button and is caught (no unhandled rejection).
     */
    public function test_a_failed_or_throwing_confirm_action_unlocks_the_dialog_without_closing_it(): void
    {
        $html = Blade::render('<x-ui.confirm title="Hapus soal?" action="$wire.hapus(12)">Soal dihapus.</x-ui.confirm>');

        $this->assertStringContainsString(e('fail(unlock)'), $html, 'A failed Livewire request never settles the $wire promise.');
        $this->assertStringContainsString(e('$nextTick(() => button.focus())'), $html, 'Focus goes back to the confirm button once it is enabled again.');
        $this->assertStringContainsString(e('Promise.resolve().then(() => $wire.hapus(12))'), $html, 'A synchronous throw must land inside the chain.');
        $this->assertStringContainsString(e('.then(() => { closeLocked = false; off?.(); close() }, unlock)'), $html, 'close() runs only after the action resolved; a rejection is handled by unlock.');
        $this->assertStringNotContainsString('.finally(', $html, 'finally() passes the rejection on unhandled.');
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

    public function test_a_modal_is_a_labelled_focus_trapping_dialog_that_starts_hidden(): void
    {
        $html = Blade::render('<x-ui.modal name="ubah-profil" title="Ubah profil" description="Nama dan foto.">Isi</x-ui.modal>');

        $this->assertMatchesRegularExpression('#role="dialog" aria-modal="true" x-trap\.inert\.noscroll="open"\s+aria-labelledby="dialog-ubah-profil-judul"\s+aria-describedby="dialog-ubah-profil-ket"#', $html);
        $this->assertStringContainsString('<h2 id="dialog-ubah-profil-judul"', $html);
        $this->assertStringContainsString('<p id="dialog-ubah-profil-ket"', $html);
        $this->assertStringContainsString('id="dialog-ubah-profil"', $html);
        $this->assertStringContainsString('x-on:open-modal.window="if (matches($event.detail)) open = true"', $html);
        $this->assertStringContainsString('x-on:keydown.escape.prevent.stop="close()"', $html);
        $this->assertStringContainsString('style="display: none"', $html);
        $this->assertStringContainsString('aria-label="Tutup"', $html);
    }

    public function test_a_modal_bound_with_wire_model_entangles_it_and_keeps_it_off_the_panel(): void
    {
        $html = Blade::render('<x-ui.modal title="Ubah profil" wire:model="showProfile" open>Isi</x-ui.modal>');

        $this->assertStringContainsString('open: $wire.entangle('.e("'showProfile'").')', $html);
        $this->assertStringNotContainsString('wire:model', $html);
        $this->assertStringNotContainsString('style="display: none"', $html);
        $this->assertStringNotContainsString('x-on:open-modal.window', $html, 'Without a name there is no event to listen for.');
    }

    public function test_a_modal_preview_renders_in_place_without_dialog_semantics(): void
    {
        $html = Blade::render('<x-ui.modal name="contoh" title="Contoh" preview>Isi</x-ui.modal>');

        $this->assertStringContainsString('role="group" aria-roledescription="contoh dialog"', $html);
        $this->assertStringNotContainsString('aria-modal', $html);
        $this->assertStringNotContainsString('x-trap', $html);
        $this->assertStringNotContainsString('x-on:open-modal.window', $html);
    }

    public function test_a_confirm_is_an_alertdialog_with_focus_on_cancel_and_no_close_button(): void
    {
        $html = Blade::render('<x-ui.confirm name="hapus-soal" tone="bad" title="Hapus soal 12?" confirm-label="Hapus">Soal dihapus permanen.</x-ui.confirm>');

        $this->assertMatchesRegularExpression('#role="alertdialog" aria-modal="true"[^>]*aria-labelledby="dialog-hapus-soal-judul"#', $html);
        $this->assertStringNotContainsString('aria-label="Tutup"', $html);
        $this->assertStringContainsString('role="img" aria-label="Hapus permanen"', $html);
        $this->assertMatchesRegularExpression('#<button type="button"[^>]*\sautofocus="autofocus" x-on:click="close\(\)"[^>]*>(?:(?!</button>).)*Batal#s', $html);
        $this->assertSame(2, substr_count($html, 'x-bind:disabled="closeLocked"'), 'Both buttons are disabled while the action is pending.');
        $this->assertStringContainsString('x-bind:aria-busy="closeLocked ? \'true\' : null"', $html);
        $this->assertStringContainsString('border-bad bg-sheet text-bad', $html);
        $this->assertStringContainsString(e("\$dispatch('confirmed', { name: 'hapus-soal' }); close()"), $html);
    }

    public function test_a_loading_confirm_shows_the_pending_button(): void
    {
        $html = Blade::render('<x-ui.confirm preview loading loading-text="Mengirim..." title="Akhiri ujian sekarang?">Waktu berjalan.</x-ui.confirm>');

        $this->assertMatchesRegularExpression('#<button type="button" disabled\s+data-loading aria-busy="true"#', $html);
        $this->assertStringContainsString('Mengirim...', $html);
        $this->assertStringNotContainsString('autofocus', $html, 'A preview does not steal focus from the page.');
    }

    public function test_a_confirm_for_a_form_submits_that_form(): void
    {
        $html = Blade::render('<x-ui.confirm title="Simpan nilai?" form="form-nilai" confirm-label="Simpan">Nilai dikirim ke siswa.</x-ui.confirm>');

        $this->assertMatchesRegularExpression('#<button type="submit"[^>]*\sform="form-nilai"[^>]*x-on:click="close\(\)"#', $html);
    }

    public function test_a_side_panel_is_a_labelled_focus_trapping_dialog_with_a_pinned_footer(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.side-panel name="tambah-siswa" title="Tambah Siswa" width="lg">
                Isi
                <x-slot:footer><x-ui.button type="submit" form="form-tambah">Tambahkan Siswa</x-ui.button></x-slot:footer>
            </x-ui.side-panel>
            BLADE);

        $this->assertMatchesRegularExpression('#role="dialog" aria-modal="true" x-trap\.inert\.noscroll="open"\s+aria-labelledby="panel-tambah-siswa-judul"#', $html);
        $this->assertStringContainsString('<h2 id="panel-tambah-siswa-judul"', $html);
        $this->assertStringContainsString('x-on:open-modal.window="if (matches($event.detail)) open = true"', $html);
        $this->assertStringContainsString('x-on:keydown.escape.prevent.stop="close()"', $html);
        $this->assertStringContainsString('aria-label="Tutup panel"', $html);
        $this->assertStringContainsString('sm:max-w-[520px]', $html);
        $this->assertStringContainsString('Tambahkan Siswa', $html);
        $this->assertStringContainsString('style="display: none"', $html);
    }

    public function test_a_side_panel_preview_renders_in_place_without_dialog_semantics(): void
    {
        $html = Blade::render('<x-ui.side-panel title="Tambah Siswa" description="Isi data siswa baru." preview>Isi</x-ui.side-panel>');

        $this->assertStringContainsString('role="group" aria-roledescription="contoh panel"', $html);
        $this->assertMatchesRegularExpression('#aria-describedby="panel-[a-z0-9]{8}-ket"#', $html);
        $this->assertStringNotContainsString('aria-modal', $html);
        $this->assertStringNotContainsString('x-trap', $html);
    }

    public function test_a_toast_names_its_type_in_words_and_can_carry_an_action(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.toast type="bad" title="Jawaban belum terkirim">Periksa koneksi internet.
                <x-slot:action><x-ui.button size="sm">Coba lagi</x-ui.button></x-slot:action>
            </x-ui.toast>
            BLADE);
        $plain = Blade::render('<x-ui.toast :dismissible="false">Jawaban tersimpan.</x-ui.toast>');

        $this->assertMatchesRegularExpression('#<span class="sr-only">Gagal: </span>Jawaban belum terkirim#', $html);
        $this->assertMatchesRegularExpression('#<p class="m-0 text-sm text-ink-2">\s*Periksa koneksi internet\.#', $html);
        $this->assertStringContainsString('Coba lagi', $html);
        $this->assertStringContainsString('aria-label="Tutup pemberitahuan"', $html);

        $this->assertMatchesRegularExpression('#<span class="sr-only">Info: </span>\s*Jawaban tersimpan\.#', $plain);
        $this->assertStringNotContainsString('Tutup pemberitahuan', $plain);
    }

    public function test_the_legacy_toast_still_listens_for_show_toast_and_starts_hidden(): void
    {
        $html = Blade::render('<x-ui.toast-legacy></x-ui.toast-legacy>');

        $this->assertStringContainsString('x-on:show-toast.window="triggerToast($event)"', $html);
        $this->assertStringContainsString('const payload = Array.isArray(detail) ? (detail[0] || {}) : detail;', $html, 'Livewire dispatch sends the payload as an array or an object.');
        $this->assertStringContainsString('style="display: none;"', $html);
        $this->assertStringContainsString('<span class="sr-only">Close</span>', $html);
    }

    public function test_an_alert_announces_by_status_and_lists_its_messages(): void
    {
        $bad = Blade::render('<x-ui.alert title="Data siswa belum tersimpan" :messages="[\'NIS wajib diisi.\', \'\', \'Kelas wajib dipilih.\']" />');
        $warn = Blade::render('<x-ui.alert status="warn" dismissible>Ujian ditunda.</x-ui.alert>');
        $quiet = Blade::render('<x-ui.alert status="ok" :live="false">Tersimpan.</x-ui.alert>');

        $this->assertStringContainsString('role="alert"', $bad);
        $this->assertStringContainsString('<span class="sr-only">Kesalahan:</span>', $bad);
        $this->assertSame(2, substr_count($bad, '<li>'), 'Blank messages are dropped.');

        $this->assertStringContainsString('role="status"', $warn);
        $this->assertStringContainsString('<span class="sr-only">Peringatan:</span>', $warn);
        $this->assertStringContainsString('x-data="{ shown: true }"', $warn);
        $this->assertStringContainsString('aria-label="Tutup pesan"', $warn);

        $this->assertStringNotContainsString('role=', $quiet);
        $this->assertStringContainsString('<span class="sr-only">Berhasil:</span>', $quiet);
    }
}
