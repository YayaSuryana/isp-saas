<?php

namespace App\Modules\Reporting\Services;

/**
 * exports.status. Expired: the file was removed after the retention period.
 */
enum ExportStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Done = 'done';
    case Failed = 'failed';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Dalam antrean',
            self::Running => 'Diproses',
            self::Done => 'Siap diunduh',
            self::Failed => 'Gagal',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function tone(): ?string
    {
        return match ($this) {
            self::Queued, self::Running => 'info',
            self::Done => 'success',
            self::Failed => 'danger',
            self::Expired => null,
        };
    }

    public function isPending(): bool
    {
        return $this === self::Queued || $this === self::Running;
    }
}
