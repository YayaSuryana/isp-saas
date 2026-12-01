<?php

namespace App\Shared\Tenancy\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

/**
 * Extends AuthorizationException so HTTP requests receive 403.
 */
class BranchMismatchException extends AuthorizationException
{
    public static function forModel(Model $model): self
    {
        return new self('Baris '.$model::class.' bukan milik cabang pengguna.');
    }
}
