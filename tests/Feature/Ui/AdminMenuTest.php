<?php

namespace Tests\Feature\Ui;

use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Core\Services\RbacProvisioner;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The sidebar shows exactly the menus a role may open, and every menu route
 * answers 200 for those roles and 403 for the rest. The expected menus are
 * written out from the mapping approved in S2.4 and docs/rbac.md. Teknisi
 * works from /teknisi (S4.7-E): see Teknisi\FieldAccessTest.
 */
class AdminMenuTest extends TestCase
{
    use RefreshDatabase;

    private const ALWAYS = ['Dashboard', 'Help Desk', 'System Status'];

    private const OPERATIONS = ['Customers', 'Services', 'Devices', 'Billing', 'Tickets', 'Network GIS'];

    protected function setUp(): void
    {
        parent::setUp();

        app(RbacProvisioner::class)->provisionPlatform();
    }

    /**
     * @return array<string, array{SystemRole, list<string>}>
     */
    public static function roleMenus(): array
    {
        $everything = [...self::ALWAYS, ...self::OPERATIONS, 'Settings'];
        $withoutSettings = [...self::ALWAYS, ...self::OPERATIONS];

        return [
            'Superadmin' => [SystemRole::Superadmin, $everything],
            'Admin Cabang' => [SystemRole::AdminCabang, $everything],
            'NOC' => [SystemRole::Noc, $withoutSettings],
            'Keuangan' => [SystemRole::Keuangan, $withoutSettings],
            'Helpdesk' => [SystemRole::Helpdesk, $withoutSettings],
            'Reseller' => [SystemRole::Reseller, [...self::ALWAYS, 'Billing']],
            'Eksekutif' => [SystemRole::Eksekutif, $everything],
        ];
    }

    /**
     * @param  list<string>  $expectedMenus
     */
    #[DataProvider('roleMenus')]
    public function test_sidebar_and_routes_follow_the_role(SystemRole $role, array $expectedMenus): void
    {
        $this->actingAs($this->userWithRole($role));

        $this->assertSame(
            $this->sorted($expectedMenus),
            $this->sorted($this->sidebarLabels($this->get(route('dashboard'))->assertOk()->getContent())),
        );

        foreach ($this->allMenuItems() as $item) {
            $allowed = in_array($item['label'], $expectedMenus, true);

            // Billing sends a Reseller (no billing.view) on to its Wallet & Voucher tab.
            $this->followingRedirects()->get(route($item['route']))->assertStatus($allowed ? 200 : 403);
        }
    }

    public function test_user_without_role_only_sees_menus_open_to_everyone(): void
    {
        $this->actingAs(User::factory()->create(['branch_id' => null, 'area_id' => null]));

        $html = $this->get(route('dashboard'))->assertOk()->getContent();

        $this->assertSame($this->sorted(self::ALWAYS), $this->sorted($this->sidebarLabels($html)));
        $this->get(route('customers.index'))->assertForbidden();
    }

    public function test_active_menu_is_marked_for_the_current_page(): void
    {
        $this->actingAs($this->userWithRole(SystemRole::Keuangan));

        $html = $this->get(route('billing.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/is-active"\s+aria-current="page"\s*>.*?<span>Billing<\/span>/s', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
    }

    public function test_topbar_shows_name_and_role_label(): void
    {
        $user = $this->userWithRole(SystemRole::AdminCabang);
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertSeeText($user->name)
            ->assertSeeText('Admin Cabang')
            ->assertSee('action="'.route('logout').'"', false);
    }

    public function test_every_menu_route_requires_login(): void
    {
        foreach ($this->allMenuItems() as $item) {
            $this->get(route($item['route']))->assertRedirect(route('login'));
        }
    }

    private function userWithRole(SystemRole $role): User
    {
        $user = User::factory()->create(['branch_id' => null, 'area_id' => null]);
        app(RbacProvisioner::class)->provisionTenant($user->tenant_id);
        app(TenantContext::class)->run($user->tenant_id, fn () => $user->assignRole($role->value));

        return $user;
    }

    /**
     * @return list<array{label: string, route: string}>
     */
    private function allMenuItems(): array
    {
        return [...config('admin-menu.main'), ...config('admin-menu.bottom')];
    }

    /**
     * @return list<string>
     */
    private function sidebarLabels(string $html): array
    {
        preg_match('/<aside class="isp-sidebar".*?<\/aside>/s', $html, $sidebar);
        preg_match_all('/class="isp-nav__link[^"]*"[^>]*>.*?<span>([^<]+)<\/span>/s', $sidebar[0] ?? '', $matches);

        return $matches[1];
    }

    /**
     * @param  list<string>  $labels
     * @return list<string>
     */
    private function sorted(array $labels): array
    {
        sort($labels);

        return $labels;
    }
}
