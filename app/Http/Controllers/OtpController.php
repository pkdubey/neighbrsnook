<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\OtpCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use App\Models\User;

class OtpController extends Controller
{
    /**
     * Generate and send OTP using Fast2SMS API
     */

    public function sendOtp(Request $request)
    {
        $request->validate([
            'phone_no' => 'required|digits:10',
        ]);

        $phoneexist = User::where('phone_no', $request->phone_no)->first();

        if ($phoneexist) {
            return response()->json([
                'status' => false,
                'code'   => 409,
                'message' => 'Number already exists.'
            ], 200);
        }


        $otp = rand(100000, 999999);
        $expiresAt = Carbon::now()->addMinutes(10);

        $otpRecord = OtpCode::updateOrCreate(
            ['phone_no' => $request->phone_no],
            [
                'otp' => $otp,
                'expires_at' => $expiresAt,
                'used_at' => null,
                'attempts' => 0,
                'meta' => ['source' => 'fast2sms_dlt'],
            ]
        );

        $apiKey = "ihwryRF8AcYQx7dW1aobMmjes5PTEJfku2C0z9N3pHVIKBgXnUaocyHpPfvWh60V95OsGnxNMZIU3lYQ";
        $url = "https://www.fast2sms.com/dev/bulkV2";

        // Fast2SMS internal message/template ID (not DLT one)
       $fast2smsTemplateId = "204368"; // check this from Fast2SMS dashboard under Templates
        $auto_veri = "lvN1Sosbsq4";

        $payload = [
            "route" => "dlt",
            "sender_id" => "NBNOOK", // ✅ same as your approved sender ID
            "message" => $fast2smsTemplateId,
            "variables_values" => "{$otp}|{$auto_veri}",
            "numbers" => $request->phone_no,
        ];

        $response = Http::withHeaders([
            'authorization' => $apiKey,
            'Content-Type' => 'application/json',
        ])->post($url, $payload);

        $result = $response->json();

        $otpRecord->update(['meta' => array_merge($otpRecord->meta ?? [], ['api_response' => $result])]);

        if (($result['return'] ?? false) === true) {
            return response()->json([
                'success' => true,
                'code' => 200,
                'message' => 'OTP sent successfully',
                'request_id' => $result['request_id'] ?? null,
            ]);
        }

        return response()->json([
            'status' => false,
            'code' => 500,
            'message' => 'Failed to send OTP.',
            'api_response' => $result,
        ], 200);

        //   return response()->json([
        //         'success' => true,
        //         'code' => 200,
        //         'message' => 'OTP sent successfully',
        //         'request_id' => $result['request_id'] ?? null,
        //     ]);
    }


