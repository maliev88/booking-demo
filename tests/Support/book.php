<?php

// Отдельный процесс для ConcurrencyTest: ждёт общего старта и пытается записаться.
// Аргументы: расписание, клиент, время записи, момент старта.

use App\Models\Schedule;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $scheduleId, $clientId, $startsAt, $startAt] = $argv;
$schedule = Schedule::query()->findOrFail($scheduleId);
$client = User::query()->findOrFail($clientId);

if (microtime(true) > (float) $startAt) {
    fwrite(STDERR, 'late');
    exit(1);
}
time_sleep_until((float) $startAt);

try {
    app(BookingService::class)->book($schedule, $client, 'Иван', 'Иванов', CarbonImmutable::parse($startsAt));
    echo 'booked';
} catch (ValidationException) {
    echo 'rejected';
}
