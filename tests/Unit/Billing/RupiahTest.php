<?php

namespace Tests\Unit\Billing;

use App\Modules\Billing\Support\Rupiah;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Exact rupiah arithmetic (bcmath strings, never float).
 */
class RupiahTest extends TestCase
{
    public function test_prorate_rounds_half_up_to_whole_rupiah(): void
    {
        $this->assertSame('46452.00', Rupiah::prorate('120000.00', 12, 31), '46451,61 dibulatkan ke atas.');
        $this->assertSame('3871.00', Rupiah::prorate('120000.00', 1, 31), '3870,97 dibulatkan ke atas.');
        $this->assertSame('50000.00', Rupiah::prorate('100000.00', 14, 28));
        $this->assertSame('2.00', Rupiah::prorate('3.00', 1, 2), 'Tepat setengah dibulatkan ke atas.');
        $this->assertSame('1.00', Rupiah::prorate('3.00', 1, 4), '0,75 menjadi 1.');
    }

    public function test_tax_rounds_down_and_penalty_percent_rounds_half_up(): void
    {
        $this->assertSame('5109.00', Rupiah::percentRoundedDown('46452.00', '11'), '5109,72 dibulatkan ke bawah.');
        $this->assertSame('13200.00', Rupiah::percentRoundedDown('120000.00', '11.00'));
        $this->assertSame('2323.00', Rupiah::percentRoundedHalfUp('46452.00', '5'), '2322,6 dibulatkan ke atas.');
        $this->assertSame('0.00', Rupiah::percentRoundedDown('5.00', '11'));
    }

    public function test_large_amounts_stay_exact(): void
    {
        $this->assertSame('9999999999999.99', Rupiah::add('9999999999999.98', '0.01'), 'decimal(15,2) maksimum tanpa kehilangan presisi float.');
        $this->assertSame('0.30', Rupiah::add('0.10', '0.20'), 'Bukan 0,30000000000000004.');
        $this->assertSame('136200.00', Rupiah::subtract(Rupiah::add('120000.00', '13200.00', '5000.00'), '2000.00'));
    }

    public function test_helpers(): void
    {
        $this->assertSame('120000.00', Rupiah::of(120000));
        $this->assertSame('6000.00', Rupiah::multiply('2000.00', 3));
        $this->assertSame('6000.00', Rupiah::min('6000.00', '10000.00'));
        $this->assertTrue(Rupiah::isPositive('0.01'));
        $this->assertFalse(Rupiah::isPositive('0.00'));

        $this->expectException(InvalidArgumentException::class);
        Rupiah::of('1e5');
    }
}
