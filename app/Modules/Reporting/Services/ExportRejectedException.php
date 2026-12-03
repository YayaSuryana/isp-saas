<?php

namespace App\Modules\Reporting\Services;

use RuntimeException;

/**
 * An export that cannot be queued; the message is shown to the user.
 */
class ExportRejectedException extends RuntimeException {}
