<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use App\Models\User;
use App\Models\Admin;
use App\Models\Neighborhood;
use App\Models\NearbyNeighborhood;
use App\Models\Salesperson;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Pagination\LengthAwarePaginator;

class ReferralController extends Controller
{
	/**
	 * Encrypt data response
	 */
	public static function encryptdata($data)
	{
		try {
			$encryptedData = Crypt::encrypt(json_encode($data));
			return $encryptedData;
		} catch (\Exception $e) {
			return response()->json([
				'status' => false,
				'code' => 500,
				'message' => 'Encryption failed!'
			], 500);
		}
	}

	/**
	 * Get authenticated user from API token
	 */
	private function getAuthenticatedUser()
	{
		return auth('api')->user();
	}

	/**
	 * Check if user is authenticated
	 */
	private function isAuthenticated(): bool
	{
		return auth('api')->check();
	}

	/**
	 * Build response with encryption
	 */
	private function sendEncryptedResponse($status, $code, $message, $data = null, $httpCode = 200)
	{
		$response = [
			'status' => $status,
			'code' => $code,
			'message' => $message,
		];

		if ($data !== null) {
			$response['data'] = $data;
		}

		$encryptedData = self::encryptdata($response);

		return response()->json([
			'status' => $status,
			'code' => $code,
			'message' => $message,
			'data' => $encryptedData,
		], $httpCode);
	}

	/**
	 * Build unencrypted error response
	 */
	private function sendErrorResponse($status, $code, $message, $errors = null, $httpCode = 400)
	{
		$response = [
			'status' => $status,
			'code' => $code,
			'message' => $message,
		];

		if ($errors !== null) {
			$response['errors'] = $errors;
		}

		return response()->json($response, $httpCode);
	}

