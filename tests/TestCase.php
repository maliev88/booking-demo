<?php

namespace Tests;

use App\Models\Schedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function user(string $phone = '+79001234567', array $attributes = []): User
    {
        return User::query()->create($attributes + ['first_name' => 'Иван', 'last_name' => 'Иванов', 'phone' => $phone]);
    }

    /** Расписание на все дни недели, 09:00-18:00. */
    protected function schedule(int $capacity = 1, array $attributes = [], string $phone = '+79990000000'): Schedule
    {
        return $this->user($phone, ['business_name' => 'Студия'])->schedule()->create($attributes + [
            'work_days' => [1, 2, 3, 4, 5, 6, 7],
            'time_from' => '09:00',
            'time_to' => '18:00',
            'format' => $capacity > 1 ? Schedule::GROUP : Schedule::INDIVIDUAL,
            'capacity' => $capacity,
        ]);
    }

    protected function tomorrowAt(string $time): CarbonImmutable
    {
        return CarbonImmutable::tomorrow()->setTimeFromTimeString($time);
    }
}
