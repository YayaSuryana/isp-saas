<?php

namespace Tests\Feature\Reporting;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Rbac\SystemRole;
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
            ->assertSeeText('Belum ada data');
    }
}
