<?php

namespace App\Shared\Integrations;

/**
 * The external system answered and refused: wrong credentials, unknown
 * device, invalid recipient, bad signature. Retrying the same call fails again.
 */
class RejectedException extends IntegrationException {}
