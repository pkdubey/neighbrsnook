<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\User;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use App\Jobs\SendRegistrationWAJob;

class SendRegistrationReminder_old extends Command
{
    protected $signature = 'reminder:pushold';
    protected $description = 'Send push + whatsapp reminder based on registration step';

    public function handle()
    {
        Log::info('🚀 Registration reminder cron started');

        $now = Carbon::now();
        $currentTime = $now->format('H:i');

        if ($currentTime < '10:00' || $currentTime > '22:00') {
            Log::info('⏰ Outside allowed time window');
            return;
        }

        $intervals = [
            1,
            24 * 60,
            4 * 24 * 60,
            10 * 24 * 60,
            20 * 24 * 60,
        ];

        // $users = User::where('status', 1)
        //     ->whereNotNull('firebase_token')
        //     ->where(function ($q) {
        //         $q->where(function ($q1) {
        //             $q1->where('first_step', 1)
        //                 ->where('second_step', 0);
        //         })
        //             ->orWhere(function ($q2) {
        //                 $q2->where('second_step', 1)
        //                     ->where('third_step', 0);
        //             });
        //     })
        //     ->get();

     $users = User::where('status', 1)->get()->unique('phone_no');

        //  dd($users);



        if ($users->isEmpty()) {
            Log::info('❌ No users found');
            return;
        }

        foreach ($users as $user) {
            try {
                $baseTime = null;
                $waTemplate = null;

                // 🔹 STEP LOGIC
                if ($user->first_step == 1 && $user->second_step == 0) {
                    $baseTime = $user->first_step_at;
                    $waTemplate = 'registration_reminder_6';
                }

                if ($user->second_step == 1 && $user->third_step == 0) {
                    $baseTime = $user->second_step_at;
                    $waTemplate = 'registration_reminder_7';
                }

                if (!$baseTime) {
                    continue;
                }

                $created = Carbon::parse($baseTime);
                $lastReminder = $user->last_reminder_sent_at
                    ? Carbon::parse($user->last_reminder_sent_at)
                    : null;

                // skip users older than 30 days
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

                // 🔔 PUSH
                try {
                    $this->sendPushNotification(
                        $user->firebase_token,
                        '🚀 Almost there!',
                        'Complete your Neighbrsnook registration to unlock your neighborhood.'
                    );
                } catch (\Throwable $e) {
                    Log::error('❌ Push failed for user', [
                        'user_id' => $user->id,
                        'message' => $e->getMessage(),
                    ]);
                }


if (cache()->has('wa_sent_user_' . $user->id)) {
    continue; // skip duplicate
}

cache()->put('wa_sent_user_' . $user->id, true, now()->addMinutes(30));

static $delaySeconds = 120; // across users 2 min gap maintain karega

SendRegistrationWAJob::dispatch(
    $user->name,
    $user->phone_no,
    $waTemplate
)->delay(now()->addSeconds($delaySeconds));

$delaySeconds += 120;





                // 📲 WHATSAPP
                // try {
                //     $this->sendWhatsAppMessage(
                //         $user->name,
                //         $user->phone_no,
                //         $waTemplate
                //     );
                // } catch (\Throwable $e) {
                //     Log::error('❌ WhatsApp failed for user', [
                //         'user_id' => $user->id,
                //         'message' => $e->getMessage(),
                //     ]);
                // }

                // Update last reminder safely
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

                Log::info('✅ Reminder processed for user', [
                    'user_id' => $user->id,
                    'template' => $waTemplate
                ]);
            } catch (\Throwable $e) {
                // ❌ Skip this user entirely if anything else fails
                Log::error('❌ Reminder failed for user', [
                    'user_id' => $user->id,
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                continue;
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
