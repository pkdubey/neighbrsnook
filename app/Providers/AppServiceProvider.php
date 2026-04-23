<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use App\Console\Commands\SendRegistrationReminder;
use App\Console\Commands\PushReminder;
use App\Console\Commands\UserDeactivationCheck;
use App\Console\Commands\UserDeletionCheck;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->app->booted(function () {
            $schedule = app(Schedule::class);
            $schedule->command(SendRegistrationReminder::class)->everyMinute(); // ya daily(), hourly() jo tu chahe
            $schedule->command(PushReminder::class)->everyMinute();
            $schedule->command(UserDeactivationCheck::class)->everyMinute();
            $schedule->command(UserDeletionCheck::class)->everyMinute();
        });
    }
}
