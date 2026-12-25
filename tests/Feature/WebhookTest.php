<?php

namespace Tests\Feature;

use App\Jobs\SendBookingWebhook;
use App\Livewire\WebhookLog;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        config(['booking.webhook_url' => 'http://crm.test/hook', 'booking.webhook_secret' => 'secret']);
    }

    private function booking(): Booking
    {
        return app(BookingService::class)->book($this->schedule(), $this->user(), 'Иван', 'Иванов', $this->tomorrowAt('10:00'));
    }

    private function deliver(string $body, ?string $signature = null)
    {
        return $this->call('POST', '/api/webhook-simulator', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, 'secret'),
        ], content: $body);
    }

    public function test_booking_queues_and_sends_signed_payload(): void
    {
        Http::fake(['crm.test/*' => Http::response()]);
        $booking = $this->booking();
        Queue::assertPushed(SendBookingWebhook::class, 1);

        new SendBookingWebhook($booking)->handle();

        Http::assertSent(fn ($request) => $request->url() === 'http://crm.test/hook'
            && $request->header('X-Signature')[0] === hash_hmac('sha256', $request->body(), 'secret')
            && $request['event'] === 'booking.created'
            && $request['booking']['id'] === $booking->id
            && $request['booking']['starts_at'] === $this->tomorrowAt('10:00')->toIso8601String()
            && $request['client'] === ['first_name' => 'Иван', 'last_name' => 'Иванов', 'phone' => '+79001234567']);
    }

    public function test_failure_throws_so_the_queue_retries(): void
    {
        Http::fake(['crm.test/*' => Http::response(status: 500)]);
        $job = new SendBookingWebhook($this->booking());

        $this->assertSame([5, 4], [$job->tries, count($job->backoff)]);
        $this->expectException(RequestException::class);
        $job->handle();
    }

    public function test_simulator_stores_event_once(): void
    {
        $body = json_encode(new SendBookingWebhook($this->booking())->payload());

        $this->deliver($body)->assertOk();
        $this->deliver($body)->assertOk();
        $this->assertDatabaseCount('webhook_events', 1);
    }

    public function test_simulator_rejects_bad_signature_and_body(): void
    {
        $this->deliver('{"event_id":"1"}', 'bad')->assertUnauthorized();
        $this->deliver('{}')->assertUnprocessable();
        $this->assertDatabaseEmpty('webhook_events');
    }

    public function test_admin_sees_only_own_events(): void
    {
        $booking = $this->booking();
        $this->deliver(json_encode(new SendBookingWebhook($booking)->payload()));

        Livewire::actingAs($booking->schedule->owner)->test(WebhookLog::class)->assertSee('+79001234567');
        Livewire::actingAs($this->schedule(phone: '+79990000001')->owner)->test(WebhookLog::class)->assertDontSee('+79001234567');
        Livewire::actingAs($booking->client)->test(WebhookLog::class)->assertDontSee('+79001234567');
    }
}
