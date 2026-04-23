<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Approval;
use App\Models\Awaiting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\NearbyNeighborhood;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use App\Models\Notification as AppNotification;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use App\Models\HiddenNotification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Crypt;
use Carbon\Carbon;
use App\Models\Business;
use App\Models\GroupChat;
use App\Models\MarketplaceProductChat;
use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\MarketplaceProduct;
use App\Models\DirectMessage;
use App\Models\GroupUser;
use App\Models\NotificationTemplate;
use App\Models\EmailNotification;
use App\Services\TransactionPushNotiService;


class NotificationController extends Controller
{

    public function templatesView()
    {
        // Notification templates ko type ke hisaab se grouping
        $templates = NotificationTemplate::orderBy('type')
            ->get()
            ->groupBy('type'); // yaha pe accordion grouping ka base hai

        return view('admin.notifications.templates', compact('templates'));
    }


    public function updatetemplates(Request $request)
    {
        $request->validate([
            'notId'    => 'required|integer|exists:notification_templates,id',
            'subjectN' => 'required',
            'messageN' => 'required',
        ]);

        $template = NotificationTemplate::findOrFail($request->notId);

        $template->title      = $request->subjectN;
        $template->message    = $request->messageN;
        $template->updated_by = auth('admin')->user()->id ?? 1;

        $template->updated_at = now();

        $template->save();

        return redirect()->back()->with('success', 'Template updated successfully ✅');
    }


    public function emailTemplatesView()
    {
        // Module ke hisaab se group karna
        $emails = EmailNotification::orderBy('module')
            ->get()
            ->groupBy('module');

        return view('admin.notifications.email_templates', compact('emails'));
    }

