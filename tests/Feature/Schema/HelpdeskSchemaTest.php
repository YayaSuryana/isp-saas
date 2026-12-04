<?php

namespace Tests\Feature\Schema;

use App\Modules\Helpdesk\Models\Gamas;
use App\Modules\Helpdesk\Models\NotificationLog;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketAttachment;
use App\Modules\Helpdesk\Models\TicketCategory;
use App\Modules\Helpdesk\Models\TicketReply;
use Illuminate\Database\UniqueConstraintViolationException;

class HelpdeskSchemaTest extends SchemaTestCase
{
    public function test_helpdesk_tables_exist(): void
    {
        $this->assertTablesExist(['ticket_categories', 'tickets', 'ticket_replies', 'ticket_attachments', 'gamas', 'notification_logs']);
    }

    public function test_helpdesk_factories_create_rows(): void
    {
        $this->assertFactoriesCreateRows([
            TicketCategory::class, Ticket::class, TicketReply::class, TicketAttachment::class, Gamas::class, NotificationLog::class,
        ]);
    }

    public function test_ticket_can_exist_without_assignee(): void
    {
        $this->assertModelExists(Ticket::factory()->create(['assigned_to' => null]));
    }

    public function test_a_submission_key_is_unique_per_tenant(): void
    {
        $reply = TicketReply::factory()->create(['submission_key' => '0b6f3f0e-2c1d-4d1f-9a55-8d7f3c1e2a10']);

        $this->assertModelExists(TicketReply::factory()->create(['submission_key' => $reply->submission_key]), 'Tenant lain boleh memakai kunci yang sama.');

        $this->expectException(UniqueConstraintViolationException::class);
        TicketReply::factory()->create(['tenant_id' => $reply->tenant_id, 'ticket_id' => $reply->ticket_id, 'user_id' => $reply->user_id, 'submission_key' => $reply->submission_key]);
    }
}
