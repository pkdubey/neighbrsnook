<?php

namespace App\Http\Controllers;

use App\Services\MailService;
use App\Services\PushNotiService;
use App\Services\InAppNotiService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Event;
use App\Models\EventComment;
use App\Models\EventImage;
use App\Models\EventJoin;
use App\Models\EventLike;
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
use App\Traits\NotificationTrait;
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
use App\Models\EventFavourite;
use App\Models\PostReport;
use Carbon\Carbon;
use App\Models\EventAttendance;
use App\Models\AppLimit;
use App\Traits\EmailNotificationTrait;
use App\Exports\EventExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Group;
use App\Models\GroupUser;
use App\Models\NearbyNeighborhood;
use Illuminate\Pagination\LengthAwarePaginator;
class EventController extends Controller
{
    use NotificationTrait, EmailNotificationTrait;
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
    public function store(Request $request)
    {
        $id = $request->input('id'); // id optional for update

        $validators = Validator::make($request->all(), [
            'id' => 'nullable|exists:events,id',
            'title' => 'required|string|max:555',
            'event_date' => 'required|date',
            'event_end_date' => 'required|date|after_or_equal:event_date',
            'event_start_time' => 'required|date_format:H:i',
            'event_end_time' => 'required|date_format:H:i',
            'cover_image' => 'nullable|file|mimes:jpg,jpeg,png,webp',
            'event_detail' => 'nullable|string',
            'address_line_one' => 'nullable|string|max:255',
            'address_line_two' => 'nullable|string|max:255',
            'is_private' => 'nullable|boolean',
            'selected_members' => 'nullable|array',
            'selected_members.*' => 'exists:users,id',
            'selected_groups' => 'nullable|array',
            'selected_groups.*' => 'exists:groups,id',
        ]);

        if ($validators->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validators->errors()->first(),
            ], 400);
        }

        $data = $validators->validated();

        $user = Auth::user();
        $data['user_id'] = $user->id;
        $data['neighborhood_id'] = $user->neighborhood_id;

        if ($request->hasFile('cover_image')) {
            $imagePath = $request->file('cover_image')->store('event_images', 'public');
            $data['cover_image'] = $imagePath;
        }

        // Remove selected_members and selected_groups from data before saving event
        $selectedMembers = $data['selected_members'] ?? [];
        $selectedGroups = $data['selected_groups'] ?? [];
        unset($data['selected_members'], $data['selected_groups']);

        if ($id) {
            $event = Event::find($id);

            if (!$event) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'Event not found',
                ], 404);
            }

            if ($event->user_id !== $user->id) {
                return response()->json([
                    'status' => false,
                    'code' => 403,
                    'error' => 'Unauthorized access to update this event',
                ], 403);
            }


            if (isset($data['cover_image']) && $event->cover_image) {
                \Storage::disk('public')->delete($event->cover_image);
            }

            $event->update($data);

            // Handle private event invitations for update
            if ($event->is_private == 1) {
                $this->handlePrivateEventInvitations($event, $selectedMembers, $selectedGroups, $user->id);
            }

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Event Updated Successfully',
            ], 200);
        } else {
            $event = Event::create($data);
            if ($event) {
                $this->createAreaBasedNotifications($event, 'Event created in $neighborhood');
                
                // Add event creator to EventJoin
                $event_joine = EventJoin::create([
                    'event_id' => $event->id,
                    'user_id' => $user->id,
                ]);
                EventAttendance::Create(
                    ['event_join_id' => $event_joine->id],
                    ['is_attended' => 1]
                );

                // Handle private event invitations
                if ($event->is_private == 1) {
                    $this->handlePrivateEventInvitations($event, $selectedMembers, $selectedGroups, $user->id);
                }

                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Event Created Successfully',
                ], 200);
            } else {
                return response()->json([
                    'status' => false,
                    'code' => 500,
                    'error' => 'Error in Creating Event',
                ], 500);
            }
        }
    }

    public function update(Request $request)
    {
        $validators = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'event_date' => 'sometimes|required|date',
            'event_end_date' => 'sometimes|required|date|after_or_equal:event_date',
            'event_start_time' => 'sometimes|required|date_format:H:i',
            'event_end_time' => 'sometimes|required|date_format:H:i|after:event_start_time',
            'cover_image' => 'nullable|file|mimes:jpg,jpeg,png,webp',
            'event_detail' => 'nullable|string',
            'address_line_one' => 'nullable|string|max:255',
            'address_line_two' => 'nullable|string|max:255',
            'is_private' => 'nullable|boolean',
            'selected_members' => 'nullable|array',
            'selected_members.*' => 'exists:users,id',
            'selected_groups' => 'nullable|array',
            'selected_groups.*' => 'exists:groups,id',
        ]);

        $id = $request->input('id');

        if (!$id) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Event ID is required'
            ], 422);
        }

        $event = Event::find($id);
        $user = Auth::user();

        if (!$event || $event->user_id !== $user->id) {
            return response()->json([
                'status' => false,
                'code' => 403,
                'message' => 'Unauthorized or Event not found'
            ], 403);
        }
        if ($validators->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validators->errors()
            ], 400);
        }

        $data = $validators->validated();

        // Extract selected members and groups
        $selectedMembers = $data['selected_members'] ?? [];
        $selectedGroups = $data['selected_groups'] ?? [];
        unset($data['selected_members'], $data['selected_groups']);

        if ($request->hasFile('cover_image')) {
            $imagePath = $request->file('cover_image')->store('event_images', 'public');
            $data['cover_image'] = $imagePath;
        }

        $event->update($data);

        // Handle private event invitations for update
        if ($event->is_private == 1) {
            $this->handlePrivateEventInvitations($event, $selectedMembers, $selectedGroups, $user->id);
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Event updated successfully'
        ], 200);
    }

    public function fetch(Request $request)
    {
        $validators = Validator::make($request->all(), [
            'type' => 'required|in:user,neighbourhood,other',
            'neighbr_id' => 'nullable',
            'other_user_id' => 'nullable',
            'event_type' => 'nullable|in:past,current,future',
        ]);

        if($validators->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validators->errors()
            ], 400);
        }

        $user = Auth::user();
        $id = $user->id;
        $n_id = $user->neighborhood_id;
        $type = $request->input('type');
        $other_user_id = $request->input('other_user_id');
        $perPage = 20;
        $page = $request->get('page', 1);

        $query = Event::with([
            'Neighborhood:id,name',
            'User:id,name,first_name,last_name,email,phone_no,userpic',
            'Joins',
            'Likes',
            'Comments.User:id,name,first_name,last_name,userpic',
            'Images'
        ]);

        // Filter private events - only show if auth user is invited or is the creator
        $query->where(function($q) use ($id) {
            $q->where('is_private', 0) // Public events
              ->orWhere('user_id', $id) // Events created by auth user
              ->orWhereHas('Joins', function($joinQuery) use ($id) {
                  $joinQuery->where('user_id', $id); // Private events where auth user is invited
              });
        });

        if ($type === 'user') {
            $query->where('user_id', $id);
            $neighborhood_name = $user->Neighborhood?->name;
        } elseif ($type == 'other') {
            $o_exists = User::find($other_user_id);
            if (!$o_exists) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'User Not Exist',
                ], 404);
            }
            $query->where('user_id', $other_user_id);
            $neighborhood_name =  optional($user->Neighborhood)->name;
        } else if ($type === 'neighbourhood') {
            $reported = PostReport::where('admin_status', 1)->get();
            $reportedEventIds = $reported->whereNotNull('event_id')->pluck('event_id')->toArray();
            $neighborhood_name =  optional($user->Neighborhood)->name;
            if ($request->filled('neighbr_id')) {
                $query->where('neighborhood_id', $request->neighbr_id);

                $neighborhood = Neighborhood::find($request->neighbr_id);
                $neighborhood_name = $neighborhood?->name;
            } else {

                $n_ids = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();
                $n_ids[] = $n_id;
                $query->whereIn('neighborhood_id', $n_ids);
                $neighborhood_name =  optional($user->Neighborhood)->name;
            }


            $query->whereNotIn('id', $reportedEventIds);
        }
        $query->orderBy('created_at', 'desc');

        // --- Clone query for counting ---
        $countQuery = clone $query;

        // Fetch all events for counting
        $allEvents = $countQuery->get();

        // Split into past, current, future
        $eventPast = [];
        $eventCurrent = [];
        $eventFuture = [];

        $now = Carbon::now()->startOfDay();

        foreach ($allEvents as $event) {
            $eventStart = Carbon::parse($event->event_date);
            $eventEnd = Carbon::parse($event->event_end_date);

            if ($now->gt($eventEnd)) {
                $eventPast[] = $event;
            } elseif ($now->lt($eventStart)) {
                $eventFuture[] = $event;
            } else {
                $eventCurrent[] = $event;
            }
        }

        //    dd(count($eventCurrent), $eventCurrent);

        // Counts
        $eventcount_past_c = count($eventPast);
        $eventcount_current_c = count($eventCurrent);
        $eventcount_future_c = count($eventFuture);

        $events = $query->paginate($perPage, ['*'], 'page', $page);

        $host = request()->getSchemeAndHttpHost(); // Get base URL

        $mappedEvents = $events->getCollection()->transform(function ($event) use ($id, $host, $user) {
            $now = now(); // current date + time
            $willeventstart = $event->event_date > $now->toDateString();
            $iseventrunning = ($event->event_date == $now->toDateString())
                && ($event->event_start_time <= $now->toTimeString())
                && ($event->event_end_time >= $now->toTimeString());


            return [
                'id' => $event->id,
                'title' => $event->title,
                'event_start_date' => $event->event_date,
                'event_end_date' => $event->event_end_date,
                'event_start_date' => \Carbon\Carbon::parse($event->event_date)->format('d-m-Y'),
                'event_end_date'   => \Carbon\Carbon::parse($event->event_end_date)->format('d-m-Y'),

                'cover_image' => $event->cover_image ? $host . '/storage/' . ltrim($event->cover_image, '/') : null,
                'event_detail' => $event->event_detail,
                'address_line_one' => $event->address_line_one,
                'address_line_two' => $event->address_line_two,
                'neighborhood_name' => optional($event->Neighborhood)->name,
                'user_id' => $event->User->id,
                'user_name' => $event->User->name ?: $event->User->first_name . ' ' . $event->User->last_name ?? '',
                'status' => $event->status,
                'is_private' => $event->is_private ?? 0,
                'auth_faviouraite' => $event->favourites()->where('user_id', $user->id)->exists(),
                'willeventstart' => $willeventstart,
                'iseventrunning' =>  $iseventrunning

            ];
        });


        $events->setCollection(self::convertModelNullsToEmpty($mappedEvents));

        // Split into past, current, future based on date/time
        $eventPast = [];
        $eventCurrent = [];
        $eventFuture = [];

        $now = Carbon::now()->startOfDay(); // or ->toDateString() if strict date

        $startdate = [];


        foreach ($mappedEvents as $event) {
            $eventStart = Carbon::parse($event['event_start_date']);
            $eventEnd = Carbon::parse($event['event_end_date']);
            $startdate[] = $eventStart;
            // If event has already ended
            if ($now->gt($eventEnd)) {
                $eventPast[] = $event;
            }
            // If event has not started yet
            elseif ($now->lt($eventStart)) {
                $eventFuture[] = $event;
            }
            // If event is ongoing (now between start and end, inclusive)
            else {
                $eventCurrent[] = $event;
            }
        }

        $eventType = $request->input('event_type'); // past, current, future

        if($eventType == 'past'){
            $req_event = $eventPast;
        }else if($eventType === 'future'){
             $req_event = $eventFuture;
        }else if($eventType === 'current') {
             $req_event = $eventCurrent;
        }

            $page = $request->get('page', 1);
            $perPage = 20;

            $offset = ($page - 1) * $perPage;

            // Slice array
            $items = array_slice($req_event, $offset, $perPage);

            // Make paginator
            $paginatedEvents = new LengthAwarePaginator(
                $items,
                count($req_event), // total items
                $perPage,
                $page,
                [
                    'path' => request()->url(),
                    'query' => request()->query(),
                ]
            );

        // dd($eventFuture);
       $responseData = [
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => [
                'verified_status' => $user->verified,
                'neighbourhood' =>  $neighborhood_name ?? "",

                // ✅ Counts same rahenge
                'eventcount_past' => $eventcount_past_c,
                'eventcount_current' => $eventcount_current_c,
                'eventcount_future' => $eventcount_future_c,

                // ✅ ONLY PAGINATED DATA
                'events' => $paginatedEvents->items(),

                // ✅ Pagination meta (IMPORTANT)
                'current_page' => $paginatedEvents->currentPage(),
                'last_page' => $paginatedEvents->lastPage(),
                'per_page' => $paginatedEvents->perPage(),
                'total' => $paginatedEvents->total(),

                // optional
                'event_type' => $eventType ?? 'all',
            ]
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => self::encryptdata($responseData),
        ], 200);
    }

    public function findById(Request $request)
    {
        try {
            $id = $request->input('id');
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'status' => false,
                    'code' => 401,
                    'message' => 'Unauthenticated'
                ], 401);
            }

            $event = Event::with([
                'Neighborhood:id,name',
                'User:id,name,first_name,last_name,email,phone_no,userpic',
                'Joins.attender',
                'Likes',
                'Comments.User:id,name,first_name,last_name,userpic',
                'Images'
            ])->find($id);

            if (!$event) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'message' => 'Event not found'
                ], 404);
            }

            $host = request()->getSchemeAndHttpHost();

            $now = Carbon::now();

            $eventrunning = false;
            $eventFuture = false;

            if ($event->event_date && $event->event_start_time && $event->event_end_date && $event->event_end_time) {
                $eventStart = Carbon::parse($event->event_date . ' ' . $event->event_start_time);
                $eventEnd   = Carbon::parse($event->event_end_date . ' ' . $event->event_end_time);

                if ($now->lt($eventStart)) {
                    $eventFuture = true;
                } elseif ($now->gte($eventStart) && $now->lte($eventEnd)) {
                    $eventrunning = true;
                }
            }

            $event_attender = [];
            $event_unattender = [];

            foreach ($event->joins as $joined) {
                // Check if user relationship exists
                if (!$joined->user || !$joined->user->neighborhood) continue;

                $userpic = null;
                if (!empty($joined->user->userpic)) {
                    $userpic = $host . '/storage/' . ltrim($joined->user->userpic, '/');
                }

                $item = [
                    'event_id' => $event->id,
                    'user_id' => $joined->user_id,
                    'neighborhood' => $joined->user->neighborhood->name ?? null,
                    'name' => $joined->user->name ?: ($joined->user->first_name ?? '') . ' ' . ($joined->user->last_name ?? ''),
                    'userpic' => $userpic,
                    'joined_status' => (bool)($joined->attender->is_attended ?? false)
                ];

                if ($joined->attender && isset($joined->attender->is_attended)) {
                    if ($joined->attender->is_attended == 1) {
                        $event_attender[] = $item;
                    } else {
                        $event_unattender[] = $item;
                    }
                }
            }

            $limit = AppLimit::find(1);
            if (!$limit) {
                return response()->json([
                    'status' => false,
                    'code' => 500,
                    'message' => 'App limits not configured'
                ], 500);
            }

            $img_limit = $limit->event_image_limit;
            // $uploaded_images = $event->Images ? count($event->Images) : 0;
            $uploaded_images = $event->Images()->where('user_id', $user->id)->count();
            $img_reamin_limit = $img_limit - $uploaded_images;

            // Get invitation members (directly invited, group_id is null)
            $invitationMembers = [];
            if ($event->is_private == 1) {
                $directInvites = EventJoin::where('event_id', $event->id)
                    ->whereNull('group_id')
                    ->with('user:id,name,first_name,last_name,userpic')
                    ->get();
                
                foreach ($directInvites as $invite) {
                    if ($invite->user) {
                        $invitationMembers[] = [
                            'user_id' => $invite->user_id,
                            'name' => $invite->user->name ?: trim(($invite->user->first_name ?? '') . ' ' . ($invite->user->last_name ?? '')),
                            'userpic' => !empty($invite->user->userpic) ? $host . '/storage/' . ltrim($invite->user->userpic, '/') : null,
                        ];
                    }
                }
            }

            // Get invitation group members (invited via groups)
            $invitationGroupMembers = [];
            if ($event->is_private == 1) {
                $groupInvites = EventJoin::where('event_id', $event->id)
                    ->whereNotNull('group_id')
                    ->with(['user:id,name,first_name,last_name,userpic', 'group:id,name,image'])
                    ->get()
                    ->groupBy('group_id');
                
                foreach ($groupInvites as $groupId => $invites) {
                    $group = $invites->first()->group;
                    if ($group) {
                        $members = [];
                        foreach ($invites as $invite) {
                            if ($invite->user) {
                                $members[] = [
                                    'user_id' => $invite->user_id,
                                    'name' => $invite->user->name ?: trim(($invite->user->first_name ?? '') . ' ' . ($invite->user->last_name ?? '')),
                                    'userpic' => !empty($invite->user->userpic) ? $host . '/storage/' . ltrim($invite->user->userpic, '/') : null,
                                ];
                            }
                        }
                        
                        $invitationGroupMembers[] = [
                            'group_id' => $groupId,
                            'group_name' => $group->name,
                            'group_image' => !empty($group->image) ? $host . '/storage/' . ltrim($group->image, '/') : null,
                            'members' => $members,
                            'total_members' => count($members),
                        ];
                    }
                }
            }

            // Handle potential null user
            $eventUser = $event->User ?? null;

            $eventData = [
                'id' => $event->id,
                'title' => $event->title,
                'userid' => $eventUser->id ?? null,
                'event_date' => \Carbon\Carbon::parse($event->event_date)->format('d-m-Y'),
                'event_end_date' => \Carbon\Carbon::parse($event->event_end_date)->format('d-m-Y'),

                'event_start_time' => $event->event_start_time ? Carbon::parse($event->event_start_time)->format('H:i') : null,
                'event_end_time'   => $event->event_end_time   ? Carbon::parse($event->event_end_time)->format('H:i') : null,
                'cover_image' => $event->cover_image ? $host . '/storage/' . ltrim($event->cover_image, '/') : null,
                'event_detail' => $event->event_detail,
                'address_line_one' => $event->address_line_one,
                'address_line_two' => $event->address_line_two,
                'neighborhood_name_date_time' => optional($event->Neighborhood)->name . ', ' . datetime_to_elapsed($event->created_at),

                'username' => $event->User->name ?: $event->User->first_name ?? '' . ' ' . $event->User->last_name ?? '',
                'userpic' => !empty($event->User->userpic) ? $host . '/storage/' . ltrim($event->User->userpic, '/') : null,
                'is_private' => $event->is_private ?? 0,

                'auth_join' => (function () use ($event, $user) {
                    // Ensure 'joins' relation exists and is a collection
                    if (!$event->relationLoaded('joins')) {
                        $event->load('joins.attender');
                    }

                    $joinRecord = $event->joins->where('user_id', $user->id)->first();

                    // If no join record exists at all, return 2
                    if (!$joinRecord) {
                        return 2;
                    }

                    // If join record exists but no attender relation, return 2
                    if (!$joinRecord->attender) {
                        return 2;
                    }

                    // Check for attendance status explicitly
                    if ($joinRecord->attender->is_attended === true) {
                        return 1;
                    } elseif ($joinRecord->attender->is_attended === false) {
                        return 0;
                    }

                    // Fallback case
                    return 2;
                })(),

                'auth_like' => $event->Likes->where('user_id', $user->id)->where('status', 1)->isNotEmpty(),

                'total_joins' => $event->Joins->count(),
                'total_likes' => $event->Likes->where('status', 1)->count(),
                'total_comments' => count($event->comments),

                'event_running' => $eventrunning,
                'event_infuture' => $eventFuture,

                'event_attender' => $event_attender,
                'event_unattender' => $event_unattender,
                'attender_count' => count($event_attender),
                'unattender_count' => count($event_unattender),
                'images' => $event->Images->map(function ($image) use ($host, $event) {
                    return [
                        'id' => $image->id,
                        'image_path' => $image->image_path ? $host . '/storage/' . ltrim($image->image_path, '/') : null,
                        'type' => $image->user_id == $event->user_id ? 'owner' : 'joinee',
                        'user_id' => $image->user_id,
                    ];
                }),
                "event_img_limit" => $limit->event_image_limit,
                "event_image_size" => $limit->event_image_size_mb,
                "event_img_remain_limit" => $img_reamin_limit,
                'invitation_members' => $invitationMembers,
                'invitation_group_members' => $invitationGroupMembers,
            ];

            // If you have encryption, handle potential failures
            try {
                $eventData = [
                    'status' => true,
                    'code' => 200,
                    'message' => 'success',
                    'data' => $eventData
                ];
                $encryptedData = self::encryptdata($eventData);
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'code' => 500,
                    'message' => 'Data encryption failed'
                ], 500);
            }

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'data' => $encryptedData
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Event findById error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Server error',
                'error' => env('APP_DEBUG') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function ToggleJoin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'flag' => 'required|in:Attend,Unattend',
            'event_id' => 'required|exists:events,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first('event_id'),
            ], 422);
        }

        $user = Auth::user();
        $eventId = $request->event_id;
        $flag = $request->flag;

        if ($flag === 'Attend') {

            $eventJoin = EventJoin::where('event_id', $eventId)
                ->where('user_id', $user->id)
                ->first();

            if ($eventJoin) {
                $alreadyAttended = EventAttendance::where('event_join_id', $eventJoin->id)
                    ->where('is_attended', 1)
                    ->exists();

                if ($alreadyAttended) {
                    return response()->json([
                        'status' => false,
                        'code' => 409,
                        'message' => 'User has already been marked as attended.',
                    ], 409);
                }
            }


            $eventJoin = $eventJoin ?? EventJoin::create([
                'event_id' => $eventId,
                'user_id' => $user->id,
            ]);


            EventAttendance::updateOrCreate(
                ['event_join_id' => $eventJoin->id],
                ['is_attended' => 1]
            );

            $this->createAreaBasedNotifications($eventJoin, 'Event Attendance');
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'User has successfully attended the event.',
            ]);
        }

        if ($flag === 'Unattend') {
            $eventJoin = EventJoin::where('event_id', $eventId)
                ->where('user_id', $user->id)
                ->first();

            if (!$eventJoin) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'message' => 'User has not attended the event yet.',
                ]);
            }

            $attendance = EventAttendance::where('event_join_id', $eventJoin->id)->first();

            if (!$attendance || !$attendance->is_attended) {
                return response()->json([
                    'status' => false,
                    'code' => 409,
                    'error' => 'User is not marked as attending.',
                ]);
            }
            $this->createAreaBasedNotifications($eventJoin, 'Event Attendance Update');

            // Mark as not attended and save
            $attendance->is_attended = 0;
            $attendance->save();

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'User has un-attended the event.',
            ]);
        }

        return response()->json([
            'status' => false,
            'code' => 400,
            'error' => 'Invalid flag provided.',
        ]);
    }





    // public function ToggleJoin(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'flag' => 'required|in:ToggleJoin,ToggleAttendence',
    //         'event_id' => 'required|exists:events,id',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 422,
    //             'message' => 'Validation failed',
    //             'error' => $validator->errors()->first()('event_id'),
    //         ], 422);
    //     }

    //     $user = Auth::user();
    //     $eventId = $request->event_id;
    //     $join_type = $request->input('flag');
    //     $existingJoin = EventJoin::where('event_id', $eventId)
    //         ->where('user_id', $user->id)
    //         ->first();


    //     if ($join_type == "ToggleJoin") {

    //         if ($existingJoin) {
    //             $this->createAreaBasedNotifications($existingJoin, templateTitle: 'Event Not Attending');
    //             $delete_e = $existingJoin->delete();

    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Unjoined from the event successfully.',
    //             ]);
    //         } else {

    //             $create_e =  EventJoin::create([
    //                 'event_id' => $eventId,
    //                 'user_id' => $user->id,
    //             ]);
    //             $this->createAreaBasedNotifications($create_e, 'Event Attendance');
    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Joined the event successfully.',
    //             ]);
    //         }
    //     } else {
    //         if ($existingJoin) {
    //             $join_id = $existingJoin->id;
    //             $alreadyattend = EventAttendance::where('event_join_id', $join_id)->first();

    //             if ($alreadyattend) {
    //                 if ($alreadyattend->is_attended == true) {
    //                     $alreadyattend->is_attended = 0;
    //                     $alreadyattend->save();
    //                     return response()->json([
    //                         'satus' => true,
    //                         'code' => 200,
    //                         'message' => 'User is now not attending the event'
    //                     ]);
    //                 } else {
    //                     $alreadyattend->is_attended = 1;
    //                     $alreadyattend->save();
    //                     return response()->json([
    //                         'satus' => true,
    //                         'code' => 200,
    //                         'message' => 'User is now re-attending the event'
    //                     ]);
    //                 }
    //             } else {
    //                 EventAttendance::create([
    //                     'event_join_id' => $join_id,
    //                     'is_attended' => 1,
    //                 ]);
    //                 return response()->json([
    //                     'satus' => true,
    //                     'code' => 200,
    //                     'message' => 'User is attending the event'
    //                 ]);
    //             }
    //         } else {
    //             return response()->json([
    //                 'status' => false,
    //                 'code' => 404,
    //                 'error' => "User Need to Joined the Event First"
    //             ]);
    //         }
    //     }
    // }
    public function ToggleLike(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation error',
                'error' => $validator->errors()->first()->first('event_id'),
            ], 422);
        }

        $userId = auth()->id(); // Or use $request->user()->id if JWT is being used
        $eventId = $request->event_id;

        $like = EventLike::where('event_id', $eventId)
            ->where('user_id', $userId)
            ->first();

        if ($like) {
            // Toggle status
            $like->status = $like->status == 1 ? 0 : 1;

            $like->save();

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => $like->status == 1 ? 'Event liked successfully' : 'Event unliked successfully',
                'data' => [
                    'event_id' => $eventId,
                    'liked' => (bool) $like->status
                ],
            ]);
        } else {
            // First time like
            $like = EventLike::create([
                'event_id' => $eventId,
                'user_id' => $userId,
                'status' => 1
            ]);

            $this->createAreaBasedNotifications($like, 'Event Likes');

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Event liked successfully',
                'data' => [
                    'event_id' => $eventId,
                    'liked' => (bool) $like->status
                ],
            ]);
        }
    }
    public function StoreComment(Request $request)
    {
        $user = Auth::user();

        $id = $user->id;
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
            'comment' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $store = [
            'event_id' => $request->input('event_id'),
            'user_id' => $id,
            'comment' => $request->input('comment'),
        ];

        $commented = EventComment::create($store);

        if ($commented) {
            $this->createAreaBasedNotifications($commented, 'Event Comments');
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Comment Stored Succesfully',
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'code' => 500,
                'error' => 'Failed to store comment',

            ], 500);
        }
    }
    public function CommentEdit(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'comment_id' => 'required|exists:event_comments,id',
            'comment' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $comment = EventComment::where('id', $request->input('comment_id'))
            ->where('user_id', $user->id)
            ->first();

        if (!$comment) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized access',
            ], 401);
        }

        $updated = $comment->update([
            'comment' => $request->input('comment'),
        ]);

        if ($updated) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Comment updated successfully',
            ]);
        }

        return response()->json([
            'status' => false,
            'code' => 500,
            'message' => 'Failed to update comment',
        ], 500);
    }
    
    public function CommentDelete(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'comment_id' => 'required|exists:event_comments,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $comment = EventComment::where('id', $request->input('comment_id'))
            ->where('user_id', $user->id)
            ->first();

        if (!$comment) {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized access',
            ], 401);
        }

        if ($comment->delete()) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Comment deleted successfully',
            ]);
        }

        return response()->json([
            'status' => false,
            'code' => 500,
            'message' => 'Failed to delete comment',
        ], 500);
    }

    public function StoreImage(Request $request)
    {
        $user = Auth::user();
        $id = $user->id;

        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
            'images'   => 'required|array|min:1',
            'images.*' => 'file|mimes:jpeg,jpg,png|max:5120', // 5MB each
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 422);
        }

        foreach ($request->file('images') as $file) {
            $path = $file->store('event_image', 'public');

            $eventImage = new EventImage();
            $eventImage->event_id = $request->event_id;
            $eventImage->user_id = $id;
            $eventImage->image_path = $path;
            $eventImage->save();
        }

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Images uploaded successfully',
        ]);
    }


    public function EditImage(Request $request)
    {
        $user = Auth::user();
        $id = $user->id;

        $validator = Validator::make($request->all(), [
            'image_id' => 'required|exists:event_images,id',
            'image' => 'required|file|mimes:jpeg,jpg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $path = null;

        if ($request->hasfile('image')) {
            $path = Store($request->file('image'), 'event_image/', 'public');
        }

        $eventImage = EventImage::where('id', $request->input('image_id'))
            ->where('user_id', $id)
            ->first();

        if (!$path) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Image file missing or failed to upload',
            ], 400);
        }


        if ($eventImage) {

            if (Storage::disk('public')->exists($eventImage->image_path)) {
                Storage::disk('public')->delete($eventImage->image_path);
            }
            $updated = $eventImage->update([
                'image_path' => $path,
            ]);
            if ($updated) {
                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Image Updated successfully',
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'code' => 500,
                    'message' => 'Failed to Update Image',
                ], 500);
            }
        } else {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized access',
            ], 401);
        }
    }
    public function DeleteImage(Request $request)
    {
        $user = Auth::user();
        $id = $user->id;

        $validator = Validator::make($request->all(), [
            'image_id' => 'required|exists:event_images,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $eventImage = EventImage::where('id', $request->input('image_id'))
            ->first();

        $event = null;
        $owner = false;

        if ($eventImage) {
            $event = Event::find($eventImage->event_id);
        }

        if ($event && $event->user_id == $id) {
            $owner = true;
        }
        if (($eventImage && $eventImage->user_id == $id) || $owner === true) {
            if (Storage::disk('public')->exists($eventImage->image_path)) {
                Storage::disk('public')->delete($eventImage->image_path);
            }
            $deleted = $eventImage->delete();
            if ($deleted) {
                return response()->json([
                    'status' => true,
                    'code' => 200,
                    'message' => 'Image Deleted successfully',
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'code' => 500,
                    'message' => 'Failed to delete image',
                ], 500);
            }
        } else {
            return response()->json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthorized access',
            ], 401);
        }
    }

    // In EventController.php

    public function destroy(Request $request)
    {
        $request->validate([
            'event_id' => 'required|integer',
        ]);
        $user = Auth::user();
        $id = $user->id;

        $event_id = $request->input('event_id');
        $event = Event::find($event_id);

        if (!$event) {
            return response()->json([
                'status' => false,
                'message' => 'Event not found.',
                'code' => 404
            ]);
        }

        $authevent = Event::where('id', $event_id)
            ->where('user_id', $id)
            ->first();

        if ($authevent) {
            $this->createAreaBasedNotifications($authevent, 'Event Delete');
            // Delete related transactions
            $event->Joins()->delete();
            $event->Likes()->delete();
            $event->Comments()->delete();
            $event->Images()->delete();
            $event->favourites()->delete();

            // Finally, delete the event
            $del = $event->delete();

            return response()->json([
                'status' => true,
                'message' => 'Event and all associated data deleted successfully.',
                'code' => 200
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Not Authorised to Delete this event',
                'code' => 404
            ], 404);
        }
    }




    public function event_favorite(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->first()], 422);
        }

        $user = Auth::user();
        $eventId = $request->input('event_id');

        $exists = EventFavourite::where('event_id', $eventId)->where('user_id', $user->id)->exists();

        if ($exists) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Event already in favorites.'
            ], 200);
        }

        $store = EventFavourite::create([
            'event_id' => $eventId,
            'user_id' => $user->id
        ]);

        if ($store) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Event added to favorites.'
            ], 200);
        }

        return response()->json([
            'status' => false,
            'code' => 500,
            'error' => 'Failed to add event to favorites.'
        ], 500);
    }
    public function event_unfavorite(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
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
        $eventId = $request->input('event_id');

        $deleted = EventFavourite::where('event_id', $eventId)
            ->where('user_id', $user->id)
            ->delete();

        if ($deleted) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'Event removed from favorites'
            ], 200);
        }

        return response()->json([
            'status' => false,
            'code' => 404,
            'error' => 'Event not found in favorites.',
        ], 404);
    }
    public function event_favorite_fetch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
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
        $event_id = $request->input('event_id');

        $favorites = EventFavourite::where('event_id', $event_id)
            ->where('user_id', $user->id)
            ->with(['event.user.neighborhood', 'user.neighborhood', 'event.images'])
            ->get();

        $datas = [];

        foreach ($favorites as $fav) {
            $event = $fav->event;

            $datas = [
                'Favorite' => [
                    'id' => $fav->id,
                    'event_id' => $fav->event_id,
                    'user_id' => $fav->user_id,
                    'full_name' => $fav->user->name ?: $fav->user->first_name . ' ' . $fav->user->last_name,
                    'neighborhood_name' => optional($fav->user->neighborhood)->name,
                    'userpic' => $fav->user->userpic ? $host . '/storage/' . ltrim($fav->user->userpic, '/') : null,
                    'created_at' => datetime_to_elapsed($fav->created_at),
                    'updated_at' => datetime_to_elapsed($fav->updated_at),
                ],
                // 'event' => [
                //     'title' => $event->title,
                //     'event_date' => $event->event_date,
                //     'event_start_time' => $event->event_start_time,
                //     'event_end_time' => $event->event_end_time,
                //     'cover_image' => $event->cover_image ? $host . '/storage/' . ltrim($event->cover_image, '/') : null,
                //     'event_detail' => $event->event_detail,
                //     'address_line_one' => $event->address_line_one,
                //     'address_line_two' => $event->address_line_two,
                //     'status' => $event->status,
                //     'created_at' => datetime_to_elapsed($event->created_at),
                // ],
                // 'user' => [
                //     'user_id' => $fav->user->id,
                //     'full_name' => $fav->user->first_name . ' ' . $fav->user->last_name,
                //     'userpic' => $fav->user->userpic ? $host . '/storage/' . ltrim($fav->user->userpic, '/') : null,
                //     'neighborhood_name' => optional($fav->user->neighborhood)->name,
                // ],
                // 'images' => $event->images->map(function ($image) use ($host) {
                //     return $image->image_path ? $host . '/storage/' . ltrim($image->image_path, '/') : null;
                // }),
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

    public function event_favorite_toggele(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'errors' => $validator->errors()->first()
            ], 422);
        }

        $user = Auth::user();
        $eventId = $request->input('event_id');

        $exists = EventFavourite::where('event_id', $eventId)->where('user_id', $user->id)->exists();

        if ($exists) {
            $del_event = EventFavourite::where('event_id', $eventId)->where('user_id', $user->id)->delete();


            return response()->json([
                'status' => true,
                'code' => 200,
                'event_auth_fav' => false,
                'message' => 'Event removed from favorites.'
            ], 200);
        } else {

            $store = EventFavourite::create([
                'event_id' => $eventId,
                'user_id' => $user->id
            ]);
            return response()->json([
                'status' => true,
                'code' => 200,
                'event_auth_fav' => true,
                'message' => 'Event added to favorites.'
            ], 200);
        }
    }

    public function FetchJoin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $event_id = $request->input('event_id');

        $event = Event::where('id', $event_id)
            ->with([
                'User.neighborhood',
                'Joins.user.neighborhood',
                'Neighborhood'
            ])
            ->first();

        if (!$event) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'message' => 'Event not found',
            ], 404);
        }
        $host = request()->getSchemeAndHttpHost();




        $data = [
            "Members" => $event->Joins->map(function ($join) use ($host) {
                return [
                    "id" => $join->id,
                    "event_id" => $join->event_id,
                    "user_id" => $join->user_id,
                    "created_at" => datetime_to_elapsed($join->created_at),
                    "updated_at" => datetime_to_elapsed($join->updated_at),
                    "user" => [
                        "id" => $join->user->id ?? null,
                        "name" => $join->user->name ?: trim(($join->user->first_name ?? '') . ' ' . ($join->user->last_name ?? '')),
                        "userpic" => $host . '/storage/' . ($join->user->userpic ?? ''),
                        "neighborhood_name" => optional($join->user->neighborhood)->name,
                    ]
                ];
            }),
        ];

        $enc =  [
            'status' => true,
            'code' => 200,
            'message' => 'Join data fetched successfully',
            'data' => $data
        ];

        $enc = self::encryptdata($enc);

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Join data fetched successfully',
            'data' => $enc
        ], 200);
    }

    public function FetchLikes(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $host = request()->getSchemeAndHttpHost();
        $event_id = $request->input('event_id');

        $likes = EventLike::where('event_id', $event_id)
            ->where('status', 1)
            ->with(['user.neighborhood']) // preload user & neighborhood
            ->get();

        $mappedLikes = $likes->map(function ($like) use ($host) {
            return [
                'id' => $like->id,
                'user_id' => $like->user->id ?? null,
                'user_name' => $like->user->name ?: trim(($like->user->first_name ?? '') . ' ' . ($like->user->last_name ?? '')),
                'userpic' => $host . '/storage/' . ltrim($like->user->userpic ?? '', '/'),
                'neighborhood_name' => optional($like->user->neighborhood)->name ?? '',
                'liked_at' => datetime_to_elapsed($like->updated_at),
            ];
        });

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Event likes fetched successfully',
            'data' => $mappedLikes,
        ]);
    }

    public function FetchComment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 400);
        }

        $host = request()->getSchemeAndHttpHost();
        $event_id = $request->input('event_id');

        // Fetch all comments with user relation (no pagination)
        $comments = EventComment::where('event_id', $event_id)
            ->with('User:id,name,first_name,last_name,userpic,neighborhood_id')
            ->latest()
            ->get();

        $mappedComments = $comments->map(function ($comment) use ($host) {
            return [
                'id' => $comment->id,
                'comment' => $comment->comment,
                'user_id' => $comment->user_id,
                'user_name' => $comment->User->name ?: trim(($comment->User->first_name ?? '') . ' ' . ($comment->User->last_name ?? '')),
                'userpic' => !empty($comment->User->userpic) ? $host . '/storage/' . ltrim($comment->User->userpic, '/') : null,
                'created_at' => datetime_to_elapsed($comment->created_at),
            ];
        });

        $responseData = [
            'status' => true,
            'code' => 200,
            'message' => 'Event comments fetched successfully',
            'data' => [
                'total' => $mappedComments->count(),
                'comments' => $mappedComments,
            ],
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => self::encryptdata($responseData),
        ]);
    }

    public function FetchImages(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:event_images,event_id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'code' => 422,
                'message' => 'Validation failed',
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $host = request()->getSchemeAndHttpHost();
        $event_id = $request->input('event_id');

        // Fetch event images with user details
        $images = EventImage::where('event_id', $event_id)
            ->with('User:id,name,first_name,last_name,userpic')
            ->orderBy('created_at', 'desc')
            ->get();

        $imageData = $images->map(function ($img) use ($host) {
            $user = $img->User;
            return [
                'id' => $img->id,
                'user_id' => $img->user_id,
                'user_name' => $user->name ?: trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')),
                'userpic' => !empty($user->userpic) ? $host . '/storage/' . ltrim($user->userpic, '/') : null,
                'image_url' => $host . '/storage/' . ltrim($img->image_path, '/'),
                'created_at' => datetime_to_elapsed($img->created_at),
            ];
        });

        $responseData = [
            'status' => true,
            'code' => 200,
            'message' => 'Event images fetched successfully',
            'data' => $imageData,
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => self::encryptdata($responseData),
        ]);
    }
    public function adminIndex(Request $request)
    {
        $query = $request->input('query');

        $data = Event::with([
            'user.neighborhood',
            'Joins.user.neighborhood',
            'Likes.user.neighborhood',
            'Comments.user.neighborhood',
            'Images' // Keep this to load image paths
        ])
            ->withCount('Images') // Add this for efficient count

            ->when($query, function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    // Event Title
                    $sub->where('title', 'LIKE', '%' . $query . '%')

                        // Event ID
                        ->orWhere('id', $query)

                        // User Name
                        ->orWhereHas('user', function ($uq) use ($query) {
                            $uq->where('first_name', 'LIKE', '%' . $query . '%')
                                ->orWhere('last_name', 'LIKE', '%' . $query . '%');
                        })

                        // Neighborhood Name
                        ->orWhereHas('neighborhood', function ($nq) use ($query) {
                            $nq->where('name', 'LIKE', '%' . $query . '%');
                        });
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        if ($request->ajax()) {
            return view('admin.partials.event-list-table', compact('data'))->render();
        }

        return view('admin.events.index', compact('data'));
    }

    public function exportExcel()
    {
        $events = Event::with(['user', 'neighborhood'])
            ->orderBy('id', 'desc')
            ->get();

        return Excel::download(new EventExport($events), 'events_list.xlsx');
    }

    public function exportPDF()
    {
        $polls = Event::with(['user', 'neighborhood'])
            ->orderBy('id', 'desc')
            ->get();

        $pdf = Pdf::loadView('admin.events.pdf', compact('polls'))->setPaper('a4', 'landscape');
        return $pdf->download('events_list.pdf');
    }



    public function adminShow($id)
    {
        $event = Event::with(['user.neighborhood', 'Joins.user.neighborhood', 'Likes.user.neighborhood', 'Comments.user.neighborhood', 'Images.user.neighborhood'])
            ->findOrFail($id);

        return view('admin.events.show', compact('event'));
    }

    public function adminDestroy($id)
    {
        $event = Event::findOrFail($id);

        if (!$event) {
            return redirect()->route('admin.events.index')->with('error', 'Event not found.');
        }
        // Delete related transactions
        $event->Joins()->delete();
        $event->Likes()->delete();
        $event->Comments()->delete();
        $event->Images()->delete();
        $event->favourites()->delete();

        // Finally, delete the event
        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event deleted successfully.');
    }

    /**
     * Fetch Members and Groups List (Combined)
     * Returns both verified members and groups in a single response
     */
    public function fetchMembersAndGroupsList(Request $request)
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'status' => false,
                    'code' => 401,
                    'message' => 'Unauthenticated'
                ], 401);
            }

            $host = request()->getSchemeAndHttpHost();
            
            // Get auth user's neighborhood ID
            $userNeighborhoodId = $user->neighborhood_id;
            
            // Get nearby neighborhood IDs
            $nearbyNeighborhoodIds = NearbyNeighborhood::where('user_id', $user->id)
                ->where('status', 1)
                ->pluck('neighborhood_id')
                ->toArray();
            
            // Combine user's neighborhood with nearby neighborhoods
            $neighborhoodIds = array_merge([$userNeighborhoodId], $nearbyNeighborhoodIds);
            $neighborhoodIds = array_unique($neighborhoodIds);
            
            // ========== FETCH MEMBERS LIST ==========
            $members = User::whereIn('neighborhood_id', $neighborhoodIds)
                ->where('verified', 1)
                ->where('id', '!=', $user->id) // Exclude auth user
                ->with('Neighborhood:id,name')
                ->select('id', 'name', 'first_name', 'last_name', 'userpic', 'neighborhood_id')
                ->orderBy('created_at', 'desc')
                ->get();
            
            $mappedMembers = $members->map(function ($member) use ($host) {
                return [
                    'id' => $member->id,
                    'name' => $member->name ?: trim(($member->first_name ?? '') . ' ' . ($member->last_name ?? '')),
                    'userpic' => !empty($member->userpic) ? $host . '/storage/' . ltrim($member->userpic, '/') : null,
                    'neighborhood_name' => optional($member->Neighborhood)->name,
                    'neighborhood_id' => $member->neighborhood_id,
                ];
            });
            
            // ========== FETCH GROUPS LIST ==========
            // Get group IDs where user is an approved member
            $approvedMemberGroupIds = GroupUser::where('user_id', $user->id)
                ->where('status', 'approved')
                ->pluck('group_id')
                ->toArray();
            
            // Fetch groups where user is owner or approved member
            $groups = Group::whereIn('neighborhood_id', $neighborhoodIds)
                ->where(function($query) use ($user, $approvedMemberGroupIds) {
                    $query->where('user_id', $user->id) // User is owner
                          ->orWhereIn('id', $approvedMemberGroupIds); // OR User is approved member
                })
                ->with([
                    'neighborhood:id,name',
                    'user:id,name,first_name,last_name,userpic',
                    'members' => function($query) {
                        $query->where('status', 'approved');
                    }
                ])
                ->orderBy('created_at', 'desc')
                ->get();
            
            $mappedGroups = $groups->map(function ($group) use ($host, $user) {
                $isOwner = $group->user_id === $user->id;
                $isMember = $group->members->where('user_id', $user->id)->where('status', 'approved')->isNotEmpty();
                
                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'description' => $group->description,
                    'image' => !empty($group->image) ? $host . '/storage/' . ltrim($group->image, '/') : null,
                    'neighborhood_name' => optional($group->neighborhood)->name,
                    'neighborhood_id' => $group->neighborhood_id,
                    'owner_name' => $group->user->name ?: trim(($group->user->first_name ?? '') . ' ' . ($group->user->last_name ?? '')),
                    'owner_id' => $group->user_id,
                    'is_owner' => $isOwner,
                    'is_member' => $isMember,
                    'total_members' => $group->members->count(),
                    'join_type' => $group->join_type,
                    'status' => $group->status,
                ];
            });
            
            // ========== COMBINED RESPONSE ==========
            $responseData = [
                'status' => true,
                'code' => 200,
                'message' => 'Members and groups list fetched successfully',
                'data' => [
                    'member_list' => [
                        'total_members' => $mappedMembers->count(),
                        'members' => $mappedMembers,
                    ],
                    'group_list' => [
                        'total_groups' => $mappedGroups->count(),
                        'groups' => $mappedGroups,
                    ]
                ]
            ];
            
            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'data' => self::encryptdata($responseData),
            ], 200);
            
        } catch (\Exception $e) {
            \Log::error('Fetch Members and Groups List error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'code' => 500,
                'message' => 'Server error',
                'error' => env('APP_DEBUG') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Handle Private Event Invitations
     * Add selected members and group members to EventJoin table
     */
    private function handlePrivateEventInvitations($event, $selectedMembers, $selectedGroups, $creatorUserId)
    {
        // Collect all user IDs to invite
        $userIdsToInvite = [];

        // Add selected members (without group_id)
        if (!empty($selectedMembers)) {
            foreach ($selectedMembers as $memberId) {
                $userIdsToInvite[] = ['user_id' => $memberId, 'group_id' => null];
            }
        }

        // Add approved members from selected groups where auth user is approved member
        if (!empty($selectedGroups)) {
            // Get groups where auth user is approved member or owner
            $authApprovedGroups = GroupUser::whereIn('group_id', $selectedGroups)
                ->where('user_id', $creatorUserId)
                ->where('status', 'approved')
                ->pluck('group_id')
                ->toArray();
            
            // Also include groups where auth user is owner
            $authOwnedGroups = Group::whereIn('id', $selectedGroups)
                ->where('user_id', $creatorUserId)
                ->pluck('id')
                ->toArray();
            
            $allowedGroups = array_unique(array_merge($authApprovedGroups, $authOwnedGroups));
            
            // Get approved members from allowed groups with group_id
            foreach ($allowedGroups as $groupId) {
                $groupMembers = GroupUser::where('group_id', $groupId)
                    ->where('status', 'approved')
                    ->pluck('user_id')
                    ->toArray();
                
                foreach ($groupMembers as $memberId) {
                    $userIdsToInvite[] = ['user_id' => $memberId, 'group_id' => $groupId];
                }
            }
        }

        // Get existing joins for this event
        $existingUserIds = EventJoin::where('event_id', $event->id)
            ->pluck('user_id')
            ->toArray();

        // Add new users to EventJoin
        foreach ($userIdsToInvite as $invite) {
            $userId = $invite['user_id'];
            $groupId = $invite['group_id'];
            
            // Skip creator and already joined users
            if ($userId == $creatorUserId || in_array($userId, $existingUserIds)) {
                continue;
            }
            
            EventJoin::create([
                'event_id' => $event->id,
                'user_id' => $userId,
                'group_id' => $groupId,
            ]);
        }
    }
}
