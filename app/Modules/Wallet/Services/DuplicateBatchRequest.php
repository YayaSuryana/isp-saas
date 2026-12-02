<?php

namespace App\Modules\Wallet\Services;

use RuntimeException;

/**
 * Internal signal of VoucherBatchService: the same request was committed
 * by another process while this one waited for the wallet lock.
 *
 * @internal
 */
final class DuplicateBatchRequest extends RuntimeException {}
