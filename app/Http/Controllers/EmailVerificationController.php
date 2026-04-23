<?php

namespace App\Http\Controllers;

use App\Services\MailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class EmailVerificationController extends Controller
{
    public function index()
    {
        return view('admin.mail.index');
    }
     public function verifyEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = $request->input('email');
        $apiKey = '864123896c709a5bcb6d1f99d76c89ceb8bbd39ab062081bb9b9afa5da97';

        $response = Http::get("https://api.quickemailverification.com/v1/verify", [
            'email' => $email,
            'apikey' => $apiKey
        ]);

        $data = $response->json();
        return back()->with('success', '✅ This email is live.');
        // dd($data);
        $data['result'] === 'valid';
        if ($data['result'] === 'valid') {
            return back()->with('success', '✅ This email is live.');
        } elseif ($data['result'] === 'invalid') {
            return back()->with('error', '❌ This email is rejected.');
        } elseif ($data['result'] === 'accept_all') {
            return back()->with('warning', '⚠️ This domain accepts all emails (catch-all).');
        }

        return back()->with('error', '⚠️ Unable to verify this email.');
    }

    public function smtp_email_verification(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $toEmail = $request->input('email');
        $subject = 'Email Verification Check';
        $message = 'This is a test to verify if this email exists on SMTP level.';

        // Call mail() from MailService
        $mailResponse = (new MailService)->mail($toEmail, $subject, $message)->getData(true);
        dd($mailResponse);
        if ($mailResponse['http_code'] == 200) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Email appears to be valid. SMTP API accepted the request.',
                'debug_response' => $mailResponse['response'],
            ]);
        } else {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Email not accepted by SMTP API.',
                'debug_response' => $mailResponse,
            ]);
        }
    }
}
