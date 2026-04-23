<?php

namespace App\Http\Controllers;

use App\Services\MailService;
use App\Services\PushNotiService;
use App\Services\InAppNotiService;
use Carbon\Carbon;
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
use Illuminate\Support\Facades\Log;
use App\Models\Group;
use App\Models\NearbyNeighborhood;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use App\Models\GroupUser;
use App\Models\GroupChat;
use App\Models\GroupFavourite;
use App\Traits\NotificationTrait;
use App\Models\PostReport;
use App\Exports\GroupExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class GroupController extends Controller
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

    private function convertModelNullsToEmpty($data)
    {
        if ($data instanceof Collection) {
            return $data->map(fn($item) => $this->convertModelNullsToEmpty($item));
        }

        if ($data instanceof Model) {
            // Convert nulls in model attributes
            foreach ($data->getAttributes() as $key => $value) {
                if (is_null($value)) {
                    $data->setAttribute($key, '');
                }
            }

            // Also handle loaded relationships
            foreach ($data->getRelations() as $relation => $relatedData) {
                $data->setRelation($relation, $this->convertModelNullsToEmpty($relatedData));
            }

            return $data;
        }

        if (is_array($data)) {
            return collect($data)->mapWithKeys(function ($item, $key) {
                if (is_null($item)) {
                    return [$key => ''];
                }

                return [$key => $this->convertModelNullsToEmpty($item)];
            })->toArray();
        }

        return $data;
    }


    public function store(Request $request)
    {
        $id = $request->input('id'); // optional for update
        // \Log::info('✅ CheckUserVerified middleware  group triggered');
        $validators = Validator::make($request->all(), [
            'id' => 'nullable|exists:groups,id',
            'name' => 'required|string|max:255',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp',
            'description' => 'required|string',
            'join_type' => 'required|in:public,private',
        ]);

        // return response()->json([
        //         'status' => false,
        //         'code' => 400,
        //         'message' => 'you have error in your code abdul',
        //     ], 400);


        if ($validators->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validators->errors()->first(),
            ], 400);
        }

        $user = Auth::user();
        $data = $validators->validated();

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('group_images', 'public');
            $data['image'] = $imagePath;
        }

        $data['user_id'] = $user->id;
        $data['neighborhood_id'] = $user->neighborhood_id;

        if ($id) {
            // 🔁 Update group
            $group = Group::find($id);

            if (!$group) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'Group not found',
                ], 404);
            }

            if ($group->user_id !== $user->id) {
                return response()->json([
                    'status' => false,
                    'code' => 403,
                    'error' => 'Unauthorized access to update this group',
                ], 403);
            }

            $grouptype = $group->join_type;

            if ($request->input('join_type') === 'public') {

                // Fetch all pending members of this group
                $pendingMembers = $group->members()
                    ->where('status', 'pending')
                    ->get();

                // dd($pendingMembers);

                // Approve all pending members
                foreach ($pendingMembers as $member) {
                    $member->update(['status' => 'approved']);
                }
            }






            // delete old image if new image uploaded
            if (isset($data['image']) && $group->image) {
                \Storage::disk('public')->delete($group->image);
            }

            $group->update($data);

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Group Updated Successfully',
            ], 200);
        } else {
            // 🆕 Create group
            $created = Group::create($data);

            $joinAdmin = GroupUser::create([
                'group_id' => $created->id,
                'user_id' => $user->id,
                'role' => 'Admin',
            ]);

            if ($created && $joinAdmin) {
                $this->createAreaBasedNotifications($created, 'Group created in $neighborhood');

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Group Created Successfully',
                ], 200);
            } else {
                return response()->json([
                    'status' => false,
                    'code' => 500,
                    'error' => 'Error in Creating Group',
                ], 500);
            }
        }
    }


    public function Group_Member_Remove_Admin(Request $request)
    {
        $request->validate([
            'group_id' => 'required|integer',
            'member_id' => 'required|integer',
        ]);

        $authUser = Auth::user();
        $group_id = $request->input('group_id');
        $member_id = $request->input('member_id');

        // Check if group exists
        $group = Group::find($group_id);
        if (!$group) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Group not found',
            ], 404);
        }

        // Check if the auth user is Admin of the group
        $isAdmin = GroupUser::where('group_id', $group_id)
            ->where('user_id', $authUser->id)
            ->where('role', 'Admin')
            ->first();

        if (!$isAdmin) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'error' => 'Only group admins can remove members',
            ], 403);
        }

        // Check if the member exists in group
        $member = GroupUser::where('group_id', $group_id)
            ->where('user_id', $member_id)
            ->first();

        if (!$member) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Member not found in this group',
            ], 404);
        }

        // Prevent admin from removing themselves (optional safety)
        if ($member_id == $authUser->id) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => 'You cannot remove yourself from the group as admin',
            ], 400);
        }
        if ($member) {
            $this->createAreaBasedNotifications($member, 'Removed from group');
        }

        // Remove member
        $member->delete();



        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Member removed successfully',
        ], 200);
    }

    public function getGroupById(Request $request)
    {
        $user = Auth::user();
        $userId = $user->id;
        $groupId = $request->input('id');

        $group = Group::with(['creator', 'neighborhood', 'members']) // preload
            ->where('id', $groupId)
            ->first();

        if (!$group) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Group not found or unauthorized'
            ], 404);
        }

        $host = request()->getSchemeAndHttpHost();

        // Format single group like in fetch()
        $media = $group->image ? $host . '/storage/' . ltrim($group->image, '/') : null;
        $creatorName = $group->creator ? $group->creator->name ?: $group->creator->first_name . ' ' . $group->creator->last_name : null;
        $creatorPic = $group->creator && $group->creator->userpic ? $host . '/storage/' . ltrim($group->creator->userpic, '/') : null;
        $groupType = $group->join_type === 'private' ? 'Private' : 'Public';
        $createdOn = datetime_to_elapsed($group->created_at);

        $isFavourite = GroupFavourite::where('user_id', $userId)
            ->where('group_id', $group->id)
            ->exists();

        // $joinStatus = $group->members->where('user_id', $userId)->first();
        $joinStatus = $group->members->where('user_id', $userId)->first();

        $joinStatusLabel = $group->user_id == $userId ? 'owner' : (
            $joinStatus
            ? (
                $joinStatus->status === 'pending'
                ? 'pending'
                : ($joinStatus->status === 'rejected' ? 'join' : 'joined')
            )
            : 'join'
        );

        if ($joinStatusLabel == 'joined' || $joinStatusLabel == 'owner') {
            $memjoinstatus = true;
        } else {
            $memjoinstatus = false;
        }


        $pendingRequestCount = $group->members->where('status', 'pending')->count();
        $memberCount = $group->members->where('status', 'approved')->count();

        $formattedGroup = [
            'type' => 'Group',
            'groupid' => $group->id,
            'createdby' => $group->user_id,
            'username' => $creatorName,
            'userpic' => $creatorPic,
            'created_on' => $createdOn,
            'neighborhood' => $group->neighborhood ? $group->neighborhood->name : null,
            'group_name' => $group->name,
            'group_description' => $group->description,
            'group_image' => $media,
            'group_type' => $groupType,
            'memJoinStatus' => $memjoinstatus,
            'group_status' => $group->status,
            'favouritstatus' => $isFavourite,
            'getjoin' => $joinStatusLabel,
            'pendingRequestCount' => (string) $pendingRequestCount,
            'membercount' => $memberCount,
        ];

        $r_data = [
            'status' => true,
            'code' => 200,
            'message' => 'Group fetched successfully',
            'data' => $formattedGroup
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => self::encryptdata($r_data)
        ], 200);
    }



    public function fetch(Request $request)
    {
        $validators = Validator::make($request->all(), [
            'type' => 'required|in:user,neighbourhood,other',
            'neighbr_id' => 'nullable',
            'other_user_id' => 'nullable',
        ]);

        $host = request()->getSchemeAndHttpHost();

        if ($validators->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validators->errors(),
            ], 400);
        }
        $other_user_id = $request->input('other_user_id');
        $user = Auth::user();
        $id = $user->id;
        $n_id = $user->neighborhood_id;

        $perPage = 20;
        $page = $request->get('page', 1);
        $type = $request->input('type');

        if ($type == 'user') {
            $query = Group::where('user_id', $id)
                ->orderBy('updated_at', 'desc');
            $groups = $query->paginate($perPage, ['*'], 'page', $page);
        } elseif ($type == 'other') {
            $o_exists = User::find($other_user_id);
            if (!$o_exists) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'User Not Exist',
                ], 404);
            }
            $query = Group::where('user_id', $other_user_id)
                ->orderBy('updated_at', 'desc');
            $groups = $query->paginate($perPage, ['*'], 'page', $page);
        } elseif ($type == 'neighbourhood') {
            $n_ids = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();
            $n_ids[] = $n_id;
            $reported = PostReport::where('admin_status', 1)->get();
            $reportedGroupIds = $reported->whereNotNull('group_id')->pluck('group_id')->toArray();
            if ($request->filled('neighbr_id')) {

                $query = Group::where('neighborhood_id', $request->neighbr_id)->whereNotIn('id', $reportedGroupIds)
                    ->orderBy('updated_at', 'desc');;
            } else {
                $query = Group::whereIn('neighborhood_id', $n_ids)
                    ->whereNotIn('id', $reportedGroupIds)
                    ->orderBy('updated_at', 'desc');
            }
            $groups = $query->paginate($perPage, ['*'], 'page', $page);
        }


        $formattedGroups = $groups->map(function ($group) use ($host, $id) {
            $media = $group->image ? $host . '/storage/' . ltrim($group->image, '/') : null;


            $creatorName = $group->creator ?  $group->creator->name  ?: $group->creator->first_name . ' ' . $group->creator->last_name : null;
            $creatorPic = $group->creator && $group->creator->userpic ? $host . '/storage/' . ltrim($group->creator->userpic, '/') : null;


            $groupType = $group->join_type === 'private' ? 'Private' : 'Public';


            $createdOn = datetime_to_elapsed($group->created_at);


            $isFavourite = GroupFavourite::where('user_id', $id)
                ->where('group_id', $group->id)
                ->exists();


            // $joinStatus = $group->members->where('user_id', $id)->first();
            // $joinStatusLabel = $joinStatus ? ($joinStatus->status === 'pending' ? 'pending' : 'joined') : 'not_joined';

            $joinStatus = $group->members->where('user_id', $id)->first();

            $joinStatusLabel = $group->user_id == $id ? 'owner' : (
                $joinStatus
                ? (
                    $joinStatus->status === 'pending'
                    ? 'pending'
                    : ($joinStatus->status === 'rejected' ? 'join' : 'joined')
                )
                : 'join'
            );



            $pendingRequestCount = $group->members->where('status', 'pending')->count();


            $memberCount = $group->members->where('status', 'approved')->count();

            return [
                'type' => 'Group',
                'groupid' => $group->id,
                'userid' => $group->user_id,
                'username' => $creatorName,
                'userpic' => $creatorPic,
                'created_on' => $createdOn,
                'neighborhood' => $group->neighborhood ? $group->neighborhood->name : null,
                'group_name' => $group->name,
                'group_description' => $group->description,
                'group_image' => $media,
                'group_type' => $groupType,
                'group_status' => $group->status,
                'favouritstatus' => $isFavourite,
                'getjoin' => $joinStatusLabel,
                'pendingRequestCount' => (string) $pendingRequestCount,
                'membercount' => $memberCount,
            ];
        });


        // return response()->json($formattedGroups);
        $r_data = [
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => [
                'group_count' => $groups->total(),
                'current_page' => $groups->currentPage(),
                'last_page' => $groups->lastPage(),
                'per_page' => $groups->perPage(),
                'total' => $groups->total(),
                'verified_status' => $user->verified,
                'groups' => $formattedGroups,

            ]
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => self::encryptdata($r_data)
        ], 200);
    }




    public function edit(Request $request)
    {
        $validators = Validator::make($request->all(), [
            'group_id' => 'required',
            'name' => 'nullable|string',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp',
            'description' => 'nullable|string',
            'join_type' => 'nullable|in:public,private',
        ]);

        if ($validators->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validators->errors()->first(),
            ], 400);
        }

        $user = Auth::user();
        $group_id = $request->input('group_id');

        $group = Group::find($group_id);

        if (!$group) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => "Group Not Found",
            ], 404);
        }

        if ($group->user_id !== $user->id) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'message' => "Unauthorized: Only group admin can edit the group",
            ], 403);
        }

        // Handle new image
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('group_images', 'public');
        } else {
            $imagePath = $group->image;
        }

        // Update fields
        $group->name = $request->input('name') ?? $group->name;
        $group->image = $imagePath;
        $group->description = $request->input('description') ?? $group->description;
        $group->join_type = $request->input('join_type') ?? $group->join_type;

        $group->save();

        // Add full image URL for response
        if ($group->image) {
            $group->image = request()->getSchemeAndHttpHost() . '/storage/' . $group->image;
        }



        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Group updated successfully',
        ], 200);
    }


    public function delete(Request $request)
    {
        $validators = Validator::make($request->all(), [
            'group_id' => 'required',
        ]);
        $user = Auth::user();
        $id = $user->id;

        if ($validators->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validators->errors()->first(),

            ], 400);
        }

        $group_id = $request->input('group_id');
        $grp = Group::find($group_id);
        $this->createAreaBasedNotifications($grp, 'Group Deleted');
        if (!$grp) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => "Group Not Found",
            ], 404);
        }

        if ($grp->user_id != $id) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => "User is not the admin of the group",

            ], 404);
        }

        // GroupChat::where('group_id', $grp->id)->delete();
        // GroupUser::where('group_id', $grp->id)->delete(); 

        $data = $grp->delete();
        if ($data) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Group Deleted Succesfully',
            ], 200);
        }
    }


    public function JoinGroup(Request $request)
    {
        $request->validate([
            'group_id' => 'required|integer',
        ]);

        $group_id = $request->input('group_id');
        $group = Group::find($group_id);

        if (!$group) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => "Group Not Found",
            ], 404);
        }

        $user = Auth::user();
        $user_id = $user->id;

        $alreadyJoined = GroupUser::where('group_id', $group->id)
            ->where('user_id', $user_id)
            ->first();

        if ($alreadyJoined) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => 'User has already joined the group',
            ], 400);
        }

        $status = $group->join_type === 'public' ? 'approved' : 'pending';

        $store = GroupUser::create([
            'group_id' => $group->id,
            'user_id' => $user_id,
            'role' => 'Member',
            'status' => $status,
        ]);

        if ($group->join_type === 'private') {
            $this->createAreaBasedNotifications($store, 'Group joining request');
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Join request sent for private group. Waiting for admin approval.',
            ], 200);
        } else {
            $this->createAreaBasedNotifications($store, 'Group Joined');
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'User joined public group successfully.',
            ], 200);
        }
    }

    public function GroupExit(Request $request)
    {
        $request->validate([
            'group_id' => 'required|integer',
        ]);

        $group_id = $request->input('group_id');
        $group = Group::find($group_id);

        if (!$group) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => "Group Not Found",
            ], 404);
        }

        $user = Auth::user();
        $user_id = $user->id;

        $data = GroupUser::where('group_id', $group_id)
            ->where('user_id', $user_id)
            ->first();

        if (!$data) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => "User is not the member of the Group",
            ], 404);
        } else {
            $instance = $data; // Model instance save karo pehle
            $data->delete();   // Fir delete karo
            $this->createAreaBasedNotifications($instance, '$user_name has left the group $group_name');


            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => "User succesfully exited from the group",
            ], 200);
        }
    }


    public function approveJoinRequest(Request $request)
    {
        $request->validate([
            'group_id' => 'required',
            'member_id' => 'required',
        ]);

        $group = Group::find($request->input('group_id'));

        if (!$group) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Group not found',
            ], 404);
        }

        // Ensure only the group admin can approve
        if (Auth::id() !== $group->user_id) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'error' => 'Only group admin can approve join requests',
            ], 403);
        }

        $groupUser = GroupUser::where('group_id', $group->id)
            ->where('user_id', $request->input('member_id'))
            ->first();

        if (!$groupUser) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Join request not found for this user',
            ], 404);
        }

        if ($groupUser->status === 'approved') {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => 'User already approved',
            ], 400);
        }

        $groupUser->status = 'approved';
        $groupUser->save();
        $this->createAreaBasedNotifications($groupUser, 'Group joining request - Approved');
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'User approved successfully',
        ], 200);
    }

    public function fetchmember(Request $request)
    {
        $request->validate([
            'group_id' => 'required'
        ]);

        $group_id = $request->input('group_id');

        $group = Group::find($group_id);
        if (!$group) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => "Group Not Found",
            ], 404);
        }


        $authUserId = Auth::id();

        $groupUsers = GroupUser::with(['user.Neighborhood'])
            ->where('group_id', $group_id)
            ->whereNotIn('role', ['Admin'])
            ->get();

        $members = [];
        foreach ($groupUsers as $data) {
            $user = $data->user;

            // Determine join status label for each user
            // if ($group->user_id == $user->id) {
            //     $joinStatusLabel = 'owner';
            // } elseif ($data->status === 'pending') {
            //     $joinStatusLabel = 'pending';
            // } elseif ($data->status === 'approved') {
            //     $joinStatusLabel = 'joined';
            // } else {
            //     $joinStatusLabel = 'join'; // fallback
            // }

            if ($data->status === 'approved') {
                $joinStatusLabel = true;
            } else {
                $joinStatusLabel = false;
            }

            $members[] = [
                'group_id' => $data->group_id,
                'user_id' => $data->user_id,
                'role' => $data->role,
                'full_name' => $user->name ?: $user->first_name . ' ' . $user->last_name,
                'profile_pic' => $user->userpic ? asset('storage/' . $user->userpic) : null,
                'neighbourhood' => $user->Neighborhood->name ?? null,
                'join_status_label' => $joinStatusLabel,
            ];
        }

        $enc = [
            'status' => true,
            'code' => 200,
            'message' => 'Fetched group members successfully',
            'data' => $members
        ];

        $enc = self::encryptdata($enc);

        return response()->json(
            [
                'status' => true,
                'code' => 200,
                'message' => 'Success',
                'data' => $enc
            ],
            200
        );
    }

    public function StoreChat(Request $request)
    {
        $validators = Validator::make($request->all(), [
            'group_id' => 'required',
            'message' => 'required|string'
        ]);
        if ($validators->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),

            ], 400);
        }
        $group_id = $request->input('group_id');
        $grp = Group::find($group_id);
        if (!$grp) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => "Group Not Found",

            ], 404);
        }
        $user = Auth::user();
        $id = $user->id;
        $member = GroupUser::where('user_id', $id)
            ->where('group_id', $group_id)
            ->first();

        if (!$member) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => "User is Not the Member of that Group"
            ], 404);
        }

        $message = $request->input('message');

        $store = GroupChat::create([
            'group_id' => $group_id,
            'user_id' => $id,
            'message' => $message,
        ]);

        $this->createAreaBasedNotifications($store, 'Group Chat');

        if ($store) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => "Group Chat Stored"
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => "Error Chat Not Store",

            ], 404);
        }
    }

    public function FetchChat(Request $request)
    {
        $validators = Validator::make($request->all(), [
            'group_id' => 'required',
        ]);
        $user = Auth::user();
        $id = $user->id;

        if ($validators->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validators->errors()->first(),

            ], 400);
        }

        $group_id = $request->input('group_id');
        $grp = Group::find($group_id);
        if (!$grp) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => "Group Not Found",

            ], 404);
        }
        $datas = GroupChat::with('user')->where('group_id', $group_id)->get();

        // if ($datas->isEmpty()) {
        //     return response()->json([
        //         'status' => false,
        //         'code' => 204, // No Content
        //         'error' => 'No chats found for this group',

        //     ], 204);
        // }


        // dd($datas);
        $chats = [];
        foreach ($datas as $data) {
            $chats[] = [
                'id' => $data->id,
                'group_id' => $group_id,
                'user_id' => $data->user_id,
                'Name' => $data->user->name ?: $data->user->first_name . ' ' . $data->user->last_name,
                'message' => $data->message,
                'type' => $data->user_id == $id ? 'sender' : 'receiver',
                'profile_pic' => $data->user->userpic ? asset('storage/' . $data->user->userpic) : null,
                'neighbourhood' => $data->user->Neighborhood->name,
                'created_at' => datetime_to_elapsed($data->created_at),
            ];
        }
        $enc = [
            'status' => true,
            'code' => 200,
            'message' => 'Group chats fetched successfully',
            'data' => $chats,
        ];

        $enc = self::encryptdata($enc);
        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Success',
            'data' => $enc
        ], 200);
    }

    public function ChatEdit(Request $request)
    {
        $validators = Validator::make($request->all(), [
            'chat_id' => 'required',
            'type' => 'required|in:edit,delete',
            'message' => 'nullable|string'
        ]);

        $user = Auth::user();

        $id = $user->id;
        $chat_id = $request->input('chat_id');
        $type = $request->input('type');

        if ($validators->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validators->errors()->first(),

            ], 400);
        }

        $chat = GroupChat::where('id', $chat_id)->where('user_id', $id)->first();

        if (!$chat) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'Chat not found',

            ], 404);
        }

        if ($chat->user_id != $id) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'error' => 'Chat does not belong to the user',

            ], 403);
        }

        $time = Carbon::parse($chat->created_at);

        if (now()->lessThanOrEqualTo($time->addMinutes(15))) {
            if ($type === 'edit') {
                $chat->message = $request->input('message');
                $chat->save();

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Chat message updated successfully',
                ], 200);
            } elseif ($type === 'delete') {
                $chat->delete();

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Chat message deleted successfully',
                ], 200);
            }
        } else {
            return response()->json([
                'status' => false,
                'code' => 403,
                'error' => 'You can only edit or delete the message within 15 minutes of creation',

            ], 403);
        }
    }


    public function GroupsIndex(Request $request)
    {

        $query = $request->input('query');

        $groups = Group::with([
            'creator',
            'neighborhood',
            'members.user'
        ])
            ->when($query, function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    // Group Name
                    $sub->where('groups.name', 'LIKE', '%' . $query . '%')

                        // Group ID (agar number hai to match kare)
                        ->orWhere(function ($qq) use ($query) {
                            if (is_numeric($query)) {
                                $qq->where('groups.id', $query);
                            }
                        })

                        // Join Type
                        ->orWhere('groups.join_type', 'LIKE', '%' . $query . '%')

                        // Creator Name
                        ->orWhereHas('creator', function ($uq) use ($query) {
                            $uq->where('first_name', 'LIKE', '%' . $query . '%')
                                ->orWhere('last_name', 'LIKE', '%' . $query . '%');
                        })

                        // Neighborhood Name
                        ->orWhereHas('neighborhood', function ($nq) use ($query) {
                            $nq->where('name', 'LIKE', '%' . $query . '%');
                        })

                        // Member Name
                        ->orWhereHas('members.user', function ($mq) use ($query) {
                            $mq->where('first_name', 'LIKE', '%' . $query . '%')
                                ->orWhere('last_name', 'LIKE', '%' . $query . '%');
                        });
                });
            })
            ->latest()

            ->paginate(20);


        if ($request->ajax()) {
            return view('admin.partials.group-list-table', compact('groups'))->render();
        }
        return view('admin.Groups.index', compact('groups'));
    }

    public function exportExcel()
    {
        $group = Group::with([
            'creator',
            'neighborhood',
            'members.user'
        ])->orderBy('id', 'desc')
            ->get();

        return Excel::download(new GroupExport($group), 'groups_list.xlsx');
    }

    public function exportPDF()
    {
        $groups = Group::with([
            'creator',
            'neighborhood',
            'members.user'
        ])->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.Groups.pdf', compact('groups'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('group_list.pdf');
    }

    public function GroupView($id)
    {
        // Eager load relations: creator, neighborhood, members, and chats
        $group = Group::with([
            'creator',          // Group creator
            'neighborhood',     // Neighborhood related to the group
            'members.user',     // Members of the group and their details
            'chats.user'        // Group chats with users
        ])->findOrFail($id);
        return view('admin.Groups.view', compact('group'));
    }

    public function GroupStatus(Request $request)
    {
        // Validate the request data
        $request->validate([
            'id' => 'required|exists:groups,id',
            'remarks' => 'required_if:action,await|string|max:255', // Ensure remarks are only required for deactivation
        ]);
        $group = Group::findOrFail($request->id);
        // Handle the action to toggle status
        if ($request->action == 'approve') {
            $group->status = 1; // Activate the group
            $group->remarks = null; // Clear remarks if activating
        } elseif ($request->action == 'await') {
            $group->status = 0; // Deactivate the group
            $group->remarks = $request->remarks; // Store remarks if deactivating
        }

        // Update the group status and remarks
        $group->updated_by = auth()->id(); // Log the user who made the update
        $group->save();

        return redirect()->route('group.view', $group->id)
            ->with('success', 'Group status updated successfully');
    }




    public function group_favorite_toggele(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'g_id' => 'required|exists:groups,id',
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
        $groupId = $request->input('g_id');

        // Prevent duplicate entries
        $alreadyExists = GroupFavourite::where('group_id', $groupId)
            ->where('user_id', $user->id)
            ->exists();

        if (!$alreadyExists) {
            GroupFavourite::create([
                'group_id' => $groupId,
                'user_id' => $user->id
            ]);
            return response()->json([
                'status' => true,
                'code' => 200,
                'group_auth_fav' => true,
                'message' => 'Group added to favorites'
            ], 200);
        } else {

            $fav_del = GroupFavourite::where('group_id', $groupId)
                ->where('user_id', $user->id)
                ->first();

            $fav_del->delete();
            return response()->json([
                'status' => true,
                'code' => 200,
                'group_auth_fav' => false,
                'message' => 'Group removed from favorites'
            ], 200);
        }
    }

    public function group_favorite_fetch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'group_id' => 'required|exists:groups,id',
        ]);

        $host = request()->getSchemeAndHttpHost();

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $user = Auth::user();
        $group_id = $request->input('group_id');

        $favorites = GroupFavourite::where('group_id', $group_id)
            ->where('user_id', $user->id)
            ->with(['group.creator.neighborhood', 'user.neighborhood'])
            ->get();

        $datas = [];

        foreach ($favorites as $fav) {
            $group = $fav->group;

            $datas = [
                'Favorite' => [
                    'id' => $fav->id,
                    'group_id' => $fav->group_id,
                    'user_id' => $fav->user_id,
                    'created_at' => datetime_to_elapsed($fav->created_at),
                    'updated_at' => datetime_to_elapsed($fav->updated_at),
                ],
                'group' => [
                    'group_name' => $group->name,
                    'created_at' => datetime_to_elapsed($group->created_at),
                ],
                'user' => [
                    'user_id' => $fav->user->id,
                    'full_name' => $fav->user->name ?: $fav->user->first_name . ' ' . $fav->user->last_name,
                    'userpic' => $fav->user->userpic ? $host . '/storage/' . ltrim($fav->user->userpic, '/') : null,
                    'neighborhood_name' => optional($fav->user->neighborhood)->name,
                ],
            ];
        }

        $response = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $datas,
        ];

        $enc_data = self::encryptdata($response);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => $enc_data,
        ], 200);
    }
}
