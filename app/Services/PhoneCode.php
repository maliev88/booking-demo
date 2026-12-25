<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Проверка кода из SMS. В прототипе код один для всех и берётся из настроек. */
class PhoneCode
{
    private const MAX_ATTEMPTS = 5;

    private const LOCK_SECONDS = 60;

    public function verify(string $phone, string $code): void
    {
        $key = 'phone-code:'.$phone;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->fail('Слишком много попыток. Повторите через '.RateLimiter::availableIn($key).' сек.');
        }

        if (! hash_equals((string) config('booking.phone_test_code'), trim($code))) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            $this->fail('Неверный код.');
        }

        RateLimiter::clear($key);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['code' => $message]);
    }
}
