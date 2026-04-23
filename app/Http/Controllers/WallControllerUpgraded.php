<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductImage;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceWishlist;

use App\Models\MarketplaceProductChat;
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
use App\Models\AwaitMsg;
use App\Models\UserNotification;

class WallControllerUpgraded extends Controller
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

    public function cleanMessage($message)
    {
        // HTML tags remove
        $text = strip_tags($message);

        // HTML entities decode (e.g. &nbsp; → space, &amp; → &)
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Non-breaking spaces (&nbsp;) और extra spaces remove
        $text = str_replace("\xC2\xA0", ' ', $text); // remove UTF-8 nbsp
        $text = preg_replace('/\s+/', ' ', $text);   // normalize whitespace

        return trim($text);
    }


    public function index(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'status' => false,
                    'code' => 401,
                    'error' => 'Unauthenticated',
                ], 401);
            }

            if ($user->deactivation()->exists()) {
                $deactivation = $user->deactivation;
                if ($deactivation->deactivated_at && !$deactivation->reactivated_at) {
                    return response()->json([
                        'status' => false,
                        'code' => 403,
                        'error' => 'Account is deactivated',
                    ], 403);
                }
            }

            $inapp_status = UserNotification::where('user_id', $user->id)
                ->whereNull('read_at')
                ->exists();

            $awaiting = $user->awaiting;

            $mismatch_status = ($awaiting && $awaiting->status == 1) ? 1 : 0;

            $mismatch_fields = [];

            if ($awaiting) {
                if ($awaiting->name == 1) {
                    $mismatch_fields[] = 'name';
                }
                if ($awaiting->dob == 1) {
                    $mismatch_fields[] = 'Address_Proof';
                }
                if ($awaiting->address == 1) {
                    $mismatch_fields[] = 'address';
                }
                $message = $user->awaiting->custom_msg;
                // $message = AwaitMsg::find($msgid);

                $mismatch_remarks = $this->cleanMessage($message);
            }

            $mismatch_fields_string = implode(', ', $mismatch_fields);




            $nearbyNeighborhoodIds = $user->nearbyNeighborhoods->pluck('neighborhood_id')->toArray();

            $member_count = \App\Models\User::whereIn('neighborhood_id', $nearbyNeighborhoodIds)->count();

            $host = request()->getSchemeAndHttpHost();


            $reported = PostReport::where('admin_status', 1)->get();

            $reportedPostIds = $reported->whereNotNull('post_id')->pluck('post_id')->toArray();
            $reportedBusinessIds = $reported->whereNotNull('business_id')->pluck('business_id')->toArray();
            $reportedEventIds = $reported->whereNotNull('event_id')->pluck('event_id')->toArray();
            $reportedPollIds = $reported->whereNotNull('poll_id')->pluck('poll_id')->toArray();
            $reportedProductIds = $reported->whereNotNull('product_id')->pluck('product_id')->toArray();
            $reportedGroupIds = $reported->whereNotNull('group_id')->pluck('group_id')->toArray();


            $neigh_ids = $user->nearbyNeighborhoods()
                ->where('status', 1)  // only active ones
                ->pluck('neighborhood_id')
                ->toArray();
            $neigh_ids[] = $user->neighborhood_id;

            $posts = Post::whereIn('neighborhood_id', $neigh_ids)
                ->whereNotIn('id', $reportedPostIds)
                ->whereHas('user', function ($query) {
                    $query->whereDoesntHave('deactivation', function ($q) {
                        $q->whereNull('reactivated_at')
                            ->whereNotNull('deactivated_at');
                    });
                })
                ->with(['user', 'comments', 'postType', 'images', 'videos', 'interactions', 'favorites', 'neighborhood', 'emojis'])
                ->get();

            $busi = Business::whereIn('neighborhood_id', $neigh_ids)
                ->whereNotIn('id', $reportedBusinessIds)
                ->where('status', 1)
                ->where('active_status', 1)
                ->with(['user', 'reviews', 'ratings', 'category', 'neighborhood', 'weeklyOffs', 'city', 'state', 'country', 'media', 'documents'])
                ->get();

            $market = MarketplaceProduct::whereIn('neighborhood_id', $neigh_ids)

                ->with(['user', 'neighborhood', 'category', 'images', 'chats', 'wishlist'])
                ->whereNotIn('id', $reportedProductIds)
                ->where('p_status', 1)
                ->get();


            $events = Event::whereIn('neighborhood_id', $neigh_ids)
                ->whereNotIn('id', $reportedEventIds)
                ->with(['user', 'joins', 'likes', 'images', 'comments'])
                ->get();

            $groups = Group::whereIn('neighborhood_id', $neigh_ids)
                ->whereNotIn('id', $reportedGroupIds)
                ->with(['creator', 'neighborhood', 'updater', 'chats', 'members'])
                ->get();

            $polls = Poll::whereIn('neighborhood_id', $neigh_ids)
                ->whereNotIn('id', $reportedPollIds)
                ->with(['user', 'neighborhood'])
                ->get();
            $id = $user->id;

            $welcomes = Welcome::whereHas('user', function ($query) use ($neigh_ids) {
                $query->whereIn('neighborhood_id', $neigh_ids);
            })
                ->with(['user.neighborhood', 'actions.user'])
                ->latest()
                ->get();

            $neighborhood_id = $user->neighborhood_id;
            $city_id = $user->city_id;
            $state_id = $user->state_id;
            $country_id = $user->country_id;

            $today = Carbon::today();

            $announcements = Announcement::with(['neighborhoods', 'cities', 'states', 'countries', 'createdBy'])
                ->where('status', 1)
                ->orderBy('created_at', 'desc')   // Sort by latest
                ->whereDate('start_date', '<=', $today)   // start ho chuki ho
                ->whereDate('end_date', '>=', $today)
                ->limit(1)                        // Only most recent
                ->get();

            $announcementFormatted = [];

            foreach ($announcements as $a) {
                $neighIds = $a->neighborhoods->pluck('id')->toArray();
                $cityIds = $a->cities->pluck('id')->toArray();
                $stateIds = $a->states->pluck('id')->toArray();
                $countryIds = $a->countries->pluck('id')->toArray();

                $show = false;

                if (!empty($neighIds)) {
                    $show = in_array($neighborhood_id, $neighIds);
                } elseif (!empty($cityIds)) {
                    $show = in_array($city_id, $cityIds);
                } elseif (!empty($stateIds)) {
                    $show = in_array($state_id, $stateIds);
                } elseif (!empty($countryIds)) {
                    $show = in_array($country_id, $countryIds);
                }

                if ($show) {
                    $announcementFormatted[] = [
                        'id'            => $a->id,
                        'title'         => $a->title,
                        'message'       => $a->message,
                        'cover_img'     => $host . '/storage/' . $a->cover_img,
                        'start_date'    => $a->start_date,
                        'end_date'      => $a->end_date,
                        'links'         => $a->links,
                        // 'created_by'    => optional($a->createdBy)->name,
                        'neighborhoods' => $a->neighborhoods->pluck('name')->toArray(),
                    ];
                }
            }
            $formattedWelcomes = $welcomes->map(function ($welcome) use ($host, $id) {
                $actions = $welcome->actions;

                $likedata = [];
                $bokaydata = [];

                foreach ($actions as $action) {
                    $user = $action->user;
                    $entry = [
                        'welcomeid'     => $welcome->id,
                        'userid'        => $user->id,
                        'username'      => $user->name ?: $user->first_name . ' ' . $user->last_name,
                        'neighbrhood'   => optional($user->neighborhood)->name ?? '',
                        'createon'      => datetime_to_elapsed($action->created_at),
                        'userpic'       => $user->userpic ? $host . '/storage/' . ltrim($user->userpic, '/') : '',
                    ];

                    if ($action->like_status) {
                        $likedata[] = $entry;
                    }

                    if ($action->bookey_status) {
                        $bokaydata[] = $entry;
                    }
                }

                $authAction = $actions->firstWhere('user_id', $id);

                return [
                    'type'           => 'Welcome',
                    'id'             => $welcome->id,
                    'user_id'        => $welcome->user_id,

                    'username'       => $welcome->user->name ?: $welcome->user->first_name . ' ' . $welcome->user->last_name,
                    'created_on'     => datetime_to_elapsed($welcome->created_at),
                    'neighborhood'   => optional($welcome->user->neighborhood)->name ?? '',
                    'welcome_msg'    => ($welcome->user->name  ?: $welcome->user->first_name) . ' has joined ' . (optional($welcome->user->neighborhood)->name ?? '') . ". Let's Welcome " . $welcome->user->name . "!",
                    'firstname'      => $welcome->user->name ?: $welcome->user->first_name,
                    'welcome_img'    => '', // Add if needed
                    'like_status'    => $authAction ? (bool) $authAction->like_status : false,
                    'user_bokay'     => $authAction ? (bool) $authAction->bookey_status : false,
                    'total_like'     => $actions->where('like_status', 1)->count(),
                    'total_bokay'    => $actions->where('bookey_status', 1)->count(),
                    'likedata'       => $likedata,
                    'bokaydata'      => $bokaydata,
                    'created_at' => $welcome->created_at,

                ];
            });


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
                    $isRunning = false;
                } elseif ($today > $end) {
                    $pollStatus = 'ended';
                    $isRunning = false;
                } else {
                    // today == start or today == end or today between → RUNNING
                    $pollStatus = 'running';
                    $isRunning = true;
                }

                // $now = now();
                // $ispollrunning = ($poll->start_date <= $now && $poll->end_date >= $now) ? true : false;



                // if ($now->lt($poll->start_date)) {
                //     $pollStatus = 'upcoming';
                // } elseif ($now->gt($poll->end_date)) {
                //     $pollStatus = 'ended';
                // } else {
                //     $pollStatus = 'running';
                // }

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
                    "poll_start_date" => \Carbon\Carbon::parse($poll->start_date)->format('d-m-Y'),
                    "poll_end_date" => \Carbon\Carbon::parse($poll->end_date)->format('d-m-Y'),
                    "poll_auth_vote" => $authvote,
                    "poll_auth_favourite" => $authfaviouraite,
                    "poll_total_vote" => $totalvote,
                    "poll_ispollrunning" => $isRunning,
                    "poll_status" => $pollStatus,
                    'created_at' => $poll->created_at,
                ];
            });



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

                $authemoji = PostEmoji::where('user_id', $id)
                    ->where('post_id', $post->id)
                    ->first();

                if ($authemoji) {
                    $emojicode = $authemoji->emoji_type;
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
                ];
            });


            $formatProduct = $market->map(function ($item) use ($host, $id) {
                $imagePath = [];


                foreach ($item->images as $img) {
                    if ($img->type === 'image') {
                        $imagePath[] = ['img' => $host . '/storage/' . ltrim($img->image_path, '/')];
                     
                    }else{
                         $imagePath[] = ['video' => $host . '/storage/' . ltrim($img->image_path, '/')];
                    }
                }


                $userpic = null;
                if (!empty($item->user->userpic)) {
                    $userpic = $host . '/storage/' . ltrim($item->user->userpic, '/');
                }

                return [
                    'id' => $item->id,
                    'type' => 'Market',
                    'p_title' => $item->p_title ?? '',
                    'p_description' => $item->p_description ?? '',
                    'p_quantity' => $item->p_quantity ?? 0,
                    'user_id' => $item->user->id,
                    'username' => $item->user->name,
                    'userpic' => $userpic,
                    'sale_type' => $item->sale_type ?? '',
                    'sale_status' => $item->sale_status ?? 0,
                    'sale_price' => $item->sale_price ?? 0,
                    'brand_name' => $item->brand_name ?? '',
                    'seller_name' => optional($item->user)->name ?: optional($item->user)->first_name . ' ' . optional($item->user)->last_name ?? '',
                    'cat_id' => $item->cat_id ?? null,
                    'cat_name' => optional($item->category)->name ?? '',
                    'p_images' => $imagePath,
                    'p_status' => $item->p_status ?? 0,
                    'neighborhood_id' => $item->neighborhood_id ?? null,
                    'neighborhood_name' => optional($item->neighborhood)->name ?? '',
                    'auth_wishlist_status' => $item->wishlist()->where('user_id', $id)->exists(),
                    'market_created_at' => datetime_to_elapsed($item->created_at) ?? '',
                    'market_updated_at' => datetime_to_elapsed($item->updated_at) ?? '',
                    'created_at' => $item->created_at,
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
                ];
            });

            $city_id = $user->city_id;
            $state_id = $user->state_id;
            $country_id = $user->country_id;
            $neighborhood_id = $user->neighborhood_id;

            // Get all sponsor posts
            $sponsorPosts = SponsorPost::with(['neighborhoods', 'cities', 'states', 'countries'])
                ->where('status', 1)
                ->orderBy('created_at', 'desc')   // Sort by latest
                ->whereDate('start_date', '<=', $today)   // start ho chuki ho
                ->whereDate('end_date', '>=', $today)
                ->get();

            $sponsorFormatted = [];

            foreach ($sponsorPosts as $sponsorpost) {
                $neighborhood_ids = $sponsorpost->neighborhoods->pluck('id')->toArray();

                // logger()->info("Sponsor Post ID: {$sponsorpost->id}");
                // logger()->info("Sponsor Neighborhoods: " . json_encode($neighborhood_ids));
                // logger()->info("User Neighborhood ID: $neighborhood_id");

                /**
                 * CASE 1: User has neighborhood assigned
                 * → ONLY neighborhood-level sponsor post allowed
                 */
                if (!empty($neighborhood_id)) {

                    if ($sponsorpost->neighborhoods->isNotEmpty()) {
                        $show = $sponsorpost->neighborhoods->contains('id', $neighborhood_id);
                    } else {
                        $show = false; // city/state/country ignore
                    }

                    /**
                     * CASE 2: User has NO neighborhood (fallback)
                     */
                } else {

                    if ($sponsorpost->cities->isNotEmpty()) {
                        $show = $sponsorpost->cities->contains('id', $city_id);
                    } elseif ($sponsorpost->states->isNotEmpty()) {
                        $show = $sponsorpost->states->contains('id', $state_id);
                    } elseif ($sponsorpost->countries->isNotEmpty()) {
                        $show = $sponsorpost->countries->contains('id', $country_id);
                    }
                }

                if ($show) {
                    $sponsorFormatted[] = [
                        "type"           => "Sponsor",
                        "sponsor_id"     => $sponsorpost->id,
                        "caption"        => $sponsorpost->caption,
                        "description"    => $sponsorpost->description,
                        "company"        => $sponsorpost->company_name,
                        "companylink"    => $sponsorpost->url,
                        "externallink"   => $sponsorpost->external_link,
                        "playstorelink"  => $sponsorpost->playstore_url,
                        "pincode"        => $sponsorpost->pincode,
                        "email"          => $sponsorpost->email,
                        "location"       => $sponsorpost->location,
                        "phone"          => $sponsorpost->phone,
                        "sales_team"     => $sponsorpost->sales_team,
                        "service_type"   => $sponsorpost->service_type,
                        "prof_positions" => $sponsorpost->prof_positions,
                        "click_limit"    => $sponsorpost->click_limit,
                        "start_date"     => $sponsorpost->start_date,
                        "end_date"       => $sponsorpost->end_date,
                        "companylogo"    => $host . '/storage/' . $sponsorpost->logo_image,
                        "bannerimage"    => $host . '/storage/' . $sponsorpost->cover_image,
                        "action"         => "View Now",
                        'created_at' => $sponsorpost->created_at,
                    ];
                }
            }

            // DD($formatProduct);

            $mergedData = collect()
                ->merge($formattedPosts)
                ->merge($formattedpolls)
                ->merge($formattedBusinesses)
                ->merge($formattedEvents)
                ->merge($formattedGroups)
                ->merge($formattedWelcomes)
                ->merge($sponsorFormatted)
                ->merge($formatProduct)
                ->sortByDesc(function ($item) {
                    return $item['created_at'] ?? now()->subYears(10);
                })->values();


            // DD($mergedData);

            if ($request->has('search') && $request->search !== '') {
                $search = strtolower($request->search);

                $mergedDatasearch = $mergedData->filter(function ($item) use ($search) {




                    if (isset($item['type'])) {
                        switch ($item['type']) {
                            case 'Post':
                                return str_contains(strtolower($item['post_description'] ?? ''), $search)
                                    || str_contains(strtolower($item['username'] ?? ''), $search)
                                    || str_contains(strtolower($item['neighborhood_name'] ?? ''), $search);
                            case 'Business':
                                return str_contains(strtolower($item['business_title'] ?? ''), $search)
                                    || str_contains(strtolower($item['neighborhood_name'] ?? ''), $search);
                            case 'Market':
                                return str_contains(strtolower($item['p_title'] ?? ''), $search)
                                    || str_contains(strtolower($item['neighborhood_name'] ?? ''), $search);
                            case 'Event':
                                return str_contains(strtolower($item['event_title'] ?? ''), $search)
                                    || str_contains(strtolower($item['event_description'] ?? ''), $search);
                            case 'Group':
                                return str_contains(strtolower($item['group_name'] ?? ''), $search)
                                    || str_contains(strtolower($item['username'] ?? ''), $search);
                            case 'Poll':
                                return str_contains(strtolower($item['poll_title'] ?? ''), $search)
                                    || str_contains(strtolower($item['poll_question'] ?? ''), $search);
                            case 'Welcome':
                                return str_contains(strtolower($item['welcome_msg'] ?? ''), $search)
                                    || str_contains(strtolower($item['username'] ?? ''), $search);
                            case 'Sponsor':
                                return str_contains(strtolower($item['caption'] ?? ''), $search)
                                    || str_contains(strtolower($item['company'] ?? ''), $search);
                            default:
                                return false;
                        }
                    }

                    return false;
                })->values();
                $mergedData = $mergedDatasearch;
            }



            // Inject Sponsor Every 4 Items
            $finalData = [];
            $normalCounter = 0;
            $sponsorIndex = 0;

            foreach ($mergedData as $item) {
                $finalData[] = $item;
                $normalCounter++;

                if ($normalCounter % 4 === 0 && isset($sponsorFormatted[$sponsorIndex])) {
                    $finalData[] = $sponsorFormatted[$sponsorIndex];
                    $sponsorIndex++;
                }
            }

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
                    "announcement" => $announcementFormatted,
                    "my_neighborhood_id" => $user->neighborhood_id,
                    "my_neighborhood" => optional($user->neighborhood)->name ?? '',
                    "verfied_msg" => $verfied_msg,
                    "popup_verified_status" => (int) $user->popup_verified_status,
                    "missmatch_status" => $mismatch_fields_string ?? '',
                    "missmatch_remarks" => $mismatch_remarks ?? '',
                    "await_status" => $user->unverified,
                    "member_count" => $member_count ?? 0,
                    "verified_status" => $user->verified,
                    "inapp_status" => $inapp_status,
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
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'code' => 500,
                'error' => 'Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // public function homeSearch(Request $request)
    // {
    //     $user = Auth::user();
    //     if (!$user) {
    //         return response()->json(['status' => false, 'code' => 401, 'error' => 'Unauthenticated'], 401);
    //     }

    //     $search = $request->input('search', '');
    //     $limit = $request->input('limit', 20);
    //     $page = $request->input('page', 1);
    //     $offset = ($page - 1) * $limit;

    //     // Get user's neighborhood IDs for filtering
    //     $neigh_ids = $user->nearbyNeighborhoods()
    //         ->where('status', 1)
    //         ->pluck('neighborhood_id')
    //         ->toArray();
    //     $neigh_ids[] = $user->neighborhood_id;

    //     // Get reported IDs for exclusion
    //     $reported = PostReport::where('admin_status', 1)->get();
    //     $reportedPostIds = $reported->whereNotNull('post_id')->pluck('post_id')->toArray();
    //     $reportedBusinessIds = $reported->whereNotNull('business_id')->pluck('business_id')->toArray();
    //     $reportedEventIds = $reported->whereNotNull('event_id')->pluck('event_id')->toArray();
    //     $reportedPollIds = $reported->whereNotNull('poll_id')->pluck('poll_id')->toArray();
    //     $reportedGroupIds = $reported->whereNotNull('group_id')->pluck('group_id')->toArray();

    //     // Blocked user IDs
    //     $blockedUserIds = \DB::table('tbl_block_user')
    //         ->where('blocker_userid', $user->id)
    //         ->pluck('blocked_userid')
    //         ->toArray();

    //     // Deactivated user IDs
    //     $deactivatedUserIds = \DB::table('tbl_acc_deactivate')
    //         ->pluck('userid')
    //         ->toArray();

    //     // Search in Posts
    //     $postsQuery = Post::whereIn('neighborhood_id', $neigh_ids)
    //         ->whereNotIn('id', $reportedPostIds)
    //         ->whereNotIn('user_id', $blockedUserIds)
    //         ->whereNotIn('user_id', $deactivatedUserIds)
    //         ->where(function ($q) use ($search) {
    //             $q->where('post_title', 'like', "%$search%")
    //                 ->orWhere('postmsg', 'like', "%$search%");
    //         })
    //         ->where('status', 1);

    //     $marketQuery = Market::whereIn('neighborhood_id', $neigh_ids)
    //         ->whereNotIn('user_id', $blockedUserIds)
    //         ->whereNotIn('user_id', $deactivatedUserIds)
    //         ->where(function ($q) use ($search) {
    //             $q->where('p_title', 'like', "%$search%")
    //                 ->orWhere('p_description', 'like', "%$search%")
    //                 ->orWhere('brand_name', 'like', "%$search%");
    //         })
    //         ->where('p_status', 1);

    //     // Search in Businesses
    //     $businessQuery = Business::whereIn('neighborhood_id', $neigh_ids)
    //         ->whereNotIn('id', $reportedBusinessIds)
    //         ->whereNotIn('user_id', $blockedUserIds)
    //         ->whereNotIn('user_id', $deactivatedUserIds)
    //         ->where(function ($q) use ($search) {
    //             $q->where('business_name', 'like', "%$search%")
    //                 ->orWhere('tag_line', 'like', "%$search%")
    //                 ->orWhere('business_desc', 'like', "%$search%")
    //                 ->orWhere('pincode', 'like', "%$search%");
    //         })
    //         ->where('status', 1);

    //     // Search in Events
    //     $eventsQuery = Event::whereIn('neighborhood_id', $neigh_ids)
    //         ->whereNotIn('id', $reportedEventIds)
    //         ->whereNotIn('user_id', $blockedUserIds)
    //         ->whereNotIn('user_id', $deactivatedUserIds)
    //         ->where(function ($q) use ($search) {
    //             $q->where('title', 'like', "%$search%")
    //                 ->orWhere('event_detail', 'like', "%$search%")
    //                 ->orWhere('addlineone', 'like', "%$search%")
    //                 ->orWhere('addlinetwo', 'like', "%$search%");
    //         })
    //         ->where('status', 1);

    //     // Search in Groups
    //     $groupsQuery = Group::whereIn('neighborhood_id', $neigh_ids)
    //         ->whereNotIn('id', $reportedGroupIds)
    //         ->whereNotIn('user_id', $blockedUserIds)
    //         ->whereNotIn('user_id', $deactivatedUserIds)
    //         ->where(function ($q) use ($search) {
    //             $q->where('groupname', 'like', "%$search%")
    //                 ->orWhere('description', 'like', "%$search%");
    //         })
    //         ->where('status', 1);

    //     // Search in Polls
    //     $pollsQuery = Poll::whereIn('neighborhood_id', $neigh_ids)
    //         ->whereNotIn('id', $reportedPollIds)
    //         ->whereNotIn('user_id', $blockedUserIds)
    //         ->whereNotIn('user_id', $deactivatedUserIds)
    //         ->where(function ($q) use ($search) {
    //             $q->where('title', 'like', "%$search%")
    //                 ->orWhere('poll_ques', 'like', "%$search%");
    //         })
    //         ->where('status', 1);

    //     // Search in Welcome Posts
    //     $welcomesQuery = Welcome::whereHas('user', function ($q) use ($neigh_ids, $blockedUserIds, $deactivatedUserIds) {
    //         $q->whereIn('neighborhood_id', $neigh_ids)
    //             ->whereNotIn('id', $blockedUserIds)
    //             ->whereNotIn('id', $deactivatedUserIds);
    //     })
    //         ->where(function ($q) use ($search) {
    //             $q->where('welcome_msg', 'like', "%$search%"); // adjust field name if different
    //         });

    //     // Get results (pagination can be done after merging arrays)
    //     $posts = $postsQuery->get();
    //     $businesses = $businessQuery->get();
    //     $events = $eventsQuery->get();
    //     $groups = $groupsQuery->get();
    //     $polls = $pollsQuery->get();
    //     $welcomes = $welcomesQuery->get();
    //     $markets = $marketQuery->get();

    //     // Combine all results into one collection (add type to each)
    //     $results = collect();

    //     foreach ($posts as $p) {
    //         $p->type = 'Post';
    //         $results->push($p);
    //     }
    //     foreach ($businesses as $b) {
    //         $b->type = 'Business';
    //         $results->push($b);
    //     }
    //     foreach ($events as $e) {
    //         $e->type = 'Event';
    //         $results->push($e);
    //     }
    //     foreach ($groups as $g) {
    //         $g->type = 'Group';
    //         $results->push($g);
    //     }
    //     foreach ($polls as $pl) {
    //         $pl->type = 'Poll';
    //         $results->push($pl);
    //     }
    //     foreach ($welcomes as $w) {
    //         $w->type = 'Welcome';
    //         $results->push($w);
    //     }
    //     foreach ($markets as $m) {
    //         $m->type = 'Market';
    //         $results->push($m);
    //     }
    //     // Sort by created_at desc
    //     $results = $results->sortByDesc(function ($item) {
    //         return $item->created_at ?? now();
    //     })->values();

    //     // dd($results);

    //     // Pagination manually
    //     $pagedResults = $results->slice($offset, $limit)->values();

    //     return response()->json([
    //         'status' => true,
    //         'code' => 200,
    //         'total' => $results->count(),
    //         'data' => $pagedResults,
    //     ]);
    // }
}
