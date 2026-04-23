<?php
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Messaging\RawMessageFromArray;

class InAppNotiService
{
    public function notify($firebaseToken, $title, $body)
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
            "client_x509_cert_url" => "https://www.googleapis.com/robot/v1/metadata/x509/" . urlencode(env('FIREBASE_CLIENT_EMAIL')),
        ]);

        $messaging = $firebase->createMessaging();

        $message = CloudMessage::withTarget('token', $firebaseToken)
            ->withNotification(Notification::create($title, $body))
            ->withData([
                'type' => 'in_app',
                'title' => $title,
                'message' => $body
            ]);

        try {
            $response = $messaging->send($message);
            return $response;
        } catch (\Exception $e) {
            \Log::error("In-App Firebase Error: " . $e->getMessage());
            return false;
        }
    }
}

