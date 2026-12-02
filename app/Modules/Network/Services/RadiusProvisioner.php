<?php

namespace App\Modules\Network\Services;

use App\Modules\Core\Services\TenantDirectory;
use App\Modules\Core\Services\TenantSettings;
use App\Modules\Customer\Services\CustomerStatus;
use App\Modules\Customer\Services\InternetServiceDirectory;
use App\Modules\Customer\Services\InternetServiceRecord;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use App\Modules\Wallet\Services\VoucherDirectory;
use App\Modules\Wallet\Services\VoucherRecord;
use App\Modules\Wallet\Services\VoucherStatus;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Writes the FreeRADIUS tables from internet services, vouchers, and
 * routers (S3.4, docs/schema.md FreeRADIUS). FreeRADIUS reads them with its
 * default queries, which look groups up by name only, so every group name
 * starts with "t{tenant}-".
 *
 * | Source                 | radcheck            | radreply                          | group                     |
 * |------------------------|---------------------|-----------------------------------|---------------------------|
 * | service active         | Cleartext-Password  | Framed-IP-Address, Rate-Limit     | t{t}-ppp-{routerProfile}  |
 * | service isolated       | same                | same                              | t{t}-isolir               |
 * | service pending/terminated, voucher expired | removed: login rejected |      |                           |
 * | voucher unused/used    | Cleartext-Password  | –                                 | t{t}-hs-{hotspotProfile}  |
 *
 * Idempotent: each sync replaces the rows of one username or one group in
 * a transaction, under an advisory lock on that name.
 */
class RadiusProvisioner
{
    public const ISOLATION_PROFILE_SETTING = 'isolir_profile';

    public const ISOLATION_RATE_LIMIT_SETTING = 'isolir_rate_limit';

    public const DEFAULT_ISOLATION_PROFILE = 'isolir';

    public const DEFAULT_ISOLATION_RATE_LIMIT = '256k/256k';

    public function __construct(
        private InternetServiceDirectory $services,
        private VoucherDirectory $vouchers,
        private TenantSettings $settings,
        private TenantContext $tenantContext,
        private TenantDirectory $tenants,
    ) {}

    public static function pppGroup(int $tenantId, int $routerProfileId): string
    {
        return "t{$tenantId}-ppp-{$routerProfileId}";
    }

    public static function hotspotGroup(int $tenantId, int $hotspotProfileId): string
    {
        return "t{$tenantId}-hs-{$hotspotProfileId}";
    }

    public static function isolationGroup(int $tenantId): string
    {
        return "t{$tenantId}-isolir";
    }

    /**
     * Runs in the service's tenant.
     */
    public function syncService(InternetServiceRecord $service): void
    {
        if (! in_array($service->status, [CustomerStatus::Active, CustomerStatus::Isolated], true)) {
            $this->removeUser($service->username);

            return;
        }

        $profile = RouterProfile::query()->find($service->routerProfileId);

        $group = $service->status === CustomerStatus::Isolated
            ? $this->ensureIsolationGroup($service->tenantId)
            : $this->ensurePppGroup($service->tenantId, $service->routerProfileId, $profile?->name);

        $replies = array_filter([
            'Framed-IP-Address' => $service->staticIp,
            'Mikrotik-Rate-Limit' => $profile?->rate_limit,
        ], fn (?string $value): bool => $value !== null && $value !== '');

        $this->writeUser($service->tenantId, $service->username, $service->password, $replies, $group);
    }

    /**
     * Runs in the voucher's tenant.
     */
    public function syncVoucher(VoucherRecord $voucher): void
    {
        if ($voucher->status === VoucherStatus::Expired) {
            $this->removeUser($voucher->username);

            return;
        }

        $group = self::hotspotGroup($voucher->tenantId, $voucher->hotspotProfileId);
        $this->writeGroup($voucher->tenantId, $group,
            replies: array_filter(['Mikrotik-Group' => $voucher->hotspotProfileName, 'Mikrotik-Rate-Limit' => $voucher->rateLimit], fn (?string $value): bool => $value !== null && $value !== ''),
            checks: ['Simultaneous-Use' => (string) max(1, $voucher->sharedUsers)],
        );

        $this->writeUser($voucher->tenantId, $voucher->username, $voucher->password, [], $group);
    }

    /**
     * Removes every per-user row, so FreeRADIUS rejects the next login.
     */
    public function removeUser(string $username): void
    {
        DB::transaction(function () use ($username): void {
            $this->lock('user:'.$username);

            foreach (['radcheck', 'radreply', 'radusergroup'] as $table) {
                DB::table($table)->where('username', $username)->delete();
            }
        });
    }

    /**
     * @param  list<string>  $usernames
     */
    public function removeUsers(array $usernames): void
    {
        foreach ($usernames as $username) {
            $this->removeUser($username);
        }
    }

