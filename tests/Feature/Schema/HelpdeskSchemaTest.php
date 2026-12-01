<?php

namespace Tests\Feature\Schema;

use App\Modules\Helpdesk\Models\Gamas;
use App\Modules\Helpdesk\Models\NotificationLog;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketCategory;
use App\Modules\Helpdesk\Models\TicketReply;

class HelpdeskSchemaTest extends SchemaTestCase
{
    public function test_helpdesk_tables_exist(): void
    {
        $this->assertTablesExist(['ticket_categories', 'tickets', 'ticket_replies', 'gamas', 'notification_logs']);
    }

    public function test_helpdesk_factories_create_rows(): void
    {
        $this->assertFactoriesCreateRows([
            TicketCategory::class, Ticket::class, TicketReply::class, Gamas::class, NotificationLog::class,
        ]);
    }

    public function test_ticket_can_exist_without_assignee(): void
    {
        $this->assertModelExists(Ticket::factory()->create(['assigned_to' => null]));
    }
}
