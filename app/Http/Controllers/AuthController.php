<?php

namespace App\Http\Controllers;

use App\Services\MailService;
use App\Services\PushNotiService;
use App\Services\InAppNotiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Admin;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\Profession;
use App\Models\Reason;
use App\Models\Interest;
use App\Models\UserProfession;
use App\Models\UserReason;
use App\Models\UserInterest;
use App\Models\Neighborhood;
use App\Models\Referral;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Awaiting;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Geometry\Rectangle;
use Intervention\Image\Geometry\Point;
use Intervention\Image\Geometry\Line;
use Intervention\Image\Modifiers\DrawRectangleModifier;
use Intervention\Image\Modifiers\DrawLineModifier;
use thiagoalessio\TesseractOCR\TesseractOCR;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\DeactivatedUser;
use App\Models\UserCurrentLocation;
use App\Models\Welcome;
use App\Models\UserDeactivation;
use App\Models\UserDeletionRequest;
use App\Models\UserDefaultSetting;
use App\Models\UserDevice;
use App\Models\UserNeighborhoodRequest;
use Illuminate\Support\Str;
use App\Models\NearbyNeighborhood;
use App\Models\Approval;
use App\Jobs\SendRegistrationMailJob;
use App\Models\UserFlowLog;


class AuthController extends Controller
{
    // public function sendTestMail(MailService $mailService)
    // {
    //     $to = 'sinha.navneet034@gmail.com';
    //     $subject = 'Test Mail';
    //     $message = '<b>Hello!</b> This is a test message.';

    //     $result = $mailService->mail($to, $subject, $message);

    //     return response()->json($result);
    // }

