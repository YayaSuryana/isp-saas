<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Services\PlanLimitExceededException;
use App\Modules\Core\Services\PlanResource;
use App\Modules\Core\Services\TenantPlanLimits;
use App\Shared\Tenancy\Exceptions\MissingTenantContextException;
use App\Shared\Tenancy\TenantContext;

/**
 * Decision K2 (S2.5): the Customer and Network modules create rows through
 * TenantPlanLimits, which refuses once max_customers / max_routers is
 * reached. The rows are simulated here with a counter.
 */
class PlanLimitTest extends CoreScreenTestCase
{
    private function limits(): TenantPlanLimits
    {
        return app(TenantPlanLimits::class);
    }

    public function test_creates_while_below_the_limit(): void
    {
        $this->tenant->update(['max_customers' => 3]);
        $inUse = 2;

        $result = app(TenantContext::class)->run($this->tenant->id, function () use (&$inUse): string {
            return $this->limits()->createWithinLimit(
                PlanResource::Customers,
                function () use (&$inUse): int {
                    return $inUse;
                },
                function () use (&$inUse): string {
                    $inUse++;

                    return 'dibuat';
                },
            );
        });

        $this->assertSame('dibuat', $result);
        $this->assertSame(3, $inUse);
    }

    public function test_refuses_at_the_limit_without_creating(): void
    {
        $this->tenant->update(['max_routers' => 2]);
        $created = false;

        try {
            app(TenantContext::class)->run($this->tenant->id, fn () => $this->limits()->createWithinLimit(
                PlanResource::Routers,
                fn () => 2,
                function () use (&$created): void {
                    $created = true;
                },
            ));
            $this->fail('Batas plan seharusnya menolak.');
        } catch (PlanLimitExceededException $exception) {
            $this->assertSame(
                ['plan' => ['Batas plan tercapai: maksimal 2 router. Hubungi pengelola platform untuk menaikkan batas.']],
                $exception->errors(),
            );
            $this->assertSame(422, $exception->status);
        }

        $this->assertFalse($created);
    }

    public function test_bulk_creation_counts_every_new_row(): void
    {
        $this->tenant->update(['max_customers' => 10]);

        $this->expectException(PlanLimitExceededException::class);

        app(TenantContext::class)->run($this->tenant->id, fn () => $this->limits()->createWithinLimit(
            PlanResource::Customers, fn () => 8, fn () => null, adding: 3,
        ));
    }

    public function test_limit_of_zero_refuses_everything(): void
    {
        $this->tenant->update(['max_customers' => 0]);

        $this->expectException(PlanLimitExceededException::class);

        app(TenantContext::class)->run($this->tenant->id, fn () => $this->limits()->createWithinLimit(
            PlanResource::Customers, fn () => 0, fn () => null,
        ));
    }

    public function test_reads_the_limit_of_the_active_tenant_only(): void
    {
        $this->tenant->update(['max_customers' => 1000]);
        $other = $this->makeTenant(['max_customers' => 25]);

        $this->assertSame(1000, app(TenantContext::class)->run($this->tenant->id, fn () => $this->limits()->limit(PlanResource::Customers)));
        $this->assertSame(25, app(TenantContext::class)->run($other->id, fn () => $this->limits()->limit(PlanResource::Customers)));
    }

    public function test_requires_an_active_tenant(): void
    {
        app(TenantContext::class)->clear();

        $this->expectException(MissingTenantContextException::class);

        $this->limits()->createWithinLimit(PlanResource::Customers, fn () => 0, fn () => null);
    }
}
