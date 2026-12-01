<?php

namespace Tests\Feature\Rbac;

use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\RoleMatrix;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Core\Services\RbacProvisioner;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Every role reaches exactly the routes its permissions allow. The expected
 * result is read from the approved tables in docs/rbac.md, not from
 * RoleMatrix, so a difference between the document and the code fails here.
 *
 * Feature routes do not exist yet, so one test-only route per permission is
 * registered with the same middleware feature routes will use.
 */
class RolePermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const ACTIONS = ['L' => 'view', 'B' => 'create', 'U' => 'update', 'H' => 'delete'];

    /**
     * Columns of the "Izin khusus" table in docs/rbac.md.
     */
    private const SPECIAL_COLUMNS = [
        'Isolir / buka isolir manual' => 'billing.isolate',
        'Reboot ONT' => 'device.ont.reboot',
        'Top-up wallet' => 'wallet.topup',
        'Ekspor' => 'reporting.export',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (RoleMatrix::permissions() as $permission) {
            Route::middleware(['web', 'auth', "permission:{$permission}"])
                ->get("_test/rbac/{$permission}", fn () => 'ok');
        }

        app(RbacProvisioner::class)->provisionPlatform();
    }

    /**
     * @return array<string, array{SystemRole}>
     */
    public static function roles(): array
    {
        $roles = [];

        foreach (SystemRole::cases() as $role) {
            $roles[$role->label()] = [$role];
        }

        return $roles;
    }

    #[DataProvider('roles')]
    public function test_role_only_reaches_routes_allowed_by_the_matrix(SystemRole $role): void
    {
        $expected = self::documentedPermissions()[$role->label()];

        $user = User::factory()->create(['branch_id' => null, 'area_id' => null]);
        app(RbacProvisioner::class)->provisionTenant($user->tenant_id);
        app(TenantContext::class)->run($user->tenant_id, fn () => $user->assignRole($role->value));

        $this->actingAs($user);
        $mismatches = [];

        foreach (RoleMatrix::permissions() as $permission) {
            $status = $this->getJson("/_test/rbac/{$permission}")->status();
            $allowed = in_array($permission, $expected, true);

            if ($status !== ($allowed ? 200 : 403)) {
                $mismatches[] = "{$permission}: dapat {$status}, seharusnya ".($allowed ? '200' : '403');
            }
        }

        $this->assertSame([], $mismatches, "{$role->label()} tidak sesuai docs/rbac.md.");
    }

    public function test_code_knows_exactly_the_permissions_named_in_the_document(): void
    {
        $documented = array_unique(array_merge(...array_values(self::documentedPermissions())));
        $documented = [...$documented, ...self::documentedModuleCrudPermissions()];

        $this->assertEqualsCanonicalizing(array_values(array_unique($documented)), RoleMatrix::permissions());
    }

    public function test_guest_receives_401(): void
    {
        $this->getJson('/_test/rbac/customer.view')->assertUnauthorized();
    }

    public function test_user_without_role_receives_403_everywhere(): void
    {
        $this->actingAs(User::factory()->create(['branch_id' => null, 'area_id' => null]));

        foreach (RoleMatrix::permissions() as $permission) {
            $this->getJson("/_test/rbac/{$permission}")->assertForbidden();
        }
    }

    /**
     * Permissions per role label, parsed from docs/rbac.md.
     *
     * @return array<string, list<string>>
     */
    private static function documentedPermissions(): array
    {
        $document = (string) file_get_contents(base_path('docs/rbac.md'));
        $permissions = [];

        $crud = self::table($document, 'Matriks CRUD');
        $modules = array_map('strtolower', array_slice($crud[0], 1));

        foreach (array_slice($crud, 1) as $row) {
            $role = $row[0];
            $permissions[$role] = [];

            foreach (array_slice($row, 1) as $index => $cell) {
                $letters = preg_replace('/[^LBUH]/u', '', $cell);

                // Footnote ¹: delete is allowed for Billing master data only,
                // which the Billing module enforces. The role holds billing.delete.
                if (str_contains($cell, '¹') && ! str_contains((string) $letters, 'H')) {
                    $letters .= 'H';
                }

                foreach (str_split((string) $letters) as $letter) {
                    if ($letter !== '') {
                        $permissions[$role][] = $modules[$index].'.'.self::ACTIONS[$letter];
                    }
                }
            }
        }

        $special = self::table($document, 'Izin khusus');
        $columns = array_slice($special[0], 1);

        foreach (array_slice($special, 1) as $row) {
            foreach (array_slice($row, 1) as $index => $cell) {
                if ($cell === '✓') {
                    $permissions[$row[0]][] = self::SPECIAL_COLUMNS[$columns[$index]];
                }
            }
        }

        foreach (array_slice(self::table($document, 'Izin khusus tambahan'), 1) as $row) {
            $permission = trim($row[0], '`');
            $roles = preg_replace('/\([^)]*\)/u', '', $row[3]);

            foreach (array_map('trim', explode(',', (string) $roles)) as $role) {
                $permissions[$role][] = $permission;
            }
        }

        return $permissions;
    }

    /**
     * "CRUD: customer.view, ... dan pola yang sama untuk 9 modul" in the
     * Nama permission section: every module has all four CRUD permissions,
     * even when no role holds one of them initially.
     *
     * @return list<string>
     */
    private static function documentedModuleCrudPermissions(): array
    {
        $document = (string) file_get_contents(base_path('docs/rbac.md'));
        $modules = array_map('strtolower', array_slice(self::table($document, 'Matriks CRUD')[0], 1));
        $names = [];

        foreach ($modules as $module) {
            foreach (self::ACTIONS as $action) {
                $names[] = "{$module}.{$action}";
            }
        }

        return $names;
    }

    /**
     * Cells of the first table under "## {heading}".
     *
     * @return list<list<string>>
     */
    private static function table(string $document, string $heading): array
    {
        if (! preg_match('/^## '.preg_quote($heading, '/').'\n(.*?)(?=^## |\z)/msu', $document, $section)) {
            throw new RuntimeException("Bagian \"{$heading}\" tidak ditemukan di docs/rbac.md.");
        }

        $rows = [];

        foreach (explode("\n", $section[1]) as $line) {
            if (! str_starts_with($line, '|')) {
                if ($rows !== []) {
                    break;
                }

                continue;
            }

            if (preg_match('/^\|[\s\-|]+\|$/', $line)) {
                continue;
            }

            $rows[] = array_map('trim', explode('|', trim($line, '|')));
        }

        return $rows;
    }
}
