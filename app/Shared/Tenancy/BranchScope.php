<?php

namespace App\Shared\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BranchScope implements Scope
{
    /**
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $branch = app(BranchContext::class);

        if (! $branch->has() || app(TenantContext::class)->isBypassed()) {
            return;
        }

        $builder->where($model->qualifyColumn('branch_id'), $branch->id());
    }
}
