<?php

namespace Database\Seeders;

use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'branch_id' => null,
            'area_id' => null,
        ]);

        $this->call(RbacSeeder::class);

        app(TenantContext::class)->run($user->tenant_id, fn () => $user->assignRole(SystemRole::Superadmin->value));
    }
}
