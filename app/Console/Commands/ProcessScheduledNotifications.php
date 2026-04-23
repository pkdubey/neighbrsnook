<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\UserNotification;
use App\Models\User;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class ProcessScheduledNotifications extends Command
{
    protected $signature = 'notifications:process-scheduled';
    protected $description = 'Process and send scheduled notifications';

    public function handle()
    {
        Log::info('🚀 Starting scheduled notifications processing');
        
        // Get notifications ready to send (scheduled time has passed)
        $notifications = UserNotification::readyToSend()
            ->with('user')
            ->get();
        
        if ($notifications->isEmpty()) {
            Log::info('⏰ No scheduled notifications ready to send');
            $this->info('No scheduled notifications ready to send');
            return;
        }
        
        Log::info("📱 Found {$notifications->count()} scheduled notifications ready to send");
        
        $successCount = 0;
        $failureCount = 0;
        
        foreach ($notifications as $notification) {
            try {
                // Check if user exists and has firebase token
                if (!$notification->user) {
                    Log::warning('User not found for notification', [
                        'notification_id' => $notification->id,
                        'user_id' => $notification->user_id
                    ]);
                    $notification->update(['status' => UserNotification::STATUS_CANCELLED]);
                    continue;
                }
                
                if (empty($notification->user->firebase_token)) {
                    Log::warning('User has no firebase token', [
                        'notification_id' => $notification->id,
                        'user_id' => $notification->user_id
                    ]);
                    $notification->update(['status' => UserNotification::STATUS_CANCELLED]);
                    continue;
                }
                
                // Send push notification (only if send_push_immediate is false or not set)
                if (!$notification->send_push_immediate) {
                    try {
                        $pushData = array_merge(
                            $notification->data ?? [],
                            [
                                'notification_id' => $notification->id,
                                'type' => $notification->type,
                                'action' => $notification->action,
                                'module' => $notification->module,
                                'scheduled' => true,
                            ]
                        );
                        
                        // Add image if available
                        $imageUrls = $notification->image_url;
                        if (!empty($imageUrls) && is_array($imageUrls) && count($imageUrls) > 0) {
                            $pushData['image'] = $imageUrls[0];
                            $pushData['images'] = json_encode($imageUrls);
                        }
                        
                        $this->sendPushNotification(
                            $notification->user->firebase_token,
                            $notification->title,
                            $notification->body,
                            $pushData
                        );
                        
                        Log::info('✅ Push notification sent for scheduled notification', [
                            'notification_id' => $notification->id,
                            'user_id' => $notification->user_id
                        ]);
                        
                    } catch (\Throwable $pushError) {
                        Log::error('❌ Push notification failed for scheduled notification', [
                            'notification_id' => $notification->id,
                            'error' => $pushError->getMessage()
                        ]);
                        // Continue even if push fails, we still mark as sent
                    }
                }
                
                // Update notification status
                $notification->update([
                    'status' => UserNotification::STATUS_SENT,
                    'sent_at' => now(),
                    'delivered' => true,
                    'repeat_sent_count' => $notification->repeat_sent_count + 1
                ]);
                
                // Check if we need to create next repeated notification
                if ($notification->canRepeat()) {
                    $this->createNextRepeatedNotification($notification);
                }
                
                $successCount++;
                
                Log::info('✅ Scheduled notification processed', [
                    'notification_id' => $notification->id,
                    'user_id' => $notification->user_id,
                    'repeat_sent_count' => $notification->repeat_sent_count
                ]);
                
            } catch (\Throwable $e) {
                Log::error('❌ Failed to process scheduled notification', [
                    'notification_id' => $notification->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                $failureCount++;
                
                // Update status to failed
                $notification->update([
                    'status' => UserNotification::STATUS_FAILED
                ]);
            }
        }
        
        Log::info("🎯 Scheduled notifications processing completed. Success: {$successCount}, Failed: {$failureCount}");
        
        $this->info("✅ Successfully processed {$successCount} scheduled notifications");
        if ($failureCount > 0) {
            $this->warn("⚠️  Failed to process {$failureCount} notifications");
        }
    }
    
    /**
     * Create next repeated notification
     */
    private function createNextRepeatedNotification(UserNotification $originalNotification)
    {
        $nextSchedule = $originalNotification->calculateNextSchedule();
        
        if (!$nextSchedule) {
            Log::info('No next schedule for repeated notification', [
                'notification_id' => $originalNotification->id
            ]);
            return;
        }
        
        try {
            $newNotification = $originalNotification->replicate();
            $newNotification->fill([
                'scheduled_at' => $nextSchedule,
                'status' => UserNotification::STATUS_SCHEDULED,
                'sent_at' => null,
                'delivered' => false,
                'clicked' => false,
                'read_at' => null,
                'repeat_sent_count' => 0,
                'parent_notification_id' => $originalNotification->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            $newNotification->save();
            
            Log::info('📅 Created next repeated notification', [
                'original_id' => $originalNotification->id,
                'new_id' => $newNotification->id,
                'scheduled_at' => $nextSchedule->format('Y-m-d H:i:s'),
                'repeat_type' => $newNotification->repeat_type,
                'repeat_sent_count' => $originalNotification->repeat_sent_count
            ]);
            
        } catch (\Throwable $e) {
            Log::error('❌ Failed to create repeated notification', [
                'notification_id' => $originalNotification->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * Send push notification via Firebase
     */
    private function sendPushNotification($deviceToken, $title, $body, $data = [])
    {
        $firebase = (new Factory)->withServiceAccount([
            "type" => "service_account",
            "project_id" => env('FIREBASE_PROJECT_ID'),
            "private_key_id" => env('FIREBASE_PRIVATE_KEY_ID'),
            "private_key" => str_replace("\\n", "\n", env('FIREBASE_PRIVATE_KEY')),
            "client_email" => env('FIREBASE_CLIENT_EMAIL'),
            "client_id" => env('FIREBASE_CLIENT_ID'),
            "auth_uri" => "https://accounts.google.com/o/oauth2/auth",
            "token_uri" => env('FIREBASE_TOKEN_URI'),
            "auth_provider_x509_cert_url" => "https://www.googleapis.com/oauth2/v1/certs",
            "client_x509_cert_url" =>
                "https://www.googleapis.com/robot/v1/metadata/x509/" .
                urlencode(env('FIREBASE_CLIENT_EMAIL')),
        ]);

        $messaging = $firebase->createMessaging();
        
        // Flatten the data array
        $flattenedData = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $flattenedData[$key] = json_encode($value);
            } elseif (is_bool($value)) {
                $flattenedData[$key] = $value ? 'true' : 'false';
            } elseif (is_null($value)) {
                $flattenedData[$key] = '';
            } else {
                $flattenedData[$key] = (string) $value;
            }
        }
        
        // Add required notification fields
        $flattenedData['title'] = $title;
        $flattenedData['body'] = $body;
        $flattenedData['click_action'] = 'FLUTTER_NOTIFICATION_CLICK';
        $flattenedData['sound'] = 'default';
        
        $message = CloudMessage::withTarget('token', $deviceToken)
            ->withNotification(Notification::create($title, $body))
            ->withData($flattenedData);

        $messaging->send($message);
    }
}