<?php

namespace App\Modules\Helpdesk\Integrations;

use DateTimeImmutable;

/**
 * The provider accepted the message. providerMessageId is unique per send.
 */
final readonly class MessageReceipt
{
    public function __construct(
        public string $providerMessageId,
        public MessageChannel $channel,
        public string $recipient,
        public DateTimeImmutable $acceptedAt,
    ) {}
}
