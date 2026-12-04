<?php

namespace Tests\Feature\Teknisi;

use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Gis\Models\Odp;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketCategory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Tests\Feature\Gis\GisTestCase;

/**
 * Technician screens (S4.7). Now is 14 Dec 2026 08:00 WIB. Dedi is the
 * technician of branch A; Budi is his customer, mapped next to ODP-ANT-012.
 */
abstract class FieldTestCase extends GisTestCase
{
    protected User $teknisi;

    protected User $otherTeknisi;

    protected Odp $odpAnt;

    protected Customer $budi;

    protected InternetService $budiService;

    protected TicketCategory $category;

    private int $ticketSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(CarbonImmutable::parse('2026-12-14 08:00', 'Asia/Jakarta'));

        $this->teknisi = $this->userWithRole(SystemRole::Teknisi, branch: $this->branchA, attributes: ['name' => 'Dedi Kurniawan']);
        $this->otherTeknisi = $this->userWithRole(SystemRole::Teknisi, branch: $this->branchA, attributes: ['name' => 'Joko Susilo']);
        $this->odpAnt = $this->odp('ODP-ANT-012', self::LAT + 0.0005, self::LNG + 0.0005);
        $this->budi = $this->connect($this->odpAnt, attributes: [
            'name' => 'Budi Santoso', 'code' => 'CUST-00112', 'phone' => '0812-2034-5567', 'address' => 'Jl. Purwakarta No. 41, Antapani Kidul',
        ]);
        $this->budiService = InternetService::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $this->budi->id, 'router_id' => $this->router->id,
            'profile_id' => $this->profile->id, 'billing_package_id' => $this->package->id, 'username' => 'nus00112', 'code' => 'SV-00112',
            'status' => 'active',
        ]);
        $this->category = TicketCategory::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Gangguan koneksi']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * A ticket of branch A, by default Budi's, assigned to Dedi, critical,
     * due in 1 h 15 m.
     */
    protected function ticket(array $attributes = []): Ticket
    {
        $this->ticketSequence++;

        return Ticket::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => sprintf('TIK-%05d', 20 + $this->ticketSequence),
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->budi->id,
            'category_id' => $this->category->id,
            'assigned_to' => $this->teknisi->id,
            'subject' => 'Internet mati total, lampu LOS merah',
            'priority' => 'critical',
            'status' => 'open',
            'due_at' => now()->addMinutes(75),
            ...$attributes,
        ]);
    }
}
