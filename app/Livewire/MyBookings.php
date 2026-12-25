<?php

namespace App\Livewire;

use App\Services\BookingService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Мои записи')]
class MyBookings extends Component
{
    public function cancel(int $bookingId, BookingService $service): void
    {
        $service->cancel(Auth::user()->bookings()->findOrFail($bookingId), Auth::user());
    }

    public function render()
    {
        [$upcoming, $past] = Auth::user()->bookings()
            ->with('schedule.owner')
            ->orderBy('starts_at')
            ->get()
            ->partition(fn ($booking) => $booking->canBeCancelled());

        return view('livewire.my-bookings', [
            'upcoming' => $upcoming,
            'past' => $past->reverse(),
            'hasSchedule' => Auth::user()->schedule()->exists(),
        ]);
    }
}
