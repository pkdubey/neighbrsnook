<?php

namespace App\Http\Controllers;

use App\Services\MailService;
use App\Services\PushNotiService;
use App\Services\InAppNotiService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Models\User;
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
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log; // Ensure Log is imported
use App\Models\Welcome;
use App\Models\WelcomeAction;

class WelcomeController extends Controller
{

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

    public function WelcomeAction(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            "welcome_id" => "required|exists:welcomes,id",
            "bookey_status" => "nullable|in:0,1",
            "like_status" => "nullable|in:0,1",
        ]);

        if ($validator->fails()) {
            // Check if the error is for welcome_id exists
            if ($validator->errors()->has('welcome_id')) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => $validator->errors()->first('welcome_id')
                ], 404);
            }

            // Other validation errors
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => $validator->errors()->first()
            ], 400);
        }

        $wel_id = $request->input("welcome_id");
        $b_status = $request->input("bookey_status") ?? 0;
        $l_status = $request->input("like_status") ?? 0;

        // Check + update or create
        WelcomeAction::updateOrCreate(
            [
                'user_id' => $user->id,
                'welcome_id' => $wel_id,
            ],
            [
                'bookey_status' => $b_status,
                'like_status' => $l_status,
            ]
        );

        $totalLike = WelcomeAction::where('welcome_id', $wel_id)->where('like_status', 1)->count();
        $totalBokay = WelcomeAction::where('welcome_id', $wel_id)->where('bookey_status', 1)->count();

        // Get auth action
        $authAction = WelcomeAction::where('welcome_id', $wel_id)->where('user_id', $user->id)->first();

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Welcome action stored/updated successfully',
            'auth_like' => (bool) optional($authAction)->like_status,
            'auth_bokay' => (bool) optional($authAction)->bookey_status,
            'total_like' => $totalLike,
            'total_bokay' => $totalBokay,
        ]);
    }

    public function WelcomeActionFetch(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            "welcome_id" => "required|exists:welcomes,id",
        ]);

        $wel_id = $request->input("welcome_id");

        if ($validator->fails()) {
            if ($validator->errors()->has('welcome_id')) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => $validator->errors()->first('welcome_id')
                ], 404);
            }
        }
        $host = request()->getSchemeAndHttpHost();
        $wel_id = $request->input("welcome_id");

        $actions = WelcomeAction::where('welcome_id', $wel_id)
            ->with(['user.neighborhood'])
            ->get();

        $likedata = [];
        $bokaydata = [];

        foreach ($actions as $action) {
            $user = $action->user;

            if (!$user) continue;

            $formatted = [
                'welcomeid'    => $action->welcome_id,
                'userid'       => $user->id,
                'username'     => trim($user->name) ?: trim($user->first_name . ' ' . $user->last_name),
                'neighbrhood'  => optional($user->neighborhood)->name ?? '',
                'createdon'    => datetime_to_elapsed($action->created_at),
                'userpic'      => $user->userpic ? $host . '/storage/' . ltrim($user->userpic, '/') : '',
            ];


            if ($action->like_status) {
                $likedata[] = $formatted;
            }

            if ($action->bookey_status) {
                $bokaydata[] = $formatted;
            }
        }

        $responseData = [
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'likedata' => $likedata,
            'bokaydata' => $bokaydata,
            'total_like' => count($likedata),
            'total_bokay' => count($bokaydata),
        ];

        $enc = self::encryptdata($responseData);

        return response()->json([
            'status' => true,
            'code' => 200,
            'data' => $enc
        ], 200);
    }
}
