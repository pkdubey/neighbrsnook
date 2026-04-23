<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PushReminder2 extends Command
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
    // public function handle()
    // {
    //     $users = User::where('first_step', 1)
    //         ->where('second_step', 0)
    //         ->whereNotNull('firebase_token')
    //         ->get();
    
    //     $now = now();
    
    //     foreach ($users as $user) {
    //         $created = $user->created_at;
    //         $reminderSentAt = $user->last_reminder_sent_at;
    
    //         // First push: 30 minutes after account creation
    //         if (is_null($reminderSentAt) && $now->greaterThan($created->addMinutes(30))) {
    //             Log::info("📱 First push to user ID {$user->id}");
    
    //             $this->sendPushNotification(
    //                 $user->firebase_token,
    //                 'Complete Your Signup!',
    //                 'Hey! You started registration but didn\'t complete it. Tap to continue now.'
    //             );
    
    //             $user->update(['last_reminder_sent_at' => $now]);
    //         }
    
         
    //         elseif (!is_null($reminderSentAt) && $now->greaterThan($reminderSentAt->addHours(24))) {
    //             Log::info("🔁 24hr repeat push to user ID {$user->id}");
    
    //             $this->sendPushNotification(
    //                 $user->firebase_token,
    //                 'Complete Your Signup!',
    //                 'Still not done? Complete your registration now with just a few taps!'
    //             );
    
    //             $user->update(['last_reminder_sent_at' => $now]);
    //         }
    //     }
    
    //     Log::info('✅ PushReminder job completed at ' . now());
    // }
    

    // private function sendPushNotification($deviceToken, $title, $body)
    // {
    //     $firebase = (new Factory)->withServiceAccount([
    //         "type" => "service_account",
    //         "project_id" => env('FIREBASE_PROJECT_ID'),
    //         "private_key_id" => env('FIREBASE_PRIVATE_KEY_ID'),
    //         "private_key" => str_replace("\\n", "\n", env('FIREBASE_PRIVATE_KEY')),
    //         "client_email" => env('FIREBASE_CLIENT_EMAIL'),
    //         "client_id" => env('FIREBASE_CLIENT_ID'),
    //         "auth_uri" => "https://accounts.google.com/o/oauth2/auth",
    //         "token_uri" => env('FIREBASE_TOKEN_URI'),
    //         "auth_provider_x509_cert_url" => "https://www.googleapis.com/oauth2/v1/certs",
    //         "client_x509_cert_url" => "https://www.googleapis.com/robot/v1/metadata/x509/" . urlencode(env('FIREBASE_CLIENT_EMAIL')),
    //     ]);

    //     $messaging = $firebase->createMessaging();

    //     $message = CloudMessage::withTarget('token', $deviceToken)
    //         ->withNotification(Notification::create($title, $body));

    //     $messaging->send($message);
    // }
}