    public function encryptDataPost(Request $request)
    {
        try {
            // Get raw incoming data (object or array)
            $data = $request->all();

            // dd($data);

            if (empty($data)) {
                return response()->json([
                    'status' => false,
                    'message' => 'No data provided for encryption.',
                ], 400);
            }

            // Convert to JSON and encrypt
            $encryptedData = Crypt::encrypt(json_encode($data));

            // Return encrypted string in standard API format
            return response()->json([
                'status' => true,
                'message' => 'Data encrypted successfully.',
                'encrypted_data' => $encryptedData,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Encryption failed!',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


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

    private function convertModelNullsToEmpty($data)
    {
        if ($data instanceof Collection) {
            return $data->map(fn($item) => $this->convertModelNullsToEmpty($item));
        }

        if (is_array($data)) {
            return collect($data)->map(fn($item) => $this->convertModelNullsToEmpty($item));
        }

        if ($data instanceof Model) {
            // Convert nulls in attributes
            foreach ($data->getAttributes() as $key => $value) {
                if (is_null($value)) {
                    $data->setAttribute($key, '');
                }
            }
            // Convert nulls in loaded relationships
            foreach ($data->getRelations() as $relation => $relatedData) {
                $data->setRelation($relation, $this->convertModelNullsToEmpty($relatedData));
            }
            return $data;
        }
        return $data;
    }

    public function RegisterInit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone_no' => 'required|numeric|digits_between:10,15',
            'password' => 'required|string|min:5',
            'terms' => 'required|accepted',
            'firebase_token' => 'required'
        ]);

        $validated_data = $validator->validated();
        $authUser = auth('api')->user();

        if ($authUser) {
            // Check if email or phone is being used by some other user
            if (User::where('email', $validated_data['email'])->where('id', '!=', $authUser->id)->exists()) {
                return response()->json([
                    'status' => false,
                    'code' => 409,
                    'error' => 'Email already exists for another user',
                ], 409);
            }

            if (User::where('phone_no', $validated_data['phone_no'])->where('id', '!=', $authUser->id)->exists()) {
                return response()->json([
                    'status' => false,
                    'code' => 409,
                    'error' => 'Phone number already exists for another user',
                ], 409);
            }

            // Update existing user
            $authUser->name = $validated_data['name'];
            $authUser->email = $validated_data['email'];
            $authUser->phone_no = $validated_data['phone_no'];
            $authUser->password = Hash::make($validated_data['password']);
            $authUser->firebase_token = $validated_data['firebase_token'];
            $authUser->terms = 1;
            $authUser->status = 1;
            $authUser->init_status = 1;
            $authUser->init_at = Carbon::now();
            $authUser->hold_status = 0;
            $authUser->user_updated_at = Carbon::now();
            $authUser->update();

            // Remove from Awaiting if exists
            if ($awaiting_user = Awaiting::where('user_id', $authUser->id)->first()) {
                $this->clearAwaitStatus($request);
            }

            $token = auth('api')->login($authUser);

            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'User updated successfully',
                'data' => [
                    'id' => $authUser->id,
                    'token' => $token,
                ],
            ];

            $encryptedData = Crypt::encrypt(json_encode($data));

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'User updated successfully',
                'data' => $encryptedData,
            ], 200);
        }

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        if (User::where('email', $request->email)->exists()) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'error' => 'Email already exists',
            ], 409);
        }

        if (User::where('phone_no', $request->phone_no)->exists()) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'error' => 'Phone number already exists',
            ], 409);
        }

        // ========================================
        // NEW: REFERRAL STATUS CHECK
        // ========================================
        $referral_status = 0;
        $referral_data = [
            'refer_status' => 0,
            'refer_neighbourhood_id' => '',
            'refer_neighbourhood_name' => '',
            'refer_city_name' => '',
            'refer_state_name' => '',
            'refer_country_name' => '',
            'refer_pincode' => '',
            'refer_latitude' => '',
            'refer_longitude' => '',
        ];

        // Check if this phone has a pending referral
        $referral = Referral::where('referred_phone', $request->phone_no)
            ->where('status', 'pending')
            ->with([
                'neighborhood.city',
                'neighborhood.state',
                'neighborhood.country'
            ])
            ->latest()
            ->first();

        if ($referral) {
            $referral_status = 1;

            // Extract neighborhood details
            $referral_data['refer_status'] = 1;
            $referral_data['refer_neighbourhood_id'] = (string)($referral->neighbourhood_id ?? '');

            if ($referral->neighborhood) {
                $referral_data['refer_neighbourhood_name'] = $referral->neighborhood->name ?? '';
                $referral_data['refer_city_name'] = $referral->neighborhood->city->name ?? '';
                $referral_data['refer_state_name'] = $referral->neighborhood->state->name ?? '';
                $referral_data['refer_country_name'] = $referral->neighborhood->country->name ?? '';
                $referral_data['refer_pincode'] = $referral->neighborhood->pincode ?? '';
                $referral_data['refer_latitude'] = $referral->neighborhood->latitude ?? '';
                $referral_data['refer_longitude'] = $referral->neighborhood->longitude ?? '';
            }
        }

        // ========================================
        // END: REFERRAL STATUS CHECK
        // ========================================

        $hash_pass = Hash::make($validator->validated()['password']);
        $validated_data['password'] = $hash_pass;
        $validated_data['terms'] = 1;
        $validated_data['status'] = 1;
        $validated_data['first_step'] = 1;
        $validated_data['init_status'] = 1;
        $validated_data['init_at'] = Carbon::now();
        $validated_data['first_step_at'] = Carbon::now();;

        $user = User::create($validated_data);
        $token = auth('api')->login($user);

        if ($user) {
            UserDefaultSetting::create([
                'user_id' => $user->id
            ]);
        }

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'User registered successfully',
            'data' => [
                'id' => $user->id,
                'token' => $token,
                // Include referral data in response
                'referral' => $referral_data,
            ],
        ];

        UserFlowLog::create([
            'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

            // device id (firebase_token use kar le as fallback)
            'device_id' => $request->header('device-id') ?? $request->firebase_token,

            // kaunsi API hit hui
            'api_name' => 'registerInit',

            // flow step (as per mapping)
            'step' => 1,

            // main ya side
            'flow_type' => 'main',

            // request data (sensitive hata ke)
            'request_data' => [
                'name' => $request->name,
                'email' => $request->email,
                'phone_no' => $request->phone_no,
            ],

            // response status
            'response_status' => 200,

            'response_data' => $data,

            // IP (backend se)
            'ip_address' => $request->ip(),

            // user agent (optional but useful)
            'user_agent' => $request->userAgent(),
        ]);

        $encryptedData = Crypt::encrypt(json_encode($data));

        if ($user) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'User registered successfully',
                'data' => $encryptedData,
            ], 200);
        }

        return response()->json([
            'status' => false,
            'code' => 500,
            'error' => 'User registration failed',
        ], 500);
    }

    public function RegisterFinalize(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone_no' => 'required|numeric|digits_between:10,15',
            'password' => 'required|string|min:5',
            'terms' => 'required|accepted',
            'firebase_token' => 'required',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'neighborhood_id' => 'nullable|integer',
            'address' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();

        $validator = $validator->validated();

        if (User::where('email', $validator['email'])->where('id', '!=', $user->id)->exists()) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'error' => 'Email already exists for another user',
            ], 409);
        }

        if (User::where('phone_no', $validator['phone_no'])->where('id', '!=', $user->id)->exists()) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'error' => 'Phone number already exists for another user',
            ], 409);
        }

        if ($user->phone_no != $validator['phone_no']) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'error' => 'User Changed Phone Number',
            ], 409);
        }

        // Update existing user
        $user->name = $validator['name'];
        $user->email = $validator['email'];
        $user->phone_no = $validator['phone_no'];
        $user->password = Hash::make($validator['password']);
        $user->firebase_token = $validator['firebase_token'];
        $user->terms = 1;
        $user->status = 1;
        $user->first_step = 1;
        $user->first_step_at = Carbon::now();
        $user->hold_status = 0;
        $user->user_updated_at = Carbon::now();
        $user->update();

        // Remove from Awaiting if exists
        if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
            $this->clearAwaitStatus($request);
        }


        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'User not found',
            ], 404);
        }

        if ($user->verified == 1) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'User is already verfied',
            ], 200);
        }

        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');


        // Nearby Neighborhoods
        $n_id = $request->input('neighborhood_id');
        if ($n_id) {
            $neigh = Neighborhood::with('defaultNearbyNeighborhoods')->find($n_id);

            $country_id = $neigh->country_id;
            $state_id = $neigh->state_id;
            $city_id = $neigh->city_id;

            $denearby = $neigh->defaultNearbyNeighborhoods ?? [];
            NearbyNeighborhood::where('user_id', $user->id)->delete();

            foreach ($denearby as $dby) {
                NearbyNeighborhood::create([
                    'user_id' => $user->id,
                    'neighborhood_id' => $dby->default_nearby_neighborhood_id,
                    'status' => 1
                ]);
            }
        }

        if ($request->input('address') != null) {
            $formattedAddress = $request->input('address');
        }

        // ========================================
        // REFERRAL NEIGHBORHOOD VALIDATION
        // ========================================
        $referrer_neighbourhood_status = 0; // default: no referral = 0
        $referrer_msg = "";
        $referrer_user_id = null;

        // Check if user has a referral with PENDING status only
        if (!empty($user->phone_no)) {
            // Query ONLY pending referrals
            $referral = Referral::where('referred_phone', $user->phone_no)
                ->where('status', 'pending')  // ← ONLY pending
                ->with(['referrerUser.nearbyNeighborhoods'])
                ->first();

            if ($referral && $referral->referrerUser) {
                $referrer_user_id = $referral->referrerUser->id;

                // Build allowed neighbourhood list from referrer
                $allowed_ids = [];

                // Add primary neighbourhood
                if ($referral->referrerUser->neighborhood_id) {
                    $allowed_ids[] = (string)$referral->referrerUser->neighborhood_id;
                }

                // Add nearby neighbourhoods (status = 1 = active)
                $nearby_ids = $referral->referrerUser->nearbyNeighborhoods()
                    ->where('status', 1)
                    ->pluck('neighborhood_id')
                    ->toArray();

                $allowed_ids = array_merge($allowed_ids, $nearby_ids);
                $allowed_ids = array_values(array_unique(
                    array_map('strval', $allowed_ids)  // Convert all to strings
                ));

                // Check if user's neighbourhood matches referrer's allowed neighbourhoods
                if (!empty($allowed_ids)) {
                    $user_neighborhood_id = (string)$n_id;

                    if (in_array($user_neighborhood_id, $allowed_ids, true)) {
                        // ✅ Referral is pending AND neighbourhood matches
                        $referrer_neighbourhood_status = 1;
                    } else {
                        // ❌ Referral is pending BUT neighbourhood doesn't match
                        $referrer_neighbourhood_status = 0;
                        $referrer_msg = "Since you have chosen to join a different neighbourhood than the one suggested by your referrer, we will need to verify your address with a govt ID. Do you wish to proceed?";
                    }
                }
            }
        }
        // ========================================
        // END VALIDATION
        // ========================================
        // if (
        //     (int)$user->third_step === 1 &&
        //     (int)$user->verified === 0 &&
        //     (int)$user->unverified === 0
        // ) {
        //     $ne_id = $user->Neighborhood->id;
        //     if ($n_id != $ne_id) {

        //         $third_step_reset = [
        //             'third_step' => 0,
        //             'dob' => null,
        //             'gender' => null,

        //             'doc_ocr_status' => 0,
        //             'match_ocr_status' => 0,
        //             'name_ocr_status' => 0,
        //             'dob_ocr_status' => 0,

        //             'aadhar' => null,
        //             'passport' => null,
        //             'voter_id' => null,
        //             'driving_license' => null,
        //             'rent_docs' => null,
        //             'electricity_bill' => null,

        //             'text_docs' => null,
        //             'text_address' => null,
        //             'text_dob' => null,
        //             'text_name' => null,
        //         ];

        //         $user->update($third_step_reset);
        //     }
        // }

        // Clear awaiting if exists
        if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
            $this->clearAwaitStatus($request);
        }




        // Update user
        $user_data = [
            'address' => $formattedAddress ?? " ",
            'country_id' => $country_id,
            'state_id' => $state_id,
            'city_id' => $city_id,
            'pincode' => $pincode ?? 0,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'neighborhood_id' => $n_id ?? 0,
            'first_step' => 1,
            'hold_status' => 0,
            'first_step_at' => Carbon::now(),
            'user_updated_at' => Carbon::now(),
        ];

        if ($user->update($user_data)) {
            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'User updated successfully',
                'data' => [
                    'user' => $user->id,
                    'neighbourhood' => $user->Neighborhood->name ?? 'N/A',
                    // 'mail_response' => $res,
                    // Include referral validation response
                    'referrer_neighbourhood_status' => $referrer_neighbourhood_status,
                    'referrer_msg' => $referrer_msg,
                    'referrer_user_id' => $referrer_user_id,
                ],
            ];
        } else {
            $data = [
                'status' => false,
                'code' => 500,
                'message' => 'Failed to update user',
            ];
        }

        UserFlowLog::create([
            'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

            // device id (firebase_token use kar le as fallback)
            'device_id' => $request->header('device-id') ?? $request->firebase_token,

            // kaunsi API hit hui
            'api_name' => 'registerFinalize',

            // flow step (as per mapping)
            'step' => 5,

            // main ya side
            'flow_type' => 'main',

            // request data (sensitive hata ke)
            'request_data' => $request->all(),

            // response status
            'response_status' => 200,

            'response_data' => $data,

            // IP (backend se)
            'ip_address' => $request->ip(),

            // user agent (optional but useful)
            'user_agent' => $request->userAgent(),
        ]);


        $data = self::encryptdata($data);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $data
        ], 200);
    }

    public function RegisterInProcess(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'firebase_token' => 'required',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'neighborhood_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();

        $validator = $validator->validated();



        // Update existing user
        $user->name = $validator['name'];
        $user->firebase_token = $validator['firebase_token'];
        $user->status = 1;
        $user->first_step = 1;
        $user->first_step_at = Carbon::now();
        $user->hold_status = 0;
        $user->user_updated_at = Carbon::now();
        $user->update();

        // Remove from Awaiting if exists
        if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
            $this->clearAwaitStatus($request);
        }


        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'User not found',
            ], 404);
        }

        // if ($user->verified == 1) {
        //     return response()->json([
        //         'status' => false,
        //         'code' => 404,
        //         'message' => 'User is already verfied',
        //     ], 200);
        // }

        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');


        // Nearby Neighborhoods
        $n_id = $request->input('neighborhood_id');
        if ($n_id) {
            $neigh = Neighborhood::with('defaultNearbyNeighborhoods')->find($n_id);

            $country_id = $neigh->country_id;
            $state_id = $neigh->state_id;
            $city_id = $neigh->city_id;

            $denearby = $neigh->defaultNearbyNeighborhoods ?? [];
            NearbyNeighborhood::where('user_id', $user->id)->delete();

            foreach ($denearby as $dby) {
                NearbyNeighborhood::create([
                    'user_id' => $user->id,
                    'neighborhood_id' => $dby->default_nearby_neighborhood_id,
                    'status' => 1
                ]);
            }
        }

        if ($request->input('address') != null) {
            $formattedAddress = $request->input('address');
        }

        // ========================================
        // REFERRAL NEIGHBORHOOD VALIDATION
        // ========================================
        $referrer_neighbourhood_status = 0; // default: no referral = 0
        $referrer_msg = "";
        $referrer_user_id = null;

        // Check if user has a referral with PENDING status only
        if (!empty($user->phone_no)) {
            // Query ONLY pending referrals
            $referral = Referral::where('referred_phone', $user->phone_no)
                ->where('status', 'pending')  // ← ONLY pending
                ->with(['referrerUser.nearbyNeighborhoods'])
                ->first();

            if ($referral && $referral->referrerUser) {
                $referrer_user_id = $referral->referrerUser->id;

                // Build allowed neighbourhood list from referrer
                $allowed_ids = [];

                // Add primary neighbourhood
                if ($referral->referrerUser->neighborhood_id) {
                    $allowed_ids[] = (string)$referral->referrerUser->neighborhood_id;
                }

                // Add nearby neighbourhoods (status = 1 = active)
                $nearby_ids = $referral->referrerUser->nearbyNeighborhoods()
                    ->where('status', 1)
                    ->pluck('neighborhood_id')
                    ->toArray();

                $allowed_ids = array_merge($allowed_ids, $nearby_ids);
                $allowed_ids = array_values(array_unique(
                    array_map('strval', $allowed_ids)  // Convert all to strings
                ));

                // Check if user's neighbourhood matches referrer's allowed neighbourhoods
                if (!empty($allowed_ids)) {
                    $user_neighborhood_id = (string)$n_id;

                    if (in_array($user_neighborhood_id, $allowed_ids, true)) {
                        // ✅ Referral is pending AND neighbourhood matches
                        $referrer_neighbourhood_status = 1;
                    } else {
                        // ❌ Referral is pending BUT neighbourhood doesn't match
                        $referrer_neighbourhood_status = 0;
                        $referrer_msg = "Since you have chosen to join a different neighbourhood than the one suggested by your referrer, we will need to verify your address with a govt ID. Do you wish to proceed?";
                    }
                }
            }
        }
        // ========================================
        // END VALIDATION
        // ========================================
        // if (
        //     (int)$user->verified === 0 &&
        //     (int)$user->unverified === 0
        // ) {
        //     $ne_id = $user->Neighborhood->id;
        //     if ($n_id != $ne_id) {

        //         $third_step_reset = [
        //             'third_step' => 0,
        //             'dob' => null,
        //             'gender' => null,

        //             'doc_ocr_status' => 0,
        //             'match_ocr_status' => 0,
        //             'name_ocr_status' => 0,
        //             'dob_ocr_status' => 0,

        //             'aadhar' => null,
        //             'passport' => null,
        //             'voter_id' => null,
        //             'driving_license' => null,
        //             'rent_docs' => null,
        //             'electricity_bill' => null,

        //             'text_docs' => null,
        //             'text_address' => null,
        //             'text_dob' => null,
        //             'text_name' => null,
        //         ];

        //         $user->update($third_step_reset);
        //     }
        // }

        // Clear awaiting if exists
        if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
            $this->clearAwaitStatus($request);
        }




        // Update user
        $user_data = [
            'address' => $formattedAddress ?? " ",
            'country_id' => $country_id,
            'state_id' => $state_id,
            'city_id' => $city_id,
            'pincode' => $pincode ?? 0,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'neighborhood_id' => $n_id ?? 0,
            'first_step' => 1,
            'hold_status' => 0,
            'first_step_at' => Carbon::now(),
            'user_updated_at' => Carbon::now(),
        ];

        if ($user->update($user_data)) {
            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'User updated successfully',
                'data' => [
                    'user' => $user->id,
                    'neighbourhood' => $user->Neighborhood->name ?? 'N/A',
                    // 'mail_response' => $res,
                    // Include referral validation response
                    'referrer_neighbourhood_status' => $referrer_neighbourhood_status,
                    'referrer_msg' => $referrer_msg,
                    'referrer_user_id' => $referrer_user_id,
                ],
            ];
        } else {
            $data = [
                'status' => false,
                'code' => 500,
                'message' => 'Failed to update user',
            ];
        }

        UserFlowLog::create([
            'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

            // device id (firebase_token use kar le as fallback)
            'device_id' => $request->header('device-id') ?? $request->firebase_token,

            // kaunsi API hit hui
            'api_name' => 'registerInProcess',

            // flow step (as per mapping)
            'step' => 5,

            // main ya side
            'flow_type' => 'main',

            // request data (sensitive hata ke)
            'request_data' => $request->all(),

            // response status
            'response_status' => 200,

            'response_data' => $data,

            // IP (backend se)
            'ip_address' => $request->ip(),

            // user agent (optional but useful)
            'user_agent' => $request->userAgent(),
        ]);


        $data = self::encryptdata($data);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $data
        ], 200);
    }

    public function RegisterInitDoc(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dob' => 'required|date',
            'gender' => 'required|string',
            'aadhar_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_back',
            'aadhar_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_front',
            'passport_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_back',
            'passport_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_front',
            'voter_id_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_back',
            'voter_id_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_front',
            'driving_license_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_back',
            'driving_license_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_front',
            'driving_license' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'rent_docs.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'electricity_bill.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'phone_bill.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'text_docs' => 'nullable|string',
            'text_address' => 'nullable|string',
            'text_dob' => 'nullable|string',
            'text_name' => 'nullable|string',
            'doc_ocr_status' => 'nullable|in:0,1',
            'match_ocr_status' => 'nullable|in:0,1',
            'name_ocr_status' => 'nullable|in:0,1',
            'dob_ocr_status' => 'nullable|in:0,1',
        ]);

        if (
            !$request->hasFile('aadhar_front') ||
            !$request->hasFile('aadhar_back') ||
            !$request->hasFile('passport_front') ||
            !$request->hasFile('passport_back') ||
            !$request->hasFile('voter_id_front') ||
            !$request->hasFile('voter_id_back') ||
            !$request->hasFile('driving_license_front') ||
            !$request->hasFile('driving_license_back') ||
            !$request->hasFile('driving_license') ||
            !$request->hasFile('rent_docs') ||
            !$request->hasFile('electricity_bill') ||
            !$request->hasFile('phone_bill')
        ) {
            $doc_status = 0;
        } else {
            $doc_status = 1;
        }

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();


        if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
            $this->clearAwaitStatus($request);
        }

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'User not found',
            ]);
        }

        $documents = ['aadhar', 'passport', 'voter_id'];
        $stored_files = [];

        foreach ($documents as $doc) {

            $frontInput = $doc . '_front';
            $backInput  = $doc . '_back';

            if ($request->hasFile($frontInput) && $request->hasFile($backInput)) {

                // 🔥 Delete old files if exist
                if ($user->{$frontInput} && Storage::disk('private')->exists($user->{$frontInput})) {
                    Storage::disk('private')->delete($user->{$frontInput});
                }

                if ($user->{$backInput} && Storage::disk('private')->exists($user->{$backInput})) {
                    Storage::disk('private')->delete($user->{$backInput});
                }

                // Store new files
                $frontPath = $request->file($frontInput)->store('documents/' . $doc, 'private');
                $backPath  = $request->file($backInput)->store('documents/' . $doc, 'private');

                // Save paths for DB update
                $stored_files[$frontInput] = $frontPath;
                $stored_files[$backInput]  = $backPath;
            }
        }


        $document = ['aadhar', 'passport', 'voter_id', 'driving_license'];
        $stored_files = [];

        foreach ($document as $doc) {
            $front = $request->hasFile($doc . '_front');
            $back = $request->hasFile($doc . '_back');

            if ($front && $back) {
                $front_path = $request->file($doc . '_front')->store('documents/' . $doc, 'private');
                $back_path = $request->file($doc . '_back')->store('documents/' . $doc, 'private');
                $stored_files[$doc] = ['front' => $front_path, 'back' => $back_path];
            }
        }
        $rent_docs_files = [];

        if ($request->hasFile('rent_docs')) {
            $files = $request->file('rent_docs');


            if (!is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $file) {
                if ($file->isValid()) {
                    $path = $file->store('documents/rent_docs', 'private');
                    $rent_docs_files[] = $path;
                }
            }
        }

        // dd($user->id);

        $rent_docs = json_encode($rent_docs_files);


        $electricity_bill_files = [];

        if ($request->hasFile('electricity_bill')) {
            $files = $request->file('electricity_bill');


            if (!is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $file) {
                if ($file->isValid()) {
                    $path = $file->store('documents/electricity_bill', 'private');
                    $electricity_bill_files[] = $path;
                }
            }
        }

        $electricity_bill = json_encode($electricity_bill_files);
        // dd($user->id);


        // dd($rent_docs);
        $phone_bill_files = [];

        if ($request->hasFile('phone_bill')) {
            $files = $request->file('phone_bill');


            if (!is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $file) {
                if ($file->isValid()) {
                    $path = $file->store('documents/phone_bill', 'private');
                    $phone_bill_files[] = $path;
                }
            }
        }
        // dd($user->id);


        $phone_bill = json_encode($phone_bill_files);

        $driving_license_files = [];

        if ($request->hasFile('driving_license')) {
            $files = $request->file('driving_license');


            if (!is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $file) {
                if ($file->isValid()) {
                    $path = $file->store('documents/driving_license', 'private');
                    $driving_license_files[] = $path;
                }
            }
        }


        $driving_license = json_encode($driving_license_files);

        $updateData = [
            'dob' => $request->input('dob'),
            'gender' => $request->input('gender'),
            'aadhar' => json_encode($stored_files['aadhar'] ?? []),
            'passport' => json_encode($stored_files['passport'] ?? []),
            'voter_id' => json_encode($stored_files['voter_id'] ?? []),
            'driving_license' => $driving_license,
            'rent_docs' => $rent_docs,
            'electricity_bill' => $electricity_bill,
            'phone_bill' => $phone_bill,
            'second_step' => 1,
            'second_step_at' => Carbon::now(),
            'user_updated_at' => Carbon::now(),
            'hold_status' => 0,
        ];


        $optionalFields = [
            'doc_text' => $request->text_docs,
            'address_text' => $request->text_address,
            'text_dob' => $request->text_dob,
            'text_name' => $request->text_name,
            'doc_ocr_status' => $request->doc_ocr_status,
            'match_ocr_status' => $request->match_ocr_status,
            'name_ocr_status' => $request->name_ocr_status,
            'dob_ocr_status' => $request->dob_ocr_status,
        ];

        foreach ($optionalFields as $key => $value) {
            if (!is_null($value)) {
                $updateData[$key] = $value;
            }
        }

        $user->update($updateData);


        UserFlowLog::create([
            'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

            // device id (firebase_token use kar le as fallback)
            'device_id' => $request->header('device-id') ?? $request->firebase_token,

            // kaunsi API hit hui
            'api_name' => 'registerdocint',

            // flow step (as per mapping)
            'step' => 6,

            // main ya side
            'flow_type' => 'main',

            // request data (sensitive hata ke)
            'request_data' => $request->all(),

            // response status
            'response_status' => 200,

            'response_data' => $updateData,

            // IP (backend se)
            'ip_address' => $request->ip(),

            // user agent (optional but useful)
            'user_agent' => $request->userAgent(),
        ]);


        // $email = $user->email;
        // $subject = 'Neighbrsnook registration';
        // $msg = "Hi {$user->name},<br><br>Your registration is complete and your account will be live after a quick verification. You will be able to use the app and all its features soon after.<br><br>We are delighted to have you onboard.";

        // SendRegistrationMailJob::dispatch($email, $subject, $msg);

        // // Admin emails
        // $adminUsers = Admin::where('role_id', 1)->get();
        // $cityname_user = $user->city->name;
        // $cityPart = !empty($cityname_user) ? " " . $cityname_user : "";

        // if ($adminUsers->count() > 0) {
        //     $fullName = trim($user->name);
        //     $neighborhoodName = $user->Neighborhood->name ?? 'Unknown Neighborhood';

        //     $adminMessage = "New user {$fullName} <br><br> has registered in {$neighborhoodName} Neighborhood. <br>Kindly review and Approve.<br>";
        //     $subject = 'New User registration Request for Neighbrsnook in' .  $cityPart;

        //     foreach ($adminUsers->pluck('email') as $adminEmail) {
        //         SendRegistrationMailJob::dispatch($adminEmail, $subject, $adminMessage);
        //     }
        // }


        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Documents updated successfully',
        ]);
    }

    public function RegisterReferalDocinit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dob' => 'required|date',
            'gender' => 'required|string',
            'referral_code' => 'required|string|regex:/^[A-Za-z0-9_-]{3,20}$/',
            'aadhar_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_back',
            'aadhar_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_front',
            'passport_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_back',
            'passport_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_front',
            'voter_id_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_back',
            'voter_id_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_front',
            'driving_license_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_back',
            'driving_license_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_front',
            'rent_docs.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'electricity_bill.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'phone_bill.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'text_docs' => 'nullable|string',
            'text_address' => 'nullable|string',
            'text_dob' => 'nullable|string',
            'text_name' => 'nullable|string',
            'doc_ocr_status' => 'nullable|in:0,1',
            'match_ocr_status' => 'nullable|in:0,1',
            'name_ocr_status' => 'nullable|in:0,1',
            'dob_ocr_status' => 'nullable|in:0,1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'User not found',
            ], 404);
        }

        try {

            /* ---------------- OPTIMIZED PART START ---------------- */

            // Fetch awaiting only once
            $awaiting = Awaiting::where('user_id', $user->id)->first();
            $await_status = $awaiting ? $awaiting->status : 0;

            // Prepare documents
            $documentTypes = ['aadhar', 'passport', 'voter_id', 'driving_license'];
            $stored_files = [];

            foreach ($documentTypes as $doc) {
                if ($request->hasFile($doc . '_front') && $request->hasFile($doc . '_back')) {
                    $stored_files[$doc] = [
                        'front' => $request->file($doc . '_front')->store("documents/{$doc}", 'private'),
                        'back'  => $request->file($doc . '_back')->store("documents/{$doc}", 'private'),
                    ];
                }
            }

            $rent_docs_files = [];
            if ($request->hasFile('rent_docs')) {
                foreach ((array) $request->file('rent_docs') as $file) {
                    if ($file->isValid()) {
                        $rent_docs_files[] = $file->store('documents/rent_docs', 'private');
                    }
                }
            }

            $electricity_bill_files = [];
            if ($request->hasFile('electricity_bill')) {
                foreach ((array) $request->file('electricity_bill') as $file) {
                    if ($file->isValid()) {
                        $electricity_bill_files[] = $file->store('documents/electricity_bill', 'private');
                    }
                }
            }

            $phone_bill_files = [];
            if ($request->hasFile('electricity_bill')) {
                foreach ((array) $request->file('phone_bill') as $file) {
                    if ($file->isValid()) {
                        $phone_bill_files[] = $file->store('documents/phone_bill', 'private');
                    }
                }
            }

            $allDocsNull =
                empty($stored_files['aadhar'] ?? []) &&
                empty($stored_files['passport'] ?? []) &&
                empty($stored_files['voter_id'] ?? []) &&
                empty($stored_files['driving_license'] ?? []) &&
                empty($rent_docs_files) &&
                empty($electricity_bill_files) &&
                empty($phone_bill_files);

            $shouldSendWelcomeEmail = $allDocsNull || $await_status == 1;

            if ($awaiting) {
                $this->clearAwaitStatus($request);
            }

            $referral_code = $request->input('referral_code');

            /* ---------------- REFERRAL CASE ---------------- */



            $referral = Referral::where('referral_code', $referral_code)->first();

            if (!$referral) {
                return response()->json([
                    'status' => false,
                    'code' => 400,
                    'message' => 'Invalid referral code. Please check and try again.'
                ], 400);
            }

            $referrer_id = $referral->referrer_user_id;

            $data = [
                'dob' => $request->dob,
                'gender' => $request->gender,
                'aadhar' => json_encode($stored_files['aadhar'] ?? []),
                'passport' => json_encode($stored_files['passport'] ?? []),
                'voter_id' => json_encode($stored_files['voter_id'] ?? []),
                'driving_license' => json_encode($stored_files['driving_license'] ?? []),
                'rent_docs' => json_encode($rent_docs_files),
                'electricity_bill' => json_encode($electricity_bill_files),
                'phone_bill' => json_encode($electricity_bill_files),
                'second_step' => 1,
                'second_step_at' => Carbon::now(),
                'verified' => 1,
                'referral_code_used' => $referral_code,
                'referal_verfied_id' => $referrer_id,
                'doc_text' => $request->text_docs ?? "",
                'address_text' => $request->text_address ?? "",
                'doc_ocr_status' => $request->doc_ocr_status ?? 0,
                'user_updated_at' => Carbon::now(),
                'hold_status' => 0,
                'text_dob' => $request->text_dob ?? "",
                'text_name' => $request->text_name ?? "",
                'doc_ocr_status' => $request->doc_ocr_status ?? 0,
                'match_ocr_status' => $request->match_ocr_status ?? 0,
                'name_ocr_status' => $request->name_ocr_status ?? 0,
                'dob_ocr_status' => $request->dob_ocr_status ?? 0,
            ];

            $user->update($data);

            Approval::create([
                'user_id' => $user->id,
                'name' => 1,
                'dob' => 1,
                'address' => 1,
                'referal_approval_id' => $referrer_id,
            ]);

            $referral->markAsCompleted($user->id);

            $email = $user->email;
            $subject = 'Neighbrsnook registration';
            $msg = "Hi {$user->name},<br><br>Thank you for choosing Neighbrsnook. You're all set! Start connecting with your neighbours and join the community.";

            SendRegistrationMailJob::dispatch($email, $subject, $msg);


            // $mailService = new MailService();
            // $mailService->mail(
            //     $user->email,
            //     'Neighbrsnook registration',
            //     $shouldSendWelcomeEmail
            //         ? "Hi {$user->name},<br><br>Thank you for choosing Neighbrsnook. You're all set! Start connecting with your neighbours and join the community."
            //         : "Hi {$user->name},<br><br>Your registration is complete and your account will be live after a quick verification. You will be able to use the app and all its features soon after.<br><br>We are delighted to have you onboard."
            // );

            UserFlowLog::create([
                'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                // device id (firebase_token use kar le as fallback)
                'device_id' => $request->header('device-id') ?? $request->firebase_token,

                // kaunsi API hit hui
                'api_name' => 'registerreferalDocint',

                // flow step (as per mapping)
                'step' => 6,

                // main ya side
                'flow_type' => 'main',

                // request data (sensitive hata ke)
                'request_data' => $request->all(),

                // response status
                'response_status' => 200,

                'response_data' => $data,

                // IP (backend se)
                'ip_address' => $request->ip(),

                // user agent (optional but useful)
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Thank you for choosing Neighbrsnook. You\'re all set! Start connecting with your neighbours and join the community.',
            ]);
        } catch (\Exception $e) {

            \Log::error('Registration error: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Error during registration: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function AuthNeighbourhood(Request $request)
    {
        $user = auth('api')->user();

        $data =
            [
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => [
                    'latitude' => $user->latitude,
                    'longitude' => $user->longitude,
                    'neighborhood_id' => $user->neighborhood_id,
                    'neighborhood_name' => $user->Neighborhood->name,
                ]
            ];


        $encryptedData = Crypt::encrypt(json_encode($data));
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encryptedData,
        ]);
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone_no' => 'required|numeric|digits_between:10,15',
            'password' => 'required|string|min:5',
            'terms' => 'required|accepted',
            'firebase_token' => 'required'
        ]);

        $validated_data = $validator->validated();
        $authUser = auth('api')->user();

        if ($authUser) {
            // Check if email or phone is being used by some other user
            if (User::where('email', $validated_data['email'])->where('id', '!=', $authUser->id)->exists()) {
                return response()->json([
                    'status' => false,
                    'code' => 409,
                    'error' => 'Email already exists for another user',
                ], 409);
            }

            if (User::where('phone_no', $validated_data['phone_no'])->where('id', '!=', $authUser->id)->exists()) {
                return response()->json([
                    'status' => false,
                    'code' => 409,
                    'error' => 'Phone number already exists for another user',
                ], 409);
            }

            // Update existing user
            $authUser->name = $validated_data['name'];
            $authUser->email = $validated_data['email'];
            $authUser->phone_no = $validated_data['phone_no'];
            $authUser->password = Hash::make($validated_data['password']);
            $authUser->firebase_token = $validated_data['firebase_token'];
            $authUser->terms = 1;
            $authUser->status = 1;
            $authUser->first_step = 1;
            $authUser->hold_status = 0;
            $authUser->user_updated_at = Carbon::now();
            $authUser->update();

            // Remove from Awaiting if exists
            if ($awaiting_user = Awaiting::where('user_id', $authUser->id)->first()) {
                $this->clearAwaitStatus($request);
            }

            $token = auth('api')->login($authUser);

            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'User updated successfully',
                'data' => [
                    'id' => $authUser->id,
                    'token' => $token,
                ],
            ];

            $encryptedData = Crypt::encrypt(json_encode($data));

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'User updated successfully',
                'data' => $encryptedData,
            ], 200);
        }

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        if (User::where('email', $request->email)->exists()) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'error' => 'Email already exists',
            ], 409);
        }

        if (User::where('phone_no', $request->phone_no)->exists()) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'error' => 'Phone number already exists',
            ], 409);
        }

        // ========================================
        // NEW: REFERRAL STATUS CHECK
        // ========================================
        $referral_status = 0;
        $referral_data = [
            'refer_status' => 0,
            'refer_neighbourhood_id' => '',
            'refer_neighbourhood_name' => '',
            'refer_city_name' => '',
            'refer_state_name' => '',
            'refer_country_name' => '',
            'refer_pincode' => '',
            'refer_latitude' => '',
            'refer_longitude' => '',
        ];

        // Check if this phone has a pending referral
        $referral = Referral::where('referred_phone', $request->phone_no)
            ->where('status', 'pending')
            ->with([
                'neighborhood.city',
                'neighborhood.state',
                'neighborhood.country'
            ])
            ->latest()
            ->first();

        if ($referral) {
            $referral_status = 1;

            // Extract neighborhood details
            $referral_data['refer_status'] = 1;
            $referral_data['refer_neighbourhood_id'] = (string)($referral->neighbourhood_id ?? '');

            if ($referral->neighborhood) {
                $referral_data['refer_neighbourhood_name'] = $referral->neighborhood->name ?? '';
                $referral_data['refer_city_name'] = $referral->neighborhood->city->name ?? '';
                $referral_data['refer_state_name'] = $referral->neighborhood->state->name ?? '';
                $referral_data['refer_country_name'] = $referral->neighborhood->country->name ?? '';
                $referral_data['refer_pincode'] = $referral->neighborhood->pincode ?? '';
                $referral_data['refer_latitude'] = $referral->neighborhood->latitude ?? '';
                $referral_data['refer_longitude'] = $referral->neighborhood->longitude ?? '';
            }
        }

        // ========================================
        // END: REFERRAL STATUS CHECK
        // ========================================

        $hash_pass = Hash::make($validator->validated()['password']);
        $validated_data['password'] = $hash_pass;
        $validated_data['terms'] = 1;
        $validated_data['status'] = 1;
        $validated_data['first_step'] = 1;
        $validated_data['first_step_at'] = Carbon::now();;

        $user = User::create($validated_data);
        $token = auth('api')->login($user);

        if ($user) {
            UserDefaultSetting::create([
                'user_id' => $user->id
            ]);
        }

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'User registered successfully',
            'data' => [
                'id' => $user->id,
                'token' => $token,
                // Include referral data in response
                'referral' => $referral_data,
            ],
        ];

        UserFlowLog::create([
            'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

            // device id (firebase_token use kar le as fallback)
            'device_id' => $request->header('device-id') ?? $request->firebase_token,

            // kaunsi API hit hui
            'api_name' => 'register',

            // flow step (as per mapping)
            'step' => 1,

            // main ya side
            'flow_type' => 'main',

            // request data (sensitive hata ke)
            'request_data' => [
                'name' => $request->name,
                'email' => $request->email,
                'phone_no' => $request->phone_no,
            ],

            // response status
            'response_status' => 200,

            'response_data' => $data,

            // IP (backend se)
            'ip_address' => $request->ip(),

            // user agent (optional but useful)
            'user_agent' => $request->userAgent(),
        ]);

        $encryptedData = Crypt::encrypt(json_encode($data));

        if ($user) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'User registered successfully',
                'data' => $encryptedData,
            ], 200);
        }

        return response()->json([
            'status' => false,
            'code' => 500,
            'error' => 'User registration failed',
        ], 500);
    }

    public function DeviceRegister(Request $request)
    {
        // Normalize platform
        if ($request->has('device_platform')) {
            $request->merge([
                'device_platform' => strtolower($request->device_platform)
            ]);
        }

        $request->validate([
            'device_id' => 'required',
            'device_model' => 'required',
            'device_platform' => 'required|in:android,ios',
            'device_imei' => 'nullable',
            'version' => 'nullable',

        ]);

        $user = Auth::user();

        $device = UserDevice::create([
            'user_id'        => $user->id,
            'device_id'      => $request->device_id,
            'device_model'   => $request->device_model,
            'device_platform' => $request->device_platform,
            'device_imei'    => $request->device_imei,
            'version' => $request->version,
        ]);

        if ($device) {
            return response()->json([
                'status' => true,
                'code'   => 200,
                'message' => 'Device registered successfully',
            ], 200);
        }



        return response()->json([
            'status' => false,
            'code'   => 500,
            'error'  => 'Device registration failed',
        ], 500);
    }

    public function DeviceList(Request $request)
    {
        $user = Auth::user();
        $id = $user->id;
        $devices = UserDevice::where('user_id', $id)->get();
        if ($devices) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'devices' => $devices,
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'No devices found',
            ], 404);
        }
    }

    public function DeviceUnRegister(Request $request)
    {
        $request->validate([
            'device_id' => 'required',
        ]);

        $user = Auth::user();
        $id = $user->id;

        $device = UserDevice::where('user_id', $id)->where('device_id', $request->device_id)->first();

        if ($device) {
            $device->delete();
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Device unregistered successfully'
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Device not found',
            ], 404);
        }
    }

    public function UnAuthpassReset(Request $request)
    {
        $request->validate([
            'phone_no' => 'nullable|numeric|digits_between:10,15',
            'email' => 'nullable|email',
            'password' => 'required|confirmed',
        ]);

        $phone_no = $request->input('phone_no');
        $email = $request->input('email');
        $pass = $request->input('password');

        if (!$phone_no && !$email) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'error' => "Either phone number or email is required",
            ], 403);
        }

        $user = $phone_no
            ? User::where('phone_no', $phone_no)->first()
            : User::where('email', $email)->first();

        if ($user) {
            $user->password = Hash::make($pass);
            $user->user_updated_at = Carbon::now();
            $user->update();

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Password changed successfully.'
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => "User record does not exist.",
            ], 404);
        }
    }

    public function send_otp_forgot(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'phone_no' => 'required|numeric|digits_between:10,15|exists:users,phone_no',
        ]);


        $user = User::where('phone_no', $request->input('phone_no'))->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'This phone number does not exist in our records.'
            ], 404);
        }

        $phone_no = $request->input('phone_no');

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://www.smsalert.co.in/api/mverify.json?apikey=64c4c6b6e9edb&sender=NBRSNK&mobileno=' . $phone_no . '&template=OTP%20for%20mobile%20number%20verification%20on%20Neighbrsnook%20is%20[otp%20length%3D%276%27%20retry%3D%274%27%20validity%3D%2710%27]%20and%20is%20valid%20for%2010%20minutes.%20Do%20not%20share%20OTP%20with%20anyone%20for%20security%20reasons.%0AHabitat%20Konnect%20LLP');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $response = curl_exec($ch);
        curl_close($ch);

        if ($response) {
            $decodedResponse = json_decode($response, true);

            if (isset($decodedResponse['status']) && $decodedResponse['status'] == 'success') {
                $data = [
                    'status' => true,
                    'code' => 200,
                    'message' => 'OTP sent successfully to ' . $phone_no,
                ];
                $encryptedData = Crypt::encrypt(json_encode($data));

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'OTP sent successfully.',
                    'data' => $encryptedData
                ], 200);
            } else {
                // API returned error status
                return response()->json([
                    'status' => false,
                    'code' => 400,
                    'error' => 'OTP could not be sent. Please try again later.'
                ], 400);
            }
        } else {
            // cURL failure or no response
            return response()->json([
                'status' => false,
                'code' => 500,
                'error' => 'OTP service is temporarily unavailable.'
            ], 500);
        }
    }


    public function otp_verify_forgot(Request $request)
    {
        // Validate the incoming request
        $validate = Validator::make($request->all(), [
            'phone_no' => 'required|numeric|digits_between:10,15|exists:users,phone_no',

            'otp' => 'required|numeric',
        ]);

        // If validation fails, return error response
        if ($validate->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'error' => $validate->errors()->first()
            ], 422);
        }

        // Get validated data
        $validated_data = $validate->validated();
        $phone_no = $validated_data['phone_no'];
        $otp = $validated_data['otp'];

        // Initialize cURL and set options for the API call
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => "https://www.smsalert.co.in/api/mverify.json?apikey=64c4c6b6e9edb&mobileno=" . $phone_no . "&code=" . $otp . "",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
        ));

        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);

        if ($data && isset($data['description']['desc'])) {
            // $desc = strtolower($data['desc']);
            $desc = $data['description']['desc'];
            if (str_contains($desc, 'Code does not match.')) {
                // Fail response
                $wrapped = [
                    'status' => false,
                    'code' => 401,
                    'error' => 'OTP does not match',
                    'data' => $data
                ];
                $encryptedData = Crypt::encrypt(json_encode($wrapped));

                return response()->json([
                    'status' => false,
                    'code' => 401,
                    'error' => 'OTP does not match',
                    // 'data' => $encryptedData
                ], 401);
            } elseif (str_contains($desc, 'Code Matched successfully.')) {
                // Success response
                $wrapped = [
                    'status' => true,
                    'code' => 200,
                    'message' => 'OTP verified successfully',
                    'data' => $data
                ];
                $encryptedData = Crypt::encrypt(json_encode($wrapped));

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'OTP verified successfully',
                    'data' => $encryptedData
                ], 200);
            }
        }

        // Fallback for unknown/invalid response
        $wrapped = [
            'status' => false,
            'code' => 500,
            'error' => 'Failed to verify OTP. Please try again.',
            // 'data' => $data ?? ""
        ];
        $encryptedData = Crypt::encrypt(json_encode($wrapped));

        return response()->json([
            'status' => false,
            'code' => 500,
            'error' => 'Failed to verify OTP. Please try again.',
            // 'data' => $encryptedData
        ], 500);
    }

    public function AuthPassReset(Request $request)
    {
        $user = Auth::user();
        $id = $user->id;

        $request->validate([
            'oldpassword' => 'required',
            'password' => 'required|confirmed',
        ]);

        $oldpass = $request->input('oldpassword');
        $newpass = $request->input('password');

        $currentpass = $user->password;

        $oldpassverify = Hash::check($oldpass, $currentpass);

        if ($oldpassverify) {
            $user->password = Hash::make($newpass);
            $user->update();

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Password changed successfully.'
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => "The old password does not match.",
            ], 404);
        }
    }



    public function updateUserDefaultSettings(Request $request)
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'address_visibility' => 'nullable|boolean',
            'profession_visibility' => 'nullable|boolean',
            'emergency_phone_visibility' => 'nullable|boolean',
            'phone_visibility' => 'nullable|boolean',
            'show_email' => 'nullable|boolean',

            'post_module_inapp_notification' => 'nullable|boolean',
            'post_module_email_notification' => 'nullable|boolean',

            'poll_module_inapp_notification' => 'nullable|boolean',
            'poll_module_email_notification' => 'nullable|boolean',

            'event_module_inapp_notification' => 'nullable|boolean',
            'event_module_email_notification' => 'nullable|boolean',

            'direct_message_module_inapp_notification' => 'nullable|boolean',
            'direct_message_module_email_notification' => 'nullable|boolean',

            'group_module_inapp_notification' => 'nullable|boolean',
            'group_module_email_notification' => 'nullable|boolean',

            'business_module_inapp_notification' => 'nullable|boolean',
            'business_module_email_notification' => 'nullable|boolean',

            'market_module_inapp_notification' => 'nullable|boolean',
            'market_module_email_notification' => 'nullable|boolean',
        ]);

        // dd($validated);

        $settings = UserDefaultSetting::firstOrNew(['user_id' => $userId]);

        $settings->fill($validated);
        $settings->user_id = $userId;
        $settings->save();

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'User default settings updated successfully.',
        ]);
    }



    public function getUserDefaultSettings(Request $request)
    {
        $userId = Auth::id();

        $settings = UserDefaultSetting::firstOrCreate([
            'user_id' => $userId
        ]);

        // dd($settings);

        $responseData = [
            'address_visibility'                      => (bool) $settings->address_visibility,
            'profession_visibility'                   => (bool) $settings->profession_visibility,
            'emergency_phone_visibility'              => (bool) $settings->emergency_phone_visibility,
            'phone_visibility'                        => (bool) $settings->phone_visibility,
            'show_email'                              => (bool) $settings->show_email,

            'post_module_inapp_notification'          => (bool) $settings->post_module_inapp_notification,
            'post_module_email_notification'          => (bool) $settings->post_module_email_notification,

            'poll_module_inapp_notification'          => (bool) $settings->poll_module_inapp_notification,
            'poll_module_email_notification'          => (bool) $settings->poll_module_email_notification,

            'event_module_inapp_notification'         => (bool) $settings->event_module_inapp_notification,
            'event_module_email_notification'         => (bool) $settings->event_module_email_notification,

            'direct_message_module_inapp_notification'   => (bool) $settings->direct_message_module_inapp_notification,
            'direct_message_module_email_notification'  => (bool) $settings->direct_message_module_email_notification,

            'group_module_inapp_notification'         => (bool) $settings->group_module_inapp_notification,
            'group_module_email_notification'         => (bool) $settings->group_module_email_notification,

            'business_module_inapp_notification'      => (bool) $settings->business_module_inapp_notification,
            'business_module_email_notification'      => (bool) $settings->business_module_email_notification,

            'market_module_inapp_notification'        => (bool) $settings->market_module_inapp_notification,
            'market_module_email_notification'        => (bool) $settings->market_module_email_notification,
        ];

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'User default settings fetched successfully.',
            'data' => $responseData
        ];

        $data = self::encryptdata($data);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'User default settings fetched successfully.',
            'data' => $data
        ]);
    }


    private function convertNullToEmpty($array)
    {
        array_walk_recursive($array, function (&$value) {
            if (is_null($value)) {
                $value = '';
            }
        });

        return $array;
    }

    public function privateImage($path)
    {

        if (Str::startsWith($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        $disk = Storage::disk('private');
        if (!$disk->exists($path)) {
            abort(404);
        }
        $stream = $disk->readStream($path);
        $mime = $disk->mimeType($path);

        return response()->stream(function () use ($stream) {
            fpassthru($stream);
        }, 200, ['Content-Type' => $mime]);
    }


    public function UserData(Request $request)
    {
        $request->validate([
            'other_user_id' => 'nullable|exists:users,id',
            'profile' => 'nullable|in:1'
        ]);

        $user_auth = Auth::user();


        if ($request->has('other_user_id') && !is_null($request->other_user_id)) {
            $user_auth = User::find($request->other_user_id);

            if ($user_auth->defaultSettings->emergency_phone_visibility == 0) {
                $emergency_phone = "";
            } else {
                $emergency_phone = $user_auth->emer_phone;
            }

            if ($user_auth->defaultSettings->phone_visibility == 0) {
                $phone = " ";
            } else {
                $phone = $user_auth->phone_no;
            }

            if ($user_auth->defaultSettings->address_visibility == 0) {
                $address = " ";
            } else {
                $address = $user_auth->address;
            }
        }
        $id = $user_auth->id;

        if (!$request->has('other_user_id') || is_null($request->other_user_id)) {
            $emergency_phone = $user_auth->emer_phone;
            $phone = $user_auth->phone_no;
            $address = $user_auth->address;
        }
        $user = User::with([
            'neighborhood',
            'country',
            'state',
            'city',
            'posts',
            'markets',
            'events',
            'businesses',
            'groups',
            'polls',
            'favoritePosts',
            'favoriteGroups',
            'favoriteEvents',
            'favoriteBusiness',
            'referralUsedFor.neighborhood',
            'referralUsedFor.referrerUser.city',
            'referralUsedFor.referrerUser.state',
            'referralUsedFor.referrerUser.country',
        ])->find($id);

        /* ---------------- Referral & Referrer Info (ONLY FOR AUTH USER) ---------------- */

        $referredStatus = false;

        $referrerNeighborhoodName  = null;
        $referrerNeighborhoodLat = null;
        $referrerNeighborhoodLng = null;

        $referrerCity    = null;
        $referrerState   = null;
        $referrerCountry = null;
        $referrerPincode = null;
        $referrerPhone   = null;

        if (!$request->has('other_user_id') || is_null($request->other_user_id)) {

            // Try to find referral by user ID first (if already linked)
            $referral = $user->referralUsedFor;

            // If not found by user ID, try to find by phone number
            if (!$referral && !empty($user->phone_no)) {
                $referral = Referral::where('referred_phone', $user->phone_no)
                    ->whereNull('referred_user_id') // Only unlinked referrals
                    ->orWhere('referred_user_id', $user->id) // Or already linked
                    ->first();
            }

            if ($referral) {
                $referredStatus = true;

                /* --- Neighborhood comes from REFERRAL table --- */
                $neigh = $referral->neighborhood;

                if ($neigh) {
                    $referrerNeighborhoodName  = $neigh->name;
                    $referrerNeighborhoodLat = $neigh->latitude;
                    $referrerNeighborhoodLng = $neigh->longitude;
                }

                /* --- Referrer user info --- */
                if ($referral->referrerUser) {
                    $referrer = $referral->referrerUser;

                    $referrerCity    = $referrer->city->name ?? '';
                    $referrerState   = $referrer->state->name ?? '';
                    $referrerCountry = $referrer->country->name ?? '';
                    $referrerPincode = $referrer->pincode ?? '';
                    $referrerPhone   = $referrer->phone_no ?? '';
                }

                /* --- If phone is stored in referral row (when user not registered yet) --- */
                if (empty($referrerPhone)) {
                    $referrerPhone = $referral->referred_phone ?? '';
                }

                // OPTIONAL: Link the referral to the user if not already linked
                if (empty($referral->referred_user_id)) {
                    $referral->update([
                        'referred_user_id' => $user->id,
                        'referred_name' => $user->name, // Update name if available
                        'referred_email' => $user->email, // Update email if available
                    ]);
                }
            }
        }
        /* ----------------------------------------------------------------------- */

        $docs = $user->documents ?? [];

        // dd($docs);

        $uploaded_doc = null;
        $doc_image = null;


        $user_business_count = 0;


        if (!$request->has('other_user_id') || is_null($request->other_user_id)) {

            $user_business_count = $user->businesses->count();



            // Aadhar
            if (!empty($docs['aadhar'])) {
                $aadhar = is_string($docs['aadhar']) ? json_decode($docs['aadhar'], true) : $docs['aadhar'];
                if (isset($aadhar['front']) || isset($aadhar['back'])) {
                    $uploaded_doc = "Aadhaar";
                    $doc_image = [
                        "front" => !empty($aadhar['front']) ? route('jwtauth.image', ['path' => 'storage/' . $aadhar['front']]) : '',
                        "back"  => !empty($aadhar['back']) ? route('jwtauth.image', ['path' => 'storage/' . $aadhar['back']]) : ''
                    ];
                }
            }

            // Passport
            if (empty($uploaded_doc) && !empty($docs['passport'])) {
                $passport = is_string($docs['passport']) ? json_decode($docs['passport'], true) : $docs['passport'];
                if (isset($passport['front']) || isset($passport['back'])) {
                    $uploaded_doc = "Passport";
                    $doc_image = [
                        "front" => !empty($passport['front']) ? route('jwtauth.image', ['path' => 'storage/' . $passport['front']]) : '',
                        "back"  => !empty($passport['back']) ? route('jwtauth.image', ['path' => 'storage/' . $passport['back']]) : ''
                    ];
                }
            }

            // Voter ID
            if (empty($uploaded_doc) && !empty($docs['voter_id'])) {
                $voter = is_string($docs['voter_id']) ? json_decode($docs['voter_id'], true) : $docs['voter_id'];
                if (isset($voter['front']) || isset($voter['back'])) {
                    $uploaded_doc = "Voter ID";
                    $doc_image = [
                        "front" => !empty($voter['front']) ? route('jwtauth.image', ['path' => 'storage/' . $voter['front']]) : '',
                        "back"  => !empty($voter['back']) ? route('jwtauth.image', ['path' => 'storage/' . $voter['back']]) : ''
                    ];
                }
            }

            // Driving License
            if (empty($uploaded_doc) && !empty($docs['driving_license'])) {
                $dl = is_string($docs['driving_license']) ? json_decode($docs['driving_license'], true) : $docs['driving_license'];
                if (isset($dl['front']) || isset($dl['back'])) {
                    $uploaded_doc = "Driving License";
                    $doc_image = [
                        "front" => !empty($dl['front']) ? route('jwtauth.image', ['path' => 'storage/' . $dl['front']]) : '',
                        "back"  => !empty($dl['back']) ? route('jwtauth.image', ['path' => 'storage/' . $dl['back']]) : ''
                    ];
                }
            }

            // Rent Docs (isko hamesha alag rakho, chahe aadhar ho ya na ho)
            if (!empty($docs['rent_docs'])) {
                $rent = is_string($docs['rent_docs']) ? json_decode($docs['rent_docs'], true) : $docs['rent_docs'];
                if (is_array($rent) && count($rent) > 0) {
                    $uploaded_doc = "Rent";
                    $doc_image = [];
                    foreach ($rent as $r) {


                        $doc_image = [
                            "front" => route('jwtauth.image', ['path' => 'storage/' . $r]),

                        ];
                    }
                }
            }

            if (!empty($docs['electricity_bill'])) {
                $rent = is_string($docs['electricity_bill']) ? json_decode($docs['electricity_bill'], true) : $docs['electricity_bill'];
                if (is_array($rent) && count($rent) > 0) {
                    $uploaded_doc = "Electricity Bill";
                    $doc_image = [];
                    foreach ($rent as $r) {
                        $doc_image = [
                            "front" => route('jwtauth.image', ['path' => 'storage/' . $r]),

                        ];
                    }
                }
            }
        } else {
            $user_business_count = $user->businesses->where('status', 1)->count();
        }




        // dd($doc_image);
        $neighborhood = $user->neighborhood;

        $total_posts = 0;
        $total_markets = 0;
        $total_events = 0;
        $total_businesses = 0;
        $total_groups = 0;
        $total_poll = 0;

        $total_favouite_count = 0;

        if ($neighborhood) {
            $total_posts = \App\Models\Post::where('neighborhood_id', $neighborhood->id)->count();
            $total_markets = \App\Models\MarketplaceProduct::where('neighborhood_id', $neighborhood->id)->count();
            $total_events = \App\Models\Event::where('neighborhood_id', $neighborhood->id)->count();
            $total_businesses = \App\Models\Business::where('neighborhood_id', $neighborhood->id)->where('status', 1)->count();
            $total_groups = \App\Models\Group::where('neighborhood_id', $neighborhood->id)->count();
            $total_poll = \App\Models\Poll::where('neighborhood_id', $neighborhood->id)->count();
        }



        $interestNames = $user->interests->pluck('interest_name')->toArray();


        $interestNamesString = $user->interests->pluck('interest_name')->implode(', ');
        $professionNames = $user->professions->pluck('profession_name')->toArray();

        $professionNamesString = $user->professions->pluck('profession_name')->implode(', ');
        $reasonNames = $user->reasons->pluck('reason_name')->toArray();
        $reasonNamesString = $user->reasons->pluck('reason_name')->implode(', ');
        $reachout = (bool) optional($user->RequestLocation)->reachout;




        $response = [
            "user_id" => $user->id,
            "profile_picture" => ($user->userpic) ? request()->getSchemeAndHttpHost() . '/storage/' . $user->userpic : '',
            'owner_pic' => $user->owner_pic,
            "name" => $user->name,
            'first_step' => $user->first_step,
            'init_step' => $user->init_status,
            // 'second_step' => $user->second_step,
            'second_step' => $user->second_step,
            'third_step' => $user->third_step,
            'verified' => $user->verified,
            'reachout' => $reachout,
            "is_verified_message" => $user->verified ? "User verification completed!" : "User not verified",
            "created_at" => $user->created_at->format('d-m-Y'),
            "date_of_birth" => $user->dob ? \Carbon\Carbon::parse($user->dob)->format('d-m-Y') : '',
            'is_docInIt' => $user->doc_status,
            'badge' => $user->badge,

            "email" => $user->email,
            "phone" => $phone,
            "emergency_phone" => $emergency_phone ?? '',
            'firebase_token' => $user->firebase_token,

            'address' => $address,
            "pincode" => $user->pincode,
            "city" => $user->city->name ?? '',
            "state" => $user->state->name ?? '',
            "country" => $user->country->name ?? '',
            "latitude" => $user->latitude ?? '',
            "longitude" => $user->longitude ?? '',
            "full_address" => trim(
                implode(', ', array_filter([
                    $user->city->name ?? '',
                    $user->state->name ?? '',
                    $user->country->name ?? '',
                ])) . ' - ' . ($user->pincode ?? ''),
                ', -'
            ),

            'intrest' => $interestNamesString,  // array of interest names
            'profession' =>  $professionNamesString,
            'reasons' => $reasonNamesString,


            "gender" => $user->gender ? ucfirst($user->gender) : '',



            "neighborhood_id" => $user->neighborhood->id ?? null,
            "neighborhood_name" => $user->neighborhood->name ?? '',

            "post_count" => $user->posts->count(),
            "market_count" => $user->markets->count(),
            "event_count" => $user->events->count(),
            "business_count" => $user_business_count,
            "group_count" => $user->groups->count(),

            "total_post_count" => $total_posts,
            "total_market_count" => $total_markets,
            "total_event_count" => $total_events,
            "total_business_count" => $total_businesses,
            "total_group_count" => $total_groups,

            "post_percentage" => intval($user->percentage('posts')),
            "market_percentage" => intval($user->percentage('markets')),
            "event_percentage" => intval($user->percentage('events')),
            "business_percentage" => intval($user->percentage('businesses')),
            "group_percentage" => intval($user->percentage('groups')),


            // "favourite_count" => 0,
            // "total_favourite_count" => 0,
            // "favourite_percentage" => 0,

            "polls_count" => $user->polls->count(),
            "total_polls_count" => $total_poll,
            "poll_percentage" => intval($user->percentage('polls')),


        ];

        if (!$request->has('other_user_id') || is_null($request->other_user_id)) {
            if ($uploaded_doc && $doc_image) {
                $response['uploaded_doc'] = $uploaded_doc;
                $response['doc_image'] = $doc_image;
            } else if ($user->digilocker_verified == 1) {
                $response['uploaded_doc'] = "DigiLocker";
            }
        }

        // Add referral info ONLY for auth user (viewing own profile)
        if (!$request->has('other_user_id') || is_null($request->other_user_id)) {
            $response["referred_status"] = $referredStatus;
            $response["referrer_neighborhood_name"] = $referrerNeighborhoodName;
            $response["referrer_neighborhood_latitude"] = $referrerNeighborhoodLat;
            $response["referrer_neighborhood_longitude"] = $referrerNeighborhoodLng;
            $response["referrer_city"] = $referrerCity;
            $response["referrer_state"] = $referrerState;
            $response["referrer_country"] = $referrerCountry;
            $response["referrer_pincode"] = $referrerPincode;
            $response["referrer_address"] = $referrerNeighborhoodName . ' ' . $referrerCity . ' ' .  $referrerState . ' ' .  $referrerCountry . ' ' . $referrerPincode ?? "";
        }


        if ($request->has('profile') && $request->input('profile') == 1 && !$user->verified) {
            Log::info($user_auth->name . 'Come From Profile');

            UserFlowLog::create([
                'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                // device id (firebase_token use kar le as fallback)
                'device_id' => $request->header('device-id') ?? $request->firebase_token,

                // kaunsi API hit hui
                'api_name' => 'profile',

                // flow step (as per mapping)
                'step' => 7,

                // main ya side
                'flow_type' => 'main',

                // request data (sensitive hata ke)
                'request_data' => $request->all(),

                // response status
                'response_status' => 200,

                'response_data' => $response,

                // IP (backend se)
                'ip_address' => $request->ip(),

                // user agent (optional but useful)
                'user_agent' => $request->userAgent(),
            ]);
        }


        $enc = Self::encryptdata([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $response
        ]);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $enc
        ]);
    }

    public function AuthProfile(Request $request)
    {
        $request->validate([
            'other_user_id' => 'nullable|exists:users,id',
            'profile' => 'nullable|in:1'
        ]);

        $user_auth = Auth::user();


        if ($request->has('other_user_id') && !is_null($request->other_user_id)) {
            $user_auth = User::find($request->other_user_id);

            if ($user_auth->defaultSettings->emergency_phone_visibility == 0) {
                $emergency_phone = "";
            } else {
                $emergency_phone = $user_auth->emer_phone;
            }

            if ($user_auth->defaultSettings->phone_visibility == 0) {
                $phone = " ";
            } else {
                $phone = $user_auth->phone_no;
            }

            if ($user_auth->defaultSettings->address_visibility == 0) {
                $address = " ";
            } else {
                $address = $user_auth->address;
            }
        }
        $id = $user_auth->id;

        if (!$request->has('other_user_id') || is_null($request->other_user_id)) {
            $emergency_phone = $user_auth->emer_phone;
            $phone = $user_auth->phone_no;
            $address = $user_auth->address;
        }
        $user = User::with([
            'neighborhood',
            'country',
            'state',
            'city',
            'posts',
            'markets',
            'events',
            'businesses',
            'groups',
            'polls',
            'favoritePosts',
            'favoriteGroups',
            'favoriteEvents',
            'favoriteBusiness',
            'referralUsedFor.neighborhood',
            'referralUsedFor.referrerUser.city',
            'referralUsedFor.referrerUser.state',
            'referralUsedFor.referrerUser.country',
        ])->find($id);

        /* ---------------- Referral & Referrer Info (ONLY FOR AUTH USER) ---------------- */

        $referredStatus = false;

        $referrerNeighborhoodName  = null;
        $referrerNeighborhoodLat = null;
        $referrerNeighborhoodLng = null;

        $referrerCity    = null;
        $referrerState   = null;
        $referrerCountry = null;
        $referrerPincode = null;
        $referrerPhone   = null;

        if (!$request->has('other_user_id') || is_null($request->other_user_id)) {

            // Try to find referral by user ID first (if already linked)
            $referral = $user->referralUsedFor;

            // If not found by user ID, try to find by phone number
            if (!$referral && !empty($user->phone_no)) {
                $referral = Referral::where('referred_phone', $user->phone_no)
                    ->whereNull('referred_user_id') // Only unlinked referrals
                    ->orWhere('referred_user_id', $user->id) // Or already linked
                    ->first();
            }

            if ($referral) {
                $referredStatus = true;

                /* --- Neighborhood comes from REFERRAL table --- */
                $neigh = $referral->neighborhood;

                if ($neigh) {
                    $referrerNeighborhoodName  = $neigh->name;
                    $referrerNeighborhoodLat = $neigh->latitude;
                    $referrerNeighborhoodLng = $neigh->longitude;
                }

                /* --- Referrer user info --- */
                if ($referral->referrerUser) {
                    $referrer = $referral->referrerUser;

                    $referrerCity    = $referrer->city->name ?? '';
                    $referrerState   = $referrer->state->name ?? '';
                    $referrerCountry = $referrer->country->name ?? '';
                    $referrerPincode = $referrer->pincode ?? '';
                    $referrerPhone   = $referrer->phone_no ?? '';
                }

                /* --- If phone is stored in referral row (when user not registered yet) --- */
                if (empty($referrerPhone)) {
                    $referrerPhone = $referral->referred_phone ?? '';
                }

                // OPTIONAL: Link the referral to the user if not already linked
                if (empty($referral->referred_user_id)) {
                    $referral->update([
                        'referred_user_id' => $user->id,
                        'referred_name' => $user->name, // Update name if available
                        'referred_email' => $user->email, // Update email if available
                    ]);
                }
            }
        }
        /* ----------------------------------------------------------------------- */

        $docs = $user->documents ?? [];

        // dd($docs);

        $uploaded_doc = null;
        $doc_image = null;


        $user_business_count = 0;


        if (!$request->has('other_user_id') || is_null($request->other_user_id)) {

            $user_business_count = $user->businesses->count();



            // Aadhar
            if (!empty($docs['aadhar'])) {
                $aadhar = is_string($docs['aadhar']) ? json_decode($docs['aadhar'], true) : $docs['aadhar'];
                if (isset($aadhar['front']) || isset($aadhar['back'])) {
                    $uploaded_doc = "Aadhaar";
                    $doc_image = [
                        "front" => !empty($aadhar['front']) ? route('jwtauth.image', ['path' => 'storage/' . $aadhar['front']]) : '',
                        "back"  => !empty($aadhar['back']) ? route('jwtauth.image', ['path' => 'storage/' . $aadhar['back']]) : ''
                    ];
                }
            }

            // Passport
            if (empty($uploaded_doc) && !empty($docs['passport'])) {
                $passport = is_string($docs['passport']) ? json_decode($docs['passport'], true) : $docs['passport'];
                if (isset($passport['front']) || isset($passport['back'])) {
                    $uploaded_doc = "Passport";
                    $doc_image = [
                        "front" => !empty($passport['front']) ? route('jwtauth.image', ['path' => 'storage/' . $passport['front']]) : '',
                        "back"  => !empty($passport['back']) ? route('jwtauth.image', ['path' => 'storage/' . $passport['back']]) : ''
                    ];
                }
            }

            // Voter ID
            if (empty($uploaded_doc) && !empty($docs['voter_id'])) {
                $voter = is_string($docs['voter_id']) ? json_decode($docs['voter_id'], true) : $docs['voter_id'];
                if (isset($voter['front']) || isset($voter['back'])) {
                    $uploaded_doc = "Voter ID";
                    $doc_image = [
                        "front" => !empty($voter['front']) ? route('jwtauth.image', ['path' => 'storage/' . $voter['front']]) : '',
                        "back"  => !empty($voter['back']) ? route('jwtauth.image', ['path' => 'storage/' . $voter['back']]) : ''
                    ];
                }
            }

            // Driving License
            if (empty($uploaded_doc) && !empty($docs['driving_license'])) {
                $dl = is_string($docs['driving_license']) ? json_decode($docs['driving_license'], true) : $docs['driving_license'];
                if (isset($dl['front']) || isset($dl['back'])) {
                    $uploaded_doc = "Driving License";
                    $doc_image = [
                        "front" => !empty($dl['front']) ? route('jwtauth.image', ['path' => 'storage/' . $dl['front']]) : '',
                        "back"  => !empty($dl['back']) ? route('jwtauth.image', ['path' => 'storage/' . $dl['back']]) : ''
                    ];
                }
            }

            // Rent Docs (isko hamesha alag rakho, chahe aadhar ho ya na ho)
            if (!empty($docs['rent_docs'])) {
                $rent = is_string($docs['rent_docs']) ? json_decode($docs['rent_docs'], true) : $docs['rent_docs'];
                if (is_array($rent) && count($rent) > 0) {
                    $uploaded_doc = "Rent";
                    $doc_image = [];
                    foreach ($rent as $r) {


                        $doc_image = [
                            "front" => route('jwtauth.image', ['path' => 'storage/' . $r]),

                        ];
                    }
                }
            }

            if (!empty($docs['electricity_bill'])) {
                $rent = is_string($docs['electricity_bill']) ? json_decode($docs['electricity_bill'], true) : $docs['electricity_bill'];
                if (is_array($rent) && count($rent) > 0) {
                    $uploaded_doc = "Electricity Bill";
                    $doc_image = [];
                    foreach ($rent as $r) {
                        $doc_image = [
                            "front" => route('jwtauth.image', ['path' => 'storage/' . $r]),

                        ];
                    }
                }
            }
        } else {
            $user_business_count = $user->businesses->where('status', 1)->count();
        }




        // dd($doc_image);
        $neighborhood = $user->neighborhood;

        $total_posts = 0;
        $total_markets = 0;
        $total_events = 0;
        $total_businesses = 0;
        $total_groups = 0;
        $total_poll = 0;

        $total_favouite_count = 0;

        if ($neighborhood) {
            $total_posts = \App\Models\Post::where('neighborhood_id', $neighborhood->id)->count();
            $total_markets = \App\Models\MarketplaceProduct::where('neighborhood_id', $neighborhood->id)->count();
            $total_events = \App\Models\Event::where('neighborhood_id', $neighborhood->id)->count();
            $total_businesses = \App\Models\Business::where('neighborhood_id', $neighborhood->id)->where('status', 1)->count();
            $total_groups = \App\Models\Group::where('neighborhood_id', $neighborhood->id)->count();
            $total_poll = \App\Models\Poll::where('neighborhood_id', $neighborhood->id)->count();
        }



        $interestNames = $user->interests->pluck('interest_name')->toArray();


        $interestNamesString = $user->interests->pluck('interest_name')->implode(', ');
        $professionNames = $user->professions->pluck('profession_name')->toArray();

        $professionNamesString = $user->professions->pluck('profession_name')->implode(', ');
        $reasonNames = $user->reasons->pluck('reason_name')->toArray();
        $reasonNamesString = $user->reasons->pluck('reason_name')->implode(', ');
        $reachout = (bool) optional($user->RequestLocation)->reachout;




        $response = [
            "user_id" => $user->id,
            "profile_picture" => ($user->userpic) ? request()->getSchemeAndHttpHost() . '/storage/' . $user->userpic : '',
            'owner_pic' => $user->owner_pic,
            "name" => $user->name,
            'init_step' => $user->init_status,
            'first_step' => $user->first_step,
            // 'second_step' => $user->second_step,
            'second_step' => $user->second_step,
            'is_docInIt' => $user->doc_status,
            'badge' => $user->badge,
            // 'third_step' => $user->third_step,
            'verified' => $user->verified,
            'reachout' => $reachout,
            "is_verified_message" => $user->verified ? "User verification completed!" : "User not verified",
            "created_at" => $user->created_at->format('d-m-Y'),
            "date_of_birth" => $user->dob ? \Carbon\Carbon::parse($user->dob)->format('d-m-Y') : '',


            "email" => $user->email,
            "phone" => $phone,
            "emergency_phone" => $emergency_phone ?? '',
            'firebase_token' => $user->firebase_token,

            'address' => $address,
            "pincode" => $user->pincode,
            "city" => $user->city->name ?? '',
            "state" => $user->state->name ?? '',
            "country" => $user->country->name ?? '',
            "latitude" => $user->latitude ?? '',
            "longitude" => $user->longitude ?? '',
            "full_address" => trim(
                implode(', ', array_filter([
                    $user->city->name ?? '',
                    $user->state->name ?? '',
                    $user->country->name ?? '',
                ])) . ' - ' . ($user->pincode ?? ''),
                ', -'
            ),

            'intrest' => $interestNamesString,  // array of interest names
            'profession' =>  $professionNamesString,
            'reasons' => $reasonNamesString,


            "gender" => $user->gender ? ucfirst($user->gender) : '',



            "neighborhood_id" => $user->neighborhood->id ?? null,
            "neighborhood_name" => $user->neighborhood->name ?? '',

            "post_count" => $user->posts->count(),
            "market_count" => $user->markets->count(),
            "event_count" => $user->events->count(),
            "business_count" => $user_business_count,
            "group_count" => $user->groups->count(),

            "total_post_count" => $total_posts,
            "total_market_count" => $total_markets,
            "total_event_count" => $total_events,
            "total_business_count" => $total_businesses,
            "total_group_count" => $total_groups,

            "post_percentage" => intval($user->percentage('posts')),
            "market_percentage" => intval($user->percentage('markets')),
            "event_percentage" => intval($user->percentage('events')),
            "business_percentage" => intval($user->percentage('businesses')),
            "group_percentage" => intval($user->percentage('groups')),


            // "favourite_count" => 0,
            // "total_favourite_count" => 0,
            // "favourite_percentage" => 0,

            "polls_count" => $user->polls->count(),
            "total_polls_count" => $total_poll,
            "poll_percentage" => intval($user->percentage('polls')),


        ];

        if (!$request->has('other_user_id') || is_null($request->other_user_id)) {
            if ($uploaded_doc && $doc_image) {
                $response['uploaded_doc'] = $uploaded_doc;
                $response['doc_image'] = $doc_image;
            } else if ($user->digilocker_verified == 1) {
                $response['uploaded_doc'] = "DigiLocker";
            }
        }

        // Add referral info ONLY for auth user (viewing own profile)
        if (!$request->has('other_user_id') || is_null($request->other_user_id)) {
            $response["referred_status"] = $referredStatus;
            $response["referrer_neighborhood_name"] = $referrerNeighborhoodName;
            $response["referrer_neighborhood_latitude"] = $referrerNeighborhoodLat;
            $response["referrer_neighborhood_longitude"] = $referrerNeighborhoodLng;
            $response["referrer_city"] = $referrerCity;
            $response["referrer_state"] = $referrerState;
            $response["referrer_country"] = $referrerCountry;
            $response["referrer_pincode"] = $referrerPincode;
            $response["referrer_address"] = $referrerNeighborhoodName . ' ' . $referrerCity . ' ' .  $referrerState . ' ' .  $referrerCountry . ' ' . $referrerPincode ?? "";
        }


        if ($request->has('profile') && $request->input('profile') == 1 && !$user->verified) {
            Log::info($user_auth->name . 'Come From Profile');

            UserFlowLog::create([
                'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                // device id (firebase_token use kar le as fallback)
                'device_id' => $request->header('device-id') ?? $request->firebase_token,

                // kaunsi API hit hui
                'api_name' => 'profile',

                // flow step (as per mapping)
                'step' => 7,

                // main ya side
                'flow_type' => 'main',

                // request data (sensitive hata ke)
                'request_data' => $request->all(),

                // response status
                'response_status' => 200,

                'response_data' => $response,

                // IP (backend se)
                'ip_address' => $request->ip(),

                // user agent (optional but useful)
                'user_agent' => $request->userAgent(),
            ]);
        }


        $enc = Self::encryptdata([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $response
        ]);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $enc
        ]);
    }

    public function decrypt(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'decrypt' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->first()], 400);
        }

        $encryptedData = $validator->validated()['decrypt'];

        try {

            $decryptedData = Crypt::decrypt($encryptedData);


            $decryptedDataArray = json_decode($decryptedData, true);

            return response()->json(['data' => $decryptedDataArray], 200);
        } catch (\Exception $e) {

            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => 'Decryption failed. Invalid data provided.',

            ], 400);
        }
    }

    public function send_otp(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'phone_no' => 'required|numeric|digits_between:10,15|unique:users,phone_no',
        ]);

        if ($validate->fails()) {

            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => $validate->errors()->first()  // single string
            ], 400);
        }
        $phone_no = $request->input('phone_no');
        $template = "<#> OTP for mobile number verification on Neighbrsnook is [otp length=\"6\" validity=\"10\"] and is valid for 10 minutes. Do not share OTP with anyone for security reasons. Habitat Konnect LLP lvN1Sosbsq4";
        $template = urlencode($template);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://www.smsalert.co.in/api/mverify.json?apikey=64c4c6b6e9edb&sender=NBRSNK&mobileno=' . $phone_no . '&template=' . $template);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $response = curl_exec($ch);
        curl_close($ch);
        $decodedResponse = json_decode($response, true);
        // dd($decodedResponse);
        if ($response) {
            $decodedResponse = json_decode($response, true);

            if (isset($decodedResponse['status']) && $decodedResponse['status'] == 'success') {
                $data = [
                    'status' => true,
                    'code' => 200,
                    'message' => 'OTP sent successfully to ' . $phone_no,
                ];

                $encryptedData = Crypt::encrypt(json_encode($data));

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'OTP sent successfully',
                    'data' => $encryptedData
                ], 200);
            } elseif (isset($decodedResponse['status']) && $decodedResponse['status'] == 'error') {
                $data = [
                    'status' => false,
                    'code' => 400,
                    'error' => 'Invalid phone number. OTP not sent.'
                ];

                $encryptedData = Crypt::encrypt(json_encode($data));

                return response()->json([
                    'status' => false,
                    'code' => 400,
                    'error' => 'Invalid phone number.',
                    'data' => $encryptedData
                ], 400);
            } else {
                $data = [
                    'status' => false,
                    'code' => 500,
                    'error' => 'Failed to send OTP. Please try again.'
                ];

                $encryptedData = Crypt::encrypt(json_encode($data));

                return response()->json([
                    'status' => false,
                    'code' => 500,
                    'error' => 'OTP sending failed unexpectedly.',
                    'data' => $encryptedData
                ], 500);
            }
        } else {
            // cURL failed completely
            $data = [
                'status' => false,
                'code' => 500,
                'error' => 'OTP service is temporarily unavailable.'
            ];

            $encryptedData = Crypt::encrypt(json_encode($data));

            return response()->json([
                'status' => false,
                'code' => 500,
                'error' => 'OTP service is temporarily unavailable.',
                'data' => $encryptedData
            ], 500);
        }


        // if ($response) {
        //     $data = $response;
        //     $encryptedData = crypt::encrypt(json_encode($data));
        //     return response()->json(['data' => $encryptedData]);
        // }
    }

    public function otp_verify(Request $request)
    {
        // Validate the incoming request
        $validate = Validator::make($request->all(), [
            'phone_no' => 'required|numeric|digits_between:10,15|unique:users,phone_no',
            'otp' => 'required|numeric',
        ]);

        // If validation fails, return error response
        if ($validate->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'error' => $validate->errors()->first()
            ], 422);
        }

        // Get validated data
        $validated_data = $validate->validated();
        $phone_no = $validated_data['phone_no'];
        $otp = $validated_data['otp'];

        // Initialize cURL and set options for the API call
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => "https://www.smsalert.co.in/api/mverify.json?apikey=64c4c6b6e9edb&mobileno=" . $phone_no . "&code=" . $otp . "",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
        ));

        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);

        if ($data && isset($data['description']['desc'])) {
            // $desc = strtolower($data['desc']);
            $desc = $data['description']['desc'];
            if (str_contains($desc, 'Code does not match.')) {
                // Fail response
                $wrapped = [
                    'status' => false,
                    'code' => 401,
                    'error' => 'OTP does not match',
                    'data' => $data
                ];
                $encryptedData = Crypt::encrypt(json_encode($wrapped));

                return response()->json([
                    'status' => false,
                    'code' => 401,
                    'error' => 'OTP does not match',
                    // 'data' => $encryptedData
                ], 401);
            } elseif (str_contains($desc, 'Code Matched successfully.')) {
                // Success response
                $wrapped = [
                    'status' => true,
                    'code' => 200,
                    'message' => 'OTP verified successfully',
                    'data' => $data
                ];
                $encryptedData = Crypt::encrypt(json_encode($wrapped));

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'OTP verified successfully',
                    'data' => $encryptedData
                ], 200);
            }
        }

        // Fallback for unknown/invalid response
        $wrapped = [
            'status' => false,
            'code' => 500,
            'error' => 'Failed to verify OTP. Please try again.',
            // 'data' => $data ?? ""
        ];
        $encryptedData = Crypt::encrypt(json_encode($wrapped));

        return response()->json([
            'status' => false,
            'code' => 500,
            'error' => 'Failed to verify OTP. Please try again.',
            // 'data' => $encryptedData
        ], 500);
    }


    public function countries(Request $request)
    {
        $name = $request->input('name');

        if (!$name) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => 'Name field is required.',
            ], 400);
        }

        $request->validate([
            'name' => 'required|string',
        ]);

        $country = Country::where('name', $name)->first();

        if (!$country) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Country not found.',

            ], 404);
        }

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'Country found successfully.',
            'data' => [
                'id' => $country->id,
                'name' => $country->name,
            ]
        ];

        $data = self::encryptdata($data);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $data
        ], 200);
    }


    public function states(Request $request)
    {
        $name = $request->input('name');
        if (!$name) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => 'Name field is required.',

            ], 400);
        }
        $request->validate([
            'name' => 'required|string',
        ]);

        $state = State::where('name', $name)->first();

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'State found successfully.',
            'data' => [
                'id' => $state->id,
                'name' => $state->name,
            ]
        ];

        $data = self::encryptdata($data);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $data
        ], 200);
    }


    public function cities(Request $request)
    {

        $name = $request->input('name');
        if (!$name) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => 'Name field is required.',

            ], 400);
        }
        $request->validate([
            'name' => 'required|string',
        ]);

        $city = City::where('name', $name)->first();

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'State found successfully.',
            'data' => [
                'id' => $city->id,
                'name' => $city->name,
            ]
        ];

        $data = self::encryptdata($data);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $data
        ], 200);
    }

    public function login(Request $request)
    {

        $validate = Validator::make($request->all(), [
            'user' => 'required|string', // Can be email or phone number
            'password' => 'required|string|min:5',
        ]);

        if ($validate->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => 'Validation failed',
                'message' => $validate->errors()->first(),
            ], 400);
        }

        $validated_data = $validate->validated();
        $userInput = $validated_data['user'];
        $password = $validated_data['password'];


        $field = filter_var($userInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone_no';
        // dd($field);

        $user = User::where($field, $userInput)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => $field === 'email'
                    ? 'Email not registered'
                    : 'Mobile number not registered',
            ], 404);
        }

        if (!Hash::check($password, $user->password)) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'error' => 'Incorrect password',
            ], 401);
        }

        $token = auth('api')->login($user);

        $deactivation = UserDeactivation::where('user_id', $user->id)->first();
        if ($deactivation) {
            $deactivation->delete();
        }

        $deletionRequest = UserDeletionRequest::where('user_id', $user->id)
            ->first();

        if ($deletionRequest) {
            $deletionRequest->delete();
        }

        $data = [
            'status' => true,
            'code' => 200,
            'message' => 'Login successful',
            'data' => [
                'id' => $user->id,
                'token' => $token,
            ],
        ];

        $encryptedData = Crypt::encrypt(json_encode($data));

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $encryptedData
        ], 200);
    }

    public function deactivateAccount(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'allow_days' => 'required|integer|min:1|max:365' // limit to 1 to 365 days
        ]);

        $reg_date = Carbon::parse($user->created_at);
        $currentDate = Carbon::now();


        $allowedDate = $reg_date->addDays(30);

        if ($currentDate->lt($allowedDate)) {
            return response()->json([
                'status' => false,
                'code' => 409,
                'message' => "You can deactivate your account after 30 days of registration."
            ], 200);
        }


        $days = $validated['allow_days'];

        UserDeactivation::updateOrCreate(
            ['user_id' => $user->id],
            [
                'allow_days' => $days,
                'deactivated_at' => now(),
                'reactivated_at' => null,
            ]
        );
        auth('api')->logout();
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => "Account deactivated for {$days} days."
        ]);
    }

    public function reactivateAccount(Request $request)
    {
        $user = Auth::user();
        $deactivation = UserDeactivation::where('user_id', $user->id)->first();

        if ($deactivation) {
            $deactivation->update(['reactivated_at' => now()]);
            $deactivation->delete(); // full clean
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Account reactivated successfully.'
        ]);
    }

    public function requestDelete(Request $request)
    {
        $user = Auth::user();
        $graceDays = 90;

        UserDeletionRequest::updateOrCreate(
            ['user_id' => $user->id],
            [
                'requested_at' => now(),
                'deletion_scheduled_at' => now()->addDays($graceDays),
                'cancelled_at' => null,
                'deleted_at' => null,
            ]
        );
        auth('api')->logout();
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Account deletion requested. You can cancel within 90 days.'
        ]);
    }

    public function cancelDelete(Request $request)
    {
        $user = Auth::user();
        $deletionRequest = UserDeletionRequest::where('user_id', $user->id)
            ->whereNull('cancelled_at')
            ->whereNull('deleted_at')
            ->first();

        if ($deletionRequest) {
            $deletionRequest->update(['cancelled_at' => now()]);
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Account deletion request cancelled.'
        ]);
    }

    public function logout(Request $request)
    {
        try {
            $user = auth('api')->user();

            $latest_device = $user->latestDevice;

            if ($latest_device) {
                $latest_device->logout_status = 1;
                $latest_device->save();
            }

            auth('api')->logout();

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Logout successful',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'code' => 500,
                'error' => 'Logout Unsuccessful',
            ], 500);
        }
    }


    public function NeighborhoodAll(Request $request)
    {
        $Neighborhood = Neighborhood::all();
        $Neighborhood = self::convertModelNullsToEmpty($Neighborhood);
        $data = self::encryptdata($Neighborhood);
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $data
        ], 200);
    }

    //add check referral by pavan
    public function register_2(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'neighborhood_id' => 'nullable|integer',
            'address' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'User not found',
            ], 404);
        }

        if ($user->verified == 1) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'User is already verfied',
            ], 200);
        }

        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');

        // Nearby Neighborhoods
        $n_id = $request->input('neighborhood_id');
        if ($n_id) {
            $neigh = Neighborhood::with('defaultNearbyNeighborhoods')->find($n_id);

            $country_id = $neigh->country_id;
            $state_id = $neigh->state_id;
            $city_id = $neigh->city_id;

            $denearby = $neigh->defaultNearbyNeighborhoods ?? [];
            NearbyNeighborhood::where('user_id', $user->id)->delete();

            foreach ($denearby as $dby) {
                NearbyNeighborhood::create([
                    'user_id' => $user->id,
                    'neighborhood_id' => $dby->default_nearby_neighborhood_id,
                    'status' => 1
                ]);
            }
        }

        if ($request->input('address') != null) {
            $formattedAddress = $request->input('address');
        }

        // ========================================
        // REFERRAL NEIGHBORHOOD VALIDATION
        // ========================================
        $referrer_neighbourhood_status = 0; // default: no referral = 0
        $referrer_msg = "";
        $referrer_user_id = null;

        // Check if user has a referral with PENDING status only
        if (!empty($user->phone_no)) {
            // Query ONLY pending referrals
            $referral = Referral::where('referred_phone', $user->phone_no)
                ->where('status', 'pending')  // ← ONLY pending
                ->with(['referrerUser.nearbyNeighborhoods'])
                ->first();

            if ($referral && $referral->referrerUser) {
                $referrer_user_id = $referral->referrerUser->id;

                // Build allowed neighbourhood list from referrer
                $allowed_ids = [];

                // Add primary neighbourhood
                if ($referral->referrerUser->neighborhood_id) {
                    $allowed_ids[] = (string)$referral->referrerUser->neighborhood_id;
                }

                // Add nearby neighbourhoods (status = 1 = active)
                $nearby_ids = $referral->referrerUser->nearbyNeighborhoods()
                    ->where('status', 1)
                    ->pluck('neighborhood_id')
                    ->toArray();

                $allowed_ids = array_merge($allowed_ids, $nearby_ids);
                $allowed_ids = array_values(array_unique(
                    array_map('strval', $allowed_ids)  // Convert all to strings
                ));

                // Check if user's neighbourhood matches referrer's allowed neighbourhoods
                if (!empty($allowed_ids)) {
                    $user_neighborhood_id = (string)$n_id;

                    if (in_array($user_neighborhood_id, $allowed_ids, true)) {
                        // ✅ Referral is pending AND neighbourhood matches
                        $referrer_neighbourhood_status = 1;
                    } else {
                        // ❌ Referral is pending BUT neighbourhood doesn't match
                        $referrer_neighbourhood_status = 0;
                        $referrer_msg = "Since you have chosen to join a different neighbourhood than the one suggested by your referrer, we will need to verify your address with a govt ID. Do you wish to proceed?";
                    }
                }
            }
        }
        // ========================================
        // END VALIDATION
        // ========================================
        if (
            (int)$user->third_step === 1 &&
            (int)$user->verified === 0 &&
            (int)$user->unverified === 0
        ) {
            $ne_id = $user->Neighborhood->id;
            if ($n_id != $ne_id) {

                $third_step_reset = [
                    'third_step' => 0,
                    'dob' => null,
                    'gender' => null,

                    'doc_ocr_status' => 0,
                    'match_ocr_status' => 0,
                    'name_ocr_status' => 0,
                    'dob_ocr_status' => 0,

                    'aadhar' => null,
                    'passport' => null,
                    'voter_id' => null,
                    'driving_license' => null,
                    'rent_docs' => null,
                    'electricity_bill' => null,

                    'text_docs' => null,
                    'text_address' => null,
                    'text_dob' => null,
                    'text_name' => null,
                ];

                $user->update($third_step_reset);
            }
        }

        // Clear awaiting if exists
        if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
            $this->clearAwaitStatus($request);
        }


        // Update user
        $user_data = [
            'address' => $formattedAddress,
            'country_id' => $country_id,
            'state_id' => $state_id,
            'city_id' => $city_id,
            'pincode' => $pincode ?? 0,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'neighborhood_id' => $n_id ?? 0,
            'second_step' => 1,
            'hold_status' => 0,
            'second_step_at' => Carbon::now(),
            'user_updated_at' => Carbon::now(),
        ];

        if ($user->update($user_data)) {
            // Mail to admin
            // $to = "navi.neighbrsnook@gmail.com";
            // $subject = 'User ' . $user->name . ' Completed the Second Step';
            // $message = "
            // 	Hello Admin,<br><br>
            // 	Great news! <strong>" . $user->name . "</strong> has just completed the second step of registration.<br><br>
            // 	Neighborhood: <strong>" . ($user->Neighborhood->name ?? 'N/A') . "</strong><br><br>
            // ";
            // $mail = new MailService();
            // $response = $mail->mail($to, $subject, $message);
            // $res = $response->getData(true)['http_code'] ?? null;




            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'User updated successfully',
                'data' => [
                    'user' => $user->id,
                    'neighbourhood' => $user->Neighborhood->name ?? 'N/A',
                    // 'mail_response' => $res,
                    // Include referral validation response
                    'referrer_neighbourhood_status' => $referrer_neighbourhood_status,
                    'referrer_msg' => $referrer_msg,
                    'referrer_user_id' => $referrer_user_id,
                ],
            ];
        } else {
            $data = [
                'status' => false,
                'code' => 500,
                'message' => 'Failed to update user',
            ];
        }

        UserFlowLog::create([
            'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

            // device id (firebase_token use kar le as fallback)
            'device_id' => $request->header('device-id') ?? $request->firebase_token,

            // kaunsi API hit hui
            'api_name' => 'register_2',

            // flow step (as per mapping)
            'step' => 5,

            // main ya side
            'flow_type' => 'main',

            // request data (sensitive hata ke)
            'request_data' => $request->all(),

            // response status
            'response_status' => 200,

            'response_data' => $data,

            // IP (backend se)
            'ip_address' => $request->ip(),

            // user agent (optional but useful)
            'user_agent' => $request->userAgent(),
        ]);


        $data = self::encryptdata($data);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $data
        ], 200);
    }

    // Navneet code
    // public function register_2(Request $request)
    // {
    // $validator = Validator::make($request->all(), [
    // 'latitude' => 'required|numeric',
    // 'longitude' => 'required|numeric',
    // 'neighborhood_id' => 'nullable|integer',
    // 'address' => 'nullable|string',
    // ]);

    // if ($validator->fails()) {
    // return response()->json([
    // 'status' => false,
    // 'code' => 400,
    // 'message' => 'Validation failed',
    // 'errors' => $validator->errors()->first(),
    // ], 400);
    // }

    // $user = Auth::user();
    // if (!$user) {
    // return response()->json([
    // 'status' => false,
    // 'code' => 404,
    // 'message' => 'User not found',
    // ], 404);
    // }

    // $latitude = $request->input('latitude');
    // $longitude = $request->input('longitude');

    //Google Geocoding API call
    // $apiKey = 'AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I';
    // $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$latitude},{$longitude}&key={$apiKey}";

    // $ch = curl_init();
    // curl_setopt($ch, CURLOPT_URL, $url);
    // curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // $response = curl_exec($ch);
    // $error = curl_error($ch);
    // curl_close($ch);

    // if ($error) {
    // return response()->json(['status' => false, 'code' => 500, 'message' => 'Geocoding API Error', 'error' => $error], 500);
    // }

    // $data = json_decode($response, true);

    // if (empty($data['results'][0])) {
    // return response()->json([
    // 'status' => false,
    // 'code' => 404,
    // 'message' => 'No location data found',
    // ], 404);
    // }

    // $addressComponents = $data['results'][0]['address_components'];
    // $formattedAddress = $data['results'][0]['formatted_address'] ?? null;

    // $country = $state = $city = $pincode = null;
    // foreach ($addressComponents as $component) {
    // $types = $component['types'];
    // if (in_array('country', $types)) $country = $component['long_name'];
    // if (in_array('administrative_area_level_1', $types)) $state = $component['long_name'];
    // if (in_array('locality', $types) || in_array('postal_town', $types)) $city = $component['long_name'];
    // if (in_array('postal_code', $types)) $pincode = $component['long_name'];
    // }

    // $country_id = Country::where('name', $country)->value('id') ?? 0;
    // $state_id = State::where('name', $state)->value('id') ?? 0;
    // $city_id = City::where('name', $city)->where('state_id', $state_id)->value('id') ?? 0;

    //Clear awaiting if exists
    // if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
    // $this->clearAwaitStatus($request);
    // }

    //Nearby Neighborhoods
    // $n_id = $request->input('neighborhood_id');
    // if ($n_id) {
    // $neigh = Neighborhood::with('defaultNearbyNeighborhoods')->find($n_id);
    // $denearby = $neigh->defaultNearbyNeighborhoods ?? [];
    // NearbyNeighborhood::where('user_id', $user->id)->delete();

    // foreach ($denearby as $dby) {
    // NearbyNeighborhood::create([
    // 'user_id' => $user->id,
    // 'neighborhood_id' => $dby->default_nearby_neighborhood_id,
    // 'status' => 1
    // ]);
    // }
    // }

    // if ($request->input('address') != null) {
    // $formattedAddress = $request->input('address');
    // }
    //Update user
    // $user_data = [
    // 'address' => $formattedAddress,
    // 'country_id' => $country_id,
    // 'state_id' => $state_id,
    // 'city_id' => $city_id,
    // 'pincode' => $pincode ?? 0,
    // 'latitude' => $latitude,
    // 'longitude' => $longitude,
    // 'neighborhood_id' => $n_id ?? 0,
    // 'second_step' => 1,
    // ];

    // if ($user->update($user_data)) {
    //Mail to admin
    // $to = "navi.neighbrsnook@gmail.com";
    // $subject = 'User ' . $user->name . ' Completed the Second Step';
    // $message = "
    // Hello Admin,<br><br>
    // Great news! <strong>" . $user->name . "</strong> has just completed the second step of registration.<br><br>
    // Neighborhood: <strong>" . ($user->Neighborhood->name ?? 'N/A') . "</strong><br><br>
    // ";
    // $mail = new MailService();
    // $response = $mail->mail($to, $subject, $message);
    // $res = $response->getData(true)['http_code'] ?? null;

    // $data = [
    // 'status' => true,
    // 'code' => 200,
    // 'message' => 'User updated successfully',
    // 'data' => [
    // 'user' => $user->id,
    // 'neighbourhood' => $user->Neighborhood->name ?? 'N/A',
    // 'mail_response' => $res,
    // ],
    // ];
    // } else {
    // $data = [
    // 'status' => false,
    // 'code' => 500,
    // 'message' => 'Failed to update user',
    // ];
    // }

    // $data = self::encryptdata($data);

    // return response()->json([
    // 'status' => true,
    // 'code' => 200,
    // 'message' => 'Success',
    // 'data' => $data
    // ], 200);
    // }


    // public function register_2_old(Request $request)
    // {

    //     $validator = Validator::make($request->all(), [
    //         'address' => 'nullable|string',
    //         'pincode' => 'required|string',
    //         'latitude' => 'required|numeric',
    //         'longitude' => 'required|numeric',
    //         'neighborhood_id' => 'nullable|integer',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 400,
    //             'message' => 'Validation failed',
    //             'errors' => $validator->errors()->first(),

    //         ], 400);
    //     }


    //     $pincode = $request->input('pincode');

    //     if (!$pincode) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 400,
    //             'error' => 'Pincode is required',

    //         ], 400);
    //     }

    //     $apiKey = 'AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I';
    //     $url = "https://maps.googleapis.com/maps/api/geocode/json?address=" . urlencode($pincode) . "&key=$apiKey";

    //     $ch = curl_init();
    //     curl_setopt($ch, CURLOPT_URL, $url);
    //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    //     $response = curl_exec($ch);
    //     $error = curl_error($ch);
    //     curl_close($ch);

    //     if ($error) {
    //         return response()->json(['error' => $error], 500);
    //     }

    //     $data = json_decode($response, true);

    //     if (empty($data['results'])) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 400,
    //             'error' => 'No data found',

    //         ], 404);
    //     }

    //     $addressComponents = $data['results'][0]['address_components'];

    //     $country = $state = $city = null;

    //     foreach ($addressComponents as $component) {
    //         if (in_array('country', $component['types'])) {
    //             $country = $component['long_name'];
    //         }
    //         if (in_array('administrative_area_level_1', $component['types'])) {
    //             $state = $component['long_name'];
    //         }
    //         if (in_array('locality', $component['types']) || in_array('postal_town', $component['types'])) {
    //             $city = $component['long_name'];
    //         }
    //     }

    //     $country_id = Country::where('name', $country)->value('id');
    //     $state_id = State::where('name', $state)->value('id');
    //     $city_id = City::where('name', $city)
    //         ->where('state_id', $state_id)
    //         ->value('id');


    //     $user = Auth::user();

    //     if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
    //         $this->clearAwaitStatus($request);
    //     }

    //     $n_id = $request->input('neighborhood_id');
    //     $neigh = Neighborhood::with('defaultNearbyNeighborhoods')->find($n_id);
    //     $denearby = $neigh->defaultNearbyNeighborhoods;

    //     // dd($denearby);
    //     if (NearbyNeighborhood::where('user_id', $user->id)) {
    //         NearbyNeighborhood::where('user_id', $user->id)->delete();
    //     }


    //     foreach ($denearby as $dby) {
    //         NearbyNeighborhood::create([
    //             'user_id' => $user->id,
    //             'neighborhood_id' => $dby->default_nearby_neighborhood_id,
    //             'status' => 1
    //         ]);
    //     }


    //     // If user not found, return 404
    //     if (!$user) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 400,
    //             'message' => 'Validation failed',
    //             'error' => 'User Not Found',

    //         ], 404);
    //     }


    //     if ($request->input('neighborhood_id') == null) {
    //         $user_data = [

    //             'address' => $request->input('address'),
    //             'country_id' =>  $country_id,
    //             'state_id' =>  $state_id,
    //             'city_id' =>  $city_id,
    //             'pincode' => $request->input('pincode'),
    //             'latitude' =>  $request->input('latitude'),
    //             'longitude' =>  $request->input('longitude'),
    //             'neighborhood_id' =>  0,
    //             'second_step' => 1,
    //         ];

    //         // dd($user_data);

    //         // Update user data
    //         if ($user->update($user_data)) {

    //             $neighborhood = Neighborhood::where('city_id', $city_id)
    //                 ->where('state_id', $state_id)
    //                 ->first();

    //             if (!$neighborhood) {
    //                 $data = [
    //                     'status' => true,
    //                     'code' => 200,
    //                     'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //                     'user' => $user->id,
    //                 ];
    //             }
    //             // Prepare response data
    //             $data = [
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
    //                 'user' => $user->id,
    //             ];
    //             $to = "navi.neighbrsnook@gmail.com";
    //             $subject = 'User ' . ($user->name) . ' Completed the Second Step';
    //             $message = "
    //                             Hello Admin,<br><br>
    //                             Great news! <strong>" . ($user->name) . "</strong> has just completed the second step of registration on Neighbrsnook.<br><br>
    //                             Neighborhood: <strong>Reach Out Case</strong><br><br>
    //                             You can now review their details or take any further actions from the admin panel.<br><br>

    //                         ";
    //             $mail = new MailService();
    //             $response = $mail->mail($to, $subject, $message);
    //             $responseArray = $response->getData(true);
    //             $res = $responseArray['http_code'];
    //             $data = [
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
    //                 'data' => [
    //                     'user' => $user->id,
    //                     'mail response' => $response,
    //                 ],
    //                 'neighbourhood' => "Reach Out Case",

    //             ];
    //         } else {
    //             $data = [
    //                 'status' => false,
    //                 'code' => 400,
    //                 'error' => 'Failed to update user',

    //             ];
    //         }
    //     } else {
    //         $user_data = [

    //             'address' => $request->input('address'),
    //             'country_id' =>  $country_id,
    //             'state_id' =>  $state_id,
    //             'city_id' =>  $city_id,
    //             'pincode' => $request->input('pincode'),
    //             'latitude' =>  $request->input('latitude'),
    //             'longitude' =>  $request->input('longitude'),
    //             'neighborhood_id' =>  $request->input('neighborhood_id'),
    //             'second_step' => 1,
    //         ];

    //         // Update user data
    //         if ($user->update($user_data)) {
    //             // Prepare response data
    //             $to = "navi.neighbrsnook@gmail.com";
    //             $subject = 'User ' . ($user->name) . ' Completed the Second Step';

    //             $message = "
    //                     Hello Admin,<br><br>
    //                     Great news! <strong>" . ($user->name) . "</strong> has just completed the second step of registration on Neighbrsnook.<br><br>
    //                     Neighborhood: <strong>" . ($user->Neighborhood->name ?? 'N/A') . "</strong><br><br>
    //                     You can now review their details or take any further actions from the admin panel.<br><br>
    //                 ";

    //             $mail = new MailService();
    //             $response = $mail->mail($to, $subject, $message);
    //             $responseArray = $response->getData(true);
    //             $res = $responseArray['http_code'];

    //             $data = [
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'User updated successfully',
    //                 'data' => [
    //                     'user' => $user->id,
    //                     'neighbourhood' => $user->Neighborhood->name,
    //                     'Mail Response' => $res,
    //                 ],
    //             ];
    //         } else {
    //             $data = [
    //                 'status' => false,
    //                 'code' => 500,
    //                 'message' => 'Failed to update user',

    //             ];
    //         }
    //     }

    //     // Encrypt data if necessary
    //     $data = self::encryptdata($data);

    //     return response()->json([
    //         'status' => true,
    //         'code' => 200,
    //         'message' => 'Success',
    //         'data' => $data
    //     ], 200);
    // }



    public function ReachOutCase(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'address'     => 'nullable|string|max:255',
            'latitude' => 'required|string|max:100',
            'longitude' => 'required|string|max:100',
            'area'        => 'required|string|max:255',
            'pincode'     => 'nullable|digits:6',
            'reachout'    => 'required|string',
            'autosearch'  => 'required|string',
            'remarks'     => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        $userid = $user->id;

        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first(),

            ], 400);
        }

        $cityName = null;
        $stateName = null;

        $apiKey = config('services.google_maps.key');

        $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$latitude},{$longitude}&key={$apiKey}";

        $response = Http::get($url);
        if ($response->ok()) {
            $geoData = $response->json();
            // dd($geoData);
            if (!empty($geoData['results'][0])) {
                $components = $geoData['results'][0]['address_components'];
                $address = $geoData['results'][0]['formatted_address'];
                // dd($address);
                foreach ($components as $comp) {
                    $types = $comp['types'];

                    // ✅ Area name (Sector, Colony, Locality etc.)
                    if (in_array('sublocality_level_1', $types)) {
                        $area = $comp['long_name'];
                    }

                    // ✅ City
                    if (in_array('locality', $types)) {
                        $cityName = $comp['long_name'];
                    }

                    // ✅ State
                    if (in_array('administrative_area_level_1', $types)) {
                        $stateName = $comp['long_name'];
                    }

                    // ✅ Country
                    if (in_array('country', $types)) {
                        $countryName = $comp['long_name'];
                    }

                    // ✅ Pincode
                    if (in_array('postal_code', $types)) {
                        $pincode =  $comp['long_name'];
                    }
                }
            }
        }

        // dd($response);


        if ($cityName == 'Delhi') {
            $cityName = "New Delhi";
        } elseif ($cityName == 'Gurugram') {
            $cityName = "gurgaon";
        }

        $city = City::where('name', $cityName)->first();


        // If city found, take ID else keep 0 / null
        $city_id = $city ? $city->id : null;



        $state = State::where('name', $stateName)->first() ?? null;

        // if (!$state) {
        //     return response()->json([
        //         'status' => false,
        //         'code'   => 404,
        //         'message' => 'State not matched',
        //     ], 404);
        // }
        $state_id = $state->id ?? null;

        $country = Country::where('name', "India")->first();
        if (!$country) {
            return response()->json([
                'status' => false,
                'code'   => 404,
                'message' => 'Country not matched',
            ], 404);
        }
        $country_id = $country->id;

        if (!$city) {
            $city = City::create([
                'name'       => $cityName,
                'state_id'   => $state_id ?? null,  // ensure state_id pehle set ho
                'status'     => 1,
            ]);
        }

        $city_id = $city ? $city->id : null;

        $reachout = $request->input('reachout');

        $api_name = "Reachout_Case";

        if ((int)$reachout === 1) {

            // delete nearby relations
            $user->nearbyNeighborhoods()->delete();

            // base data (common for both cases)
            $user_data = [
                'address' => $request->input('address'),
                'country_id' => $country_id,
                'state_id' => $state_id,
                'city_id' => $city_id,
                'pincode' => $request->input('pincode') ?? 0,
                'latitude' => $request->input('latitude'),
                'longitude' => $request->input('longitude'),
                'neighborhood_id' => 0,
                'second_step' => 0,
                'hold_status' => 0,
                'second_step_at' => null,
                'user_updated_at' => Carbon::now(),
            ];



            // SECOND STEP RESET
            if ($user->second_step == 1 && $user->third_step == 0 && $user->verified == 0) {

                $user->update($user_data);
                $api_name = "Reachout_Case_2nd_Step_Deleted";
            }

            // THIRD STEP RESET
            elseif ($user->third_step == 1 && $user->verified == 0 && $user->unverified == 0) {

                $third_step_reset = [
                    'third_step' => 0,
                    'dob' => null,
                    'gender' => null,

                    'doc_ocr_status' => 0,
                    'match_ocr_status' => 0,
                    'name_ocr_status' => 0,
                    'dob_ocr_status' => 0,

                    'aadhar' => null,
                    'passport' => null,
                    'voter_id' => null,
                    'driving_license' => null,
                    'rent_docs' => null,
                    'electricity_bill' => null,

                    'text_docs' => null,
                    'text_address' => null,
                    'text_dob' => null,
                    'text_name' => null,
                ];

                $user->update(array_merge($user_data, $third_step_reset));
                $api_name = "Reachout_Case_2nd_Step_And_3rd_Step_Deleted";
            }
        }


        $store = UserNeighborhoodRequest::updateOrCreate(
            ['user_id' => $userid], // condition: agar ye user ka record hai to update karo
            [
                'address'     => $request->input('address'),
                'latitude' => $request->input('latitude'),
                'longitude' => $request->input('longitude'),
                'area'        => $request->input('area'),
                'city_id'     => $city_id,
                'state_id'    => $state_id,
                'country_id'  => $country_id,
                'pincode'     => $request->input('pincode') ?? null,
                'reachout'    => $request->input('reachout'),
                'autosearch'  => $request->input('autosearch'),
                'remarks'     => $request->input('remarks') ?? null,
            ]
        );

        $data_log =  [
            'address'     => $request->input('address'),
            'latitude' => $request->input('latitude'),
            'longitude' => $request->input('longitude'),
            'area'        => $request->input('area'),
            'city_id'     => $city_id,
            'state_id'    => $state_id,
            'country_id'  => $country_id,
            'pincode'     => $request->input('pincode') ?? null,
            'reachout'    => $request->input('reachout'),
            'autosearch'  => $request->input('autosearch'),
            'remarks'     => $request->input('remarks') ?? null,
        ];


        $user->hold_status = 0;
        $user->save();

        if ($store) {

            UserFlowLog::create([
                'user_id' => $user->id,


                'device_id' => $request->header('device-id') ?? null,

                // kaunsi API hit hui
                'api_name' => $api_name,

                // flow step (as per mapping)
                'step' => 3,

                // main ya side
                'flow_type' => 'main',

                // request data (sensitive hata ke)
                'request_data' => $request->all(),

                // response status
                'response_status' => 200,

                'response_data' => $data_log,

                // IP (backend se)
                'ip_address' => $request->ip(),

                // user agent (optional but useful)
                'user_agent' => $request->userAgent(),
            ]);
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
            ], 200);
        } else {

            UserFlowLog::create([
                'user_id' => $user->id,


                'device_id' => $request->header('device-id') ?? null,

                // kaunsi API hit hui
                'api_name' => $api_name,

                // flow step (as per mapping)
                'step' => 3,

                // main ya side
                'flow_type' => 'main',

                // request data (sensitive hata ke)
                'request_data' => $request->all(),

                // response status
                'response_status' => 500,

                'response_data' => $data_log,

                // IP (backend se)
                'ip_address' => $request->ip(),

                // user agent (optional but useful)
                'user_agent' => $request->userAgent(),
            ]);
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'error',
            ], 500);
        }
    }

    public function ReachOutCaseOld(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'address'     => 'nullable|string|max:255',
            'latitude' => 'required|string|max:100',
            'longitude' => 'required|string|max:100',
            'area'        => 'required|string|max:255',
            'city'        => 'required|string|max:100',
            'state'       => 'required|string|max:100',
            'country'     => 'required|string|max:100',
            'pincode'     => 'required|digits:6',
            'reachout'    => 'required|string',
            'autosearch'  => 'required|string',
            'remarks'     => 'nullable|string|max:500',
        ]);


        $user = Auth::user();
        $userid = $user->id;
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first(),

            ], 400);
        }

        $city = City::where('name', $request->input('city'))->first();

        if ($city == 'Delhi') {
            $city = "New Delhi";
        }
        if (!$city) {
            return response()->json([
                'status' => false,
                'code'   => 404,
                'message' => 'City not matched',
            ], 404);
        }
        $city_id = $city->id;


        $state = State::where('name', $request->input('state'))->first();

        if (!$state) {
            return response()->json([
                'status' => false,
                'code'   => 404,
                'message' => 'State not matched',
            ], 404);
        }
        $state_id = $state->id;

        $country = Country::where('name', $request->input('country'))->first();
        if (!$country) {
            return response()->json([
                'status' => false,
                'code'   => 404,
                'message' => 'Country not matched',
            ], 404);
        }
        $country_id = $country->id;


        $store = UserNeighborhoodRequest::updateOrCreate(
            ['user_id' => $userid], // condition: agar ye user ka record hai to update karo
            [
                'address'     => $request->input('address'),
                'latitude' => $request->input('latitude'),
                'longitude' => $request->input('longitude'),
                'area'        => $request->input('area'),
                'city_id'     => $city_id,
                'state_id'    => $state_id,
                'country_id'  => $country_id,
                'pincode'     => $request->input('pincode'),
                'reachout'    => $request->input('reachout'),
                'autosearch'  => $request->input('autosearch'),
                'remarks'     => $request->input('remarks') ?? null,
            ]
        );

        if ($store) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'error',
            ], 500);
        }
    }

    public function CurrentLocation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude'   => 'nullable|string',
            'longitude'  => 'nullable|string',
            'address'    => 'nullable|string|max:255',
            'area'       => 'nullable|string|max:255',
            'city'       => 'nullable|string|max:100',
            'state'      => 'nullable|string|max:100',
            'country'    => 'nullable|string|max:100',
            'pincode'    => 'nullable|string|max:20',
        ])->after(function ($validator) use ($request) {
            $lat = $request->input('latitude');
            $lng = $request->input('longitude');
            $details = $request->only(['address', 'area', 'city', 'state', 'country', 'pincode']);

            $hasLatLng = !empty($lat) && !empty($lng);
            $hasDetails = collect($details)->filter()->isNotEmpty();

            if (!$hasLatLng && !$hasDetails) {
                $validator->errors()->add('location', 'Either latitude+longitude OR location details must be provided.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'code'    => 400,
                'message' => 'Validation failed',
                'errors'  => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'code'   => 401,
                'message' => 'Unauthorized',
            ], 401);
        }

        $latitude  = $request->input('latitude');
        $longitude = $request->input('longitude');
        $address   = $request->input('address');
        $area      = $request->input('area');
        $cityName  = $request->input('city');
        $stateName = $request->input('state');
        $countryName = $request->input('country');
        $pincode   = $request->input('pincode');

        if ($latitude && $longitude && (!$cityName || !$stateName || !$countryName)) {
            $apiKey = config('services.google_maps.key');

            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$latitude},{$longitude}&key={$apiKey}";

            $response = Http::get($url);
            if ($response->ok()) {
                $geoData = $response->json();

                if (!empty($geoData['results'][0])) {
                    $components = $geoData['results'][0]['address_components'];
                    $address = $geoData['results'][0]['formatted_address'] ?? $address;

                    foreach ($components as $comp) {
                        $types = $comp['types'];

                        // ✅ Area name (Sector, Colony, Locality etc.)
                        if (in_array('sublocality_level_1', $types)) {
                            $area = $area ?? $comp['long_name'];
                        }

                        // ✅ City
                        if (in_array('locality', $types)) {
                            $cityName = $cityName ?? $comp['long_name'];
                        }

                        // ✅ State
                        if (in_array('administrative_area_level_1', $types)) {
                            $stateName = $stateName ?? $comp['long_name'];
                        }

                        // ✅ Country
                        if (in_array('country', $types)) {
                            $countryName = $countryName ?? $comp['long_name'];
                        }

                        // ✅ Pincode
                        if (in_array('postal_code', $types)) {
                            $pincode = $pincode ?? $comp['long_name'];
                        }
                    }
                }
            }
        }



        $city = $cityName ? City::where('name', $cityName)->first() : null;
        $state = $stateName ? State::where('name', $stateName)->first() : null;
        $country = $countryName ? Country::where('name', $countryName)->first() : null;

        $store = UserCurrentLocation::updateOrCreate(
            ['user_id' => $user->id],
            [
                'latitude'   => $latitude,
                'longitude'  => $longitude,
                'address'    => $address,
                'area'  => $area,
                'city_id'    => $city?->id,
                'state_id'   => $state?->id,
                'country_id' => $country?->id,
                'pincode'    => $pincode,
            ]
        );


        return response()->json([
            'status'  => true,
            'code'    => 200,
            'message' => 'Current location saved successfully',

        ]);
    }

    //  public function CurrentLocation_2(Request $request)
    // {
    //     $request->valdiate([
    //         'name'=> 'required|string'
    //     ]);



    // }



    public function register_3_new(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dob' => 'required|date',
            'gender' => 'required|string',
            'aadhar_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_back',
            'aadhar_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_front',
            'passport_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_back',
            'passport_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_front',
            'voter_id_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_back',
            'voter_id_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_front',
            'driving_license_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_back',
            'driving_license_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_front',
            'rent_docs.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'electricity_bill.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'text_docs' => 'nullable|string',
            'text_address' => 'nullable|string',
            'text_dob' => 'nullable|string',
            'text_name' => 'nullable|string',
            'doc_ocr_status' => 'nullable|in:0,1',
            'match_ocr_status' => 'nullable|in:0,1',
            'name_ocr_status' => 'nullable|in:0,1',
            'dob_ocr_status' => 'nullable|in:0,1',
        ])->after(function ($validator) use ($request) {
            if (
                !$request->hasFile('aadhar_front') &&
                !$request->hasFile('aadhar_back') &&
                !$request->hasFile('passport_front') &&
                !$request->hasFile('passport_back') &&
                !$request->hasFile('voter_id_front') &&
                !$request->hasFile('voter_id_back') &&
                !$request->hasFile('driving_license_front') &&
                !$request->hasFile('driving_license_back') &&
                !$request->hasFile('rent_docs') &&
                !$request->hasFile('electricity_bill')
            ) {
                $validator->errors()->add('documents', 'At least one document must be provided.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();


        if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
            $this->clearAwaitStatus($request);
        }

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'User not found',
            ]);
        }

        $documents = ['aadhar', 'passport', 'voter_id', 'driving_license'];
        $stored_files = [];

        foreach ($documents as $doc) {

            $frontInput = $doc . '_front';
            $backInput  = $doc . '_back';

            if ($request->hasFile($frontInput) && $request->hasFile($backInput)) {

                // 🔥 Delete old files if exist
                if ($user->{$frontInput} && Storage::disk('private')->exists($user->{$frontInput})) {
                    Storage::disk('private')->delete($user->{$frontInput});
                }

                if ($user->{$backInput} && Storage::disk('private')->exists($user->{$backInput})) {
                    Storage::disk('private')->delete($user->{$backInput});
                }

                // Store new files
                $frontPath = $request->file($frontInput)->store('documents/' . $doc, 'private');
                $backPath  = $request->file($backInput)->store('documents/' . $doc, 'private');

                // Save paths for DB update
                $stored_files[$frontInput] = $frontPath;
                $stored_files[$backInput]  = $backPath;
            }
        }


        $document = ['aadhar', 'passport', 'voter_id', 'driving_license'];
        $stored_files = [];

        foreach ($document as $doc) {
            $front = $request->hasFile($doc . '_front');
            $back = $request->hasFile($doc . '_back');

            if ($front && $back) {
                $front_path = $request->file($doc . '_front')->store('documents/' . $doc, 'private');
                $back_path = $request->file($doc . '_back')->store('documents/' . $doc, 'private');
                $stored_files[$doc] = ['front' => $front_path, 'back' => $back_path];
            }
        }
        $rent_docs_files = [];

        if ($request->hasFile('rent_docs')) {
            $files = $request->file('rent_docs');


            if (!is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $file) {
                if ($file->isValid()) {
                    $path = $file->store('documents/rent_docs', 'private');
                    $rent_docs_files[] = $path;
                }
            }
        }
        // dd($user->id);
        $rent_docs = json_encode($rent_docs_files);


        $electricity_bill_files = [];

        if ($request->hasFile('electricity_bill')) {
            $files = $request->file('electricity_bill');


            if (!is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $file) {
                if ($file->isValid()) {
                    $path = $file->store('documents/electricity_bill', 'private');
                    $electricity_bill_files[] = $path;
                }
            }
        }
        // dd($user->id);

        $electricity_bill = json_encode($electricity_bill_files);
        // dd($rent_docs);

        // $updateData = [
        //     'dob' => $request->input('dob'),
        //     'gender' => $request->input('gender'),
        //     'aadhar' => json_encode($stored_files['aadhar'] ?? []),
        //     'passport' => json_encode($stored_files['passport'] ?? []),
        //     'voter_id' => json_encode($stored_files['voter_id'] ?? []),
        //     'driving_license' => json_encode($stored_files['driving_license'] ?? []),
        //     'rent_docs' => $rent_docs,
        //     'third_step' => 1,
        //     'third_step_at' => Carbon::now(),
        //     'doc_text' => $request->text_docs,
        //     'address_text' => $request->text_address,
        //     'text_dob' => $request->text_dob,
        //     'text_name' => $request->text_name,
        //     'doc_ocr_status' => $request->doc_ocr_status ?? 0,
        //     'match_ocr_status' => $request->match_ocr_status,
        //     'name_ocr_status' => $request->name_ocr_status,
        //     'dob_ocr_status' => $request->dob_ocr_status,
        //     'user_updated_at' => Carbon::now(),
        //     'hold_status' => 0,
        // ];

        $updateData = [
            'dob' => $request->input('dob'),
            'gender' => $request->input('gender'),
            'aadhar' => json_encode($stored_files['aadhar'] ?? []),
            'passport' => json_encode($stored_files['passport'] ?? []),
            'voter_id' => json_encode($stored_files['voter_id'] ?? []),
            'driving_license' => json_encode($stored_files['driving_license'] ?? []),
            'rent_docs' => $rent_docs,
            'electricity_bill' => $electricity_bill,
            'third_step' => 1,
            'third_step_at' => Carbon::now(),
            'user_updated_at' => Carbon::now(),
            'hold_status' => 0,
        ];


        $optionalFields = [
            'doc_text' => $request->text_docs,
            'address_text' => $request->text_address,
            'text_dob' => $request->text_dob,
            'text_name' => $request->text_name,
            'doc_ocr_status' => $request->doc_ocr_status,
            'match_ocr_status' => $request->match_ocr_status,
            'name_ocr_status' => $request->name_ocr_status,
            'dob_ocr_status' => $request->dob_ocr_status,
        ];

        foreach ($optionalFields as $key => $value) {
            if (!is_null($value)) {
                $updateData[$key] = $value;
            }
        }

        $user->update($updateData);


        UserFlowLog::create([
            'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

            // device id (firebase_token use kar le as fallback)
            'device_id' => $request->header('device-id') ?? $request->firebase_token,

            // kaunsi API hit hui
            'api_name' => 'register_3',

            // flow step (as per mapping)
            'step' => 6,

            // main ya side
            'flow_type' => 'main',

            // request data (sensitive hata ke)
            'request_data' => $request->all(),

            // response status
            'response_status' => 200,

            'response_data' => $updateData,

            // IP (backend se)
            'ip_address' => $request->ip(),

            // user agent (optional but useful)
            'user_agent' => $request->userAgent(),
        ]);


        $email = $user->email;
        $subject = 'Neighbrsnook registration';
        $msg = "Hi {$user->name},<br><br>Your registration is complete and your account will be live after a quick verification. You will be able to use the app and all its features soon after.<br><br>We are delighted to have you onboard.";

        // SendRegistrationMailJob::dispatch($email, $subject, $msg);

        // Admin emails
        $adminUsers = Admin::where('role_id', 1)->get();
        $cityname_user = $user->city->name;
        $cityPart = !empty($cityname_user) ? " " . $cityname_user : "";

        if ($adminUsers->count() > 0) {
            $fullName = trim($user->name);
            $neighborhoodName = $user->Neighborhood->name ?? 'Unknown Neighborhood';

            $adminMessage = "New user {$fullName} <br><br> has registered in {$neighborhoodName} Neighborhood. <br>Kindly review and Approve.<br>";
            $subject = 'New User registration Request for Neighbrsnook in' .  $cityPart;

            foreach ($adminUsers->pluck('email') as $adminEmail) {
                // SendRegistrationMailJob::dispatch($adminEmail, $subject, $adminMessage);
            }
        }

        // Send email via MailService to user
        // $mailService = new MailService();
        // $mailService->mail(
        //     $user->email,
        //     'Neighbrsnook registration',
        //     "Hi {$user->name},<br><br>Your registration is complete and your account will be live after a quick verification. You will be able to use the app and all its features soon after.<br><br>We are delighted to have you onboard."
        // );
        // // Get all admin users with role_id = 1 (excluding referral case)
        // $adminUsers = Admin::where('role_id', 1)->get();

        // if ($adminUsers->count() > 0) {
        //     // Prepare admin email content
        //     $fullName = trim($user->name);
        //     $neighborhoodName = 'Unknown Neighborhood';

        //     // Get neighborhood name if exists
        //     if ($user->Neighborhood) {
        //         $neighborhoodName = $user->Neighborhood->name ?? 'Unknown Neighborhood';
        //     }

        //     $adminMessage = "New user " . $fullName . " <br><br> has registered in " . $neighborhoodName . " Neighborhood. <br>Kindly review and Approve.<br>";

        //     // Collect all admin emails
        //     $adminEmails = $adminUsers->pluck('email')->toArray();

        //     // Send separate emails to each admin
        //     foreach ($adminEmails as $adminEmail) {
        //         try {
        //             $mailService->mail(
        //                 $adminEmail,
        //                 'New User registration Request for Neighbrsnook',
        //                 $adminMessage
        //             );
        //         } catch (\Exception $e) {
        //             // Silent fail - don't affect user experience
        //         }
        //     }
        // }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Documents updated successfully',
        ]);
    }

    public function register_3_referal(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dob' => 'required|date',
            'gender' => 'required|string',
            'referral_code' => 'required|string|regex:/^[A-Za-z0-9_-]{3,20}$/',
            'aadhar_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_back',
            'aadhar_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_front',
            'passport_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_back',
            'passport_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_front',
            'voter_id_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_back',
            'voter_id_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_front',
            'driving_license_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_back',
            'driving_license_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_front',
            'rent_docs.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'electricity_bill.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'text_docs' => 'nullable|string',
            'text_address' => 'nullable|string',
            'doc_ocr_status' => 'nullable|in:0,1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'User not found',
            ], 404);
        }

        try {

            /* ---------------- OPTIMIZED PART START ---------------- */

            // Fetch awaiting only once
            $awaiting = Awaiting::where('user_id', $user->id)->first();
            $await_status = $awaiting ? $awaiting->status : 0;

            // Prepare documents
            $documentTypes = ['aadhar', 'passport', 'voter_id', 'driving_license'];
            $stored_files = [];

            foreach ($documentTypes as $doc) {
                if ($request->hasFile($doc . '_front') && $request->hasFile($doc . '_back')) {
                    $stored_files[$doc] = [
                        'front' => $request->file($doc . '_front')->store("documents/{$doc}", 'private'),
                        'back'  => $request->file($doc . '_back')->store("documents/{$doc}", 'private'),
                    ];
                }
            }

            $rent_docs_files = [];
            if ($request->hasFile('rent_docs')) {
                foreach ((array) $request->file('rent_docs') as $file) {
                    if ($file->isValid()) {
                        $rent_docs_files[] = $file->store('documents/rent_docs', 'private');
                    }
                }
            }

            $electricity_bill_files = [];
            if ($request->hasFile('electricity_bill')) {
                foreach ((array) $request->file('electricity_bill') as $file) {
                    if ($file->isValid()) {
                        $electricity_bill_files[] = $file->store('documents/electricity_bill', 'private');
                    }
                }
            }

            $allDocsNull =
                empty($stored_files['aadhar'] ?? []) &&
                empty($stored_files['passport'] ?? []) &&
                empty($stored_files['voter_id'] ?? []) &&
                empty($stored_files['driving_license'] ?? []) &&
                empty($rent_docs_files) &&
                empty($electricity_bill_files);

            $shouldSendWelcomeEmail = $allDocsNull || $await_status == 1;

            if ($awaiting) {
                $this->clearAwaitStatus($request);
            }

            $referral_code = $request->input('referral_code');

            /* ---------------- REFERRAL CASE ---------------- */



            $referral = Referral::where('referral_code', $referral_code)->first();

            if (!$referral) {
                return response()->json([
                    'status' => false,
                    'code' => 400,
                    'message' => 'Invalid referral code. Please check and try again.'
                ], 400);
            }

            $referrer_id = $referral->referrer_user_id;

            $data = [
                'dob' => $request->dob,
                'gender' => $request->gender,
                'aadhar' => json_encode($stored_files['aadhar'] ?? []),
                'passport' => json_encode($stored_files['passport'] ?? []),
                'voter_id' => json_encode($stored_files['voter_id'] ?? []),
                'driving_license' => json_encode($stored_files['driving_license'] ?? []),
                'rent_docs' => json_encode($rent_docs_files),
                'electricity_bill' => json_encode($electricity_bill_files),
                'third_step' => 1,
                'third_step_at' => Carbon::now(),
                'verified' => 1,
                'referral_code_used' => $referral_code,
                'referal_verfied_id' => $referrer_id,
                'doc_text' => $request->text_docs,
                'address_text' => $request->text_address,
                'doc_ocr_status' => $request->doc_ocr_status ?? 0,
                'user_updated_at' => Carbon::now(),
                'hold_status' => 0
            ];

            $user->update($data);

            Approval::create([
                'user_id' => $user->id,
                'name' => 1,
                'dob' => 1,
                'address' => 1,
                'referal_approval_id' => $referrer_id,
            ]);

            $referral->markAsCompleted($user->id);

            $email = $user->email;
            $subject = 'Neighbrsnook registration';
            $msg = "Hi {$user->name},<br><br>Thank you for choosing Neighbrsnook. You're all set! Start connecting with your neighbours and join the community.";

            SendRegistrationMailJob::dispatch($email, $subject, $msg);


            // $mailService = new MailService();
            // $mailService->mail(
            //     $user->email,
            //     'Neighbrsnook registration',
            //     $shouldSendWelcomeEmail
            //         ? "Hi {$user->name},<br><br>Thank you for choosing Neighbrsnook. You're all set! Start connecting with your neighbours and join the community."
            //         : "Hi {$user->name},<br><br>Your registration is complete and your account will be live after a quick verification. You will be able to use the app and all its features soon after.<br><br>We are delighted to have you onboard."
            // );

            UserFlowLog::create([
                'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                // device id (firebase_token use kar le as fallback)
                'device_id' => $request->header('device-id') ?? $request->firebase_token,

                // kaunsi API hit hui
                'api_name' => 'register_3',

                // flow step (as per mapping)
                'step' => 6,

                // main ya side
                'flow_type' => 'main',

                // request data (sensitive hata ke)
                'request_data' => $request->all(),

                // response status
                'response_status' => 200,

                'response_data' => $data,

                // IP (backend se)
                'ip_address' => $request->ip(),

                // user agent (optional but useful)
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Thank you for choosing Neighbrsnook. You\'re all set! Start connecting with your neighbours and join the community.',
            ]);
        } catch (\Exception $e) {

            \Log::error('Registration error: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Error during registration: ' . $e->getMessage(),
            ], 500);
        }
    }



    public function register_3_old(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dob' => 'required|date',
            'gender' => 'required|string',
            'referral_code' => 'nullable|string|regex:/^[A-Za-z0-9_-]{3,20}$/',
            'aadhar_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_back',
            'aadhar_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_front',
            'passport_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_back',
            'passport_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_front',
            'voter_id_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_back',
            'voter_id_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_front',
            'driving_license_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_back',
            'driving_license_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_front',
            'rent_docs.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'text_docs' => 'nullable|string',
            'text_address' => 'nullable|string',
            'doc_ocr_status' => 'nullable|in:0,1',
        ])->after(function ($validator) use ($request) {

            if (!empty($request->referral_code)) {
                return;
            }
            if (
                !$request->hasFile('aadhar_front') &&
                !$request->hasFile('aadhar_back') &&
                !$request->hasFile('passport_front') &&
                !$request->hasFile('passport_back') &&
                !$request->hasFile('voter_id_front') &&
                !$request->hasFile('voter_id_back') &&
                !$request->hasFile('driving_license_front') &&
                !$request->hasFile('driving_license_back') &&
                !$request->hasFile('rent_docs')
            ) {
                $validator->errors()->add('documents', 'At least one document must be provided.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();

        $cityname_user = $user->city->name;
        // dd($cityname_user);

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'User not found',
            ], 404);
        }

        try {
            // Prepare and store uploaded documents
            $document = ['aadhar', 'passport', 'voter_id', 'driving_license'];
            $stored_files = [];

            foreach ($document as $doc) {
                $front = $request->hasFile($doc . '_front');
                $back = $request->hasFile($doc . '_back');

                if ($front && $back) {
                    $front_path = $request->file($doc . '_front')->store('documents/' . $doc, 'private');
                    $back_path = $request->file($doc . '_back')->store('documents/' . $doc, 'private');
                    $stored_files[$doc] = ['front' => $front_path, 'back' => $back_path];
                }
            }

            $rent_docs_files = [];

            if ($request->hasFile('rent_docs')) {
                $files = $request->file('rent_docs');
                if (!is_array($files)) {
                    $files = [$files];
                }
                foreach ($files as $file) {
                    if ($file->isValid()) {
                        $path = $file->store('documents/rent_docs', 'private');
                        $rent_docs_files[] = $path;
                    }
                }
            }

            // Check if all documents are null
            $allDocsNull = (
                empty($stored_files['aadhar'] ?? []) &&
                empty($stored_files['passport'] ?? []) &&
                empty($stored_files['voter_id'] ?? []) &&
                empty($stored_files['driving_license'] ?? []) &&
                empty($rent_docs_files)
            );

            // Check await status from Awaiting table
            $awaiting = Awaiting::where('user_id', $user->id)->first();
            $await_status = $awaiting ? $awaiting->status : 0;

            // Determine if welcome email should be sent
            $shouldSendWelcomeEmail = $allDocsNull || $await_status == 1;

            // Clear await status if exists
            if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
                $this->clearAwaitStatus($request);
            }

            // Get referral code from request
            $referral_code = $request->input('referral_code');

            if (!empty($referral_code)) {
				// REFERRAL CASE - Do NOT send admin email
                /** @var Referral|null $referral */
                $referral = Referral::where('referral_code', $referral_code)->first();

                if (!$referral) {
                    return response()->json([
                        'status' => false,
                        'code' => 400,
                        'message' => 'Invalid referral code. Please check and try again.'
                    ], 400);
                }

                $referrer_id = $referral->referrer_user_id;

                // Update user record with referral info
                $user->update([
                    'dob' => $request->input('dob'),
                    'gender' => $request->input('gender'),
                    'aadhar' => json_encode($stored_files['aadhar'] ?? []),
                    'passport' => json_encode($stored_files['passport'] ?? []),
                    'voter_id' => json_encode($stored_files['voter_id'] ?? []),
                    'driving_license' => json_encode($stored_files['driving_license'] ?? []),
                    'rent_docs' => json_encode($rent_docs_files),
                    'third_step' => 1,
                    'third_step_at' => Carbon::now(),
                    'verified' => 1,
                    'referral_code_used' => $referral_code,
                    'referal_verfied_id' => $referrer_id,
                    'doc_text' => $request->input('text_docs'),
                    'address_text' => $request->input('text_address'),
                    'doc_ocr_status' => $request->input('doc_ocr_status') ?? 0,
                    'user_updated_at' => Carbon::now(),
                ]);

                $approvalData = [
                    'user_id' => $user->id,
                    'name' => 1,
                    'dob' => 1,
                    'address' => 1,
                    'referal_approval_id' => $referrer_id,  // CORRECT FIELD NAME
                ];

                $approve =  Approval::create($approvalData);
                // Mark referral as completed
                $referral->markAsCompleted($user->id);


                // Send email via MailService
                $mailService = new MailService();
                if ($shouldSendWelcomeEmail) {
                    $mailService->mail(
                        $user->email,
                        'Neighbrsnook registration',
                        "Hi {$user->name},<br><br>Thank you for choosing Neighbrsnook. You're all set! Start connecting with your neighbours and join the community."
                    );
                } else {
                    $mailService->mail(
                        $user->email,
                        'Neighbrsnook registration',
                        "Hi {$user->name},<br><br>Your registration is complete and your account will be live after a quick verification. You will be able to use the app and all its features soon after.<br><br>We are delighted to have you onboard."
                    );
                }

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Thank you for choosing Neighbrsnook. You\'re all set! Start connecting with your neighbours and join the community.',
                ]);
            } else {
                // NON-REFERRAL CASE - Send admin notification email
                $user->update([
                    'dob' => $request->input('dob'),
                    'gender' => $request->input('gender'),
                    'aadhar' => json_encode($stored_files['aadhar'] ?? []),
                    'passport' => json_encode($stored_files['passport'] ?? []),
                    'voter_id' => json_encode($stored_files['voter_id'] ?? []),
                    'driving_license' => json_encode($stored_files['driving_license'] ?? []),
                    'rent_docs' => json_encode($rent_docs_files),
                    'third_step' => 1,
                    'doc_text' => $request->input('text_docs'),
                    'address_text' => $request->input('text_address'),
                    'user_updated_at' => Carbon::now(),
                    'third_step_at' => Carbon::now(),
                    'doc_ocr_status' => $request->input('doc_ocr_status') ?? 0,
                ]);

                // Send email via MailService to user
                $mailService = new MailService();
                if ($shouldSendWelcomeEmail) {
                    $mailService->mail(
                        $user->email,
                        'Neighbrsnook registration',
                        "Hi {$user->name},<br><br>Thank you for choosing Neighbrsnook. You're all set! Start connecting with your neighbours and join the community."
                    );
                } else {
                    $mailService->mail(
                        $user->email,
                        'Neighbrsnook registration',
                        "Hi {$user->name},<br><br>Your registration is complete and your account will be live after a quick verification. You will be able to use the app and all its features soon after.<br><br>We are delighted to have you onboard."
                    );
                }

                // Get all admin users with role_id = 1 (excluding referral case)
                $adminUsers = Admin::where('role_id', 1)->get();

                if ($adminUsers->count() > 0) {
                    // Prepare admin email content
                    $fullName = trim($user->name);
                    $neighborhoodName = 'Unknown Neighborhood';

                    // Get neighborhood name if exists
                    if ($user->Neighborhood) {
                        $neighborhoodName = $user->Neighborhood->name ?? 'Unknown Neighborhood';
                    }
                    $cityPart = !empty($cityname_user) ? " " . $cityname_user : "";

                    // $adminMessage = "New user " . $fullName . " <br><br> has registered in " . $neighborhoodName . " Neighborhood. ". $cityPart ."<br>Kindly review and Approve.<br>";

                    $adminMessage = "New user " . $fullName . "<br><br>"
                        . "has registered in " . $neighborhoodName . " Neighborhood"
                        . $cityPart . ".<br>"
                        . "Kindly review and approve.<br>";

                    // Collect all admin emails
                    $adminEmails = $adminUsers->pluck('email')->toArray();

                    // Send separate emails to each admin
                    foreach ($adminEmails as $adminEmail) {
                        try {
                            $mailService->mail(
                                $adminEmail,
                                'New User registration Request for Neighbrsnook in' . $cityPart,
                                $adminMessage
                            );
                        } catch (\Exception $e) {
                            // Silent fail - don't affect user experience
                        }
                    }
                }

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Thank you for choosing Neighbrsnook. Your account will be active after a quick verification. We welcome you to browse around.',
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Registration error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Error during registration: ' . $e->getMessage(),
            ], 500);
        }
    }


    public function register_3olds(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dob' => 'required|date',
            'gender' => 'required|string',
            'referral_code' => 'nullable|string|regex:/^[A-Za-z0-9_-]{3,20}$/',
            'aadhar_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_back',
            'aadhar_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_front',
            'passport_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_back',
            'passport_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_front',
            'voter_id_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_back',
            'voter_id_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_front',
            'driving_license_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_back',
            'driving_license_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_front',
            'rent_docs.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
            'text_docs' => 'nullable|string',
            'text_address' => 'nullable|string',
            'doc_ocr_status' => 'nullable|in:0,1',
        ])->after(function ($validator) use ($request) {

            if (!empty($request->referral_code)) {
                return;
            }
            if (
                !$request->hasFile('aadhar_front') &&
                !$request->hasFile('aadhar_back') &&
                !$request->hasFile('passport_front') &&
                !$request->hasFile('passport_back') &&
                !$request->hasFile('voter_id_front') &&
                !$request->hasFile('voter_id_back') &&
                !$request->hasFile('driving_license_front') &&
                !$request->hasFile('driving_license_back') &&
                !$request->hasFile('rent_docs')
            ) {
                $validator->errors()->add('documents', 'At least one document must be provided.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'User not found',
            ], 404);
        }

        try {
            // Prepare and store uploaded documents
            $document = ['aadhar', 'passport', 'voter_id', 'driving_license'];
            $stored_files = [];

            foreach ($document as $doc) {
                $front = $request->hasFile($doc . '_front');
                $back = $request->hasFile($doc . '_back');

                if ($front && $back) {
                    $front_path = $request->file($doc . '_front')->store('documents/' . $doc, 'private');
                    $back_path = $request->file($doc . '_back')->store('documents/' . $doc, 'private');
                    $stored_files[$doc] = ['front' => $front_path, 'back' => $back_path];
                }
            }

            $rent_docs_files = [];

            if ($request->hasFile('rent_docs')) {
                $files = $request->file('rent_docs');
                if (!is_array($files)) {
                    $files = [$files];
                }
                foreach ($files as $file) {
                    if ($file->isValid()) {
                        $path = $file->store('documents/rent_docs', 'private');
                        $rent_docs_files[] = $path;
                    }
                }
            }

            // Check if all documents are null
            $allDocsNull = (
                empty($stored_files['aadhar'] ?? []) &&
                empty($stored_files['passport'] ?? []) &&
                empty($stored_files['voter_id'] ?? []) &&
                empty($stored_files['driving_license'] ?? []) &&
                empty($rent_docs_files)
            );

            // Check await status from Awaiting table
            $awaiting = Awaiting::where('user_id', $user->id)->first();
            $await_status = $awaiting ? $awaiting->status : 0;

            // Determine if welcome email should be sent
            $shouldSendWelcomeEmail = $allDocsNull || $await_status == 1;

            // Clear await status if exists
            if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
                $this->clearAwaitStatus($request);
            }

            // Get referral code from request
            $referral_code = $request->input('referral_code');

            if (!empty($referral_code)) {
				// REFERRAL CASE - Do NOT send admin email
                /** @var Referral|null $referral */
                $referral = Referral::where('referral_code', $referral_code)->first();

                if (!$referral) {
                    return response()->json([
                        'status' => false,
                        'code' => 400,
                        'message' => 'Invalid referral code. Please check and try again.'
                    ], 400);
                }

                $referrer_id = $referral->referrer_user_id;

                // Update user record with referral info
                $user->update([
                    'dob' => $request->input('dob'),
                    'gender' => $request->input('gender'),
                    'aadhar' => json_encode($stored_files['aadhar'] ?? []),
                    'passport' => json_encode($stored_files['passport'] ?? []),
                    'voter_id' => json_encode($stored_files['voter_id'] ?? []),
                    'driving_license' => json_encode($stored_files['driving_license'] ?? []),
                    'rent_docs' => json_encode($rent_docs_files),
                    'third_step' => 1,
                    'third_step_at' => Carbon::now(),
                    'verified' => 1,
                    'referral_code_used' => $referral_code,
                    'referal_verfied_id' => $referrer_id,
                    'doc_text' => $request->input('text_docs'),
                    'address_text' => $request->input('text_address'),
                    'doc_ocr_status' => $request->input('doc_ocr_status') ?? 0,
                    'user_updated_at' => Carbon::now(),
                ]);

                $approvalData = [
                    'user_id' => $user->id,
                    'name' => 1,
                    'dob' => 1,
                    'address' => 1,
                    'referal_approval_id' => $referrer_id,  // CORRECT FIELD NAME
                ];

                $approve =  Approval::create($approvalData);
                // Mark referral as completed
                $referral->markAsCompleted($user->id);

                // Send email via MailService
                $mailService = new MailService();
                if ($shouldSendWelcomeEmail) {
                    $mailService->mail(
                        $user->email,
                        'Neighbrsnook registration',
                        "Hi {$user->name},<br><br>Thank you for choosing Neighbrsnook. You're all set! Start connecting with your neighbours and join the community."
                    );
                } else {
                    $mailService->mail(
                        $user->email,
                        'Neighbrsnook registration',
                        "Hi {$user->name},<br><br>Your registration is complete and your account will be live after a quick verification. You will be able to use the app and all its features soon after.<br><br>We are delighted to have you onboard."
                    );
                }

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Thank you for choosing Neighbrsnook. You\'re all set! Start connecting with your neighbours and join the community.',
                ]);
            } else {
                // NON-REFERRAL CASE - Send admin notification email
                $user->update([
                    'dob' => $request->input('dob'),
                    'gender' => $request->input('gender'),
                    'aadhar' => json_encode($stored_files['aadhar'] ?? []),
                    'passport' => json_encode($stored_files['passport'] ?? []),
                    'voter_id' => json_encode($stored_files['voter_id'] ?? []),
                    'driving_license' => json_encode($stored_files['driving_license'] ?? []),
                    'rent_docs' => json_encode($rent_docs_files),
                    'third_step' => 1,
                    'doc_text' => $request->input('text_docs'),
                    'address_text' => $request->input('text_address'),
                    'user_updated_at' => Carbon::now(),
                    'third_step_at' => Carbon::now(),
                    'doc_ocr_status' => $request->input('doc_ocr_status') ?? 0,
                ]);

                // Send email via MailService to user
                $mailService = new MailService();
                if ($shouldSendWelcomeEmail) {
                    $mailService->mail(
                        $user->email,
                        'Neighbrsnook registration',
                        "Hi {$user->name},<br><br>Thank you for choosing Neighbrsnook. You're all set! Start connecting with your neighbours and join the community."
                    );
                } else {
                    $mailService->mail(
                        $user->email,
                        'Neighbrsnook registration',
                        "Hi {$user->name},<br><br>Your registration is complete and your account will be live after a quick verification. You will be able to use the app and all its features soon after.<br><br>We are delighted to have you onboard."
                    );
                }

                // Get all admin users with role_id = 1 (excluding referral case)
                $adminUsers = Admin::where('role_id', 1)->get();

                if ($adminUsers->count() > 0) {
                    // Prepare admin email content
                    $fullName = trim($user->name);
                    $neighborhoodName = 'Unknown Neighborhood';

                    // Get neighborhood name if exists
                    if ($user->Neighborhood) {
                        $neighborhoodName = $user->Neighborhood->name ?? 'Unknown Neighborhood';
                    }

                    $adminMessage = "New user " . $fullName . " <br><br> has registered in " . $neighborhoodName . " Neighborhood. <br>Kindly review and Approve.<br>";

                    // Collect all admin emails
                    $adminEmails = $adminUsers->pluck('email')->toArray();

                    // Send separate emails to each admin
                    foreach ($adminEmails as $adminEmail) {
                        try {
                            $mailService->mail(
                                $adminEmail,
                                'New User registration Request for Neighbrsnook',
                                $adminMessage
                            );
                        } catch (\Exception $e) {
                            // Silent fail - don't affect user experience
                        }
                    }
                }

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Thank you for choosing Neighbrsnook. Your account will be active after a quick verification. We welcome you to browse around.',
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Registration error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Error during registration: ' . $e->getMessage(),
            ], 500);
        }
    }

    // Add this helper function in your AuthController or create a helper file
    private function getNeighborhoodName($user)
    {
        if ($user->Neighborhood) {
            return $user->Neighborhood->name;
        }

        return 'Unknown Neighborhood';
    }

    // public function register_3(Request $request)
    // {
    // $validator = Validator::make($request->all(), [
    // 'dob' => 'required|date',
    // 'gender' => 'required|string',
    // 'referral_code' => 'nullable|string|regex:/^[A-Za-z0-9_-]{3,20}$/',
    // 'aadhar_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_back',
    // 'aadhar_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_front',
    // 'passport_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_back',
    // 'passport_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_front',
    // 'voter_id_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_back',
    // 'voter_id_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_front',
    // 'driving_license_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_back',
    // 'driving_license_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_front',
    // 'rent_docs.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
    // 'text_docs' => 'nullable|string',
    // 'text_address' => 'nullable|string',
    // 'doc_ocr_status' => 'nullable|in:0,1',
    // ])->after(function ($validator) use ($request) {
    // if (
    // !$request->hasFile('aadhar_front') &&
    // !$request->hasFile('aadhar_back') &&
    // !$request->hasFile('passport_front') &&
    // !$request->hasFile('passport_back') &&
    // !$request->hasFile('voter_id_front') &&
    // !$request->hasFile('voter_id_back') &&
    // !$request->hasFile('driving_license_front') &&
    // !$request->hasFile('driving_license_back') &&
    // !$request->hasFile('rent_docs')
    // ) {
    // $validator->errors()->add('documents', 'At least one document must be provided.');
    // }
    // });

    // if ($validator->fails()) {
    // return response()->json([
    // 'status' => false,
    // 'code' => 400,
    // 'message' => 'Validation failed',
    // 'errors' => $validator->errors()->first(),
    // ], 400);
    // }

    // $user = Auth::user();

    // if (!$user) {
    // return response()->json([
    // 'status' => false,
    // 'code' => 404,
    // 'message' => 'User not found',
    // ], 404);
    // }

    // try {
    //Prepare and store uploaded documents
    // $document = ['aadhar', 'passport', 'voter_id', 'driving_license'];
    // $stored_files = [];

    // foreach ($document as $doc) {
    // $front = $request->hasFile($doc . '_front');
    // $back = $request->hasFile($doc . '_back');

    // if ($front && $back) {
    // $front_path = $request->file($doc . '_front')->store('documents/' . $doc, 'private');
    // $back_path = $request->file($doc . '_back')->store('documents/' . $doc, 'private');
    // $stored_files[$doc] = ['front' => $front_path, 'back' => $back_path];
    // }
    // }

    // $rent_docs_files = [];

    // if ($request->hasFile('rent_docs')) {
    // $files = $request->file('rent_docs');
    // if (!is_array($files)) {
    // $files = [$files];
    // }
    // foreach ($files as $file) {
    // if ($file->isValid()) {
    // $path = $file->store('documents/rent_docs', 'private');
    // $rent_docs_files[] = $path;
    // }
    // }
    // }

    //Check if all documents are null
    // $allDocsNull = (
    // empty($stored_files['aadhar'] ?? []) &&
    // empty($stored_files['passport'] ?? []) &&
    // empty($stored_files['voter_id'] ?? []) &&
    // empty($stored_files['driving_license'] ?? []) &&
    // empty($rent_docs_files)
    // );

    //Check await status from Awaiting table
    // $awaiting = Awaiting::where('user_id', $user->id)->first();
    // $await_status = $awaiting ? $awaiting->status : 0;

    //Determine if welcome email should be sent
    // $shouldSendWelcomeEmail = $allDocsNull || $await_status == 1;

    //Clear await status if exists
    // if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
    // $this->clearAwaitStatus($request);
    // }
    // if ($awaiting) {
    // $awaiting->delete();
    // }

    //Get referral code from request
    // $referral_code = $request->input('referral_code');

    // if (!empty($referral_code)) {
    //REFERRAL CASE
    // /** @var Referral|null $referral */
    // $referral = Referral::where('referral_code', $referral_code)->first();

    // if (!$referral) {
    // return response()->json([
    // 'status' => false,
    // 'code' => 400,
    // 'message' => 'Invalid referral code. Please check and try again.'
    // ], 400);
    // }

    // $referrer_id = $referral->referrer_user_id;

    // Update user record with referral info
    // $user->update([
    // 'dob' => $request->input('dob'),
    // 'gender' => $request->input('gender'),
    // 'aadhar' => json_encode($stored_files['aadhar'] ?? []),
    // 'passport' => json_encode($stored_files['passport'] ?? []),
    // 'voter_id' => json_encode($stored_files['voter_id'] ?? []),
    // 'driving_license' => json_encode($stored_files['driving_license'] ?? []),
    // 'rent_docs' => json_encode($rent_docs_files),
    // 'third_step' => 1,
    // 'third_step_at' => Carbon::now(),
    // 'verified' => true,
    // 'referral_code_used' => $referral_code,
    // 'referred_by_user_id' => $referrer_id,
    // 'doc_text' => $request->input('text_docs'),
    // 'address_text' => $request->input('text_address'),
    // 'doc_ocr_status' => $request->input('doc_ocr_status'),

    // 'user_updated_at' => Carbon::now(),
    // ]);

    // Mark referral as completed
    // $referral->markAsCompleted($user->id);

    //Send email via MailService
    // $mailService = new MailService();
    // if ($shouldSendWelcomeEmail) {
    // $mailService->mail(
    // $user->email,
    // 'Neighbrsnook registration',
    // "Hi {$user->name},<br><br>Thank you for choosing Neighbrsnook. You're all set! Start connecting with your neighbours and join the community."
    // );
    // } else {
    // $mailService->mail(
    // $user->email,
    // 'Neighbrsnook registration',
    // "Hi {$user->name},<br><br>Your registration is complete and your account will be live after a quick verification. You will be able to use the app and all its features soon after.<br><br>We are delighted to have you onboard."
    // );
    // }

    // return response()->json([
    // 'status' => true,
    // 'code' => 200,
    // 'message' => 'Thank you for choosing Neighbrsnook. You\'re all set! Start connecting with your neighbours and join the community.',
    // ]);
    // } else {
    //NON-REFERRAL CASE
    // $user->update([
    // 'dob' => $request->input('dob'),
    // 'gender' => $request->input('gender'),
    // 'aadhar' => json_encode($stored_files['aadhar'] ?? []),
    // 'passport' => json_encode($stored_files['passport'] ?? []),
    // 'voter_id' => json_encode($stored_files['voter_id'] ?? []),
    // 'driving_license' => json_encode($stored_files['driving_license'] ?? []),
    // 'rent_docs' => json_encode($rent_docs_files),
    // 'third_step' => 1,
    // 'doc_text' => $request->input('text_docs'),
    // 'address_text' => $request->input('text_address'),
    // 'user_updated_at' => Carbon::now(),
    // 'third_step_at' => Carbon::now(),
    // 'doc_ocr_status' => $request->input('doc_ocr_status') ?? 0,
    // ]);

    //Send email via MailService
    // $mailService = new MailService();
    // if ($shouldSendWelcomeEmail) {
    // $mailService->mail(
    // $user->email,
    // 'Neighbrsnook registration',
    // "Hi {$user->name},<br><br>Thank you for choosing Neighbrsnook. You're all set! Start connecting with your neighbours and join the community."
    // );
    // } else {
    // $mailService->mail(
    // $user->email,
    // 'Neighbrsnook registration',
    // "Hi {$user->name},<br><br>Your registration is complete and your account will be live after a quick verification. You will be able to use the app and all its features soon after.<br><br>We are delighted to have you onboard."
    // );
    // }

    // return response()->json([
    // 'status' => true,
    // 'code' => 200,
    // 'message' => 'Thank you for choosing Neighbrsnook. Your account will be active after a quick verification. We welcome you to browse around.',
    // ]);
    // }
    // } catch (\Exception $e) {
    // \Log::error('Registration error: ' . $e->getMessage());
    // return response()->json([
    // 'status' => false,
    // 'code' => 500,
    // 'message' => 'Error during registration: ' . $e->getMessage(),
    // ], 500);
    // }
    // }


    // Navneet code 
    // public function register_3(Request $request)
    // {
    // $validator = Validator::make($request->all(), [
    // 'dob' => 'required|date',
    // 'gender' => 'required|string',
    // 'aadhar_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_back',
    // 'aadhar_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:aadhar_front',
    // 'passport_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_back',
    // 'passport_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:passport_front',
    // 'voter_id_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_back',
    // 'voter_id_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:voter_id_front',
    // 'driving_license_front' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_back',
    // 'driving_license_back' => 'nullable|file|mimes:jpeg,jpg,png,pdf|required_with:driving_license_front',
    // 'rent_docs.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
    // ])->after(function ($validator) use ($request) {
    // if (
    // !$request->hasFile('aadhar_front') &&
    // !$request->hasFile('aadhar_back') &&
    // !$request->hasFile('passport_front') &&
    // !$request->hasFile('passport_back') &&
    // !$request->hasFile('voter_id_front') &&
    // !$request->hasFile('voter_id_back') &&
    // !$request->hasFile('driving_license_front') &&
    // !$request->hasFile('driving_license_back') &&
    // !$request->hasFile('rent_docs')
    // ) {
    // $validator->errors()->add('documents', 'At least one document must be provided.');
    // }
    // });

    // if ($validator->fails()) {
    // return response()->json([
    // 'status' => false,
    // 'code' => 400,
    // 'message' => 'Validation failed',
    // 'errors' => $validator->errors()->first(),
    // ], 400);
    // }

    // $user = Auth::user();


    // if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
    // $this->clearAwaitStatus($request);
    // }
    // if (!$user) {
    // return response()->json([
    // 'status' => false,
    // 'code' => 404,
    // 'message' => 'User not found',
    // ]);
    // }

    // $document = ['aadhar', 'passport', 'voter_id', 'driving_license'];
    // $stored_files = [];

    // foreach ($document as $doc) {
    // $front = $request->hasFile($doc . '_front');
    // $back = $request->hasFile($doc . '_back');

    // if ($front && $back) {
    // $front_path = $request->file($doc . '_front')->store('documents/' . $doc, 'private');
    // $back_path = $request->file($doc . '_back')->store('documents/' . $doc, 'private');
    // $stored_files[$doc] = ['front' => $front_path, 'back' => $back_path];
    // }
    // }
    // $rent_docs_files = [];

    // if ($request->hasFile('rent_docs')) {
    // $files = $request->file('rent_docs');

    //agar ek file hi ayi ho to usko array me wrap karo
    // if (!is_array($files)) {
    // $files = [$files];
    // }

    // foreach ($files as $file) {
    // if ($file->isValid()) {
    // $path = $file->store('documents/rent_docs', 'private');
    // $rent_docs_files[] = $path;
    // }
    // }
    // }
    //dd($user->id);
    // $rent_docs = json_encode($rent_docs_files);
    //dd($rent_docs);
    //prepare update data
    // $updateData = [
    // 'dob' => $request->input('dob'),
    // 'gender' => $request->input('gender'),
    // 'aadhar' => json_encode($stored_files['aadhar'] ?? []),
    // 'passport' => json_encode($stored_files['passport'] ?? []),
    // 'voter_id' => json_encode($stored_files['voter_id'] ?? []),
    // 'driving_license' => json_encode($stored_files['driving_license'] ?? []),
    // 'rent_docs' => $rent_docs,
    // 'third_step' => 1
    // ];

    // $user->update($updateData);

    // return response()->json([
    // 'status' => true,
    // 'code' => 200,
    // 'message' => 'Documents updated successfully',
    // ]);
    // }


    public function profession()
    {
        $profession = Profession::orderBy('profession_name', 'asc')->get();

        if ($profession) {
            $data = $profession;
            $enc = self::encryptdata([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $data
            ], 200);
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $enc
            ], 200);
        } else {
            $data = "No Proffesion Data Found";
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => $data,

            ], 404);
        }
    }

    public function interest()
    {

        $interest = Interest::orderBy('interest_name', 'asc')->get();


        if ($interest) {
            $data = $interest;
            $enc = self::encryptdata([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $data
            ], 200);
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $enc
            ], 200);
        } else {
            $data = "No Intrest Data Found";
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => $data,

            ], 404);
        }
    }

    public function reason()
    {

        $reason = Reason::orderBy('reason_name', 'asc')->get();
        if ($reason) {
            $data = $reason;

            $enc = self::encryptdata([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $data
            ], 200);
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $enc
            ], 200);
        } else {
            $data = "No Reason Data Found";
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => "Data Not Found",

            ], 404);
        }
    }


    public function profile_update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'profession_id' => 'nullable|array',
            'profession_id.*' => 'integer|exists:professions,id',
            'interest_id' => 'nullable|array',
            'interest_id.*' => 'integer|exists:interests,id',
            'reason_id' => 'nullable|array',
            'reason_id.*' => 'integer|exists:reasons,id',
            'emer_phone' => 'nullable|string',
            'userpic' => 'nullable|file|mimes:jpeg,jpg,png',
            'name' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();

        // Update many-to-many relationships if provided
        if ($request->has('profession_id')) {
            UserProfession::where('user_id', $user->id)->delete();
            foreach ($request->input('profession_id', []) as $pro) {
                UserProfession::create([
                    'user_id' => $user->id,
                    'profession_id' => $pro,
                ]);
            }
        }

        if ($request->has('interest_id')) {
            UserInterest::where('user_id', $user->id)->delete();
            foreach ($request->input('interest_id', []) as $inte) {
                UserInterest::create([
                    'user_id' => $user->id,
                    'interest_id' => $inte,
                ]);
            }
        }

        if ($request->has('reason_id')) {
            UserReason::where('user_id', $user->id)->delete();
            foreach ($request->input('reason_id', []) as $rea) {
                UserReason::create([
                    'user_id' => $user->id,
                    'reason_id' => $rea,
                ]);
            }
        }

        // Update user fields conditionally
        $updateData = [];

        if ($request->hasFile('userpic')) {
            if ($user->userpic) {
                Storage::disk('public')->delete($user->userpic);
            }
            $updateData['userpic'] = $request->file('userpic')->store('user_pic', 'public');
        }

        if ($request->filled('emer_phone')) {
            $updateData['emer_phone'] = $request->input('emer_phone');
        }

        if ($request->filled('name')) {
            $updateData['name'] = $request->input('name');
        }

        $updated = false;
        if (!empty($updateData)) {
            $updated = $user->update($updateData);
        }

        if ($updated || $request->hasAny(['profession_id', 'interest_id', 'reason_id'])) {
            $message = $user->verified ? "User is Verified" : "User is not Verified";

            $data = [
                'user_id' => $user->id,
                'message' => 'User Data Updated Successfully',
                'userpic' => $user->userpic ? request()->getSchemeAndHttpHost() . '/storage/' . $user->userpic : null,
                'Verified' => $message,
            ];

            $enc = self::encryptdata([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $data
            ], 200);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'owner_pic' => $user->owner_pic,
                'data' => $enc
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => 'No update data provided by the user',
            ], 400);
        }
    }





    public function updateUserpic(Request $request)
    {
        $request->validate([
            'userpic' => 'required|file|mimes:jpeg,jpg,png,webp|max:2048', // max 2MB, stricter
            'owner_pic' => 'required|integer|in:0,1'
        ]);

        $user = Auth::user();

        // Delete old pic if exists
        if ($user->userpic) {
            Storage::disk('public')->delete($user->userpic);
        }

        // Store new pic
        $new_pic = $request->file('userpic')->store('user_pic', 'public');
        $user->userpic = $new_pic;
        $user->owner_pic = $request->input('owner_pic') ?? 0;
        $user->user_updated_at = Carbon::now();
        $user->save();

        $data = [
            'user_id' => $user->id,
            'userpic' => request()->getSchemeAndHttpHost() . '/storage/' . $user->userpic,
            'owner_pic' => $user->owner_pic,
            'message' => 'Userpic updated successfully',
        ];

        $enc = self::encryptdata([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $data
        ]);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'owner_pic' => $user->owner_pic,
            'data' => $enc
        ]);
    }

    public function changeContact(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:users,email,' . Auth::id(),
            'phone_no' => 'required|numeric|digits_between:10,15|unique:users,phone_no,' . Auth::id(),
        ]);

        $user = Auth::user();
        $user->email = $request->email;
        $user->phone_no = $request->phone_no;
        $user->user_updated_at = Carbon::now();
        $user->save();

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Updated successfully',
        ]);
    }

    public function PopupVerifiedStatusChange(Request $request)
    {
        $user = Auth::user();

        if ($user->popup_verified_status == 1) {
            return response()->json([
                'status' => false,
                'code' => 200,
                'message' => 'User popup verified status is already verified'
            ]);
        }

        $user->popup_verified_status = 1;
        $user->save();

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'User popup verified status changed successfully'
        ]);
    }

    public function clearAwaitStatus(Request $request)
    {
        $user = Auth::user(); // Or use user_id from request

        // Check if user was awaiting
        $awaiting = Awaiting::where('user_id', $user->id)->first();

        if ($awaiting) {

            $user->update([
                'unverified' => 0,
                'user_updated_at' => Carbon::now()
            ]); // or 'await_status' => 0
            $awaiting->delete();
            // Send email to admin
            $adminEmail = 'admin@neighbrsnook.com'; // replace with actual admin email

            $subject = 'User Uploaded Revised Documents';
            $message = "
            <html>
                <head><title>Revised Documents Uploaded</title></head>
                <body>
                    <p>Hello Admin,</p>
                    <p>User <strong>" .  $user->name  . "</strong> (" . $user->email . ") has uploaded revised documents.</p>
                    <p>Please review the updated information for the neighbourhood: <strong>" . optional($user->neighborhood)->name . "</strong>.</p>
                    <p>Thank you,<br>NeighboursNook System</p>
                </body>
            </html>
        ";

            $mail = new MailService(); // assuming this already handles HTML headers
            $mail->mail($adminEmail, $subject, $message);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Awaiting status cleared. Admin notified.'
            ]);
        }

        return response()->json([
            'status' => false,
            'code' => 404,
            'error' => 'User was not in awaiting status.'
        ], 404);
    }


    public function alert(Request $request)
    {
        $accessToken = 'EAATp9YsT5QwBOy4xeoqIbpeWFIilczlvwMUZCuUnl1WR9Q3fZAhcNKk0mi40BUZC8KBSpd14kFverNqRfOZB5TEfXGTKZBDf2Qwe11FLEZC5AE0LM6IcjhYi3NwrTzOwiQf7mm6ve2aV5hZAFo1cZCL4vV8YGT2sCPWdAi8yBp3C5ZCOOBJJuXXcEQNRhsl2vGiuJiZA9GozviQ3VJDNwZByev6O7F0NOkYa2wufGJGdvJa';
        $phoneNumberId = '543346142206698'; // ✅ Yeh naya number ID hai
        $pin = '123456'; // Chahe to $request->input('pin') se dynamic bana le

        $url = "https://graph.facebook.com/v19.0/{$phoneNumberId}/settings/account/two-step";

        $payload = [
            "pin" => $pin
        ];

        $headers = [
            "Authorization: Bearer $accessToken",
            "Content-Type: application/json"
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return response()->json([
                'status' => false,
                'message' => 'Curl Error',
                'error' => $err,
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'PIN set successfully!',
            'response' => json_decode($response, true)
        ]);
    }


    public function alert_sms(Request $request)
    {
        $accountSid = env('TWILIO_ACCOUNT_SID');
        $authToken = env('TWILIO_AUTH_TOKEN');

        // $toNumber = '+919798545850';
        $toNumber = '+919821488099';
        $fromSms = '+18654202142';

        $message = "Hi there! This is a test alert from Neighbrsnook 🚨. Just checking in — stay connected with your neighborhood!";


        // Send only SMS (no WhatsApp)
        $response_sms = Http::withBasicAuth($accountSid, $authToken)->asForm()->post(
            "https://api.twilio.com/2010-04-01/Accounts/$accountSid/Messages.json",
            [
                'To' => $toNumber,
                'From' => $fromSms,
                'Body' => $message,
            ]
        );

        \Log::info('SMS response:', $response_sms->json());

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'SMS sent (test mode)',
            'sms_response' => $response_sms->json()
        ]);
    }

    public function deactivate(Request $request)
    {
        $request->validate([
            'duration_days' => 'required|integer|min:1|max:365',
        ]);

        $user = auth()->user();

        DeactivatedUser::updateOrCreate(
            ['user_id' => $user->id],
            [
                'duration_days' => $request->duration_days,
                'deactivated_at' => now(),
                'reactivated_at' => null,
            ]
        );

        $user->update(['status' => false]); // or any deactivation flag

        return response()->json([
            'status' => true,
            'message' => 'Account deactivated successfully.',
        ]);
    }

    public function AuthCheck(Request $request)
    {
        $user = $request->user();
        $user->load(['country', 'state', 'city', 'neighborhood', 'awaiting.awaitMsg']);
        $customMsg = $user->awaiting->custom_msg ?? '';
        $awaitingMessage = $user->awaiting && $user->awaiting->awaitMsg
            ? $user->awaiting->awaitMsg->await_msg
            : '';
        // Combine messages with comma if both exist
        if ($awaitingMessage && $customMsg) {
            $combinedMessage = $awaitingMessage . ', ' . $customMsg;
        } elseif ($awaitingMessage) {
            $combinedMessage = $awaitingMessage;
        } elseif ($customMsg) {
            $combinedMessage = $customMsg;
        } else {
            $combinedMessage = '';
        }
        $reachout = ($user->neighborhood_id == 0);

        if ($reachout) {
            $n_case = true;
        } else {
            $n_case = false;
        }

        if ($reachout || $user->awaiting == true || $user->rejected == true) {
            $await_neighborhood_resolution = true;
        } else {
            $await_neighborhood_resolution = false;
        }

        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone_no' => $user->phone_no,
            'terms' => $user->terms,
            'status' => $user->status,
            'verified' => $user->verified,
            'needs_step2' => $await_neighborhood_resolution,
            'second_step_message' => $combinedMessage  ?? '',
            'awaiting' =>  $user->unverified,
            'rejected' => $user->rejected,
            'reachout' => $n_case,
            'first_step' => $user->first_step,
            'second_step' => $user->second_step,
            'popup_verified_status' => $user->popup_verified_status,
            'remarks' => $user->remarks,
            'userpic' => $user->userpic ? asset('storage/' . $user->userpic) : '',
            'dob' => $user->dob,
            'neighborhood_id' => [
                'id' => $user->neighborhood_id,
                'name' => optional($user->neighborhood)->name
            ],
            'latitude' => $user->latitude,
            'longitude' => $user->longitude,
            'address' => $user->addres,
            'country_id' => [
                'id' => $user->country_id,
                'name' => optional($user->country)->name
            ],
            'state_id' => [
                'id' => $user->state_id,
                'name' => optional($user->state)->name
            ],
            'city_id' => [
                'id' => $user->city_id,
                'name' => optional($user->city)->name
            ],
            'pincode' => $user->pincode,
            'gender' => $user->gender,
            'emer_phone' => $user->emer_phone,
            // 'passport' => $user->passport ?? [],
            // 'aadhar' => $user->aadhar ?? [],
            // 'voter_id' => $user->voter_id ?? [],
            // 'driving_license' => $user->driving_license ?? [],
            // 'rent_docs' => $user->rent_docs ?? [],
            'email_verified_at' => $user->email_verified_at,
            'firebase_token' => $user->firebase_token,
            'last_reminder_sent_at' => $user->last_reminder_sent_at,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
            'country' => $user->country,
            'state' => $user->state,
            'city' => $user->city,
            'neighborhood' => $user->neighborhood
        ];

        $enc = Self::encryptdata([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $data
        ]);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $enc
        ]);
    }

    public function appVersionCheck(Request $request)
    {

        $request->validate([
            'platform' => 'required|in:ios,android',
            'current_version' => 'required|string'
        ]);
        $platform = $request->platform; // ios / android
        $currentVersion = $request->current_version;

        // Example config (DB ya config se aa sakta hai)
        if ($platform === 'ios') {
            $latestVersion = '1.9.1';
            $minVersion = '1.9.1';
            $storeUrl = 'https://apps.apple.com/in/app/neighbrsnook/id6746369263';
        } else {
            $latestVersion = '1.6.5';
            $minVersion = '1.6.3';
            $storeUrl = 'https://play.google.com/store/search?q=neighbrsnook&c=apps';
        }

        if (version_compare($currentVersion, $minVersion, '<')) {
            return response()->json([
                'update_required' => true,
                'force_update' => true,
                'latest_version' => $latestVersion,
                'message' => 'Please update to the latest version to enjoy a seamless experience.',
                'store_url' => $storeUrl
            ]);
        }

        if (version_compare($currentVersion, $latestVersion, '<')) {
            return response()->json([
                'update_required' => true,
                'force_update' => false,
                'latest_version' => $latestVersion,
                'message' => 'Please update to the latest version to enjoy a seamless experience.',
                'store_url' => $storeUrl
            ]);
        }

        return response()->json([
            'update_required' => false,
            'force_update' => false,
            'latest_version' => $latestVersion,
            'message' => 'You are using the latest version.',
            'store_url' => $storeUrl
        ]);
    }
}
