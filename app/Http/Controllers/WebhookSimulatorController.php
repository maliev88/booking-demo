<?php

namespace App\Http\Controllers;

use App\Models\WebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Имитация внешней системы: проверяет подпись и сохраняет событие. */
class WebhookSimulatorController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $expected = hash_hmac('sha256', $request->getContent(), config('booking.webhook_secret'));

        abort_unless(hash_equals($expected, (string) $request->header('X-Signature')), 401, 'Неверная подпись');

        $request->validate(['event_id' => 'required|string|max:255']);

        WebhookEvent::query()->firstOrCreate(
            ['event_id' => $request->string('event_id')->toString()],
            ['payload' => $request->json()->all()],
        );

        return response()->json(['status' => 'ok']);
    }
}
