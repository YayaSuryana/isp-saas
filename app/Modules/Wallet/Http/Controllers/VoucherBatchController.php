<?php

namespace App\Modules\Wallet\Http\Controllers;

use App\Modules\Wallet\Http\Requests\VoucherBatchRequest;
use App\Modules\Wallet\Models\HotspotProfile;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Models\Voucher;
use App\Modules\Wallet\Models\VoucherBatch;
use App\Modules\Wallet\Services\InsufficientBalanceException;
use App\Modules\Wallet\Services\VoucherBatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Voucher batches from the deposit page (S3.7): request through the queue,
 * follow the progress, then list the vouchers.
 *
 * A progress page is only shown to the session that made the request
 * (request ids are kept in the session), because the cached progress has
 * no owner.
 */
class VoucherBatchController
{
    private const SESSION_KEY = 'voucher_batch_requests';

    public function __construct(private VoucherBatchService $batches) {}

    public function store(VoucherBatchRequest $request, ResellerWallet $wallet): RedirectResponse
    {
        try {
            $requestId = $this->batches->request(
                $wallet->user_id,
                $request->integer('hotspot_profile_id'),
                $request->integer('qty'),
                $request->validated('request_id'),
            );
        } catch (InsufficientBalanceException $exception) {
            return back()->withInput()->withErrors(['qty' => $exception->getMessage()]);
        }

        $request->session()->push(self::SESSION_KEY, $requestId);

        return redirect()->route('billing.voucher-batches.progress', ['requestId' => $requestId, 'wallet' => $wallet->id]);
    }

    public function progress(Request $request, string $requestId): View
    {
        $this->ensureOwnRequest($request, $requestId);

        return view('wallet::batches.progress', [
            'requestId' => $requestId,
            'progress' => $this->batches->progress($requestId),
            'walletId' => $request->integer('wallet') ?: null,
        ]);
    }

    public function progressJson(Request $request, string $requestId): JsonResponse
    {
        $this->ensureOwnRequest($request, $requestId);
        $progress = $this->batches->progress($requestId);

        abort_if($progress === null, 404);

        return response()->json([
            ...$progress->toArray(),
            'percent' => $progress->percent(),
            'batch_url' => $progress->batchId === null ? null : route('billing.voucher-batches.show', $progress->batchId),
        ]);
    }

    public function show(VoucherBatch $batch): View
    {
        return view('wallet::batches.show', [
            'batch' => $batch,
            'profile' => HotspotProfile::query()->find($batch->hotspot_profile_id),
            'wallet' => ResellerWallet::query()->where('user_id', $batch->user_id)->first(),
            'vouchers' => Voucher::query()->where('batch_id', $batch->id)->orderBy('id')->get(),
        ]);
    }

    private function ensureOwnRequest(Request $request, string $requestId): void
    {
        abort_unless(in_array($requestId, (array) $request->session()->get(self::SESSION_KEY, []), true), 404);
    }
}
