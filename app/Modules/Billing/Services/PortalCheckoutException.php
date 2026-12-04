<?php

namespace App\Modules\Billing\Services;

use RuntimeException;

/**
 * The portal could not start a payment. The message is for the customer.
 */
class PortalCheckoutException extends RuntimeException {}
