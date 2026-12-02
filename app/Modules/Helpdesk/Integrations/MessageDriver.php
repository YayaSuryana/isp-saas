<?php

namespace App\Modules\Helpdesk\Integrations;

use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\RejectedException;
use App\Shared\Integrations\TimeoutException;

/**
 * WhatsApp (official API) and email (KAK Modul 7). Contract in
 * docs/integrasi.md, checked by MessageDriverContract.
 *
 * send() hands one message to the provider and returns its receipt;
 * delivery is reported later by the provider. Batching and delays for GAMAS
 * broadcasts are the queue's job, not the driver's (docs/scope.md).
 */
interface MessageDriver
{
    /**
     * @throws RejectedException when the provider refuses the recipient
     * @throws ConnectionFailedException|TimeoutException
     */
    public function send(OutgoingMessage $message): MessageReceipt;
}
