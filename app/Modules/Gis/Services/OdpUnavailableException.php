<?php

namespace App\Modules\Gis\Services;

use RuntimeException;

/**
 * The chosen ODP is full, out of the search radius, or not found.
 */
class OdpUnavailableException extends RuntimeException {}
