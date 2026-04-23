<?php

namespace App\Services;

use App\Models\UserNotification;
use App\Models\User;
use App\Models\UserDeviceToken;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\ApnsConfig;
use Kreait\Firebase\Messaging\WebPushConfig;

class PushNotificationService
{
    protected $messaging;
    protected $firebase;

    public function __construct()
    {
        $this->initializeFirebase();
    }

    private function initializeFirebase()
    {
        try {
            // Using Laravel-Firebase package configuration
            $this->firebase = app('firebase');
            $this->messaging = $this->firebase->createMessaging();
            
            Log::info('✅ Firebase initialized successfully');
        } catch (\Throwable $e) {
            Log::error('❌ Firebase initialization failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Send push notification to single user
     */
    public function sendToUser(User $user, array $notificationData): ?UserNotification
    {
        try {
            // Create notification record
            $notification = UserNotification::create([
                'user_id' => $user->id,
                'title' => $notificationData['title'],
                'body' => $notificationData['body'],
                'type' => $notificationData['type'] ?? UserNotification::TYPE_SYSTEM,
                'module' => $notificationData['module'] ?? UserNotification::MODULE_GENERAL,
                'data' => $notificationData['data'] ?? [],
                'neighborhood_id' => $notificationData['neighborhood_id'] ?? $user->neighborhood_id ?? null,
                'sent_at' => null,
                'delivered' => false,
                'clicked' => false
            ]);

            // Send actual push notification
            $pushResult = $this->sendPush($user, $notification);

            if ($pushResult) {
                $notification->update(['sent_at' => now(), 'delivered' => true]);
                Log::info("✅ Notification sent to user {$user->id}");
            } else {
                Log::warning("⚠️ Push notification failed for user {$user->id}, but in-app was saved");
            }

            return $notification;

        } catch (\Exception $e) {
            Log::error('Push notification error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Send push notification to multiple users
     */
    public function sendToUsers(array $users, array $notificationData): array
    {
        $results = [];
        
        foreach ($users as $user) {
            $results[] = $this->sendToUser($user, $notificationData);
        }
        
        return $results;
    }

    /**
     * Send notification by user ID
     */
    public function sendToUserId(int $userId, array $notificationData): ?UserNotification
    {
        $user = User::find($userId);
        
        if (!$user) {
            Log::warning("User {$userId} not found for notification");
            return null;
        }
        
        return $this->sendToUser($user, $notificationData);
    }

    /**
     * Send notification to users in a neighborhood
     */
    public function sendToNeighborhood(int $neighborhoodId, array $notificationData): array
    {
        $users = User::where('neighborhood_id', $neighborhoodId)->get();
        
        return $this->sendToUsers($users->all(), array_merge($notificationData, [
            'neighborhood_id' => $neighborhoodId,
            'type' => UserNotification::TYPE_NEIGHBORHOOD
        ]));
    }

    /**
     * Actual push notification sending logic using Firebase
     */
    private function sendPush(User $user, UserNotification $notification): bool
    {
        try {
            // Get all active device tokens for the user
            $deviceTokens = $this->getUserDeviceTokens($user);
            
            if (empty($deviceTokens)) {
                Log::info("No device tokens found for user {$user->id}");
                return false;
            }

            // Create Firebase notification
            $firebaseNotification = Notification::create(
                $notification->title,
                $notification->body
            );

            // Prepare data payload
            $dataPayload = $this->prepareDataPayload($notification);

            // Send to each device token
            $successCount = 0;
            $failedTokens = [];

            foreach ($deviceTokens as $deviceToken) {
                try {
                    $message = CloudMessage::withTarget('token', $deviceToken->token)
                        ->withNotification($firebaseNotification)
                        ->withData($dataPayload)
                        ->withAndroidConfig($this->getAndroidConfig())
                        ->withApnsConfig($this->getApnsConfig())
                        ->withWebPushConfig($this->getWebPushConfig());

                    // Send the message
                    $this->messaging->send($message);
                    $successCount++;

                    Log::debug("Notification sent to token: {$deviceToken->token}");

                } catch (\Throwable $e) {
                    Log::error("Failed to send to token {$deviceToken->token}: " . $e->getMessage());
                    
                    // Mark token as inactive if it's invalid
                    if ($this->isInvalidTokenError($e->getMessage())) {
                        $deviceToken->update(['active' => false]);
                        $failedTokens[] = $deviceToken->token;
                    }
                }
            }

            // Clean up invalid tokens
            if (!empty($failedTokens)) {
                UserDeviceToken::whereIn('token', $failedTokens)->update(['active' => false]);
            }

            Log::info("Sent {$successCount}/" . count($deviceTokens) . " notifications to user {$user->id}");
            return $successCount > 0;

        } catch (\Throwable $e) {
            Log::error('Firebase push error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get user's device tokens
     */
    private function getUserDeviceTokens(User $user): array
    {
        // If using UserDeviceToken model
        if (class_exists(UserDeviceToken::class)) {
            return UserDeviceToken::where('user_id', $user->id)
                ->where('active', true)
                ->get()
                ->toArray();
        }
        
        // Fallback to firebase_token field on user model
        if ($user->firebase_token) {
            return [['token' => $user->firebase_token]];
        }
        
        return [];
    }

    /**
     * Prepare data payload for Firebase
     */
    private function prepareDataPayload(UserNotification $notification): array
    {
        $baseData = [
            'notification_id' => (string) $notification->id,
            'module' => $notification->module,
            'type' => $notification->type,
            'neighborhood_id' => $notification->neighborhood_id ? (string) $notification->neighborhood_id : '',
            'title' => $notification->title,
            'body' => $notification->body,
            'sent_at' => $notification->sent_at ? $notification->sent_at->toISOString() : now()->toISOString(),
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK', // For Flutter apps
        ];

        // Merge custom data from notification
        if (is_array($notification->data)) {
            foreach ($notification->data as $key => $value) {
                if (!isset($baseData[$key])) {
                    $baseData[$key] = is_array($value) ? json_encode($value) : (string) $value;
                }
            }
        }

        return $baseData;
    }

    /**
     * Get Android configuration
     */
    private function getAndroidConfig(): AndroidConfig
    {
        return AndroidConfig::fromArray([
            'priority' => 'high',
            'ttl' => '3600s', // 1 hour
            'notification' => [
                'sound' => 'default',
                'color' => '#FF0000', // Your brand color
                'icon' => 'ic_notification', // Your notification icon
                'channel_id' => 'default_channel', // Android notification channel
            ],
        ]);
    }

    /**
     * Get APNS (iOS) configuration
     */
    private function getApnsConfig(): ApnsConfig
    {
        return ApnsConfig::fromArray([
            'headers' => [
                'apns-priority' => '10', // Immediate delivery
            ],
            'payload' => [
                'aps' => [
                    'alert' => [
                        'title' => '', // Will be set per notification
                        'body' => '', // Will be set per notification
                    ],
                    'sound' => 'default',
                    'badge' => 1,
                    'content-available' => 1, // For background notifications
                ],
            ],
        ]);
    }

    /**
     * Get Web Push configuration
     */
    private function getWebPushConfig(): WebPushConfig
    {
        return WebPushConfig::fromArray([
            'headers' => [
                'TTL' => '3600',
                'Urgency' => 'high',
            ],
            'notification' => [
                'icon' => '/path/to/icon.png', // Your web notification icon
                'badge' => '/path/to/badge.png',
                'vibrate' => [200, 100, 200],
            ],
        ]);
    }

    /**
     * Check if error indicates invalid token
     */
    private function isInvalidTokenError(string $errorMessage): bool
    {
        $invalidTokenPatterns = [
            'registration-token-not-registered',
            'invalid-registration-token',
            'registration-token-expired',
            'The registration token is not a valid FCM registration token',
        ];

        foreach ($invalidTokenPatterns as $pattern) {
            if (stripos($errorMessage, $pattern) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Send system notification
     */
    public function sendSystemNotification(User $user, string $title, string $body, array $data = []): ?UserNotification
    {
        return $this->sendToUser($user, [
            'title' => $title,
            'body' => $body,
            'type' => UserNotification::TYPE_SYSTEM,
            'data' => $data
        ]);
    }

    /**
     * Send module-specific notification
     */
    public function sendModuleNotification(User $user, string $module, string $title, string $body, array $data = []): ?UserNotification
    {
        return $this->sendToUser($user, [
            'title' => $title,
            'body' => $body,
            'type' => UserNotification::TYPE_MODULE,
            'module' => $module,
            'data' => $data
        ]);
    }

    /**
     * Send to multiple device tokens (bulk send)
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): array
    {
        $results = [];
        
        if (empty($tokens)) {
            Log::warning('No tokens provided for bulk send');
            return $results;
        }

        try {
            // Create notification
            $firebaseNotification = Notification::create($title, $body);
            
            // Prepare data payload
            $dataPayload = array_merge([
                'title' => $title,
                'body' => $body,
                'sent_at' => now()->toISOString(),
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            ], $data);

            // Split tokens into chunks of 500 (Firebase limit)
            $chunks = array_chunk($tokens, 500);
            
            foreach ($chunks as $chunk) {
                try {
                    $message = CloudMessage::new()
                        ->withNotification($firebaseNotification)
                        ->withData($dataPayload);

                    // Send multicast
                    $report = $this->messaging->sendMulticast($message, $chunk);
                    
                    $results[] = [
                        'success_count' => $report->successes()->count(),
                        'failure_count' => $report->failures()->count(),
                        'failed_tokens' => $report->failures()->getItems(),
                    ];

                } catch (\Throwable $e) {
                    Log::error('Error sending multicast: ' . $e->getMessage());
                    $results[] = [
                        'success_count' => 0,
                        'failure_count' => count($chunk),
                        'error' => $e->getMessage(),
                    ];
                }
            }

        } catch (\Throwable $e) {
            Log::error('Bulk send error: ' . $e->getMessage());
        }

        return $results;
    }

    /**
     * Send notification with image
     */
    public function sendNotificationWithImage(User $user, string $title, string $body, ?string $imageUrl, array $data = []): ?UserNotification
    {
        // Prepare notification data with image
        $notificationData = [
            'title' => $title,
            'body' => $body,
            'type' => UserNotification::TYPE_SYSTEM,
            'data' => array_merge($data, [
                'image_url' => $imageUrl,
            ])
        ];

        // Send notification
        $notification = $this->sendToUser($user, $notificationData);

        // If notification was created, add image to Firebase data
        if ($notification && $imageUrl) {
            try {
                // For Android (big picture)
                $androidConfig = $this->getAndroidConfig()->withNotification([
                    'image' => $imageUrl,
                ]);

                // For iOS (mutable content)
                $apnsConfig = $this->getApnsConfig()->withAps([
                    'mutable-content' => 1,
                ]);

                // Get user tokens
                $tokens = array_column($this->getUserDeviceTokens($user), 'token');
                
                if (!empty($tokens)) {
                    $firebaseNotification = Notification::create($title, $body);
                    
                    $message = CloudMessage::new()
                        ->withNotification($firebaseNotification)
                        ->withData(array_merge($this->prepareDataPayload($notification), ['image' => $imageUrl]))
                        ->withAndroidConfig($androidConfig)
                        ->withApnsConfig($apnsConfig);

                    $this->messaging->sendMulticast($message, $tokens);
                }

            } catch (\Throwable $e) {
                Log::error('Error sending notification with image: ' . $e->getMessage());
            }
        }

        return $notification;
    }
}