<?php

namespace App\Modules\Helpdesk\Integrations;

/**
 * Values of notification_logs.channel.
 */
enum MessageChannel: string
{
    case WhatsApp = 'whatsapp';
    case Email = 'email';
}
