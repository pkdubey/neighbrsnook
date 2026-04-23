<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\UserNotification;
use App\Models\User;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Illuminate\Support\Facades\Log;

class SendBulkNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes timeout
    public $tries = 3;

    protected $userIds;
    protected $notificationData;
    protected $sendPush;

    /**
     * Create a new job instance.
     */
    public function __construct(array $userIds, array $notificationData, bool $sendPush = true)
    {
        $this->userIds = $userIds;
        $this->notificationData = $notificationData;
        $this->sendPush = $sendPush;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('SendBulkNotificationJob started', [
            'user_count' => count($this->userIds),
            'send_push' => $this->sendPush
        ]);

        $successCount = 0;
        $failureCount = 0;

        foreach ($this->userIds as $userId) {
            try {
                $user = User::find($userId);
                
                if (!$user) {
                    Log::warning('User not found in job', ['user_id' => $userId]);
                    $failureCount++;
                    continue;
                }

                // Create notification data for this user
                $userNotificationData = array_merge($this->notificationData, [
                    'user_id' => $user->id,
                    'neighborhood_id' => $user->neighborhood_id,
                ]);

                // Save notification to database
                $userNotification = UserNotification::create($userNotificationData);

                // Send push notification if requested
                if ($this->sendPush && $user->firebase_token) {
                    try {
                        $this->sendPushNotification(
                            $user->firebase_token,
                            $this->notificationData['title'],
                            $this->notificationData['body'],
                            array_merge(
                                (array) $this->notificationData['data'],
                                [
                                    'notification_id' => $userNotification->id,
                                    'type' => $this->notificationData['type'],
                                    'action' => $this->notificationData['action'],
                                    'module' => $this->notificationData['module'],
                                ]
                            )
                        );

                        $userNotification->update([
                            'delivered' => true,
                            'status' => UserNotification::STATUS_SENT
                        ]);

                    } catch (\Throwable $pushError) {
                        Log::error('Push notification failed in job', [
                            'user_id' => $user->id,
                            'error' => $pushError->getMessage()
                        ]);

                        $userNotification->update([
                            'status' => UserNotification::STATUS_FAILED
                        ]);
                    }
                }

                $successCount++;

            } catch (\Throwable $e) {
                Log::error('Failed to process notification in job', [
                    'user_id' => $userId,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                $failureCount++;
            }
        }

        Log::info('SendBulkNotificationJob completed', [
            'success_count' => $successCount,
            'failure_count' => $failureCount
        ]);
    }

    /**
     * Send push notification via Firebase
     */
    private function sendPushNotification($deviceToken, $title, $body, $data = [])
    {
        if (empty($deviceToken)) {
            throw new \Exception('Device token is empty');
        }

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
