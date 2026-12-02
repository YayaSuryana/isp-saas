<?php

/*
 * Driver for each external integration (decision INT-D, docs/integrasi.md).
 * Every environment defaults to "fake". Real drivers so far: acs "genieacs".
 * A name the module does not know fails at resolution.
 */

return [
    'router' => ['driver' => env('INTEGRATION_ROUTER_DRIVER', 'fake')],
    /*
     * GenieACS NBI (Driver GenieACS). Parameter paths per vendor are in
     * config/acs-parameters.php. Times in seconds unless named otherwise.
     */
    'acs' => [
        'driver' => env('INTEGRATION_ACS_DRIVER', 'fake'),
        'genieacs' => [
            'url' => env('GENIEACS_NBI_URL', 'http://genieacs:7557'),
            'connect_timeout' => (int) env('GENIEACS_CONNECT_TIMEOUT', 3),
            'timeout' => (int) env('GENIEACS_TIMEOUT', 20),
            // How long GenieACS waits for the device to finish a task before answering 202 (queued).
            'task_timeout_ms' => (int) env('GENIEACS_TASK_TIMEOUT_MS', 10000),
            // Retries for reads only; tasks are never resent (a reboot sent twice reboots twice).
            'read_retries' => (int) env('GENIEACS_READ_RETRIES', 2),
            'retry_delay_ms' => (int) env('GENIEACS_RETRY_DELAY_MS', 300),
            // Online when the last inform is newer than this (ACS-D: 2x periodic inform of 5 minutes).
            'online_within_minutes' => (int) env('GENIEACS_ONLINE_WITHIN_MINUTES', 10),
        ],
    ],
    'message' => ['driver' => env('INTEGRATION_MESSAGE_DRIVER', 'fake')],
    'payment' => ['driver' => env('INTEGRATION_PAYMENT_DRIVER', 'fake')],
];
