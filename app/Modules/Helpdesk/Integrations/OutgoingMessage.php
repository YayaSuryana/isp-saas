<?php

namespace App\Modules\Helpdesk\Integrations;

use InvalidArgumentException;

/**
 * One message to one recipient. WhatsApp numbers are normalised to the
 * international form without "+" (0812… becomes 62812…). Email needs a subject.
 */
final readonly class OutgoingMessage
{
    public string $recipient;

    public function __construct(
        public MessageChannel $channel,
        string $recipient,
        public string $body,
        public ?string $subject = null,
    ) {
        if (trim($body) === '') {
            throw new InvalidArgumentException('Isi pesan wajib diisi.');
        }

        $this->recipient = match ($channel) {
            MessageChannel::WhatsApp => self::normaliseWhatsAppNumber($recipient),
            MessageChannel::Email => self::validEmail($recipient, $subject),
        };
    }

    public static function whatsApp(string $number, string $body): self
    {
        return new self(MessageChannel::WhatsApp, $number, $body);
    }

    public static function email(string $address, string $subject, string $body): self
    {
        return new self(MessageChannel::Email, $address, $body, $subject);
    }

    private static function normaliseWhatsAppNumber(string $number): string
    {
        $digits = preg_replace('/\D+/', '', $number) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        if (preg_match('/^[1-9]\d{7,14}$/', $digits) !== 1) {
            throw new InvalidArgumentException("Nomor WhatsApp \"{$number}\" tidak valid.");
        }

        return $digits;
    }

    private static function validEmail(string $address, ?string $subject): string
    {
        if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("Alamat email \"{$address}\" tidak valid.");
        }

        if ($subject === null || trim($subject) === '') {
            throw new InvalidArgumentException('Email wajib punya subjek.');
        }

        return $address;
    }
}
