<?php

namespace Tests\Feature\Teknisi;

use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Device\Models\AcsDevice;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketAttachment;
use App\Modules\Helpdesk\Models\TicketCategory;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Who may open /teknisi (S4.7): Teknisi, and Superadmin for testing.
 * A technician reaches only the tickets assigned to them in their tenant;
 * anything else is a 404, so ticket codes of others do not leak.
 */
class FieldAccessTest extends FieldTestCase
{
    /**
     * @return array<string, array{SystemRole}>
     */
    public static function otherRoles(): array
    {
        return [
            'Admin Cabang' => [SystemRole::AdminCabang],
            'NOC' => [SystemRole::Noc],
            'Keuangan' => [SystemRole::Keuangan],
            'Helpdesk' => [SystemRole::Helpdesk],
            'Reseller' => [SystemRole::Reseller],
            'Eksekutif' => [SystemRole::Eksekutif],
        ];
    }

    #[DataProvider('otherRoles')]
    public function test_other_roles_get_403_on_every_field_route(SystemRole $role): void
    {
        $ticket = $this->ticket();
        $this->signIn($this->userWithRole($role, branch: $this->branchA));

        foreach ($this->routes($ticket) as [$method, $url]) {
            $this->call($method, $url)->assertForbidden();
        }
    }

    public function test_guests_are_sent_to_the_technician_login(): void
    {
        $ticket = $this->ticket();

        $this->get(route('teknisi.index'))->assertRedirect(route('teknisi.login'));
        $this->get(route('teknisi.tickets.show', $ticket->code))->assertRedirect(route('teknisi.login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('teknisi.login'))->assertOk()->assertSeeText('Masuk sebagai Teknisi')->assertDontSeeText('Lupa kata sandi');
    }

    public function test_a_technician_cannot_open_another_technicians_ticket(): void
    {
        $theirs = $this->ticket(['assigned_to' => $this->otherTeknisi->id]);
        $unassigned = $this->ticket(['assigned_to' => null]);
        $this->signIn($this->teknisi);

        foreach ([$theirs, $unassigned] as $ticket) {
            foreach ($this->routes($ticket, withLists: false) as [$method, $url]) {
                $this->call($method, $url)->assertNotFound();
            }
        }

        $this->get(route('teknisi.index'))->assertOk()->assertDontSeeText($theirs->code)->assertDontSeeText($unassigned->code);
    }

    public function test_a_technician_cannot_open_a_ticket_of_another_tenant(): void
    {
        $other = $this->makeTenant();
        $otherBranch = $this->branch(tenant: $other);
        $customer = Customer::factory()->create(['tenant_id' => $other->id, 'branch_id' => $otherBranch->id]);
        $foreign = Ticket::factory()->create([
            'tenant_id' => $other->id, 'code' => 'TIK-00099', 'branch_id' => $otherBranch->id, 'customer_id' => $customer->id,
            'category_id' => TicketCategory::factory()->create(['tenant_id' => $other->id])->id,
            'assigned_to' => $this->userWithRole(SystemRole::Teknisi, $other)->id, 'priority' => 'high', 'status' => 'open',
        ]);
        $this->signIn($this->teknisi);

        foreach ($this->routes($foreign, withLists: false) as [$method, $url]) {
            $this->call($method, $url)->assertNotFound();
        }
    }

    public function test_photos_and_onts_must_belong_to_the_ticket(): void
    {
        $mine = $this->ticket();
        $theirs = $this->ticket(['assigned_to' => $this->otherTeknisi->id]);
        $theirPhoto = TicketAttachment::factory()->create(['tenant_id' => $this->tenant->id, 'ticket_id' => $theirs->id, 'user_id' => $this->otherTeknisi->id]);
        $strangerOnt = AcsDevice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $this->connect(null)->id]);
        $this->signIn($this->teknisi);

        $this->get(route('teknisi.tickets.photo', [$mine->code, $theirPhoto->id]))->assertNotFound();
        $this->post(route('teknisi.onts.status', [$mine->code, $strangerOnt->id]))->assertNotFound();
        $this->post(route('teknisi.onts.reboot', [$mine->code, $strangerOnt->id]))->assertNotFound();
    }

    public function test_superadmin_sees_assigned_tickets_of_the_tenant_for_testing(): void
    {
        $assigned = $this->ticket(['assigned_to' => $this->otherTeknisi->id]);
        $unassigned = $this->ticket(['assigned_to' => null]);
        $this->signIn($this->userWithRole(SystemRole::Superadmin));

        $this->get(route('teknisi.index'))->assertOk()->assertSeeText($assigned->code)->assertDontSeeText($unassigned->code);
        $this->get(route('teknisi.tickets.show', $assigned->code))->assertOk();
        $this->get(route('teknisi.tickets.show', $unassigned->code))->assertNotFound();
    }

