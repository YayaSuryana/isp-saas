<?php

namespace Tests\Feature\Integrations\Contracts;

use App\Modules\Helpdesk\Integrations\MessageChannel;
use App\Modules\Helpdesk\Integrations\MessageDriver;
use App\Modules\Helpdesk\Integrations\OutgoingMessage;
use App\Shared\Integrations\RejectedException;
use Tests\TestCase;

/**
 * Behaviour every MessageDriver must have (docs/integrasi.md).
 */
abstract class MessageDriverContract extends TestCase
{
    abstract protected function driver(): MessageDriver;

    abstract protected function whatsAppRecipient(): string;

    abstract protected function emailRecipient(): string;

    /**
     * A recipient the provider refuses (e.g. a number without WhatsApp).
     */
    abstract protected function refusedWhatsAppRecipient(): string;

    public function test_sends_whatsapp_and_returns_a_receipt(): void
    {
        $message = OutgoingMessage::whatsApp($this->whatsAppRecipient(), 'Uji kontrak WhatsApp.');

        $receipt = $this->driver()->send($message);

        $this->assertNotSame('', $receipt->providerMessageId);
        $this->assertSame(MessageChannel::WhatsApp, $receipt->channel);
        $this->assertSame($message->recipient, $receipt->recipient);
    }

    public function test_sends_email_and_returns_a_receipt(): void
    {
        $receipt = $this->driver()->send(OutgoingMessage::email($this->emailRecipient(), 'Uji kontrak', 'Isi email uji kontrak.'));

        $this->assertSame(MessageChannel::Email, $receipt->channel);
        $this->assertSame($this->emailRecipient(), $receipt->recipient);
    }

    public function test_each_send_gets_its_own_provider_id(): void
    {
        $message = OutgoingMessage::whatsApp($this->whatsAppRecipient(), 'Pesan sama dua kali.');

        $this->assertNotSame($this->driver()->send($message)->providerMessageId, $this->driver()->send($message)->providerMessageId);
    }

    public function test_refused_recipient_is_rejected(): void
    {
        $this->expectException(RejectedException::class);

        $this->driver()->send(OutgoingMessage::whatsApp($this->refusedWhatsAppRecipient(), 'Tidak akan terkirim.'));
    }
}
