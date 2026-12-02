<?php

namespace App\Modules\Wallet\Http\Controllers;

use App\Modules\Core\Services\TenantSettings;
use App\Modules\Core\Services\UserDirectory;
use App\Modules\Wallet\Models\HotspotProfile;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Models\VoucherBatch;
use App\Modules\Wallet\Models\WalletTransaction;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Billing → Manajemen Deposit (S3.7, docs/ui/admin-wallet.png): summary
 * cards, agent list, and the ledger of the selected agent. A Reseller only
 * sees its own wallet.
 */
class DepositController
{
    public const LOW_BALANCE_SETTING = 'low_balance_threshold';

    public const DEFAULT_LOW_BALANCE = '100000';

    public function __construct(
        private UserDirectory $users,
        private TenantSettings $settings,
        private TenantContext $tenantContext,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $isReseller = $this->users->isReseller($user);
        $threshold = bcadd($this->settings->get($this->tenantContext->id(), 'wallet', self::LOW_BALANCE_SETTING, self::DEFAULT_LOW_BALANCE), '0', 2);

        $visible = ResellerWallet::query()->when($isReseller, fn ($query) => $query->where('user_id', $user->getAuthIdentifier()));
        $wallets = (clone $visible)->orderBy('code')->get();
        $owners = $this->users->profiles($wallets->pluck('user_id')->unique()->values()->all());
        $isLow = fn (ResellerWallet $wallet): bool => bccomp((string) $wallet->getRawOriginal('balance'), $threshold, 2) < 0;

        $search = trim((string) $request->query('q'));
        $filter = $request->query('filter') === 'low' ? 'low' : 'all';
        $listed = $wallets
            ->filter(fn (ResellerWallet $wallet) => $filter === 'all' || $isLow($wallet))
            ->filter(fn (ResellerWallet $wallet) => $search === '' || Str::contains(
                mb_strtolower($wallet->code.' '.($owners[$wallet->user_id]['name'] ?? '')), mb_strtolower($search),
            ))
            ->values();

        $selected = $this->selectedWallet($request, $wallets, $listed);
        abort_if($selected !== null && $request->user()->cannot('view', $selected), 403);

        $type = in_array($request->query('type'), ['credit', 'debit'], true) ? $request->query('type') : null;

        return view('wallet::deposit.index', [
            'isReseller' => $isReseller,
            'threshold' => $threshold,
            'wallets' => $wallets,
            'listed' => $listed,
            'owners' => $owners,
            'isLow' => $isLow,
            'search' => $search,
            'filter' => $filter,
            'selected' => $selected,
            'type' => $type,
            'ledger' => $selected === null ? null : WalletTransaction::query()
                ->where('wallet_id', $selected->id)
                ->when($type !== null, fn ($query) => $query->where('type', $type))
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString(),
            'batches' => $selected === null ? collect() : VoucherBatch::query()
                ->where('user_id', $selected->user_id)
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'profiles' => HotspotProfile::query()->orderBy('reseller_price')->get(),
            'stats' => $this->stats($wallets, $isLow),
        ]);
    }

    /**
     * The wallet in ?wallet=, else the first listed one.
     *
     * @param  Collection<int, ResellerWallet>  $wallets
     * @param  Collection<int, ResellerWallet>  $listed
     */
    private function selectedWallet(Request $request, Collection $wallets, Collection $listed): ?ResellerWallet
    {
        if ($request->filled('wallet')) {
            return ResellerWallet::query()->findOrFail($request->integer('wallet'));
        }

        return $listed->first() ?? $wallets->first();
    }

    /**
     * @param  Collection<int, ResellerWallet>  $wallets
     * @param  \Closure(ResellerWallet): bool  $isLow
     * @return array{balance: string, agents: int, low: int, vouchersToday: int, voucherSalesToday: string}
     */
    private function stats(Collection $wallets, \Closure $isLow): array
    {
        $walletIds = $wallets->modelKeys();
        $today = now()->startOfDay();

        return [
            'balance' => $wallets->reduce(fn (string $sum, ResellerWallet $wallet) => bcadd($sum, (string) $wallet->getRawOriginal('balance'), 2), '0.00'),
            'agents' => $wallets->count(),
            'low' => $wallets->filter($isLow)->count(),
            'vouchersToday' => (int) VoucherBatch::query()
                ->whereIn('user_id', $wallets->pluck('user_id'))
                ->where('created_at', '>=', $today)
                ->sum('qty'),
            'voucherSalesToday' => bcadd((string) DB::table('wallet_transactions')
                ->whereIn('wallet_id', $walletIds === [] ? [0] : $walletIds)
                ->where('type', 'debit')
                ->where('reference_type', (new VoucherBatch)->getMorphClass())
                ->where('created_at', '>=', $today)
                ->sum('amount'), '0', 2),
        ];
    }
}
