<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    #[DataProvider('numbers')]
    public function test_normalizes(string $input, ?string $expected): void
    {
        $this->assertSame($expected, Phone::normalize($input));
    }

    public static function numbers(): array
    {
        return [
            ['+79001234567', '+79001234567'],
            ['8 (900) 123-45-67', '+79001234567'],
            ['900 123 45 67', '+79001234567'],
            ['7900123456', '+77900123456'],
            ['12345', null],
            ['+19001234567', null],
            ['8900123456a', null],
            ['', null],
        ];
    }
}
