<?php

namespace App\Livewire;

use App\Livewire\Concerns\ConfirmsPhone;
use App\Models\Schedule;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PublicCalendar extends Component
{
    use ConfirmsPhone;

    #[Locked]
    public Schedule $schedule;

    public string $date = '';

    public string $startsAt = '';

    public string $firstName = '';

    public string $lastName = '';

    #[Locked]
    public ?string $bookedAt = null;

    public function mount(): void
    {
        foreach ($this->schedule->availability() as $date => $slots) {
            if (array_any($slots, fn (array $slot) => $slot['free'] > 0)) {
                $this->date = $date;
                break;
            }
        }

        if ($user = Auth::user()) {
            $this->firstName = $user->first_name;
            $this->lastName = $user->last_name;
            $this->phone = $user->phone;
        }
    }

    public function selectDate(string $date): void
    {
        $this->date = $date;
        $this->resetSlot();
    }

    public function selectSlot(string $startsAt): void
    {
        $this->startsAt = $startsAt;
        $this->resetValidation();
    }

    /** Код не нужен, если клиент уже вошёл с этим номером. */
    public function sendCode(BookingService $service): void
    {
        $this->validateForm();

        if (Auth::user()?->phone === $this->normalizedPhone()) {
            $this->book(Auth::user(), $service);

            return;
        }

        $this->reset('code');
        $this->codeSent = true;
    }

    public function submit(BookingService $service): void
    {
        $this->validateForm();

        $user = User::query()->firstOrCreate(['phone' => $this->verifiedPhone()], [
            'first_name' => trim($this->firstName),
            'last_name' => trim($this->lastName),
        ]);

        Auth::login($user, remember: true);
        $this->book($user, $service);
    }

    public function bookAnother(): void
    {
        $this->bookedAt = null;
        $this->resetSlot();
    }

    private function book(User $user, BookingService $service): void
    {
        try {
            $booking = $service->book(
                $this->schedule, $user, trim($this->firstName), trim($this->lastName), $this->selectedTime(),
            );
        } catch (ValidationException $e) {
            // Слот заняли или убрали: возвращаю клиента к выбору времени.
            $this->resetSlot();

            throw $e;
        }

        $this->bookedAt = $booking->starts_at->toDateTimeString();
    }

    private function selectedTime(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d H:i', $this->startsAt);
    }

    private function resetSlot(): void
    {
        $this->reset('startsAt', 'code', 'codeSent');
        $this->resetValidation();
    }

    protected function validateForm(): void
    {
        $this->validate([
            'startsAt' => 'required|date_format:Y-m-d H:i',
            'firstName' => 'required|string|max:100',
            'lastName' => 'required|string|max:100',
            'phone' => 'required|string|max:30',
        ]);
        $this->normalizedPhone();
    }

    public function render()
    {
        $days = $this->schedule->refresh()->availability();

        return view('livewire.public-calendar', [
            'days' => $days,
            'times' => $days[$this->date] ?? [],
        ])->title('Запись: '.$this->schedule->owner->publicName());
    }
}
