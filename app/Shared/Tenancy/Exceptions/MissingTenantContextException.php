<?php

namespace App\Shared\Tenancy\Exceptions;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class MissingTenantContextException extends RuntimeException
{
    public static function forQuery(Model $model): self
    {
        return new self('Query '.$model::class.' membutuhkan tenant aktif. Pakai TenantContext::run() atau withoutTenantScope().');
    }

    public static function forWrite(Model $model): self
    {
        return new self('Baris '.$model::class.' baru membutuhkan tenant aktif atau tenant_id yang diisi.');
    }
}
