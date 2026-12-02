<?php

namespace App\Modules\Helpdesk\Integrations;

use App\Shared\Integrations\FakeBehaviour;
use App\Shared\Integrations\RejectedException;
use DateTimeImmutable;

/**
 * In-memory MessageDriver for development and tests. Every message is kept
 * in sent(); rejectRecipient() makes the provider refuse a recipient.
 */
class FakeMessageDriver implements MessageDriver
{
    use FakeBehaviour;

    /** @var list<OutgoingMessage> */
    private array $sentMessages = [];

    /** @var array<string, true> */
    private array $rejectedRecipients = [];

    private int $sequence = 0;

    public function rejectRecipient(string $recipient): static
    {
        $this->rejectedRecipients[$recipient] = true;

        return $this;
    }

    /**
     * @return list<OutgoingMessage>
     */
    public function sent(?MessageChannel $channel = null): array
    {
        return array_values(array_filter(
            $this->sentMessages,
            fn (OutgoingMessage $message): bool => $channel === null || $message->channel === $channel,
        ));
    }

    /**
     * @return list<OutgoingMessage>
     */
    public function sentTo(string $recipient): array
    {
        return array_values(array_filter($this->sentMessages, fn (OutgoingMessage $message): bool => $message->recipient === $recipient));
    }

    public function send(OutgoingMessage $message): MessageReceipt
    {
        $this->record(__FUNCTION__, [$message]);

        if (isset($this->rejectedRecipients[$message->recipient])) {
            throw new RejectedException("Penyedia menolak penerima {$message->recipient}.");
        }

        $this->sentMessages[] = $message;

        return new MessageReceipt('fake-msg-'.++$this->sequence, $message->channel, $message->recipient, new DateTimeImmutable);
    }
}
