<?php

namespace App\Modules\Customer\Services;

use Illuminate\Support\Facades\DB;

/**
 * Customer status follows its internet services (decision CUS-A):
 * active when any service is active; isolated when none is active but one
 * is isolated; terminated when every service is terminated; pending
 * otherwise, including a customer without services yet (not installed).
 */
class CustomerStatusResolver
{
    /**
     * @param  list<CustomerStatus>  $serviceStatuses
     */
    public static function derive(array $serviceStatuses): CustomerStatus
    {
        return match (true) {
            in_array(CustomerStatus::Active, $serviceStatuses, true) => CustomerStatus::Active,
            in_array(CustomerStatus::Isolated, $serviceStatuses, true) => CustomerStatus::Isolated,
            $serviceStatuses !== [] && array_unique(array_map(fn (CustomerStatus $status) => $status->value, $serviceStatuses)) === [CustomerStatus::Terminated->value] => CustomerStatus::Terminated,
            default => CustomerStatus::Pending,
        };
    }

    /**
     * Called from InternetService model events, also when no tenant is
     * active (seeders, factories), so it works on the module's own tables by
     * id instead of through the tenant-scoped models.
     */
    public function refresh(int $customerId): void
    {
        $statuses = DB::table('internet_services')->where('customer_id', $customerId)->pluck('status')
            ->map(fn (string $status) => CustomerStatus::from($status))->all();

        DB::table('customers')->where('id', $customerId)->update(['status' => self::derive($statuses)->value, 'updated_at' => now()]);
    }
}
