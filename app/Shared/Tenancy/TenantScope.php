<?php

namespace App\Shared\Tenancy;

use App\Shared\Tenancy\Exceptions\MissingTenantContextException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    /**
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->isBypassed()) {
            return;
        }

        if (! $context->has()) {
            throw MissingTenantContextException::forQuery($model);
        }

        $builder->where($model->qualifyColumn('tenant_id'), $context->id());
    }
}
