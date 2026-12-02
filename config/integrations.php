<?php

/*
 * Driver for each external integration (decision INT-D, docs/integrasi.md).
 * Only "fake" exists until the real drivers are built; every environment
 * defaults to it. A name the module does not know fails at resolution.
 */

return [
    'router' => ['driver' => env('INTEGRATION_ROUTER_DRIVER', 'fake')],
    'acs' => ['driver' => env('INTEGRATION_ACS_DRIVER', 'fake')],
    'message' => ['driver' => env('INTEGRATION_MESSAGE_DRIVER', 'fake')],
    'payment' => ['driver' => env('INTEGRATION_PAYMENT_DRIVER', 'fake')],
];
