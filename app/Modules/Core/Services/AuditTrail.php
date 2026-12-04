<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\Tenant;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Writes mutations to audit_logs (docs/rbac.md: every mutation is recorded
 * with user, IP and time). The row goes to the tenant that owns the changed
 * record; for a tenant record, that tenant itself.
 */
class AuditTrail
{
    public const CREATED = 'created';

    public const UPDATED = 'updated';

    public const DELETED = 'deleted';

    /**
     * Never copied into audit_logs.
     */
    private const SECRET_ATTRIBUTES = ['password', 'remember_token', 'api_password'];

    public function __construct(private TenantContext $tenantContext) {}

    /**
     * @param  array<string, mixed>  $extra  values not stored on the model, e.g. roles
     */
    public function created(Model $model, array $extra = []): void
    {
        $this->write(self::CREATED, $model, [], [...$model->getAttributes(), ...$extra]);
    }

    public function deleted(Model $model): void
    {
        $this->write(self::DELETED, $model, $model->getOriginal(), []);
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function updated(Model $model, array $old, array $new): void
    {
        if ($old === [] && $new === []) {
            return;
        }

        $this->write(self::UPDATED, $model, $old, $new);
    }

    /**
     * An action on a record that is not a create, update or delete, e.g. an
     * ONT reboot. Values listed in SECRET_ATTRIBUTES are never stored.
     *
     * @param  array<string, mixed>  $values
     */
    public function action(Model $model, string $action, array $values = []): void
    {
        $this->write($action, $model, [], $values);
    }

    /**
     * Fills and saves the model, then records only the attributes that
     * changed. Nothing is recorded when nothing changed.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function saveChanges(Model $model, array $attributes): void
    {
        $model->fill($attributes);

        $new = $model->getDirty();
        $old = Arr::only($model->getRawOriginal(), array_keys($new));

        $model->save();

        $this->updated($model, $old, $new);
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private function write(string $action, Model $model, array $old, array $new): void
    {
        $tenantId = $model instanceof Tenant ? (int) $model->getKey() : (int) $model->getAttribute('tenant_id');

        $this->tenantContext->run($tenantId, fn () => AuditLog::create([
            'tenant_id' => $tenantId,
            'user_id' => Auth::guard('web')->id(),
            'action' => $action,
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'old_values' => Arr::except($old, self::SECRET_ATTRIBUTES) ?: null,
            'new_values' => Arr::except([...$new, ...$this->portalActor()], self::SECRET_ATTRIBUTES) ?: null,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]));
    }

    /**
     * A customer acting in the portal has no users row: user_id stays NULL
     * and the customer is named in new_values (docs/rbac.md, Akses Portal
     * Pelanggan).
     *
     * @return array{via?: string, customer_id?: int}
     */
    private function portalActor(): array
    {
        if (Auth::guard('web')->hasUser() || ! Auth::guard('customer')->hasUser()) {
            return [];
        }

        return ['via' => 'portal', 'customer_id' => (int) Auth::guard('customer')->user()->getAttribute('customer_id')];
    }
}
