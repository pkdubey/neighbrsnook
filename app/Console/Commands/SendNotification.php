<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\NotificationService;
use App\Models\User;
use App\Models\City;

class SendNotification extends Command
{
	/* 
		php artisan notify:send both --neighborhood=110 --title="Explore and Organise Events" --body="Organise Events, Add Photos, Track Attendance" --module=event --data='{"type":"event","action":"event_create","image_url":"https://dev.neighbrsnook.com/storage/user_postdata/Event.jpeg","images":["https://dev.neighbrsnook.com/storage/user_postdata/Event.jpeg"]}'
	*/
    protected $signature = 'notify:send 
                            {type : Type of notification (push, inapp, both)}
                            {--user= : User ID to send to}
                            {--all : Send to all users}
                            {--neighborhood= : Neighborhood ID to send to}
                            {--city= : City ID to send to}
                            {--city-name= : City name to send to}
                            {--title= : Notification title}
                            {--body= : Notification body}
                            {--module= : Module name}
                            {--data= : Additional data as JSON}
                            {--silent : Send as silent notification}
                            {--device-type= : Device type (android, ios)}';
    
    protected $description = 'Send different types of notifications';

    public function handle()
    {
        $type = $this->argument('type');
        $title = $this->option('title');
        $body = $this->option('body');
        $module = $this->option('module');
        $data = $this->option('data') ? json_decode($this->option('data'), true) : [];
        $silent = $this->option('silent');
        $deviceType = $this->option('device-type');
        
        if (!$title || !$body) {
            $this->error('Title and body are required');
            return 1;
        }
        
        $service = new NotificationService();
        
        // Prepare options
        $options = [
            'silent' => $silent,
            'device_type' => $deviceType,
        ];
        
        // Add image URL to options if present in data
        if (isset($data['image_url'])) {
            $options['image_url'] = $data['image_url'];
        }
        
        switch ($type) {
            case 'push':
                $this->sendPushNotifications($service, $title, $body, $module, $data, $options);
                break;
                
            case 'inapp':
                $this->sendInAppNotifications($service, $title, $body, $module, $data, $options);
                break;
                
            case 'both':
                $this->sendBothNotifications($service, $title, $body, $module, $data, $options);
                break;
                
            default:
                $this->error('Invalid type. Use: push, inapp, or both');
                return 1;
        }
        
        return 0;
    }
    
    private function sendPushNotifications($service, $title, $body, $module, $data, $options)
    {
        $target = $this->determineTarget();
        
        switch ($target['type']) {
            case 'user':
                $user = User::find($target['id']);
                if ($user) {
                    $result = $service->sendPushOnly($user->id, $title, $body, $module, $data);
                    $this->info($result ? "✅ Push sent to user {$user->id}" : "❌ Failed to send push");
                }
                break;
                
            case 'neighborhood':
                $this->sendToNeighborhood($service, 'push', $title, $body, $module, $data, $target['id'], $options);
                break;
                
            case 'city':
                $this->sendToCity($service, 'push', $title, $body, $module, $data, $target['id'], $options);
                break;
                
            case 'all':
                $this->sendToAll($service, 'push', $title, $body, $module, $data, $options);
                break;
        }
    }
    
    private function sendInAppNotifications($service, $title, $body, $module, $data, $options)
    {
        $target = $this->determineTarget();
        
        switch ($target['type']) {
            case 'user':
                $result = $service->sendInAppOnly($target['id'], $title, $body, $module, $data);
                $this->info($result ? "✅ In-app notification sent" : "❌ Failed to send in-app");
                break;
                
            case 'neighborhood':
                $this->sendToNeighborhood($service, 'inapp', $title, $body, $module, $data, $target['id'], $options);
                break;
                
            case 'city':
                $this->sendToCity($service, 'inapp', $title, $body, $module, $data, $target['id'], $options);
                break;
                
            case 'all':
                $this->sendToAll($service, 'inapp', $title, $body, $module, $data, $options);
                break;
        }
    }
    
