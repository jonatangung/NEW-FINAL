<?php

namespace App\Listeners;

use App\Events\UserLoggedOut;

class UpdateUserInactiveStatus
{
    public function handle(UserLoggedOut $event): void
    {
        $event->user->update(['is_active' => false]);
    }
}
