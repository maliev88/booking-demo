<?php

namespace Database\Seeders;

use App\Models\Schedule;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Database\Seeder;

/** Демо-данные для показа. На непустой базе ничего не делает. */
class DatabaseSeeder extends Seeder
{
    public function run(BookingService $service): void
    {
        if (User::query()->exists()) {
            return;
        }

        $yoga = $this->schedule('Анна', 'Смирнова', '+79000000001', 'Студия йоги', 'demo-yoga', Schedule::GROUP, 5);
        $barber = $this->schedule('Олег', 'Петров', '+79000000002', 'Барбершоп', 'demo-barber', Schedule::INDIVIDUAL, 1);

        $client = User::query()->create(['first_name' => 'Ирина', 'last_name' => 'Котова', 'phone' => '+79000000003']);

        foreach ([$yoga, $barber] as $index => $schedule) {
            $slots = array_merge(...array_values($schedule->availability()));
            $service->book($schedule, $client, $client->first_name, $client->last_name, $slots[$index * 2 + 1]['startsAt']);
        }
    }

    private function schedule(string $firstName, string $lastName, string $phone, string $business, string $slug, string $format, int $capacity): Schedule
    {
        $user = User::query()->create([
            'first_name' => $firstName, 'last_name' => $lastName, 'phone' => $phone, 'business_name' => $business,
        ]);

        $schedule = $user->schedule()->make([
            'work_days' => [1, 2, 3, 4, 5], 'time_from' => '10:00', 'time_to' => '19:00', 'format' => $format, 'capacity' => $capacity,
        ]);
        $schedule->slug = $slug;
        $schedule->save();

        return $schedule;
    }
}