    public function test_a_technician_lands_on_the_taskboard_and_other_roles_on_the_dashboard(): void
    {
        $this->post(route('login.store'), ['email' => $this->teknisi->email, 'password' => 'password'])->assertRedirect(route('teknisi.index'));
        $this->get(route('login'))->assertRedirect(route('teknisi.index'));
        $this->post(route('logout'))->assertRedirect(route('teknisi.login'));

        $noc = $this->userWithRole(SystemRole::Noc);
        $this->post(route('login.store'), ['email' => $noc->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
    }

    public function test_a_technician_is_not_sent_back_to_an_admin_page_after_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $this->teknisi->email, 'password' => 'password'])->assertRedirect(route('teknisi.index'));
        $this->post(route('logout'));

        $ticket = $this->ticket();
        $this->get(route('teknisi.tickets.show', $ticket->code))->assertRedirect(route('teknisi.login'));
        $this->post(route('login.store'), ['email' => $this->teknisi->email, 'password' => 'password'])
            ->assertRedirect(route('teknisi.tickets.show', $ticket->code));
    }

    public function test_a_technician_keeps_only_the_field_screens_of_the_admin_panel(): void
    {
        $this->signIn($this->teknisi);

        foreach (['dashboard', 'billing.index', 'billing.wallet.index', 'tickets.index', 'tickets.gamas.index', 'settings.index', 'system-status.index', 'help.index', 'search', 'exports.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('teknisi.index'));
        }
        $this->getJson(route('dashboard'))->assertForbidden();

        $html = $this->get(route('customers.index'))->assertOk()
            ->assertSee('href="'.route('teknisi.index').'" class="isp-sidebar__brand"', false)
            ->assertDontSee('action="'.route('search').'"', false)
            ->getContent();
        preg_match('/<aside class="isp-sidebar".*?<\/aside>/s', $html, $sidebar);
        preg_match_all('/class="isp-nav__link[^"]*"[^>]*>.*?<span>([^<]+)<\/span>/s', $sidebar[0], $labels);
        $this->assertSame(['Customers', 'Services', 'Devices', 'Network GIS'], $labels[1]);

        foreach (['services.index', 'devices.index', 'network-gis.index'] as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->signIn($this->userWithRole(SystemRole::Noc));
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('tickets.index'))->assertOk();
    }

    public function test_the_field_layout_has_no_admin_menu(): void
    {
        $this->ticket();
        $this->signIn($this->teknisi);

        $this->get(route('teknisi.index'))->assertOk()
            ->assertDontSee('isp-sidebar', false)
            ->assertSee('isp-bottom-nav', false)
            ->assertSee('teknisi.webmanifest', false)
            ->assertSeeText('Dedi Kurniawan');
    }

    public function test_the_manifest_starts_on_the_taskboard(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('teknisi.webmanifest')), true);

        $this->assertSame(['/teknisi', 'standalone'], [$manifest['start_url'], $manifest['display']]);
        $this->assertSame(['192x192', '512x512', '512x512'], array_column($manifest['icons'], 'sizes'));

        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path(ltrim($icon['src'], '/')));
            $this->assertSame($icon['sizes'], "{$width}x{$height}", $icon['src']);
        }
    }

    /**
     * @return list<array{string, string}>
     */
    private function routes(Ticket $ticket, bool $withLists = true): array
    {
        $ont = AcsDevice::factory()->create(['tenant_id' => $ticket->tenant_id, 'customer_id' => $ticket->customer_id]);
        $photo = TicketAttachment::factory()->create(['tenant_id' => $ticket->tenant_id, 'ticket_id' => $ticket->id, 'user_id' => $ticket->assigned_to ?? $this->teknisi->id]);

        $lists = $withLists ? [['GET', route('teknisi.index')], ['GET', route('teknisi.gamas')]] : [];

        return [
            ...$lists,
            ['GET', route('teknisi.tickets.show', $ticket->code)],
            ['POST', route('teknisi.tickets.distance', $ticket->code)],
            ['GET', route('teknisi.tickets.photo', [$ticket->code, $photo->id])],
            ['GET', route('teknisi.reports.create', $ticket->code)],
            ['POST', route('teknisi.reports.store', $ticket->code).'?'.http_build_query(['submission_key' => (string) Str::uuid(), 'field_status' => 'working', 'note' => 'Sudah dicek di lokasi pelanggan.'])],
            ['POST', route('teknisi.onts.status', [$ticket->code, $ont->id])],
            ['POST', route('teknisi.onts.reboot', [$ticket->code, $ont->id])],
        ];
    }
}
