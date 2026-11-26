<?php

namespace App\Listeners;

use App\Events\UserLoggedIn;

class UpdateUserActiveStatus
{
    public function handle(UserLoggedIn $event): void
    {
        $event->user->update(['is_online' => true]);
        $event->user->student?->update(['is_online' => true]);
        $event->user->teacher?->update(['is_online' => true]);
    }
}