    private function sendBothNotifications($service, $title, $body, $module, $data, $options)
    {
        $target = $this->determineTarget();
        
        switch ($target['type']) {
            case 'user':
                $this->sendToUserBoth($service, $target['id'], $title, $body, $module, $data, $options);
                break;
                
            case 'neighborhood':
                $this->sendToNeighborhood($service, 'both', $title, $body, $module, $data, $target['id'], $options);
                break;
                
            case 'city':
                $this->sendToCity($service, 'both', $title, $body, $module, $data, $target['id'], $options);
                break;
                
            case 'all':
                $this->sendToAll($service, 'both', $title, $body, $module, $data, $options);
                break;
        }
    }
    
    private function determineTarget()
    {
        if ($this->option('user')) {
            return ['type' => 'user', 'id' => $this->option('user')];
        } elseif ($this->option('neighborhood')) {
            return ['type' => 'neighborhood', 'id' => $this->option('neighborhood')];
        } elseif ($this->option('city')) {
            return ['type' => 'city', 'id' => $this->option('city')];
        } elseif ($this->option('city-name')) {
            $city = City::where('name', 'like', '%' . $this->option('city-name') . '%')->first();
            if ($city) {
                return ['type' => 'city', 'id' => $city->id];
            }
            $this->error('City not found');
            return ['type' => 'all', 'id' => null];
        } elseif ($this->option('all')) {
            return ['type' => 'all', 'id' => null];
        } else {
            $this->error('No target specified. Use --user, --neighborhood, --city, --city-name, or --all');
            return ['type' => 'all', 'id' => null];
        }
    }
    
    private function sendToUserBoth($service, $userId, $title, $body, $module, $data, $options)
    {
        $user = User::find($userId);
        if (!$user) {
            $this->error("User {$userId} not found");
            return;
        }
        
        $this->info("👤 User: {$user->id} - {$user->name}");
        $this->info("📱 Token exists: " . ($user->firebase_token ? 'Yes' : 'No'));
        
        if ($user->firebase_token) {
            $this->info("   Token preview: " . substr($user->firebase_token, 0, 30) . '...');
            $this->info("   Token length: " . strlen($user->firebase_token));
        }
        
        $result = $service->sendToUserWithOptions($user, $title, $body, $module, $data, $options);
        
        if ($result) {
            $this->info("✅ Both notifications attempted");
            $this->info("   Push result: " . (isset($result['push']) ? ($result['push'] ? 'SUCCESS' : 'FAILED') : 'NOT SENT'));
            $this->info("   In-app result: " . (isset($result['in_app']) ? 'CREATED' : 'NOT CREATED'));
            
            if (isset($result['push']) && !$result['push']) {
                $this->error("   ⚠️  Push failed. Check logs for details.");
                $this->info("   Run: tail -f storage/logs/laravel.log");
            }
        } else {
            $this->error("❌ Failed to send notifications");
        }
    }
    
    private function sendToNeighborhood($service, $type, $title, $body, $module, $data, $neighborhoodId, $options)
    {
        $this->info("🏘️  Sending {$type} notifications to neighborhood: {$neighborhoodId}");
        
        if ($type === 'both') {
            $result = $service->sendToNeighborhood($neighborhoodId, $title, $body, $module, $data, $options['device_type']);
        } elseif ($type === 'push') {
            // Get users in neighborhood and send push only
            $users = User::where('verified', 1)
                ->where('neighborhood_id', $neighborhoodId)
                ->whereNotNull('firebase_token')
                ->get();
            
            $sentCount = 0;
            $failedCount = 0;
            
            foreach ($users as $user) {
                $result = $service->sendPushOnly($user->id, $title, $body, $module, $data);
                $result ? $sentCount++ : $failedCount++;
            }
            
            $result = ['sent' => $sentCount, 'failed' => $failedCount];
        } else { // inapp
            // Get users in neighborhood and send in-app only
            $users = User::where('verified', 1)
                ->where('neighborhood_id', $neighborhoodId)
                ->get();
            
            $sentCount = 0;
            $failedCount = 0;
            
            foreach ($users as $user) {
                $result = $service->sendInAppOnly($user->id, $title, $body, $module, $data);
                $result ? $sentCount++ : $failedCount++;
            }
            
            $result = ['sent' => $sentCount, 'failed' => $failedCount];
        }
        
        if ($result) {
            $this->info("✅ {$type} notifications attempted for neighborhood {$neighborhoodId}");
            if (isset($result['sent'])) {
                $this->info("📊 Results: {$result['sent']} sent, {$result['failed']} failed");
            }
        } else {
            $this->error("❌ Failed to send notifications to neighborhood");
        }
    }
    