    /**
     * Verify OTP
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phone_no' => 'required|digits:10',
            'otp' => 'required|digits:6',
        ]);

        $otpRecord = OtpCode::where('phone_no', $request->phone_no)->first();

        if (!$otpRecord) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'OTP not found.'
            ], 404);
        }

        if ($otpRecord->isUsed()) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'message' => 'OTP already used.'
            ], 409);
        }

        if ($otpRecord->isExpired()) {
            return response()->json([
                'status' => false,
                'code' => 410,
                'message' => 'OTP expired.'
            ], 410);
        }

        if ($otpRecord->otp != $request->otp) {
            $otpRecord->increment('attempts');
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Invalid OTP.'
            ], 422);
        }

        // Mark OTP as used
        $otpRecord->update([
            'used_at' => Carbon::now(),
            'attempts' => $otpRecord->attempts + 1
        ]);

        // If OTP is valid`
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'OTP verified successfully.'
        ]);
    }

    //     public function sendOtpddd(Request $request)
    // {
    //     $request->validate([
    //         'phone_no' => 'required|digits:10',
    //     ]);

    //     $otp = rand(100000, 999999); // 6-digit OTP
    //     $expiresAt = Carbon::now()->addMinutes(2);

    //     // Create or update OTP record
    //     $otpRecord = OtpCode::updateOrCreate(
    //         ['phone_no' => $request->phone_no],
    //         [
    //             'otp' => $otp,
    //             'expires_at' => $expiresAt,
    //             'used_at' => null,
    //             'attempts' => 0,
    //             'meta' => ['source' => 'fast2sms'],
    //         ]
    //     );

    //     // Prepare Fast2SMS API payload
    //     $apiKey = "ihwryRF8AcYQx7dW1aobMmjes5PTEJfku2C0z9N3pHVIKBgXnUaocyHpPfvWh60V95OsGnxNMZIU3lYQ"; // store in .env
    //     $url = 'https://www.fast2sms.com/dev/bulkV2';

    //     $response = Http::asForm()->withHeaders([
    //         'authorization' => $apiKey,
    //     ])->post($url, [
    //         'route' => 'otp',
    //         'variables_values' => $otp,
    //         'numbers' => $request->phone_no,
    //     ]);

    //     $result = $response->json();

    //     // Store meta response (optional)
    //     $otpRecord->update(['meta' => array_merge($otpRecord->meta ?? [], ['api_response' => $result])]);

    //     if ($result['return'] ?? false) {
    //         return response()->json([
    //             'success' => true,
    //             'message' => 'OTP sent successfully.',
    //             'request_id' => $result['request_id'] ?? null,
    //         ]);
    //     }

    //     return response()->json([
    //         'success' => false,
    //         'message' => 'Failed to send OTP.',
    //         'api_response' => $result,
    //     ], 500);
    // }


    public function sendForgotOtp(Request $request)
    {
        $request->validate([
            'phone_no' => 'required|digits:10|exists:users,phone_no',
        ]);

        $user = User::where('phone_no', $request->phone_no)->first();
        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'This phone number does not exist in our records.'
            ], 404);
        }

        $otp = rand(100000, 999999);
        $expiresAt = Carbon::now()->addMinutes(10);

        $otpRecord = OtpCode::updateOrCreate(
            ['phone_no' => $request->phone_no],
            [
                'otp' => $otp,
                'expires_at' => $expiresAt,
                'used_at' => null,
                'attempts' => 0,
                'meta' => ['source' => 'forgot_fast2sms_dlt'],
            ]
        );

        $apiKey = "ihwryRF8AcYQx7dW1aobMmjes5PTEJfku2C0z9N3pHVIKBgXnUaocyHpPfvWh60V95OsGnxNMZIU3lYQ";
        $url = "https://www.fast2sms.com/dev/bulkV2";
        $fast2smsTemplateId = "204368"; 
        $auto_veri = "lvN1Sosbsq4";

        $payload = [
            "route" => "dlt",
            "sender_id" => "NBNOOK", 
            "message" => $fast2smsTemplateId,
            "variables_values" => "{$otp}|{$auto_veri}",
            "numbers" => $request->phone_no,
        ];

        $response = Http::withHeaders([
            'authorization' => $apiKey,
            'Content-Type' => 'application/json',
        ])->post($url, $payload);

        $result = $response->json();
        $otpRecord->update(['meta' => array_merge($otpRecord->meta ?? [], ['api_response' => $result])]);

        if (($result['return'] ?? false) === true) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'OTP sent successfully to ' . $request->phone_no,
            ], 200);
        }

        return response()->json([
            'status' => false,
            'code' => 424,
            'message' => 'Failed to send OTP. Please try again later.',
            'api_response' => $result,
        ], 200);
    }


    public function verifyForgotOtp(Request $request)
    {
        $request->validate([
            'phone_no' => 'required|digits:10|exists:users,phone_no',
            'otp' => 'required|digits:6',
        ]);

        $otpRecord = OtpCode::where('phone_no', $request->phone_no)->first();

        if (!$otpRecord) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'OTP not found.'
            ], 404);
        }

        if ($otpRecord->isUsed()) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'message' => 'OTP already used.'
            ], 409);
        }

        if ($otpRecord->isExpired()) {
            return response()->json([
                'status' => false,
                'code' => 410,
                'message' => 'OTP expired.'
            ], 410);
        }

        if ($otpRecord->otp != $request->otp) {
            $otpRecord->increment('attempts');
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Invalid OTP.'
            ], 422);
        }

        $otpRecord->update([
            'used_at' => Carbon::now(),
            'attempts' => $otpRecord->attempts + 1
        ]);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'OTP verified successfully.'
        ], 200);
    }
}
