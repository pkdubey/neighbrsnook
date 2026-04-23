<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class OldPushReminder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:push-reminder';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send push reminder to users who completed step 1 but not step 2';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // \Log::info('⏰ Cron job chal gaya at: ' . now());

    }

}
