<?php

namespace App\Jobs;

use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class SendBookingWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> паузы между попытками в секундах */
    public array $backoff = [5, 15, 60, 300];

    public function __construct(public Booking $booking) {}

    public function handle(): void
    {
        $url = config('booking.webhook_url');

        if (! $url) {
            return;
        }

        $body = json_encode($this->payload(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        Http::timeout(10)
            ->withHeaders(['X-Signature' => hash_hmac('sha256', $body, config('booking.webhook_secret'))])
            ->withBody($body, 'application/json')
            ->post($url)
            ->throw();
    }

    public function payload(): array
    {
        $schedule = $this->booking->schedule;

        return [
            // Не меняется при повторах, по нему получатель отсеивает дубли.
            'event_id' => 'booking.created:'.$this->booking->id,
            'event' => 'booking.created',
            'booking' => [
                'id' => $this->booking->id,
                'starts_at' => $this->booking->starts_at->toIso8601String(),
                'duration_minutes' => $schedule::SLOT_MINUTES,
                'created_at' => $this->booking->created_at->toIso8601String(),
            ],
            'schedule' => [
                'id' => $schedule->id,
                'slug' => $schedule->slug,
                'name' => $schedule->owner->publicName(),
                'format' => $schedule->format,
            ],
            'client' => [
                'first_name' => $this->booking->first_name,
                'last_name' => $this->booking->last_name,
                'phone' => $this->booking->phone,
            ],
        ];
    }
}
