<?php

namespace App\Modules\Helpdesk\Services;

/**
 * Status of one notification_logs row (decision NTF-C).
 */
enum DeliveryStatus: string
{
    /** Waiting for its batch, or for another try after the provider could not be reached. */
    case Pending = 'pending';
    /** Claimed by a batch; the provider is being called. */
    case Sending = 'sending';
    case Sent = 'sent';
    /** Refused by the provider, invalid number, or every try used. */
    case Failed = 'failed';
    /** Timeout or crash while sending: it may have arrived, so it is never sent again. */
    case Uncertain = 'uncertain';
    /** No WhatsApp number. */
    case Skipped = 'skipped';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Sending => 'Dikirim',
            self::Sent => 'Terkirim',
            self::Failed => 'Gagal',
            self::Uncertain => 'Tidak pasti',
            self::Skipped => 'Dilewati',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function tone(): ?string
    {
        return match ($this) {
            self::Sent => 'success',
            self::Failed => 'danger',
            self::Uncertain, self::Skipped => 'warning',
            self::Pending, self::Sending => 'info',
            self::Cancelled => null,
        };
    }
}
