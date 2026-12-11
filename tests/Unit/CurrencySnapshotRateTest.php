<?php

namespace Tests\Unit;

use App\Support\Currency;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CurrencySnapshotRateTest extends TestCase
{
    public function test_idr_always_uses_rate_one(): void
    {
        $this->assertSame(1.0, Currency::snapshotRate('IDR', null));
        $this->assertSame(1.0, Currency::snapshotRate('idr', 0));
    }

    public function test_foreign_currency_uses_the_persisted_positive_rate(): void
    {
        $this->assertSame(18800.0, Currency::snapshotRate('USD', 18800));
        $this->assertSame(2500.25, Currency::snapshotRate('CNY', 2500.25));
    }

    public function test_foreign_currency_rejects_missing_or_invalid_rates(): void
    {
        foreach ([null, '', 0, -1, 'not-a-rate'] as $rate) {
            try {
                Currency::snapshotRate('USD', $rate);
                $this->fail('An invalid foreign-currency snapshot rate must be rejected.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }
}
