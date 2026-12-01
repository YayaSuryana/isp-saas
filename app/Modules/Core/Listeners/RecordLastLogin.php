<?php

namespace App\Modules\Core\Listeners;

use App\Modules\Core\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Request;

class RecordLastLogin
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => Request::ip(),
        ])->saveQuietly();
    }
}