    /**
     * Registers the router as a RADIUS client in nas (nasname = router IP).
     * The secret is created once and kept. FreeRADIUS reads nas at start,
     * so it needs a restart after a new router (docs/schema.md).
     */
    public function syncRouter(Router $router): void
    {
        if ($router->trashed()) {
            DB::table('nas')->where('router_id', $router->id)->delete();

            return;
        }

        $values = [
            'tenant_id' => $router->tenant_id,
            'nasname' => $router->ip_address,
            'shortname' => Str::limit($router->name, 32, ''),
            'type' => 'other',
            'description' => "Router {$router->name}",
        ];

        if (DB::table('nas')->where('router_id', $router->id)->exists()) {
            DB::table('nas')->where('router_id', $router->id)->update($values);

            return;
        }

        DB::table('nas')->insert([...$values, 'router_id' => $router->id, 'secret' => Str::random(32)]);
    }

    /**
     * Full sync of one tenant or all tenants (radius:sync).
     *
     * @return array{routers: int, services: int, vouchers: int}
     */
    public function syncTenants(?int $tenantId = null): array
    {
        $counts = ['routers' => 0, 'services' => 0, 'vouchers' => 0];

        foreach ($tenantId === null ? $this->tenants->ids() : [$tenantId] as $id) {
            $this->tenantContext->run($id, function () use (&$counts): void {
                foreach (Router::withTrashed()->orderBy('id')->cursor() as $router) {
                    $this->syncRouter($router);
                    $counts['routers']++;
                }

                foreach ($this->services->all() as $service) {
                    $this->syncService($service);
                    $counts['services']++;
                }

                foreach ($this->vouchers->all() as $voucher) {
                    $this->syncVoucher($voucher);
                    $counts['vouchers']++;
                }
            });
        }

        return $counts;
    }

    private function ensurePppGroup(int $tenantId, int $routerProfileId, ?string $profileName): string
    {
        $group = self::pppGroup($tenantId, $routerProfileId);
        $this->writeGroup($tenantId, $group, replies: $profileName === null ? [] : ['Mikrotik-Group' => $profileName]);

        return $group;
    }

    /**
     * Isolation profile and limit from the tenant's settings (group network),
     * decision ISO-A. The group's := replies override the user's rate limit.
     */
    private function ensureIsolationGroup(int $tenantId): string
    {
        $group = self::isolationGroup($tenantId);

        $this->writeGroup($tenantId, $group, replies: [
            'Mikrotik-Group' => $this->settings->get($tenantId, 'network', self::ISOLATION_PROFILE_SETTING, self::DEFAULT_ISOLATION_PROFILE),
            'Mikrotik-Rate-Limit' => $this->settings->get($tenantId, 'network', self::ISOLATION_RATE_LIMIT_SETTING, self::DEFAULT_ISOLATION_RATE_LIMIT),
        ]);

        return $group;
    }

    /**
     * @param  array<string, string>  $replies
     */
    private function writeUser(int $tenantId, string $username, string $password, array $replies, string $group): void
    {
        DB::transaction(function () use ($tenantId, $username, $password, $replies, $group): void {
            $this->lock('user:'.$username);

            foreach (['radcheck', 'radreply', 'radusergroup'] as $table) {
                DB::table($table)->where('username', $username)->delete();
            }

            DB::table('radcheck')->insert(['tenant_id' => $tenantId, 'username' => $username, 'attribute' => 'Cleartext-Password', 'op' => ':=', 'value' => $password]);

            if ($replies !== []) {
                DB::table('radreply')->insert($this->attributeRows($tenantId, 'username', $username, $replies));
            }

            DB::table('radusergroup')->insert(['tenant_id' => $tenantId, 'username' => $username, 'groupname' => $group, 'priority' => 1]);
        });
    }

    /**
     * @param  array<string, string>  $replies
     * @param  array<string, string>  $checks
     */
    private function writeGroup(int $tenantId, string $group, array $replies = [], array $checks = []): void
    {
        DB::transaction(function () use ($tenantId, $group, $replies, $checks): void {
            $this->lock('group:'.$group);

            DB::table('radgroupreply')->where('groupname', $group)->delete();
            DB::table('radgroupcheck')->where('groupname', $group)->delete();

            if ($replies !== []) {
                DB::table('radgroupreply')->insert($this->attributeRows($tenantId, 'groupname', $group, $replies));
            }

            if ($checks !== []) {
                DB::table('radgroupcheck')->insert($this->attributeRows($tenantId, 'groupname', $group, $checks));
            }
        });
    }

    /**
     * @param  array<string, string>  $attributes
     * @return list<array<string, mixed>>
     */
    private function attributeRows(int $tenantId, string $keyColumn, string $key, array $attributes): array
    {
        $rows = [];

        foreach ($attributes as $attribute => $value) {
            $rows[] = ['tenant_id' => $tenantId, $keyColumn => $key, 'attribute' => $attribute, 'op' => ':=', 'value' => $value];
        }

        return $rows;
    }

    /**
     * Serialises writers of the same username or group until commit.
     */
    private function lock(string $name): void
    {
        DB::select('select pg_advisory_xact_lock(hashtext(?))', [$name]);
    }
}
