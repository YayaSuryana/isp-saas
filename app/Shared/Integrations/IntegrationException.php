<?php

namespace App\Shared\Integrations;

use RuntimeException;

/**
 * Base of every failure from an external system (docs/integrasi.md).
 * Real drivers translate their library errors into one of the subclasses,
 * so callers handle the same three cases whatever the driver.
 */
class IntegrationException extends RuntimeException {}
