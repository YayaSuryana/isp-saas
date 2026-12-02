<?php

namespace App\Modules\Core\Services;

use Illuminate\Validation\ValidationException;

/**
 * A validation error, so a web form returns with the message and a JSON
 * request receives 422.
 */
class PlanLimitExceededException extends ValidationException
{
    public static function for(PlanResource $resource, int $limit): self
    {
        return static::withMessages([
            'plan' => "Batas plan tercapai: maksimal {$limit} {$resource->label()}. Hubungi pengelola platform untuk menaikkan batas.",
        ]);
    }
}