    // Email template update
    public function emailUpdate(Request $request)
    {
        $request->validate([
            'emailId'  => 'required|integer|exists:email_notification,id',
            'subjectN' => 'required|string|max:255',
            'messageN' => 'required|string',
        ]);

        $template = EmailNotification::findOrFail($request->emailId);

        $template->subject    = $request->subjectN;
        $template->message    = $request->messageN;
        $template->update_by  = auth('admin')->user()->id ?? 1;
        $template->updated_at = now();

        $template->save();

        return redirect()->back()->with('success', 'Email template updated successfully ✅');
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
                'error' => 'Encryption failed!'
            ], 500);
        }
    }

    public function notification_update(Request $request)
    {

        $request->validate([
            'firebase_token' => 'required',
        ]);

        $firebase_token = $request->input('firebase_token');
        // dd($firebase_token);
        $user = Auth::user();


        if (!$user) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'User Doesn\'t Exist'
            ], 404);
        }

        if ($user->update(['firebase_token' => $firebase_token, 'user_updated_at' => Carbon::now()])) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Token Updated Successfully'
            ]);
        }
    }


    function sendPushNotification($deviceToken, $title, $body)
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
        $message = CloudMessage::withTarget('token', $deviceToken)
            ->withNotification(Notification::create($title, $body));
        $messaging->send($message);
    }

    public function hidenoti(Request $request)
    {
        $user = Auth::user();
        $id = $user->id;

        $validator = Validator::make($request->all(), [
            'notifiable_type' => 'required|in:Post,Group,MarketProduct,Event,Poll,Business,DirectMessage',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $validator->errors()->first()
            ], 422);
        }

        $type = $request->input('notifiable_type');

        $record = HiddenNotification::where('notifiable_type', $type)
            ->where('user_id', $id)
            ->first();

        if ($record) {
            $record->delete();
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => "Notifications for the '$type' module have been enabled for the user.",
            ], 200);
        } else {
            HiddenNotification::create([
                'notifiable_type' => $type,
                'user_id' => $id,
            ]);
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => "Notifications for the '$type' module have been disabled for the user.",
            ], 200);
        }
    }

    public function AppNotification(Request $request)
    {
        $user = Auth::user();
        $id = $user->id;

        // Fetch notifications
        $records = AppNotification::where('user_id', $id)
            ->where('status', 0)
            ->orderBy('created_at', 'desc')
            ->get();

        $host = request()->getSchemeAndHttpHost();

        // Filter & delete invalid transactions
        $records = $records->reject(function ($noti) {
            $modelMap = [
                'Post' => Post::class,
                'Event' => Event::class,
                'Group' => Group::class,
                'Business' => Business::class,
                'MarketplaceProduct' => MarketplaceProduct::class,
                'MarketplaceProductChat' => MarketplaceProductChat::class,
                'Poll' => Poll::class,
                'GroupChat' => GroupChat::class,
            ];

            if (isset($modelMap[$noti->transaction_type])) {
                $model = $modelMap[$noti->transaction_type];
                if (!$model::find($noti->transaction_id)) {
                    $noti->delete(); // DB se delete
                    return true;     // collection se remove
                }
            }
            return false; // valid, keep in collection
        });

        if ($records->isEmpty()) {
            $data = [
                'status' => true,
                'code' => 404,
                'message' => 'No unread notifications found',
                'data' => [],
            ];
            return response()->json([
                'status' => true,
                'code' => 404,
                'message' => 'No unread notifications found',
                'data' => self::encryptdata($data)
            ], 200);
        }

        // Map owner & format notifications
        $typeMap = [
            'Post' => [Post::class, ['Post', 'Comment', 'PostInteraction', 'PostEmoji']],
            'Event' => [Event::class, ['Event', 'EventLike', 'EventComment', 'EventJoin']],
            'Group' => [Group::class, ['Group', 'GroupUser']],
            'Business' => [Business::class, ['Business', 'BusinessRating', 'BusinessReview']],
            'DirectMessage' => [DirectMessage::class, ['DirectMessage'], 'sender'],
            'Poll' => [Poll::class, ['Poll', 'PollVote']],
            'Market' => [MarketProduct::class, ['MarketProduct']],
            'MarketplaceProductChat' => [MarketplaceProductChat::class, ['MarketplaceProductChat'], 'seller'],
            'GroupChat' => [GroupChat::class, ['GroupChat'], 'user'],
        ];

        $formatted = $records->map(function ($item) use ($typeMap, $host) {
            $owner_id = null;
            $owner_name = null;
            $owner_pic = null;

            foreach ($typeMap as $alias => $typeConfig) {
                $model = $typeConfig[0];
                $types = $typeConfig[1];
                $relation = $typeConfig[2] ?? 'user';

                if (in_array($item->transaction_type, $types) && method_exists($model, $relation)) {
                    $transaction = $model::with($relation)->find($item->transaction_id);
                    if ($transaction && $transaction->$relation) {
                        $user = $transaction->$relation;
                        $owner_id = $user->id ?? null;
                        $owner_name = $user->name ?? trim(trim($user->first_name ?? '') . ' ' . trim($user->last_name ?? ''));
                        $owner_pic = !empty($user->userpic) ? $host . '/storage/' . ltrim($user->userpic, '/') : null;
                    }
                    break;
                }
            }

            if ($item->transaction_type == 'MarketplaceProduct') {
                $data = MarketplaceProduct::find($item->transaction_id);
                if ($data && $data->user) {
                    $user = $data->user;
                    $owner_id = $user->id ?? null;
                    $owner_name = $user->name ?? trim(trim($user->first_name ?? '') . ' ' . trim($user->last_name ?? ''));
                    $owner_pic = !empty($user->userpic) ? $host . '/storage/' . ltrim($user->userpic, '/') : null;
                }
            }

            $base = [
                'id' => $item->id,
                'transaction_type' => $item->transaction_type,
                'transaction_id' => $item->transaction_id,
                'neighborhood_name' => $item->neighborhood->name ?? '',
                'title' => $item->title,
                'message' => $item->message,
                'owner_id' => (int)$owner_id,
                'owner_name' => $owner_name,
                'owner_pic' => $owner_pic,
                'created_at' => $item->created_at->diffForHumans([
                    'short' => true,
                    'parts' => 1,
                    'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE,
                ])
            ];

            if (in_array($item->transaction_type, ['Group', 'GroupChat', 'GroupUser'])) {
                $isMember = GroupUser::where('group_id', $item->transaction_id)
                    ->where('user_id', Auth::id())
                    ->where('status', 'approved')
                    ->exists();
                $base['group_details_access'] = $isMember;

                $group = Group::find($item->transaction_id);
                $base['join_type'] = $group ? $group->join_type : null;
            }

            return $base;
        });

        $r_data = [
            'status' => true,
            'code' => 200,
            'message' => 'Notifications fetched successfully',
            'data' => $formatted
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Unread notifications fetched successfully',
            'data' => self::encryptdata($r_data)
        ]);
    }


    // public function AppNotification(Request $request)
    // {
    //     $user = Auth::user();
    //     $id = $user->id;

    //     $records = AppNotification::where("user_id", $id)
    //         ->where("status", 0)
    //         ->orderBy("created_at", "desc")
    //         ->get();

    //     $records = $records->reject(function ($noti) {
    //         switch ($noti->transaction_type) {
    //             case 'Post':
    //                 if (!Post::find($noti->transaction_id)) {
    //                     $noti->delete();
    //                     return true; // remove from collection
    //                 }
    //                 break;

    //             case 'Event':
    //                 if (!Event::find($noti->transaction_id)) {
    //                     $noti->delete();
    //                     return true;
    //                 }
    //                 break;

    //             case 'Group':
    //                 if (!Group::find($noti->transaction_id)) {
    //                     $noti->delete();
    //                     return true;
    //                 }
    //                 break;

    //             case 'Business':
    //                 if (!Business::find($noti->transaction_id)) {
    //                     $noti->delete();
    //                     return true;
    //                 }
    //                 break;

    //             case 'MarketplaceProduct':
    //                 if (!MarketplaceProduct::find($noti->transaction_id)) {
    //                     $noti->delete();
    //                     return true;
    //                 }
    //                 break;

    //             case 'Poll':
    //                 if (!Poll::find($noti->transaction_id)) {
    //                     $noti->delete();
    //                     return true;
    //                 }
    //                 break;
    //         }

    //         return false; // keep in collection
    //     });


    //     $host = request()->getSchemeAndHttpHost();

    //     foreach ($records as $key => $noti) {

    //         if ($noti->transaction_type === 'Post') {

    //             if (!Post::find($noti->transaction_id)) {

    //                 $noti->delete();
    //                 unset($records[$key]);
    //                 continue;
    //             }
    //         }

    //         if ($noti->transaction_type === 'Event') {
    //             if (!Event::find($noti->transaction_id)) {
    //               $data =  $noti->delete();
    //                 dd($data);
    //                 unset($records[$key]);
    //                 continue;
    //             }
    //         }

    //         if ($noti->transaction_type === 'Group') {
    //             if (!Group::find($noti->transaction_id)) {
    //                 $noti->delete();
    //                 unset($records[$key]);
    //                 continue;
    //             }
    //         }

    //         if ($noti->transaction_type === 'Business') {
    //             if (!Business::find($noti->transaction_id)) {
    //                 $noti->delete();
    //                 unset($records[$key]);
    //                 continue;
    //             }
    //         }

    //         if ($noti->transaction_type === 'MarketplaceProduct') {
    //             if (!MarketplaceProduct::find($noti->transaction_id)) {
    //                 $noti->delete();
    //                 unset($records[$key]);
    //                 continue;
    //             }
    //         }

    //         if ($noti->transaction_type === 'Poll') {
    //             if (!Poll::find($noti->transaction_id)) {
    //                 $noti->delete();
    //                 unset($records[$key]);
    //                 continue;
    //             }
    //         }
    //     }


    //     if ($records->isEmpty()) {

    //         $data = [
    //             'status' => true,
    //             'code' => 404,
    //             'message' => 'No unread notifications found',
    //             'data' => [],
    //         ];
    //         return response()->json([
    //             'status' => true,
    //             'code' => 404,
    //             'message' => 'No Unread notifications found',
    //             'data' => self::encryptdata($data)
    //         ], 200);
    //     }



    //     $typeMap = [
    //         'Post' => [Post::class, ['Post', 'Comment', 'PostInteraction', 'PostEmoji']],
    //         'Event' => [Event::class, ['Event', 'EventLike', 'EventComment', 'EventJoin']],
    //         'Group' => [Group::class, ['Group', 'GroupUser']],
    //         'Business' => [Business::class, ['Business', 'BusinessRating', 'BusinessReview']],
    //         'DirectMessage' => [DirectMessage::class, ['DirectMessage'], 'sender'],
    //         'Poll' => [Poll::class, ['Poll', 'PollVote']],
    //         'Market' => [MarketProduct::class, ['MarketProduct']],
    //         'MarketplaceProductChat' => [MarketplaceProductChat::class, ['MarketplaceProductChat'], 'seller'],
    //         'GroupChat' => [GroupChat::class, ['GroupChat'], 'user'],
    //     ];

    //     $formatted = $records->map(function ($item) use ($typeMap, $host) {
    //         $owner_id = null;
    //         $owner_name = null;
    //         $owner_pic = null;

    //         foreach ($typeMap as $alias => $typeConfig) {
    //             $model = $typeConfig[0];
    //             $types = $typeConfig[1];
    //             $relation = $typeConfig[2] ?? 'user'; // Default fallback to 'user'

    //             if (in_array($item->transaction_type, $types)) {
    //                 // Check if relation method exists on model
    //                 if (!method_exists($model, $relation)) {
    //                     // Relation missing, skip this type
    //                     continue;
    //                 }

    //                 $transaction = $model::with($relation)->find($item->transaction_id);
    //                 if ($transaction && $transaction->$relation) {
    //                     $user = $transaction->$relation;

    //                     $owner_id = $user->id ?? null;
    //                     $owner_name = !empty($user->name)
    //                         ? $user->name
    //                         : trim(trim($user->first_name ?? '') . ' ' . trim($user->last_name ?? ''));
    //                     $owner_pic = !empty($user->userpic)
    //                         ? $host . '/storage/' . ltrim($user->userpic, '/')
    //                         : null;
    //                 }
    //                 break;
    //             }
    //         }

    //         if ($item->transaction_type == 'MarketplaceProduct') {
    //             $data = MarketplaceProduct::find($item->transaction_id);
    //             if ($data && $data->user) {
    //                 $user = $data->user;

    //                 $owner_id = $user->id ?? null;
    //                 $owner_name = !empty($user->name)
    //                     ? $user->name
    //                     : trim(trim($user->first_name ?? '') . ' ' . trim($user->last_name ?? ''));
    //                 $owner_pic = !empty($user->userpic)
    //                     ? $host . '/storage/' . ltrim($user->userpic, '/')
    //                     : null;
    //             }
    //         }

    //         $base = [
    //             'id' => $item->id,
    //             'transaction_type' => $item->transaction_type,
    //             'transaction_id' => $item->transaction_id,
    //             'neighborhood_name' => $item->neighborhood->name ?? '',
    //             'title' => $item->title,
    //             'message' => $item->message,
    //             'owner_id' => (int)$owner_id,
    //             'owner_name' => $owner_name,
    //             'owner_pic' => $owner_pic,
    //             'created_at' => $item->created_at->diffForHumans(),
    //         ];

    //         if ($item->transaction_type === "Group" || $item->transaction_type === "GroupChat" || $item->transaction_type === "GroupUser") {
    //             $isMember = GroupUser::where('group_id', $item->transaction_id)
    //                 ->where('user_id', Auth::id())
    //                 ->where('status', 'approved')
    //                 ->exists();
    //             $base['group_details_access'] = $isMember;
    //         }

    //         if ($item->transaction_type === "Group" || $item->transaction_type === "GroupChat" || $item->transaction_type === "GroupUser") {
    //             $group = Group::where('id', $item->transaction_id)->first();
    //             $base['join_type'] = $group ? $group->join_type : null;
    //         }

    //         return $base;
    //     });

    //     $r_data = [
    //         'status' => true,
    //         'code' => 200,
    //         'message' => 'Notifications fetched successfully',
    //         'data' => $formatted
    //     ];

    //     return response()->json([
    //         'status' => true,
    //         'code' => 200,
    //         'message' => 'Unread notifications fetched successfully',
    //         'data' => self::encryptdata($r_data)
    //     ]);
    // }

    public function DeleteAllNoti(Request $request)
    {
        $id = Auth::id();

        $deleted = AppNotification::where('user_id', $id)->delete();

        if ($deleted) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'All notifications deleted successfully'
            ]);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'No notifications found for the user'
            ]);
        }
    }


    public function DeleteOneNoti(Request $request)
    {
        $request->validate([
            'noti_id' => 'required|exists:notifications,id'
        ]);

        $id = Auth::id();
        $noti_id = $request->input('noti_id');

        $record = AppNotification::where('user_id', $id)
            ->where('id', $noti_id)
            ->first();

        if ($record) {
            $record->delete();

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Notification deleted successfully'
            ]);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Notification not found'
            ]);
        }
    }


    public function ReadNoti(Request $request)
    {
        $request->validate([
            'noti_id' => 'required|exists:notifications,id'
        ]);

        $id = Auth::id();
        $noti_id = $request->input('noti_id');

        $record = AppNotification::where('user_id', $id)
            ->where('id', $noti_id)
            ->first();

        if ($record) {
            $record->status = 1; // spelling was `staus`
            $record->save();

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Notification marked as read'
            ]);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Notification not found'
            ]);
        }
    }
    public function CountAppNotification(Request $request)
    {
        $user = Auth::user();
        $id = $user->id;

        $records = AppNotification::where('user_id', $id)
            ->where('status', 0)
            ->orderBy('created_at', 'desc')
            ->get();

        if ($records->isEmpty()) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'No unread notifications found',
                'data' => self::encryptdata([
                    'status' => true,
                    'code' => 200,
                    'message' => 'No unread notifications found',
                    'data' => 0
                ])
            ], 200);
        }

        // SAME delete logic
        $records = $records->reject(function ($noti) {

            $modelMap = [
                'Post' => Post::class,
                'Event' => Event::class,
                'Group' => Group::class,
                'Business' => Business::class,
                'MarketplaceProduct' => MarketplaceProduct::class,
                'Poll' => Poll::class,
            ];

            if (isset($modelMap[$noti->transaction_type])) {
                $model = $modelMap[$noti->transaction_type];

                if (!$model::find($noti->transaction_id)) {
                    $noti->delete();   // DB se delete
                    return true;       // collection se remove
                }
            }

            return false;
        });

        $count = $records->count();

        $r_data = [
            'status' => true,
            'code' => 200,
            'message' => 'Notifications Count fetched successfully',
            'data' => $count
        ];

        return response()->json([
            'status' => true,
            'code'   => 200,
            'message' => 'Unread notifications count fetched successfully',
            'data' => self::encryptdata($r_data)
        ], 200);
    }
}
