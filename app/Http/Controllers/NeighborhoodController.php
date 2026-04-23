<?php

namespace App\Http\Controllers;

use Exception;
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
use App\Models\NearbyNeighborhood;
use App\Models\DefaultNearbyNeighborhood;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use App\Models\Business;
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
use App\Models\AppSetting;
use Illuminate\Support\Facades\Http;
use App\Models\UserCurrentLocation;
use Illuminate\Support\Facades\DB;
use App\Services\MailService;
use App\Models\Awaiting;
use App\Models\UserFlowLog;

class NeighborhoodController extends Controller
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

    public function myneighborhood(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'neigh_id' => 'nullable|int'
        ]);

        $neigh_id = $request->input('neigh_id');

        $appdata = AppSetting::where('app_id', 1)->first();
        $cover_image = $appdata->cover_image_path;
        $host = request()->getSchemeAndHttpHost();


        $cover_image = $host . '/storage/' . $cover_image;

        $exist = Neighborhood::find($neigh_id);

        if ($neigh_id) {
            if (!$exist) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'Neighbourhood id dose not exist',
                ], 404);
            }
            $neighborhoods = Neighborhood::with('posts', 'groups', 'polls', 'events', 'businesses', 'users')->find($neigh_id);

            $authneighborhoods = Neighborhood::with('posts', 'groups', 'polls', 'events', 'businesses', 'users', 'nearbyNeighborhoods')->find($user->neighborhood_id);

            $memberCount = $authneighborhoods->verifiedUsers()->count();

            $auth_neighborhoods = [
                'id' => $authneighborhoods->id,
                'status' => 2,
                'nearbyneighbour' => $authneighborhoods->name,
                'members_count' => $memberCount
            ];



            $postcount = count($neighborhoods->posts) ?? 0;
            $groups = count($neighborhoods->groups) ?? 0;
            $polls = count($neighborhoods->polls) ?? 0;
            $events = count($neighborhoods->events) ?? 0;
            $businesses = 0;
            $businesses_data = $neighborhoods->businesses;
            foreach ($businesses_data as $bd) {
                if ($bd->status == 1 & $bd->active_status == 1) {
                    $businesses++;
                }
            }


            $users = $neighborhoods->users()
                ->where('verified', 1)
                ->count();


            $nearbyneighborhoods = NearbyNeighborhood::where('user_id', $user->id)->get();

            $data_nbh = [];
            $tot_near_by_members = 0;

            if ($nearbyneighborhoods->isNotEmpty()) {

                foreach ($nearbyneighborhoods as $nbh) {

                    // neighborhood fetch
                    $nearneighborhoods = Neighborhood::with([
                        'posts',
                        'groups',
                        'polls',
                        'events',
                        'businesses',
                        'users',
                        'nearbyNeighborhoods'
                    ])->find($nbh->neighborhood_id);

                    // 🚨 agar neighborhood hi nahi mila to skip
                    if (!$nearneighborhoods) {
                        continue;
                    }

                    $memberCount = $nearneighborhoods->users()->where('verified', 1)->count();


                    $data_nbh[] = [
                        'id'               => $nbh->id,
                        'neighbourhood_id' => $nearneighborhoods->id,
                        'status'           => (int) $nbh->status,
                        'nearbyneighbour'  => $nearneighborhoods->name,
                        'members_count'    => $memberCount,
                    ];

                    $tot_near_by_members += $memberCount;
                }
            }

            $fromateddata = [
                'neighbrhood_name' => $neighborhoods->name,
                'neary_by_memebers_count' => $tot_near_by_members,
                'members_count' => $users,
                'group_count' => $groups,
                'event_count' => $events,
                'poll_count' => $polls,
                'business_count' => $businesses,
                'post_count' => $postcount,
                'cover_image' => $cover_image,
                'nearby_neighborhoods' => $data_nbh,
                'auth_neighbourhood' => $auth_neighborhoods,
            ];

            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'verified_status' => $user->verified,
                'data' => $fromateddata
            ];

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'data' => self::encryptdata($data)
            ]);
        } else {

            $neighborhoods = Neighborhood::with('posts', 'groups', 'polls', 'events', 'businesses', 'users', 'nearbyNeighborhoods')->find($user->neighborhood_id);

            $memberCount = $neighborhoods->verifiedUsers()->count();

            $auth_neighborhoods = [
                'id' => $neighborhoods->id,
                'status' => 2,
                'nearbyneighbour' => $neighborhoods->name,
                'members_count' => $memberCount
            ];

            $postcount = count($neighborhoods->posts) ?? 0;
            $groups = count($neighborhoods->groups) ?? 0;
            $polls = count($neighborhoods->polls) ?? 0;
            $events = count($neighborhoods->events) ?? 0;

            $businesses = 0;

            $businesses_data = $neighborhoods->businesses;

            foreach ($businesses_data as $bd) {
                if ($bd->status == 1 & $bd->active_status == 1) {
                    $businesses++;
                }
            }

            // $users = 0;
            // $users_data = $neighborhoods->users;
            // foreach ($users_data as $ud) {
            //     if ($ud->verified == 1) {
            //         $users++;
            //     }
            // }

            $users = $neighborhoods->users()
                ->where('verified', 1)
                ->count();

            // $nearbyneighborhoods = NearbyNeighborhood::where('user_id', $user->id)->get();

            $nearbyneighborhoods = NearbyNeighborhood::where('user_id', $user->id)->get();

            $data_nbh = [];
            $tot_near_by_members = 0;

            if ($nearbyneighborhoods->isNotEmpty()) {

                foreach ($nearbyneighborhoods as $nbh) {

                    // neighborhood fetch
                    $nearneighborhoods = Neighborhood::with([
                        'posts',
                        'groups',
                        'polls',
                        'events',
                        'businesses',
                        'users',
                        'nearbyNeighborhoods'
                    ])->find($nbh->neighborhood_id);

                    // 🚨 agar neighborhood hi nahi mila to skip
                    if (!$nearneighborhoods) {
                        continue;
                    }

                    $memberCount = $nearneighborhoods->users()->where('verified', 1)->count();

                    $data_nbh[] = [
                        'id'               => $nbh->id,
                        'neighbourhood_id' => $nearneighborhoods->id,
                        'status'           => (int) $nbh->status,
                        'nearbyneighbour'  => $nearneighborhoods->name,
                        'members_count'    => $memberCount,
                    ];

                    $tot_near_by_members += $memberCount;
                }
            }

            $fromateddata = [
                'neighbrhood_name' => $neighborhoods->name,
                'neary_by_memebers_count' => $tot_near_by_members,
                'members_count' => $users,
                'group_count' => $groups,
                'event_count' => $events,
                'poll_count' => $polls,
                'business_count' => $businesses,
                'post_count' => $postcount,
                'cover_image' => $cover_image,
                'nearby_neighborhoods' => $data_nbh,
                'auth_neighbourhood' => $auth_neighborhoods,
            ];

            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'verified_status' => $user->verified,
                'data' => $fromateddata
            ];

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'data' => self::encryptdata($data)
            ]);
        }
    }

    public function myneighborhoodNew(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'neigh_id' => 'nullable|int'
        ]);

        $neigh_id = $request->input('neigh_id');

        $appdata = AppSetting::where('app_id', 1)->first();
        $cover_image = $appdata->cover_image_path;
        $host = request()->getSchemeAndHttpHost();


        $cover_image = $host . '/storage/' . $cover_image;

        $exist = Neighborhood::find($neigh_id);

        if ($neigh_id) {
            if (!$exist) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'Neighbourhood id dose not exist',
                ], 404);
            }
            $neighborhoods = Neighborhood::with('posts', 'groups', 'polls', 'events', 'businesses', 'users')->find($neigh_id);

            $authneighborhoods = Neighborhood::with('posts', 'groups', 'polls', 'events', 'businesses', 'users', 'nearbyNeighborhoods')->find($user->neighborhood_id);

            $memberCount = $authneighborhoods->users()->count();

            $auth_neighborhoods = [
                'id' => $authneighborhoods->id,
                'status' => 2,
                'nearbyneighbour' => $authneighborhoods->name,
                'members_count' => $memberCount
            ];



            $postcount = count($neighborhoods->posts) ?? 0;
            $groups = count($neighborhoods->groups) ?? 0;
            $polls = count($neighborhoods->polls) ?? 0;
            $events = count($neighborhoods->events) ?? 0;
            $businesses = 0;
            $businesses_data = $neighborhoods->businesses;
            foreach ($businesses_data as $bd) {
                if ($bd->status == 1 & $bd->active_status == 1) {
                    $businesses++;
                }
            }


            $users = $neighborhoods->users()

                ->count();


            $nearbyneighborhoods = NearbyNeighborhood::where('user_id', $user->id)->get();

            $data_nbh = [];
            $tot_near_by_members = 0;

            if ($nearbyneighborhoods->isNotEmpty()) {

                foreach ($nearbyneighborhoods as $nbh) {

                    // neighborhood fetch
                    $nearneighborhoods = Neighborhood::with([
                        'posts',
                        'groups',
                        'polls',
                        'events',
                        'businesses',
                        'users',
                        'nearbyNeighborhoods'
                    ])->find($nbh->neighborhood_id);

                    // 🚨 agar neighborhood hi nahi mila to skip
                    if (!$nearneighborhoods) {
                        continue;
                    }

                    $memberCount = $nearneighborhoods->users()->where('verified', 1)->count();


                    $data_nbh[] = [
                        'id'               => $nbh->id,
                        'neighbourhood_id' => $nearneighborhoods->id,
                        'status'           => (int) $nbh->status,
                        'nearbyneighbour'  => $nearneighborhoods->name,
                        'members_count'    => $memberCount,
                    ];

                    $tot_near_by_members += $memberCount;
                }
            }

            $fromateddata = [
                'neighbrhood_name' => $neighborhoods->name,
                'neary_by_memebers_count' => $tot_near_by_members,
                'members_count' => $users,
                'group_count' => $groups,
                'event_count' => $events,
                'poll_count' => $polls,
                'business_count' => $businesses,
                'post_count' => $postcount,
                'cover_image' => $cover_image,
                'nearby_neighborhoods' => $data_nbh,
                'auth_neighbourhood' => $auth_neighborhoods,
            ];

            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'verified_status' => $user->verified,
                'data' => $fromateddata
            ];

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'data' => self::encryptdata($data)
            ]);
        } else {

            $neighborhoods = Neighborhood::with('posts', 'groups', 'polls', 'events', 'businesses', 'users', 'nearbyNeighborhoods')->find($user->neighborhood_id);

            $memberCount = $neighborhoods->users()->count();

            $auth_neighborhoods = [
                'id' => $neighborhoods->id,
                'status' => 2,
                'nearbyneighbour' => $neighborhoods->name,
                'members_count' => $memberCount
            ];

            $postcount = count($neighborhoods->posts) ?? 0;
            $groups = count($neighborhoods->groups) ?? 0;
            $polls = count($neighborhoods->polls) ?? 0;
            $events = count($neighborhoods->events) ?? 0;

            $businesses = 0;

            $businesses_data = $neighborhoods->businesses;

            foreach ($businesses_data as $bd) {
                if ($bd->status == 1 & $bd->active_status == 1) {
                    $businesses++;
                }
            }

            // $users = 0;
            // $users_data = $neighborhoods->users;
            // foreach ($users_data as $ud) {
            //     if ($ud->verified == 1) {
            //         $users++;
            //     }
            // }

            $users = $neighborhoods->users()

                ->count();

            // $nearbyneighborhoods = NearbyNeighborhood::where('user_id', $user->id)->get();

            $nearbyneighborhoods = NearbyNeighborhood::where('user_id', $user->id)->get();

            $data_nbh = [];
            $tot_near_by_members = 0;

            if ($nearbyneighborhoods->isNotEmpty()) {

                foreach ($nearbyneighborhoods as $nbh) {

                    // neighborhood fetch
                    $nearneighborhoods = Neighborhood::with([
                        'posts',
                        'groups',
                        'polls',
                        'events',
                        'businesses',
                        'users',
                        'nearbyNeighborhoods'
                    ])->find($nbh->neighborhood_id);

                    // 🚨 agar neighborhood hi nahi mila to skip
                    if (!$nearneighborhoods) {
                        continue;
                    }

                    $memberCount = $nearneighborhoods->users()->count();

                    $data_nbh[] = [
                        'id'               => $nbh->id,
                        'neighbourhood_id' => $nearneighborhoods->id,
                        'status'           => (int) $nbh->status,
                        'nearbyneighbour'  => $nearneighborhoods->name,
                        'members_count'    => $memberCount,
                    ];

                    $tot_near_by_members += $memberCount;
                }
            }

            $fromateddata = [
                'neighbrhood_name' => $neighborhoods->name,
                'neary_by_memebers_count' => $tot_near_by_members,
                'members_count' => $users,
                'group_count' => $groups,
                'event_count' => $events,
                'poll_count' => $polls,
                'business_count' => $businesses,
                'post_count' => $postcount,
                'cover_image' => $cover_image,
                'nearby_neighborhoods' => $data_nbh,
                'auth_neighbourhood' => $auth_neighborhoods,
            ];

            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'verified_status' => $user->verified,
                'data' => $fromateddata
            ];

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'data' => self::encryptdata($data)
            ]);
        }
    }


    public function myneighborhoodold(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'neigh_id' => 'nullable|int'
        ]);

        $neigh_id = $request->input('neigh_id');

        $appdata = AppSetting::where('app_id', 1)->first();
        $cover_image = $appdata->cover_image_path;
        $host = request()->getSchemeAndHttpHost();


        $cover_image = $host . '/storage/' . $cover_image;

        $exist = Neighborhood::find($neigh_id);

        if ($neigh_id) {
            if (!$exist) {
                return response()->json([
                    'status' => false,
                    'code' => 404,
                    'error' => 'Neighbourhood id dose not exist',
                ], 404);
            }
            $neighborhoods = Neighborhood::with('posts', 'groups', 'polls', 'events', 'businesses', 'users')->find($neigh_id);

            $authneighborhoods = Neighborhood::with('posts', 'groups', 'polls', 'events', 'businesses', 'users', 'nearbyNeighborhoods')->find($user->neighborhood_id);

            $auth_neighborhoods = [
                'id' => $authneighborhoods->id,
                'status' => 2,
                'nearbyneighbour' => $authneighborhoods->name,
                'members_count' => count($authneighborhoods->users)
            ];

            $postcount = count($neighborhoods->posts) ?? 0;
            $groups = count($neighborhoods->groups) ?? 0;
            $polls = count($neighborhoods->polls) ?? 0;
            $events = count($neighborhoods->events) ?? 0;
            $businesses = 0;
            $businesses_data = $neighborhoods->businesses;
            foreach ($businesses_data as $bd) {
                if ($bd->status == 1 & $bd->active_status == 1) {
                    $businesses++;
                }
            }


            $users = 0;
            $users_data = $neighborhoods->users;
            foreach ($users_data as $ud) {
                if ($ud->verified == 1) {
                    $users++;
                }
            }

            $nearbyneighborhoods = NearbyNeighborhood::where('user_id', $user->id)->get();

            $data_nbh = [];
            $tot_near_by_members = 0;
            foreach ($nearbyneighborhoods as $nbh) {

                $nearneighborhoods = Neighborhood::with('posts', 'groups', 'polls', 'events', 'businesses', 'users', 'nearbyNeighborhoods')->find($nbh->neighborhood_id);

                $verifiedMembersCount = $nearneighborhoods->users->where('verified', 1)->count();
                $data_nbh[] = [
                    'id' => $nbh->id,
                    'neighbourhood_id' => $nearneighborhoods->id,
                    'status' => (int) $nbh->getAttributes()['status'],
                    'nearbyneighbour' => $nearneighborhoods->name,
                    'members_count' =>  $verifiedMembersCount
                ];

                $tot_near_by_members += $verifiedMembersCount;
            }

            $fromateddata = [
                'neighbrhood_name' => $neighborhoods->name,
                'neary_by_memebers_count' => $tot_near_by_members,
                'members_count' => $users,
                'group_count' => $groups,
                'event_count' => $events,
                'poll_count' => $polls,
                'business_count' => $businesses,
                'post_count' => $postcount,
                'cover_image' => $cover_image,
                'nearby_neighborhoods' => $data_nbh,
                'auth_neighbourhood' => $auth_neighborhoods,
            ];

            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'verified_status' => $user->verified,
                'data' => $fromateddata
            ];

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'data' => self::encryptdata($data)
            ]);
        } else {

            $neighborhoods = Neighborhood::with('posts', 'groups', 'polls', 'events', 'businesses', 'users', 'nearbyNeighborhoods')->find($user->neighborhood_id);

            $auth_neighborhoods = [
                'id' => $neighborhoods->id,
                'status' => 2,
                'nearbyneighbour' => $neighborhoods->name,
                'members_count' => count($neighborhoods->users)
            ];

            $postcount = count($neighborhoods->posts) ?? 0;
            $groups = count($neighborhoods->groups) ?? 0;
            $polls = count($neighborhoods->polls) ?? 0;
            $events = count($neighborhoods->events) ?? 0;

            $businesses = 0;

            $businesses_data = $neighborhoods->businesses;

            foreach ($businesses_data as $bd) {
                if ($bd->status == 1 & $bd->active_status == 1) {
                    $businesses++;
                }
            }

            $users = 0;
            $users_data = $neighborhoods->users;
            foreach ($users_data as $ud) {
                if ($ud->verified == 1) {
                    $users++;
                }
            }

            $nearbyneighborhoods = NearbyNeighborhood::where('user_id', $user->id)->get();

            $data_nbh = [];
            $tot_near_by_members = 0;
            foreach ($nearbyneighborhoods as $nbh) {

                $nearneighborhoods = Neighborhood::with('posts', 'groups', 'polls', 'events', 'businesses', 'users', 'nearbyNeighborhoods')->find($nbh->neighborhood_id);

                $data_nbh[] = [
                    'id' => $nbh->id,
                    'neighbourhood_id' => $nearneighborhoods->id,
                    'status' => (int) $nbh->getAttributes()['status'],
                    'nearbyneighbour' => $nearneighborhoods->name,
                    'members_count' => count($nearneighborhoods->users)
                ];

                $tot_near_by_members += count($nearneighborhoods->users);
            }

            $fromateddata = [
                'neighbrhood_name' => $neighborhoods->name,
                'neary_by_memebers_count' => $tot_near_by_members,
                'members_count' => $users,
                'group_count' => $groups,
                'event_count' => $events,
                'poll_count' => $polls,
                'business_count' => $businesses,
                'post_count' => $postcount,
                'cover_image' => $cover_image,
                'nearby_neighborhoods' => $data_nbh,
                'auth_neighbourhood' => $auth_neighborhoods,
            ];

            $data = [
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'verified_status' => $user->verified,
                'data' => $fromateddata
            ];

            return response()->json([
                'status' => true,
                'code' => 200,
                'message' => 'success',
                'data' => self::encryptdata($data)
            ]);
        }
    }

    public function change_nearbystatus(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'neigh_id' => 'required|int',
        ]);

        $neigh_id = $request->input('neigh_id');

        // Fixing the query with proper 'where' conditions
        $data_nbh = NearbyNeighborhood::where('id', $neigh_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$data_nbh) {
            return response()->json([
                'status' => false,
                'code' => 404,
                'error' => 'No nearby neighborhood found!',

            ], 404);
        }

        // Use == for comparison (not =)
        if ($data_nbh->status == 0) {
            $data_nbh->status = 1;
        } else {
            $data_nbh->status = 0;
        }

        $data_nbh->save();

        return response()->json([
            'status' => true,
            'code' => 200,
            'message' => 'Nearby neighborhood status updated successfully'
        ], 200);
    }


    public function CurrentLocation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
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
        $lati  = $request->latitude;
        $longi = $request->longitude;
        $radius = 1.7;
        $earthRadius = 6371;

        /* ---------------------------------------------------------
     STEP 1: CHECK IN DB
    --------------------------------------------------------- */

        $latRange = $radius / 111;
        $lonRange = $radius / (111 * cos(deg2rad($lati)));

        $neighborhoods = Neighborhood::select(
            'id',
            'name',
            'latitude',
            'longitude',
            'city_id',
            'state_id',
            'country_id',
            'pincode',
            'area',
            'geo_address'
        )
            ->whereBetween('latitude', [$lati - $latRange, $lati + $latRange])
            ->whereBetween('longitude', [$longi - $lonRange, $longi + $lonRange])
            ->with('city', 'state')
            ->selectRaw("
            (2 * $earthRadius * ASIN(
                SQRT(
                    POWER(SIN(RADIANS((latitude - ?)/2)), 2) +
                    COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                    POWER(SIN(RADIANS((longitude - ?)/2)), 2)
                )
            )) AS distance
        ", [$lati, $lati, $longi])
            ->having('distance', '<=', $radius)
            ->orderBy('distance', 'asc')
            ->limit(2)
            ->get();

        /* ---------------------------------------------------------
     IF DB FOUND → SAVE + RETURN
    --------------------------------------------------------- */
        if (!$neighborhoods->isEmpty()) {

            UserCurrentLocation::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'latitude'   => $lati,
                    'longitude'  => $longi,
                    'address'    => $neighborhoods[0]->geo_address ?? "",
                    'area'       => $neighborhoods[0]->area ?? "",
                    'city_id'    => $neighborhoods[0]->city_id ?: null,
                    'state_id'   => $neighborhoods[0]->state_id ?: null,
                    'country_id' => $neighborhoods[0]->country_id ?: null,
                    'pincode'    => $neighborhoods[0]->pincode ?? "",
                ]
            );

            $formatted = $neighborhoods->map(function ($item) use ($lati, $longi) {
                return [
                    'neighbourhood_id'   => $item->id,
                    'neighbourhood_name' => $item->name,
                    'distance_km'        => round($item->distance, 3),
                    'latitude'           => $lati,
                    'longitude'          => $longi,
                    'state'              => optional($item->state)->name ?? "",
                    'city'               => optional($item->city)->name ?? "",
                    'pincode'            => $item->pincode ?? "",
                ];
            });

            $response = [
                'status' => true,
                'code'   => 200,
                'message' => 'success',
                'data'    => $formatted,
            ];

            return response()->json([
                'status' => true,
                'code'   => 200,
                'message' => 'success',
                'data' => self::encryptdata($response),
            ], 200);
        }

        /* ---------------------------------------------------------
     STEP 2: GOOGLE API
    --------------------------------------------------------- */

        $apiKey = config('services.google_maps.key');
        $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

        $address = "";
        $area = "";
        $cityName = "";
        $stateName = "";
        $countryName = "";
        $pincode = "";

        $response = Http::get($url);

        if ($response->ok()) {
            $geoData = $response->json();

            if (!empty($geoData['results'][0])) {

                $address = $geoData['results'][0]['formatted_address'] ?? "";

                foreach ($geoData['results'][0]['address_components'] as $comp) {
                    $types = $comp['types'];

                    if (in_array('sublocality_level_1', $types)) $area = $comp['long_name'];

                    // FIX: multiple city sources
                    if (
                        in_array('locality', $types) ||
                        in_array('administrative_area_level_2', $types)
                    ) {
                        $cityName = $comp['long_name'];
                    }

                    if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                    if (in_array('country', $types)) $countryName = $comp['long_name'];
                    if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                }
            }
        }

        if ($cityName == "Delhi") {
            $cityName = "New Delhi";
        }

        $city    = City::where('name', $cityName)->first();
        $state   = State::where('name', $stateName)->first();
        $country = Country::where('name', $countryName)->first();

        /* SAVE CURRENT LOCATION (NULL BASED) */
        UserCurrentLocation::updateOrCreate(
            ['user_id' => $user->id],
            [
                'latitude'   => $lati,
                'longitude'  => $longi,
                'address'    => $address,
                'area'       => $area ?: "",
                'city_id'    => $city?->id ?: null,
                'state_id'   => $state?->id ?: null,
                'country_id' => $country?->id ?: null,
                'pincode'    => $pincode ?: "",
            ]
        );

        /* ---------------------------------------------------------
       STEP 2: IF DB NOT FOUND → NOW CALL GOOGLE API
    --------------------------------------------------------- */

        $apiKey = config('services.google_maps.key');
        $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

        $area = null;
        $cityName = null;
        $stateName = null;
        $countryName = null;
        $pincode = null;

        $response = Http::get($url);



        if ($response->ok()) {
            $geoData = $response->json();

            if (!empty($geoData['results'][0])) {
                foreach ($geoData['results'][0]['address_components'] as $comp) {
                    $types = $comp['types'];

                    if (in_array('sublocality_level_1', $types)) $area = $comp['long_name'];
                    if (in_array('locality', $types)) $cityName = $comp['long_name'];
                    if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                    if (in_array('country', $types)) $countryName = $comp['long_name'];
                    if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                }
            }
        }

        if ($cityName == "Delhi") {
            $cityName = "New Delhi";
        }

        $city = City::where('name', $cityName)->first() ?: null;

        // --------------------------------------------------
        // TEMP FALLBACK: GOOGLE AREA → DB SEARCH (LIKE QUERY)
        // --------------------------------------------------

        if ($area || $cityName) {

            $searchTerm = strtolower(trim($area ?: $cityName));
            $fallbackQuery = strtolower(trim($area ?: $cityName));

            $cleanQuery = $fallbackQuery;

            // CLEANING
            $clean = preg_replace('/[^a-z0-9 ]/', ' ', $cleanQuery);
            $clean = preg_replace('/\s+/', ' ', $clean);

            // Roman
            $clean = str_replace(
                [' i ', ' ii ', ' iii ', ' iv ', ' v '],
                [' 1 ', ' 2 ', ' 3 ', ' 4 ', ' 5 '],
                $clean
            );

            // GK handler
            if (preg_match('/\bgk[ ]*\d*\b/', $clean)) {
                $clean = preg_replace('/gk\s*([0-9]+)/i', 'gk $1', $clean);
                $clean = preg_replace('/\bgk\b/i', 'greater kailash', $clean);
            }

            // letter + number spacing
            $clean = preg_replace('/([a-z]+)\s*([0-9]+)/', '$1 $2', $clean);

            $cleanQuery = trim($clean);

            $words = preg_split('/\s+/', $cleanQuery);
            $wordCount = count($words);

            $combinations = [];
            for ($i = 0; $i < $wordCount; $i++) {
                for ($j = $i; $j < $wordCount; $j++) {
                    $combinations[] = implode(' ', array_slice($words, $i, $j - $i + 1));
                }
            }
            $combinations = array_unique($combinations);

            // Roman auto-match
            $romanMap = [
                '1' => ['1', 'i'],
                '2' => ['2', 'ii'],
                '3' => ['3', 'iii'],
                '4' => ['4', 'iv'],
                '5' => ['5', 'v'],
            ];

            $romanMatches = [];
            if (preg_match('/([0-9]+)/', $cleanQuery, $m)) {
                $number = $m[1];
                $textOnly = trim(str_replace($number, '', $cleanQuery));

                if (isset($romanMap[$number])) {
                    foreach ($romanMap[$number] as $r) {
                        $romanMatches[] = trim($textOnly . ' ' . $r);
                    }
                }
            }

            $allCombinations = array_unique(array_merge($combinations, $romanMatches));


            $fallbackNeighborhoods = Neighborhood::with(['city', 'state'])
                ->where(function ($q) use ($cleanQuery, $allCombinations) {

                    // Exact + Roman
                    $q->where(function ($sub) use ($allCombinations) {
                        foreach ($allCombinations as $combo) {
                            $sub->orWhereRaw('LOWER(name) = ?', [$combo])
                                ->orWhereRaw('LOWER(area) = ?', [$combo])
                                ->orWhereRaw('LOWER(geo_address) = ?', [$combo]);
                        }
                    })

                        // Partial
                        ->orWhere(function ($sub) use ($cleanQuery) {
                            $sub->whereRaw('LOWER(name) LIKE ?', ["{$cleanQuery}%"])
                                ->orWhereRaw('LOWER(area) LIKE ?', ["{$cleanQuery}%"])
                                ->orWhereRaw('LOWER(geo_address) LIKE ?', ["{$cleanQuery}%"])
                                ->orWhereRaw('LOWER(name) LIKE ?', ["%{$cleanQuery}%"])
                                ->orWhereRaw('LOWER(area) LIKE ?', ["%{$cleanQuery}%"])
                                ->orWhereRaw('LOWER(geo_address) LIKE ?', ["%{$cleanQuery}%"]);
                        });
                })
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderByRaw("
        CASE
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(name) = LOWER('{$c}') THEN 1")->implode(' ') . "
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(area) = LOWER('{$c}') THEN 2")->implode(' ') . "
            WHEN LOWER(name) LIKE LOWER(?) THEN 3
            WHEN LOWER(area) LIKE LOWER(?) THEN 4
            ELSE 5
        END
    ", ["{$cleanQuery}%", "{$cleanQuery}%"])
                ->limit(10)
                ->get();

            if ($fallbackNeighborhoods->isNotEmpty()) {

                $formatted = $fallbackNeighborhoods->map(function ($item) use ($lati, $longi, $earthRadius) {

                    // distance nikal rahe hain SAME format ke liye
                    $distance = (2 * $earthRadius * asin(sqrt(
                        pow(sin(deg2rad($item->latitude - $lati) / 2), 2) +
                            cos(deg2rad($lati)) * cos(deg2rad($item->latitude)) *
                            pow(sin(deg2rad($item->longitude - $longi) / 2), 2)
                    )));

                    return [
                        'neighbourhood_id'   => $item->id,
                        'neighbourhood_name' => $item->name,
                        'distance_km'        => round($distance, 3),
                        'latitude'           => $item->latitude,
                        'longitude'          => $item->longitude,
                        'state'              => optional($item->state)->name ?? "",
                        'city'               => optional($item->city)->name ?? "",
                        'pincode'            => $item->pincode ?? "",
                    ];
                });

                $response = [
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data'   => $formatted,
                ];

                return response()->json([
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data'   => self::encryptdata($response),
                ], 200);
            }
        }

        /* ---------------------------------------------------------
        STEP 3: CITY EXIST CHECK
        --------------------------------------------------------- */

        $cityExist = $city ? Neighborhood::where('city_id', $city->id)->exists() : false;

        $notfound = [
            'status' => true,
            'code'   => 404,
            'data'   => [
                'neighbourhood_id' => 0,
                'area'      => $area,
                'latitude'  => $lati,
                'longitude' => $longi,
                'pincode'   => $pincode,
            ],
        ];

        $notfound = self::encryptdata($notfound);

        if ($cityExist) {
            return response()->json([
                'status' => false,
                'code'   => 404,
                'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet.',
                'data' => $notfound
            ], 200);
        }

        return response()->json([
            'status' => false,
            'code' => 200,
            'message' => 'We aren’t in your city yet. We plan to be there soon!',
            'data' => $notfound
        ], 200);
    }


    public function CurrentLocationManual(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'current_locate' => 'required|in:1,0',
            'profile' => 'nullable|in:1'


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
        $current = $request->current_locate;

        if ($current == 1) {
            $lati  = $request->latitude;
            $longi = $request->longitude;
            $radius = 1.0;
            $earthRadius = 6371;


            $restrictedAreas = [
                'chirag',        // broad
                'chirag delhi',  // exact
                'khanpur',
                // future:
                // 'okhla',
                // 'seelampur',
            ];

            $apiKey = config('services.google_maps.key');
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

            $googleText = '';

            $geoRes = Http::get($url);

            if ($geoRes->ok()) {
                $geo = $geoRes->json();

                if (!empty($geo['results'])) {
                    foreach ($geo['results'] as $result) {

                        // formatted address
                        if (!empty($result['formatted_address'])) {
                            $googleText .= ' ' . strtolower($result['formatted_address']);
                        }

                        // address components
                        if (!empty($result['address_components'])) {
                            foreach ($result['address_components'] as $comp) {
                                $googleText .= ' ' . strtolower($comp['long_name']);
                                $googleText .= ' ' . strtolower($comp['short_name']);
                            }
                        }
                    }
                }
            }

            /* --------------------------------------------------
            BROAD MATCH (NO ESCAPE)
            -------------------------------------------------- */
            foreach ($restrictedAreas as $blocked) {
                if (str_contains($googleText, strtolower($blocked))) {

                    $notfound = self::encryptdata([
                        'status' => true,
                        'code'   => 404,
                        'data'   => [
                            'neighbourhood_id' => 0,
                            'area'      => $blocked,
                            'latitude'  => $lati,
                            'longitude' => $longi,
                            'pincode'   => $pincode ?? '',
                        ],
                    ]);

                    return response()->json([
                        'status'  => false,
                        'code'    => 404,
                        'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                        'data'    => $notfound,
                    ], 200);
                }
            }

            /* ---------------------------------------------------------
                 STEP 1: CHECK IN DB
            --------------------------------------------------------- */

            $latRange = $radius / 111;
            $lonRange = $radius / (111 * cos(deg2rad($lati)));

            $neighborhoods = Neighborhood::select(
                'id',
                'name',
                'latitude',
                'longitude',
                'city_id',
                'state_id',
                'country_id',
                'pincode',
                'area',
                'geo_address'
            )
                ->whereBetween('latitude', [$lati - $latRange, $lati + $latRange])
                ->whereBetween('longitude', [$longi - $lonRange, $longi + $lonRange])
                ->with('city', 'state')
                ->selectRaw("
            (2 * $earthRadius * ASIN(
                SQRT(
                    POWER(SIN(RADIANS((latitude - ?)/2)), 2) +
                    COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                    POWER(SIN(RADIANS((longitude - ?)/2)), 2)
                )
            )) AS distance
        ", [$lati, $lati, $longi])
                ->having('distance', '<=', $radius)
                ->orderBy('distance', 'asc')
                ->limit(1)
                ->get();

            /* ---------------------------------------------------------
     IF DB FOUND → SAVE + RETURN
    --------------------------------------------------------- */
            if (!$neighborhoods->isEmpty()) {
                if ($request->profile != 1) {
                    UserCurrentLocation::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'latitude'   => $lati,
                            'longitude'  => $longi,
                            'address'    => $neighborhoods[0]->geo_address ?? "",
                            'area'       => $neighborhoods[0]->area ?? "",
                            'city_id'    => $neighborhoods[0]->city_id ?: null,
                            'state_id'   => $neighborhoods[0]->state_id ?: null,
                            'country_id' => $neighborhoods[0]->country_id ?: null,
                            'pincode'    => $neighborhoods[0]->pincode ?? "",
                        ]
                    );
                }
                $formatted = $neighborhoods->map(function ($item) use ($lati, $longi) {
                    return [
                        'neighbourhood_id'   => $item->id,
                        'neighbourhood_name' => $item->name,
                        'distance_km'        => round($item->distance, 3),
                        'latitude'           => $lati,
                        'longitude'          => $longi,
                        'state'              => optional($item->state)->name ?? "",
                        'city'               => optional($item->city)->name ?? "",
                        'pincode'            => $item->pincode ?? "",
                    ];
                });

                $response = [
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data'    => $formatted,
                ];

                return response()->json([
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data' => self::encryptdata($response),
                ], 200);
            }

            /* ---------------------------------------------------------
     STEP 2: GOOGLE API
    --------------------------------------------------------- */

            $apiKey = config('services.google_maps.key');
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

            $address = "";
            $area = "";
            $cityName = "";
            $stateName = "";
            $countryName = "";
            $pincode = "";

            $response = Http::get($url);

            if ($response->ok()) {
                $geoData = $response->json();

                if (!empty($geoData['results'][0])) {

                    $address = $geoData['results'][0]['formatted_address'] ?? "";

                    foreach ($geoData['results'][0]['address_components'] as $comp) {
                        $types = $comp['types'];

                        if (in_array('sublocality_level_1', $types)) $area = $comp['long_name'];

                        // FIX: multiple city sources
                        if (
                            in_array('locality', $types) ||
                            in_array('administrative_area_level_2', $types)
                        ) {
                            $cityName = $comp['long_name'];
                        }

                        if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                        if (in_array('country', $types)) $countryName = $comp['long_name'];
                        if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                    }
                }
            }

            if ($cityName == "Delhi") {
                $cityName = "New Delhi";
            } elseif ($cityName == 'Gurugram') {
                $cityName = "gurgaon";
            }

            $city    = City::where('name', $cityName)->first();
            $state   = State::where('name', $stateName)->first();
            $country = Country::where('name', $countryName)->first();

            /* SAVE CURRENT LOCATION (NULL BASED) */
            if ($request->profile != 1) {
                UserCurrentLocation::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'latitude'   => $lati,
                        'longitude'  => $longi,
                        'address'    => $address,
                        'area'       => $area ?: "",
                        'city_id'    => $city?->id ?: null,
                        'state_id'   => $state?->id ?: null,
                        'country_id' => $country?->id ?: null,
                        'pincode'    => $pincode ?: "",
                    ]
                );
            }
            /* ---------------------------------------------------------
       STEP 2: IF DB NOT FOUND → NOW CALL GOOGLE API
    --------------------------------------------------------- */

            $apiKey = config('services.google_maps.key');
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

            $area = null;
            $cityName = null;
            $stateName = null;
            $countryName = null;
            $pincode = null;

            $response = Http::get($url);



            if ($response->ok()) {
                $geoData = $response->json();

                if (!empty($geoData['results'][0])) {
                    foreach ($geoData['results'][0]['address_components'] as $comp) {
                        $types = $comp['types'];

                        if (in_array('sublocality_level_1', $types)) $area = $comp['long_name'];
                        if (in_array('locality', $types)) $cityName = $comp['long_name'];
                        if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                        if (in_array('country', $types)) $countryName = $comp['long_name'];
                        if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                    }
                }
            }

            if ($cityName == "Delhi") {
                $cityName = "New Delhi";
            } elseif ($cityName == 'Gurugram') {
                $cityName = "gurgaon";
            }

            $city = City::where('name', $cityName)->first() ?: null;

            // --------------------------------------------------
            // TEMP FALLBACK: GOOGLE AREA → DB SEARCH (LIKE QUERY)
            // --------------------------------------------------

            if ($area || $cityName) {

                $searchTerm = strtolower(trim($area ?: $cityName));
                $fallbackQuery = strtolower(trim($area ?: $cityName));

                $cleanQuery = $fallbackQuery;

                // CLEANING
                $clean = preg_replace('/[^a-z0-9 ]/', ' ', $cleanQuery);
                $clean = preg_replace('/\s+/', ' ', $clean);

                // Roman
                $clean = str_replace(
                    [' i ', ' ii ', ' iii ', ' iv ', ' v '],
                    [' 1 ', ' 2 ', ' 3 ', ' 4 ', ' 5 '],
                    $clean
                );

                // GK handler
                if (preg_match('/\bgk[ ]*\d*\b/', $clean)) {
                    $clean = preg_replace('/gk\s*([0-9]+)/i', 'gk $1', $clean);
                    $clean = preg_replace('/\bgk\b/i', 'greater kailash', $clean);
                }

                // letter + number spacing
                $clean = preg_replace('/([a-z]+)\s*([0-9]+)/', '$1 $2', $clean);

                $cleanQuery = trim($clean);

                $words = preg_split('/\s+/', $cleanQuery);
                $wordCount = count($words);

                $combinations = [];
                for ($i = 0; $i < $wordCount; $i++) {
                    for ($j = $i; $j < $wordCount; $j++) {
                        $combinations[] = implode(' ', array_slice($words, $i, $j - $i + 1));
                    }
                }
                $combinations = array_unique($combinations);

                // Roman auto-match
                $romanMap = [
                    '1' => ['1', 'i'],
                    '2' => ['2', 'ii'],
                    '3' => ['3', 'iii'],
                    '4' => ['4', 'iv'],
                    '5' => ['5', 'v'],
                ];

                $romanMatches = [];
                if (preg_match('/([0-9]+)/', $cleanQuery, $m)) {
                    $number = $m[1];
                    $textOnly = trim(str_replace($number, '', $cleanQuery));

                    if (isset($romanMap[$number])) {
                        foreach ($romanMap[$number] as $r) {
                            $romanMatches[] = trim($textOnly . ' ' . $r);
                        }
                    }
                }

                $allCombinations = array_unique(array_merge($combinations, $romanMatches));


                $fallbackNeighborhoods = Neighborhood::with(['city', 'state'])
                    ->where(function ($q) use ($cleanQuery, $allCombinations) {

                        // Exact + Roman
                        $q->where(function ($sub) use ($allCombinations) {
                            foreach ($allCombinations as $combo) {
                                $sub->orWhereRaw('LOWER(name) = ?', [$combo])
                                    ->orWhereRaw('LOWER(area) = ?', [$combo])
                                    ->orWhereRaw('LOWER(geo_address) = ?', [$combo]);
                            }
                        })

                            // Partial
                            ->orWhere(function ($sub) use ($cleanQuery) {
                                $sub->whereRaw('LOWER(name) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(area) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(geo_address) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(name) LIKE ?', ["%{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(area) LIKE ?', ["%{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(geo_address) LIKE ?', ["%{$cleanQuery}%"]);
                            });
                    })
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->orderByRaw("
        CASE
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(name) = LOWER('{$c}') THEN 1")->implode(' ') . "
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(area) = LOWER('{$c}') THEN 2")->implode(' ') . "
            WHEN LOWER(name) LIKE LOWER(?) THEN 3
            WHEN LOWER(area) LIKE LOWER(?) THEN 4
            ELSE 5
        END
    ", ["{$cleanQuery}%", "{$cleanQuery}%"])
                    ->limit(10)
                    ->get();

                if ($fallbackNeighborhoods->isNotEmpty()) {

                    $formatted = $fallbackNeighborhoods->map(function ($item) use ($lati, $longi, $earthRadius) {

                        // distance nikal rahe hain SAME format ke liye
                        $distance = (2 * $earthRadius * asin(sqrt(
                            pow(sin(deg2rad($item->latitude - $lati) / 2), 2) +
                                cos(deg2rad($lati)) * cos(deg2rad($item->latitude)) *
                                pow(sin(deg2rad($item->longitude - $longi) / 2), 2)
                        )));

                        return [
                            'neighbourhood_id'   => $item->id,
                            'neighbourhood_name' => $item->name,
                            'distance_km'        => round($distance, 3),
                            'latitude'           => $item->latitude,
                            'longitude'          => $item->longitude,
                            'state'              => optional($item->state)->name ?? "",
                            'city'               => optional($item->city)->name ?? "",
                            'pincode'            => $item->pincode ?? "",
                        ];
                    });

                    $response = [
                        'status' => true,
                        'code'   => 200,
                        'message' => 'success',
                        'data'   => $formatted,
                    ];

                    return response()->json([
                        'status' => true,
                        'code'   => 200,
                        'message' => 'success',
                        'data'   => self::encryptdata($response),
                    ], 200);
                }
            }

            /* ---------------------------------------------------------
        STEP 3: CITY EXIST CHECK
        --------------------------------------------------------- */

            $cityExist = $city ? Neighborhood::where('city_id', $city->id)->exists() : false;

            $notfound = [
                'status' => true,
                'code'   => 404,
                'data'   => [
                    'neighbourhood_id' => 0,
                    'area'      => $area,
                    'latitude'  => $lati,
                    'longitude' => $longi,
                    'pincode'   => $pincode,
                ],
            ];

            $notfound = self::encryptdata($notfound);

            if ($cityExist) {
                return response()->json([
                    'status' => false,
                    'code'   => 404,
                    'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet.',
                    'data' => $notfound
                ], 200);
            }

            return response()->json([
                'status' => false,
                'code' => 200,
                'message' => 'We aren’t in your city yet. We plan to be there soon!',
                'data' => $notfound
            ], 200);
        } else {

            $lati  = $request->latitude;
            $longi = $request->longitude;


            $radius = 1.5;
            $earthRadius = 6371;




            $latRange = $radius / 111;
            $lonRange = $radius / (111 * cos(deg2rad($lati)));

            // ---------------------------------------------------------
            // STEP 0: EXACT LAT-LONG MATCH (ABSOLUTE MATCH)
            // ---------------------------------------------------------
            $exact = Neighborhood::select(
                'id',
                'name',
                'latitude',
                'longitude',
                'city_id',
                'state_id',
                'pincode'
            )
                ->where('latitude', $lati)
                ->where('longitude', $longi)
                ->with('city', 'state')
                ->first();

            if ($exact) {
                $formatted = [[
                    'neighbourhood_id'   => $exact->id,
                    'neighbourhood_name' => $exact->name,
                    'distance_km'        => 0.0,
                    'latitude'           => $exact->latitude,
                    'longitude'          => $exact->longitude,
                    'state'              => optional($exact->state)->name ?? "",
                    'city'               => optional($exact->city)->name ?? "",
                    'pincode'            => $exact->pincode ?? "",
                ]];

                $response = [
                    'status'  => true,
                    'code'    => 200,
                    'message' => 'success',
                    'data'    => $formatted,
                ];

                return response()->json([
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data'   => self::encryptdata($response),
                ], 200);
            }




            /* ---------------------------------------------------------
       STEP 1: FIRST CHECK DB USING HAVERSINE
    --------------------------------------------------------- */

            $latRange = $radius / 111;
            $lonRange = $radius / (111 * cos(deg2rad($lati)));

            $neighborhoods = Neighborhood::select(
                'id',
                'name',
                'latitude',
                'longitude',
                'city_id',
                'state_id',
                'country_id',
                'pincode',
                'area',
                'geo_address'
            )
                ->whereBetween('latitude', [$lati - $latRange, $lati + $latRange])
                ->whereBetween('longitude', [$longi - $lonRange, $longi + $lonRange])
                ->with('city', 'state')
                ->selectRaw("
            (2 * $earthRadius * ASIN(
                SQRT(
                    POWER(SIN(RADIANS((latitude - ?)/2)), 2) +
                    COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                    POWER(SIN(RADIANS((longitude - ?)/2)), 2)
                )
            )) AS distance
        ", [$lati, $lati, $longi])
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->having('distance', '<=', $radius)
                ->orderBy('distance', 'asc')
                ->limit(3)
                ->get();

            /* ---------------------------------------------------------
       IF DB FOUND → RETURN DIRECTLY (NO GOOGLE API)
    --------------------------------------------------------- */
            if (!$neighborhoods->isEmpty()) {
                $formatted = $neighborhoods->map(function ($item) use ($lati, $longi) {
                    return [
                        'neighbourhood_id'   => $item->id,
                        'neighbourhood_name' => $item->name,
                        'distance_km'        => round($item->distance, 3),
                        'latitude'           => $item->latitude,
                        'longitude'          => $item->longitude,
                        'state'              => optional($item->state)->name ?? "",
                        'city'               => optional($item->city)->name ?? "",
                        'pincode'            => $item->pincode ?? "",
                    ];
                });


                $response = [
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data'    => $formatted,
                ];

                return response()->json([
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data' => self::encryptdata($response),
                ], 200);
            }

            /* ---------------------------------------------------------
       STEP 2: IF DB NOT FOUND → NOW CALL GOOGLE API
    --------------------------------------------------------- */

            $apiKey = config('services.google_maps.key');
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

            $area = null;
            $cityName = null;
            $stateName = null;
            $countryName = null;
            $pincode = null;

            $response = Http::get($url);



            if ($response->ok()) {
                $geoData = $response->json();

                if (!empty($geoData['results'][0])) {
                    foreach ($geoData['results'][0]['address_components'] as $comp) {
                        $types = $comp['types'];

                        if (in_array('sublocality_level_1', $types)) $area = $comp['long_name'];
                        if (in_array('locality', $types)) $cityName = $comp['long_name'];
                        if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                        if (in_array('country', $types)) $countryName = $comp['long_name'];
                        if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                    }
                }
            }

            if ($cityName == "Delhi") {
                $cityName = "New Delhi";
            } elseif ($cityName == 'Gurugram') {
                $cityName = "gurgaon";
            }

            $city = City::where('name', $cityName)->first() ?: null;

            // --------------------------------------------------
            // TEMP FALLBACK: GOOGLE AREA → DB SEARCH (LIKE QUERY)
            // --------------------------------------------------

            if ($area || $cityName) {

                $searchTerm = strtolower(trim($area ?: $cityName));
                $fallbackQuery = strtolower(trim($area ?: $cityName));

                $cleanQuery = $fallbackQuery;

                // CLEANING
                $clean = preg_replace('/[^a-z0-9 ]/', ' ', $cleanQuery);
                $clean = preg_replace('/\s+/', ' ', $clean);

                // Roman
                $clean = str_replace(
                    [' i ', ' ii ', ' iii ', ' iv ', ' v '],
                    [' 1 ', ' 2 ', ' 3 ', ' 4 ', ' 5 '],
                    $clean
                );

                // GK handler
                if (preg_match('/\bgk[ ]*\d*\b/', $clean)) {
                    $clean = preg_replace('/gk\s*([0-9]+)/i', 'gk $1', $clean);
                    $clean = preg_replace('/\bgk\b/i', 'greater kailash', $clean);
                }

                // letter + number spacing
                $clean = preg_replace('/([a-z]+)\s*([0-9]+)/', '$1 $2', $clean);

                $cleanQuery = trim($clean);

                $words = preg_split('/\s+/', $cleanQuery);
                $wordCount = count($words);

                $combinations = [];
                for ($i = 0; $i < $wordCount; $i++) {
                    for ($j = $i; $j < $wordCount; $j++) {
                        $combinations[] = implode(' ', array_slice($words, $i, $j - $i + 1));
                    }
                }
                $combinations = array_unique($combinations);

                // Roman auto-match
                $romanMap = [
                    '1' => ['1', 'i'],
                    '2' => ['2', 'ii'],
                    '3' => ['3', 'iii'],
                    '4' => ['4', 'iv'],
                    '5' => ['5', 'v'],
                ];

                $romanMatches = [];
                if (preg_match('/([0-9]+)/', $cleanQuery, $m)) {
                    $number = $m[1];
                    $textOnly = trim(str_replace($number, '', $cleanQuery));

                    if (isset($romanMap[$number])) {
                        foreach ($romanMap[$number] as $r) {
                            $romanMatches[] = trim($textOnly . ' ' . $r);
                        }
                    }
                }

                $allCombinations = array_unique(array_merge($combinations, $romanMatches));


                $fallbackNeighborhoods = Neighborhood::with(['city', 'state'])
                    ->where('city_id', optional($city)->id)
                    ->where(function ($q) use ($cleanQuery, $allCombinations) {

                        // Exact + Roman
                        $q->where(function ($sub) use ($allCombinations) {
                            foreach ($allCombinations as $combo) {
                                $sub->orWhereRaw('LOWER(name) = ?', [$combo])
                                    ->orWhereRaw('LOWER(area) = ?', [$combo])
                                    ->orWhereRaw('LOWER(geo_address) = ?', [$combo]);
                            }
                        })

                            // Partial
                            ->orWhere(function ($sub) use ($cleanQuery) {
                                $sub->whereRaw('LOWER(name) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(area) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(geo_address) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(name) LIKE ?', ["%{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(area) LIKE ?', ["%{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(geo_address) LIKE ?', ["%{$cleanQuery}%"]);
                            });
                    })
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->orderByRaw("
        CASE
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(name) = LOWER('{$c}') THEN 1")->implode(' ') . "
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(area) = LOWER('{$c}') THEN 2")->implode(' ') . "
            WHEN LOWER(name) LIKE LOWER(?) THEN 3
            WHEN LOWER(area) LIKE LOWER(?) THEN 4
            ELSE 5
        END
    ", ["{$cleanQuery}%", "{$cleanQuery}%"])
                    ->limit(10)
                    ->get();

                if ($fallbackNeighborhoods->isNotEmpty()) {

                    $formatted = $fallbackNeighborhoods->map(function ($item) use ($lati, $longi, $earthRadius) {

                        // distance nikal rahe hain SAME format ke liye
                        $distance = (2 * $earthRadius * asin(sqrt(
                            pow(sin(deg2rad($item->latitude - $lati) / 2), 2) +
                                cos(deg2rad($lati)) * cos(deg2rad($item->latitude)) *
                                pow(sin(deg2rad($item->longitude - $longi) / 2), 2)
                        )));

                        return [
                            'neighbourhood_id'   => $item->id,
                            'neighbourhood_name' => $item->name,
                            'distance_km'        => round($distance, 3),
                            'latitude'           => $item->latitude,
                            'longitude'          => $item->longitude,
                            'state'              => optional($item->state)->name ?? "",
                            'city'               => optional($item->city)->name ?? "",
                            'pincode'            => $item->pincode ?? "",
                        ];
                    });

                    $response = [
                        'status' => true,
                        'code'   => 200,
                        'message' => 'success',
                        'data'   => $formatted,
                    ];

                    return response()->json([
                        'status' => true,
                        'code'   => 200,
                        'message' => 'success',
                        'data'   => self::encryptdata($response),
                    ], 200);
                }
            }


            /* ---------------------------------------------------------
       STEP 3: CITY EXIST CHECK (YOUR OLD LOGIC SAME)
    --------------------------------------------------------- */

            $notfound = [
                'status' => true,
                'code'   => 404,
                'data'   => [
                    'neighbourhood_id' => 0,
                    'area'      => $area,
                    'latitude'  => $lati,
                    'longitude' => $longi,
                    'pincode'   => $pincode,
                ],
            ];

            $notfound = self::encryptdata($notfound);

            $cityExist = Neighborhood::where('city_id', optional($city)->id ?? 0)->exists();

            if ($cityExist) {
                return response()->json([
                    'status' => false,
                    'code'   => 404,
                    'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                    'data' => $notfound
                ], 200);
            } else {
                return response()->json([
                    'status' => false,
                    'code' => 200,
                    'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
                    'data' => $notfound
                ], 200);
            }
        }
    }

    public function CurrentLocationManualUpgraded(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'current_locate' => 'required|in:1,0',
            'profile' => 'nullable|in:1'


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

        //   if ($awaiting_user = Awaiting::where('user_id', $user->id)->first()) {
        //         $this->clearAwaitStatus($request);
        //     }
        $current = $request->current_locate;

        if ($current == 1) {
            $lati  = $request->latitude;
            $longi = $request->longitude;
            $radius = 0.9;
            $earthRadius = 6371;


            Log::info($user->name . 'CURRENT == 1 block hit');
            /* --------------------------------------------------
        | RESTRICTED AREAS (BROAD + EXACT)
        -------------------------------------------------- */
            $restrictedAreas = [
                'chirag',        // broad
                'chirag delhi',  // exact
                'chirag dilli',
                'khanpur',
                // 'Sector 16A',
                // 'Noida'
                // future:  
                // 'okhla',
                // 'seelampur',
            ];

            $apiKey = config('services.google_maps.key');
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

            /* --------------------------------------------------
        | HIT GOOGLE GEOCODE API
        -------------------------------------------------- */
            $googleTextParts = [];

            $geoRes = Http::get($url);

            if ($geoRes->ok()) {
                $geo = $geoRes->json();

                if (!empty($geo['results'])) {
                    foreach ($geo['results'] as $result) {

                        // formatted address
                        if (!empty($result['formatted_address'])) {
                            $googleTextParts[] = strtolower($result['formatted_address']);
                        }

                        // address components
                        if (!empty($result['address_components'])) {
                            foreach ($result['address_components'] as $comp) {
                                if (!empty($comp['long_name'])) {
                                    $googleTextParts[] = strtolower($comp['long_name']);
                                }
                                if (!empty($comp['short_name'])) {
                                    $googleTextParts[] = strtolower($comp['short_name']);
                                }
                            }
                        }
                    }
                }
            }

            /* --------------------------------------------------
            | CLEAN TEXT (REMOVE NUMBERS, SYMBOLS, LAT/LNG NOISE)
            -------------------------------------------------- */
            $googleText = implode(' ', $googleTextParts);
            $googleText = preg_replace('/[^a-z\s]/', ' ', $googleText); // only words
            $googleText = preg_replace('/\s+/', ' ', $googleText);
            $googleText = trim($googleText);

            /* --------------------------------------------------
            | ABSOLUTE BROAD + WORD-BOUNDARY CHECK
            -------------------------------------------------- */
            foreach ($restrictedAreas as $blocked) {

                $blocked = strtolower(trim($blocked));

                // strict word-boundary match
                if (preg_match('/\b' . preg_quote($blocked, '/') . '\b/', $googleText)) {

                    $notfound = self::encryptdata([
                        'status' => true,
                        'code'   => 404,
                        'data'   => [
                            'neighbourhood_id' => 0,
                            'area'      => $blocked,
                            'latitude'  => $lati,
                            'longitude' => $longi,
                            'pincode'   => $pincode ?? '',
                        ],
                    ]);

                    return response()->json([
                        'status'  => false,
                        'code'    => 404,
                        'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                        'data'    => $notfound,
                    ], 200);
                }
            }

            /* ---------------------------------------------------------
                 STEP 1: CHECK IN DB
            --------------------------------------------------------- */

            $latRange = $radius / 111;
            $lonRange = $radius / (111 * cos(deg2rad($lati)));

            $neighborhoods = Neighborhood::select(
                'id',
                'name',
                'latitude',
                'longitude',
                'city_id',
                'state_id',
                'country_id',
                'pincode',
                'area',
                'geo_address',
                'primary_radius',
                'secondary_radius'
            )
                ->whereBetween('latitude', [$lati - $latRange, $lati + $latRange])
                ->whereBetween('longitude', [$longi - $lonRange, $longi + $lonRange])
                ->with('city', 'state')
                ->selectRaw("
                (2 * $earthRadius * ASIN(
                    SQRT(
                        POWER(SIN(RADIANS((latitude - ?)/2)), 2) +
                        COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                        POWER(SIN(RADIANS((longitude - ?)/2)), 2)
                    )
                )) AS distance
            ", [$lati, $lati, $longi])
                ->having('distance', '<=', $radius)
                ->orderBy('distance', 'asc')
                ->take(1)
                ->get();
            // dd($neighborhoods);
            /// Step 2: Filter only neighborhoods where user lies inside their radius
            // $overlapping = $neighborhoods->filter(function ($n) {
            //     $effectiveRadius = ($n->primary_radius ?? 0) + ($n->secondary_radius ?? 0);
            //     return $n->distance <= $effectiveRadius;
            // });

            // // Step 3: Decide output
            // if ($overlapping->count() >= 2) {
            //     $finalNeighborhoods = $overlapping->values()->take(3);
            // } elseif ($overlapping->count() === 1) {
            //     $finalNeighborhoods = $overlapping->values();
            // } else {
            //     $finalNeighborhoods = $neighborhoods->take(1);
            // }



            /* ---------------------------------------------------------
     IF DB FOUND → SAVE + RETURN
    --------------------------------------------------------- */
            if (!$neighborhoods->isEmpty()) {
                if ($request->profile != 1) {
                    Log::info($user->name . 'CURRENT == 1 block hit withiout profile to fetch current location scenario data');
                    UserCurrentLocation::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'latitude'   => $lati,
                            'longitude'  => $longi,
                            'address'    => $neighborhoods[0]->geo_address ?? "",
                            'area'       => $neighborhoods[0]->area ?? "",
                            'city_id'    => $neighborhoods[0]->city_id ?: null,
                            'state_id'   => $neighborhoods[0]->state_id ?: null,
                            'country_id' => $neighborhoods[0]->country_id ?: null,
                            'pincode'    => $neighborhoods[0]->pincode ?? "",
                        ]
                    );
                }
                $formatted = $neighborhoods->map(function ($item) use ($lati, $longi) {
                    return [
                        'neighbourhood_id'   => $item->id,
                        'neighbourhood_name' => $item->name,
                        'distance_km'        => round($item->distance, 3),
                        'latitude'           => $lati,
                        'longitude'          => $longi,
                        'state'              => optional($item->state)->name ?? "",
                        'city'               => optional($item->city)->name ?? "",
                        'pincode'            => $item->pincode ?? "",
                    ];
                });

                $response = [
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data'    => $formatted,
                ];

                return response()->json([
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data' => self::encryptdata($response),
                ], 200);
            }

            // dd($finalNeighborhoods);

            /* ---------------------------------------------------------
     IF DB NOT FOUND → CHECK FOR RADIUS RANGE
    --------------------------------------------------------- */


            $radiusrange = 3;
            $latRange = $radiusrange / 111;
            $lonRange = $radiusrange / (111 * cos(deg2rad($lati)));

            $neighborhoodswithin3km = Neighborhood::select(
                'id',
                'name',
                'latitude',
                'longitude',
                'city_id',
                'state_id',
                'country_id',
                'pincode',
                'area',
                'geo_address'
            )
                ->whereBetween('latitude', [$lati - $latRange, $lati + $latRange])
                ->whereBetween('longitude', [$longi - $lonRange, $longi + $lonRange])
                ->with('city', 'state')
                ->selectRaw("
                (2 * $earthRadius * ASIN(
                    SQRT(
                        POWER(SIN(RADIANS((latitude - ?)/2)), 2) +
                        COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                        POWER(SIN(RADIANS((longitude - ?)/2)), 2)
                    )
                )) AS distance
            ", [$lati, $lati, $longi])
                ->having('distance', '<=', $radiusrange)
                ->orderBy('distance', 'asc')
                ->limit(1)
                ->get();


            // dd($neighborhoodswithin3km);
            if ($neighborhoodswithin3km->isEmpty()) {

                // 👉 City + Area message return

                $apiKey = config('services.google_maps.key');
                $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

                $address = "";
                $area = "";
                $cityName = "";
                $stateName = "";
                $countryName = "";
                $pincode = "";

                $response = Http::get($url);

                if ($response->ok()) {
                    $geoData = $response->json();

                    if (!empty($geoData['results'][0])) {

                        $address = $geoData['results'][0]['formatted_address'] ?? "";

                        foreach ($geoData['results'][0]['address_components'] as $comp) {
                            $types = $comp['types'];

                            if (in_array('sublocality_level_1', $types)) $area = $comp['long_name'];

                            if (
                                in_array('locality', $types) ||
                                in_array('administrative_area_level_2', $types)
                            ) {
                                $cityName = $comp['long_name'];
                            }

                            if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                            if (in_array('country', $types)) $countryName = $comp['long_name'];
                            if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                        }
                    }
                }

                if ($cityName == "Delhi") {
                    $cityName = "New Delhi";
                } elseif ($cityName == 'Gurugram') {
                    $cityName = "gurgaon";
                }

                $city    = City::where('name', $cityName)->first();
                $state   = State::where('name', $stateName)->first();
                $country = Country::where('name', $countryName)->first();

                $cityExist = $city ? Neighborhood::where('city_id', $city->id)->exists() : false;

                $notfound = [
                    'status' => true,
                    'code'   => 404,
                    'data'   => [
                        'neighbourhood_id' => 0,
                        'area'      => $area,
                        'latitude'  => $lati,
                        'longitude' => $longi,
                        'pincode'   => $pincode,
                    ],
                ];

                $notfound = self::encryptdata($notfound);

                if ($request->profile != 1) {
                    Log::info($user->name . 'CURRENT == 1 block hit withiout profile to save current location');
                    $data =   UserCurrentLocation::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'latitude'   => $lati,
                            'longitude'  => $longi,
                            'address'    => $address,
                            'area'       => $area ?: "",
                            'city_id'    => $city?->id ?: null,
                            'state_id'   => $state?->id ?: null,
                            'country_id' => $country?->id ?: null,
                            'pincode'    => $pincode ?: "",
                        ]
                    );
                }


                if ($cityExist) {
                    return response()->json([
                        'status' => false,
                        'code'   => 404,
                        'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet.',
                        'data' => $notfound
                    ], 200);
                }

                return response()->json([
                    'status' => false,
                    'code' => 200,
                    'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
                    'data' => $notfound
                ], 200);
            }




            /* ---------------------------------------------------------
                STEP 2: GOOGLE API
                --------------------------------------------------------- */

            $apiKey = config('services.google_maps.key');
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

            $address = "";
            $area = "";
            $cityName = "";
            $stateName = "";
            $countryName = "";
            $pincode = "";

            $response = Http::get($url);

            if ($response->ok()) {
                $geoData = $response->json();

                if (!empty($geoData['results'][0])) {

                    $address = $geoData['results'][0]['formatted_address'] ?? "";

                    foreach ($geoData['results'][0]['address_components'] as $comp) {
                        $types = $comp['types'];

                        if (in_array('sublocality_level_1', $types)) $area = $comp['long_name'];

                        // FIX: multiple city sources
                        if (
                            in_array('locality', $types) ||
                            in_array('administrative_area_level_2', $types)
                        ) {
                            $cityName = $comp['long_name'];
                        }

                        if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                        if (in_array('country', $types)) $countryName = $comp['long_name'];
                        if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                    }

                    // 🔹 STEP 2: PINCODE FALLBACK from other results
                    if (empty($pincode)) {
                        foreach ($geoData['results'] as $result) {
                            foreach ($result['address_components'] as $comp) {
                                if (in_array('postal_code', $comp['types'])) {
                                    $pincode = $comp['long_name'];
                                    break 2; // exit both loops
                                }
                            }
                        }
                    }

                    // 🔹 STEP 3: PINCODE FALLBACK from postal_code_prefix (rare cases)
                    if (empty($pincode)) {
                        foreach ($geoData['results'] as $result) {
                            foreach ($result['address_components'] as $comp) {
                                if (in_array('postal_code_prefix', $comp['types'])) {
                                    $pincode = $comp['long_name'];
                                    break 2;
                                }
                            }
                        }
                    }

                    // 🔹 STEP 4: LAST RESORT — Only if still missing, re-hit API
                    if (empty($pincode)) {
                        $geoUrl = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lat},{$long}&key={$apiKey}";
                        $geoResponse = Http::get($geoUrl);
                        $geoData = $geoResponse->json();

                        if (!empty($geoData['results'])) {
                            foreach ($geoData['results'] as $result) {
                                foreach ($result['address_components'] as $comp) {
                                    if (in_array('postal_code', $comp['types'])) {
                                        $pincode = $comp['long_name'];
                                        break 2;
                                    }
                                }
                            }
                        }
                    }
                }
            }

            if ($cityName == "Delhi") {
                $cityName = "New Delhi";
            } elseif ($cityName == 'Gurugram') {
                $cityName = "gurgaon";
            }

            $city    = City::where('name', $cityName)->first();
            $state   = State::where('name', $stateName)->first();
            $country = Country::where('name', $countryName)->first();

            /* SAVE CURRENT LOCATION (NULL BASED) */
            if ($request->profile != 1) {
                Log::info($user->name . 'CURRENT == 1 block hit withiout profile to save current location');
                $data =   UserCurrentLocation::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'latitude'   => $lati,
                        'longitude'  => $longi,
                        'address'    => $address,
                        'area'       => $area ?: "",
                        'city_id'    => $city?->id ?: null,
                        'state_id'   => $state?->id ?: null,
                        'country_id' => $country?->id ?: null,
                        'pincode'    => $pincode ?: "",
                    ]
                );
            }

            // dd($data);
            /* ---------------------------------------------------------
                STEP 2: IF DB NOT FOUND → NOW CALL GOOGLE API
                --------------------------------------------------------- */

            $apiKey = config('services.google_maps.key');
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

            $area = null;
            $cityName = null;
            $stateName = null;
            $countryName = null;
            $pincode = null;

            $response = Http::get($url);



            if ($response->ok()) {
                $geoData = $response->json();

                if (!empty($geoData['results'][0])) {
                    foreach ($geoData['results'][0]['address_components'] as $comp) {
                        $types = $comp['types'];

                        if (in_array('sublocality_level_1', $types)) $area = $comp['long_name'];
                        if (in_array('locality', $types)) $cityName = $comp['long_name'];
                        if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                        if (in_array('country', $types)) $countryName = $comp['long_name'];
                        if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                    }
                }
            }

            // dd($geoData);

            if ($cityName == "Delhi") {
                $cityName = "New Delhi";
            } elseif ($cityName == 'Gurugram') {
                $cityName = "gurgaon";
            }

            $city = City::where('name', $cityName)->first() ?: null;

            // --------------------------------------------------
            // TEMP FALLBACK: GOOGLE AREA → DB SEARCH (LIKE QUERY)
            // --------------------------------------------------

            if ($area || $cityName) {

                $searchTerm = strtolower(trim($area ?: $cityName));
                $fallbackQuery = strtolower(trim($area ?: $cityName));

                $cleanQuery = $fallbackQuery;

                // CLEANING
                $clean = preg_replace('/[^a-z0-9 ]/', ' ', $cleanQuery);
                $clean = preg_replace('/\s+/', ' ', $clean);

                // Roman
                $clean = str_replace(
                    [' i ', ' ii ', ' iii ', ' iv ', ' v '],
                    [' 1 ', ' 2 ', ' 3 ', ' 4 ', ' 5 '],
                    $clean
                );

                // GK handler
                if (preg_match('/\bgk[ ]*\d*\b/', $clean)) {
                    $clean = preg_replace('/gk\s*([0-9]+)/i', 'gk $1', $clean);
                    $clean = preg_replace('/\bgk\b/i', 'greater kailash', $clean);
                }

                // letter + number spacing
                $clean = preg_replace('/([a-z]+)\s*([0-9]+)/', '$1 $2', $clean);

                $cleanQuery = trim($clean);

                $words = preg_split('/\s+/', $cleanQuery);
                $wordCount = count($words);

                $combinations = [];
                for ($i = 0; $i < $wordCount; $i++) {
                    for ($j = $i; $j < $wordCount; $j++) {
                        $combinations[] = implode(' ', array_slice($words, $i, $j - $i + 1));
                    }
                }
                $combinations = array_unique($combinations);

                // Roman auto-match
                $romanMap = [
                    '1' => ['1', 'i'],
                    '2' => ['2', 'ii'],
                    '3' => ['3', 'iii'],
                    '4' => ['4', 'iv'],
                    '5' => ['5', 'v'],
                ];

                $romanMatches = [];
                if (preg_match('/([0-9]+)/', $cleanQuery, $m)) {
                    $number = $m[1];
                    $textOnly = trim(str_replace($number, '', $cleanQuery));

                    if (isset($romanMap[$number])) {
                        foreach ($romanMap[$number] as $r) {
                            $romanMatches[] = trim($textOnly . ' ' . $r);
                        }
                    }
                }

                $allCombinations = array_unique(array_merge($combinations, $romanMatches));

                $words = preg_split('/\s+/', $cleanQuery);

                $fallbackNeighborhoods = Neighborhood::with(['city', 'state'])
                    ->where(function ($q) use ($cleanQuery, $allCombinations, $words) {

                        // Exact + Roman
                        $q->where(function ($sub) use ($allCombinations) {
                            foreach ($allCombinations as $combo) {
                                $sub->orWhereRaw('LOWER(name) = ?', [$combo])
                                    ->orWhereRaw('LOWER(area) = ?', [$combo])
                                    ->orWhereRaw('LOWER(geo_address) = ?', [$combo]);
                            }
                        })

                            // Partial
                            ->orWhere(function ($sub) use ($cleanQuery) {
                                $sub->whereRaw('LOWER(name) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(area) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(geo_address) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(name) LIKE ?', ["%{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(area) LIKE ?', ["%{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(geo_address) LIKE ?', ["%{$cleanQuery}%"]);
                            })

                            // 🔥 Word-level fallback
                            ->orWhere(function ($sub) use ($words) {
                                foreach ($words as $word) {
                                    if (strlen($word) >= 4) {
                                        $sub->orWhereRaw('LOWER(name) LIKE ?', ["%{$word}%"])
                                            ->orWhereRaw('LOWER(area) LIKE ?', ["%{$word}%"])
                                            ->orWhereRaw('LOWER(geo_address) LIKE ?', ["%{$word}%"]);
                                    }
                                }
                            });
                    })
                    // ✅ PINCODE FILTER ADDED
                    ->when($pincode, function ($q) use ($pincode) {
                        $q->where('pincode', $pincode);
                    })
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->orderByRaw("
        CASE
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(name) = LOWER('{$c}') THEN 1")->implode(' ') . "
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(area) = LOWER('{$c}') THEN 2")->implode(' ') . "
            WHEN LOWER(name) LIKE LOWER(?) THEN 3
            WHEN LOWER(area) LIKE LOWER(?) THEN 4
            ELSE 5
        END
    ", ["{$cleanQuery}%", "{$cleanQuery}%"])
                    ->limit(1)
                    ->get();


                // dd($fallbackNeighborhoods);

                //             $fallbackNeighborhoods = Neighborhood::with(['city', 'state'])
                //                 ->where(function ($q) use ($cleanQuery, $allCombinations) {

                //                     // Exact + Roman
                //                     $q->where(function ($sub) use ($allCombinations) {
                //                         foreach ($allCombinations as $combo) {
                //                             $sub->orWhereRaw('LOWER(name) = ?', [$combo])
                //                                 ->orWhereRaw('LOWER(area) = ?', [$combo])
                //                                 ->orWhereRaw('LOWER(geo_address) = ?', [$combo]);
                //                         }
                //                     })

                //                         // Partial
                //                         ->orWhere(function ($sub) use ($cleanQuery) {
                //                             $sub->whereRaw('LOWER(name) LIKE ?', ["{$cleanQuery}%"])
                //                                 ->orWhereRaw('LOWER(area) LIKE ?', ["{$cleanQuery}%"])
                //                                 ->orWhereRaw('LOWER(geo_address) LIKE ?', ["{$cleanQuery}%"])
                //                                 ->orWhereRaw('LOWER(name) LIKE ?', ["%{$cleanQuery}%"])
                //                                 ->orWhereRaw('LOWER(area) LIKE ?', ["%{$cleanQuery}%"])
                //                                 ->orWhereRaw('LOWER(geo_address) LIKE ?', ["%{$cleanQuery}%"]);
                //                         });
                //                 })
                //                 ->whereNotNull('latitude')
                //                 ->whereNotNull('longitude')
                //                 ->orderByRaw("
                //     CASE
                //         " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(name) = LOWER('{$c}') THEN 1")->implode(' ') . "
                //         " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(area) = LOWER('{$c}') THEN 2")->implode(' ') . "
                //         WHEN LOWER(name) LIKE LOWER(?) THEN 3
                //         WHEN LOWER(area) LIKE LOWER(?) THEN 4
                //         ELSE 5
                //     END
                // ", ["{$cleanQuery}%", "{$cleanQuery}%"])
                //                 ->limit(1)
                //                 ->get();

                // dd($fallbackNeighborhoods);

                if ($fallbackNeighborhoods->isNotEmpty()) {

                    $formatted = $fallbackNeighborhoods->map(function ($item) use ($lati, $longi, $earthRadius) {

                        // distance nikal rahe hain SAME format ke liye
                        $distance = (2 * $earthRadius * asin(sqrt(
                            pow(sin(deg2rad($item->latitude - $lati) / 2), 2) +
                                cos(deg2rad($lati)) * cos(deg2rad($item->latitude)) *
                                pow(sin(deg2rad($item->longitude - $longi) / 2), 2)
                        )));

                        return [
                            'neighbourhood_id'   => $item->id,
                            'neighbourhood_name' => $item->name,
                            'distance_km'        => round($distance, 3),
                            'latitude'           => $item->latitude,
                            'longitude'          => $item->longitude,
                            'state'              => optional($item->state)->name ?? "",
                            'city'               => optional($item->city)->name ?? "",
                            'pincode'            => $item->pincode ?? "",
                        ];
                    });

                    $response = [
                        'status' => true,
                        'code'   => 200,
                        'message' => 'success',
                        'data'   => $formatted,
                    ];

                    return response()->json([
                        'status' => true,
                        'code'   => 200,
                        'message' => 'success',
                        'data'   => self::encryptdata($response),
                    ], 200);
                }
            }

            /* ---------------------------------------------------------
        STEP 3: CITY EXIST CHECK
        --------------------------------------------------------- */

            $cityExist = $city ? Neighborhood::where('city_id', $city->id)->exists() : false;

            $notfound = [
                'status' => true,
                'code'   => 404,
                'data'   => [
                    'neighbourhood_id' => 0,
                    'area'      => $area,
                    'latitude'  => $lati,
                    'longitude' => $longi,
                    'pincode'   => $pincode,
                ],
            ];

            $notfound = self::encryptdata($notfound);

            if ($cityExist) {
                return response()->json([
                    'status' => false,
                    'code'   => 404,
                    'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet.',
                    'data' => $notfound
                ], 200);
            }

            return response()->json([
                'status' => false,
                'code' => 200,
                'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
                'data' => $notfound
            ], 200);
        } else {

            Log::info($user->name . 'CURRENT == 0 block hit manual log');


            $lati  = $request->latitude;
            $longi = $request->longitude;


            $radius = 3.5;
            $earthRadius = 6371;

            $latRange = $radius / 111;
            $lonRange = $radius / (111 * cos(deg2rad($lati)));



            /* --------------------------------------------------
        | RESTRICTED AREAS (BROAD + EXACT)
        -------------------------------------------------- */
            $restrictedAreas = [
                'chirag',        // broad
                'chirag delhi',  // exact
                'chirag dilli',
                'khanpur',
                // future:
                // 'okhla',
                // 'seelampur',
            ];

            $apiKey = config('services.google_maps.key');
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

            /* --------------------------------------------------
        | HIT GOOGLE GEOCODE API
        -------------------------------------------------- */
            $googleTextParts = [];

            $geoRes = Http::get($url);
            $pincode = "";

            if ($geoRes->ok()) {
                $geo = $geoRes->json();

                if (!empty($geo['results'])) {
                    foreach ($geo['results'] as $result) {

                        // formatted address
                        if (!empty($result['formatted_address'])) {
                            $googleTextParts[] = strtolower($result['formatted_address']);
                        }

                        // address components
                        if (!empty($result['address_components'])) {
                            foreach ($result['address_components'] as $comp) {
                                if (!empty($comp['long_name'])) {
                                    $googleTextParts[] = strtolower($comp['long_name']);
                                }
                                if (!empty($comp['short_name'])) {
                                    $googleTextParts[] = strtolower($comp['short_name']);
                                }
                                if (!empty($comp['postal_code'])) {
                                    $pincode = $comp['long_name'];
                                }
                            }
                        }
                    }
                }
            }



            /* --------------------------------------------------
                    | CLEAN TEXT (REMOVE NUMBERS, SYMBOLS, LAT/LNG NOISE)
                    -------------------------------------------------- */
            $googleText = implode(' ', $googleTextParts);
            $googleText = preg_replace('/[^a-z\s]/', ' ', $googleText); // only words
            $googleText = preg_replace('/\s+/', ' ', $googleText);
            $googleText = trim($googleText);

            /* --------------------------------------------------
            | ABSOLUTE BROAD + WORD-BOUNDARY CHECK
            -------------------------------------------------- */
            foreach ($restrictedAreas as $blocked) {

                $blocked = strtolower(trim($blocked));

                // strict word-boundary match
                if (preg_match('/\b' . preg_quote($blocked, '/') . '\b/', $googleText)) {

                    $notfound = self::encryptdata([
                        'status' => true,
                        'code'   => 404,
                        'data'   => [
                            'neighbourhood_id' => 0,
                            'area'      => $blocked,
                            'latitude'  => $lati,
                            'longitude' => $longi,
                            'pincode'   => $pincode ?? '',
                        ],
                    ]);

                    return response()->json([
                        'status'  => false,
                        'code'    => 404,
                        'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                        'data'    => $notfound,
                    ], 200);
                }
            }




            // ---------------------------------------------------------
            // STEP 0: EXACT LAT-LONG MATCH (ABSOLUTE MATCH)
            // ---------------------------------------------------------
            $exact = Neighborhood::select(
                'id',
                'name',
                'latitude',
                'longitude',
                'city_id',
                'state_id',
                'pincode'
            )
                ->where('latitude', $lati)
                ->where('longitude', $longi)
                ->with('city', 'state')
                ->first();

            if ($exact) {
                $formatted = [[
                    'neighbourhood_id'   => $exact->id,
                    'neighbourhood_name' => $exact->name,
                    'distance_km'        => 0.0,
                    'latitude'           => $exact->latitude,
                    'longitude'          => $exact->longitude,
                    'state'              => optional($exact->state)->name ?? "",
                    'city'               => optional($exact->city)->name ?? "",
                    'pincode'            => $exact->pincode ?? "",
                ]];

                $response = [
                    'status'  => true,
                    'code'    => 200,
                    'message' => 'success',
                    'data'    => $formatted,
                ];

                return response()->json([
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data'   => self::encryptdata($response),
                ], 200);
            }

            /* --------------------------------------------------
            | STEP 0.5: GOOGLE → EXACT SUBLOCALITY MATCH (LEVEL 1 & 2)
            -------------------------------------------------- */
            $apiKey = config('services.google_maps.key');
            $geoUrl = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";
            $geoRes = Http::get($geoUrl);

            $geo = [];
            $cityName = null;
            $pincode = null;
            $addressParts = [
                'state' => null,
                'country' => null,
            ];

            $sublocalities = []; // 👈 only level_1 & level_2

            if ($geoRes->ok()) {
                $geo = $geoRes->json();

                if (!empty($geo['results'][0]['address_components'])) {
                    foreach ($geo['results'][0]['address_components'] as $comp) {

                        // ✅ ONLY pick sublocality_level_1 & sublocality_level_2
                        if (
                            in_array('political', $comp['types']) &&
                            in_array('sublocality', $comp['types']) &&
                            (in_array('sublocality_level_1', $comp['types']) ||
                                in_array('sublocality_level_2', $comp['types']))
                        ) {
                            $sublocalities[] = $comp['long_name']; // ex: Sector 16A, Sector 107
                        }

                        if (in_array('locality', $comp['types'])) {
                            $cityName = $comp['long_name'];
                        }

                        if (in_array('administrative_area_level_1', $comp['types'])) {
                            $addressParts['state'] = $comp['long_name'];
                        }

                        if (in_array('country', $comp['types'])) {
                            $addressParts['country'] = $comp['long_name'];
                        }

                        if (in_array('postal_code', $comp['types'])) {
                            $pincode = $comp['long_name'];
                        }
                    }
                }
            }

            /* Delhi normalization */
            if ($cityName === 'Delhi') {
                $cityName = 'New Delhi';
            } elseif ($cityName == 'Gurugram') {
                $cityName = "gurgaon";
            }

            /* --------------------------------------------------
            | NORMALIZE TEXT (SPACE + DASH REMOVE, LOWERCASE)
            -------------------------------------------------- */

            $normalizeGoogle = function ($text) {
                $text = strtolower(trim($text));
                $text = preg_replace('/[^a-z0-9 ]/', ' ', $text); // keep letters, numbers, spaces
                $text = preg_replace('/\s+/', ' ', $text);        // collapse multiple spaces

                // Roman numerals → numbers
                $text = str_replace(
                    [' i ', ' ii ', ' iii ', ' iv ', ' v '],
                    [' 1 ', ' 2 ', ' 3 ', ' 4 ', ' 5 '],
                    $text
                );

                // GK handler
                if (preg_match('/\bgk[ ]*\d*\b/', $text)) {
                    // convert gk2 → gk 2
                    $text = preg_replace('/gk\s*([0-9]+)/i', 'gk $1', $text);
                    // expand GK → Greater Kailash
                    $text = preg_replace('/\bgk\b/i', 'greater kailash', $text);
                }

                // letter + number → add space (e.g., Sector16 → Sector 16)
                $text = preg_replace('/([a-z]+)\s*([0-9]+)/', '$1 $2', $text);

                return trim($text);
            };

            // Normalize all sublocalities
            $normalizedSublocalities = array_map($normalizeGoogle, $sublocalities);

            // $flatSub = 'sector16a';

            // $check = Neighborhood::whereRaw("LOWER(REPLACE(REPLACE(REPLACE(name,' ','') ,'-','') ,'_','')) = ?", [$flatSub])->get();

            // dd($check->pluck('name'));

            // dd($normalizedSublocalities);

            /* --------------------------------------------------
                | Query neighborhoods
                -------------------------------------------------- */
            $googleMatchedNeighborhoods = Neighborhood::with(['city', 'state', 'country'])
                ->where(function ($q) use ($normalizedSublocalities) {
                    foreach ($normalizedSublocalities as $sub) {
                        // flatten input to remove spaces/dashes/underscores
                        $flatSub = strtolower(preg_replace('/[^a-z0-9]/', '', $sub));

                        $q->orWhereRaw("
                    LOWER(REPLACE(REPLACE(REPLACE(name,' ','') ,'-','') ,'_','')) LIKE ?
                    OR LOWER(REPLACE(REPLACE(REPLACE(area,' ','') ,'-','') ,'_','')) LIKE ?
                    OR LOWER(REPLACE(REPLACE(REPLACE(description,' ','') ,'-','') ,'_','')) LIKE ?
                ", ["%{$flatSub}%", "%{$flatSub}%", "%{$flatSub}%"]);
                    }
                })
                ->limit(1)
                ->get();



            // dd($googleMatchedNeighborhoods);



            /* --------------------------------------------------
            | FINAL ADDRESS BUILD
            -------------------------------------------------- */
            $primaryNeighbourhood = $sublocalities[0] ?? null;

            $finalAddressParts = array_filter([
                $primaryNeighbourhood,
                $cityName,
                $addressParts['state'],
                $pincode,
                $addressParts['country'],
            ]);

            $finalAddress = !empty($finalAddressParts)
                ? implode(', ', $finalAddressParts)
                : ($geo['results'][0]['formatted_address'] ?? '');
            // dd($geo['results']);
            if ($googleMatchedNeighborhoods->isEmpty()) {
                // no match → show fallback
                $googleSuggestions = [
                    [
                        'neighbourhood_id' => 0,
                        'name' => $primaryNeighbourhood ?? $finalAddress,
                        'area' => $primaryNeighbourhood ?? $finalAddress,
                        'geo_address' => $geo['results'][0]['formatted_address'] ?? $finalAddress,
                        'address' => $finalAddress,
                        'state' => $addressParts['state'],
                        'city' => $cityName,
                        'pincode' => $pincode,
                        'latitude' => $lati,
                        'longitude' => $longi,
                        'distance_km' => 0,
                    ]
                ];

                $googleSuggestions = self::encryptdata($googleSuggestions);

                // return response()->json([
                //     'status' => false,
                //     'code' => 404,
                //     'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                //     'data' => $googleSuggestions
                // ], 200);

                if ($cityName == "Delhi") {
                    $cityName = "New Delhi";
                } elseif ($cityName == 'Gurugram') {
                    $cityName = "gurgaon";
                }

                /* --------------------------------------------------
                | CITY EXISTENCE CHECK
                -------------------------------------------------- */
                $city = $cityName ? City::where('name', $cityName)->first() : null;
                $cityexist = $city ? Neighborhood::where('city_id', $city->id)->exists() : false;

                /* --------------------------------------------------
                | FINAL RESPONSE
                -------------------------------------------------- */
                if ($cityexist) {
                    return response()->json([
                        'status' => false,
                        'code' => 404,
                        'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                        'data' => $googleSuggestions
                    ], 200);
                } else {
                    return response()->json([
                        'status' => false,
                        'code' => 404,
                        'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
                        'data' => $googleSuggestions
                    ], 200);
                }
            }


            /* ---------------------------------------------------------
       STEP 1: FIRST CHECK DB USING HAVERSINE
    --------------------------------------------------------- */

            $latRange = $radius / 111;
            $lonRange = $radius / (111 * cos(deg2rad($lati)));

            $neighborhoods = Neighborhood::select(
                'id',
                'name',
                'latitude',
                'longitude',
                'city_id',
                'state_id',
                'country_id',
                'pincode',
                'area',
                'geo_address'
            )
                ->whereBetween('latitude', [$lati - $latRange, $lati + $latRange])
                ->whereBetween('longitude', [$longi - $lonRange, $longi + $lonRange])
                ->with('city', 'state')
                ->selectRaw("
            (2 * $earthRadius * ASIN(
                SQRT(
                    POWER(SIN(RADIANS((latitude - ?)/2)), 2) +
                    COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                    POWER(SIN(RADIANS((longitude - ?)/2)), 2)
                )
            )) AS distance
        ", [$lati, $lati, $longi])
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->having('distance', '<=', $radius)
                ->orderBy('distance', 'asc')
                ->limit(3)
                ->get();


            /* ---------------------------------------------------------
       IF DB FOUND → RETURN DIRECTLY (NO GOOGLE API)
    --------------------------------------------------------- */
            if (!$neighborhoods->isEmpty()) {
                $formatted = $neighborhoods->map(function ($item) use ($lati, $longi) {
                    return [
                        'neighbourhood_id'   => $item->id,
                        'neighbourhood_name' => $item->name,
                        'distance_km'        => round($item->distance, 3),
                        'latitude'           => $item->latitude,
                        'longitude'          => $item->longitude,
                        'state'              => optional($item->state)->name ?? "",
                        'city'               => optional($item->city)->name ?? "",
                        'pincode'            => $item->pincode ?? "",
                    ];
                });


                $response = [
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data'    => $formatted,
                ];

                return response()->json([
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data' => self::encryptdata($response),
                ], 200);
            }

            /* ---------------------------------------------------------
       STEP 2: IF DB NOT FOUND → NOW CALL GOOGLE API
    --------------------------------------------------------- */

            $apiKey = config('services.google_maps.key');
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

            $area = null;
            $cityName = null;
            $stateName = null;
            $countryName = null;
            $pincode = null;

            $response = Http::get($url);



            if ($response->ok()) {
                $geoData = $response->json();

                if (!empty($geoData['results'][0])) {
                    foreach ($geoData['results'][0]['address_components'] as $comp) {
                        $types = $comp['types'];

                        if (in_array('sublocality_level_1', $types)) $area = $comp['long_name'];
                        if (in_array('locality', $types)) $cityName = $comp['long_name'];
                        if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                        if (in_array('country', $types)) $countryName = $comp['long_name'];
                        if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                    }
                }
            }

            if ($cityName == "Delhi") {
                $cityName = "New Delhi";
            } elseif ($cityName == 'Gurugram') {
                $cityName = "gurgaon";
            }

            $city = City::where('name', $cityName)->first() ?: null;

            // --------------------------------------------------
            // TEMP FALLBACK: GOOGLE AREA → DB SEARCH (LIKE QUERY)
            // --------------------------------------------------

            if ($area || $cityName) {

                $searchTerm = strtolower(trim($area ?: $cityName));
                $fallbackQuery = strtolower(trim($area ?: $cityName));

                $cleanQuery = $fallbackQuery;

                // CLEANING
                $clean = preg_replace('/[^a-z0-9 ]/', ' ', $cleanQuery);
                $clean = preg_replace('/\s+/', ' ', $clean);

                // Roman
                $clean = str_replace(
                    [' i ', ' ii ', ' iii ', ' iv ', ' v '],
                    [' 1 ', ' 2 ', ' 3 ', ' 4 ', ' 5 '],
                    $clean
                );

                // GK handler
                if (preg_match('/\bgk[ ]*\d*\b/', $clean)) {
                    $clean = preg_replace('/gk\s*([0-9]+)/i', 'gk $1', $clean);
                    $clean = preg_replace('/\bgk\b/i', 'greater kailash', $clean);
                }

                // letter + number spacing
                $clean = preg_replace('/([a-z]+)\s*([0-9]+)/', '$1 $2', $clean);

                $cleanQuery = trim($clean);

                $words = preg_split('/\s+/', $cleanQuery);
                $wordCount = count($words);

                $combinations = [];
                for ($i = 0; $i < $wordCount; $i++) {
                    for ($j = $i; $j < $wordCount; $j++) {
                        $combinations[] = implode(' ', array_slice($words, $i, $j - $i + 1));
                    }
                }
                $combinations = array_unique($combinations);

                // Roman auto-match
                $romanMap = [
                    '1' => ['1', 'i'],
                    '2' => ['2', 'ii'],
                    '3' => ['3', 'iii'],
                    '4' => ['4', 'iv'],
                    '5' => ['5', 'v'],
                ];

                $romanMatches = [];
                if (preg_match('/([0-9]+)/', $cleanQuery, $m)) {
                    $number = $m[1];
                    $textOnly = trim(str_replace($number, '', $cleanQuery));

                    if (isset($romanMap[$number])) {
                        foreach ($romanMap[$number] as $r) {
                            $romanMatches[] = trim($textOnly . ' ' . $r);
                        }
                    }
                }

                $allCombinations = array_unique(array_merge($combinations, $romanMatches));


                $fallbackNeighborhoods = Neighborhood::with(['city', 'state'])
                    ->where('city_id', optional($city)->id)
                    ->where(function ($q) use ($cleanQuery, $allCombinations) {

                        // Exact + Roman
                        $q->where(function ($sub) use ($allCombinations) {
                            foreach ($allCombinations as $combo) {
                                $sub->orWhereRaw('LOWER(name) = ?', [$combo])
                                    ->orWhereRaw('LOWER(area) = ?', [$combo])
                                    ->orWhereRaw('LOWER(geo_address) = ?', [$combo]);
                            }
                        })

                            // Partial
                            ->orWhere(function ($sub) use ($cleanQuery) {
                                $sub->whereRaw('LOWER(name) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(area) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(geo_address) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(name) LIKE ?', ["%{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(area) LIKE ?', ["%{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(geo_address) LIKE ?', ["%{$cleanQuery}%"]);
                            });
                    })
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->orderByRaw("
        CASE
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(name) = LOWER('{$c}') THEN 1")->implode(' ') . "
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(area) = LOWER('{$c}') THEN 2")->implode(' ') . "
            WHEN LOWER(name) LIKE LOWER(?) THEN 3
            WHEN LOWER(area) LIKE LOWER(?) THEN 4
            ELSE 5
        END
    ", ["{$cleanQuery}%", "{$cleanQuery}%"])
                    ->limit(10)
                    ->get();

                if ($fallbackNeighborhoods->isNotEmpty()) {

                    $formatted = $fallbackNeighborhoods->map(function ($item) use ($lati, $longi, $earthRadius) {

                        // distance nikal rahe hain SAME format ke liye
                        $distance = (2 * $earthRadius * asin(sqrt(
                            pow(sin(deg2rad($item->latitude - $lati) / 2), 2) +
                                cos(deg2rad($lati)) * cos(deg2rad($item->latitude)) *
                                pow(sin(deg2rad($item->longitude - $longi) / 2), 2)
                        )));

                        return [
                            'neighbourhood_id'   => $item->id,
                            'neighbourhood_name' => $item->name,
                            'distance_km'        => round($distance, 3),
                            'latitude'           => $item->latitude,
                            'longitude'          => $item->longitude,
                            'state'              => optional($item->state)->name ?? "",
                            'city'               => optional($item->city)->name ?? "",
                            'pincode'            => $item->pincode ?? "",
                        ];
                    });

                    $response = [
                        'status' => true,
                        'code'   => 200,
                        'message' => 'success',
                        'data'   => $formatted,
                    ];

                    return response()->json([
                        'status' => true,
                        'code'   => 200,
                        'message' => 'success',
                        'data'   => self::encryptdata($response),
                    ], 200);
                }
            }


            /* ---------------------------------------------------------
       STEP 3: CITY EXIST CHECK (YOUR OLD LOGIC SAME)
    --------------------------------------------------------- */

            $notfound = [
                'status' => true,
                'code'   => 404,
                'data'   => [
                    'neighbourhood_id' => 0,
                    'area'      => $area,
                    'latitude'  => $lati,
                    'longitude' => $longi,
                    'pincode'   => $pincode,
                ],
            ];

            $notfound = self::encryptdata($notfound);

            $cityExist = Neighborhood::where('city_id', optional($city)->id ?? 0)->exists();

            if ($cityExist) {
                return response()->json([
                    'status' => false,
                    'code'   => 404,
                    'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                    'data' => $notfound
                ], 200);
            } else {
                return response()->json([
                    'status' => false,
                    'code' => 200,
                    'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
                    'data' => $notfound
                ], 200);
            }
        }
    }


    public function CurrentLocationManualUpgradedchanges(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'current_locate' => 'required|in:1,0',
            'profile' => 'nullable|in:1'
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


        $current = $request->current_locate;

        if ($current == 1) {
            $lati  = $request->latitude;
            $longi = $request->longitude;

            $apiKey = config('services.google_maps.key');


            Log::info($user->name . 'CURRENT == 1 block hit');
            /* --------------------------------------------------
                        | RESTRICTED AREAS (BROAD + EXACT)
                        -------------------------------------------------- */
            $restrictedAreas = [
                'chirag',        // broad
                'chirag delhi',  // exact
                'chirag dilli',
                'khanpur',
                // 'Sector 16A',
                // 'Noida'
                // future:  
                // 'okhla',
                // 'seelampur',
            ];


            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";



            // dd($url);

            /* --------------------------------------------------
        | HIT GOOGLE GEOCODE API
        -------------------------------------------------- */
            $googleTextParts = [];

            $geoRes = Http::get($url);

            if ($geoRes->ok()) {
                $geo = $geoRes->json();
                $pincode = '';

                if (!empty($geo['results'])) {
                    foreach ($geo['results'] as $result) {

                        // formatted address
                        if (!empty($result['formatted_address'])) {

                            $address = $result['formatted_address'] ?? '';
                            $googleTextParts[] = strtolower($result['formatted_address']);
                        }

                        // address components
                        if (!empty($result['address_components'])) {
                            foreach ($result['address_components'] as $comp) {
                                if (!empty($comp['long_name'])) {
                                    $googleTextParts[] = strtolower($comp['long_name']);
                                }
                                if (!empty($comp['short_name'])) {
                                    $googleTextParts[] = strtolower($comp['short_name']);
                                }
                                if (!empty($comp['types']) && in_array('postal_code', $comp['types'])) {
                                    $pincode = $comp['long_name'];
                                }
                            }
                        }
                    }
                }
            }

            /* --------------------------------------------------
            | CLEAN TEXT (REMOVE NUMBERS, SYMBOLS, LAT/LNG NOISE)
            -------------------------------------------------- */
            $googleText = implode(' ', $googleTextParts);
            $googleText = preg_replace('/[^a-z\s]/', ' ', $googleText); // only words
            $googleText = preg_replace('/\s+/', ' ', $googleText);
            $googleText = trim($googleText);

            /* --------------------------------------------------
            | ABSOLUTE BROAD + WORD-BOUNDARY CHECK
            -------------------------------------------------- */
            foreach ($restrictedAreas as $blocked) {

                $blocked = strtolower(trim($blocked));

                // strict word-boundary match
                if (preg_match('/\b' . preg_quote($blocked, '/') . '\b/', $googleText)) {

                    $notfound = self::encryptdata([
                        'status' => true,
                        'code'   => 404,
                        'data'   => [
                            'neighbourhood_id' => 0,
                            'name'      => $blocked,
                            'area'      => $blocked,
                            'latitude'  => $lati,
                            'longitude' => $longi,
                            'pincode'   => $pincode ?? '',
                            'city' => "New Delhi",
                            'state' => "Delhi",
                            'address' =>  "New Delhi  Delhi " . $pincode ?? "",
                        ],
                    ]);

                    if ($request->profile != 1) {

                        Log::info($user->name . 'CURRENT == 1 block hit to save location blocked version');
                        $data = UserCurrentLocation::updateOrCreate(
                            ['user_id' => $user->id],
                            [
                                'latitude'   => $lati,
                                'longitude'  => $longi,
                                'address'    => $address ?? $blocked ?? "",
                                'area'       => $blocked ?? "",
                                'city_id' => 143,
                                'state_id' => 8,
                                'country_id' => 100,
                                'pincode'    => $pincode ?? "",
                            ]
                        );

                        // dd($data);
                    }

                    if ($request->profile != 1) {
                        $api = "Current_Location_Save";
                    } else {
                        $api = "Current_Location_Save_User_profile";
                    }

                    $logdata = [
                        'status' => true,
                        'code'   => 404,
                        'data'   => [
                            'neighbourhood_id' => 0,
                            'name'      => $blocked,
                            'area'      => $blocked,
                            'latitude'  => $lati,
                            'longitude' => $longi,
                            'pincode'   => $pincode ?? '',
                            'city' => "New Delhi",
                            'state' => "Delhi",
                            'address' => "New Delhi Delhi " . ($pincode ?? ""),


                        ]
                    ];

                    UserFlowLog::create([
                        'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                        // device id (firebase_token use kar le as fallback)
                        'device_id' => $request->header('device-id') ?? null,

                        // kaunsi API hit hui
                        'api_name' => $api,

                        // flow step (as per mapping)
                        'step' => 2,

                        // main ya side
                        'flow_type' => 'main',

                        // request data (sensitive hata ke)
                        'request_data' => $request->all(),

                        // response status
                        'response_status' => 200,

                        'response_data' => $logdata,

                        // IP (backend se)
                        'ip_address' => $request->ip(),

                        // user agent (optional but useful)
                        'user_agent' => $request->userAgent(),
                    ]);

                    return response()->json([
                        'status'  => false,
                        'code'    => 404,
                        'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                        'data'    => $notfound,
                    ], 200);
                }
            }



            /* --------------------------------------------------
            | Now Come the haversine
            -------------------------------------------------- */


            $radius = 5;
            $earthRadius = 6371;

            $latRange = $radius / 111;
            $lonRange = $radius / (111 * cos(deg2rad($lati)));

            $neighborhoods = Neighborhood::select(
                'id',
                'name',
                'latitude',
                'longitude',
                'city_id',
                'state_id',
                'country_id',
                'pincode',
                'area',
                'geo_address',
                'primary_radius',
                'secondary_radius',
                'status'
            )
                ->where('status', 1)
                ->whereBetween('latitude', [$lati - $latRange, $lati + $latRange])
                ->whereBetween('longitude', [$longi - $lonRange, $longi + $lonRange])
                ->with('city', 'state')
                ->selectRaw("
                (2 * $earthRadius * ASIN(
                    SQRT(
                        POWER(SIN(RADIANS((latitude - ?)/2)), 2) +
                        COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                        POWER(SIN(RADIANS((longitude - ?)/2)), 2)
                    )
                )) AS distance
            ", [$lati, $lati, $longi])
                ->having('distance', '<=', $radius)
                ->orderBy('distance', 'asc')
                ->get();

            // dd($neighborhoods);
            // foreach ($neighborhoods as $n) {
            //     echo $n->name . ' - Radius: ' . $n->primary_radius . ' - Distance: ' . $n->distance . '<br>';
            // }
            // die;


            $validNeighborhoods = $neighborhoods->filter(function ($n) {
                return $n->distance <= $n->primary_radius;
            });
            // dd($validNeighborhoods);

            if ($validNeighborhoods->isNotEmpty()) {

                // 1️⃣ Nearest for selection logic
                $nearest = $validNeighborhoods->sortBy('distance')->first();

                // 2️⃣ MAX radius for overlap expansion
                $radius = $validNeighborhoods->max('primary_radius');
            } else {

                $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";
                // dd($url);
                $address = "";
                $area = "";
                $cityName = "";
                $stateName = "";
                $countryName = "";
                $pincode = "";

                $response = Http::get($url);

                if ($response->ok()) {
                    $geoData = $response->json();

                    if (!empty($geoData['results'][0])) {

                        $address = $geoData['results'][0]['formatted_address'] ?? "";

                        // foreach ($geoData['results'][0]['address_components'] as $comp) {
                        //     $types = $comp['types'];

                        //     if (in_array('sublocality_level_2', $types)) {
                        //         $area = $comp['long_name'];
                        //     } elseif (in_array('sublocality_level_1', $types)) {
                        //         $area = $comp['long_name'];
                        //     }

                        //     // FIX: multiple city sources
                        //     if (
                        //         in_array('locality', $types) ||
                        //         in_array('administrative_area_level_2', $types)
                        //     ) {
                        //         $cityName = $comp['long_name'];
                        //     }

                        //     if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                        //     if (in_array('country', $types)) $countryName = $comp['long_name'];
                        //     if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                        // }

                        foreach ($geoData['results'][0]['address_components'] as $comp) {
                            $types = $comp['types'];

                            if (in_array('sublocality_level_2', $types)) {
                                $area = $comp['long_name'];
                            } elseif (in_array('sublocality_level_1', $types)) {
                                $area = $comp['long_name'];
                            }

                            // ✅ CITY FIX (same variable use, correct logic)
                            if (in_array('locality', $types)) {
                                $cityName = $comp['long_name'];
                            } elseif (
                                empty($cityName) &&
                                in_array('administrative_area_level_3', $types)
                            ) {
                                $cityName = $comp['long_name'];
                            }

                            // ❌ REMOVE THIS (main problem)
                            // administrative_area_level_2

                            if (in_array('administrative_area_level_1', $types)) {
                                $stateName = $comp['long_name'];
                            }

                            if (in_array('country', $types)) {
                                $countryName = $comp['long_name'];
                            }

                            if (in_array('postal_code', $types)) {
                                $pincode = $comp['long_name'];
                            }
                        }

                        // dd($cityName);
                        // 🔹 STEP 2: PINCODE FALLBACK from other results
                        if (empty($pincode)) {
                            foreach ($geoData['results'] as $result) {
                                foreach ($result['address_components'] as $comp) {
                                    if (in_array('postal_code', $comp['types'])) {
                                        $pincode = $comp['long_name'];
                                        break 2; // exit both loops
                                    }
                                }
                            }
                        }

                        // 🔹 STEP 3: PINCODE FALLBACK from postal_code_prefix (rare cases)
                        if (empty($pincode)) {
                            foreach ($geoData['results'] as $result) {
                                foreach ($result['address_components'] as $comp) {
                                    if (in_array('postal_code_prefix', $comp['types'])) {
                                        $pincode = $comp['long_name'];
                                        break 2;
                                    }
                                }
                            }
                        }

                        // 🔹 STEP 4: LAST RESORT — Only if still missing, re-hit API
                        if (empty($pincode)) {
                            $geoUrl = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";
                            $geoResponse = Http::get($geoUrl);
                            $geoData = $geoResponse->json();

                            if (!empty($geoData['results'])) {
                                foreach ($geoData['results'] as $result) {
                                    foreach ($result['address_components'] as $comp) {
                                        if (in_array('postal_code', $comp['types'])) {
                                            $pincode = $comp['long_name'];
                                            break 2;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                // dd($response);
                if ($cityName == "Delhi") {
                    $cityName = "New Delhi";
                } elseif ($cityName == 'Gurugram') {
                    $cityName = "gurgaon";
                } elseif ($cityName == 'Delhi Division') {
                    $cityName = "New Delhi";
                } elseif ($cityName == 'Gurgaon Division') {
                    $cityName = "gurgaon";
                }
                // 🔹 REMOVE "Division" if present in city name
                if (!empty($cityName) && str_contains($cityName, 'Division')) {
                    $cityName = trim(str_replace('Division', '', $cityName));
                }


                $city    = City::where('name', $cityName)->first();
                $state   = State::where('name', $stateName)->first();
                $country = Country::where('name', $countryName)->first();

                //   dd($pincode);

                if (!$city && !empty($cityName)) {
                    $city = City::create([
                        'name'     => $cityName,
                        'state_id' => $state?->id,
                        'status'   => 1,
                    ]);
                }
                $cityExist = $city ? Neighborhood::where('city_id', $city->id)->exists() : false;


                $notfound = [
                    'status' => true,
                    'code'   => 404,
                    'data'   => [
                        'neighbourhood_id' => 0,
                        'name'      => $area,
                        'area'      => $area,
                        'latitude'  => $lati,
                        'longitude' => $longi,
                        'pincode'   => $pincode,
                        'city' => $cityName,
                        'state' => $stateName,
                        'address' =>  $cityName . ' ' . $stateName . ' ' . $pincode,
                    ],
                ];



                if ($request->profile != 1) {
                    UserCurrentLocation::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'latitude'   => $lati,
                            'longitude'  => $longi,
                            'address'    => $address ?? "",
                            'area'       => $area ?? "",
                            'city_id'    => $city->id ?: null,
                            'state_id'   => $state->id ?: null,
                            'country_id' => $country->id ?: null,
                            'pincode'    => $pincode ?? "",
                        ]
                    );
                }

                if ($request->profile != 1) {
                    $api = "Current_Location_Save";
                } else {
                    $api = "Current_Location_Save_User_profile";
                }

                UserFlowLog::create([
                    'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                    // device id (firebase_token use kar le as fallback)
                    'device_id' => $request->header('device-id') ?? null,

                    // kaunsi API hit hui
                    'api_name' => $api,

                    // flow step (as per mapping)
                    'step' => 2,

                    // main ya side
                    'flow_type' => 'main',

                    // request data (sensitive hata ke)
                    'request_data' => $request->all(),

                    // response status
                    'response_status' => 200,

                    'response_data' => $notfound,

                    // IP (backend se)
                    'ip_address' => $request->ip(),

                    // user agent (optional but useful)
                    'user_agent' => $request->userAgent(),
                ]);

                $notfound = self::encryptdata($notfound);

                if ($cityExist) {
                    return response()->json([
                        'status' => false,
                        'code'   => 404,
                        'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet.',
                        'data' => $notfound
                    ], 200);
                }

                return response()->json([
                    'status' => false,
                    'code' => 200,
                    'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
                    'data' => $notfound
                ], 200);
            }



            /* ---------------------------------------------------------
                                        STEP 1: CHECK IN DB
                                    --------------------------------------------------------- */



            // 1️⃣ Only those that actually cover the user
            $overlappingNeighborhoods = $neighborhoods
                ->filter(fn($n) => $n->distance <= $n->primary_radius)
                ->sortBy('distance')
                ->values();
            // dd($overlappingNeighborhoods);


            // 3️⃣ Prepare data for response
            if ($overlappingNeighborhoods->isNotEmpty()) {

                if ($request->profile != 1) {
                    // $first = $overlappingNeighborhoods->first(); // DB save ke liye nearest valid
                    $apiKey = config('services.google_maps.key');
                    $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

                    $address = "";
                    $area = "";
                    $cityName = "";
                    $stateName = "";
                    $countryName = "";
                    $pincode = "";

                    $response = Http::get($url);

                    if ($response->ok()) {
                        $geoData = $response->json();

                        if (!empty($geoData['results'][0])) {

                            $address = $geoData['results'][0]['formatted_address'] ?? "";

                            foreach ($geoData['results'][0]['address_components'] as $comp) {
                                $types = $comp['types'];

                                if (in_array('administrative_area_level_3', $types)) $area = $comp['long_name'];

                                // FIX: multiple city sources
                                if (
                                    in_array('locality', $types) ||
                                    in_array('administrative_area_level_2', $types)
                                ) {
                                    $cityName = $comp['long_name'];
                                }

                                if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                                if (in_array('country', $types)) $countryName = $comp['long_name'];
                                if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                            }

                            // 🔹 STEP 2: PINCODE FALLBACK from other results
                            if (empty($pincode)) {
                                foreach ($geoData['results'] as $result) {
                                    foreach ($result['address_components'] as $comp) {
                                        if (in_array('postal_code', $comp['types'])) {
                                            $pincode = $comp['long_name'];
                                            break 2; // exit both loops
                                        }
                                    }
                                }
                            }

                            // 🔹 STEP 3: PINCODE FALLBACK from postal_code_prefix (rare cases)
                            if (empty($pincode)) {
                                foreach ($geoData['results'] as $result) {
                                    foreach ($result['address_components'] as $comp) {
                                        if (in_array('postal_code_prefix', $comp['types'])) {
                                            $pincode = $comp['long_name'];
                                            break 2;
                                        }
                                    }
                                }
                            }

                            // 🔹 STEP 4: LAST RESORT — Only if still missing, re-hit API
                            if (empty($pincode)) {
                                $geoUrl = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";
                                $geoResponse = Http::get($geoUrl);
                                $geoData = $geoResponse->json();

                                if (!empty($geoData['results'])) {
                                    foreach ($geoData['results'] as $result) {
                                        foreach ($result['address_components'] as $comp) {
                                            if (in_array('postal_code', $comp['types'])) {
                                                $pincode = $comp['long_name'];
                                                break 2;
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                    // dd($response);

                    if ($cityName == "Delhi") {
                        $cityName = "New Delhi";
                    } elseif ($cityName == 'Gurugram') {
                        $cityName = "gurgaon";
                    } elseif ($cityName == 'Delhi Division') {
                        $cityName = "New Delhi";
                    } elseif ($cityName == 'Gurgaon Division') {
                        $cityName = "gurgaon";
                    }

                    // 🔹 REMOVE "Division" if present in city name
                    if (!empty($cityName) && str_contains($cityName, 'Division')) {
                        $cityName = trim(str_replace('Division', '', $cityName));
                    }


                    // dd($response);

                    $city    = City::where('name', $cityName)->first();
                    $state   = State::where('name', $stateName)->first();
                    $country = Country::where('name', $countryName)->first();

                    UserCurrentLocation::updateOrCreate(
                        ['user_id' => $user->id],
                        [
                            'latitude'   => $lati,
                            'longitude'  => $longi,
                            'address'    => $address ?? "",
                            'area'       => $area ?? "",
                            'city_id'    => $city->id ?: null,
                            'state_id'   => $state->id ?: null,
                            'country_id' => $country->id ?: null,
                            'pincode'    => $pincode ?? "",
                        ]
                    );
                }

                $formatted = $overlappingNeighborhoods->map(function ($item) use ($lati, $longi) {
                    return [
                        'neighbourhood_id'   => $item->id,
                        'neighbourhood_name' => $item->name,
                        'distance_km'        => round($item->distance, 3),
                        'latitude'           => $lati,
                        'longitude'          => $longi,
                        'state'              => optional($item->state)->name ?? "",
                        'city'               => optional($item->city)->name ?? "",
                        'pincode'            => $item->pincode ?? "",
                        'address'            => optional($item->city)->name ?? "" . ' ' .  optional($item->state)->name ?? "" . ' ' . $item->pincode,
                    ];
                });

                $response = [
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data'    => $formatted,
                ];

                if ($request->profile != 1) {
                    $api = "Current_Location_Save";
                } else {
                    $api = "Current_Location_Save_User_profile";
                }

                UserFlowLog::create([
                    'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                    // device id (firebase_token use kar le as fallback)
                    'device_id' => $request->header('device-id') ?? null,

                    // kaunsi API hit hui
                    'api_name' => $api,

                    // flow step (as per mapping)
                    'step' => 2,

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


                return response()->json([
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data' => self::encryptdata($response),
                ], 200);
            }
        } else {

            Log::info($user->name . 'CURRENT == 0 block hit manual log');


            $lati  = $request->latitude;
            $longi = $request->longitude;


            $radius = 3.5;
            $earthRadius = 6371;

            $latRange = $radius / 111;
            $lonRange = $radius / (111 * cos(deg2rad($lati)));



            /* --------------------------------------------------
                                        | RESTRICTED AREAS (BROAD + EXACT)
                                        -------------------------------------------------- */
            $restrictedAreas = [
                'chirag',        // broad
                'chirag delhi',  // exact
                'chirag dilli',
                'khanpur',
                // future:
                // 'okhla',
                // 'seelampur',
            ];

            $apiKey = config('services.google_maps.key');
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

            /* --------------------------------------------------
                                            | HIT GOOGLE GEOCODE API
                                            -------------------------------------------------- */
            $googleTextParts = [];

            $geoRes = Http::get($url);

            if ($geoRes->ok()) {
                $geo = $geoRes->json();

                $pincode = '';

                if (!empty($geo['results'])) {
                    foreach ($geo['results'] as $result) {

                        // formatted address
                        if (!empty($result['formatted_address'])) {
                            $googleTextParts[] = strtolower($result['formatted_address']);
                        }

                        // address components
                        if (!empty($result['address_components'])) {
                            foreach ($result['address_components'] as $comp) {
                                if (!empty($comp['long_name'])) {
                                    $googleTextParts[] = strtolower($comp['long_name']);
                                }
                                if (!empty($comp['short_name'])) {
                                    $googleTextParts[] = strtolower($comp['short_name']);
                                }
                                if (!empty($comp['types']) && in_array('postal_code', $comp['types'])) {
                                    $pincode = $comp['long_name'];
                                }
                            }
                        }
                    }
                }
            }

            /* --------------------------------------------------
                                        | CLEAN TEXT (REMOVE NUMBERS, SYMBOLS, LAT/LNG NOISE)
                                        -------------------------------------------------- */
            $googleText = implode(' ', $googleTextParts);
            $googleText = preg_replace('/[^a-z\s]/', ' ', $googleText); // only words
            $googleText = preg_replace('/\s+/', ' ', $googleText);
            $googleText = trim($googleText);

            /* --------------------------------------------------
                                        | ABSOLUTE BROAD + WORD-BOUNDARY CHECK
                                        -------------------------------------------------- */
            foreach ($restrictedAreas as $blocked) {

                $blocked = strtolower(trim($blocked));

                // strict word-boundary match
                if (preg_match('/\b' . preg_quote($blocked, '/') . '\b/', $googleText)) {

                    $notfound = self::encryptdata([
                        'status' => true,
                        'code'   => 404,
                        'data'   => [
                            'neighbourhood_id' => 0,
                            'area'      => $blocked,
                            'latitude'  => $lati,
                            'longitude' => $longi,
                            'pincode'   => $pincode ?? '',
                            'city' => "New Delhi",
                            'state' => "Delhi",
                            'address' =>  "New Delhi  Delhi " . $pincode ?? "",


                        ],
                    ]);

                    $logdata = [
                        'status' => true,
                        'code'   => 404,
                        'data'   => [
                            'neighbourhood_id' => 0,
                            'area'      => $blocked,
                            'latitude'  => $lati,
                            'longitude' => $longi,
                            'pincode'   => $pincode ?? '',
                        ],
                    ];

                    UserFlowLog::create([
                        'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                        // device id (firebase_token use kar le as fallback)
                        'device_id' => $request->header('device-id') ?? null,

                        // kaunsi API hit hui
                        'api_name' => 'Current_Location_Manual_1',

                        // flow step (as per mapping)
                        'step' => 2,

                        // main ya side
                        'flow_type' => 'main',

                        // request data (sensitive hata ke)
                        'request_data' => $request->all(),

                        // response status
                        'response_status' => 200,

                        'response_data' => $logdata,

                        // IP (backend se)
                        'ip_address' => $request->ip(),

                        // user agent (optional but useful)
                        'user_agent' => $request->userAgent(),
                    ]);


                    return response()->json([
                        'status'  => false,
                        'code'    => 404,
                        'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                        'data'    => $notfound,
                    ], 200);
                }
            }

            // ---------------------------------------------------------
            // STEP 0: EXACT LAT-LONG MATCH (ABSOLUTE MATCH)
            // ---------------------------------------------------------
            $exact = Neighborhood::select(
                'id',
                'name',
                'latitude',
                'longitude',
                'city_id',
                'state_id',
                'pincode',
                'status'
            )
                ->where('latitude', $lati)
                ->where('longitude', $longi)
                ->with('city', 'state')
                ->where('status', 1)
                ->first();

            if ($exact) {
                $formatted = [[
                    'neighbourhood_id'   => $exact->id,
                    'neighbourhood_name' => $exact->name,
                    'distance_km'        => 0.0,
                    'latitude'           => $exact->latitude,
                    'longitude'          => $exact->longitude,
                    'state'              => optional($exact->state)->name ?? "",
                    'city'               => optional($exact->city)->name ?? "",
                    'pincode'            => $exact->pincode ?? "",
                ]];

                $response = [
                    'status'  => true,
                    'code'    => 200,
                    'message' => 'success',
                    'data'    => $formatted,
                ];

                UserFlowLog::create([
                    'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                    // device id (firebase_token use kar le as fallback)
                    'device_id' => $request->header('device-id') ?? null,

                    // kaunsi API hit hui
                    'api_name' => 'Current_Location_Manual_2',

                    // flow step (as per mapping)
                    'step' => 2,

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

                return response()->json([
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data'   => self::encryptdata($response),
                ], 200);
            }

            /* --------------------------------------------------
                                        | STEP 0.5: GOOGLE → EXACT SUBLOCALITY MATCH (LEVEL 1 & 2)
                                        -------------------------------------------------- */
            $apiKey = config('services.google_maps.key');
            $geoUrl = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";
            $geoRes = Http::get($geoUrl);

            $geo = [];
            $cityName = null;
            $pincode = null;
            $addressParts = [
                'state' => null,
                'country' => null,
            ];

            $sublocalities = []; // 👈 only level_1 & level_2

            if ($geoRes->ok()) {
                $geo = $geoRes->json();

                if (!empty($geo['results'][0]['address_components'])) {
                    foreach ($geo['results'][0]['address_components'] as $comp) {

                        // ✅ ONLY pick sublocality_level_1 & sublocality_level_2
                        if (
                            in_array('political', $comp['types']) &&
                            in_array('sublocality', $comp['types']) &&
                            (in_array('sublocality_level_1', $comp['types']) ||
                                in_array('sublocality_level_2', $comp['types']))
                        ) {
                            $sublocalities[] = $comp['long_name']; // ex: Sector 16A, Sector 107
                        }

                        if (in_array('locality', $comp['types'])) {
                            $cityName = $comp['long_name'];
                        }

                        if (in_array('administrative_area_level_1', $comp['types'])) {
                            $addressParts['state'] = $comp['long_name'];
                            $stateName = $comp['long_name'];
                        }

                        if (in_array('country', $comp['types'])) {
                            $addressParts['country'] = $comp['long_name'];
                        }

                        if (in_array('postal_code', $comp['types'])) {
                            $pincode = $comp['long_name'];
                        }
                    }
                }
            }

            /* Delhi normalization */
            if ($cityName === 'Delhi') {
                $cityName = 'New Delhi';
            } elseif ($cityName == 'Gurugram') {
                $cityName = "gurgaon";
            }

            /* --------------------------------------------------
                                        | NORMALIZE TEXT (SPACE + DASH REMOVE, LOWERCASE)
                                        -------------------------------------------------- */

            $normalizeGoogle = function ($text) {
                $text = strtolower(trim($text));
                $text = preg_replace('/[^a-z0-9 ]/', ' ', $text); // keep letters, numbers, spaces
                $text = preg_replace('/\s+/', ' ', $text);        // collapse multiple spaces

                // Roman numerals → numbers
                $text = str_replace(
                    [' i ', ' ii ', ' iii ', ' iv ', ' v '],
                    [' 1 ', ' 2 ', ' 3 ', ' 4 ', ' 5 '],
                    $text
                );

                // GK handler
                if (preg_match('/\bgk[ ]*\d*\b/', $text)) {
                    // convert gk2 → gk 2
                    $text = preg_replace('/gk\s*([0-9]+)/i', 'gk $1', $text);
                    // expand GK → Greater Kailash
                    $text = preg_replace('/\bgk\b/i', 'greater kailash', $text);
                }

                // letter + number → add space (e.g., Sector16 → Sector 16)
                $text = preg_replace('/([a-z]+)\s*([0-9]+)/', '$1 $2', $text);

                return trim($text);
            };

            // Normalize all sublocalities
            $normalizedSublocalities = array_map($normalizeGoogle, $sublocalities);

            // $flatSub = 'sector16a';

            // $check = Neighborhood::whereRaw("LOWER(REPLACE(REPLACE(REPLACE(name,' ','') ,'-','') ,'_','')) = ?", [$flatSub])->get();

            // dd($check->pluck('name'));

            // dd($normalizedSublocalities);

            /* --------------------------------------------------
                | Query neighborhoods
             -------------------------------------------------- */
            $googleMatchedNeighborhoods = Neighborhood::with(['city', 'state', 'country'])
                ->where(function ($q) use ($normalizedSublocalities) {
                    foreach ($normalizedSublocalities as $sub) {
                        // flatten input to remove spaces/dashes/underscores
                        $flatSub = strtolower(preg_replace('/[^a-z0-9]/', '', $sub));

                        $q->orWhereRaw("
                    LOWER(REPLACE(REPLACE(REPLACE(name,' ','') ,'-','') ,'_','')) LIKE ?
                    OR LOWER(REPLACE(REPLACE(REPLACE(area,' ','') ,'-','') ,'_','')) LIKE ?
                    OR LOWER(REPLACE(REPLACE(REPLACE(description,' ','') ,'-','') ,'_','')) LIKE ?
                ", ["%{$flatSub}%", "%{$flatSub}%", "%{$flatSub}%"]);
                    }
                })
                ->where('status', 1)
                ->limit(1)
                ->get();



            // dd($googleMatchedNeighborhoods);



            /* --------------------------------------------------
                                        | FINAL ADDRESS BUILD
                                        -------------------------------------------------- */
            $primaryNeighbourhood = $sublocalities[0] ?? null;

            $finalAddressParts = array_filter([
                $primaryNeighbourhood,
                $cityName,
                $addressParts['state'],
                $pincode,
                $addressParts['country'],
            ]);

            $finalAddress = !empty($finalAddressParts)
                ? implode(', ', $finalAddressParts)
                : ($geo['results'][0]['formatted_address'] ?? '');
            // dd($geo['results']);
            if ($googleMatchedNeighborhoods->isEmpty()) {
                // no match → show fallback
                $googleSuggestions = [
                    [
                        'neighbourhood_id' => 0,
                        'name' => $primaryNeighbourhood ?? $finalAddress,
                        'area' => $primaryNeighbourhood ?? $finalAddress,
                        'geo_address' => $geo['results'][0]['formatted_address'] ?? $finalAddress,
                        'address' => $cityName . ' ' . $stateName . ' ' . $pincode,
                        'state' => $addressParts['state'],
                        'city' => $cityName,
                        'pincode' => $pincode,
                        'latitude' => $lati,
                        'longitude' => $longi,
                        'distance_km' => 0,
                    ]
                ];



                // return response()->json([
                //     'status' => false,
                //     'code' => 404,
                //     'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                //     'data' => $googleSuggestions
                // ], 200);

                if ($cityName == "Delhi") {
                    $cityName = "New Delhi";
                } elseif ($cityName == 'Gurugram') {
                    $cityName = "gurgaon";
                }

                /* --------------------------------------------------
                                            | CITY EXISTENCE CHECK
                                            -------------------------------------------------- */
                $city = $cityName ? City::where('name', $cityName)->first() : null;
                $cityexist = $city ? Neighborhood::where('city_id', $city->id)->exists() : false;

                UserFlowLog::create([
                    'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                    // device id (firebase_token use kar le as fallback)
                    'device_id' => $request->header('device-id') ?? null,

                    // kaunsi API hit hui
                    'api_name' => 'Current_Location_Manual_3',

                    // flow step (as per mapping)
                    'step' => 2,

                    // main ya side
                    'flow_type' => 'main',

                    // request data (sensitive hata ke)
                    'request_data' => $request->all(),

                    // response status
                    'response_status' => 200,

                    'response_data' => $googleSuggestions,

                    // IP (backend se)
                    'ip_address' => $request->ip(),

                    // user agent (optional but useful)
                    'user_agent' => $request->userAgent(),
                ]);


                $googleSuggestions = self::encryptdata($googleSuggestions);
                /* --------------------------------------------------
                                            | FINAL RESPONSE
                                            -------------------------------------------------- */
                if ($cityexist) {
                    return response()->json([
                        'status' => false,
                        'code' => 404,
                        'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                        'data' => $googleSuggestions
                    ], 200);
                } else {
                    return response()->json([
                        'status' => false,
                        'code' => 404,
                        'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
                        'data' => $googleSuggestions
                    ], 200);
                }
            }


            /* ---------------------------------------------------------
                                        STEP 1: FIRST CHECK DB USING HAVERSINE
                                        --------------------------------------------------------- */

            $latRange = $radius / 111;
            $lonRange = $radius / (111 * cos(deg2rad($lati)));

            $neighborhoods = Neighborhood::select(
                'id',
                'name',
                'latitude',
                'longitude',
                'city_id',
                'state_id',
                'country_id',
                'pincode',
                'area',
                'geo_address',
                'status'
            )
                ->whereBetween('latitude', [$lati - $latRange, $lati + $latRange])
                ->whereBetween('longitude', [$longi - $lonRange, $longi + $lonRange])
                ->with('city', 'state')
                ->selectRaw("
                                                (2 * $earthRadius * ASIN(
                                                    SQRT(
                                                        POWER(SIN(RADIANS((latitude - ?)/2)), 2) +
                                                        COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                                                        POWER(SIN(RADIANS((longitude - ?)/2)), 2)
                                                    )
                                                )) AS distance
                                            ", [$lati, $lati, $longi])
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->where('status', 1)
                ->having('distance', '<=', $radius)
                ->orderBy('distance', 'asc')
                ->limit(3)
                ->get();


            /* ---------------------------------------------------------
                                        IF DB FOUND → RETURN DIRECTLY (NO GOOGLE API)
                                        --------------------------------------------------------- */
            if (!$neighborhoods->isEmpty()) {
                $formatted = $neighborhoods->map(function ($item) use ($lati, $longi) {
                    return [
                        'neighbourhood_id'   => $item->id,
                        'neighbourhood_name' => $item->name,
                        'distance_km'        => round($item->distance, 3),
                        'latitude'           => $item->latitude,
                        'longitude'          => $item->longitude,
                        'state'              => optional($item->state)->name ?? "",
                        'city'               => optional($item->city)->name ?? "",
                        'pincode'            => $item->pincode ?? "",
                        'address' => optional($item->city)->name ?? "" . ' ' . optional($item->state)->name ?? "" . $item->pincode,
                    ];
                });


                $response = [
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data'    => $formatted,
                ];

                UserFlowLog::create([
                    'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                    // device id (firebase_token use kar le as fallback)
                    'device_id' => $request->header('device-id') ?? null,

                    // kaunsi API hit hui
                    'api_name' => 'Current_Location_Manual_4',

                    // flow step (as per mapping)
                    'step' => 2,

                    // main ya side
                    'flow_type' => 'main',

                    // request data (sensitive hata ke)
                    'request_data' => $request->all(),

                    // response status
                    'response_status' => 200,

                    'response_data' => $formatted,

                    // IP (backend se)
                    'ip_address' => $request->ip(),

                    // user agent (optional but useful)
                    'user_agent' => $request->userAgent(),
                ]);


                return response()->json([
                    'status' => true,
                    'code'   => 200,
                    'message' => 'success',
                    'data' => self::encryptdata($response),
                ], 200);
            }

            /* ---------------------------------------------------------
                                        STEP 2: IF DB NOT FOUND → NOW CALL GOOGLE API
                                        --------------------------------------------------------- */

            $apiKey = config('services.google_maps.key');
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

            $area = null;
            $cityName = null;
            $stateName = null;
            $countryName = null;
            $pincode = null;

            $response = Http::get($url);



            if ($response->ok()) {
                $geoData = $response->json();

                if (!empty($geoData['results'][0])) {
                    foreach ($geoData['results'][0]['address_components'] as $comp) {
                        $types = $comp['types'];

                        if (in_array('sublocality_level_1', $types)) $area = $comp['long_name'];
                        if (in_array('locality', $types)) $cityName = $comp['long_name'];
                        if (in_array('administrative_area_level_1', $types)) $stateName = $comp['long_name'];
                        if (in_array('country', $types)) $countryName = $comp['long_name'];
                        if (in_array('postal_code', $types)) $pincode = $comp['long_name'];
                    }
                }
            }

            if ($cityName == "Delhi") {
                $cityName = "New Delhi";
            } elseif ($cityName == 'Gurugram') {
                $cityName = "gurgaon";
            }



            $city = City::where('name', $cityName)->first() ?: null;

            $state = State::where('name', $stateName)->first() ?: null;

            if (!$city && !empty($cityName)) {
                $city = City::create([
                    'name'     => $cityName,
                    'state_id' => $state->id ?? null,
                    'status'   => 1,
                ]);
            }

            // --------------------------------------------------
            // TEMP FALLBACK: GOOGLE AREA → DB SEARCH (LIKE QUERY)
            // --------------------------------------------------

            if ($area || $cityName) {

                $searchTerm = strtolower(trim($area ?: $cityName));
                $fallbackQuery = strtolower(trim($area ?: $cityName));

                $cleanQuery = $fallbackQuery;

                // CLEANING
                $clean = preg_replace('/[^a-z0-9 ]/', ' ', $cleanQuery);
                $clean = preg_replace('/\s+/', ' ', $clean);

                // Roman
                $clean = str_replace(
                    [' i ', ' ii ', ' iii ', ' iv ', ' v '],
                    [' 1 ', ' 2 ', ' 3 ', ' 4 ', ' 5 '],
                    $clean
                );

                // GK handler
                if (preg_match('/\bgk[ ]*\d*\b/', $clean)) {
                    $clean = preg_replace('/gk\s*([0-9]+)/i', 'gk $1', $clean);
                    $clean = preg_replace('/\bgk\b/i', 'greater kailash', $clean);
                }

                // letter + number spacing
                $clean = preg_replace('/([a-z]+)\s*([0-9]+)/', '$1 $2', $clean);

                $cleanQuery = trim($clean);

                $words = preg_split('/\s+/', $cleanQuery);
                $wordCount = count($words);

                $combinations = [];
                for ($i = 0; $i < $wordCount; $i++) {
                    for ($j = $i; $j < $wordCount; $j++) {
                        $combinations[] = implode(' ', array_slice($words, $i, $j - $i + 1));
                    }
                }
                $combinations = array_unique($combinations);

                // Roman auto-match
                $romanMap = [
                    '1' => ['1', 'i'],
                    '2' => ['2', 'ii'],
                    '3' => ['3', 'iii'],
                    '4' => ['4', 'iv'],
                    '5' => ['5', 'v'],
                ];

                $romanMatches = [];
                if (preg_match('/([0-9]+)/', $cleanQuery, $m)) {
                    $number = $m[1];
                    $textOnly = trim(str_replace($number, '', $cleanQuery));

                    if (isset($romanMap[$number])) {
                        foreach ($romanMap[$number] as $r) {
                            $romanMatches[] = trim($textOnly . ' ' . $r);
                        }
                    }
                }

                $allCombinations = array_unique(array_merge($combinations, $romanMatches));


                $fallbackNeighborhoods = Neighborhood::with(['city', 'state'])
                    ->where('city_id', optional($city)->id)
                    ->where(function ($q) use ($cleanQuery, $allCombinations) {

                        // Exact + Roman
                        $q->where(function ($sub) use ($allCombinations) {
                            foreach ($allCombinations as $combo) {
                                $sub->orWhereRaw('LOWER(name) = ?', [$combo])
                                    ->orWhereRaw('LOWER(area) = ?', [$combo])
                                    ->orWhereRaw('LOWER(geo_address) = ?', [$combo]);
                            }
                        })

                            // Partial
                            ->orWhere(function ($sub) use ($cleanQuery) {
                                $sub->whereRaw('LOWER(name) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(area) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(geo_address) LIKE ?', ["{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(name) LIKE ?', ["%{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(area) LIKE ?', ["%{$cleanQuery}%"])
                                    ->orWhereRaw('LOWER(geo_address) LIKE ?', ["%{$cleanQuery}%"]);
                            });
                    })
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->orderByRaw("
        CASE
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(name) = LOWER('{$c}') THEN 1")->implode(' ') . "
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(area) = LOWER('{$c}') THEN 2")->implode(' ') . "
            WHEN LOWER(name) LIKE LOWER(?) THEN 3
            WHEN LOWER(area) LIKE LOWER(?) THEN 4
            ELSE 5
        END
    ", ["{$cleanQuery}%", "{$cleanQuery}%"])
                    ->where('status', 1)

                    ->limit(10)
                    ->get();

                if ($fallbackNeighborhoods->isNotEmpty()) {

                    $formatted = $fallbackNeighborhoods->map(function ($item) use ($lati, $longi, $earthRadius) {

                        // distance nikal rahe hain SAME format ke liye
                        $distance = (2 * $earthRadius * asin(sqrt(
                            pow(sin(deg2rad($item->latitude - $lati) / 2), 2) +
                                cos(deg2rad($lati)) * cos(deg2rad($item->latitude)) *
                                pow(sin(deg2rad($item->longitude - $longi) / 2), 2)
                        )));

                        return [
                            'neighbourhood_id'   => $item->id,
                            'neighbourhood_name' => $item->name,
                            'distance_km'        => round($distance, 3),
                            'latitude'           => $item->latitude,
                            'longitude'          => $item->longitude,
                            'state'              => optional($item->state)->name ?? "",
                            'city'               => optional($item->city)->name ?? "",
                            'pincode'            => $item->pincode ?? "",
                            'address' => optional($item->city)->name ?? "" . ' ' . optional($item->state)->name ?? "" . $item->pincode ?? "",
                        ];
                    });

                    $response = [
                        'status' => true,
                        'code'   => 200,
                        'message' => 'success',
                        'data'   => $formatted,
                    ];

                    UserFlowLog::create([
                        'user_id' => $user->id, // 👈 authUser nahi, yaha naya user bana hai

                        // device id (firebase_token use kar le as fallback)
                        'device_id' => $request->header('device-id') ?? null,

                        // kaunsi API hit hui
                        'api_name' => 'Current_Location_Manual_5',

                        // flow step (as per mapping)
                        'step' => 2,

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

                    return response()->json([
                        'status' => true,
                        'code'   => 200,
                        'message' => 'success',
                        'data'   => self::encryptdata($response),
                    ], 200);
                }
            }


            /* ---------------------------------------------------------
            STEP 3: CITY EXIST CHECK (YOUR OLD LOGIC SAME)
            --------------------------------------------------------- */

            $notfound = [
                'status' => true,
                'code'   => 404,
                'data'   => [
                    'neighbourhood_id' => 0,
                    'area'      => $area,
                    'latitude'  => $lati,
                    'longitude' => $longi,
                    'pincode'   => $pincode,
                    'address' => $cityName . ' ' . $stateName . ' ' . $pincode,
                ],
            ];


            UserFlowLog::create([
                'user_id' => $user->id,


                'device_id' => $request->header('device-id') ?? null,

                // kaunsi API hit hui
                'api_name' => 'Current_Location_Manual_6',

                // flow step (as per mapping)
                'step' => 2,

                // main ya side
                'flow_type' => 'main',

                // request data (sensitive hata ke)
                'request_data' => $request->all(),

                // response status
                'response_status' => 200,

                'response_data' => $notfound,

                // IP (backend se)
                'ip_address' => $request->ip(),

                // user agent (optional but useful)
                'user_agent' => $request->userAgent(),
            ]);

            $cityExist = Neighborhood::where('city_id', optional($city)->id ?? 0)->exists();

            if ($cityExist) {
                return response()->json([
                    'status' => false,
                    'code'   => 404,
                    'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                    'data' => self::encryptdata($notfound)
                ], 200);
            } else {
                return response()->json([
                    'status' => false,
                    'code' => 200,
                    'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
                    'data' => self::encryptdata($notfound)
                ], 200);
            }
        }
    }


    public function googlePlaceSuggestions(Request $request)
    {
        $query = trim($request->input('query'));

        $user = Auth::user();
        $user_id = $user->id;
        $user = User::with('currentLocation')->find($user_id);

        if (!$query) {
            return response()->json([
                'status' => false,
                'message' => 'Query required'
            ], 400);
        }

        $cleanQuery = strtolower(trim($query));

        // CLEANING
        $clean = preg_replace('/[^a-z0-9 ]/', ' ', $cleanQuery);
        $clean = preg_replace('/\s+/', ' ', $clean);

        // Roman
        $clean = str_replace([' i ', ' ii ', ' iii ', ' iv ', ' v '], [' 1 ', ' 2 ', ' 3 ', ' 4 ', ' 5 '], $clean);

        // 🔥 FIXED GK handler (gk, gk2, gk-2, gkii, gk ii everything)
        if (preg_match('/\bgk[ ]*\d*\b/', $clean)) {

            // convert "gk2" to "gk 2"
            $clean = preg_replace('/gk\s*([0-9]+)/i', 'gk $1', $clean);

            // expand GK → Greater Kailash
            $clean = preg_replace('/\bgk\b/i', 'greater kailash', $clean);
        }

        // letter + number → space
        $clean = preg_replace('/([a-z]+)\s*([0-9]+)/', '$1 $2', $clean);

        $cleanQuery = trim($clean);

        // split AFTER normalization
        $words = preg_split('/\s+/', $cleanQuery);
        $wordCount = count($words);

        // combinations
        $combinations = [];
        for ($i = 0; $i < $wordCount; $i++) {
            for ($j = $i; $j < $wordCount; $j++) {
                $slice = array_slice($words, $i, $j - $i + 1);
                $combinations[] = implode(' ', $slice);
            }
        }
        $combinations = array_unique($combinations);



        // -------------------------------
        // 2. Roman numeral auto-matching
        // Example: 2 → ["2", "ii"]
        // -------------------------------
        $romanMap = [
            '1' => ['1', 'i'],
            '2' => ['2', 'ii'],
            '3' => ['3', 'iii'],
            '4' => ['4', 'iv'],
            '5' => ['5', 'v'],
        ];

        $romanMatches = [];

        if (preg_match('/([0-9]+)/', $cleanQuery, $m)) {
            $number = $m[1];
            $textOnly = trim(str_replace($number, '', $cleanQuery));

            if (isset($romanMap[$number])) {
                foreach ($romanMap[$number] as $r) {
                    $romanMatches[] = trim($textOnly . ' ' . $r);
                }
            }
        }

        // Merge combinations + roman
        $allCombinations = array_unique(array_merge($combinations, $romanMatches));

        $tokens = array_values(array_filter(
            preg_split('/\s+/', $cleanQuery),
            fn($t) => strlen($t) > 1
        ));

        $noiseWords = ['east', 'west', 'north', 'south', 'delhi', 'new', 'ncr'];

        $tokens = array_values(array_filter($tokens, function ($t) use ($noiseWords) {
            return !in_array($t, $noiseWords);
        }));

        // -------------------------------
        // 3. Query with Roman + Partial search
        // -------------------------------
        $neighborhoods = Neighborhood::with(['city', 'state', 'country'])
            ->where(function ($q) use ($cleanQuery, $allCombinations, $tokens) {

                // --- Exact match with roman support ---
                $q->where(function ($sub) use ($allCombinations) {
                    foreach ($allCombinations as $combo) {
                        $sub->orWhereRaw("LOWER(name) = ?", [$combo])
                            ->orWhereRaw("LOWER(area) = ?", [$combo])
                            ->orWhereRaw("LOWER(geo_address) = ?", [$combo]);
                    }
                })

                    // --- Partial match (starts-with + contains) ---
                    ->orWhere(function ($sub) use ($cleanQuery) {
                        $sub->where('name', 'LIKE', "{$cleanQuery}%")
                            ->orWhere('area', 'LIKE', "{$cleanQuery}%")
                            ->orWhere('geo_address', 'LIKE', "{$cleanQuery}%")
                            ->orWhere('name', 'LIKE', "%{$cleanQuery}%")
                            ->orWhere('area', 'LIKE', "%{$cleanQuery}%")
                            ->orWhere('geo_address', 'LIKE', "%{$cleanQuery}%");
                    })->orWhere(function ($sub) use ($tokens) {
                        foreach ($tokens as $t) {
                            $sub->where(function ($w) use ($t) {
                                $w->whereRaw("LOWER(name) LIKE ?", ["%{$t}%"])
                                    ->orWhereRaw("LOWER(area) LIKE ?", ["%{$t}%"])
                                    ->orWhereRaw("LOWER(geo_address) LIKE ?", ["%{$t}%"]);
                            });
                        }
                    });
            })->addSelect([
                'token_score' => function ($q) use ($tokens) {
                    $cases = [];

                    foreach ($tokens as $t) {
                        $t = addslashes($t);
                        $cases[] = "
                (CASE
                    WHEN LOWER(name) LIKE '%{$t}%' THEN 2
                    WHEN LOWER(area) LIKE '%{$t}%' THEN 1
                    WHEN LOWER(geo_address) LIKE '%{$t}%' THEN 1
                    ELSE 0
                END)
            ";
                    }

                    $q->selectRaw(implode(' + ', $cases));
                }
            ])


            // -------------------------------
            // 4. Smart ranking
            // -------------------------------
            ->orderByRaw("
            CASE
                " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(name) = LOWER(?) THEN 1")->implode(' ') . "
                " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(area) = LOWER(?) THEN 2")->implode(' ') . "
                WHEN LOWER(name) LIKE LOWER(?) THEN 3
                WHEN LOWER(area) LIKE LOWER(?) THEN 4
                ELSE 5
            END
        ", array_merge(
                $allCombinations,
                $allCombinations,
                ["{$cleanQuery}%", "{$cleanQuery}%"]
            ))

            ->limit(10)
            ->get();


        $suggestions = $neighborhoods->map(function ($n) use ($user) {
            $distance = null;

            if ($user->currentLocation) {
                $user_lat = $user->currentLocation->latitude;
                $user_long = $user->currentLocation->longitude;

                $earthRadius = 6371;
                $latFrom = deg2rad($user_lat);
                $lonFrom = deg2rad($user_long);
                $latTo = deg2rad($n->latitude);
                $lonTo = deg2rad($n->longitude);

                $latDelta = $latTo - $latFrom;
                $lonDelta = $lonTo - $lonFrom;

                $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
                    cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
                $distance = $earthRadius * $angle;
            }

            return [
                'neighbourhood_id' => $n->id,
                'name' => $n->name,
                'area' => $n->area,
                'geo_address' => $n->geo_address,
                'address' => $n->name . ' ' . $n->city->name . ' ' . $n->state->name . ' ' . $n->pincode,
                'state' => $n->state->name,
                'city' => $n->city->name,
                'pincode' => $n->pincode,
                'latitude' => $n->latitude,
                'longitude' => $n->longitude,
                'distance_km' => $distance !== null ? round($distance, 2) : null,
            ];
        })->toArray();

        /* 🔥 Fetch 2 Google suggestions also */
        $apiKey = config('services.google_maps.key');
        $area = $cleanQuery;

        $autoUrl = "https://maps.googleapis.com/maps/api/place/autocomplete/json?input="
            . urlencode($area)
            . "&components=country:in&key={$apiKey}";

        $autoResponse = Http::get($autoUrl);
        $autoData = $autoResponse->json();

        $googleSuggestions = [];

        if (!empty($autoData['predictions'])) {
            foreach (array_slice($autoData['predictions'], 0, 4) as $pred) {

                $placeId = $pred['place_id'];

                $detailUrl = "https://maps.googleapis.com/maps/api/place/details/json?place_id={$placeId}&key={$apiKey}";
                $detailResponse = Http::get($detailUrl);
                $detailData = $detailResponse->json();

                if (empty($detailData['result']['geometry']['location'])) {
                    continue;
                }

                $lat = $detailData['result']['geometry']['location']['lat'];
                $long = $detailData['result']['geometry']['location']['lng'];
                $formattedAddress = $detailData['result']['formatted_address'] ?? $pred['description'];

                $addressParts = [
                    'sublocality' => null,
                    'locality'    => null,
                    'state'       => null,
                    'country'     => null,
                    'pincode'     => null,
                ];

                $pincode = null;
                $cityName = null;

                if (!empty($detailData['result']['address_components'])) {
                    foreach ($detailData['result']['address_components'] as $comp) {

                        if (in_array('sublocality', $comp['types']) || in_array('sublocality_level_1', $comp['types'])) {
                            $addressParts['sublocality'] = $comp['long_name'];
                        }

                        if (in_array('locality', $comp['types'])) {
                            $addressParts['locality'] = $comp['long_name'];
                            $cityName = $comp['long_name'];
                        }

                        if (in_array('administrative_area_level_1', $comp['types'])) {
                            $addressParts['state'] = $comp['long_name'];
                        }

                        if (in_array('country', $comp['types'])) {
                            $addressParts['country'] = $comp['long_name'];
                        }

                        if (in_array('postal_code', $comp['types'])) {
                            $addressParts['pincode'] = $comp['long_name'];
                            $pincode = $comp['long_name'];
                        }
                    }
                }

                if ($cityName === 'Delhi') {
                    $cityName = 'New Delhi';
                    $addressParts['locality'] = 'New Delhi';
                }

                if (!$pincode) {
                    $geoUrl = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lat},{$long}&key={$apiKey}";
                    $geoResponse = Http::get($geoUrl);
                    $geoData = $geoResponse->json();

                    if (!empty($geoData['results'])) {
                        foreach ($geoData['results'] as $result) {
                            foreach ($result['address_components'] as $comp) {
                                if (in_array('postal_code', $comp['types'])) {
                                    $pincode = $comp['long_name'];
                                    $addressParts['pincode'] = $pincode;
                                    break 2;
                                }
                            }
                        }
                    }
                }

                $distance = null;
                if ($user->currentLocation) {
                    $user_lat  = $user->currentLocation->latitude;
                    $user_long = $user->currentLocation->longitude;

                    $earthRadius = 6371;
                    $latFrom = deg2rad($user_lat);
                    $lonFrom = deg2rad($user_long);
                    $latTo   = deg2rad($lat);
                    $lonTo   = deg2rad($long);

                    $latDelta = $latTo - $latFrom;
                    $lonDelta = $lonTo - $lonFrom;

                    $angle = 2 * asin(sqrt(
                        pow(sin($latDelta / 2), 2) +
                            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
                    ));

                    $distance = $earthRadius * $angle;
                }

                $finalAddressParts = array_filter([
                    $addressParts['sublocality'],
                    $addressParts['locality'],
                    $addressParts['state'],
                    $addressParts['pincode'],
                    $addressParts['country'],
                ]);

                $finalAddress = !empty($finalAddressParts)
                    ? implode(', ', $finalAddressParts)
                    : ($formattedAddress ?? $pred['description']);

                $googleSuggestions[] = [
                    'neighbourhood_id' => 0,
                    'name' => $addressParts['sublocality'] ?? $pred['description'],
                    'area' => $addressParts['sublocality'] ?? $pred['description'],
                    'geo_address' => $formattedAddress,
                    'address' => $finalAddress,
                    'state' => $addressParts['state'],
                    'city' => $cityName,
                    'pincode' => $pincode,
                    'latitude' => $lat,
                    'longitude' => $long,
                    'distance_km' => $distance !== null ? round($distance, 2) : null,
                ];
            }
        }

        $googleSuggestions = array_slice($googleSuggestions, 0, 5);

        // 🔥 Merge DB + 2 Google results
        // $finalSuggestions = array_merge($suggestions, $googleSuggestions);

        if (!empty($suggestions)) {
            return response()->json([
                'status' => true,
                'code' => 200,
                'source' => 'db',
                'message' => 'success',
                'data' => $suggestions
            ], 200);
        } else {
            return response()->json([
                'status' => true,
                'code' => 200,
                'source' => 'google',
                'message' => 'success',
                'data' => $googleSuggestions
            ], 200);
        }

        // return response()->json([
        //     'status' => true,
        //     'code' => 200,
        //     'source' => 'db+google',
        //     'message' => 'success',
        //     'data' => $finalSuggestions
        // ], 200);
    }



    public function googlePlaceSuggestionsoldcode(Request $request)
    {
        $query = trim($request->input('query'));

        $user = Auth::user();
        $user_id = $user->id;
        $user = User::with('currentLocation')->find($user_id);

        if (!$query) {
            return response()->json([
                'status' => false,
                'message' => 'Query required'
            ], 400);
        }

        $cleanQuery = strtolower(trim($query));

        // CLEANING
        $clean = preg_replace('/[^a-z0-9 ]/', ' ', $cleanQuery);
        $clean = preg_replace('/\s+/', ' ', $clean);

        // Roman
        $clean = str_replace([' i ', ' ii ', ' iii ', ' iv ', ' v '], [' 1 ', ' 2 ', ' 3 ', ' 4 ', ' 5 '], $clean);

        // 🔥 FIXED GK handler (gk, gk2, gk-2, gkii, gk ii everything)
        if (preg_match('/\bgk[ ]*\d*\b/', $clean)) {

            // convert "gk2" to "gk 2"
            $clean = preg_replace('/gk\s*([0-9]+)/i', 'gk $1', $clean);

            // expand GK → Greater Kailash
            $clean = preg_replace('/\bgk\b/i', 'greater kailash', $clean);
        }

        // letter + number → space
        $clean = preg_replace('/([a-z]+)\s*([0-9]+)/', '$1 $2', $clean);

        $cleanQuery = trim($clean);

        // split AFTER normalization
        $words = preg_split('/\s+/', $cleanQuery);
        $wordCount = count($words);

        // combinations
        $combinations = [];
        for ($i = 0; $i < $wordCount; $i++) {
            for ($j = $i; $j < $wordCount; $j++) {
                $slice = array_slice($words, $i, $j - $i + 1);
                $combinations[] = implode(' ', $slice);
            }
        }
        $combinations = array_unique($combinations);



        // -------------------------------
        // 2. Roman numeral auto-matching
        // Example: 2 → ["2", "ii"]
        // -------------------------------
        $romanMap = [
            '1' => ['1', 'i'],
            '2' => ['2', 'ii'],
            '3' => ['3', 'iii'],
            '4' => ['4', 'iv'],
            '5' => ['5', 'v'],
        ];

        $romanMatches = [];

        if (preg_match('/([0-9]+)/', $cleanQuery, $m)) {
            $number = $m[1];
            $textOnly = trim(str_replace($number, '', $cleanQuery));

            if (isset($romanMap[$number])) {
                foreach ($romanMap[$number] as $r) {
                    $romanMatches[] = trim($textOnly . ' ' . $r);
                }
            }
        }

        // Merge combinations + roman
        $allCombinations = array_unique(array_merge($combinations, $romanMatches));

        $tokens = array_values(array_filter(
            preg_split('/\s+/', $cleanQuery),
            fn($t) => strlen($t) > 1
        ));

        $noiseWords = ['east', 'west', 'north', 'south', 'delhi', 'new', 'ncr'];

        $tokens = array_values(array_filter($tokens, function ($t) use ($noiseWords) {
            return !in_array($t, $noiseWords);
        }));

        // -------------------------------
        // 3. Query with Roman + Partial search
        // -------------------------------
        $neighborhoods = Neighborhood::with(['city', 'state', 'country'])
            ->where(function ($q) use ($cleanQuery, $allCombinations, $tokens) {

                // --- Exact match with roman support ---
                $q->where(function ($sub) use ($allCombinations) {
                    foreach ($allCombinations as $combo) {
                        $sub->orWhereRaw("LOWER(name) = ?", [$combo])
                            ->orWhereRaw("LOWER(area) = ?", [$combo])
                            ->orWhereRaw("LOWER(geo_address) = ?", [$combo]);
                    }
                })

                    // --- Partial match (starts-with + contains) ---
                    ->orWhere(function ($sub) use ($cleanQuery) {
                        $sub->where('name', 'LIKE', "{$cleanQuery}%")
                            ->orWhere('area', 'LIKE', "{$cleanQuery}%")
                            ->orWhere('geo_address', 'LIKE', "{$cleanQuery}%")
                            ->orWhere('name', 'LIKE', "%{$cleanQuery}%")
                            ->orWhere('area', 'LIKE', "%{$cleanQuery}%")
                            ->orWhere('geo_address', 'LIKE', "%{$cleanQuery}%");
                    })->orWhere(function ($sub) use ($tokens) {
                        foreach ($tokens as $t) {
                            $sub->where(function ($w) use ($t) {
                                $w->whereRaw("LOWER(name) LIKE ?", ["%{$t}%"])
                                    ->orWhereRaw("LOWER(area) LIKE ?", ["%{$t}%"])
                                    ->orWhereRaw("LOWER(geo_address) LIKE ?", ["%{$t}%"]);
                            });
                        }
                    });
            })->addSelect([
                'token_score' => function ($q) use ($tokens) {
                    $cases = [];

                    foreach ($tokens as $t) {
                        $t = addslashes($t);
                        $cases[] = "
                (CASE
                    WHEN LOWER(name) LIKE '%{$t}%' THEN 2
                    WHEN LOWER(area) LIKE '%{$t}%' THEN 1
                    WHEN LOWER(geo_address) LIKE '%{$t}%' THEN 1
                    ELSE 0
                END)
            ";
                    }

                    $q->selectRaw(implode(' + ', $cases));
                }
            ])


            // -------------------------------
            // 4. Smart ranking
            // -------------------------------
            ->orderByRaw("
        CASE
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(name) = LOWER('{$c}') THEN 1")->implode(' ') . "
            " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(area) = LOWER('{$c}') THEN 2")->implode(' ') . "
            WHEN LOWER(name) LIKE LOWER(?) THEN 3
            WHEN LOWER(area) LIKE LOWER(?) THEN 4
            ELSE 5
        END
    ", ["{$cleanQuery}%", "{$cleanQuery}%"])

            ->limit(10)
            ->get();
        if ($neighborhoods->isNotEmpty()) {

            $suggestions = $neighborhoods->map(function ($n) use ($user) {
                $distance = null;

                if ($user->currentLocation) {
                    $user_lat = $user->currentLocation->latitude;
                    $user_long = $user->currentLocation->longitude;

                    $earthRadius = 6371;
                    $latFrom = deg2rad($user_lat);
                    $lonFrom = deg2rad($user_long);
                    $latTo = deg2rad($n->latitude);
                    $lonTo = deg2rad($n->longitude);

                    $latDelta = $latTo - $latFrom;
                    $lonDelta = $lonTo - $lonFrom;

                    $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
                        cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
                    $distance = $earthRadius * $angle;
                }

                return [
                    'neighbourhood_id' => $n->id,
                    'name' => $n->name,
                    'area' => $n->area,
                    'geo_address' => $n->geo_address,
                    'address' => $n->name . ' ' . $n->city->name . ' ' . $n->state->name . ' ' . $n->pincode,
                    'state' => $n->state->name,
                    'city' => $n->city->name,
                    'pincode' => $n->pincode,
                    'latitude' => $n->latitude,
                    'longitude' => $n->longitude,
                    'distance_km' => $distance !== null ? round($distance, 2) : null,
                ];
            })->toArray();

            /* 🔥 Fetch 2 Google suggestions also */
            $apiKey = config('services.google_maps.key');
            $area = $cleanQuery;

            $autoUrl = "https://maps.googleapis.com/maps/api/place/autocomplete/json?input="
                . urlencode($area)
                . "&components=country:in&key={$apiKey}";

            $autoResponse = Http::get($autoUrl);
            $autoData = $autoResponse->json();

            $googleSuggestions = [];

            if (!empty($autoData['predictions'])) {
                foreach (array_slice($autoData['predictions'], 0, 4) as $pred) {

                    $placeId = $pred['place_id'];

                    $detailUrl = "https://maps.googleapis.com/maps/api/place/details/json?place_id={$placeId}&key={$apiKey}";
                    $detailResponse = Http::get($detailUrl);
                    $detailData = $detailResponse->json();

                    if (empty($detailData['result']['geometry']['location'])) {
                        continue;
                    }

                    $lat = $detailData['result']['geometry']['location']['lat'];
                    $long = $detailData['result']['geometry']['location']['lng'];
                    $formattedAddress = $detailData['result']['formatted_address'] ?? $pred['description'];

                    $addressParts = [
                        'sublocality' => null,
                        'locality'    => null,
                        'state'       => null,
                        'country'     => null,
                        'pincode'     => null,
                    ];

                    $pincode = null;
                    $cityName = null;

                    if (!empty($detailData['result']['address_components'])) {
                        foreach ($detailData['result']['address_components'] as $comp) {

                            if (in_array('sublocality', $comp['types']) || in_array('sublocality_level_1', $comp['types'])) {
                                $addressParts['sublocality'] = $comp['long_name'];
                            }

                            if (in_array('locality', $comp['types'])) {
                                $addressParts['locality'] = $comp['long_name'];
                                $cityName = $comp['long_name'];
                            }

                            if (in_array('administrative_area_level_1', $comp['types'])) {
                                $addressParts['state'] = $comp['long_name'];
                            }

                            if (in_array('country', $comp['types'])) {
                                $addressParts['country'] = $comp['long_name'];
                            }

                            if (in_array('postal_code', $comp['types'])) {
                                $addressParts['pincode'] = $comp['long_name'];
                                $pincode = $comp['long_name'];
                            }
                        }
                    }

                    if ($cityName === 'Delhi') {
                        $cityName = 'New Delhi';
                        $addressParts['locality'] = 'New Delhi';
                    }

                    if (!$pincode) {
                        $geoUrl = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lat},{$long}&key={$apiKey}";
                        $geoResponse = Http::get($geoUrl);
                        $geoData = $geoResponse->json();

                        if (!empty($geoData['results'])) {
                            foreach ($geoData['results'] as $result) {
                                foreach ($result['address_components'] as $comp) {
                                    if (in_array('postal_code', $comp['types'])) {
                                        $pincode = $comp['long_name'];
                                        $addressParts['pincode'] = $pincode;
                                        break 2;
                                    }
                                }
                            }
                        }
                    }

                    $distance = null;
                    if ($user->currentLocation) {
                        $user_lat  = $user->currentLocation->latitude;
                        $user_long = $user->currentLocation->longitude;

                        $earthRadius = 6371;
                        $latFrom = deg2rad($user_lat);
                        $lonFrom = deg2rad($user_long);
                        $latTo   = deg2rad($lat);
                        $lonTo   = deg2rad($long);

                        $latDelta = $latTo - $latFrom;
                        $lonDelta = $lonTo - $lonFrom;

                        $angle = 2 * asin(sqrt(
                            pow(sin($latDelta / 2), 2) +
                                cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
                        ));

                        $distance = $earthRadius * $angle;
                    }

                    $finalAddressParts = array_filter([
                        $addressParts['sublocality'],
                        $addressParts['locality'],
                        $addressParts['state'],
                        $addressParts['pincode'],
                        $addressParts['country'],
                    ]);

                    $finalAddress = !empty($finalAddressParts)
                        ? implode(', ', $finalAddressParts)
                        : ($formattedAddress ?? $pred['description']);

                    $googleSuggestions[] = [
                        'neighbourhood_id' => 0,
                        'name' => $addressParts['sublocality'] ?? $pred['description'],
                        'area' => $addressParts['sublocality'] ?? $pred['description'],
                        'geo_address' => $formattedAddress,
                        'address' => $finalAddress,
                        'state' => $addressParts['state'],
                        'city' => $cityName,
                        'pincode' => $pincode,
                        'latitude' => $lat,
                        'longitude' => $long,
                        'distance_km' => $distance !== null ? round($distance, 2) : null,
                    ];
                }
            }

            // 🔥 Merge DB + 2 Google results
            $finalSuggestions = array_merge($suggestions, $googleSuggestions);

            return response()->json([
                'status' => true,
                'code' => 200,
                'source' => 'db+google',
                'message' => 'success',
                'data' => $finalSuggestions
            ], 200);
        }


        // if ($neighborhoods->isNotEmpty()) {
        //     $suggestions = $neighborhoods->map(function ($n) use ($user) {
        //         // Default distance null
        //         $distance = null;

        //         if ($user->currentLocation) {
        //             $user_lat = $user->currentLocation->latitude;
        //             $user_long = $user->currentLocation->longitude;

        //             // Haversine formula
        //             $earthRadius = 6371; // km
        //             $latFrom = deg2rad($user_lat);
        //             $lonFrom = deg2rad($user_long);
        //             $latTo = deg2rad($n->latitude);
        //             $lonTo = deg2rad($n->longitude);

        //             $latDelta = $latTo - $latFrom;
        //             $lonDelta = $lonTo - $lonFrom;

        //             $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
        //                 cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        //             $distance = $earthRadius * $angle; // in km
        //         }

        //         return [
        //             'neighbourhood_id' => $n->id,
        //             'name' => $n->name,
        //             'area' => $n->area,
        //             'geo_address' => $n->geo_address,
        //             'address' => $n->name . ' ' . $n->city->name . ' ' . $n->state->name . ' ' . $n->pincode,
        //             'state' => $n->state->name,
        //             'city' => $n->city->name,
        //             'pincode' => $n->pincode,
        //             'latitude' => $n->latitude,
        //             'longitude' => $n->longitude,
        //             'distance_km' => $distance !== null ? round($distance, 2) : null,
        //         ];
        //     });

        //     //       $data = [
        //     //     'staus' => true,
        //     //     'code' => 200,
        //     //     'source' => 'db',
        //     //     'message' => 'success',
        //     //     'data' => $suggestions
        //     // ];

        //     // $data = self::encryptdata($data);

        //     return response()->json([
        //         'status' => true,
        //         'code' => 200,
        //         'source' => 'db',
        //         'message' => 'success',
        //         'data' => $suggestions
        //     ], 200);
        // }

        $apiKey = 'AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I';
        $area = $cleanQuery;

        $autoUrl = "https://maps.googleapis.com/maps/api/place/autocomplete/json?input="
            . urlencode($area)
            . "&components=country:in&key={$apiKey}";


        $autoResponse = Http::get($autoUrl);
        $autoData = $autoResponse->json();

        $suggestions = [];
        $lat = $long = $pincode = $cityName = null;

        $googleSuggestions = [];

        if (!empty($autoData['predictions'])) {

            foreach ($autoData['predictions'] as $pred) {

                $placeId = $pred['place_id'];

                $detailUrl = "https://maps.googleapis.com/maps/api/place/details/json?place_id={$placeId}&key={$apiKey}";
                $detailResponse = Http::get($detailUrl);
                $detailData = $detailResponse->json();

                if (empty($detailData['result']['geometry']['location'])) {
                    continue;
                }

                $lat = $detailData['result']['geometry']['location']['lat'];
                $long = $detailData['result']['geometry']['location']['lng'];
                $formattedAddress = $detailData['result']['formatted_address'] ?? $pred['description'];

                /* -------------------------------
           INIT ADDRESS PARTS
        ------------------------------- */
                $addressParts = [
                    'sublocality' => null,
                    'locality'    => null,
                    'state'       => null,
                    'country'     => null,
                    'pincode'     => null,
                ];

                $pincode  = null;
                $cityName = null;

                /* -------------------------------
           ADDRESS COMPONENT PARSE
        ------------------------------- */
                if (!empty($detailData['result']['address_components'])) {
                    foreach ($detailData['result']['address_components'] as $comp) {

                        if (in_array('sublocality', $comp['types']) || in_array('sublocality_level_1', $comp['types'])) {
                            $addressParts['sublocality'] = $comp['long_name'];
                        }

                        if (in_array('locality', $comp['types'])) {
                            $addressParts['locality'] = $comp['long_name'];
                            $cityName = $comp['long_name'];
                        }

                        if (in_array('administrative_area_level_1', $comp['types'])) {
                            $addressParts['state'] = $comp['long_name'];
                        }

                        if (in_array('country', $comp['types'])) {
                            $addressParts['country'] = $comp['long_name'];
                        }

                        if (in_array('postal_code', $comp['types'])) {
                            $addressParts['pincode'] = $comp['long_name'];
                            $pincode = $comp['long_name'];
                        }
                    }
                }

                /* Delhi normalization */
                if ($cityName === 'Delhi') {
                    $cityName = 'New Delhi';
                    $addressParts['locality'] = 'New Delhi';
                }

                /* -------------------------------
           PINCODE FALLBACK (REVERSE GEO)
        ------------------------------- */
                if (!$pincode) {

                    $geoUrl = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lat},{$long}&key={$apiKey}";
                    $geoResponse = Http::get($geoUrl);
                    $geoData = $geoResponse->json();

                    if (!empty($geoData['results'])) {
                        foreach ($geoData['results'] as $result) {
                            foreach ($result['address_components'] as $comp) {
                                if (in_array('postal_code', $comp['types'])) {
                                    $pincode = $comp['long_name'];
                                    $addressParts['pincode'] = $pincode;
                                    break 2;
                                }
                            }
                        }
                    }
                }

                /* -------------------------------
           DISTANCE CALCULATION
        ------------------------------- */
                $distance = null;

                if ($user->currentLocation) {
                    $user_lat  = $user->currentLocation->latitude;
                    $user_long = $user->currentLocation->longitude;

                    $earthRadius = 6371;
                    $latFrom = deg2rad($user_lat);
                    $lonFrom = deg2rad($user_long);
                    $latTo   = deg2rad($lat);
                    $lonTo   = deg2rad($long);

                    $latDelta = $latTo - $latFrom;
                    $lonDelta = $lonTo - $lonFrom;

                    $angle = 2 * asin(sqrt(
                        pow(sin($latDelta / 2), 2) +
                            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
                    ));

                    $distance = $earthRadius * $angle;
                }

                /* -------------------------------
           FINAL SAFE ADDRESS BUILD
        ------------------------------- */
                $finalAddressParts = array_filter([
                    $addressParts['sublocality'],
                    $addressParts['locality'],
                    $addressParts['state'],
                    $addressParts['pincode'],
                    $addressParts['country'],
                ]);

                $finalAddress = !empty($finalAddressParts)
                    ? implode(', ', $finalAddressParts)
                    : ($formattedAddress ?? $pred['description']);

                /* -------------------------------
           PUSH RESPONSE
        ------------------------------- */
                $googleSuggestions[] = [
                    'neighbourhood_id' => 0,
                    'name' => $addressParts['sublocality'] ?? $pred['description'],
                    'area' => $addressParts['sublocality'] ?? $pred['description'],
                    'geo_address' => $formattedAddress,
                    'address' => $finalAddress,
                    'state' => $addressParts['state'],
                    'city' => $cityName,
                    'pincode' => $pincode,
                    'latitude' => $lat,
                    'longitude' => $long,
                    'distance_km' => $distance !== null ? round($distance, 2) : null,
                ];
            }
        }




        $city = $cityName ? City::where('name', $cityName)->first() : null;
        $cityexist = $city ? Neighborhood::where('city_id', $city->id)->exists() : false;

        if (!empty($googleSuggestions)) {
            // Make sure suggestions is always an array of objects
            $formattedSuggestions = $googleSuggestions; // wrap single object in array

            if ($cityexist) {
                return response()->json([
                    'status' => true,
                    'code' => 404,
                    'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
                    'source' => 'google',
                    'data' => $formattedSuggestions
                ], 200);
            } else {
                return response()->json([
                    'status' => true,
                    'code' => 404,
                    'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
                    'source' => 'google',
                    'data' => $formattedSuggestions
                ], 200);
            }
        }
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

    // public function googlePlaceSuggestionsmain(Request $request)
    // {
    //     $query = trim($request->input('query'));

    //     $user = Auth::user();
    //     $user_id = $user->id;
    //     $user = User::with('currentLocation')->find($user_id);

    //     if (!$query) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Query required'
    //         ], 400);
    //     }

    //     $cleanQuery = strtolower(trim($query));

    //     $words = preg_split('/\s+/', $cleanQuery);
    //     $combinations = [];
    //     $wordCount = count($words);

    //     // -------------------------------
    //     // 0) SMART AUTO NORMALIZER
    //     // -------------------------------
    //     $clean = strtolower(trim($cleanQuery));

    //     // Remove all special chars
    //     $clean = preg_replace('/[^a-z0-9 ]/', ' ', $clean);
    //     $clean = preg_replace('/\s+/', ' ', $clean);

    //     // Replace common roman numerals with numbers (automatic)
    //     $clean = str_replace(
    //         [' i ', ' ii ', ' iii ', ' iv ', ' v '],
    //         [' 1 ', ' 2 ', ' 3 ', ' 4 ', ' 5 '],
    //         $clean
    //     );

    //     // GK → Greater Kailash auto expand (generic rule)
    //     if (preg_match('/\bgk\b/', $clean)) {
    //         $clean = str_replace('gk', 'greater kailash', $clean);
    //     }

    //     // Any letter+number combo → convert to "name number"
    //     $clean = preg_replace('/([a-z]+)\s*([0-9]+)/', '$1 $2', $clean);

    //     // final cleanQuery replace
    //     $cleanQuery = trim($clean);


    //     // -------------------------------
    //     // 1. Generate all word combinations
    //     // -------------------------------
    //     for ($i = 0; $i < $wordCount; $i++) {
    //         for ($j = $i; $j < $wordCount; $j++) {
    //             $slice = array_slice($words, $i, $j - $i + 1);
    //             $combinations[] = implode(' ', $slice);
    //         }
    //     }
    //     $combinations = array_unique($combinations);

    //     // -------------------------------
    //     // 2. Roman numeral auto-matching
    //     // Example: 2 → ["2", "ii"]
    //     // -------------------------------
    //     $romanMap = [
    //         '1' => ['1', 'i'],
    //         '2' => ['2', 'ii'],
    //         '3' => ['3', 'iii'],
    //         '4' => ['4', 'iv'],
    //         '5' => ['5', 'v'],
    //     ];

    //     $romanMatches = [];

    //     if (preg_match('/([0-9]+)/', $cleanQuery, $m)) {
    //         $number = $m[1];
    //         $textOnly = trim(str_replace($number, '', $cleanQuery));

    //         if (isset($romanMap[$number])) {
    //             foreach ($romanMap[$number] as $r) {
    //                 $romanMatches[] = trim($textOnly . ' ' . $r);
    //             }
    //         }
    //     }

    //     // Merge combinations + roman
    //     $allCombinations = array_unique(array_merge($combinations, $romanMatches));

    //     // -------------------------------
    //     // 3. Query with Roman + Partial search
    //     // -------------------------------
    //     $neighborhoods = Neighborhood::with(['city', 'state', 'country'])
    //         ->where(function ($q) use ($cleanQuery, $allCombinations) {

    //             // --- Exact match with roman support ---
    //             $q->where(function ($sub) use ($allCombinations) {
    //                 foreach ($allCombinations as $combo) {
    //                     $sub->orWhereRaw("LOWER(name) = ?", [$combo])
    //                         ->orWhereRaw("LOWER(area) = ?", [$combo])
    //                         ->orWhereRaw("LOWER(geo_address) = ?", [$combo]);
    //                 }
    //             })

    //                 // --- Partial match (starts-with + contains) ---
    //                 ->orWhere(function ($sub) use ($cleanQuery) {
    //                     $sub->where('name', 'LIKE', "{$cleanQuery}%")
    //                         ->orWhere('area', 'LIKE', "{$cleanQuery}%")
    //                         ->orWhere('geo_address', 'LIKE', "{$cleanQuery}%")
    //                         ->orWhere('name', 'LIKE', "%{$cleanQuery}%")
    //                         ->orWhere('area', 'LIKE', "%{$cleanQuery}%")
    //                         ->orWhere('geo_address', 'LIKE', "%{$cleanQuery}%");
    //                 });
    //         })

    //         // -------------------------------
    //         // 4. Smart ranking
    //         // -------------------------------
    //         ->orderByRaw("
    //     CASE
    //         " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(name) = LOWER('{$c}') THEN 1")->implode(' ') . "
    //         " . collect($allCombinations)->map(fn($c) => "WHEN LOWER(area) = LOWER('{$c}') THEN 2")->implode(' ') . "
    //         WHEN LOWER(name) LIKE LOWER(?) THEN 3
    //         WHEN LOWER(area) LIKE LOWER(?) THEN 4
    //         ELSE 5
    //     END
    // ", ["{$cleanQuery}%", "{$cleanQuery}%"])

    //         ->limit(10)
    //         ->get();




    //     if ($neighborhoods->isNotEmpty()) {
    //         $suggestions = $neighborhoods->map(function ($n) use ($user) {
    //             // Default distance null
    //             $distance = null;

    //             if ($user->currentLocation) {
    //                 $user_lat = $user->currentLocation->latitude;
    //                 $user_long = $user->currentLocation->longitude;

    //                 // Haversine formula
    //                 $earthRadius = 6371; // km
    //                 $latFrom = deg2rad($user_lat);
    //                 $lonFrom = deg2rad($user_long);
    //                 $latTo = deg2rad($n->latitude);
    //                 $lonTo = deg2rad($n->longitude);

    //                 $latDelta = $latTo - $latFrom;
    //                 $lonDelta = $lonTo - $lonFrom;

    //                 $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
    //                     cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
    //                 $distance = $earthRadius * $angle; // in km
    //             }

    //             return [
    //                 'neighbourhood_id' => $n->id,
    //                 'name' => $n->name,
    //                 'area' => $n->area,
    //                 'geo_address' => $n->geo_address,
    //                 'pincode' => $n->pincode,
    //                 'latitude' => $n->latitude,
    //                 'longitude' => $n->longitude,
    //                 'distance_km' => $distance !== null ? round($distance, 2) : null,
    //             ];
    //         });

    //         //       $data = [
    //         //     'staus' => true,
    //         //     'code' => 200,
    //         //     'source' => 'db',
    //         //     'message' => 'success',
    //         //     'data' => $suggestions
    //         // ];

    //         // $data = self::encryptdata($data);

    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'source' => 'db',
    //             'message' => 'success',
    //             'data' => $suggestions
    //         ], 200);
    //     }

    //     $apiKey = 'AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I';
    //     $area = $cleanQuery;

    //     $autoUrl = "https://maps.googleapis.com/maps/api/place/autocomplete/json?input="
    //         . urlencode($area)
    //         . "&types=geocode&components=country:in&key={$apiKey}";

    //     $autoResponse = Http::get($autoUrl);
    //     $autoData = $autoResponse->json();

    //     $suggestions = [];
    //     $lat = $long = $pincode = $cityName = null;

    //     if (!empty($autoData['predictions'])) {
    //         $pred = $autoData['predictions'][0]; // top suggestion
    //         $placeId = $pred['place_id'];

    //         $detailUrl = "https://maps.googleapis.com/maps/api/place/details/json?place_id={$placeId}&key={$apiKey}";
    //         $detailResponse = Http::get($detailUrl);
    //         $detailData = $detailResponse->json();

    //         if (!empty($detailData['result']['geometry']['location'])) {
    //             $lat = $detailData['result']['geometry']['location']['lat'];
    //             $long = $detailData['result']['geometry']['location']['lng'];
    //             $formattedAddress = $detailData['result']['formatted_address'] ?? $pred['description'];

    //             // Extract postal code and city
    //             if (!empty($detailData['result']['address_components'])) {
    //                 foreach ($detailData['result']['address_components'] as $comp) {
    //                     if (in_array('postal_code', $comp['types'])) {
    //                         $pincode = $comp['long_name'];
    //                     }
    //                     if (in_array('locality', $comp['types'])) {
    //                         $cityName = $comp['long_name'];
    //                     }
    //                 }
    //             }
    //             if ($cityName == "Delhi") {
    //                 $cityName = "New Delhi";
    //             }

    //             $distance = null; // default

    //             if ($user->currentLocation) {
    //                 $user_lat = $user->currentLocation->latitude;
    //                 $user_long = $user->currentLocation->longitude;

    //                 $earthRadius = 6371; // km
    //                 $latFrom = deg2rad($user_lat);
    //                 $lonFrom = deg2rad($user_long);
    //                 $latTo = deg2rad($lat);
    //                 $lonTo = deg2rad($long);

    //                 $latDelta = $latTo - $latFrom;
    //                 $lonDelta = $lonTo - $lonFrom;

    //                 $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
    //                     cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
    //                 $distance = $earthRadius * $angle; // in km
    //             }

    //             $suggestions = [
    //                 'neighbourhood_id' => 0,
    //                 'name' => $pred['description'],
    //                 'area' => $area ?? null,
    //                 'geo_address' => $formattedAddress,
    //                 'pincode' => $pincode,
    //                 'latitude' => $lat,
    //                 'longitude' => $long,
    //                 'distance_km' => $distance !== null ? round($distance, 2) : null,
    //             ];
    //         }
    //     }


    //     $city = $cityName ? City::where('name', $cityName)->first() : null;
    //     $cityexist = $city ? Neighborhood::where('city_id', $city->id)->exists() : false;

    //     if (!empty($suggestions)) {
    //         // Make sure suggestions is always an array of objects
    //         $formattedSuggestions = [$suggestions]; // wrap single object in array

    //         if ($cityexist) {
    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 404,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
    //                 'source' => 'google',
    //                 'data' => $formattedSuggestions
    //             ], 200);
    //         } else {
    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 404,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //                 'source' => 'google',
    //                 'data' => $formattedSuggestions
    //             ], 200);
    //         }
    //     }
    // }


    // public function googlePlaceSuggestions3(Request $request)
    // {
    //     $query = trim($request->input('query'));

    //     $user = Auth::user();

    //     $user_id = $user->id;

    //     $user = User::with('currentLocation')->find($user_id);

    //     if (!$query) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Query required'
    //         ], 400);
    //     }
    //     $cleanQuery = trim($request->input('query'));
    //     if (!$cleanQuery) {
    //         return response()->json(['status' => false, 'message' => 'Query required'], 400);
    //     }
    //     $words = preg_split('/\s+/', strtolower($cleanQuery));
    //     $combinations = [];
    //     $wordCount = count($words);

    //     for ($i = 0; $i < $wordCount; $i++) {
    //         for ($j = $i; $j < $wordCount; $j++) {
    //             $slice = array_slice($words, $i, $j - $i + 1);
    //             $combinations[] = implode(' ', $slice);
    //         }
    //     }
    //     $combinations = array_unique($combinations);



    //     $neighborhoods = Neighborhood::with(['city', 'state', 'country'])
    //         ->where(function ($q) use ($cleanQuery, $combinations) {
    //             $q->where(function ($sub) use ($combinations) {
    //                 foreach ($combinations as $combo) {
    //                     $sub->orWhereRaw("LOWER(name) = ?", [$combo])
    //                         ->orWhereRaw("LOWER(area) = ?", [$combo]);
    //                 }
    //             })
    //                 ->orWhere(function ($sub) use ($cleanQuery) {
    //                     $sub->where('name', 'LIKE', "%{$cleanQuery}%")
    //                         ->orWhere('area', 'LIKE', "%{$cleanQuery}%")
    //                         ->orWhere('geo_address', 'LIKE', "%{$cleanQuery}%");
    //                 });
    //         })
    //         ->orderByRaw("
    //     CASE
    //         " . collect($combinations)->map(fn($c) => "WHEN LOWER(name) = LOWER('{$c}') THEN 1")->implode(' ') . "
    //         " . collect($combinations)->map(fn($c) => "WHEN LOWER(area) = LOWER('{$c}') THEN 2")->implode(' ') . "
    //         WHEN LOWER(name) LIKE LOWER(?) THEN 3
    //         WHEN LOWER(area) LIKE LOWER(?) THEN 4
    //         ELSE 5
    //     END
    // ", ["{$cleanQuery}%", "{$cleanQuery}%"])
    //         ->limit(10)
    //         ->get();



    //     if ($neighborhoods->isNotEmpty()) {
    //         $suggestions = $neighborhoods->map(function ($n) use ($user) {
    //             // Default distance null
    //             $distance = null;

    //             if ($user->currentLocation) {
    //                 $user_lat = $user->currentLocation->latitude;
    //                 $user_long = $user->currentLocation->longitude;

    //                 // Haversine formula
    //                 $earthRadius = 6371; // km
    //                 $latFrom = deg2rad($user_lat);
    //                 $lonFrom = deg2rad($user_long);
    //                 $latTo = deg2rad($n->latitude);
    //                 $lonTo = deg2rad($n->longitude);

    //                 $latDelta = $latTo - $latFrom;
    //                 $lonDelta = $lonTo - $lonFrom;

    //                 $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
    //                     cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
    //                 $distance = $earthRadius * $angle; // in km
    //             }

    //             return [
    //                 'neighbourhood_id' => $n->id,
    //                 'name' => $n->name,
    //                 'area' => $n->area,
    //                 'geo_address' => $n->geo_address,
    //                 'pincode' => $n->pincode,
    //                 'latitude' => $n->latitude,
    //                 'longitude' => $n->longitude,
    //                 'distance_km' => $distance !== null ? round($distance, 2) : null,
    //             ];
    //         });

    //         //       $data = [
    //         //     'staus' => true,
    //         //     'code' => 200,
    //         //     'source' => 'db',
    //         //     'message' => 'success',
    //         //     'data' => $suggestions
    //         // ];

    //         // $data = self::encryptdata($data);

    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'source' => 'db',
    //             'message' => 'success',
    //             'data' => $suggestions
    //         ], 200);
    //     }

    //     $apiKey = 'AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I';
    //     $area = $cleanQuery;

    //     $autoUrl = "https://maps.googleapis.com/maps/api/place/autocomplete/json?input="
    //         . urlencode($area)
    //         . "&types=geocode&components=country:in&key={$apiKey}";

    //     $autoResponse = Http::get($autoUrl);
    //     $autoData = $autoResponse->json();

    //     $suggestions = [];
    //     $lat = $long = $pincode = $cityName = null;

    //     if (!empty($autoData['predictions'])) {
    //         $pred = $autoData['predictions'][0]; // top suggestion
    //         $placeId = $pred['place_id'];

    //         $detailUrl = "https://maps.googleapis.com/maps/api/place/details/json?place_id={$placeId}&key={$apiKey}";
    //         $detailResponse = Http::get($detailUrl);
    //         $detailData = $detailResponse->json();

    //         if (!empty($detailData['result']['geometry']['location'])) {
    //             $lat = $detailData['result']['geometry']['location']['lat'];
    //             $long = $detailData['result']['geometry']['location']['lng'];
    //             $formattedAddress = $detailData['result']['formatted_address'] ?? $pred['description'];

    //             // Extract postal code and city
    //             if (!empty($detailData['result']['address_components'])) {
    //                 foreach ($detailData['result']['address_components'] as $comp) {
    //                     if (in_array('postal_code', $comp['types'])) {
    //                         $pincode = $comp['long_name'];
    //                     }
    //                     if (in_array('locality', $comp['types'])) {
    //                         $cityName = $comp['long_name'];
    //                     }
    //                 }
    //             }
    //             if ($cityName == "Delhi") {
    //                 $cityName = "New Delhi";
    //             }

    //             $distance = null; // default

    //             if ($user->currentLocation) {
    //                 $user_lat = $user->currentLocation->latitude;
    //                 $user_long = $user->currentLocation->longitude;

    //                 $earthRadius = 6371; // km
    //                 $latFrom = deg2rad($user_lat);
    //                 $lonFrom = deg2rad($user_long);
    //                 $latTo = deg2rad($lat);
    //                 $lonTo = deg2rad($long);

    //                 $latDelta = $latTo - $latFrom;
    //                 $lonDelta = $lonTo - $lonFrom;

    //                 $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
    //                     cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
    //                 $distance = $earthRadius * $angle; // in km
    //             }

    //             $suggestions = [
    //                 'neighbourhood_id' => 0,
    //                 'name' => $pred['description'],
    //                 'area' => $area ?? null,
    //                 'geo_address' => $formattedAddress,
    //                 'pincode' => $pincode,
    //                 'latitude' => $lat,
    //                 'longitude' => $long,
    //                 'distance_km' => $distance !== null ? round($distance, 2) : null,
    //             ];
    //         }
    //     }


    //     $city = $cityName ? City::where('name', $cityName)->first() : null;
    //     $cityexist = $city ? Neighborhood::where('city_id', $city->id)->exists() : false;

    //     if (!empty($suggestions)) {
    //         // Make sure suggestions is always an array of objects
    //         $formattedSuggestions = [$suggestions]; // wrap single object in array

    //         if ($cityexist) {
    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 404,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
    //                 'source' => 'google',
    //                 'data' => $formattedSuggestions
    //             ], 200);
    //         } else {
    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 404,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //                 'source' => 'google',
    //                 'data' => $formattedSuggestions
    //             ], 200);
    //         }
    //     }
    // }




    // public function SearchNeighbourhoodnew(Request $request)
    // {
    //     $name = $request->input('name');
    //     $formatted_data = [];

    //     if (!$name) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 422,
    //             'message' => 'Please provide a neighborhood or area name.',
    //         ]);
    //     }

    //     // Step 1: Search by name directly in DB
    //     $neighborhoods = Neighborhood::select('*')
    //         ->selectRaw("CASE 
    //             WHEN name = ? THEN 1 
    //             WHEN name LIKE ? THEN 2 
    //             ELSE 3 
    //         END as match_order", [$name, "%{$name}%"])
    //         ->where('name', 'LIKE', "%{$name}%")
    //         ->orderBy('match_order', 'asc')
    //         ->orderByRaw("LENGTH(name)")
    //         ->limit(5)
    //         ->get();

    //     if ($neighborhoods->count() > 0) {
    //         foreach ($neighborhoods as $item) {
    //             $formatted_data[] = [
    //                 'id' => $item->id,
    //                 'name' => $item->name,
    //             ];
    //         }

    //         $res = [
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'Neighborhood found',
    //             'data' => $formatted_data,
    //         ];
    //         $res = self::encryptdata($res);

    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'Neighborhood found',
    //             'data' => $res,
    //         ]);
    //     }

    //     // Step 2: Call Google API (name-based only)
    //     $apiKey = 'AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I';
    //     $query = urlencode($name);
    //     $url = "https://maps.googleapis.com/maps/api/place/textsearch/json?query={$query}&key={$apiKey}";

    //     $resp = file_get_contents($url);
    //     $json = json_decode($resp, true);

    //     $matchedNeighborhoods = [];
    //     $foundCityName = null;

    //     $dbNeighborhoods = Neighborhood::pluck('name')
    //         ->map(fn($n) => strtolower(trim($n)))
    //         ->toArray();

    //     if (isset($json['results']) && is_array($json['results'])) {
    //         foreach ($json['results'] as $result) {
    //             $placeId = $result['place_id'] ?? null;
    //             $detailsUrl = "https://maps.googleapis.com/maps/api/place/details/json?place_id={$placeId}&key={$apiKey}";
    //             $detailsResp = file_get_contents($detailsUrl);
    //             $detailsJson = json_decode($detailsResp, true);

    //             $components = $detailsJson['result']['address_components'] ?? [];

    //             foreach ($components as $comp) {
    //                 $types = $comp['types'] ?? [];
    //                 $compName = strtolower(trim($comp['long_name']));

    //                 if (!$foundCityName && (in_array('locality', $types) || in_array('administrative_area_level_2', $types))) {
    //                     $foundCityName = $comp['long_name'];
    //                 }

    //                 if (in_array('neighborhood', $types) || in_array('sublocality', $types)) {
    //                     if (in_array($compName, $dbNeighborhoods) && !in_array($compName, $matchedNeighborhoods)) {
    //                         $matchedNeighborhoods[] = $compName;
    //                     }
    //                 }
    //             }
    //         }
    //     }

    //     // Step 3: Handle city not found
    //     if (!$foundCityName) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 200,
    //             'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //         ]);
    //     }

    //     $city = City::where('name', 'LIKE', "%{$foundCityName}%")->first();
    //     if (!$city) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 200,
    //             'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //         ]);
    //     }

    //     // Step 4: If any matching neighborhood found
    //     $foundNeighborhood = count($matchedNeighborhoods) > 0 ? $matchedNeighborhoods[0] : null;

    //     if ($foundNeighborhood) {
    //         $neigh = Neighborhood::where('name', 'LIKE', "%{$foundNeighborhood}%")->first();

    //         if ($neigh) {
    //             $formatted_data[] = [
    //                 'id' => $neigh->id,
    //                 'name' => $neigh->name,
    //             ];

    //             $res = [
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Neighborhood found',
    //                 'data' => $formatted_data,
    //             ];
    //             $res = self::encryptdata($res);

    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Neighborhood found',
    //                 'data' => $res,
    //             ]);
    //         }
    //     }

    //     // Step 5: City exists but neighborhood not found
    //     return response()->json([
    //         'status' => false,
    //         'code' => 200,
    //         'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
    //     ]);
    // }

    // public function SearchNeighbourhoodcompleted(Request $request)
    // {
    //     $name = $request->input('name');
    //     $lati = $request->input('lati');
    //     $longi = $request->input('longi');

    //     $formatted_data = [];

    //     // Step 1: Name search
    //     if ($name) {
    //         $neighborhoods = Neighborhood::select('*')
    //             ->selectRaw("CASE 
    //                 WHEN name = ? THEN 1 
    //                 WHEN name LIKE ? THEN 2 
    //                 ELSE 3 
    //             END as match_order", [$name, "%{$name}%"])
    //             ->where('name', 'LIKE', "%{$name}%")
    //             ->orderBy('match_order', 'asc')
    //             ->orderByRaw("LENGTH(name)")
    //             ->limit(5)
    //             ->get();

    //         if ($neighborhoods->count() > 0) {
    //             foreach ($neighborhoods as $item) {
    //                 $formatted_data[] = [
    //                     'id' => $item->id,
    //                     'name' => $item->name,
    //                 ];
    //             }

    //             $res = [
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Neighborhood found',
    //                 'data' => $formatted_data,
    //             ];
    //             $res = self::encryptdata($res);

    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Neighborhood found',
    //                 'data' => $res,
    //             ]);
    //         }
    //     }

    //     // Step 2: Lat/Long search
    //     if ($lati && $longi) {
    //         $radius = 0.3; // km
    //         $neighborhoods = Neighborhood::select('*')
    //             ->selectRaw(
    //                 '(6371 * acos(cos(radians(?)) * cos(radians(latitude)) 
    //                     * cos(radians(longitude) - radians(?)) + sin(radians(?)) 
    //                     * sin(radians(latitude)))) AS distance',
    //                 [$lati, $longi, $lati]
    //             )
    //             ->having('distance', '<=', $radius)
    //             ->orderBy('distance', 'asc')
    //             ->get();

    //         if ($neighborhoods->count() > 0) {
    //             foreach ($neighborhoods as $item) {
    //                 $formatted_data[] = [
    //                     'id' => $item->id,
    //                     'name' => $item->name,
    //                 ];
    //             }

    //             $res = [
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Neighborhood found',
    //                 'data' => $formatted_data,
    //             ];
    //             $res = self::encryptdata($res);

    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Neighborhood found',
    //                 'data' => $res,
    //             ]);
    //         }
    //     }

    //     // Step 3: If not found in DB, call Google API
    //     $query = $name ?: "{$lati},{$longi}";
    //     $apiKey = 'AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I';
    //     $url = $name
    //         ? "https://maps.googleapis.com/maps/api/place/textsearch/json?query=" . urlencode($query) . "&key={$apiKey}"
    //         : "https://maps.googleapis.com/maps/api/geocode/json?latlng={$query}&result_type=locality|sublocality|administrative_area_level_2|administrative_area_level_1|political&key={$apiKey}";

    //     $resp = file_get_contents($url);
    //     $json = json_decode($resp, true);

    //     $matchedNeighborhoods = [];
    //     $foundCityName = null;

    //     $dbNeighborhoods = Neighborhood::pluck('name')
    //         ->map(fn($n) => strtolower(trim($n)))
    //         ->toArray();

    //     if (isset($json['results']) && is_array($json['results'])) {
    //         foreach ($json['results'] as $result) {
    //             $components = $result['address_components'] ?? [];

    //             foreach ($components as $comp) {
    //                 $types = $comp['types'] ?? [];
    //                 $compName = strtolower(trim($comp['long_name']));

    //                 if (!$foundCityName && (in_array('locality', $types) || in_array('administrative_area_level_2', $types))) {
    //                     $foundCityName = $comp['long_name'];
    //                 }

    //                 if (in_array('neighborhood', $types) || in_array('locality', $types) || in_array('sublocality', $types)) {
    //                     if (in_array($compName, $dbNeighborhoods) && !in_array($compName, $matchedNeighborhoods)) {
    //                         $matchedNeighborhoods[] = $compName;
    //                     }
    //                 }
    //             }
    //         }
    //     }

    //     if (!$foundCityName) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 200,
    //             'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //         ]);
    //     }

    //     $city = City::where('name', 'LIKE', "%{$foundCityName}%")->first();
    //     if (!$city) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 200,
    //             'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //         ]);
    //     }

    //     $foundNeighborhood = count($matchedNeighborhoods) > 0 ? $matchedNeighborhoods[0] : null;

    //     if ($foundNeighborhood) {
    //         $neigh = Neighborhood::where('name', 'LIKE', "%{$foundNeighborhood}%")->first();

    //         if ($neigh) {
    //             $formatted_data[] = [
    //                 'id' => $neigh->id,
    //                 'name' => $neigh->name,
    //             ];

    //             $res = [
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Neighborhood found',
    //                 'data' => $formatted_data,
    //             ];
    //             $res = self::encryptdata($res);

    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Neighborhood found',
    //                 'data' => $res,
    //             ]);
    //         }
    //     }

    //     // If city exists but neighborhood not found
    //     return response()->json([
    //         'status' => false,
    //         'code' => 200,
    //         'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
    //     ]);
    // }


    // public function SearchNeighbourhood(Request $request)
    // {
    //     if (!$request->filled('name') && (!$request->filled('lati') || !$request->filled('longi'))) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 422,
    //             'error' => 'Please provide either name or both latitude and longitude.',

    //         ], 422);
    //     }

    //     $request->validate([
    //         'City_Name' => 'required|string',
    //     ]);


    //     $city_name = $request->input('City_Name');
    //     if ($city_name == "Delhi") {
    //         $city_name = "New Delhi";
    //     }
    //     $name = $request->input('name');

    //     $lati = $request->input('lati');
    //     $longi = $request->input('longi');



    //     $city = $city_name ? City::where('name', $city_name)->first() : null;
    //     $cityHasNeighborhoods = Neighborhood::where('city_id', $city->id)->exists();

    //     if (!$cityHasNeighborhoods) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 200,
    //             'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //         ]);
    //     }
    //     if ($name) {
    //         $neighborhoods = Neighborhood::where('name', 'LIKE', '%' . $name . '%')->get();

    //         if ($neighborhoods->isEmpty()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'code' => 200,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',

    //             ]);
    //         }
    //         $formatted_data = [];
    //         foreach ($neighborhoods as $item) {
    //             $formatted_data[] = [
    //                 'id' => $item->id,
    //                 'name' => $item->name,
    //             ];
    //         }

    //         $res = [
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'success',
    //             'data' => $formatted_data,
    //         ];
    //         $encrypted = self::encryptdata($res);
    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'success',
    //             'data' => $encrypted,
    //         ]);
    //     }

    //     if ($lati && $longi) {
    //         $radius = 0.3;

    //         $neighborhoods = Neighborhood::select('*')
    //             ->selectRaw(
    //                 '(6371 * acos(cos(radians(?)) * cos(radians(latitude)) 
    //                 * cos(radians(longitude) - radians(?)) + sin(radians(?)) 
    //                 * sin(radians(latitude)))) AS distance',
    //                 [$lati, $longi, $lati]
    //             )
    //             ->having('distance', '<=', $radius)
    //             ->orderBy('distance', 'asc')
    //             ->get();


    //         if ($neighborhoods->isEmpty()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'code' => 200,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',

    //             ]);
    //         }
    //         $formatted_data = [];
    //         foreach ($neighborhoods as $item) {
    //             $formatted_data[] = [
    //                 'id' => $item->id,
    //                 'name' => $item->name,
    //             ];
    //         }


    //         $res = [
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'success',
    //             'data' => $formatted_data,
    //         ];
    //         $res = self::encryptdata($res);

    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'success',
    //             'data' => $res
    //         ], 200);
    //     }

    //     return response()->json([
    //         'status' => false,
    //         'code' => 500,
    //         'error' => 'Something went wrong',

    //     ], 500);
    // }

    // public function SearchNeighbourhoodold(Request $request)
    // {
    //     $name = $request->input('name');
    //     $lati = $request->input('lati');
    //     $longi = $request->input('longi');

    //     // Step 1: Check if neighborhood exists in DB
    //     $formatted_data = [];

    //     if ($name) {


    //         $neighborhoods = Neighborhood::select('*')
    //             ->selectRaw("CASE 
    //         WHEN name = ? THEN 1 
    //         WHEN name LIKE ? THEN 2 
    //         ELSE 3 
    //     END as match_order", [$name, "%{$name}%"])
    //             ->where('name', 'LIKE', "%{$name}%")
    //             ->orderBy('match_order', 'asc')
    //             ->orderByRaw("LENGTH(name)") // shorter names (closer match) first
    //             ->limit(5)
    //             ->get();


    //         if ($neighborhoods->count() > 0) {
    //             foreach ($neighborhoods as $item) {
    //                 $formatted_data[] = [
    //                     'id' => $item->id,
    //                     'name' => $item->name,
    //                 ];
    //             }

    //             $res = [
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'success',
    //                 'data' => $formatted_data,
    //             ];
    //             $res = self::encryptdata($res);

    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Neighborhood found',
    //                 'data' => $res,
    //             ]);
    //         }
    //     }
    //     // Step 2: Google Reverse Geocode
    //     if (empty($lati) || empty($longi)) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 422,
    //             'message' => 'Please provide either neighborhood name or valid latitude/longitude.',
    //         ]);
    //     }
    //     //   $lati = 28.6139;
    //     // $longi = 77.2090;

    //     $apiKey = 'AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I';
    //     $url = "https://maps.googleapis.com/maps/api/geocode/json"
    //         . "?latlng={$lati},{$longi}"
    //         . "&result_type=locality|sublocality|administrative_area_level_2|administrative_area_level_1|political"
    //         . "&key={$apiKey}";

    //     $resp = file_get_contents($url);
    //     $json = json_decode($resp, true);
    //     // dd($json);

    //     $matchedNeighborhoods = [];
    //     $foundCityName = null;

    //     // DB me existing neighborhoods ko lower-case array me fetch karo
    //     $dbNeighborhoods = Neighborhood::pluck('name')
    //         ->map(fn($n) => strtolower(trim($n)))
    //         ->toArray();

    //     if (isset($json['results']) && is_array($json['results'])) {
    //         foreach ($json['results'] as $result) {
    //             if (!isset($result['address_components']) || !is_array($result['address_components'])) {
    //                 continue;
    //             }

    //             foreach ($result['address_components'] as $comp) {
    //                 $types = $comp['types'] ?? [];
    //                 $name = strtolower(trim($comp['long_name']));

    //                 // City nikalna
    //                 if (!$foundCityName && (in_array('locality', $types) || in_array('administrative_area_level_2', $types))) {
    //                     $foundCityName = $comp['long_name'];
    //                 }

    //                 // Neighborhood match check
    //                 if (in_array('neighborhood', $types) || in_array('locality', $types) || in_array('sublocality', $types)) {
    //                     if (in_array($name, $dbNeighborhoods) && !in_array($name, $matchedNeighborhoods)) {
    //                         $matchedNeighborhoods[] = $name;
    //                     }
    //                 }
    //             }
    //         }
    //     }

    //     // Agar matched neighborhood mila to pehla use kar lo, warna null
    //     $foundNeighborhood = count($matchedNeighborhoods) > 0 ? $matchedNeighborhoods[0] : null;

    //     // dd([
    //     //     'city' => $foundCityName,
    //     //     'neighborhood' => $foundNeighborhood,
    //     //     'all_matched_neighborhoods' => $matchedNeighborhoods,
    //     // ]);



    //     // Step 3: If city not found — not supported
    //     if (!$foundCityName) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 200,
    //             'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //         ]);
    //     }

    //     // Step 4: Try to find city in DB (handle "Bhilai" vs "Bhilai Nagar")
    //     $city = City::where('name', 'LIKE', "%{$foundCityName}%")->first();
    //     if (!$city) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 200,
    //             'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //         ]);
    //     }

    //     // Step 5: Check if neighborhood name exists from Google response
    //     if ($foundNeighborhood) {
    //         $neigh = Neighborhood::where('name', 'LIKE', "%{$foundNeighborhood}%")->first();

    //         if ($neigh) {
    //             $formatted_data[] = [
    //                 'id' => $neigh->id,
    //                 'name' => $neigh->name,
    //             ];

    //             $res = [
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'success',
    //                 'data' => $formatted_data,
    //             ];
    //             $res = self::encryptdata($res);

    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Neighborhood found',
    //                 'data' => $res,
    //             ]);
    //         }
    //     }

    //     // Step 6: Not found case
    //     return response()->json([
    //         'status' => false,
    //         'code' => 200,
    //         'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
    //     ]);
    // }

    // public function SearchNeighbourhooddonedona(Request $request)
    // {
    //     $name = $request->input('name');
    //     $lati = $request->input('lati');
    //     $longi = $request->input('longi');


    //     $formatted_data = [];

    //     if ($name) {
    //         $neighborhoods = Neighborhood::select('*')
    //             ->selectRaw("CASE 
    //         WHEN name = ? THEN 1 
    //         WHEN name LIKE ? THEN 2 
    //         ELSE 3 
    //     END as match_order", [$name, "%{$name}%"])
    //             ->where('name', 'LIKE', "%{$name}%")
    //             ->orderBy('match_order', 'asc')
    //             ->orderByRaw("LENGTH(name)")
    //             ->limit(5)
    //             ->get();

    //         if ($neighborhoods->count() > 0) {
    //             foreach ($neighborhoods as $item) {
    //                 $formatted_data[] = [
    //                     'id' => $item->id,
    //                     'name' => $item->name,
    //                 ];
    //             }
    //             $res = [
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'success',
    //                 'data' => $formatted_data,
    //             ];
    //             $res = self::encryptdata($res);

    //             return response()->json([
    //                 'status' => true,
    //                 'code' => 200,
    //                 'message' => 'Neighborhood found',
    //                 'data' => $res,
    //             ]);
    //         }
    //     }

    //     // if (empty($lati) || empty($longi)) {
    //     //     return response()->json([
    //     //         'status' => false,
    //     //         'code' => 422,
    //     //         'message' => 'Please provide either neighborhood name or valid latitude/longitude.',
    //     //     ]);
    //     // }

    //     $radius = 0.3;

    //     $neighborhoods = Neighborhood::select('*')
    //         ->selectRaw(
    //             '(6371 * acos(cos(radians(?)) * cos(radians(latitude)) 
    //                 * cos(radians(longitude) - radians(?)) + sin(radians(?)) 
    //                 * sin(radians(latitude)))) AS distance',
    //             [$lati, $longi, $lati]
    //         )
    //         ->having('distance', '<=', $radius)
    //         ->orderBy('distance', 'asc')
    //         ->get();
    //     // dd($neighborhoods);


    //     $formatted_data = [];
    //     foreach ($neighborhoods as $item) {
    //         $formatted_data[] = [
    //             'id' => $item->id,
    //             'name' => $item->name,
    //         ];
    //     }
    //     // dd($formatted_data);
    //     $res = [
    //         'status' => true,
    //         'code' => 200,
    //         'message' => 'success',
    //         'data' => $formatted_data,
    //     ];

    //     $res = self::encryptdata($res);
    //     if (count($neighborhoods) > 0) {
    //         return response()->json([
    //             'status' => true,
    //             'code' => 200,
    //             'message' => 'Neighborhood found',
    //             'data' => $res,
    //         ]);
    //     }


    //     if (count($neighborhoods) == 0) {
    //         $apiKey = 'AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I';
    //         $url = "https://maps.googleapis.com/maps/api/geocode/json"
    //             . "?latlng={$lati},{$longi}"
    //             . "&result_type=locality|sublocality|administrative_area_level_2|administrative_area_level_1|political"
    //             . "&key={$apiKey}";

    //         $resp = file_get_contents($url);
    //         $json = json_decode($resp, true);
    //         // dd($json);

    //         $matchedNeighborhoods = [];
    //         $foundCityName = null;


    //         $dbNeighborhoods = Neighborhood::pluck('name')
    //             ->map(fn($n) => strtolower(trim($n)))
    //             ->toArray();

    //         if (isset($json['results']) && is_array($json['results'])) {
    //             foreach ($json['results'] as $result) {
    //                 if (!isset($result['address_components']) || !is_array($result['address_components'])) {
    //                     continue;
    //                 }

    //                 foreach ($result['address_components'] as $comp) {
    //                     $types = $comp['types'] ?? [];
    //                     $name = strtolower(trim($comp['long_name']));

    //                     // City nikalna
    //                     if (!$foundCityName && (in_array('locality', $types) || in_array('administrative_area_level_2', $types))) {
    //                         $foundCityName = $comp['long_name'];
    //                     }

    //                     // Neighborhood match check
    //                     if (in_array('neighborhood', $types) || in_array('locality', $types) || in_array('sublocality', $types)) {
    //                         if (in_array($name, $dbNeighborhoods) && !in_array($name, $matchedNeighborhoods)) {
    //                             $matchedNeighborhoods[] = $name;
    //                         }
    //                     }
    //                 }
    //             }
    //         }
    //         // dd($foundCityName);
    //         $foundNeighborhood = count($matchedNeighborhoods) > 0 ? $matchedNeighborhoods[0] : null;
    //         if (!$foundCityName) {
    //             return response()->json([
    //                 'status' => false,
    //                 'code' => 200,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //             ]);
    //         }


    //         $city = City::where('name', 'LIKE', "%{$foundCityName}%")->first();
    //         // dd($city);
    //         if (!$city) {
    //             return response()->json([
    //                 'status' => false,
    //                 'code' => 200,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //             ]);
    //         }


    //         if ($foundNeighborhood) {
    //             $neigh = Neighborhood::where('name', 'LIKE', "%{$foundNeighborhood}%")->first();

    //             if ($neigh) {
    //                 $formatted_data[] = [
    //                     'id' => $neigh->id,
    //                     'name' => $neigh->name,
    //                 ];

    //                 $res = [
    //                     'status' => true,
    //                     'code' => 200,
    //                     'message' => 'success',
    //                     'data' => $formatted_data,
    //                 ];
    //                 $res = self::encryptdata($res);

    //                 return response()->json([
    //                     'status' => true,
    //                     'code' => 200,
    //                     'message' => 'Neighborhood found',
    //                     'data' => $res,
    //                 ]);
    //             }
    //         }
    //     }


    //     return response()->json([
    //         'status' => false,
    //         'code' => 200,
    //         'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
    //     ]);
    // }

    // public function CurrentLocationold(Request $request)
    // {
    //     try {
    //         $geoApiKey = 'AIzaSyBWpyfvSIauIk1wgzWU4PhnZuYe-doOv1I'; // example: AIzaSy...
    //         $geoLocateUrl = "https://www.googleapis.com/geolocation/v1/geolocate?key={$geoApiKey}";

    //         // Step 1: Get latitude & longitude using Geolocation API (based on IP / network)
    //         $ch = curl_init($geoLocateUrl);
    //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //         curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    //         curl_setopt($ch, CURLOPT_POST, true);
    //         curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['considerIp' => true])); // use IP if no GPS
    //         $geoResponse = curl_exec($ch);
    //         curl_close($ch);

    //         $geoData = json_decode($geoResponse, true);

    //         if (!isset($geoData['location'])) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Unable to fetch location data.',
    //                 'response' => $geoData
    //             ], 400);
    //         }

    //         $latitude = $geoData['location']['lat'];
    //         $longitude = $geoData['location']['lng'];

    //         // Step 2: Reverse geocode to get address (city, state, etc.)
    //         $geocodeUrl = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$latitude},{$longitude}&key={$geoApiKey}";
    //         $addressResponse = file_get_contents($geocodeUrl);
    //         $addressData = json_decode($addressResponse, true);

    //         $formattedAddress = $addressData['results'][0]['formatted_address'] ?? null;

    //         // Extract components (city, state, country)
    //         $city = $state = $country = null;
    //         foreach ($addressData['results'][0]['address_components'] as $component) {
    //             if (in_array('locality', $component['types'])) {
    //                 $city = $component['long_name'];
    //             } elseif (in_array('administrative_area_level_1', $component['types'])) {
    //                 $state = $component['long_name'];
    //             } elseif (in_array('country', $component['types'])) {
    //                 $country = $component['long_name'];
    //             }
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'latitude' => $latitude,
    //             'longitude' => $longitude,
    //             'city' => $city,
    //             'state' => $state,
    //             'country' => $country,
    //             'formatted_address' => $formattedAddress,
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }

    //  public function CurrentLocationinmaking(Request $request)
    // {

    //     $validator = Validator::make($request->all(), [
    //         'latitude' => 'required|numeric',
    //         'longitude' => 'required|numeric',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 400,
    //             'message' => 'Validation failed',
    //             'errors' => $validator->errors()->first(),
    //         ], 400);
    //     }

    //     $user = Auth::user();
    //     $radius = 0.5;
    //     $earthRadius = 6371;

    //     $lati = $request->input('latitude');
    //     $longi = $request->input('longitude');

    //     // storing current location of the user 


    //     $apiKey =config('services.google_maps.key');
    //     $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";



    //     $response = Http::get($url);
    //     if ($response->ok()) {
    //         $geoData = $response->json();
    //         // dd($geoData);
    //         if (!empty($geoData['results'][0])) {
    //             $components = $geoData['results'][0]['address_components'];
    //             $address = $geoData['results'][0]['formatted_address'];
    //             // dd($address);
    //             foreach ($components as $comp) {
    //                 $types = $comp['types'];

    //                 // ✅ Area name (Sector, Colony, Locality etc.)
    //                 if (in_array('sublocality_level_1', $types)) {
    //                     $area = $comp['long_name'];
    //                 }

    //                 // ✅ City
    //                 if (in_array('locality', $types)) {
    //                     $cityName = $comp['long_name'];
    //                 }

    //                 // ✅ State
    //                 if (in_array('administrative_area_level_1', $types)) {
    //                     $stateName = $comp['long_name'];
    //                 }

    //                 // ✅ Country
    //                 if (in_array('country', $types)) {
    //                     $countryName = $comp['long_name'];
    //                 }

    //                 // ✅ Pincode
    //                 if (in_array('postal_code', $types)) {
    //                     $pincode =  $comp['long_name'];
    //                 }
    //             }
    //         }
    //     }

    //     $city =  City::where('name', $cityName)->first() ?: null;
    //     $state = State::where('name', $stateName)->first() ?: null;
    //     $country = Country::where('name', $countryName)->first() ?: null;

    //     $store = UserCurrentLocation::updateOrCreate(
    //         ['user_id' => $user->id],
    //         [
    //             'latitude'   => $lati,
    //             'longitude'  => $longi,
    //             'address'    => $address,
    //             'area'  => $area,
    //             'city_id'    => $city?->id,
    //             'state_id'   => $state?->id,
    //             'country_id' => $country?->id,
    //             'pincode'    => $pincode,
    //         ]
    //     );

    //     // dd($data);


    //     // giving Neighbourhood scenario
    //     $latRange = $radius / 111;
    //     $lonRange = $radius / (111 * cos(deg2rad($lati)));

    //     $neighborhoods = Neighborhood::select('id', 'name', 'latitude', 'longitude')
    //         ->whereBetween('latitude', [$lati - $latRange, $lati + $latRange])
    //         ->whereBetween('longitude', [$longi - $lonRange, $longi + $lonRange])
    //         ->selectRaw("
    //     (2 * $earthRadius * ASIN(
    //         SQRT(
    //             POWER(SIN(RADIANS((latitude - ?)/2)), 2) +
    //             COS(RADIANS(?)) * COS(RADIANS(latitude)) *
    //             POWER(SIN(RADIANS((longitude - ?)/2)), 2)
    //         )
    //     )) AS distance
    // ", [$lati, $lati, $longi])
    //         ->whereNotNull('latitude')
    //         ->whereNotNull('longitude')
    //         ->having('distance', '<=', $radius)
    //         ->orderBy('distance', 'asc')
    //         ->limit(10)
    //         ->get();

    //     if ($neighborhoods->isEmpty()) {
    //         $notfound = [
    //             'status' => true,
    //             'code'   => 404,
    //             'data'   => [
    //                 'neighbourhood_id' => 0,
    //                 'area'      => $area,
    //                 'latitude'  => $lati,
    //                 'longitude' => $longi,
    //                 'pincode'   => $pincode,
    //             ],
    //         ];

    //         $notfound = self::encryptdata($notfound);
    //         // $cityexist = Neighborhood::Where('city_id', $city->id)->exists();
    //         $cityexist = Neighborhood::Where('city_id', optional($city)->id ?? 0)->exists();

    //         if ($cityexist) {
    //             return response()->json([
    //                 'status' => false,
    //                 'code' => 404,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
    //                 'data' => $notfound
    //             ], 200);
    //         } else {
    //             return response()->json([
    //                 'status' => false,
    //                 'code' => 200,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //                 'data' => $notfound
    //             ], 200);
    //         }
    //     }

    //     // Format result
    //     $formatted_data = $neighborhoods->map(function ($item) use ($lati, $longi, $pincode, $state, $city) {
    //         return [
    //             'neighbourhood_id'   => $item->id,
    //             'neighbourhood_name' => $item->name,
    //             'distance_km'        => round($item->distance, 3),
    //             'latitude'           => $lati,
    //             'longitude'          => $longi,
    //             'state' => $state->name,
    //             'city' => $city->name,
    //             'pincode'            => $pincode,
    //         ];
    //     });

    //     $response = [
    //         'status' => true,
    //         'code' => 200,
    //         'message' => 'success',
    //         'data' => $formatted_data,
    //     ];

    //     $encrypted = self::encryptdata($response);

    //     return response()->json([
    //         'status' => true,
    //         'code' => 200,
    //         'message' => 'success',
    //         'data' => $encrypted,
    //     ], 200);
    // }


    // public function CurrentLocationManualold(Request $request)
    // {

    //     $validator = Validator::make($request->all(), [
    //         'latitude' => 'required|numeric',
    //         'longitude' => 'required|numeric',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'code' => 400,
    //             'message' => 'Validation failed',
    //             'errors' => $validator->errors()->first(),
    //         ], 400);
    //     }

    //     $user = Auth::user();
    //     $radius = 0.5;
    //     $earthRadius = 6371;

    //     $lati = $request->input('latitude');
    //     $longi = $request->input('longitude');

    //     // storing current location of the user 


    //     $apiKey =config('services.google_maps.key');
    //     $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lati},{$longi}&key={$apiKey}";

    //     $area = null;
    //     $cityName = null;
    //     $stateName = null;
    //     $countryName = null;
    //     $pincode = null;

    //     $response = Http::get($url);
    //     if ($response->ok()) {
    //         $geoData = $response->json();
    //         // dd($geoData);
    //         if (!empty($geoData['results'][0])) {
    //             $components = $geoData['results'][0]['address_components'];
    //             $address = $geoData['results'][0]['formatted_address'];
    //             // dd($address);
    //             foreach ($components as $comp) {
    //                 $types = $comp['types'];

    //                 // ✅ Area name (Sector, Colony, Locality etc.)
    //                 if (in_array('sublocality_level_1', $types)) {
    //                     $area = $comp['long_name'];
    //                 }

    //                 // ✅ City
    //                 if (in_array('locality', $types)) {
    //                     $cityName = $comp['long_name'];
    //                 }

    //                 // ✅ State
    //                 if (in_array('administrative_area_level_1', $types)) {
    //                     $stateName = $comp['long_name'];
    //                 }

    //                 // ✅ Country
    //                 if (in_array('country', $types)) {
    //                     $countryName = $comp['long_name'];
    //                 }

    //                 // ✅ Pincode
    //                 if (in_array('postal_code', $types)) {
    //                     $pincode =  $comp['long_name'];
    //                 }
    //             }
    //         }
    //     }

    //     // dd($response);
    //     $city =  City::where('name', $cityName)->first() ?: null;
    //     $state = State::where('name', $stateName)->first() ?: null;
    //     $country = Country::where('name', $countryName)->first() ?: null;



    //     // dd($data);


    //     // giving Neighbourhood scenario
    //     $latRange = $radius / 111;
    //     $lonRange = $radius / (111 * cos(deg2rad($lati)));

    //     $neighborhoods = Neighborhood::select('id', 'name', 'latitude', 'longitude')
    //         ->whereBetween('latitude', [$lati - $latRange, $lati + $latRange])
    //         ->whereBetween('longitude', [$longi - $lonRange, $longi + $lonRange])
    //         ->selectRaw("
    //     (2 * $earthRadius * ASIN(
    //         SQRT(
    //             POWER(SIN(RADIANS((latitude - ?)/2)), 2) +
    //             COS(RADIANS(?)) * COS(RADIANS(latitude)) *
    //             POWER(SIN(RADIANS((longitude - ?)/2)), 2)
    //         )
    //     )) AS distance
    // ", [$lati, $lati, $longi])
    //         ->whereNotNull('latitude')
    //         ->whereNotNull('longitude')
    //         ->having('distance', '<=', $radius)
    //         ->orderBy('distance', 'asc')
    //         ->limit(10)
    //         ->get();

    //     if ($neighborhoods->isEmpty()) {
    //         $notfound = [
    //             'status' => true,
    //             'code'   => 404,
    //             'data'   => [
    //                 'neighbourhood_id' => 0,
    //                 'area'      => $area,
    //                 'latitude'  => $lati,
    //                 'longitude' => $longi,
    //                 'pincode'   => $pincode,
    //             ],
    //         ];

    //         $notfound = self::encryptdata($notfound);
    //         $cityexist = Neighborhood::Where('city_id', optional($city)->id ?? 0)->exists();


    //         if ($cityexist) {
    //             return response()->json([
    //                 'status' => false,
    //                 'code' => 404,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We are not there in your area yet and will let you know when we are.',
    //                 'data' => $notfound
    //             ], 200);
    //         } else {
    //             return response()->json([
    //                 'status' => false,
    //                 'code' => 200,
    //                 'message' => 'Thank you for your interest in Neighbrsnook. We aren’t in your city yet. We plan to be there soon!',
    //                 'data' => $notfound
    //             ], 200);
    //         }
    //     }

    //     // Format result
    //     $formatted_data = $neighborhoods->map(function ($item) use ($lati, $longi, $pincode, $state, $city) {
    //         return [
    //             'neighbourhood_id'   => $item->id,
    //             'neighbourhood_name' => $item->name,
    //             'distance_km'        => round($item->distance, 3),
    //             'latitude'           => $lati,
    //             'longitude'          => $longi,
    //             'state' => $state->name,
    //             'city' => $city->name,
    //             'pincode'            => $pincode,
    //         ];
    //     });

    //     $response = [
    //         'status' => true,
    //         'code' => 200,
    //         'message' => 'success',
    //         'data' => $formatted_data,
    //     ];

    //     $encrypted = self::encryptdata($response);

    //     return response()->json([
    //         'status' => true,
    //         'code' => 200,
    //         'message' => 'success',
    //         'data' => $encrypted,
    //     ], 200);
    // }

}
