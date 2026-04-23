<?php


namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Approval;
use App\Models\Awaiting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\NearbyNeighborhood;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\EmailVerificationLog;
class EmailController extends Controller
{
    public function verifyEmail(Request $request)
    {
        $email = $request->input('email');

        if (!$email) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Email field is required',
            ], 404);
        }

        $request->validate([
            'email' => 'required|email',
        ]);

        $apiKey = '864123896c709a5bcb6d1f99d76c89ceb8bbd39ab062081bb9b9afa5da97';

         return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'This email is live.',
            ], 200);

        $response = Http::get("https://api.quickemailverification.com/v1/verify", [
            'email' => $email,
            'apikey' => $apiKey
        ]);

        $data = $response->json();

        if (!isset($data['result'])) {
            EmailVerificationLog::create([
                'email' => $email,
            ]);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'This email is live by Bypass.',
            ], 200);
        }

        if ($data['result'] === 'valid') {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'This email is live.',
            ], 200);
        } elseif ($data['result'] === 'invalid') {
            return response()->json([
                'status' => false,
                'code' => 422,
                'error' => 'Invalid Email',
            ], 422);
        } elseif ($data['result'] === 'accept_all') {
            return response()->json([
                'status' => false,
                'code' => 207,
                'error' => 'This domain accepts all emails (catch-all).',
            ], 207);
        }

        return response()->json([
            'status' => false,
            'code' => 500,
            'error' => 'Unable to verify this email.',
        ], 500);
    }


    public function smtp_email_verification(Request $request)
    {
        $request->validate([
            'email' => "required|email"
        ]);

        $email = $request->input('email');

        $domain = substr(strrchr($email, '@'), 1);

        dd($domain);


        if (!getmxrr($domain, $mxhosts)) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'error' => 'No MX records found for this domain.',
            ]);
        }
    }

    public function sendTestMail()
    {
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
            return response()->json(
                [

                    'error' => 'Token fetch failed',
                    'response' => $tokenData
                ],
                500
            );
        }

        $accessToken = $tokenData['access_token'];

        // STEP 2: Prepare Email Details
        $fromEmail = 'info@neighbrsnook.com';
        $toEmail = 'navi.neighbrsnook@gmail.com'; // Change this to test recipient
        $emailName = explode('@', $toEmail)[0];

        $subject = 'Neighbrsnook Test Mail';
        $message = "Hello {$emailName},<br><br>This is a test email from Neighbrsnook via SendPulse API.<br><br>Happy Neighbrsnooking!<br>Cheers!<br>The Neighbrsnook team<br>Connect. Collaborate. Celebrate.";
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

        return response()->json([
            'http_code' => $httpCode,
            'curl_error' => $curlError ?: null,
            'response' => json_decode($response, true),
        ]);
    }


    private function mail($toEmail, $subject, $message)
    {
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

        return response()->json([
            'http_code' => $httpCode,
            'curl_error' => $curlError ?: null,
            'response' => json_decode($response, true),
        ]);
    }
}
