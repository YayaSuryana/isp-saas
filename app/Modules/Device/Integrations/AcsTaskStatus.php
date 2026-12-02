<?php

namespace App\Modules\Device\Integrations;

enum AcsTaskStatus: string
{
    /** The device applied the change. */
    case Done = 'done';

    /** The device is offline; GenieACS applies the change at its next inform. */
    case Queued = 'queued';
}
