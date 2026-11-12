<?php

namespace App\Listeners;

use App\Events\UserLoggedIn;

class UpdateUserActiveStatus
{
    public function handle(UserLoggedIn $event): void
    {
        $event->user->update(['is_active' => true]);
    }
}
