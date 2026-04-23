<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon; // Import if needed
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
use App\Models\Poll;
use App\Models\PollFavourite;
use App\Models\PollVote;
use App\Models\SponsorPost;
use App\Models\Welcome;
use App\Models\WelcomeAction;
use App\Models\Announcement;
use App\Models\PostReport;

class FavoriteController extends Controller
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
                'error' => 'Encryption failed!'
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

            foreach ($data->getAttributes() as $key => $value) {
                if (is_null($value)) {
                    $data->setAttribute($key, '');
                }
            }

            foreach ($data->getRelations() as $relation => $relatedData) {
                $data->setRelation($relation, $this->convertModelNullsToEmpty($relatedData));
            }

            return $data;
        }

        return $data;
    }


    public function index(Request $request)
    {
        $user = Auth::user();

        $awaiting = $user->awaiting;

        $mismatch_status = ($awaiting && $awaiting->status == 1) ? 1 : 0;

        $mismatch_fields = [];

        if ($awaiting) {
            if ($awaiting->name == 1) {
                $mismatch_fields[] = 'name';
            }
            if ($awaiting->dob == 1) {
                $mismatch_fields[] = 'dob';
            }
            if ($awaiting->address == 1) {
                $mismatch_fields[] = 'address';
            }
        }

        $mismatch_fields_string = implode(', ', $mismatch_fields);

        $mismatch_remarks = ($awaiting && $awaiting->status == 1 && $awaiting->awaitMsg)
            ? $awaiting->awaitMsg->await_msg
            : '';

        $nearbyNeighborhoodIds = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();

        // Count users in those nearby neighborhoods (excluding current user if needed)
        $member_count = User::whereIn('neighborhood_id', $nearbyNeighborhoodIds)->count();

        $host = request()->getSchemeAndHttpHost();
        if ($user->verified == 0) {
            return response()->json([
                'status' => false,
                'code' => 400,
                'error' => 'User not Verified',
            ], 400);
        }

        $reported = PostReport::where('admin_status', 1)->get();

        $reportedPostIds = $reported->whereNotNull('post_id')->pluck('post_id')->toArray();
        $reportedBusinessIds = $reported->whereNotNull('business_id')->pluck('business_id')->toArray();
        $reportedEventIds = $reported->whereNotNull('event_id')->pluck('event_id')->toArray();
        $reportedPollIds = $reported->whereNotNull('poll_id')->pluck('poll_id')->toArray();
        $reportedProductIds = $reported->whereNotNull('product_id')->pluck('product_id')->toArray();
        $reportedGroupIds = $reported->whereNotNull('group_id')->pluck('group_id')->toArray();

        // dd($reportedPostIds);
        $neigh_ids = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();
        $neigh_ids[] = $user->neighborhood_id;
        $userId = Auth::id();
        $favPostIds = PostFavorite::where('user_id', $userId)->pluck('post_id')->toArray();
        $favBusinessIds = BusinessFavourite::where('user_id', $userId)->pluck('business_id')->toArray();
        $favEventIds = EventFavourite::where('user_id', $userId)->pluck('event_id')->toArray();
        $favGroupIds = GroupFavourite::where('user_id', $userId)->pluck('group_id')->toArray();
        $favPollIds = PollFavourite::where('user_id', $userId)->pluck('poll_id')->toArray();

        $posts = Post::whereIn('id', $favPostIds)
            ->whereIn('neighborhood_id', $neigh_ids)
            ->whereNotIn('id', $reportedPostIds)
            ->with(['user', 'comments', 'postType', 'images', 'videos', 'interactions', 'favorites', 'neighborhood', 'emojis'])
            ->get();

        $busi = Business::whereIn('id', $favBusinessIds)
            ->whereIn('neighborhood_id', $neigh_ids)
            ->whereNotIn('id', $reportedBusinessIds)
            ->with(['user', 'reviews', 'ratings', 'category', 'neighborhood', 'weeklyOffs', 'city', 'state', 'country', 'media', 'documents', 'favorites'])
            ->get();

        $events = Event::whereIn('id', $favEventIds)
            ->whereIn('neighborhood_id', $neigh_ids)
            ->whereNotIn('id', $reportedEventIds)
            ->with(['user', 'joins', 'likes', 'images', 'comments', 'favorites'])
            ->get();

        $groups = Group::whereIn('id', $favGroupIds)
            ->whereIn('neighborhood_id', $neigh_ids)
            ->whereNotIn('id', $reportedGroupIds)
            ->with(['creator', 'neighborhood', 'updater', 'chats', 'members', 'favorites'])
            ->get();

        $polls = Poll::whereIn('id', $favPollIds)
            ->whereIn('neighborhood_id', $neigh_ids)
            ->whereNotIn('id', $reportedPollIds)
            ->with(['user', 'neighborhood', 'favorites'])
            ->get();


        $id = $user->id;

        $formattedpolls = $polls->map(function ($poll) use ($host, $id) {
            $authfaviouraite = PollFavourite::where('poll_id', $poll->id)
                ->where('USer_id', $id)
                ->exists();

            $authvote = PollVote::where('poll_id', $poll->id)
                ->where('USer_id', $id)
                ->exists();

            $totalvote = PollVote::where('poll_id', $poll->id)
                ->get()
                ->count();

           $today = now()->toDateString();

            $start = Carbon::parse($poll->start_date)->toDateString();
            $end = Carbon::parse($poll->end_date)->toDateString();

            // Running conditions WITHOUT time
            if ($today < $start) {
                $pollStatus = 'upcoming';
                $ispollrunning = false;
            } elseif ($today > $end) {
                $pollStatus = 'ended';
                $ispollrunning = false;
            } else {
                // today == start or today == end or today between → RUNNING
                $pollStatus = 'running';
                $ispollrunning = true;
            }
            return [
                "type" => "Poll",
                "id" => $poll->id,
                "user_id" => $poll->user_id,
                'neighborhood_id' => $poll->neighborhood_id,
                'neighborhood_name' => $poll->neighborhood->name,
                "userpic" => $poll->user->userpic ? $host . '/storage/' . $poll->user->userpic : '',
                "username" => $poll->user->name ?: $poll->user->first_name . ' ' . $poll->user->last_name,
                "poll_created_on" => datetime_to_elapsed($poll->created_at),
                "poll_title" => $poll->title,
                "poll_question" => $poll->question,

                'poll_start_date' => Carbon::parse($poll->start_date)->toDateString(),
                'poll_end_date' => Carbon::parse($poll->end_date)->toDateString(),
                "poll_auth_vote" => $authvote,
                "poll_auth_favourite" => $authfaviouraite,
                "poll_total_vote" => $totalvote,
                "poll_ispollrunning" => $ispollrunning,
                "poll_status" => $pollStatus,
                'created_at' => $poll->created_at,
                'favorites_at' => optional($poll->favorites->where('user_id', $id)->first())->created_at,


            ];
        });

        // dd($formattedpolls);


        $formattedPosts = $posts->map(function ($post) use ($host, $id) {
            $postImages = [];


            if ($post->images && $post->images->count() > 0) {
                foreach ($post->images as $image) {
                    $postImages[] = [
                        'img' => $host . '/storage/' . ltrim($image->image_url, '/'),
                    ];
                }
            }

            if ($post->videos && $post->videos->count() > 0) {
                foreach ($post->videos as $video) {
                    $postImages[] = [
                        'video' => $host . '/storage/' . ltrim($video->video_url, '/'),
                    ];
                }
            }
            $emojilistdata = $post->emojis->map(function ($emoji) use ($host) {
                return [
                    'emoji_type' => $emoji->emoji_type,
                    'user_name' => $emoji->user ? $emoji->user->name ?: $emoji->user->first_name . ' ' . $emoji->user->last_name : null,
                    'user_image' => $emoji->user && $emoji->user->userpic ? $host . '/storage/' . ltrim($emoji->user->userpic, '/') : null,
                    'post_id' => $emoji->post_id,
                    'created_at' => datetime_to_elapsed($emoji->created_at),
                    'neighborhood_name' => $emoji->post && $emoji->post->neighborhood ? $emoji->post->neighborhood->name : null,
                ];
            });

            $authemojistatus = PostEmoji::where('user_id', $id)
                ->where('post_id', $post->id)
                ->exists();

            $authemojicode = PostEmoji::where('user_id', $id)
                ->where('post_id', $post->id)
                ->first();


            $authlikestatus = PostInteraction::where('user_id', $id)
                ->where('post_id', $post->id)
                ->exists();

            if ($authemojistatus) {
                $emojicode = $authemojicode->emoji_type;
            } else {
                $emojicode = '';
            }

            $postFavorite = PostFavorite::where('user_id', $id)
                ->where('post_id', $post->id)
                ->exists();

            return [
                'id' => $post->id,
                'type' => 'Post',
                'user_id' => $post->user_id,
                'neighborhood_id' => $post->neighborhood_id,
                'neighborhood_name' => $post->neighborhood->name,
                'post_description' => $post->message,
                'post_created_at' => datetime_to_elapsed($post->created_at),
                'post_updated_at' => datetime_to_elapsed($post->updated_at),
                'username' => $post->user ? $post->user->name ?: $post->user->first_name . ' ' . $post->user->last_name : null,
                'userpic' => $post->user && $post->user->userpic ? $host . '/storage/' . ltrim($post->user->userpic, '/') : null,
                'post_type' => $post->postType->title,
                'post_media' => $postImages,
                'post_status' => $post->status,
                'post_auth_like' => $authlikestatus,
                'post_auth_favorites' => $postFavorite,
                'post_auth_emoji' => boolval(value: $authemojistatus),
                'post_auth_emoji_code' => $emojicode,
                'post_totallike' => count($post->interactions),
                "post_total_emojis" =>  count($post->emojis),
                'post_emojilistdata' => $emojilistdata,
                "post_totcomment" => count($post->comments),
                'created_at' => $post->created_at,
                'favorites_at' => optional($post->favorites->where('user_id', $id)->first())->created_at,
            ];
        });

        $formattedBusinesses = $busi->map(function ($biz) use ($host, $id) {


            $media = [];

            if ($biz->media && $biz->media->count() > 0) {
                foreach ($biz->media as $m) {
                    if ($m->type === 'image') {
                        $media[] = [
                            'img' => $host . '/storage/' . ltrim($m->media_url, '/'),
                        ];
                    } elseif ($m->type === 'video') {
                        $media[] = [
                            'video' => $host . '/storage/' . ltrim($m->media_url, '/'),
                        ];
                    }
                }
            }

            $bizFavorite = BusinessFavourite::where('user_id', $id)
                ->where('business_id', $biz->id)
                ->exists();

            return [
                'id' => $biz->id,
                'type' => 'Business',
                'user_id' => $biz->user_id,
                'neighborhood_id' => $biz->neighborhood_id,
                'neighborhood_name' => $biz->neighborhood->name,
                'business_title' => $biz->name,
                'business_tagline' => $biz->tag_line,
                'business_description' => $biz->description,
                'business_created_at' => datetime_to_elapsed($biz->created_at),
                'business_updated_at' => datetime_to_elapsed($biz->updated_at),
                'username' => $biz->user ? $biz->user->name ?: $biz->user->first_name . ' ' . $biz->user->last_name : null,
                'userpic' => $biz->user && $biz->user->userpic ? $host . '/storage/' . ltrim($biz->user->userpic, '/') : null,
                'business_status' => $biz->status,
                'business_media' => $media,
                'business_category' => $biz->category->title,

                'business_auth_favorites' => $bizFavorite,
                'business_rating_average' => $biz->ratings->avg('rating_value') ?? 0.0,
                'business_reviews_count' => count($biz->reviews),
                'created_at' => $biz->created_at,
                'favorites_at' => optional($biz->favorites->where('user_id', $id)->first())->created_at,
            ];
        });


        $formattedEvents = $events->map(function ($event) use ($host, $id) {
            $media = $host . '/storage/' . ltrim($event->cover_image, '/');

            // Format dates
            $eventStartDate = \Carbon\Carbon::parse($event->event_date)->format('M d,Y');
            $eventEndDate = \Carbon\Carbon::parse($event->event_end_date)->format('M d,Y');

            // Date checks
            $today = \Carbon\Carbon::today();
            $start = \Carbon\Carbon::parse($event->event_date);
            $end = \Carbon\Carbon::parse($event->event_end_date);

            $willEventStart = $start->greaterThan($today);
            $isEventRunning = ($today->between($start, $end));

            $eventFavorite = EventFavourite::where('user_id', $id)
                ->where('event_id', $event->id)
                ->exists();

            return [
                'id' => $event->id,
                'type' => 'Event',
                'user_id' => $event->user_id,
                'neighborhood_id' => $event->neighborhood_id,
                'neighborhood_name' => $event->neighborhood ? $event->neighborhood->name : null,
                'event_title' => $event->title,
                'event_description' => $event->event_detail,
                'event_created_at' => datetime_to_elapsed($event->created_at),
                'event_updated_at' => datetime_to_elapsed($event->updated_at),
                'username' => $event->user ? $event->user->name ?: $event->user->first_name . ' ' . $event->user->last_name : null,
                'userpic' => $event->user && $event->user->userpic ? $host . '/storage/' . ltrim($event->user->userpic, '/') : null,
                'event_media' => $media,
                'event_start_date' => $eventStartDate,
                'event_end_date' => $eventEndDate,
                'event_willeventstart' => $willEventStart,
                'event_iseventrunning' => $isEventRunning,
                'event_auth_favorites' => $eventFavorite,
                'created_at' => $event->created_at,
                'favorites_at' => optional($event->favorites->where('user_id', $id)->first())->created_at,
            ];
        });


        $formattedGroups = $groups->map(function ($group) use ($host, $id) {
            $media = $group->image ? $host . '/storage/' . ltrim($group->image, '/') : null;


            $creatorName = $group->creator ? $group->creator->name ?: $group->creator->first_name . ' ' . $group->creator->last_name : null;
            $creatorPic = $group->creator && $group->creator->userpic ? $host . '/storage/' . ltrim($group->creator->userpic, '/') : null;


            $groupType = $group->join_type === 'private' ? 'Private' : 'Public';


            $createdOn = datetime_to_elapsed($group->created_at);


            $isFavourite = GroupFavourite::where('user_id', $id)
                ->where('group_id', $group->id)
                ->exists();


            $joinStatus = $group->members->where('user_id', $id)->first();
            $joinStatusLabel = $joinStatus ? ($joinStatus->status === 'pending' ? 'pending' : 'joined') : 'not_joined';


            $pendingRequestCount = $group->members->where('status', 'pending')->count();


            $memberCount = $group->members->where('status', 'approved')->count();

            return [
                'id' => $group->id,
                'type' => 'Group',
                'group_createdby' => $group->user_id,
                'username' => $creatorName,
                'userpic' => $creatorPic,
                'group_created_on' => $createdOn,
                'neighborhood_id' => $group->neighborhood_id,
                'neighborhood_name' => $group->neighborhood->name,
                'group_name' => $group->name,
                'group_description' => $group->description,
                'group_image' => $media,
                'group_type' => $groupType,
                'group_status' => $group->status,
                'group_favouritstatus' => $isFavourite,
                'group_getjoin' => $joinStatusLabel,
                'group_pendingRequestCount' => (string) $pendingRequestCount,
                'group_membercount' => $memberCount,
                'created_at' => $group->created_at,
                'favorites_at' => optional($group->favorites->where('user_id', $id)->first())->created_at,
            ];
        });



        $mergedData = collect()
            ->merge($formattedPosts)
            ->merge($formattedpolls)
            ->merge($formattedBusinesses)
            ->merge($formattedEvents)
            ->merge($formattedGroups)

            ->sortByDesc(function ($item) {
                return $item['favorites_at'] ?? now()->subYears(10);
            })->values();



        // Inject Sponsor Every 4 Items
        $finalData = [];
        $finalData = $mergedData;


        // Pagination
        $perPage = 20;
        $page = $request->get('page', 1);
        $paginated = new LengthAwarePaginator(
            collect($finalData)->forPage($page, $perPage)->values(),
            count($finalData),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Other response data
        $verfied_msg = $user->verified ? "User Verification is completed!" : "User Verification is not completed!";

        $r_data = [
            'status' => true,
            'code' => 200,
            'data' => [
                "my_neighborhood_id" => $user->neighborhood_id,
                "my_neighborhood" => optional($user->neighborhood)->name ?? '',
                "verfied_msg" => $verfied_msg,
                "popup_verified_status" => (int) $user->popup_verified_status,
                "missmatch_status" => $mismatch_fields_string ?? '',
                "missmatch_remarks" => $mismatch_remarks ?? '',
                "await_status" => $user->unverified,
                "member_count" => $member_count ?? 0,
                "verified_status" => $user->verified,
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'data' => $paginated->items()
            ]
        ];

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'success',
            'data' => self::encryptdata($r_data)
        ], 200);
    }
}
