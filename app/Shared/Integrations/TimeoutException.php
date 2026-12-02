<?php

namespace App\Shared\Integrations;

/**
 * The external system did not answer in time. The operation may or may not
 * have taken effect; retry only operations the contract marks idempotent.
 */
class TimeoutException extends IntegrationException {}
