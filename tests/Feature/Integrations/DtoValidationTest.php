<?php

namespace Tests\Feature\Integrations;

use App\Modules\Billing\Integrations\ChargeRequest;
use App\Modules\Billing\Integrations\Money;
use App\Modules\Device\Integrations\WifiSettings;
use App\Modules\Helpdesk\Integrations\OutgoingMessage;
use App\Modules\Network\Integrations\QueueRule;
use App\Modules\Network\Integrations\RouterConnection;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Contract DTOs reject bad input before any driver is called, so every
 * driver receives the same clean values (docs/integrasi.md).
 */
class DtoValidationTest extends TestCase
{
    public function test_whatsapp_numbers_are_normalised(): void
    {
        $this->assertSame('6281234567890', OutgoingMessage::whatsApp('0812-3456-7890', 'x')->recipient);
        $this->assertSame('6281234567890', OutgoingMessage::whatsApp('+62 812 3456 7890', 'x')->recipient);
    }

    /**
     * @return array<string, array{callable(): mixed}>
     */
    public static function invalidValues(): array
    {
        return [
            'nomor WhatsApp terlalu pendek' => [fn () => OutgoingMessage::whatsApp('0812', 'x')],
            'pesan kosong' => [fn () => OutgoingMessage::whatsApp('081234567890', ' ')],
            'email tidak valid' => [fn () => OutgoingMessage::email('bukan-email', 'Subjek', 'x')],
            'email tanpa subjek' => [fn () => OutgoingMessage::email('a@mail.test', '', 'x')],
            'SSID kosong' => [fn () => new WifiSettings('', 'rahasia-123')],
            'SSID 33 karakter' => [fn () => new WifiSettings(str_repeat('a', 33), 'rahasia-123')],
            'password Wi-Fi 7 karakter' => [fn () => new WifiSettings('Rumah', 'rahasia')],
            'batas queue salah' => [fn () => new QueueRule('q', '10.0.0.1/32', '20 Mbps')],
            'port router nol' => [fn () => new RouterConnection('10.0.0.1', 0, 'demo', 'x')],
            'nominal float' => [fn () => Money::positive('1e5')],
            'nominal tiga desimal' => [fn () => Money::positive('100.001')],
            'nominal nol' => [fn () => new ChargeRequest('INV-1', '0', 'Budi', new DateTimeImmutable)],
        ];
    }

    #[DataProvider('invalidValues')]
    public function test_invalid_values_are_refused(callable $build): void
    {
        $this->expectException(InvalidArgumentException::class);

        $build();
    }

    public function test_money_keeps_two_decimals_without_floats(): void
    {
        $this->assertSame('150000.00', Money::positive('150000'));
        $this->assertSame('0.10', Money::positive('0.1'));
        $this->assertSame('166500.00', (new ChargeRequest('INV-1', '166500', 'Budi', new DateTimeImmutable))->amount);
    }

    public function test_secrets_are_hidden_from_dumps(): void
    {
        $this->assertStringNotContainsString('rahasia-router', print_r(new RouterConnection('10.0.0.1', 8728, 'demo', 'rahasia-router'), true));
        $this->assertStringNotContainsString('rahasia-wifi', print_r(new WifiSettings('Rumah', 'rahasia-wifi'), true));
    }
}
