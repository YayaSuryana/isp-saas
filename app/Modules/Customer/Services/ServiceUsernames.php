<?php

namespace App\Modules\Customer\Services;

use Illuminate\Support\Facades\DB;

/**
 * Usernames of internet services, for modules that hand out RADIUS
 * usernames of their own (vouchers, decision Q2). RADIUS usernames are
 * unique across all tenants (docs/schema.md decision 6), so the check is
 * global and reads the table without the tenant scope; it returns only
 * the names asked about, never other tenants' data.
 */
class ServiceUsernames
{
    /**
     * @param  list<string>  $usernames
     * @return list<string> the ones already used by an internet service
     */
    public function taken(array $usernames): array
    {
        if ($usernames === []) {
            return [];
        }

        return DB::table('internet_services')->whereIn('username', $usernames)->pluck('username')->all();
    }
}
