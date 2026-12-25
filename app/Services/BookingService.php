<?php

namespace App\Services;

use App\Jobs\SendBookingWebhook;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function book(Schedule $schedule, User $client, string $firstName, string $lastName, CarbonImmutable $startsAt): Booking
    {
        return DB::transaction(function () use ($schedule, $client, $firstName, $lastName, $startsAt) {
            // Блокировка строки ставит одновременные записи в очередь,
            // поэтому подсчёт мест ниже всегда видит уже созданные брони.
            $schedule = Schedule::query()->lockForUpdate()->findOrFail($schedule->id);

            if (! $schedule->isBookable($startsAt)) {
                $this->fail('Это время больше недоступно. Выберите другое.');
            }

            if ($schedule->bookings()->active()->where('client_id', $client->id)->where('starts_at', $startsAt)->exists()) {
                $this->fail('Вы уже записаны на это время.');
            }

            if ($schedule->freePlaces($startsAt) === 0) {
                $this->fail('Свободных мест на это время не осталось. Выберите другое.');
            }

            $booking = $schedule->bookings()->create([
                'client_id' => $client->id,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'phone' => $client->phone,
                'starts_at' => $startsAt,
            ]);

            SendBookingWebhook::dispatch($booking)->afterCommit();

            return $booking;
        });
    }

    public function cancel(Booking $booking, User $client): void
    {
        DB::transaction(function () use ($booking, $client) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->client_id !== $client->id) {
                throw new AuthorizationException('Это чужая запись.');
            }

            if (! $booking->canBeCancelled()) {
                throw ValidationException::withMessages(['booking' => 'Эту запись уже нельзя отменить.']);
            }

            $booking->forceFill(['cancelled_at' => now()])->save();
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['startsAt' => $message]);
    }
}
