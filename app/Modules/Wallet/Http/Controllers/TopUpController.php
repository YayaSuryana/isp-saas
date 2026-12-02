<?php

namespace App\Modules\Wallet\Http\Controllers;

use App\Modules\Wallet\Http\Requests\TopUpRequest;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Http\RedirectResponse;

/**
 * Records a top-up through WalletService::credit (docs/rbac.md: officers
 * with wallet.topup).
 */
class TopUpController
{
    public function __invoke(TopUpRequest $request, ResellerWallet $wallet, WalletService $wallets): RedirectResponse
    {
        $result = $wallets->credit(
            $wallet->id,
            $request->validated('amount'),
            'topup:'.$request->validated('token'),
            $request->description(),
            createdBy: $request->user()->getAuthIdentifier(),
        );

        $message = $result->replayed
            ? "Top-up {$result->code} sudah tercatat sebelumnya; tidak dicatat dua kali."
            : 'Top-up Rp'.number_format((float) $result->amount, 0, ',', '.')." untuk {$wallet->code} tercatat ({$result->code}).";

        return redirect()->route('billing.wallet.index', ['wallet' => $wallet->id])->with('status', $message);
    }
}