    private function sendToCity($service, $type, $title, $body, $module, $data, $cityId, $options)
    {
        $this->info("🏙️  Sending {$type} notifications to city: {$cityId}");
        
        if ($type === 'both') {
            $result = $service->sendByCity($cityId, $title, $body, $module, $data, $options['device_type']);
        } elseif ($type === 'push') {
            // Get users in city and send push only
            $users = User::where('verified', 1)
                ->where('city_id', $cityId)
                ->whereNotNull('firebase_token')
                ->get();
            
            $sentCount = 0;
            $failedCount = 0;
            
            foreach ($users as $user) {
                $result = $service->sendPushOnly($user->id, $title, $body, $module, $data);
                $result ? $sentCount++ : $failedCount++;
            }
            
            $result = ['sent' => $sentCount, 'failed' => $failedCount];
        } else { // inapp
            // Get users in city and send in-app only
            $users = User::where('verified', 1)
                ->where('city_id', $cityId)
                ->get();
            
            $sentCount = 0;
            $failedCount = 0;
            
            foreach ($users as $user) {
                $result = $service->sendInAppOnly($user->id, $title, $body, $module, $data);
                $result ? $sentCount++ : $failedCount++;
            }
            
            $result = ['sent' => $sentCount, 'failed' => $failedCount];
        }
        
        if ($result) {
            $this->info("✅ {$type} notifications attempted for city {$cityId}");
            if (isset($result['sent'])) {
                $this->info("📊 Results: {$result['sent']} sent, {$result['failed']} failed");
            }
        } else {
            $this->error("❌ Failed to send notifications to city");
        }
    }
    
    private function sendToAll($service, $type, $title, $body, $module, $data, $options)
    {
        $this->info("🌍 Sending {$type} notifications to all users...");
        
        if ($type === 'both') {
            $result = $service->sendToAllUsers($title, $body, $module, $data, $options['device_type']);
        } elseif ($type === 'push') {
            // Get all users and send push only
            $users = User::where('verified', 1)
                ->whereNotNull('firebase_token')
                ->get();
            
            $sentCount = 0;
            $failedCount = 0;
            
            foreach ($users as $user) {
                $result = $service->sendPushOnly($user->id, $title, $body, $module, $data);
                $result ? $sentCount++ : $failedCount++;
            }
            
            $result = ['sent' => $sentCount, 'failed' => $failedCount];
        } else { // inapp
            // Get all users and send in-app only
            $users = User::where('verified', 1)->get();
            
            $sentCount = 0;
            $failedCount = 0;
            
            foreach ($users as $user) {
                $result = $service->sendInAppOnly($user->id, $title, $body, $module, $data);
                $result ? $sentCount++ : $failedCount++;
            }
            
            $result = ['sent' => $sentCount, 'failed' => $failedCount];
        }
        
        if ($result) {
            $this->info("✅ {$type} notifications attempted for all users");
            if (isset($result['sent'])) {
                $this->info("📊 Results: {$result['sent']} sent, {$result['failed']} failed");
            }
        }
    }
}