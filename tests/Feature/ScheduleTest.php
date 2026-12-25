<?php

namespace Tests\Feature;

use App\Livewire\ScheduleSettings;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function times(Schedule $schedule, CarbonImmutable $date): array
    {
        return array_map(fn ($slot) => $slot['startsAt']->format('H:i'), $schedule->slotsFor($date));
    }

    public function test_saving_creates_a_link_that_survives_later_changes(): void
    {
        $user = $this->user();
        $component = Livewire::actingAs($user)->test(ScheduleSettings::class)
            ->set(['workDays' => ['3', '1'], 'format' => 'group', 'capacity' => '7'])->call('save')->assertHasNoErrors();

        $schedule = $user->schedule()->sole();
        $this->assertSame([[1, 3], 'group', 7], [$schedule->work_days, $schedule->format, $schedule->capacity]);
        $component->assertSee($schedule->publicUrl());
        $this->get($schedule->publicUrl())->assertOk()->assertSee('Иван Иванов');

        $component->set('format', 'individual')->call('save');
        $this->assertSame([$schedule->slug, 1], [$user->schedule()->sole()->slug, $user->schedule()->sole()->capacity]);
    }

    public function test_empty_lists_explain_what_to_do(): void
    {
        $owner = $this->schedule()->owner;

        Livewire::actingAs($owner)->test(ScheduleSettings::class)->assertSee('когда клиент запишется по вашей ссылке')->assertSeeHtml('wire:poll');
        $this->get('/my')->assertSee('записи, которые вы сделали как клиент')->assertSee('Записи ваших клиентов');

        $this->actingAs($this->user())->get('/my')->assertDontSee('Записи ваших клиентов');
    }

    public function test_rejects_bad_settings(): void
    {
        $test = Livewire::actingAs($this->user())->test(ScheduleSettings::class);

        $test->set('workDays', [])->call('save')->assertHasErrors('workDays');
        $test->set(['workDays' => [8]])->call('save')->assertHasErrors('workDays.0');
        $test->set(['workDays' => [1], 'timeFrom' => '10:00', 'timeTo' => '10:59'])->call('save')->assertHasErrors('timeTo');
        $test->set(['timeTo' => 'abc'])->call('save')->assertHasErrors('timeTo');
        foreach (['1', '101', '', '2.5'] as $capacity) {
            $test->set(['timeTo' => '12:00', 'format' => 'group', 'capacity' => $capacity])->call('save')->assertHasErrors('capacity');
        }
        $this->assertDatabaseEmpty('schedules');
    }

    public function test_incomplete_last_slot_is_hidden(): void
    {
        $schedule = $this->schedule(attributes: ['time_from' => '09:30', 'time_to' => '12:00']);

        $this->assertSame(['09:30', '10:30'], $this->times($schedule, CarbonImmutable::tomorrow()));
    }

    public function test_slots_respect_work_days_current_time_and_window(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-03-01 15:30')); // понедельник
        $schedule = $this->schedule(attributes: ['work_days' => [1]]);
        $today = CarbonImmutable::today();

        $this->assertSame(['16:00', '17:00'], $this->times($schedule, $today));
        $this->assertSame([], $this->times($schedule, $today->addDay()));
        $this->assertCount(14, $schedule->availability());

        $this->assertFalse($schedule->isBookable($today->setTime(15, 0)));
        $this->assertFalse($schedule->isBookable($today->setTime(16, 30)));
        $this->assertTrue($schedule->isBookable($today->addDays(7)->setTime(9, 0)));
        $this->assertFalse($schedule->isBookable($today->addDays(14)->setTime(9, 0)));
    }
}
