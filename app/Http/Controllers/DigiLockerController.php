<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\Approval;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;

class DigiLockerController extends Controller
{
    /**
     * Show a message if user is not authenticated
     */
    public function __construct()
    {
        // Don't apply auth middleware here, handle it manually in methods
    }

    /**
     * Store verification attempt in cache
     */
    private function storeVerificationAttempt($userId, $status, $data = [])
    {
        $cacheKey = 'digilocker_attempt_' . $userId;
        $attemptData = [
            'user_id' => $userId,
            'status' => $status,
            'updated_at' => now()->toDateTimeString()
        ];

        if ($status === 'processing') {
            $attemptData['started_at'] = now()->toDateTimeString();
        } elseif ($status === 'failed') {
            $attemptData['failed_at'] = now()->toDateTimeString();
            $attemptData['error'] = $data['error'] ?? 'Unknown error';
            $attemptData['error_code'] = $data['error_code'] ?? 'UNKNOWN_ERROR';
        } elseif ($status === 'success') {
            $attemptData['completed_at'] = now()->toDateTimeString();
            $attemptData['documents_count'] = $data['documents_count'] ?? 0;
            $attemptData['kyc_data_fetched'] = $data['kyc_data_fetched'] ?? false;
        }

        Cache::put($cacheKey, $attemptData, 300); // Store for 5 minutes
    }

