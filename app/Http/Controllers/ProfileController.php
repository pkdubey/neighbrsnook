<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
public function show(Request $request)
{
    Log::info('=== PROFILE CONTROLLER START ===', [
        'has_token' => $request->has('token'),
        'has_session' => Auth::check(),
        'session_id' => session()->getId(),
        'ip' => $request->ip(),
        'user_agent' => $request->userAgent(),
        'full_url' => $request->fullUrl(),
        'all_params' => $request->all(),
        'has_digilocker_completed' => $request->has('digilocker_completed'),
        'has_signature' => $request->has('signature'),
        'session_data' => array_keys(session()->all())
    ]);

    $user = null;
    
    // **Check for signed DigiLocker completion URL**
    if ($request->has('digilocker_completed') && $request->has('signature')) {
        try {
            // Verify the signed URL
            if (!$request->hasValidSignature()) {
                Log::warning('Invalid signature for DigiLocker completion URL');
                return redirect('/login')->with('error', 'Invalid verification link.');
            }
            
            $userId = $request->input('user_id');
            $user = User::find($userId);
            
            if ($user) {
                // Login the user
                Auth::login($user, true);
                
                // Set session flags
                session([
                    'user_id' => $user->id,
                    'user_email' => $user->email,
                    'digilocker_completed' => true,
                    'digilocker_just_completed' => true
                ]);
                
                Log::info('User authenticated via signed DigiLocker URL', [
                    'user_id' => $user->id,
                    'digilocker_verified' => $user->digilocker_verified
                ]);
                
                // Redirect to clean profile URL
                return redirect()->route('profile');
            }
        } catch (\Exception $e) {
            Log::error('Error processing signed URL', ['error' => $e->getMessage()]);
        }
    }
    
    // **Check session for DigiLocker completion**
    if (session()->has('digilocker_just_completed') && !Auth::check()) {
        $userId = session('user_id');
        if ($userId) {
            $user = User::find($userId);
            if ($user) {
                Auth::login($user, true);
                Log::info('User logged in from session after DigiLocker', [
                    'user_id' => $user->id,
                    'digilocker_verified' => $user->digilocker_verified
                ]);
            }
        }
        session()->forget('digilocker_just_completed');
    }
    
    // 1. If already logged in via session
    if (Auth::check()) {
        $user = Auth::user();
        Log::info('User authenticated via session', [
            'user_id' => $user->id,
            'email' => $user->email,
            'digilocker_verified' => $user->digilocker_verified
        ]);
    }
    
    // 2. Try token from URL (for direct links)
    if (!$user && $request->has('token')) {
        Log::info('Token authentication attempt', [
            'has_token' => true,
            'token_length' => strlen($request->input('token'))
        ]);

        $token = $request->input('token');
        $user = $this->authenticateWithToken($token);

        if ($user) {
            Auth::login($user, true);
            Log::info('User authenticated via token', ['user_id' => $user->id]);
            
            // Clear token from URL
            $cleanUrl = str_replace(['?token=' . $token, '&token=' . $token], '', $request->fullUrl());
            if ($cleanUrl !== $request->fullUrl()) {
                return redirect($cleanUrl);
            }
        }
    }

    // 3. Try Bearer token from Authorization header
    if (!$user && $request->hasHeader('Authorization')) {
        $authHeader = $request->header('Authorization');
        if ($authHeader && strpos($authHeader, 'Bearer ') === 0) {
            $token = str_replace('Bearer ', '', $authHeader);
            Log::debug('Trying Bearer token from header', ['token_length' => strlen($token)]);
            $user = $this->authenticateWithToken($token);
            if ($user) {
                Auth::login($user, true);
                Log::info('User authenticated via Bearer token', ['user_id' => $user->id]);
            }
        }
    }

    // If no user found
    if (!$user) {
        Log::warning('No authenticated user found', [
            'has_token' => $request->has('token'),
            'has_session' => Auth::check(),
            'session_has_user_id' => session()->has('user_id'),
            'url' => $request->fullUrl()
        ]);
        
        // Redirect to login but keep any token for auto-login
        if ($request->has('token')) {
            return redirect('/login?token=' . urlencode($request->input('token')))
                ->with('error', 'Please login to view your profile.');
        }
        
        return redirect('/login')->with('error', 'Please login to view your profile.');
    }

    Log::info('User authenticated successfully', [
        'user_id' => $user->id,
        'email' => $user->email,
        'digilocker_verified' => $user->digilocker_verified ?? false,
        'auth_check' => Auth::check(),
        'session_id' => session()->getId()
    ]);

    // Refresh user data if just completed DigiLocker
    if (session()->has('digilocker_just_completed')) {
        $user->refresh();
        session()->forget('digilocker_just_completed');
        Log::info('User data refreshed after DigiLocker', [
            'user_id' => $user->id,
            'digilocker_verified' => $user->digilocker_verified
        ]);
    }

    // Get DigiLocker data
    $digilockerData = $user->digilocker_kyc_data ?? [];
    $documents = $user->digilocker_documents ?? [];

    // Check referral eligibility
    $referralEligibility = ['can_refer' => false, 'message' => '', 'reason_code' => ''];
    if (method_exists($user, 'canRefer')) {
        try {
            $referralEligibility = $user->canRefer();
        } catch (\Exception $e) {
            \Log::error('Error checking referral eligibility', ['error' => $e->getMessage()]);
            $referralEligibility = [
                'can_refer' => false,
                'message' => 'Unable to check referral status',
                'reason_code' => 'error'
            ];
        }
    }

    // Check documents
    $userDocuments = $user->documents ?? [];
    $hasDocuments = false;

    foreach ($userDocuments as $document) {
        if (!empty($document) && $document !== '[]') {
            $hasDocuments = true;
            break;
        }
    }

    Log::info('=== PROFILE CONTROLLER END ===', ['user_id' => $user->id]);

    return view('profile', [
        'user' => $user,
        'digilockerData' => $digilockerData,
        'documents' => $documents,
        'referralEligibility' => $referralEligibility,
        'isVerifiedViaDigiLocker' => $user->digilocker_verified ?? false,
        'hasDocuments' => $hasDocuments,
        'userDocuments' => $userDocuments,
    ]);
}	
	/**
 * Authenticate user with token
 */
