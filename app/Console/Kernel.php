<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    // protected $commands = [
        // Commands\SendFeatureNotifications::class,
		// \App\Console\Commands\SendNotification::class,
        // Commands\SendUserNotification::class,
        // Commands\SendAllNotification::class,
        // Commands\SendNeighborhoodNotification::class,
        // Commands\SendModuleNotification::class,
    // ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Schedule the registration reminder (existing)
        $schedule->command('reminder:push')->everyMinute();

        // Schedule the new feature notification for verified users
        // Runs once every day at 10 AM (remove the comment when ready)
        // $schedule->command('notify:features')
            // ->dailyAt('10:00')
            // ->timezone('Asia/Kolkata')
            // ->withoutOverlapping()
            // ->appendOutputTo(storage_path('logs/feature-notifications.log'));
			
		// Process scheduled notifications every minute
		$schedule->command('notifications:process-scheduled')->everyMinute();
		
		// Existing reminder command
		$schedule->command('reminder:verified-users')->dailyAt('10:00');
        
        // For testing, you can use everyMinute, but remove this in production
        // $schedule->command('notify:features')->everyMinute();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}