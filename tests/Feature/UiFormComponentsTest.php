<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class UiFormComponentsTest extends TestCase
{
    public function test_input_ties_label_help_and_error_to_the_control(): void
    {
        $html = Blade::render('<x-ui.input wire:model.blur="form.name" label="Nama" help="Sesuai rapor." error="Nama wajib diisi." />');

        $this->assertStringContainsString('for="f-form-name"', $html);
        $this->assertStringContainsString('id="f-form-name"', $html);
        $this->assertStringContainsString('wire:model.blur="form.name"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="f-form-name-error f-form-name-help"', $html);
        $this->assertStringContainsString('id="f-form-name-error"', $html);
        $this->assertStringContainsString('id="f-form-name-help"', $html);
        $this->assertStringContainsString('Kesalahan: </span>Nama wajib diisi.', $html);
    }

    public function test_controls_read_their_error_from_the_shared_error_bag(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['answer' => ['Jawaban masih kosong.']]));
        view()->share('errors', $errors);

        $html = Blade::render('<x-ui.textarea name="answer" label="Jawaban esai" />');

        $this->assertStringContainsString('aria-describedby="f-answer-error"', $html);
        $this->assertStringContainsString('Jawaban masih kosong.', $html);
    }

    public function test_bracketed_names_read_their_error_by_dot_key(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag([
            'answers.12' => ['Jawaban soal 12 masih kosong.'],
            'scores' => ['Nilai harus diisi.'],
            'classrooms.3' => ['Kelas tidak dikenal.'],
        ]));
        view()->share('errors', $errors);

        $textarea = Blade::render('<x-ui.textarea name="answers[12]" label="Jawaban soal 12" />');
        $select = Blade::render('<x-ui.select name="scores[]" label="Nilai" :options="[]" />');
        $checkbox = Blade::render('<x-ui.checkbox name="classrooms[3][]" value="8a" label="VIII A" />');

        $this->assertStringContainsString('id="f-answers-12"', $textarea);
        $this->assertStringContainsString('aria-describedby="f-answers-12-error"', $textarea);
        $this->assertStringContainsString('Jawaban soal 12 masih kosong.', $textarea);
        $this->assertStringContainsString('Nilai harus diisi.', $select);
        $this->assertStringContainsString('Kelas tidak dikenal.', $checkbox);
    }

    public function test_list_named_inputs_never_share_a_default_id(): void
    {
        $html = Blade::render(
            '<x-ui.input name="scores[]" label="Nilai Ani" />'
            .'<x-ui.input name="scores[]" label="Nilai Budi" />'
            .'<x-ui.input id="nilai-citra" name="scores[]" label="Nilai Citra" />'
        );

        preg_match_all('/<input[^>]*\sid="([^"]+)"/', $html, $inputIds);
        preg_match_all('/<label[^>]*\sfor="([^"]+)"/', $html, $labelFors);

        $this->assertCount(3, $inputIds[1]);
        $this->assertSame($inputIds[1], array_unique($inputIds[1]));
        $this->assertSame($inputIds[1], $labelFors[1]);
        $this->assertStringStartsWith('f-scores-', $inputIds[1][0]);
        $this->assertSame('nilai-citra', $inputIds[1][2]);
    }

    public function test_an_invalid_control_keeps_a_visible_focus_outline(): void
    {
        $html = Blade::render('<x-ui.input name="birth_date" label="Tanggal lahir" error="Tanggal tidak valid." />');

        $this->assertMatchesRegularExpression('#<input[^>]*class="[^"]*border-bad[^"]*focus:outline-2[^"]*focus:outline-indigo#', $html);
        $this->assertDoesNotMatchRegularExpression('#<input[^>]*class="[^"]*focus:outline-none#', $html);
    }

    /**
     * The focus indicator is a 2px indigo outline offset from the control: indigo #6546E0 is
     * 5.99:1 on sheet, 5.54:1 on head and 5.16:1 on ground (WCAG 1.4.11 asks 3:1). The old
     * tint-2 ring was 1.40:1 on sheet.
     */
    public function test_text_controls_show_a_contrasting_focus_outline(): void
    {
        $controls = [
            'input' => Blade::render('<x-ui.input name="nama" label="Nama" />'),
            'textarea' => Blade::render('<x-ui.textarea name="catatan" label="Catatan" />'),
            'select' => Blade::render('<x-ui.select name="mapel" label="Mapel" :options="[]" />'),
        ];

        foreach ($controls as $tag => $html) {
            $this->assertMatchesRegularExpression('#<'.$tag.'[^>]*class="[^"]*focus:outline-2 focus:outline-offset-2 focus:outline-indigo#', $html, $tag);
            $this->assertStringNotContainsString('ring-tint-2', $html, $tag);
            $this->assertStringNotContainsString('focus:outline-none', $html, $tag);
        }

        $preview = Blade::render('<x-ui.input name="wali" label="Wali" preview="focus" />');
        $this->assertMatchesRegularExpression('#<input[^>]*class="[^"]*border-indigo outline outline-2 outline-offset-2 outline-indigo#', $preview);
    }

    public function test_the_gallery_forms_section_keeps_each_radio_group_to_one_name(): void
    {
        $html = view('ui.gallery.forms', ['sectionId' => 'formulir', 'sectionTitle' => 'Formulir'])->render();

        $this->assertSame(1, preg_match('#<fieldset[^>]*id="g-semester".*?</fieldset>#s', $html, $semesterGroup));
        preg_match_all('#<input[^>]*name="([^"]+)"#', $semesterGroup[0], $radioNames);

        $this->assertSame(['semester', 'semester'], $radioNames[1]);
        $this->assertStringContainsString('id="g-rd-fokus"', $html);
        $this->assertStringNotContainsString('shadow-offset', $html);
    }

    public function test_a_valid_bare_input_has_no_dangling_description(): void
    {
        $html = Blade::render('<x-ui.input id="cari" aria-label="Cari siswa" x-model="query" />');

        $this->assertStringContainsString('x-model="query"', $html);
        $this->assertStringNotContainsString('aria-describedby', $html);
        $this->assertStringNotContainsString('aria-invalid', $html);
        $this->assertStringNotContainsString('<label', $html);
    }

    public function test_select_marks_the_selected_option_and_keeps_slot_options(): void
    {
        $html = Blade::render(
            '<x-ui.select name="classroom" label="Kelas" :options="$options" value="8b" placeholder="Pilih kelas" disabled />',
            ['options' => ['8a' => 'VIII A', '8b' => 'VIII B']],
        );

        $this->assertStringContainsString('for="f-classroom"', $html);
        $this->assertMatchesRegularExpression('#<option value="8b"\s+selected[^>]*>VIII B</option>#', $html);
        $this->assertStringContainsString('<option value="">Pilih kelas</option>', $html);
        $this->assertMatchesRegularExpression('#<select[^>]*\sdisabled#', $html);
    }

    public function test_checkboxes_get_ids_from_name_and_value_and_a_group_is_a_described_fieldset(): void
    {
        $html = Blade::render(
            '<x-ui.field group for="kelas" label="Kelas" error="Pilih minimal satu kelas.">'
            .'<x-ui.checkbox name="classrooms[]" value="8a" label="VIII A" checked />'
            .'<x-ui.radio name="semester" value="1" label="Ganjil" invalid />'
            .'</x-ui.field>'
        );

        $this->assertMatchesRegularExpression('#<fieldset[^>]*id="kelas"[^>]*aria-describedby="kelas-error"#', $html);
        $this->assertStringContainsString('<legend', $html);
        $this->assertStringContainsString('id="f-classrooms-8a"', $html);
        $this->assertStringContainsString('for="f-classrooms-8a"', $html);
        $this->assertStringContainsString('id="f-semester-1"', $html);
        $this->assertStringContainsString('for="f-semester-1"', $html);
        $this->assertStringContainsString('type="radio"', $html);
    }
}
