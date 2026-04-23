<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\User;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class SendRegistrationReminder extends Command
{
    protected $signature = 'reminder:push';
    protected $description = 'Send push + whatsapp reminder based on registration step';

    public function handle()
    {
        Log::info('🚀 Registration reminder cron started');

        $now = Carbon::now();
        $currentTime = $now->format('H:i');

        // ⏰ Time window check (10 AM – 10 PM)
        if ($currentTime < '10:00' || $currentTime > '22:00') {
            Log::info('⏰ Outside allowed time window');
            return;
        }

        // ⏳ Reminder intervals (in minutes)
        $intervals = [
            1,
            24 * 60,
            4 * 24 * 60,
            10 * 24 * 60,
            20 * 24 * 60,
        ];

        $users = User::where('status', 1)
            ->whereNotNull('firebase_token')
            ->where(function ($q) {
                $q->where(function ($q1) {
                    $q1->where('first_step', 1)
                        ->where('second_step', 0);
                })
                    ->orWhere(function ($q2) {
                        $q2->where('second_step', 1)
                            ->where('third_step', 0)
                              ->where('city_id', 143);
                    });
            })
            ->get();

        if ($users->isEmpty()) {
            Log::info('❌ No users found');
            return;
        }

        $delaySeconds = 0; // ⏱ WhatsApp queue gap control

        foreach ($users as $user) {
            try {
                $baseTime = null;

                // 🔹 STEP LOGIC
                if ($user->first_step == 1 && $user->second_step == 0) {
                    $baseTime = $user->first_step_at;
                    
                } elseif ($user->second_step == 1 && $user->third_step == 0) {
                    $baseTime = $user->second_step_at;
                    
                }

                if (!$baseTime) {
                    continue;
                }

                $created = Carbon::parse($baseTime);
                $lastReminder = $user->last_reminder_sent_at
                    ? Carbon::parse($user->last_reminder_sent_at)
                    : null;

                // ❌ Skip users older than 30 days
                if ($created->diffInDays($now) > 30) {
                    continue;
                }

                $shouldSend = false;

                foreach ($intervals as $minutes) {
                    $reminderTime = $created->copy()->addMinutes($minutes);

                    if (
                        $now->greaterThanOrEqualTo($reminderTime) &&
                        (!$lastReminder || $lastReminder->lt($reminderTime))
                    ) {
                        $shouldSend = true;
                        break;
                    }
                }

                if (!$shouldSend) {
                    continue;
                }

                // 🔔 PUSH (instant send)
                // try {
                //     if (!empty($user->firebase_token)) {
                //         $this->sendPushNotification(
                //             $user->firebase_token,
                //             '🚀 Almost there!',
                //             'Complete your Neighbrsnook registration to unlock your neighborhood.'
                //         );
                //     }
                // } catch (\Throwable $e) {
                //     Log::error('❌ Push failed for user', [
                //         'user_id' => $user->id,
                //         'message' => $e->getMessage(),
                //     ]);
                // }



                // ✅ Update last_reminder_sent_at
                try {
                    $user->update([
                        'last_reminder_sent_at' => now(),
                    ]);
                } catch (\Throwable $e) {
                    Log::error('❌ Failed to update last_reminder_sent_at', [
                        'user_id' => $user->id,
                        'message' => $e->getMessage(),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::error('❌ Reminder failed for user', [
                    'user_id' => $user->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        Log::info('🎯 Registration reminder cron completed');
    }

    // -------------------------------------------------
    private function sendPushNotification($deviceToken, $title, $body)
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
            ->withNotification(Notification::create($title, $body));

        $messaging->send($message);
    }
}
