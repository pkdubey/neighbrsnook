<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\NotificationService;

class NotifyNeighborhood extends Command
{
    protected $signature = 'notify:neighborhood {neighborhoodId} {title} {body} {--module=} {--data=}';
    protected $description = 'Send notification to users in a neighborhood';

    public function handle()
    {
        $neighborhoodId = $this->argument('neighborhoodId');
        $title = $this->argument('title');
        $body = $this->argument('body');
        $module = $this->option('module');
        $data = $this->option('data');
        
        // Parse data if provided as JSON string
        $dataArray = [];
        if ($data) {
            $dataArray = json_decode($data, true) ?? [];
        }
        
        $service = new NotificationService();
        $result = $service->sendToNeighborhood($neighborhoodId, $title, $body, $module, $dataArray);
        
        $this->info("🏘️ Notification sent to neighborhood {$neighborhoodId}. Successful: {$result['sent']}, Failed: {$result['failed']}");
        
        return 0;
    }
}