private function authenticateWithToken($token)
{
    try {
        Log::debug('=== AUTHENTICATE WITH TOKEN START ===', [
            'token_length' => strlen($token),
            'token_first_50' => substr($token, 0, 50),
            'token_last_20' => substr($token, -20)
        ]);
        
        // Clean token (remove any extra characters)
        $token = trim($token);
        
        // FIRST try: JWT token (this is what you're passing)
        try {
            Log::debug('Attempting JWT authentication...');
            $payload = JWTAuth::setToken($token)->getPayload();
            $userId = $payload->get('sub');
            
            Log::debug('JWT payload decoded', [
                'user_id' => $userId,
                'exp' => $payload->get('exp'),
                'iat' => $payload->get('iat'),
                'exp_time' => date('Y-m-d H:i:s', $payload->get('exp')),
                'current_time' => date('Y-m-d H:i:s', time())
            ]);
            
            // Check if token is expired
            if ($payload->get('exp') < time()) {
                Log::warning('JWT token expired', [
                    'expired_at' => date('Y-m-d H:i:s', $payload->get('exp')),
                    'current_time' => date('Y-m-d H:i:s', time())
                ]);
                return null;
            }
            
            $user = User::find($userId);
            if ($user) {
                Log::info('User authenticated via JWT token', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'token_type' => 'jwt'
                ]);
                return $user;
            } else {
                Log::warning('User not found for JWT user_id', ['user_id' => $userId]);
            }
        } catch (JWTException $e) {
            Log::debug('JWT validation failed', [
                'error' => $e->getMessage(),
                'error_class' => get_class($e)
            ]);
        } catch (\Exception $e) {
            Log::debug('Error with JWT token', [
                'error' => $e->getMessage(),
                'error_class' => get_class($e)
            ]);
        }
        
        // Rest of the code remains the same...
        
        Log::warning('All token authentication methods failed', [
            'token_preview' => substr($token, 0, 100),
            'token_length' => strlen($token)
        ]);
        
        return null;
        
    } catch (\Exception $e) {
        Log::error('Error authenticating with token', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return null;
    }
}
   
	/**
     * Temporary debug method for testing
     */
    public function debugSession(Request $request)
    {
        Log::info('Session Debug', [
            'session_id' => session()->getId(),
            'auth_check' => Auth::check(),
            'session_data' => session()->all(),
            'cookies' => $request->cookie(),
            'has_token' => $request->has('token')
        ]);
        
        if ($request->has('token')) {
            $token = $request->input('token');
            $user = $this->authenticateWithToken($token);
            
            return response()->json([
                'session_id' => session()->getId(),
                'authenticated' => Auth::check(),
                'user_from_token' => $user ? ['id' => $user->id, 'email' => $user->email] : null,
                'token_length' => strlen($token),
                'token_preview' => substr($token, 0, 30)
            ]);
        }
        
        return response()->json([
            'session_id' => session()->getId(),
            'authenticated' => Auth::check(),
            'user' => Auth::check() ? Auth::user()->only(['id', 'email']) : null,
            'session_data_keys' => array_keys(session()->all())
        ]);
    }
}