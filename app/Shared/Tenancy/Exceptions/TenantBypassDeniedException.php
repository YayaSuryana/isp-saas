<?php

namespace App\Shared\Tenancy\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;

/**
 * Extends AuthorizationException so HTTP requests receive 403.
 */
class TenantBypassDeniedException extends AuthorizationException
{
    public static function forCurrentUser(): self
    {
        return new self('Hanya Superadmin yang boleh membaca lintas tenant.');
    }
}