	/**
	 * 1. CREATE A NEW REFERRAL
	 * POST /api/referrals/create
	 * Authentication: Required (API Token)
	 * 
	 * FIXED: referrer_user_id is now taken from authenticated user automatically
	 * User NO LONGER needs to provide referrer_user_id in request body
	 */
	public function create(Request $request): JsonResponse
	{
		if (!$this->isAuthenticated()) {
			return $this->sendErrorResponse(false, 401, 'Unauthorized - Token required', null, 401);
		}

		$referrer = $this->getAuthenticatedUser();

		try {
			// 1. Validation
			$validator = Validator::make($request->all(), [
				'referred_name'    => 'required|string|max:255',
				'referred_phone'   => 'required|string|max:20',
				'referred_email'   => 'nullable|email|max:255',
				'neighbourhood_id' => 'required|integer|exists:neighborhoods,id',
				'remarks'          => 'nullable|string|max:1000',
			]);

			$validator->after(function ($validator) use ($request) {
				// ❗ Block if phone already belongs to a registered user
				if (User::where('phone_no', $request->referred_phone)->exists()) {
					$validator->errors()->add('referred_phone', 'This phone number is already registered with us.');
				}

				// ❗ Block if email already belongs to a registered user
				if ($request->filled('referred_email')) {
					if (User::where('email', $request->referred_email)->exists()) {
						$validator->errors()->add('referred_email', 'This email is already registered with us.');
					}
				}
			});

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'code'   => 422,
					'message' => $validator->errors()->first(),
				], 422);
			}

			// 2. CHECK IF USER CAN REFER (using User model method)
			$referralEligibility = $referrer->canRefer();

			if (!$referralEligibility['can_refer']) {
				return $this->sendErrorResponse(
					false,
					403,
					$referralEligibility['message'],
					['reason_code' => $referralEligibility['reason_code']],
					403
				);
			}

			// 3. Neighborhood permissions (non-salesperson)
			if (!$referrer->is_salesperson) {
				$allowedIds = [(int)$referrer->neighborhood_id];
				$nearby = $referrer->nearbyNeighborhoods()->pluck('neighborhood_id')->toArray();
				$allowedIds = array_merge($allowedIds, array_map('intval', $nearby));
				if (!in_array((int)$request->neighbourhood_id, $allowedIds, true)) {
					return $this->sendErrorResponse(false, 403, 'You can only refer your own or nearby neighbourhoods.', null, 403);
				}
			}

			// 4. Check if referral already exists for this phone number
			$existingReferral = Referral::where('referred_phone', $request->referred_phone)
				->orWhere(function ($query) use ($request) {
					if ($request->filled('referred_email')) {
						$query->where('referred_email', $request->referred_email);
					}
				})
				->first();

			if ($existingReferral) {
				// Check if the referral belongs to the same referrer
				if ($existingReferral->referrer_user_id == $referrer->id) {
					return $this->sendEncryptedResponse(false, 409, 'You have already referred this person. Please refer someone new.', [
						'referral_id'      => $existingReferral->id,
						'referral_code'    => $existingReferral->referral_code,
						'referrer_user_id' => $existingReferral->referrer_user_id,
						'referred_name'    => $existingReferral->referred_name,
						'referred_phone'   => $existingReferral->referred_phone,
						'referred_email'   => $existingReferral->referred_email ?? '',
						'neighbourhood_id' => $existingReferral->neighbourhood_id,
						'status'           => $existingReferral->status,
						'referred_at'      => $existingReferral->referred_at,
						'is_existing'      => true,
						'refer_subject'    => "Refer a Neighbour on Neighbrsnook",
						'refer_message'    => "Hi {$existingReferral->referred_name},\n\nI am referring you to join me on Neighbrsnook - it's a safe, real-neighbour app that helps us stay connected, exchange info, and make our community stronger.\n\nYou can download it here:\nhttps://neighbrsnook.com/open-app",
					], 200);
				} else {
					return $this->sendEncryptedResponse(false, 409, 'This person has already been referred by another user. Please refer someone new.', [
						'referral_id'      => $existingReferral->id,
						'referral_code'    => $existingReferral->referral_code,
						'referrer_user_id' => $existingReferral->referrer_user_id,
						'referred_name'    => $existingReferral->referred_name,
						'referred_phone'   => $existingReferral->referred_phone,
						'referred_email'   => $existingReferral->referred_email ?? '',
						'neighbourhood_id' => $existingReferral->neighbourhood_id,
						'status'           => $existingReferral->status,
						'referred_at'      => $existingReferral->referred_at,
						'is_existing'      => true,
						'refer_subject'    => "Refer a Neighbour on Neighbrsnook",
						'refer_message'    => "Hi {$existingReferral->referred_name},\n\nI am referring you to join me on Neighbrsnook - it's a safe, real-neighbour app that helps us stay connected, exchange info, and make our community stronger.\n\nYou can download it here:\nhttps://neighbrsnook.com/open-app",
					], 200);
				}
			}

			// 5. Create a new referral
			$referralData = [
				'referrer_user_id'  => $referrer->id,
				'referred_name'     => $request->referred_name,
				'referred_phone'    => $request->referred_phone,
				'referred_email'    => $request->input('referred_email', null),
				'neighbourhood_id'  => $request->neighbourhood_id,
				'remarks'           => $request->remarks ?? null,
				'status'            => 'pending',
				'referred_at'       => now()
			];

			$referral = Referral::create($referralData);

			return $this->sendEncryptedResponse(true, 200, 'Referral created successfully', [
				'referral_id'      => $referral->id,
				'referral_code'    => $referral->referral_code,
				'referrer_user_id' => $referral->referrer_user_id,
				'referred_name'    => $referral->referred_name,
				'referred_phone'   => $referral->referred_phone,
				'referred_email'   => $referral->referred_email ?? '',
				'neighbourhood_id' => $referral->neighbourhood_id,
				'status'           => $referral->status,
				'refer_subject'    => "Refer a Neighbour on Neighbrsnook",
				'refer_message'    => "Hi {$referral->referred_name},\n\nI am referring you to join me on Neighbrsnook - it's a safe, real-neighbour app that helps us stay connected, exchange info, and make our community stronger.\n\nYou can download it here:\nhttps://neighbrsnook.com/open-app",
				'referred_at'      => $referral->referred_at,
			], 200);
		} catch (\Exception $e) {
			\Log::error('Referral creation error: ' . $e->getMessage());
			return $this->sendErrorResponse(false, 500, 'Error creating referral: ' . $e->getMessage(), null, 500);
		}
	}

	/**
	 * 2. GET USER'S REFERRALS
	 * POST /api/referrals/user-referrals
	 * Authentication: Required (API Token)
	 * 
	 * Request Body:
	 * {
	 *   "status": "pending" (optional - pending, completed, rejected, expired),
	 *   "page": 1 (optional),
	 *   "per_page": 10 (optional)
	 * }
	 */
	public function getUserReferrals(Request $request): JsonResponse
	{
		// Check authentication
		if (!$this->isAuthenticated()) {
			return $this->sendErrorResponse(false, 401, 'Unauthorized - Token required', null, 401);
		}

		$authUser = $this->getAuthenticatedUser();

		try {
			// 1. Validation - Now validates request body instead of query params
			$validator = Validator::make($request->all(), [
				'status' => 'nullable|in:pending,completed,rejected,expired',
				'page' => 'nullable|integer|min:1',
				'per_page' => 'nullable|integer|min:1|max:100',
			]);

			if ($validator->fails()) {
				return $this->sendErrorResponse(false, 422, 'Validation failed', $validator->errors()->first(), 422);
			}

			$validated = $validator->validated();
			$userId = $authUser->id;

			// 2. Query referrals with eager loading
			$query = Referral::with([
				'neighborhood:id,name,city_id,state_id,country_id'
			])->where('referrer_user_id', $userId);

			// Apply status filter if provided
			if (!empty($validated['status'])) {
				$query->where('status', $validated['status']);
			}

			// 3. Get pagination values from request body
			$page = $validated['page'] ?? 1;
			$perPage = $validated['per_page'] ?? 10;

			// 4. Get all referrals ordered by creation date
			// Option A: With pagination
			$referrals = $query->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);

			// Option B: Without pagination (returns all matching records)
			// $referrals = $query->orderBy('created_at', 'desc')->get();

			// 5. Transform referral data
			$referredList = $referrals->getCollection()->map(function ($referral) {
				// Get neighborhood name from eager-loaded relationship
				$neighbourhoodName = '';
				if ($referral->neighborhood) {
					$neighbourhoodName = $referral->neighborhood->name ?? '';
				}

				return [
					'id' => (int)$referral->id,
					'referral_code' => $referral->referral_code ?? '',
					'referrer_user_id' => (int)$referral->referrer_user_id,
					'referred_user_id' => $referral->referred_user_id ? (int)$referral->referred_user_id : '',
					'referred_name' => $referral->referred_name ?? '',
					'referred_phone' => $referral->referred_phone ?? '',
					'referred_email' => $referral->referred_email ?? '',
					'neighbourhood_id' => (int)$referral->neighbourhood_id,
					'neighbourhood_name' => $neighbourhoodName,
					'status' => $referral->status ?? '',
					'remarks' => $referral->remarks ?? '',
					'referred_at' => $referral->referred_at ? $referral->referred_at->toIso8601String() : '',
					'completed_at' => $referral->completed_at ? $referral->completed_at->toIso8601String() : '',
					'rejected_at' => $referral->rejected_at ? $referral->rejected_at->toIso8601String() : '',
					'expired_at' => $referral->expired_at ? $referral->expired_at->toIso8601String() : '',
					'rejection_reason' => $referral->rejection_reason ?? '',
					'created_at' => $referral->created_at ? $referral->created_at->toIso8601String() : '',
					'updated_at' => $referral->updated_at ? $referral->updated_at->toIso8601String() : '',
				];
			})->toArray();

			// 6. Apply null-to-empty recursively
			$replaceNulls = function ($data) use (&$replaceNulls) {
				if (is_array($data)) {
					return array_map(fn($item) => $replaceNulls($item), $data);
				} elseif (is_object($data)) {
					$obj = clone $data;
					foreach ($obj as $k => $v) {
						$obj->$k = $replaceNulls($v);
					}
					return $obj;
				}
				return $data === null ? '' : $data;
			};

			$referredList = $replaceNulls($referredList);

			// 7. Build simplified response structure with pagination info
			$responseData = [
				'total' => $referrals->total(),
				'current_page' => $referrals->currentPage(),
				'per_page' => $referrals->perPage(),
				'last_page' => $referrals->lastPage(),
				'referred_list' => $referredList,
			];

			return $this->sendEncryptedResponse(true, 200, 'Referrals retrieved successfully', $responseData, 200);
		} catch (\Exception $e) {
			\Log::error('Get user referrals error: ' . $e->getMessage());
			return $this->sendErrorResponse(false, 500, 'Error retrieving referrals: ' . $e->getMessage(), null, 500);
		}
	}

	/**
	 * Get user's referrals code by phone number
	 *
	 * @param Request $request
	 * @return JsonResponse
	 */
	public function getReferralByPhone(Request $request): JsonResponse
	{
		// Optional: Remove if endpoint should be public
		// if (!$this->isAuthenticated()) {
		//     return $this->sendErrorResponse(false, 401, 'Unauthorized - Token required', null, 401);
		// }

		try {
			// 1. Validation
			$validator = Validator::make($request->all(), [
				'referred_phone' => 'required|string|max:20',
				'status' => 'nullable|in:pending,completed,rejected,expired',
			]);

			if ($validator->fails()) {
				return $this->sendErrorResponse(false, 422, 'Validation failed', $validator->errors()->first(), 422);
			}

			$validated = $validator->validated();

			// 2. Query referral with eager loading - FIXED: Capital 'N' for Neighborhood
			$query = Referral::with([
				'referrerUser:id,name,first_name,last_name,email,phone_no,neighborhood_id,status,created_at,updated_at,is_salesperson',
				'referrerUser.Neighborhood:id,name,city_id,state_id,country_id',  // FIXED: Capital N
				'neighborhood:id,name,city_id,state_id,country_id',
				'referredUser:id,name,first_name,last_name,email,phone_no,neighborhood_id,status'
			])->where('referred_phone', $validated['referred_phone']);

			// Apply status filter if provided
			if (!empty($validated['status'])) {
				$query->where('status', $validated['status']);
			}

			// Get the most recent referral
			$referral = $query->orderBy('created_at', 'desc')->first();

			if (!$referral) {
				return $this->sendErrorResponse(false, 404, 'Referral not found', null, 404);
			}

			// 3. Build referrer data block
			$referrerData = '';
			if ($referral->referrerUser) {
				$referrerNeighborhoodName = '';
				// FIXED: Capital N for Neighborhood relationship
				if ($referral->referrerUser->Neighborhood) {
					$referrerNeighborhoodName = $referral->referrerUser->Neighborhood->name;
				}

				// Calculate referrer's referral stats
				$referrerStats = Referral::where('referrer_user_id', $referral->referrerUser->id)
					->selectRaw('
						COUNT(*) as total_referrals,
						SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_referrals,
						SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed_referrals,
						SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END) as rejected_referrals,
						SUM(CASE WHEN status = "expired" THEN 1 ELSE 0 END) as expired_referrals
					')
					->first();

				$referrerData = [
					'id' => (int)$referral->referrerUser->id,
					'name' => $referral->referrerUser->name ?? '',
					'first_name' => $referral->referrerUser->first_name ?? '',
					'last_name' => $referral->referrerUser->last_name ?? '',
					'email' => $referral->referrerUser->email ?? '',
					'phone_no' => $referral->referrerUser->phone_no ?? '',
					'neighborhood_id' => (int)($referral->referrerUser->neighborhood_id ?? 0),
					'neighbourhood_name' => $referrerNeighborhoodName,
					'status' => (int)($referral->referrerUser->status ?? 0),
					'is_salesperson' => (int)($referral->referrerUser->is_salesperson ?? 0),
					'created_at' => $referral->referrerUser->created_at ? $referral->referrerUser->created_at->toIso8601String() : '',
					'updated_at' => $referral->referrerUser->updated_at ? $referral->referrerUser->updated_at->toIso8601String() : '',
					'total_referrals' => (int)($referrerStats->total_referrals ?? 0),
					'pending_referrals' => (int)($referrerStats->pending_referrals ?? 0),
					'completed_referrals' => (int)($referrerStats->completed_referrals ?? 0),
					'rejected_referrals' => (int)($referrerStats->rejected_referrals ?? 0),
					'expired_referrals' => (int)($referrerStats->expired_referrals ?? 0),
				];
			}

			// 4. Get neighborhood name for referral
			$neighbourhoodName = '';
			if ($referral->neighborhood) {
				$neighbourhoodName = $referral->neighborhood->name;
			}

			// 5. Build referred user data
			$referredUserData = '';
			if ($referral->referredUser) {
				$referredUserData = [
					'id' => (int)$referral->referredUser->id,
					'name' => $referral->referredUser->name ?? '',
					'first_name' => $referral->referredUser->first_name ?? '',
					'last_name' => $referral->referredUser->last_name ?? '',
					'email' => $referral->referredUser->email ?? '',
					'phone_no' => $referral->referredUser->phone_no ?? '',
					'neighborhood_id' => (int)($referral->referredUser->neighborhood_id ?? 0),
					'status' => (int)($referral->referredUser->status ?? 0),
				];
			}

			// 6. Build referral data
			$referralData = [
				'id' => $referral->id,
				'referral_code' => $referral->referral_code ?? '',
				'referrer_user_id' => (int)$referral->referrer_user_id,
				'referred_user_id' => $referral->referred_user_id ? (int)$referral->referred_user_id : '',
				'referred_name' => $referral->referred_name ?? '',
				'referred_phone' => $referral->referred_phone ?? '',
				'referred_email' => $referral->referred_email ?? '',
				'neighbourhood_id' => (int)$referral->neighbourhood_id,
				'neighbourhood_name' => $neighbourhoodName,
				'status' => $referral->status ?? '',
				'remarks' => $referral->remarks ?? '',
				'referred_at' => $referral->referred_at ? $referral->referred_at->toIso8601String() : '',
				'completed_at' => $referral->completed_at ? $referral->completed_at->toIso8601String() : '',
				'rejected_at' => $referral->rejected_at ? $referral->rejected_at->toIso8601String() : '',
				'expired_at' => $referral->expired_at ? $referral->expired_at->toIso8601String() : '',
				'rejection_reason' => $referral->rejection_reason ?? '',
				'created_at' => $referral->created_at ? $referral->created_at->toIso8601String() : '',
				'updated_at' => $referral->updated_at ? $referral->updated_at->toIso8601String() : '',
				'referrer' => $referrerData,
				'referred_user' => $referredUserData,
			];

			// 7. Apply null-to-empty recursively
			$replaceNulls = function ($data) use (&$replaceNulls) {
				if (is_array($data)) {
					return array_map(fn($item) => $replaceNulls($item), $data);
				} elseif (is_object($data)) {
					$obj = clone $data;
					foreach ($obj as $k => $v) {
						$obj->$k = $replaceNulls($v);
					}
					return $obj;
				}
				return $data === null ? '' : $data;
			};

			$referralData = $replaceNulls($referralData);

			return $this->sendEncryptedResponse(true, 200, 'Referral details retrieved successfully', $referralData, 200);
		} catch (\Exception $e) {
			\Log::error('Get referral by phone error: ' . $e->getMessage() . ' | Line: ' . $e->getLine() . ' | File: ' . $e->getFile());
			return $this->sendErrorResponse(false, 500, 'Error retrieving referral details: ' . $e->getMessage(), null, 500);
		}
	}

	/**
	 * Validate user neighbourhood against referrer's selections
	 *
	 * @param Request $request
	 * @return JsonResponse
	 */
	public function validateReferrerNeighbourhood(Request $request): JsonResponse
	{
		try {
			// Check authentication
			if (!$this->isAuthenticated()) {
				return $this->sendErrorResponse(false, 401, 'Unauthorized - Token required', null, 401);
			}

			// Get authenticated user
			$user = $this->getAuthenticatedUser();

			// Validate input
			$validator = Validator::make($request->all(), [
				'neighborhood_id' => 'required|integer|exists:neighborhoods,id',
			]);

			if ($validator->fails()) {
				return $this->sendErrorResponse(
					false,
					422,
					'Validation failed',
					$validator->errors(),
					422
				);
			}

			$userId = $user->id;
			$neighborhoodId = $request->neighborhood_id;

			// Get phone number
			$phone = $user->phone_no;

			// Default response values
			$referrerUserId = null;
			$referrerNeighbourhoodStatus = 1; // Default pass when no referrer
			$referrerMsg = "";

			// Find referrer by referred_phone
			if (!empty($phone)) {
				$referral = Referral::where('referred_phone', $phone)
					->with('referrerUser')
					->first();

				$referrerUserId = $referral?->referrer_user_id;
			}

			// If referrer exists, validate neighbourhood
			if (!empty($referrerUserId)) {
				$referrer = User::find($referrerUserId);

				if ($referrer) {
					// Build list of allowed neighborhood IDs
					$allowedIds = [];

					// Add primary neighborhood
					if (!empty($referrer->neighborhood_id)) {
						$allowedIds[] = (int)$referrer->neighborhood_id;
					}

					// Add nearby neighborhoods
					$nearbyNeighborhoods = NearbyNeighborhood::where('user_id', $referrerUserId)
						->where('status', 1)
						->pluck('neighborhood_id')
						->toArray();

					foreach ($nearbyNeighborhoods as $nbdId) {
						$allowedIds[] = (int)$nbdId;
					}

					// Remove duplicates
					$allowedIds = array_values(array_unique($allowedIds));

					// Only enforce validation if referrer has neighborhood data
					if (!empty($allowedIds)) {
						$referrerNeighbourhoodStatus = in_array((int)$neighborhoodId, $allowedIds, true) ? 1 : 0;

						if ($referrerNeighbourhoodStatus === 0) {
							$referrerMsg = "Since you have chosen a different neighbourhood than that indicated by your referrer, we will need to verify your address with a govt ID. Do you wish to proceed?";
						}
					} else {
						// Referrer has no neighbourhood data; allow pass
						$referrerNeighbourhoodStatus = 1;
						$referrerMsg = "";
					}
				} else {
					// Referrer user not found
					$referrerNeighbourhoodStatus = 1;
					$referrerMsg = "";
				}
			} else {
				// No referrer found; allow pass but set status to 0
				$referrerNeighbourhoodStatus = 0;
				$referrerMsg = "";
			}

			// Prepare response data
			$responseData = [
				'user_id' => $userId,
				'neighborhood_id' => $neighborhoodId,
				'referrer_user_id' => $referrerUserId,
				'referrer_neighbourhood_status' => $referrerNeighbourhoodStatus,
				'referrer_msg' => $referrerMsg,
			];

			return $this->sendEncryptedResponse(
				true,
				200,
				'Validation completed successfully',
				$responseData,
				200
			);
		} catch (\Exception $e) {
			Log::error('Error in validateReferrerNeighbourhood: ' . $e->getMessage(), [
				'trace' => $e->getTraceAsString()
			]);

			return $this->sendErrorResponse(
				false,
				500,
				'An error occurred',
				['error' => $e->getMessage()],
				500
			);
		}
	}

	/**
	 * 3. VALIDATE REFERRAL CODE DURING REGISTRATION
	 * POST /api/referrals/validate-code
	 * Authentication: NOT Required (for new users)
	 */
	public function validateCode(Request $request): JsonResponse
	{
		try {
			$validator = Validator::make($request->all(), [
				'referral_code' => 'required|string|exists:referrals,referral_code',
			]);

			if ($validator->fails()) {
				return $this->sendErrorResponse(false, 422, 'Validation failed', $validator->errors()->first(), 422);
			}

			$validated = $validator->validated();
			$referral = Referral::where('referral_code', $validated['referral_code'])->first();

			// Check if referral exists
			if (!$referral) {
				return $this->sendErrorResponse(false, 404, 'Invalid referral code', null, 404);
			}

			// Check if referral is pending and not used
			if ($referral->status !== 'pending') {
				return $this->sendErrorResponse(false, 400, 'Referral code is no longer available', null, 400);
			}

			// Check if already used
			if (!is_null($referral->referred_user_id)) {
				return $this->sendErrorResponse(false, 400, 'This referral code has already been used', null, 400);
			}

			// Check if expired
			if (!is_null($referral->expired_at)) {
				return $this->sendErrorResponse(false, 400, 'Referral code has expired', null, 400);
			}

			$referrer = $referral->referrerUser;

			$responseData = [
				'referral_id' => $referral->id,
				'referrer_name' => $referrer->name ?? ($referrer->first_name . ' ' . $referrer->last_name),
				'neighbourhood_id' => $referral->neighbourhood_id,
				'referred_name' => $referral->referred_name,
				'referred_email' => $referral->referred_email,
				'referred_phone' => $referral->referred_phone,
			];

			return $this->sendEncryptedResponse(true, 200, 'Valid referral code', $responseData, 200);
		} catch (\Exception $e) {
			\Log::error('Validate referral code error: ' . $e->getMessage());
			return $this->sendErrorResponse(false, 500, 'Error validating referral code: ' . $e->getMessage(), null, 500);
		}
	}

	/**
	 * 4. COMPLETE REFERRAL AFTER USER REGISTRATION
	 * POST /api/referrals/complete
	 * Authentication: NOT Required (completes during registration)
	 */
	public function complete(Request $request): JsonResponse
	{
		try {
			$validator = Validator::make($request->all(), [
				'referral_code' => 'required|string|exists:referrals,referral_code',
				'registered_user_id' => 'required|integer|exists:users,id',
			]);

			if ($validator->fails()) {
				return $this->sendErrorResponse(false, 422, 'Validation failed', $validator->errors()->first(), 422);
			}

			$validated = $validator->validated();
			$referral = Referral::where('referral_code', $validated['referral_code'])->first();

			if (!$referral) {
				return $this->sendErrorResponse(false, 404, 'Referral not found', null, 404);
			}

			if ($referral->status !== 'pending') {
				return $this->sendErrorResponse(false, 400, 'Referral is no longer pending', null, 400);
			}

			$registeredUser = User::find($validated['registered_user_id']);
			if (!$registeredUser) {
				return $this->sendErrorResponse(false, 404, 'Registered user not found', null, 404);
			}

			DB::beginTransaction();
			try {
				$referral->markAsCompleted($validated['registered_user_id']);
				DB::commit();

				$responseData = [
					'referral_id' => $referral->id,
					'referrer_user_id' => $referral->referrer_user_id,
					'referred_user_id' => $referral->referred_user_id,
					'status' => $referral->status,
					'completed_at' => $referral->completed_at->toIso8601String(),
				];

				return $this->sendEncryptedResponse(true, 200, 'Referral completed successfully', $responseData, 200);
			} catch (\Exception $e) {
				DB::rollBack();
				throw $e;
			}
		} catch (\Exception $e) {
			\Log::error('Complete referral error: ' . $e->getMessage());
			return $this->sendErrorResponse(false, 500, 'Error completing referral: ' . $e->getMessage(), null, 500);
		}
	}

	/**
	 * 5. GET REFERRAL STATISTICS
	 * POST /api/referrals/stats
	 * Authentication: Required (API Token)
	 * 
	 * Request Body: {} (empty object, no required parameters)
	 */
	public function getStats(Request $request): JsonResponse
	{
		if (!$this->isAuthenticated()) {
			return $this->sendErrorResponse(false, 401, 'Unauthorized - Token required', null, 401);
		}

		$authUser = $this->getAuthenticatedUser();
		$userId = $authUser->id;  // Use authenticated user's ID

		try {
			// Get all statistics in one optimized query
			$referrals = Referral::where('referrer_user_id', $userId)
				->selectRaw('status, COUNT(*) as count')
				->groupBy('status')
				->get();

			// Build statistics array
			$stats = [
				'completed' => 0,
				'pending' => 0,
				'rejected' => 0,
				'expired' => 0,
			];

			foreach ($referrals as $referral) {
				if (isset($stats[$referral->status])) {
					$stats[$referral->status] = (int)$referral->count;
				}
			}

			$totalReferrals = array_sum($stats);

			$responseData = [
				'total_referrals_made' => $totalReferrals,
				'completed_referrals' => $stats['completed'],
				'pending_referrals' => $stats['pending'],
				'rejected_referrals' => $stats['rejected'],
				'expired_referrals' => $stats['expired'],
			];

			return $this->sendEncryptedResponse(true, 200, 'Referral statistics retrieved successfully', $responseData, 200);
		} catch (\Exception $e) {
			\Log::error('Get referral stats error: ' . $e->getMessage());
			return $this->sendErrorResponse(false, 500, 'Error retrieving statistics: ' . $e->getMessage(), null, 500);
		}
	}

	/**
	 * ADDITIONAL: Reject referral (Admin only)
	 * POST /api/referrals/reject
	 * Authentication: Required (API Token)
	 */
	public function rejectReferral(Request $request): JsonResponse
	{
		if (!$this->isAuthenticated()) {
			return $this->sendErrorResponse(false, 401, 'Unauthorized - Token required', null, 401);
		}

		$authUser = $this->getAuthenticatedUser();

		if (!$authUser->is_admin) {
			return $this->sendErrorResponse(false, 403, 'Only administrators can reject referrals', null, 403);
		}

		try {
			$validator = Validator::make($request->all(), [
				'referral_id' => 'required|integer|exists:referrals,id',
				'rejection_reason' => 'nullable|string|max:1000',
			]);

			if ($validator->fails()) {
				return $this->sendErrorResponse(false, 422, 'Validation failed', $validator->errors()->first(), 422);
			}

			$validated = $validator->validated();
			$referral = Referral::find($validated['referral_id']);

			if ($referral->status !== 'pending') {
				return $this->sendErrorResponse(false, 400, 'Only pending referrals can be rejected', null, 400);
			}

			DB::beginTransaction();
			try {
				$referral->markAsRejected($validated['rejection_reason'] ?? null);
				DB::commit();

				$responseData = [
					'referral_id' => $referral->id,
					'status' => $referral->status,
					'rejected_at' => $referral->rejected_at->toIso8601String(),
				];

				return $this->sendEncryptedResponse(true, 200, 'Referral rejected successfully', $responseData, 200);
			} catch (\Exception $e) {
				DB::rollBack();
				throw $e;
			}
		} catch (\Exception $e) {
			\Log::error('Reject referral error: ' . $e->getMessage());
			return $this->sendErrorResponse(false, 500, 'Error rejecting referral: ' . $e->getMessage(), null, 500);
		}
	}

	/**
	 * Search neighbourhood list based on user type.
	 *
	 * @param Request $request
	 * @return JsonResponse
	 */
	public function getSearchNeighbourhood(Request $request): JsonResponse
	{
		// Check authentication
		if (!$this->isAuthenticated()) {
			return $this->sendErrorResponse(false, 401, 'Unauthorized - Token required', null, 401);
		}

		$authUser = $this->getAuthenticatedUser();

		try {
			// 1. Validation - GET uses query params, not body
			$validator = Validator::make($request->query(), [
				'search' => 'nullable|string|max:255'
			]);

			if ($validator->fails()) {
				return $this->sendErrorResponse(false, 422, 'Validation failed', $validator->errors()->first(), 422);
			}

			$validated = $validator->validated();
			$userId = $authUser->id;
			$search = $validated['search'] ?? '';

			// 2. Fetch user with necessary relationships
			$user = User::with('nearbyNeighborhoods.neighborhood')
				->find($userId);

			if (!$user) {
				return $this->sendErrorResponse(false, 404, 'User not found', null, 404);
			}

			$isSalesperson = (bool)$user->is_salesperson;

			// 3. If salesperson, return all active neighborhoods
			if ($isSalesperson) {
				$query = Neighborhood::where('status', 1);

				if ($search) {
					$query->where('name', 'LIKE', "%{$search}%");
				}

				$list = $query->orderBy('name')->get();

				if ($list->isEmpty()) {
					return $this->sendErrorResponse(false, 404, 'No neighbourhoods match your search.', null, 404);
				}

				$data = $list->map(function ($neighborhood) {
					return [
						'id' => (string)$neighborhood->id,
						'name' => $neighborhood->name
					];
				});

				// CHANGED: Now using sendEncryptedResponse
				return $this->sendEncryptedResponse(true, 200, 'Neighbourhoods retrieved successfully', $data, 200);
			}

			// 4. Normal user: own + nearby neighborhoods only
			if (!$user->neighborhood_id) {
				return $this->sendErrorResponse(false, 403, 'No allowed neighbourhoods for this user', null, 403);
			}

			$allowed = [(int)$user->neighborhood_id];

			// Get nearby neighborhoods with status = 1
			$nearbyNeighborhoods = $user->nearbyNeighborhoods()
				->where('status', 1)
				->with('neighborhood')
				->get();

			foreach ($nearbyNeighborhoods as $nearby) {
				if ($nearby->neighborhood_id) {
					$allowed[] = (int)$nearby->neighborhood_id;
				}
			}

			$allowed = array_unique($allowed);

			// 5. Build query for allowed neighborhoods
			$query = Neighborhood::whereIn('id', $allowed)
				->where('status', 1);

			if ($search) {
				$query->where('name', 'LIKE', "%{$search}%");
			}

			$list = $query->orderBy('name')->get();

			// 6. If search term provided but no results
			if ($search && $list->isEmpty()) {
				return $this->sendErrorResponse(false, 403, 'You can only search your own or nearby neighbourhoods.', null, 403);
			}

			// 7. If no neighborhoods found at all
			if ($list->isEmpty()) {
				return $this->sendErrorResponse(false, 404, 'No allowed neighbourhoods found for this user.', null, 404);
			}

			// 8. Format response data
			$data = $list->map(function ($neighborhood) {
				return [
					'id' => (string)$neighborhood->id,
					'name' => $neighborhood->name
				];
			});

			// CHANGED: Now using sendEncryptedResponse
			return $this->sendEncryptedResponse(true, 200, 'Neighbourhoods retrieved successfully', $data, 200);
		} catch (\Exception $e) {
			\Log::error('Get search neighbourhood error: ' . $e->getMessage() . ' | Line: ' . $e->getLine() . ' | File: ' . $e->getFile());
			return $this->sendErrorResponse(false, 500, 'Failed to retrieve neighbourhoods: ' . $e->getMessage(), null, 500);
		}
	}

	// for admin referral list
	public function getAllReferrals(Request $request)
	{
		$query  = $request->get('query', '');
		$status = $request->get('status', '');
		$perPage = 20;

		// Build base query for filtering by referrer name/status
		$base = Referral::query()
			->when($status, fn($q) => $q->where('status', $status))
			->when($query, function ($q) use ($query) {
				$q->whereHas('referrer', fn($r) => $r->where('name', 'LIKE', "%{$query}%"));
			});

		// Get distinct referrer ids after filters
		$referrerIds = (clone $base)
			->select('referrer_user_id')
			->distinct()
			->pluck('referrer_user_id');

		// Paginate referrers manually
		$page = LengthAwarePaginator::resolveCurrentPage();
		$total = $referrerIds->count();
		$slice = $referrerIds->slice(($page - 1) * $perPage, $perPage)->values();

		// For those referrer ids, compute totals and last referred_at using Eloquent helpers
		// 1) Totals per referrer
		$totals = Referral::query()
			->when($status, fn($q) => $q->where('status', $status))
			->whereIn('referrer_user_id', $slice)
			->select('referrer_user_id')
			->selectRaw('COUNT(*) as total_referrals')
			->groupBy('referrer_user_id')
			->get()
			->keyBy('referrer_user_id');

		// 2) Latest referred_at per referrer
		$latest = Referral::query()
			->when($status, fn($q) => $q->where('status', $status))
			->whereIn('referrer_user_id', $slice)
			->select('referrer_user_id')
			->selectRaw('MAX(referred_at) as last_referred_at')
			->groupBy('referrer_user_id')
			->get()
			->keyBy('referrer_user_id');

		// Load referrer users
		$users = User::whereIn('id', $slice)->get()->keyBy('id');

		// Build collection for page
		$rows = $slice->map(function ($referrerId) use ($users, $totals, $latest) {
			$user  = $users->get($referrerId);
			$total = $totals->get($referrerId)?->total_referrals ?? 0;
			$last  = $latest->get($referrerId)?->last_referred_at;

			return [
				'referrer_id'       => $user?->id,
				'referrer_name'     => $user?->name ?? 'N/A',
				'total_referrals'   => (int) $total,
				'pending'           => (int) ($user?->pending_referrals ?? 0),
				'completed'         => (int) ($user?->total_referrals ?? 0),
				'last_referred_at'  => $last,
			];
		});

		// Sort page rows by latest referred date desc
		$rows = $rows->sortByDesc('last_referred_at')->values();

		$paginator = new LengthAwarePaginator(
			$rows,
			$total,
			$perPage,
			$page,
			['path' => request()->url(), 'pageName' => 'page']
		);

		if ($request->ajax() || $request->wantsJson()) {
			return view('admin.partials.user-referred-list', ['referrals' => $paginator])->render();
		}
		return view('admin.members.referred-list', ['referrals' => $paginator]);
	}

	/**
	 * Get referrals for specific user via AJAX (direct database query)
	 * GET /admin/referrals/get-referrals-by-user
	 */
	public function getReferralsByUserAjax($id)
	{
		try {
			$userId = (int)$id;

			if (!$userId) {
				return response()->json([
					'success' => false,
					'message' => 'User ID is required'
				], 400);
			}

			// Fetch referrals for this specific user directly from database
			$referrals = Referral::where('referrer_user_id', $userId)
				->with(['neighborhood:id,name,city_id,state_id,country_id'])
				->orderBy('referred_at', 'desc')
				->get();

			// Transform the data
			$referralsList = $referrals->map(function ($referral) {
				return [
					'id' => (int)$referral->id,
					'referred_name' => $referral->referred_name ?? 'N/A',
					'referred_phone' => $referral->referred_phone ?? 'N/A',
					'referred_email' => $referral->referred_email ?? 'N/A',
					'neighbourhood_id' => (int)$referral->neighbourhood_id,
					'neighbourhood_name' => $referral->neighborhood?->name ?? 'N/A',
					'status' => $referral->status ?? 'pending',
					'referred_at' => $referral->referred_at?->toIso8601String() ?? null,
					'completed_at' => $referral->completed_at?->toIso8601String() ?? null,
					'rejected_at' => $referral->rejected_at?->toIso8601String() ?? null,
				];
			})->toArray();

			return response()->json([
				'success' => true,
				'message' => 'Referrals loaded successfully',
				'data' => [
					'referred_list' => $referralsList,
					'total' => count($referralsList)
				]
			], 200);
		} catch (\Exception $e) {
			\Log::error('Get referrals by user error: ' . $e->getMessage());
			return response()->json([
				'success' => false,
				'message' => 'Error loading referrals: ' . $e->getMessage()
			], 500);
		}
	}
}
