<?php

namespace App\Services;
use Illuminate\Support\Facades\Log;
class MailService
{
    public function mail($toEmail, $subject, $message)
    {

        $message .= "<br><br>Cheers,<br>
                        Neighbrsnook Team<br>
                        Connect. Collaborate. Celebrate.
        ";
        // STEP 1: Fetch Access Token using client_id and client_secret
        $clientId = '3e7597e5f976ac57706f1263e8414024';
        $clientSecret = '70e085efa7da93cbd8b7ebf1871fcb46';

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.sendpulse.com/oauth/access_token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'client_credentials',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded',
        ]);
        $tokenResponse = curl_exec($ch);
        curl_close($ch);

        $tokenData = json_decode($tokenResponse, true);
        if (!isset($tokenData['access_token'])) {
            return response()->json(['error' => 'Token fetch failed', 'response' => $tokenData], 500);
        }

        $accessToken = $tokenData['access_token'];

        // STEP 2: Prepare Email Details
        $fromEmail = 'info@neighbrsnook.com';
        $emailName = explode('@', $toEmail)[0];
        $content = base64_encode($message);

        $payload = [
            'email' => [
                'html' => $content,
                'text' => strip_tags($message),
                'subject' => $subject,
                'from' => [
                    'name' => 'Neighbrsnook',
                    'email' => $fromEmail
                ],
                'to' => [
                    ['name' => $emailName, 'email' => $toEmail]
                ]
            ]
        ];

        // STEP 3: Send Mail using access token
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.sendpulse.com/smtp/emails');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        // if ($httpCode !== 200) {
        //     Log::error('SendPulse Mail Send Failed', [
        //         'to' => $toEmail,
        //         'subject' => $subject,
        //         'http_code' => $httpCode,
        //         'curl_error' => $curlError,
        //         'response' => $response,
        //     ]);
        // } else {
        //     Log::info('SendPulse Mail Sent Successfully', [
        //         'to' => $toEmail,
        //         'subject' => $subject,
        //         'response' => $response,
        //     ]);
        // }

        return response()->json([
            'http_code' => $httpCode,
            'curl_error' => $curlError ?: null,
            'response' => json_decode($response, true),
        ]);
    }
}
