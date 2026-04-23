<?php


namespace App\Http\Controllers;

use App\Models\Business;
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
use App\Models\Post;
use App\Models\Event;
use App\Models\Group;
use App\Models\PostImage;
use App\Models\PostEmoji;
use App\Models\PostVideo;
use App\Models\PostInteraction;
use App\Models\PostFavorite;
use App\Models\PostType;
use App\Models\Comment;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use App\Models\Neighborhood;
use App\Models\NearbyNeighborhood;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\EventFavourite;
use App\Models\GroupFavourite;
use App\Models\BusinessFavourite;
use App\Traits\NotificationTrait;
use App\Models\DirectMessage;
use App\Models\DirectMessageMedia;

class DirectMessageController extends Controller
{
    use NotificationTrait;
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

    private function encryptedResponse($data, $message = 'Success', $code = 200)
    {
        $formatted = [
            'status' => true,
            'code' => $code,
            'message' => $message,
            'data' => $data
        ];

        $encrypted = self::encryptdata($formatted);

        return response()->json([
            'status' => true,
            'code' => $code,
            'message' => $message,
            'data' => $encrypted
        ], $code);
    }


    public function sendMessage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'to_user_id' => 'required|exists:users,id',
            'message' => 'nullable|string|max:1000',
            'media' => 'nullable|array',
            'media.*' => 'file|mimes:jpg,jpeg,png,mp4,mov,avi|max:20480'
        ]);

        //    Log::info('User Agent:', [
        //     'user_id' => auth()->id(),
        //     'user_agent' => $request->userAgent()
        // ]);
        //         if($request->userAgent() == "Neighbrsnooks/16.5 (NeighbrsnookMalik.com; build:1; iOS 18.7.6) Alamofire/5.11.0"){
        //             return response()->json([
        //                 'status' => false,
        //                 'code' => 422,
        //                 'message' => 'Wrong Payload Shivendra',
                        
        //             ], 422);
        //         }
        
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation Error',
                'errors' => $validator->errors()->first()
            ], 422);
        }

        $fromUserId = auth()->id();
        $toUserId = $request->to_user_id;

        $images = [];
        $videos = [];

        if ($request->hasFile('media')) {
            foreach ($request->file('media') as $file) {
                $mime = $file->getMimetype();
                if (str_starts_with($mime, 'image/')) {
                    $image_url =  $file->store('user_direct_message/images/' . $fromUserId, 'public');
                    $image_size = $file->getSize();

                    $images[] = [
                        'image_url' => $image_url,
                        'image_size' => $image_size,
                    ];
                } else {
                    $video_url = $file->store('user_direct_message/videos/' . $fromUserId, 'public');
                    $video_size = $file->getSize();

                    $videos[] = [
                        'video_url' => $video_url,
                        'video_size' => $video_size,
                    ];
                }
            }
        }

        // Count sent messages from current user to receiver
        $sentMessagesCount = DirectMessage::where('from_user_id', $fromUserId)
            ->where('to_user_id', $toUserId)
            ->count();


        // Check if receiver has replied back at least once
        $hasReplied = DirectMessage::where('from_user_id', $toUserId)
            ->where('to_user_id', $fromUserId)
            ->exists();

        // if ($sentMessagesCount >= 3 && !$hasReplied) {
        //     return response()->json([
        //         'status' => false,
        //         'code' => 403,
        //         'message' => 'Let the user reply first before sending more messages.'
        //     ], 200);
        // }

        $message = DirectMessage::create([
            'from_user_id' => $fromUserId,
            'to_user_id' => $toUserId,
            'message' => $request->message,
            'is_deleted_by_sender' => 0,
            'is_deleted_by_receiver' => 0,
        ]);

        foreach ($images as $image) {
            DirectMessageMedia::create([
                'message_id'    => $message->id,
                'file_path'  => $image['image_url'],
                'file_size' => $image['image_size'],
                'file_type' => "image"

            ]);
        }

        foreach ($videos as $video) {
            DirectMessageMedia::create([
                'message_id'    => $message->id,
                'file_path'  => $video['video_url'],
                'file_size' => $video['video_size'],
                'file_type' => "video"
            ]);
        }

        $this->createAreaBasedNotifications($message, 'Direct Message');

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Message sent successfully',

        ], 200);
    }

    public function getConversation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422);
        }

        $authId = auth()->id();
        $userId = $request->user_id;

        $messages = DirectMessage::with('media')->where(function ($q) use ($authId, $userId) {
            $q->where('from_user_id', $authId)->where('to_user_id', $userId)->where('is_deleted_by_sender', 0);
        })->orWhere(function ($q) use ($authId, $userId) {
            $q->where('from_user_id', $userId)->where('to_user_id', $authId)->where('is_deleted_by_receiver', 0);
        })->orderBy('created_at', 'asc')->get();
        // dd($messages);
        $host = request()->getSchemeAndHttpHost();
        $media = [];
        // if ($messages->media) {
        //     if ($messages->media->file_type == "image") {
        //         $media[] = ['img' => $host . '/' . $messages->media->file_path];
        //     } else {
        //         $media[] = ['video' => $host . '/' . $messages->media->file_path];
        //     }
        // }
        $host = request()->getSchemeAndHttpHost();

        $data = $messages->map(function ($msg) use ($authId, $host) {

            $user = $msg->from_user_id == $authId ? $msg->receiver : $msg->sender;
            $type = $msg->from_user_id == $authId ? 'sender' : 'receiver';

            $media = [];

            if ($msg->media && $msg->media->count()) {
                foreach ($msg->media as $m) {

                    $media[] = [
                        'type' => $m->file_type,
                        'url'  => $host . '/storage/' . $m->file_path
                    ];
                }
            }

            return [
                'id' => $msg->id,
                'message' => $msg->message,
                'media' => $media,
                'type' => $type,
                'user_pic' => $user && $user->userpic
                    ? $host . '/storage/' . $user->userpic
                    : null,
                'created_at' => datetime_to_elapsed($msg->created_at),
            ];
        });



        return $this->encryptedResponse($data, 'Conversation fetched successfully');
    }

    public function chatList(Request $request)
    {
        $authId = auth()->id();

        $messages = DirectMessage::where(function ($q) use ($authId) {
            $q->where('from_user_id', $authId)->where('is_deleted_by_sender', 0);
        })->orWhere(function ($q) use ($authId) {
            $q->where('to_user_id', $authId)->where('is_deleted_by_receiver', 0);
        })->orderBy('created_at', 'desc')->get();

        $grouped = $messages->groupBy(function ($msg) use ($authId) {
            return $msg->from_user_id == $authId ? $msg->to_user_id : $msg->from_user_id;
        });

        $chatList = [];

        $host = request()->getSchemeAndHttpHost();
        foreach ($grouped as $userId => $msgList) {
            $lastMsg = $msgList->last();
            $user = User::find($userId);

            if ($user) {
                $chatList[] = [
                    'user_id' => $user->id,
                    'name' => $user->name ?: $user->first_name . ' ' . $user->last_name,
                    'user_pic' => $host . '/storage/' .  $user->userpic,
                    'last_message' => $lastMsg->message,
                    'last_time' => $lastMsg->created_at->format('jS\\ F, h:i a'),

                ];
            }
        }

        return $this->encryptedResponse($chatList, 'Chat list fetched successfully');
    }

    public function deleteMessage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'message_id' => 'required|exists:direct_messages,id',
            'delete_for_all' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422);
        }

        $authId = auth()->id();
        $message = DirectMessage::find($request->message_id);


        if ($request->delete_for_all && $message->from_user_id == $authId) {
            $createdAt = \Carbon\Carbon::parse($message->created_at);
            $now = \Carbon\Carbon::now();

            if ($createdAt->diffInMinutes($now) <= 15) {
                $message->update([
                    'is_deleted_by_sender' => 1,
                    'is_deleted_by_receiver' => 1,
                ]);

                return $this->encryptedResponse(null, 'Message deleted for everyone');
            } else {
                return response()->json([
                    'status' => false,
                    'code' => 403,
                    'message' => 'You can delete the message for everyone only within 15 minutes',
                ], 403);
            }
        }

        if ($message->from_user_id == $authId) {
            $message->update(['is_deleted_by_sender' => 1]);
        } elseif ($message->to_user_id == $authId) {
            $message->update(['is_deleted_by_receiver' => 1]);
        } else {
            return response()->json([
                'status' => false,
                'code' => 403,
                'message' => 'Unauthorized action',
            ], 403);
        }

        return $this->encryptedResponse(null, 'Message deleted for you');
    }

    public function membersInNeighborhood(Request $request)
    {
        $request->validate([
            'neigh_id' => 'nullable|int',
            'profession_id' => 'nullable|int',
        ]);
        $authuser = Auth::user();
        $user = Auth::user();
        $host = $request->getSchemeAndHttpHost();

        $neighId = $request->neigh_id;
        $professionId = $request->profession_id;

        // All blocked users for auth user
        $blockedUserIds = \App\Models\UserBlock::where('blocker_id', $user->id)
            ->orWhere('blocked_id', $user->id)
            ->get()
            ->map(function ($block) use ($user) {
                return $block->blocker_id == $user->id ? $block->blocked_id : $block->blocker_id;
            })
            ->unique()
            ->toArray();

        // 👇 Main Query Start
        $usersQuery = User::query()
            // ->where('id', '!=', $user->id)
            ->with('Neighborhood')
            ->with('professions');

        // ✅ CASE 1: Default - Auth user neighborhood + nearby
        if (!$neighId && !$professionId) {
            if (!$user->neighborhood_id) {
                return response()->json([
                    'status' => false,
                    'message' => 'User has no neighborhood assigned.',
                    'data' => []
                ], 400);
            }

            $currentNeighborhoodId = $user->neighborhood_id;

            // $nearbyNeighborhoodIds = NearbyNeighborhood::where('neighborhood_id', $currentNeighborhoodId)
            //     ->pluck('neighborhood_id') // Use correct column name
            //     ->toArray();
            $nearbyNeighborhoodIds = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();
            $nearbyNeighborhoodIds[] = $user->neighborhood_id;


            $allNeighborhoodIds = $nearbyNeighborhoodIds;

            // dd($allNeighborhoodIds);
            $usersQuery->whereIn('neighborhood_id', $allNeighborhoodIds);
        }

        // ✅ CASE 2 + 3: Custom neighborhood
        if ($neighId) {
            $usersQuery->where('neighborhood_id', $neighId);
        }

        // ✅ CASE 3: Also filter by profession if given
        if ($professionId) {
            $usersQuery->whereHas('professions', function ($q) use ($professionId) {
                $q->where('professions.id', $professionId);
            });
        }

        $users = $usersQuery->where('verified', 1)
            ->orderBy('name', 'asc') // alphabetic order
            ->get();
        $users = $users
            ->sortByDesc(fn($u) => $u->id == $authuser->id)
            ->values();

        $responseData = $users->map(function ($u) use ($host, $authuser) {

            $name = ($u->id == $authuser->id)
                ? $u->name . ' (You)'
                : $u->name;

            return [
                'user_id' => $u->id,
                'full_name' => $name,
                'userpic' => $u->userpic ? $host . "/storage/" . $u->userpic : null,
                'neighborhood_name' => optional($u->Neighborhood)->name,
                'is_block' => $authuser->hasBlocked($u), // ✅ correct user reference
            ];
        });
        return $this->encryptedResponse($responseData, 'Members fetched successfully.');
    }

     public function membersInNeighborhoodAll(Request $request)
    {
        $request->validate([
            'neigh_id' => 'nullable|int',
            'profession_id' => 'nullable|int',
        ]);
        $authuser = Auth::user();
        $user = Auth::user();
        $host = $request->getSchemeAndHttpHost();

        $neighId = $request->neigh_id;
        $professionId = $request->profession_id;

        // All blocked users for auth user
        $blockedUserIds = \App\Models\UserBlock::where('blocker_id', $user->id)
            ->orWhere('blocked_id', $user->id)
            ->get()
            ->map(function ($block) use ($user) {
                return $block->blocker_id == $user->id ? $block->blocked_id : $block->blocker_id;
            })
            ->unique()
            ->toArray();

        // 👇 Main Query Start
        $usersQuery = User::query()
            // ->where('id', '!=', $user->id)
            ->with('Neighborhood')
            ->with('professions');

        // ✅ CASE 1: Default - Auth user neighborhood + nearby
        if (!$neighId && !$professionId) {
            if (!$user->neighborhood_id) {
                return response()->json([
                    'status' => false,
                    'message' => 'User has no neighborhood assigned.',
                    'data' => []
                ], 400);
            }

            $currentNeighborhoodId = $user->neighborhood_id;

            // $nearbyNeighborhoodIds = NearbyNeighborhood::where('neighborhood_id', $currentNeighborhoodId)
            //     ->pluck('neighborhood_id') // Use correct column name
            //     ->toArray();
            $nearbyNeighborhoodIds = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();
            $nearbyNeighborhoodIds[] = $user->neighborhood_id;


            $allNeighborhoodIds = $nearbyNeighborhoodIds;

            // dd($allNeighborhoodIds);
            $usersQuery->whereIn('neighborhood_id', $allNeighborhoodIds);
        }

        // ✅ CASE 2 + 3: Custom neighborhood
        if ($neighId) {
            $usersQuery->where('neighborhood_id', $neighId);
        }

        // ✅ CASE 3: Also filter by profession if given
        if ($professionId) {
            $usersQuery->whereHas('professions', function ($q) use ($professionId) {
                $q->where('professions.id', $professionId);
            });
        }

        $users = $usersQuery
            ->where('third_step', 1)
            ->orderBy('name', 'asc') // alphabetic order
            ->paginate(20);
        $users = $users
            ->sortByDesc(fn($u) => $u->id == $authuser->id)
            ->values();

        $responseData = $users->map(function ($u) use ($host, $authuser) {

            $name = ($u->id == $authuser->id)
                ? $u->name . ' (You)'
                : $u->name;

            if($u->verified != 1){
                $status = 'NotVerfied';
            }else if($u->verified == 1){
                $status = 'Verfied';
            }else if($u->doc_status == 0){
                $status = 'NotDocUploaded';
            }else{
                $status = "NotDefined";
            }

            return [
                'user_id' => $u->id,
                'full_name' => $name,
                'userpic' => $u->userpic ? $host . "/storage/" . $u->userpic : null,
                'neighborhood_name' => optional($u->Neighborhood)->name,
                'badge' => $status,
                'is_block' => $authuser->hasBlocked($u), // ✅ correct user reference
            ];
        });
        return $this->encryptedResponse($responseData, 'Members fetched successfully.');
    }
}