    /**
     * Check if a document is a PAN card
     */
    private function isPanCardDocument($document)
    {
        // Comprehensive list of PAN card identifiers
        $panPatterns = [
            'name_patterns' => [
                '/pan\s*card/i',
                '/permanent\s*account\s*number/i',
                '/income\s*tax/i',
                '/^pan$/i'
            ],
            'type_patterns' => [
                '/pan/i',
                '/income\s*tax/i'
            ],
            'issuer_patterns' => [
                '/income\s*tax/i',
                '/incometax/i',
                '/nsdl/i',
                '/uti/i'
            ],
            'uri_patterns' => [
                '/incometax/i',
                '/pan\./i',
                '/\/pan\//i'
            ]
        ];

        $documentName = $document['name'] ?? '';
        $documentType = $document['doctype'] ?? '';
        $documentIssuer = $document['issuer'] ?? '';
        $documentUri = $document['uri'] ?? '';

        // Check name patterns
        foreach ($panPatterns['name_patterns'] as $pattern) {
            if (preg_match($pattern, $documentName)) {
                return true;
            }
        }

        // Check type patterns
        foreach ($panPatterns['type_patterns'] as $pattern) {
            if (preg_match($pattern, $documentType)) {
                return true;
            }
        }

        // Check issuer patterns
        foreach ($panPatterns['issuer_patterns'] as $pattern) {
            if (preg_match($pattern, $documentIssuer)) {
                return true;
            }
        }

        // Check URI patterns
        foreach ($panPatterns['uri_patterns'] as $pattern) {
            if (preg_match($pattern, $documentUri)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get DigiLocker verification status for authenticated users
     * Returns: pending, success, or failed with details
     * ONLY FOR AUTHENTICATED USERS
     */
    public function verificationStatus(Request $request)
    {
        try {
            // Get authenticated user
            $user = Auth::user();

            if (!$user) {
                // Use AuthController's encryption method
                $errorResponse = AuthController::encryptdata([
                    'status' => false,
                    'code' => 401,
                    'message' => 'Authentication required. Please login first.',
                    'data' => [
                        'success' => false,
                        'message' => 'Authentication required. Please login first.',
                        'verification_status' => 'unauthorized'
                    ]
                ]);

                return response()->json([
                    'status' => false,
                    'code' => 401,
                    'message' => 'Authentication required. Please login first.',
                    'verification_status' => 'unauthorized', // Outside encrypted
                    'data' => $errorResponse
                ], 401);
            }

            // Define response structure
            $responseData = [
                'success' => true,
                'user_id' => $user->id,
                'email' => $user->email,
                'verification_status' => 'pending', // Default status
                'status_details' => null,
                'verification_timeline' => [],
                'last_checked' => now()->toDateTimeString()
            ];

            // Check for any recent DigiLocker attempts in cache
            $cacheKey = 'digilocker_attempt_' . $user->id;
            $recentAttempt = Cache::get($cacheKey);

            // Variable to store verification_status for outside response
            $outsideVerificationStatus = 'pending';
            $statusCode = 200;
            $message = 'No active verification found';

            // CASE 1: User is already verified via DigiLocker (SUCCESS)
            if ($user->digilocker_verified) {
                $responseData['verification_status'] = 'success';
                $outsideVerificationStatus = 'success';
                $message = 'success';
                $responseData['status_details'] = [
                    'message' => 'DigiLocker verification completed successfully',
                    'verification_date' => $user->digilocker_verified_at,
                    'third_step_completed' => (bool) $user->third_step,
                    'third_step_at' => $user->third_step_at,
                    'documents_fetched' => false,
                    'kyc_data_fetched' => false,
                    'documents_count' => 0
                ];

                // Add timeline
                $responseData['verification_timeline'][] = [
                    'event' => 'verified',
                    'timestamp' => $user->digilocker_verified_at,
                    'description' => 'User verified via DigiLocker'
                ];

                if ($user->third_step_at) {
                    $responseData['verification_timeline'][] = [
                        'event' => 'third_step_completed',
                        'timestamp' => $user->third_step_at,
                        'description' => 'Third step marked as completed'
                    ];
                }

                // Check if documents were fetched
                if (!empty($user->digilocker_kyc_data)) {
                    $digilockerData = $user->digilocker_kyc_data;
                    $documents = $user->digilocker_documents ?? ['items' => []];

                    $responseData['status_details']['documents_fetched'] = true;
                    $responseData['status_details']['kyc_data_fetched'] = !empty($digilockerData['kyc_data']);
                    $responseData['status_details']['documents_count'] = isset($documents['items']) ? count($documents['items']) : 0;

                    // Add to timeline
                    $responseData['verification_timeline'][] = [
                        'event' => 'documents_fetched',
                        'timestamp' => $user->digilocker_verified_at,
                        'description' => $responseData['status_details']['documents_count'] . ' document(s) fetched from DigiLocker'
                    ];
                }

                // Encrypt using AuthController's method
                $encryptedData = AuthController::encryptdata([
                    'status' => true,
                    'code' => 200,
                    'message' => 'success',
                    'data' => $responseData
                ]);

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'success',
                    'verification_status' => $outsideVerificationStatus, // Outside encrypted
                    'data' => $encryptedData
                ], 200);
            }

            // CASE 2: Check cache for recent failed attempts
            if ($recentAttempt && isset($recentAttempt['status']) && $recentAttempt['status'] === 'failed') {
                $responseData['verification_status'] = 'failed';
                $outsideVerificationStatus = 'failed';
                $message = 'DigiLocker verification failed';
                $statusCode = 400;

                $responseData['status_details'] = [
                    'message' => 'DigiLocker verification failed',
                    'error' => $recentAttempt['error'] ?? 'Unknown error',
                    'error_code' => $recentAttempt['error_code'] ?? 'UNKNOWN_ERROR',
                    'failed_at' => $recentAttempt['failed_at'] ?? now()->toDateTimeString(),
                    'suggestion' => 'Please try again or contact support'
                ];

                $responseData['verification_timeline'][] = [
                    'event' => 'verification_failed',
                    'timestamp' => $recentAttempt['failed_at'] ?? now()->toDateTimeString(),
                    'description' => 'DigiLocker verification failed: ' . ($recentAttempt['error'] ?? 'Unknown error')
                ];

                // Clear the failed attempt cache after returning
                Cache::forget($cacheKey);

                // Encrypt using AuthController's method
                $encryptedData = AuthController::encryptdata([
                    'status' => false,
                    'code' => 400,
                    'message' => 'DigiLocker verification failed',
                    'data' => $responseData
                ]);

                return response()->json([
                    'status' => false,
                    'code' => 400,
                    'message' => 'DigiLocker verification failed',
                    'verification_status' => $outsideVerificationStatus, // Outside encrypted
                    'data' => $encryptedData
                ], 400);
            }

            // CASE 3: Check if there's a pending verification in cache
            if ($recentAttempt && isset($recentAttempt['status']) && $recentAttempt['status'] === 'processing') {
                $responseData['verification_status'] = 'pending';
                $outsideVerificationStatus = 'pending';
                $message = 'Verification in progress';

                $responseData['status_details'] = [
                    'message' => 'DigiLocker verification is in progress',
                    'started_at' => $recentAttempt['started_at'] ?? now()->toDateTimeString(),
                    'elapsed_seconds' => now()->diffInSeconds($recentAttempt['started_at'] ?? now()),
                    'polling_suggestion' => 'Please wait and poll again in a few seconds',
                    'estimated_time' => 'Usually takes 30-60 seconds'
                ];

                $responseData['verification_timeline'][] = [
                    'event' => 'verification_started',
                    'timestamp' => $recentAttempt['started_at'] ?? now()->toDateTimeString(),
                    'description' => 'DigiLocker verification process started'
                ];

                // Encrypt using AuthController's method
                $encryptedData = AuthController::encryptdata([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Verification in progress',
                    'data' => $responseData
                ]);

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Verification in progress',
                    'verification_status' => $outsideVerificationStatus, // Outside encrypted
                    'data' => $encryptedData
                ], 200);
            }

            // CASE 4: No recent attempts found - status is pending
            $responseData['verification_status'] = 'pending';
            $outsideVerificationStatus = 'pending';

            $responseData['status_details'] = [
                'message' => 'No active DigiLocker verification found',
                'suggestion' => 'Start DigiLocker verification process first',
                'next_step' => 'Call /digilocker/initiate to start verification',
                'required_actions' => [
                    '1. Call /digilocker/initiate endpoint',
                    '2. Complete DigiLocker authentication',
                    '3. Wait for callback and poll this endpoint'
                ]
            ];

            // Encrypt using AuthController's method
            $encryptedData = AuthController::encryptdata([
                'status' => true,
                'code' => 200,
                'message' => 'No active verification found',
                'data' => $responseData
            ]);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'No active verification found',
                'verification_status' => $outsideVerificationStatus, // Outside encrypted
                'data' => $encryptedData
            ], 200);

        } catch (\Exception $e) {
            // Encrypt error response using AuthController's method
            $errorData = AuthController::encryptdata([
                'status' => false,
                'code' => 500,
                'message' => 'Error checking verification status: ' . $e->getMessage(),
                'data' => [
                    'success' => false,
                    'message' => 'Error checking verification status: ' . $e->getMessage(),
                    'verification_status' => 'error',
                    'status_details' => [
                        'error' => $e->getMessage(),
                        'error_code' => 'SERVER_ERROR',
                        'suggestion' => 'Please try again or contact support'
                    ]
                ]
            ]);

            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Error checking verification status: ' . $e->getMessage(),
                'verification_status' => 'error', // Outside encrypted
                'data' => $errorData
            ], 500);
        }
    }

    /**
     * Get DigiLocker verification status for authenticated users
     * Returns: pending, success, or failed with details
     * ONLY FOR AUTHENTICATED USERS
     */
    public function verificationStatusWithFetchDetails(Request $request)
    {
        try {
            // Get authenticated user
            $user = Auth::user();

            if (!$user) {
                // Use AuthController's encryption method
                $errorResponse = AuthController::encryptdata([
                    'status' => false,
                    'code' => 401,
                    'message' => 'Authentication required. Please login first.',
                    'data' => [
                        'success' => false,
                        'message' => 'Authentication required. Please login first.',
                        'verification_status' => 'unauthorized'
                    ]
                ]);

                return response()->json([
                    'status' => false,
                    'code' => 401,
                    'message' => 'Authentication required. Please login first.',
                    'data' => $errorResponse
                ], 401);
            }

            // Define response structure
            $responseData = [
                'success' => true,
                'user_id' => $user->id,
                'email' => $user->email,
                'verification_status' => 'pending', // Default status
                'status_details' => null,
                'verification_timeline' => [],
                'last_checked' => now()->toDateTimeString()
            ];

            // Check for any recent DigiLocker attempts in cache
            $cacheKey = 'digilocker_attempt_' . $user->id;
            $recentAttempt = Cache::get($cacheKey);

            // CASE 1: User is already verified via DigiLocker (SUCCESS)
            if ($user->digilocker_verified) {
                $responseData['verification_status'] = 'success';
                $responseData['status_details'] = [
                    'message' => 'DigiLocker verification completed successfully',
                    'verification_date' => $user->digilocker_verified_at,
                    'third_step_completed' => (bool) $user->third_step,
                    'third_step_at' => $user->third_step_at,
                    'documents_fetched' => false,
                    'kyc_data_fetched' => false,
                    'documents_count' => 0,
                    'extracted_data' => []
                ];

                // Add timeline
                $responseData['verification_timeline'][] = [
                    'event' => 'verified',
                    'timestamp' => $user->digilocker_verified_at,
                    'description' => 'User verified via DigiLocker'
                ];

                if ($user->third_step_at) {
                    $responseData['verification_timeline'][] = [
                        'event' => 'third_step_completed',
                        'timestamp' => $user->third_step_at,
                        'description' => 'Third step marked as completed'
                    ];
                }

                // Check if documents were fetched
                if (!empty($user->digilocker_kyc_data)) {
                    $digilockerData = $user->digilocker_kyc_data;
                    $documents = $user->digilocker_documents ?? ['items' => []];

                    $responseData['status_details']['documents_fetched'] = true;
                    $responseData['status_details']['kyc_data_fetched'] = !empty($digilockerData['kyc_data']);
                    $responseData['status_details']['documents_count'] = isset($documents['items']) ? count($documents['items']) : 0;

                    // Add to timeline
                    $responseData['verification_timeline'][] = [
                        'event' => 'documents_fetched',
                        'timestamp' => $user->digilocker_verified_at,
                        'description' => $responseData['status_details']['documents_count'] . ' document(s) fetched from DigiLocker'
                    ];

                    // Check what data was extracted
                    if (!empty($digilockerData['kyc_data'])) {
                        $kycData = $digilockerData['kyc_data'];
                        $extractedData = [
                            'has_name' => isset($kycData['name']) || isset($kycData['full_name']),
                            'has_dob' => isset($kycData['dob']),
                            'has_aadhar' => isset($kycData['uid']),
                            'has_gender' => isset($kycData['gender']),
                            'has_address' => isset($kycData['address']) || isset($kycData['co']) || isset($kycData['house'])
                        ];

                        $responseData['status_details']['extracted_data'] = $extractedData;

                        // Add extraction details to timeline
                        foreach ($extractedData as $field => $extracted) {
                            if ($extracted) {
                                $responseData['verification_timeline'][] = [
                                    'event' => 'data_extracted',
                                    'timestamp' => $user->digilocker_verified_at,
                                    'description' => ucfirst(str_replace('has_', '', $field)) . ' extracted from KYC data'
                                ];
                            }
                        }
                    }

                    // Check if any documents were downloaded
                    $downloadedDocs = $user->digilocker_downloaded_documents ?? [];
                    $responseData['status_details']['documents_downloaded'] = count($downloadedDocs);

                    if (count($downloadedDocs) > 0) {
                        $responseData['verification_timeline'][] = [
                            'event' => 'documents_downloaded',
                            'timestamp' => $user->digilocker_verified_at,
                            'description' => count($downloadedDocs) . ' document(s) downloaded and saved'
                        ];
                    }
                }

                // Get approval record
                $approval = Approval::where('user_id', $user->id)->first();
                if ($approval) {
                    $responseData['status_details']['approval_record'] = [
                        'name_verified' => (bool) $approval->name,
                        'dob_verified' => (bool) $approval->dob,
                        'address_verified' => (bool) $approval->address,
                        'verified_by' => $approval->verified_by,
                        'verified_at' => $approval->created_at,
                        'remarks' => $approval->remarks
                    ];

                    $responseData['verification_timeline'][] = [
                        'event' => 'approval_created',
                        'timestamp' => $approval->created_at,
                        'description' => 'Approval record created in database'
                    ];
                }

                // Encrypt using AuthController's method
                $encryptedData = AuthController::encryptdata([
                    'status' => true,
                    'code' => 200,
                    'message' => 'success',
                    'data' => $responseData
                ]);

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'success',
                    'data' => $encryptedData
                ], 200);
            }

            // CASE 2: Check cache for recent failed attempts
            if ($recentAttempt && isset($recentAttempt['status']) && $recentAttempt['status'] === 'failed') {
                $responseData['verification_status'] = 'failed';
                $responseData['status_details'] = [
                    'message' => 'DigiLocker verification failed',
                    'error' => $recentAttempt['error'] ?? 'Unknown error',
                    'error_code' => $recentAttempt['error_code'] ?? 'UNKNOWN_ERROR',
                    'failed_at' => $recentAttempt['failed_at'] ?? now()->toDateTimeString(),
                    'suggestion' => 'Please try again or contact support'
                ];

                $responseData['verification_timeline'][] = [
                    'event' => 'verification_failed',
                    'timestamp' => $recentAttempt['failed_at'] ?? now()->toDateTimeString(),
                    'description' => 'DigiLocker verification failed: ' . ($recentAttempt['error'] ?? 'Unknown error')
                ];

                // Clear the failed attempt cache after returning
                Cache::forget($cacheKey);

                // Encrypt using AuthController's method
                $encryptedData = AuthController::encryptdata([
                    'status' => false,
                    'code' => 400,
                    'message' => 'DigiLocker verification failed',
                    'data' => $responseData
                ]);

                return response()->json([
                    'status' => false,
                    'code' => 400,
                    'message' => 'DigiLocker verification failed',
                    'data' => $encryptedData
                ], 400);
            }

            // CASE 3: Check if there's a pending verification in cache
            if ($recentAttempt && isset($recentAttempt['status']) && $recentAttempt['status'] === 'processing') {
                $responseData['verification_status'] = 'pending';
                $responseData['status_details'] = [
                    'message' => 'DigiLocker verification is in progress',
                    'started_at' => $recentAttempt['started_at'] ?? now()->toDateTimeString(),
                    'elapsed_seconds' => now()->diffInSeconds($recentAttempt['started_at'] ?? now()),
                    'polling_suggestion' => 'Please wait and poll again in a few seconds',
                    'estimated_time' => 'Usually takes 30-60 seconds'
                ];

                $responseData['verification_timeline'][] = [
                    'event' => 'verification_started',
                    'timestamp' => $recentAttempt['started_at'] ?? now()->toDateTimeString(),
                    'description' => 'DigiLocker verification process started'
                ];

                // Encrypt using AuthController's method
                $encryptedData = AuthController::encryptdata([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Verification in progress',
                    'data' => $responseData
                ]);

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Verification in progress',
                    'data' => $encryptedData
                ], 200);
            }

            // CASE 4: No recent attempts found - status is pending
            $responseData['verification_status'] = 'pending';
            $responseData['status_details'] = [
                'message' => 'No active DigiLocker verification found',
                'suggestion' => 'Start DigiLocker verification process first',
                'next_step' => 'Call /digilocker/initiate to start verification',
                'required_actions' => [
                    '1. Call /digilocker/initiate endpoint',
                    '2. Complete DigiLocker authentication',
                    '3. Wait for callback and poll this endpoint'
                ]
            ];

            // Encrypt using AuthController's method
            $encryptedData = AuthController::encryptdata([
                'status' => true,
                'code' => 200,
                'message' => 'No active verification found',
                'data' => $responseData
            ]);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'No active verification found',
                'data' => $encryptedData
            ], 200);

        } catch (\Exception $e) {
            // Encrypt error response using AuthController's method
            $errorData = AuthController::encryptdata([
                'status' => false,
                'code' => 500,
                'message' => 'Error checking verification status: ' . $e->getMessage(),
                'data' => [
                    'success' => false,
                    'message' => 'Error checking verification status: ' . $e->getMessage(),
                    'verification_status' => 'error',
                    'status_details' => [
                        'error' => $e->getMessage(),
                        'error_code' => 'SERVER_ERROR',
                        'suggestion' => 'Please try again or contact support'
                    ]
                ]
            ]);

            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Error checking verification status: ' . $e->getMessage(),
                'data' => $errorData
            ], 500);
        }
    }

    /**
     * Check if request is from mobile app
     */
    private function isMobileAppRequest(Request $request)
    {
        // Check for custom headers used by mobile apps
        $userAgent = $request->userAgent() ?? '';
        $hasAppHeader = $request->hasHeader('X-Mobile-App') ||
            $request->hasHeader('X-App-Version') ||
            $request->hasHeader('X-Platform');

        // Check User-Agent for mobile app patterns
        $isMobileAppUserAgent = preg_match('/(neighbrsnook|mobile-app)/i', $userAgent) &&
            !preg_match('/(chrome|safari|firefox|edge|msie|trident)/i', $userAgent);

        // Check if it's an API request with specific mobile parameters
        $isApiWithMobileParams = $request->is('api/*') &&
            ($request->has('mobile_app') ||
                $request->has('platform'));

        return $hasAppHeader || $isMobileAppUserAgent || $isApiWithMobileParams;
    }

    /**
     * Get platform from request (android/ios)
     */
    private function getPlatformFromRequest(Request $request)
    {
        if ($request->hasHeader('X-Platform')) {
            return strtolower($request->header('X-Platform'));
        }

        if ($request->has('platform')) {
            return strtolower($request->input('platform'));
        }

        $userAgent = $request->userAgent() ?? '';
        if (preg_match('/android/i', $userAgent)) {
            return 'android';
        } elseif (preg_match('/(iphone|ipad|ipod)/i', $userAgent)) {
            return 'ios';
        }

        return 'unknown';
    }

    /**
     * Get mobile deep link redirect URI based on platform
     */
    private function getMobileRedirectUri($platform = 'android')
    {
        $baseDeepLink = env('DIGILOCKER_APP_CALLBACK_ANDROID', 'neighbrsnook://digilocker/callback');

        if ($platform === 'ios') {
            $baseDeepLink = env('DIGILOCKER_APP_CALLBACK_IOS', 'neighbrsnook://digilocker/callback');
        }

        // Add scheme prefix if not present
        if (!preg_match('/^[a-z]+:\/\//i', $baseDeepLink)) {
            $baseDeepLink = 'neighbrsnook://' . ltrim($baseDeepLink, '/');
        }

        return $baseDeepLink;
    }

    /**
     * Generate deep link for mobile app
     */
    public function generateDeeplink(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication required',
                    'verification_status' => 'unauthorized'
                ], 401);
            }

            // Check if already verified
            if ($user->digilocker_verified) {
                return response()->json([
                    'success' => true,
                    'message' => 'Already verified via DigiLocker',
                    'already_verified' => true,
                    'verification_date' => $user->digilocker_verified_at,
                    'verification_status' => 'success'
                ]);
            }

            // Get platform from request
            $platform = $this->getPlatformFromRequest($request);

            // Generate state and code verifier
            $state = bin2hex(random_bytes(16));
            $codeVerifier = bin2hex(random_bytes(32));
            $nonce = bin2hex(random_bytes(16));

            // Store in cache with user-specific key
            $cacheKey = 'digilocker_mobile_' . $state . '_' . $user->id;
            $cacheData = [
                'state' => $state,
                'code_verifier' => $codeVerifier,
                'nonce' => $nonce,
                'user_id' => $user->id,
                'platform' => $platform,
                'timestamp' => now()->timestamp,
                'is_mobile' => true,
                'user_agent' => $request->userAgent()
            ];

            Cache::put($cacheKey, $cacheData, 600);

            // Generate code challenge
            $codeChallenge = $this->generateCodeChallenge($codeVerifier);

            // Build authorization URL with mobile redirect URI
            $baseUrl = env('DIGILOCKER_BASE_URL', 'https://digilocker.meripehchaan.gov.in/public/oauth2');
            $redirectUri = $this->getMobileRedirectUri($platform);

            $authParams = [
                'response_type' => 'code',
                'client_id' => env('DIGILOCKER_CLIENT_ID'),
                'redirect_uri' => $redirectUri,
                'state' => $state,
                'code_challenge' => $codeChallenge,
                'code_challenge_method' => 'S256',
                'nonce' => $nonce,
            ];

            $authUrl = $baseUrl . '/authorize?' . http_build_query($authParams);

            // Store processing status
            $this->storeVerificationAttempt($user->id, 'processing');

            Log::info('Generated mobile deep link', [
                'user_id' => $user->id,
                'platform' => $platform,
                'auth_url' => $authUrl,
                'redirect_uri' => $redirectUri,
                'state' => $state
            ]);

            return response()->json([
                'success' => true,
                'auth_url' => $authUrl,
                'deep_link' => $this->createUniversalLink($authUrl, $platform),
                'state' => $state,
                'user_id' => $user->id,
                'platform' => $platform,
                'redirect_uri' => $redirectUri,
                'verification_status' => 'processing',
                'status_endpoint' => url('/api/digilocker/verification-status'),
                'polling_interval' => 5, // seconds
                'instructions' => [
                    '1. Open this URL in device browser or webview',
                    '2. Complete DigiLocker authentication',
                    '3. You will be redirected back to the app',
                    '4. Poll verification status endpoint'
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error generating deep link', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to generate deep link: ' . $e->getMessage(),
                'verification_status' => 'failed',
                'error_code' => 'DEEPLINK_GENERATION_ERROR'
            ], 500);
        }
    }

    /**
     * Generate universal link for mobile apps
     */
    private function createUniversalLink($authUrl, $platform)
    {
        // For iOS, we can use a universal link that opens the app
        if ($platform === 'ios') {
            // Create a page that redirects to the app with the auth URL
            $universalLink = url('/digilocker/redirect?url=' . urlencode($authUrl));
            return $universalLink;
        }

        // For Android, use intent URL
        if ($platform === 'android') {
            // Android intent URL format
            $intentUrl = "intent://digilocker/auth#Intent;" .
                "package=com.app_neighbrsnook;" .
                "scheme=neighbrsnook;" .
                "action=android.intent.action.VIEW;" .
                "category=android.intent.category.BROWSABLE;" .
                "S.browser_fallback_url=" . urlencode($authUrl) . ";" .
                "end";
            return $intentUrl;
        }

        return $authUrl;
    }

    /**
     * Mobile redirect page - opens app or falls back to browser
     */
    public function mobileRedirect(Request $request)
    {
        $authUrl = urldecode($request->input('auth_url'));
        $state = $request->input('state');
        $userId = $request->input('user_id');
        $platform = $request->input('platform', 'android');

        // For iOS, create a universal link
        if ($platform === 'ios') {
            $deepLink = $this->getMobileRedirectUri('ios') . '?state=' . $state . '&user_id=' . $userId;

            // Create a page that tries to open the app first, then falls back to browser
            return view('digilocker.mobile_redirect', [
                'deepLink' => $deepLink,
                'authUrl' => $authUrl,
                'platform' => $platform,
                'state' => $state,
                'userId' => $userId
            ]);
        }

        // For Android, use intent URL
        $intentUrl = "intent://digilocker/auth#Intent;" .
            "package=com.app_neighbrsnook;" .
            "scheme=neighbrsnook;" .
            "action=android.intent.action.VIEW;" .
            "category=android.intent.category.BROWSABLE;" .
            "S.browser_fallback_url=" . urlencode($authUrl) . ";" .
            "end";

        return view('digilocker.mobile_redirect', [
            'deepLink' => $intentUrl,
            'authUrl' => $authUrl,
            'platform' => $platform,
            'state' => $state,
            'userId' => $userId
        ]);
    }

    /**
     * Mobile success page - shown after successful verification
     */
    public function mobileSuccess(Request $request)
    {
        $userId = $request->input('user_id');
        $state = $request->input('state');
        $platform = $request->input('platform', 'android');

        $user = User::find($userId);

        if (!$user) {
            return view('digilocker.mobile_error', [
                'message' => 'User not found',
                'platform' => $platform
            ]);
        }

        return view('digilocker.mobile_success', [
            'user' => $user,
            'platform' => $platform,
            'state' => $state,
            'deepLink' => 'neighbrsnook://verification/success?user_id=' . $userId . '&state=' . $state
        ]);
    }

    /**
     * App redirect handler - for when app opens the deep link
     */
    public function appRedirect(Request $request)
    {
        // This route is called when the app opens the deep link
        $state = $request->input('state');
        $userId = $request->input('user_id');

        // Retrieve the original auth URL from cache
        $cacheKey = 'digilocker_auth_' . $state . '_' . $userId;
        $authUrl = Cache::get($cacheKey);

        if (!$authUrl) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Please restart the verification process.'
            ]);
        }

        // Redirect to DigiLocker auth URL
        return redirect($authUrl);
    }

    /**
     * Handle mobile app callback (for deep linking)
     */
    public function handleMobileCallback(Request $request)
    {
        try {
            Log::info('=== MOBILE DIGILOCKER CALLBACK START ===', [
                'has_code' => $request->has('code'),
                'has_state' => $request->has('state'),
                'has_error' => $request->has('error'),
                'all_params' => $request->all(),
                'user_agent' => $request->userAgent(),
                'is_mobile' => $this->isMobileAppRequest($request)
            ]);

            // Check for errors
            if ($request->has('error')) {
                $error = $request->error;
                $errorDescription = $request->error_description ?? 'Unknown error';

                Log::error('Mobile DigiLocker callback error', [
                    'error' => $error,
                    'error_description' => $errorDescription
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'DigiLocker error: ' . $errorDescription,
                    'error_code' => $error,
                    'verification_status' => 'failed'
                ], 400);
            }

            // Validate required parameters
            if (!$request->has('code') || !$request->has('state')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing required parameters: code and state are required',
                    'verification_status' => 'failed'
                ], 400);
            }

            $code = $request->code;
            $state = $request->state;

            // Find cached data for mobile
            $cacheKey = 'digilocker_mobile_' . $state;
            $cacheKeys = Cache::get('digilocker_states', []);

            foreach ($cacheKeys as $key) {
                if (strpos($key, $state) !== false && strpos($key, 'mobile')) {
                    $cacheData = Cache::get($key);
                    if ($cacheData && $cacheData['state'] === $state) {
                        Cache::forget($key);
                        break;
                    }
                }
            }

            if (!$cacheData) {
                // Try regular cache as fallback
                $cacheKey = 'digilocker_' . $state;
                $cacheData = Cache::get($cacheKey);
                if ($cacheData) {
                    Cache::forget($cacheKey);
                }
            }

            if (!$cacheData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session expired or invalid state',
                    'verification_status' => 'failed',
                    'suggestion' => 'Please restart the verification process'
                ], 400);
            }

            $userId = $cacheData['user_id'];
            $codeVerifier = $cacheData['code_verifier'];
            $platform = $cacheData['platform'] ?? 'unknown';

            // Get user
            $user = User::find($userId);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                    'verification_status' => 'failed'
                ], 404);
            }

            // Exchange code for token
            $tokenData = $this->exchangeCodeForToken($code, $codeVerifier);

            if (empty($tokenData['access_token'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to get access token from DigiLocker',
                    'verification_status' => 'failed'
                ], 500);
            }

            $accessToken = $tokenData['access_token'];

            // Fetch KYC data and documents
            $kycData = $this->fetchKycData($accessToken);
            $documents = $this->fetchDocuments($accessToken);

            // Download and save documents
            $downloadedDocuments = [];
            if (!empty($documents) && isset($documents['items'])) {
                $downloadedDocuments = $this->downloadAndSaveDocuments($user, $accessToken, $documents['items']);
            }

            // Save user data
            $this->saveDigiLockerData($user, $kycData, $documents, $downloadedDocuments, $tokenData);

            // Store success status
            $this->storeVerificationAttempt($user->id, 'success', [
                'documents_count' => isset($documents['items']) ? count($documents['items']) : 0,
                'kyc_data_fetched' => !empty($kycData)
            ]);

            Log::info('Mobile DigiLocker verification completed', [
                'user_id' => $user->id,
                'platform' => $platform,
                'has_documents' => !empty($documents),
                'documents_count' => isset($documents['items']) ? count($documents['items']) : 0
            ]);

            return response()->json([
                'success' => true,
                'message' => 'DigiLocker verification completed successfully',
                'verified' => true,
                'user_id' => $user->id,
                'verification_status' => 'success',
                'verified_at' => $user->digilocker_verified_at,
                'has_documents' => !empty($documents),
                'documents_count' => isset($documents['items']) ? count($documents['items']) : 0,
                'downloaded_count' => count($downloadedDocuments),
                'third_step_completed' => $user->third_step,
                'third_step_at' => $user->third_step_at,
                'redirect_url' => $this->getMobileSuccessRedirect($platform),
                'status_endpoint' => url('/api/digilocker/verification-status')
            ]);

        } catch (\Exception $e) {
            Log::error('Mobile DigiLocker callback error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Store failed status if we have user ID
            if (isset($user) && $user->id) {
                $this->storeVerificationAttempt($user->id, 'failed', [
                    'error' => $e->getMessage(),
                    'error_code' => 'MOBILE_CALLBACK_EXCEPTION'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Verification failed: ' . $e->getMessage(),
                'verification_status' => 'failed',
                'error_code' => 'MOBILE_CALLBACK_EXCEPTION'
            ], 500);
        }
    }

    /**
     * Get mobile success redirect URL
     */
    private function getMobileSuccessRedirect($platform)
    {
        if ($platform === 'ios') {
            return 'neighbrsnook://verification/success';
        } elseif ($platform === 'android') {
            return 'neighbrsnook://verification/success';
        }

        return 'neighbrsnook://home';
    }

    /**
     * Verify app token and return user data
     */
    public function verifyAppToken(Request $request)
    {
        try {
            $token = $request->input('token');

            if (empty($token)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token is required',
                    'verification_status' => 'unauthorized'
                ], 401);
            }

            $user = $this->getUserFromToken($token);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired token',
                    'verification_status' => 'unauthorized'
                ], 401);
            }

            // Return user verification status
            return response()->json([
                'success' => true,
                'user_id' => $user->id,
                'email' => $user->email,
                'digilocker_verified' => (bool) $user->digilocker_verified,
                'verification_status' => $user->digilocker_verified ? 'success' : 'pending',
                'verified_at' => $user->digilocker_verified_at,
                'third_step_completed' => (bool) $user->third_step,
                'third_step_at' => $user->third_step_at,
                'has_documents' => !empty($user->digilocker_documents),
                'documents_count' => isset($user->digilocker_documents['items']) ?
                    count($user->digilocker_documents['items']) : 0
            ]);

        } catch (\Exception $e) {
            Log::error('Error verifying app token', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Token verification failed: ' . $e->getMessage(),
                'verification_status' => 'error'
            ], 500);
        }
    }

    /**
     * Modified getRedirectUri to handle mobile vs web
     */
    private function getRedirectUri(Request $request = null, $platform = null)
    {
        // If platform is provided (for mobile), use mobile redirect URI
        if ($platform) {
            return $this->getMobileRedirectUri($platform);
        }

        // If request is provided and it's from mobile app, use mobile redirect URI
        if ($request && $this->isMobileAppRequest($request)) {
            $platform = $this->getPlatformFromRequest($request);
            return $this->getMobileRedirectUri($platform);
        }

        // Default web redirect URI
        $redirectUri = env('DIGILOCKER_REDIRECT_URI');
        if (empty($redirectUri)) {
            $redirectUri = url('/digilocker/callback');
        }

        // Ensure HTTPS for production
        if (app()->environment('production') && strpos($redirectUri, 'https://') !== 0) {
            $redirectUri = str_replace('http://', 'https://', $redirectUri);
        }

        return $redirectUri;
    }

    /**
     * Main initiate method - detects browser vs mobile and handles token
     */
    public function initiate(Request $request)
    {
        try {
            $user = null;
            $authMethod = 'unknown';
            $originalToken = null;
            $isMobileApp = $this->isMobileAppRequest($request);
            $platform = $this->getPlatformFromRequest($request);

            Log::info('=== DIGILOCKER INITIATE START ===', [
                'is_mobile_app' => $isMobileApp,
                'platform' => $platform,
                'has_token_param' => $request->has('token'),
                'has_auth_header' => $request->hasHeader('Authorization'),
                'is_browser' => $this->isBrowserRequest($request),
                'user_agent' => $request->userAgent(),
                'request_url' => $request->fullUrl()
            ]);

            // 1. First, check for token in URL parameter (for browser links)
            if ($request->has('token')) {
                $token = $request->input('token');
                $originalToken = $token;
                Log::debug('Found token in URL parameter', ['token_length' => strlen($token)]);
                $user = $this->getUserFromToken($token);
                if ($user) {
                    $authMethod = 'url_token';
                    Log::info('User authenticated via URL token', ['user_id' => $user->id]);
                }
            }

            // 2. Check for Bearer token in Authorization header (for API/mobile)
            if (!$user && $request->hasHeader('Authorization')) {
                $authHeader = $request->header('Authorization');
                if (strpos($authHeader, 'Bearer ') === 0) {
                    $token = str_replace('Bearer ', '', $authHeader);
                    $originalToken = $token;
                    Log::debug('Found Bearer token in header', ['token_length' => strlen($token)]);
                    $user = $this->getUserFromToken($token);
                    if ($user) {
                        $authMethod = 'bearer_token';
                        Log::info('User authenticated via Bearer token', ['user_id' => $user->id]);
                    }
                }
            }

            // 3. Check for session authentication (regular browser login)
            if (!$user && Auth::check()) {
                $user = Auth::user();
                $authMethod = 'session';
                Log::info('User authenticated via session', ['user_id' => $user->id]);
            }

            // If no user found after all attempts
            if (!$user) {
                Log::warning('No user authenticated', [
                    'auth_method' => $authMethod,
                    'has_session' => Auth::check(),
                    'is_mobile_app' => $isMobileApp
                ]);

                if ($this->isApiRequest($request) || $isMobileApp) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Authentication required. Please provide valid JWT token.',
                        'auth_methods' => [
                            'Bearer token in Authorization header',
                            'token parameter in query string'
                        ],
                        'verification_status' => 'unauthorized'
                    ], 401);
                }

                // For browser, redirect to login
                return redirect('/login')->with('error', 'Please login first to use DigiLocker.');
            }

            // Check if user is already verified via DigiLocker
            if ($user->digilocker_verified) {
                Log::info('User already verified via DigiLocker', ['user_id' => $user->id]);

                if ($this->isApiRequest($request) || $isMobileApp) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You are already verified with DigiLocker.',
                        'already_verified' => true,
                        'verification_date' => $user->digilocker_verified_at,
                        'verification_status' => 'success'
                    ]);
                }

                // Redirect to profile with token if needed
                $redirectUrl = $this->getAuthenticatedProfileUrl($user, $authMethod);
                return redirect($redirectUrl)->with('info', 'You are already verified with DigiLocker.');
            }

            // Store processing status
            $this->storeVerificationAttempt($user->id, 'processing');

            Log::info('DigiLocker Initiate - User authenticated', [
                'user_id' => $user->id,
                'email' => $user->email,
                'auth_method' => $authMethod,
                'is_browser' => $this->isBrowserRequest($request),
                'is_api' => $this->isApiRequest($request),
                'is_mobile_app' => $isMobileApp,
                'platform' => $platform
            ]);

            // Generate state and code verifier for PKCE
            $state = bin2hex(random_bytes(16));
            $codeVerifier = bin2hex(random_bytes(32));
            $nonce = bin2hex(random_bytes(16));

            // Validate environment
            $this->validateEnvironment();

            // Determine cache key based on request type
            $cachePrefix = $isMobileApp ? 'digilocker_mobile_' : 'digilocker_';
            $cacheKey = $cachePrefix . $state . '_' . $user->id;

            $cacheData = [
                'state' => $state,
                'code_verifier' => $codeVerifier,
                'nonce' => $nonce,
                'user_id' => $user->id,
                'timestamp' => now()->timestamp,
                'auth_method' => $authMethod,
                'is_browser' => $this->isBrowserRequest($request),
                'is_mobile' => $isMobileApp,
                'platform' => $platform,
                'user_agent' => $request->userAgent(),
                'original_token' => $originalToken
            ];

            Cache::put($cacheKey, $cacheData, 600);

            // Store cache key reference
            $cacheKeys = Cache::get('digilocker_states', []);
            $cacheKeys[] = $cacheKey;
            Cache::put('digilocker_states', array_unique($cacheKeys), 600);

            Log::debug('Cache stored', [
                'cache_key' => $cacheKey,
                'user_id' => $user->id,
                'is_mobile' => $isMobileApp,
                'platform' => $platform,
                'has_original_token' => !empty($originalToken)
            ]);

            // Also store in session for browser requests
            if ($this->isBrowserRequest($request) && !$isMobileApp) {
                session([
                    'digilocker_state' => $state,
                    'digilocker_user_id' => $user->id,
                    'digilocker_code_verifier' => $codeVerifier,
                    'digilocker_nonce' => $nonce,
                    'digilocker_auth_method' => $authMethod,
                    'digilocker_is_mobile' => $isMobileApp,
                    'digilocker_platform' => $platform,
                    'original_auth_token' => $originalToken
                ]);
                Log::debug('Session stored for browser request', [
                    'has_original_token' => !empty($originalToken),
                    'is_mobile' => $isMobileApp
                ]);
            }

            // Generate code challenge
            $codeChallenge = $this->generateCodeChallenge($codeVerifier);

            // Build authorization URL with appropriate redirect URI
            $baseUrl = env('DIGILOCKER_BASE_URL', 'https://digilocker.meripehchaan.gov.in/public/oauth2');
            $redirectUri = $this->getRedirectUri($request);

            $authParams = [
                'response_type' => 'code',
                'client_id' => env('DIGILOCKER_CLIENT_ID'),
                'redirect_uri' => $redirectUri,
                'state' => $state,
                'code_challenge' => $codeChallenge,
                'code_challenge_method' => 'S256',
                'nonce' => $nonce,
            ];

            $authUrl = $baseUrl . '/authorize?' . http_build_query($authParams);

            // Store auth URL in cache for mobile redirect
            if ($isMobileApp) {
                Cache::put('digilocker_auth_' . $state . '_' . $user->id, $authUrl, 600);
            }

            Log::info('=== REDIRECTING TO DIGILOCKER ===', [
                'base_url' => $baseUrl,
                'auth_url' => $authUrl,
                'user_id' => $user->id,
                'auth_method' => $authMethod,
                'is_browser' => $this->isBrowserRequest($request),
                'is_mobile' => $isMobileApp,
                'platform' => $platform,
                'state' => $state,
                'redirect_uri' => $redirectUri,
                'client_id_exists' => !empty(env('DIGILOCKER_CLIENT_ID'))
            ]);

            Log::info('=== DIGILOCKER INITIATE END ===');

            // Handle mobile app requests
            if ($isMobileApp) {
                $universalLink = $this->generateUniversalLink($authUrl, $platform, $state, $user->id);

                return response()->json([
                    'success' => true,
                    'auth_url' => $authUrl,
                    'universal_link' => $universalLink,
                    'deep_link' => $this->getMobileRedirectUri($platform) . '?state=' . $state . '&user_id=' . $user->id,
                    'state' => $state,
                    'user_id' => $user->id,
                    'auth_method' => $authMethod,
                    'platform' => $platform,
                    'redirect_uri' => $redirectUri,
                    'message' => 'Open the universal link in your device',
                    'verification_status' => 'processing',
                    'status_endpoint' => url('/api/digilocker/verification-status'),
                    'polling_interval' => 5, // seconds
                    'instructions' => [
                        '1. Open this URL in device browser or webview',
                        '2. Complete DigiLocker authentication',
                        '3. You will be redirected back to the app via deep link',
                        '4. Poll verification status endpoint or wait for callback'
                    ]
                ]);
            }

            // For API requests (non-browser, non-mobile), return JSON with URL
            if ($this->isApiRequest($request)) {
                return response()->json([
                    'success' => true,
                    'auth_url' => $authUrl,
                    'state' => $state,
                    'user_id' => $user->id,
                    'auth_method' => $authMethod,
                    'redirect_uri' => $redirectUri,
                    'message' => 'Open this URL in browser or webview',
                    'verification_status' => 'processing',
                    'status_endpoint' => url('/api/digilocker/verification-status'),
                    'polling_note' => 'Poll /api/digilocker/verification-status endpoint to check status'
                ]);
            }

            // For regular browser, redirect directly
            return redirect($authUrl);

        } catch (\Exception $e) {
            Log::error('=== DIGILOCKER INITIATE ERROR ===', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_params' => $request->except(['token']),
                'user_agent' => $request->userAgent(),
                'is_mobile_app' => $this->isMobileAppRequest($request)
            ]);

            // Store failed status if we have user
            if (isset($user) && $user->id) {
                $this->storeVerificationAttempt($user->id, 'failed', [
                    'error' => $e->getMessage(),
                    'error_code' => 'INITIATE_EXCEPTION'
                ]);
            }

            $isMobileApp = $this->isMobileAppRequest($request);

            if ($this->isApiRequest($request) || $isMobileApp) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to initiate DigiLocker: ' . $e->getMessage(),
                    'verification_status' => 'failed',
                    'error_code' => 'INITIATE_EXCEPTION'
                ], 500);
            }

            // Use authenticated redirect even for errors
            if ($user ?? null) {
                $redirectUrl = $this->getAuthenticatedProfileUrl($user, $authMethod ?? 'session');
                return redirect($redirectUrl)->with(
                    'error',
                    'Failed to initiate DigiLocker verification: ' . $e->getMessage()
                );
            }

            return redirect('/login')->with(
                'error',
                'Failed to initiate DigiLocker verification. Please try again.'
            );
        }
    }

    /**
     * Handle DigiLocker callback
     */
    public function callback(Request $request)
    {
        try {
            $isMobileApp = $this->isMobileAppRequest($request);
            $platform = $this->getPlatformFromRequest($request);

            Log::info('=== DIGILOCKER CALLBACK START ===', [
                'is_mobile_app' => $isMobileApp,
                'platform' => $platform,
                'has_code' => $request->has('code'),
                'has_state' => $request->has('state'),
                'has_error' => $request->has('error'),
                'user_agent' => $request->userAgent(),
                'is_browser' => $this->isBrowserRequest($request),
                'all_params' => $request->all(),
                'full_url' => $request->fullUrl(),
                'session_id' => session()->getId()
            ]);

            // Check for errors
            if ($request->has('error')) {
                $error = $request->error;
                $errorDescription = $request->error_description ?? 'Unknown error';

                Log::error('=== DIGILOCKER CALLBACK ERROR ===', [
                    'error' => $error,
                    'error_description' => $errorDescription,
                    'all_params' => $request->all(),
                    'is_mobile_app' => $isMobileApp
                ]);

                // Try to get user from state for better error handling
                $userId = $this->getUserIdFromState($request->input('state'));
                $user = $userId ? User::find($userId) : null;

                // Store failed status
                if ($userId) {
                    $this->storeVerificationAttempt($userId, 'failed', [
                        'error' => $errorDescription,
                        'error_code' => $error
                    ]);
                }

                // Handle mobile app errors
                if ($isMobileApp || $this->isApiRequest($request)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'DigiLocker error: ' . ($errorDescription ?: $error),
                        'error_code' => $error,
                        'verification_status' => 'failed',
                        'redirect_url' => $this->getMobileErrorRedirect($platform)
                    ], 400);
                }

                // For browser, redirect with error message
                if ($user) {
                    // Login user first to ensure session
                    Auth::login($user, true);
                    return redirect('/profile')->with(
                        'error',
                        'DigiLocker verification failed: ' . ($errorDescription ?: $error)
                    );
                }

                return redirect('/login')->with(
                    'error',
                    'DigiLocker verification failed: ' . ($errorDescription ?: $error)
                );
            }

            // Validate required parameters
            if (!$request->has('code') || !$request->has('state')) {
                $error = 'Missing required parameters from DigiLocker. Received: ' . json_encode($request->all());
                Log::error('Missing parameters in callback', [
                    'request_data' => $request->all(),
                    'is_mobile_app' => $isMobileApp
                ]);

                if ($isMobileApp || $this->isApiRequest($request)) {
                    return response()->json([
                        'success' => false,
                        'message' => $error,
                        'verification_status' => 'failed'
                    ], 400);
                }

                return redirect('/profile')->with('error', $error);
            }

            $code = $request->code;
            $state = $request->state;

            Log::debug('Looking for cache with state', [
                'state' => $state,
                'is_mobile_app' => $isMobileApp
            ]);

            // Find cached data by state - check mobile cache first if mobile app
            $cacheData = null;
            $cacheKeys = Cache::get('digilocker_states', []);

            Log::debug('Available cache keys', ['cache_keys' => $cacheKeys]);

            // Try mobile cache first for mobile requests
            if ($isMobileApp) {
                foreach ($cacheKeys as $cacheKey) {
                    if (strpos($cacheKey, 'digilocker_mobile_') !== false && strpos($cacheKey, $state) !== false) {
                        $cacheData = Cache::get($cacheKey);
                        Log::debug('Found mobile cache data', [
                            'cache_key' => $cacheKey,
                            'has_data' => !empty($cacheData)
                        ]);
                        if ($cacheData && $cacheData['state'] === $state) {
                            Cache::forget($cacheKey);
                            // Remove from keys list
                            $cacheKeys = array_filter($cacheKeys, function ($key) use ($cacheKey) {
                                return $key !== $cacheKey;
                            });
                            Cache::put('digilocker_states', $cacheKeys, 600);
                            break;
                        }
                    }
                }
            }

            // If not found in mobile cache or not mobile request, try regular cache
            if (!$cacheData) {
                foreach ($cacheKeys as $cacheKey) {
                    if (strpos($cacheKey, $state) !== false) {
                        $cacheData = Cache::get($cacheKey);
                        Log::debug('Found regular cache data', [
                            'cache_key' => $cacheKey,
                            'has_data' => !empty($cacheData)
                        ]);
                        if ($cacheData && $cacheData['state'] === $state) {
                            Cache::forget($cacheKey);
                            // Remove from keys list
                            $cacheKeys = array_filter($cacheKeys, function ($key) use ($cacheKey) {
                                return $key !== $cacheKey;
                            });
                            Cache::put('digilocker_states', $cacheKeys, 600);
                            break;
                        }
                    }
                }
            }

            // Fallback: try session for browser requests
            if (!$cacheData && $this->isBrowserRequest($request) && !$isMobileApp) {
                $sessionState = session('digilocker_state');
                Log::debug('Checking session state', [
                    'session_state' => $sessionState,
                    'request_state' => $state,
                    'match' => $sessionState === $state,
                    'session_has_user_id' => session()->has('digilocker_user_id'),
                    'session_has_original_token' => session()->has('original_auth_token')
                ]);

                if ($sessionState === $state) {
                    $cacheData = [
                        'user_id' => session('digilocker_user_id'),
                        'code_verifier' => session('digilocker_code_verifier'),
                        'nonce' => session('digilocker_nonce'),
                        'auth_method' => session('digilocker_auth_method', 'session'),
                        'is_browser' => true,
                        'is_mobile' => session('digilocker_is_mobile', false),
                        'platform' => session('digilocker_platform', 'unknown'),
                        'state' => $sessionState,
                        'original_token' => session('original_auth_token')
                    ];

                    Log::debug('Found session data', [
                        'user_id' => $cacheData['user_id'],
                        'auth_method' => $cacheData['auth_method'],
                        'is_mobile' => $cacheData['is_mobile'],
                        'platform' => $cacheData['platform'],
                        'has_original_token' => !empty($cacheData['original_token'])
                    ]);

                    // Clear session data
                    $keysToForget = [
                        'digilocker_state',
                        'digilocker_user_id',
                        'digilocker_code_verifier',
                        'digilocker_nonce',
                        'digilocker_auth_method',
                        'digilocker_is_mobile',
                        'digilocker_platform',
                        'original_auth_token'
                    ];

                    foreach ($keysToForget as $key) {
                        session()->forget($key);
                    }
                }
            }

            if (!$cacheData) {
                $error = 'Session expired or invalid state. Please try again.';
                Log::error('No cache data found for state', [
                    'state' => $state,
                    'cache_keys_count' => count($cacheKeys),
                    'session_state' => session('digilocker_state'),
                    'is_mobile_app' => $isMobileApp
                ]);

                if ($isMobileApp || $this->isApiRequest($request)) {
                    return response()->json([
                        'success' => false,
                        'message' => $error,
                        'verification_status' => 'failed',
                        'suggestion' => 'Please restart the verification process'
                    ], 400);
                }

                return redirect('/login')->with('error', $error);
            }

            $userId = $cacheData['user_id'];
            $codeVerifier = $cacheData['code_verifier'];
            $nonce = $cacheData['nonce'];
            $authMethod = $cacheData['auth_method'] ?? 'session';
            $isBrowser = $cacheData['is_browser'] ?? ($this->isBrowserRequest($request) && !$isMobileApp);
            $isMobile = $cacheData['is_mobile'] ?? $isMobileApp;
            $platform = $cacheData['platform'] ?? $this->getPlatformFromRequest($request);
            $originalToken = $cacheData['original_token'] ?? null;

            Log::debug('Cache data found', [
                'user_id' => $userId,
                'auth_method' => $authMethod,
                'is_browser' => $isBrowser,
                'is_mobile' => $isMobile,
                'platform' => $platform,
                'has_code_verifier' => !empty($codeVerifier),
                'has_original_token' => !empty($originalToken)
            ]);

            // Get user
            $user = User::find($userId);
            if (!$user) {
                throw new \Exception('User not found with ID: ' . $userId);
            }

            Log::info('Exchanging code for token...', [
                'user_id' => $user->id,
                'code_length' => strlen($code),
                'code_verifier_length' => strlen($codeVerifier),
                'is_mobile' => $isMobile
            ]);

            // Exchange code for token
            $tokenData = $this->exchangeCodeForToken($code, $codeVerifier);

            Log::info('Token exchange successful', [
                'has_access_token' => !empty($tokenData['access_token']),
                'user_id' => $user->id,
                'is_mobile' => $isMobile
            ]);

            $accessToken = $tokenData['access_token'];

            // Fetch KYC data
            $kycData = $this->fetchKycData($accessToken);

            Log::info('Fetched KYC data structure', [
                'kyc_keys' => array_keys($kycData),
                'kyc_data_sample' => json_encode(array_slice($kycData, 0, 5)),
                'is_mobile' => $isMobile
            ]);

            // Fetch documents first (PAN cards will be filtered)
            $documents = $this->fetchDocuments($accessToken);

            // Fetch address from documents if not in KYC data
            if (empty($kycData['address']) && empty($kycData['co'])) {
                Log::info('Address not in KYC data, fetching from documents');
                $addressData = $this->fetchEAadhaarData($accessToken);
                if (!empty($addressData)) {
                    $kycData = array_merge($kycData, $addressData);
                    Log::info('Merged address data with KYC', [
                        'has_address_now' => !empty($kycData['address']) || !empty($kycData['co']),
                        'address_source' => 'documents'
                    ]);
                }
            }

            // If still no address, try to extract from each document
            if (empty($kycData['address']) && empty($kycData['co']) && !empty($documents['items'])) {
                Log::info('Still no address, trying to extract from each document');
                foreach ($documents['items'] as $doc) {
                    if (!$this->isPanCardDocument($doc)) {
                        $docAddressData = $this->fetchAddressFromDocument($accessToken, $doc);
                        if (!empty($docAddressData)) {
                            $kycData = array_merge($kycData, $docAddressData);
                            Log::info('Address extracted from document', [
                                'doc_name' => $doc['name'] ?? 'unknown',
                                'has_address' => !empty($kycData['address'])
                            ]);
                            break;
                        }
                    }
                }
            }

            // Download and save documents (PAN cards will be filtered)
            $downloadedDocuments = [];
            if (!empty($documents) && isset($documents['items'])) {
                $downloadedDocuments = $this->downloadAndSaveDocuments($user, $accessToken, $documents['items']);
            }

            Log::info('Fetched KYC data and documents', [
                'user_id' => $user->id,
                'has_kyc_data' => !empty($kycData),
                'has_documents' => !empty($documents),
                'documents_count' => isset($documents['items']) ? count($documents['items']) : 0,
                'downloaded_count' => count($downloadedDocuments),
                'is_mobile' => $isMobile
            ]);

            // Save user data
            $this->saveDigiLockerData($user, $kycData, $documents, $downloadedDocuments, $tokenData);

            // Store success status
            $this->storeVerificationAttempt($user->id, 'success', [
                'documents_count' => isset($documents['items']) ? count($documents['items']) : 0,
                'kyc_data_fetched' => !empty($kycData)
            ]);

            // **HANDLE MOBILE APP REQUESTS**
            if ($isMobile) {
                Log::info('Mobile DigiLocker verification completed', [
                    'user_id' => $user->id,
                    'platform' => $platform,
                    'has_documents' => !empty($documents),
                    'documents_count' => isset($documents['items']) ? count($documents['items']) : 0
                ]);

                // Return JSON response for mobile apps
                return response()->json([
                    'success' => true,
                    'message' => 'DigiLocker verification completed successfully',
                    'verified' => true,
                    'user_id' => $user->id,
                    'verification_status' => 'success',
                    'verified_at' => $user->digilocker_verified_at,
                    'has_documents' => !empty($documents),
                    'documents_count' => isset($documents['items']) ? count($documents['items']) : 0,
                    'downloaded_count' => count($downloadedDocuments),
                    'third_step_completed' => $user->third_step,
                    'third_step_at' => $user->third_step_at,
                    'redirect_url' => $this->getMobileSuccessRedirect($platform),
                    'status_endpoint' => url('/api/digilocker/verification-status'),
                    'deep_link' => $this->createSuccessDeepLink($platform, $user)
                ]);
            }

            // **CRITICAL: Handle browser requests with proper session management**
            if ($isBrowser) {
                // 1. Login the user FIRST
                Auth::login($user, true); // true = remember me

                // 2. Set session data
                session([
                    'user_id' => $user->id,
                    'user_email' => $user->email,
                    'digilocker_completed' => true,
                    'digilocker_just_completed' => true,
                    'digilocker_verified' => true,
                    'digilocker_verified_at' => $user->digilocker_verified_at
                ]);

                // 3. FLASH message for next request
                session()->flash(
                    'success',
                    'DigiLocker verification completed successfully! ' .
                    (count($downloadedDocuments) > 0 ?
                        count($downloadedDocuments) . ' document(s) have been downloaded and saved.' :
                        'Your documents have been verified.')
                );

                // 4. Save session IMMEDIATELY
                session()->save();

                Log::info('Session saved in callback', [
                    'user_id' => $user->id,
                    'session_id' => session()->getId(),
                    'auth_check' => Auth::check(),
                    'session_saved' => true
                ]);

                // 5. Create a signed URL to prevent tampering
                $redirectUrl = URL::signedRoute('profile', [
                    'digilocker_completed' => 1,
                    'user_id' => $user->id,
                    'timestamp' => now()->timestamp
                ], absolute: true);

                Log::info('Redirecting to signed profile URL', [
                    'user_id' => $user->id,
                    'redirect_url' => $redirectUrl
                ]);

                return redirect($redirectUrl);
            }

            Log::info('=== DIGILOCKER VERIFICATION COMPLETED ===', [
                'user_id' => $user->id,
                'is_browser' => $isBrowser,
                'is_mobile' => $isMobile,
                'auth_method' => $authMethod,
                'has_documents' => !empty($documents),
                'digilocker_verified' => $user->digilocker_verified
            ]);

            Log::info('=== DIGILOCKER CALLBACK END ===');

            // Handle API requests (non-browser, non-mobile)
            if ($this->isApiRequest($request)) {
                return response()->json([
                    'success' => true,
                    'message' => 'DigiLocker verification completed',
                    'verified' => true,
                    'user_id' => $user->id,
                    'verification_status' => 'success',
                    'verified_at' => $user->digilocker_verified_at,
                    'has_documents' => !empty($documents),
                    'documents_count' => isset($documents['items']) ? count($documents['items']) : 0,
                    'downloaded_count' => count($downloadedDocuments),
                    'third_step_completed' => $user->third_step,
                    'third_step_at' => $user->third_step_at,
                    'status_endpoint' => url('/api/digilocker/verification-status'),
                    'polling_note' => 'You can verify status using /api/digilocker/verification-status endpoint'
                ]);
            }

            // Fallback for non-browser requests
            return redirect('/login')->with('success', 'DigiLocker verification completed. Please login.');

        } catch (\Exception $e) {
            Log::error('=== DIGILOCKER CALLBACK ERROR ===', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_params' => $request->all(),
                'user_agent' => $request->userAgent(),
                'is_mobile_app' => $this->isMobileAppRequest($request)
            ]);

            // Store failed status if we have user ID
            if (isset($user) && $user->id) {
                $this->storeVerificationAttempt($user->id, 'failed', [
                    'error' => $e->getMessage(),
                    'error_code' => 'CALLBACK_EXCEPTION'
                ]);
            }

            $isMobileApp = $this->isMobileAppRequest($request);

            if ($isMobileApp || $this->isApiRequest($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Verification failed: ' . $e->getMessage(),
                    'verification_status' => 'failed',
                    'error_code' => 'CALLBACK_EXCEPTION',
                    'redirect_url' => $this->getMobileErrorRedirect($this->getPlatformFromRequest($request))
                ], 500);
            }

            return redirect('/login')->with(
                'error',
                'DigiLocker verification failed: ' . $e->getMessage()
            );
        }
    }

    /**
     * Create success deep link for mobile app
     */
    private function createSuccessDeepLink($platform, $user)
    {
        $deepLink = 'neighbrsnook://digilocker/success';

        // Add query parameters
        $params = [
            'user_id' => $user->id,
            'verified' => 'true',
            'timestamp' => time(),
            'verification_date' => $user->digilocker_verified_at
        ];

        if ($user->third_step) {
            $params['third_step_completed'] = 'true';
            $params['third_step_at'] = $user->third_step_at;
        }

        $deepLink .= '?' . http_build_query($params);

        return $deepLink;
    }

    /**
     * Get mobile error redirect URL
     */
    private function getMobileErrorRedirect($platform)
    {
        if ($platform === 'ios') {
            return 'neighbrsnook://digilocker/error';
        } elseif ($platform === 'android') {
            return 'neighbrsnook://digilocker/error';
        }

        return 'neighbrsnook://home';
    }

    /**
     * Generate universal link for better app opening
     */
    private function generateUniversalLink($authUrl, $platform, $state, $userId)
    {
        // Create a web page that will redirect to the app
        $redirectUrl = url('/digilocker/mobile-redirect', [
            'auth_url' => urlencode($authUrl),
            'state' => $state,
            'user_id' => $userId,
            'platform' => $platform
        ]);

        return $redirectUrl;
    }

    /**
     * Fetch KYC data from DigiLocker
     */
    private function fetchKycData($accessToken)
    {
        $baseUrl = env('DIGILOCKER_BASE_URL', 'https://digilocker.meripehchaan.gov.in/public/oauth2');

        Log::info('Fetching KYC data');

        // Try different KYC endpoints in order of likelihood
        $endpoints = [
            '/kyc',
            '/profile',
            '/api/kyc',
            '/kyc/data',
            '/api/profile',
            '/user/profile',
            '/api/user/profile'
        ];

        foreach ($endpoints as $endpoint) {
            try {
                Log::debug('Trying KYC endpoint', ['endpoint' => $endpoint]);

                $response = Http::withToken($accessToken)
                    ->timeout(15)
                    ->withHeaders([
                        'Accept' => 'application/json',
                    ])
                    ->get($baseUrl . $endpoint);

                Log::debug('KYC response', [
                    'endpoint' => $endpoint,
                    'status' => $response->status(),
                    'content_type' => $response->header('Content-Type'),
                    'has_body' => !empty($response->body())
                ]);

                if ($response->ok()) {
                    $contentType = $response->header('Content-Type', '');
                    $body = $response->body();

                    // Try to parse as JSON
                    $kycData = json_decode($body, true);

                    if (json_last_error() === JSON_ERROR_NONE && !empty($kycData)) {
                        Log::info('KYC data fetched successfully', [
                            'endpoint' => $endpoint,
                            'data_keys' => array_keys($kycData),
                            'has_address' => isset($kycData['address']) || isset($kycData['co']),
                            'has_name' => isset($kycData['name']) || isset($kycData['full_name']),
                            'has_dob' => isset($kycData['dob']),
                            'has_uid' => isset($kycData['uid'])
                        ]);

                        // Try to get more detailed KYC if available
                        if (isset($kycData['response']) && is_array($kycData['response'])) {
                            $detailedKyc = $kycData['response'];
                            Log::info('Found detailed KYC in response', [
                                'detailed_keys' => array_keys($detailedKyc)
                            ]);
                            return $detailedKyc;
                        }

                        return $kycData;
                    } else {
                        Log::debug('Response is not valid JSON or empty', [
                            'json_error' => json_last_error_msg(),
                            'body_preview' => substr($body, 0, 200)
                        ]);
                    }
                } else if ($response->status() === 404) {
                    Log::debug('Endpoint not found (404)', ['endpoint' => $endpoint]);
                } else {
                    Log::debug('KYC endpoint failed', [
                        'endpoint' => $endpoint,
                        'status' => $response->status(),
                        'body' => substr($response->body(), 0, 200)
                    ]);
                }
            } catch (\Exception $e) {
                Log::debug('Error fetching KYC from endpoint', [
                    'endpoint' => $endpoint,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Try XML response if JSON failed
        try {
            Log::debug('Trying XML KYC endpoint');
            $response = Http::withToken($accessToken)
                ->withHeaders(['Accept' => 'application/xml'])
                ->get($baseUrl . '/kyc');

            if ($response->ok()) {
                $xml = simplexml_load_string($response->body());
                $json = json_encode($xml);
                $kycData = json_decode($json, true);

                if (!empty($kycData)) {
                    Log::info('KYC data fetched via XML', ['data_keys' => array_keys($kycData)]);
                    return $kycData;
                }
            }
        } catch (\Exception $e) {
            Log::debug('XML KYC fetch failed', ['error' => $e->getMessage()]);
        }

        Log::warning('Failed to fetch KYC data from all endpoints');
        return [];
    }

    /**
     * Fetch documents from DigiLocker (excluding PAN cards)
     */
    private function fetchDocuments($accessToken)
    {
        $baseUrl = env('DIGILOCKER_BASE_URL', 'https://digilocker.meripehchaan.gov.in/public/oauth2');

        Log::info('Fetching documents (PAN cards will be filtered out)');

        // Try different endpoints with different formats
        $endpoints = [
            '/files/issued',
            '/documents/issued',
            '/api/files/issued',
            '/v1/files/issued',
            '/rest/files/issued'
        ];

        foreach ($endpoints as $endpoint) {
            try {
                Log::debug('Trying documents endpoint', ['endpoint' => $endpoint]);

                $response = Http::withToken($accessToken)
                    ->timeout(15)
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    ])
                    ->get($baseUrl . $endpoint);

                Log::debug('Documents response', [
                    'endpoint' => $endpoint,
                    'status' => $response->status(),
                    'content_type' => $response->header('Content-Type'),
                    'has_body' => !empty($response->body())
                ]);

                if ($response->ok()) {
                    $contentType = $response->header('Content-Type', '');
                    $body = $response->body();

                    // Try to parse as JSON
                    $documents = json_decode($body, true);

                    if (json_last_error() === JSON_ERROR_NONE && !empty($documents)) {
                        // Filter out PAN card documents
                        $filteredItems = [];
                        $panCardsFiltered = 0;

                        if (isset($documents['items']) && is_array($documents['items'])) {
                            foreach ($documents['items'] as $item) {
                                if ($this->isPanCardDocument($item)) {
                                    $panCardsFiltered++;
                                    Log::info('PAN card document filtered out', [
                                        'document_name' => $item['name'] ?? 'unknown',
                                        'document_type' => $item['doctype'] ?? 'unknown',
                                        'document_uri' => $item['uri'] ?? 'none'
                                    ]);
                                } else {
                                    $filteredItems[] = $item;
                                }
                            }

                            $documents['items'] = $filteredItems;
                        }

                        Log::info('Documents fetched successfully (PAN cards filtered)', [
                            'endpoint' => $endpoint,
                            'original_count' => isset($documents['items']) ? count($documents['items']) + $panCardsFiltered : 0,
                            'filtered_count' => isset($documents['items']) ? count($documents['items']) : 0,
                            'pan_cards_filtered' => $panCardsFiltered,
                            'has_items' => isset($documents['items']),
                            'document_keys' => array_keys($documents)
                        ]);

                        // Log detailed document info for debugging
                        if (isset($documents['items']) && is_array($documents['items'])) {
                            foreach ($documents['items'] as $index => $item) {
                                Log::debug('Document item', [
                                    'index' => $index,
                                    'name' => $item['name'] ?? 'unknown',
                                    'uri' => $item['uri'] ?? 'none',
                                    'type' => $item['type'] ?? 'unknown',
                                    'doctype' => $item['doctype'] ?? 'unknown'
                                ]);
                            }
                        }

                        return $documents;
                    } else {
                        Log::debug('Response is not valid JSON or empty', [
                            'json_error' => json_last_error_msg(),
                            'body_preview' => substr($body, 0, 200)
                        ]);
                    }
                } else if ($response->status() === 404) {
                    Log::debug('Endpoint not found (404)', ['endpoint' => $endpoint]);
                } else {
                    Log::debug('Documents endpoint failed', [
                        'endpoint' => $endpoint,
                        'status' => $response->status(),
                        'body' => substr($response->body(), 0, 200)
                    ]);
                }
            } catch (\Exception $e) {
                Log::debug('Error fetching from endpoint', [
                    'endpoint' => $endpoint,
                    'error' => $e->getMessage()
                ]);
            }
        }

        Log::warning('Failed to fetch documents from all endpoints');
        return ['items' => []];
    }

    /**
     * Download and save documents locally (excluding PAN cards)
     */
    private function downloadAndSaveDocuments($user, $accessToken, $documents)
    {
        $downloadedDocs = [];
        $baseUrl = env('DIGILOCKER_BASE_URL', 'https://digilocker.meripehchaan.gov.in/public/oauth2');

        // Create user-specific directory with timestamp for uniqueness
        $timestamp = time();
        $userDir = 'digilocker_docs/user_' . $user->id . '/' . $timestamp;

        // Ensure directory exists
        if (!File::exists(storage_path('app/public/' . $userDir))) {
            File::makeDirectory(storage_path('app/public/' . $userDir), 0755, true, true);
        }

        $panCardsSkipped = 0;

        foreach ($documents as $index => $document) {
            try {
                // Skip PAN card documents
                if ($this->isPanCardDocument($document)) {
                    $panCardsSkipped++;
                    Log::info('Skipping PAN card document during download', [
                        'user_id' => $user->id,
                        'document_name' => $document['name'] ?? 'unknown',
                        'document_type' => $document['doctype'] ?? 'unknown'
                    ]);
                    continue;
                }

                if (!isset($document['uri'])) {
                    Log::warning('Document URI not found', ['document' => $document]);
                    continue;
                }

                $docUri = $document['uri'];
                $docName = $document['name'] ?? 'document_' . ($index + 1);
                $docType = $document['doctype'] ?? 'unknown';
                $mimeType = $document['mime'] ?? 'application/pdf';

                // Sanitize filename
                $safeFilename = preg_replace('/[^a-zA-Z0-9\-_\.]/', '_', $docName);
                $filename = $safeFilename . '_' . time() . '_' . $index . '.pdf';
                $filePath = $userDir . '/' . $filename;

                Log::info('Downloading document', [
                    'user_id' => $user->id,
                    'doc_name' => $docName,
                    'doc_type' => $docType,
                    'doc_uri' => $docUri,
                    'mime_type' => $mimeType,
                    'access_token_length' => strlen($accessToken),
                    'access_token_preview' => substr($accessToken, 0, 20)
                ]);

                // **CRITICAL FIX: Based on test results**
                // The `/files/issued/{uri}` returns JSON metadata, not the actual file
                // We need to use a different approach

                // Try different approaches for actual file download
                $endpoints = [
                    // Try direct file download endpoints
                    '/files/' . urlencode($docUri) . '/file',
                    '/pull/' . urlencode($docUri) . '/file',
                    '/documents/' . urlencode($docUri) . '/file',

                    // Try with content disposition
                    '/files/' . urlencode($docUri) . '?download=true',
                    '/pull/' . urlencode($docUri) . '?download=true',

                    // Try alternative formats
                    '/files/' . urlencode($docUri) . '/content',
                    '/pull/' . urlencode($docUri) . '/content',

                    // Try with format parameter
                    '/files/' . urlencode($docUri) . '?format=pdf',
                    '/pull/' . urlencode($docUri) . '?format=pdf',
                ];

                $fileDownloaded = false;

                foreach ($endpoints as $endpoint) {
                    try {
                        Log::debug('Trying download endpoint', [
                            'endpoint' => $endpoint,
                            'full_url' => $baseUrl . $endpoint
                        ]);

                        $response = Http::withToken($accessToken)
                            ->timeout(30)
                            ->withHeaders([
                                'Accept' => $mimeType,
                                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                                'Accept-Encoding' => 'gzip, deflate, br',
                            ])
                            ->get($baseUrl . $endpoint);

                        Log::debug('Download response', [
                            'status' => $response->status(),
                            'content_type' => $response->header('Content-Type'),
                            'content_length' => $response->header('Content-Length'),
                            'content_disposition' => $response->header('Content-Disposition'),
                            'has_body' => !empty($response->body()),
                            'body_preview' => substr($response->body(), 0, 100)
                        ]);

                        if ($response->successful()) {
                            $contentType = $response->header('Content-Type', '');
                            $fileContent = $response->body();

                            // Check if we got valid content (not JSON error)
                            if (strlen($fileContent) > 100) {

                                // **CRITICAL: Check if response is JSON (metadata) not actual file**
                                if (str_starts_with($fileContent, '{') || str_starts_with($fileContent, '[')) {
                                    $parsed = json_decode($fileContent, true);
                                    if (json_last_error() === JSON_ERROR_NONE) {
                                        Log::debug('Response is JSON metadata, not actual file', [
                                            'json_keys' => array_keys($parsed),
                                            'endpoint' => $endpoint
                                        ]);

                                        // **NEW APPROACH: Extract download URL from metadata**
                                        if (isset($parsed['url']) || isset($parsed['file_url']) || isset($parsed['download_url'])) {
                                            $downloadUrl = $parsed['url'] ?? $parsed['file_url'] ?? $parsed['download_url'] ?? null;

                                            if ($downloadUrl) {
                                                Log::info('Found download URL in metadata', [
                                                    'download_url' => $downloadUrl,
                                                    'endpoint' => $endpoint
                                                ]);

                                                // Try downloading from the URL in metadata
                                                try {
                                                    $fileResponse = Http::withToken($accessToken)
                                                        ->timeout(30)
                                                        ->withHeaders([
                                                            'Accept' => $mimeType,
                                                            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                                                        ])
                                                        ->get($downloadUrl);

                                                    if ($fileResponse->successful()) {
                                                        $fileContent = $fileResponse->body();
                                                        Log::info('Downloaded from metadata URL', [
                                                            'content_length' => strlen($fileContent),
                                                            'download_url' => $downloadUrl
                                                        ]);
                                                    }
                                                } catch (\Exception $e) {
                                                    Log::debug('Failed to download from metadata URL', [
                                                        'error' => $e->getMessage(),
                                                        'download_url' => $downloadUrl
                                                    ]);
                                                }
                                            }
                                        }

                                        // If still JSON, skip this endpoint
                                        if (str_starts_with($fileContent, '{') || str_starts_with($fileContent, '[')) {
                                            continue;
                                        }
                                    }
                                }

                                // Check for PDF signature
                                $isPdf = false;
                                if ($mimeType === 'application/pdf' || $contentType === 'application/pdf') {
                                    if (str_starts_with($fileContent, '%PDF')) {
                                        $isPdf = true;
                                        Log::info('PDF signature found, valid PDF content');
                                    } else {
                                        Log::warning('No PDF signature found, but saving anyway');
                                    }
                                }

                                // Save the file
                                $bytesWritten = Storage::disk('public')->put($filePath, $fileContent);

                                if ($bytesWritten > 0) {
                                    $fileSize = Storage::disk('public')->size($filePath);

                                    $downloadedDocs[] = [
                                        'name' => $docName,
                                        'type' => $docType,
                                        'filename' => $filename,
                                        'path' => $filePath,
                                        'url' => asset('storage/' . $filePath),
                                        'size' => $fileSize,
                                        'mime_type' => $contentType ?: $mimeType,
                                        'issuer' => $document['issuer'] ?? '',
                                        'issued_date' => $document['date'] ?? '',
                                        'downloaded_at' => now()->toDateTimeString(),
                                        'downloaded_via' => $endpoint,
                                        'is_pdf' => $isPdf,
                                        'original_data' => $document
                                    ];

                                    Log::info('Document downloaded successfully', [
                                        'user_id' => $user->id,
                                        'file_path' => $filePath,
                                        'file_size' => $fileSize,
                                        'endpoint_used' => $endpoint,
                                        'bytes_written' => $bytesWritten
                                    ]);

                                    $fileDownloaded = true;
                                    break;
                                }
                            } else {
                                Log::warning('File content too small or empty', [
                                    'content_length' => strlen($fileContent),
                                    'endpoint' => $endpoint
                                ]);
                            }
                        } else if ($response->status() === 401) {
                            // Token invalid or expired
                            Log::error('Access token invalid or expired', [
                                'status' => 401,
                                'endpoint' => $endpoint
                            ]);
                            break; // Don't try other endpoints if token is invalid
                        } else {
                            Log::debug('Download failed for endpoint', [
                                'endpoint' => $endpoint,
                                'status' => $response->status(),
                                'response_body' => substr($response->body(), 0, 200)
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::debug('Error trying endpoint', [
                            'endpoint' => $endpoint,
                            'error' => $e->getMessage()
                        ]);
                    }
                }

                // **ALTERNATIVE APPROACH: If standard endpoints fail, try to get file from document info**
                if (!$fileDownloaded) {
                    Log::info('Trying alternative approach - getting file from document info');

                    try {
                        // First get document details
                        $docInfoResponse = Http::withToken($accessToken)
                            ->withHeaders([
                                'Accept' => 'application/json',
                                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                            ])
                            ->get($baseUrl . '/files/issued/' . urlencode($docUri));

                        if ($docInfoResponse->successful()) {
                            $docInfo = $docInfoResponse->json();
                            Log::debug('Document info retrieved', [
                                'doc_info_keys' => array_keys($docInfo),
                                'has_items' => isset($docInfo['items']),
                                'item_count' => isset($docInfo['items']) ? count($docInfo['items']) : 0
                            ]);

                            // Check if there's a direct file URL in the response
                            if (isset($docInfo['items'][0]['url']) || isset($docInfo['items'][0]['file_url'])) {
                                $directUrl = $docInfo['items'][0]['url'] ?? $docInfo['items'][0]['file_url'] ?? null;

                                if ($directUrl) {
                                    Log::info('Found direct file URL in document info', [
                                        'direct_url' => $directUrl
                                    ]);

                                    // Try downloading from direct URL
                                    $directResponse = Http::withToken($accessToken)
                                        ->timeout(30)
                                        ->withHeaders([
                                            'Accept' => $mimeType,
                                            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                                        ])
                                        ->get($directUrl);

                                    if ($directResponse->successful()) {
                                        $fileContent = $directResponse->body();

                                        // Save the file
                                        $bytesWritten = Storage::disk('public')->put($filePath, $fileContent);

                                        if ($bytesWritten > 0) {
                                            $fileSize = Storage::disk('public')->size($filePath);

                                            $downloadedDocs[] = [
                                                'name' => $docName,
                                                'type' => $docType,
                                                'filename' => $filename,
                                                'path' => $filePath,
                                                'url' => asset('storage/' . $filePath),
                                                'size' => $fileSize,
                                                'mime_type' => $mimeType,
                                                'issuer' => $document['issuer'] ?? '',
                                                'issued_date' => $document['date'] ?? '',
                                                'downloaded_at' => now()->toDateTimeString(),
                                                'downloaded_via' => 'direct_url_from_info',
                                                'is_pdf' => str_starts_with($fileContent, '%PDF'),
                                                'original_data' => $document
                                            ];

                                            Log::info('Document downloaded via direct URL from info', [
                                                'user_id' => $user->id,
                                                'file_path' => $filePath,
                                                'file_size' => $fileSize
                                            ]);

                                            $fileDownloaded = true;
                                        }
                                    }
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        Log::debug('Alternative approach failed', ['error' => $e->getMessage()]);
                    }
                }

                if (!$fileDownloaded) {
                    Log::warning('Failed to download document after trying all approaches', [
                        'user_id' => $user->id,
                        'doc_uri' => $docUri,
                        'doc_name' => $docName,
                        'tried_endpoints' => $endpoints,
                        'access_token_exists' => !empty($accessToken)
                    ]);

                    // Even if download failed, record the document info
                    $downloadedDocs[] = [
                        'name' => $docName,
                        'type' => $docType,
                        'filename' => 'not_downloaded',
                        'path' => '',
                        'url' => '',
                        'size' => 0,
                        'mime_type' => $mimeType,
                        'issuer' => $document['issuer'] ?? '',
                        'issued_date' => $document['date'] ?? '',
                        'downloaded_at' => null,
                        'downloaded_via' => 'failed',
                        'error' => 'Could not download document - all endpoints returned metadata or failed',
                        'original_data' => $document
                    ];
                }

            } catch (\Exception $e) {
                Log::error('Error downloading document', [
                    'user_id' => $user->id,
                    'document' => $document,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        Log::info('Document download completed (PAN cards filtered)', [
            'user_id' => $user->id,
            'total_documents' => count($documents),
            'pan_cards_skipped' => $panCardsSkipped,
            'downloadable_documents' => count($documents) - $panCardsSkipped,
            'downloaded' => count(array_filter($downloadedDocs, function ($doc) {
                return !empty($doc['path']) && $doc['path'] !== '';
            }))
        ]);

        return $downloadedDocs;
    }

    /**
     * Save DigiLocker data to user
     */
    private function saveDigiLockerData($user, $kycData, $documents, $downloadedDocuments, $tokenData)
    {
        $digilockerData = [
            'kyc_data' => $kycData,
            'documents' => $documents,
            'downloaded_documents' => $downloadedDocuments,
            'token_info' => [
                'issued_at' => now()->toDateTimeString(),
                'expires_in' => $tokenData['expires_in'] ?? null,
                'token_type' => $tokenData['token_type'] ?? null,
                'access_token' => $tokenData['access_token'] ?? null,
                'refresh_token' => $tokenData['refresh_token'] ?? null,
            ]
        ];

        Log::info('Saving DigiLocker data', [
            'kyc_data_keys' => array_keys($kycData),
            'has_access_token' => !empty($tokenData['access_token']),
            'access_token_length' => !empty($tokenData['access_token']) ? strlen($tokenData['access_token']) : 0,
            'access_token_preview' => !empty($tokenData['access_token']) ? substr($tokenData['access_token'], 0, 20) . '...' : 'none'
        ]);

        // Track what data was extracted from DigiLocker
        $hasName = false;
        $hasDob = false;
        $hasAddressInKyc = false;
        $hasAadhar = false;
        $hasProfilePicture = false;
        $profilePictureUrl = null;
        $profilePicturePath = null;
        $extractedAddress = null;

        // **MODIFIED: Try to fetch profile picture but DON'T update user table**
        try {
            $profilePictureData = $this->fetchProfilePicture($tokenData['access_token'] ?? null);

            // **FIX: Extract KYC data from profile picture response if available**
            if (isset($profilePictureData['json_response']) && is_array($profilePictureData['json_response'])) {
                $pictureKycData = $profilePictureData['json_response'];
                Log::info('Found KYC data in profile picture response', [
                    'user_id' => $user->id,
                    'picture_kyc_keys' => array_keys($pictureKycData),
                    'has_name_in_picture' => isset($pictureKycData['name']),
                    'has_dob_in_picture' => isset($pictureKycData['dob']),
                    'has_gender_in_picture' => isset($pictureKycData['gender'])
                ]);

                // Merge KYC data from profile picture response with existing KYC data
                // Only add fields that don't already exist in $kycData
                foreach ($pictureKycData as $key => $value) {
                    if (!isset($kycData[$key]) && !empty($value)) {
                        $kycData[$key] = $value;
                        Log::debug('Added KYC field from profile picture response', [
                            'field' => $key,
                            'value_preview' => is_string($value) ? substr($value, 0, 50) : $value
                        ]);
                    }
                }

                // Update the digilockerData array with merged KYC data
                $digilockerData['kyc_data'] = $kycData;
            }

            if (!empty($profilePictureData['url']) || !empty($profilePictureData['data'])) {
                $hasProfilePicture = true;
                $profilePictureUrl = $profilePictureData['url'] ?? null;

                // **CHANGED: Download and save profile picture but don't assign to user**
                if (!empty($profilePictureData['url']) || !empty($profilePictureData['data'])) {
                    $profilePicturePath = $this->downloadAndSaveProfilePicture($user, $profilePictureData);

                    // **REMOVED: Don't update user->profile_picture**
                    if ($profilePicturePath) {
                        Log::info('Profile picture downloaded and saved', [
                            'user_id' => $user->id,
                            'profile_picture_path' => $profilePicturePath,
                            'source_url' => $profilePictureUrl,
                            'note' => 'Not updated in user table, only saved in KYC data'
                        ]);
                    }
                }

                // **ENHANCED: Store profile picture info in DigiLocker data**
                $digilockerData['profile_picture'] = [
                    'has_picture' => $hasProfilePicture,
                    'url' => $profilePictureUrl,
                    'saved_path' => $profilePicturePath,
                    'file_exists' => $profilePicturePath && Storage::disk('public')->exists(str_replace('storage/', '', $profilePicturePath)),
                    'fetched_at' => now()->toDateTimeString(),
                    'original_data' => $profilePictureData,
                    'storage_note' => 'Profile picture stored in KYC data only, not in user profile_picture field'
                ];
            }
        } catch (\Exception $e) {
            Log::warning('Failed to fetch profile picture', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }

        // **MOVED: Extract and save Aadhar if available (after KYC data merge)**
        if (isset($kycData['uid']) && !empty($kycData['uid'])) {
            $aadharNumber = $kycData['uid'];
            if (strlen($aadharNumber) === 12 && is_numeric($aadharNumber)) {
                $user->aadhar = json_encode([
                    'number' => $aadharNumber,
                    'masked_number' => $this->maskAadhar($aadharNumber),
                    'verified_via' => 'digilocker',
                    'verified_at' => now()->toDateTimeString(),
                ], JSON_PRETTY_PRINT);
                $hasAadhar = true;
                Log::info('Aadhar extracted and saved', [
                    'user_id' => $user->id,
                    'aadhar_masked' => $this->maskAadhar($aadharNumber)
                ]);
            }
        }

        // **MOVED: Extract name from KYC or document (after KYC data merge)**
        if (isset($kycData['name']) && !empty($kycData['name'])) {
            $user->name = $kycData['name'];
            $hasName = true;
            Log::info('Name updated from DigiLocker KYC', [
                'user_id' => $user->id,
                'name' => $kycData['name']
            ]);
        } elseif (isset($kycData['full_name']) && !empty($kycData['full_name'])) {
            $user->name = $kycData['full_name'];
            $hasName = true;
            Log::info('Name updated from DigiLocker KYC (full_name)', [
                'user_id' => $user->id,
                'name' => $kycData['full_name']
            ]);
        }

        // **MOVED: Extract date of birth (after KYC data merge)**
        if (isset($kycData['dob']) && !empty($kycData['dob'])) {
            try {
                // Try different date formats
                $dobString = $kycData['dob'];

                // Check if it's in DDMMYYYY format (like your example: 05991992)
                if (preg_match('/^(\d{2})(\d{2})(\d{4})$/', $dobString, $matches)) {
                    $day = $matches[1];
                    $month = $matches[2];
                    $year = $matches[3];
                    $formattedDob = $year . '-' . $month . '-' . $day;
                    $user->dob = \Carbon\Carbon::parse($formattedDob);
                } else {
                    // Try standard parsing
                    $user->dob = \Carbon\Carbon::parse($dobString);
                }

                $hasDob = true;
                Log::info('Date of birth updated from DigiLocker', [
                    'user_id' => $user->id,
                    'original_dob' => $dobString,
                    'parsed_dob' => $user->dob
                ]);
            } catch (\Exception $e) {
                Log::warning('Failed to parse birthdate', [
                    'dob' => $kycData['dob'],
                    'error' => $e->getMessage()
                ]);
            }
        }

        // **MOVED: Extract gender with proper mapping (after KYC data merge)**
        if (isset($kycData['gender']) && !empty($kycData['gender'])) {
            $gender = strtoupper(trim($kycData['gender']));

            $genderMap = [
                'M' => 'male',
                'MALE' => 'male',
                'F' => 'female',
                'FEMALE' => 'female',
                'O' => 'other',
                'OTHER' => 'other',
                'T' => 'other',
                'TRANSGENDER' => 'other',
                '3' => 'other',
                'THIRD' => 'other',
            ];

            if (isset($genderMap[$gender])) {
                $user->gender = $genderMap[$gender];
                Log::info('Gender updated from DigiLocker', [
                    'user_id' => $user->id,
                    'original_gender' => $kycData['gender'],
                    'mapped_gender' => $genderMap[$gender]
                ]);
            } else {
                $user->gender = 'other';
                Log::warning('Unknown gender format from DigiLocker', [
                    'user_id' => $user->id,
                    'original_gender' => $kycData['gender'],
                    'defaulted_to' => 'other'
                ]);
            }
        }

        // **MOVED: Check if address exists in KYC data (after KYC data merge)**
        $hasAddressInKyc = false;

        // Check for different possible address structures in KYC
        if (isset($kycData['co']) && !empty($kycData['co'])) {
            $hasAddressInKyc = true;
            $extractedAddress = $kycData['co'];
            Log::info('Address found in "co" field', [
                'user_id' => $user->id,
                'address_in_kyc' => $extractedAddress,
                'user_current_address' => $user->address
            ]);
        } elseif (isset($kycData['address']) && !empty($kycData['address'])) {
            $hasAddressInKyc = true;
            if (is_array($kycData['address'])) {
                $extractedAddress = implode(', ', array_filter($kycData['address']));
            } else {
                $extractedAddress = $kycData['address'];
            }
            Log::info('Address found in "address" field', [
                'user_id' => $user->id,
                'address_in_kyc' => $extractedAddress,
                'user_current_address' => $user->address
            ]);
        }
        // Check other address fields
        else {
            $addressFields = ['house', 'street', 'locality', 'vtc', 'po', 'dist', 'subdist', 'state', 'pc', 'country'];
            foreach ($addressFields as $field) {
                if (isset($kycData[$field]) && !empty($kycData[$field])) {
                    $hasAddressInKyc = true;
                    $extractedAddress = $kycData[$field];
                    Log::info('Address found in "' . $field . '" field', [
                        'user_id' => $user->id,
                        'address_in_kyc' => $extractedAddress,
                        'user_current_address' => $user->address
                    ]);
                    break;
                }
            }
        }

        if (!$hasAddressInKyc) {
            Log::info('No address found in DigiLocker KYC data', [
                'user_id' => $user->id,
                'kyc_fields' => array_keys($kycData),
                'user_current_address' => $user->address
            ]);
        }

        // **ADDED: Log the final merged KYC data**
        Log::info('Final merged KYC data', [
            'user_id' => $user->id,
            'kyc_data_keys' => array_keys($kycData),
            'kyc_data_count' => count($kycData)
        ]);

        // Check if documents were successfully fetched
        $hasDocumentsFetched = false;

        // Check if KYC data was fetched
        if (!empty($kycData) && is_array($kycData)) {
            $hasDocumentsFetched = true;
            Log::info('KYC data was fetched', [
                'user_id' => $user->id,
                'kyc_data_count' => count($kycData)
            ]);
        }

        // Check if documents were fetched
        if (isset($documents['items']) && count($documents['items']) > 0) {
            $hasDocumentsFetched = true;
            Log::info('Documents were fetched', [
                'user_id' => $user->id,
                'document_count' => count($documents['items'])
            ]);
        }

        // Mark third step as completed if documents were fetched
        if ($hasDocumentsFetched) {
            // Update third_step to 1 (true) and set third_step_at to current timestamp
            $user->third_step = 1;
            $user->third_step_at = now();

            Log::info('Third step marked as completed', [
                'user_id' => $user->id,
                'third_step' => 1,
                'third_step_at' => $user->third_step_at
            ]);
        }

        // Save DigiLocker data
        $user->digilocker_verified = true;
        $user->digilocker_kyc_data = $digilockerData;
        $user->digilocker_documents = $documents;
        $user->digilocker_downloaded_documents = $downloadedDocuments;
        $user->digilocker_verified_at = now();

        // Set verified = 0 (false)
        $user->verified = false;
        $user->unverified = false;
        $user->hold_status = false;

        // Save user without triggering validation errors
        try {
            $user->save();
            Log::info('User data saved successfully', [
                'user_id' => $user->id,
                'digilocker_data_stored' => true,
                'has_access_token_in_data' => !empty($digilockerData['token_info']['access_token']),
                'third_step_completed' => $hasDocumentsFetched,
                'third_step' => $user->third_step,
                'third_step_at' => $user->third_step_at,
                'extracted_data_from_kyc' => [
                    'name' => $hasName,
                    'dob' => $hasDob,
                    'address_in_kyc' => $hasAddressInKyc,
                    'aadhar' => $hasAadhar,
                    'profile_picture' => $hasProfilePicture
                ],
                'user_address_unchanged' => $user->address,
                'verified_field_value' => false,
                'profile_picture_saved_in_kyc' => $hasProfilePicture,
                'profile_picture_path' => $profilePicturePath,
                'profile_picture_in_user_table' => false, // Explicitly note it's not in user table
                'profile_picture_location' => 'KYC data only'
            ]);
        } catch (\Exception $e) {
            Log::error('Error saving user data', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Try to save without the problematic field
            $user->gender = null;
            // **NOTE: Don't reset profile_picture since we're not setting it anyway**
            try {
                $user->save();
                Log::info('User data saved with gender reset', [
                    'user_id' => $user->id,
                    'address_unchanged' => $user->address,
                    'verified_field_value' => false,
                    'profile_picture_unchanged' => true
                ]);
            } catch (\Exception $e2) {
                Log::error('Failed to save even with gender reset', [
                    'user_id' => $user->id,
                    'error' => $e2->getMessage()
                ]);
            }
        }

        // **REMOVED: Entire approval record creation section**
        // No approval records will be created or updated

        Log::info('User verification status updated', [
            'user_id' => $user->id,
            'verified' => false,
            'digilocker_verified' => true,
            'has_aadhar' => $hasAadhar,
            'has_name' => $hasName,
            'has_dob' => $hasDob,
            'has_address_in_kyc' => $hasAddressInKyc,
            'has_profile_picture' => $hasProfilePicture,
            'profile_picture_path' => $profilePicturePath,
            'profile_picture_in_user_table' => false, // Explicitly state it's not in user table
            'profile_picture_in_kyc_data' => true, // But it is in KYC data
            'user_address_unchanged' => $user->address,
            'documents_available' => isset($documents['items']) ? count($documents['items']) : 0,
            'documents_downloaded' => count($downloadedDocuments),
            'access_token_stored' => !empty($digilockerData['token_info']['access_token']),
            'third_step_completed' => $hasDocumentsFetched,
            'approval_created' => false, // No approval record created
            'note' => 'Profile picture saved in KYC data only, not in user profile_picture field'
        ]);
    }

    /**
     * Fetch address from any available document (eAadhaar, Passport, Voter ID, Driving License, etc.)
     */
    private function fetchEAadhaarData($accessToken)
    {
        if (empty($accessToken)) {
            return [];
        }

        $baseUrl = env('DIGILOCKER_BASE_URL', 'https://digilocker.meripehchaan.gov.in/public/oauth2');

        try {
            // First try direct address endpoints
            $endpoints = [
                '/eaadhaar',
                '/aadhaar',
                '/user/aadhaar',
                '/api/aadhaar',
                '/profile/aadhaar',
                '/kyc/aadhaar'
            ];

            foreach ($endpoints as $endpoint) {
                try {
                    $response = Http::withToken($accessToken)
                        ->timeout(15)
                        ->withHeaders([
                            'Accept' => 'application/json, application/xml',
                            'User-Agent' => 'Mozilla/5.0'
                        ])
                        ->get($baseUrl . $endpoint);

                    if ($response->ok()) {
                        $body = $response->body();
                        
                        // Try JSON first
                        $data = json_decode($body, true);
                        if (json_last_error() === JSON_ERROR_NONE && !empty($data)) {
                            Log::info('Address data fetched as JSON', ['endpoint' => $endpoint, 'keys' => array_keys($data)]);
                            $addressData = $this->extractAddressFromData($data);
                            if (!empty($addressData)) {
                                return $addressData;
                            }
                        }
                        
                        // Try XML
                        if (strpos($body, '<?xml') !== false || strpos($body, '<') === 0) {
                            $addressData = $this->parseDocumentXml($body);
                            if (!empty($addressData)) {
                                Log::info('Address data fetched as XML', ['endpoint' => $endpoint]);
                                return $addressData;
                            }
                        }
                    }
                } catch (\Exception $e) {
                    Log::debug('Endpoint failed', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);
                }
            }

            // If no address from direct endpoints, try fetching from issued documents
            Log::info('Trying to fetch address from issued documents');
            $documents = $this->fetchDocuments($accessToken);
            
            if (!empty($documents['items'])) {
                foreach ($documents['items'] as $doc) {
                    // Skip PAN cards
                    if ($this->isPanCardDocument($doc)) {
                        continue;
                    }
                    
                    // Check if document has address (Passport, Voter ID, Driving License, etc.)
                    if ($this->isAddressDocument($doc)) {
                        $addressData = $this->fetchAddressFromDocument($accessToken, $doc);
                        if (!empty($addressData)) {
                            Log::info('Address fetched from document', [
                                'doc_name' => $doc['name'] ?? 'unknown',
                                'doc_type' => $doc['doctype'] ?? 'unknown'
                            ]);
                            return $addressData;
                        }
                    }
                }
            }

            Log::warning('No address data found from any source');
            return [];

        } catch (\Exception $e) {
            Log::error('Error fetching address data', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Check if document contains address information
     */
    private function isAddressDocument($document)
    {
        $docName = strtolower($document['name'] ?? '');
        $docType = strtolower($document['doctype'] ?? '');
        $docUri = strtolower($document['uri'] ?? '');
        
        // Check for address-containing documents
        $addressDocPatterns = [
            'passport', 'voter', 'epic', 'driving', 'licence', 'license', 'dl', 'drvlc',
            'aadhaar', 'aadhar', 'ration', 'electricity', 'gas', 'water'
        ];
        
        foreach ($addressDocPatterns as $pattern) {
            if (strpos($docName, $pattern) !== false || 
                strpos($docType, $pattern) !== false || 
                strpos($docUri, $pattern) !== false) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Fetch address from specific document using pull API
     */
    private function fetchAddressFromDocument($accessToken, $document)
    {
        if (!isset($document['uri'])) {
            return [];
        }
        
        $baseUrl = env('DIGILOCKER_BASE_URL', 'https://digilocker.meripehchaan.gov.in/public/oauth2');
        $docUri = $document['uri'];
        
        // Try multiple endpoints to get document data with address
        $endpoints = [
            '/pull/issued/' . urlencode($docUri),
            '/pull/' . urlencode($docUri),
            '/files/issued/' . urlencode($docUri),
            '/api/pull/' . urlencode($docUri)
        ];
        
        foreach ($endpoints as $endpoint) {
            try {
                Log::debug('Trying to fetch address from document', ['endpoint' => $endpoint]);
                
                $response = Http::withToken($accessToken)
                    ->timeout(15)
                    ->withHeaders([
                        'Accept' => 'application/json, application/xml',
                        'User-Agent' => 'Mozilla/5.0'
                    ])
                    ->get($baseUrl . $endpoint);
                
                if ($response->ok()) {
                    $body = $response->body();
                    
                    // Try JSON
                    $data = json_decode($body, true);
                    if (json_last_error() === JSON_ERROR_NONE && !empty($data)) {
                        $addressData = $this->extractAddressFromData($data);
                        if (!empty($addressData)) {
                            Log::info('Address extracted from document JSON', ['endpoint' => $endpoint]);
                            return $addressData;
                        }
                    }
                    
                    // Try XML
                    if (strpos($body, '<?xml') !== false || strpos($body, '<') === 0) {
                        $addressData = $this->parseDocumentXml($body);
                        if (!empty($addressData)) {
                            Log::info('Address extracted from document XML', ['endpoint' => $endpoint]);
                            return $addressData;
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::debug('Failed to fetch address from document', [
                    'endpoint' => $endpoint,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        return [];
    }

    /**
     * Extract address from data array (works for all document types)
     */
    private function extractAddressFromData($data)
    {
        $result = [];
        
        // Comprehensive list of address fields from various documents
        $addressFields = [
            // Aadhaar fields
            'co', 'house', 'street', 'locality', 'vtc', 'po', 'dist', 'subdist', 'state', 'pc', 'country',
            // Passport fields
            'address', 'address1', 'address2', 'address3', 'city', 'pincode', 'pin',
            'permanent_address', 'present_address', 'correspondence_address',
            // Voter ID fields
            'house_no', 'house_name', 'part_no', 'section_no', 'ac_name', 'ac_no',
            'polling_station', 'constituency',
            // Driving License fields
            'cov_details', 'permanent_zip', 'present_zip',
            // Common fields
            'district', 'taluka', 'village', 'town', 'area', 'landmark'
        ];
        
        foreach ($addressFields as $field) {
            if (isset($data[$field]) && !empty($data[$field])) {
                $result[$field] = $data[$field];
            }
        }
        
        // Build full address if not present
        if (!isset($result['address']) && !empty($result)) {
            $addressParts = array_filter($result);
            $result['address'] = implode(', ', $addressParts);
        }
        
        return $result;
    }

    /**
     * Parse document XML to extract address (works for eAadhaar, Passport, Voter ID, etc.)
     */
    private function parseDocumentXml($xml)
    {
        try {
            $data = simplexml_load_string($xml);
            if (!$data) {
                return [];
            }

            $result = [];

            // Extract address fields (common across documents)
            $addressFields = [
                // Aadhaar fields
                'co', 'house', 'street', 'locality', 'vtc', 'po', 'dist', 'subdist', 'state', 'pc', 'country',
                // Passport fields
                'address', 'address1', 'address2', 'address3', 'city', 'pincode', 'pin',
                // Voter ID fields
                'house_no', 'house_name', 'part_no', 'section_no', 'ac_name', 'ac_no',
                // Driving License fields
                'permanent_address', 'present_address', 'cov_details'
            ];
            
            foreach ($addressFields as $field) {
                if (isset($data->$field)) {
                    $result[$field] = (string) $data->$field;
                }
            }

            // Build full address
            if (!empty($result)) {
                $addressParts = array_filter($result);
                $result['address'] = implode(', ', $addressParts);
            }

            return $result;

        } catch (\Exception $e) {
            Log::error('Error parsing document XML', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Fetch profile picture from DigiLocker
     */
    private function fetchProfilePicture($accessToken)
    {
        if (empty($accessToken)) {
            Log::warning('No access token for fetching profile picture');
            return [];
        }

        $baseUrl = env('DIGILOCKER_BASE_URL', 'https://digilocker.meripehchaan.gov.in/public/oauth2');

        // Try different endpoints for profile picture
        $endpoints = [
            '/photo',
            '/profile/photo',
            '/user/photo',
            '/api/photo',
            '/api/profile/photo',
            '/v1/photo'
        ];

        foreach ($endpoints as $endpoint) {
            try {
                Log::debug('Trying profile picture endpoint', ['endpoint' => $endpoint]);

                $response = Http::withToken($accessToken)
                    ->timeout(15)
                    ->withHeaders([
                        'Accept' => 'image/jpeg, image/png, application/json',
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    ])
                    ->get($baseUrl . $endpoint);

                Log::debug('Profile picture response', [
                    'endpoint' => $endpoint,
                    'status' => $response->status(),
                    'content_type' => $response->header('Content-Type'),
                    'content_length' => $response->header('Content-Length')
                ]);

                if ($response->ok()) {
                    $contentType = $response->header('Content-Type', '');
                    $body = $response->body();

                    // Check if it's an image
                    if (strpos($contentType, 'image/') === 0) {
                        Log::info('Profile picture fetched successfully', [
                            'endpoint' => $endpoint,
                            'content_type' => $contentType,
                            'content_length' => strlen($body)
                        ]);

                        return [
                            'data' => base64_encode($body),
                            'content_type' => $contentType,
                            'endpoint' => $endpoint,
                            'fetched_at' => now()->toDateTimeString()
                        ];
                    }
                    // Check if it's JSON with photo URL
                    elseif (strpos($contentType, 'application/json') !== false) {
                        $data = json_decode($body, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            Log::info('Profile picture info fetched as JSON', [
                                'endpoint' => $endpoint,
                                'json_keys' => array_keys($data)
                            ]);

                            // Look for photo URL in response
                            $photoUrl = $data['photo_url'] ?? $data['photo'] ?? $data['picture'] ??
                                $data['profile_picture'] ?? $data['avatar'] ?? null;

                            if ($photoUrl) {
                                return [
                                    'url' => $photoUrl,
                                    'data' => null,
                                    'endpoint' => $endpoint,
                                    'fetched_at' => now()->toDateTimeString(),
                                    'json_response' => $data
                                ];
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::debug('Error fetching from profile picture endpoint', [
                    'endpoint' => $endpoint,
                    'error' => $e->getMessage()
                ]);
            }
        }

        Log::warning('Failed to fetch profile picture from all endpoints');
        return [];
    }

    /**
     * Download and save profile picture
     */
    private function downloadAndSaveProfilePicture($user, $profilePictureData)
    {
        try {
            // Create user-specific directory
            $userDir = 'profile_pictures/user_' . $user->id;

            // Ensure directory exists
            if (!File::exists(storage_path('app/public/' . $userDir))) {
                File::makeDirectory(storage_path('app/public/' . $userDir), 0755, true, true);
            }

            $timestamp = time();
            $filename = 'profile_' . $timestamp . '.jpg';
            $filePath = $userDir . '/' . $filename;

            // Case 1: We have image data directly
            if (!empty($profilePictureData['data'])) {
                $imageData = base64_decode($profilePictureData['data']);
                $bytesWritten = Storage::disk('public')->put($filePath, $imageData);

                if ($bytesWritten > 0) {
                    $fileSize = Storage::disk('public')->size($filePath);
                    Log::info('Profile picture saved from data (KYC only)', [
                        'user_id' => $user->id,
                        'file_path' => $filePath,
                        'file_size' => $fileSize,
                        'content_type' => $profilePictureData['content_type'] ?? 'unknown',
                        'note' => 'Saved to storage, not assigned to user profile_picture field'
                    ]);

                    return 'storage/' . $filePath;
                }
            }
            // Case 2: We have a URL to download from
            elseif (!empty($profilePictureData['url'])) {
                try {
                    $accessToken = $profilePictureData['access_token'] ?? null;
                    $headers = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'];

                    if ($accessToken) {
                        $response = Http::withToken($accessToken)
                            ->timeout(30)
                            ->withHeaders($headers)
                            ->get($profilePictureData['url']);
                    } else {
                        $response = Http::timeout(30)
                            ->withHeaders($headers)
                            ->get($profilePictureData['url']);
                    }

                    if ($response->successful()) {
                        $imageData = $response->body();
                        $bytesWritten = Storage::disk('public')->put($filePath, $imageData);

                        if ($bytesWritten > 0) {
                            $fileSize = Storage::disk('public')->size($filePath);
                            Log::info('Profile picture downloaded from URL (KYC only)', [
                                'user_id' => $user->id,
                                'file_path' => $filePath,
                                'file_size' => $fileSize,
                                'url' => $profilePictureData['url'],
                                'note' => 'Saved to storage, not assigned to user profile_picture field'
                            ]);

                            return 'storage/' . $filePath;
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('Failed to download profile picture from URL', [
                        'user_id' => $user->id,
                        'url' => $profilePictureData['url'],
                        'error' => $e->getMessage()
                    ]);
                }
            }

            return null;

        } catch (\Exception $e) {
            Log::error('Error saving profile picture', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Get user from token (supports both JWT and simple tokens)
     */
    private function getUserFromToken($token)
    {
        try {
            Log::debug('Validating token', ['token_length' => strlen($token)]);

            // Try JWT first for API requests
            try {
                $payload = JWTAuth::setToken($token)->getPayload();
                $userId = $payload->get('sub');
                Log::debug('JWT token validated', ['user_id' => $userId]);

                $user = User::find($userId);
                if ($user) {
                    return $user;
                }
            } catch (JWTException $e) {
                Log::debug('Not a JWT token or JWT validation failed', [
                    'error' => $e->getMessage()
                ]);
            }

            // Try to decrypt as a Laravel encrypted token
            try {
                $data = decrypt($token);
                if (isset($data['user_id'])) {
                    Log::debug('Encrypted token validated', ['user_id' => $data['user_id']]);
                    return User::find($data['user_id']);
                }
            } catch (\Exception $e) {
                Log::debug('Not an encrypted token', ['error' => $e->getMessage()]);
            }

            // Try base64 encoded user ID
            try {
                $userId = base64_decode($token);
                if (is_numeric($userId)) {
                    Log::debug('Base64 token validated', ['user_id' => $userId]);
                    return User::find($userId);
                }
            } catch (\Exception $e) {
                Log::debug('Not a base64 token', ['error' => $e->getMessage()]);
            }

            Log::warning('Token validation failed - no valid format detected');
            return null;

        } catch (\Exception $e) {
            Log::error('Error in getUserFromToken', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Generate authenticated profile URL with token if needed
     */
    private function getAuthenticatedProfileUrl($user, $authMethod, $originalToken = null)
    {
        $baseUrl = url('/profile');

        // If we have an original token (JWT), use it directly
        if (!empty($originalToken)) {
            // CRITICAL FIX: Don't use urlencode() for JWT tokens
            // JWT tokens already have URL-safe characters
            $profileUrl = $baseUrl . '?token=' . $originalToken . '&dl_redirect=1&auth_method=' . $authMethod;

            Log::debug('Generated profile URL with original token', [
                'user_id' => $user->id,
                'auth_method' => $authMethod,
                'token_type' => 'original_jwt',
                'profile_url_length' => strlen($profileUrl),
                'token_in_url' => strpos($profileUrl, 'token=') !== false
            ]);

            return $profileUrl;
        }

        // If auth_method is 'url_token', we need to recreate the token
        if ($authMethod === 'url_token') {
            // Create a new JWT token for the user
            try {
                $token = JWTAuth::fromUser($user);
                $profileUrl = $baseUrl . '?token=' . $token . '&dl_redirect=1&auth_method=' . $authMethod;

                Log::debug('Generated profile URL with new JWT token', [
                    'user_id' => $user->id,
                    'auth_method' => $authMethod,
                    'token_type' => 'new_jwt',
                    'profile_url_length' => strlen($profileUrl)
                ]);

                return $profileUrl;
            } catch (JWTException $e) {
                Log::error('Failed to create JWT token', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Fallback: create an encrypted token
        $token = encrypt([
            'user_id' => $user->id,
            'expires' => now()->addMinutes(30)->timestamp,
            'type' => 'digilocker_redirect',
            'timestamp' => now()->timestamp,
            'auth_method' => $authMethod
        ]);

        $profileUrl = $baseUrl . '?token=' . $token . '&dl_redirect=1&auth_method=' . $authMethod;

        Log::debug('Generated profile URL with encrypted token', [
            'user_id' => $user->id,
            'auth_method' => $authMethod,
            'token_type' => 'encrypted',
            'profile_url_length' => strlen($profileUrl)
        ]);

        return $profileUrl;
    }

    /**
     * Check if request is from browser
     */
    private function isBrowserRequest(Request $request)
    {
        // Check Accept header for HTML
        $acceptHeader = $request->header('Accept', '');
        $acceptsHtml = stripos($acceptHeader, 'text/html') !== false ||
            stripos($acceptHeader, '*/*') !== false;

        // Check User-Agent for browser
        $userAgent = $request->userAgent() ?? '';
        $isBrowserUserAgent = preg_match('/(chrome|safari|firefox|edge|msie|trident)/i', $userAgent) &&
            !preg_match('/(postman|insomnia|curl|wget)/i', $userAgent);

        // Check if it's a web route (not API)
        $isApiRoute = $request->is('api/*');

        return ($acceptsHtml || $isBrowserUserAgent) && !$isApiRoute;
    }

    /**
     * Check if request is API (JSON/XML)
     */
    private function isApiRequest(Request $request)
    {
        // Check Accept header for JSON/XML
        $acceptHeader = $request->header('Accept', '');
        $acceptsJson = stripos($acceptHeader, 'application/json') !== false;

        // Check Content-Type for JSON
        $contentType = $request->header('Content-Type', '');
        $isJsonContent = stripos($contentType, 'application/json') !== false;

        // Check if it's an API route
        $isApiRoute = $request->is('api/*');

        // Check for API client user agents
        $userAgent = $request->userAgent() ?? '';
        $isApiClient = preg_match('/(postman|insomnia|curl|wget|python|java|node)/i', $userAgent);

        return $isApiRoute || $acceptsJson || $isJsonContent || $isApiClient;
    }

    /**
     * Exchange authorization code for access token
     */
    private function exchangeCodeForToken($code, $codeVerifier)
    {
        $baseUrl = env('DIGILOCKER_BASE_URL', 'https://digilocker.meripehchaan.gov.in/public/oauth2');
        $redirectUri = $this->getRedirectUri();

        Log::info('Exchanging code for token', [
            'base_url' => $baseUrl,
            'code_length' => strlen($code),
            'code_verifier_length' => strlen($codeVerifier),
            'redirect_uri' => $redirectUri,
            'client_id_exists' => !empty(env('DIGILOCKER_CLIENT_ID')),
            'client_secret_exists' => !empty(env('DIGILOCKER_CLIENT_SECRET'))
        ]);

        $payload = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => env('DIGILOCKER_CLIENT_ID'),
            'client_secret' => env('DIGILOCKER_CLIENT_SECRET'),
            'code_verifier' => $codeVerifier,
        ];

        try {
            // Try with retry mechanism
            $maxRetries = 3;
            $retryCount = 0;
            $lastException = null;

            while ($retryCount < $maxRetries) {
                try {
                    Log::info('Attempting token exchange', [
                        'attempt' => $retryCount + 1,
                        'max_retries' => $maxRetries
                    ]);

                    $response = Http::asForm()
                        ->timeout(30) // Increased timeout
                        ->retry(3, 1000) // Retry 3 times with 1 second delay
                        ->withOptions([
                            'verify' => false, // Try disabling SSL verification if needed
                            'connect_timeout' => 15,
                            'read_timeout' => 30,
                        ])
                        ->withHeaders([
                            'Accept' => 'application/json',
                            'Content-Type' => 'application/x-www-form-urlencoded',
                            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                        ])
                        ->post($baseUrl . '/token', $payload);

                    if ($response->ok()) {
                        $tokenData = $response->json();

                        Log::info('Token exchange successful', [
                            'has_access_token' => !empty($tokenData['access_token']),
                            'has_refresh_token' => !empty($tokenData['refresh_token']),
                            'expires_in' => $tokenData['expires_in'] ?? null,
                            'token_type' => $tokenData['token_type'] ?? null,
                            'access_token_preview' => !empty($tokenData['access_token']) ? substr($tokenData['access_token'], 0, 20) . '...' : 'none'
                        ]);

                        return $tokenData;
                    } else {
                        Log::warning('Token exchange failed', [
                            'status' => $response->status(),
                            'body' => $response->body(),
                            'attempt' => $retryCount + 1
                        ]);

                        // Try without client secret on first attempt
                        if ($retryCount === 0) {
                            unset($payload['client_secret']);
                            Log::info('Retrying without client_secret');
                            continue; // Continue to next retry
                        }
                    }
                } catch (\Exception $e) {
                    $lastException = $e;
                    Log::warning('Token exchange attempt failed', [
                        'attempt' => $retryCount + 1,
                        'error' => $e->getMessage(),
                        'error_type' => get_class($e)
                    ]);

                    // Wait before retry (exponential backoff)
                    $waitTime = pow(2, $retryCount) * 1000; // 1s, 2s, 4s
                    usleep($waitTime * 1000);
                }

                $retryCount++;
            }

            // If we get here, all retries failed
            if ($lastException) {
                throw new \Exception('Token exchange failed after ' . $maxRetries . ' attempts: ' . $lastException->getMessage());
            } else {
                throw new \Exception('Token exchange failed: HTTP ' . ($response->status() ?? 'unknown'));
            }

        } catch (\Exception $e) {
            Log::error('Token exchange error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'base_url' => $baseUrl,
                'has_code' => !empty($code),
                'has_code_verifier' => !empty($codeVerifier)
            ]);
            throw new \Exception('Token exchange failed: ' . $e->getMessage());
        }
    }

    /**
     * Generate code challenge for PKCE
     */
    private function generateCodeChallenge($codeVerifier)
    {
        return rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
    }


    /**
     * Validate environment configuration
     */
    private function validateEnvironment()
    {
        $required = ['DIGILOCKER_CLIENT_ID', 'DIGILOCKER_CLIENT_SECRET'];

        $missing = [];
        foreach ($required as $var) {
            if (empty(env($var))) {
                $missing[] = $var;
            }
        }

        if (!empty($missing)) {
            $message = "Missing environment variables: " . implode(', ', $missing);
            Log::error($message);
            throw new \Exception($message);
        }

        Log::debug('Environment validation passed', [
            'has_client_id' => !empty(env('DIGILOCKER_CLIENT_ID')),
            'has_client_secret' => !empty(env('DIGILOCKER_CLIENT_SECRET')),
            'base_url' => env('DIGILOCKER_BASE_URL'),
            'scope' => 'none (using dashboard permissions)'
        ]);
    }

    /**
     * Mask Aadhar number
     */
    private function maskAadhar($aadhar)
    {
        if (strlen($aadhar) !== 12) {
            return '********';
        }
        return substr($aadhar, 0, 4) . '****' . substr($aadhar, -4);
    }

    /**
     * Get user ID from state
     */
    private function getUserIdFromState($state)
    {
        if (empty($state)) {
            return null;
        }

        $cacheKeys = Cache::get('digilocker_states', []);
        foreach ($cacheKeys as $cacheKey) {
            if (strpos($cacheKey, $state) !== false) {
                $cacheData = Cache::get($cacheKey);
                if ($cacheData && isset($cacheData['user_id'])) {
                    return $cacheData['user_id'];
                }
            }
        }

        return null;
    }

    /**
     * Get auth method from state
     */
    private function getAuthMethodFromState($state)
    {
        if (empty($state)) {
            return 'session';
        }

        $cacheKeys = Cache::get('digilocker_states', []);
        foreach ($cacheKeys as $cacheKey) {
            if (strpos($cacheKey, $state) !== false) {
                $cacheData = Cache::get($cacheKey);
                if ($cacheData && isset($cacheData['auth_method'])) {
                    return $cacheData['auth_method'];
                }
            }
        }

        return 'session';
    }

    /**
     * Simple direct profile redirect (for testing)
     */
    public function directProfile(Request $request, $userId)
    {
        try {
            $user = User::find($userId);
            if (!$user) {
                return redirect('/login')->with('error', 'User not found');
            }

            // Login the user
            Auth::login($user, true);

            // Generate token
            $token = encrypt([
                'user_id' => $user->id,
                'expires' => now()->addMinutes(30)->timestamp,
                'type' => 'direct_access'
            ]);

            return redirect('/profile?token=' . urlencode($token));

        } catch (\Exception $e) {
            Log::error('Direct profile error', ['error' => $e->getMessage()]);
            return redirect('/login')->with('error', 'Access error: ' . $e->getMessage());
        }
    }

    /**
     * Test document download (for debugging)
     */
    public function testDocumentDownload(Request $request)
    {
        try {
            $accessToken = $request->input('access_token');
            $documentUri = $request->input('document_uri', 'in.gov.transport-DRVLC-UP6520140033581');

            if (empty($accessToken)) {
                return response()->json(['error' => 'Access token required'], 400);
            }

            $baseUrl = env('DIGILOCKER_BASE_URL', 'https://digilocker.meripehchaan.gov.in/public/oauth2');

            // Test different file download endpoints
            $endpoints = [
                // First get document info
                '/files/issued/' . urlencode($documentUri),

                // Try file download endpoints
                '/files/' . urlencode($documentUri) . '/file',
                '/pull/' . urlencode($documentUri) . '/file',
                '/documents/' . urlencode($documentUri) . '/file',

                '/files/' . urlencode($documentUri) . '?download=true',
                '/pull/' . urlencode($documentUri) . '?download=true',

                '/files/' . urlencode($documentUri) . '/content',
                '/pull/' . urlencode($documentUri) . '/content',

                '/files/' . urlencode($documentUri) . '?format=pdf',
                '/pull/' . urlencode($documentUri) . '?format=pdf',

                // Original endpoints for comparison
                '/files/issued/' . urlencode($documentUri) . '/file',
                '/pull/' . urlencode($documentUri),
                '/documents/' . urlencode($documentUri),
                '/files/' . urlencode($documentUri),
            ];

            $results = [];

            foreach ($endpoints as $endpoint) {
                try {
                    // For metadata endpoints, use JSON accept header
                    $acceptHeader = (strpos($endpoint, '/file') !== false ||
                        strpos($endpoint, 'download=true') !== false ||
                        strpos($endpoint, 'format=pdf') !== false ||
                        strpos($endpoint, '/content') !== false)
                        ? 'application/pdf' : 'application/json';

                    $response = Http::withToken($accessToken)
                        ->timeout(10)
                        ->withHeaders([
                            'Accept' => $acceptHeader,
                            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                        ])
                        ->get($baseUrl . $endpoint);

                    $results[$endpoint] = [
                        'status' => $response->status(),
                        'content_type' => $response->header('Content-Type'),
                        'content_length' => $response->header('Content-Length'),
                        'content_disposition' => $response->header('Content-Disposition'),
                        'has_body' => !empty($response->body()),
                        'body_preview' => substr($response->body(), 0, 200),
                        'is_json' => false,
                        'is_pdf' => false,
                    ];

                    // Check if response is JSON
                    $body = $response->body();
                    if (str_starts_with($body, '{') || str_starts_with($body, '[')) {
                        $parsed = json_decode($body, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $results[$endpoint]['is_json'] = true;
                            $results[$endpoint]['json_keys'] = array_keys($parsed);
                            $results[$endpoint]['has_download_url'] = isset($parsed['url']) || isset($parsed['file_url']) || isset($parsed['download_url']);
                        }
                    }

                    // Check if response is PDF
                    if (str_starts_with($body, '%PDF')) {
                        $results[$endpoint]['is_pdf'] = true;
                    }

                } catch (\Exception $e) {
                    $results[$endpoint] = [
                        'error' => $e->getMessage(),
                        'status' => 'exception'
                    ];
                }
            }

            return response()->json([
                'access_token_length' => strlen($accessToken),
                'document_uri' => $documentUri,
                'base_url' => $baseUrl,
                'results' => $results
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Test DigiLocker access token
     */
    public function testDigiLockerToken(Request $request)
    {
        try {
            // Get the most recent user with DigiLocker data
            $user = User::where('digilocker_verified', true)
                ->whereNotNull('digilocker_kyc_data')
                ->latest()
                ->first();

            if (!$user) {
                return response()->json(['error' => 'No verified DigiLocker user found']);
            }

            $digilockerData = $user->digilocker_kyc_data ?? [];
            $tokenInfo = $digilockerData['token_info'] ?? [];
            $accessToken = $tokenInfo['access_token'] ?? null;

            return response()->json([
                'user_id' => $user->id,
                'digilocker_verified_at' => $user->digilocker_verified_at,
                'has_token_info' => !empty($tokenInfo),
                'token_info' => $tokenInfo,
                'access_token_exists' => !empty($accessToken),
                'access_token_length' => !empty($accessToken) ? strlen($accessToken) : 0,
                'access_token_preview' => !empty($accessToken) ? substr($accessToken, 0, 20) . '...' : 'none',
                'note' => 'The access token is stored in digilocker_kyc_data during callback'
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    /**
     * Test document download with stored token
     */
    public function testDownloadWithStoredToken(Request $request)
    {
        try {
            // Get the most recent user with DigiLocker data
            $user = User::where('digilocker_verified', true)
                ->whereNotNull('digilocker_kyc_data')
                ->latest()
                ->first();

            if (!$user) {
                return response()->json(['error' => 'No verified DigiLocker user found']);
            }

            $digilockerData = $user->digilocker_kyc_data ?? [];
            $tokenInfo = $digilockerData['token_info'] ?? [];
            $accessToken = $tokenInfo['access_token'] ?? null;

            if (empty($accessToken)) {
                return response()->json([
                    'error' => 'No access token stored for this user',
                    'user_id' => $user->id,
                    'has_token_info' => !empty($tokenInfo),
                    'token_info_keys' => array_keys($tokenInfo)
                ]);
            }

            $documentUri = 'in.gov.transport-DRVLC-UP6520140033581';
            $baseUrl = env('DIGILOCKER_BASE_URL', 'https://digilocker.meripehchaan.gov.in/public/oauth2');

            $endpoints = [
                '/pull/' . urlencode($documentUri),
                '/files/' . urlencode($documentUri),
                '/documents/' . urlencode($documentUri),
            ];

            $results = [];

            foreach ($endpoints as $endpoint) {
                try {
                    $response = Http::withToken($accessToken)
                        ->timeout(10)
                        ->withHeaders([
                            'Accept' => 'application/pdf',
                            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                        ])
                        ->get($baseUrl . $endpoint);

                    $results[$endpoint] = [
                        'status' => $response->status(),
                        'content_type' => $response->header('Content-Type'),
                        'content_length' => $response->header('Content-Length'),
                        'has_body' => !empty($response->body()),
                        'body_preview' => substr($response->body(), 0, 100),
                        'is_json' => false,
                    ];

                    // Check if response is JSON error
                    $body = $response->body();
                    if (str_starts_with($body, '{') || str_starts_with($body, '[')) {
                        $parsed = json_decode($body, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $results[$endpoint]['is_json'] = true;
                            $results[$endpoint]['json_data'] = $parsed;
                        }
                    }

                } catch (\Exception $e) {
                    $results[$endpoint] = [
                        'error' => $e->getMessage(),
                        'status' => 'exception'
                    ];
                }
            }

            return response()->json([
                'user_id' => $user->id,
                'access_token_exists' => !empty($accessToken),
                'access_token_length' => strlen($accessToken),
                'access_token_preview' => substr($accessToken, 0, 20) . '...',
                'document_uri' => $documentUri,
                'base_url' => $baseUrl,
                'results' => $results,
                'note' => 'Testing with stored DigiLocker access token'
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
