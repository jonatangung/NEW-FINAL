<?php

namespace App\Providers;

use App\Events\UserLoggedIn;
use App\Events\UserLoggedOut;
use App\Listeners\UpdateUserActiveStatus;
use App\Listeners\UpdateUserInactiveStatus;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Event::listen(UserLoggedIn::class, UpdateUserActiveStatus::class);
        Event::listen(UserLoggedOut::class, UpdateUserInactiveStatus::class);
    }
}
