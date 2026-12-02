<?php

namespace Tests\Feature\Integrations\Fake;

use App\Modules\Helpdesk\Integrations\FakeMessageDriver;
use App\Modules\Helpdesk\Integrations\MessageDriver;
use Tests\Feature\Integrations\Contracts\MessageDriverContract;

class FakeMessageDriverContractTest extends MessageDriverContract
{
    private FakeMessageDriver $fake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fake = app(MessageDriver::class);
        $this->fake->rejectRecipient('6281299999999');
    }

    protected function driver(): MessageDriver
    {
        return $this->fake;
    }

    protected function whatsAppRecipient(): string
    {
        return '0812-3456-7890';
    }

    protected function emailRecipient(): string
    {
        return 'pelanggan@mail.test';
    }

    protected function refusedWhatsAppRecipient(): string
    {
        return '081299999999';
    }
}
