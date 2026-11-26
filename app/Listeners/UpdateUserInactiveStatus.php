<?php

namespace App\Listeners;

use App\Events\UserLoggedOut;

class UpdateUserInactiveStatus
{
    public function handle(UserLoggedOut $event): void
    {
        $event->user->update(['is_online' => false]);
        $event->user->student?->update(['is_online' => false]);
        $event->user->teacher?->update(['is_online' => false]);
    }
}
