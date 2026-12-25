<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Настоящие параллельные процессы с отдельными подключениями к PostgreSQL. */
class ConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    private const CLIENTS = 10;

    #[TestWith([1])]
    #[TestWith([3])]
    public function test_parallel_requests_never_exceed_capacity(int $capacity): void
    {
        $schedule = $this->schedule($capacity);
        $startAt = microtime(true) + 3;

        $processes = [];
        for ($i = 0; $i < self::CLIENTS; $i++) {
            $client = $this->user('+7900000000'.$i);
            $processes[] = $process = new Process(
                [PHP_BINARY, base_path('tests/Support/book.php'), $schedule->id, $client->id, $this->tomorrowAt('10:00')->toDateTimeString(), sprintf('%.6F', $startAt)],
                env: ['APP_ENV' => 'testing', 'DB_DATABASE' => DB::connection()->getDatabaseName(), 'QUEUE_CONNECTION' => 'null', 'CACHE_STORE' => 'array'],
            );
            $process->start();
        }

        $results = [];
        foreach ($processes as $process) {
            $process->wait();
            $this->assertTrue($process->isSuccessful(), $process->getErrorOutput().$process->getOutput());
            $results[] = $process->getOutput();
        }

        $this->assertSame($capacity, array_count_values($results)['booked'] ?? 0);
        $this->assertSame(self::CLIENTS - $capacity, array_count_values($results)['rejected'] ?? 0);
        $this->assertSame($capacity, $schedule->bookings()->active()->count());
    }

    protected function tearDown(): void
    {
        DB::statement('TRUNCATE users, schedules, bookings, webhook_events CASCADE');
        parent::tearDown();
    }
}
