<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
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
}
