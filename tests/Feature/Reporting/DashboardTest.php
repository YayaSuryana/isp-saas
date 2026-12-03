<?php

namespace Tests\Feature\Reporting;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use Tests\Feature\Core\CoreScreenTestCase;

/**
 * Dashboard (S2.6): stat cards stay empty until Billing and Wallet exist;
 * the "Data ISP" shortcuts show real Core counts to users with core.view.
 */
class DashboardTest extends CoreScreenTestCase
{
    public function test_shortcuts_show_core_counts_for_settings_users(): void
    {
        $branch = $this->branch();
        Area::factory()->count(2)->create(['tenant_id' => $this->tenant->id, 'branch_id' => $branch->id]);
        $this->userWithRole(SystemRole::Noc, attributes: ['is_active' => false]);
        $this->branch([], $this->makeTenant());
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $html = $this->get(route('dashboard'))->assertOk()->assertSeeText('Data ISP')->getContent();

        $this->assertMatchesRegularExpression('/Cabang<\/span>\s*<span class="isp-shortcut__value">1</', $html);
        $this->assertMatchesRegularExpression('/Area layanan<\/span>\s*<span class="isp-shortcut__value">2</', $html);
        $this->assertMatchesRegularExpression('/Pengguna aktif<\/span>\s*<span class="isp-shortcut__value">1</', $html);
        $this->assertStringContainsString('href="'.route('settings.branches.index').'"', $html);
    }

    public function test_branch_user_counts_only_own_branch(): void
    {
        $own = $this->branch();
        $other = $this->branch();
        Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $other->id]);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang, branch: $own));

        $html = $this->get(route('dashboard'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/Cabang<\/span>\s*<span class="isp-shortcut__value">1</', $html);
        $this->assertMatchesRegularExpression('/Area layanan<\/span>\s*<span class="isp-shortcut__value">0</', $html);
    }

    public function test_roles_without_core_access_see_no_shortcuts(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $this->get(route('dashboard'))->assertOk()
            ->assertDontSeeText('Data ISP')
            ->assertDontSee('isp-shortcut', false)
            ->assertSeeText('Belum ada tagihan periode ini');
    }

    private function customer(Branch $branch, string $status, ?Tenant $tenant = null): void
    {
        $tenant ??= $this->tenant;
        $area = Area::factory()->create(['tenant_id' => $tenant->id, 'branch_id' => $branch->id]);
        Customer::factory()->create(['tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'area_id' => $area->id, 'status' => $status]);
    }

    private function statCardValue(string $html, string $label): ?string
    {
        $pattern = '/isp-stat-card__label h6">'.preg_quote($label, '/').'<\/h2>.*?<p class="isp-stat-card__value">([^<]+)<\/p>/s';

        return preg_match($pattern, $html, $match) ? trim($match[1]) : null;
    }

    public function test_customer_cards_count_per_status_and_per_branch(): void
    {
        $bandung = $this->branch(['name' => 'Cabang Bandung']);
        $garut = $this->branch(['name' => 'Cabang Garut']);
        $this->branch(['name' => 'Cabang Kosong']);
        foreach (['active', 'active', 'isolated', 'pending'] as $status) {
            $this->customer($bandung, $status);
        }
        $this->customer($garut, 'terminated');
        $this->customer($garut, 'active');
        $this->customer($this->branch([], $other = $this->makeTenant()), 'active', $other);
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $html = $this->get(route('dashboard'))->assertOk()->assertSeeText('6 pelanggan terdaftar')->getContent();

        $this->assertSame('3', $this->statCardValue($html, 'Aktif'));
        $this->assertSame('1', $this->statCardValue($html, 'Menunggu'));
        $this->assertSame('1', $this->statCardValue($html, 'Isolir'));
        $this->assertSame('1', $this->statCardValue($html, 'Berhenti'));
        $this->assertSame('4', $this->statCardValue($html, 'Cabang Bandung'));
        $this->assertSame('2', $this->statCardValue($html, 'Cabang Garut'));
        $this->assertSame('0', $this->statCardValue($html, 'Cabang Kosong'));
    }

    public function test_branch_user_only_counts_own_branch_customers(): void
    {
        $own = $this->branch(['name' => 'Cabang Sendiri']);
        $other = $this->branch(['name' => 'Cabang Tetangga']);
        $this->customer($own, 'active');
        $this->customer($other, 'active');
        $this->customer($other, 'isolated');
        $this->signIn($this->userWithRole(SystemRole::Teknisi, branch: $own));

        $html = $this->get(route('dashboard'))->assertOk()->assertDontSeeText('Cabang Tetangga')->getContent();

        $this->assertSame('1', $this->statCardValue($html, 'Aktif'));
        $this->assertSame('0', $this->statCardValue($html, 'Isolir'));
        $this->assertSame('1', $this->statCardValue($html, 'Cabang Sendiri'));
    }

    public function test_role_without_customer_view_sees_no_customer_section(): void
    {
        $this->customer($this->branch(), 'active');
        $this->signIn($this->userWithRole(SystemRole::Reseller));

        $this->get(route('dashboard'))->assertOk()
            ->assertDontSeeText('pelanggan terdaftar')
            ->assertDontSee('dashboard-customer-heading', false);
    }
}
