<?php

namespace Tests\Feature;

use App\Support\Exam\AnswerText;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class UiExamComponentsTest extends TestCase
{
    public function test_a_live_countdown_runs_from_the_server_seconds_not_the_device_clock(): void
    {
        Carbon::setTestNow('2026-12-08 08:00:00');
        $until = now()->addMinutes(130);

        $html = Blade::render('<x-ui.exam.countdown :until="$until" />', ['until' => $until]);

        $this->assertStringContainsString('left: 7800,', $html);
        $this->assertStringContainsString('this.end = Date.now() + this.left * 1000', $html);
        $this->assertStringNotContainsString((string) $until->getTimestampMs(), $html);
        $this->assertStringContainsString('aria-label="Ditutup dalam 2 jam 10 menit"', $html);
    }

    public function test_submit_state_skips_the_action_row_when_the_slot_holds_only_livewire_markers(): void
    {
        $markersOnly = "\n<!--[if BLOCK]><![endif]-->\n<!--[if ENDBLOCK]><![endif]-->\n";

        $idle = Blade::render('<x-ui.exam.submit-state :unanswered="3">'.$markersOnly.'</x-ui.exam.submit-state>');
        $failed = Blade::render('<x-ui.exam.submit-state state="failed">'.$markersOnly.'</x-ui.exam.submit-state>');

        $this->assertStringNotContainsString('<div class="grid gap-2">', $idle);
        $this->assertStringNotContainsString('<div class="flex flex-wrap gap-2">', $failed);
    }

    public function test_submit_state_lays_out_its_buttons_when_the_slot_has_them(): void
    {
        $html = Blade::render('<x-ui.exam.submit-state state="failed"><x-ui.button>Coba lagi</x-ui.button></x-ui.exam.submit-state>');

        $this->assertStringContainsString('<div class="flex flex-wrap gap-2">', $html);
        $this->assertStringContainsString('Coba lagi', $html);
    }

    /**
     * Spec statement 6, first half: an essay answer counts as answered once it has text.
     */
    public function test_an_essay_counts_as_answered_in_the_question_grid_once_it_has_text(): void
    {
        $items = [
            ['number' => 1, 'answer' => 'B'],
            ['number' => 2, 'answer' => 'Karena sisi miringnya 5, maka sin α = 3/5.'],
            ['number' => 3, 'answer' => "  \u{00A0}\u{200B}\n"],
            ['number' => 4, 'answer' => null],
            ['number' => 5, 'answer' => '', 'flagged' => true, 'current' => true],
        ];

        $html = Blade::render('<x-ui.exam.question-grid :items="$items" />', ['items' => $items]);

        $essayWithText = $this->gridLink($html, '#soal-2');
        $this->assertStringContainsString('data-answered=""', $essayWithText);
        $this->assertStringContainsString('aria-label="Soal 2, dijawab"', $essayWithText);

        $blankEssay = $this->gridLink($html, '#soal-3');
        $this->assertStringNotContainsString('data-answered', $blankEssay, 'Spaces, NBSP and zero-width spaces are not an answer.');
        $this->assertStringContainsString('aria-label="Soal 3, belum dijawab"', $blankEssay);

        $this->assertStringContainsString('aria-label="Soal 1, dijawab"', $this->gridLink($html, '#soal-1'));
        $this->assertStringNotContainsString('data-answered', $this->gridLink($html, '#soal-4'));

        $currentFlagged = $this->gridLink($html, '#soal-5');
        $this->assertStringContainsString('data-flagged=""', $currentFlagged);
        $this->assertStringContainsString('aria-current="step"', $currentFlagged);
        $this->assertStringContainsString('aria-label="Soal 5, belum dijawab, ditandai, sedang dibuka"', $currentFlagged);

        $this->assertStringContainsString('<span class="sr-only">2 dari 5 soal dijawab</span>', $html);
        $this->assertMatchesRegularExpression('#Dijawab\s*<b class="font-bold tabular-nums">2</b>#', $html);
        $this->assertMatchesRegularExpression('#Belum dijawab\s*<b class="font-bold tabular-nums">3</b>#', $html);
        $this->assertMatchesRegularExpression('#Ditandai\s*<b class="font-bold tabular-nums">1</b>#', $html);
    }

    public function test_an_explicit_answered_flag_overrides_the_answer_text_in_the_question_grid(): void
    {
        $items = [
            ['number' => 1, 'answer' => 'Draf', 'answered' => false],
            ['number' => 2, 'answered' => true],
        ];

        $html = Blade::render('<x-ui.exam.question-grid :items="$items" />', ['items' => $items]);

        $this->assertStringContainsString('aria-label="Soal 1, belum dijawab"', $this->gridLink($html, '#soal-1'));
        $this->assertStringContainsString('aria-label="Soal 2, dijawab"', $this->gridLink($html, '#soal-2'));
        $this->assertStringContainsString('1 dari 2 soal dijawab', $html);
    }

    /**
     * Spec statement 6, second half: a grid number scrolls to its own question card, whatever
     * its type, because each number is a #soal-N link to the card's own id.
     */
    public function test_every_grid_number_links_to_its_own_question_card_whatever_its_type(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.exam.question-grid :items="[['number' => 1, 'answer' => 'A'], ['number' => 2, 'answer' => 'Teks esai']]" />
            <x-ui.exam.question-card :number="1" :total="2">
                <x-slot:question>Diketahui sin α = 3/5. Berapakah cos α?</x-slot:question>
                <x-ui.exam.option letter="A" name="jawaban-1" value="A">4/5</x-ui.exam.option>
            </x-ui.exam.question-card>
            <x-ui.exam.question-card :number="2" :total="2" type="essay">
                <x-slot:question>Jelaskan langkahmu.</x-slot:question>
                <x-ui.textarea name="jawaban-2" label="Jawaban" />
            </x-ui.exam.question-card>
            BLADE);

        foreach ([1 => 'multiple_choice', 2 => 'essay'] as $number => $type) {
            $this->gridLink($html, '#soal-'.$number);
            $this->assertMatchesRegularExpression('#<article[^>]*\sid="soal-'.$number.'"[^>]*\stabindex="-1"[^>]*\sdata-type="'.$type.'"#', $html);
        }
    }

    public function test_the_question_grid_follows_a_custom_card_prefix_or_target(): void
    {
        $items = [['number' => 1], ['number' => 2, 'target' => 'esai-2', 'attributes' => ['x-on:click' => 'currentIndex = 1']]];

        $html = Blade::render('<x-ui.exam.question-grid prefix="ujian-7-soal-" :legend="false" :items="$items" />', ['items' => $items]);

        $this->gridLink($html, '#ujian-7-soal-1');
        $this->assertStringContainsString('x-on:click="currentIndex = 1"', $this->gridLink($html, '#esai-2'));
        $this->assertStringNotContainsString('Belum dijawab', $html);
    }

    public function test_a_multiple_choice_card_wraps_its_options_in_a_radiogroup_named_by_heading_and_question(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.exam.question-card :number="12" :total="28" :level="3" wire:key="soal-12">
                <x-slot:question>Diketahui sin α = 3/5.</x-slot:question>
                <x-ui.exam.option letter="A" name="jawaban-12" value="A">4/5</x-ui.exam.option>
            </x-ui.exam.question-card>
            BLADE);

        $this->assertMatchesRegularExpression('#<h3 id="soal-12-judul"[^>]*>\s*Pertanyaan 12\s*<span[^>]*>dari 28</span>#', $html);
        $this->assertStringContainsString('<div id="soal-12-teks"', $html);
        $this->assertStringContainsString('role="radiogroup" aria-labelledby="soal-12-judul soal-12-teks"', $html);
        $this->assertStringContainsString('aria-labelledby="soal-12-judul"', $html);
        $this->assertStringContainsString('wire:key="soal-12"', $html);
        $this->assertStringContainsString('Pilihan ganda', $html);
    }

    public function test_an_essay_card_has_no_radiogroup(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.exam.question-card :number="3" type="essay" id="ujian-7-soal-3">
                <x-slot:question>Jelaskan.</x-slot:question>
                <x-ui.textarea name="jawaban-3" label="Jawaban" />
            </x-ui.exam.question-card>
            BLADE);

        $this->assertStringNotContainsString('role="radiogroup"', $html);
        $this->assertStringContainsString('Esai', $html);
        $this->assertStringContainsString('id="ujian-7-soal-3-judul"', $html);
        $this->assertMatchesRegularExpression('#<article[^>]*\sid="ujian-7-soal-3"#', $html);
    }

    public function test_an_exam_option_is_a_real_radio_that_takes_the_binding_attributes(): void
    {
        $html = Blade::render('<x-ui.exam.option letter="B" name="jawaban-12" value="B" checked wire:model.live="answers.12">&minus;4/5</x-ui.exam.option>');

        $this->assertSame(1, preg_match('#<label[^>]*>#', $html, $label));
        $this->assertStringNotContainsString('wire:model', $label[0]);
        $this->assertSame(1, preg_match('#<input[^>]*>#', $html, $input));
        foreach (['type="radio"', 'name="jawaban-12"', 'value="B"', 'checked', 'wire:model.live="answers.12"', 'class="peer sr-only"'] as $attribute) {
            $this->assertStringContainsString($attribute, $input[0]);
        }
        $this->assertStringContainsString('B<span class="sr-only">.</span>', $html);
        $this->assertStringContainsString('&minus;4/5', $html);
    }

    public function test_the_timer_shows_the_remaining_time_and_the_used_bar(): void
    {
        $html = Blade::render('<x-ui.exam.timer id="waktu" :seconds="4360" :total="5400" started="09.22" ends="10.52" />');

        $this->assertMatchesRegularExpression('#role="timer"[^<]*>01:12:40</span>#', $html);
        $this->assertStringContainsString('style="width: 19.26%"', $html);
        $this->assertStringContainsString('90 menit', $html);
        $this->assertStringContainsString('aria-labelledby="waktu-judul"', $html);
        $this->assertMatchesRegularExpression('#<h2\s+id="waktu-judul"#', $html);
        $this->assertStringContainsString('Dimulai 09.22', $html);
        $this->assertStringContainsString('Selesai paling lambat 10.52', $html);
        $this->assertDoesNotMatchRegularExpression('#\sdata-(low|out)=#', $html);
    }

    public function test_the_timer_marks_nearly_up_and_out_of_time_on_its_root(): void
    {
        $nearlyUp = Blade::render('<x-ui.exam.timer :seconds="300" :total="5400" />');
        $out = Blade::render('<x-ui.exam.timer :seconds="-20" :total="5400" />');
        $overTotal = Blade::render('<x-ui.exam.timer :seconds="9000" :total="5400" />');

        $this->assertMatchesRegularExpression('#<section[^>]*\sdata-low=""#', $nearlyUp);
        $this->assertDoesNotMatchRegularExpression('#\sdata-out=#', $nearlyUp);
        $this->assertStringContainsString('role="status"', $nearlyUp);
        $this->assertStringContainsString('Waktu hampir habis.', $nearlyUp);

        $this->assertMatchesRegularExpression('#<section[^>]*\sdata-low=""[^>]*\sdata-out=""#', $out);
        $this->assertMatchesRegularExpression('#role="timer"[^<]*>00:00:00</span>#', $out);

        $this->assertMatchesRegularExpression('#role="timer"[^<]*>01:30:00</span>#', $overTotal);
        $this->assertStringContainsString('style="width: 0%"', $overTotal);
    }

    public function test_a_live_timer_never_paints_out_of_time_before_its_script_runs(): void
    {
        $withTotal = Blade::render('<x-ui.exam.timer bind="timeleft" :total="5400" />');
        $withoutTotal = Blade::render('<x-ui.exam.timer bind="timeleft" />');

        $this->assertMatchesRegularExpression('#role="timer"[^<]*>01:30:00</span>#', $withTotal);
        $this->assertStringContainsString('x-bind:data-low="(Math.max(0, Math.floor(Number(timeleft) || 0))) &lt;= 300', $withTotal);
        $this->assertDoesNotMatchRegularExpression('#\sdata-(low|out)=#', $withTotal);

        $this->assertDoesNotMatchRegularExpression('#\sdata-(low|out)=#', $withoutTotal);
        $this->assertStringContainsString('x-bind:data-out=', $withoutTotal);
    }

    public function test_a_compact_timer_is_a_chip_with_the_same_clock_and_nearly_up_state(): void
    {
        $running = Blade::render('<x-ui.exam.timer compact :seconds="4360" :total="5400" />');
        $nearlyUp = Blade::render('<x-ui.exam.timer compact :seconds="240" :total="5400" bind="timeleft" aria-hidden="true" data-bar-timer />');

        $this->assertMatchesRegularExpression('#^<span[^>]*role="timer"[^>]*aria-label="Sisa waktu"#', trim($running));
        $this->assertStringContainsString('>01:12:40</span>', $running);
        $this->assertStringNotContainsString('<section', $running);
        $this->assertStringNotContainsString('Waktu hampir habis', $running);
        $this->assertDoesNotMatchRegularExpression('#\sdata-(low|out)=#', $running);

        $this->assertMatchesRegularExpression('#^<span[^>]*\sdata-low=""#', trim($nearlyUp));
        $this->assertStringContainsString('aria-hidden="true"', $nearlyUp);
        $this->assertStringContainsString('data-bar-timer', $nearlyUp);
        $this->assertStringContainsString('x-bind:data-low="(Math.max(0, Math.floor(Number(timeleft) || 0))) &lt;= 300', $nearlyUp);
        $this->assertStringContainsString('x-text="(s =&gt; [Math.floor(s / 3600)', $nearlyUp);
        $this->assertStringContainsString('>00:04:00</span>', $nearlyUp);
    }

    public function test_blank_answer_characters_are_one_explicit_list_in_php_and_the_script(): void
    {
        $this->assertFalse(AnswerText::hasContent("\t\n\v\f\r \u{00A0}\u{200B}\u{FEFF}"));
        $this->assertFalse(AnswerText::hasContent(''));
        $this->assertFalse(AnswerText::hasContent(null));
        $this->assertTrue(AnswerText::hasContent("\u{3000}"), 'Characters outside the list count, in PHP and in the script alike.');
        $this->assertTrue(AnswerText::hasContent(' B '));
        $this->assertTrue(AnswerText::hasContent(0));

        $this->assertStringContainsString(
            "String(answer).replace(/[\\t\\n\\v\\f\\r \\u00A0\\u200B\\uFEFF]+/g, '') !== ''",
            File::get(resource_path('js/exam-attempt.js')),
            'resources/js/exam-attempt.js isAnswered uses the same list as App\Support\Exam\AnswerText.',
        );
    }

    public function test_the_autosave_badge_is_a_status_with_words_for_every_state(): void
    {
        $saved = Blade::render('<x-ui.exam.autosave-badge time="09.41" />');
        $unknown = Blade::render('<x-ui.exam.autosave-badge state="kacau" />');
        $live = Blade::render('<x-ui.exam.autosave-badge state="error" x-bind:data-state="saveState" />');

        $this->assertMatchesRegularExpression('#<span role="status"[^>]*\sdata-state="saved"#', $saved);
        $this->assertStringContainsString('Tersimpan otomatis 09.41', $saved);
        $this->assertStringContainsString('data-state="saved"', $unknown);

        $this->assertStringContainsString('data-state="error"', $live);
        $this->assertStringContainsString('x-bind:data-state="saveState"', $live);
        foreach (['Tersimpan otomatis', 'Menyimpan...', 'Gagal menyimpan, dicoba lagi'] as $text) {
            $this->assertStringContainsString($text, $live, 'All texts stay in the markup so a live data-state can switch them.');
        }
    }

    public function test_each_submit_state_has_its_title_and_the_right_live_role(): void
    {
        $expected = [
            'confirm' => [null, 'Akhiri ujian sekarang?'],
            'times-up' => ['alert', 'Waktu habis.'],
            'submitting' => ['status', 'Mengirim jawaban...'],
            'success' => ['status', 'Jawaban terkirim.'],
            'failed' => ['alert', 'Jawaban belum terkirim.'],
        ];

        foreach ($expected as $state => [$role, $title]) {
            $html = Blade::render('<x-ui.exam.submit-state :state="$state" />', ['state' => $state]);

            $this->assertStringContainsString('data-state="'.$state.'"', $html);
            $this->assertStringContainsString('<b class="font-bold">'.$title.'</b>', $html, $state);
            if ($role === null) {
                $this->assertStringNotContainsString(' role=', $html, $state);
            } else {
                $this->assertStringContainsString('role="'.$role.'"', $html, $state);
            }
        }
    }

    public function test_the_submit_state_says_the_unanswered_count_only_before_sending(): void
    {
        $idle = Blade::render('<x-ui.exam.submit-state :unanswered="10" />');
        $confirmAllDone = Blade::render('<x-ui.exam.submit-state state="confirm" :unanswered="0" />');
        $submitting = Blade::render('<x-ui.exam.submit-state state="submitting" :unanswered="10" />');
        $success = Blade::render('<x-ui.exam.submit-state state="success" :redirect-seconds="5" />');

        $this->assertStringContainsString('10 soal belum dijawab.', $idle);
        $this->assertStringNotContainsString('role=', $idle);
        $this->assertStringContainsString('Semua soal sudah dijawab.', $confirmAllDone);
        $this->assertStringNotContainsString('belum dijawab', $submitting);
        $this->assertStringContainsString('Kamu diarahkan ke daftar ujian dalam 5 detik.', $success);
    }

    /**
     * The opening tag of the grid link to the given href; fails when there is none.
     */
    private function gridLink(string $html, string $href): string
    {
        $this->assertSame(1, preg_match('#<a href="'.preg_quote($href, '#').'" data-qn[^>]*>#', $html, $match), "No grid link to {$href}.");

        return $match[0];
    }
}
