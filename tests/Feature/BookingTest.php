<?php

namespace Tests\Feature;

use App\Livewire\MyBookings;
use App\Livewire\PublicCalendar;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    private function book(Schedule $schedule, User $client, string $time = '10:00'): Booking
    {
        return app(BookingService::class)->book($schedule, $client, 'Иван', 'Иванов', $this->tomorrowAt($time));
    }

    private function assertRejected(callable $action): void
    {
        try {
            $action();
        } catch (ValidationException) {
            $this->addToAssertionCount(1);

            return;
        }
        $this->fail('Запись должна быть отклонена.');
    }

    private function form(Schedule $schedule, string $phone = '+79001234567')
    {
        return Livewire::test(PublicCalendar::class, ['schedule' => $schedule])
            ->call('selectDate', $this->tomorrowAt('10:00')->toDateString())
            ->call('selectSlot', $this->tomorrowAt('10:00')->format('Y-m-d H:i'))
            ->set(['firstName' => 'Пётр', 'lastName' => 'Сидоров', 'phone' => $phone]);
    }

    public function test_individual_slot_takes_one_client(): void
    {
        $schedule = $this->schedule();
        $this->book($schedule, $this->user('+79000000001'));

        $this->assertRejected(fn () => $this->book($schedule, $this->user('+79000000002')));
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_group_slot_takes_clients_up_to_the_limit(): void
    {
        $schedule = $this->schedule(3);
        foreach ([1, 2, 3] as $i) {
            $this->book($schedule, $this->user('+7900000000'.$i));
        }

        $this->assertSame(0, $schedule->freePlaces($this->tomorrowAt('10:00')));
        $this->assertRejected(fn () => $this->book($schedule, $this->user('+79000000004')));
    }

    public function test_client_cannot_book_the_same_slot_twice(): void
    {
        $schedule = $this->schedule(5);
        $client = $this->user();
        $this->book($schedule, $client);

        $this->assertRejected(fn () => $this->book($schedule, $client));
    }

    public function test_cancel_frees_the_place(): void
    {
        $schedule = $this->schedule();
        $client = $this->user();
        $booking = $this->book($schedule, $client);

        Livewire::actingAs($client)->test(MyBookings::class)->call('cancel', $booking->id)->assertSee('Отменена');

        $this->book($schedule, $this->user('+79000000002'));
        $this->assertSame(1, $schedule->bookings()->active()->count());
    }

    public function test_client_can_rebook_after_cancel(): void
    {
        $schedule = $this->schedule();
        $client = $this->user();
        app(BookingService::class)->cancel($this->book($schedule, $client), $client);

        $this->assertNull($this->book($schedule, $client)->cancelled_at);
    }

    public function test_foreign_and_past_bookings_cannot_be_cancelled(): void
    {
        $client = $this->user();
        $stranger = $this->user('+79000000002');
        $booking = $this->book($this->schedule(), $client);

        try {
            app(BookingService::class)->cancel($booking, $stranger);
            $this->fail('Чужая запись отменена.');
        } catch (AuthorizationException) {
        }
        Livewire::actingAs($stranger)->test(MyBookings::class)->call('cancel', $booking->id)->assertNotFound();
        $this->assertNull($booking->refresh()->cancelled_at);

        $this->travel(3)->days();
        $this->assertRejected(fn () => app(BookingService::class)->cancel($booking, $client));
        $this->assertNull($booking->refresh()->cancelled_at);
    }

    public function test_client_sees_bookings_to_all_admins_and_only_own(): void
    {
        $client = $this->user();
        $first = $this->schedule();
        $second = $this->schedule(phone: '+79990000001');
        $second->owner->update(['business_name' => 'Барбершоп']);
        $this->book($first, $client);
        $this->book($second, $client, '12:00');
        $this->book($second, $this->user('+79000000002'), '15:00');

        Livewire::actingAs($client)->test(MyBookings::class)
            ->assertSee(['Студия', 'Барбершоп', '10:00', '12:00'])->assertDontSee('15:00');
    }

    public function test_old_booking_blocks_overlapping_slots_after_hours_change(): void
    {
        $schedule = $this->schedule();
        $this->book($schedule, $this->user('+79000000001'), '10:00');
        $schedule->update(['time_from' => '09:30']);

        $this->assertRejected(fn () => $this->book($schedule, $this->user('+79000000002'), '09:30'));
        $free = array_column($schedule->slotsFor($this->tomorrowAt('00:00')), 'free');
        $this->assertSame([0, 0, 1], array_slice($free, 0, 3));
    }

    public function test_calendar_shows_free_places_of_the_selected_day(): void
    {
        $schedule = $this->schedule(3);
        $this->book($schedule, $this->user());

        Livewire::test(PublicCalendar::class, ['schedule' => $schedule])
            ->call('selectDate', $this->tomorrowAt('10:00')->toDateString())
            ->assertSee(['09:00', '10:00', '17:00', 'мест: 3', 'мест: 2'])
            ->assertDontSee('18:00');
    }

    public function test_public_form_books_after_code(): void
    {
        $this->form($this->schedule())->call('sendCode')->assertSet('codeSent', true)
            ->set('code', '1111')->call('submit')->assertHasErrors('code');
        $this->assertDatabaseEmpty('bookings');

        $schedule = Schedule::query()->sole();
        $this->form($schedule)->call('sendCode')->set('code', '0000')->call('submit')->assertHasNoErrors()->assertSee('Вы записаны');

        $booking = Booking::query()->sole();
        $this->assertSame(['Пётр', 'Сидоров', '+79001234567'], [$booking->first_name, $booking->last_name, $booking->phone]);
        $this->assertTrue($booking->starts_at->equalTo($this->tomorrowAt('10:00')));
        $this->assertAuthenticatedAs($booking->client);
    }

    public function test_double_submit_creates_one_booking(): void
    {
        $form = $this->form($this->schedule(5))->call('sendCode')->set('code', '0000');
        $form->call('submit');
        $form->call('submit');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_slot_taken_while_client_enters_code(): void
    {
        $schedule = $this->schedule();
        $form = $this->form($schedule)->call('sendCode')->set('code', '0000');
        $this->book($schedule, $this->user('+79000000002'));

        $form->call('submit')->assertHasErrors('startsAt')->assertSee('Свободных мест')->assertSet('startsAt', '');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_schedule_changed_while_client_fills_the_form(): void
    {
        $schedule = $this->schedule();
        $form = $this->form($schedule)->call('sendCode')->set('code', '0000');
        $schedule->update(['time_from' => '14:00']);

        $form->call('submit')->assertHasErrors('startsAt');
        $this->assertDatabaseEmpty('bookings');
    }

    public function test_code_is_skipped_only_for_own_phone(): void
    {
        $client = $this->user();
        $schedule = $this->schedule(5);

        $this->actingAs($client);
        $this->form($schedule, '+79000000009')->call('sendCode')->assertSet('codeSent', true);
        $this->assertDatabaseEmpty('bookings');

        $this->form($schedule, '8 900 123 45 67')->call('sendCode')->assertSee('Вы записаны');
        $this->assertSame($client->id, Booking::query()->sole()->client_id);
    }

    public function test_garbage_time_is_rejected(): void
    {
        $this->form($this->schedule())->set('startsAt', "'; drop")->call('sendCode')->assertHasErrors('startsAt');
    }
}
