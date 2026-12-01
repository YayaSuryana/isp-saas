<?php

namespace App\Shared\Tenancy;

use App\Shared\Tenancy\Exceptions\BranchMismatchException;
use Illuminate\Database\Eloquent\Model;

/**
 * Limits a model to the branch of the current user (BranchContext).
 *
 * - Without a branch (user without branch_id, console, queue) nothing changes.
 * - With a branch, queries only see rows of that branch, new rows get that
 *   branch, and writing a row of another branch is rejected.
 *
 * Use together with BelongsToTenant; it does not replace tenant isolation.
 *
 * @mixin Model
 */
trait BelongsToBranch
{
    public static function bootBelongsToBranch(): void
    {
        static::addGlobalScope(new BranchScope);

        static::creating(function (Model $model): void {
            $branch = app(BranchContext::class);

            if (! $branch->has() || app(TenantContext::class)->isBypassed()) {
                return;
            }

            if ($model->getAttribute('branch_id') === null) {
                $model->setAttribute('branch_id', $branch->id());

                return;
            }

            static::ensureRowBelongsToActiveBranch($model);
        });

        static::updating(fn (Model $model) => static::ensureRowBelongsToActiveBranch($model));
        static::deleting(fn (Model $model) => static::ensureRowBelongsToActiveBranch($model));
    }

    protected static function ensureRowBelongsToActiveBranch(Model $model): void
    {
        $branch = app(BranchContext::class);

        if (! $branch->has() || app(TenantContext::class)->isBypassed()) {
            return;
        }

        $original = $model->exists ? $model->getOriginal('branch_id') : $branch->id();
        $current = $model->getAttribute('branch_id');

        if ($original === null || (int) $original !== $branch->id()
            || $current === null || (int) $current !== $branch->id()) {
            throw BranchMismatchException::forModel($model);
        }
    }
}
