<?php

namespace App\Shared\Integrations;

/**
 * The external system could not be reached (network, DNS, refused port).
 * Safe to retry later.
 */
class ConnectionFailedException extends IntegrationException {}
