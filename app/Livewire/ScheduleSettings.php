<?php

namespace App\Livewire;

use App\Models\Schedule;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Моё расписание')]
class ScheduleSettings extends Component
{
    /** @var list<int|string> дни недели по ISO, 1 это понедельник */
    public array $workDays = [1, 2, 3, 4, 5];

    public string $timeFrom = '09:00';

    public string $timeTo = '18:00';

    public string $format = Schedule::INDIVIDUAL;

    /** Без типа: с int|null Livewire подставлял вместо очищенного поля значение по умолчанию. */
    public $capacity = 5;

    public bool $saved = false;

    public function mount(): void
    {
        if ($schedule = Auth::user()->schedule) {
            $this->workDays = $schedule->work_days;
            $this->timeFrom = $schedule->time_from;
            $this->timeTo = $schedule->time_to;
            $this->format = $schedule->format;
            $this->capacity = $schedule->format === Schedule::GROUP ? $schedule->capacity : 5;
        }
    }

    public function updated(): void
    {
        $this->saved = false;
    }

    public function save(): void
    {
        $this->validate([
            'workDays' => 'required|array',
            'workDays.*' => 'integer|between:1,7|distinct',
            'timeFrom' => 'required|date_format:H:i',
            'timeTo' => ['required', 'date_format:H:i', function ($attribute, $value, $fail) {
                if ($this->minutes($value) - $this->minutes($this->timeFrom) < Schedule::SLOT_MINUTES) {
                    $fail('Между началом и концом должен быть хотя бы час.');
                }
            }],
            'format' => 'required|in:individual,group',
            'capacity' => 'exclude_unless:format,group|required|integer|between:2,100',
        ]);

        $days = array_map(intval(...), $this->workDays);
        sort($days);

        Auth::user()->schedule()->updateOrCreate([], [
            'work_days' => $days,
            'time_from' => $this->timeFrom,
            'time_to' => $this->timeTo,
            'format' => $this->format,
            'capacity' => $this->format === Schedule::GROUP ? (int) $this->capacity : 1,
        ]);

        $this->saved = true;
    }

    private function minutes(string $time): int
    {
        [$hours, $minutes] = array_pad(explode(':', $time), 2, 0);

        return (int) $hours * 60 + (int) $minutes;
    }

    public function render()
    {
        $schedule = Auth::user()->schedule()->first();

        return view('livewire.schedule-settings', [
            'schedule' => $schedule,
            'bookings' => $schedule?->bookings()->active()->where('starts_at', '>', now())->orderBy('starts_at')->get() ?? collect(),
        ]);
    }
}
