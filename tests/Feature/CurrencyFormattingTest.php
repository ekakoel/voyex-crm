<?php

namespace Tests\Feature;

use App\Models\Currency as CurrencyModel;
use App\Support\Currency;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrencyFormattingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['code' => 'IDR', 'name' => 'Indonesian Rupiah', 'symbol' => 'Rp', 'rate_to_idr' => 1, 'decimal_places' => 0],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'rate_to_idr' => 18000, 'decimal_places' => 2],
            ['code' => 'CNY', 'name' => 'Chinese Yuan', 'symbol' => '¥', 'rate_to_idr' => 2500, 'decimal_places' => 0],
            ['code' => 'TWD', 'name' => 'New Taiwan Dollar', 'symbol' => 'NT$', 'rate_to_idr' => 600, 'decimal_places' => 0],
            ['code' => 'KWD', 'name' => 'Kuwaiti Dinar', 'symbol' => 'KD', 'rate_to_idr' => 58000, 'decimal_places' => 3],
        ] as $currency) {
            CurrencyModel::query()->updateOrCreate(
                ['code' => $currency['code']],
                $currency + ['is_active' => true, 'is_default' => $currency['code'] === 'IDR']
            );
        }

        Currency::flushCache();
    }

    protected function tearDown(): void
    {
        Currency::flushCache();

        parent::tearDown();
    }

    public function test_all_currency_symbols_are_separated_from_the_amount_by_exactly_one_space(): void
    {
        $this->assertSame('$ 100.00', Currency::formatValue(100, 'USD'));
        $this->assertSame('¥ 100', Currency::formatValue(100, 'CNY'));
        $this->assertSame('NT$ 100', Currency::formatValue(100, 'TWD'));
        $this->assertSame('Rp 100', Currency::formatValue(100, 'IDR'));
    }

    public function test_legacy_currency_code_snapshot_falls_back_to_master_symbol(): void
    {
        $this->assertSame('
    {
        $this->assertSame('18,800.25', Currency::formatRate(18800.25));
        $this->assertSame('1', Currency::formatRate(1.0));
    }

    public function test_payment_amount_idr_uses_the_linked_quotation_snapshot(): void
    {
        $this->assertSame(
            1600000.0,
            Currency::resolvePaymentAmountIdr(null, 100, 'USD', null, 'USD', 16000)
        );
        $this->assertSame(
            500000.0,
            Currency::resolvePaymentAmountIdr(null, 500000, 'IDR', null, 'USD', 16000)
        );
        $this->assertSame(
            1250000.0,
            Currency::resolvePaymentAmountIdr(1250000, 100, 'USD', 16000, 'USD', 18000)
        );
    }

    public function test_payment_amount_idr_rejects_missing_rate_for_a_different_currency(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Currency::resolvePaymentAmountIdr(null, 100, 'CNY', null, 'USD', 16000);
    }

    public function test_currency_precision_is_read_from_registered_metadata(): void
    {
        $this->assertSame('KD 1,234.567', Currency::formatValue(1234.567, 'KWD'));
    }
}
, Currency::symbol('USD', 'USD'));
        $this->assertSame('Rp', Currency::symbol('IDR', 'IDR'));
    }

    public function test_exchange_rates_use_one_shared_display_format(): void
    {
        $this->assertSame('18,800.25', Currency::formatRate(18800.25));
        $this->assertSame('1', Currency::formatRate(1.0));
    }

    public function test_payment_amount_idr_uses_the_linked_quotation_snapshot(): void
    {
        $this->assertSame(
            1600000.0,
            Currency::resolvePaymentAmountIdr(null, 100, 'USD', null, 'USD', 16000)
        );
        $this->assertSame(
            500000.0,
            Currency::resolvePaymentAmountIdr(null, 500000, 'IDR', null, 'USD', 16000)
        );
        $this->assertSame(
            1250000.0,
            Currency::resolvePaymentAmountIdr(1250000, 100, 'USD', 16000, 'USD', 18000)
        );
    }

    public function test_payment_amount_idr_rejects_missing_rate_for_a_different_currency(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Currency::resolvePaymentAmountIdr(null, 100, 'CNY', null, 'USD', 16000);
    }

    public function test_currency_precision_is_read_from_registered_metadata(): void
    {
        $this->assertSame('KD 1,234.567', Currency::formatValue(1234.567, 'KWD'));
    }
}
