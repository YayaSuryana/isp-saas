<?php

namespace App\Modules\Customer\Services;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Customer\Models\CustomerAccount;
use App\Modules\Helpdesk\Services\NotificationSender;
use App\Shared\Integrations\IntegrationException;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * "Lupa kata sandi" of the portal, also the first activation (decision
 * PRT-C). The link goes to the customer's email, or WhatsApp when there is
 * no email. One live token per account, stored hashed, valid 60 minutes;
 * a new request within a minute sends nothing. notification_logs keeps the
 * message without the link.
 */
class PortalPasswordReset
{
    public const EXPIRES_MINUTES = 60;

    public const THROTTLE_SECONDS = 60;

    public const RESET = 'portal_password_reset';

    public function __construct(
        private PortalAccounts $accounts,
        private NotificationSender $sender,
        private TenantContext $tenantContext,
        private AuditTrail $auditTrail,
    ) {}

    /**
     * Sends a link to every matching account. Says nothing about whether
     * one matched; the caller shows the same message either way.
     */
    public function request(string $identifier): void
    {
        foreach ($this->accounts->forReset($identifier) as $account) {
            $this->tenantContext->run($account->tenant_id, fn () => $this->sendLink($account));
        }
    }

    /**
     * Whether the link is still usable, for showing the form.
     */
    public function isValid(int $accountId, #[SensitiveParameter] string $token): bool
    {
        $row = DB::table('customer_password_reset_tokens')->where('customer_account_id', $accountId)->first();

        return $row !== null
            && now()->subMinutes(self::EXPIRES_MINUTES)->lt($row->created_at)
            && Hash::check($token, $row->token);
    }

    /**
     * @return bool false when the link is wrong or expired
     */
    public function reset(int $accountId, #[SensitiveParameter] string $token, #[SensitiveParameter] string $password): bool
    {
        if (! $this->isValid($accountId, $token)) {
            return false;
        }

        $tenantId = (int) DB::table('customer_password_reset_tokens')->where('customer_account_id', $accountId)->value('tenant_id');

        return $this->tenantContext->run($tenantId, function () use ($accountId, $password): bool {
            $account = CustomerAccount::query()->findOrFail($accountId);

            DB::transaction(function () use ($account, $password): void {
                $account->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                DB::table('customer_password_reset_tokens')->where('customer_account_id', $account->id)->delete();
                $this->auditTrail->action($account, self::RESET, ['via' => 'portal', 'customer_id' => $account->customer_id]);
            });

            return true;
        });
    }

    private function sendLink(CustomerAccount $account): void
    {
        $existing = DB::table('customer_password_reset_tokens')->where('customer_account_id', $account->id)->value('created_at');

        if ($existing !== null && now()->subSeconds(self::THROTTLE_SECONDS)->lt($existing)) {
            return;
        }

        $customer = $account->customer;

        if (blank($customer->email) && blank($customer->phone)) {
            return;
        }

        $token = Str::random(64);
        DB::table('customer_password_reset_tokens')->upsert(
            [['customer_account_id' => $account->id, 'tenant_id' => $account->tenant_id, 'token' => Hash::make($token), 'created_at' => now()]],
            ['customer_account_id'],
            ['token', 'created_at'],
        );

        $link = route('portal.password.reset', ['account' => $account->id, 'token' => $token]);
        $intro = "Halo {$customer->name}, gunakan tautan berikut untuk mengatur kata sandi portal pelanggan Anda. Berlaku ".self::EXPIRES_MINUTES.' menit.';
        $ignore = 'Abaikan pesan ini bila Anda tidak memintanya.';
        $key = 'portal-reset:'.$account->id.':'.now()->format('YmdHis');

        try {
            if (filled($customer->email)) {
                $this->sender->sendEmail($account->tenant_id, $key, self::RESET, $customer->email, 'Atur kata sandi portal pelanggan', "{$intro}\n\n{$link}\n\n{$ignore}", $customer->id, "{$intro}\n\n[tautan disembunyikan]\n\n{$ignore}");
            } else {
                $this->sender->sendWhatsApp($account->tenant_id, $key, self::RESET, $customer->phone, "{$intro}\n{$link}\n{$ignore}", $customer->id, loggedBody: "{$intro}\n[tautan disembunyikan]\n{$ignore}");
            }
        } catch (IntegrationException|\InvalidArgumentException $exception) {
            Log::warning('Tautan reset kata sandi portal gagal dikirim.', ['customer_account_id' => $account->id, 'error' => $exception->getMessage()]);
        }
    }
}
