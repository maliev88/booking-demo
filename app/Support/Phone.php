<?php

namespace App\Support;

final class Phone
{
    /** Приводит российский номер к виду +7XXXXXXXXXX. */
    public static function normalize(string $value): ?string
    {
        if (! preg_match('/^[\d\s()+.\-]+$/', $value)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);

        if (strlen($digits) === 11 && in_array($digits[0], ['7', '8'], true)) {
            $digits = substr($digits, 1);
        }

        return strlen($digits) === 10 ? '+7'.$digits : null;
    }
}
