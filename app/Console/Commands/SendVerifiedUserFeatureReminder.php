<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\User;
use App\Models\UserNotification;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class SendVerifiedUserFeatureReminder extends Command
{
    protected $signature = 'reminder:verified-users';
    protected $description = 'Send feature exploration reminder to verified users every 7 days';

    public function handle()
    {
        Log::info('🚀 Starting verified user feature reminder cron');
        
        $now = Carbon::now();
        $currentTime = $now->format('H:i');
        
        // ⏰ Time window check (10 AM – 10 PM) - Optional
        if ($currentTime < '10:00' || $currentTime > '22:00') {
            Log::info('⏰ Outside allowed time window (10 AM - 10 PM)');
            return;
        }
        
        // Calculate date 7 days ago
        $sevenDaysAgo = $now->copy()->subDays(7);
        
        // Find users who:
        // 1. Are verified (verified = 1)
        // 2. Have firebase token
        // 3. Have verified_user_last_reminder_at NULL OR older than 7 days
        // 4. Status is active
        $users = User::where('verified', 1)
            ->where('status', 1)
            ->whereNotNull('firebase_token')
            ->where(function ($query) use ($sevenDaysAgo) {
                $query->whereNull('verified_user_last_reminder_at')
                    ->orWhere('verified_user_last_reminder_at', '<=', $sevenDaysAgo);
            })
            ->get();
        
        if ($users->isEmpty()) {
            Log::info('❌ No verified users needing reminder');
            return;
        }
        
        Log::info("📱 Found {$users->count()} verified users needing feature reminder");
        
        $successCount = 0;
        $failureCount = 0;
        
        foreach ($users as $user) {
            try {
                // Check if user already received a notification today (optional)
                $todayNotification = UserNotification::where('user_id', $user->id)
                    ->where('type', UserNotification::TYPE_FEATURE)
                    ->whereDate('created_at', $now->toDateString())
                    ->exists();
                
                if ($todayNotification) {
                    Log::info("📅 User {$user->id} already received feature notification today, skipping");
                    continue;
                }
                
                // Prepare notification content
                $title = "🌟 Discover New Features!";
                $body = "Explore amazing features in your neighborhood. Tap to see what's new!";
                
                // Save notification to database
                $userNotification = UserNotification::create([
                    'user_id' => $user->id,
                    'title' => $title,
                    'body' => $body,
                    'type' => UserNotification::TYPE_FEATURE,
                    'module' => UserNotification::MODULE_GENERAL,
                    'neighborhood_id' => $user->neighborhood_id,
                    'data' => [
                        'features_explore' => true,
                        'reminder_type' => '7_day_followup',
                        'sent_at' => now()->toIso8601String()
                    ],
                    'sent_at' => now(),
                    'delivered' => false,
                    'clicked' => false
                ]);
                
                // Send push notification
                try {
                    if (!empty($user->firebase_token)) {
                        $this->sendPushNotification(
                            $user->firebase_token,
                            $title,
                            $body,
                            [
                                'features_explore' => true,
                                'notification_id' => $userNotification->id,
                                'type' => 'feature_reminder'
                            ]
                        );
                        
                        // Mark as delivered
                        $userNotification->update(['delivered' => true]);
                    }
                } catch (\Throwable $e) {
                    Log::error('❌ Push notification failed for user', [
                        'user_id' => $user->id,
                        'message' => $e->getMessage(),
                    ]);
                }
                
                // ✅ Update verified_user_last_reminder_at with current date and time
                $user->update([
                    'verified_user_last_reminder_at' => now()
                ]);
                
                $successCount++;
                
                Log::info('✅ Feature reminder sent to verified user', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'reminder_time' => now()->toDateTimeString()
                ]);
                
                // Add delay between notifications to avoid rate limiting
                sleep(1);
                
            } catch (\Throwable $e) {
                Log::error('❌ Feature reminder failed for user', [
                    'user_id' => $user->id,
                    'message' => $e->getMessage(),
                ]);
                $failureCount++;
            }
        }
        
        Log::info("🎯 Verified user feature reminder cron completed. Success: {$successCount}, Failed: {$failureCount}");
        
        $this->info("✅ Successfully sent feature reminders to {$successCount} users");
        if ($failureCount > 0) {
            $this->warn("⚠️  Failed to send reminders to {$failureCount} users");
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
        
        $message = CloudMessage::withTarget('token', $deviceToken)
            ->withNotification(Notification::create($title, $body))
            ->withData(array_merge($data, [
                'title' => $title,
                'body' => $body,
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                'sound' => 'default'
            ]));

        $messaging->send($message);
    }
}