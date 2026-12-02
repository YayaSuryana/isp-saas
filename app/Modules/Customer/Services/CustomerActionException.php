<?php

namespace App\Modules\Customer\Services;

use DomainException;

/**
 * An action the current state does not allow (e.g. deleting a customer
 * with running services). The message is shown to the user.
 */
class CustomerActionException extends DomainException {}
