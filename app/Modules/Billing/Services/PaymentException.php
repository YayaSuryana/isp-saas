<?php

namespace App\Modules\Billing\Services;

use RuntimeException;

/**
 * A payment that cannot be recorded; the message is shown to the operator.
 */
class PaymentException extends RuntimeException {}
